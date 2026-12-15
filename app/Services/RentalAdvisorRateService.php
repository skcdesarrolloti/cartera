<?php
declare(strict_types=1);
namespace App\Services;

/** Analyst-entered rates. Historical averages exclude missing values, never explicit zeros. */
final class RentalAdvisorRateService
{
    public static function validate(array $raw):array
    {
        $mode=$raw['payroll_rate_mode']??'annual';if(!in_array($mode,['annual','history','monthly'],true))throw new \InvalidArgumentException('Método de tasas inválido.');
        $year=$raw['payroll_reference_year']??null;if($year==='')$year=null;if($year!==null&&(!is_numeric($year)||(int)$year!=(float)$year||$year<2000||$year>2100))throw new \InvalidArgumentException('Año de referencia de tasas inválido.');
        if($mode==='history'&&$year===null)throw new \InvalidArgumentException('Selecciona el año del promedio histórico.');
        $parse=static function($rows){if(!is_array($rows)||count($rows)>12)throw new \InvalidArgumentException('Usa doce tasas mensuales.');foreach(array_keys($rows)as$m)if(!ctype_digit((string)$m)||(int)$m<1||(int)$m>12)throw new \InvalidArgumentException('Mes de tasa inválido.');$out=[];for($m=1;$m<=12;$m++)$out[$m]=InterestBudgetService::number($rows[$m]??null,100);return $out;};
        $history=$raw['payroll_rate_history']??[];if(!is_array($history)||count($history)>20)throw new \InvalidArgumentException('Historial de tasas inválido.');$years=[];
        foreach($history as$y=>$row){if(!ctype_digit((string)$y)||(int)$y<2000||(int)$y>2100||!is_array($row))throw new \InvalidArgumentException('Año histórico de tasas inválido.');$years[(int)$y]=['months'=>$parse($row['months']??[]),'notes'=>InterestBudgetService::text($row['notes']??'',2000)];}
        return ['payroll_rate_mode'=>$mode,'payroll_reference_year'=>$year===null?null:(int)$year,'payroll_rate_months'=>$parse($raw['payroll_rate_months']??[]),'payroll_rate_history'=>$years];
    }
    public static function average(array $months):array
    {
        $values=array_values(array_filter($months,static fn($v)=>$v!==null&&is_numeric($v)));$n=count($values);return ['average'=>$n?array_sum($values)/$n:null,'filled'=>$n,'complete'=>$n===12];
    }
    public static function resolve(array $advisor,int $year=0):array
    {
        $mode=$advisor['payroll_rate_mode']??'annual';$reference=$advisor['payroll_reference_year']??($year>0?$year-1:null);$history=self::average($advisor['payroll_rate_history'][$reference]['months']??[]);
        $rates=[];for($m=1;$m<=12;$m++)$rates[$m]=match($mode){'monthly'=>$advisor['payroll_rate_months'][$m]??null,'history'=>$history['average'],default=>$advisor['payroll_pct']??null};
        return ['mode'=>$mode,'reference_year'=>$reference,'history'=>$history,'months'=>$rates,'summary'=>self::average($rates)];
    }
}
