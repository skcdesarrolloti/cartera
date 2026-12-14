"""Frozen handoff persistence, isolated fixture database only."""
import runpy,re,subprocess,urllib.parse,urllib.request,urllib.error,json
ns=runpy.run_path('tests/business_occupations_http_test.py')
# The occupations test exposes helpers through its imported namespace.
ctx=ns['ns'];get,post=ctx['get'],ctx['post'];route=ctx['route'];client=ctx['client'];base=ctx['base'];env=ctx['env'];root=ctx['root']
status,html=get(route+'&tab=overview');assert status==200
assert 'id="pane-overview" aria-labelledby="tab-overview" >' in html
form=re.search(r'<form method="post" id="commercial-control-form">(.*?)</form>',html,re.S)[1]
values=dict(re.findall(r'name="([^"]+)" value="([^"]*)"',form));values.update(action='save_control',control_observations='Seguimiento comercial <conservar>')
probe=r"""require 'app/autoload.php';$db=App\Infrastructure\Database::connection();$m=(new App\Repositories\BusinessMovementBudgetRepository($db))->versions(1,2098)[0];$b=(new App\Repositories\BillingForecastRepository($db))->latestAdopted(1,2098);echo json_encode([$m,$b]);"""
def source():return subprocess.run(['C:/xampp/php/php.exe','-r',probe],cwd=root,env=env,capture_output=True,check=True).stdout
before=source();status,saved=post(values);assert status==200 and 'Control comercial guardado.' in saved
identifier=re.search(r'control_pdf=(\d+)',saved)[1]
assert source()==before,'Control save changes neither movement sources nor billing'
status,loaded=get(route+'&tab=overview');assert status==200 and 'Seguimiento comercial &lt;conservar&gt;' in loaded
assert re.search(r'control_pdf=(\d+)',loaded)[1]==identifier
with client.open(base+route+'&control_pdf='+identifier)as response:
 pdf=response.read();assert response.headers['Content-Type']=='application/pdf';assert 'attachment;' in response.headers['Content-Disposition']
 assert pdf.startswith(b'%PDF-1.4') and pdf.count(b'/Type /Page ')==3
assert post(values)[0]==422,'Stale control version rejected'
form=re.search(r'<form method="post" id="commercial-control-form">(.*?)</form>',loaded,re.S)[1]
new=dict(re.findall(r'name="([^"]+)" value="([^"]*)"',form));new.update(action='save_control',control_observations='Segunda entrega')
invalid=dict(new,csrf='bad');assert post(invalid)[0]==422
invalid=dict(new,area_id='2');assert post(invalid)[0]==422
invalid=dict(new,control_billing_version='0');assert post(invalid)[0]==422
status,second=post(new);assert status==200
assert source()==before
with client.open(base+route+'&control_pdf='+identifier)as response:assert response.read()==pdf,'Old export remains unchanged'
assert get(route+'&control_pdf=999999999')[0]==404
print('OK: sequential view, independent control versions, twelve months, observations, frozen PDF and source preservation.')
