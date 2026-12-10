<?php
declare(strict_types=1);
namespace App\Services;

/** Normalización explícita para planeación; nunca escribe en resultados contables. */
final class BillingBudgetAdjustmentService
{
    public static function validate(mixed $adjustments,array $records):array
    {
        if(!is_array($adjustments)||count($adjustments)>60)throw new \InvalidArgumentException('Ajustes presupuestales inválidos.');
        $out=[];
        foreach($adjustments as$date=>$row){
            if(!isset($records[$date])||$records[$date]['value']===null||$records[$date]['kind']!=='real'||!is_array($row))throw new \InvalidArgumentException('El ajuste requiere un mes real registrado.');
            $value=$row['value']??null;$reason=$row['reason']??null;
            if(!is_scalar($value)||!is_numeric($value)||!is_finite((float)$value)||(float)$value<0||(float)$value>1e12)throw new \InvalidArgumentException('Valor presupuestal ajustado fuera de rango.');
            if(!is_string($reason)||mb_strlen(trim($reason))<8||mb_strlen($reason)>1500)throw new \InvalidArgumentException('Documenta el motivo del ajuste presupuestal (8 a 1500 caracteres).');
            $out[$date]=['value'=>round((float)$value,2),'reason'=>trim($reason)];
        }
        ksort($out);return $out;
    }
    public static function records(array $plan):array
    {
        $records=$plan['records'];
        foreach($plan['budget_adjustments']??[]as$date=>$row){$records[$date]['value']=$row['value'];$records[$date]['budget_adjusted']=true;}
        return $records;
    }
    public static function summary(array $plan):array
    {
        $rows=[];foreach($plan['budget_adjustments']??[]as$date=>$row)$rows[]=['date'=>$date,'actual'=>$plan['records'][$date]['value'],'budget_value'=>$row['value'],'difference'=>round($row['value']-$plan['records'][$date]['value'],2),'reason'=>$row['reason']];return $rows;
    }
}
