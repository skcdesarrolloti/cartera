<?php
declare(strict_types=1);
require dirname(__DIR__).'/app/autoload.php';
use App\Services\{RentalDemand as R,ReportesApi};
function checkDemand(bool $pass):void {if(!$pass)throw new RuntimeException('Falló una validación de demanda');}
$row=static fn($id,$state,$n,$s=0,$a=0,$e=0)=>['id_empleado'=>$id,'funcionario'=>'Prueba '.$id,'categoria'=>$state,
    'total_tickets'=>$n,'tickets_con_estudio'=>$s,'tickets_con_estudio_aprobado'=>$a,'entregados'=>$e];
$fixture=['totales'=>['total_tickets'=>10],'por_funcionario_estado_comercial'=>[
    $row(5,'Entregado',3,2,2,2),$row(5,'Captado',1),$row(5,'Postergado',2),$row(7,'Desistido',3,1),$row(7,'Duplicado',1)],
    'motivos_embudo'=>['sin_estudio'=>[['categoria'=>'No se encontró inmueble para su presupuesto','total'=>1]]]];
$d=['company'=>$fixture,'quotes'=>['serie_mensual'=>[['month'=>1,'total'=>7],['month'=>2,'total'=>5]],
'serie_mensual_tickets_unicos'=>[['month'=>1,'total'=>4],['month'=>2,'total'=>4]],'tickets_unicos_year'=>6],
'types'=>['por_tipo_inmueble'=>[['categoria'=>'Casa','total'=>3]]],
'times'=>['colocaciones'=>[['year'=>2026,'month'=>1,'funcionario_id'=>5,'tarea_sum'=>90,'tarea_n'=>3],['year'=>2026,'month'=>3,'funcionario_id'=>7,'tarea_sum'=>100,'tarea_n'=>2]]]];
$model=R::build($d,2026,0,0,2);
$totals=$model['funnel']['total'];
checkDemand($totals['tasks']===8&&$totals['delivered']===3&&$totals['linked']===2&&$totals['paused']===2&&$totals['loss']===3);
checkDemand($model['times']['tarea']['n']===3&&$model['gap']===1&&$model['types']['Casa']===3);
checkDemand($model['quotes']===12&&$model['unique']===null);
checkDemand(R::build($d,2026,2,0,2)['unique']===4);
checkDemand(R::build($d,2026,2,5,2)['funnel']===null);
checkDemand(R::funnel($fixture['por_funcionario_estado_comercial'],9)===null);
checkDemand(R::build([],2026,1,0,2)['gap']===null);
$open=R::build(['roster'=>['por_funcionario'=>[['id_empleado'=>5,'funcionario'=>'Jocabeth']]]],2026,12,5,11);
checkDemand($open['people'][5]==='Jocabeth'&&$open['funnel']===null);
$year=$current=2026;$month=$id=0;$cut=2;$pending=false;$sidebarSections=[];$now=new DateTimeImmutable();$base='';$url='/demanda';
foreach(R::TABS as $tab=>$label){
    foreach(R::queries(2026,2,5,2,$tab) as $q)checkDemand(ReportesApi::RUTAS[$q['route']]==='GET');
    ob_start();require dirname(__DIR__).'/app/Views/finanzas/demanda_arriendo.php';$html=ob_get_clean();
    checkDemand(str_contains($html,'37,50 %')&&str_contains($html,$label)&&!str_contains($html,'X-Reportes'));
}
echo "OK demanda, períodos, vistas y exclusiones\n";
