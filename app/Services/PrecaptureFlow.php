<?php
declare(strict_types=1);
namespace App\Services;

/** Count the same registration cohort at both stages, regardless of reassignment. */
final class PrecaptureFlow
{
    private const ZERO=['total'=>0,'contactadas'=>0,'convertidas'=>0,'publicadas'=>0];

    public static function rates(array $counts):array
    {
        return [AdvisorReview::pct($counts['convertidas'],$counts['total']),
            AdvisorReview::pct($counts['publicadas'],$counts['convertidas'])];
    }

    public static function build(array $api,int $year,int $end,int $cut,array $people,array $goals=[],array $inactive=[]):array
    {
        $records=$verified=[];
        foreach($api['conversion']['filas_registro']??[] as $row){
            $id=(int)$row['funcionario_id'];
            $m=(int)$row['month'];
            if((int)$row['year']===$year&&isset($people[$id])&&$m>=1&&$m<=$cut)$records[$m][$id][]=$row;
        }
        foreach($api['precaptaciones']['items']??[] as $item){
            $events=$item['detalle']??null;
            if(!is_array($events)||!is_numeric($item['ejecutado']??null)||count($events)!=(float)$item['ejecutado'])continue;
            $ids=array_column($events,'id_empleado');
            if(count($ids)===count($events))$verified[(int)$item['month']]=array_count_values($ids);
        }
        $pending=array_fill_keys(array_keys(self::ZERO),null);
        $totals=self::ZERO;
        $byPerson=array_fill_keys(array_keys($people),self::ZERO);
        $series=$months=[];
        for($m=1;$m<=$end;$m++){
            $current=self::ZERO;
            foreach($people as $id=>$name){
                $list=$records[$m][$id]??[];
                $empty=isset($verified[$m])&&empty($verified[$m][$id]);
                if(!$list&&($empty||!empty($inactive[$m][$id])))continue;
                $row=$list[0]??[];
                $valid=count($list)===1;
                foreach(self::ZERO as $key=>$_){
                    $v=$row[$key]??null;
                    if(!is_numeric($v)||$v<0||$v>($row['total']??0)||(float)$v!=(int)$v)$valid=false;
                }
                if(!$valid||$row['publicadas']>$row['convertidas']){
                    $current=$byPerson[$id]=$pending;
                    continue;
                }
                foreach(self::ZERO as $key=>$_){
                    if(isset($current[$key]))$current[$key]+=(int)$row[$key];
                    if(isset($byPerson[$id][$key]))$byPerson[$id][$key]+=(int)$row[$key];
                }
            }
            if(!$people||$m>$cut)$current=$pending;
            $months[$m]=$current;
            foreach($totals as $key=>$v)$totals[$key]=isset($v,$current[$key])?$v+$current[$key]:null;
            $a=$totals['total']?100*$totals['convertidas']/$totals['total']:null;
            $b=$totals['convertidas']?100*$totals['publicadas']/$totals['convertidas']:null;
            $series[$m]=[$a,$goals[$m]??null,$b];
        }
        $comparison=[];
        foreach($people as $id=>$name)$comparison[]=[$name,$end>$cut?$pending:$byPerson[$id]];
        return compact('totals','months','series','comparison','end');
    }

    public static function queries(int $year):array
    {
        return ['conversion'=>['route'=>'reportes/precaptaciones/conversion'],
            'precaptaciones'=>['route'=>'ejecucion/mensual','year'=>$year,'area'=>'Arrendamientos',
                'tipo'=>'Precaptaciones','tipo_valor'=>'cantidad','incluir_detalle'=>1]];
    }

    public static function team(array $api,int $year,int $end,int $cut,array $team,array $budgets):array
    {
        $people=$plans=$goals=$inactive=[];
        foreach($team as $id=>$person){
            if($year===2026&&$id>=900000000)continue;
            $people[$id]=$person['name'];
        }
        foreach($budgets as $p){
            if((int)$p['year']===$year&&(int)$p['id_area']===1&&$p['tipo_valor']==='cantidad')
                $plans[$p['month']][$p['id_empleado']][$p['id_tipo']][]=$p['value'];
        }
        for($m=1;$m<=$end;$m++){
            $base=$target=0;$complete=true;
            foreach($people as $id=>$name){
                $p=$plans[$m][$id]??[];
                if(count($p[3]??[])!==1||!is_numeric($p[3][0])){$complete=false;continue;}
                $volume=$p[3][0];
                if(!$volume&&is_numeric($p[5][0]??null)&&$p[5][0]==0){$inactive[$m][$id]=true;continue;}
                if(count($p[56]??[])!==1||!is_numeric($p[56][0])){$complete=false;continue;}
                $base+=$volume;
                $target+=$volume*$p[56][0];
            }
            $goals[$m]=$complete&&$base?$target/$base:null;
        }
        return self::build($api,$year,$end,$cut,$people,$goals,$inactive);
    }
}
