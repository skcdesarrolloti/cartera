<?php
declare(strict_types=1);
namespace App\Services;

final class PayrollUniformBudgetService
{
    public const ACCOUNT='51055105';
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
