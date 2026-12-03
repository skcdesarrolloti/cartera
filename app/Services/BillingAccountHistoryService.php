<?php
declare(strict_types=1);
namespace App\Services;

/** Importa exclusivamente el auxiliar solicitado, sin sumar saldos padre e hijos. */
final class BillingAccountHistoryService
{
    public static function fill(array $plan,array $source): array
    {
        $populated=array_filter($plan['records'],static fn($r)=>$r['value']!==null);
        if($populated&&($plan['basis']??'billing')!=='balance')throw new \InvalidArgumentException('La propuesta contiene facturación manual. No se mezcla con saldos de cartera; conserva esta versión y utiliza una propuesta de saldos por separado.');
        $changes=[];
        foreach($plan['records']as$date=>$row){
            [$year,$month]=array_map('intval',explode('-',$date));
            $account=$source[$year][$month][BillingForecastService::CODE]??null;
            if($row['value']!==null||$account===null)continue;
            $new=['value'=>round((float)$account['value'],2),'kind'=>'real','notes'=>'Origen: históricos contables existentes · 1380 / 13802001 · Arrendatarios · '.$date.'. Saldo de cartera; no equivale a facturación emitida del mes. '.($account['source_note']??'Resultado mensual registrado.')];
            $plan['records'][$date]=$new;$changes[]=['date'=>$date,'before'=>$row,'after'=>$new];
        }
        if($changes){$plan['basis']='balance';if(trim($plan['foundation'])==='')$plan['foundation']='Serie mensual del auxiliar 13802001, grupo 1380, tomada de los históricos contables existentes. Se pronostican saldos de cartera. Los saldos no se suman como facturación anual. No se rellenan ausencias con cero.';}
        return ['plan'=>BillingForecastService::validate($plan,$plan['base_year']),'changes'=>$changes];
    }
}
