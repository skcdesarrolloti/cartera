<?php
declare(strict_types=1);
namespace App\Services;

final class AdvisorGrowth
{
    public const TASKS=[5=>1104,1508=>207,2837=>834,900027001=>473,900027002=>473];

    /** A missing advisor is zero only inside a complete and reconciled monthly source. */
    public static function movements(array $reports,array $results,array $team,int $year,int $cut):array
    {
        if(!$cut)return [];
        $names=$rows=$bad=$seen=[];
        foreach($team as $key=>$p)$names[$key]=$p['name'];
        $add=static function($month,$id,$name,$n,$value,$code,$money)use(&$names,&$rows,&$bad){
            $id=(int)$id;
            if(!is_numeric($n)||!is_numeric($value)){$bad[$month][$code]=true;return;}
            $names[$id]??=$id?($name?:"Asesor $id"):'Sin asignar';
            $rows[$month][$id][$code]=($rows[$month][$id][$code]??0)+(int)$n;
            $rows[$month][$id][$money]=($rows[$month][$id][$money]??0)+(float)$value;
        };
        foreach($reports[9]['colocaciones']??[] as $r){
            $j=(int)$r['month'];
            if($j<1||$j>$cut||(int)$r['year']!==$year)continue;
            $add($j,$r['funcionario_id']??0,$r['funcionario']??'',$r['total']??null,$r['canon']??null,9,'entryCop');
        }
        foreach($reports['exitDetail']['items']??[] as $part){
            $j=(int)$part['month'];
            if($j<1||$j>$cut)continue;
            foreach($part['detalle']??[] as $r){
                $key=$r['_ID']??'';
                if($key===''||isset($seen[$key])){
                    $bad[$j][50]=true;
                    if(isset($seen[$key]))$bad[$seen[$key]][50]=true;
                    continue;
                }
                $seen[$key]=$j;
                $add($j,$r['id_empleado']??0,$r['funcionario']??'',1,$r['valor_canon']??null,50,49);
            }
        }
        $out=[];
        for($j=1;$j<=$cut;$j++){
            $group=$rows[$j]??[];
            foreach([[9,'entryCop'],[50,49]] as [$n,$cop]){
                if(isset($bad[$j][$n])||!isset($results[$j][$n],$results[$j][$cop])||
                    array_sum(array_column($group,$n))!=$results[$j][$n]||
                    abs(array_sum(array_column($group,$cop))-$results[$j][$cop])>=0.01)continue;
                foreach($names as $id=>$name){
                    $out[$id]['name']=$name;
                    $out[$id]['months'][$j][$n]=$group[$id][$n]??0;
                    $out[$id]['months'][$j][$cop]=$group[$id][$cop]??0;
                }
            }
        }
        foreach($out as $id=>$person){
            $list=$person['months'];
            if(!array_sum(array_column($list,9))&&!array_sum(array_column($list,50))){unset($out[$id]);continue;}
            for($j=1;$j<=$cut;$j++){
                $out[$id]['months'][$j]=AdvisorAmounts::derive($list[$j]??[]);
                $out[$id]['running'][$j]=AdvisorAmounts::totals($list,$j);
            }
        }
        return $out;
    }

    public static function funnel(array $team,array $comparison,int $id,int $year,int $month,int $cut,array $actual,array $target):array
    {
        $out=[];
        foreach($team as $key=>$p){
            if($id&&$id!==$key)continue;
            $weights=$p['targets'][14];
            $work=AdvisorReview::spread(self::TASKS[$key]??0,$weights);
            $live=$id?$target:($comparison[$key]['plan']??[]);
            $a=$id?$actual:($comparison[$key]['actual']??[]);
            $end=$month?:($year===2027&&$cut?$cut:12);
            $portion=static fn($arr)=>$month?($arr[$month-1]??null):array_sum(array_slice($arr,0,$end));
            $tasks=$portion($work);
            $studies=$portion($weights);
            $deals=$portion($p['targets'][9]);
            if($year===2027){
                $tasks=$live['tasks']??$tasks;
                $studies=$live[14]??$studies;
                $deals=$live[9]??$deals;
            }
            $historical=$year===2027&&!$cut&&!$month&&$key<900000000&&($p['history'][3]??0)>0;
            if($historical)$a=['tasks'=>$p['history'][3],'total'=>$p['history'][0],'entregados'=>$p['history'][2]];
            $ratio=static fn($n,$d)=>is_numeric($n)&&$d>0?100*$n/$d:null;
            $rates=[
                [$ratio($a['total']??null,$a['tasks']??null),$ratio($studies,$tasks)],
                [$ratio($a['entregados']??null,$a['total']??null),$ratio($deals,$studies)]
            ];
            $extra=null;
            if($studies>0&&($a['total']??0)>0&&isset($a['entregados'])){
                $extra=max(0,(int)ceil($a['total']*$deals/$studies)-$a['entregados']);
            }
            $out[$key]=['name'=>$p['name'],'tasks'=>$tasks,'studies'=>$studies,'deals'=>$deals,'extra'=>$extra,
                'actual'=>array_intersect_key($a,array_flip(['tasks','linked','total','entregados',9])),
                'historical'=>$historical,'rates'=>$rates];
        }
        return $out;
    }
}
