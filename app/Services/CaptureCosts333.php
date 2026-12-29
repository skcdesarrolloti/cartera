<?php
declare(strict_types=1);
namespace App\Services;

final class CaptureCosts333
{
    public static function permitted(array $auth):bool
    {
        return !empty($auth['ok']) && !SalesReview::personalLine($auth)
            && SalesReview::marketing($auth)
            && preg_match('/^(gerencia|gerencia general|gerente general|representante legal|rep\.? legal)$/iu',trim($auth['cargo']??''))===1;
    }

    /** Controles de empresa. Ningún saldo equivale al costo de un canal. */
    public static function controls(array $source,int $year,int $month,int $cut):array
    {
        if($cut<1||$month>$cut)return [];
        $out=[];
        foreach(['51955505','51951505','51051805','51950505','41559501','41559503'] as $code){
            $values=BudgetPreviousActualService::summarize($source,$year,$code)['months'];
            $sum=0;
            $missing=[];
            foreach(range($month?:1,$month?:$cut) as $i){
                if($values[$i]===null)$missing[]=$i;
                else $sum+=$values[$i];
            }
            $out[$code]=['amount'=>$missing?null:round($sum,2),'missing'=>$missing];
        }
        return $out;
    }
}
