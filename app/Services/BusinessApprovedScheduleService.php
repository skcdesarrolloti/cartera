<?php
declare(strict_types=1);
namespace App\Services;

/** Explicitly approved monthly targets; actual history and statistical models remain intact. */
final class BusinessApprovedScheduleService
{
    public static function signature(array $plan):string
    {
        // JSON persistence can turn 292.0 into 292; normalize exactly as the form validator does.
        $flows=[];foreach(BusinessMovementForecastService::FLOWS as$key=>$label){$r=$plan['flows'][$key];$flows[$key]=['mode'=>$r['mode'],'value'=>(float)$r['value'],'selected'=>$r['selected']];}
        $capture=BusinessCaptureValueService::validate($plan['capture'],$plan['planning_mode']==='auto_value');
        return hash('sha256',json_encode([$plan['planning_mode'],$flows,$capture],JSON_THROW_ON_ERROR|JSON_PRESERVE_ZERO_FRACTION));
    }
    public static function validate(array $raw,int $year):array
    {
        if(($raw['year']??null)!==$year+1||!is_int($raw['billing_version']??null)||$raw['billing_version']<1||!preg_match('/^[a-f0-9]{64}$/D',(string)($raw['input_signature']??'')))throw new \InvalidArgumentException('Referencia del calendario aprobado inválida.');
        if(!is_array($raw['months']??null)||count($raw['months'])!==12)throw new \InvalidArgumentException('El calendario aprobado requiere doce meses.');
        $out=['year'=>$year+1,'billing_version'=>$raw['billing_version'],'input_signature'=>$raw['input_signature'],'notes'=>InterestBudgetService::text($raw['notes']??'',6000),'months'=>[]];
        foreach(range(1,12)as$m){$r=$raw['months'][$m]??[];$n=$r['count']??null;$v=$r['canon']??null;
            if(!is_numeric($n)||!is_finite((float)$n)||(float)$n<0||(float)$n>1e6||floor((float)$n)!==(float)$n||!is_numeric($v)||!is_finite((float)$v)||(float)$v<0||(float)$v>1e13||((float)$n===0.&&(float)$v!==0.))throw new \InvalidArgumentException('Cantidad o canon inválidos en el calendario aprobado.');
            $out['months'][$m]=['count'=>(int)$n,'canon'=>round((float)$v,2)];
        }
        return $out;
    }
    public static function apply(array $calculation,array $plan,array $billing):array
    {
        if(!isset($plan['approved_schedule']))return $calculation;
        $s=self::validate($plan['approved_schedule'],$plan['base_year']);
        if($plan['planning_mode']!=='manual'||!hash_equals($s['input_signature'],self::signature($plan))||(int)($billing['version']??0)!==$s['billing_version']){
            $calculation['approved_schedule']=['applied'=>false,'notes'=>'La base financiera o los parámetros cambiaron. Revisa un nuevo calendario antes de guardar el control.'];return $calculation;
        }
        $entry=$calculation['flows']['entries']['analyst'];$entry['label']='Calendario mensual aprobado por el analista';$entry['available']=true;
        $entry['months_count']=array_column($s['months'],'count');$entry['months_canon']=array_column($s['months'],'canon');
        $entry['months_count']=array_combine(range(1,12),$entry['months_count']);$entry['months_canon']=array_combine(range(1,12),$entry['months_canon']);
        $entry['count']=array_sum($entry['months_count']);$entry['canon']=round(array_sum($entry['months_canon']),2);
        $base=$calculation['flows']['entries']['base_canon'];$entry['nominal_growth']=$base>0?100*($entry['canon']/$base-1):null;$entry['real_growth']=BillingInflationService::realGrowth($entry['nominal_growth'],$calculation['inflation_pct']);
        $calculation['flows']['entries']['analyst']=$entry;$calculation['flows']['entries']['selected']=$entry;
        $calculation['approved_schedule']=['applied'=>true,'notes'=>$s['notes'],'billing_version'=>$s['billing_version']];return $calculation;
    }
}
