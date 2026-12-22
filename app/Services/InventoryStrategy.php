<?php
declare(strict_types=1);
namespace App\Services;

final class InventoryStrategy
{
    public static function elapsed(?string $start,string $end):?int
    {
        $start=substr((string)$start,0,10);
        if(!$start||$start>$end)return null;
        $a=\DateTimeImmutable::createFromFormat('!Y-m-d',$start);
        $b=\DateTimeImmutable::createFromFormat('!Y-m-d',$end);
        return $a&&$b&&$a->format('Y-m-d')===$start&&$b->format('Y-m-d')===$end?$a->diff($b)->days:null;
    }

    public static function age(array $row,string $date):?int
    {
        $active=[];
        foreach($row['intervalos']??[] as $span){
            $end=substr($span['fin']??'',0,10);
            $days=self::elapsed($span['inicio']??null,$date);
            if($days!==null&&empty($span['fin_desconocido'])&&($end?$end>$date:!empty($span['vigente'])))$active[]=$days;
        }
        return count($active)===1?$active[0]:null;
    }

    public static function build(array $data,int $year,int $month,string $today):array
    {
        $prior=$year-1;
        $from=sprintf('%04d-%02d-01',$prior,$month?:1);
        $to=min($today,$month?(new \DateTimeImmutable($from))->format('Y-m-t'):"$prior-12-31");
        $plan=$types=$exits=$seen=[];
        foreach($data['inventoryPlan']['presupuestos']??[] as $p){
            if((int)($p['year']??0)!==$year||($month&&(int)$p['month']!==$month)||!is_numeric($p['value']??null))continue;
            $key=match([$p['area'],$p['tipo_presupuesto'],$p['tipo_valor']]){
                ['Arrendamientos','Numero de negocios','cantidad']=>'rent',
                ['Arrendamientos','Numero de negocios','valor']=>'value',
                ['Ventas','Valores de negocios','valor']=>'sales',
                default=>null
            };
            if($key)$plan[$key]=($plan[$key]??0)+(float)$p['value'];
        }
        $homes=$high=0;
        foreach($data['inventoryDeals']['items']??[] as $item){
            foreach($item['detalle']??[] as $r){
                $date=substr($r['fecha_entrega']??'',0,10);
                $id=$r['_ID']??null;
                if(!$id||isset($seen[$id])||$date<$from||$date>$to)continue;
                $seen[$id]=true;
                $type=trim($r['tipo_inmueble']??'')?:'Sin tipo';
                $types[$type]??=['n'=>0,'prices'=>[],'homes'=>0,'high'=>0];
                $types[$type]['n']++;
                if(($r['valor_canon']??0)>0)$types[$type]['prices'][]=(float)$r['valor_canon'];
                if(($r['destinacion']??'')==='Vivienda'){
                    $homes++;$types[$type]['homes']++;
                    if(in_array((string)($r['estrato']??''),['5','6'],true)){$high++;$types[$type]['high']++;}
                }
            }
        }
        // Una salida por referencia, la última con motivo comercial en el período.
        foreach($data['current']['inmuebles']??[] as $r){
            $ref=$r['ref']??null;
            if(!$ref)continue;
            foreach($r['intervalos']??[] as $span){
                $end=substr($span['fin']??'',0,10);
                $reason=$span['motivo_fin']??'';
                if(!in_array($reason,['Arrendado','Vendido'],true)||$end<$from||$end>$to||!empty($span['fin_desconocido'])||$end<=($exits[$ref]['end']??''))continue;
                $exits[$ref]=['end'=>$end,'reason'=>$reason,'type'=>$r['tipo']?:'Sin tipo','zone'=>$r['barrio']?:'Sin barrio',
                    'mode'=>$r['modalidad'],'days'=>self::elapsed($span['inicio']??null,$end)];
            }
        }
        $exits=array_values($exits);
        return compact('from','to','plan','types','homes','high','exits');
    }
}
