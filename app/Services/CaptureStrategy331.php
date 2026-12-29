<?php
declare(strict_types=1);
namespace App\Services;

final class CaptureStrategy331
{
    public const CHANNELS=['Por ruta','Captadores','Referido propietario','Club PPH','Aviso'];

    public static function window(int $year,int $month,\DateTimeImmutable $today):array
    {
        // En planeación se usa el último año con meses cerrados, siempre identificado.
        $base=$year;
        while($base>2023&&!StrategicObjectivesService::closedMonth($base,$today))--$base;
        $cut=StrategicObjectivesService::closedMonth($base,$today);
        return [$base,$cut,$base>2023&&$cut&&$month<=$cut];
    }

    public static function read(int $year,int $month,int $cut):array
    {
        $queries=$groups=$rank=$detail=$people=$names=$calls=[];
        foreach([$year-1,$year] as $y){
            foreach(MarketOrigins::queries($y,$month,$cut) as $k=>$q)
                if(str_starts_with($k,'new_'))$queries[$y.'_'.$k]=$q;
        }
        $raw=RentalDemand::read($queries);
        foreach([$year-1,$year] as $y){
            $source=[];
            foreach(['rent','sale','mixed'] as $mode)$source['new_'.$mode]=$raw[$y.'_new_'.$mode]??[];
            $groups[$y]=MarketOrigins::build($source,$month,$cut);
            foreach($groups[$y] as $mode=>$group){
                $names+=$group['names'];
                $groups[$y][$mode]['months']=self::months($source['new_'.$mode],$month,$cut);
                foreach($group['staff']??[] as $id=>$row)if($id>0&&$row[0]>0)$rank[$mode][$id]=($rank[$mode][$id]??0)+$row[0];
            }
        }
        foreach($rank as $mode=>$scores){
            if($mode==='mixed')continue;
            arsort($scores);
            foreach(array_slice($scores,0,3,true) as $id=>$_){
                foreach([$year-1,$year] as $y){
                    if(!isset($groups[$y][$mode]['staff']))continue;
                    if(empty($groups[$y][$mode]['staff'][$id][0])){$people[$mode][$id][$y]=[];continue;}
                    $detail[$y.'_'.$mode.'_'.$id]=$queries[$y.'_new_'.$mode]+['id_empleado'=>$id];
                }
            }
        }
        foreach(RentalDemand::read($detail) as $k=>$r){
            [$y,$mode,$id]=explode('_',$k);
            $one=MarketOrigins::build(['new_'.$mode=>$r],$month,$cut,(int)$id)[$mode]??null;
            if($one&&$one['totals'][0]===$groups[$y][$mode]['staff'][$id][0])$people[$mode][$id][$y]=$one['items'];
        }
        foreach([$year-1,$year] as $y)$callQueries[$y]=['route'=>'llamadas/estadisticas','motivo'=>'Captacion','ligero'=>1,'include_advanced'=>0,'year'=>$y,'month_from'=>$month?:1,'month_to'=>$month?:$cut];
        foreach(AdvisorReview::readSeries($callQueries) as $y=>$r)$calls[$y]=MarketNetwork::summary('Captacion',$r);
        return compact('groups','people','names','calls');
    }

    public static function months(array $source,int $month,int $cut):array
    {
        $out=[];
        foreach(range($month?:1,$month?:$cut) as $i)$out[$i]=array_fill_keys(self::CHANNELS,0);
        foreach($source['por_procedencia_por_mes']??[] as $row){
            $k=trim($row['categoria']??'');
            if(isset($out[$row['month']][$k]))$out[$row['month']][$k]+=(int)$row['total'];
        }
        return $out;
    }

    public static function delta(int $a,int $b):string
    {
        return $a===$b?'Sin cambio':sprintf('%+d',$b-$a).($a?' ('.number_format(100*($b-$a)/$a,1,',','.').' %)':' · sin base');
    }
}
