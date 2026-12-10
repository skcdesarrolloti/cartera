<?php
declare(strict_types=1);
namespace App\Services;

/** Conciliación anual presupuestal. Los anticipos calculados no certifican pagos reales. */
final class CartagenaIcaAnnualService
{
    public const INPUTS=['exemption'=>'Exención sobre el impuesto con soporte','prior_advance'=>'Anticipo liquidado el año anterior','next_advance'=>'Anticipo del año siguiente con soporte normativo','penalty'=>'Sanción soportada','prior_credit'=>'Saldo a favor anterior disponible','discount'=>'Descuento por pronto pago soportado','interest'=>'Intereses de mora soportados','voluntary'=>'Pago voluntario decidido'];
    public const LABELS=[8=>'Ingresos ordinarios y extraordinarios en todo el país',9=>'Ingresos fuera de Cartagena',10=>'Ingresos brutos en Cartagena',11=>'Devoluciones, rebajas y descuentos',12=>'Exportaciones',13=>'Venta de activos fijos',14=>'Actividades excluidas, no sujetas y otros ingresos no gravados',15=>'Actividades exentas en Cartagena',16=>'Total ingresos gravables',17=>'Impuesto por actividades gravadas',19=>'Impuesto Ley 56 de 1981 (no proyectado)',20=>'Total ICA',21=>'Avisos y tableros · 15 % del ICA',22=>'Unidades adicionales sector financiero (no aplica a esta proyección)',23=>'Sobretasa bomberil · 7 % del ICA',24=>'Sobretasa de seguridad (no proyectada)',25=>'Total impuesto a cargo',26=>'Exención sobre el impuesto',27=>'Retenciones sufridas proyectadas',28=>'Autorretenciones proyectadas, netas de retenciones descontadas en bimestres',29=>'Anticipo liquidado el año anterior',30=>'Anticipo del año siguiente',31=>'Sanciones',32=>'Saldo a favor del período anterior disponible',33=>'Saldo a cargo de la conciliación',34=>'Saldo a favor de la conciliación',35=>'Valor a pagar',36=>'Descuento por pronto pago',37=>'Intereses de mora',38=>'Total a pagar en la conciliación',39=>'Pago voluntario',40=>'Total con pago voluntario',41=>'Total a pagar en bancos · proyección'];
    public static function defaults():array{return array_fill_keys(array_keys(self::INPUTS),0.)+['notes'=>''];}
    public static function validate(mixed $raw):array
    {
        if(!is_array($raw))throw new \InvalidArgumentException('Conciliación anual inválida.');
        $out=self::defaults();foreach(self::INPUTS as$key=>$label){$v=$raw[$key]??0;if(!is_numeric($v)||!is_finite((float)$v)||(float)$v<0||(float)$v>1e13)throw new \InvalidArgumentException($label.': importe inválido.');$out[$key]=round((float)$v,2);}
        $notes=$raw['notes']??'';if(!is_string($notes)||mb_strlen($notes)>4000)throw new \InvalidArgumentException('Observaciones anuales inválidas.');$out['notes']=trim($notes);
        if(array_sum(array_intersect_key($out,self::INPUTS))>0&&mb_strlen($out['notes'])<8)throw new \InvalidArgumentException('Sustenta los conceptos adicionales de la conciliación anual.');
        return $out;
    }
    public static function liquidate(array $config,array $bases,array $calculation):array
    {
        $r=static fn(float $value):float=>round($value/1000,0,PHP_ROUND_HALF_UP)*1000;
        $exact=array_fill_keys([8,9,11,12,13,14,15],0.);$activities=[];$complete=$calculation['annual']!==null;
        $accounts=CartagenaIcaService::accounts($config,$bases);
        foreach($accounts as$code=>$row)for($m=1;$m<=12;$m++){
            $value=$bases[$code][$m]??null;if($value===null||$value<0){$complete=false;continue;}
            $share=$row['share_pct']/100;$deduction=$row['deductions'][$m]??0.;if($deduction>$value){$complete=false;continue;}
            $exact[8]+=$value;$exact[9]+=$value*(1-$share);
            if($row['treatment']==='excluded'){$exact[14]+=$value*$share;continue;}
            $category=$row['deduction_type']??'non_taxable';$line=['returns'=>11,'exports'=>12,'fixed_assets'=>13,'non_taxable'=>14,'exempt'=>15][$category];
            $exact[$line]+=$deduction*$share;
            $activity=CartagenaIcaService::activity($config,$row);$rate=CartagenaIcaService::ACTIVITIES[$activity][1]??null;
            if($row['treatment']!=='taxable'||$rate===null){if($value>0)$complete=false;continue;}
            $activities[$activity]??=['name'=>CartagenaIcaService::ACTIVITIES[$activity][0],'rate_permille'=>$rate,'base'=>0.];
            $activities[$activity]['base']+=($value-$deduction)*$share;
        }
        $v=[];foreach($exact as$n=>$amount)$v[$n]=$r($amount);
        $v[10]=$v[8]-$v[9];$v[16]=$v[10]-$v[11]-$v[12]-$v[13]-$v[14]-$v[15];$v[17]=0.;
        foreach($activities as&$activity){$activity['tax']=$r($activity['base']*$activity['rate_permille']/1000);$activity['base_rounded']=$r($activity['base']);$v[17]+=$activity['tax'];}unset($activity);
        $v[19]=0.;$v[20]=$v[17];$v[21]=$config['avisos']?$r($v[20]*.15):0.;$v[22]=0.;$v[23]=$r($v[20]*.07);$v[24]=0.;$v[25]=$v[20]+$v[21]+$v[23];
        $v[27]=0.;$v[28]=0.;$gross=0.;
        for($b=1;$b<=6;$b++){
            $self=$calculation['periods'][$b]['rows'][16]??null;$withheld=$calculation['periods'][$b]['rows'][18]??0.;
            if($self===null){$complete=false;$self=$r($calculation['periods'][$b]['known_self_tax']??0.);}
            $gross+=$self;$v[27]+=$withheld;$v[28]+=max(0.,$self-$withheld);
        }
        $annual=$config['annual']??self::defaults();foreach(['exemption'=>26,'prior_advance'=>29,'next_advance'=>30,'penalty'=>31,'prior_credit'=>32,'discount'=>36,'interest'=>37,'voluntary'=>39]as$key=>$n)$v[$n]=$r($annual[$key]);
        $net=$v[25]-$v[26]-$v[27]-$v[28]-$v[29]+$v[30]+$v[31]-$v[32];$v[33]=max(0.,$net);$v[34]=max(0.,-$net);$v[35]=$v[33];$v[38]=max(0.,$v[35]-$v[36])+$v[37];$v[40]=$v[38]+$v[39];$v[41]=$v[40];ksort($v);
        return ['complete'=>$complete,'rows'=>$complete?$v:array_fill_keys(array_keys($v),null),'known_rows'=>$v,'activities'=>$activities,'gross_self_withholding'=>$gross,'known_accounting_expense'=>$calculation['known_annual'],'rounding_difference'=>round($v[25]-$calculation['known_annual'],2),'notes'=>$annual['notes'],'credits_are_projected'=>true];
    }
}
