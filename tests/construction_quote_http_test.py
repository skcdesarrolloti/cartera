"""Quotation replacement and persistence against the named isolated test database only."""
import copy,http.cookiejar,json,os,re,subprocess,urllib.request,urllib.parse,urllib.error
from pathlib import Path
root=Path(__file__).resolve().parents[1]
cfg=json.loads(Path(os.environ['CARTERA_TEST_DB_CONFIG']).read_text(encoding='utf-8-sig'))
assert cfg['host']=='127.0.0.1' and str(cfg['port'])=='13317' and cfg['database']=='cartera_payroll_test'
env=dict(os.environ)
for k,v in {'HOST':'host','PORT':'port','USER':'user','PASS':'pass','NAME':'database'}.items():env['DB_'+k]=env['DB_'+k+'_LOCAL']=str(cfg[v])
def php(code):return subprocess.run(['C:/xampp/php/php.exe','-r',code],cwd=root,env=env,check=True,capture_output=True).stdout.decode()
php(r'''require 'app/autoload.php';$db=App\Infrastructure\Database::connection();$db->query("INSERT INTO cuentas_catalogo(area_id,cuenta_aux,nombre,activo) SELECT 1,'53052005','INTERESES PRUEBA AISLADA',1 WHERE NOT EXISTS(SELECT 1 FROM cuentas_catalogo WHERE area_id=1 AND cuenta_aux='53052005')");''')
client=urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
base='http://127.0.0.1:8789/public'
route='/finanzas/presupuesto-gestion/variables/financieros/intereses?area_id=1&presupuesto_anio=2097&tab=new'
def req(path=route,data=None):
 try:
  with client.open(base+path,None if data is None else urllib.parse.urlencode(data).encode()) as r:return r.status,r.read().decode()
 except urllib.error.HTTPError as e:return e.code,e.read().decode()
def hidden(html,name):return re.search('name="'+name+'"[^>]*value="([^"]*)"',html)[1]
def state(html):return json.loads(re.search('id="interest-state">(.*?)</script>',html,re.S)[1])['config']
def send(html,config):return req(data={'area_id':1,'csrf':hidden(html,'csrf'),'expected':hidden(html,'expected'),'action':'draft','payload':json.dumps({'config':config,'foundation':'Fundamento sintético de prueba aislada','observations':'No corresponde a cotización real'})})
def proof():return json.loads(php(r"require 'app/autoload.php';$db=App\Infrastructure\Database::connection();$p=(new App\Repositories\BudgetAccountAnalysisRepository($db))->versions(1,2097,'53052005')[0]['plan'];$c=$p['interest_draft']['config']['financing_request']['construction'];echo json_encode(App\Services\ConstructionEstimateService::calculate($c));"))
checks=0
def check(ok,label):
 global checks
 assert ok,label
 checks+=1
status,html=req();check(status==200,'Test module opens')
config=state(html);config['loans_status']='none';config['owners_status']='none';config['loans']=[];config['owners']=[];config['quotes']=[];config['selected_quote']=None;config['new_start_date']=None
config.setdefault('financing_request',{})['purpose']='construction';config['financing_request']['construction']={'project':'PRUEBA AISLADA DE COTIZACIONES','source':'Datos sintéticos','scope':'new','price_year':2026,'adjustment_pct':0,'technical_pct':5,'admin_pct':8,'contingency_pct':10,'use_as_investment':False,'observations':'Observaciones generales conservadas','rows':[{'id':'replace-this-provision','chapter':'Demolición y retiro','description':'Partida sintética para reemplazo','category':'additional','location':'Prueba aislada','unit':'global','quantity':1,'unit_price':10000000,'included':True,'apply_provisions':True,'apply_admin':True,'price_basis':'provision','source':'Provisión de prueba','observations':'Fundamento original de la provisión'}]}
status,html=send(html,config);check(status==200 and 'Borrador de intereses guardado' in html,'Initial provision saves');initial_version=hidden(html,'expected')
status,html=req();config=state(html);check(proof()['known_estimate']==12300000,'Initial total includes independent percentage allowances')
quote=config['financing_request']['construction']['rows'][0];quote.update(price_basis='quote',unit_price=9000000,quote_supplier='PROVEEDOR FICTICIO SOLO PRUEBA',quote_reference='TEST-REPLACE-001',quote_date='2026-12-11',source='Cotización sintética para verificar persistencia',observations='Incluye retiro; no adicionar otra provisión. Observación con tildes y <texto>.')
status,saved=send(html,config);check(status==200 and 'Borrador de intereses guardado' in saved,'Quote replaces same line and saves');quote_version=hidden(saved,'expected')
status,reloaded=req();persisted=state(reloaded);rows=persisted['financing_request']['construction']['rows'];check(len(rows)==1,'No additional provision line appears');check(rows[0]==quote,'Amount, source, chapter, supplier, date and observations survive reload');r=proof();check(r['known_direct']==9000000 and r['known_estimate']==11070000,'Quote replaces 10 million provision with 9 million, never sums both');check(r['allowances']=={'technical_pct':450000,'admin_pct':720000,'contingency_pct':900000},'Percentage allowances recalculate from replacement amount');check(persisted['selected_quote'] is None,'Construction quote never chooses bank financing')
status,old=req(route+'&interest_version='+initial_version);check(status==200 and state(old)['financing_request']['construction']['rows'][0]['unit_price']==10000000,'Previous version retains original provision')
status,same=send(reloaded,persisted);check(status==200,'Saving replacement again succeeds');check(proof()['known_estimate']==11070000,'Repeated save does not duplicate quote or provision')
status,html=req();invalid=copy.deepcopy(state(html));invalid['financing_request']['construction']['rows'][0]['quote_reference']='';status,error=send(html,invalid);check(status==422,'Missing quote reference is rejected');check(proof()['known_estimate']==11070000,'Invalid save leaves last saved amount intact')
status,html=req();invalid=copy.deepcopy(state(html));invalid['financing_request']['construction']['rows'][0]['quote_date']='2026-02-30';check(send(html,invalid)[0]==422,'Invalid quotation date rejected')
print(f'OK: {checks} HTTP checks of quotation persistence, replacement totals, history and validation in isolated database.')
