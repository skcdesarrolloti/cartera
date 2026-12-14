<?php
declare(strict_types=1);
namespace App\Services;

/** Metas comerciales por asesor. Ingreso bruto y retribuciones nunca se netean. */
final class SalesCommissionBudgetService
{
    public const ACCOUNT='41559503';
    public const EXTERNAL_ACCOUNT='51950505';
    public static function defaults():array{return ['status'=>'included','advisors'=>[],'foundation'=>'','observations'=>''];}
    public static function validate(array $raw):array
    {
        $text=static function($v,int $max):string{if(!is_string($v)||mb_strlen($v)>$max)throw new \InvalidArgumentException('Texto de asesor inválido.');return trim($v);};
        $number=static function($v,float $max):?float{if($v===null||$v==='')return null;if(!is_scalar($v)||!is_numeric($v)||!is_finite((float)$v)||(float)$v<0||(float)$v>$max)throw new \InvalidArgumentException('Meta o porcentaje inválido.');return (float)$v;};
        $out=self::defaults();$out['status']=$raw['status']??'included';if(!in_array($out['status'],['included','none'],true))throw new \InvalidArgumentException('Estado inválido.');
        foreach(['foundation','observations']as$k)$out[$k]=$text($raw[$k]??'',10000);
        $rows=$raw['advisors']??[];if(!is_array($rows)||count($rows)>100)throw new \InvalidArgumentException('Máximo 100 asesores.');$ids=[];$employees=[];
        foreach($rows as$r){
            if(!is_array($r))throw new \InvalidArgumentException('Asesor inválido.');$id=$text($r['id']??'',64);if(!preg_match('/^[a-zA-Z0-9_-]{1,64}$/D',$id)||isset($ids[$id]))throw new \InvalidArgumentException('Identificador vacío o duplicado.');$ids[$id]=true;
            $type=$r['type']??'external';if(!in_array($type,['employee','external'],true))throw new \InvalidArgumentException('Vinculación inválida.');
            $employee=$text($r['employee_id']??'',64);if($type==='external')$employee='';if($employee!==''&&isset($employees[$employee]))throw new \InvalidArgumentException('El funcionario ya tiene una ficha: consolida sus metas para no duplicar comisiones.');if($employee!=='')$employees[$employee]=true;
            $a=['id'=>$id,'name'=>$text($r['name']??'',160),'type'=>$type,'employee_id'=>$employee,'notes'=>$text($r['notes']??'',2000),'months'=>[]];
            if(!is_array($r['months']??[]))throw new \InvalidArgumentException('Meses inválidos.');
            foreach(array_keys($r['months']??[])as$m)if(!ctype_digit((string)$m)||(int)$m<1||(int)$m>12)throw new \InvalidArgumentException('Mes inválido.');
            for($m=1;$m<=12;$m++){$v=$r['months'][$m]??[];if(!is_array($v))throw new \InvalidArgumentException('Valores mensuales inválidos.');$a['months'][$m]=['sales'=>$number($v['sales']??null,1e12),'fee_pct'=>$number($v['fee_pct']??null,100),'advisor_pct'=>$number($v['advisor_pct']??null,100)];if($a['months'][$m]['sales']!==null)$a['months'][$m]['sales']=round($a['months'][$m]['sales'],2);}
            $out['advisors'][]=$a;
        }return $out;
    }
    public static function calculate(array $p):array
    {
        $totals=[];foreach(['sales','gross','employee','external','margin']as$k)$totals[$k]=array_fill(1,12,0.);$byAdvisor=[];$employees=[];$issues=[];
        if($p['status']==='included'&&!$p['advisors']){$issues[]='Agrega asesores o declara cero expresamente.';foreach($totals as&$v)$v=array_fill(1,12,null);unset($v);}
        if($p['status']==='included')foreach($p['advisors']as$a){
            if($a['name']==='')$issues[]='Completa el nombre de cada asesor.';
            if($a['type']==='employee'&&$a['employee_id']==='')$issues[]='Vincula cada asesor laboral con su funcionario de nómina.';
            for($m=1;$m<=12;$m++){$v=$a['months'][$m];$gross=$v['sales']===0.?0.:($v['sales']!==null&&$v['fee_pct']!==null?round($v['sales']*$v['fee_pct']/100,2):null);$pay=$gross===0.?0.:($gross!==null&&$v['advisor_pct']!==null?round($gross*$v['advisor_pct']/100,2):null);$r=['sales'=>$v['sales'],'gross'=>$gross,'payment'=>$pay,'employee'=>$a['type']==='employee'?$pay:0.,'external'=>$a['type']==='external'?$pay:0.,'margin'=>$gross!==null&&$pay!==null?round($gross-$pay,2):null];$byAdvisor[$a['id']][$m]=$r;
                foreach($totals as$k=>&$months)$months[$m]=$months[$m]===null||$r[$k]===null?null:round($months[$m]+$r[$k],2);unset($months);
                if($a['type']==='employee'&&$a['employee_id']!=='')$employees[$a['employee_id']][$m]=$pay;
            }
        }
        if($p['status']==='none')foreach($p['advisors']as$a)if($a['type']==='employee'&&$a['employee_id']!=='')$employees[$a['employee_id']]=array_fill(1,12,0.);
        $annual=[];foreach($totals as$k=>$v)$annual[$k]=in_array(null,$v,true)?null:round(array_sum($v),2);
        if($annual['gross']!==null&&$annual['gross']>1e13)throw new \InvalidArgumentException('Revisa la magnitud de las metas.');
        if(in_array(null,$totals['gross'],true)||in_array(null,$totals['employee'],true)||in_array(null,$totals['external'],true))$issues[]='Completa los doce meses: vacío es pendiente; cero expresa un mes sin ventas.';
        return ['totals'=>$totals,'annual'=>$annual,'advisors'=>$byAdvisor,'employees'=>$employees,'issues'=>array_values(array_unique($issues)),'selected'=>['label'=>'Comisiones de venta por asesor','annual'=>$annual['gross'],'budget_months'=>$totals['gross'],'months'=>$totals['gross']]];
    }
    /** Solo reemplaza la comisión de los funcionarios vinculados. No suma la entrada manual anterior. */
    public static function payroll(array $plan,array $snapshot,int $month):array
    {
        $c=self::calculate($snapshot['plan']['sales_commission_budget']);
        foreach($plan['people']as&$p)if(array_key_exists($p['id'],$c['employees'])){$p['commission_amount']=$c['employees'][$p['id']][$month];$p['commission_pending']=$p['commission_amount']===null;$p['sales_commission_source']=(int)$snapshot['id'];}unset($p);return $plan;
    }
    public static function payrollIssues(array $config,array $snapshots,int $year):array
    {
        $c=self::calculate($config);$issues=[];
        foreach($c['employees']as$id=>$months)foreach($months as$m=>$amount){
            if($amount===0.)continue;$plan=$snapshots[$m]['plan']??null;$people=array_column($plan['people']??[],null,'id');$p=$people[$id]??null;
            if(!$p){$issues[]='Mes '.$m.': falta guardar la nómina del funcionario vinculado '.$id.'.';continue;}
            if(PayrollCopyService::days($p,$year,$m,(float)$p['days'])<=0)$issues[]='Mes '.$m.': el funcionario '.$p['name'].' no tiene días activos; revisa la meta.';
            foreach(['ibc_override','benefits_override','vacations_override']as$k)if(($p[$k]??null)!==null)$issues[]='Mes '.$m.': '.$p['name'].' tiene bases manuales. Revisa y utiliza bases automáticas en nómina para incorporar la comisión sin adivinar ajustes.';
            if(($plan['accounts']['comisiones']??'')==='')$issues[]='Mes '.$m.': asocia la cuenta de comisiones laborales en nómina.';
            if(($plan['accounts']['comisiones']??'')===self::EXTERNAL_ACCOUNT)$issues[]='Mes '.$m.': las comisiones laborales no pueden usar 51950505.';
        }return array_values(array_unique($issues));
    }
}
