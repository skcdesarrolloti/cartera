<?php
declare(strict_types=1);
namespace App\Services;

final class PayrollAnnualParametersService
{
    public static function prepare(array $snapshots,int $year,array $catalog,array $input):array
    {
        $targets=[];
        foreach(range(1,12) as $m){
            if(!isset($snapshots[$m]))throw new \InvalidArgumentException('Falta nómina guardada del mes '.$m.'.');
            $p=MonthlyPayrollService::forBudget($snapshots[$m]['plan'],$catalog,$year);
            $oldMinimum=$p['parameters']['minimum'];
            $p['parameters']=array_replace($p['parameters'],array_intersect_key($input,array_flip(['previous_minimum','ipc_pct','previous_transport','transport_increase_pct'])));
            $p['parameters']['increase_mode']='increase';
            // Positions explicitly budgeted at the minimum must follow the same minimum as the rest.
            foreach($p['people'] as &$person)if(($person['salary_mode']??'directo')==='directo'&&$oldMinimum!==null&&$person['salary']!==null&&abs($person['salary']-$oldMinimum)<.011){
                $person['salary_mode']='incremento';$person['base_salary']=$p['parameters']['previous_minimum'];$person['increase_pct']=$p['parameters']['ipc_pct'];
            }unset($person);
            $note='Parámetros anuales '.$year.': mínimo y auxilio con incrementos independientes, redondeados al peso. Acuerdo anunciado el 15/12/2026: mínimo 1.927.746 y auxilio 294.254 para 2027. Auxilio: tasa exacta equivalente 18,12922780385 % (18,13 % divulgado redondeado). Pendiente incorporar decreto. Fuente: https://caracol.com.co/2026/12/15/salario-minimo-en-colombia-para-2027-sera-de-1927746-y-auxilio-de-transporte-294254/';
            if($year===2027&&!str_contains($p['parameters']['source'],$note))$p['parameters']['source']=trim($p['parameters']['source'].' '.$note);
            $p=MonthlyPayrollService::validate($p,$catalog);
            $targets[$m]=['expected'=>(int)$snapshots[$m]['id'],'plan'=>$p];
        }
        return $targets;
    }
}
