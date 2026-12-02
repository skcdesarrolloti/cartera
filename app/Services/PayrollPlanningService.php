<?php
declare(strict_types=1);
namespace App\Services;

/** Budget scenarios only. No payroll postings, financial actuals or account reclassification. */
final class PayrollPlanningService
{
    public const RATES = [
        'salud_empleado'=>'Salud trabajador', 'pension_empleado'=>'Pensión trabajador',
        'salud_empresa'=>'Salud empresa', 'pension_empresa'=>'Pensión empresa',
        'arl'=>'Riesgos laborales', 'caja'=>'Caja de compensación', 'sena'=>'SENA', 'icbf'=>'ICBF',
        'prima'=>'Provisión prima', 'cesantias'=>'Provisión cesantías',
        'intereses_cesantias'=>'Provisión mensual intereses de cesantías', 'vacaciones'=>'Provisión vacaciones',
    ];
    public const MONTH_INPUTS = [
        'dias'=>'Días (base 30)', 'presupuesto'=>'Presupuesto del consultor',
        'salarial'=>'Otros salariales / retroactivos', 'no_salarial'=>'Otros no salariales',
        'anticipo'=>'Descuento anticipos / préstamos', 'deduccion'=>'Otras deducciones / retención',
        'ibc'=>'Base aportes (IBC)', 'base_prestaciones'=>'Base prima y cesantías',
        'base_vacaciones'=>'Base vacaciones', 'honorario'=>'Honorario del mes',
    ];
    public static function emptyPlan(): array
    {
        return ['schema'=>2,'parameters'=>['rates'=>array_fill_keys(array_keys(self::RATES),null),'source'=>'','confirmed'=>false], 'people'=>[], 'budget'=>['accounts'=>[],'confirmed'=>false]];
    }
    private static function text(mixed $value,int $max,string $label): string
    {
        if(!is_scalar($value)&&$value!==null)throw new \InvalidArgumentException($label.' inválido.');
        $s=trim((string)$value);if(mb_strlen($s)>$max)throw new \InvalidArgumentException($label.' demasiado largo.');return $s;
    }
    private static function number(mixed $v,float $max,string $label,bool $nullable=true): ?float
    {
        if($v===null||$v===''){if($nullable)return null;throw new \InvalidArgumentException('Falta '.$label.'.');}
        if(!is_scalar($v)||!is_numeric($v)||!is_finite((float)$v)||(float)$v<0||(float)$v>$max)throw new \InvalidArgumentException($label.' debe estar entre 0 y '.$max.'.');
        return (float)$v;
    }
    public static function validate(array $raw): array
    {
        if(!isset($raw['parameters'],$raw['people'])||!is_array($raw['parameters'])||!is_array($raw['people'])||count($raw['people'])>300)throw new \InvalidArgumentException('Estructura de funcionarios inválida.');
        $out=self::emptyPlan();$p=$raw['parameters'];if(isset($p['rates'])&&!is_array($p['rates']))throw new \InvalidArgumentException('Tasas inválidas.');
        foreach(PayrollBudgetService::COMPONENTS as$k=>$def){$code=self::text($raw['budget']['accounts'][$k]??'',20,'Cuenta destino');if($code!==''&&!ctype_digit($code))throw new \InvalidArgumentException('Cuenta destino inválida.');$out['budget']['accounts'][$k]=$code;}
        $out['budget']['confirmed']=($raw['budget']['confirmed']??false)===true;
        $out['parameters']['source']=self::text($p['source']??'',2000,'Soporte de parámetros');
        $out['parameters']['confirmed']=($p['confirmed']??false)===true;
        foreach(self::RATES as$k=>$label)$out['parameters']['rates'][$k]=self::number($p['rates'][$k]??null,100,$label);
        if($out['parameters']['confirmed']&&($out['parameters']['source']===''||in_array(null,$out['parameters']['rates'],true)))throw new \InvalidArgumentException('Para confirmar parámetros, completa las tasas y el soporte. Un 0 debe ser explícito.');
        $ids=[];
        foreach($raw['people']as$r){
            if(!is_array($r))throw new \InvalidArgumentException('Funcionario inválido.');
            foreach(['allocation','overrides','months']as$section)if(isset($r[$section])&&!is_array($r[$section]))throw new \InvalidArgumentException('Datos inválidos del funcionario: '.$section.'.');
            $id=self::text($r['id']??'',64,'Código interno');if(!preg_match('/^[A-Za-z0-9_-]{1,64}$/D',$id)||isset($ids[$id]))throw new \InvalidArgumentException('Código de funcionario vacío o duplicado.');$ids[$id]=true;
            $name=self::text($r['name']??'',160,'Nombre');$role=self::text($r['role']??'',160,'Cargo');if($name===''||$role==='')throw new \InvalidArgumentException('Cada funcionario necesita nombre y cargo.');
            $type=$r['type']??'';if(!in_array($type,['laboral','servicios'],true))throw new \InvalidArgumentException('Tipo de vinculación inválido.');
            $first=self::number($r['first']??1,12,'Mes inicial',false);$last=self::number($r['last']??12,12,'Mes final',false);
            if($first<1||$last<$first||floor($first)!==$first||floor($last)!==$last)throw new \InvalidArgumentException('Revisa los meses de vinculación.');
            $mode=$r['commission_mode']??'ninguna';if(!in_array($mode,['ninguna','presupuesto'],true))throw new \InvalidArgumentException('Modalidad de comisión inválida.');
            $a=['id'=>$id,'name'=>$name,'role'=>$role,'type'=>$type,'first'=>(int)$first,'last'=>(int)$last,
                'salary'=>self::number($r['salary']??null,1e10,'Salario / honorario'), 'transport'=>self::number($r['transport']??0,1e9,'Auxilio mensual',false),
                'commission_mode'=>$mode,'commission_rate'=>self::number($r['commission_rate']??0,100,'Porcentaje comisión',false),
                'commission_basis'=>self::text($r['commission_basis']??'',500,'Definición presupuesto consultor'),
                'notes'=>self::text($r['notes']??'',2000,'Observaciones'),'allocation'=>[],'overrides'=>[],'months'=>[]];
            $sum=0;$filled=0;foreach(['servicio','administracion','comercial']as$k){$v=self::number($r['allocation'][$k]??null,100,'Distribución '.$k);$a['allocation'][$k]=$v;if($v!==null){$sum+=$v;$filled++;}}
            if($filled>0&&($filled!==3||abs($sum-100)>.0001))throw new \InvalidArgumentException('La distribución de '.$name.' debe sumar 100 % o quedar completamente pendiente.');
            foreach(self::RATES as$k=>$label)$a['overrides'][$k]=self::number($r['overrides'][$k]??null,100,$label.' individual');
            for($m=1;$m<=12;$m++){foreach(self::MONTH_INPUTS as$k=>$label){$default=$k==='dias'?30:(in_array($k,['salarial','no_salarial','anticipo','deduccion'],true)?0:null);$monthRow=$r['months'][$m]??[];if(!is_array($monthRow))throw new \InvalidArgumentException('Novedades mensuales inválidas.');$a['months'][$m][$k]=self::number(array_key_exists($k,$monthRow)?$monthRow[$k]:$default,$k==='dias'?30:1e12,$label);}}
            $out['people'][]=$a;
        }
        return $out;
    }
    public static function calculate(array $plan): array
    {
        $lines=[];$totals=[];
        for($m=1;$m<=12;$m++)$totals[$m]=['devengado'=>0.,'comisiones'=>0.,'neto'=>0.,'aportes'=>0.,'provisiones'=>0.,'costo'=>0.,'servicio'=>0.,'administracion'=>0.,'comercial'=>0.,'pending'=>0,'allocation_pending'=>0];
        foreach($plan['people']as$p){for($m=1;$m<=12;$m++){
            if($m<$p['first']||$m>$p['last'])continue;
            $i=$p['months'][$m];foreach($i as$k=>&$v)if($k!=='dias'&&$v!==null)$v=round((float)$v,2);unset($v);$issues=[];$days=$i['dias'];
            $line=['id'=>$p['id'],'name'=>$p['name'],'role'=>$p['role'],'type'=>$p['type'],'month'=>$m,'issues'=>[], 'allocation'=>null];
            if($days===null)$issues[]='Faltan días';
            if($days===0.){$line+=array_fill_keys(['basico','comision','salarial','auxilio','no_salarial','devengado','descuentos','neto','aportes','provisiones','costo'],0.);$line['components']=array_fill_keys(array_keys(PayrollBudgetService::COMPONENTS),0.);$line['allocation']=array_fill_keys(['servicio','administracion','comercial'],0.);$lines[]=$line;continue;}
            if($p['type']==='servicios'){
                $fee=$i['honorario']??($p['salary']===null||$days===null?null:round($p['salary']*$days/30,2));
                if($fee===null)$issues[]='Falta honorario';
                $ded=$i['deduccion'];if($ded===null)$issues[]='Falta retención / deducción';
                $line+=['basico'=>$fee,'comision'=>0.,'salarial'=>0.,'auxilio'=>0.,'no_salarial'=>0.,'devengado'=>$fee,'descuentos'=>$ded,'neto'=>$fee===null||$ded===null?null:round($fee-$ded,2),'aportes'=>0.,'provisiones'=>0.,'costo'=>$fee];
                $line['components']=array_fill_keys(array_keys(PayrollBudgetService::COMPONENTS),0.);$line['components']['honorarios']=$fee;
            }else{
                foreach(['salarial','no_salarial','anticipo','deduccion']as$k)if($i[$k]===null)$issues[]='Falta novedad: '.self::MONTH_INPUTS[$k];
                $basic=$p['salary']===null||$days===null?null:round($p['salary']*$days/30,2);if($basic===null)$issues[]='Falta salario';
                // Legacy commission inputs remain in stored snapshots but are never calculated here.
                // New-business commissions and their incremental payroll burden belong to that helper.
                $commission=0.;
                $salarial=$basic===null||$commission===null||$i['salarial']===null?null:$basic+$commission+$i['salarial'];
                $transport=$days===null?null:round($p['transport']*$days/30,2);
                $gross=$salarial===null||$transport===null||$i['no_salarial']===null?null:round($salarial+$transport+$i['no_salarial'],2);
                $ibc=$i['ibc']??$salarial;$benefit=$i['base_prestaciones']??($salarial===null||$transport===null?null:$salarial+$transport);$vac=$i['base_vacaciones']??$salarial;
                $rates=[];foreach(self::RATES as$k=>$label){$rates[$k]=$p['overrides'][$k]??$plan['parameters']['rates'][$k];if($rates[$k]===null)$issues[]='Falta tasa: '.$label;}
                $ded=null;if($ibc!==null&&$rates['salud_empleado']!==null&&$rates['pension_empleado']!==null&&$i['anticipo']!==null&&$i['deduccion']!==null)$ded=round($ibc*($rates['salud_empleado']+$rates['pension_empleado'])/100+$i['anticipo']+$i['deduccion'],2);
                $components=['basico'=>$basic,'salarial'=>$i['salarial'],'transporte'=>$transport,'no_salarial'=>$i['no_salarial'],'honorarios'=>0.];
                foreach(['salud_empresa','pension_empresa','arl','caja','sena','icbf']as$k)$components[$k]=$ibc===null||$rates[$k]===null?null:round($ibc*$rates[$k]/100,2);
                foreach(['prima','cesantias','intereses_cesantias','vacaciones']as$k){$b=$k==='vacaciones'?$vac:$benefit;$components[$k]=$b===null||$rates[$k]===null?null:round($b*$rates[$k]/100,2);}
                $sum=static function(array $keys)use($components):?float{$vs=array_intersect_key($components,array_flip($keys));return in_array(null,$vs,true)?null:round(array_sum($vs),2);};
                $employer=$sum(['salud_empresa','pension_empresa','arl','caja','sena','icbf']);$provisions=$sum(['prima','cesantias','intereses_cesantias','vacaciones']);
                $line['components']=$components;
                $line+=['basico'=>$basic,'comision'=>$commission,'salarial'=>$i['salarial'],'auxilio'=>$transport,'no_salarial'=>$i['no_salarial'],'ibc'=>$ibc,'base_prestaciones'=>$benefit,'base_vacaciones'=>$vac,'devengado'=>$gross,'descuentos'=>$ded,'neto'=>$gross===null||$ded===null?null:round($gross-$ded,2),'aportes'=>$employer,'provisiones'=>$provisions,'costo'=>$gross===null||$employer===null||$provisions===null?null:round($gross+$employer+$provisions,2)];
                if(!$plan['parameters']['confirmed'])$issues[]='Parámetros pendientes de validar';
            }
            if($line['neto']!==null&&$line['neto']<0)$issues[]='Deducciones superiores al devengado';
            if(!in_array(null,$p['allocation'],true)&&$line['costo']!==null){$a=$p['allocation'];$line['allocation']=['servicio'=>round($line['costo']*$a['servicio']/100,2),'administracion'=>round($line['costo']*$a['administracion']/100,2),'comercial'=>0.];$line['allocation']['comercial']=round($line['costo']-$line['allocation']['servicio']-$line['allocation']['administracion'],2);}else$totals[$m]['allocation_pending']++;
            $line['issues']=array_values(array_unique($issues));if($issues)$totals[$m]['pending']++;
            foreach(['devengado','comision','neto','aportes','provisiones','costo']as$k){$dest=$k==='comision'?'comisiones':$k;if($line[$k]===null)$totals[$m][$dest]=null;elseif($totals[$m][$dest]!==null)$totals[$m][$dest]+=$line[$k];}
            foreach(['servicio','administracion','comercial']as$k){if($line['allocation']===null)$totals[$m][$k]=null;elseif($totals[$m][$k]!==null)$totals[$m][$k]+=$line['allocation'][$k];}
            $lines[]=$line;
        }}
        $annual=[];foreach(array_keys($totals[1])as$k){$vs=array_column($totals,$k);$annual[$k]=in_array(null,$vs,true)?null:array_sum($vs);}
        return ['lines'=>$lines,'months'=>$totals,'annual'=>$annual];
    }
}
