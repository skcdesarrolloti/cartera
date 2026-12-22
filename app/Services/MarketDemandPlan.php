<?php
namespace App\Services;

final class MarketDemandPlan
{
    public static function rental2027(array $team,int $rateBps=945):array
    {
        $tasks=$marketing=$deals=array_fill(0,12,0);
        if($rateBps<=0||$rateBps>10000)return [];
        foreach(AdvisorGrowth::TASKS as $id=>$quota){
            $targets=$team[$id]['targets']??[];
            $weights=array_values($targets[14]??[]);
            $bookings=array_values($targets[9]??[]);
            if(count($weights)!==12||count($bookings)!==12||!array_sum($weights))return [];
            $index=array_search($id,array_keys(AdvisorGrowth::TASKS),true);
            $work=AdvisorReview::spread($quota,$weights);
            $digital=AdvisorReview::spread(MarketGrowth::RENTAL_PLAN_2027[$index],$weights);
            foreach($work as $i=>$count){
                $tasks[$i]+=$count;
                $marketing[$i]+=$digital[$i];
                $deals[$i]+=(int)$bookings[$i];
            }
        }
        $need=(int)ceil(array_sum($deals)*10000/$rateBps);
        $unique=AdvisorReview::spread($need,$deals);
        $share=(int)round($need*array_sum($marketing)/array_sum($tasks));
        $digital=AdvisorReview::spread($share,$unique);
        $rows=[];
        foreach($tasks as $i=>$count){
            $rows[$i+1]=[$deals[$i],$count,$marketing[$i],$unique[$i],$digital[$i],$unique[$i]-$digital[$i]];
        }
        return $rows;
    }
}
