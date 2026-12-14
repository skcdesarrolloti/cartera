"""Real persistence checks against the isolated local fixture database only."""
import http.cookiejar, json, os, re, subprocess, urllib.parse, urllib.request, urllib.error
from pathlib import Path
root=Path(__file__).resolve().parents[1]
cfg_path=Path(os.environ['CARTERA_TEST_DB_CONFIG'])
cfg=json.loads(cfg_path.read_text(encoding='utf-8-sig'))
assert cfg['host']=='127.0.0.1' and str(cfg['port'])=='13317' and cfg['database']=='cartera_payroll_test'
env=dict(os.environ)
for k,v in {'HOST':'host','PORT':'port','USER':'user','PASS':'pass','NAME':'database'}.items():
    env['DB_'+k]=str(cfg[v]);env['DB_'+k+'_LOCAL']=str(cfg[v])
seed=r'''require 'tests/business_movement_forecast_test.php'; $db=App\Infrastructure\Database::connection(); $p=Forecast::defaults(2098);$p['planning_mode']='manual';$p['history']=fixture(2098);$p=Forecast::validate($p,2098);$r=Forecast::calculate($p,App\Services\BillingInflationService::defaults(2098));$repo=new App\Repositories\BusinessMovementBudgetRepository($db);$latest=$repo->versions(1,2098)[0]['id']??0;$repo->append(1,2098,$p,$r,(int)$latest,false);'''
# Imports inside required scripts do not apply to the calling compilation unit.
seed=seed.replace('Forecast::','App\\Services\\BusinessMovementForecastService::')
subprocess.run(['C:/xampp/php/php.exe','-r',seed],cwd=root,env=env,check=True,capture_output=True)
jar=http.cookiejar.CookieJar();client=urllib.request.build_opener(urllib.request.HTTPCookieProcessor(jar))
base='http://127.0.0.1:8789/public';route='/finanzas/presupuesto-gestion/variables/ingresos/negocios/proyeccion?base_year=2098'
def get(path):
    try:
        with client.open(base+path) as r:return r.status,r.read().decode()
    except urllib.error.HTTPError as e:return e.code,e.read().decode()
def post(values):
    try:
        with client.open(base+route,urllib.parse.urlencode(values).encode())as r:return r.status,r.read().decode()
    except urllib.error.HTTPError as e:return e.code,e.read().decode()
checks=0
def check(ok,label):
    global checks
    assert ok,label
    checks+=1
status,html=get(route)
check(status==200 and 'Resumen por año' in html,'Annual and monthly view loads')
check('Warning:' not in html and 'Fatal error' not in html,'No runtime errors')
check(len(re.findall('data-tab="',html))==10,'Sequential financial and operating steps with supporting tabs')
check('id="pane-statistics"' in html and 'id="mirror-body-stats-employees"' in html and 'id="statistics-updated"' in html,'Statistics are integrated into budgeting rather than another window')
check(html.index('id="pane-statistics"')<html.index('id="plan-form"'),'Statistics controls remain outside budget save form')
csrf=re.search('name="csrf" value="([^"]+)"',html)[1];expected=re.search('name="expected" value="([^"]+)"',html)[1]
payload={'csrf':csrf,'expected':expected,'area_id':1,'action':'calculate','flows[entries][mode]':'count','flows[entries][value]':240,'flows[entries][selected]':'analyst','flows[exits][mode]':'count','flows[exits][value]':96,'flows[exits][selected]':'analyst','observations':'Plan probado: captación y retención <sin ejecutar>.'}
status,calc=post(payload);check(status==200 and '240' in calc,'Calculates goals')
check('pane-forecast" aria-labelledby="tab-forecast" >' in calc,'Calculate stays on forecast tab')
check(re.search('name="expected" value="([^"]+)"',calc)[1]==expected,'Calculate does not persist')
payload['action']='adopt';status,saved=post(payload)
check(status==200 and 'Plan comercial guardado' in saved,'Real save succeeds')
version=re.search('name="expected" value="([^"]+)"',saved)[1]
check(version!=expected,'New version persisted')
status,reloaded=get(route+'&tab=monthly')
check('Plan probado: captación y retención &lt;sin ejecutar&gt;.' in reloaded,'Observations survive refresh and escape HTML')
check('value="240"' in reloaded and 'value="96"' in reloaded,'Both goals survive refresh')
check(re.search('name="expected" value="([^"]+)"',reloaded)[1]==version,'Reload reads saved version')
status,analysis=get(route+'&tab=statistics')
check(status==200 and re.search('name="expected" value="([^"]+)"',analysis)[1]==version and 'Plan probado: captación y retención &lt;sin ejecutar&gt;.' in analysis,'Opening live analysis preserves saved goals, version and observations')
status,stale=post(payload);check(status==422 and 'versión más reciente' in stale,'Concurrent stale save rejected')
payload['expected']=version;payload['csrf']='invalid';check(post(payload)[0]==422,'Rejects missing valid CSRF')
payload['csrf']=csrf;payload['area_id']=2;check(post(payload)[0]==422,'Rejects other financial area')
status,summary=get('/finanzas/presupuesto-gestion/variables/ingresos?anio=2098&presupuesto_anio=2099&vista=resumen')
check(status==200 and 'id="business-plan-summary"' in summary,'Adopted companion appears in annual income summary')
check('no se suman otra vez al total de ingresos' in summary,'Explicit anti-double-counting statement')
status,old=get(route+'&version='+version+'&tab=monthly');check(status==200 and 'Versión histórica de consulta' in old and 'name="action" value="adopt"' not in old,'History is read-only')
seed_billing=r'''require 'app/autoload.php';$db=App\Infrastructure\Database::connection();$repo=new App\Repositories\BillingForecastRepository($db);$p=App\Services\BillingForecastService::defaults(2098);$p['selected']='analyst';$p['growth_pct']=15;$p['allocation_mode']='seasonal';foreach($p['records']as$date=>&$row)$row=['value'=>100000000.+(int)substr($date,5)*1000000.,'kind'=>'real','notes'=>'Fixture aislada'];unset($row);$r=App\Services\BillingForecastService::calculate($p);$r['advanced']=App\Services\BillingAdvancedForecastService::calculate($p,$r);$repo->append(1,2098,$p,$r,(int)($repo->versions(1,2098)[0]['id']??0),true);'''
def seed_financial(code):
    subprocess.run(['C:/xampp/php/php.exe','-r',code],cwd=root,env=env,check=True,capture_output=True)
seed_financial(seed_billing)
status,current=get(route+'&tab=forecast')
payload.update({'area_id':1,'csrf':csrf,'expected':version,'planning_mode':'auto_entries','action':'calculate','expected_billing_version':re.search('name="expected_billing_version" value="([^"]+)"',current)[1]})
status,automatic=post(payload)
check(status==200 and 'id="calculated-goal-comparison"' in automatic,'Calculates required goal without analyst growth percentage')
check('id="commercial-gap-monthly"' in automatic,'Monthly billing reconciliation appears')
check('Warning:' not in automatic and 'Fatal error' not in automatic,'Automatic scenario has no runtime warnings')
payload['expected_billing_version']=re.search('name="expected_billing_version" value="([^"]+)"',automatic)[1]
payload['action']='adopt';status,adopted=post(payload)
check(status==200 and 'Plan comercial guardado' in adopted,'Persists calculated commercial plan')
auto_version=re.search('name="expected" value="([^"]+)"',adopted)[1]
status,after_reload=get(route+'&tab=monthly')
check('value="auto_entries" selected' in after_reload and 'id="commercial-gap-monthly"' in after_reload,'Automatic mode and monthly bridge survive normal refresh')
verify=r'''require 'app/autoload.php';$db=App\Infrastructure\Database::connection();$r=(new App\Repositories\BusinessMovementBudgetRepository($db))->adopted(1,2098);$b=$r['calculation']['bridge'];if(!$b['covered']||$b['remaining']>0||$b['additional_entries']<=0||$b['comparison']['entries']['growth_vs_model']<=0||count($b['months'])!==12||$b['billing_version']!==(int)(new App\Repositories\BillingForecastRepository($db))->latestAdopted(1,2098)['id'])throw new RuntimeException('Persistencia de brecha incorrecta');$financial=(new App\Repositories\BillingForecastRepository($db))->latestAdopted(1,2098)['calculation'];for($m=1;$m<=12;$m++)if($b['months'][$m]['target']!==$financial['selected']['budget_months'][$m])throw new RuntimeException('Mes no coincide con estacionalidad guardada');if($b['months'][1]['target']===$b['months'][12]['target'])throw new RuntimeException('Perdió la estacionalidad de prueba');echo 'OK';'''
proof=subprocess.run(['C:/xampp/php/php.exe','-r',verify],cwd=root,env=env,check=True,capture_output=True)
check(proof.stdout==b'OK','Database stores computed percentage, twelve months and exact billing source version')
seed_financial(seed_billing.replace("$p['growth_pct']=15","$p['growth_pct']=16"))
status,changed=get(route+'&tab=monthly')
check('La facturación de referencia cambió después de guardar este plan' in changed,'Warns when financial source changes')
old_bridge=re.search('id="commercial-gap-monthly".*?</table>',after_reload,re.S)[0]
check(old_bridge==re.search('id="commercial-gap-monthly".*?</table>',changed,re.S)[0],'Saved monthly plan remains frozen after billing changes')
payload.update({'expected':auto_version,'expected_billing_version':re.search('name="expected_billing_version" value="([^"]+)"',changed)[1]})
status,stale_billing=post(payload)
check(status==422 and 'facturación de referencia cambió' in stale_billing,'Blocks adopting a stale financial reference before recalculation')
payload.update({'planning_mode':'auto_value','capture[basis]':'average','capture[average_canon]':'7000000','action':'calculate'})
status,by_value=post(payload)
check(status==200 and 'id="capture-value-result"' in by_value,'Calculates total capture using analyst rent value')
check('Warning:' not in by_value and 'Fatal error' not in by_value,'Value scenario renders without runtime errors')
payload['expected_billing_version']=re.search('name="expected_billing_version" value="([^"]+)"',by_value)[1]
payload['action']='adopt';status,saved_value=post(payload)
check(status==200 and 'Plan comercial guardado' in saved_value,'Saves rent value scenario')
value_version=re.search('name="expected" value="([^"]+)"',saved_value)[1]
status,value_reload=get(route+'&tab=forecast')
check('value="auto_value" selected' in value_reload and 'value="7000000"' in value_reload,'Capture mode and target monthly rent survive refresh')
payload.update({'expected':value_version,'capture[basis]':'mix','capture[segments][0][name]':'Residencial <base>','capture[segments][0][canon]':'2000000','capture[segments][0][share]':'50','capture[segments][1][name]':'Mayor canon','capture[segments][1][canon]':'7000000','capture[segments][1][share]':'50','action':'calculate'})
status,mixed=post(payload)
check(status==200 and 'Residencial &lt;base&gt;' in mixed,'Calculates segmented mix and escapes its labels')
payload['action']='adopt';status,saved_mix=post(payload)
check(status==200 and 'id="capture-segment-monthly"' in saved_mix,'Persists monthly segment detail')
mix_version=re.search('name="expected" value="([^"]+)"',saved_mix)[1]
status,mix_reload=get(route+'&tab=monthly')
check('id="capture-segment-monthly"' in mix_reload and 'value="mix" selected' in mix_reload,'Mix and twelve-month detail survive reload')
mix_proof=r'''require 'app/autoload.php';$db=App\Infrastructure\Database::connection();$r=(new App\Repositories\BusinessMovementBudgetRepository($db))->adopted(1,2098);$b=$r['calculation']['bridge'];$p=$r['plan'];if($p['capture']['basis']!=='mix'||count($p['capture']['segments'])!==2||count($b['capture']['segments'])!==2||!$b['covered']||$b['remaining']>0)throw new RuntimeException('Mezcla no persistida');for($m=1;$m<=12;$m++){if($b['selected']['entries']['months_count'][$m]!==array_sum(array_column(array_map(fn($s)=>['n'=>$s['months_count'][$m]],$b['capture']['segments']),'n')))throw new RuntimeException('Mes no cuadra');}echo 'OK';'''
proof=subprocess.run(['C:/xampp/php/php.exe','-r',mix_proof],cwd=root,env=env,check=True,capture_output=True)
check(proof.stdout==b'OK','Database contains both segments and reconciling monthly units')
payload.update({'expected':mix_version,'capture[segments][0][share]':'60'})
status,invalid_mix=post(payload)
check(status==422 and 'deben sumar 100' in invalid_mix,'Rejects mix above 100% before saving')
check(re.search(r'name="capture\[segments\]\[0\]\[share\]"[^>]*value="60"',invalid_mix) is not None,'Invalid form retains entered shares for correction')
status,unchanged=get(route)
check(re.search('name="expected" value="([^"]+)"',unchanged)[1]==mix_version,'Invalid mix does not overwrite saved version')
print(f'OK: {checks} comprobaciones HTTP de guardado, recarga, historial y resumen anual.')
