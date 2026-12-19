<?php
declare(strict_types=1);
namespace App\Services;

final class RentalSilence
{
    public static function read(array $query,int $id):array
    {
        $query+=['grupo'=>'perdida','limit'=>500];
        $rows=$events=[];
        $total=null;
        do{
            $batch=ReportesApi::many([
                'detail'=>['route'=>'reportes/tickets/conversion/detalle']+$query,
                'history'=>['route'=>'reportes/tickets/conversion/eventos','incluir_llamadas_sin_tarea'=>0]+$query
            ],6,55);
            $pages=[];
            foreach(['detail','history'] as $key){
                [$raw,$http]=$batch[$key]??[null,0];
                $res=json_decode((string)$raw,true);
                if($http!==200||!is_array($res)||!ReportesApi::valid($res))return ['warning'=>"No se pudo completar la consulta de historial (HTTP $http)."];
                $pages[$key]=$res;
            }
            $page=$pages['detail']['paginacion'];
            $total??=(int)$page['total'];
            foreach($pages as $part){
                if((int)$part['paginacion']['total']!==$total||
                   (int)($part['paginacion']['siguiente_cursor']??0)!==(int)($page['siguiente_cursor']??0))
                    return ['warning'=>'Las páginas de historial y tareas no coinciden. Actualiza el informe.'];
            }
            foreach($pages['detail']['filas'] as $r){
                $key=(int)$r['id'];
                if($key<=0||isset($rows[$key])||($id&&$id!==(int)($r['responsable']['id_empleado']??0)))return ['warning'=>'Tarea fuera de filtro o repetida.'];
                $rows[$key]=$r;
            }
            foreach($pages['history']['eventos'] as $e){
                $key=(int)$e['id_tarea'];
                if(isset($rows[$key]))$events[$key][$e['id']]=[$e['tipo'],$e['fecha'],$e['tipo_hora']??null,$e['precision']??null,!empty($e['automatico'])];
            }
            $next=(int)($page['siguiente_cursor']??0);
            if($next<=($query['cursor']??0))break;
            $query['cursor']=$next;
        }while(count($rows)<$total);
        if(count($rows)!==$total)return ['warning'=>'Historial incompleto. No se presentan cifras parciales.'];
        return self::analyze($rows,$events);
    }

    private static function time(?string $date):?int
    {
        return $date?(strtotime($date)?:null):null;
    }

    public static function analyze(array $rows,array $events):array
    {
        $groups=$tickets=$types=$quality=[];
        foreach(DemandEvidence::summarize($rows)['findings'] as $finding){
            if(!$finding['why'])continue;
            $target=$finding['type']==='inferida'&&$finding['why']==='El cliente dejó de responder';
            $key=$finding['id'];
            $r=$rows[$key];
            $agent=(int)($r['responsable']['id_empleado']??0);
            $dates=[];
            foreach(['tarea_creada','primer_intento_humano','primera_cotizacion'] as $hit){
                $meta=$r['hitos_evidencia'][$hit]??[];
                $origin=$meta['tipo_hora']??'sin clasificar';
                $stamp=self::time($r['hitos'][$hit]??null);
                if($target)$quality[$hit][$origin]=($quality[$hit][$origin]??0)+1;
                $dates[$hit]=$origin==='real'?$stamp:null;
            }
            $start=$dates['tarea_creada'];
            $first=$dates['primer_intento_humano'];
            $quote=$dates['primera_cotizacion'];
            $delay=static fn($a,$b)=>$a&&$b&&$b>=$a?($b-$a)/3600:null;
            $attempt=$delay($start,$first);
            $send=$delay($start,$quote);
            $attempts=[];
            $visited=!empty($r['hitos']['primera_visita']);
            foreach($events[$key]??[] as [$type,$when,$source,$precision,$automatic]){
                if($target)$types[$type][$key]=true;
                if($automatic||$source!=='real'||$precision==='dia'||!in_array($type,['intento_humano','llamada_saliente'],true))continue;
                $time=self::time($when);
                if(!$time||($start&&$time<$start))continue;
                $attempts[$time]=$time;
            }
            sort($attempts);
            $second=null;
            if($first)foreach($attempts as $time){
                if($time>$first&&gmdate('Y-m-d',$time-18000)!==gmdate('Y-m-d',$first-18000)){
                    $second=$delay($first,$time);
                    break;
                }
            }
            $after=null;
            if($quote)foreach($attempts as $time){
                if($time>$quote&&gmdate('Y-m-d',$time-18000)!==gmdate('Y-m-d',$quote-18000)){
                    $after=$delay($quote,$time);
                    break;
                }
            }
            $metrics=['n'=>1,'first'=>$attempt,'quote'=>$send,'second'=>$second,
                'lateFirst'=>(int)($attempt>24),'lateQuote'=>(int)($send>24),
                'noQuote'=>(int)empty($r['conteos']['cotizaciones']),
                'history'=>(int)!empty($events[$key]),'after'=>$after,
                'noNext'=>(int)($send!==null&&$after===null),
                'over48'=>(int)($after>48),'within'=>(int)($after!==null&&$after<=48),
                'week'=>(int)($after>168),'month'=>(int)($after>720),
                'visitGap'=>(int)($visited&&empty($r['conteos']['cotizaciones'])),
                'same'=>(int)($first&&$first===$quote)];
            foreach(['all',$agent] as $who){
                $groups[$who]['name']=$who==='all'?'Empresa':$finding['name'];
                foreach($metrics as $field=>$value){
                    $groups[$who][(int)$target][$field]??=[];
                    if($value!==null)$groups[$who][(int)$target][$field][]=$value;
                }
            }
            if($target)$tickets[$key]=['name'=>$finding['name'],'date'=>substr($r['creada']??'—',0,10),
                'attempts'=>count($attempts),'reason'=>$finding['stage']]+$metrics;
        }
        uasort($groups,static fn($a,$b)=>count($b[1]['n']??[])<=>count($a[1]['n']??[]));
        $types=array_map('count',$types);
        arsort($types);
        return compact('groups','tickets','types','quality');
    }
}
