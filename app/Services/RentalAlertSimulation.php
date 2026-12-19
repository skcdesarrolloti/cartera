<?php
declare(strict_types=1);
namespace App\Services;

/** Reproducción histórica. Sin escrituras ni envíos. */
final class RentalAlertSimulation
{
    // Minutos hábiles hasta prevención, corrección y revisión.
    public const RULES=[
        'Asignación'=>[null,null,5],
        'Primera gestión'=>[30,60,120],
        'Cotización'=>[60,120,240],
        'Seguimiento'=>[360,480,960],
        'Estancamiento'=>[720,null,960],
    ];

    private static function replay(array $row,array $history,int $cut):array
    {
        $real=static function($key)use($row,$cut){
            $time=strtotime($row['hitos'][$key]??'');
            return ($row['hitos_evidencia'][$key]['tipo_hora']??'')==='real'&&$time&&$time<$cut?$time:null;
        };
        $start=$real('tarea_creada');
        if(!$start)return [];
        $last=$start;
        $end=$cut;
        $progress=$attempts=[];
        $quote=$real('primera_cotizacion');
        $first=$real('primer_intento_humano');
        $assigned=$real('asignacion');
        $request=$real('solicitud');
        foreach(['asignacion','primer_intento_humano','primera_cotizacion','primera_respuesta_efectiva','primera_cita','primera_visita','primer_estudio','entrega'] as $field){
            $at=$real($field);
            if(!$at||$at<$start)continue;
            $last=max($last,$at);
            if(in_array($field,['primera_respuesta_efectiva','primera_cita','primera_visita'],true))$progress[]=$at;
            if(in_array($field,['primer_estudio','entrega'],true))$end=min($end,$at);
        }
        foreach($history as $event){
            [$type,$date,$source,$precision,$automatic]=$event;
            if($source!=='real'||$precision==='dia'||!$date)continue;
            $at=strtotime($date);
            if(!$at||$at<$start||$at>=$cut)continue;
            $state=mb_strtolower((string)(is_string($event[5]??null)?$event[5]:''));
            if(in_array($type,['estudio','contrato','entrega','cierre_registrado','postergacion'],true)||
                ($type==='cambio_estado'&&preg_match('/posterg|cerrad|desisti|rechaz|finaliz|traslad/',$state)))$end=min($end,$at);
            if($automatic)continue;
            if(in_array($type,['respuesta_efectiva','cita_creada','visita_realizada'],true))$progress[]=$at;
            if(in_array($type,['intento_humano','llamada_saliente'],true))$attempts[]=$at;
            $last=max($last,$at);
        }
        $close=strtotime($row['cierre']['fecha']??'');
        if($close&&$close>=$start)$end=min($end,$close);
        // No prolongar el reloj hasta hoy para un cierre o aplazamiento sin fecha.
        $end=min($last,$end);
        $signals=[];
        $add=static function(string $rule,int $from,int $to)use(&$signals){
            if($to<=$from)return;
            foreach(self::RULES[$rule] as $level=>$minutes){
                if($minutes===null||isset($signals[$rule][$level]))continue;
                $due=CommercialHours::checkAt($from,$minutes);
                if($due<$to)$signals[$rule][$level]=$due;
            }
        };
        if($request&&$assigned&&$request>=$start&&$assigned>=$request)$add('Asignación',$request,min($assigned,$end));
        elseif($assigned&&$assigned>=$start)$add('Asignación',$start,min($assigned,$end));
        $next=$progress?min($progress):$end;
        $add('Primera gestión',$start,min($first??$end,$quote??$end,$next,$end));
        $add('Cotización',$start,min($quote??$end,$end));
        if($quote&&$quote>=$start&&$quote<$end){
            $until=$end;
            foreach(array_merge($attempts,$progress) as $at)if($at>$quote)$until=min($until,$at);
            $add('Seguimiento',$quote,$until);
            $progress[]=$quote;
        }
        sort($progress);
        $from=$start;
        foreach([...$progress,$end] as $at){
            if($at>=$end)$at=$end;
            if($at>$from)$add('Estancamiento',$from,$at);
            $from=$at;
            if($at===$end)break;
        }
        return $signals;
    }

    public static function run(array $rows,array $events,int $cut):array
    {
        $silent=[];
        foreach(DemandEvidence::summarize($rows)['findings'] as $f){
            if($f['type']==='inferida'&&$f['why']==='El cliente dejó de responder')$silent[$f['id']]=true;
        }
        $recovery=$groups=$cases=$rules=$months=$chains=[];
        $valid=0;
        foreach($rows as $key=>$row){
            if(in_array($row['estado']['comercial']??'',['Captado','Recaptado','Duplicado','Vendido'],true))continue;
            $chains[($row['id_busqueda']??null)?:$key][$key]=$row;
            $valid++;
        }
        foreach($chains as $chain){
            ksort($chain,SORT_NUMERIC);
            $row=end($chain);
            $key=key($chain);
            $agent=(int)($row['responsable']['id_empleado']??0);
            $actual=DemandRecovery::outcome($chain,$events,$cut);
            if($actual){
                [$ym,$won]=$actual;
                $recovery[$ym]??=[0,0];
                $recovery[$ym][0]++;
                $recovery[$ym][1]+=$won;
            }
            $signals=[];
            $delivered=false;
            foreach($chain as $ticket=>$part){
                $delivered=$delivered||$part['estado']['comercial']==='Entregado'||!empty($part['controles']['entrega_vinculada']);
                foreach(self::replay($part,$events[$ticket]??[],$cut) as $rule=>$levels){
                    foreach($levels as $level=>$at)$signals[$rule][$level]=min($signals[$rule][$level]??$at,$at);
                }
            }
            $alerts=[];$supervisor=[];
            foreach($signals as $rule=>$levels){
                foreach($levels as $level=>$at){
                    $alerts[$at]=max($alerts[$at]??0,$level);
                    if($level===2)$supervisor[$rule]=$at;
                }
            }
            asort($supervisor);
            $first=array_key_first($supervisor);
            $when=$first?$supervisor[$first]:null;
            $candidate=isset($silent[$key])&&$when&&!$delivered;
            $m=$when?gmdate('Y-m',$when-18000):null;
            if($m)$months[$m]=($months[$m]??0)+1;
            if($first)$rules[$first]=($rules[$first]??0)+1;
            $metrics=['total'=>1,'alerted'=>(int)!!$alerts,'pre'=>count(array_keys($alerts,0,true)),
                'correct'=>count(array_keys($alerts,1,true)),'super'=>(int)!!$first,
                'silent'=>(int)isset($silent[$key]),'candidate'=>(int)$candidate,
                'delivered'=>(int)($when&&$delivered),'history'=>(int)!empty($events[$key])];
            foreach(['all',$agent] as $who){
                foreach($metrics as $metric=>$n)$groups[$who][$metric]=($groups[$who][$metric]??0)+$n;
            }
            if($when)$cases[$key]=['name'=>$row['responsable']['nombre']??'Sin asignar','date'=>gmdate('Y-m-d H:i',$when-18000),
                'rule'=>$first,'state'=>$row['estado']['comercial'],'candidate'=>$candidate];
        }
        ksort($months);
        uasort($cases,static fn($a,$b)=>$a['date']<=>$b['date']);
        uasort($groups,static fn($a,$b)=>$b['total']<=>$a['total']);
        ksort($recovery);
        return compact('recovery','groups','rules','months','cases','valid');
    }
}
