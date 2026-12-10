<?php
declare(strict_types=1);
namespace App\Services;

/** Resultados reales mensuales de una cuenta; nunca saldos padre ni presupuestos. */
final class IncomeForecastHistoryService
{
    public static function propose(array $plan,array $source,string $code):array
    {
        $changes=[];
        foreach($plan['records'] as$date=>$before){
            [$year,$month]=array_map('intval',explode('-',$date));
            $value=$source[$year][$month][$code]['value']??null;
            if($value===null)continue;
            $after=['value'=>round((float)$value,2),'kind'=>'real','notes'=>'Gestión Financiera · resultado real mensual de la cuenta '.$code.' · '.$date.'. No es presupuesto ni saldo acumulado.'];
            if($value<0)$after['notes'].=' Ajuste contable negativo registrado en la fuente; revisar soporte.';
            // La fuente única corrige revisiones anteriores y sustituye estimaciones.
            if($before!=$after){$plan['records'][$date]=$after;$changes[]=['date'=>$date,'before'=>$before,'after'=>$after];}
        }
        return ['plan'=>$plan,'changes'=>$changes,'message'=>$changes?'Resultados mensuales de esta cuenta, listos para revisar y guardar.':'No hay cambios ni nuevos resultados reales para esta cuenta. No se completan ausencias con cero.'];
    }
}
