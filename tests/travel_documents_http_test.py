"""Upload/download/history tests; only the named isolated local DB is allowed."""
import http.cookiejar,json,os,re,subprocess,urllib.request,urllib.parse,urllib.error,uuid
from pathlib import Path
root=Path(__file__).resolve().parents[1];cfg=json.loads(Path(os.environ['CARTERA_TEST_DB_CONFIG']).read_text(encoding='utf-8-sig'))
assert cfg['host']=='127.0.0.1' and str(cfg['port'])=='13317' and cfg['database']=='cartera_payroll_test'
env=dict(os.environ)
for k,v in {'HOST':'host','PORT':'port','USER':'user','PASS':'pass','NAME':'database'}.items():env['DB_'+k]=env['DB_'+k+'_LOCAL']=str(cfg[v])
def php(code):return subprocess.run(['C:/xampp/php/php.exe','-r',code],cwd=root,env=env,check=True,capture_output=True).stdout.decode()
def budget():return php(r'''require 'app/autoload.php';$r=new App\Repositories\BudgetAccountAnalysisRepository(App\Infrastructure\Database::connection());echo json_encode($r->versions(1,2095,'51052105'));''')
client=urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()));base='http://127.0.0.1:8789/public/finanzas/presupuesto-gestion/variables/costos-gastos/viaticos?presupuesto_anio=2095&tab=documents'
def request(url=base,data=None,headers={}):
    try:
        with client.open(urllib.request.Request(url,data=data,headers=headers))as r:return r.status,r.read(),r.headers
    except urllib.error.HTTPError as e:return e.code,e.read(),e.headers
def hidden(html,name):return re.search('name="'+name+'"[^>]*value="([^"]*)"',html)[1]
def expected(html,kind):return hidden(re.search('<form id="travel-doc-'+kind+'".*?</form>',html,re.S)[0],'document_expected')
def upload(kind,data,name,old=None,csrf=None,area='1'):
    _,html,_=request();html=html.decode();boundary='travel-'+uuid.uuid4().hex
    fields={'action':'upload_document','csrf':csrf or hidden(html,'csrf'),'area_id':area,'document_kind':kind,'document_expected':old if old is not None else expected(html,kind),'document_notes':'Corrección de prueba <con observaciones>'}
    body=b''
    for k,v in fields.items():body+=f'--{boundary}\r\nContent-Disposition: form-data; name="{k}"\r\n\r\n{v}\r\n'.encode()
    body+=f'--{boundary}\r\nContent-Disposition: form-data; name="document_pdf"; filename="{name}"\r\nContent-Type: application/pdf\r\n\r\n'.encode()+data+f'\r\n--{boundary}--\r\n'.encode()
    return request(data=body,headers={'Content-Type':'multipart/form-data; boundary='+boundary})
n=0
def check(ok,label):
    global n
    assert ok,label;n+=1
before=budget();status,html,_=request();html=html.decode();check(status==200 and 'multipart/form-data' in html,'Upload forms available');check(html.count('name="document_pdf"')==2,'Separate policy and forms uploads');old=expected(html,'policy')
p=(root/'app/Resources/viaticos/Politica_Viaticos_SKC_v2.pdf').read_bytes();f=(root/'app/Resources/viaticos/Formato_Viaticos_SKC_v2.pdf').read_bytes()
status,html,_=upload('policy',p,'Politica_corregida.pdf');check(status==200 and b'PDF guardado correctamente' in html,'Policy saves');html=html.decode();first=expected(html,'policy');check(first!=old,'New version ID');check('Corrección de prueba &lt;con observaciones&gt;' in html,'Escaped notes persisted')
status,data,headers=request(base+'&document=policy');check(status==200 and data==p and headers.get('Content-Type')=='application/pdf','Latest PDF exact bytes');check('attachment' in headers.get('Content-Disposition','') and headers.get('X-Content-Type-Options')=='nosniff','Attachment headers')
status,_,_=upload('policy',f,'Politica_segunda.pdf');check(status==200,'Replacement saves');status,data,_=request(base+'&document=policy&document_version='+first);check(status==200 and data==p,'Previous version retained');status,data,_=request(base+'&document=policy');check(data==f,'Latest upload becomes current');status,data,_=request(base.replace('2095','2094')+'&document=policy');check(data==f,'Documents shared across budget years')
status,data,_=request(base+'&document=policy&document_version=base');check(status==200 and data==p,'Bundled base retained');status,_,_=upload('policy',p,'Politica.pdf',old=first);check(status==422,'Concurrent stale replacement rejected');status,_,_=upload('policy',p,'Politica.pdf',csrf='wrong');check(status==422,'CSRF rejected');status,_,_=upload('policy',p,'Politica.pdf',area='99');check(status==422,'Wrong area rejected')
status,_,_=upload('policy',b'not a pdf','fake.pdf');check(status==422,'Fake PDF rejected');status,_,_=upload('policy',p,'policy.html');check(status==422,'Wrong extension rejected')
status,_,_=upload('form',f,'Formato_corregido.pdf');check(status==200,'Form uploads independently');status,data,_=request(base+'&document=form');check(data==f,'Independent form downloads correctly');status,_,_=request(base+'&document=form&document_version='+first);check(status==404,'Version cannot cross document types');status,_,_=request(base+'&document=../../secret');check(status==404,'Invalid type rejected')
check(budget()==before,'PDF uploads do not alter any budget versions or values');print(f'OK: {n} travel document HTTP checks')
