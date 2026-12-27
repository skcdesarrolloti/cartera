<?php
declare(strict_types=1);
namespace App\Services;

final class InventoryStrategy
{
    public static function window(int $year,int $month,string $today):array
    {
        $start=sprintf('%04d-%02d-01',$year,$month?:1);
        $end=$month?(new \DateTimeImmutable($start))->format('Y-m-t'):"$year-12-31";
        return [$start,$start>$today?null:min($today,$end)];
    }

    public static function furnishing(mixed $value):string
    {
        if(is_bool($value))return $value?'Amoblado':'Sin amoblar';
        return match(mb_strtolower(trim((string)$value))){
            '1','sí','si','amoblado'=>'Amoblado',
            '0','no','sin amoblar','no amoblado'=>'Sin amoblar',
            'semiamoblado','parcial'=>'Parcial',
            default=>'Sin confirmar'
        };
    }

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
                ['Arrendamientos','Captaciones','cantidad']=>'captures',
                ['Ventas','Valores de negocios','valor']=>'sales',
                default=>null
            };
            if($key)$plan[$key]=($plan[$key]??0)+(float)$p['value'];
        }
        $homes=$high=0;
        $uses=$strata=[];
        $wait=['days'=>0,'n'=>0,'total'=>0];
        foreach($data['inventoryTimes']['colocaciones']??[] as $row){
            if((int)$row['year']!==$prior||($month&&(int)$row['month']!==$month))continue;
            $wait['days']+=(float)($row['vitrina_sum']??0);
            $wait['n']+=(int)($row['vitrina_n']??0);
            $wait['total']+=(int)($row['total']??0);
        }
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
                $use=trim($r['destinacion']??'')?:'Sin confirmar';
                $uses[$use]??=['n'=>0,'sum'=>0,'priced'=>0];
                $uses[$use]['n']++;
                if(($r['valor_canon']??0)>0){
                    $uses[$use]['sum']+=(float)$r['valor_canon'];
                    $uses[$use]['priced']++;
                }
                if(($r['destinacion']??'')==='Vivienda'){
                    $homes++;$types[$type]['homes']++;
                    $stratum=(int)($r['estrato']??0);
                    if($stratum<1||$stratum>6)$stratum=0;
                    $strata[$stratum]??=['n'=>0,'prices'=>[]];
                    $strata[$stratum]['n']++;
                    if(($r['valor_canon']??0)>0)$strata[$stratum]['prices'][]=(float)$r['valor_canon'];
                    if(in_array((string)($r['estrato']??''),['5','6'],true)){$high++;$types[$type]['high']++;}
                }
            }
        }
        // El histórico puede contener fichas que ya no figuran en el corte operativo.
        $history=substr($data['base']['corte']['fecha']??'',0,4)===(string)$prior?($data['base']['inmuebles']??[]):[];
        foreach(array_merge($history,$data['current']['inmuebles']??[]) as $r){
            $ref=$r['ref']??null;
            if(!$ref)continue;
            foreach($r['intervalos']??[] as $span){
                $end=substr($span['fin']??'',0,10);
                $reason=$span['motivo_fin']??'';
                if(!in_array($reason,['Arrendado','Vendido'],true)||$end<$from||$end>$to||!empty($span['fin_desconocido'])||$end<=($exits[$ref]['end']??''))continue;
                $exits[$ref]=['ref'=>$ref,'stratum'=>$r['estrato']??null,'price'=>$r[$reason==='Vendido'?'precio_venta':'canon']??null,
                    'area'=>InventoryValue::reviewArea($r)?null:($r['area_m2']??null),'use'=>trim((string)($r['destinacion']??'')),
                    'furnished'=>self::furnishing($r['amoblado']??null),
                    'end'=>$end,'reason'=>$reason,'type'=>$r['tipo']?:'Sin tipo','zone'=>$r['barrio']?:'Sin barrio',
                    'mode'=>$r['modalidad'],'days'=>self::elapsed($span['inicio']??null,$end)];
            }
        }
        $exits=array_values($exits);
        return compact('from','to','plan','types','homes','high','uses','exits','wait','strata');
    }
}
