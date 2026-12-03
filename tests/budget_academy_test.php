<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require dirname(__DIR__).'/app/autoload.php';
require dirname(__DIR__).'/app/Services/BudgetAccountAnalysisService.php';
require dirname(__DIR__).'/app/Services/BudgetAccountAcademy.php';
require dirname(__DIR__).'/app/Services/BudgetAccountGuidance.php';
use App\Services\{BudgetAccountAnalysisService as Analysis,BudgetAccountAcademy as Academy};
$checks=0;
$check=static function(bool $ok,string $message)use(&$checks){if(!$ok)throw new RuntimeException($message);$checks++;};
$lessons=Academy::methods();
$check(array_keys($lessons)===array_keys(Analysis::METHODS),'Cada metodo disponible debe tener academia');
foreach($lessons as $lesson)foreach(['definition','use','formula','fields','example','scope'] as $field)$check(trim($lesson[$field]??'')!=='','Cada academia debe explicar definicion, campos, ejemplo y limites');
$examples=[
 'monthly'=>[['prior_amount'=>1000000,'increase_pct'=>10,'adjust_from'=>7],12600000],
 'annual'=>[['prior_amount'=>1200000],1200000],
 'quantity_monthly'=>[['quantity'=>15,'unit_price'=>70000],12600000],
 'quantity_annual'=>[['quantity'=>30,'unit_price'=>25000],750000],
 'percentage_monthly'=>[['base_amount'=>10000000,'rate_pct'=>1],1200000],
 'percentage_annual'=>[['base_amount'=>120000000,'rate_pct'=>1],1200000],
 'depreciation'=>[['asset_cost'=>135000000,'remaining_months'=>120],13500000],
];
foreach($examples as $method=>[$fields,$expected]){$plan=Analysis::defaults();$plan['foundation']='Verificacion de ejemplos de academia';$plan['rows']=[['name'=>'Ejemplo','description'=>'Soporte educativo','method'=>$method,'months'=>range(1,12)]+$fields];$result=Analysis::calculate(Analysis::validate($plan,false));$check(abs($result['annual']-$expected)<.01,'Ejemplo de academia concuerda con motor: '.$method);}
$check(Academy::isBoard('51100505','Otro nombre')&&Academy::isBoard('999','Honorarios de JUNTA DIRECTIVA')&&!Academy::isBoard('51050605','SUELDOS'),'Academia de junta corresponde solo a esa cuenta');
$check(Academy::isLegalAdvice('51102505','Otro nombre')&&Academy::isLegalAdvice('999','ASESORÍA JURÍDICA')&&!Academy::isLegalAdvice('51100505','JUNTA DIRECTIVA'),'Asesoria juridica identifica su academia especifica');
$template=Academy::boardTemplate(2042);
$check(str_contains($template,'2042')&&!str_contains($template,'[AÑO PRESUPUESTADO]'),'Modelo usa anio consultado');
$check(str_contains($template,'NO CONSTITUYE APROBACIÓN')&&str_contains($template,'Observaciones y asuntos pendientes'),'Modelo se identifica como borrador y conserva observaciones');
$guide=\App\Services\BudgetAccountGuidance::profile('51103005','ASESORIA CONTABLE');
$check($guide['key']==='accounting'&&$guide['method']==='monthly','Asesoria contable recibe guia propia y base mensual');
$check(\App\Services\BudgetAccountGuidance::profile('51959505','ASESORÍA CONTABLE')['key']==='accounting','Denominacion especifica prevalece en catalogos personalizados');
$check(\App\Services\BudgetAccountGuidance::profile('51959505','CAPACITACIÓN')['key']==='training','Capacitacion no se clasifica como bolsa generica');
$plan=Analysis::defaults();$plan['foundation']='Ejemplo basado en estructura del Excel, sin alterar archivo';$plan['rows']=[];
foreach([1367600,300000,300000,1891800] as $amount)$plan['rows'][]=['name'=>'Proveedor ilustrativo','description'=>'Honorario mensual','method'=>'monthly','prior_amount'=>$amount,'increase_pct'=>5.1,'months'=>range(1,12)];
$result=Analysis::calculate(Analysis::validate($plan,false));
$check(abs($result['annual']-48674752.8)<.01,'Total anual aplica incremento a todos los proveedores del modelo Excel');
echo "OK: $checks comprobaciones de academia y ejemplos contra el motor.\n";
