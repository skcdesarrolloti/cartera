<?php
declare(strict_types=1);
namespace App\Services;

final class PayrollBudgetPositionService
{
    /** Append one stable budget identity to each saved month; never copy another person's novelties. */
    public static function prepare(array $snapshots, int $year, array $catalog, string $id, string $name, string $reference, string $start, float $arl, float $salary): array
    {
        $date=\DateTimeImmutable::createFromFormat('!Y-m-d',$start);
        if (!$date || $date->format('Y-m-d')!==$start || (int)$date->format('Y')!==$year || !preg_match('/^position-[a-f0-9]{32}$/D',$id) || trim($name)==='' || mb_strlen($name)>160 || !is_finite($arl) || $arl<0 || $arl>100 || !is_finite($salary) || $salary<=0 || $salary>1e10) throw new \InvalidArgumentException('Revisa nombre, salario, ingreso y ARL del puesto presupuestado.');
        $targets=[];
        foreach(range(1,12) as $m){
            if(!isset($snapshots[$m]))throw new \InvalidArgumentException('Falta guardar el mes '.$m.'.');
            $p=MonthlyPayrollService::forBudget($snapshots[$m]['plan'],$catalog,$year);
            $people=array_column($p['people'],null,'id');
            if(isset($people[$id]))throw new \InvalidArgumentException('Este puesto ya fue creado. Edita el registro existente.');
            foreach($people as $person)if(mb_strtolower(trim($person['name']))===mb_strtolower(trim($name)))throw new \InvalidArgumentException('Ya existe ese nombre en el mes '.$m.'. Revisa antes de duplicarlo.');
            $v=$people[$reference]??null;
            if(!$v || !in_array($v['exemption'],['si','no'],true))throw new \InvalidArgumentException('Completa la exoneración de la referencia del mes '.$m.'.');
            $v['id']=$id;$v['name']=trim($name);$v['role']=trim($name);$v['salary_mode']='directo';$v['base_salary']=null;$v['salary']=round($salary,2);$v['increase_pct']=null;$v['increase_reason']='empresa';
            $v['employment_start']=$start;$v['employment_end']='';$v['days']=30.;$v['arl']=$arl;
            foreach(['extras','non_salary','withholding','deductions','training','commission_amount'] as $k)$v[$k]=0.;
            foreach(['transport_override','ibc_override','benefits_override','vacations_override','solidarity_override','uniform_override','uniform_budget_amount'] as $k)$v[$k]=null;
            $v['commission_pending']=false;$v['transport_mode']='auto';$v['uniform_budget_enabled']=false;$v['uniform_type']='pendiente';$v['uniform_policy']='legal';
            $v['solidarity_regime']='pending';
            $v['pension_status']='contributor';
            $v['notes']='Puesto presupuestado provisional. Salario mensual proyectado explícito: '.$salary.' COP; editable al confirmar remuneración. Ingreso '.$start.'. Sin comisiones. Exoneración tomada de '.$people[$reference]['name'].'. ARL '.$arl.' % como hipótesis presupuestal: confirmar actividad y centro de trabajo con SST/ARL. Dotación en presupuesto global por planta; no sumar otra vez. Editar nombre manteniendo código interno.';
            $p['people'][]=$v;
            $targets[$m]=['expected'=>(int)$snapshots[$m]['id'],'plan'=>MonthlyPayrollService::validate($p,$catalog)];
        }
        return $targets;
    }

    /** Costs already present in payroll, not an additional budget source. */
    public static function costs(array $snapshots,int $year,array $catalog,?array $uniform,?array $sales,?array $rental):array
    {
        $out=[];
        foreach($snapshots as $m=>$snapshot){
            $calc=MonthlyPayrollService::calculate(MonthlyPayrollService::forBudget($snapshot['plan'],$catalog,$year),$year,(int)$m,$catalog,$uniform,$sales,$rental);
            foreach($calc['lines'] as $line){
                if(!str_starts_with($line['id'],'rental-')&&!str_starts_with($line['id'],'position-'))continue;
                $c=$line['components'];$row=['salary'=>$c['salario'],'commission'=>$c['comisiones'],'transport'=>$c['transporte'],'provisions'=>$line['provisions'],'contributions'=>$line['employer_contributions'],'training'=>$c['capacitacion'],'total'=>$line['cost_total'],'5105'=>0.];
                foreach($calc['components'] as $k=>$component)if($component['kind']==='gasto'&&str_starts_with($component['code'],'5105'))$row['5105']=$row['5105']===null||$c[$k]===null?null:round($row['5105']+$c[$k],2);
                $out[$line['id']]['name']=$line['name'];$out[$line['id']]['months'][$m]=$row;
            }
        }
        foreach($out as &$person){$person['annual']=[];foreach(['salary','commission','transport','provisions','contributions','training','total','5105'] as $k){$values=array_column($person['months'],$k);$person['annual'][$k]=count($values)!==12||in_array(null,$values,true)?null:round(array_sum($values),2);}}unset($person);
        return $out;
    }
}
