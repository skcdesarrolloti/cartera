<?php
declare(strict_types=1);
namespace App\Services;

/** Historical statistics use positive rates; operational monthly zero still means no payment. */
final class RentalAdvisorRateService
{
    public static function validate(array $raw):array
    {
        $mode=$raw['payroll_rate_mode']??'annual';if(!in_array($mode,['annual','history','monthly'],true))throw new \InvalidArgumentException('Método de tasas inválido.');
        $year=$raw['payroll_reference_year']??null;if($year==='')$year=null;if($year!==null&&(!is_numeric($year)||(int)$year!=(float)$year||$year<2000||$year>2100))throw new \InvalidArgumentException('Año de referencia de tasas inválido.');
        if($mode==='history'&&$year===null)throw new \InvalidArgumentException('Selecciona el año del promedio histórico.');
        $parse=static function($rows){if(!is_array($rows)||count($rows)>12)throw new \InvalidArgumentException('Usa doce tasas mensuales.');foreach(array_keys($rows)as$m)if(!ctype_digit((string)$m)||(int)$m<1||(int)$m>12)throw new \InvalidArgumentException('Mes de tasa inválido.');$out=[];for($m=1;$m<=12;$m++)$out[$m]=InterestBudgetService::number($rows[$m]??null,100);return $out;};
        $history=$raw['payroll_rate_history']??[];if(!is_array($history)||count($history)>20)throw new \InvalidArgumentException('Historial de tasas inválido.');$years=[];
        foreach($history as$y=>$row){
            if(!ctype_digit((string)$y)||(int)$y<2000||(int)$y>2100||!is_array($row))throw new \InvalidArgumentException('Año histórico de tasas inválido.');
            $measure=$row['measure']??'mean';if(!in_array($measure,['mean','median','geometric'],true))throw new \InvalidArgumentException('Medida de referencia inválida.');
            $excluded=$row['excluded']??[];if(!is_array($excluded)||count($excluded)>12)throw new \InvalidArgumentException('Exclusiones de tasas inválidas.');
            foreach($excluded as$m)if(!is_numeric($m)||(int)$m!=(float)$m||$m<1||$m>12)throw new \InvalidArgumentException('Mes excluido inválido.');
            $years[(int)$y]=['months'=>$parse($row['months']??[]),'notes'=>InterestBudgetService::text($row['notes']??'',2000),'measure'=>$measure,'excluded'=>array_values(array_unique(array_map('intval',$excluded)))];
        }
        return ['payroll_rate_mode'=>$mode,'payroll_reference_year'=>$year===null?null:(int)$year,'payroll_rate_months'=>$parse($raw['payroll_rate_months']??[]),'payroll_rate_history'=>$years];
    }
    public static function average(array $months):array
    {
        $values=array_values(array_filter($months,static fn($v)=>is_numeric($v)&&(float)$v>0));$n=count($values);return ['average'=>$n?array_sum($values)/$n:null,'filled'=>$n,'complete'=>$n===12];
    }
    public static function statistics(array $record):array
    {
        $positive=[];$zeros=0;$recorded=0;
        foreach($record['months']??[]as$m=>$v)if(is_numeric($v)){ $recorded++;if((float)$v>0)$positive[(int)$m]=(float)$v;elseif((float)$v===0.)$zeros++; }
        $describe=static function(array $values):array{
            sort($values,SORT_NUMERIC);$n=count($values);$mean=$n?array_sum($values)/$n:null;
            $q=static function(float $p)use($values,$n):?float{if(!$n)return null;$i=($n-1)*$p;$lo=(int)floor($i);$hi=(int)ceil($i);return $values[$lo]+($values[$hi]-$values[$lo])*($i-$lo);};
            $sd=$n>1?sqrt(array_sum(array_map(static fn($v)=>($v-$mean)**2,$values))/($n-1)):null;
            return ['n'=>$n,'mean'=>$mean,'median'=>$q(.5),'geometric'=>$n?exp(array_sum(array_map('log',$values))/$n):null,'sd'=>$sd,'cv'=>$sd!==null?$sd/$mean*100:null,'min'=>$n?$values[0]:null,'max'=>$n?$values[$n-1]:null,'q1'=>$q(.25),'q3'=>$q(.75)];
        };
        $raw=$describe(array_values($positive));$lower=$raw['n']>=4?$raw['q1']-1.5*($raw['q3']-$raw['q1']):null;$upper=$raw['n']>=4?$raw['q3']+1.5*($raw['q3']-$raw['q1']):null;
        $outliers=[];foreach($positive as$m=>$v)if($lower!==null&&($v<$lower||$v>$upper))$outliers[]=$m;
        $excluded=array_map('intval',$record['excluded']??[]);$used=array_diff_key($positive,array_flip($excluded));$filtered=$describe(array_values($used));$measure=$record['measure']??'mean';
        return ['average'=>$filtered['mean'],'filled'=>$filtered['n'],'complete'=>$recorded===12,'recorded'=>$recorded,'zeros'=>$zeros,'raw'=>$raw,'filtered'=>$filtered,'lower'=>$lower,'upper'=>$upper,'outliers'=>$outliers,'excluded'=>$excluded,'measure'=>$measure,'selected'=>$filtered[$measure]??null];
    }
    public static function resolve(array $advisor,int $year=0):array
    {
        $mode=$advisor['payroll_rate_mode']??'annual';$reference=$advisor['payroll_reference_year']??($year>0?$year-1:null);$history=self::statistics($advisor['payroll_rate_history'][$reference]??[]);
        $rates=[];for($m=1;$m<=12;$m++)$rates[$m]=match($mode){'monthly'=>$advisor['payroll_rate_months'][$m]??null,'history'=>$history['selected'],default=>$advisor['payroll_pct']??null};
        return ['mode'=>$mode,'reference_year'=>$reference,'history'=>$history,'months'=>$rates,'summary'=>self::average($rates)];
    }
}
