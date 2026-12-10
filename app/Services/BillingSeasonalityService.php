<?php
declare(strict_types=1);
namespace App\Services;

/** Distribución presupuestal; no cambia el error medido del pronóstico original. */
final class BillingSeasonalityService
{
    public static function profile(array $records,int $baseYear,string $basis='real_only'):array
    {
        $years=[];$excluded=[];$weights=array_fill(1,12,0.);
        for($year=$baseYear-3;$year<=$baseYear;$year++){
            $values=[];$estimated=0;for($m=1;$m<=12;$m++){$row=$records[sprintf('%04d-%02d',$year,$m)]??null;$allowEstimate=$basis==='recent_four_provisional'&&$year===$baseYear&&$m===12&&($row['kind']??'')==='estimate';if(!$row||$row['value']===null||($row['kind']!=='real'&&!$allowEstimate)||$row['value']<0)break;$values[$m]=(float)$row['value'];if($allowEstimate)$estimated++;}
            if(count($values)!==12||array_sum($values)<=0){$excluded[$year]='Requiere doce meses reales, sin ajustes negativos y total positivo.';continue;}
            $total=array_sum($values);$shares=[];foreach($values as$m=>$v){$shares[$m]=$v/$total;$weights[$m]+=$shares[$m];}$years[$year]=['total'=>$total,'shares'=>$shares,'estimated_months'=>$estimated,'provisional'=>$estimated>0];
        }
        if($years)foreach($weights as&$w)$w/=count($years);unset($w);
        return ['years'=>$years,'excluded'=>$excluded,'weights'=>$years?$weights:[],'method'=>'Promedio de la participación mensual de cada año completo, con igual peso por año.'];
    }
    public static function allocate(?float $annual,array $weights):array
    {
        if($annual===null||count($weights)!==12)return array_fill(1,12,null);
        $cents=(int)round($annual*100);$out=[];$fractions=[];$used=0;
        foreach($weights as$m=>$weight){$raw=$cents*$weight;$floor=(int)floor($raw);$out[$m]=$floor;$used+=$floor;$fractions[$m]=$raw-$floor;}
        arsort($fractions,SORT_NUMERIC);$keys=array_keys($fractions);for($i=0;$i<$cents-$used;$i++)$out[$keys[$i%12]]++;
        ksort($out);return array_map(static fn($v)=>$v/100,$out);
    }
}
