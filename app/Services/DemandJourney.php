<?php
declare(strict_types=1);
namespace App\Services;

final class DemandJourney
{
    public static function manager(array $auth):bool
    {
        $allowed=explode(',',(string)getenv('CARTERA_DEMANDA_SUPERVISORES'));
        $id=(int)($auth['id_empleado']??0);
        return ($id>0&&in_array((string)$id,array_map('trim',$allowed),true))
            ||preg_match('/^(gerencia|gerencia general|gerente general|representante legal|rep\.? legal)$/iu',trim($auth['cargo']??''))===1;
    }

    public static function read(array $auth,int $year,int $month,int $cut,int $id,string $tab,int $ticket):array
    {
        if($tab==='embudo'||!isset((RentalDemand::TABS+RentalDemand::PRICES)[$tab]))return [];
        $manager=self::manager($auth);
        if(in_array($tab,['alertas','respuesta','cierres'],true)&&!$manager&&(!$id||$id!==(int)($auth['id_empleado']??0)))return ['warning'=>'Selecciona tu propia ficha para consultar el detalle. El acceso de equipo requiere perfil de gerencia o supervisor. Cargo de tu sesión · '.(trim($auth['cargo']??'')?:'sin definir')];
        $query=['year'=>$year,'tema'=>'Arriendo','rol'=>$id?'consultor':'gerencia']
            +($month?['month'=>$month]:['month_from'=>1,'month_to'=>$cut])+($id?['id_empleado'=>$id]:[]);
        if($tab==='alertas'){
            $batch=RentalSilence::fetch($query,$id);
            if(isset($batch['warning']))return $batch;
            $cutoff=(new \DateTimeImmutable(sprintf('%04d-%02d-01',$year,$cut),new \DateTimeZone('America/Bogota')))->modify('first day of next month')->getTimestamp();
            return ['simulation'=>RentalAlertSimulation::run($batch['rows'],$batch['events'],$cutoff)];
        }
        if($tab==='conversion')return RentalSilence::conversion($query,$id);
        if($tab==='respuesta')return RentalSilence::read($query,$id);
        if($tab==='barrios'&&!$month){
            unset($query['month_from'],$query['month_to']);
            $queries=[];
            foreach(range(1,$cut) as $m)$queries[$m]=['route'=>'reportes/tickets/conversion/detalle','month'=>$m,'limit'=>500]+$query;
            $rows=[];
            foreach(array_chunk($queries,4,true) as $batch){
                $responses=ReportesApi::many($batch,5,32);
                foreach($batch as $m=>$_){
                    [$raw,$http]=$responses[$m]??[null,0];
                    $d=json_decode((string)$raw,true);
                    if($http!==200||!ReportesApi::valid($d)||!is_array($d['filas']??null)||count($d['filas'])!==(int)($d['paginacion']['total']??-1))
                        return ['warning'=>"Detalle incompleto del mes $m. Consulta el mes por separado."];
                    foreach($d['filas'] as $r){
                        $key=(int)($r['id']??0);
                        if(!$key||isset($rows[$key])||($id&&$id!==(int)($r['responsable']['id_empleado']??0)))
                            return ['warning'=>'Hay tareas repetidas o fuera del filtro.'];
                        $rows[$key]=$r;
                    }
                }
            }
            return self::summarize($rows,$tab,$manager,$id,$auth);
        }
        $type=$tab==='tiempos'?'tiempos':($tab==='cierres'&&$ticket?'eventos':'detalle');
        if($type==='eventos')$query+=['id_ticket'=>$ticket,'incluir_llamadas_sin_tarea'=>0];
        if($type==='detalle')$query['limit']=500;
        $rows=[];$total=null;
        do{
            [$raw,$http]=ReportesApi::send('reportes/tickets/conversion/'.$type,$query,false,5,35);
            $response=json_decode((string)$raw,true);
            if($http!==200||!is_array($response)||!ReportesApi::valid($response)){
                return ['warning'=>"Detalle de Reportes pendiente (HTTP $http). No se presentan datos parciales."];
            }
            if($type==='tiempos')return ['intervals'=>$response['tramos']??[],'schedule'=>$response['medicion']??[]];
            if($type==='eventos'){
                $events=[];
                foreach($response['eventos']??[] as $event){
                    if((int)$event['id_tarea']===$ticket)$events[$event['id']]=$event;
                }
                return ['ticket'=>$ticket,'events'=>$events];
            }
            $page=$response['paginacion']??[];
            $total??=(int)($page['total']??-1);
            if($total!==(int)($page['total']??-1))break;
            foreach($response['filas']??[] as $row){
                $key=(int)($row['id']??0);
                if(!$key||isset($rows[$key])||($id&&$id!==(int)($row['responsable']['id_empleado']??0)))return ['warning'=>'La página contiene una tarea repetida o fuera del filtro. Actualiza la consulta.'];
                $rows[$key]=$row;
            }
            $cursor=(int)($page['siguiente_cursor']??0);
            if(!$cursor||$cursor<=($query['cursor']??0)||empty($response['filas']))break;
            $query['cursor']=$cursor;
        }while(count($rows)<$total);
        if(count($rows)!==$total)return ['warning'=>'Faltan páginas del detalle. Actualiza la consulta para conciliar los totales.'];
        return self::summarize($rows,$tab,$manager,$id,$auth);
    }

    private static function summarize(array $rows,string $tab,bool $manager,int $id,array $auth):array
    {
        $result=self::group($rows);
        if(isset((RentalDemand::PROFILE+RentalDemand::PRICES)[$tab])){
            $result['evidence']=DemandEvidence::summarize($rows);
            if(!$manager&&(!$id||$id!==(int)($auth['id_empleado']??0)))unset($result['evidence']['findings']);
        }
        return $result;
    }

    public static function group(array $rows):array
    {
        $cases=$months=$counts=$searches=$controls=[];
        $valid=0;
        $reviewReasons=$missing=$followUp=[];
        foreach($rows as $key=>$r){
            $state=$r['estado'];
            if($state['grupo']==='excluida'||in_array($state['comercial']??'', ['Captado','Recaptado','Duplicado','Vendido'],true))continue;
            $valid++;
            $month=(int)substr((string)$r['creada'],5,2);
            $months[$month]??=array_fill_keys(['tasks','quotes','visits','studies','approved','delivered'],0);
            $months[$month]['tasks']++;
            foreach(['quotes'=>'primera_cotizacion','visits'=>'primera_visita','studies'=>'primer_estudio','approved'=>'aprobacion'] as $field=>$hit){
                if(!empty($r['hitos'][$hit]))$months[$month][$field]++;
            }
            if($state['comercial']==='Entregado')$months[$month]['delivered']++;
            $diff=in_array($state['conciliacion']??'',['entregado_sin_vinculo','vinculado_otro_estado'],true);
            if($diff||in_array($state['grupo'],['en_gestion','por_aclarar'],true)||!empty($r['revision_sugerida']))$cases[$key]=$r;
            if($diff)$reviewReasons['Conciliar estado y entrega'][$key]=true;
            foreach($r['revision_sugerida']??[] as $alert){
                $reason=trim((string)($alert['motivo']??''));
                if($reason!=='')$reviewReasons[$reason][$key]=true;
            }
            if($state['grupo']==='en_gestion'){
                if(($state['tarea']??'')==='Cerrado')$followUp['closed'][$key]=true;
                elseif(empty($r['proxima_accion']['fecha_compromiso']))$followUp['undated'][$key]=true;
            }
            $bucket=(string)(($r['id_busqueda']??null)?:$key);
            $searches[$bucket]=true;
            $d=$r['demanda']??[];
            $price=$d['canon_tope']??null;
            $band=is_numeric($price)&&$price>0?match(true){
                $price<=1000000=>'Hasta $1 millón',$price<=2000000=>'Más de $1 a $2 millones',
                $price<=3000000=>'Más de $2 a $3 millones',$price<=5000000=>'Más de $3 a $5 millones',default=>'Más de $5 millones'
            }:null;
            foreach(['tipo'=>[$d['tipo_inmueble']??null],'zona'=>$d['barrios']??[],'canon'=>[$band],
                'causa'=>[$r['cierre']['causa']??null],'subcausa'=>[$r['cierre']['subcausa']??null]] as $metric=>$values){
                foreach((array)$values as $label){
                    if(is_array($label))$label=$label['nombre']??$label['barrio']??null;
                    if(!is_string($label)||trim($label)==='')continue;
                    $label=str_replace('_',' ',trim($label));
                    if(in_array(mb_strtolower($label),['sin determinar','sin dato','sin identificar','desconocido'],true)){
                        $missing[$metric][$bucket]=true;
                        continue;
                    }
                    $controls[$metric][trim($label)][$bucket]=true;
                }
            }
        }
        foreach($controls as $metric=>$entries){
            $seen=[];
            foreach($entries as $label=>$ids){
                $counts[$metric][$label]=count($ids);
                $seen+=$ids;
            }
            arsort($counts[$metric]);
            $coverage[$metric]=count($seen);
            if(isset($missing[$metric]))$missing[$metric]=array_diff_key($missing[$metric],$seen);
        }
        $coverage??=[];
        $unknown=array_map('count',$missing);
        $reviewReasons=array_map('count',$reviewReasons);
        arsort($reviewReasons);
        $followUp=array_map('count',$followUp);
        $unique=count($searches);
        ksort($months);
        return compact('months','counts','coverage','cases','valid','unique','unknown','followUp','reviewReasons');
    }
}
