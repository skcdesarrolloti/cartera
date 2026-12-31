<?php
declare(strict_types=1);
namespace App\Services;

final class MarketBehavior
{
    /** Only aggregates leave the server. One chain per eligible search. */
    public static function summarize(array $chains,array $index,bool $sales=false,array $labels=[],array $places=[]):array
    {
        $channelsByZone=$visitedSearches=$socialVisits=$reasons=$dates=$originsByRef=$exclusive=$wins=$people=$refs=$media=$byZone=[];
        $identified=$first=$linked=$withAds=$repeated=0;
        foreach($chains as $searchId=>$chain){
            $clients=$origins=$ads=[];
            foreach($chain as $task){
                $token=$task['id_cliente_anonimo']??null;
                if(is_string($token)&&trim($token)!=='')$clients[trim($token)]=true;
                $origin=$task['medio_primer_contacto']??null;
                if(is_string($origin)&&trim($origin)!=='')$origins[trim($origin)]=true;
                foreach($task['demanda']['anuncios_relacionados']??[] as $ad){
                    if(($ad['relacion']??'')!=='consultado'||empty($ad['ref']))continue;
                    $ref=trim((string)$ad['ref']);
                    $ads[$ref]=true;
                    $date=substr($task['creada']??'',0,10);
                    if($date!==''&&(!isset($dates[$ref][$searchId])||$date<$dates[$ref][$searchId]))$dates[$ref][$searchId]=$date;
                }
            }
            if(count($clients)===1){
                $identified++;
                $client=array_key_first($clients);
                $people[$client]=($people[$client]??0)+1;
            }
            if(count($origins)===1){
                $first++;
                $source=array_key_first($origins);
            }else{
                usort($chain,static fn($a,$b)=>[$a['creada'],$a['id']??0]<=>[$b['creada'],$b['id']??0]);
                $source=trim((string)($chain[0]['medio']??''))?:'Sin dato';
                if(count($origins)>1)$source='Por conciliar';
            }
            $media[$source]??=['first'=>0,'task'=>0];
            $media[$source][count($origins)===1?'first':'task']++;
            $wins[$source]??=['first'=>0,'task'=>0];
            $won=MarketDemandTrend::outcome($chain,[],$sales)==='won';
            if($won)$wins[$source][count($origins)===1?'first':'task']++;
            if(isset($places[$searchId])){
                [$place,$evidence]=$places[$searchId];
                $zoneKey=DistrictCoverage::key($place);
                $channelsByZone[$zoneKey]??=['name'=>$place,'channels'=>[]];
                $cell=&$channelsByZone[$zoneKey]['channels'][$source];
                $cell??=['n'=>0,'won'=>0,'first'=>0,'firstWon'=>0,'ad'=>0,'note'=>0];
                $cell['n']++;
                $cell['won']+=(int)$won;
                $cell['first']+=(int)(count($origins)===1);
                $cell['firstWon']+=(int)($won&&count($origins)===1);
                if(in_array($evidence,['note','ad'],true))$cell[$evidence]++;
                unset($cell);
            }
            foreach($chain as $task){
                if(!array_key_exists('socialVisits',$task))continue;
                if(is_numeric($task['socialVisits'])&&$task['socialVisits']>0)$visitedSearches[$source][$searchId]=true;
                $v=$task['socialVisits'];
                if(!array_key_exists($source,$socialVisits))$socialVisits[$source]=0;
                if(!is_numeric($v)||$v<0)$socialVisits[$source]=null;
                elseif($socialVisits[$source]!==null)$socialVisits[$source]+=(int)$v;
            }
            if($ads)$withAds++;
            $matched=false;
            $seenZones=[];
            foreach($ads as $ref=>$_){
                if(!isset($index[$ref]))continue;
                $matched=true;
                if(isset($labels[$searchId])){
                    $reason=$labels[$searchId];
                    $reasons[$ref][$reason]=($reasons[$ref][$reason]??0)+1;
                }
                $refs[$ref]=($refs[$ref]??0)+1;
                if(count($ads)===1)$exclusive[$ref]=($exclusive[$ref]??0)+1;
                if(count($origins)===1){
                    $originsByRef[$ref][$source]=($originsByRef[$ref][$source]??0)+1;
                }
                $zone=trim((string)($index[$ref]['barrio']??''));
                $key=DistrictCoverage::key($zone);
                if(in_array($key,['','sin dato','por confirmar','sin barrio'],true))continue;
                $byZone[$key]??=['zone'=>$zone,'total'=>0,'refs'=>[]];
                if(!isset($seenZones[$key]))$byZone[$key]['total']++;
                $seenZones[$key]=true;
                $byZone[$key]['refs'][$ref]=$refs[$ref];
            }
            if($matched)$linked++;
        }
        uasort($media,static fn($a,$b)=>array_sum($b)<=>array_sum($a));
        $clients=['Una búsqueda'=>[0,0],'Dos búsquedas'=>[0,0],'Tres o más'=>[0,0]];
        foreach($people as $n){
            $label=match($n){1=>'Una búsqueda',2=>'Dos búsquedas',default=>'Tres o más'};
            $clients[$label][0]++;
            $clients[$label][1]+=$n;
            if($n>1)$repeated++;
        }
        arsort($refs);
        $list=[];
        foreach($refs as $ref=>$n){
            if($n<2)break;
            $list[]=['ref'=>$ref,'code'=>$index[$ref]['codigo_inmueble']??null,'n'=>$n,'type'=>$index[$ref]['tipo']??'Sin dato','zone'=>$index[$ref]['barrio']??'Sin dato'];
        }
        $concentration=[];
        foreach($byZone as $zone){
            $n=max($zone['refs']);
            $top=array_keys($zone['refs'],$n,true);
            $concentration[]=['zone'=>$zone['zone'],'total'=>$zone['total'],'units'=>count($zone['refs']),
                'code'=>$index[$top[0]]['codigo_inmueble']??null,'type'=>$index[$top[0]]['tipo']??'Sin dato','ties'=>count($top),'n'=>$n];
        }
        usort($concentration,static fn($a,$b)=>$b['total']<=>$a['total'] ?: strcmp($a['zone'],$b['zone']));
        $lookup=[];
        foreach($index as $ref=>$unit){
            $code=$unit['codigo_inmueble']??null;
            if(!$code)continue;
            $zone=trim((string)($unit['barrio']??''));
            $district=$byZone[DistrictCoverage::key($zone)]??[];
            $channels=$originsByRef[$ref]??[];
            arsort($channels);
            $topCount=reset($channels)?:0;
            $history=$unit['history225']??[];
            $breakdown=$reasons[$ref]??[];
            arsort($breakdown);
            if(!empty($dates[$ref])){
                $history['first']=min($dates[$ref]);
                if(!empty($history['end'])){
                    $history['after']=count(array_filter($dates[$ref],static fn($d)=>$d>$history['end']));
                    if(isset($history['start'])){
                        $history['before']=count(array_filter($dates[$ref],static fn($d)=>$d<$history['start']));
                        $history['inside']=count($dates[$ref])-$history['before']-$history['after'];
                    }
                    if(empty($history['before']))$history['delay']=InventoryStrategy::elapsed($history['first'],$history['end']);
                }
            }
            $lookup[$code]=[
                $zone,trim((string)($unit['tipo']??'')),$refs[$ref]??0,$district['total']??0,
                count($district['refs']??[]),$exclusive[$ref]??0,array_sum($channels),
                $topCount?implode(' / ',array_keys($channels,$topCount,true)):'',$topCount,
                is_numeric($unit['importe']??null)?(float)$unit['importe']:null,
                is_numeric($unit['area_m2']??null)?(float)$unit['area_m2']:null,
                is_numeric($unit['estrato']??null)?(int)$unit['estrato']:null,
                is_numeric($unit['habitaciones']??null)?(int)$unit['habitaciones']:null,
                InventoryStrategy::furnishing($unit['amoblado']??null),$history,$breakdown
            ];
        }
        $visitedSearches=array_map('count',$visitedSearches);
        return compact('channelsByZone','visitedSearches','lookup','concentration','clients','repeated','identified','first','media','wins','socialVisits','withAds','linked','list')+['people'=>count($people),'properties'=>count($refs)];
    }

    public static function searchLabel(array $row,string $outcome):string
    {
        [$state,$cause,$source]=MarketUnmet::classification($row,$outcome);
        if($state==='won')return 'Con negocio · inmueble por conciliar';
        if(($row['resultado_busqueda']['estado']??'')==='sin_respuesta'||$cause==='silent'||$outcome==='silent')return 'Sin respuesta registrada';
        if($state==='lost')return MarketUnmet::CAUSES[$cause].($cause==='pendiente'?'':' · '.$source);
        return MarketUnmet::STATES[$state];
    }

    public static function history(array $unit,string $from,string $to,bool $sales):array
    {
        $result=[];
        foreach($unit['intervalos']??[] as $span){
            $end=substr($span['fin']??'',0,10);
            if(!empty($span['fin_desconocido'])||$end<$from||$end>$to||$end<=($result['end']??'')
                ||InventoryStrategy::elapsed($end,$to)===null)continue;
            if(DistrictCoverage::key($span['motivo_fin']??'')!==($sales?'vendido':'arrendado'))continue;
            $days=empty($span['inicio_desconocido'])?InventoryStrategy::elapsed($span['inicio']??null,$end):null;
            $result=['end'=>$end,'days'=>$days,'start'=>$days===null?null:substr($span['inicio'],0,10)];
        }
        $delivery=substr($unit['contrato_al_corte']['fecha_entrega']??'',0,10);
        if(!$sales&&$delivery>=$from&&InventoryStrategy::elapsed($delivery,$to)!==null)$result['delivery']=$delivery;
        if(($unit['situacion_al_corte']??'')==='disponible'){
            $result['available']=true;
            $result['age']=InventoryStrategy::age($unit,$to);
        }
        return $result;
    }
}
