"""HTTP persistence and annual summary checks, restricted to the isolated test database."""
import http.cookiejar,json,os,re,subprocess,urllib.request,urllib.parse,urllib.error
from pathlib import Path
root=Path(__file__).resolve().parents[1];cfg=json.loads(Path(os.environ['CARTERA_TEST_DB_CONFIG']).read_text(encoding='utf-8-sig'))
assert cfg['host']=='127.0.0.1' and str(cfg['port'])=='13317' and cfg['database']=='cartera_payroll_test'
env=dict(os.environ)
for k,v in {'HOST':'host','PORT':'port','USER':'user','PASS':'pass','NAME':'database'}.items():env['DB_'+k]=env['DB_'+k+'_LOCAL']=str(cfg[v])
def php(code):return subprocess.run(['C:/xampp/php/php.exe','-r',code],cwd=root,env=env,check=True,capture_output=True).stdout.decode()
php(r'''require 'app/autoload.php';$db=App\Infrastructure\Database::connection();$db->query("INSERT INTO cuentas_catalogo(area_id,cuenta_aux,nombre,activo) SELECT 1,'51052105','VIATICOS PRUEBA AISLADA',1 WHERE NOT EXISTS(SELECT 1 FROM cuentas_catalogo WHERE area_id=1 AND cuenta_aux='51052105')");$repo=new App\Repositories\BudgetAccountAnalysisRepository($db);$p=App\Services\BudgetAccountAnalysisService::defaults();$p['foundation']='Presupuesto anterior sintético';$p['rows']=[['name'=>'Anterior','description'=>'Prueba aislada','method'=>'monthly','prior_amount'=>20,'increase_pct'=>0,'participation_pct'=>100,'adjust_from'=>1,'payment_frequency'=>'monthly','months'=>range(1,12)]];$p=App\Services\BudgetAccountAnalysisService::validate($p,false,false,'51052105');$repo->append(1,2095,'51052105',$p,(int)($repo->versions(1,2095,'51052105')[0]['id']??0));''')
client=urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()));base='http://127.0.0.1:8789/public';route='/finanzas/presupuesto-gestion/variables/costos-gastos/viaticos?presupuesto_anio=2095'
def req(path=route,data=None):
    try:
        with client.open(base+path,None if data is None else urllib.parse.urlencode(data).encode())as r:return r.status,r.read().decode()
    except urllib.error.HTTPError as e:return e.code,e.read().decode()
def hidden(html,name):return re.search('name="'+name+'"[^>]*value="([^"]*)"',html)[1]
def state(html):return json.loads(re.search('id="travel-state">(.*?)</script>',html,re.S)[1])['config']
n=0
def check(ok,label):
    global n
    assert ok,label;n+=1
status,html=req();check(status==200 and 'travel-form' in html,'Module opens');check('Warning:' not in html and 'Fatal error' not in html,'No PHP errors');check(len(re.findall('data-travel-tab="',html))==6,'Six tabs')
c=state(html);check(c['trips']==[] and c['status']=='pending','No example trip invented')
items={k:{'quantity':0,'unit_price':None,'included':True} for k in ['breakfast','lunch','dinner','standard','executive','urban','other','air','land','fuel','tolls','parking','sea','additional']}
items['lunch']={'quantity':3,'unit_price':40000,'included':True};c['status']='included';c['trips']=[{'id':'http-trip','month':4,'name':'Funcionario de prueba','area':'Comercial','destination':'Destino sintético','objective':'Visita de prueba','nature':'occasional','journeys':2,'travelers':1,'items':items,'observations':'Nota por viaje <con soporte>'}]
payload={'area_id':1,'csrf':hidden(html,'csrf'),'expected':hidden(html,'expected'),'action':'draft'}
def send(action,c,observations='Observación guardada <de prueba>'):
    payload['action']=action;payload['payload']=json.dumps({'config':c,'foundation':'Planeación de viáticos sintética','observations':observations});return req(data=payload)
status,draft=send('draft',c);check(status==200 and 'Borrador guardado' in draft,'Draft persisted');payload['expected']=hidden(draft,'expected');status,reload=req();check(state(reload)['trips'][0]['items']['lunch']['unit_price']==40000,'Tariff survives reload');check('Observación guardada &lt;de prueba&gt;' in reload,'Escaped observations survive reload')
saved_id=payload['expected']
annual=php(r'''require 'app/autoload.php';$r=new App\Repositories\BudgetAccountAnalysisRepository(App\Infrastructure\Database::connection());$p=$r->versions(1,2095,'51052105')[0]['plan'];echo App\Services\BudgetAccountAnalysisService::calculate($p)['annual'];''');check(float(annual)==240,'Draft preserves previous annual')
status,applied=send('apply',c);check(status==200 and 'Presupuesto guardado y aplicado' in applied,'Published budget persisted');payload['expected']=hidden(applied,'expected');status,reload=req();check(state(reload)['trips'][0]['observations']=='Nota por viaje <con soporte>','Trip notes persist');
actual=json.loads(php(r'''require 'app/autoload.php';$d=App\Infrastructure\Database::connection();$repo=new App\Repositories\BudgetAccountAnalysisRepository($d);$a=$repo->latestByYear(1,2095);$cat=(new App\Repositories\FinancialProjectionRepository($d))->catalog(1);$rules=(new App\Repositories\AccountMatrixReadRepository($d))->rules(1);$m=(new App\Services\BudgetAccountMatrixService())->build($cat,$rules,[],2095,$a);foreach($m['groups']['costos-gastos']['rows']as$r)if($r['code']==='51052105')echo json_encode($r);'''))
check(actual['months']['4']['value']==240000 and actual['total']['value']==240000,'April and annual summary match');check(all(actual['months'][str(m)]['value']==0 for m in range(1,13)if m!=4),'Other eleven months explicitly zero')
status,summary=req('/finanzas/presupuesto-gestion/variables/costos-gastos?presupuesto_anio=2095&vista=resumen');check(status==200 and 'Presupuestar viáticos' in summary and '240.000,00' in summary,'HTML summary links and amount')
status,redir=req('/finanzas/presupuesto-gestion/variables/costos-gastos?presupuesto_anio=2095&cuenta=51052105');check(status==200 and 'travel-form' in redir,'Account opens dedicated module')
stale=dict(payload);stale['expected']=saved_id;status,_=req(data=stale);check(status==422,'Stale version rejected')
bad=dict(payload);bad['csrf']='invalid';status,_=req(data=bad);check(status==422,'CSRF rejected')
bad=dict(payload);bad['area_id']=99;status,_=req(data=bad);check(status==422,'Wrong area rejected')
c['trips'][0]['items']['lunch']['unit_price']=50000;status,newdraft=send('draft',c);check(status==200,'New draft edits persisted');payload['expected']=hidden(newdraft,'expected');
annual=php(r'''require 'app/autoload.php';$r=new App\Repositories\BudgetAccountAnalysisRepository(App\Infrastructure\Database::connection());echo App\Services\BudgetAccountAnalysisService::calculate($r->versions(1,2095,'51052105')[0]['plan'])['annual'];''');check(float(annual)==240000,'Later draft does not replace applied values')
status,hist=req(route+'&travel_version='+saved_id);check(status==200 and 'Versión histórica' in hist,'History read-only');
print(f'OK: {n} travel HTTP checks')
