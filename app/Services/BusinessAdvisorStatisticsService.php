<?php
declare(strict_types=1);
namespace App\Services;
final class BusinessAdvisorStatisticsService
{
    public static function collect(BusinessMetricsApiService $api,int $baseYear):array
    {
        $out=['base_year'=>$baseYear,'years'=>[],'errors'=>[],'queried_at'=>(new \DateTimeImmutable('now',new \DateTimeZone('America/Bogota')))->format(DATE_ATOM)];
        for($y=$baseYear-4;$y<=$baseYear;$y++)try{$out['years'][$y]=self::year($api->report('contratos',$y)['data'],$y);}catch(\RuntimeException $e){if($y===$baseYear)throw $e;$out['errors'][]=$y.': '.$e->getMessage();}return $out;
    }
    public static function year(array $data,int $year):array
    {
        $cut=$data['periodo']['hasta'];$full=[];for($m=1;$m<=12;$m++){$date=new \DateTimeImmutable(sprintf('%04d-%02d-01',$year,$m));if($date->modify('last day of this month')->format('Y-m-d')<=$cut)$full[]=$m;}
        $rows=[];$seen=[];$excluded=0;$unassigned=0;
        foreach($data['detalle']as$r){if(($r['movimiento']??'')!=='ocupacion')continue;if(BusinessEntryAdjustmentService::matches($r)){$excluded++;continue;}$date=(string)($r['ingreso']??'');if(!preg_match('/^'.preg_quote((string)$year,'/').'-(0[1-9]|1[0-2])-([0-2][0-9]|3[01])$/D',$date))continue;$m=(int)substr($date,5,2);if(!in_array($m,$full,true))continue;$key=($r['id']??$r['contrato']??'').'|'.$date;if(isset($seen[$key]))throw new \RuntimeException('Hay ocupaciones repetidas en el detalle del origen.');$seen[$key]=true;$id=trim((string)($r['funcionario']??''));if($id===''){$unassigned++;continue;}
            $rows[$id]??=['id'=>$id,'name'=>(string)($r['nombre_funcionario']??$id),'count'=>0,'canon'=>0.,'months'=>array_fill(1,12,['count'=>0,'canon'=>0.])];$canon=$r['canon']??null;if(!is_numeric($canon)||(float)$canon<0)throw new \RuntimeException('Un canon histórico requiere revisión.');$rows[$id]['count']++;$rows[$id]['canon']+=(float)$canon;$rows[$id]['months'][$m]['count']++;$rows[$id]['months'][$m]['canon']+=(float)$canon;
        }
        foreach($rows as&$r){$r['canon']=round($r['canon'],2);$r['monthly_count']=$full?$r['count']/count($full):null;$r['average_canon']=$r['count']?$r['canon']/$r['count']:null;}unset($r);
        return ['year'=>$year,'cutoff'=>$cut,'complete_months'=>$full,'advisors'=>$rows,'excluded_special'=>$excluded,'unassigned'=>$unassigned];
    }
}
