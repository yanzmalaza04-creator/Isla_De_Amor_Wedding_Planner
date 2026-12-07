"""Check account revocation in an isolated local PHP server and disposable database."""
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

root = Path(os.environ.get('ISLA_SESSION_TEST_ROOT', Path(__file__).resolve().parents[1])).resolve()
db = 'ida_session_test_' + secrets.token_hex(6)
user = os.environ.get('ISLA_SESSION_TEST_DB_USER', 'root')
def sql(query, database=db):
    args = ['mariadb', '-u', user, '-N', '-B'] + ([database] if database else [])
    return subprocess.check_output(args + ['-e', query], text=True).strip()
def client(): return urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
def request(c, path, data=None, headers=None):
    try:
        res = c.open(urllib.request.Request(base + path, data=data, headers=headers or {}), timeout=15)
    except urllib.error.HTTPError as exc: res = exc
    with res: return res.status, res.read().decode()
def signed_in(c):
    status, body = request(c, '/api/bookings.php?list=1')
    assert status == 200
    return json.loads(body)['signed_in']
def customer_login(c=None):
    c = c or client(); status, page = request(c, '/frontend/pages/Login.php')
    assert status == 200
    csrf = re.search(r'name="csrf-token"\s+content="([^"]+)', page).group(1)
    payload = json.dumps({'action':'login', 'email':'session-customer@example.test', 'password':'SyntheticPassword123'}).encode()
    status, body = request(c, '/api/auth.php', payload, {'Content-Type':'application/json', 'X-CSRF-Token':csrf})
    assert status == 200 and json.loads(body)['success'], (status, body)
    return c
def admin_login(c=None):
    c = c or client(); status, page = request(c, '/admin/pages/Admin_Login.php'); assert status == 200
    csrf = re.search(r'name="csrf_token"\s+value="([^"]+)', page).group(1)
    payload = urllib.parse.urlencode({'email':'session-admin@example.test', 'password':'SyntheticPassword123', 'csrf_token':csrf}).encode()
    status, _ = request(c, '/admin/pages/Admin_Login.php', payload)
    assert status == 200
    assert request(c, '/api/admin_bookings.php?list=1')[0] == 200
    return c

sql('CREATE DATABASE `' + db + '`', None)
proc = None
try:
    with (root / 'database/isla_de_amor_infinityfree_import.sql').open('rb') as dump:
        subprocess.run(['mariadb', '-u', user, db], stdin=dump, check=True, stdout=subprocess.DEVNULL)
    password_hash = subprocess.check_output(['php','-r',"echo password_hash('SyntheticPassword123', PASSWORD_DEFAULT);"], text=True)
    sql("INSERT INTO users (full_name,email,password_hash,status) VALUES ('Synthetic Customer','session-customer@example.test','"+password_hash+"','active'); INSERT INTO admin_users (full_name,email,password_hash,role,status) VALUES ('Synthetic Admin','session-admin@example.test','"+password_hash+"','admin','active')")
    env = os.environ.copy(); env.update(APP_ENV='development', DB_HOST='localhost', DB_NAME=db, DB_USER=user, DB_PASS='')
    sock=socket.socket(); sock.bind(('127.0.0.1',0)); port=sock.getsockname()[1]; sock.close()
    base=f'http://127.0.0.1:{port}'
    proc=subprocess.Popen(['php','-S',f'127.0.0.1:{port}'], cwd=root, env=env, stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
    for _ in range(100):
        if proc.poll() is not None: raise RuntimeError('PHP test server failed to start')
        try: request(client(),'/frontend/pages/Login.php'); break
        except (OSError, urllib.error.URLError): time.sleep(.05)
    else: raise RuntimeError('PHP test server did not become ready')
    # Two tabs share one cookie jar. Exercise both login orders and both logout directions.
    browser = customer_login()
    admin_login(browser)
    assert signed_in(browser), 'admin login evicted the customer'
    aid = sql("SELECT id FROM admin_users WHERE email='session-admin@example.test'")
    uid = sql("SELECT id FROM users WHERE email='session-customer@example.test'")
    customer_bell = '/api/notifications.php'
    admin_bell = '/api/admin_notifications.php'
    def bell(path):
        status, body = request(browser, path)
        assert status == 200
        data = json.loads(body)
        assert data['success']
        return data
    for own, other in [(admin_bell, customer_bell), (customer_bell, admin_bell)]:
        sql(f"INSERT INTO notifications(user_id,title) VALUES ({uid},'Customer bell'); INSERT INTO admin_notifications(admin_id,title) VALUES ({aid},'Admin bell')")
        before = bell(other)
        own_token = bell(own)['csrf_token']
        assert own_token != before['csrf_token'] and before['unread'] > 0
        assert request(browser, own, b'action=read_all', {'X-CSRF-Token':own_token})[0] == 200
        assert bell(own)['unread'] == 0 and bell(own)['notifications']
        assert bell(other)['notifications'] == before['notifications'] and bell(other)['unread'] == before['unread']
    for page, title in [('/frontend/pages/My_profile.php', 'My Profile'), ('/admin/pages/Home_admin.php', 'Dashboard')]:
        status, body = request(browser, page, headers={'Cache-Control':'no-cache'})
        assert status == 200 and '<title>' + title + ' |' in body
    # Shared APIs must choose the correct login even when both cookies are present.
    message = urllib.parse.urlencode({'action':'contact_submit','name':'Synthetic Customer',
        'email':'session-customer@example.test','message':'Both tabs are open'}).encode()
    code,body = request(browser, '/api/contact.php', message, {'X-CSRF-Token':bell(customer_bell)['csrf_token']})
    assert code == 201 and sql(f"SELECT COUNT(*) FROM message_threads WHERE user_id={uid}") == '1'
    assert request(browser, '/api/contact.php?action=list_threads')[0] == 200
    # Repair old admin-picker emoji only for display; preserve stored text and customer input.
    thread_id = int(sql(f"SELECT id FROM message_threads WHERE user_id={uid}"))
    legacy = "Old reply \u00f0\u0178\u02dc\u0160"
    encoded = legacy.encode('utf-8').hex()
    sql(f"INSERT INTO messages(thread_id,sender_type,sender_name,body) VALUES "
        f"({thread_id},'admin','Synthetic Admin',CONVERT(0x{encoded} USING utf8mb4)),"
        f"({thread_id},'customer','Synthetic Customer',CONVERT(0x{encoded} USING utf8mb4))")
    for path in (f'/api/contact.php?action=get_messages&thread_id={thread_id}', '/api/contact.php?action=get_customer_messages'):
        code, body = request(browser, path)
        rows = json.loads(body)['messages']
        assert code == 200 and any(m['sender_type'] == 'admin' and m['body'] == legacy and m['display_body'] == 'Old reply 😊' for m in rows)
        assert any(m['sender_type'] == 'customer' and m['body'] == legacy and m['display_body'] == legacy for m in rows)
    assert sql(f"SELECT HEX(body) FROM messages WHERE thread_id={thread_id} AND sender_type='admin' ORDER BY id DESC LIMIT 1").lower() == encoded
    sql("INSERT INTO testimonials(couple_names,quote_text,is_published) VALUES ('Synthetic draft','Private preview',0)")
    for query, visible in [('', False), ('?view=editor', True)]:
        code, body = request(browser, '/api/homepage_content.php' + query)
        assert code == 200 and ('Synthetic draft' in body) == visible
    gid = sql("INSERT INTO gallery_images(title,image_url) VALUES ('Synthetic gallery','test-session-image.jpg'); SELECT LAST_INSERT_ID()")
    code,body = request(browser, '/api/gallery.php', f'action=unpublish&id={gid}'.encode(), {'X-CSRF-Token':bell(admin_bell)['csrf_token']})
    assert code == 200 and sql(f"SELECT is_published FROM gallery_images WHERE id={gid}") == '0'
    request(browser, '/admin/pages/Admin_Logout.php')
    assert signed_in(browser) and request(browser, admin_bell)[0] == 401
    browser = admin_login()
    customer_login(browser)
    assert bell(admin_bell) and signed_in(browser), 'customer login evicted the admin'
    assert request(browser, '/api/auth.php', b'action=logout', {'X-CSRF-Token':bell(customer_bell)['csrf_token']})[0] == 200
    assert not signed_in(browser) and bell(admin_bell)
    c1=customer_login(); c2=customer_login()
    assert signed_in(c1) is True
    status, landing = request(client(), '/index.php')
    assert status == 200 and 'Siargao Wedding Planner' in landing, 'guest Home did not open the public landing'
    status, active_home = request(c1, '/index.php')
    assert status == 200 and 'Luxury Island Wedding Planner' in active_home and signed_in(c1), 'active customer Home lost its session'
    admin=admin_login()
    _, admin_data=request(admin,'/api/admin_bookings.php?list=1')
    admin_csrf=json.loads(admin_data)['csrf_token']
    customer_id=sql("SELECT id FROM users WHERE email='session-customer@example.test'")
    change=urllib.parse.urlencode({'action':'update_status','id':customer_id,'status':'vip','csrf_token':admin_csrf}).encode()
    code,body=request(admin,'/api/admin_customers.php',change)
    assert code==200 and json.loads(body)['success'], (code,body)
    assert signed_in(c1) is True and signed_in(c2) is True, 'VIP transition revoked existing sessions'
    vip=customer_login()
    assert signed_in(vip) is True, 'VIP could not log in'
    status, index_home = request(vip, '/index.php')
    assert status == 200 and 'Luxury Island Wedding Planner' in index_home and signed_in(vip), 'VIP Home link lost its session'
    assert request(vip,'/frontend/pages/Home_page.php')[0] == 200
    code, redirected=request(vip,'/frontend/pages/Login.php')
    assert code == 200 and 'Login &amp; Signup' not in redirected, 'VIP session was not redirected to home'
    code, profile=request(vip,'/frontend/pages/My_profile.php')
    assert code == 200 and 'Synthetic Customer' in profile, 'VIP profile did not use configured test database'
    code, form=request(vip,'/frontend/pages/Book_Now.php')
    assert code == 200 and 'session-customer@example.test' in form
    csrf=re.search(r'name="csrf-token"\s+content="([^"]+)',form).group(1)
    token=re.search(r'name="booking-submission-token"\s+content="([^"]+)',form).group(1)
    package=sql('SELECT id FROM packages WHERE is_active=1 ORDER BY id LIMIT 1')
    booking=json.dumps({'clientName':'Synthetic Customer','email':'session-customer@example.test','phone':'123456789','guests':20,'paymentMethod':'Cash / On-site','bookingSubmissionToken':token,'weddingDate':'2099-12-05','packageServiceId':int(package)}).encode()
    code,body=request(vip,'/frontend/pages/Book_Now.php',booking,{'Content-Type':'application/json','X-CSRF-Token':csrf})
    assert code == 201 and json.loads(body)['success'], (code,body)
    assert sql("SELECT COUNT(*) FROM bookings WHERE client_email='session-customer@example.test'") == '1'
    sql("UPDATE users SET status='blocked' WHERE email='session-customer@example.test'")
    assert signed_in(vip) is False, 'blocked VIP retained session access'
    code,_=request(vip,'/frontend/pages/Book_Now.php',booking,{'Content-Type':'application/json','X-CSRF-Token':csrf})
    assert code == 401, 'blocked VIP submitted a booking'
    blocked=client(); _,page=request(blocked,'/frontend/pages/Login.php')
    blocked_csrf=re.search(r'name="csrf-token"\s+content="([^"]+)',page).group(1)
    credentials=json.dumps({'action':'login','email':'session-customer@example.test','password':'SyntheticPassword123'}).encode()
    code,_=request(blocked,'/api/auth.php',credentials,{'Content-Type':'application/json','X-CSRF-Token':blocked_csrf})
    assert code == 403, 'blocked VIP could log in'

    assert signed_in(c1) is False, 'blocked customer session retained booking access'
    assert json.loads(request(c2,'/api/profile.php?load=1')[1])['signed_in'] is False, 'blocked customer session retained profile access'
    sql("UPDATE users SET status='active' WHERE email='session-customer@example.test'")
    assert signed_in(c1) is False, 'reactivation restored an old session'
    c3=customer_login(); assert signed_in(c3) is True
    sql("UPDATE users SET status='inactive' WHERE email='session-customer@example.test'")
    assert signed_in(c3) is False
    sql("UPDATE users SET status='active' WHERE email='session-customer@example.test'")
    c4=customer_login()
    sql('RENAME TABLE users TO users_test_unavailable')
    try:
        assert request(c4,'/api/bookings.php?list=1')[0] == 503
    finally: sql('RENAME TABLE users_test_unavailable TO users')
    assert signed_in(c4) is True, 'temporary DB failure destroyed the customer session'
    sql("DELETE FROM users WHERE email='session-customer@example.test'")
    assert signed_in(c4) is False, 'deleted customer session remained active'
    a1=admin_login(); a2=admin_login()
    sql("UPDATE admin_users SET status='inactive' WHERE email='session-admin@example.test'")
    assert request(a1,'/api/admin_bookings.php?list=1')[0] == 401, 'disabled admin session retained booking access'
    assert request(a2,'/api/admin_settings.php?profile=1')[0] == 401, 'disabled admin session retained settings access'
    sql("UPDATE admin_users SET status='active' WHERE email='session-admin@example.test'")
    assert request(a1,'/api/admin_bookings.php?list=1')[0] == 401
    a3=admin_login()
    sql("UPDATE admin_users SET role='staff' WHERE email='session-admin@example.test'")
    assert request(a3,'/api/admin_bookings.php?list=1')[0] == 401, 'admin session retained access after role change'
    sql("UPDATE admin_users SET role='admin' WHERE email='session-admin@example.test'")
    assert request(a3,'/api/admin_bookings.php?list=1')[0] == 401
    a4=admin_login()
    sql('RENAME TABLE admin_users TO admin_users_test_unavailable')
    try:
        assert request(a4,'/api/admin_bookings.php?list=1')[0] == 503, 'unverifiable admin session did not fail closed'
    finally: sql('RENAME TABLE admin_users_test_unavailable TO admin_users')
    assert request(a4,'/api/admin_bookings.php?list=1')[0] == 200, 'temporary DB failure destroyed the session'
    admin_id=int(sql("SELECT id FROM admin_users WHERE email='session-admin@example.test'"))
    legacy_php = ("session_start(); $_SESSION=['user'=>['id'=>" + str(admin_id) + ", 'is_admin'=>true, 'role'=>'admin']]; "
                  "require 'config/session.php'; echo json_encode($_SESSION['user'] ?? null);")
    def legacy():
        return json.loads(subprocess.check_output(['php', '-r', legacy_php], cwd=root, env=env, text=True))
    assert legacy()['role'] == 'admin'
    sql("UPDATE admin_users SET role='staff' WHERE email='session-admin@example.test'")
    assert legacy() is None, 'old legacy role remained active after role change'
    staff_php = ("session_start(); $_SESSION=['admin'=>['id'=>" + str(admin_id) + ", 'role'=>'staff']]; "
                 "require 'config/session.php'; echo json_encode($_SESSION['admin'] ?? null);")
    assert json.loads(subprocess.check_output(['php', '-r', staff_php], cwd=root, env=env, text=True))['role'] == 'staff'
    legacy_staff_php = legacy_php.replace("'role'=>'admin'", "'role'=>'staff'")
    assert json.loads(subprocess.check_output(['php', '-r', legacy_staff_php], cwd=root, env=env, text=True))['is_admin'] is True
    sql("UPDATE admin_users SET role='admin' WHERE email='session-admin@example.test'")
    sql("UPDATE admin_users SET status='inactive' WHERE email='session-admin@example.test'")
    assert legacy() is None, 'disabled legacy admin session remained active'
    sql("UPDATE admin_users SET status='active' WHERE email='session-admin@example.test'")
    sql("DELETE FROM admin_users WHERE email='session-admin@example.test'")
    assert request(a4,'/api/admin_bookings.php?list=1')[0] == 401, 'deleted admin session remained active'
    assert legacy() is None, 'deleted legacy admin session remained active'
    print('VIP login, session, profile and booking; active/blocked/inactive and admin session checks passed.')
finally:
    if proc is not None:
        proc.terminate(); proc.wait(timeout=10)
    sql('DROP DATABASE `' + db + '`', None)
