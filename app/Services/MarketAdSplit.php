<?php
declare(strict_types=1);
namespace App\Services;

/** Simulación en pesos. Respeta el calendario de pagos y el total de cada concepto. */
final class MarketAdSplit
{
    public static function build(array $ads,array $model,array $plans):array
    {
        $buyers=MarketSalesTargets::portals($plans,0)['marketing']??[];
        $rent=$model['plan']??[];
        if(!$buyers||count($rent)!==count($buyers)||!isset($ads['annual'])||empty($ads['lines']))return [];
        foreach($rent as $i=>$series){
            if(count($series)!==12||in_array(null,$series,true))return [];
            $rent[$i]=array_sum($series);
        }
        $rent[5]=array_sum($rent);
        $buyers[5]=array_sum($buyers);
        $groups=[];
        foreach($ads['lines'] as $line){
            $id=AdvisorReview::adChannel($line['name']);
            $name=$id===5?(trim($line['category']??'')?:$line['name']):AdvisorReview::CHANNELS[$id];
            $key=$id.'-'.$name;
            $groups[$key]??=['name'=>$name,'id'=>$id,'amount'=>array_fill(1,12,0)];
            for($n=1;$n<=12;$n++){
                $v=$line['months_values'][$n]??null;
                if(!is_numeric($v)||$v<0)return [];
                $groups[$key]['amount'][$n]+=$v;
            }
        }
        ksort($groups);
        $zero=['rent'=>0,'sale'=>0,'total'=>0];
        $periods=array_fill(0,13,$zero);
        foreach($groups as &$group){
            $id=$group['id'];
            $base=$buyers[$id]+$rent[$id];
            if(!$base&&array_sum($group['amount']))return [];
            $group['ratio']=$base?$buyers[$id]/$base:0;
            $paid=0;
            $group['rows']=[0=>$zero];
            foreach($group['amount'] as $n=>$amount){
                $paid+=$amount;
                $total=(int)round($paid)-$group['rows'][0]['total'];
                $sale=(int)round($paid*$group['ratio'])-$group['rows'][0]['sale'];
                $row=['rent'=>$total-$sale,'sale'=>$sale,'total'=>$total];
                $group['rows'][$n]=$row;
                foreach($row as $k=>$value){
                    $group['rows'][0][$k]+=$value;
                    $periods[$n][$k]+=$value;
                    $periods[0][$k]+=$value;
                }
            }
        }
        unset($group);
        foreach($periods as $n=>$row){
            $budget=$n?($ads['months'][$n]??null):$ads['annual'];
            if($budget===null||$row['total']!==(int)round($budget))return [];
        }
        return compact('groups','periods','buyers','rent');
    }
}
