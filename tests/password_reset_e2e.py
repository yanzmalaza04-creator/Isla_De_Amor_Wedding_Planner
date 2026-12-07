import urllib.request, urllib.parse, urllib.error, http.cookiejar, json, re, subprocess, os, hashlib, email
from pathlib import Path
# Run only against an explicitly named disposable local test database/server.
# The test-only router must report the same database before any fixture writes.
base=os.environ.get('ISLA_RESET_TEST_URL', '').rstrip('/')
db=os.environ.get('ISLA_RESET_TEST_DB', '')
mailbox=Path(os.environ.get('ISLA_RESET_TEST_MAILBOX', '/tmp/isla-tests/mailbox.eml'))
if not re.fullmatch(r'ida_reset_test_[a-z0-9_]+', db):
    raise SystemExit('Set ISLA_RESET_TEST_DB to a disposable database named ida_reset_test_...')
parts=urllib.parse.urlparse(base)
if parts.scheme != 'http' or parts.hostname not in ('127.0.0.1', 'localhost') or parts.path not in ('', '/'):
    raise SystemExit('ISLA_RESET_TEST_URL must be a local HTTP test server root')
health=json.loads(urllib.request.urlopen(base+'/__reset_test_database').read())
if health.get('database') != db:
    raise SystemExit('Test server is not using the specified disposable database')
if health.get('smtp_host') != '127.0.0.1' or health.get('smtp_port') != int(os.environ.get('ISLA_RESET_TEST_SMTP_PORT','8026')) or health.get('smtp_auth_set') or health.get('private_mail_config') or health.get('app_env') != 'development':
    raise SystemExit('Use a local test SMTP without personal credentials or config/mail.php')
def sql(q): return subprocess.check_output(['mariadb','-u',os.environ.get('ISLA_RESET_TEST_DB_USER','root'),'-N','-B',db,'-e',q],text=True).strip()
def session(): return urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
def html(c,path): return c.open(base+path).read().decode()
def csrf(c): return re.search(r'<meta\s+name="csrf-token"\s+content="([^"]+)',html(c,'/frontend/pages/Login.php')).group(1)
def post(c,path,data,token=None):
    headers={'Content-Type':'application/json'}
    if token: headers['X-CSRF-Token']=token
    req=urllib.request.Request(base+path,data=json.dumps(data).encode(),headers=headers,method='POST')
    try:
        r=c.open(req); return r.status,json.loads(r.read())
    except urllib.error.HTTPError as e: return e.code,json.loads(e.read())
def login(c,address,password):
    t=csrf(c);return post(c,'/api/auth.php',{'action':'login','email':address,'password':password},t)
def getjson(c,path): return json.loads(c.open(base+path).read())
def clear_limits(): sql('DELETE FROM password_reset_limits')
def request(c,t,address): return post(c,'/api/password_reset.php',{'action':'request','email':address},t)
def received_token():
    msg=email.message_from_bytes(mailbox.read_bytes())
    assert msg.get_content_type() == 'multipart/alternative'
    parts={part.get_content_type(): part.get_payload(decode=True).decode('utf-8') for part in msg.walk() if not part.is_multipart()}
    prefix=base + '/frontend/pages/Reset_Password.php#token='
    token=re.search(re.escape(prefix) + r'([a-f0-9]{64})', parts['text/plain'])
    assert token, 'plain text reset link missing'
    assert 'href="' + token.group(0) + '"' in parts['text/html'], 'HTML reset link missing or different'
    assert 'Choose a new password</a>' in parts['text/html']
    return token.group(1)
def reset(c,t,token,password='NewSynthetic123'):
    return post(c,'/api/password_reset.php',{'action':'reset','token':token,'password':password},t)
oldhash=subprocess.check_output(['php','-r',"echo password_hash('OldSynthetic123', PASSWORD_DEFAULT);"],text=True)
otherhash=subprocess.check_output(['php','-r',"echo password_hash('OtherSynthetic123', PASSWORD_DEFAULT);"],text=True)
sql("DELETE FROM users WHERE email IN ('reset-test@example.test','reset-other@example.test'); DELETE FROM password_reset_limits; INSERT INTO users(full_name,email,password_hash,status) VALUES ('Synthetic Reset','reset-test@example.test','"+oldhash+"','active'),('Synthetic Other','reset-other@example.test','"+otherhash+"','active');")
uid=sql("SELECT id FROM users WHERE email='reset-test@example.test'")
first=session(); second=session(); other=session()
assert login(first,'reset-test@example.test','OldSynthetic123')[0]==200
assert login(second,'reset-test@example.test','OldSynthetic123')[0]==200
assert login(other,'reset-other@example.test','OtherSynthetic123')[0]==200
anonymous=session(); t=csrf(anonymous)
assert post(anonymous,'/api/password_reset.php',{'action':'request','email':'reset-test@example.test'})[0]==403
if mailbox.exists(): mailbox.unlink()
code,unknown=request(anonymous,t,'nobody@example.test'); assert code==200 and not mailbox.exists()
code,known=request(anonymous,t,'reset-test@example.test'); assert code==200 and known==unknown and mailbox.exists()
token=received_token(); digest=hashlib.sha256(token.encode()).hexdigest()
assert request(anonymous,t,'reset-test@example.test')[0]==200
second_token=received_token()
assert second_token != token
assert sql("SELECT COUNT(*) FROM password_reset_tokens WHERE token_hash='"+digest+"'")=='1'
assert sql("SELECT COUNT(*) FROM password_reset_tokens WHERE token_hash='"+token+"'")=='0'
assert reset(anonymous,t,token,'short')[0]==422
assert reset(anonymous,t,'0'*64)[0]==422
assert reset(anonymous,t,token)[0]==200
assert reset(anonymous,t,token)[0]==422
assert reset(anonymous,t,second_token)[0]==422
assert not getjson(first,'/api/bookings.php?list=1')['signed_in']
assert not getjson(second,'/api/bookings.php?list=1')['signed_in']
assert getjson(other,'/api/bookings.php?list=1')['signed_in']
assert login(session(),'reset-test@example.test','OldSynthetic123')[0]==401
assert login(session(),'reset-test@example.test','NewSynthetic123')[0]==200
clear_limits(); request(anonymous,t,'reset-test@example.test'); expired=received_token()
sql("UPDATE password_reset_tokens SET expires_at=UTC_TIMESTAMP()-INTERVAL 1 SECOND WHERE token_hash='"+hashlib.sha256(expired.encode()).hexdigest()+"'")
assert reset(anonymous,t,expired)[0]==422
clear_limits(); request(anonymous,t,'reset-test@example.test'); invalidated=received_token()
sql("UPDATE users SET password_hash='"+oldhash+"' WHERE id="+uid)
assert reset(anonymous,t,invalidated)[0]==422
clear_limits(); request(anonymous,t,'reset-test@example.test'); old_email_token=received_token()
sql("UPDATE users SET email='reset-updated@example.test' WHERE id="+uid)
assert reset(anonymous,t,old_email_token)[0]==422
sql("UPDATE users SET email='reset-test@example.test' WHERE id="+uid)
clear_limits(); before=int(sql("SELECT COUNT(*) FROM password_reset_tokens WHERE user_id="+uid))
for _ in range(4): assert request(anonymous,t,'reset-test@example.test')[0]==200
after=int(sql("SELECT COUNT(*) FROM password_reset_tokens WHERE user_id="+uid)); assert after-before==3,(before,after)
# VIP accounts receive reset links and lose old sessions after a password reset.
sql("DELETE FROM users WHERE email='reset-vip@example.test'; INSERT INTO users(full_name,email,password_hash,status) VALUES ('Synthetic VIP','reset-vip@example.test','"+oldhash+"','vip');")
vip=session(); assert login(vip,'reset-vip@example.test','OldSynthetic123')[0]==200
clear_limits()
if mailbox.exists(): mailbox.unlink()
code,vip_reply=request(anonymous,t,'reset-vip@example.test')
assert code==200 and vip_reply==unknown and mailbox.exists()
assert 'reset-vip@example.test' in str(email.message_from_bytes(mailbox.read_bytes()).get('To',''))
vip_token=received_token()
assert reset(anonymous,t,vip_token,'VIPNewSynthetic123')[0]==200
assert not getjson(vip,'/api/bookings.php?list=1')['signed_in']
assert login(session(),'reset-vip@example.test','VIPNewSynthetic123')[0]==200
# A token issued while VIP must stop working if the account is blocked.
clear_limits(); request(anonymous,t,'reset-vip@example.test'); blocked_token=received_token()
sql("UPDATE users SET status='blocked' WHERE email='reset-vip@example.test'")
assert reset(anonymous,t,blocked_token,'AnotherSynthetic123')[0]==422
clear_limits()
if mailbox.exists(): mailbox.unlink()
assert request(anonymous,t,'reset-vip@example.test')[1]==unknown and not mailbox.exists()
sql("UPDATE users SET status='inactive' WHERE email='reset-vip@example.test'")
clear_limits()
assert request(anonymous,t,'reset-vip@example.test')[1]==unknown and not mailbox.exists()
print('Passed: generic responses, CSRF, email, token lifecycle, VIP resets, blocked accounts, session revocation, isolation, and request limits.')

sql("DELETE FROM users WHERE email IN ('reset-test@example.test','reset-other@example.test','reset-vip@example.test'); DELETE FROM password_reset_limits;")
