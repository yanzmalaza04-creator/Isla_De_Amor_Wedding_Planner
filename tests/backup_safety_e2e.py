"""Exercise backup failure and recovery in a disposable project and database (Linux)."""
import hashlib
import http.cookiejar
import json
import os
from pathlib import Path
import resource
import secrets
import shutil
import signal
import socket
import subprocess
import tempfile
import time
import urllib.error
import urllib.parse
import urllib.request
import zipfile

repo = Path(__file__).resolve().parents[1]
db = 'ida_backup_test_' + secrets.token_hex(6)
user = os.environ.get('ISLA_BACKUP_TEST_DB_USER', 'root')
def mysql(query, database=None):
    args = ['mariadb', '-u', user, '-N', '-B']
    if database: args.append(database)
    return subprocess.check_output(args + ['-e', query], text=True).strip()
def limit_files():
    signal.signal(signal.SIGXFSZ, signal.SIG_IGN)
    resource.setrlimit(resource.RLIMIT_FSIZE, (65536, 65536))
def server(root, env, limited):
    sock = socket.socket(); sock.bind(('127.0.0.1', 0)); port = sock.getsockname()[1]; sock.close()
    proc = subprocess.Popen(['php', '-S', f'127.0.0.1:{port}', 'router.php'], cwd=root, env=env,
                            stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL, preexec_fn=limit_files if limited else None)
    base = f'http://127.0.0.1:{port}'
    client = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
    for _ in range(100):
        if proc.poll() is not None: raise RuntimeError('Test server failed to start')
        try:
            token = json.load(client.open(base + '/__test_session', timeout=1))['csrf']
            return proc, base, client, token
        except (OSError, urllib.error.URLError): time.sleep(.05)
    proc.terminate(); proc.wait(); raise RuntimeError('Test server did not become ready')
def action(client, base, csrf, **data):
    data.update(csrf_token=csrf)
    req = urllib.request.Request(base + '/api/admin_backup.php', data=urllib.parse.urlencode(data).encode())
    try:
        with client.open(req, timeout=45) as res: return res.status, json.load(res)
    except urllib.error.HTTPError as err: return err.code, json.load(err)
def stop(proc):
    proc.terminate(); proc.wait(timeout=10)

mysql('CREATE DATABASE `' + db + '`')
try:
    mysql("CREATE TABLE users (id INT PRIMARY KEY, full_name VARCHAR(100)); INSERT INTO users VALUES (1,'Synthetic user'); CREATE TABLE bookings (id INT PRIMARY KEY, client_name VARCHAR(100)); INSERT INTO bookings VALUES (1,'Synthetic booking'); CREATE TABLE admin_users (id INT PRIMARY KEY, role VARCHAR(20), status VARCHAR(20)); INSERT INTO admin_users VALUES (1,'admin','active');", db)
    with tempfile.TemporaryDirectory(prefix='ida-backup-fixture-') as tmp:
        root = Path(tmp)
        for name in ('api/admin_backup.php', 'api/backup_archive.php', 'config/admin.php', 'config/session.php', 'config/app.php', 'config/database.php', 'scripts/daily_backup.php'):
            (root / name).parent.mkdir(parents=True, exist_ok=True)
            shutil.copy2(repo / name, root / name)
        (root / 'uploads').mkdir()
        image = root / 'uploads' / 'synthetic.bin'; image.write_bytes(os.urandom(1024 * 1024))
        image_data = image.read_bytes()
        image_hash = hashlib.sha256(image_data).digest()
        store = root / 'storage' / 'private_backups'; store.mkdir(parents=True)
        with zipfile.ZipFile(store / 'ida-backup-source.zip', 'w') as z:
            z.writestr('database.sql', 'DROP TABLE users;')
            z.writestr('manifest.json', '{"type":"database"}')
        (root / 'router.php').write_text('''<?php
if (parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) === '/__test_session') {
 require __DIR__ . '/config/session.php';
 $_SESSION['admin'] = ['id' => 1, 'role' => 'admin'];
 $_SESSION['csrf_token'] = 'synthetic-test-token';
 header('Content-Type: application/json'); echo json_encode(['csrf' => $_SESSION['csrf_token']]); return true;
}
return false;
''')
        env = os.environ.copy()
        env.update(APP_ENV='development', DB_HOST='localhost', DB_USER=user, DB_PASS='', DB_NAME=db)
        assert (root / 'config/mail.php').exists() is False
        proc, base, client, token = server(root, env, True)
        try:
            status, result = action(client, base, token, action='reset_data', confirm_word='RESET ALL DATA', confirm_phrase='CLEAN SYSTEM')
            assert status == 500 and not result['success'], (status, result)
            assert mysql('SELECT COUNT(*) FROM users', db) == '1'
            assert mysql('SELECT COUNT(*) FROM bookings', db) == '1'
            assert hashlib.sha256(image.read_bytes()).digest() == image_hash
            status, result = action(client, base, token, action='create', type='files')
            assert status == 500 and not result['success'], (status, result)
            assert sorted(p.name for p in store.glob('*.zip')) == ['ida-backup-source.zip']
        finally: stop(proc)
        # Database-only safety archives may fit under the limit, so restore failure
        # uses the files scope and a source with uploads that would overwrite data.
        with zipfile.ZipFile(store / 'ida-backup-source.zip', 'w') as z:
            z.writestr('uploads/synthetic.bin', b'changed')
            z.writestr('manifest.json', '{"type":"files"}')
        proc, base, client, token = server(root, env, True)
        try:
            status, result = action(client, base, token, action='restore', file='ida-backup-source.zip', scope='files', confirm='RESTORE')
            assert status == 500 and not result['success'], (status, result)
            assert hashlib.sha256(image.read_bytes()).digest() == image_hash
        finally: stop(proc)
        failed = subprocess.run(['php', 'scripts/daily_backup.php'], cwd=root, env=env, preexec_fn=limit_files, capture_output=True)
        assert failed.returncode != 0 and b'Backup failed' in failed.stderr, (failed.returncode, failed.stderr)
        assert sorted(p.name for p in store.glob('*.zip')) == ['ida-backup-source.zip']
        completed = subprocess.run(['php', 'scripts/daily_backup.php'], cwd=root, env=env, capture_output=True)
        assert completed.returncode == 0, (completed.returncode, completed.stderr)
        scheduled = list(store.glob('ida-backup-daily-*.zip'))
        assert len(scheduled) == 1
        with zipfile.ZipFile(scheduled[0]) as z:
            assert b'Synthetic booking' in z.read('database.sql')
            assert hashlib.sha256(z.read('uploads/synthetic.bin')).digest() == image_hash
            assert z.read('project/scripts/daily_backup.php')
        proc, base, client, token = server(root, env, False)
        try:
            status, result = action(client, base, token, action='restore', file='ida-backup-source.zip', scope='files', confirm='RESTORE')
            assert status == 200 and result['success'], (status, result)
            with zipfile.ZipFile(store / result['safety_backup']) as z:
                assert hashlib.sha256(z.read('uploads/synthetic.bin')).digest() == image_hash
            assert image.read_bytes() == b'changed'
            image.write_bytes(image_data)
            status, result = action(client, base, token, action='create', type='full')
            assert status == 201 and result['success'], (status, result)
            with zipfile.ZipFile(store / result['filename']) as z:
                assert b'Synthetic booking' in z.read('database.sql')
                assert hashlib.sha256(z.read('uploads/synthetic.bin')).digest() == image_hash
            status, result = action(client, base, token, action='reset_data', confirm_word='RESET ALL DATA', confirm_phrase='CLEAN SYSTEM')
            assert status == 200 and result['success'], (status, result)
            with zipfile.ZipFile(store / result['safety_backup']) as z:
                sql_dump = z.read('database.sql')
                assert b'Synthetic booking' in sql_dump
                assert hashlib.sha256(z.read('uploads/synthetic.bin')).digest() == image_hash
            assert mysql('SELECT COUNT(*) FROM users', db) == '0'
            assert mysql('SELECT COUNT(*) FROM bookings', db) == '0'
            subprocess.run(['mariadb', '-u', user, db], input=sql_dump, check=True)
            assert mysql('SELECT client_name FROM bookings WHERE id=1', db) == 'Synthetic booking'
            assert mysql('SELECT full_name FROM users WHERE id=1', db) == 'Synthetic user'
        finally: stop(proc)
        print('Backup create, daily backup, reset and restore success and failure checks passed.')
finally:
    mysql('DROP DATABASE `' + db + '`')
