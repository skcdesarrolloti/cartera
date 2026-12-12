<?php
declare(strict_types=1);
namespace App\Services;

final class BusinessMovementHistoryService
{
    public static function collect(BusinessMetricsApiService $api,int $baseYear):array
    {
        $years=[];for($y=$baseYear-4;$y<=$baseYear;$y++)$years[$y]=self::year($api->report('contratos',$y),$y);
        return ['base_year'=>$baseYear,'years'=>$years];
    }
    public static function year(array $report,int $year):array
    {
        $data=$report['data'];$cut=$data['periodo']['hasta'];$months=[];
        foreach($data['mensual']as$row){$key=$row['mes'];if(!preg_match('/^'.preg_quote((string)$year,'/').'-(0[1-9]|1[0-2])$/D',$key))throw new \RuntimeException('El origen devolvió meses de otro año.');$m=(int)substr($key,5);$end=(new \DateTimeImmutable($key.'-01'))->modify('last day of this month')->format('Y-m-d');
            $o=$row['ocupaciones'];$d=$row['desocupaciones'];foreach([$o['cantidad']??null,$d['cantidad']??null,$o['canon']??null,$d['canon']??null]as$v)if(!is_numeric($v)||!is_finite((float)$v)||(float)$v<0)throw new \RuntimeException('El origen devolvió cantidades o cánones inválidos.');
            $months[$m]=['entries_count'=>(int)$o['cantidad'],'exits_count'=>(int)$d['cantidad'],'entries_canon'=>(float)$o['canon'],'exits_canon'=>(float)$d['canon'],'inventory'=>$row['inventario_al_cierre']??null,'kind'=>$end<=$cut?'real':'partial'];
        }
        $special=[];foreach($data['detalle']as$r)if(BusinessEntryAdjustmentService::matches($r)){
            $date=(string)($r['ingreso']??'');$canon=$r['canon']??null;if(!preg_match('/^'.preg_quote((string)$year,'/').'-(0[1-9]|1[0-2])-([0-2][0-9]|3[01])$/D',$date)||!checkdate((int)substr($date,5,2),(int)substr($date,8,2),(int)$year)||!is_numeric($canon)||!is_finite((float)$canon)||(float)$canon<0)throw new \RuntimeException('El detalle de Alcaldía requiere fecha y canon válidos.');
            $pct=static fn($v)=>is_numeric($v)&&(float)$v>=0&&(float)$v<=100?(float)$v:null;
            $special[]=['date'=>$date,'contract'=>BusinessEntryAdjustmentService::CONTRACT,'property'=>BusinessEntryAdjustmentService::PROPERTY,'canon'=>(float)$canon,'admin_pct'=>$pct($r['porcentaje_administracion']??null),'rights_pct'=>$pct($r['porcentaje_derechos']??null)];
        }
        $rates=[];foreach(['ocupacion'=>'entries','desocupacion'=>'exits']as$kind=>$name){$den=0.;$commission=0.;$rights=0.;$missingCommission=0;$missingRights=0;
            foreach($data['detalle']as$r){if(($r['movimiento']??'')!==$kind)continue;$canon=(float)($r['canon']??0);if($canon<=0)continue;$den+=$canon;
                $rate=$r['porcentaje_administracion']??null;if(!is_numeric($rate)||(float)$rate<0||(float)$rate>100)$missingCommission++;else$commission+=$canon*(float)$rate/100;
                $rate=$r['porcentaje_derechos']??null;if(!is_numeric($rate)||(float)$rate<0||(float)$rate>100)$missingRights++;else$rights+=$canon*(float)$rate/100;
            }
            $rates[$name]=['canon_total'=>$den,'commission_total'=>$commission,'rights_total'=>$rights,'commission_pct'=>$den>0&&!$missingCommission?100*$commission/$den:null,'rights_pct'=>$den>0&&!$missingRights?100*$rights/$den:null,'missing_commission'=>$missingCommission,'missing_rights'=>$missingRights];
        }
        return ['year'=>$year,'cutoff'=>$cut,'generated_at'=>$report['generated_at'],'months'=>$months,'summary'=>$data['resumen'],'rates'=>$rates,'special_entries_scanned'=>true,'special_entries'=>$special];
    }
}
