"""Exercise date rules using two local PHP servers and an isolated test database."""
import concurrent.futures, http.cookiejar, json, os, re, subprocess, threading, time, urllib.error, urllib.parse, urllib.request

db = os.environ.get('ISLA_DATE_TEST_DB', '')
urls = [os.environ.get('ISLA_DATE_TEST_URL', '').rstrip('/'), os.environ.get('ISLA_DATE_TEST_URL_2', '').rstrip('/')]
if not re.fullmatch(r'ida_reset_test_[a-z0-9_]+', db):
    raise SystemExit('Use a disposable database named ida_reset_test_...')
for base in urls:
    parts = urllib.parse.urlparse(base)
    if parts.scheme != 'http' or parts.hostname not in ('127.0.0.1', 'localhost') or parts.path not in ('', '/'):
        raise SystemExit('Both test URLs must be local HTTP server roots')
    info=json.load(urllib.request.urlopen(base + '/__reset_test_database'))
    if info['database'] != db:
        raise SystemExit('Both test servers must use the specified disposable database')
    if info.get('smtp_host') != '127.0.0.1' or info.get('smtp_port') != int(os.environ.get('ISLA_DATE_TEST_SMTP_PORT','8026')) or info.get('smtp_auth_set') or info.get('private_mail_config') or info.get('app_env') != 'development':
        raise SystemExit('Use local test SMTP without personal credentials or config/mail.php')
if urls[0] == urls[1]: raise SystemExit('Use two PHP servers to test concurrent requests')

def sql(query):
    return subprocess.check_output(['mariadb', '-u', os.environ.get('ISLA_DATE_TEST_DB_USER', 'root'), '-N', '-B', db, '-e', query], text=True).strip()
def client(): return urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
def page(c, base, path): return c.open(base + path).read().decode()
def req(c, base, path, body=None, csrf=None, json_body=True):
    headers = {}
    if body is not None:
        headers['Content-Type'] = 'application/json' if json_body else 'application/x-www-form-urlencoded'
        data = json.dumps(body).encode() if json_body else urllib.parse.urlencode(body).encode()
    else: data = None
    if csrf: headers['X-CSRF-Token'] = csrf
    try:
        response = c.open(urllib.request.Request(base + path, data=data, headers=headers))
        return response.status, json.load(response)
    except urllib.error.HTTPError as error: return error.code, json.load(error)
def meta(html, name): return re.search(r'<meta\s+name="'+name+r'"\s+content="([^"]+)', html).group(1)
def signup(address, base):
    c=client(); token=meta(page(c,base,'/frontend/pages/Login.php'),'csrf-token')
    code, result=req(c,base,'/api/auth.php',{'action':'signup','name':'Test Customer','email':address,'password':'Synthetic123'},token)
    assert code in (200,201) and result['success'], (code,result)
    return c

def book_now(c,base,address,date):
    html=page(c,base,'/frontend/pages/Book_Now.php'); csrf=meta(html,'csrf-token'); token=meta(html,'booking-submission-token')
    return req(c,base,'/frontend/pages/Book_Now.php',{'clientName':'Test Customer','email':address,'phone':'123','guests':20,'paymentMethod':'Cash / On-site','bookingSubmissionToken':token,'weddingDate':date,'packageServiceId':1},csrf)
def legacy(c,base,address,date):
    csrf=meta(page(c,base,'/frontend/pages/Book_Now.php'),'csrf-token')
    return req(c,base,'/api/bookings.php',{'action':'create','client_name':'Test Customer','client_email':address,'wedding_date':date,'guest_count':'20','items':'[]'},csrf,False)
def cancel(c,base,id):
    csrf=meta(page(c,base,'/frontend/pages/Book_Now.php'),'csrf-token')
    return req(c,base,'/api/bookings.php',{'action':'cancel','id':id,'confirm_word':'CANCEL'},csrf,False)
def admin_login(base):
    c=client(); html=page(c,base,'/admin/pages/Admin_Login.php')
    csrf=re.search(r'name="csrf_token"\s+value="([^"]+)',html).group(1)
    data=urllib.parse.urlencode({'csrf_token':csrf,'email':'date-admin@example.test','password':'SyntheticAdmin123'}).encode()
    c.open(urllib.request.Request(base+'/admin/pages/Admin_Login.php',data=data)).read()
    code, result=req(c,base,'/api/admin_bookings.php?list=1'); assert code==200
    return c,result['csrf_token']
def admin_create(c,csrf,date,base=None):
    return req(c,base or urls[0],'/api/admin_bookings.php',{'action':'create','client_name':'Test Admin Booking','client_email':'date-admin-booking@example.test','wedding_date':date,'guest_count':'20','total_amount':'1000'},csrf,False)
def admin_status(c,csrf,id,status):
    return req(c,urls[0],'/api/admin_bookings.php',{'action':'status','id':id,'status':status},csrf,False)
def calendar(c,csrf,date,action='block'):
    return req(c,urls[0],'/api/admin_calendar_blocks.php',{'action':action,'dates':[date],'reason':'date-e2e'},csrf)

cleanup="DELETE FROM bookings WHERE client_email LIKE 'date-test-%@example.test' OR client_email='date-admin-booking@example.test'; DELETE FROM users WHERE email LIKE 'date-test-%@example.test'; DELETE FROM admin_users WHERE email='date-admin@example.test'; DELETE FROM wedding_date_blocks WHERE reason='date-e2e';"
sql(cleanup)
try:
    password_hash=subprocess.check_output(['php','-r',"echo password_hash('SyntheticAdmin123', PASSWORD_DEFAULT);"],text=True)
    sql("INSERT INTO admin_users(full_name,email,password_hash,role,status) VALUES ('Test Admin','date-admin@example.test','"+password_hash+"','admin','active')")
    a=signup('date-test-a@example.test',urls[0]); b=signup('date-test-b@example.test',urls[1]); admin, admin_csrf=admin_login(urls[0])
    first=book_now(a,urls[0],'date-test-a@example.test','2099-01-03'); assert first[0]==201, first
    first_id=first[1]['bookingId']
    assert book_now(b,urls[1],'date-test-b@example.test','2099-01-03')[0]==409
    assert legacy(b,urls[1],'date-test-b@example.test','2099-01-03')[0]==409
    assert admin_create(admin,admin_csrf,'2099-01-03')[0]==409
    assert calendar(admin,admin_csrf,'2099-01-03')[0]==409
    _,dates=req(b,urls[1],'/api/booking_dates.php'); assert '2099-01-03' in dates['dates']
    assert cancel(a,urls[0],first_id)[0]==200
    _,dates=req(b,urls[1],'/api/booking_dates.php'); assert '2099-01-03' not in dates['dates']
    second=legacy(b,urls[1],'date-test-b@example.test','2099-01-03'); assert second[0]==200,second
    assert admin_status(admin,admin_csrf,first_id,'confirmed')[0]==409
    assert cancel(b,urls[1],second[1]['booking']['id'])[0]==200
    assert admin_status(admin,admin_csrf,first_id,'confirmed')[0]==200
    assert admin_status(admin,admin_csrf,first_id,'pending')[0]==200
    assert admin_status(admin,admin_csrf,first_id,'rejected')[0]==200
    assert calendar(admin,admin_csrf,'2099-01-03')[0]==200
    assert admin_status(admin,admin_csrf,first_id,'confirmed')[0]==409
    assert calendar(admin,admin_csrf,'2099-01-03','unblock')[0]==200
    assert admin_status(admin,admin_csrf,first_id,'confirmed')[0]==200
    assert calendar(admin,admin_csrf,'2099-01-04')[0]==200
    assert legacy(b,urls[1],'date-test-b@example.test','2000-01-01')[0]==422
    assert legacy(b,urls[1],'date-test-b@example.test','2099-02-31')[0]==422
    assert legacy(b,urls[1],'date-test-b@example.test','2099-01-04')[0]==409
    assert book_now(b,urls[1],'date-test-b@example.test','2099-01-04')[0]==409
    assert admin_create(admin,admin_csrf,'2099-01-04')[0]==409
    assert admin_create(admin,admin_csrf,'2099-01-05')[0]==201
    # A saved booking without a wedding date remains supported for the admin.
    assert admin_create(admin,admin_csrf,'')[0]==201
    barrier=threading.Barrier(2)
    def run_public(): barrier.wait(); return book_now(a,urls[0],'date-test-a@example.test','2099-01-06')[0]
    def run_legacy(): barrier.wait(); return legacy(b,urls[1],'date-test-b@example.test','2099-01-06')[0]
    with concurrent.futures.ThreadPoolExecutor(max_workers=2) as pool:
        f1=pool.submit(run_public); f2=pool.submit(run_legacy); statuses=sorted([f1.result(),f2.result()])
    assert statuses in ([200,409],[201,409]), statuses
    assert sql("SELECT COUNT(*) FROM bookings WHERE wedding_date='2099-01-06' AND status NOT IN ('cancelled','rejected')")=='1'
    barrier=threading.Barrier(2)
    def run_admin_create(): barrier.wait(); return admin_create(admin,admin_csrf,'2099-01-08',urls[1])[0]
    def run_public_create(): barrier.wait(); return book_now(a,urls[0],'date-test-a@example.test','2099-01-08')[0]
    with concurrent.futures.ThreadPoolExecutor(max_workers=2) as pool:
        f1=pool.submit(run_admin_create); f2=pool.submit(run_public_create); statuses=sorted([f1.result(),f2.result()])
    assert statuses==[201,409], statuses
    assert sql("SELECT COUNT(*) FROM bookings WHERE wedding_date='2099-01-08' AND status NOT IN ('cancelled','rejected')")=='1'
    saved=admin_create(admin,admin_csrf,'2099-01-09'); assert saved[0]==201
    saved_id=saved[1]['data']['id']; assert admin_status(admin,admin_csrf,saved_id,'rejected')[0]==200
    barrier=threading.Barrier(2)
    def run_reactivate(): barrier.wait(); return admin_status(admin,admin_csrf,saved_id,'confirmed')[0]
    def run_new(): barrier.wait(); return legacy(b,urls[1],'date-test-b@example.test','2099-01-09')[0]
    with concurrent.futures.ThreadPoolExecutor(max_workers=2) as pool:
        f1=pool.submit(run_reactivate); f2=pool.submit(run_new); statuses=sorted([f1.result(),f2.result()])
    assert statuses==[200,409], statuses
    assert sql("SELECT COUNT(*) FROM bookings WHERE wedding_date='2099-01-09' AND status NOT IN ('cancelled','rejected')")=='1'
    # Hold the common advisory lock so both writers must wait before checking.
    locker=subprocess.Popen(['mariadb','-u',os.environ.get('ISLA_DATE_TEST_DB_USER','root'),'-N','-B','--unbuffered',db], stdin=subprocess.PIPE, stdout=subprocess.PIPE, text=True)
    try:
        locker.stdin.write("SELECT GET_LOCK('ida_wedding_2099-01-10', 0);\n"); locker.stdin.flush()
        assert locker.stdout.readline().strip()=='1'
        barrier=threading.Barrier(2)
        def run_waiting_admin(): barrier.wait(); return admin_create(admin,admin_csrf,'2099-01-10',urls[0])[0]
        def run_waiting_legacy(): barrier.wait(); return legacy(b,urls[1],'date-test-b@example.test','2099-01-10')[0]
        with concurrent.futures.ThreadPoolExecutor(max_workers=2) as pool:
            f1=pool.submit(run_waiting_admin); f2=pool.submit(run_waiting_legacy)
            time.sleep(0.5)
            assert not f1.done() and not f2.done(), 'A booking writer did not wait for the date lock'
            locker.stdin.write("SELECT RELEASE_LOCK('ida_wedding_2099-01-10');\n"); locker.stdin.flush()
            assert locker.stdout.readline().strip()=='1'
            assert sorted([f1.result(),f2.result()]) in ([200,409],[201,409])
    finally:
        locker.terminate(); locker.wait(timeout=5)
    # Calendar blocks and customer bookings share the date lock.
    barrier=threading.Barrier(2)
    def run_block(): barrier.wait(); return calendar(admin,admin_csrf,'2099-01-07')[0]
    def run_customer(): barrier.wait(); return legacy(b,urls[1],'date-test-b@example.test','2099-01-07')[0]
    with concurrent.futures.ThreadPoolExecutor(max_workers=2) as pool:
        f1=pool.submit(run_block); f2=pool.submit(run_customer); statuses=sorted([f1.result(),f2.result()])
    assert statuses==[200,409], statuses
    print('Passed: pending reservations, customer/admin conflicts, cancellation, reactivation, blocked dates and concurrent requests.')
finally:
    sql(cleanup)
