<?php
declare(strict_types=1);
namespace App\Services;

/** Renglones del formulario RETEICA aportado. Importes aproximados al millar (art. 265). */
final class CartagenaIcaFormService
{
    public const INPUTS=['industrial_base'=>'Base retención industrial','commercial_base'=>'Base retención comercial','services_base'=>'Base retención servicios','industrial_tax'=>'Retención industrial practicada','commercial_tax'=>'Retención comercial practicada','services_tax'=>'Retención servicios practicada','withheld'=>'Retenciones que le practicaron a la empresa','paid_correction'=>'Pago de la declaración que se corrige','penalty'=>'Sanción soportada','interest'=>'Intereses de mora soportados','prior_credit'=>'Saldo a favor anterior a imputar'];
    public const LABELS=[8=>'Base retención industrial',9=>'Base retención comercial',10=>'Base retención servicios',11=>'Base autorretención',12=>'Total base gravable',13=>'Retención industrial',14=>'Retención comercial',15=>'Retención por servicios',16=>'Autorretención ICA + bomberil',17=>'Total retención / autorretención',18=>'Valor que le retuvieron en el período',19=>'Valor pagado en declaración por corregir',20=>'Saldo a favor del período',21=>'Retención / autorretención a cargo',22=>'Valor sanción',23=>'Interés de mora',24=>'Saldo a favor del período anterior',25=>'Total a pagar'];
    public static function defaults():array{return array_fill_keys(array_keys(self::INPUTS),0.)+['correction'=>false,'due_date'=>'','notes'=>''];}
    public static function validate(array $raw):array
    {
        $out=self::defaults();foreach(self::INPUTS as$key=>$label){$v=$raw[$key]??0;if(!is_numeric($v)||!is_finite((float)$v)||(float)$v<0||(float)$v>1e13)throw new \InvalidArgumentException($label.': importe inválido.');$out[$key]=round((float)$v,2);}
        if(!is_bool($raw['correction']??false))throw new \InvalidArgumentException('Tipo de declaración inválido.');$out['correction']=$raw['correction']??false;
        foreach(['industrial','commercial','services']as$type)if($out[$type.'_tax']>0&&$out[$type.'_base']<=0)throw new \InvalidArgumentException('Una retención practicada a terceros requiere su base soportada.');
        if(!$out['correction']&&$out['paid_correction']>0)throw new \InvalidArgumentException('Un pago de declaración anterior exige marcar declaración de corrección.');
        foreach(['notes'=>4000,'due_date'=>10]as$key=>$max){$v=$raw[$key]??'';if(!is_string($v)||mb_strlen($v)>$max)throw new \InvalidArgumentException('Observaciones o fecha inválidas.');$out[$key]=trim($v);}
        if($out['due_date']!==''){ $date=\DateTimeImmutable::createFromFormat('!Y-m-d',$out['due_date']);if(!$date||$date->format('Y-m-d')!==$out['due_date'])throw new \InvalidArgumentException('Fecha de vencimiento inválida.'); }
        if((array_sum(array_intersect_key($out,self::INPUTS))>0||$out['due_date']!=='')&&mb_strlen($out['notes'])<8)throw new \InvalidArgumentException('Sustenta los importes adicionales del bimestre en observaciones.');
        return $out;
    }
    public static function liquidate(?float $base,?float $selfTax,array $period):array
    {
        $r=static fn($v)=>$v===null?null:round($v/1000,0,PHP_ROUND_HALF_UP)*1000;
        $sum=static fn($a)=>in_array(null,$a,true)?null:array_sum($a);
        $v=[8=>$r($period['industrial_base']),9=>$r($period['commercial_base']),10=>$r($period['services_base']),11=>$r($base),13=>$r($period['industrial_tax']),14=>$r($period['commercial_tax']),15=>$r($period['services_tax']),16=>$r($selfTax),18=>$r($period['withheld']),19=>$r($period['paid_correction']),22=>$r($period['penalty']),23=>$r($period['interest']),24=>$r($period['prior_credit'])];
        $v[12]=$sum([$v[8],$v[9],$v[10],$v[11]]);$v[17]=$sum([$v[13],$v[14],$v[15],$v[16]]);
        $net=$v[17]===null?null:$v[17]-$v[18]-$v[19];$v[20]=$net===null?null:max(0.,-$net);$v[21]=$net===null?null:max(0.,$net);
        $pay=$v[21]===null?null:$v[21]+$v[22]+$v[23]-$v[24];$v[25]=$pay===null?null:max(0.,$pay);ksort($v);
        return ['rows'=>$v,'base_exact'=>$base,'self_tax_exact'=>$selfTax,'rounding_difference'=>$selfTax===null?null:round($v[16]-$selfTax,2),'unused_prior_credit'=>$pay===null?null:max(0.,-$pay),'due_date'=>$period['due_date'],'notes'=>$period['notes']];
    }
}
