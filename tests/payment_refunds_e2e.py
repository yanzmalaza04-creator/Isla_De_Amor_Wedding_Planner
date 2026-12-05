"""Refund accounting against isolated MariaDB and two local PHP servers."""
import concurrent.futures
import http.cookiejar
import json
import os
from pathlib import Path
import re
import secrets
import socket
import subprocess
import tempfile
import time
import urllib.error
import urllib.parse
import urllib.request

ROOT = Path(__file__).resolve().parents[1]
DB = 'ida_refund_test_' + secrets.token_hex(6)
LOCAL_DB = DB + '_master'
DB_USER = os.environ.get('ISLA_REFUND_TEST_DB_USER', 'root')
PASSWORD = 'SyntheticPassword123'


def sql(query, database=DB):
    args = ['mariadb', '-u', DB_USER, '-N', '-B'] + ([database] if database else [])
    return subprocess.check_output(args + ['-e', query], text=True).strip()


def run_sql_file(path):
    with path.open('rb') as source:
        subprocess.run(['mariadb', '-u', DB_USER, DB], stdin=source, check=True, stdout=subprocess.DEVNULL)


def client():
    return urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))


def request(c, base, path, data=None, headers=None):
    try:
        response = c.open(urllib.request.Request(base + path, data=data, headers=headers or {}), timeout=15)
    except urllib.error.HTTPError as error:
        response = error
    with response:
        return response.status, response.read().decode()


def read_json(c, base, path):
    status, body = request(c, base, path)
    return status, json.loads(body)


def post(c, base, path, body, csrf, form=False):
    encoded = urllib.parse.urlencode(body).encode() if form else json.dumps(body).encode()
    headers = {'Content-Type': 'application/x-www-form-urlencoded' if form else 'application/json', 'X-CSRF-Token': csrf}
    return read_post(c, base, path, encoded, headers)


def read_post(c, base, path, data, headers):
    status, body = request(c, base, path, data, headers)
    return status, json.loads(body)


def customer_login(base, email):
    c = client()
    _, html = request(c, base, '/frontend/pages/Login.php')
    csrf = re.search(r'name="csrf-token"\s+content="([^"]+)', html).group(1)
    status, data = post(c, base, '/api/auth.php', {'action': 'login', 'email': email, 'password': PASSWORD}, csrf)
    assert status == 200 and data['success'], (status, data)
    return c


def admin_login(base, email='refund-admin@example.test'):
    c = client()
    _, html = request(c, base, '/admin/pages/Admin_Login.php')
    csrf = re.search(r'name="csrf_token"\s+value="([^"]+)', html).group(1)
    body = urllib.parse.urlencode({'csrf_token': csrf, 'email': email, 'password': PASSWORD}).encode()
    request(c, base, '/admin/pages/Admin_Login.php', body)
    status, result = read_json(c, base, '/api/admin_bookings.php?list=1')
    assert status == 200, (status, result)
    return c, result['csrf_token']


def free_port():
    with socket.socket() as sock:
        sock.bind(('127.0.0.1', 0))
        return sock.getsockname()[1]


def row_for(data, payment_id):
    return next(row for row in data['payments'] if int(row['id']) == payment_id)


def number(value):
    return round(float(value), 2)


servers = []
session_dir = tempfile.TemporaryDirectory(prefix='isla-refund-sessions-')
try:
    sql('CREATE DATABASE `' + DB + '`', None)
    sql('CREATE DATABASE `' + LOCAL_DB + '`', None)
    # The local master declares its own database name. Remove and verify that
    # header before importing it into a separate disposable test database.
    local = (ROOT / 'database/isla_de_amor.sql').read_text()
    local, count = re.subn(r'(?ms)^CREATE DATABASE IF NOT EXISTS isla_de_amor\s+CHARACTER SET utf8mb4\s+COLLATE utf8mb4_unicode_ci;\s*USE isla_de_amor;', '', local, count=1)
    local, additional_uses = re.subn(r'(?im)^[ \t]*USE[ \t]+`?isla_de_amor`?[ \t]*;', '', local)
    assert count == 1 and additional_uses >= 1 and not re.search(r'(?im)^[ \t]*(?:CREATE[ \t]+DATABASE|USE[ \t]+)', local) and not re.search(r'(?i)`?isla_de_amor`?\.', local)
    subprocess.run(['mariadb', '-u', DB_USER, LOCAL_DB], input=local.encode(), check=True, stdout=subprocess.DEVNULL)
    assert sql("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='payment_refunds'", LOCAL_DB) == '1'
    run_sql_file(ROOT / 'database/isla_de_amor_infinityfree_import.sql')
    assert sql("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='payment_refunds'") == '1'
    sql('DROP TABLE payment_refunds')  # Model an existing installation before the additive migration.
    pw = subprocess.check_output(['php', '-r', "echo password_hash('SyntheticPassword123', PASSWORD_DEFAULT);"], text=True)
    sql("INSERT INTO users(full_name,email,password_hash,status) VALUES "
        "('Refund Customer','refund-customer@example.test','" + pw + "','active'),"
        "('Other Customer','refund-other@example.test','" + pw + "','active'); "
        "INSERT INTO admin_users(full_name,email,password_hash,role,status) VALUES "
        "('Refund Admin','refund-admin@example.test','" + pw + "','admin','active'),"
        "('Refund Staff','refund-staff@example.test','" + pw + "','staff','active')")
    user_id = int(sql("SELECT id FROM users WHERE email='refund-customer@example.test'"))
    other_id = int(sql("SELECT id FROM users WHERE email='refund-other@example.test'"))
    sql(f"INSERT INTO bookings(booking_code,user_id,client_name,client_email,wedding_date,guest_count,subtotal,total_amount,status) VALUES "
        f"('REFUND-ONE',{user_id},'Refund Customer','refund-customer@example.test','2098-01-01',20,100000,100000,'pending'),"
        f"('REFUND-RACE',{user_id},'Refund Customer','refund-customer@example.test','2098-01-02',20,80,80,'pending'),"
        f"('REFUND-CANCEL',{user_id},'Refund Customer','refund-customer@example.test','2098-01-03',20,50,50,'cancelled'),"
        f"('REFUND-PARTIAL',{user_id},'Refund Customer','refund-customer@example.test','2098-01-04',20,100,100,'pending'),"
        f"('REFUND-LEGACY',{other_id},'Other Customer','refund-other@example.test','2098-01-05',20,50,50,'pending')")
    sql("INSERT INTO payments(booking_id,amount,received_amount,payment_method,status,reference_code) "
        "SELECT id,CASE booking_code WHEN 'REFUND-ONE' THEN 100000 WHEN 'REFUND-RACE' THEN 80 WHEN 'REFUND-CANCEL' THEN 50 WHEN 'REFUND-PARTIAL' THEN 100 ELSE 50 END, "
        "CASE booking_code WHEN 'REFUND-ONE' THEN 100000 WHEN 'REFUND-RACE' THEN 80 WHEN 'REFUND-CANCEL' THEN 50 ELSE NULL END,"
        "'Cash',CASE booking_code WHEN 'REFUND-PARTIAL' THEN 'partially_paid' WHEN 'REFUND-LEGACY' THEN 'refunded' ELSE 'paid' END,booking_code "
        "FROM bookings WHERE booking_code LIKE 'REFUND-%'")
    payment_ids = {code: int(sql("SELECT p.id FROM payments p JOIN bookings b ON b.id=p.booking_id WHERE b.booking_code='" + code + "'"))
                   for code in ['REFUND-ONE', 'REFUND-RACE', 'REFUND-CANCEL', 'REFUND-PARTIAL', 'REFUND-LEGACY']}
    booking_id = int(sql("SELECT id FROM bookings WHERE booking_code='REFUND-ONE'"))
    env = os.environ.copy()
    env.update(APP_ENV='development', DB_HOST='localhost', DB_NAME=DB, DB_USER=DB_USER, DB_PASS='')
    for _ in range(2):
        port = free_port()
        base = f'http://127.0.0.1:{port}'
        process = subprocess.Popen(['php', '-d', 'session.save_path=' + session_dir.name, '-S', f'127.0.0.1:{port}'], cwd=ROOT, env=env, stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
        servers.append((process, base))
        for _ in range(100):
            if process.poll() is not None:
                raise RuntimeError('PHP test server failed to start')
            try:
                request(client(), base, '/frontend/pages/Login.php')
                break
            except (OSError, urllib.error.URLError):
                time.sleep(.05)
        else:
            raise RuntimeError('PHP test server did not become ready')
    base, base2 = servers[0][1], servers[1][1]
    admin, csrf = admin_login(base)
    admin2, csrf2 = admin_login(base2)
    # Staff cannot log in through the admin-only form. Create a synthetic session
    # to verify the API still rejects that role, including legacy staff sessions.
    staff_id = int(sql("SELECT id FROM admin_users WHERE email='refund-staff@example.test'"))
    staff_session = secrets.token_hex(16)
    staff_csrf = 'a' * 64
    staff_php = ("session_name('ISLADEAMOR_SESSID');session_id('" + staff_session + "');session_start();"
                 "$_SESSION=['admin'=>['id'=>" + str(staff_id) + ", 'role'=>'staff'], 'csrf_token'=>'" + staff_csrf + "'];session_write_close();")
    subprocess.run(['php', '-d', 'session.save_path=' + session_dir.name, '-r', staff_php], check=True)
    staff = client()
    staff.addheaders.append(('Cookie', 'ISLADEAMOR_SESSID=' + staff_session))
    assert read_json(staff, base, '/api/admin_bookings.php?list=1')[0] == 200
    own = customer_login(base, 'refund-customer@example.test')
    other = customer_login(base, 'refund-other@example.test')
    anonymous = client()
    assert read_json(anonymous, base, '/api/admin_payments.php')[0] == 401
    assert read_json(staff, base, '/api/admin_payments.php')[0] == 401
    assert read_json(anonymous, base, '/api/customer_payments.php')[0] == 401
    code, before = read_json(admin, base, '/api/admin_payments.php?q=REFUND-')
    assert code == 200 and before['refund_tracking_available'] is False
    assert read_json(own, base, '/api/customer_payments.php')[1]['refund_tracking_available'] is False
    assert read_json(own, base, '/api/bookings.php?list=1')[0] == 200
    first = payment_ids['REFUND-ONE']
    payload = {'action': 'refund', 'id': first, 'amount': '100', 'request_key': 'a' * 32}
    assert post(admin, base, '/api/admin_payments.php', payload, csrf)[0] == 503
    assert post(admin, base, '/api/admin_payments.php', {'action': 'status', 'id': first, 'status': 'paid'}, csrf)[0] == 200
    assert post(admin, base, '/api/admin_payments.php', {'action': 'status', 'id': first, 'status': 'refunded'}, csrf)[0] == 422
    migration = ROOT / 'database/migrations/2026_12_payment_refunds.sql'
    run_sql_file(migration)
    run_sql_file(migration)
    assert sql('SELECT COUNT(*) FROM payment_refunds') == '0'
    code, data = read_json(admin, base, '/api/admin_payments.php?q=REFUND-')
    assert code == 200 and data['refund_tracking_available'] is True
    legacy = row_for(data, payment_ids['REFUND-LEGACY'])
    assert legacy['refunded_amount'] is None and legacy['refunds'] == []
    assert post(admin, base, '/api/admin_payments.php', {'action':'status','id':payment_ids['REFUND-LEGACY'],'status':'paid'}, csrf)[0] == 409
    assert row_for(data, payment_ids['REFUND-PARTIAL'])['balance'] is None
    assert post(admin, base, '/api/admin_payments.php', payload, 'bad-token')[0] == 419
    assert post(staff, base, '/api/admin_payments.php', payload, staff_csrf)[0] == 401
    for value in ['0', '-1', '0.001', '1e3', '100000.01']:
        status, _ = post(admin, base, '/api/admin_payments.php', dict(payload, amount=value, request_key=secrets.token_hex(16)), csrf)
        assert status in (409, 422), (value, status)
    assert post(admin, base, '/api/admin_payments.php', dict(payload, id=payment_ids['REFUND-PARTIAL'], request_key='b'*32), csrf)[0] == 409
    assert post(admin, base, '/api/admin_payments.php', dict(payload, request_key='bad'), csrf)[0] == 422
    for invalid in [dict(payload, id=[]), dict(payload, id=True), dict(payload, amount=[]), dict(payload, reference=[]), dict(payload, request_key=[])]:
        assert post(admin, base, '/api/admin_payments.php', invalid, csrf)[0] == 422, invalid
    payload.update(amount='30000.25', reference='synthetic transfer', request_key='a'*32)
    status, result = post(admin, base, '/api/admin_payments.php', payload, csrf)
    assert status == 200 and result['created'] is True, (status, result)
    status, result = post(admin, base, '/api/admin_payments.php', payload, csrf)
    assert status == 200 and result['created'] is False, (status, result)
    assert post(admin, base, '/api/admin_payments.php', dict(payload, amount='30001'), csrf)[0] == 409
    assert sql(f'SELECT COUNT(*) FROM payment_refunds WHERE payment_id={first}') == '1'
    _, data = read_json(admin, base, '/api/admin_payments.php?q=REFUND-ONE')
    row = row_for(data, first)
    assert number(row['refunded_amount']) == 30000.25 and number(row['verified_total']) == 69999.75 and number(row['balance']) == 30000.25, row
    assert row['refunds'][0]['reference'] == 'synthetic transfer' and row['refunds'][0]['recorded_by'] == 'Refund Admin'
    assert row_for(read_json(admin, base, '/api/admin_payments.php?status=refunded')[1], first)['refunds']
    _, own_data = read_json(own, base, '/api/customer_payments.php')
    ownrow = row_for(own_data, first)
    assert number(ownrow['refunded_amount']) == 30000.25 and number(ownrow['verified_total']) == 69999.75 and 'reference' not in ownrow['refunds'][0] and 'recorded_by' not in ownrow['refunds'][0]
    assert all(int(row['id']) != first for row in read_json(other, base, '/api/customer_payments.php')[1]['payments'])
    assert post(admin, base, '/api/admin_payments.php', {'action':'status','id':first,'status':'paid'}, csrf)[0] == 409
    assert post(admin, base, '/api/admin_bookings.php', {'action':'payment_status','id':booking_id,'payment_status':'paid'}, csrf, True)[0] == 409
    assert post(staff, base, '/api/admin_bookings.php', {'action':'payment_status','id':booking_id,'payment_status':'paid'}, staff_csrf, True)[0] == 409
    assert post(admin, base, '/api/admin_bookings.php', {'action':'payment_status','id':booking_id,'payment_status':'refunded'}, csrf, True)[0] == 422
    full = dict(payload, amount='69999.75', request_key='c'*32)
    assert post(admin, base, '/api/admin_payments.php', full, csrf)[0] == 200
    assert post(admin, base, '/api/admin_payments.php', full, csrf)[1]['created'] is False
    _, data = read_json(admin, base, '/api/admin_payments.php?q=REFUND-ONE')
    row = row_for(data, first)
    assert row['status'] == 'refunded' and number(row['refunded_amount']) == 100000 and number(row['verified_total']) == 0 and len(row['refunds']) == 2, row
    cancelled = payment_ids['REFUND-CANCEL']
    assert post(admin, base, '/api/admin_payments.php', {'action':'refund','id':cancelled,'amount':'10','request_key':'d'*32}, csrf)[0] == 200
    cancelrow = row_for(read_json(own, base, '/api/customer_payments.php')[1], cancelled)
    assert cancelrow['balance'] is None and number(cancelrow['verified_total']) == 40, cancelrow
    bookings = read_json(own, base, '/api/bookings.php?list=1')[1]['bookings']
    booking = next(item for item in bookings if item['bookingCode'] == 'REFUND-CANCEL')
    assert booking['paymentBalance'] is None and number(booking['verifiedPaymentTotal']) == 40, booking
    partial = payment_ids['REFUND-PARTIAL']
    assert post(admin, base, '/api/admin_payments.php', {'action':'status','id':partial,'status':'partially_paid','received_amount':'40'}, csrf)[0] == 200
    assert post(admin, base, '/api/admin_payments.php', {'action':'refund','id':partial,'amount':'10','request_key':'e'*32}, csrf)[0] == 200
    partialrow = row_for(read_json(own, base, '/api/customer_payments.php')[1], partial)
    assert number(partialrow['verified_total']) == 30 and number(partialrow['balance']) == 70, partialrow
    race_id = payment_ids['REFUND-RACE']
    def race(args):
        c, host, token, key = args
        return post(c, host, '/api/admin_payments.php', {'action':'refund','id':race_id,'amount':'60','request_key':key}, token)[0]
    with concurrent.futures.ThreadPoolExecutor(max_workers=2) as pool:
        results = list(pool.map(race, [(admin, base, csrf, 'f'*32), (admin2, base2, csrf2, '1'*32)]))
    assert sorted(results) == [200, 409], results
    assert sql(f'SELECT SUM(amount) FROM payment_refunds WHERE payment_id={race_id}') == '60.00'
    def retry_race(args):
        c, host, token = args
        return post(c, host, '/api/admin_payments.php', {'action':'refund','id':race_id,'amount':'10','request_key':'2'*32}, token)
    with concurrent.futures.ThreadPoolExecutor(max_workers=2) as pool:
        retried = list(pool.map(retry_race, [(admin, base, csrf), (admin2, base2, csrf2)]))
    assert all(status == 200 for status, _ in retried) and sorted(item['created'] for _, item in retried) == [False, True], retried
    assert sql(f'SELECT SUM(amount) FROM payment_refunds WHERE payment_id={race_id}') == '70.00'
    sql(f"INSERT INTO bookings(booking_code,user_id,client_name,client_email,wedding_date,guest_count,subtotal,total_amount,status) VALUES ('REFUND-STATUS-RACE',{user_id},'Refund Customer','refund-customer@example.test','2098-01-06',20,80,80,'pending'); INSERT INTO payments(booking_id,amount,received_amount,status) SELECT id,80,80,'paid' FROM bookings WHERE booking_code='REFUND-STATUS-RACE'")
    status_race_id = int(sql("SELECT p.id FROM payments p JOIN bookings b ON b.id=p.booking_id WHERE b.booking_code='REFUND-STATUS-RACE'"))
    def status_race():
        return post(admin, base, '/api/admin_payments.php', {'action':'status','id':status_race_id,'status':'failed'}, csrf)[0]
    def refund_race():
        return post(admin2, base2, '/api/admin_payments.php', {'action':'refund','id':status_race_id,'amount':'60','request_key':'3'*32}, csrf2)[0]
    with concurrent.futures.ThreadPoolExecutor(max_workers=2) as pool:
        changed = pool.submit(status_race)
        refunded = pool.submit(refund_race)
        change_result, refund_result = changed.result(), refunded.result()
    assert sorted([change_result, refund_result]) == [200, 409], (change_result, refund_result)
    result = sql(f"SELECT p.status, COUNT(r.id) FROM payments p LEFT JOIN payment_refunds r ON r.payment_id=p.id WHERE p.id={status_race_id} GROUP BY p.id")
    assert result == ('failed\t0' if change_result == 200 else 'paid\t1'), result
    print('Passed: migration, fallback, auth, CSRF, legacy, partial/full refunds, idempotency, status locks, balances, isolation and concurrent over-refund prevention.')
finally:
    for process, _ in servers:
        process.terminate()
        process.wait(timeout=10)
    session_dir.cleanup()
    sql('DROP DATABASE IF EXISTS `' + DB + '`', None)
    sql('DROP DATABASE IF EXISTS `' + LOCAL_DB + '`', None)
