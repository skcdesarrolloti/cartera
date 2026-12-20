<?php
declare(strict_types=1);
namespace App\Services;

final class RentalSilence
{
    public static function read(array $query,int $id):array
    {
        $lost=self::fetch($query+['grupo'=>'perdida'],$id);
        if(isset($lost['warning']))return $lost;
        $won=self::fetch($query+['grupo'=>'entregada'],$id);
        if(isset($won['warning']))return $won;
        if(array_intersect_key($lost['rows'],$won['rows']))return ['warning'=>'Estados incompatibles. Vuelve a consultar.'];
        return self::analyze($lost['rows']+$won['rows'],$lost['events']+$won['events']);
    }

    public static function fetch(array $query,int $id):array
    {
        $query['limit']=500;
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
                if(isset($rows[$key]))$events[$key][$e['id']]=[$e['tipo'],$e['fecha'],$e['tipo_hora']??null,$e['precision']??null,!empty($e['automatico']),$e['detalle']['a']??null];
            }
            $next=(int)($page['siguiente_cursor']??0);
            if($next<=($query['cursor']??0))break;
            $query['cursor']=$next;
        }while(count($rows)<$total);
        if(count($rows)!==$total)return ['warning'=>'Historial incompleto. No se presentan cifras parciales.'];
        return compact('rows','events');
    }

    private static function time(?string $date):?int
    {
        return $date?(strtotime($date)?:null):null;
    }

    public static function analyze(array $rows,array $events):array
    {
        $groups=$tickets=$types=$quality=[];
        $silence=[];
        foreach(DemandEvidence::summarize($rows)['findings'] as $finding){
            if($finding['type']==='inferida'&&$finding['why']==='El cliente dejó de responder')$silence[$finding['id']]=true;
        }
        foreach($rows as $key=>$r){
            $target=isset($silence[$key]);
            if(!$target&&($r['estado']['comercial']??'')!=='Entregado')continue;
            $agent=(int)($r['responsable']['id_empleado']??0);
            $metrics=self::measure($r,$events[$key]??[],$types,$quality,$target);
            foreach(['all',$agent] as $who){
                $groups[$who]['name']=$who==='all'?'Empresa':($r['responsable']['nombre']??'Sin asignar');
                foreach($metrics as $field=>$value){
                    $groups[$who][(int)$target][$field]??=[];
                    if($value!==null)$groups[$who][(int)$target][$field][]=$value;
                }
            }
            $tickets[$key]=['cohort'=>$target?'Sin respuesta':'Entregada','name'=>($r['responsable']['nombre']??'Sin asignar'),'date'=>substr($r['creada']??'—',0,10)]+$metrics;
        }
        uasort($groups,static fn($a,$b)=>count($b[1]['n']??[])<=>count($a[1]['n']??[]));
        $types=array_map('count',$types);
        arsort($types);
        return compact('groups','tickets','types','quality');
    }

    private static function measure(array $r,array $history,array &$types,array &$quality,bool $target):array
    {
        $dates=[];
        foreach(['tarea_creada','primer_intento_humano','primera_cotizacion','primer_estudio','entrega'] as $hit){
            $meta=$r['hitos_evidencia'][$hit]??[];
            $origin=$meta['tipo_hora']??'sin clasificar';
            $stamp=self::time($r['hitos'][$hit]??null);
            if($target)$quality[$hit][$origin]=($quality[$hit][$origin]??0)+1;
            $dates[$hit]=$origin==='real'?$stamp:null;
        }
        $start=$dates['tarea_creada'];
        $first=$dates['primer_intento_humano'];
        $quote=$dates['primera_cotizacion'];
        $attempts=[];
        $visited=!empty($r['hitos']['primera_visita']);
        foreach($history as [$type,$when,$source,$precision,$automatic]){
            if($target)$types[$type][$r['id']]=true;
            if($automatic||$source!=='real'||$precision==='dia'||!in_array($type,['intento_humano','llamada_saliente'],true))continue;
            $time=self::time($when);
            if(!$time||($start&&$time<$start))continue;
            $attempts[$time]=$time;
        }
        sort($attempts);
        $stop=$dates['primer_estudio']??$dates['entrega'];
        $retake=null;
        if($quote)foreach($attempts as $time){
            if($time>$quote&&(!$stop||$time<$stop)){
                $retake=$time;
                break;
            }
        }
        $firstHours=CommercialHours::elapsed($start,$first);
        $quoteHours=CommercialHours::elapsed($start,$quote);
        $afterHours=CommercialHours::elapsed($quote,$retake);
        $advanced=$quote&&$stop&&$stop>=$quote&&CommercialHours::elapsed($quote,$stop)<=8;
        return ['attempts'=>count($attempts),'n'=>1,'first'=>$firstHours,'quote'=>$quoteHours,'after'=>$afterHours,
            'lateFirst'=>(int)($firstHours>1),'lateQuote'=>(int)($quoteHours>4),
            'noQuote'=>(int)empty($r['conteos']['cotizaciones']),
            'history'=>(int)!empty($history),
            'over8'=>(int)($afterHours>8),'within'=>(int)($afterHours!==null&&$afterHours<=8),
            'advanced'=>(int)($advanced&&$afterHours===null),
            'noNext'=>(int)($quoteHours!==null&&!$advanced&&$afterHours===null&&(!$stop||$stop>=$quote)),
            'prior'=>(int)($quoteHours!==null&&$stop&&$stop<$quote),
            'visitGap'=>(int)($visited&&empty($r['conteos']['cotizaciones'])),
            'same'=>(int)($first&&$first===$quote)];
    }

    public static function conversion(array $query,int $id):array
    {
        return self::fromBatch(self::fetch($query,$id));
    }

    public static function fromBatch(array $batch):array
    {
        if(isset($batch['warning']))return $batch;
        $times=$types=$quality=[];
        foreach($batch['rows'] as $key=>$r){
            if(in_array($r['estado']['comercial']??'',['Captado','Recaptado','Duplicado','Vendido'],true))continue;
            $times[]=self::measure($r,$batch['events'][$key]??[],$types,$quality,false)+[
                'agent'=>(int)($r['responsable']['id_empleado']??0),
                'won'=>(int)(($r['estado']['comercial']??'')==='Entregado'),
            ];
        }
        return ['conversion'=>ConversionTiming::summarize($times)];
    }
}
