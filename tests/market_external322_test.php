<?php
use App\Services\ExternalSales322 as E;
foreach(['DistrictCoverage','InventoryStrategy','ExternalSales322'] as $class)require_once __DIR__."/../app/Services/$class.php";
$case=['clase'=>'externa','id_caso'=>'A','fecha'=>'2026-05-01','codigo_inmueble'=>123,'ref'=>'a','vendedor'=>'otra','razon'=>'Venta'];
$closed=['lineas'=>[['linea'=>'venta','conciliacion'=>['externas'=>1]]],'ventas_por_conciliar'=>[$case,$case,['clase'=>'pendiente','id_caso'=>'B']+$case]];
$u=['ref'=>'a','codigo_inmueble'=>123,'intervalos'=>[['inicio'=>'2026-04-01','fin'=>'2026-05-01']],'promocion'=>['desde'=>'2026-04-01','hasta'=>'2026-05-01','leads'=>0,'cotizaciones'=>6,'visitas'=>1,'calidad'=>['leads'=>['estado'=>'completo'],'cotizaciones'=>['estado'=>'parcial'],'visitas'=>['estado'=>'completo']]]];
$run=static fn($units)=>E::rows($closed,['corte'=>['fecha'=>'2026-11-30','ventana_desde'=>'2026-01-01'],'inmuebles'=>$units],'2026-01-01','2026-11-30')['out'];
$a=$run([$u]);
if(count($a)!==1||$a[0][8]!=30||$a[0][12]!==0||$a[0][16]!==null||$a[0][18]!==1)throw new Exception('Conciliación');
$u['promocion']['hasta']='2026-06-01';
if($run([$u])[0][18]!==null||$run([$u,$u])[0][8]!==null)throw new Exception('Ciclo o referencia ambiguos');
$u['promocion']['hasta']='2026-05-01';
$u['promocion']['ciclo_id']='p1';
$u['promocion']['consultor_asignado']=['id'=>22,'nombre'=>'Actual'];
$closed['ventas_por_conciliar'][0]['id_empleado']=11;
$stock=['corte'=>['fecha'=>'2026-11-30','ventana_desde'=>'2026-01-01'],'inmuebles'=>[$u]];
$test=static fn($cycle)=>E::rows($closed,$stock,'2026-01-01','2026-11-30',[11=>'Anterior'],['a'=>['hasta'=>'2026-05-01','desde'=>'2025-11-01','ciclo_id'=>$cycle,'leads'=>5,'portales'=>['A','A']]])['out'][0];
if($test('p1')[22]!=='Anterior'||$test('p1')[27]!==5||$test('p1')[24]!==['A']||$test('p2')[39]||$test('p2')[27]!==0)throw new Exception('Histórico por ciclo');
echo "OK\n";
