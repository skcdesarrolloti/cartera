<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require dirname(__DIR__).'/app/autoload.php';
$checks=0;$check=static function($ok,$message)use(&$checks){if(!$ok)throw new RuntimeException($message);$checks++;};
$render=static function(array $snapshots,?string $category='costos-gastos'):string{
    $payrollSnapshots=$snapshots;$selectedCategory=$category;$budgetYear=2037;
    $h=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');$link=static fn($p,$a)=>$p.'?'.http_build_query($a);
    ob_start();require dirname(__DIR__).'/app/Views/finanzas/partials/presupuesto_cobertura_nomina.php';return ob_get_clean();
};
$snap=[1=>['id'=>9,'plan'=>['people'=>[['name'=>'Prueba']]]],10=>['id'=>4,'plan'=>['people'=>[['name'=>'Prueba']]]],2=>['id'=>6,'plan'=>['people'=>[]]]];
$html=$render($snap);$check(str_contains($html,'2/12 meses'),'Solo enero y octubre tienen funcionarios; version vacia no cubre febrero');
$check(str_contains($html,'Febrero, Marzo, Abril, Mayo, Junio, Julio, Agosto, Septiembre, Noviembre, Diciembre'),'Lista explicita de meses sin nomina');
$check(str_contains($html,'workspace=copy')&&str_contains($html,'anio=2037'),'Enlace abre copia del anio correcto');
foreach(range(1,12)as$m)$snap[$m]=['id'=>$m+10,'plan'=>['people'=>[['name'=>'Prueba']]]];
$html=$render($snap);$check(str_contains($html,'12/12 meses')&&str_contains($html,'alert-success'),'Doce guardados se distinguen de faltantes');
$check(str_contains($html,'comisiones o dotación')&&str_contains($html,'pueden seguir parciales'),'No confunde cobertura con calculos completos');
$check($render($snap,'ingresos')===''&&$render($snap,'financieros')==='','No atribuye cuentas de ingreso o financieras a nomina');
$check(str_contains($render([]),'0/12 meses'),'Anualidad sin funcionarios no se marca cubierta');
echo "OK: $checks comprobaciones de cobertura real mensual de nomina.\n";
