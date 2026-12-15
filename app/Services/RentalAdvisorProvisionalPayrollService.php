<?php
declare(strict_types=1);
namespace App\Services;

/** Adds budget positions, never real personnel records. Existing people retain their identity. */
final class RentalAdvisorProvisionalPayrollService
{
    public static function prepare(array $plan,array $allocation,array $snapshots,int $year,array $catalog,string $reference,string $start):array
    {
        $date=\DateTimeImmutable::createFromFormat('!Y-m-d',$start);
        if(!$date||$date->format('Y-m-d')!==$start||(int)$date->format('Y')!==$year)throw new \InvalidArgumentException('Fecha de ingreso provisional inválida.');
        if($plan['payroll_account']!=='51051805')throw new \InvalidArgumentException('Selecciona 51051805 para las comisiones laborales.');
        foreach(range(1,12)as$m)if(!isset($snapshots[$m]))throw new \InvalidArgumentException('Guarda primero la nómina del mes '.$m.'.');
        $targets=[];$advisors=$plan['advisors'];
        foreach($advisors as&$a)if($a['payroll_employee_id']===''){
            if(!($a['new']??false))throw new \InvalidArgumentException('Vincula al asesor existente '.$a['name'].' antes de crear puestos nuevos.');
            $a['payroll_employee_id']='rental-'.substr(hash('sha256',$a['id']),0,32);
        }unset($a);$plan['advisors']=$advisors;
        foreach(range(1,12)as$m){
            $p=$snapshots[$m]['plan'];$people=array_column($p['people'],null,'id');$template=$people[$reference]??null;
            if(!$template)throw new \InvalidArgumentException('Mes '.$m.': falta la consultora de referencia.');
            if($template['arl']===null||$template['exemption']==='pendiente'||MonthlyPayrollService::salary($template,$p['parameters'])===null)throw new \InvalidArgumentException('Completa salario, ARL y exoneración de la referencia en el mes '.$m.'.');
            foreach($advisors as$a){
                $id=$a['payroll_employee_id'];$prefix='rental-'.substr(hash('sha256',$a['id']),0,32);
                if(!isset($people[$id])&&$id===$prefix){
                    $v=$template;$v['id']=$id;$v['name']=$a['name'];$v['role']='Consultor de Arriendos · puesto provisional';
                    $v['employment_start']=$start;$v['employment_end']='';$v['days']=30.;
                    foreach(['extras','non_salary','withholding','deductions','training']as$k)$v[$k]=0.;
                    foreach(['transport_override','ibc_override','benefits_override','vacations_override','solidarity_override','uniform_override','uniform_budget_amount']as$k)$v[$k]=null;
                    $v['transport_mode']='auto';$v['commission_amount']=0.;$v['commission_pending']=false;$v['uniform_budget_enabled']=false;$v['uniform_type']='mujer';$v['uniform_policy']='legal';
                    $v['solidarity_regime']='pending';
                    $v['pension_status']='contributor';
                    $v['notes']='Puesto provisional presupuestado. Ingreso '.$start.'. Salario, ARL y exoneración tomados como hipótesis editable de '.$template['name'].'. Comisiones desde su fuente de arriendos; no digitarlas otra vez. Cambiar el nombre conservando el código interno al contratar.';
                    $p['people'][]=$v;$people[$id]=$v;
                }
            }
            // This account uses the linked rental source, not an additional manual commission.
            foreach($p['people']as&$person)foreach($advisors as$a)if($person['id']===$a['payroll_employee_id']){
                if(($person['commission_amount']??0)>0)throw new \InvalidArgumentException('Mes '.$m.': revisa la comisión manual de '.$person['name'].' antes de aplicar la fuente automática.');
                $person['commission_amount']=0.;$person['commission_pending']=false;
            }unset($person);
            $p['accounts']['comisiones']='51051805';
            $targets[$m]=['expected'=>(int)$snapshots[$m]['id'],'plan'=>MonthlyPayrollService::validate($p,$catalog)];
        }
        $prepared=[];foreach($targets as$m=>$t)$prepared[$m]=['id'=>$t['expected'],'plan'=>$t['plan']];
        $issues=RentalAdvisorPayrollService::payrollIssues($plan,$allocation,$prepared,$year);
        if($issues)throw new \InvalidArgumentException(implode(' ',array_slice($issues,0,8)));
        return ['plan'=>$plan,'targets'=>$targets];
    }
}
