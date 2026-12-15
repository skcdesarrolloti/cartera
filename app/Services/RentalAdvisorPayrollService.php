<?php
declare(strict_types=1);
namespace App\Services;

/** Remuneración presupuestada por nuevas ocupaciones; no liquida pagos efectivos. */
final class RentalAdvisorPayrollService
{
    public static function calculate(array $plan, array $allocation): array
    {
        $rows=[]; $employees=[]; $totals=array_fill(1,12,0.); $issues=[];
        foreach($plan['advisors'] as $a){
            $months=[]; $employee=$a['payroll_employee_id']??''; $config=RentalAdvisorRateService::resolve($a,(int)($allocation['target']['year']??0));$rates=$config['months'];$pct=$config['mode']==='monthly'?null:$rates[1];
            foreach(range(1,12) as $m){
                $base=$allocation['advisors'][$a['id']]['months'][$m]['canon']??null;
                $amount=$base===0.||$base===0?0.:($base!==null&&$rates[$m]!==null?round($base*$rates[$m]/100,2):null);
                $months[$m]=$amount;
                $totals[$m]=$totals[$m]===null||$amount===null?null:round($totals[$m]+$amount,2);
            }
            $needed=false;foreach($months as$m=>$amount)if($amount===null)$needed=true;
            if($needed||($config['mode']!=='monthly'&&$pct===null))$issues[]='Completa las tasas de comisión de '.$a['name'].' en los meses con negocios; cero confirma que no hay abono.';
            if(count(array_filter($rates,static fn($r)=>$r!==null&&$r>0))>0&&$employee==='')$issues[]='Vincula a '.$a['name'].' con su funcionario de nómina.';
            if($employee!=='')$employees[$employee]=$months;
            $rows[$a['id']]=['name'=>$a['name'],'employee_id'=>$employee,'pct'=>$pct,'rate_mode'=>$config['mode'],'rates'=>$rates,'rate_reference'=>$config,'months'=>$months,'annual'=>in_array(null,$months,true)?null:round(array_sum($months),2)];
        }
        if(!$rows)$issues[]='Agrega el equipo antes de aplicar a nómina.';
        if(!($allocation['complete']??false))$issues[]='Completa el reparto de ocupaciones antes de aplicar a nómina.';
        if(($plan['payroll_account']??'')==='')$issues[]='Selecciona la cuenta de sobresueldos de nómina.';
        return ['advisors'=>$rows,'employees'=>$employees,'months'=>$totals,'annual'=>in_array(null,$totals,true)?null:round(array_sum($totals),2),'account'=>$plan['payroll_account']??'','issues'=>array_values(array_unique($issues))];
    }

    public static function payrollIssues(array $plan,array $allocation,array $snapshots,int $year):array
    {
        $c=self::calculate($plan,$allocation);$issues=$c['issues'];$account=$c['account'];
        foreach($c['employees'] as $id=>$months)foreach($months as $m=>$amount){
            if($amount===0.)continue;
            $monthly=$snapshots[$m]['plan']??null;$people=array_column($monthly['people']??[],null,'id');$p=$people[$id]??null;
            if(!$p){$issues[]='Mes '.$m.': falta la nómina del funcionario vinculado '.$id.'.';continue;}
            if(PayrollCopyService::days($p,$year,$m,(float)$p['days'])<=0)$issues[]='Mes '.$m.': '.$p['name'].' no tiene días activos; revisa su asignación.';
            foreach(['ibc_override','benefits_override','vacations_override'] as $key)if(($p[$key]??null)!==null)$issues[]='Mes '.$m.': '.$p['name'].' tiene bases manuales; revisa y usa bases automáticas para incorporar sobresueldos.';
        }
        foreach($snapshots as $m=>$snapshot){
            $old=$snapshot['plan']['accounts']['extras']??'';
            if($account!=='51051805'&&$old!==''&&$account!==''&&$old!==$account)$issues[]='Mes '.$m.': la cuenta de otros pagos salariales es '.$old.'; unifica con sobresueldos '.$account.' antes de aplicar.';
        }
        return array_values(array_unique($issues));
    }

    /** El adicional se obtiene de su fuente en cada cálculo, nunca se acumula en el formulario. */
    public static function amounts(?array $snapshot):array
    {
        return $snapshot?self::calculate($snapshot['plan'],$snapshot['result'])['employees']:[];
    }

    public static function frozen(?array $snapshot):?array
    {
        if(!$snapshot)return null;
        $p=['payroll_account'=>$snapshot['plan']['payroll_account'],'advisors'=>[]];$result=['complete'=>$snapshot['result']['complete'],'advisors'=>[]];
        foreach($snapshot['plan']['advisors']as$a){$p['advisors'][]=array_intersect_key($a,array_flip(['id','name','payroll_employee_id','payroll_pct','payroll_rate_mode','payroll_reference_year','payroll_rate_months','payroll_rate_history']));$result['advisors'][$a['id']]=['months'=>$snapshot['result']['advisors'][$a['id']]['months']];}
        return ['id'=>$snapshot['id'],'plan'=>$p,'result'=>$result];
    }
}
