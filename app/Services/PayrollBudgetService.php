<?php
declare(strict_types=1);
namespace App\Services;

/** Deterministic payroll contribution. Account ownership prevents repeated addition. */
final class PayrollBudgetService
{
    public const COMPONENTS = [
        'basico'=>['Salarios','51050605'], 'salarial'=>['Otros salariales / retroactivos',''],
        'transporte'=>['Auxilio de transporte','51052701'], 'no_salarial'=>['Otros no salariales',''],
        'salud_empresa'=>['Salud empresa','51056905'], 'pension_empresa'=>['Pensión empresa','51057005'],
        'arl'=>['Riesgos laborales','51056805'], 'caja'=>['Caja de compensación','51057205'],
        'sena'=>['SENA','51057805'], 'icbf'=>['ICBF','51057505'],
        'prima'=>['Prima de servicios','51053605'], 'cesantias'=>['Cesantías','51053005'],
        'intereses_cesantias'=>['Intereses de cesantías','51053305'], 'vacaciones'=>['Vacaciones','51053905'],
        'honorarios'=>['Honorarios de prestadores',''],
    ];
    public static function schedule(array $plan,array $calculation,array $catalog): array
    {
        $errors=[];$components=[];$accounts=[];
        if(!$plan['people'])$errors[]='Registra al menos un funcionario o prestador.';
        if(empty($plan['budget']['confirmed']))$errors[]='Confirma las cuentas destino y las bases sin comisiones.';
        if($calculation['annual']['pending'])$errors[]='Completa y valida los parámetros y las novedades pendientes del cálculo.';
        foreach(self::COMPONENTS as$k=>$definition){
            $months=array_fill(1,12,0.);foreach($calculation['lines']as$r){$v=$r['components'][$k]??null;$m=$r['month'];if($v===null)$months[$m]=null;elseif($months[$m]!==null)$months[$m]=round($months[$m]+$v,2);}
            $code=(string)($plan['budget']['accounts'][$k]??'');$nonzero=count(array_filter($months,static fn($v)=>$v===null||abs($v)>.0001))>0;
            $valid=$code!==''&&isset($catalog[$code])&&in_array(substr($code,0,1),['5','6','7'],true)&&!in_array($code,['51051805','51950505'],true);
            if($nonzero&&!$valid)$errors[]='Elige una cuenta de detalle de gasto para '.$definition[0].'. Las cuentas de comisión se reservan para Nuevos negocios.';
            if($code!==''&&!$valid)$errors[]='Cuenta destino no válida para '.$definition[0].': '.$code;
            $components[$k]=['name'=>$definition[0],'code'=>$code,'months'=>$months,'total'=>in_array(null,$months,true)?null:round(array_sum($months),2)];
            if(!$valid)continue;
            $accounts[$code]??=['name'=>$catalog[$code]['name'],'months'=>array_fill(1,12,['value'=>0.,'source'=>'mixto','certain'=>true]),'method'=>'Calculado por Funcionarios y nómina','assumption'=>'Nómina fija, sin comisiones de Nuevos negocios.'];
            foreach($months as$m=>$v){$cell=&$accounts[$code]['months'][$m];if($v===null||$cell['value']===null){$cell['value']=null;$cell['certain']=false;}else$cell['value']=round($cell['value']+$v,2);unset($cell);}
        }
        // Deletions and remaps must be explicit: previously owned accounts are cleared by merge().
        $total=0.;foreach($accounts as$row)foreach($row['months']as$cell){if($cell['value']===null){$total=null;break 2;}$total+=$cell['value'];}
        if($calculation['annual']['costo']!==null&&$total!==null&&abs($total-$calculation['annual']['costo'])>.02)$errors[]='El detalle por cuenta no coincide con el costo total. Revisa las cuentas destino.';
        return ['components'=>$components,'accounts'=>$accounts,'total'=>$total,'errors'=>array_values(array_unique($errors))];
    }
    public static function merge(array $existing,array $contribution,int $version): array
    {
        $out=$existing;
        foreach($existing as$c=>$r)if(($r['helper']['kind']??'')==='nomina'&&!isset($contribution[$c])){
            $out[$c]['months']=array_fill(1,12,['value'=>0.,'source'=>'mixto','certain'=>true]);unset($out[$c]['helper']);
            $out[$c]['method']='Nómina · cuenta liberada';$out[$c]['assumption']='La nueva versión no asigna costos a esta cuenta. Se conserva cero para evitar arrastrar la versión anterior.';
        }
        foreach($contribution as$c=>$r){if(isset($existing[$c]['helper'])&&($existing[$c]['helper']['kind']??'')!=='nomina')throw new \InvalidArgumentException('La cuenta '.$c.' pertenece a otra ayuda. Separa las cuentas antes de incorporar la nómina.');
            $out[$c]=array_replace($existing[$c]??[],$r);$out[$c]['helper']=['kind'=>'nomina','version'=>$version];
        }
        return $out;
    }
    /** Budget editors cannot silently overwrite/remove cells owned by a helper. */
    public static function preserveManaged(array $submitted,array $existing): array
    {
        foreach($submitted as&$r)unset($r['helper']);unset($r);
        foreach($existing as$c=>$old)if(isset($old['helper'])){
            if(!isset($submitted[$c]))throw new \InvalidArgumentException('Conserva la cuenta '.$c.' calculada por Nómina. Modifícala desde Aplicativos de ayuda.');
            for($m=1;$m<=12;$m++){
                $a=$old['months'][$m]??null;$b=$submitted[$c]['months'][$m]??null;
                if(($a['value']??null)!==null&&($b['value']??null)!==null){$equal=abs((float)$a['value']-(float)$b['value'])<.001;}else$equal=($a['value']??null)===($b['value']??null);
                if(!$equal||!$b||(bool)($a['certain']??false)!==(bool)($b['certain']??false))throw new \InvalidArgumentException('La cuenta '.$c.' se calcula en Funcionarios y nómina. Cambia sus variables allí y vuelve a incorporar el cálculo.');
            }
            $submitted[$c]['helper']=$old['helper'];$submitted[$c]['method']=$old['method'];$submitted[$c]['assumption']=$old['assumption'];
        }
        return $submitted;
    }
}
