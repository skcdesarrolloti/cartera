<?php
declare(strict_types=1);
namespace App\Services;

final class MercantileBudgetService
{
    public const ACCOUNT='51401005';
    public const SOURCE='https://www.cccartagena.org.co/recursos/docs/pdfs/file-2026010634TablaTarifasRegistroMercantilyESAL2026.pdf';
    public const TABLE='Decreto 045/2024 · tabla Cartagena 2026';
    public const BANDS=[[0,6500,'2','0.7'],[6500,25000,'47.5','0.35'],[25000,65000,'112.25','0.1'],[65000,650000,'152.25','0.045'],[650000,2000000,'415.5','0.025'],[2000000,null,'753','0.0125']];
    public const ESTABLISHMENTS=[[6500,4,8],[25000,10,20],[65000,16,32],[650000,22,44],[2000000,28,56],[10000000,34,68],[null,40,80]];
    public static function defaults(int $year,array $balance=[]):array{return ['year'=>$year,'uvb'=>$year===2026?12110:null,'minimum'=>$year===2026?1750905:null,'parameter_status'=>$year===2026?'verified':'estimated','parameter_reference'=>$year===2026?self::SOURCE:'Pendiente de verificar parámetros y tabla de la vigencia '.$year,'balance'=>$balance,'accounting_confirmed'=>false,'payment_month'=>3,'allocation'=>'payment','forms'=>0,'certificates'=>0,'registration_certificates'=>0,'establishments'=>[['name'=>'SuCasa Inmobiliaria','registration'=>'','jurisdiction'=>'pending']]];}
    public static function validate(array $raw):array
    {
        $out=[];
        foreach(['year'=>[2000,2199],'uvb'=>[1,1000000],'minimum'=>[1,100000000],'payment_month'=>[1,12],'forms'=>[0,100],'certificates'=>[0,100],'registration_certificates'=>[0,100]]as$key=>[$min,$max]){
            $v=$raw[$key]??null;if($v===null||$v===''){if(!in_array($key,['uvb','minimum'],true))throw new \InvalidArgumentException('Completa '.$key);$out[$key]=null;continue;}
            if(!is_scalar($v)||!is_numeric($v)||!is_finite((float)$v)||(float)$v<$min||(float)$v>$max||floor((float)$v)!=(float)$v)throw new \InvalidArgumentException('Parámetro mercantil inválido: '.$key);$out[$key]=(int)$v;
        }
        foreach(['parameter_status'=>['verified','estimated'],'allocation'=>['payment','monthly']]as$key=>$allowed){if(!in_array($raw[$key]??null,$allowed,true))throw new \InvalidArgumentException('Selección mercantil inválida.');$out[$key]=$raw[$key];}
        $ref=$raw['parameter_reference']??'';if(!is_string($ref)||mb_strlen($ref)>2000)throw new \InvalidArgumentException('Referencia de tarifas inválida.');$out['parameter_reference']=trim($ref);
        $out['accounting_confirmed']=($raw['accounting_confirmed']??false)===true;
        $balance=$raw['balance']??[];if(!is_array($balance))throw new \InvalidArgumentException('Balance inválido.');
        // This immutable snapshot is supplied/checked by the controller, never an asset adjustment.
        $out['balance']=$balance;
        if($out['parameter_status']==='verified'&&($out['parameter_reference']===''||$out['uvb']===null||$out['minimum']===null))throw new \InvalidArgumentException('Para marcar parámetros verificados, completa UVB, SMMLV y su fuente de la vigencia.');
        if($out['accounting_confirmed']&&(($balance['month']??0)!==12||($balance['difference']??null)===null||abs((float)$balance['difference'])>.01))throw new \InvalidArgumentException('No se puede confirmar cierre aprobado sin diciembre conciliado. Conserva la estimación y revisa Contabilidad.');
        $list=$raw['establishments']??[];if(!is_array($list)||count($list)>50)throw new \InvalidArgumentException('Máximo 50 establecimientos.');$out['establishments']=[];$seen=[];
        foreach($list as$e){if(!is_array($e))throw new \InvalidArgumentException('Establecimiento inválido.');$r=[];foreach(['name'=>200,'registration'=>80]as$k=>$max){if(!is_string($e[$k]??null)||mb_strlen($e[$k])>$max)throw new \InvalidArgumentException('Dato registral inválido.');$r[$k]=trim($e[$k]);}if($r['name']==='')throw new \InvalidArgumentException('Identifica el establecimiento.');if(!in_array($e['jurisdiction']??null,['pending','same','different'],true))throw new \InvalidArgumentException('Jurisdicción inválida.');$r['jurisdiction']=$e['jurisdiction'];$key=mb_strtolower($r['registration']!==''?$r['registration']:$r['name']);if(isset($seen[$key]))throw new \InvalidArgumentException('Establecimiento duplicado.');$seen[$key]=true;$out['establishments'][]=$r;}
        return $out;
    }
    private static function approximate(string $raw,int $uvb,int $minimum):float
    {
        $step=bccomp($raw,bcdiv(bcmul((string)$minimum,'3',20),'100',20),20)<=0?100:1000;
        return (float)bcmul(bcdiv(bcadd($raw,(string)($step/2),20),(string)$step,0),(string)$step,0);
    }
    public static function calculate(array $c):array
    {
        $months=array_fill(1,12,null);$lines=[];$known=0.;$complete=true;$details=[];
        $u=$c['uvb'];$minimum=$c['minimum'];$balance=$c['balance'];$assets=$balance['assets']??null;
        if($assets!==null&&(!is_numeric($assets)||!is_finite((float)$assets)||(float)$assets<0))throw new \InvalidArgumentException('Los activos deben ser un saldo neto válido, no un valor absoluto.');
        $ready=$u!==null&&$minimum!==null&&$assets!==null;
        if($ready&&!function_exists('bcmul'))throw new \RuntimeException('El cálculo mercantil requiere precisión decimal BCMath en el servidor.');
        $add=static function(string $name,?float $fee,array $extra=[])use(&$lines,&$known,&$complete){$lines[]=['name'=>$name,'annual'=>$fee]+$extra;if($fee===null)$complete=false;else$known=round($known+$fee,2);};
        $fee=null;
        if($ready){
            $a=number_format((float)$assets,2,'.','');$band=self::BANDS[count(self::BANDS)-1];foreach(self::BANDS as$b)if($b[1]===null||bccomp($a,bcmul((string)$b[1],(string)$u,20),20)<=0){$band=$b;break;}
            [$lower,$upper,$fixed,$variable]=$band;$lowerCop=bcmul((string)$lower,(string)$u,20);$excess=bcsub($a,$lowerCop,20);
            $raw=bcmul((string)$u,bcadd($fixed,bcdiv(bcmul($variable,$excess,20),'1000000',20),20),20);$cap=bcmul((string)$u,'1000',20);if(bccomp($raw,$cap,20)>0)$raw=$cap;
            $fee=self::approximate($raw,$u,$minimum);$details=['assets'=>$a,'lower_uvb'=>$lower,'upper_uvb'=>$upper,'lower_cop'=>$lowerCop,'fixed'=>$fixed,'variable'=>$variable,'excess'=>$excess,'raw'=>$raw,'cap'=>$cap,'fee'=>$fee];
        }
        $add('Renovación de la sociedad',$fee);
        foreach($c['establishments']as$e){$cost=null;$factor=null;if($ready&&$e['jurisdiction']!=='pending'){foreach(self::ESTABLISHMENTS as[$upper,$same,$different])if($upper===null||bccomp((string)$assets,bcmul((string)$upper,(string)$u,20),20)<=0){$factor=$e['jurisdiction']==='same'?$same:$different;break;}$cost=self::approximate(bcmul((string)$u,(string)$factor,20),$u,$minimum);}$add($e['name'],$cost,['factor_uvb'=>$factor,'jurisdiction'=>$e['jurisdiction']]);}
        foreach(['forms'=>['Formulario RUES','0.7'],'certificates'=>['Certificado de existencia','1'],'registration_certificates'=>['Certificado de matrícula','0.5']]as$key=>[$label,$factor]){$count=$c[$key];$unit=$count===0?0.:($ready?self::approximate(bcmul((string)$u,$factor,20),$u,$minimum):null);$add($label,$unit===null?null:$unit*$count,['quantity'=>$count,'unit'=>$unit]);}
        $annual=$complete?$known:null;$knownMonths=array_fill(1,12,0.);$count=$c['allocation']==='monthly'?12:1;$selected=$count===12?range(1,12):[$c['payment_month']];
        foreach($selected as$i=>$m){$cents=(int)round($known*100);$knownMonths[$m]=($i===$count-1?$cents-intdiv($cents,$count)*($count-1):intdiv($cents,$count))/100;}
        if($complete)$months=$knownMonths;
        $provisional=$c['parameter_status']!=='verified'||!$c['accounting_confirmed']||($balance['month']??0)!==12||abs((float)($balance['difference']??1))>.01;
        return ['lines'=>$lines,'months'=>$months,'known_months'=>$knownMonths,'annual'=>$annual,'known_annual'=>$known,'mercantile_details'=>$details,'provisional'=>$provisional,'cash_month'=>$c['payment_month'],'cash_total'=>$annual];
    }
}
