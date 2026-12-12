"""Persistence and source-isolation checks on the existing isolated HTTP fixture only."""
import runpy, re, subprocess
ns=runpy.run_path(__file__.replace('business_occupation_scenarios_http_test.py','business_occupations_http_test.py'))
get,post,check=ns['get'],ns['post'],ns['check']
status,page=get(ns['ns']['route']+'&tab=monthly')
expected=re.search('name="expected" value="([^"]+)"',page)[1]
check('id="occupation-scenario-table"' in page,'Separate scenario table is available')
payload=dict(ns['payload']);payload.update({'expected':expected,'action':'save_scenarios','capture[scenarios_present]':'1','capture[scenarios][0][name]':'Revisión comercial','capture[scenarios][0][date]':'2026-12-12','capture[scenarios][0][count]':'75','capture[scenarios][0][canon]':'3000000','capture[scenarios][0][months]':'4','capture[scenarios][0][notes]':'Ajuste de promedio y permanencia <prueba>'})
status,saved=post(payload)
check(status==200 and 'Escenarios anuales guardados' in saved,'Saves annual scenarios explicitly')
version=re.search('name="expected" value="([^"]+)"',saved)[1]
check(version!=expected,'Stores a new review version')
status,reloaded=get(ns['ns']['route']+'&tab=monthly')
check('Ajuste de promedio y permanencia &lt;prueba&gt;' in reloaded and 'value="3000000"' in reloaded and 'value="4"' in reloaded,'Canon, months and notes survive reload')
proof=r'''require 'app/autoload.php';$db=App\Infrastructure\Database::connection();$repo=new App\Repositories\BusinessMovementBudgetRepository($db);$latest=$repo->versions(1,2098)[0];$adopted=$repo->adopted(1,2098);$s=$latest['calculation']['occupation_scenarios'][0];if($latest['adopted']||$latest['plan']['edit_kind']!=='scenarios'||$s['contribution']!=900000000||$latest['plan']['capture']['scenarios'][0]['months']!=4)throw new RuntimeException('Scenario persistence failed');if($latest['calculation']['bridge']['contribution']!=$adopted['calculation']['bridge']['contribution'])throw new RuntimeException('Changed monthly plan');echo 'OK';'''
result=subprocess.run(['C:/xampp/php/php.exe','-r',proof],cwd=ns['ns']['root'],env=ns['ns']['env'],capture_output=True,check=True)
check(result.stdout==b'OK','Server preserves scenario calculation without replacing the calendar or adopted plan')
payload['expected']=version;payload['capture[scenarios][0][months]']='13';status,invalid=post(payload)
check(status==422,'Rejects more than twelve average months')
status,unchanged=get(ns['ns']['route']);check(re.search('name="expected" value="([^"]+)"',unchanged)[1]==version,'Invalid entry does not replace saved review')
print('OK: annual scenario fields, versions and calendar isolation verified over HTTP.')
