<?php
declare(strict_types=1);
namespace App\Services;

/** Regulatory bases and commercial inputs, kept separately from the posting destination. */
final class PermitChargeCalculator
{
    public const CURATOR_SOURCE='https://www.supernotariado.gov.co/superintendencia-delegada-para-curadores-urbanos/';
    public const TAX_SOURCE='https://www.cartagena.gov.co/sites/default/files/2024-03/DECRETO%200810%20DE%2009%20DE%20JUNIO%20DE%202023%20-%20ESTATUTO%20TRIBUTARIO.pdf';
    public const RAA_SOURCE='https://ana.org.co/tarifas-a-n-a/';
    public const RAA_FEES=['renewal'=>1046260,'registration'=>1241450,'reactivation'=>246000,'third_certificate'=>21000,'inactive_certificate'=>123000,'active_certificate'=>0];
    private static function money(float $v):string{return '$ '.number_format($v,2,',','.');}
    public static function defaults(string $key):array
    {
        return match($key){
            'curator'=>['model'=>'curator','uvt'=>52374,'reference_year'=>2026,'projection_pct'=>0,'m'=>.9,'vat_pct'=>19,'nonrecoverable_vat_pct'=>null,'predominant'=>0,'segments'=>[['use'=>'housing','stratum'=>null,'area'=>null]]],
            'license_tax'=>['model'=>'delineation','work_budget'=>null,'minimum_budget'=>null,'final_cost'=>null,'advance_paid'=>null,'minimum_checked'=>false,'land_excluded'=>false,'charge'=>'total','advance_rate'=>1.3,'final_rate'=>1.5],
            'culture'=>['model'=>'culture','base_mode'=>'pending','base'=>null,'rate'=>1,'included'=>false],
            'raa'=>['model'=>'raa','era'=>'pending','service'=>'renewal','quantity'=>null,'projection_pct'=>0,'other_fee'=>null,'reference_year'=>2026],
            'press'=>['model'=>'press','quantity'=>null,'unit_price'=>null,'editions'=>null,'vat_pct'=>null,'nonrecoverable_vat_pct'=>null],
            default=>['model'=>'manual'],
        };
    }
    public static function validate(mixed $raw):array
    {
        if(!is_array($raw)||!in_array($raw['model']??null,['manual','curator','delineation','culture','raa','press'],true))throw new \InvalidArgumentException('Modelo de base inválido.');
        $model=$raw['model'];$default=self::defaults(match($model){'delineation'=>'license_tax',default=>$model});$out=['model'=>$model];
        foreach($default as$key=>$fallback){if($key==='model'||$key==='segments')continue;$v=$raw[$key]??$fallback;
            if(is_bool($fallback)){$out[$key]=$v===true;continue;}
            if(is_string($fallback)){$allowed=match($key){'charge'=>['total','advance','balance'],'base_mode'=>['pending','curator_net','curator_gross','manual'],'era'=>['pending','ana','other'],'service'=>array_keys(self::RAA_FEES),default=>[]};if(!is_string($v)||!in_array($v,$allowed,true))throw new \InvalidArgumentException('Opción de base inválida: '.$key);$out[$key]=$v;continue;}
            if($v===null||$v===''){$out[$key]=null;continue;}
            $min=$key==='projection_pct'?-100:0;$max=in_array($key,['vat_pct','nonrecoverable_vat_pct','rate','advance_rate','final_rate'],true)?100:($key==='projection_pct'?300:1e12);
            if(!is_scalar($v)||!is_numeric($v)||!is_finite((float)$v)||(float)$v<$min||(float)$v>$max)throw new \InvalidArgumentException('Base inválida: '.$key);$out[$key]=(float)$v;
        }
        if($model==='curator'){
            if($out['uvt']!==null&&$out['uvt']<=0)throw new \InvalidArgumentException('La UVT debe ser positiva.');
            if($out['m']!==null&&($out['m']<=0||$out['m']>2))throw new \InvalidArgumentException('Factor municipal inválido.');
            $out['segments']=[];$segments=$raw['segments']??[];if(!is_array($segments)||!$segments||count($segments)>20)throw new \InvalidArgumentException('Agrega entre 1 y 20 usos de una misma unidad estructural.');
            foreach($segments as$s){if(!is_array($s)||!in_array($s['use']??null,['housing','commercial','industrial','institutional'],true))throw new \InvalidArgumentException('Uso del área inválido.');$r=['use'=>$s['use']];foreach(['area'=>[0.01,1e7],'stratum'=>[1,6]]as$k=>[$min,$max]){$v=$s[$k]??null;if($v===null||$v===''){$r[$k]=null;continue;}if(!is_scalar($v)||!is_numeric($v)||!is_finite((float)$v)||(float)$v<$min||(float)$v>$max||($k==='stratum'&&floor((float)$v)!=(float)$v))throw new \InvalidArgumentException('Área o estrato inválido.');$r[$k]=(float)$v;}$out['segments'][]=$r;}
            if($out['predominant']===null||floor($out['predominant'])!==$out['predominant']||!isset($out['segments'][(int)$out['predominant']]))throw new \InvalidArgumentException('Selecciona el uso predominante.');
        }
        if($model==='raa'&&$out['quantity']!==null&&floor($out['quantity'])!==$out['quantity'])throw new \InvalidArgumentException('El número de titulares o servicios debe ser entero.');
        if($model==='raa'&&$out['era']==='ana'&&$out['reference_year']!==2026.)throw new \InvalidArgumentException('La tabla A.N.A. incorporada es de 2026. Usa el incremento para proyectar o documenta otra tarifa.');
        return $out;
    }
    public static function calculate(array $cfg,array $rows=[]):array
    {
        $c=self::validate($cfg);$steps=[];$net=$gross=$amount=null;$source='';$pending=[];
        $need=static function(array $keys)use($c,&$pending):bool{$ok=true;foreach($keys as$k)if(($c[$k]??null)===null){$pending[]=$k;$ok=false;}return $ok;};
        switch($c['model']){
            case 'curator':
                $source=self::CURATOR_SOURCE;$steps[]='Construcción nueva ordinaria, una unidad estructural. Cf = 10,01 UVT; Cv = 20,02 UVT; E = Cf × i predominante × m + Σ(Cv × i de cada uso × j de cada área × m).';
                $factors=[];foreach($c['segments']as$i=>$s){$q=$s['area'];$factor=null;if($s['use']==='housing'&&$s['stratum']!==null)$factor=[1=>.5,2=>.5,3=>1,4=>1.5,5=>2,6=>2.5][(int)$s['stratum']];elseif($s['use']!=='housing'&&$q!==null)$factor=$q<=300?2.9:($q<=1000?3.2:4.);
                    $j=$q===null?null:($q<=100?.45:($q<=11000?3.8/(.12+800/$q):2.2/(.018+800/$q)));$factors[]=['area'=>$q,'i'=>$factor,'j'=>$j];if($q===null||$factor===null)$pending[]='Área / estrato del uso '.($i+1);
                    $steps[]='Uso '.($i+1).': Q='.($q??'pendiente').' m²; i='.($factor??'pendiente').'; j='.($j===null?'pendiente':round($j,8)).'.';}
                if($need(['uvt','projection_pct','m','vat_pct','nonrecoverable_vat_pct'])&&!$pending){$uvt=$c['uvt']*(1+$c['projection_pct']/100);$cf=10.01*$uvt*$factors[(int)$c['predominant']]['i']*$c['m'];$cv=0.;foreach($factors as$f)$cv+=20.02*$uvt*$f['i']*$f['j']*$c['m'];$net=round($cf+$cv,2);$vat=round($net*$c['vat_pct']/100,2);$gross=round($net+$vat,2);$amount=round($net+$vat*$c['nonrecoverable_vat_pct']/100,2);$steps[]='UVT proyectada '.self::money($uvt).'; cargo fijo '.self::money(round($cf,2)).'; cargo variable '.self::money(round($cv,2)).'; expensas netas '.self::money($net).'; IVA '.self::money($vat).'; pago bruto '.self::money($gross).'; costo con IVA no recuperable '.self::money($amount).'.';}
                $steps[]='j: hasta 100 m² = 0,45; hasta 11.000 m² = 3,8/(0,12+800/Q); por encima = 2,2/(0,018+800/Q). m de Cartagena = 0,90. La frontera 11.000 se incluye en el tramo inferior y se contrasta con curaduría.';
                break;
            case 'delineation':
                $source=self::TAX_SOURCE;$steps[]='Cartagena, arts. 84–87: base sin terreno; anticipo 1,3 % del presupuesto, respetando mínimo oficial; impuesto final 1,5 % del costo final. Saldo = impuesto final − anticipo pagado, sin volver a sumar el anticipo.';
                if(!$c['land_excluded'])$pending[]='Confirmar exclusión de terreno';if(!$c['minimum_checked'])$pending[]='Revisar mínimo oficial por m², destino y estrato';
                if($need(['work_budget','minimum_budget','advance_rate','final_rate'])&&!$pending){$base=max($c['work_budget'],$c['minimum_budget']);$advance=round($base*$c['advance_rate']/100,2);$final=round(($c['final_cost']??$base)*$c['final_rate']/100,2);$balance=$c['advance_paid']===null?null:round($final-$c['advance_paid'],2);$amount=match($c['charge']){'advance'=>$advance,'total'=>$final,'balance'=>$balance};if($amount!==null)$amount=max(0.,$amount);$net=$gross=$amount;$steps[]='Base anticipo: mayor entre presupuesto '.self::money($c['work_budget']).' y mínimo '.self::money($c['minimum_budget']).' = '.self::money($base).'; anticipo '.self::money($advance).'; impuesto final estimado '.self::money($final).'; saldo '.($balance===null?'pendiente de anticipo pagado':self::money($balance)).'.';if($balance!==null&&$balance<0)$steps[]='Saldo a favor estimado '.abs($balance).'; no es gasto negativo ni se registra como devolución.';if($c['final_cost']===null)$steps[]='Costo final no disponible: usa base presupuestada como ESTIMACIÓN del cierre.';}
                break;
            case 'culture':
                $source=self::TAX_SOURCE;$steps[]='Cartagena, arts. 208(f), 209 y 210(f): solicitudes de licencia / nomenclatura; base valor de expensas o trámite según liquidación; tarifa de referencia 1 %. Confirma inclusión/exclusión de IVA en el soporte.';
                if($c['included']){$amount=$net=$gross=0.;$steps[]='Ya incluido en otro concepto según confirmación: no se vuelve a sumar.';break;}
                $base=$c['base'];if(in_array($c['base_mode'],['curator_net','curator_gross'],true)){$base=null;foreach($rows as$r)if(($r['permit']['key']??'')==='curator'&&($r['permit']['calculator']['model']??'manual')==='curator'){$result=self::calculate($r['permit']['calculator']);$base=$result[$c['base_mode']==='curator_net'?'net':'gross'];break;}}
                if($c['base_mode']==='pending')$pending[]='Seleccionar base de estampilla';elseif($base===null)$pending[]='Base de expensas pendiente';if($need(['rate'])&&!$pending){$amount=$net=$gross=round($base*$c['rate']/100,2);$steps[]='Base '.self::money($base).' × '.$c['rate'].' / 100 = '.self::money($amount).'.';}
                break;
            case 'raa':
                $source=self::RAA_SOURCE;$steps[]='Tarifa comercial / de autorregulación de la ERA del avaluador; no es un porcentaje de ingresos. A.N.A. publica mantenimiento anual 2026 de $1.046.260 e inscripción de $1.241.450, vigentes desde febrero de 2026.';
                $unit=$c['era']==='ana'?self::RAA_FEES[$c['service']]:($c['era']==='other'?$c['other_fee']:null);if($unit===null)$pending[]='Confirmar ERA y tarifa';if($need(['quantity','projection_pct'])&&!$pending){$amount=$net=$gross=round($c['quantity']*$unit*(1+$c['projection_pct']/100),2);$steps[]=$c['quantity'].' titulares × '.self::money($unit).' × (1 + '.$c['projection_pct'].'/100) = '.self::money($amount).'. Referencia '.$c['reference_year'].'; tarifa de otra vigencia requiere verificación.';}
                break;
            case 'press':
                $steps[]='No existe aquí una tarifa legal universal del periódico. La base debe proceder de su cotización: unidades de aviso (aviso, palabras o cm-columna) × tarifa por unidad × ediciones. El trámite determina si exige publicación, no el precio comercial.';
                if($need(['quantity','unit_price','editions','vat_pct','nonrecoverable_vat_pct'])){$net=round($c['quantity']*$c['unit_price']*$c['editions'],2);$vat=round($net*$c['vat_pct']/100,2);$gross=round($net+$vat,2);$amount=round($net+$vat*$c['nonrecoverable_vat_pct']/100,2);$steps[]=$c['quantity'].' unidades × '.self::money($c['unit_price']).' × '.$c['editions'].' ediciones = '.self::money($net).' netos; pago con IVA '.self::money($gross).'; costo presupuestado '.self::money($amount).'.';}
                break;
        }
        return ['amount'=>$amount,'net'=>$net,'gross'=>$gross,'steps'=>$steps,'source'=>$source,'pending'=>$pending];
    }
}
