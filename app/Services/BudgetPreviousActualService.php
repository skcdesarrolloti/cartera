<?php
declare(strict_types=1);
namespace App\Services;

/** Resume exclusivamente resultados reales mensuales de la fuente canónica. */
final class BudgetPreviousActualService
{
    public static function summarize(array $source,int $year,string $code): array
    {
        $months=array_fill(1,12,null);$sum=0.0;$count=0;
        foreach($months as $month=>$_){
            $value=$source[$year][$month][$code]['value']??null;
            if($value!==null&&is_numeric($value)&&is_finite((float)$value)){
                $months[$month]=round((float)$value,2);$sum+=$months[$month];$count++;
            }
        }
        return ['year'=>$year,'months'=>$months,'count'=>$count,'known'=>$count?round($sum,2):null,'annual'=>$count===12?round($sum,2):null];
    }
}
