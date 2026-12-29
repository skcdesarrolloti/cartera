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
        // La lectura de indicadores ya filtra el perfil y retira cuentas padre.
        $period=$month?[$month]:range(1,$cut);
        $codes=[];
        foreach($period as $i){
            foreach($source[$year][$i]??[] as $code=>$row){
                if(!preg_match('/^[4567][0-9]*$/D',(string)$code))continue;
                $codes[$code]=trim((string)($row['name']??''));
            }
        }
        ksort($codes,SORT_STRING);
        foreach($codes as $code=>$name){
            $code=(string)$code;
            $values=BudgetPreviousActualService::summarize($source,$year,$code)['months'];
            $sum=0;
            $missing=[];
            foreach($period as $i){
                if($values[$i]===null)$missing[]=$i;
                else $sum+=$values[$i];
            }
            $out[$code]=['name'=>$name,'amount'=>$missing?null:round($sum,2),'missing'=>$missing];
        }
        return $out;
    }
}
