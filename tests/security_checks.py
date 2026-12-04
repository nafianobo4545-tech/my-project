"""Run against isolated localhost only: python3 tests/security_checks.py.
Creates disposable accounts/records. Does not scan university/shared infrastructure.
"""
import json, re, secrets, sys, time
from pathlib import Path
from urllib.parse import urlparse, parse_qs
import requests
BASE=sys.argv[1] if len(sys.argv)>1 else 'http://127.0.0.1:3000'
if urlparse(BASE).hostname not in ('127.0.0.1','localhost'):
    raise SystemExit('This regression suite is restricted to localhost. Use the school-approved scanner after deployment.')
results=[]
def check(name,condition,evidence):
    results.append({'test':name,'passed':bool(condition),'evidence':evidence})
    print(('PASS' if condition else 'FAIL')+' '+name+' — '+evidence)
def request(s,method,page='catalogue',data=None,**params):
    # Preview cookies are Secure for external HTTPS. This loopback-only client
    # adapts cookie transport to internal HTTP, without bypassing session checks.
    for c in s.cookies: c.secure=False
    return s.request(method,BASE+'/index.php',params={'page':page,**params},data=data,allow_redirects=False,timeout=15)
def token(s,page,**params):
    r=request(s,'GET',page,**params)
    m=re.search(r'name=["\']csrf["\'][^>]*value=["\']([^"\']+)',r.text)
    if not m: raise RuntimeError('No CSRF field on '+page+' status '+str(r.status_code))
    return m.group(1)
def auth_form(s,page,data):
    r=request(s,'GET',page)
    csrf=re.search(r'name=["\']csrf["\'][^>]*value=["\']([^"\']+)',r.text)
    challenge=re.search(r'Quick human check: What is (\d+) \+ (\d+)\?',r.text)
    if not csrf or not challenge: raise RuntimeError('No CAPTCHA form fields on '+page)
    return {**data,'csrf':csrf.group(1),'human_check':str(int(challenge.group(1))+int(challenge.group(2))),'contact_note':''}
def get_id(r): return int(parse_qs(urlparse(r.headers['Location']).query)['id'][0])
a=requests.Session(); b=requests.Session(); anon=requests.Session()
r=request(anon,'GET'); check('Public MySQL catalogue',r.status_code==200 and 'Devotions' in r.text,f'HTTP {r.status_code}; newest sample title visible')
check('Security response headers',all(h in r.headers for h in ['Content-Security-Policy','X-Content-Type-Options','Referrer-Policy']),'; '.join(h for h in r.headers if h.lower() in ['content-security-policy','x-content-type-options','referrer-policy']))
check('Session cookie flags',all(x in r.headers.get('Set-Cookie','').lower() for x in ['httponly','secure','samesite=none']),'Preview cookie HttpOnly/Secure/SameSite=None inspected')
r=request(anon,'GET','catalogue',genre='Sci-Fi',year='2023'); check('Combined genre and year search',r.status_code==200 and all(x in r.text for x in ['The Terraformers','Translation State','Some Desperate Glory']) and '>Dune<' not in r.text,f'HTTP {r.status_code}; three matching sample books, Dune absent')
r=request(anon,'GET','catalogue',q="' OR 1=1 --"); check('Search SQL injection',r.status_code==200 and 'Terraformers' not in r.text,f'HTTP {r.status_code}; injection text does not return sample records')
r=request(anon,'GET','catalogue',sort='title; DROP TABLE users'); check('Sort allowlist',r.status_code==400,f'HTTP {r.status_code}')
r=request(anon,'GET','catalogue',year='2023 OR 1=1'); check('Year validation',r.status_code==400,f'HTTP {r.status_code}')
r=request(anon,'GET','autocomplete',q='Terra'); j=r.json(); check('AJAX autocomplete',r.status_code==200 and any('Terraformers' in x['title'] for x in j['suggestions']),f"JSON suggestions={len(j['suggestions'])}")
r=request(anon,'GET','create'); check('Unauthenticated create denied',r.status_code==303 and 'page=login' in r.headers.get('Location',''),f'HTTP {r.status_code}; redirect to login')
r=request(anon,'POST','register',data={'email':'missing@example.invalid'}); check('Registration CSRF',r.status_code==403,f'HTTP {r.status_code}')
pw=secrets.token_hex(12); marker=secrets.token_hex(6); email='test-'+marker+'@example.invalid'
captcha_data={'name':'Security tester A','email':email,'password':pw,'confirm_password':pw}
wrong=auth_form(a,'register',captcha_data); wrong['human_check']='0'
r=request(a,'POST','register',data=wrong); check('Incorrect CAPTCHA rejected',r.status_code==422 and 'arithmetic check' in r.text,f'HTTP {r.status_code}')
prior=a.cookies.get('folio_session')
invalid_password_form=auth_form(a,'register',{'name':'Security tester A','email':email,'password':'short','confirm_password':'short'})
r=request(a,'POST','register',data=invalid_password_form); check('Password length validation',r.status_code==422,f'HTTP {r.status_code}')
r=request(a,'POST','register',data=invalid_password_form); check('CAPTCHA is single-use',r.status_code==422 and 'arithmetic check' in r.text,f'HTTP {r.status_code}; repeated answer rejected')
r=request(a,'POST','register',data=auth_form(a,'register',captcha_data)); check('Account registration',r.status_code==303 and 'page=create' in r.headers.get('Location',''),f'HTTP {r.status_code}')
check('Session fixation protection',a.cookies.get('folio_session')!=prior,'Session identifier rotated after registration')
csrf=token(a,'create')
book={'title':'<script>window.__folioXSS=1</script> '+marker,'author':"Author ' OR 1=1 --",'genre':'Sci-Fi','publication_year':'2023','isbn':'9780140328721','description':'<img src=x onerror="window.__folioXSS=2"> Stored as plain text.','status':'To read','rating':'','cover_style':'forest'}
r=request(a,'POST','create',data=book); check('Create CSRF',r.status_code==403,f'HTTP {r.status_code}')
r=request(a,'POST','create',data={**book,'csrf':csrf,'isbn':'12345','publication_year':'abc'}); check('Book year and ISBN validation',r.status_code==422,f'HTTP {r.status_code}')
r=request(a,'POST','create',data={**book,'csrf':csrf}); check('Create record',r.status_code==303,f'HTTP {r.status_code}')
id=get_id(r)
r=request(a,'GET','book',id=id); check('Stored XSS output escaping',r.status_code==200 and '&lt;script&gt;' in r.text and '<script>window.__folioXSS' not in r.text and '<img src=x onerror=' not in r.text,'Stored script and image payloads are escaped HTML text')
r=request(a,'GET','autocomplete',q=marker); check('AJAX JSON escaping','\\u003Cscript\\u003E' in r.text and '<script>' not in r.text,'JSON uses Unicode hex escaping for HTML-sensitive characters')
r=request(b,'POST','register',data=auth_form(b,'register',{'name':'Security tester B','email':'second-'+marker+'@example.invalid','password':pw,'confirm_password':pw})); check('Second owner registration',r.status_code==303,f'HTTP {r.status_code}')
for page in ['edit','delete']:
    r=request(b,'GET',page,id=id);check('Ownership check on '+page,r.status_code==403,f'HTTP {r.status_code}')
r=request(b,'POST','delete',id=id,data={'csrf':token(b,'create'),'confirmed':'1'});check('Cross-user POST deletion denied',r.status_code==403,f'HTTP {r.status_code}')
csrf=token(a,'edit',id=id)
r=request(a,'POST','edit',id=id,data={**book,'title':'Amended '+marker,'status':'Read','rating':'5','csrf':csrf});check('Amend record',r.status_code==303,f'HTTP {r.status_code}')
r=request(a,'GET','book',id=id);check('Amend persists in MySQL','Amended '+marker in r.text,'Updated title returned on detail page')
r=request(a,'GET','delete',id=id);check('GET delete only confirms',r.status_code==200,f'HTTP {r.status_code}; confirmation form')
r=request(a,'GET','book',id=id);check('GET deletion does not mutate',r.status_code==200,f'Book still exists: HTTP {r.status_code}')
csrf=token(a,'delete',id=id)
r=request(a,'POST','delete',id=id,data={'csrf':csrf});check('Explicit delete confirmation required',r.status_code==400,f'HTTP {r.status_code}')
r=request(a,'POST','delete',id=id,data={'csrf':csrf,'confirmed':'1'});check('Delete owned record',r.status_code==303,f'HTTP {r.status_code}')
r=request(a,'GET','book',id=id);check('Deleted record not found',r.status_code==404,f'HTTP {r.status_code}')
r=request(a,'GET','logout');check('GET logout not allowed',r.status_code==405,f'HTTP {r.status_code}')
r=request(a,'POST','logout',data={'csrf':token(a,'create')});check('POST logout',r.status_code==303,f'HTTP {r.status_code}')
r=request(a,'GET','create');check('Protected page after logout',r.status_code==303 and 'page=login' in r.headers.get('Location',''),f'HTTP {r.status_code}; redirected to sign in')
r=request(a,'POST','login',data=auth_form(a,'login',{'email':email,'password':pw}));check('Password verification login',r.status_code==303,f'HTTP {r.status_code}')
for path in ['/../config/config.local.php','/config/config.local.php','/.git/config','/router.php']:
    r=anon.get(BASE+path,timeout=15);check('Private path blocked '+path,r.status_code==404,f'HTTP {r.status_code}')
r=request(anon,'GET','../../config/config.local.php');check('Route traversal denied',r.status_code==404,f'HTTP {r.status_code}')
trap=auth_form(anon,'login',{'email':'bot@example.invalid','password':'incorrect-password'});trap['contact_note']='automated submission'
r=request(anon,'POST','login',data=trap);check('CAPTCHA honeypot rejects filled field',r.status_code==422 and 'arithmetic check' in r.text,f'HTTP {r.status_code}')
r=request(anon,'POST','login',data=auth_form(anon,'login',{'email':"' OR 1=1 --",'password':pw}));check('Login SQL injection',r.status_code==422 and 'incorrect' in r.text,f'HTTP {r.status_code}; generic authentication failure')
for _ in range(11): r=request(anon,'POST','login',data=auth_form(anon,'login',{'email':email,'password':'incorrect-password'}))
check('Login rate limiting',r.status_code==429 and 'Retry-After' in r.headers,f"HTTP {r.status_code}; Retry-After={r.headers.get('Retry-After')}")
Path('tests/artifacts').mkdir(exist_ok=True)
Path('tests/artifacts/security-results.json').write_text(json.dumps({'target':BASE,'timestamp':time.strftime('%Y-%m-%dT%H:%M:%SZ',time.gmtime()),'checks':results},indent=2))
passed=sum(r['passed'] for r in results)
print(f'{passed}/{len(results)} checks passed')
raise SystemExit(0 if passed==len(results) else 1)
