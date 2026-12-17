<?php
declare(strict_types=1);
namespace App\Services;

final class AdvisorComparison
{
    /** Keep only advisor totals. Reconcile each measure to the same closed period before publishing it. */
    public static function build(array $reports,array $results,array $budgets,array $team,int $year,int $month,int $cut):array
    {
        $end=$month?:($cut?:12);
        $start=$month?:1;
        $observed=$end<=$cut;
        $rows=$totals=$names=$invalid=[];
        foreach($team as $id=>$p)$names[$id]=$p['name'];
        $add=static function($id,$name,array $fields,int $sign=1)use(&$rows,&$names,&$invalid){
            $id=(int)$id;
            if(!isset($names[$id])||$names[$id]==="Asesor $id")$names[$id]=$id?($name?:"Asesor $id"):'Sin asignar';
            foreach($fields as $k=>$v){
                if(!is_numeric($v)){$invalid[$k]=true;continue;}
                $rows[$id][$k]=($rows[$id][$k]??0)+$sign*$v;
            }
        };
        foreach($budgets as $b){
            if((int)$b['id_area']!==1||!in_array((int)$b['id_tipo'],[9,10,14],true))continue;
            $id=(int)$b['id_empleado'];
            if($id>0)$names[$id]??=$b['funcionario']??"Asesor $id";
        }
        if($observed){
            foreach(['colocaciones','embudo_medio'] as $source){
                foreach($reports[9][$source]??[] as $r){
                    if((int)$r['year']!==$year||$r['month']<$start||$r['month']>$end)continue;
                    $add($r['funcionario_id']??0,$r['funcionario']??'', $source==='colocaciones'
                        ?[9=>$r['total']??null,'entryCop'=>$r['canon']??null]
                        :['tasks'=>$r['tareas']??null,'linked'=>$r['con_estudio']??null]);
                }
            }
            $seen=[];
            foreach($reports['exitDetail']['items']??[] as $period){
                if($period['month']<$start||$period['month']>$end)continue;
                foreach($period['detalle']??[] as $r){
                    $key=$r['_ID']??'';
                    if($key===''||isset($seen[$key])){$invalid[50]=$invalid[49]=true;continue;}
                    $seen[$key]=true;
                    $add($r['id_empleado']??0,$r['funcionario']??'',[50=>1,49=>$r['valor_canon']??null]);
                }
            }
            foreach(($month?['selected'=>1]:[14=>1,'open'=>-1]) as $key=>$sign){
                foreach($reports[$key]['por_funcionario']??[] as $r)
                    $add($r['id_empleado']??0,$r['funcionario']??'',['total'=>$r['total']??null,'aprobados'=>$r['aprobados']??null,'entregados'=>$r['entregados']??null],$sign);
            }
            foreach([9,'entryCop',50,49,'tasks','linked','total','aprobados','entregados'] as $key){
                $values=array_column(array_slice($results,$start-1,$end-$start+1),$key);
                $parts=array_column($rows,$key);
                if(isset($invalid[$key])||count($values)!==$end-$start+1||!$parts||min($parts)<0||
                    abs(array_sum($values)-array_sum($parts))>=0.01)continue;
                $totals[$key]=array_sum($values);
            }
        }
        $out=[];
        foreach($names as $id=>$name){
            $goals=$id?AdvisorReview::yearGoals($budgets,$id):[];
            $plan=[];
            for($j=$start;$j<=$end;$j++){
                foreach($goals[$j]??[] as $k=>$v)$plan[$k]=($plan[$k]??0)+$v;
            }
            $a=array_intersect_key($rows[$id]??[],$totals);
            if(!array_sum($plan)&&!array_sum($a))continue;
            if($observed&&($plan[9]??0)>0&&isset($totals[9])&&!isset($a[9])){
                $a[9]=0;
                if(isset($totals['entryCop']))$a['entryCop']=0;
            }
            $out[$id]=['name'=>$name,'actual'=>$a,'plan'=>$plan,'rates'=>AdvisorReview::values($a,$plan)];
        }
        return $out;
    }
}
