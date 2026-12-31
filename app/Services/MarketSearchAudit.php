<?php
declare(strict_types=1);
namespace App\Services;

final class MarketSearchAudit
{
    public const RESULTS=['silent'=>'Sin respuesta','won'=>'Con cierre','stock'=>'Oferta','price'=>'Precio','service'=>'Atención','unknown'=>'Otros motivos','other'=>'Otro estado'];
    public const FIELDS=['match'=>'Compatibilidad','listed'=>'Publicación por barrio y tipo','quote'=>'Cotización','follow'=>'Seguimiento'];

    public static function supply(array $stock):array
    {
        $dates=[];
        foreach($stock['inmuebles']??[] as $unit){
            if(!in_array($unit['modalidad']??'',['arriendo','mixta'],true))continue;
            $zone=DistrictCoverage::key($unit['barrio']??'');
            $type=DistrictCoverage::key($unit['tipo']??'');
            foreach($unit['intervalos']??[] as $span){
                $lo=substr($span['inicio']??'',0,10);
                $hi=substr($span['fin']??'',0,10);
                $dates[$zone][$type][]=[$lo,$hi,!$lo||!empty($span['fin_desconocido'])||(!$hi&&empty($span['vigente']))];
            }
        }
        return ['dates'=>$dates,'full'=>($stock['cobertura_historica']['completa']??false)===true];
    }

    public static function events(array $history,array $page,bool $responses=false):?array
    {
        if(!is_array($history['eventos']??null))return null;
        foreach(['total','siguiente_cursor'] as $field){
            if((int)($history['paginacion'][$field]??0)!==(int)($page['paginacion'][$field]??0))return null;
        }
        $ids=array_fill_keys(array_column($page['filas'],'id'),true);
        $events=[];
        foreach($history['eventos'] as $event){
            $id=$event['id_tarea']??0;
            if(!$id)continue;
            if(!isset($ids[$id]))return null;
            if(!empty($event['automatico'])||($event['tipo_hora']??null)!=='real'||($event['precision']??null)==='dia')continue;
            if(!in_array($event['tipo']??'', $responses?['respuesta_efectiva']:['intento_humano','llamada_saliente'],true))continue;
            if($time=self::time($event['fecha']??''))$events[$id][$time]=$time;
        }
        return $events;
    }

    private static function time(?string $stamp):?int
    {
        if(!$stamp||!preg_match('/^\d{4}-\d\d-\d\d[ T]\d\d:\d\d/',$stamp))return null;
        try{return (new \DateTimeImmutable($stamp,new \DateTimeZone('America/Bogota')))->getTimestamp();}
        catch(\Throwable){return null;}
    }

    private static function hit(array $row,string $field):?int
    {
        $meta=$row['hitos_evidencia'][$field]??[];
        if(($meta['tipo_hora']??null)!=='real'||($meta['precision']??'')==='dia')return null;
        return self::time($row['hitos'][$field]??null);
    }

    public static function contact21(array $row,?array $events,string $month,bool $response=false,?int &$first=null,?int $after=null):?string
    {
        $start=self::time($row['creada']??null);
        if(!$start)return null;
        $times=array_values($events??[]);
        $first=null;
        $field=$response?'primera_respuesta_efectiva':'primer_intento_humano';
        if(empty($row['hitos_evidencia'][$field]['automatico'])&&($hit=self::hit($row,$field)))$times[]=$hit;
        sort($times);
        $zone=new \DateTimeZone('America/Bogota');
        foreach($times as $time){
            if($time<max($start,$after??0)||$time>time())continue;
            $date=(new \DateTimeImmutable('@'.$time))->setTimezone($zone);
            if($date->format('Y-m')===$month){$first=$time;return $date->format('d/m H:i');}
        }
        return $events===null?null:'';
    }

    public static function stages21(array $row,?array $events,?array $responses,string $month,bool $sales):array
    {
        $contact=self::contact21($row,$events,$month,false,$first);
        $talk=self::contact21($row,$responses,$month,true,$reply,$first);
        if($talk===''&&!array_key_exists('primera_respuesta_efectiva',$row['hitos']??[])&&!$responses)$talk=null;
        $d=$row['demanda']??[];
        $discarded=!$sales&&!empty($d['canon_tope_descartado']);
        $trace=MarketBalance47::registration($d,$sales,$discarded?'invalid':'direct');
        $budget=$trace===null?'unknown':(!$trace[1]?'invalid':(MarketBalance47::answer($d['tiene_presupuesto'])?'yes':'no'));
        $amount=$d[$sales?'precio_compra_maximo':'canon_tope']??null;
        $direct=!$discarded&&is_numeric($amount)&&$amount>0;
        return compact('contact','talk','budget','direct');
    }

    private static function listed(array $cross,array $supply,string $date):string
    {
        $type=DistrictCoverage::key($cross['type'][0]);
        $unknown=empty($supply['full'])||!$cross['districts']||$cross['type'][1]==='missing';
        foreach($cross['districts'] as $zone){
            if(!isset($supply['dates'][$zone][$type]))$unknown=true;
            foreach($supply['dates'][$zone][$type]??[] as [$from,$to,$uncertain]){
                if($from>$date||($to&&$to<$date))continue;
                if(!$uncertain)return 'Con publicación';
                $unknown=true;
            }
        }
        return $unknown?'Sin base':'Sin publicación ese día';
    }

    public static function recordTiming(array &$groups,string $result,array $person,array $cross):void
    {
        if(!in_array($result,['won','silent'],true))return;
        $name=trim($person['nombre']??'')?:'Sin asignar';
        $id=(int)($person['id_empleado']??0);
        $quote=$cross['quote'][0];
        $follow=$cross['follow'][0];
        $metrics=['n'=>1,'quote'=>(int)($quote==='En 2 h o menos'),'late'=>(int)($quote==='Más de 2 h'),
            'missing'=>(int)($quote==='Sin cotización registrada'),'unverified'=>(int)($quote==='Sin hora verificable'),
            'early'=>(int)in_array($follow,['Estudio previo','Estudio en plazo'],true),
            'follow'=>(int)($follow==='En 8 h o menos'),'delayed'=>(int)($follow==='Más de 8 h'),
            'absent'=>(int)($follow==='Sin retoma registrada'),
            'both'=>(int)($quote==='En 2 h o menos'&&$follow==='En 8 h o menos')];
        $metrics['eligible']=$metrics['follow']+$metrics['delayed']+$metrics['absent'];
        $metrics['pending']=1-$metrics['early']-$metrics['eligible'];
        foreach(['all'=>'Consolidado',($id?:'name:'.$name)=>$name] as $key=>$label){
            $groups[$key]['name']=$label;
            foreach($metrics as $metric=>$value)$groups[$key][$result][$metric]=($groups[$key][$result][$metric]??0)+$value;
        }
    }

    public static function measure(array $chain,array $cross,array $supply):array
    {
        usort($chain,static fn($a,$b)=>strcmp($a['creada'],$b['creada']));
        $first=$chain[0];
        $day=substr($first['creada'],0,10);
        $listed=self::listed($cross,$supply,$day);
        $match=$first['oferta_al_solicitar']??[];
        $verified=($match['verificada']??false)===true&&($match['fecha']??null)===$day
            && is_int($match['compatibles']??null)&&$match['compatibles']>=0;
        $compat=$verified?($match['compatibles']?'Compatible':'Sin compatible'):'Por verificar';
        $start=self::hit($first,'tarea_creada');
        $quotes=$stops=$attempts=$contacts=[];
        $hasQuote=$incomplete=false;
        foreach($chain as $row){
            if($contact=self::hit($row,'primer_intento_humano'))$contacts[]=$contact;
            $quote=self::hit($row,'primera_cotizacion');
            if($quote)$quotes[]=$quote;
            $hasQuote=$hasQuote||!empty($row['hitos']['primera_cotizacion'])||!empty($row['conteos']['cotizaciones']);
            if($stop=self::hit($row,'primer_estudio'))$stops[]=$stop;
            if(!isset($row['attempts']))$incomplete=true;
            foreach($row['attempts']??[] as $time)$attempts[]=$time;
        }
        $quote=$quotes?min($quotes):null;
        $elapsed=CommercialHours::elapsed($start,$quote);
        $timing=$elapsed===null?($hasQuote?'Sin hora verificable':'Sin cotización registrada'):($elapsed<=2?'En 2 h o menos':'Más de 2 h');
        $stop=$stops?min($stops):null;
        $follow='Sin base de cotización';
        if($quote&&(!$start||$quote>=$start)){
            $next=array_filter($attempts,static fn($t)=>$t>$quote&&(!$stop||$t<$stop));
            $follow=match(true){
                $incomplete=>'Historial pendiente',
                (bool)$next=>CommercialHours::elapsed($quote,min($next))<=8?'En 8 h o menos':'Más de 8 h',
                $stop&&$stop<=$quote=>'Estudio previo',
                $stop&&CommercialHours::elapsed($quote,$stop)<=8=>'Estudio en plazo',
                default=>'Sin retoma registrada'
            };
        }
        $firstHours=CommercialHours::elapsed($start,$contacts?min($contacts):null);
        $attention=$firstHours===null?'Sin hora verificable':($firstHours<=1?'En 1 h o menos':'Más de 1 h');
        return ['match'=>[$compat,'task'],'listed'=>[$listed,'task'],'quote'=>[$timing,'task'],'follow'=>[$follow,'task'],'attention'=>[$attention,'task']];
    }
}
