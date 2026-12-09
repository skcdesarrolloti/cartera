<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__).'/app/autoload.php';

use App\Services\BillingForecastService as F;

$checks=0;
$check=static function(bool $ok,string $message) use (&$checks):void {
    if (!$ok) throw new RuntimeException($message);
    $checks++;
};
$plan=F::defaults(2026);
foreach ($plan['records'] as $date=>&$record) {
    $record['value']=1000+(int)substr($date,5)*100;
}
unset($record);
$plan['records']['2026-12']['kind']='estimate';
$plan['growth_pct']=25;
$plan['selected']='analyst';
$plan['allocation_mode']='seasonal';
$plan['close_mode']='manual';
$plan['foundation']='Meta comercial <documentada>';
$plan['observations']='Comentario & seguimiento';
$calculation=F::calculate($plan);
$budgetYear=2027;
$billingBudget=['id'=>19,'created_at'=>'2026-12-09 10:00:00','plan'=>$plan,'calculation'=>$calculation];
$h=static fn($v):string=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
$link=static fn($path,$extra):string=>$path.'?'.http_build_query($extra);
$render=static function() use (&$billingBudget,&$budgetYear,$h,$link):string {
    ob_start(); require dirname(__DIR__).'/app/Views/finanzas/partials/presupuesto_resumen_facturacion.php'; return ob_get_clean();
};
$html=$render();
$check(str_contains($html,'Versión adoptada 19')&&str_contains($html,'Presupuesto anual de facturación 2027'),'Identifica año proyectado y versión adoptada');
$check(str_contains($html,'25,00 %')&&str_contains($html,'2023, 2024, 2025'),'Meta y años completos reales, excluye estimado de estacionalidad');
preg_match_all('/<td class="budget-amount">([^<]+)<\/td>/',$html,$matches);
$check(count($matches[1])===12,'Muestra los doce meses');
$sum=0;
foreach ($matches[1] as $i=>$amount) {
    $value=(float)str_replace([ '.', ',' ],[ '', '.' ],$amount);
    $check(abs($value-$calculation['selected']['budget_months'][$i+1])<.001,'Importe guardado del mes '.($i+1));
    $sum+=$value;
}
$check(abs($sum-$calculation['selected']['annual'])<.001,'Doce meses reconcilian el total anual adoptado');
$check(str_contains($html,'Meta comercial &lt;documentada&gt;')&&str_contains($html,'Comentario &amp; seguimiento'),'Fundamento y observaciones escapados');
$check(str_contains($html,'No se suma al total')&&str_contains($html,'1 mes(es) estimado(s)'),'Aclara alcance, cierre provisional y evita doble contabilización');
$billingBudget['plan']['growth_pct']=99;
$check($render()===$html,'Lee resultado adoptado persistido, no recalcula el presupuesto con nuevos supuestos');
$billingBudget=null;
$check($render()==='','Sin presupuesto adoptado no inventa valores');
echo "OK: $checks comprobaciones del resumen anual de facturación.\n";
