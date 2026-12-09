<?php
declare(strict_types=1);
namespace App\Services;

final class BillingMonthlyHistoryService
{
    public static function propose(array $plan,array $source):array
    {
        if(!$source)return ['plan'=>$plan,'changes'=>[],'message'=>'No hay facturación mensual de arrendatarios cargada en el área y período seleccionados.'];
        $before=$plan['records'];$wasBalance=($plan['basis']??'billing')==='balance';
        // Una nueva propuesta de facturación nunca incorpora saldos como observaciones mensuales.
        if($wasBalance){
            $plan['records']=BillingForecastService::defaults($plan['base_year'])['records'];
            $plan['foundation']='Facturación Arrendatarios real por mes, tomada de otros indicadores mensuales del área financiera. No incluye saldos de cartera ni suma facturación de nuevos negocios por separado. Sustituye la propuesta de saldos, que permanece en el historial.';
        }
        foreach($source as$date=>$row)if(isset($plan['records'][$date])&&($plan['records'][$date]['value']===null||$plan['records'][$date]['kind']==='estimate')){
            // Al migrar, un cero del año base no confirma un mes que el usuario tenía pendiente.
            if(str_starts_with($date,$plan['base_year'].'-')&&(float)$row['value']===0.&&(($wasBalance&&$before[$date]['value']===null)||str_contains($before[$date]['notes'],'se mantiene sin dato hasta confirmación')||$before[$date]['kind']==='estimate')){
                if($wasBalance)$plan['records'][$date]['notes']='La fuente Facturación Arrendatarios contiene cero; este mes estaba pendiente en la propuesta anterior y se mantiene sin dato hasta confirmación del analista. Escribe 0 para confirmar un mes sin facturación.';
                continue;
            }
            $plan['records'][$date]=$row;
        }
        $plan['basis']='billing';$plan=BillingForecastService::validate($plan,$plan['base_year']);$changes=[];
        foreach($plan['records']as$date=>$row)if($row!=$before[$date])$changes[]=['date'=>$date,'before'=>$before[$date],'after'=>$row];
        return ['plan'=>$plan,'changes'=>$changes,'message'=>$wasBalance?'Nueva propuesta de facturación mensual: los saldos anteriores se conservan en su versión histórica y no se mezclan con facturación.':'Completa meses vacíos y propone sustituir estimaciones por datos reales; conserva los reales ya diligenciados. Los ceros aún pendientes de confirmación no completan el cierre.'];
    }
}
