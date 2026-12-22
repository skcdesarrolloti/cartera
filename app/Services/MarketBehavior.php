<?php
declare(strict_types=1);
namespace App\Services;

final class MarketBehavior
{
    /** Only aggregates leave the server. One chain per eligible search. */
    public static function summarize(array $chains,array $index):array
    {
        $people=$refs=$media=[];
        $identified=$first=$linked=$withAds=$repeated=0;
        foreach($chains as $chain){
            $clients=$origins=$ads=[];
            foreach($chain as $task){
                $token=$task['id_cliente_anonimo']??null;
                if(is_string($token)&&trim($token)!=='')$clients[trim($token)]=true;
                $origin=$task['medio_primer_contacto']??null;
                if(is_string($origin)&&trim($origin)!=='')$origins[trim($origin)]=true;
                foreach($task['demanda']['anuncios_relacionados']??[] as $ad){
                    if(($ad['relacion']??'')!=='consultado'||empty($ad['ref']))continue;
                    $ads[trim((string)$ad['ref'])]=true;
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
            if($ads)$withAds++;
            $matched=false;
            foreach($ads as $ref=>$_){
                if(!isset($index[$ref]))continue;
                $matched=true;
                $refs[$ref]=($refs[$ref]??0)+1;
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
            $list[]=['ref'=>$ref,'n'=>$n,'type'=>$index[$ref]['tipo']??'Sin dato','zone'=>$index[$ref]['barrio']??'Sin dato'];
        }
        return compact('clients','repeated','identified','first','media','withAds','linked','list')+['people'=>count($people),'properties'=>count($refs)];
    }
}
