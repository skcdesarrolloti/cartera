<?php
declare(strict_types=1);
namespace App\Services;

final class MarketDemandTrend
{
    public static function compare(array $current,array $previous):array
    {
        if(!$previous || !$current || array_keys($current['series'])!==array_keys($previous['series']))return [];
        $rows=[];
        foreach($current['series'] as $i=>$r){
            $before=$previous['series'][$i]['n'];
            $now=$r['n'];
            $signal=match(true){
                count($current['series'])<2=>'Mes individual',
                $before>$previous['mean'] && $now>$current['mean']=>'Alta en ambos años',
                $before<$previous['mean'] && $now<$current['mean']=>'Baja en ambos años',
                $now>$current['mean']=>'Alta solo en el año elegido',
                default=>'Sin patrón común'
            };
            $rows[$i]=['before'=>$before,'now'=>$now,'delta'=>$now-$before,'signal'=>$signal];
        }
        return $rows;
    }
    public static function summarize(array $search,int $year,int $from,int $to):array
    {
        if(empty($search['count']) || $from<1 || $to>12 || $from>$to)return [];
        $series=[];
        for($i=$from;$i<=$to;$i++){
            $series[$i]=['n'=>0,'priced'=>0,'confirmed'=>0,'type'=>[],'area'=>[],'budget'=>[]];
        }
        foreach($search['crosses'] as $profile){
            $date=$profile['month'][0];
            $i=(int)substr($date,5);
            if(!isset($series[$i]) || $date!==sprintf('%04d-%02d',$year,$i))return [];
            $row=&$series[$i];
            $n=$profile['count'];
            $row['n']+=$n;
            if($profile['budget'][1]!=='missing')$row['priced']+=$n;
            if($profile['budget'][1]==='direct')$row['confirmed']+=$n;
            foreach(['type','area','budget'] as $key){
                [$value,$source]=$profile[$key];
                if($source==='missing'||$value==='Sin preferencia')continue;
                $row[$key][$value]=($row[$key][$value]??0)+$n;
            }
            unset($row);
        }
        $counts=array_column($series,'n');
        if(array_sum($counts)!==$search['count'])return [];
        $mean=$search['count']/count($series);
        $previous=null;
        foreach($series as &$row){
            $row['change']=$previous?100*($row['n']-$previous)/$previous:null;
            $previous=$row['n'];
            foreach(['type','area','budget'] as $key){
                $values=$row[$key];
                $top=$values?max($values):0;
                $names=array_keys($values,$top,true);
                $row[$key]=$top?implode(' / ',array_slice($names,0,2)).(count($names)>2?' …':'').' ('.$top.')':'—';
            }
        }
        unset($row);
        return ['series'=>$series,'mean'=>$mean,'max'=>max($counts),'min'=>min($counts)];
    }
}
