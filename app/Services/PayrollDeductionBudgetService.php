<?php
declare(strict_types=1);
namespace App\Services;

final class PayrollDeductionBudgetService
{
    public const KEYS=['salud_trabajador'=>'Salud trabajador','pension_trabajador'=>'Pensión trabajador','solidaridad'=>'Solidaridad'];
    public static function candidates(array $snapshots,int $year,array $catalog,?array $uniform,?array $sales,?array $rental):array
    {
        $people=[];
        foreach($snapshots as $m=>$s){
            $calc=MonthlyPayrollService::calculate(MonthlyPayrollService::forBudget($s['plan'],$catalog,$year),$year,(int)$m,$catalog,$uniform,$sales,$rental);
            foreach($calc['lines'] as $l)if(sprintf('%04d-%02d',$year,$m)>='2027-04'&&$l['ibc']!==null&&($s['plan']['parameters']['minimum']??0)>0&&$l['ibc']>=4*$s['plan']['parameters']['minimum']){
                $p=array_column($s['plan']['people'],null,'id')[$l['id']];
                if(($p['pension_status']??'contributor')==='retired_old_age')continue;
                $people[$l['id']]=['id'=>$l['id'],'name'=>$l['name'],'regime'=>$p['solidarity_regime']??'pending'];
            }
        }
        return $people;
    }
    public static function prepare(array $snapshots,int $year,array $catalog,?array $uniform,?array $sales,?array $rental,array $accounts,array $regimes):array
    {
        foreach(self::KEYS as $k=>$label)if(!isset($catalog[$accounts[$k]??''])||!MonthlyPayrollService::accountAllowed((string)$accounts[$k],'descuento'))throw new \InvalidArgumentException('Selecciona cuenta de pasivo existente para '.$label.'.');
        $targets=[];
        foreach(range(1,12) as $m){
            if(!isset($snapshots[$m]))throw new \InvalidArgumentException('Falta nómina guardada del mes '.$m.'.');
            $p=MonthlyPayrollService::forBudget($snapshots[$m]['plan'],$catalog,$year);
            $before=MonthlyPayrollService::calculate($p,$year,$m,$catalog,$uniform,$sales,$rental);
            // Do not replace tax scenarios, rates or individual manual deductions silently.
            if($p['parameters']['health']['enabled']||(float)$p['parameters']['rates']['salud_trabajador']!==4.||(float)$p['parameters']['rates']['pension_trabajador']!==4.)throw new \InvalidArgumentException('Mes '.$m.': revisa la simulación o tasas de salud y pensión antes de aplicar el cuadro estándar.');
            foreach(self::KEYS as $k=>$label)$p['accounts'][$k]=(string)$accounts[$k];
            foreach($p['people'] as &$person)if(isset($regimes[$person['id']])){
                $regime=$regimes[$person['id']];
                if(!is_string($regime)||!array_key_exists($regime,PayrollSolidarityService::REGIMES)||$regime==='pending')throw new \InvalidArgumentException('Define escala o hipótesis de solidaridad para '.$person['name'].'.');
                $person['solidarity_regime']=$regime;
                $note='Descuentos 2027: '.PayrollSolidarityService::REGIMES[$regime].'. Escala dinámica por IBC mensual; no cambia comisiones ni gastos. Confirmar soporte pensional antes de liquidar.';
                if(!str_contains($person['notes'],$note))$person['notes']=trim($person['notes'].' '.$note);
            }unset($person);
            $source='Descuentos del trabajador: salud 4 % del IBC y pensión 4 % del IBC. Solidaridad según IBC y escala individual desde abril 2027; hipótesis identificadas. Son pasivos y disminuyen el neto, no gastos adicionales de la 5105. Fuentes: https://www2.minsalud.gov.co/Lists/FAQ/DispForm.aspx?ID=15 ; https://normativa.colpensiones.gov.co/colpens/compilacion/docs/ley_2381_2024.htm ; https://www.corteconstitucional.gov.co/relatoria/2026/C-264-26.htm';
            if(!str_contains($p['parameters']['source'],$source))$p['parameters']['source']=trim($p['parameters']['source'].' '.$source);
            $p=MonthlyPayrollService::validate($p,$catalog);
            $after=MonthlyPayrollService::calculate($p,$year,$m,$catalog,$uniform,$sales,$rental);
            foreach($before['components'] as $k=>$c)if($c['kind']==='gasto'&&$c['amount']!==$after['components'][$k]['amount'])throw new \LogicException('El ajuste alteraría gastos del mes '.$m.'. No se guardó.');
            foreach($after['lines'] as $l)if($l['net_fixed']===null)throw new \InvalidArgumentException('Mes '.$m.': falta completar descuento o régimen de '.$l['name'].'. No se guardó ningún mes.');
            $targets[$m]=['expected'=>(int)$snapshots[$m]['id'],'plan'=>$p];
        }
        return $targets;
    }
}
