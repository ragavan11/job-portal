"""End-to-end workflow against an isolated, disposable local database."""
import http.cookiejar
import os
import re
import secrets
import socket
import subprocess
import tempfile
import time
import urllib.error
import urllib.parse
import urllib.request
from pathlib import Path

ROOT = Path(__file__).resolve().parent
PASSWORD = secrets.token_hex(14)


class Browser:
    def __init__(self, base):
        self.base = base
        self.opener = urllib.request.build_opener(
            urllib.request.ProxyHandler({}),
            urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
        self.token = None

    def request(self, page, fields=None, expected=200):
        data = None if fields is None else urllib.parse.urlencode(fields).encode()
        try:
            response = self.opener.open(self.base + page, data=data, timeout=5)
        except urllib.error.HTTPError as exc:
            response = exc
        with response:
            text = response.read().decode()
            assert response.status == expected, (page, response.status, text[:350])
            assert 'Fatal error' not in text and 'Warning:' not in text, text[:300]
        token = re.search('name="token" value="([a-f0-9]+)"', text)
        if token:
            self.token = token[1]
        return text

    def post(self, action, id=0, expected=200, **kwargs):
        return self.request("action.php", dict(token=self.token,action=action,id=id,**kwargs), expected)

    def register(self, name, role):
        self.request("login.php")
        page = self.post("register", name=name, email=name+"@example.test", password=PASSWORD, role=role)
        assert "Dashboard" in page
        return self


def exercise(url):
    guest = Browser(url)
    assert 'Find your next role' in guest.request("")
    guest.request("dashboard.php",expected=403)
    guest.request("JobPortal.sql",expected=404)
    guest.request("action.php",{"action":"publish"},403)
    employer = Browser(url).register("Studio","employer")
    assert 'New listing' in employer.request('listing.php')
    job = dict(title="BI Analyst",location="Madurai",industry="Finance",kind="Full-time",
               salary=34000,description="Build reports.",deadline="2099-05-30")
    assert "BI Analyst" in employer.post("publish",**job)
    job['title']="SQL Analyst"
    assert "SQL Analyst" in employer.post("publish",1,**job)
    assert 'SQL Analyst' in guest.request("searchJob.php?location=Madurai&industry=Finance&kind=Full-time")
    assert 'SQL Analyst' not in guest.request('findJobs.php?location=London')
    assert 'Studio' in guest.request('searchCompany.php?q=Stud')
    assert 'SQL Analyst' in guest.request('companyDetails.php?id=2')
    print("PASS registration, posting, editing, job and company search")
    candidate = Browser(url).register("Priya","seeker")
    candidate.post("publish",expected=403,**job)
    assert 'Remove saved job' in candidate.post('save',1)
    assert 'SQL Analyst' in candidate.request('dashboard.php')
    assert 'SQL Analyst' not in candidate.post('unsave',1)
    assert "Application submitted" in candidate.post('apply',1,note='Built a dashboard.')
    candidate.post('apply',1,expected=409,note='Duplicate')
    assert 'Good process' in candidate.post('review',2,review='Good process')
    print("PASS save, unsave, apply, duplicate prevention and review")
    other = Browser(url).register("Other","employer")
    other.post("status",1,expected=403,status='Hired')
    other.post("close",1,expected=403)
    assert "Priya" not in other.request("reports.php?format=csv")
    assert 'Shortlisted' in employer.post('status',1,status='Shortlisted')
    assert 'Shortlisted' in candidate.request('dashboard.php')
    assert 'Shortlisted' in candidate.request('reports.php?format=csv')
    assert 'Closed' in employer.post('close',1)
    assert 'SQL Analyst' not in guest.request('')
    candidate.post('apply',1,expected=409,note='Closed')
    employer.post('reopen',1)
    assert 'SQL Analyst' in guest.request('')
    print("PASS ownership, reporting, job closure and reopening")
    candidate.post('logout')
    candidate.request('dashboard.php',expected=403)
    candidate.request('login.php')
    assert 'Shortlisted' in candidate.post('login',email='priya@example.test',password=PASSWORD)
    admin=Browser(url)
    admin.request('login.php')
    assert 'Priya' in admin.post('login',email='admin@example.test',password=PASSWORD)
    assert 'SQL Analyst' in admin.request("reports.php?format=csv")
    print("PASS session renewal, sign-in and administrator export")


def main():
    with tempfile.TemporaryDirectory() as tmp:
        env=dict(os.environ, PORTAL_MAIL_MODE='', PORTAL_DSN="sqlite:"+str(Path(tmp)/'test.sqlite'))
        if os.getenv('PORTAL_TEST_MYSQL') == '1':
            # Use only a newly-created empty test schema provided by the runner.
            env.update(PORTAL_DSN='mysql:host=127.0.0.1;dbname=portal_test;charset=utf8mb4',
                       PORTAL_USER='portal_test',PORTAL_PASSWORD=os.environ['PORTAL_TEST_PASSWORD'])
        subprocess.run(['php','setup.php','admin','admin@example.test'], cwd=ROOT,check=True,
                       env=dict(env,PORTAL_ADMIN_PASSWORD=PASSWORD))
        with socket.socket() as sock:
            sock.bind(('127.0.0.1',0))
            addr="127.0.0.1:"+str(sock.getsockname()[1])
        with subprocess.Popen(['php','-d','display_errors=1','-S',addr,'router.php'],cwd=ROOT,env=env) as server:
            try:
                for attempt in range(50):
                    try:
                        with socket.create_connection(('127.0.0.1',int(addr.split(':')[1])),timeout=.2):
                            break
                    except OSError:
                        time.sleep(.1)
                exercise("http://"+addr+"/")
                # A separate server mode tests mail without contacting any mail service.
            finally:
                server.terminate()
                server.wait(timeout=5)
        outbox=Path(tmp)/'mail'
        outbox.mkdir(mode=0o700)
        env.update(PORTAL_MAIL_MODE='test',PORTAL_TEST_OUTBOX=str(outbox))
        with subprocess.Popen(['php','-S',addr,'router.php'],cwd=ROOT,env=env) as server:
            try:
                for attempt in range(50):
                    try:
                        with socket.create_connection(('127.0.0.1',int(addr.split(':')[1])),timeout=.2):
                            break
                    except OSError:
                        time.sleep(.1)
                person=Browser("http://"+addr+"/")
                person.request("login.php")
                email="demo-recovery@example.test"
                person.post("register",name="Demo",role="seeker",email=email,password=PASSWORD)
                person.request('dashboard.php',expected=403)
                def code(kind):
                    return next(outbox.glob(kind+'-*.txt')).read_text().splitlines()[2]
                person.post('useCode',purpose='verify',email=email,code=code('verify'))
                person.post('login',email=email,password=PASSWORD)
                other=Browser("http://"+addr+"/")
                other.request("login.php")
                other.post('requestCode',email=email,purpose='reset')
                newpass=secrets.token_hex(12)
                payload=dict(email=email,purpose='reset',new_password=newpass,code=code('reset'))
                other.post('useCode',**payload)
                other.post('useCode',expected=422,**payload)
                person.request('dashboard.php',expected=403)
                other.post('login',email=email,password=PASSWORD,expected=401)
                assert 'Dashboard' in other.post('login',email=email,password=newpass)
                print('PASS email verification, one-time reset and old session invalidation')
            finally:
                server.terminate()


if __name__=="__main__":
    main()
