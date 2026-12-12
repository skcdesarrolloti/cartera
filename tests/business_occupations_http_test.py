"""Run only against the isolated database/server required by the existing HTTP suite."""
import runpy, re, subprocess
ns = runpy.run_path(__file__.replace('business_occupations_http_test.py', 'business_movement_http_test.py'))
get, post, check = ns['get'], ns['post'], ns['check']
status, before = get(ns['route'])
expected = re.search('name="expected" value="([^"]+)"', before)[1]
billing_version = re.search('name="expected_billing_version" value="([^"]+)"', before)[1]
status, proposal = get(ns['route']+'&scenario=occupations&tab=monthly')
check(status == 200 and 'id="occupation-monthly-plan"' in proposal, 'Opens the separate occupation proposal')
check('Warning:' not in proposal and 'Fatal error' not in proposal, 'Occupation view has no PHP errors')
check(re.search('name="expected" value="([^"]+)"', proposal)[1] == expected, 'Preparing a scenario does not save it')
payload = {'csrf': ns['csrf'], 'expected': expected, 'area_id': 1, 'planning_mode': 'occupations',
           'capture[basis]': 'average', 'capture[average_canon]': '2000000',
           'flows[entries][mode]': 'count', 'flows[entries][value]': '240',
           'flows[entries][selected]': 'analyst', 'expected_billing_version': billing_version,
           'observations': 'Ocupaciones: normal + adicionales <prueba>', 'action': 'calculate'}
status, calculated = post(payload)
check(status == 200 and 'Ocupaciones: escenario normal + esfuerzo adicional' in calculated, 'Calculates without requiring departure form fields')
check(re.search('name="expected" value="([^"]+)"', calculated)[1] == expected, 'Calculate leaves the saved plan intact')
payload['action'] = 'adopt'
status, saved = post(payload)
check(status == 200 and 'Plan comercial guardado' in saved, 'Saves the occupation plan')
version = re.search('name="expected" value="([^"]+)"', saved)[1]
status, reloaded = get(ns['route']+'&tab=monthly')
check('id="occupation-monthly-plan"' in reloaded and 'Ocupaciones: normal + adicionales &lt;prueba&gt;' in reloaded, 'Monthly values and notes survive reload')
check(re.search('name="expected" value="([^"]+)"', reloaded)[1] == version, 'Reload preserves saved version')
status, summary = get('/finanzas/presupuesto-gestion/variables/ingresos?anio=2098&presupuesto_anio=2099&vista=resumen')
block = summary.split('id="business-plan-summary"',1)[1].split('</section>',1)[0]
check('Desocupaciones' not in block and 'Saldo contratos' not in block, 'Annual companion shows only occupations')
proof = r'''require 'app/autoload.php';$db=App\Infrastructure\Database::connection();$r=(new App\Repositories\BusinessMovementBudgetRepository($db))->adopted(1,2098);$b=$r['calculation']['bridge'];if($r['plan']['planning_mode']!=='occupations'||(float)$r['plan']['capture']['average_canon']!==2000000.||count($b['months'])!==12||!$b['covered']||$b['avoided_exits']!==0)throw new RuntimeException('Invalid occupation snapshot');if(abs(array_sum(array_column($b['months'],'entries_contribution'))-$b['contribution'])>.01)throw new RuntimeException('Annual mismatch');echo 'OK';'''
result = subprocess.run(['C:/xampp/php/php.exe','-r',proof], cwd=ns['root'], env=ns['env'], capture_output=True, check=True)
check(result.stdout == b'OK', 'Database stores canon, twelve months and matching annual contribution')
print('OK: occupation proposal, save, reload and annual summary verified locally.')
