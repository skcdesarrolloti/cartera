<?php
declare(strict_types=1);
namespace App\Services;

final class AdvisorGrowth
{
    public const TASKS=[5=>1104,1508=>207,2837=>834,900027001=>473,900027002=>473];

    /** Closed insurance applications, Jan–Nov 2026, as of the annual agreement.
     * Rejections, withdrawals before approval, withdrawals after approval.
     * Deferred, waiting and pending delivery cases are excluded. */
    private const LOSSES=[5=>[24,4,16],1508=>[14,16,15],2837=>[7,1,13]];

    public static function prevention(array $team,array $plan):array
    {
        $out=[];
        $pool=array_map('array_sum',array_map(null,...array_values(self::LOSSES)));
        foreach($plan as $key=>$row){
            [$s,$p,$d]=$team[$key]['history'];
            [$reject,$early,$late]=self::LOSSES[$key]??$pool;
            if(!$s||!$p||!isset($row['approved']))continue;
            $studies=$row['studies'];$approved=$row['approved'];
            $gain=max(0,$approved-(int)round($studies*$p/$s));
            $close=max(0,$row['deals']-(int)round($approved*$d/$p));
            [$r,$e]=AdvisorReview::spread($gain,[$reject,$early]);
            $out[$key]=['name'=>$row['name'],'reference'=>[$reject,$early,$late],
                'pooled'=>!isset(self::LOSSES[$key]),'before'=>$gain,'after'=>$close,
                'reduce'=>[$r,$e,$close],'expected'=>[(int)round($studies*$reject/$s),
                    (int)round($studies*$early/$s),(int)round($approved*$late/$p)]];
        }
        return $out;
    }

    public static function observations(array $comparison,string $name,array $actual,array $goals,bool $company):array
    {
        $rows=[];
        foreach($comparison as $person){
            $a=$person['actual'];
            if(!isset($a['tasks'])&&!isset($a['total'])&&!isset($a[9])&&empty($person['plan'][14]))continue;
            $rows[]=['name'=>$person['name'],'actual'=>$a,'plan'=>$person['plan']];
        }
        $rows[]=['name'=>$company?'Empresa':$name,'actual'=>$actual,'plan'=>$goals];
        foreach($rows as &$r){
            $r['rates']=array_column(self::stages($r+['tasks'=>null,'studies'=>null,'approved'=>null,'deals'=>null]),0);
        }
        return $rows;
    }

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

    /** Split the required relative lift equally between approval and delivery, before rounding. */
    public static function approvals(array $history,int $studies,int $deals):?int
    {
        if(!$studies&&!$deals)return 0;
        if($deals>$studies||min($history[0]??0,$history[1]??0,$history[2]??0)<=0)return null;
        $goal=$history[1]*sqrt($studies*$deals/($history[0]*$history[2]));
        return min($studies,max($deals,(int)round($goal)));
    }

    public static function stages(array $row):array
    {
        $ratio=static fn($n,$d)=>is_numeric($n)&&$d>0?100*$n/$d:null;
        $a=$row['actual'];
        $rates=static fn($t,$s,$p,$d)=>[$ratio($s,$t),$ratio($p,$s),$ratio($d,$p),$ratio($d,$s),$ratio($d,$t)];
        return array_map(null,$rates($a['tasks']??null,$a['total']??null,$a['aprobados']??null,$a['entregados']??null),
            $rates($row['tasks'],$row['studies'],$row['approved'],$row['deals']));
    }

    public static function budgetCoverage(array $budgets,int $advisor):array
    {
        $labels=['3.cantidad'=>'Precaptaciones','5.cantidad'=>'Captaciones','56.cantidad'=>'Efectividad de precaptación',
            '16.cantidad'=>'Tareas de colocación','14.cantidad'=>'Estudios','14.valor'=>'Valor de estudios',
            '9.cantidad'=>'Negocios','9.valor'=>'Cánones','13.cantidad'=>'Oferta inmobiliaria',
            '6.cantidad'=>'Actualizaciones','7.cantidad'=>'Recaptaciones','8.cantidad'=>'Retención','11.cantidad'=>'Avisos nuevos',
            '15.cantidad'=>'Tareas de captación','12.cantidad'=>'Cuota mínima','51.cantidad'=>'Miembros del fondo PPH','4.cantidad'=>'Club PPH (en revisión)'];
        if(!$advisor)$labels+=['50.cantidad'=>'Desocupaciones','49.valor'=>'Valor de salidas'];
        $months=[];
        foreach($budgets as $r){
            $id=(int)$r['id_empleado'];
            $m=(int)$r['month'];
            if((int)$r['id_area']!==1||($advisor&&$id!==$advisor)||!$id||$m<1||$m>12||!is_numeric($r['value']??null))continue;
            $key=$r['id_tipo'].'.'.$r['tipo_valor'];
            if($key==='10.valor')$key='9.valor';
            $months[$key][$id][$m]=true;
        }
        $coverage=[];
        foreach($labels as $key=>$label){
            $people=$advisor?[$advisor]:(in_array($key,['50.cantidad','49.valor'],true)?array_keys($months[$key]??[]):array_keys(self::TASKS));
            $counts=array_map(static fn($id)=>count($months[$key][$id]??[]),$people);
            $coverage[$label]=[array_sum($counts),12*max(1,count($people))];
        }
        return $coverage;
    }

    public static function objectives(array $data):array
    {
        $rows=$data['funnel']??[];
        if(!$rows)return [];
        $plan=$data['funnelTotal']??reset($rows);
        $staff=$data['staff']??0;
        $tasks=$plan['tasks'];
        $studies=$plan['studies'];
        $deals=$plan['deals'];
        $required=$tasks>0?(int)ceil($tasks/5):null;
        $gap=isset($required,$studies)?max(0,$required-$studies):null;
        return [
            'plan'=>$plan,'gap'=>$gap,'required'=>$required,
            'metrics'=>[
                'Eficacia'=>$deals>0?'100 %':'—',
                'Eficiencia piloto'=>$tasks>0?'20 %':'—',
                'Efectividad'=>AdvisorReview::pct($deals,$studies),
                'Productividad'=>$staff&&isset($deals)?number_format($deals/$staff,2,',','.').' / mes':'—',
            ],
        ];
    }

    public static function consolidated(array $rows,array $actual):array
    {
        if(!$actual&&in_array(true,array_column($rows,'historical'),true)){
            foreach(['tasks','total','aprobados','entregados'] as $field)
                $actual[$field]=array_sum(array_column(array_column($rows,'actual'),$field));
        }
        $row=['name'=>'Empresa','actual'=>$actual];
        foreach(['tasks','studies','approved','deals'] as $key){
            $v=array_filter(array_column($rows,$key),'is_numeric');
            $row[$key]=count($v)===count($rows)?array_sum($v):null;
        }
        $row['stages']=self::stages($row);
        if(($actual['total']??0)>0&&isset($actual['entregados'])&&$row['studies']>0)
            $row['extra']=max(0,(int)ceil($actual['total']*$row['deals']/$row['studies'])-$actual['entregados']);
        return $row;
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
            $needed=array_sum($p['targets'][9]);
            $annual=self::approvals($p['history'],array_sum($weights),$needed);
            $remaining=array_map(static fn($s,$d)=>max(0,$s-$d),$weights,$p['targets'][9]);
            $approved=$annual===null?null:$deals+$portion(AdvisorReview::spread($annual-$needed,$remaining));
            if($year===2027){
                $tasks=$live['tasks']??$tasks;
                if(($live[14]??$studies)!=$studies||($live[9]??$deals)!=$deals)
                    $approved=self::approvals($p['history'],$live[14]??$studies,$live[9]??$deals);
                $studies=$live[14]??$studies;
                $deals=$live[9]??$deals;
            }
            $historical=$year===2027&&!$cut&&!$month&&$key<900000000&&($p['history'][3]??0)>0;
            if($historical)$a=['tasks'=>$p['history'][3],'total'=>$p['history'][0],'aprobados'=>$p['history'][1],'entregados'=>$p['history'][2]];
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
                'approved'=>$approved,'actual'=>array_intersect_key($a,array_flip(['tasks','linked','total','aprobados','entregados',9])),
                'historical'=>$historical,'rates'=>$rates];
            $out[$key]['stages']=self::stages($out[$key]);
        }
        return $out;
    }
}
