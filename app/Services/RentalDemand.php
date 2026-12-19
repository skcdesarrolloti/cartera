<?php
declare(strict_types=1);
namespace App\Services;

/** Adaptador de lectura. No entrega al navegador datos de contacto ni respuestas crudas. */
final class RentalDemand
{
    public const TABS=[
        'evolucion'=>'Evolución','embudo'=>'Embudo','conversion'=>'Conversión','demanda'=>'Demanda',
        'tiempos'=>'Tiempos','cierres'=>'Supervisión','respuesta'=>'Sin respuesta','alertas'=>'Simular alertas'
    ];
    public const PRICES=['precios'=>'Presupuestos','cotizados'=>'Comparar cotizaciones'];
    public const QUESTIONS=[
        'evolucion'=>['q1'=>'¿Cómo evoluciona la gestión comercial?'],
        'demanda'=>[
            'q2'=>'¿Qué revelan los motivos y las observaciones?',
            'q3'=>'¿Qué inmuebles buscan?',
            'q4'=>'¿En qué barrios buscan?',
            'q5'=>'¿Cuánto están dispuestos a pagar?',
            'q6'=>'¿Qué demanda quedó insatisfecha?'
        ],
        'cierres'=>['q7'=>'¿Hay oportunidades sin atender?','q8'=>'¿Cómo puede ayudar la IA en la auditoría?']
    ];
    private const EXCLUDE=['Captado','Recaptado','Duplicado','Vendido'];
    private const FIELDS=['total_tickets'=>'tasks','tickets_con_estudio'=>'study','tickets_con_estudio_aprobado'=>'approved','entregados'=>'linked'];

    public static function queries(int $year,int $month,int $id,int $cut,string $tab):array
    {
        $range=$month?['month'=>$month]:['month_from'=>1,'month_to'=>$cut];
        $person=$id?['id_empleado'=>$id]:[];
        $q=['company'=>['route'=>'reportes/tickets/conversion','year'=>$year]+$range];
        if($tab==='evolucion'){
            $past=$year-1;
            if($past>=2023)$q['previous']=['route'=>'reportes/tickets/conversion','year'=>$past]+$range+$person;
        }
        if($id)$q['personal']=$q['company']+$person;
        if($tab==='embudo')$q['calls']=['route'=>'llamadas/estadisticas','year'=>$year,'motivo'=>'Arriendo','ligero'=>1,'include_advanced'=>0]+$range;
        if($tab==='cierres'){
            $q['active']=['route'=>'reportes/tickets','year'=>$year,'tema'=>'Arriendo','include_cumplimiento'=>1,'cumplimiento_limit'=>500]+$range+$person;
            $q['tasks']=['route'=>'ejecucion/mensual','year'=>$year,'tipo'=>'Tareas asignadas en colocacion','area'=>'Arrendamientos','tipo_valor'=>'cantidad','incluir_detalle'=>1];
        }
        if($tab==='embudo')$q['quotes']=['route'=>'reportes/cotizaciones','tipo'=>'Arriendo','year'=>$year]+$person;
        if($tab==='tiempos')$q['times']=['route'=>'reportes/colocaciones/indicadores'];
        if($tab==='demanda')$q['types']=['route'=>'reportes/tickets','tema'=>'Arriendo','estado_comercial'=>'Desistido','year'=>$year]+$range+$person;
        return $q;
    }

    public static function read(array $queries):array
    {
        $result=[];
        foreach(ReportesApi::many($queries,6,50) as $key=>[$body,$http]){
            if($http!==200||!is_string($body))continue;
            $data=json_decode($body,true);
            if(!is_array($data)||(!ReportesApi::valid($data)&&!($key==='times'&&isset($data['colocaciones'])&&empty($data['error']))))continue;
            $query=$queries[$key];
            if($key!=='tasks'&&isset($query['year'])&&(int)($data['year']??0)!==$query['year'])continue;
            if(in_array($key,['personal','company','roster','types','previous'],true)){
                $filters=$data['filters']??[];
                if((int)($filters['id_empleado']??0)!==($query['id_empleado']??0))continue;
                if($key==='types'){
                    if(($filters['tema']??'')!=='Arriendo'||($filters['estado_comercial']??'')!=='Desistido')continue;
                }else{
                    if(strtolower($data['tipo']??'')!=='arriendo')continue;
                    foreach(['month','month_from','month_to'] as $field)if((int)($filters[$field]??0)!==($query[$field]??0))continue 2;
                }
            }
            $result[$key]=$data;
        }
        return $result;
    }

    /** Las filas por estado son excluyentes. No sumar también los totales ni los motivos. */
    public static function funnel(array $rows,int $expected):?array
    {
        $zero=['tasks'=>0,'study'=>0,'approved'=>0,'linked'=>0,'delivered'=>0,'paused'=>0,'loss'=>0,'review'=>0,'open'=>0];
        $total=$zero;
        $people=$states=[];
        $excluded=0;
        foreach($rows as $r){
            $state=trim((string)($r['categoria']??''));
            $n=(int)($r['total_tickets']??-1);
            if($n<0)return null;
            if(in_array($state,self::EXCLUDE,true)){$excluded+=$n;continue;}
            $key=(int)($r['id_empleado']??0);
            $name=$key?trim((string)($r['funcionario']??'')):'Sin asignar';
            $people[$key]??=['name'=>$name?:'Consultor #'.$key]+$zero;
            $status=match($state){
                'Entregado'=>'delivered','Postergado'=>'paused','Desistido','Rechazado'=>'loss',
                'Cerrado','Finalizado','Trasladado',''=>'review',default=>'open'
            };
            $states[$state]=($states[$state]??0)+$n;
            $total[$status]+=$n;
            $people[$key][$status]+=$n;
            if(in_array($status,['open','review'],true)){
                $people[$key]['cases'][$status][$state]=($people[$key]['cases'][$status][$state]??0)+$n;
            }
            if($state==='Entregado')$total['matched']=($total['matched']??0)+(int)($r['entregados']??0);
            foreach(self::FIELDS as $field=>$metric){
                if(!isset($r[$field])||!is_numeric($r[$field])||$r[$field]<0||$r[$field]>$n)return null;
                $total[$metric]+=(int)$r[$field];
                $people[$key][$metric]+=(int)$r[$field];
            }
        }
        if($total['tasks']+$excluded!==$expected)return null;
        uasort($people,static fn($a,$b)=>$b['tasks']<=>$a['tasks']);
        return compact('total','people','states','excluded');
    }

    public static function build(array $data,int $year,int $month,int $id,int $cut):array
    {
        $people=[];
        foreach(array_merge($data['roster']['por_funcionario']??[],$data['company']['por_funcionario']??[]) as $r){
            $key=(int)($r['id_empleado']??0);
            if($key>0)$people[$key]=(string)$r['funcionario'];
        }
        $d=$data[$id?'personal':'company']??[];
        if($id)$people[$id]??=$d['por_funcionario'][0]['funcionario']??"Consultor #$id";
        $funnel=self::funnel($d['por_funcionario_estado_comercial']??[],(int)($d['totales']['total_tickets']??-1));
        $motives=[];
        foreach(['sin_estudio','sin_aprobado','sin_colocar'] as $stage){
            foreach($d['motivos_embudo'][$stage]??[] as $r){
                $category=trim((string)$r['categoria']);
                if(in_array($category,['Se volvió captación','Tarea duplicada'],true))continue;
                $motives[$stage][$category]=($motives[$stage][$category]??0)+(int)$r['total'];
            }
        }
        $gap=null;
        if(!empty($motives['sin_estudio']))$gap=$motives['sin_estudio']['No se encontró inmueble para su presupuesto']??0;
        $types=[];
        foreach($data['types']['por_tipo_inmueble']??[] as $r){
            $type=trim((string)$r['categoria'])?:'Sin identificar';
            $types[$type]=($types[$type]??0)+(int)$r['total'];
        }
        if(array_sum($types)!==($funnel['states']['Desistido']??0))$types=[];
        arsort($types);
        $quotes=$unique=null;
        $q=$data['quotes']??[];
        if($q&&array_diff(array_column($q['por_tipo']??[],'tipo'),['Arriendo'])===[]){
            $series=[];
            foreach($q['serie_mensual']??[] as $r)$series[(int)$r['month']]=(int)$r['total'];
            $months=$month?[$month]:range(1,$cut);
            if(!array_diff($months,array_keys($series)))$quotes=array_sum(array_intersect_key($series,array_flip($months)));
            if($month){
                foreach($q['serie_mensual_tickets_unicos']??[] as $r)if((int)$r['month']===$month)$unique=(int)$r['total'];
            }elseif($cut===12&&isset($q['tickets_unicos_year']))$unique=(int)$q['tickets_unicos_year'];
        }
        $calls=[];
        $source=$data['calls']['data']??[];
        if(array_column($source['por_motivo']??[],'categoria')===['Arriendo']){
            foreach($source['por_funcionario']??[] as $r){
                $calls[(int)$r['funcionario']]=[(int)$r['total'],(int)$r['tareas']];
            }
            $calls['all']=[(int)$source['total_llamadas'],(int)$source['tickets_creados']];
        }

        // El listado de cumplimiento puede traer otros meses. Cruzar siempre por el ID interno.
        $active=$tickets=[];
        foreach($data['tasks']['items']??[] as $item){
            foreach($item['detalle']??[] as $r){
                $m=(int)$r['month'];
                if($r['tema_ayuda']!=='Arriendo'||(int)substr($r['fecha_evento'],0,4)!==$year||$m<1||$m>$cut||($month&&$month!==$m)||($id&&$id!==(int)$r['id_empleado']))continue;
                $tickets[(int)$r['_ID']]=$r;
            }
        }
        foreach($data['active']['cumplimiento_detalle']??[] as $r){
            $ticket=(int)$r['_ID'];
            $task=$tickets[$ticket]??null;
            if(!$task||$ticket<=0||$r['tema_ayuda']!=='Arriendo')continue;
            $person=(int)$task['id_empleado'];
            $state=$r['estado_comercial'];
            $groups=$funnel['people'][$person]['cases']??[];
            if(!isset($groups['review'][$state])&&!isset($groups['open'][$state]))continue;
            $active[$ticket]=['name'=>$funnel['people'][$person]['name'],'state'=>$state,'date'=>substr($task['fecha_evento'],0,10),
                'days'=>$r['dias']??null,'limit'=>$r['sla_due_days']??null,'status'=>$r['sla_status']??''];
        }
        uasort($active,static fn($a,$b)=>$b['days']<=>$a['days']);
        $samples=[];
        foreach($data['times']['colocaciones']??[] as $r){
            $m=(int)$r['month'];
            $y=(int)$r['year'];
            if(!in_array($y,[$year,$year-1],true)||$m<1||$m>$cut||($month&&$month!==$m))continue;
            foreach(['tarea','aprob','vitrina'] as $key){
                if(!isset($r[$key.'_sum'],$r[$key.'_n'])||$r[$key.'_n']<=0)continue;
                foreach(['all',(int)$r['funcionario_id']] as $person){
                    $samples[$y][$person][$key]??=['sum'=>0,'n'=>0];
                    $samples[$y][$person][$key]['sum']+=(float)$r[$key.'_sum'];
                    $samples[$y][$person][$key]['n']+=(int)$r[$key.'_n'];
                }
            }
        }
        $times=$samples[$year][$id?:'all']??[];
        return compact('people','funnel','motives','gap','types','quotes','unique','times','samples','calls','active');
    }
}
