<?php
declare(strict_types=1);
namespace App\Services;
final class InterestBudgetService
{
    public const ACCOUNT='53052005';
    public const PRODUCTS=['unspecified'=>'Por identificar','commercial'=>'Comercial / ordinario','working_capital'=>'Capital de trabajo / tesorería','investment'=>'Inversión / modernización','free_investment'=>'Libre inversión','mortgage'=>'Hipotecario / inmueble empresarial','housing'=>'Vivienda','vehicle'=>'Vehículo','equipment'=>'Maquinaria / equipos','leasing_financial'=>'Leasing financiero','leasing_operating'=>'Leasing operativo / renting','leasing_housing'=>'Leasing habitacional','leaseback'=>'Leaseback','revolving'=>'Rotativo / cupo empresarial','overdraft'=>'Sobregiro','credit_card'=>'Tarjeta de crédito','microcredit'=>'Microcrédito / productivo','rediscount'=>'Redescuento / línea de fomento','agricultural'=>'Agropecuario','factoring'=>'Factoring con financiación','trade'=>'Comercio exterior','syndicated'=>'Sindicado / estructurado','bridge'=>'Puente / constructor','debt_purchase'=>'Compra de cartera / refinanciación','other'=>'Otro producto (especificar)'];
    public static function isLease(string $type):bool{return str_starts_with($type,'leasing_')||$type==='leaseback';}
    public static function defaults(int $year):array{return ['year'=>$year,'allocation'=>'installment_month','loans_status'=>'pending','owners_status'=>'pending','loans'=>[],'owners'=>[],'quotes'=>[],'selected_quote'=>null,'new_start_date'=>null];}
    public static function text(mixed $value,int $max=200):string{if(!is_string($value)||mb_strlen($value)>$max)throw new \InvalidArgumentException('Texto inválido o demasiado largo.');return trim($value);}
    public static function number(mixed $value,float $max=1e13):?float
    {
        if($value===null||$value==='')return null;
        if(!is_scalar($value)||!is_numeric($value)||!is_finite((float)$value)||(float)$value<0||(float)$value>$max)throw new \InvalidArgumentException('Importe o tasa inválidos; usa números no negativos.');return(float)$value;
    }
    public static function date(mixed $value):?string
    {
        if($value===null||$value==='')return null;if(!is_string($value))throw new \InvalidArgumentException('Fecha inválida.');$d=\DateTimeImmutable::createFromFormat('!Y-m-d',$value);if(!$d||$d->format('Y-m-d')!==$value||(int)$d->format('Y')<1900||(int)$d->format('Y')>2250)throw new \InvalidArgumentException('Usa una fecha válida AAAA-MM-DD.');return$value;
    }
    private static function csvNumber(string $v):float
    {
        $v=str_replace(['$',' ',"\xc2\xa0"],'',trim($v));
        if(preg_match('/^\d{1,3}([.,]\d{3})+$/D',$v))$v=str_replace(['.',','],'',$v);
        elseif(str_contains($v,',')&&str_contains($v,'.'))$v=strrpos($v,',')>strrpos($v,'.')?str_replace(',','.',str_replace('.','',$v)):str_replace(',','',$v);
        elseif(str_contains($v,','))$v=str_replace(',','.',$v);
        $n=self::number($v);if($n===null)throw new \InvalidArgumentException('La tabla tiene importes vacíos.');return round($n,2);
    }
    public static function parseSchedule(string $text):array
    {
        $rows=[];$last=null;foreach(preg_split('/\R/u',trim($text))as$line){if(trim($line)==='')continue;$parts=preg_split('/[;\t]/',trim($line));if(count($parts)!==3)throw new \InvalidArgumentException('Tabla: una línea por cuota, con fecha;capital;intereses.');$date=self::date(trim($parts[0]));if($date===null||($last!==null&&$date<=$last))throw new \InvalidArgumentException('Las fechas de cuotas deben avanzar sin repetirse.');$rows[]=['date'=>$date,'capital'=>self::csvNumber($parts[1]),'interest'=>self::csvNumber($parts[2])];$last=$date;if(count($rows)>600)throw new \InvalidArgumentException('Máximo 600 cuotas por obligación.');}return$rows;
    }
    private static function loan(array $raw,bool $quote):array
    {
        $mode=$quote?'schedule':($raw['mode']??'equal_principal');if(!in_array($mode,['schedule','equal_principal','annuity'],true))throw new \InvalidArgumentException('Método de amortización inválido.');
        $unit=$raw['rate_unit']??'ea';if(!in_array($unit,['ea','monthly'],true))throw new \InvalidArgumentException('Unidad de tasa inválida.');
        $out=['id'=>self::text($raw['id']??'',70),'name'=>self::text($raw['name']??''),'mode'=>$mode,'balance'=>self::number($raw['balance']??null),'start_date'=>self::date($raw['start_date']??null),'first_payment'=>self::date($raw['first_payment']??null),'terms'=>self::number($raw['terms']??null,600),'rate_pct'=>self::number($raw['rate_pct']??null,1000),'rate_unit'=>$unit,'rate_notes'=>self::text($raw['rate_notes']??'',1000),'schedule_text'=>self::text($raw['schedule_text']??'',70000),'observations'=>self::text($raw['observations']??'',4000)];
        $type=$raw['product_type']??'unspecified';if(!isset(self::PRODUCTS[$type]))throw new \InvalidArgumentException('Tipo de financiación inválido.');$out['product_type']=$type;$out['product_other']=self::text($raw['product_other']??'',200);$out['asset_description']=self::text($raw['asset_description']??'',500);
        $currency=$raw['currency']??'COP';if(!in_array($currency,['COP','UVR','USD','EUR','other'],true))throw new \InvalidArgumentException('Moneda inválida.');$out['currency']=$currency;
        $treatment=$raw['interest_treatment']??(self::isLease($type)?'pending':'finance');if(!in_array($treatment,['pending','finance','rent'],true))throw new \InvalidArgumentException('Tratamiento de financiación inválido.');$out['interest_treatment']=$treatment;
        $out['option_amount']=self::number($raw['option_amount']??null);$out['option_date']=self::date($raw['option_date']??null);
        $doc=$raw['document_id']??null;if($doc!==null&&(!is_scalar($doc)||!ctype_digit((string)$doc)||(int)$doc<1))throw new \InvalidArgumentException('Soporte PDF inválido.');$out['document_id']=$doc===null?null:(int)$doc;
        $out['pdf_reviewed']=($raw['pdf_reviewed']??false)===true;
        foreach(['upfront_cost','monthly_cost']as$key)$out[$key]=self::number($raw[$key]??null);
        if($out['id']==='')throw new \InvalidArgumentException('Falta identificar la obligación.');if($type==='other'&&$out['product_other']==='')throw new \InvalidArgumentException('Describe el otro producto financiero.');if($out['terms']!==null&&($out['terms']<1||floor($out['terms'])!==$out['terms']))throw new \InvalidArgumentException('Las cuotas restantes deben ser enteras, entre 1 y 600.');
        if($mode==='schedule'&&$out['schedule_text']!=='')self::parseSchedule($out['schedule_text']);return$out;
    }
    public static function validate(array $raw):array
    {
        $year=$raw['year']??null;if(!is_int($year)||$year<2000||$year>2199)throw new \InvalidArgumentException('Año del presupuesto inválido.');$out=self::defaults($year);
        $allocation=$raw['allocation']??'daily';if(!in_array($allocation,['daily','installment_month'],true))throw new \InvalidArgumentException('Criterio de asignación mensual inválido.');$out['allocation']=$allocation;
        if(!is_array($raw['financing_request']??[]))throw new \InvalidArgumentException('Solicitud de financiación inválida.');$out['financing_request']=FinancingDecisionService::validate($raw['financing_request']??[]);
        foreach(['loans_status','owners_status']as$key){$v=$raw[$key]??'pending';if(!in_array($v,['pending','none','included'],true))throw new \InvalidArgumentException('Estado de componente inválido.');$out[$key]=$v;}
        $ids=[];foreach(['loans','quotes']as$key){$rows=$raw[$key]??[];if(!is_array($rows)||count($rows)>($key==='quotes'?10:60))throw new \InvalidArgumentException('Demasiadas obligaciones o cotizaciones.');foreach($rows as$row){if(!is_array($row))throw new \InvalidArgumentException('Obligación inválida.');$loan=self::loan($row,$key==='quotes');if(isset($ids[$loan['id']]))throw new \InvalidArgumentException('Las obligaciones deben tener identificadores distintos.');$ids[$loan['id']]=true;$out[$key][]=$loan;}}
        $rows=$raw['owners']??[];if(!is_array($rows)||count($rows)>100)throw new \InvalidArgumentException('Máximo 100 propietarios o grupos.');
        foreach($rows as$row){if(!is_array($row))throw new \InvalidArgumentException('Propietario inválido.');$mode=$row['mode']??'percentage';if(!in_array($mode,['percentage','fixed'],true))throw new \InvalidArgumentException('Método de traslado inválido.');$lag=self::number($row['lag']??0,12);if($lag===null||floor($lag)!==$lag)throw new \InvalidArgumentException('El desplazamiento de pago debe ser un número entero de meses.');$rawAmounts=$row['amounts']??[];if(!is_array($rawAmounts))throw new \InvalidArgumentException('Los valores mensuales del propietario son inválidos.');$amounts=[];for($m=1;$m<=12;$m++)$amounts[$m]=self::number($rawAmounts[$m]??null);
            $id=self::text($row['id']??'',70);if($id===''||isset($ids[$id]))throw new \InvalidArgumentException('Identificación de propietario inválida o repetida.');$ids[$id]=true;
            $out['owners'][]=['id'=>$id,'name'=>self::text($row['name']??''),'reference'=>self::text($row['reference']??'',300),'mode'=>$mode,'share_pct'=>self::number($row['share_pct']??null,100),'lag'=>(int)$lag,'amounts'=>$amounts,'observations'=>self::text($row['observations']??'',4000)];
        }
        $selected=$raw['selected_quote']??null;if($selected==='')$selected=null;if($selected!==null&&$selected!=='none'&&!in_array($selected,array_column($out['quotes'],'id'),true))throw new \InvalidArgumentException('La cotización seleccionada ya no existe.');$out['selected_quote']=$selected;$out['new_start_date']=self::date($raw['new_start_date']??null);return$out;
    }
    private static function monthlyDate(string $anchor,int $offset):string
    {
        $d=new \DateTimeImmutable($anchor);$first=$d->modify('first day of this month')->modify('+'.$offset.' months');$day=min((int)$d->format('d'),(int)$first->format('t'));return$first->setDate((int)$first->format('Y'),(int)$first->format('m'),$day)->format('Y-m-d');
    }
    public static function schedule(array $loan):array
    {
        if($loan['balance']===null||$loan['balance']<=0)return ['rows'=>[],'reason'=>'Define un saldo o monto positivo.'];
        if($loan['mode']==='schedule')$rows=self::parseSchedule($loan['schedule_text']);
        else{
            if($loan['first_payment']===null||$loan['terms']===null||$loan['rate_pct']===null)return ['rows'=>[],'reason'=>'Completa primera cuota, cuotas restantes y tasa.'];
            $r=$loan['rate_unit']==='ea'?pow(1+$loan['rate_pct']/100,1/12)-1:$loan['rate_pct']/100;$terms=(int)$loan['terms'];$balance=$loan['balance'];$principal=round($balance/$terms,2);$payment=$r==0?$principal:round($balance*$r/(1-pow(1+$r,-$terms)),2);$rows=[];
            for($i=0;$i<$terms;$i++){$interest=round($balance*$r,2);$capital=$i===$terms-1?$balance:min($balance,$loan['mode']==='annuity'?max(0.,$payment-$interest):$principal);$rows[]=['date'=>self::monthlyDate($loan['first_payment'],$i),'capital'=>round($capital,2),'interest'=>$interest];$balance=round($balance-$capital,2);}
        }
        $balance=round($loan['balance'],2);foreach($rows as&$row){$balance=round($balance-$row['capital'],2);if($balance<-.005)throw new \InvalidArgumentException('Los abonos a capital superan el saldo de '.$loan['name'].'.');$row['balance']=max(0.,$balance);$row['payment']=round($row['capital']+$row['interest'],2);}unset($row);
        return ['rows'=>$rows,'reason'=>$rows?'':'Falta la tabla de cuotas.'];
    }
    private static function months(?float $value=0.):array{return array_fill(1,12,$value);}
    private static function total(array $values):?float{return in_array(null,$values,true)?null:round(array_sum($values),2);}
    private static function splitAccrual(string $start,string $end,float $interest):array
    {
        if($end<=$start)throw new \InvalidArgumentException('El inicio del período debe ser anterior al vencimiento.');$a=new \DateTimeImmutable($start);$b=new \DateTimeImmutable($end);$days=(int)$a->diff($b)->days;$weights=[];
        while($a<$b){$next=$a->modify('first day of next month');if($next>$b)$next=$b;$key=$a->format('Y-m');$weights[$key]=($weights[$key]??0)+(int)$a->diff($next)->days;$a=$next;}
        $cents=(int)round($interest*100);$out=[];$rest=[];$used=0;foreach($weights as$key=>$n){$v=$cents*$n/$days;$out[$key]=(int)floor($v);$used+=$out[$key];$rest[$key]=$v-floor($v);}arsort($rest);$keys=array_keys($rest);for($i=0;$i<$cents-$used;$i++)$out[$keys[$i%count($keys)]]++;return array_map(static fn($n)=>$n/100,$out);
    }
    public static function loanYear(array $loan,int $year):array
    {
        $type=$loan['product_type']??'unspecified';$treatment=$loan['interest_treatment']??(self::isLease($type)?'pending':'finance');
        if(($loan['currency']??'COP')!=='COP'||$treatment!=='finance'||(self::isLease($type)&&$loan['mode']!=='schedule')){$zero=$treatment==='rent';return ['name'=>$loan['name'],'expense'=>self::months($zero?0.:null),'known'=>self::months(),'paid'=>self::months($zero?0.:null),'capital'=>self::months($zero?0.:null),'rows'=>[],'reason'=>$zero?'Clasificado como canon de arrendamiento: se presupuesta en su cuenta de gasto, no en 53052005.':(($loan['currency']??'COP')!=='COP'?'Falta la tabla expresada en COP y su soporte de conversión; no se convierten UVR ni divisas automáticamente.':'Leasing: confirma el tratamiento contable y carga la tabla de capital e intereses del financiador; no se toma el canon completo como interés.'),'balance_end'=>null];}
        $s=self::schedule($loan);$expense=self::months();$known=self::months();$paid=self::months();$capital=self::months();$rows=$s['rows'];$start=$loan['start_date'];$period=$start;$reason=$s['reason'];
        if(self::isLease($type)&&($loan['option_amount']??0)>0){$optionFound=false;foreach($rows as$row)if($row['date']===($loan['option_date']??null)&&$row['capital']>=$loan['option_amount'])$optionFound=true;if(!$optionFound)return ['name'=>$loan['name'],'expense'=>self::months(null),'known'=>self::months(),'paid'=>self::months(null),'capital'=>self::months(null),'rows'=>$rows,'reason'=>'La opción de compra debe estar identificada, con fecha, dentro del capital de la tabla; no se suma dos veces ni se inventa su pago.','balance_end'=>null];}
        if(!$rows)return ['name'=>$loan['name'],'expense'=>self::months(null),'known'=>self::months(),'paid'=>self::months(null),'capital'=>self::months(null),'rows'=>[],'reason'=>$reason,'balance_end'=>null];
        $closing=$start!==null&&$start>sprintf('%04d-12-31',$year)?0.:$loan['balance'];foreach($rows as$row){$date=$row['date'];$y=(int)substr($date,0,4);$m=(int)substr($date,5,2);if($y===$year){$paid[$m]=round($paid[$m]+$row['interest'],2);$capital[$m]=round($capital[$m]+$row['capital'],2);}if($date<=sprintf('%04d-12-31',$year))$closing=$row['balance'];
            if($period!==null&&($loan['allocation']??'daily')!=='installment_month'){foreach(self::splitAccrual($period,$date,$row['interest'])as$key=>$amount)if((int)substr($key,0,4)===$year){$month=(int)substr($key,5,2);$known[$month]=round($known[$month]+$amount,2);}}$period=$date;
        }
        if(($loan['allocation']??'daily')==='installment_month'){
            $known=$paid;$expense=$paid;$last=end($rows);if($last['balance']>0&&$last['date']<sprintf('%04d-12-31',$year)){for($m=1;$m<=12;$m++)if(sprintf('%04d-%02d-01',$year,$m)>$last['date']){$expense[$m]=null;$paid[$m]=null;$capital[$m]=null;}$closing=null;$reason='La tabla termina con deuda pendiente: faltan cuotas posteriores al último mes cargado.';}
            return ['name'=>$loan['name'],'expense'=>$expense,'known'=>$known,'paid'=>$paid,'capital'=>$capital,'rows'=>$rows,'reason'=>$reason,'balance_end'=>$closing];
        }
        if($start===null&&$rows[0]['date']>sprintf('%04d-01-01',$year)){$expense=self::months(null);$reason='Falta la fecha inicial del período para distribuir la causación; los pagos sí se conservan.';}
        else{$expense=$known;$last=end($rows);if($last['balance']>0&&$last['date']<sprintf('%04d-12-31',$year)){for($m=1;$m<=12;$m++){$begin=sprintf('%04d-%02d-01',$year,$m);$end=(new \DateTimeImmutable($begin))->modify('last day of this month')->format('Y-m-d');if($end>=$last['date'])$expense[$m]=null;if($begin>$last['date']){$paid[$m]=null;$capital[$m]=null;}}$closing=null;$reason='La tabla termina con deuda pendiente: falta completar las cuotas posteriores.';}}
        return ['name'=>$loan['name'],'expense'=>$expense,'known'=>$known,'paid'=>$paid,'capital'=>$capital,'rows'=>$rows,'reason'=>$reason,'balance_end'=>$closing];
    }
    private static function group(string $status,array $lines):array
    {
        $months=self::months();$known=self::months();$paid=self::months();$capital=self::months();
        if($status==='none')return ['months'=>$months,'known'=>$known,'paid'=>$paid,'capital'=>$capital,'lines'=>$lines];
        if($status==='pending'||!$lines)return ['months'=>self::months(null),'known'=>$known,'paid'=>self::months(null),'capital'=>self::months(null),'lines'=>$lines];
        foreach($lines as$line)foreach($months as$m=>$v){$known[$m]=round($known[$m]+$line['known'][$m],2);foreach(['months'=>'expense','paid'=>'paid','capital'=>'capital']as$target=>$source){if($target==='months')$months[$m]=$months[$m]===null||$line[$source][$m]===null?null:round($months[$m]+$line[$source][$m],2);elseif($target==='paid')$paid[$m]=$paid[$m]===null||$line[$source][$m]===null?null:round($paid[$m]+$line[$source][$m],2);else$capital[$m]=$capital[$m]===null||$line[$source][$m]===null?null:round($capital[$m]+$line[$source][$m],2);}}
        return ['months'=>$months,'known'=>$known,'paid'=>$paid,'capital'=>$capital,'lines'=>$lines];
    }
    public static function calculate(array $config):array
    {
        $year=$config['year'];$loans=[];foreach($config['loans']as$loan){$loan['allocation']=$config['allocation']??'daily';$loans[]=self::loanYear($loan,$year);}$owners=[];
        foreach($config['owners']as$row){$expense=self::months();$known=self::months();$paid=self::months();$carry=[];for($m=1;$m<=12;$m++){$base=$row['amounts'][$m];$value=$base===null||($row['mode']==='percentage'&&$row['share_pct']===null)?null:round($base*($row['mode']==='percentage'?$row['share_pct']/100:1),2);$expense[$m]=$value;$known[$m]=$value??0.;$date=self::monthlyDate(sprintf('%04d-%02d-01',$year,$m),$row['lag']);if((int)substr($date,0,4)===$year)$paid[(int)substr($date,5,2)]=$value;else$carry[$date]=$value;}$owners[]=['name'=>$row['name'],'expense'=>$expense,'known'=>$known,'paid'=>$paid,'capital'=>self::months(),'carry'=>$carry,'rows'=>[],'reason'=>''];}
        $quotes=[];$selected=[];foreach($config['quotes']as$quote){$quote['start_date']=$config['new_start_date'];$quote['allocation']=$config['allocation']??'daily';$calculation=self::loanYear($quote,$year);$calculation['id']=$quote['id'];$calculation['paid_annual']=self::total($calculation['paid']);$calculation['capital_annual']=self::total($calculation['capital']);$calculation['term_interest']=$calculation['rows']&&end($calculation['rows'])['balance']==0?round(array_sum(array_column($calculation['rows'],'interest')),2):null;$quotes[]=$calculation;if($config['selected_quote']===$quote['id'])$selected=[$calculation];}
        $groups=['loans'=>self::group($config['loans_status'],$loans),'owners'=>self::group($config['owners_status'],$owners),'new'=>self::group($config['selected_quote']==='none'?'none':($config['selected_quote']===null?'pending':'included'),$selected)];
        $months=self::months();$known=self::months();$paid=self::months();$capital=self::months();foreach($groups as$group)foreach($months as$m=>$v){$known[$m]=round($known[$m]+$group['known'][$m],2);$months[$m]=$months[$m]===null||$group['months'][$m]===null?null:round($months[$m]+$group['months'][$m],2);$paid[$m]=$paid[$m]===null||$group['paid'][$m]===null?null:round($paid[$m]+$group['paid'][$m],2);$capital[$m]=$capital[$m]===null||$group['capital'][$m]===null?null:round($capital[$m]+$group['capital'][$m],2);}
        $cash=[];for($m=1;$m<=12;$m++)$cash[$m]=$paid[$m]===null||$capital[$m]===null?null:round($paid[$m]+$capital[$m],2);
        $inflow=self::months();if($config['selected_quote']===null||($config['selected_quote']!=='none'&&$config['new_start_date']===null))$inflow=self::months(null);elseif($config['selected_quote']!=='none'&&(int)substr($config['new_start_date'],0,4)===$year)foreach($config['quotes']as$q)if($q['id']===$config['selected_quote']&&!self::isLease($q['product_type']??'unspecified'))$inflow[(int)substr($config['new_start_date'],5,2)]=$q['balance'];$net=[];for($m=1;$m<=12;$m++)$net[$m]=$inflow[$m]===null||$cash[$m]===null?null:round($inflow[$m]-$cash[$m],2);
        return ['lines'=>[],'groups'=>$groups,'quotes'=>$quotes,'financing_review'=>FinancingDecisionService::analyze($config['financing_request']??[],$config['quotes'],$config['new_start_date']),'months'=>$months,'known_months'=>$known,'annual'=>self::total($months),'known_annual'=>round(array_sum($known),2),'paid'=>$paid,'capital'=>$capital,'cash'=>$cash,'inflow'=>$inflow,'net_cash'=>$net,'paid_annual'=>self::total($paid),'capital_annual'=>self::total($capital),'cash_annual'=>self::total($cash)];
    }
}
