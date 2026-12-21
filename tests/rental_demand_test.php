<?php
declare(strict_types=1);
require dirname(__DIR__).'/app/autoload.php';
use App\Services\{RentalDemand as R,ReportesApi};
function checkDemand(bool $pass):void {if(!$pass)throw new RuntimeException('Falló una validación de demanda');}
$makeRow=static fn($id,$state,$n,$s=0,$a=0,$e=0)=>['id_empleado'=>$id,'funcionario'=>'Prueba '.$id,'categoria'=>$state,
    'total_tickets'=>$n,'tickets_con_estudio'=>$s,'tickets_con_estudio_aprobado'=>$a,'entregados'=>$e];
$fixture=['totales'=>['total_tickets'=>10],'por_funcionario_estado_comercial'=>[
    $makeRow(5,'Entregado',3,2,2,2),$makeRow(5,'Captado',1),$makeRow(5,'Postergado',2),$makeRow(7,'Desistido',3,1),$makeRow(7,'Duplicado',1)],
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
$manager=false;$target=7.0;$message='';
foreach(R::TABS as $tab=>$label){
    foreach(R::queries(2026,2,5,2,$tab) as $q)checkDemand(ReportesApi::RUTAS[$q['route']]==='GET');
    ob_start();require dirname(__DIR__).'/app/Views/finanzas/demanda_arriendo.php';$html=ob_get_clean();
    checkDemand(($tab==='calidad'||isset(R::PROFILE[$tab])||str_contains($html,'37,50 %'))&&str_contains($html,R::TABS[$tab])&&!str_contains($html,'X-Reportes'));
}
$d['times']['colocaciones'][]=['year'=>2025,'month'=>2,'funcionario_id'=>5,'tarea_sum'=>24,'tarea_n'=>2];
$d['times']['colocaciones'][]=['year'=>2026,'month'=>1,'funcionario_id'=>7,'tarea_sum'=>30,'tarea_n'=>1];
$d['company']['por_funcionario_estado_comercial'][]=$makeRow(5,'Contactado',1);
$d['company']['por_funcionario_estado_comercial'][]=$makeRow(5,'Finalizado',1);
$d['company']['totales']['total_tickets']=12;
$task=['_ID'=>17,'month'=>1,'tema_ayuda'=>'Arriendo','fecha_evento'=>'2026-01-02','id_empleado'=>5];
$d['tasks']['items']=[['detalle'=>[$task,['month'=>3,'_ID'=>18]+$task]]];
$case=['estado_comercial'=>'Contactado','dias'=>8,'sla_due_days'=>5,'sla_status'=>'atrasado']+$task;
$d['active']['cumplimiento_detalle']=[$case,$case,['_ID'=>18]+$case];
$m=R::build($d,2026,0,0,2);
checkDemand($m['samples'][2025][5]['tarea']['n']===2&&$m['times']['tarea']===['sum'=>120.0,'n'=>4]);
checkDemand($m['funnel']['total']['matched']===2&&$m['funnel']['people'][5]['cases']['open']['Contactado']===1);
checkDemand($m['funnel']['total']['review']===1&&array_keys($m['active'])===[17]);
$one=['cierre'=>['causa'=>'sin_determinar'],'id_busqueda'=>9,'creada'=>'2026-03-05','estado'=>['grupo'=>'en_gestion','comercial'=>'Contactado'],
    'demanda'=>['barrios'=>['Centro','Centro','Manga'],'canon_tope'=>1800000],'hitos'=>['primera_cita'=>'2026-03-06']];
$sample=App\Services\DemandJourney::group([3=>$one,4=>$one,5=>['estado'=>['grupo'=>'excluida']]+$one]);
checkDemand($sample['unique']===1&&$sample['valid']===2&&$sample['months'][3]['visits']===0);
checkDemand($sample['coverage']['zona']===1&&$sample['counts']['zona']['Centro']===1&&count($sample['cases'])===2);
checkDemand(!App\Services\DemandJourney::manager(['cargo'=>'Asesor']));
checkDemand($sample['unknown']['causa']===1&&!isset($sample['coverage']['causa']));
checkDemand(App\Services\DemandJourney::manager(['cargo'=>'Gerencia']));
$menu=(new App\Navigation\DashboardSidebarMenuBuilder())->build(2026,0,1,0,'','');
$section=array_column($menu,'entries','title')['SEGUIMIENTO DE LOS OBJETIVOS ESTRATÉGICOS'];
checkDemand(array_column($section,'label')===['Inteligencia inmobiliaria','Objetivos estratégicos']);
checkDemand(array_column($section[0]['entries'],'label')===['Consultores','Inteligencia de Mercados','Supervisión']);
$journey=$sample+['evidence'=>App\Services\DemandEvidence::summarize([3=>['id'=>3]+$one])];
foreach([0,5] as $id){
    foreach(R::PROFILE as $tab=>$caption){
        ob_start();require dirname(__DIR__).'/app/Views/finanzas/demanda_arriendo.php';$html=ob_get_clean();
        checkDemand(!str_contains($html,'Ir a una pregunta')&&str_contains($html,'advisor='.$id.'#kpi'));
        if($tab==='oferta')checkDemand(str_contains($html,'aria-current="page">Mi oferta')||str_contains($html,'aria-current="page">Oferta del equipo'));
        else{
            checkDemand(str_contains($html,'view=barrios&amp;year=2026&amp;month=0&amp;advisor='.$id));
            checkDemand(substr_count($html,' selected>'.R::PROFILE[$tab].'</option>')===1);
        }
        checkDemand(str_contains($html,'id="q4"')===($tab==='barrios'));
    }
}
$lost=['id'=>23,'id_busqueda'=>23,'estado'=>['grupo'=>'perdida','comercial'=>'Desistido'],
    'responsable'=>['id_empleado'=>5,'nombre'=>'Ana'],
    'cierre'=>['tipo_causa'=>'inferida','causa_inferida'=>['motivo'=>'Fuera de presupuesto']],
    'demanda'=>['barrios_pedidos'=>['Centro','CENTRO'],'barrios_ofrecidos'=>['Otro'],'canon_tope'=>1200000,'canon_cotizado'=>['minimo'=>1400000]]];
$report=App\Services\DemandEvidence::summarize([23=>$lost,24=>['id'=>24]+$lost,25=>['id'=>25,'id_busqueda'=>25,'controles'=>['entrega_vinculada'=>true]]+$lost]);
checkDemand($report['stats']['total']===2&&$report['stats']['lost']===1&&$report['stats']['inferida']===1&&$report['stats']['linked']===1);
checkDemand($report['lostZones']===['Centro'=>1]);
checkDemand($report['zones']===['Centro'=>2]&&$report['paired']===2&&$report['above']===2);
foreach(R::PRICES as $tab=>$title){
    ob_start();require dirname(__DIR__).'/app/Views/finanzas/demanda_arriendo.php';$html=ob_get_clean();
    checkDemand(str_contains($html,'Inteligencia de precios')&&!str_contains($html,'id="question"'));
}
$lost['demanda']['extraidos_de_texto']=[['campo'=>'barrio_pedido','valor'=>'Manga'],['campo'=>'canon_tope','valor'=>2000000]];
$more=$lost;
$more['id_busqueda']=33;
$more['demanda']['extraidos_de_texto'][]=['campo'=>'canon_tope','valor'=>2100000];
$e=App\Services\DemandEvidence::summarize([23=>$lost,24=>$lost,33=>$more]);
checkDemand($e['stats']['lost']===2&&$e['stats']['bothNotes']===2&&$e['stats']['singlePrice']===1);
checkDemand($e['mentions']['lost']['districts']['Manga']===2&&$e['mentions']['lost']['median']===2000000.0);
$lost['cierre']['causa_inferida']['motivo']='El cliente dejó de responder';
$lost['cierre']['fecha']='2026-03-10T10:00:00-05:00';
$lost['hitos']=['tarea_creada'=>'2026-03-05T10:00:00-05:00','primer_intento_humano'=>'2026-03-05T11:00:00-05:00','primera_cotizacion'=>'2026-03-06T12:00:00-05:00'];
$lost['hitos_evidencia']=array_fill_keys(array_keys($lost['hitos']),['tipo_hora'=>'real']);
$lost['conteos']['cotizaciones']=1;
$attempt=['intento_humano','2026-03-05T11:00:00-05:00','real','hora',false];
$later=['intento_humano','2026-03-07T12:00:00-05:00','real','hora',false];
$audit=App\Services\RentalSilence::analyze([23=>$lost],[23=>[$attempt,$attempt,$later]]);
$case=$audit['tickets'][23];
checkDemand($case['attempts']===2&&$case['first']==1&&$case['lateQuote']===1&&$case['after']==8&&$case['noNext']===0);
$later[4]=true;
$audit=App\Services\RentalSilence::analyze([23=>$lost],[23=>[$attempt,$later]]);
checkDemand($audit['tickets'][23]['noNext']===1);
$delivered=['id'=>24,'id_busqueda'=>24,'estado'=>['grupo'=>'entregada','comercial'=>'Entregado']]+$lost;
$delivered['hitos']['primer_estudio']='2026-03-06T16:00:00-05:00';
$delivered['hitos_evidencia']['primer_estudio']=['tipo_hora'=>'real'];
$sample=App\Services\RentalSilence::analyze([23=>$lost,24=>$delivered],[]);
checkDemand($sample['groups']['all'][0]['advanced']===[1]&&$sample['groups']['all'][1]['noNext']===[1]);
checkDemand(App\Services\CommercialHours::elapsed(strtotime('2026-03-21 11:00 -0500'),strtotime('2026-03-24 09:00 -0500'))===2.0);
$points=[];
foreach([[1,2,8,1],[4,4,16,0],[5,5,null,0],[null,null,null,1]] as [$a,$b,$c,$w]){
    $points[]=['first'=>$a,'quote'=>$b,'after'=>$c,'won'=>$w,'agent'=>5,'prior'=>0,'advanced'=>0];
}
$series=App\Services\ConversionTiming::summarize($points)['all'];
checkDemand($series['quote'][0]===[1,1]&&$series['after'][3]===[0,1]&&$series['after'][6]===[1,1]);
checkDemand(App\Services\ConversionTiming::scenario($series,4,1)===0.625);
checkDemand(App\Services\ConversionTiming::scenario($series,2,0)===0.5);
$tab='conversion';$id=0;$month=0;
$fixtureRate=['tasks'=>4,'delivered'=>2,'paused'=>0];
$model['funnel']=['people'=>[],'total'=>['tasks'=>12,'delivered'=>6,'paused'=>0],'excluded'=>0];
$journey=['conversion'=>['all'=>App\Services\ConversionTiming::summarize(array_merge($points,$points,$points))['all']]];
foreach([5,1508,2837] as $agentId){
    $model['funnel']['people'][$agentId]=$fixtureRate+['name'=>'Prueba'];
    $journey['conversion'][$agentId]=$series;
}
ob_start();require dirname(__DIR__).'/app/Views/finanzas/demanda_arriendo.php';$html=ob_get_clean();
checkDemand(str_contains($html,'Escenarios de 2027')&&str_contains($html,'3.091')&&str_contains($html,'20 % menos'));
$start=strtotime('2026-03-20 17:30 -0500');
checkDemand(App\Services\CommercialHours::checkAt($start,60)===strtotime('2026-03-21 08:30 -0500'));
checkDemand(App\Services\CommercialHours::checkAt(strtotime('2026-03-21 11:00 -0500'),480)===strtotime('2026-03-24 17:00 -0500'));
$lost['hitos']['asignacion']=$lost['hitos']['tarea_creada'];
$lost['hitos_evidencia']['asignacion']=['tipo_hora'=>'real'];
$sim=App\Services\RentalAlertSimulation::run([23=>$lost],[23=>[$attempt,$attempt]],strtotime('2026-04-01'));
checkDemand($sim['groups']['all']['super']===1&&$sim['groups']['all']['candidate']===1&&$sim['cases'][23]['date']==='2026-03-05 16:00');
checkDemand($sim['groups']['all']['pre']===2&&$sim['groups']['all']['correct']===1);
$lost['hitos']['primera_cotizacion']='2026-03-05T12:00:00-05:00';
$sim=App\Services\RentalAlertSimulation::run([23=>$lost],[23=>[$attempt]],strtotime('2026-04-01'));
checkDemand($sim['groups']['all']['correct']===0&&$sim['groups']['all']['super']===0);
$hit=['intervencion_sin_respuesta','2026-03-10T09:00:00-05:00','real','minuto',false];
$done=['entrega','2026-03-11T09:00:00-05:00','real','minuto',false];
$chain=[11=>['estado'=>['comercial'=>'Entregado']]];
$cutAt=strtotime('2026-04-01');
checkDemand(App\Services\DemandRecovery::outcome($chain,[11=>[$done]],$cutAt)===null);
checkDemand(App\Services\DemandRecovery::outcome($chain,[11=>[$hit,$hit,$done]],$cutAt)===['2026-03',1]);
checkDemand(App\Services\DemandRecovery::outcome($chain,[11=>[$hit,$done]],strtotime('2026-03-11'))===['2026-03',0]);
$sampleUnit=['ref'=>'abc','tipo'=>'Apartamento','modalidad'=>'mixta','situacion_al_corte'=>'disponible','clave_barrio'=>'castillogrande','barrio'=>'Castillogrande',
'intervalos'=>[['inicio'=>'2026-05-01','fin'=>'2026-05-31'],['inicio'=>'2026-10-01','fin'=>null,'vigente'=>true]]];
$apiTotals=['publicados'=>['arriendo'=>0,'mixta'=>2],'arrendados'=>0,'inciertos'=>0];
$snap=['totales'=>$apiTotals,'cobertura_historica'=>['completa'=>true],'inmuebles'=>[$sampleUnit,$sampleUnit],
'por_barrio'=>[['clave'=>'castillogrande','barrio'=>'Castillogrande','en_catalogo'=>true]+$apiTotals]];
$supply=App\Services\DistrictCoverage::supply($snap,[['barrio'=>'Manga'],['barrio'=>'Crespo']]);
checkDemand(count($supply['repeated'])===1&&$supply['tot']['both']===1);
$profiles=[['asked'=>['Castillo Grande'],'notes'=>['Castillogrande','Crespo'],'type'=>'Apartamento','lost'=>true,'date'=>'2026-05-07'],
['asked'=>['Crespo'],'notes'=>[],'type'=>'Casa','lost'=>false,'date'=>'2026-11-03']];
$indexed=array_column(App\Services\DistrictCoverage::cross($supply,$profiles,'Apartamento'),null,'name');
checkDemand($indexed['Castillogrande']['total']===1&&$indexed['Castillogrande']['notes']===0&&$indexed['Castillogrande']['listed']===1);
checkDemand($indexed['Crespo']['gap']===1&&$indexed['Crespo']['asked']===0&&$indexed['Manga']['action']==='Explorar con campaña');
$profiles[0]['date']='2026-08-02';
$indexed=array_column(App\Services\DistrictCoverage::cross($supply,$profiles,''),null,'name');
checkDemand($indexed['Castillogrande']['gap']===1&&$indexed['Castillogrande']['pairs'][0]['stock']===1);
$supply['dates']['castillogrande']['apartamento'][]=['','2026-09-01',true];
$indexed=array_column(App\Services\DistrictCoverage::cross($supply,$profiles,''),null,'name');
checkDemand($indexed['Castillogrande']['unknown']===1&&$indexed['Castillogrande']['gap']===0);
$snap['totales']['arrendados']=1;
checkDemand(App\Services\DistrictCoverage::supply($snap,[])===[]);
$nov=R::queries(2026,11,5,11,'evolucion');
checkDemand($nov['previous']['month']===11&&$nov['personal']['month']===11&&$nov['previous']['year']===2025&&$nov['personal']['year']===2026);
echo "OK demanda, períodos, vistas y exclusiones\n";
