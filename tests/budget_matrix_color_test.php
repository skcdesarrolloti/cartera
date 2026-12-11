<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require dirname(__DIR__).'/app/autoload.php';
$accountEditorPath=static fn($code,$fallback)=>$fallback;
$h=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
$link=static fn($path,$extra=[])=>$path.'?'.http_build_query($extra);
$selectedCategory='costos-gastos';$budgetYear=2027;$analyses=[];
$missing=['value'=>null,'known'=>0.,'status'=>'sin_fuente','sources'=>[]];
$partial=['value'=>null,'known'=>100.,'status'=>'parcial','sources'=>['Nomina']];
$zero=['value'=>0.,'known'=>0.,'status'=>'calculado','sources'=>['Cero informado']];
$rows=[];
foreach(['500001'=>$missing,'500002'=>$partial,'500003'=>$zero] as $code=>$cell)$rows[]=['code'=>$code,'name'=>'Cuenta demo','parent'=>false,'months'=>array_fill(1,12,$cell),'total'=>$cell];
$matrix=['warnings'=>[],'groups'=>['costos-gastos'=>['count'=>3,'rows'=>$rows,'months'=>array_fill(1,12,$partial),'total'=>$partial]]];
ob_start();require dirname(__DIR__).'/app/Views/finanzas/partials/presupuesto_matriz.php';$html=ob_get_clean();
foreach(['budget-unfunded','budget-incomplete','budget-ready','budget-cell-missing','budget-cell-partial','Sin presupuestar','Presupuesto incompleto','Presupuestada','Los valores cero guardados cuentan como presupuestados.'] as $needle)if(!str_contains($html,$needle))throw new RuntimeException('Falta estado visual: '.$needle);
if(!preg_match('/class="budget-ready"><th scope="row">500003/',$html))throw new RuntimeException('Cero explicito no debe marcarse sin presupuesto');
echo "OK: 10 comprobaciones de estados y colores del presupuesto.\n";
