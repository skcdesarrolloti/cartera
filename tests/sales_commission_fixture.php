<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit;
require dirname(__DIR__).'/app/autoload.php';
$c=json_decode(file_get_contents(getenv('CARTERA_TEST_DB_CONFIG')),true,512,JSON_THROW_ON_ERROR);if($c['host']!=='127.0.0.1'||(int)$c['port']!==13317||$c['database']!=='cartera_payroll_test')throw new RuntimeException('Solo base aislada.');
$db=new mysqli($c['host'],$c['user'],$c['pass'],$c['database'],(int)$c['port']);$db->set_charset('utf8mb4');
foreach(['41559503'=>'COMISIONES DE VENTA','51950505'=>'COMISIONES EXTERNAS']as$code=>$name){$s=$db->prepare('INSERT INTO cuentas_catalogo(area_id,cuenta_aux,nombre,activo) SELECT 1,?,?,1 WHERE NOT EXISTS(SELECT 1 FROM cuentas_catalogo WHERE area_id=1 AND cuenta_aux=? AND activo=1)');$s->bind_param('sss',$code,$name,$code);$s->execute();}
$cat=(new App\Repositories\FinancialProjectionRepository($db))->catalog(1);$p=App\Services\MonthlyPayrollService::defaults(2131,$cat);$p['parameters']['minimum']=2000000;$p['parameters']['transport']=0.;$p['people']=[['id'=>'sales-http-employee','name'=>'Empleado sintético de prueba','role'=>'Asesor','salary'=>3000000,'days'=>30,'commission_amount'=>123,'exemption'=>'no','transport_mode'=>'no','arl'=>.522,'solidarity_override'=>0]];$p=App\Services\MonthlyPayrollService::validate($p,$cat);$repo=new App\Repositories\MonthlyPayrollRepository($db);$old=$repo->latestByYear(1,2131);for($m=1;$m<=12;$m++)$repo->append(1,2131,$m,$p,'Nómina sintética para integración de ventas',$old[$m]['id']??0);
echo "OK: doce nóminas sintéticas y cuentas de prueba.\n";
