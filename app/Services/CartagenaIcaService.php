<?php
declare(strict_types=1);
namespace App\Services;

/** Presupuesto del impuesto propio. Las retenciones son anticipos, no otro gasto. */
final class CartagenaIcaService
{
    public const ACCOUNT='51150505';
    public const ACTIVITIES=['302'=>['Intermediación inmobiliaria',7.],'307'=>['Servicios profesionales, consultoría y científicos',3.],'308'=>['Demás servicios',8.],'205'=>['Demás actividades comerciales',7.],'principal'=>['Rendimientos financieros · actividad principal inmobiliaria',7.]];
    public static function defaults(array $catalog):array
    {
        $accounts=[];foreach($catalog as$code=>$account){$code=(string)$code;if(!str_starts_with($code,'4'))continue;
            $activity=in_array($code,['41301003','41559501','41559502','41559503'],true)?'302':(in_array($code,['42100502','42100503'],true)?'principal':'');
            $accounts[$code]=['treatment'=>'taxable','activity'=>$activity,'share_pct'=>100.,'deductions'=>array_fill(1,12,0.),'notes'=>''];
        }
        return ['schema'=>1,'identity'=>['name'=>'','nit'=>'','address'=>'','phone'=>''],'avisos'=>true,'accounts'=>$accounts,'periods'=>array_fill(1,6,CartagenaIcaFormService::defaults())];
    }
    public static function validate(array $raw,array $catalog):array
    {
        $out=self::defaults([]);if(!is_bool($raw['avisos']??null))throw new \InvalidArgumentException('Define si aplica avisos y tableros.');$out['avisos']=$raw['avisos'];
        foreach($out['identity']as$key=>$_){$v=$raw['identity'][$key]??'';if(!is_string($v)||mb_strlen($v)>250)throw new \InvalidArgumentException('Identificación del contribuyente inválida.');$out['identity'][$key]=trim($v);}
        if(!is_array($raw['accounts']??null)||count($raw['accounts'])>300)throw new \InvalidArgumentException('Detalle tributario inválido.');
        $number=static function($v,float $min,float $max,string $label):float{if(!is_numeric($v)||!is_finite((float)$v)||(float)$v<$min||(float)$v>$max)throw new \InvalidArgumentException($label.' inválido.');return (float)$v;};
        foreach($raw['accounts'] as$code=>$row){$code=(string)$code;if(!str_starts_with($code,'4')||!isset($catalog[$code])||!is_array($row))throw new \InvalidArgumentException('Selecciona cuentas de ingresos propios de detalle.');
            $t=$row['treatment']??'';$activity=$row['activity']??'';if(!in_array($t,['taxable','excluded','pending'],true)||!is_string($activity)||($activity!==''&&!isset(self::ACTIVITIES[$activity])))throw new \InvalidArgumentException('Tratamiento o actividad inválida en '.$code.'.');
            $notes=$row['notes']??'';if(!is_string($notes)||mb_strlen($notes)>3000)throw new \InvalidArgumentException('Observaciones inválidas en '.$code.'.');
            $share=$number($row['share_pct']??100,0,100,'Porcentaje Cartagena');$deductions=[];
            for($m=1;$m<=12;$m++)$deductions[$m]=$number($row['deductions'][$m]??0,0,1e13,'Depuración mensual');
            if(($t==='excluded'||$share<100||array_sum($deductions)>0)&&mb_strlen(trim($notes))<8)throw new \InvalidArgumentException('Sustenta la exclusión, depuración o territorialidad de '.$code.' en observaciones.');
            $out['accounts'][$code]=['treatment'=>$t,'activity'=>$activity,'share_pct'=>$share,'deductions'=>$deductions,'notes'=>trim($notes)];
        }
        if(!$out['accounts'])throw new \InvalidArgumentException('No hay cuentas de ingresos para calcular ICA.');
        for($b=1;$b<=6;$b++)$out['periods'][$b]=CartagenaIcaFormService::validate($raw['periods'][$b]??[]);
        return $out;
    }
    public static function calculate(array $config,array $bases):array
    {
        $months=[];$known=[];$detail=[];$issues=[];$components=[];
        // Una cuenta nueva sin decisión guardada permanece pendiente: no se omite silenciosamente.
        $accounts=$config['accounts'];foreach($bases as$code=>$values)if($code!=='all'&&str_starts_with((string)$code,'4')&&!isset($accounts[$code])){$accounts[$code]=['treatment'=>'pending','activity'=>'','share_pct'=>100.,'deductions'=>array_fill(1,12,0.)];$issues[]='Cuenta nueva '.$code.': revisar tratamiento tributario.';}
        for($m=1;$m<=12;$m++){
            $baseKnown=0.;$ica=0.;$complete=true;$detail[$m]=[];
            foreach($accounts as$code=>$row){if($row['treatment']==='excluded')continue;$v=$bases[$code][$m]??null;$deduction=$row['deductions'][$m]??0.;$rate=self::ACTIVITIES[$row['activity']][1]??null;
                $valid=$row['treatment']==='taxable'&&$v!==null&&$v>=0&&$deduction<=$v&&($rate!==null||$v==0.);
                if(!$valid){$complete=false;$issues[]=$code.' · mes '.$m.': falta ingreso, actividad o depuración válida.';$detail[$m][$code]=['base'=>null,'ica'=>null];continue;}
                $base=round(($v-$deduction)*$row['share_pct']/100,2);$tax=$base*($rate??0.)/1000;$baseKnown+=$base;$ica+=$tax;$detail[$m][$code]=['base'=>$base,'rate_permille'=>$rate,'ica'=>round($tax,2)];
            }
            $ica=round($ica,2);$bom=round($ica*.07,2);$avisos=$config['avisos']?round($ica*.15,2):0.;$cost=round($ica+$bom+$avisos,2);
            $known[$m]=$cost;$months[$m]=$complete?$cost:null;$components[$m]=['base'=>$complete?round($baseKnown,2):null,'base_known'=>round($baseKnown,2),'ica'=>$complete?$ica:null,'bomberil'=>$complete?$bom:null,'avisos'=>$complete?$avisos:null,'auto'=>$complete?round($ica+$bom,2):null,'ica_known'=>$ica,'bomberil_known'=>$bom,'avisos_known'=>$avisos,'known'=>$cost];
        }
        $sum=static fn($a)=>in_array(null,$a,true)?null:round(array_sum($a),2);$periods=[];
        for($b=1;$b<=6;$b++){$a=$b*2-1;$z=$b*2;$periods[$b]=CartagenaIcaFormService::liquidate($sum([$components[$a]['base'],$components[$z]['base']]),$sum([$components[$a]['auto'],$components[$z]['auto']]),$config['periods'][$b]);}
        return ['lines'=>[],'months'=>$months,'known_months'=>$known,'annual'=>$sum($months),'known_annual'=>round(array_sum($known),2),'components'=>$components,'detail'=>$detail,'periods'=>$periods,'issues'=>array_values(array_unique($issues))];
    }
}
