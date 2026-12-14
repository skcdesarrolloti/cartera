<?php
declare(strict_types=1);
namespace App\Services;

final class BudgetAccountAnalysisService
{
    public const METHODS = ['monthly'=>'Mensual con incremento','annual'=>'Valor anual a distribuir','annual_payment'=>'Pago anual en un mes específico','quantity_monthly'=>'Cantidad × tarifa por mes','quantity_annual'=>'Cantidad × tarifa del año','percentage_monthly'=>'Porcentaje de una base mensual','percentage_annual'=>'Porcentaje de una base anual','depreciation'=>'Depreciación por saldo y vida restante'];
    public static function defaults(string $source = 'detail'): array
    {
        return ['schema'=>2,'source'=>$source,'foundation'=>'','observations'=>'','no_budget'=>false,'rows'=>[]];
    }

    private static function text(mixed $value, int $max, string $label): string
    {
        if (!is_string($value) || mb_strlen($value)>$max) throw new \InvalidArgumentException($label . ' inválido o demasiado largo.');
        return trim($value);
    }

    public static function validate(array $raw, bool $payroll, bool $draft = false, string $account = '', array $catalog = []): array
    {
        $out=self::defaults($payroll?'payroll':'detail');
        $out['foundation']=self::text($raw['foundation']??'',10000,'Fundamento');
        $out['observations']=self::text($raw['observations']??'',10000,'Observaciones');
        if (!$draft && mb_strlen($out['foundation'])<8) throw new \InvalidArgumentException('Explica el fundamento del presupuesto (mínimo 8 caracteres).');
        if(isset($raw['currency_expense'])){
            if($payroll||!CurrencyExpenseBudgetService::supports($account)||!is_array($raw['currency_expense']))throw new \InvalidArgumentException('El cuadro COP/USD corresponde a publicidad y tecnología.');
            $out['no_budget']=($raw['no_budget']??false)===true;$out['currency_expense']=CurrencyExpenseBudgetService::validate($raw['currency_expense'],$draft||$out['no_budget']);return $out;
        }
        if(isset($raw['mercantile_budget'])){
            if($payroll||$account!==MercantileBudgetService::ACCOUNT||!is_array($raw['mercantile_budget']))throw new \InvalidArgumentException('El cálculo mercantil corresponde a 51401005.');
            $out['mercantile_budget']=MercantileBudgetService::validate($raw['mercantile_budget']);return $out;
        }
        if(isset($raw['interest_budget'])||isset($raw['interest_draft'])){
            if($payroll||$account!==InterestBudgetService::ACCOUNT)throw new \InvalidArgumentException('El modelo de intereses corresponde a 53052005.');
            $legacy=$raw;unset($legacy['interest_budget'],$legacy['interest_draft']);$out=self::validate($legacy,false,true,$account,$catalog);
            if(isset($raw['interest_budget'])){if(!is_array($raw['interest_budget']))throw new \InvalidArgumentException('Modelo de intereses inválido.');$out['interest_budget']=InterestBudgetService::validate($raw['interest_budget']);}
            if(isset($raw['interest_draft'])){$d=$raw['interest_draft'];if(!is_array($d)||!is_array($d['config']??null))throw new \InvalidArgumentException('Borrador de intereses inválido.');$out['interest_draft']=['config'=>InterestBudgetService::validate($d['config']),'foundation'=>self::text($d['foundation']??'',10000,'Fundamento'),'observations'=>self::text($d['observations']??'',10000,'Observaciones')];}
            return $out;
        }
        if(isset($raw['travel_budget'])||isset($raw['travel_draft'])){
            if($payroll||$account!==TravelBudgetService::ACCOUNT)throw new \InvalidArgumentException('El presupuesto de viáticos corresponde a 51052105.');
            $legacy=$raw;unset($legacy['travel_budget'],$legacy['travel_draft']);$out=self::validate($legacy,false,true,$account,$catalog);
            if(isset($raw['travel_budget'])){if(!is_array($raw['travel_budget']))throw new \InvalidArgumentException('Modelo de viáticos inválido.');$out['travel_budget']=TravelBudgetService::validate($raw['travel_budget'],true);}
            if(isset($raw['travel_draft'])){$d=$raw['travel_draft'];if(!is_array($d)||!is_array($d['config']??null))throw new \InvalidArgumentException('Borrador inválido.');$out['travel_draft']=['config'=>TravelBudgetService::validate($d['config'],true),'foundation'=>self::text($d['foundation']??'',10000,'Fundamento'),'observations'=>self::text($d['observations']??'',10000,'Observaciones')];}
            return $out;
        }
        if(isset($raw['uniform_headcount'])){
            if($account!==PayrollUniformBudgetService::ACCOUNT||!is_array($raw['uniform_headcount']))throw new \InvalidArgumentException('La proyección de planta corresponde a 51055105.');
            $out['source']='detail';$out['uniform_headcount']=PayrollUniformBudgetService::headcount($raw['uniform_headcount']);return $out;
        }
        if(isset($raw['cartagena_ica'])){
            if($payroll||$account!==CartagenaIcaService::ACCOUNT||!is_array($raw['cartagena_ica']))throw new \InvalidArgumentException('El cálculo ICA corresponde únicamente a la cuenta 51150505.');
            $out['cartagena_ica']=CartagenaIcaService::validate($raw['cartagena_ica'],$catalog);
            return $out;
        }
        $rows=$raw['rows']??[];
        if (!is_array($rows)||count($rows)>100) throw new \InvalidArgumentException('Máximo 100 renglones por cuenta.');
        $out['no_budget']=!$payroll&&($raw['no_budget']??false)===true;
        if (($payroll||$out['no_budget'])&&$rows) throw new \InvalidArgumentException('Esta cuenta no admite importes manuales: proviene de nómina o se declaró sin presupuesto.');
        if (!$draft&&!$payroll&&!$out['no_budget']&&!$rows) throw new \InvalidArgumentException('Agrega el detalle o marca expresamente Sin presupuesto.');
        $permitKeys=[];
        foreach ($rows as $row) {
            if (!is_array($row)) throw new \InvalidArgumentException('Detalle inválido.');
            $permit=null;
            if(isset($row['permit'])){
                if($payroll||$account!==PermitBudgetService::ACCOUNT)throw new \InvalidArgumentException('El modelo de trámites corresponde a 51401505.');
                $permit=PermitBudgetService::metadata($row['permit']);
                if($permit['key']!==''){if(isset($permitKeys[$permit['key']]))throw new \InvalidArgumentException('Hay un concepto de trámite repetido. Usa Agregar concepto para obligaciones adicionales.');$permitKeys[$permit['key']]=true;}
                if(PermitBudgetService::excluded($permit)&&trim((string)($row['observations']??''))==='')throw new \InvalidArgumentException('Explica en observaciones por qué el trámite no se carga al gasto de esta cuenta.');
            }
            $incompletePermit=$permit!==null&&PermitBudgetService::incomplete($permit);
            if(isset($permit['calculator'])&&$permit['calculator']['model']!=='manual'){
                if((float)($row['increase_pct']??0)!==0.)throw new \InvalidArgumentException('Ajusta la UVT, tarifa o incremento del propio modelo; no agregues otro incremento al total.');
                $derived=PermitChargeCalculator::calculate($permit['calculator'],$rows);$row['method']='annual';$row['prior_amount']=$derived['amount'];$incompletePermit=$incompletePermit||$derived['amount']===null;
            }
            $name=self::text($row['name']??'',200,'Nombre');
            $description=self::text($row['description']??'',2000,'Concepto / soporte');
            if (!$draft&&($name===''||$description==='')) throw new \InvalidArgumentException('Cada renglón necesita nombre y concepto / soporte.');
            $method=$row['method']??'monthly';
            if (!is_string($method)||!isset(self::METHODS[$method])) throw new \InvalidArgumentException('Método de cálculo inválido.');
            $number=static function(mixed $value,float $min,float $max,string $label)use($draft,$incompletePermit):?float {
                if (($draft||$incompletePermit)&&($value===null||$value==='')) return null;
                if (!is_scalar($value)||!is_numeric($value)||!is_finite((float)$value)||(float)$value<$min||(float)$value>$max) throw new \InvalidArgumentException($label.' inválido. Diligencia un número; 0 es un valor definido.');
                return (float)$value;
            };
            $item=['name'=>$name,'description'=>$description,'method'=>$method,
                'variable'=>self::text($row['variable']??'',100,'Nombre de variable'),
                'observations'=>self::text($row['observations']??'',4000,'Observaciones del concepto'),
                'payment_frequency'=>self::text($row['payment_frequency']??'monthly',20,'Periodicidad de pago')];
            if($permit!==null)$item['permit']=$permit;
            if (!in_array($item['payment_frequency'],['monthly','quarterly','semiannual','annual','other'],true)) throw new \InvalidArgumentException('Periodicidad de pago inválida.');
            if($method==='annual_payment'){
                $month=$number($row['payment_month']??null,1,12,'Mes de pago anual');
                if($month!==null&&floor($month)!==$month)throw new \InvalidArgumentException('El mes del pago anual debe ser entero.');
                $item['payment_month']=$month===null?null:(int)$month;$item['payment_frequency']='annual';
            }
            $item['participation_pct']=$number($row['participation_pct']??100,0,100,'Participación');
            $item['increase_pct']=$number($row['increase_pct']??0,-100,300,'Incremento');
            $item['adjust_from']=$number($row['adjust_from']??1,1,12,'Mes de ajuste');
            if ($item['adjust_from']!==null&&floor($item['adjust_from'])!==$item['adjust_from']) throw new \InvalidArgumentException('El mes de ajuste debe ser entero.');
            $required=match($method){'monthly','annual','annual_payment'=>['prior_amount'], 'quantity_monthly','quantity_annual'=>['quantity','unit_price'], 'percentage_monthly','percentage_annual'=>['rate_pct'], 'depreciation'=>['asset_cost','accumulated_depreciation','residual_value','remaining_months','asset_start_month']};
            $item['base_source']=$row['base_source']??'manual';
            if (!in_array($item['base_source'],['manual','income_budget'],true)) throw new \InvalidArgumentException('Origen de base inválido.');
            if (str_starts_with($method,'percentage')) {
                if ($item['base_source']==='manual') $required[]='base_amount';
                else {
                    if (str_starts_with($account,'4')) throw new \InvalidArgumentException('Los ingresos no pueden calcularse sobre su propio presupuesto de ingresos.');
                    $item['base_account']=self::text($row['base_account']??'all',20,'Cuenta base de ingresos');
                    if ($item['base_account']!=='all'&&(!str_starts_with($item['base_account'],'4')||!isset($catalog[$item['base_account']]))) throw new \InvalidArgumentException('Selecciona una cuenta de ingresos de detalle o todos los ingresos.');
                }
            }
            foreach ($required as $key) {
                $default=in_array($key,['accumulated_depreciation','residual_value'],true)?0:($key==='asset_start_month'?1:null);
                $max=match($key){'rate_pct'=>($permit['rate_unit']??'percent')==='permille'?1000:100,'remaining_months'=>1200,'asset_start_month'=>12,default=>1e10};
                $min=in_array($key,['remaining_months','asset_start_month'],true)?1:0;
                $item[$key]=$number($row[$key]??$default,$min,$max,$key);
                if ($item[$key]!==null&&in_array($key,['remaining_months','asset_start_month'],true)&&floor($item[$key])!==$item[$key]) throw new \InvalidArgumentException('Meses de depreciación deben ser enteros.');
            }
            if ($method==='depreciation'&&$item['asset_cost']!==null&&$item['accumulated_depreciation']!==null&&$item['residual_value']!==null&&$item['accumulated_depreciation']+$item['residual_value']>$item['asset_cost']) throw new \InvalidArgumentException('Depreciación acumulada más residual supera el costo del activo.');
            $months=$row['months']??[];
            if($method==='annual_payment')$months=$item['payment_month']===null?[]:[$item['payment_month']];
            if (!is_array($months)||(!$draft&&!$incompletePermit&&!$months)||count($months)>12) throw new \InvalidArgumentException('Selecciona los meses de cada renglón.');
            $selected=[];
            foreach ($months as $month) {
                if (!is_int($month)||$month<1||$month>12) throw new \InvalidArgumentException('Mes de detalle inválido.');
                $selected[$month]=$month;
            }
            sort($selected,SORT_NUMERIC);
            $out['rows'][]=$item+['months'=>array_values($selected)];
        }
        return $out;
    }

    public static function calculate(array $plan, array $incomeBases = []): array
    {
        if(isset($plan['currency_expense']))return CurrencyExpenseBudgetService::calculate($plan['currency_expense'],($plan['no_budget']??false)===true);
        if(isset($plan['mercantile_budget']))return MercantileBudgetService::calculate($plan['mercantile_budget']);
        if(isset($plan['travel_budget']))return TravelBudgetService::calculate($plan['travel_budget']);
        if(isset($plan['interest_budget']))return InterestBudgetService::calculate($plan['interest_budget']);
        if(isset($plan['uniform_headcount']))return PayrollUniformBudgetService::calculateHeadcount($plan['uniform_headcount']);
        if(isset($plan['cartagena_ica']))return CartagenaIcaService::calculate($plan['cartagena_ica'],$incomeBases);
        $months=array_fill(1,12,0.); $known=array_fill(1,12,0.); $lines=[];
        $sum=static fn(array $values):?float=>in_array(null,$values,true)?null:round(array_sum($values),2);
        foreach ($plan['rows'] as $row) {
            $permitCalculation=null;
            if(isset($row['permit']['calculator'])&&$row['permit']['calculator']['model']!=='manual'){$permitCalculation=PermitChargeCalculator::calculate($row['permit']['calculator'],$plan['rows']);$row['prior_amount']=$permitCalculation['amount'];$row['method']='annual';}
            $method=$row['method']??'monthly'; $selected=$row['months']; $values=array_fill(1,12,0.); $rate=$row['increase_pct']??null; $share=$row['participation_pct']??100.;
            if($method==='annual_payment'){$payment=$row['payment_month']??null;$selected=is_numeric($payment)&&$payment>=1&&$payment<=12&&floor((float)$payment)==(float)$payment?[(int)$payment]:[];$row['months']=$selected;}
            $product=static function(array $factors):?float {
                if (in_array(null,$factors,true)) return null;
                $value=array_product($factors);
                if (!is_finite((float)$value)||abs($value)>1e13) throw new \InvalidArgumentException('El importe calculado supera el límite permitido. Revisa cantidades, tarifas y bases.');
                return (float)$value;
            };
            $base=match($method){'monthly','annual','annual_payment'=>$row['prior_amount']??null,'quantity_monthly','quantity_annual'=>$product([$row['quantity']??null,$row['unit_price']??null]),default=>null};
            $percentage=str_starts_with($method,'percentage');
            $rateDivisor=($row['permit']['rate_unit']??'percent')==='permille'?1000:100;
            $linked=$percentage&&($row['base_source']??'manual')==='income_budget';
            $income=$incomeBases[$row['base_account']??'all']??array_fill(1,12,null);
            if ($percentage&&!$linked) $base=$product([$row['base_amount']??null,($row['rate_pct']??null)===null?null:$row['rate_pct']/$rateDivisor]);
            if ($method==='percentage_annual'&&$linked) $base=$product([$sum(array_values($income)),($row['rate_pct']??null)===null?null:$row['rate_pct']/$rateDivisor]);
            $annual=in_array($method,['annual','annual_payment','quantity_annual','percentage_annual'],true);
            if ($annual) {
                $amount=$product([$base,$rate===null?null:1+$rate/100,$share===null?null:$share/100]);
                $cents=$amount===null?null:(int)round($amount*100); $count=count($selected);
                foreach ($selected as $i=>$month) $values[$month]=$cents===null||!$count?null:($i===$count-1?$cents-intdiv($cents,$count)*($count-1):intdiv($cents,$count))/100;
            } else foreach ($selected as $month) {
                if ($method==='depreciation') {
                    $start=$row['asset_start_month']??null; $life=$row['remaining_months']??null;
                    $balance=$product([$row['asset_cost']??null,1]);
                    if ($balance!==null) $balance=($row['accumulated_depreciation']??null)===null||($row['residual_value']??null)===null?null:$balance-$row['accumulated_depreciation']-$row['residual_value'];
                    $balance=$product([$balance,$share===null?null:$share/100]);
                    if ($balance!==null) $balance=round($balance,2);
                    if ($start===null||$life===null||$balance===null) $amount=null;
                    else { $elapsed=$month-(int)$start; $regular=round($balance/$life,2); $amount=$elapsed<0||$elapsed>=$life?0.:($elapsed===(int)$life-1?max(0.,$balance-$regular*($life-1)):min($regular,max(0.,$balance-$regular*$elapsed))); }
                } else {
                    $monthBase=$linked?$product([$income[$month]??null,($row['rate_pct']??null)===null?null:$row['rate_pct']/$rateDivisor]):$base;
                    $from=$row['adjust_from']??1;
                    $amount=$product([$monthBase,$rate===null||$from===null?null:($month<$from?1:1+$rate/100)]);
                }
                if ($method!=='depreciation') $amount=$product([$amount,$share===null?null:$share/100]);
                $values[$month]=$amount===null?null:round($amount,2);
            }
            if (!$selected) $values=array_fill(1,12,null);
            $referenceAnnual=$sum($values);
            if(isset($row['permit'])){
                if(PermitBudgetService::excluded($row['permit']))$values=array_fill(1,12,0.);
                elseif(PermitBudgetService::incomplete($row['permit']))$values=array_fill(1,12,null);
            }
            $total=$selected||isset($row['permit'])?$sum($values):null;
            foreach ($values as $month=>$amount) { $known[$month]=round($known[$month]+($amount??0.),2); $months[$month]=$months[$month]===null||$amount===null?null:round($months[$month]+$amount,2); }
            $lines[]=$row+['monthly'=>$total===null?null:($selected?round($total/count($selected),2):0.),'annual'=>$total,'months_values'=>$values,'reference_annual'=>$referenceAnnual,'permit_calculation'=>$permitCalculation];
        }
        if (!$plan['rows']&&!($plan['no_budget']??false)) $months=array_fill(1,12,null);
        return ['lines'=>$lines,'months'=>$months,'known_months'=>$known,'annual'=>$sum($months),'known_annual'=>round(array_sum($known),2)];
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
