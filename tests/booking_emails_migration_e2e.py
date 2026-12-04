"""Migration compatibility test; requires a disposable database without email jobs."""
import http.cookiejar, json, os, re, subprocess, urllib.error, urllib.parse, urllib.request
url=os.environ.get('ISLA_EMAIL_MIGRATION_URL','').rstrip('/')
db=os.environ.get('ISLA_EMAIL_MIGRATION_DB','')
parts=urllib.parse.urlparse(url)
if not re.fullmatch(r'ida_reset_test_[a-z0-9_]+',db) or parts.scheme!='http' or parts.hostname not in ('localhost','127.0.0.1') or parts.path not in ('','/'):
    raise SystemExit('Use a local test server and disposable ida_reset_test_... database')
info=json.load(urllib.request.urlopen(url+'/__reset_test_database'))
if info['database']!=db or info['smtp_host']!='127.0.0.1' or info.get('smtp_auth_set') or info.get('private_mail_config') or info.get('app_env')!='development':
    raise SystemExit('Use a disposable database and local SMTP without credentials')
def sql(q): return subprocess.check_output(['mariadb','-u',os.environ.get('ISLA_EMAIL_TEST_DB_USER','root'),'-N','-B',db,'-e',q],text=True).strip()
def req(c,path,body=None,csrf=None):
    headers={}; data=None
    if body is not None: data=urllib.parse.urlencode(body).encode();headers['Content-Type']='application/x-www-form-urlencoded'
    if csrf: headers['X-CSRF-Token']=csrf
    try:
        r=c.open(urllib.request.Request(url+path,data=data,headers=headers));return r.status,json.load(r)
    except urllib.error.HTTPError as e:return e.code,json.load(e)
assert sql("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='booking_email_jobs'")=='0', 'Test database must not contain the migration'
cleanup="DELETE FROM bookings WHERE client_email='migration-mail@example.test'; DELETE FROM admin_users WHERE email='migration-admin@example.test';"
sql(cleanup)
try:
    password=subprocess.check_output(['php','-r',"echo password_hash('SyntheticAdmin123',PASSWORD_DEFAULT);"],text=True)
    sql("INSERT INTO admin_users(full_name,email,password_hash,role,status) VALUES ('Test Admin','migration-admin@example.test','"+password+"','admin','active')")
    c=urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
    page=c.open(url+'/admin/pages/Admin_Login.php').read().decode(); token=re.search(r'name="csrf_token"\s+value="([^"]+)',page).group(1)
    data=urllib.parse.urlencode({'csrf_token':token,'email':'migration-admin@example.test','password':'SyntheticAdmin123'}).encode()
    c.open(urllib.request.Request(url+'/admin/pages/Admin_Login.php',data=data)).read()
    code,listing=req(c,'/api/admin_bookings.php?list=1'); assert code==200 and listing['success']; csrf=listing['csrf_token']
    code,created=req(c,'/api/admin_bookings.php',{'action':'create','client_name':'Synthetic Client','client_email':'migration-mail@example.test','wedding_date':'2099-08-20','guest_count':'20','total_amount':'1000'},csrf)
    assert code==201,created; id=created['data']['id']
    code,result=req(c,'/api/admin_bookings.php',{'action':'status','id':id,'status':'confirmed'},csrf)
    assert code==503 and 'migration' in result['message'].lower(), result
    assert sql('SELECT status FROM bookings WHERE id='+str(id))=='pending'
    print('Existing booking listing and creation work; approval reports missing migration without changing the booking.')
finally:
    sql(cleanup)
