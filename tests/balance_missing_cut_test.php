<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') { http_response_code(404); exit; }
require dirname(__DIR__).'/app/autoload.php';
use App\Services\BalanceSnapshotAvailability as A;
use App\Services\BalanceChartService as C;
$checks=0;
$check=static function($ok,$message) use (&$checks) { if (!$ok) throw new RuntimeException($message);$checks++; };
$check(A::pending(['1105'=>0.,'2105'=>0.],11,10,false),'Noviembre con ceros después de carga de octubre es pendiente');
$check(!A::pending(['1105'=>0.],11,11,false),'Conserva cero de corte cargado');
$check(!A::pending(['1105'=>0.],11,10,true),'Conserva cero confirmado por SIMI');
$check(!A::pending(['1105'=>100.,'2105'=>-100.],11,10,false),'No confunde valores que netean cero con ausencia');
$check(!A::pending(['1105'=>0.],11,0,false),'Sin evidencia de corte no elimina ceros históricos');
$check(A::pending([],11,10,false),'Fotografía vacía sigue ausente');
$charts=(new C())->yearlyCuts([2026=>[11=>['values'=>[]]]],2026,11,[11=>'Nov'],false);
$check($charts['rows'][4]['activo_total']===null&&!$charts['rows'][4]['available'],'Gráficas mantienen hueco, no barra cero');
$selectedYear=2026;$selectedMonth=11;$selectedCompareYear=2025;$selectedAreaId=1;$selectedIncomeProfile='niif';
$monthLabels=[10=>'Oct',11=>'Nov',12=>'Dic'];
$balanceSourceYear='sin_datos';$balanceSourceCompareYear='anual';$balanceSourceMonthCompareYear=12;
$balanceSummary=['total_year'=>0.,'total_compare_year'=>2161084878.69];
$balanceChartSnapshots=[2026=>[10=>['values'=>['1105'=>2939843728.02]],11=>['values'=>[]]]];
$h=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');$url=static fn($path)=>'/'.$path;$monthlyBalanceUrl='/monthly';
ob_start();require dirname(__DIR__).'/app/Views/finanzas/estados_financieros/balance_sin_datos.php';$html=ob_get_clean();
$check(str_contains($html,'Sin datos')&&str_contains($html,'2.161.084.878,69'),'Identifica ausencia y conserva comparativo real');
$check(substr_count($html,'No calculable')===2&&!str_contains($html,'-100,00%'),'No informa caída ficticia del 100 %');
$check(str_contains($html,'Consultar Oct 2026')&&str_contains($html,'mes=10'),'Orienta al último corte sin cambiar el mes seleccionado');
echo "OK: $checks comprobaciones de cortes pendientes y comparación de balance.\n";
