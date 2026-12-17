<?php
declare(strict_types=1);
namespace App\Services;

/** Read-only comparison: the uploaded management indicator is not assumed to be cash. */
final class ContractDefaultRelationshipService
{
    public static function analyze(array $rows,array $accountRecords,int $baseYear,int $closedMonth,?float $target,?string $lastClosedPeriod=null):array
    {
        $grid=[];
        foreach($rows as$r){
            $year=(int)$r['periodo_anio'];$month=(int)$r['periodo_mes'];
            if($year<$baseYear-4||$year>$baseYear||$month<1||$month>12||($year===$baseYear&&$month>$closedMonth))continue;
            $key=match(strtoupper(trim($r['indicador']))){'FACTURACION ARRENDATARIOS'=>'billing','INGRESOS POR INCUMPLIMIENTO DE CONTRATO'=>'indicator',default=>null};
            if($key===null)continue;
            $date=sprintf('%04d-%02d',$year,$month);
            if($lastClosedPeriod!==null&&$date>$lastClosedPeriod)continue;
            $grid[$date][$key]=is_numeric($r['resultado'])?(float)$r['resultado']:null;
        }
        ksort($grid);$annual=[];$pairs=[];
        foreach($grid as$date=>$r){
            if(!isset($r['billing'],$r['indicator'])||$r['billing']<=0||$r['indicator']<0)continue;
            $year=(int)substr($date,0,4);$annual[$year]??=['months'=>0,'billing'=>0.,'indicator'=>0.,'account'=>0.,'account_months'=>0];
            $annual[$year]['months']++;$annual[$year]['billing']+=$r['billing'];$annual[$year]['indicator']+=$r['indicator'];
            $account=$accountRecords[$date]??[];
            if(($account['kind']??'')==='real'&&isset($account['value'])&&is_numeric($account['value'])){$annual[$year]['account']+=(float)$account['value'];$annual[$year]['account_months']++;}
            $accountValue=($account['kind']??'')==='real'&&isset($account['value'])&&is_numeric($account['value'])?(float)$account['value']:null;
            $pairs[$date]=$r+['ratio'=>100*$r['indicator']/$r['billing'],'account'=>$accountValue,'difference'=>$accountValue===null?null:round($accountValue-$r['indicator'],2)];
        }
        foreach($annual as&$r){$r['ratio']=100*$r['indicator']/$r['billing'];$r['projection']=$target===null?null:round($target*$r['ratio']/100,2);$complete=$r['account_months']===$r['months'];$r['difference']=$complete?round($r['account']-$r['indicator'],2):null;$r['account_ratio']=$complete?100*$r['account']/$r['billing']:null;}unset($r);
        return ['annual'=>$annual,'pairs'=>$pairs,'closed_month'=>$closedMonth,'target'=>$target,'foundation'=>'Incumplimientos presupuestados del mes = facturación 1380 presupuestada del mes × coeficiente histórico validado. Coeficiente ponderado = suma de incumplimientos / suma de facturación de los mismos meses cerrados. Comparar años, estabilidad y error retrospectivo antes de elegir la referencia. Los indicadores de gestión y la cuenta 42100501 se concilian antes de llamar «cobrado» al numerador. No sumar este importe al recaudo ni a la facturación 1380.'];
    }
}
