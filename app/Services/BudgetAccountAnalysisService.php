<?php
declare(strict_types=1);
namespace App\Services;

final class BudgetAccountAnalysisService
{
    public static function defaults(string $source = 'detail'): array
    {
        return ['schema'=>1,'source'=>$source,'foundation'=>'','observations'=>'','no_budget'=>false,'rows'=>[]];
    }

    private static function text(mixed $value, int $max, string $label): string
    {
        if (!is_string($value) || mb_strlen($value)>$max) throw new \InvalidArgumentException($label . ' inválido o demasiado largo.');
        return trim($value);
    }

    public static function validate(array $raw, bool $payroll): array
    {
        $out=self::defaults($payroll?'payroll':'detail');
        $out['foundation']=self::text($raw['foundation']??'',10000,'Fundamento');
        $out['observations']=self::text($raw['observations']??'',10000,'Observaciones');
        if (mb_strlen($out['foundation'])<8) throw new \InvalidArgumentException('Explica el fundamento del presupuesto (mínimo 8 caracteres).');
        $rows=$raw['rows']??[];
        if (!is_array($rows)||count($rows)>100) throw new \InvalidArgumentException('Máximo 100 renglones por cuenta.');
        $out['no_budget']=!$payroll&&($raw['no_budget']??false)===true;
        if (($payroll||$out['no_budget'])&&$rows) throw new \InvalidArgumentException('Esta cuenta no admite importes manuales: proviene de nómina o se declaró sin presupuesto.');
        if (!$payroll&&!$out['no_budget']&&!$rows) throw new \InvalidArgumentException('Agrega el detalle o marca expresamente Sin presupuesto.');
        foreach ($rows as $row) {
            if (!is_array($row)) throw new \InvalidArgumentException('Detalle inválido.');
            $name=self::text($row['name']??'',200,'Nombre');
            $description=self::text($row['description']??'',2000,'Concepto / soporte');
            if ($name===''||$description==='') throw new \InvalidArgumentException('Cada renglón necesita nombre y concepto / soporte.');
            $amount=$row['prior_amount']??null; $increase=$row['increase_pct']??null;
            foreach (['Valor mes anterior'=>[$amount,0,1e12],'Incremento'=>[$increase,-100,300]] as $label=>[$value,$min,$max]) {
                if (!is_scalar($value)||!is_numeric($value)||!is_finite((float)$value)||(float)$value<$min||(float)$value>$max) throw new \InvalidArgumentException($label.' inválido. Diligencia un número; 0 es un valor definido.');
            }
            $months=$row['months']??[];
            if (!is_array($months)||!$months||count($months)>12) throw new \InvalidArgumentException('Selecciona los meses de cada renglón.');
            $selected=[];
            foreach ($months as $month) {
                if (!is_int($month)||$month<1||$month>12) throw new \InvalidArgumentException('Mes de detalle inválido.');
                $selected[$month]=$month;
            }
            sort($selected,SORT_NUMERIC);
            $out['rows'][]=['name'=>$name,'description'=>$description,'prior_amount'=>round((float)$amount,2),'increase_pct'=>(float)$increase,'months'=>array_values($selected)];
        }
        return $out;
    }

    public static function calculate(array $plan): array
    {
        $months=array_fill(1,12,0.); $lines=[];
        foreach ($plan['rows'] as $row) {
            $monthly=round($row['prior_amount']*(1+$row['increase_pct']/100),2);
            foreach ($row['months'] as $month) $months[$month]=round($months[$month]+$monthly,2);
            $lines[]=$row+['monthly'=>$monthly,'annual'=>round($monthly*count($row['months']),2)];
        }
        return ['lines'=>$lines,'months'=>$months,'annual'=>round(array_sum($months),2)];
    }

    public static function payrollAccounts(array $snapshots): array
    {
        $codes=[];
        foreach ($snapshots as $snapshot) foreach ($snapshot['plan']['accounts'] as $key=>$code) {
            if ($code!==''&&(MonthlyPayrollService::COMPONENTS[$key][1]??'')==='gasto') $codes[(string)$code]=true;
        }
        return $codes;
    }
}
