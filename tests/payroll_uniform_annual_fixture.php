<?php
declare(strict_types=1);
use App\Services\MonthlyPayrollService as Payroll;
require __DIR__.'/payroll_uniform_annual_test.php';
$file=getenv('CARTERA_TEST_DB_CONFIG');if(!$file||!is_file($file))throw new RuntimeException('Falta configuración de prueba aislada.');
$cfg=json_decode(file_get_contents($file),true,512,JSON_THROW_ON_ERROR);
if($cfg['host']!=='127.0.0.1'||(int)$cfg['port']!==13317||$cfg['database']!=='cartera_payroll_test')throw new RuntimeException('Solo base temporal local.');
$db=new mysqli($cfg['host'],$cfg['user'],$cfg['pass'],$cfg['database'],(int)$cfg['port']);$db->set_charset('utf8mb4');
$code='51055105';$name='DOTACIONES';$s=$db->prepare('SELECT id FROM cuentas_catalogo WHERE area_id=1 AND cuenta_aux=? AND activo=1');$s->bind_param('s',$code);$s->execute();
if(!$s->get_result()->num_rows){$s=$db->prepare('INSERT INTO cuentas_catalogo(area_id,cuenta_aux,nombre,activo)VALUES(1,?,?,1)');$s->bind_param('ss',$code,$name);$s->execute();}
$actual=(new \App\Repositories\FinancialProjectionRepository($db))->catalog(1);
$seed=Payroll::defaults(2117,$actual);$seed['parameters']['minimum']=1750905;$seed['parameters']['previous_minimum']=1750905;$seed['parameters']['transport']=249095;
$person=$uniformPlan['people'][0];$person['name']='Funcionario sintético de prueba';$person['employment_start']='2115-01-01';$person['salary_mode']='directo';$person['salary']=1750905;$person['solidarity_override']=0.;$person['commission_pending']=false;$person['commission_amount']=0.;$person['arl']=.522;$seed['people']=[$person];
$seed=Payroll::validate($seed,$actual);$repo=new \App\Repositories\MonthlyPayrollRepository($db);$latest=$repo->latestByYear(1,2117);
for($m=1;$m<=12;$m++)$repo->append(1,2117,$m,$seed,'Escenario sintético aislado de dotación anual',$latest[$m]['id']??0);
echo "Preparadas doce nóminas sintéticas de 2117.\n";
