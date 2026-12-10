<?php
declare(strict_types=1);
namespace App\Services;

final class PayrollUniformBudgetService
{
    public const ACCOUNT='51055105';
    public static function headcount(array $raw):array
    {
        $config=PayrollUniformService::annual($raw+['enabled'=>true]);$counts=[];
        foreach([4,8,12]as$month){$value=$raw['headcount'][$month]??null;if(!is_scalar($value)||!is_numeric($value)||!is_finite((float)$value)||(float)$value<0||(float)$value>10000||floor((float)$value)!=(float)$value)throw new \InvalidArgumentException('Define el número entero de empleados para abril, agosto y diciembre; escribe 0 si no presupuestas una entrega.');$counts[$month]=(int)$value;}
        $config['enabled']=true;$config['headcount']=$counts;return $config;
    }
    public static function calculateHeadcount(array $raw):array
    {
        $config=self::headcount($raw);$reference=PayrollUniformService::distribution($config);$months=array_fill(1,12,0.);
        foreach($config['headcount']as$month=>$count)$months[$month]=round($reference['months'][$month]*$count,2);
        return ['lines'=>[],'months'=>$months,'known_months'=>$months,'annual'=>round(array_sum($months),2),'known_annual'=>round(array_sum($months),2),'unit_annual'=>$reference['annual'],'unit_months'=>$reference['months'],'headcount'=>$config['headcount']];
    }
    public static function prepare(array $snapshots, array $config, array $expected, int $year, array $catalog): array
    {
        $config=PayrollUniformService::annual($config);
        if($config['reference_year']!==$year-1)throw new \InvalidArgumentException('El salario de referencia debe corresponder al año inmediatamente anterior.');
        $targets=[];
        foreach([4,8,12]as$month){
            $snapshot=$snapshots[$month]??null;
            if(!$snapshot)throw new \InvalidArgumentException('Guarda o copia primero la nómina de abril, agosto y diciembre. Falta el mes '.$month.'.');
            if(!is_int($expected[$month]??null)||$expected[$month]!==$snapshot['id'])throw new \RuntimeException('Cambió la nómina del mes '.$month.'. Recarga antes de guardar; no se actualizó ningún mes.');
            $plan=$snapshot['plan'];
            $plan['parameters']['uniform']['annual']=$config;
            $account=$plan['accounts']['dotacion']??'';
            if($account!==''&&$account!==self::ACCOUNT)throw new \InvalidArgumentException('La dotación de este mes está vinculada a otra cuenta. Revisa su relación antes de guardar.');
            $plan['accounts']['dotacion']=self::ACCOUNT;
            $targets[$month]=['expected'=>$snapshot['id'],'plan'=>MonthlyPayrollService::validate($plan,$catalog)];
        }
        return $targets;
    }
}
