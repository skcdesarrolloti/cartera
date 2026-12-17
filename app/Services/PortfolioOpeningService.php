<?php
declare(strict_types=1);
namespace App\Services;
final class PortfolioOpeningService
{
    public static function proposal(array $rows,?array $billingRecord,?float $ratio,int $year,int $version):array
    {
        $nov=$rows[11]??null;$dec=$rows[12]??null;
        $n=$nov!==null&&is_numeric($nov['resultado'])?(float)$nov['resultado']:null;
        $b=$billingRecord!==null&&is_numeric($billingRecord['value']??null)?(float)$billingRecord['value']:null;
        $cash=$b===null||$ratio===null?null:round($b*$ratio/100,2);
        $estimate=$n===null||$cash===null?null:round($n+$b-$cash,2);
        if($estimate!==null&&$estimate<0)$estimate=null;
        $candidate=$dec===null||!is_numeric($dec['resultado'])||(float)$dec['resultado']<0?null:['value'=>round((float)$dec['resultado'],2),'id'=>(int)$dec['id'],'updated_at'=>(string)$dec['updated_at'],'fingerprint'=>hash('sha256',json_encode($dec,JSON_THROW_ON_ERROR))];
        $source='ESTIMADO PROVISIONAL al 31/12/'.$year.': saldo de noviembre (registro '.($nov['id']??'pendiente').') + facturación diciembre de la 1380 adoptada v'.$version.' − recaudo estimado (facturación × referencia histórica '.($ratio===null?'pendiente':number_format($ratio,6,',','.').' %').'). Se suponen ajustes y cobros ajenos cero solo para este escenario. La diferencia de noviembre continúa por conciliar.';
        $out=['year'=>$year,'november'=>$n,'november_id'=>$nov['id']??null,'billing'=>$b,'billing_kind'=>$billingRecord['kind']??'pending','billing_version'=>$version,'ratio'=>$ratio,'receipts'=>$cash,'estimate'=>$estimate,'source'=>$source,'candidate'=>$candidate,'baseline'=>$candidate!==null&&$candidate['value']===0.?$candidate['fingerprint']:''];
        $out['fingerprint']=hash('sha256',json_encode($out,JSON_THROW_ON_ERROR));return $out;
    }
    public static function resolve(array $settings,array $proposal):array
    {
        $value=$settings['opening'];$kind=$value===null?'pending':'estimate';$source=$settings['opening_source'];$candidate=$proposal['candidate']??null;
        if(($settings['opening_mode']??'manual')==='auto'&&$candidate!==null){
            $baseline=$settings['opening_baseline']??'';
            // A bulk re-upload can change a placeholder's timestamp without closing December.
            // Accept a replacement zero only when uploaded after the base year ended.
            $zeroAfterClose=substr((string)$candidate['updated_at'],0,10)>sprintf('%04d-12-31',(int)$proposal['year']);
            if($candidate['value']>0||($candidate['fingerprint']!==$baseline&&$zeroAfterClose)){$value=$candidate['value'];$kind='real';$source='Cierre diciembre '.$proposal['year'].' cargado: Saldos de Cartera · registro '.$candidate['id'].' · actualizado '.$candidate['updated_at'].'. Registro real pendiente de conciliación documental.';}
            elseif($candidate['value']===0.&&!$zeroAfterClose)$source.=' El cero de diciembre cargado antes del cierre del año se mantiene como pendiente; no reemplaza la estimación.';
        }
        return ['value'=>$value,'kind'=>$kind,'source'=>$source,'estimate'=>$settings['opening'],'candidate'=>$candidate];
    }
}
