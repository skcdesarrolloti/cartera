<?php
declare(strict_types=1);
namespace App\Services;

/** Presupuestos en moneda original; el P&G siempre recibe COP. */
final class CurrencyExpenseBudgetService
{
    public const ACCOUNTS=['51357005','51951505'];
    public static function supports(string $code):bool{return in_array($code,self::ACCOUNTS,true);}
    public static function defaults():array{return ['annual_fx'=>null,'monthly_fx'=>array_fill(1,12,null),'fx_notes'=>'','rows'=>[]];}
    public static function validate(array $raw,bool $draft=false):array
    {
        $text=static function($v,int $max):string{if(!is_string($v)||mb_strlen($v)>$max)throw new \InvalidArgumentException('Texto de presupuesto en moneda inválido.');return trim($v);};
        $number=static function($v,float $max,bool $positive=false):?float{if($v===null||$v==='')return null;if(!is_scalar($v)||!is_numeric($v)||!is_finite((float)$v)||(float)$v<($positive?.01:0)||(float)$v>$max)throw new \InvalidArgumentException($positive?'Dólar proyectado inválido: usa COP por 1 USD, mayor que cero.':'Importe mensual inválido.');return round((float)$v,2);};
        $p=self::defaults();$p['annual_fx']=$number($raw['annual_fx']??null,1e6,true);$p['fx_notes']=$text($raw['fx_notes']??'',2000);
        foreach(['monthly_fx','rows']as$k)if(isset($raw[$k])&&!is_array($raw[$k]))throw new \InvalidArgumentException('Estructura de moneda inválida.');
        foreach(array_keys($raw['monthly_fx']??[])as$m)if(!ctype_digit((string)$m)||(int)$m<1||(int)$m>12)throw new \InvalidArgumentException('Mes de dólar proyectado inválido.');
        for($m=1;$m<=12;$m++)$p['monthly_fx'][$m]=$number($raw['monthly_fx'][$m]??null,1e6,true);
        foreach(['advertising_categories','advertising_hidden_categories']as$categoryField)if(isset($raw[$categoryField])){
            if(!is_array($raw[$categoryField])||count($raw[$categoryField])>50)throw new \InvalidArgumentException('Máximo 50 categorías por lista de publicidad.');
            $p[$categoryField]=[];$categoryKeys=[];
            foreach($raw[$categoryField]as$category){$category=$text($category,160);if($category==='')throw new \InvalidArgumentException('Escribe el nombre de la categoría de publicidad.');$key=mb_strtolower($category);if(!isset($categoryKeys[$key])){$p[$categoryField][]=$category;$categoryKeys[$key]=true;}}
        }
        $reserves=0;$rows=$raw['rows']??[];if(count($rows)>100)throw new \InvalidArgumentException('Máximo 100 conceptos por cuenta.');$ids=[];
        foreach($rows as$r){if(!is_array($r))throw new \InvalidArgumentException('Concepto inválido.');$id=$text($r['id']??'',64);if(!preg_match('/^[a-zA-Z0-9_-]{1,64}$/D',$id)||isset($ids[$id]))throw new \InvalidArgumentException('Identificador de concepto vacío o repetido.');$ids[$id]=true;
            $currency=$r['currency']??'COP';if(!in_array($currency,['COP','USD'],true))throw new \InvalidArgumentException('Selecciona COP o USD.');$name=$text($r['name']??'',200);if(!$draft&&$name==='')throw new \InvalidArgumentException('Completa el nombre de cada concepto.');
            $a=['id'=>$id,'name'=>$name,'category'=>$text($r['category']??'',160),'currency'=>$currency,'observations'=>$text($r['observations']??'',8000),'months'=>[]];if(!is_array($r['months']??[]))throw new \InvalidArgumentException('Meses del concepto inválidos.');
            foreach(array_keys($r['months']??[])as$m)if(!ctype_digit((string)$m)||(int)$m<1||(int)$m>12)throw new \InvalidArgumentException('Mes inválido.');
            if(isset($r['technology'])){if(!is_array($r['technology'])||isset($r['calculator']))throw new \InvalidArgumentException('Usa una sola fórmula por concepto.');$a['technology']=TechnologyExpenseCalculator::validate($r['technology']);}
            if(isset($r['calculator'])){if(!is_array($r['calculator']))throw new \InvalidArgumentException('Calculador de publicidad inválido.');$a['calculator']=AdvertisingExpenseCalculator::validate($r['calculator']);if($a['calculator']['type']==='reserve'){if($currency!=='COP')throw new \InvalidArgumentException('La reserva se calcula en COP sobre los gastos convertidos.');if(++$reserves>1)throw new \InvalidArgumentException('Consolida la reserva en un solo concepto para evitar duplicarla.');}}
            for($m=1;$m<=12;$m++)$a['months'][$m]=(isset($a['calculator'])||isset($a['technology']))?null:$number($r['months'][$m]??null,1e10);$p['rows'][]=$a;
        }foreach($p['rows']as&$row)if(isset($row['technology']))$row['months']=TechnologyExpenseCalculator::months($row['technology']);unset($row);return AdvertisingExpenseCalculator::resolve($p);
    }
    /** La última versión compartida es la única referencia editable del año y área. */
    public static function sharedReference(array $analyses):?array
    {
        $found=null;foreach(self::ACCOUNTS as$code){$s=$analyses[$code]??null;if(!$s||!isset($s['plan']['currency_shared_fx'],$s['plan']['currency_expense']))continue;if($found===null||(int)$s['id']>$found['version'])$found=['version'=>(int)$s['id'],'annual_fx'=>$s['plan']['currency_expense']['annual_fx'],'fx_notes'=>$s['plan']['currency_expense']['fx_notes']];}return $found;
    }
    /** Migra solo en la propuesta visible. El historial anterior se conserva íntegro. */
    public static function fromLegacy(array $plan,array $incomeBases=[]):array
    {
        if(isset($plan['currency_expense']))return $plan['currency_expense'];$p=self::defaults();$c=BudgetAccountAnalysisService::calculate($plan,$incomeBases);
        foreach($c['lines']as$i=>$r)$p['rows'][]=['id'=>'legacy-'.($i+1),'name'=>$r['name']??('Concepto '.($i+1)),'category'=>mb_substr($r['description']??'',0,160),'currency'=>'COP','months'=>$r['months_values'],'observations'=>trim(($r['description']??'').' '.($r['observations']??''))];return $p;
    }
    public static function calculate(array $p,bool $excluded=false):array
    {
        $p=self::validate($p,true);
        $sum=static fn($v)=>in_array(null,$v,true)?null:round(array_sum($v),2);$months=$known=$usd=$usdKnown=$sourceCop=$sourceUsd=array_fill(1,12,0.);$fx=[];$lines=[];
        for($m=1;$m<=12;$m++)$fx[$m]=$p['monthly_fx'][$m]??$p['annual_fx'];
        if(!$excluded)foreach($p['rows']as$r){$cop=$dollars=[];
            for($m=1;$m<=12;$m++){$v=$r['months'][$m];$rate=$fx[$m];$cop[$m]=$v===null?null:($r['currency']==='COP'?$v:($v===0.?0.:($rate===null?null:round($v*$rate,2))));$dollars[$m]=$v===null?null:($r['currency']==='USD'?$v:($v===0.?0.:($rate===null?null:round($v/$rate,2))));
                if($cop[$m]!==null&&$cop[$m]>1e13)throw new \InvalidArgumentException('Revisa importes y dólar proyectado: el resultado excede el límite.');
                $months[$m]=$months[$m]===null||$cop[$m]===null?null:round($months[$m]+$cop[$m],2);$known[$m]=round($known[$m]+($cop[$m]??0.),2);$usd[$m]=$usd[$m]===null||$dollars[$m]===null?null:round($usd[$m]+$dollars[$m],2);$usdKnown[$m]=round($usdKnown[$m]+($dollars[$m]??0.),2);
                $key=$r['currency']==='COP'?'sourceCop':'sourceUsd';${$key}[$m]=${$key}[$m]===null||$v===null?null:round(${$key}[$m]+$v,2);
            }$lines[]=$r+['months_values'=>$cop,'usd_values'=>$dollars,'annual'=>$sum($cop),'annual_usd'=>$sum($dollars),'annual_original'=>$sum($r['months'])];
        }
        if(!$p['rows']&&!$excluded)$months=$usd=array_fill(1,12,null);
        if(array_sum($known)>1e14)throw new \InvalidArgumentException('Revisa el total anual del presupuesto.');
        return ['lines'=>$lines,'months'=>$months,'known_months'=>$known,'annual'=>$sum($months),'known_annual'=>round(array_sum($known),2),'usd_months'=>$usd,'usd_annual'=>$sum($usd),'usd_known_months'=>$usdKnown,'fx'=>$fx,'source_cop'=>$sourceCop,'source_usd'=>$sourceUsd];
    }
}
