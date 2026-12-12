<?php
declare(strict_types=1);
namespace App\Services;

/** Treasury register: accrued gross income, cash, withholding and capital stay separate. */
final class InvestmentBudgetService
{
    public const ACCOUNT='42100503';
    public const TYPES=['cdt'=>'CDT','fiducia'=>'Fiducia / fondo de inversión colectiva','deposit'=>'Depósito / ahorro remunerado','bond'=>'Bono / título de deuda','other'=>'Otro instrumento'];
    public const RATES=['ea'=>'Efectiva anual (EA)','monthly'=>'Efectiva mensual (EM)','namv'=>'Nominal anual mes vencido (NAMV)','simple'=>'Anual simple'];
    public static function defaults(int $year):array{return ['year'=>$year,'status'=>'included','instruments'=>[],'observations'=>''];}
    public static function validate(array $raw,int $year):array
    {
        if(($raw['year']??null)!==$year)throw new \InvalidArgumentException('El año del portafolio no coincide.');
        $out=self::defaults($year);$out['status']=$raw['status']??'included';if(!in_array($out['status'],['included','none'],true))throw new \InvalidArgumentException('Estado del portafolio inválido.');
        $out['observations']=InterestBudgetService::text($raw['observations']??'',10000);$rows=$raw['instruments']??[];
        if(!is_array($rows)||count($rows)>80)throw new \InvalidArgumentException('Máximo 80 inversiones por portafolio.');$ids=[];
        foreach($rows as$row){
            if(!is_array($row))throw new \InvalidArgumentException('Ficha de inversión inválida.');
            $r=[];foreach(['id'=>70,'entity'=>200,'reference'=>120,'holder'=>200,'purpose'=>500,'rate_source'=>1500,'tax_source'=>1500,'observations'=>4000]as$key=>$max)$r[$key]=InterestBudgetService::text($row[$key]??'',$max);
            if(!preg_match('/^[a-zA-Z0-9_-]{8,70}$/D',$r['id'])||isset($ids[$r['id']]))throw new \InvalidArgumentException('Cada inversión debe tener una identificación interna única.');$ids[$r['id']]=true;
            foreach(['type'=>array_keys(self::TYPES),'state'=>['planned','active','redeemed','cancelled'],'method'=>['rate','statement'],'certainty'=>['contract','estimate'],'frequency'=>['monthly','quarterly','semiannual','annual','maturity'],'retention_mode'=>['pending','percent','statement']]as$key=>$allowed){$r[$key]=$row[$key]??$allowed[0];if(!is_string($r[$key])||!in_array($r[$key],$allowed,true))throw new \InvalidArgumentException('Revisa '.$key.' de la inversión.');}
            $r['rate_unit']=$row['rate_unit']??'ea';if(!isset(self::RATES[$r['rate_unit']]))throw new \InvalidArgumentException('Selecciona la unidad de tasa.');
            $r['capital']=InterestBudgetService::number($row['capital']??null);$r['rate_pct']=InterestBudgetService::number($row['rate_pct']??null,500);
            $r['retention_pct']=InterestBudgetService::number($row['retention_pct']??null,100);$r['retention_base_pct']=InterestBudgetService::number($row['retention_base_pct']??100,100);
            $r['fee_monthly']=InterestBudgetService::number($row['fee_monthly']??0);$r['start']=InterestBudgetService::date($row['start']??null);$r['maturity']=InterestBudgetService::date($row['maturity']??null);
            $r['review_date']=InterestBudgetService::date($row['review_date']??null);$r['return_capital']=($row['return_capital']??true)===true;
            $r['day_basis']=(int)($row['day_basis']??365);if(!in_array($r['day_basis'],[360,365],true))throw new \InvalidArgumentException('Base de liquidación: 360 o 365 días.');
            $alert=$row['alert_days']??30;if(!is_numeric($alert)||floor((float)$alert)!=(float)$alert)throw new \InvalidArgumentException('Los días de anticipación deben ser enteros.');$r['alert_days']=(int)$alert;if($r['alert_days']<1||$r['alert_days']>365)throw new \InvalidArgumentException('Anticipación de alerta: 1 a 365 días.');
            if($r['start']&&$r['maturity']&&($r['maturity']<=$r['start']||(new \DateTimeImmutable($r['start']))->diff(new \DateTimeImmutable($r['maturity']))->days>7320))throw new \InvalidArgumentException('El vencimiento debe ser posterior a la apertura, con un plazo máximo de 20 años.');
            if($r['method']==='rate'&&$r['start']&&$r['start']<sprintf('%04d-01-01',$year-20))throw new \InvalidArgumentException('Para títulos abiertos hace más de 20 años, usa detalle mensual.');
            $r['months']=[];for($m=1;$m<=12;$m++){$v=$row['months'][$m]??[];if(!is_array($v))throw new \InvalidArgumentException('Detalle mensual inválido.');foreach(['gross','cash','withholding','fee']as$key){$n=$v[$key]??null;if($key==='gross'||$key==='cash'){if($n!==null&&$n!==''&&(!is_scalar($n)||!is_numeric($n)||!is_finite((float)$n)||abs((float)$n)>1e13))throw new \InvalidArgumentException('Rendimiento mensual inválido.');$r['months'][$m][$key]=$n===null||$n===''?null:round((float)$n,2);}else $r['months'][$m][$key]=InterestBudgetService::number($n);}}
            if($r['type']==='fiducia'&&$r['method']==='rate')$r['certainty']='estimate';
            foreach($out['instruments']as$prior)if($r['state']!=='cancelled'&&$prior['state']!=='cancelled'&&$r['reference']!==''&&strcasecmp($r['entity'],$prior['entity'])===0&&strcasecmp($r['reference'],$prior['reference'])===0&&$r['start']&&$prior['start']&&max($r['start'],$prior['start'])<min($r['maturity']??'9999-12-31',$prior['maturity']??'9999-12-31'))throw new \InvalidArgumentException('El mismo título y entidad aparecen dos veces con períodos superpuestos.');
            $out['instruments'][]=$r;
        }
        return$out;
    }
    private static function anniversary(string $start,int $offset):string
    {
        $d=new \DateTimeImmutable($start);$a=$d->modify('first day of this month')->modify('+'.$offset.' months');return$a->setDate((int)$a->format('Y'),(int)$a->format('m'),min((int)$d->format('d'),(int)$a->format('t')))->format('Y-m-d');
    }
    private static function earned(array $r,int $days):float
    {
        $rate=$r['rate_pct']/100;$b=$r['day_basis'];$factor=match($r['rate_unit']){'ea'=>pow(1+$rate,$days/$b)-1,'monthly'=>pow(1+$rate,$days/($b/12))-1,'namv'=>pow(1+$rate/12,$days/($b/12))-1,'simple'=>$rate*$days/$b};$value=$r['capital']*$factor;if(!is_finite($value)||abs($value)>1e14)throw new \InvalidArgumentException('El rendimiento calculado supera el límite. Revisa capital, unidad de tasa y plazo del título.');return round($value,2);
    }
    public static function instrument(array $r,int $year,string $today):array
    {
        $zero=array_fill(1,12,0.);$gross=$cash=$capital=$fees=$zero;$withheld=array_fill(1,12,null);$issues=[];$excluded=$r['state']==='cancelled';
        $complete=$r['entity']!==''&&$r['reference']!==''&&$r['capital']!==null&&$r['start']!==null;
        if(!$complete)$issues[]='Completa entidad, número del título/contrato, capital y apertura.';
        $end=$r['maturity']??($year.'-12-31');$limit=(new \DateTimeImmutable(($year+1).'-01-01'))->format('Y-m-d');
        if($r['type']==='cdt'&&!$r['maturity']){$complete=false;$issues[]='El CDT requiere vencimiento.';}
        if($r['state']==='redeemed'&&!$r['maturity']){$complete=false;$issues[]='Registra la fecha de redención/vencimiento.';}
        if($r['method']==='rate'&&($r['rate_pct']===null||$r['fee_monthly']===null)){$complete=false;$issues[]='Completa tasa y comisión mensual (cero si no aplica).';}
        if(!$r['maturity']&&$r['method']==='rate'&&$r['frequency']==='maturity'){$complete=false;$issues[]='Define vencimiento para calcular el pago al vencimiento.';}
        if($excluded){$complete=true;$withheld=$zero;}
        elseif(!$complete){$gross=$cash=array_fill(1,12,null);}
        elseif($r['method']==='statement'){
            for($m=1;$m<=12;$m++){$ms=sprintf('%04d-%02d-01',$year,$m);$me=(new \DateTimeImmutable($ms))->modify('+1 month')->format('Y-m-d');$active=$r['start']<$me&&(!$r['maturity']||$r['maturity']>=$ms);if(!$active){$withheld[$m]=0.;continue;}$v=$r['months'][$m];$gross[$m]=$v['gross'];$cash[$m]=$v['cash'];$fees[$m]=$v['fee'];$withheld[$m]=$v['withholding'];if($v['gross']===null)$issues[]='Falta rendimiento bruto causado de '.sprintf('%02d',$m).'.';}
        }else{
            // Coupon periods follow the original opening date; maturity is never silently renewed.
            $periodStart=$r['start'];$step=match($r['frequency']){'monthly'=>1,'quarterly'=>3,'semiannual'=>6,'annual'=>12,'maturity'=>0};$offset=$step;
            $stop=$r['maturity']??$limit;
            for($i=0;$i<250&&$periodStart<$stop;$i++){
                $periodEnd=$step?min(self::anniversary($r['start'],$offset),$stop):$stop;$offset+=$step;
                if($periodEnd<=$periodStart)break;
                $ps=new \DateTimeImmutable($periodStart);$pe=new \DateTimeImmutable($periodEnd);
                for($m=1;$m<=12;$m++){$ms=sprintf('%04d-%02d-01',$year,$m);$me=(new \DateTimeImmutable($ms))->modify('+1 month')->format('Y-m-d');$a=max($periodStart,$ms);$b=min($periodEnd,$me);if($a<$b){$gross[$m]+=self::earned($r,(int)$ps->diff(new \DateTimeImmutable($b))->days)-self::earned($r,(int)$ps->diff(new \DateTimeImmutable($a))->days);}}
                // An open investment's artificial projection boundary is not a payment date.
                $actualPay=$r['maturity']!==null||($step&&self::anniversary($r['start'],$offset-$step)===$periodEnd);
                if($actualPay&&substr($periodEnd,0,4)===(string)$year)$cash[(int)substr($periodEnd,5,2)]+=self::earned($r,(int)$ps->diff($pe)->days);
                $periodStart=$periodEnd;if($periodStart>=$limit)break;
            }
            for($m=1;$m<=12;$m++){$ms=sprintf('%04d-%02d-01',$year,$m);$me=(new \DateTimeImmutable($ms))->modify('+1 month')->format('Y-m-d');if($r['start']<$me&&(!$r['maturity']||$r['maturity']>$ms))$fees[$m]=$r['fee_monthly'];$gross[$m]=round($gross[$m],2);$cash[$m]=round($cash[$m],2);
                if($cash[$m]===0.)$withheld[$m]=0.;elseif($r['retention_mode']==='percent'&&$r['retention_pct']!==null&&$r['retention_base_pct']!==null)$withheld[$m]=round(max(0.,$cash[$m])*$r['retention_base_pct']/100*$r['retention_pct']/100,2);elseif($r['retention_mode']==='statement')$withheld[$m]=$r['months'][$m]['withholding'];
            }
        }
        if(!$excluded&&$r['return_capital']&&$r['maturity']&&substr($r['maturity'],0,4)===(string)$year)$capital[(int)substr($r['maturity'],5,2)]=$r['capital'];
        $net=[];for($m=1;$m<=12;$m++)$net[$m]=$cash[$m]===null||$withheld[$m]===null||$fees[$m]===null?null:round($cash[$m]-$withheld[$m]-$fees[$m],2);
        if(in_array(null,$withheld,true))$issues[]='Retenciones pendientes: el neto de caja no está completo.';
        $event=$r['maturity']??$r['review_date'];$days=$event===null?null:(int)(new \DateTimeImmutable($today))->diff(new \DateTimeImmutable($event))->format('%r%a');
        $signal=$excluded||$r['state']==='redeemed'?'closed':($event===null?'pending':($days<0?'overdue':($days<=$r['alert_days']?'soon':'ok')));
        return ['id'=>$r['id'],'gross'=>$gross,'cash'=>$cash,'withholding'=>$withheld,'fees'=>$fees,'capital'=>$capital,'net'=>$net,'issues'=>array_values(array_unique($issues)),'signal'=>$signal,'event'=>$event,'days'=>$days,'term_days'=>$r['start']&&$r['maturity']?(new \DateTimeImmutable($r['start']))->diff(new \DateTimeImmutable($r['maturity']))->days:null];
    }
    public static function calculate(array $config,?string $today=null):array
    {
        $today??=(new \DateTimeImmutable('now',new \DateTimeZone('America/Bogota')))->format('Y-m-d');$rows=[];$totals=[];$known=[];
        foreach(['gross','cash','withholding','fees','capital','net']as$key)$totals[$key]=$known[$key]=array_fill(1,12,0.);
        foreach($config['instruments']as$r){$c=self::instrument($r,$config['year'],$today);$rows[$r['id']]=$c;if($config['status']==='none')continue;foreach($totals as$key=>$_)for($m=1;$m<=12;$m++){if($c[$key][$m]===null)$totals[$key][$m]=null;else{$known[$key][$m]+=$c[$key][$m];if($totals[$key][$m]!==null)$totals[$key][$m]=round($totals[$key][$m]+$c[$key][$m],2);}}}
        if($config['status']==='included'&&!$config['instruments'])foreach($totals as$key=>$_)$totals[$key]=array_fill(1,12,null);
        $annual=[];foreach($totals as$key=>$months)$annual[$key]=in_array(null,$months,true)?null:round(array_sum($months),2);
        return ['instruments'=>$rows,'totals'=>$totals,'known'=>$known,'annual'=>$annual,'selected'=>['label'=>'Rendimientos por instrumento financiero','annual'=>$annual['gross'],'months'=>$totals['gross'],'budget_months'=>$totals['gross']],'calculated_at'=>$today];
    }
}
