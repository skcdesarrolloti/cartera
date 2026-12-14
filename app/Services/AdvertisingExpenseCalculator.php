<?php
declare(strict_types=1);
namespace App\Services;

/** Bases comerciales editables; nunca inventa tarifas ni convierte metas en resultados reales. */
final class AdvertisingExpenseCalculator
{
    public static function defaults(string $type):array
    {
        if(!in_array($type,['subscription','portal','digital','items','placements','reserve'],true))throw new \InvalidArgumentException('Calculador de publicidad inválido.');
        return ['type'=>$type,'enabled'=>true,'template'=>'','description'=>'','frequency'=>'annual','payment_months'=>[],'items_distribution'=>'delivery','items_months'=>[],'items_weights'=>array_fill(1,12,null),'start'=>$type==='subscription'?null:1,'end'=>12,'price'=>null,'increase_pct'=>0.,'increase_from'=>null,'properties'=>null,'featured'=>null,'digital_type'=>'Captación de clientes','digital_mode'=>'daily','drivers'=>array_fill(1,12,['price'=>null,'quantity'=>null,'campaigns'=>1]),'quantities'=>array_fill(1,12,null),'items'=>[],'reserve_mode'=>'percentage','reserve_pct'=>null,'reserve_amount'=>null,'reserve_months'=>range(1,12)];
    }
    public static function templates():array
    {
        $spec=[['canva','Suscripción anual Canva','Diseño gráfico','subscription','annual'],['meta','Publicidad META','Publicidad digital','digital','monthly'],['fincaraiz','Finca raíz','Portales inmobiliarios','portal','monthly'],['proppit','Proppit','Portales inmobiliarios','portal','annual'],['ciencuadras','Ciencuadras','Portales inmobiliarios','portal','quarterly'],['pop','Material POP','Material impreso','items','annual'],['vallas','Vallas publicitarias exteriores','Publicidad exterior','items','annual'],['fidelizacion','Material publicitario de fidelización','Fidelización','items','annual'],['colocadores','Colocación de avisos publicitarios','Instalación de avisos','placements','monthly'],['reserva','Reserva contingente','Reserva presupuestal','reserve','annual']];$out=[];
        foreach($spec as[$key,$name,$category,$type,$frequency]){$c=self::defaults($type);$c['template']=$key;$c['frequency']=$frequency;if(in_array($type,['portal','subscription'],true))$c['start']=null;$out[]=['id'=>'advertising-'.$key,'name'=>$name,'category'=>$category,'currency'=>'COP','observations'=>'','months'=>array_fill(1,12,null),'calculator'=>$c];}return $out;
    }
    public static function validate(array $raw):array
    {
        $p=self::defaults(is_string($raw['type']??null)?$raw['type']:'');
        $num=static function($v,float $max,bool $integer=false):?float{if($v===null||$v==='')return null;if(!is_scalar($v)||!is_numeric($v)||!is_finite((float)$v)||(float)$v<0||(float)$v>$max||($integer&&floor((float)$v)!==(float)$v))throw new \InvalidArgumentException('Revisa cantidades, meses, tarifas y porcentajes de publicidad.');return round((float)$v,2);};
        foreach(['template'=>40,'description'=>2000,'digital_type'=>160]as$k=>$max){$v=$raw[$k]??$p[$k];if(!is_string($v)||mb_strlen($v)>$max)throw new \InvalidArgumentException('Descripción de publicidad inválida.');$p[$k]=trim($v);}
        $p['enabled']=($raw['enabled']??true)===true;
        foreach(['frequency'=>['monthly','quarterly','annual','selected'],'items_distribution'=>['delivery','equal','weights'],'digital_mode'=>['monthly','daily','cpc','cpl','cpm'],'reserve_mode'=>['percentage','fixed']]as$k=>$choices){$v=$raw[$k]??$p[$k];if(!in_array($v,$choices,true))throw new \InvalidArgumentException('Método de publicidad inválido.');$p[$k]=$v;}
        foreach(['start','end','increase_from']as$k){$v=$num(array_key_exists($k,$raw)?$raw[$k]:$p[$k],12,true);if($v!==null&&$v<1)throw new \InvalidArgumentException('Selecciona un mes válido.');$p[$k]=$v===null?null:(int)$v;}if(!in_array($p['frequency'],['annual','selected'],true)&&$p['start']!==null&&$p['end']!==null&&$p['start']>$p['end'])throw new \InvalidArgumentException('El último mes no puede ser anterior al primero.');
        foreach(['price'=>1e10,'properties'=>1e6,'featured'=>1e6,'reserve_pct'=>100,'reserve_amount'=>1e10]as$k=>$max)$p[$k]=$num($raw[$k]??null,$max,in_array($k,['properties','featured'],true));
        $p['increase_pct']=$num(array_key_exists('increase_pct',$raw)?$raw['increase_pct']:0.,10000);
        if($p['properties']!==null&&$p['featured']!==null&&$p['featured']>$p['properties'])throw new \InvalidArgumentException('Los inmuebles destacados no pueden superar el total de inmuebles del plan.');
        foreach(['drivers','quantities','items','reserve_months']as$k)if(isset($raw[$k])&&!is_array($raw[$k]))throw new \InvalidArgumentException('Detalle de publicidad inválido.');
        foreach(['drivers','quantities']as$k)foreach(array_keys($raw[$k]??[])as$m)if(!ctype_digit((string)$m)||(int)$m<1||(int)$m>12)throw new \InvalidArgumentException('Mes de publicidad inválido.');
        for($m=1;$m<=12;$m++){$d=$raw['drivers'][$m]??[];if(!is_array($d))throw new \InvalidArgumentException('Factores mensuales inválidos.');$p['drivers'][$m]=['price'=>$num($d['price']??null,1e10),'quantity'=>$num($d['quantity']??null,$p['digital_mode']==='daily'?31:1e9,true),'campaigns'=>$num(array_key_exists('campaigns',$d)?$d['campaigns']:1,10000,true)];$p['quantities'][$m]=$num($raw['quantities'][$m]??null,1e6,true);}
        if(count($raw['items']??[])>50)throw new \InvalidArgumentException('Máximo 50 elementos por concepto.');foreach($raw['items']??[]as$r){if(!is_array($r)||!is_string($r['description']??'')||mb_strlen($r['description']??'')>300)throw new \InvalidArgumentException('Elemento publicitario inválido.');$month=$num($r['month']??null,12,true);if($month===0.)throw new \InvalidArgumentException('Mes de entrega inválido.');$p['items'][]=['description'=>trim($r['description']??''),'price'=>$num($r['price']??null,1e10),'quantity'=>$num($r['quantity']??null,1e6),'month'=>$month===null?null:(int)$month];}
        foreach(['payment_months','items_months']as$key){$ms=$raw[$key]??[];if(!is_array($ms)||count($ms)>12)throw new \InvalidArgumentException('Calendario de publicidad inválido.');$chosen=[];foreach($ms as$m){if(!is_int($m)||$m<1||$m>12)throw new \InvalidArgumentException('Selecciona meses entre enero y diciembre.');$chosen[$m]=$m;}sort($chosen);$p[$key]=array_values($chosen);}
        $weights=$raw['items_weights']??[];if(!is_array($weights))throw new \InvalidArgumentException('Distribución de materiales inválida.');foreach(array_keys($weights)as$m)if(!ctype_digit((string)$m)||(int)$m<1||(int)$m>12)throw new \InvalidArgumentException('Mes de distribución inválido.');for($m=1;$m<=12;$m++)$p['items_weights'][$m]=$num($weights[$m]??null,100);
        $selected=[];foreach($raw['reserve_months']??range(1,12)as$m){if(!is_int($m)||$m<1||$m>12)throw new \InvalidArgumentException('Mes de reserva inválido.');$selected[$m]=$m;}sort($selected);$p['reserve_months']=array_values($selected);return $p;
    }
    public static function paymentMonths(array $c):?array
    {
        if($c['frequency']==='selected')return ($c['payment_months']??[])?:null;
        if($c['start']===null||($c['frequency']!=='annual'&&$c['end']===null))return null;
        $out=[];$step=['monthly'=>1,'quarterly'=>3,'annual'=>12][$c['frequency']];for($m=$c['start'];$m<=($c['frequency']==='annual'?$c['start']:$c['end']);$m+=$step)$out[]=$m;return $out;
    }
    public static function months(array $c,?float $base=null):array
    {
        $zero=array_fill(1,12,0.);$pending=array_fill(1,12,null);if(!$c['enabled'])return $zero;
        $product=static function(...$v):?float{if(in_array(null,$v,true))return null;$r=array_product($v);if(!is_finite($r)||$r>1e13)throw new \InvalidArgumentException('Revisa la magnitud de los factores de publicidad.');return round($r,2);};
        if(in_array($c['type'],['subscription','portal'],true)){$selected=self::paymentMonths($c);if($selected===null)return $pending;$amount=$c['price'];if($c['type']==='portal'&&($c['description']===''||$c['properties']===null||$c['featured']===null))$amount=null;foreach($selected as$m){$pct=array_key_exists('increase_pct',$c)?$c['increase_pct']:0.;$from=$c['increase_from']??null;$value=$amount;if($pct===null){if($from===null||$m>=$from)$value=null;}elseif($pct>0){if($from===null)$value=null;elseif($m>=$from)$value=$product($amount,1+$pct/100);}$zero[$m]=$value;}return $zero;}
        if($c['type']==='placements'){for($m=1;$m<=12;$m++)$zero[$m]=$c['quantities'][$m]===0.?0.:$product($c['quantities'][$m],$c['price']);return $zero;}
        if($c['type']==='digital'){for($m=1;$m<=12;$m++){$d=$c['drivers'][$m];$zero[$m]=$c['digital_mode']==='monthly'?$d['price']:($d['quantity']===0.?0.:($c['digital_mode']==='daily'?$product($d['price'],$d['quantity'],$d['campaigns']):$product($d['price'],$d['quantity'],$c['digital_mode']==='cpm'?.001:1.)));}return $zero;}
        if($c['type']==='items'){if(!$c['items'])return $pending;
            if(($c['items_distribution']??'delivery')!=='delivery'){$total=0.;foreach($c['items']as$r){if($r['quantity']===0.)continue;$amount=$r['description']===''?null:$product($r['quantity'],$r['price']);$total=$total===null||$amount===null?null:round($total+$amount,2);}if($total===0.)return $zero;$selected=$c['items_months']??[];if(!$selected)return $pending;$weights=array_fill(1,12,0.);foreach($selected as$m)$weights[$m]=$c['items_distribution']==='equal'?1/count($selected):($c['items_weights'][$m]??null);if(in_array(null,$weights,true)||abs(array_sum($weights)-($c['items_distribution']==='equal'?1:100))>.000001){foreach($selected as$m)$zero[$m]=null;return $zero;}if($c['items_distribution']==='weights')$weights=array_map(static fn($v)=>$v/100,$weights);if($total===null){foreach($selected as$m)$zero[$m]=null;return $zero;}return array_map(static fn($v)=>(float)$v,BillingSeasonalityService::allocate($total,$weights));}
            foreach($c['items']as$r){if($r['quantity']===0.)continue;if($r['month']===null)return $pending;$amount=$r['description']===''?null:$product($r['quantity'],$r['price']);$zero[$r['month']]=$zero[$r['month']]===null||$amount===null?null:round($zero[$r['month']]+$amount,2);}return $zero;}
        $amount=$c['reserve_mode']==='fixed'?$c['reserve_amount']:$product($base,$c['reserve_pct']===null?null:$c['reserve_pct']/100);$selected=$c['reserve_months'];if(!$selected)return $pending;$count=count($selected);$cents=$amount===null?null:(int)round($amount*100);foreach($selected as$i=>$m)$zero[$m]=$cents===null?null:(float)(($i===$count-1?$cents-intdiv($cents,$count)*($count-1):intdiv($cents,$count))/100);return $zero;
    }
    /** Resuelve primero gastos y después la reserva; ninguna reserva integra su propia base. */
    public static function resolve(array $p):array
    {
        $base=0.;$complete=true;foreach($p['rows']as&$r){if(isset($r['calculator'])&&$r['calculator']['type']==='reserve')continue;if(isset($r['calculator']))$r['months']=self::months($r['calculator']);foreach($r['months']as$m=>$v){$fx=$p['monthly_fx'][$m]??$p['annual_fx'];$cop=$v===null?null:($r['currency']==='COP'?$v:($v===0.?0.:($fx===null?null:round($v*$fx,2))));if($cop===null)$complete=false;else$base+=$cop;}}unset($r);
        foreach($p['rows']as&$r)if(isset($r['calculator'])&&$r['calculator']['type']==='reserve'){$r['months']=self::months($r['calculator'],$complete?round($base,2):null);$r['reserve_base_cop']=$complete?round($base,2):null;}unset($r);return $p;
    }
}
