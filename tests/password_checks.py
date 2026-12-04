"""Local-only regression checks for opaque-password handling."""
import json,re,secrets,time
from pathlib import Path
import requests
base='http://127.0.0.1:3000/index.php'
results=[]
def call(s,method,page,data=None):
 for c in s.cookies:c.secure=False
 return s.request(method,base,params={'page':page},data=data,allow_redirects=False,timeout=15)
def token(s,page):return re.search(r'name=[\"\']csrf[\"\'][^>]*value=[\"\']([^\"\']+)',call(s,'GET',page).text).group(1)
def auth_form(s,page,data):
 r=call(s,'GET',page).text
 csrf=re.search(r'name=[\"\']csrf[\"\'][^>]*value=[\"\']([^\"\']+)',r)
 q=re.search(r'Quick human check: What is (\d+) \+ (\d+)\?',r)
 if not csrf or not q:raise RuntimeError('No CAPTCHA form fields on '+page)
 return {**data,'csrf':csrf.group(1),'human_check':str(int(q.group(1))+int(q.group(2))),'contact_note':''}
def check(name,passed,evidence):
 results.append({'test':name,'passed':bool(passed),'evidence':evidence});print(('PASS' if passed else 'FAIL')+' '+name+' — '+evidence)
s=requests.Session();marker=secrets.token_hex(6);email='edge-'+marker+'@example.invalid'
r=call(s,'POST','register',auth_form(s,'register',{'name':'Edge tester','email':email,'password':'twelve\x00chars12','confirm_password':'twelve\x00chars12'}))
check('NUL password rejected cleanly',r.status_code==422,f'HTTP {r.status_code}, not a server error')
pw='A'*72
r=call(s,'POST','register',auth_form(s,'register',{'name':'Edge tester','email':email,'password':pw,'confirm_password':pw}));check('72-byte password accepted',r.status_code==303,f'HTTP {r.status_code}')
r=call(s,'POST','logout',{'csrf':token(s,'create')})
r=call(s,'POST','login',auth_form(s,'login',{'email':email,'password':pw+'suffix'}))
check('bcrypt suffix truncation blocked',r.status_code==422,f'HTTP {r.status_code}; oversized suffix does not authenticate')
r=call(s,'POST','login',auth_form(s,'login',{'email':email,'password':pw}));check('Exact 72-byte password authenticates',r.status_code==303,f'HTTP {r.status_code}')
s2=requests.Session();email2='space-'+marker+'@example.invalid';pw2='  significant spaces  '
r=call(s2,'POST','register',auth_form(s2,'register',{'name':'Space tester','email':email2,'password':pw2,'confirm_password':pw2}));check('Whitespace password registration',r.status_code==303,f'HTTP {r.status_code}')
call(s2,'POST','logout',{'csrf':token(s2,'create')})
r=call(s2,'POST','login',auth_form(s2,'login',{'email':email2,'password':pw2.strip()}));check('Whitespace remains significant',r.status_code==422,f'HTTP {r.status_code}; trimmed password rejected')
r=call(s2,'POST','login',auth_form(s2,'login',{'email':email2,'password':pw2}));check('Exact whitespace password works',r.status_code==303,f'HTTP {r.status_code}')
Path('tests/artifacts').mkdir(exist_ok=True)
Path('tests/artifacts/password-results.json').write_text(json.dumps({'timestamp':time.strftime('%Y-%m-%dT%H:%M:%SZ',time.gmtime()),'checks':results},indent=2))
raise SystemExit(0 if all(x['passed'] for x in results) else 1)
