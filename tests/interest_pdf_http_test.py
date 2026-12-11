"""Only the isolated local test database and HTTP service may be used."""
import os,json,re,urllib.request,urllib.parse,urllib.error,http.cookiejar,io,hashlib
from pathlib import Path
from reportlab.pdfgen import canvas
cfg=json.loads(Path(os.environ['CARTERA_TEST_DB_CONFIG']).read_text(encoding='utf-8-sig'))
assert cfg['host']=='127.0.0.1' and str(cfg['port'])=='13317' and cfg['database']=='cartera_payroll_test'
base='http://127.0.0.1:8789/public';path='/finanzas/presupuesto-gestion/variables/financieros/intereses?presupuesto_anio=2093'
client=urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
def request(path=path,data=None,headers={}):
 try:
  with client.open(urllib.request.Request(base+path,data=data,headers=headers))as r:return r.status,r.read(),r.headers
 except urllib.error.HTTPError as e:return e.code,e.read(),e.headers
def hidden(html,key):return re.search('name="'+key+'"[^>]*value="([^"]*)"',html)[1]
def state(html):return json.loads(re.search('id="interest-state">(.*?)</script>',html,re.S)[1])['config']
status,raw,_=request();html=raw.decode();csrf=hidden(html,'csrf');expected=hidden(html,'expected');config=state(html)
pdf=io.BytesIO();c=canvas.Canvas(pdf);y=760
for line in ['LEASING FINANCIERO','Valor financiado $ 1.000,00','Fecha Capital Intereses','01/02/2093 $500,00 $10,00','01/03/2093 $500,00 $5,00']:
 c.drawString(40,y,line);y-=22
c.save();pdf=pdf.getvalue();checks=0
def check(ok,label):
 global checks
 assert ok,label;checks+=1
def upload(pdf,token=csrf,year=2093):
 boundary='----InterestPdfTestBoundary';parts=[]
 for k,v in {'csrf':token,'area_id':'1','expected':expected,'action':'extract_pdf'}.items():parts.append(f'--{boundary}\r\nContent-Disposition: form-data; name="{k}"\r\n\r\n{v}\r\n'.encode())
 parts.append(f'--{boundary}\r\nContent-Disposition: form-data; name="quotation_pdf"; filename="Leasing.pdf"\r\nContent-Type: application/pdf\r\n\r\n'.encode()+pdf+b'\r\n');parts.append(f'--{boundary}--\r\n'.encode())
 return request(path.replace('2093',str(year)),b''.join(parts),{'Content-Type':'multipart/form-data; boundary='+boundary})
status,raw,_=upload(pdf);result=json.loads(raw);check(status==200 and result['ok'],'PDF upload and extraction succeeds');q=result['quote']
check(q['detected_rows']==2 and q['balance']==1000 and q['product_type']=='leasing_financial','Builds lease amount and exact schedule');doc=q['document_id']
status,download,headers=request(path+'&document='+str(doc));check(status==200 and hashlib.sha256(download).digest()==hashlib.sha256(pdf).digest(),'Exact original can be downloaded');check(headers['X-Content-Type-Options']=='nosniff','PDF served as private attachment')
check(request(path.replace('2093','2092')+'&document='+str(doc))[0]==404,'Cannot access source through a different year')
check(upload(pdf,'bad-token')[0]==422,'PDF upload validates CSRF');check(upload(b'Not a PDF')[0]==422,'Rejects disguised non-PDF')
check(state(request()[1].decode())==config,'Uploading does not change any saved draft, choice or budget')
q.update(id='pdf-lease',interest_treatment='finance',option_amount=100,option_date='2093-03-01',asset_description='Maquinaria de prueba',pdf_reviewed=False)
config.update(loans_status='none',owners_status='none',quotes=[q],selected_quote='pdf-lease',new_start_date='2093-01-01')
def save(action):
 return request(data=urllib.parse.urlencode({'csrf':csrf,'area_id':1,'expected':expected,'action':action,'payload':json.dumps({'config':config,'foundation':'Prueba aislada de leasing con soporte PDF','observations':'Observación conservada con su soporte original'})}).encode())
check(save('apply')[0]==422,'Requires reviewing extracted PDF before applying')
q['pdf_reviewed']=True;status,raw,_=save('apply');check(status==200,'Reviewed lease can be saved and applied');expected=hidden(raw.decode(),'expected')
saved=state(request()[1].decode());check(saved['quotes'][0]['document_id']==doc and saved['quotes'][0]['asset_description']=='Maquinaria de prueba' and saved['quotes'][0]['option_amount']==100,'Source, type, asset and purchase option survive reload')
status,summary,_=request('/finanzas/presupuesto-gestion/variables/financieros?presupuesto_anio=2093&vista=resumen');check(b'15,00' in summary and b'53052005' in summary,'Only 15 interest reaches annual account, not 1000 principal or extra option')
status,raw,_=upload(pdf);second=json.loads(raw)['quote']['document_id'];check(second!=doc and request(path+'&document='+str(doc))[1]==pdf,'New upload preserves original support')
print(f'OK: {checks} comprobaciones HTTP de PDF, leasing, soporte, guardado y resumen.')
