"""Test login throttling on local servers and a disposable MariaDB database."""
import concurrent.futures
import hashlib
import http.cookiejar
import json
import os
from pathlib import Path
import re
import secrets
import socket
import subprocess
import time
import urllib.error
import urllib.parse
import urllib.request

root = Path(__file__).resolve().parents[1]
db = 'ida_login_test_' + secrets.token_hex(6)
user = os.environ.get('ISLA_LOGIN_TEST_DB_USER', 'root')
def sql(query, database=db):
    args=['mariadb','-u',user,'-N','-B'] + ([database] if database else [])
    return subprocess.check_output(args+['-e',query],text=True).strip()
def client(): return urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
def request(c, base, path, data=None, headers=None):
    try: res=c.open(urllib.request.Request(base+path,data=data,headers=headers or {}),timeout=20)
    except urllib.error.HTTPError as exc: res=exc
    with res: return res.status,res.read().decode()
def csrf(c, base, admin=False):
    path='/admin/pages/Admin_Login.php' if admin else '/frontend/pages/Login.php'
    status,page=request(c,base,path); assert status==200
    pattern=r'name="csrf_token"\s+value="([^"]+)' if admin else r'name="csrf-token"\s+content="([^"]+)'
    return re.search(pattern,page).group(1)
def customer(c, base, password, email='login-test@example.test', forwarded=None):
    token=csrf(c,base); headers={'Content-Type':'application/json','X-CSRF-Token':token}
    if forwarded: headers['X-Forwarded-For']=forwarded
    payload=json.dumps({'action':'login','email':email,'password':password}).encode()
    status,body=request(c,base,'/api/auth.php',payload,headers)
    return status,json.loads(body)
def admin(c, base, password, email='login-admin@example.test'):
    token=csrf(c,base,True)
    data=urllib.parse.urlencode({'csrf_token':token,'email':email,'password':password}).encode()
    return request(c,base,'/admin/pages/Admin_Login.php',data)
def pair(area,email): return hashlib.sha256(('login:v1:account-ip\0'+area+'\0'+'127.0.0.1'+'\0'+email).encode()).hexdigest()
def ip_scope(area): return hashlib.sha256(('login:v1:ip\0'+area+'\0'+'127.0.0.1').encode()).hexdigest()
def reset(): sql('DELETE FROM login_attempt_limits')

sql('CREATE DATABASE `'+db+'`',None)
procs=[]
try:
    with (root/'database/isla_de_amor_infinityfree_import.sql').open('rb') as dump:
        subprocess.run(['mariadb','-u',user,db],stdin=dump,check=True,stdout=subprocess.DEVNULL)
    # Applying the migration again must preserve accounts and existing counters.
    sql("INSERT INTO users (full_name,email,password_hash,status) VALUES ('Migration Sentinel','sentinel@example.test','synthetic','active'); INSERT INTO login_attempt_limits(scope_hash,attempts,window_started_at) VALUES ('"+('f'*64)+"',2,UTC_TIMESTAMP())")
    for _ in range(2):
        with (root/'database/migrations/2026_12_login_attempt_limits.sql').open('rb') as migration:
            subprocess.run(['mariadb','-u',user,db],stdin=migration,check=True)
    assert sql("SELECT COUNT(*) FROM users WHERE email='sentinel@example.test'") == '1'
    assert sql("SELECT attempts FROM login_attempt_limits WHERE scope_hash='"+('f'*64)+"'") == '2'
    pwd=subprocess.check_output(['php','-r',"echo password_hash('SyntheticPassword123', PASSWORD_DEFAULT);"],text=True)
    sql("INSERT INTO users (full_name,email,password_hash,status) VALUES ('Test Customer','login-test@example.test','"+pwd+"','active'); INSERT INTO admin_users(full_name,email,password_hash,role,status) VALUES ('Test Admin','login-admin@example.test','"+pwd+"','admin','active')")
    env=os.environ.copy(); env.update(APP_ENV='development',DB_HOST='localhost',DB_NAME=db,DB_USER=user,DB_PASS='')
    bases=[]
    for _ in range(2):
        sock=socket.socket(); sock.bind(('127.0.0.1',0)); port=sock.getsockname()[1]; sock.close()
        base=f'http://127.0.0.1:{port}'; bases.append(base)
        proc=subprocess.Popen(['php','-S',f'127.0.0.1:{port}'],cwd=root,env=env,stdout=subprocess.DEVNULL,stderr=subprocess.DEVNULL);procs.append(proc)
        for _ in range(100):
            if proc.poll() is not None: raise RuntimeError('PHP server failed to start')
            try: request(client(),base,'/frontend/pages/Login.php');break
            except (OSError,urllib.error.URLError):time.sleep(.05)
        else: raise RuntimeError('PHP server did not start')
    a,b=bases
    assert customer(client(),a,'SyntheticPassword123')[0]==200
    for _ in range(4): assert customer(client(),a,'wrong')[0]==401
    assert customer(client(),a,'SyntheticPassword123')[0]==200
    # Successful authentication clears the account/IP count, not the IP total.
    assert sql("SELECT COUNT(*) FROM login_attempt_limits WHERE scope_hash='"+pair('customer','login-test@example.test')+"'")=='0'
    reset()
    with concurrent.futures.ThreadPoolExecutor(max_workers=2) as pool:
        results=list(pool.map(lambda i: customer(client(),bases[i%2],'wrong')[0], range(12)))
    assert sorted(results)==[401]*10+[429]*2, results
    status,body=customer(client(),a,'SyntheticPassword123',forwarded='203.0.113.1')
    assert status==429 and '15 minutes' in body['message']
    assert customer(client(),a,'wrong',email='unknown@example.test')[0]==401
    sql("UPDATE login_attempt_limits SET window_started_at=UTC_TIMESTAMP()-INTERVAL 16 MINUTE")
    assert customer(client(),a,'SyntheticPassword123')[0]==200
    reset()
    for _ in range(10):
        status,body=admin(client(),a,'wrong'); assert status==200 and 'Invalid email address or password' in body
    status,body=admin(client(),b,'SyntheticPassword123')
    assert status==429 and '15 minutes' in body
    sql("UPDATE login_attempt_limits SET window_started_at=UTC_TIMESTAMP()-INTERVAL 16 MINUTE")
    assert admin(client(),a,'SyntheticPassword123')[0]==200
    reset()
    for area in ('customer','admin'):
        scope=ip_scope(area)
        sql("INSERT INTO login_attempt_limits(scope_hash,attempts,window_started_at) VALUES ('"+scope+"',100,UTC_TIMESTAMP())")
    assert customer(client(),a,'wrong',email='another@example.test')[0]==429
    assert admin(client(),a,'wrong',email='another-admin@example.test')[0]==429
    reset()
    sql('RENAME TABLE login_attempt_limits TO login_attempt_limits_unavailable')
    try:
        assert customer(client(),a,'SyntheticPassword123')[0]==503
        assert admin(client(),a,'SyntheticPassword123')[0]==503
    finally: sql('RENAME TABLE login_attempt_limits_unavailable TO login_attempt_limits')
    assert customer(client(),a,'SyntheticPassword123')[0]==200
    assert admin(client(),a,'SyntheticPassword123')[0]==200
    print('Login limits, session isolation, expiry, concurrent attempts, shared IP limit and missing migration passed.')
finally:
    for proc in procs: proc.terminate()
    for proc in procs: proc.wait(timeout=10)
    sql('DROP DATABASE `'+db+'`',None)
