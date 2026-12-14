<?php
declare(strict_types=1);
namespace App\Services;

/** Servicios, usuarios y consumos; no convierte equipos capitalizables en gasto. */
final class TechnologyExpenseCalculator
{
    public const ACCOUNT='51357005';
    public static function defaults():array{return ['enabled'=>true,'scope'=>'company','beneficiary'=>'','provider'=>'','description'=>'','unit'=>'unidad / paquete','mode'=>'periodic','price'=>null,'quantity'=>null,'frequency'=>'selected','start'=>null,'end'=>12,'payment_months'=>[],'monthly_quantities'=>array_fill(1,12,null),'increase_pct'=>0.,'increase_from'=>1,'source_row'=>null];}
    public static function validate(array $raw):array
    {
        $p=self::defaults();foreach(['beneficiary'=>200,'provider'=>200,'description'=>2000,'unit'=>100]as$k=>$max){$v=$raw[$k]??$p[$k];if(!is_string($v)||mb_strlen($v)>$max)throw new \InvalidArgumentException('Descripción de tecnología inválida.');$p[$k]=trim($v);}
        $num=static function($v,float $max,bool $integer=false):?float{if($v===null||$v==='')return null;if(!is_scalar($v)||!is_numeric($v)||!is_finite((float)$v)||(float)$v<0||(float)$v>$max||($integer&&floor((float)$v)!==(float)$v))throw new \InvalidArgumentException('Revisa cantidades, tarifas y aumentos de tecnología.');return round((float)$v,2);};
        $p['enabled']=($raw['enabled']??true)===true;foreach(['scope'=>['company','outside','review'],'mode'=>['periodic','usage'],'frequency'=>['monthly','quarterly','annual','selected']]as$k=>$choices){$p[$k]=$raw[$k]??$p[$k];if(!in_array($p[$k],$choices,true))throw new \InvalidArgumentException('Modalidad o destino de tecnología inválido.');}
        foreach(['price'=>1e10,'quantity'=>1e6,'increase_pct'=>300]as$k=>$max)$p[$k]=$num(array_key_exists($k,$raw)?$raw[$k]:$p[$k],$max);
        foreach(['start','end','increase_from']as$k){$v=$num(array_key_exists($k,$raw)?$raw[$k]:$p[$k],12,true);if($v!==null&&$v<1)throw new \InvalidArgumentException('Selecciona un mes válido.');$p[$k]=$v===null?null:(int)$v;}
        if($p['frequency']!=='annual'&&$p['start']!==null&&$p['end']!==null&&$p['start']>$p['end'])throw new \InvalidArgumentException('El último mes no puede ser anterior al primero.');
        $months=$raw['payment_months']??[];if(!is_array($months)||count($months)>12)throw new \InvalidArgumentException('Calendario de tecnología inválido.');$selected=[];foreach($months as$m){if(!is_int($m)||$m<1||$m>12)throw new \InvalidArgumentException('Mes de tecnología inválido.');$selected[$m]=$m;}sort($selected);$p['payment_months']=array_values($selected);
        $q=$raw['monthly_quantities']??[];if(!is_array($q))throw new \InvalidArgumentException('Consumos mensuales inválidos.');for($m=1;$m<=12;$m++)$p['monthly_quantities'][$m]=$num($q[$m]??null,1e6);
        $source=$raw['source_row']??null;if($source!==null&&(!is_int($source)||$source<2||$source>2000))throw new \InvalidArgumentException('Referencia de fila inválida.');$p['source_row']=$source;return $p;
    }
    public static function months(array $c,bool $increase=true):array
    {
        $out=array_fill(1,12,0.);$pending=array_fill(1,12,null);if(!$c['enabled']||$c['scope']==='outside')return $out;if($c['scope']==='review')return $pending;
        if($c['mode']==='usage')$selected=range(1,12);
        elseif($c['frequency']==='selected'){$selected=$c['payment_months'];if(!$selected)return $pending;}
        else{if($c['start']===null||($c['frequency']!=='annual'&&$c['end']===null))return $pending;$selected=[];$step=['monthly'=>1,'quarterly'=>3,'annual'=>12][$c['frequency']];for($m=$c['start'];$m<=($c['frequency']==='annual'?$c['start']:$c['end']);$m+=$step)$selected[]=$m;}
        foreach($selected as$m){$q=$c['mode']==='usage'?$c['monthly_quantities'][$m]:$c['quantity'];if($q===0.){$out[$m]=0.;continue;}$pct=$increase?$c['increase_pct']:0.;if($q===null||$c['price']===null||($increase&&($pct===null||($pct>0&&$c['increase_from']===null)))){$out[$m]=null;continue;}$v=$q*$c['price']*(1+($increase&&$m>=($c['increase_from']??13)?$pct/100:0));if(!is_finite($v)||$v>1e13)throw new \InvalidArgumentException('Revisa la magnitud del costo de tecnología.');$out[$m]=round($v,2);}return $out;
    }
}
