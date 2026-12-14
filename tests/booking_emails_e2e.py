"""Booking email tests. Run only with a disposable DB and local test SMTP."""
import concurrent.futures, datetime, email, email.policy, email.utils, http.cookiejar, json, os, re, subprocess, time, urllib.error, urllib.parse, urllib.request
from pathlib import Path
from zoneinfo import ZoneInfo

base=os.environ.get('ISLA_EMAIL_TEST_URL','').rstrip('/')
fail_base=os.environ.get('ISLA_EMAIL_FAILURE_URL','').rstrip('/')
db=os.environ.get('ISLA_EMAIL_TEST_DB','')
mailbox=Path(os.environ.get('ISLA_EMAIL_TEST_MAILBOX','/tmp/isla-tests/mailbox.eml'))
smtp_port=int(os.environ.get('ISLA_EMAIL_TEST_SMTP_PORT','8026'))
if not re.fullmatch(r'ida_reset_test_[a-z0-9_]+',db): raise SystemExit('Use a disposable database named ida_reset_test_...')
for url, expected_port in [(base,smtp_port),(fail_base,int(os.environ.get('ISLA_EMAIL_FAILURE_PORT','8027')))]:
    parts=urllib.parse.urlparse(url)
    if parts.scheme!='http' or parts.hostname not in ('127.0.0.1','localhost') or parts.path not in ('','/'):
        raise SystemExit('Use local HTTP test servers only')
    info=json.load(urllib.request.urlopen(url+'/__reset_test_database'))
    if info['database']!=db or info['smtp_host']!='127.0.0.1' or info['smtp_port']!=expected_port or info.get('smtp_auth_set') or info.get('private_mail_config') or info.get('app_env')!='development':
        raise SystemExit('Test server must use the disposable database and local SMTP')
if base==fail_base: raise SystemExit('The failure server must be separate')

def sql(q): return subprocess.check_output(['mariadb','-u',os.environ.get('ISLA_EMAIL_TEST_DB_USER','root'),'-N','-B',db,'-e',q],text=True).strip()
def client(): return urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
def page(c,base,path): return c.open(base+path).read().decode()
def request(c,base,path,body=None,csrf=None):
    headers={}; data=None
    if body is not None: data=urllib.parse.urlencode(body).encode(); headers['Content-Type']='application/x-www-form-urlencoded'
    if csrf: headers['X-CSRF-Token']=csrf
    try:
        r=c.open(urllib.request.Request(base+path,data=data,headers=headers)); return r.status,json.load(r)
    except urllib.error.HTTPError as e: return e.code,json.load(e)
def worker():
    env=os.environ.copy()
    for key in ('SMTP_USERNAME','SMTP_PASSWORD','SMTP_FROM_NAME','APP_ENV'):
        env.pop(key,None)
    env.update({'DB_NAME':db,'DB_USER':os.environ.get('ISLA_EMAIL_TEST_DB_USER','root'),
        'APP_PUBLIC_URL':base,'SMTP_HOST':'127.0.0.1','SMTP_PORT':str(smtp_port),'SMTP_ENCRYPTION':'none','SMTP_FROM':'reset@example.test','BOOKING_REMINDER_DAYS':'7,1'})
    return subprocess.check_output(['php','scripts/send_booking_emails.php'],env=env,text=True).strip()
def contents():
    msg=email.message_from_bytes(mailbox.read_bytes(),policy=email.policy.default)
    return str(msg.get('Subject','')),msg.get_body(preferencelist=('plain',)).get_content()
def set_brand(c,csrf,name,image):
    payload=json.dumps({'settings':{'site_name':name}}).encode()
    req=urllib.request.Request(base+'/api/homepage_content.php',data=payload,headers={'Content-Type':'application/json','X-CSRF-Token':csrf})
    assert json.load(c.open(req))['success']
    boundary='isla-branding-test-boundary'
    data=(f'--{boundary}\r\nContent-Disposition: form-data; name="action"\r\n\r\nupload_logo\r\n'
          f'--{boundary}\r\nContent-Disposition: form-data; name="logo"; filename="logo.png"\r\nContent-Type: image/png\r\n\r\n').encode()+image+f'\r\n--{boundary}--\r\n'.encode()
    req=urllib.request.Request(base+'/api/homepage_content.php',data=data,headers={'Content-Type':'multipart/form-data; boundary='+boundary,'X-CSRF-Token':csrf})
    result=json.load(c.open(req)); assert result['success'],result
    return result['logo_path']
def check_brand(name,image,subject_text,logo_path):
    msg=email.message_from_bytes(mailbox.read_bytes(),policy=email.policy.default)
    assert str(msg['Subject'])=='Your '+name+' '+subject_text
    display_name,from_address=email.utils.parseaddr(str(msg['From']))
    assert display_name==name and from_address=='reset@example.test'
    plain=msg.get_body(preferencelist=('plain',)).get_content()
    html=msg.get_body(preferencelist=('html',)).get_content()
    assert 'Synthetic Client' in plain and 'Synthetic Client' in html
    logo_url=base+'/'+logo_path.lstrip('/')
    assert logo_url in html
    assert urllib.request.urlopen(logo_url).read()==image
    assert 'cid:site-logo' not in html
    assert base+'/' in plain
    return html
def create(c,csrf,date,address):
    code,result=request(c,base,'/api/admin_bookings.php',{'action':'create','client_name':'Synthetic Client','client_email':address,'wedding_date':date,'guest_count':'20','total_amount':'1000'},csrf)
    assert code==201,result
    return result['data']['id']
def status(c,csrf,id,status,origin=None):
    return request(c,origin or base,'/api/admin_bookings.php',{'action':'status','id':id,'status':status,'confirm_word':'CANCEL'},csrf)

today=datetime.datetime.now(ZoneInfo('Asia/Manila')).date()
seven=(today+datetime.timedelta(days=7)).isoformat(); one=(today+datetime.timedelta(days=1)).isoformat(); later=(today+datetime.timedelta(days=30)).isoformat(); lockdate=(today+datetime.timedelta(days=40)).isoformat()
cleanup="DELETE FROM bookings WHERE client_email LIKE 'mail-test-%@example.test'; DELETE FROM admin_users WHERE email='mail-test-admin@example.test';"
sql(cleanup)
uploaded=[]
try:
    pwd=subprocess.check_output(['php','-r',"echo password_hash('SyntheticAdmin123', PASSWORD_DEFAULT);"],text=True)
    sql("INSERT INTO admin_users(full_name,email,password_hash,role,status) VALUES ('Synthetic Admin','mail-test-admin@example.test','"+pwd+"','admin','active')")
    c=client(); html=page(c,base,'/admin/pages/Admin_Login.php'); login_token=re.search(r'name="csrf_token"\s+value="([^"]+)',html).group(1)
    data=urllib.parse.urlencode({'csrf_token':login_token,'email':'mail-test-admin@example.test','password':'SyntheticAdmin123'}).encode()
    c.open(urllib.request.Request(base+'/admin/pages/Admin_Login.php',data=data)).read()
    code,data=request(c,base,'/api/admin_bookings.php?list=1'); assert code==200,data; csrf=data['csrf_token']
    html=page(client(),base,'/frontend/pages/Book_Now.php')
    assert 'Your booking request has been received.' in html and 'Your Wedding Booking is Confirmed!' not in html
    first_image=Path('images/logo/isla_de_amor.png').read_bytes()
    first_logo_path=set_brand(c,csrf,'Test Garden & <Joy>',first_image)
    uploaded.append(first_logo_path)
    pending=create(c,csrf,seven,'mail-test-7@example.test')
    assert sql('SELECT COUNT(*) FROM booking_email_jobs WHERE booking_id='+str(pending))=='0'
    worker(); assert sql('SELECT COUNT(*) FROM booking_email_jobs WHERE booking_id='+str(pending))=='0'
    code,result=status(c,csrf,pending,'confirmed'); assert code==200 and result['emailStatus']=='sent',result
    subject,body=contents(); assert 'booking is confirmed' in subject and seven in body
    assert 'Test Garden &amp; &lt;Joy&gt;' in check_brand('Test Garden & <Joy>',first_image,'booking is confirmed',first_logo_path)
    assert sql("SELECT COUNT(*) FROM booking_email_jobs WHERE booking_id="+str(pending)+" AND kind='confirmation' AND status='sent'")=='1'
    assert status(c,csrf,pending,'confirmed')[0]==200
    assert sql("SELECT COUNT(*) FROM booking_email_jobs WHERE booking_id="+str(pending)+" AND kind='confirmation'")=='1'
    sql("INSERT INTO payments(booking_id,amount,payment_method,status,notes) VALUES ("+str(pending)+",'500.00','GCash','pending','Synthetic payment email test')")
    payment_id=sql("SELECT id FROM payments WHERE booking_id="+str(pending)+" ORDER BY id DESC LIMIT 1")
    code,result=request(c,base,'/api/admin_payments.php',{'action':'status','id':payment_id,'status':'paid'},csrf)
    assert code==200 and result['email_status']=='sent',result
    subject,body=contents()
    assert subject=='Payment verified for your Test Garden & <Joy> booking' and 'PHP 500.00' in body
    assert 'PHP 500.00 remains outstanding' in body
    assert sql("SELECT COUNT(*) FROM booking_email_jobs WHERE payment_id="+payment_id+" AND kind='payment_verified' AND status='sent'")=='1'
    code,result=request(c,base,'/api/admin_payments.php',{'action':'status','id':payment_id,'status':'paid'},csrf)
    assert code==200 and result['email_status']=='sent',result
    assert sql("SELECT COUNT(*) FROM booking_email_jobs WHERE payment_id="+payment_id+" AND kind='payment_verified'")=='1'
    sql("INSERT INTO payments(booking_id,amount,payment_method,status,notes) VALUES ("+str(pending)+",'500.00','GCash','pending','Synthetic full-payment email test')")
    full_payment_id=sql("SELECT id FROM payments WHERE booking_id="+str(pending)+" ORDER BY id DESC LIMIT 1")
    code,result=request(c,base,'/api/admin_payments.php',{'action':'status','id':full_payment_id,'status':'paid'},csrf)
    assert code==200 and result['email_status']=='sent',result
    subject,body=contents()
    assert subject=='Your Test Garden & <Joy> booking is fully paid'
    assert 'Your wedding booking is now fully paid' in body
    second_image=Path('images/logo/logo.png').read_bytes()
    second_logo_path=set_brand(c,csrf,'New Wedding Name',second_image)
    uploaded.append(second_logo_path)
    worker(); subject,body=contents(); assert 'reminder' in subject and seven in body
    assert 'Your booking is fully paid.' in body
    assert 'remains outstanding' not in body
    assert 'New Wedding Name' in check_brand('New Wedding Name',second_image,'wedding reminder',second_logo_path)
    assert sql("SELECT COUNT(*) FROM booking_email_jobs WHERE booking_id="+str(pending)+" AND kind='reminder' AND status='sent' AND reminder_days=7")=='1'
    worker(); assert sql("SELECT COUNT(*) FROM booking_email_jobs WHERE booking_id="+str(pending)+" AND kind='reminder'")=='1'
    # Two workers must not deliver the same pending job twice.
    sql("UPDATE booking_email_jobs SET status='pending',attempts=0,sent_at=NULL,next_attempt_at=NULL WHERE booking_id="+str(pending)+" AND kind='reminder'")
    with concurrent.futures.ThreadPoolExecutor(max_workers=2) as pool:
        runs=[pool.submit(worker),pool.submit(worker)]
        for run in runs: run.result()
    assert sql("SELECT attempts FROM booking_email_jobs WHERE booking_id="+str(pending)+" AND kind='reminder'")=='1'
    # A stale sending job must not be changed while another sender holds its lock.
    job_id=sql("SELECT id FROM booking_email_jobs WHERE booking_id="+str(pending)+" AND kind='reminder'")
    sql("UPDATE booking_email_jobs SET status='sending', last_attempt_at=UTC_TIMESTAMP()-INTERVAL 20 MINUTE WHERE id="+job_id)
    locker=subprocess.Popen(['mariadb','-u',os.environ.get('ISLA_EMAIL_TEST_DB_USER','root'),'-N','-B','--unbuffered',db],stdin=subprocess.PIPE,stdout=subprocess.PIPE,text=True)
    try:
        locker.stdin.write("SELECT GET_LOCK('ida_email_"+job_id+"',0);\n"); locker.stdin.flush()
        assert locker.stdout.readline().strip()=='1'
        worker()
        assert sql('SELECT status FROM booking_email_jobs WHERE id='+job_id)=='sending'
        locker.stdin.write("SELECT RELEASE_LOCK('ida_email_"+job_id+"');\n"); locker.stdin.flush()
        assert locker.stdout.readline().strip()=='1'
    finally:
        locker.terminate(); locker.wait(timeout=5)
    worker(); assert sql('SELECT status FROM booking_email_jobs WHERE id='+job_id)=='sent'
    # The failed SMTP path must not roll back the booking approval.
    soon=create(c,csrf,one,'mail-test-1@example.test')
    code,result=status(c,csrf,soon,'confirmed',fail_base); assert code==200 and result['emailStatus']=='queued',result
    assert sql('SELECT status FROM bookings WHERE id='+str(soon))=='confirmed'
    assert sql("SELECT status FROM booking_email_jobs WHERE booking_id="+str(soon)+" AND kind='confirmation'")=='pending'
    # Simulate a previously missed 7-day reminder: the 1-day reminder replaces it.
    event_id=sql("SELECT status_event_id FROM booking_email_jobs WHERE booking_id="+str(soon)+" AND kind='confirmation'")
    sql("INSERT INTO booking_email_jobs(booking_id,event_key,kind,status_event_id,reminder_days,wedding_date) VALUES ("+str(soon)+",'test-older-reminder','reminder',"+event_id+",7,'"+one+"'); UPDATE booking_email_jobs SET next_attempt_at=NULL WHERE booking_id="+str(soon))
    worker()
    assert sql("SELECT status FROM booking_email_jobs WHERE booking_id="+str(soon)+" AND kind='confirmation'")=='sent'
    assert sql("SELECT status FROM booking_email_jobs WHERE event_key='test-older-reminder'")=='cancelled'
    assert sql("SELECT COUNT(*) FROM booking_email_jobs WHERE booking_id="+str(soon)+" AND kind='reminder' AND status='sent' AND reminder_days=1")=='1'
    subject,body=contents()
    assert 'wedding reminder' in subject and 'PHP 1,000.00 remains outstanding' in body
    # Reconfirming on the same reminder date creates a reminder for the new confirmation.
    assert status(c,csrf,soon,'cancelled')[0]==200
    assert status(c,csrf,soon,'confirmed')[1]['emailStatus']=='sent'
    worker()
    assert sql("SELECT COUNT(*) FROM booking_email_jobs WHERE booking_id="+str(soon)+" AND kind='reminder' AND status='sent' AND reminder_days=1")=='2'
    newlywed=create(c,csrf,later,'mail-test-newlywed@example.test')
    assert status(c,csrf,newlywed,'confirmed')[0]==200
    wedding_day=(today-datetime.timedelta(days=1)).isoformat()
    sql("UPDATE bookings SET wedding_date='"+wedding_day+"' WHERE id="+str(newlywed))
    worker()
    subject,body=contents()
    assert subject=='Congratulations on your wedding!' and wedding_day in body
    assert sql("SELECT COUNT(*) FROM booking_email_jobs WHERE booking_id="+str(newlywed)+" AND kind='congratulations' AND status='sent'")=='1'
    # A cancelled booking must not send its queued confirmation.
    cancelled=create(c,csrf,later,'mail-test-cancel@example.test')
    assert status(c,csrf,cancelled,'confirmed',fail_base)[1]['emailStatus']=='queued'
    code,result=status(c,csrf,cancelled,'cancelled')
    assert code==200 and result['emailStatus']=='sent',result
    subject,body=contents()
    assert subject=='Your New Wedding Name booking was cancelled'
    assert 'has been cancelled by our team' in body
    assert sql("SELECT COUNT(*) FROM booking_email_jobs WHERE booking_id="+str(cancelled)+" AND kind='cancellation' AND status='sent'")=='1'
    sql('UPDATE booking_email_jobs SET next_attempt_at=NULL WHERE booking_id='+str(cancelled)); worker()
    assert sql("SELECT status FROM booking_email_jobs WHERE booking_id="+str(cancelled)+" AND kind='confirmation'")=='cancelled'
    code,result=status(c,csrf,cancelled,'confirmed'); assert code==200 and result['emailStatus']=='sent'
    assert sql("SELECT COUNT(*) FROM booking_email_jobs WHERE booking_id="+str(cancelled)+" AND kind='confirmation'")=='2'
    # A sender waits for an in-progress status change and rechecks the result.
    race=create(c,csrf,lockdate,'mail-test-race@example.test')
    assert status(c,csrf,race,'confirmed',fail_base)[1]['emailStatus']=='queued'
    sql('UPDATE booking_email_jobs SET next_attempt_at=NULL WHERE booking_id='+str(race))
    locker=subprocess.Popen(['mariadb','-u',os.environ.get('ISLA_EMAIL_TEST_DB_USER','root'),'-N','-B','--unbuffered',db],stdin=subprocess.PIPE,stdout=subprocess.PIPE,text=True)
    try:
        locker.stdin.write('START TRANSACTION; SELECT status FROM bookings WHERE id='+str(race)+' FOR UPDATE;\n'); locker.stdin.flush()
        assert locker.stdout.readline().strip()=='confirmed'
        with concurrent.futures.ThreadPoolExecutor(max_workers=1) as pool:
            task=pool.submit(worker); time.sleep(0.5)
            assert not task.done(), 'Sender did not wait for the booking status lock'
            locker.stdin.write("UPDATE bookings SET status='cancelled' WHERE id="+str(race)+"; COMMIT; SELECT 'done';\n"); locker.stdin.flush()
            assert locker.stdout.readline().strip()=='done'
            task.result()
        assert sql("SELECT status FROM booking_email_jobs WHERE booking_id="+str(race)+" AND kind='confirmation'")=='cancelled'
    finally:
        locker.terminate(); locker.wait(timeout=5)
    _,bookings=request(c,base,'/api/admin_bookings.php?list=1')
    row=next(x for x in bookings['bookings'] if int(x['id'])==cancelled); assert row['confirmationEmailStatus']=='sent',row
    print('Passed: branded confirmation, payment verification, balance reminders, post-wedding congratulations, admin branding, retries, cancellation and deduplication.')
finally:
    sql(cleanup)
    for path in uploaded:
        if re.fullmatch(r'images/logo/site-logo-[a-f0-9]{24}\.png',path): Path(path).unlink(missing_ok=True)
