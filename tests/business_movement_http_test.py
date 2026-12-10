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
seed=r'''require 'tests/business_movement_forecast_test.php'; $db=App\Infrastructure\Database::connection(); $p=Forecast::defaults(2098);$p['history']=fixture(2098);$p=Forecast::validate($p,2098);$r=Forecast::calculate($p,App\Services\BillingInflationService::defaults(2098));$repo=new App\Repositories\BusinessMovementBudgetRepository($db);$latest=$repo->versions(1,2098)[0]['id']??0;$repo->append(1,2098,$p,$r,(int)$latest,false);'''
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
check(len(re.findall('data-tab="',html))==6,'Six organized tabs')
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
status,stale=post(payload);check(status==422 and 'versión más reciente' in stale,'Concurrent stale save rejected')
payload['expected']=version;payload['csrf']='invalid';check(post(payload)[0]==422,'Rejects missing valid CSRF')
payload['csrf']=csrf;payload['area_id']=2;check(post(payload)[0]==422,'Rejects other financial area')
status,summary=get('/finanzas/presupuesto-gestion/variables/ingresos?anio=2098&presupuesto_anio=2099&vista=resumen')
check(status==200 and 'id="business-plan-summary"' in summary,'Adopted companion appears in annual income summary')
check('no se suman otra vez al total de ingresos' in summary,'Explicit anti-double-counting statement')
status,old=get(route+'&version='+version+'&tab=monthly');check(status==200 and 'Versión histórica de consulta' in old and 'name="action" value="adopt"' not in old,'History is read-only')
print(f'OK: {checks} comprobaciones HTTP de guardado, recarga, historial y resumen anual.')
