<?php
declare(strict_types=1);
require __DIR__.'/../app/autoload.php';
use App\Services\AdvisorWeekly as W;

function verifyWeek(bool $pass):void{if(!$pass)throw new RuntimeException('Error de seguimiento semanal');}
$weeks=W::weeks(2027);
verifyWeek($weeks['2027-01-01']==='2027-01-03'&&end($weeks)==='2027-12-31');
$team=[5=>['name'=>'A','history'=>[128,72,53,651],
    'targets'=>[14=>[19,15,19,15,17,21,24,13,23,17,23,11],9=>[9,7,9,7,8,10,11,6,11,8,11,5]]]];
$plan=W::plan($team);
$totals=[];
foreach($weeks as $s=>$e){
    $row=W::report($team,$plan,['events'=>[],'valid'=>[]],$s,$e,'2026-12-17')['rows'][0];
    foreach($row['plan']['week'] as $k=>$v)$totals[$k]=($totals[$k]??0)+$v;
    verifyWeek($row['week']['deals']===null);
}
verifyWeek($totals===['deals'=>102,'studies'=>217,'approved'=>130,'reject'=>34,'early'=>6,'late'=>23]);
$item=['fecha'=>strtotime('2027-01-09T12:00:00-05:00'),'funcionario'=>'A','categoria'=>'Motivo'];
$studies=['year'=>2027,'por_funcionario'=>[['id_empleado'=>5,'funcionario'=>'A']],
    'motivos'=>['detalle'=>[
        ['id'=>1,'etapa'=>'rechazados']+$item,
        ['id'=>2,'etapa'=>'aprobados_no_entregados','estado_contrato'=>'Por entregar']+$item,
        ['id'=>3,'etapa'=>'aprobados_no_entregados','estado_contrato'=>'Desistido']+$item]],
    'serie_mensual'=>[['month'=>1,'total'=>3,'rechazados'=>1,'desistidos'=>0,'aprobados_caidos'=>1]]];
$contracts=['items'=>[['month'=>1,'ejecutado'=>1,'detalle'=>[['_ID'=>6,'fecha_entrega'=>'2027-01-06','id_empleado'=>5]]]]];
$src=W::events(2027,$studies,$contracts);
$r=W::report($team,$plan,$src,'2027-01-04','2027-01-10','2027-01-11');
verifyWeek($r['rows'][0]['week']===['reject'=>1,'early'=>0,'late'=>1,'deals'=>1]);
verifyWeek($r['rows'][5]['week']===$r['rows'][0]['week']);
verifyWeek($r['losses'][5]['late']['Motivo']===1);
$studies['motivos']['detalle'][]=$studies['motivos']['detalle'][0];
verifyWeek(!W::events(2027,$studies,$contracts)['valid'][1]['reject']);
echo "Semanas, metas, conciliación, causas y duplicados verificados\n";

// Render with the real sidebar so its menu loop cannot reset the saved form.
$view='weekly';$id=5;$year=2027;$from='2027-01-04';$until=$weeks[$from];$today='2027-01-11';
$base=$url=$error=$message='';$saved=false;$csrf='test';$selected=5;$stage='reject';
$params=['view'=>$view,'year'=>$year,'week'=>$from,'advisor'=>$id];
$sidebarSections=[['title'=>'Test','entries'=>[['kind'=>'label','label'=>'Menu']]]];
$weekly=$r;$actions=[];
$weeklyEntry=['version'=>2,'causa'=>'Causa original','accion'=>'Revisar soportes','responsable'=>'Equipo A',
    'estado'=>'En curso','plazo'=>'2027-01-08','evidencia'=>'En revisión'];
ob_start();
require __DIR__.'/../app/Views/finanzas/informe_asesores.php';
$html=ob_get_clean();
$form=explode('id="correction"',$html)[1];
foreach(['name="version" value="2"','value="Causa original"','Revisar soportes','value="Equipo A"',
    'selected>En curso','value="2027-01-08"','En revisión'] as $field)verifyWeek(str_contains($form,$field));
echo "Formulario de edición restaurado con su versión y todos sus datos\n";

// Metas del acuerdo frente a los presupuestos de Reportes: aviso solo si difieren.
verifyWeek(str_contains($html,'conciliadas')===false&&str_contains($html,'no coinciden')===false);
$planCheck=['diff'=>[['id'=>5,'name'=>'A','metric'=>'deals','month'=>3,'plan'=>9,'api'=>8]],'extra'=>[]];
ob_start();require __DIR__.'/../app/Views/finanzas/informe_asesores.php';$html=ob_get_clean();
verifyWeek(str_contains($html,'no coinciden con los presupuestos')&&str_contains($html,'A · negocios')&&str_contains($html,'mar 9 frente a 8'));
$planCheck=['diff'=>[],'extra'=>[]];
ob_start();require __DIR__.'/../app/Views/finanzas/informe_asesores.php';$html=ob_get_clean();
verifyWeek(str_contains($html,'coinciden mes a mes')&&!str_contains($html,'no coinciden'));
$planCheck=['error'=>true];
ob_start();require __DIR__.'/../app/Views/finanzas/informe_asesores.php';$html=ob_get_clean();
verifyWeek(str_contains($html,'No se pudo verificar'));
echo "Conciliación de metas con Reportes visible sin cambiar el plan\n";
