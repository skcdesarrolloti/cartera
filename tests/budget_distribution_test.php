<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require dirname(__DIR__).'/app/autoload.php';
use App\Services\{BudgetAccountAnalysisService as Analysis,BudgetAccountMatrixService as Matrix};
$checks=0;$cases=0;
$check=static function(bool $ok,string $why)use(&$checks){if(!$ok)throw new RuntimeException($why);$checks++;};
$near=static function($actual,$expected,string $why)use($check){$check($actual!==null&&abs($actual-$expected)<.001,$why.' ('.var_export($actual,true).' frente a '.$expected.')');};
$schedules=['doce_meses'=>range(1,12),'cuatro_meses'=>[3,6,9,12],'dos_meses'=>[6,12],'un_mes'=>[12],'irregular'=>[2,5,11]];
$frequencies=['monthly','quarterly','semiannual','annual','other'];
$methods=[
 'monthly'=>[['prior_amount'=>1000,'increase_pct'=>10,'adjust_from'=>7,'participation_pct'=>50],static fn($m)=>$m<7?500.:550.],
 'annual'=>[['prior_amount'=>383000,'increase_pct'=>1,'participation_pct'=>75],290122.5],
 'quantity_monthly'=>[['quantity'=>3,'unit_price'=>100.11,'increase_pct'=>10,'adjust_from'=>7,'participation_pct'=>50],static fn($m)=>$m<7?150.17:165.18],
 'quantity_annual'=>[['quantity'=>3,'unit_price'=>100.11,'increase_pct'=>10,'participation_pct'=>50],165.18],
 'percentage_monthly'=>[['base_amount'=>2000,'rate_pct'=>2.5,'increase_pct'=>10,'adjust_from'=>7,'participation_pct'=>50],static fn($m)=>$m<7?25.:27.5],
 'percentage_annual'=>[['base_amount'=>1000000,'rate_pct'=>1.7,'increase_pct'=>10,'participation_pct'=>50],9350.],
 'depreciation'=>[['asset_cost'=>1200,'accumulated_depreciation'=>200,'residual_value'=>100,'remaining_months'=>3,'asset_start_month'=>9,'participation_pct'=>50],static fn($m)=>in_array($m,[9,10,11],true)?150.:0.],
];
$make=static function(string $method,array $fields,array $months,string $frequency):array{
    $plan=Analysis::defaults();$plan['foundation']='Validacion integral de distribucion por meses y periodicidad';$plan['observations']='Observaciones que deben conservarse';
    $plan['rows']=[['name'=>'Concepto de validacion','description'=>'Referencia independiente y meses explicitos','observations'=>'Observacion individual','method'=>$method,'months'=>$months,'payment_frequency'=>$frequency]+$fields];
    return Analysis::validate($plan,false);
};
foreach($methods as$method=>[$fields,$expected])foreach($schedules as$schedule=>$months){
    $baseline=null;
    foreach($frequencies as$frequency){
        $plan=$make($method,$fields,$months,$frequency);$r=Analysis::calculate($plan);$cases++;
        $check($plan['rows'][0]['payment_frequency']===$frequency,'Se conserva periodicidad '.$frequency);
        $check($baseline===null||$baseline===$r['months'],'Periodicidad informativa no cambia distribucion '.$method.'/'.$schedule);$baseline=$r['months'];
        $total=is_callable($expected)?array_sum(array_map($expected,$months)):$expected;$near($r['annual'],$total,'Total independiente '.$method.'/'.$schedule.'/'.$frequency);
        $near(array_sum($r['months']),$total,'Suma de doce meses reconcilia total');
        $near($r['known_annual'],$r['annual'],'Importe conocido coincide cuando todo esta definido');
        foreach(range(1,12)as$m){
            $check($r['months'][$m]>=0,'Sin cuotas negativas');
            if(!in_array($m,$months,true))$near($r['months'][$m],0,'No presupuesta fuera de meses elegidos');
            elseif(is_callable($expected))$near($r['months'][$m],$expected($m),'Cuota mensual conocida o vida util');
        }
        if(!is_callable($expected)){
            $cents=array_map(static fn($m)=>(int)round($r['months'][$m]*100),$months);
            $check(max($cents)-min($cents)<=count($months)-1,'Resto de centavos solo ajusta ultima cuota');
        }
    }
}
// Caso real confirmado: base anual y cuota trimestral frente a causacion mensual.
foreach($frequencies as$f){
    $a=Analysis::calculate($make('annual',['prior_amount'=>300000000,'increase_pct'=>1],range(1,12),$f));$near($a['annual'],303000000,'Referencia 300 millones mas 1 %');$near($a['months'][1],25250000,'Doce meses dan 25.250.000 cada uno');
    $b=Analysis::calculate($make('annual',['prior_amount'=>300000000,'increase_pct'=>1],[3,6,9,12],$f));$near($b['months'][3],75750000,'Cuatro meses dan 75.750.000 cada uno');$near($b['annual'],$a['annual'],'Distribuir total anual en cuatro meses conserva total');
}
// Bases vinculadas: mensual necesita los meses seleccionados; anual necesita todo el anio.
$income=['41301003'=>array_combine(range(1,12),array_map(static fn($m)=>$m*1000.,range(1,12)))];
foreach($frequencies as$f)foreach(['percentage_monthly','percentage_annual']as$method){
    $raw=Analysis::defaults();$raw['foundation']='Base vinculada para verificar ausencia y distribucion';$raw['rows']=[['name'=>'Vinculado','description'=>'Base de ingresos guardados','method'=>$method,'base_source'=>'income_budget','base_account'=>'41301003','rate_pct'=>1.7,'increase_pct'=>10,'participation_pct'=>50,'months'=>[3,6,9,12],'payment_frequency'=>$f]];
    $p=Analysis::validate($raw,false,false,'51150505',['41301003'=>[]]);$r=Analysis::calculate($p,$income);$near($r['annual'],$method==='percentage_monthly'?280.5:729.3,'Porcentaje vinculado correcto');
    $missing=$income;$missing['41301003'][1]=null;$r=Analysis::calculate($p,$missing);
    $check($method==='percentage_annual'?$r['annual']===null:$r['annual']!==null,'Ausencia fuera de meses seleccionados afecta solo la base anual');
    $missing=$income;$missing['41301003'][6]=null;$check(Analysis::calculate($p,$missing)['annual']===null,'Ausencia seleccionada no se convierte en cero');
    $zero=['41301003'=>array_fill(1,12,0.)];$near(Analysis::calculate($p,$zero)['annual'],0,'Base vinculada cero definido es cero');
}
// Todas las cuentas del catalogo comparten la misma distribucion en la matriz, sin datos reales.
$codes=require __DIR__.'/fixtures/budget_catalog_codes.php';$catalog=[];foreach($codes as$code)$catalog[$code]=['name'=>'Cuenta de validacion '.$code];
foreach($frequencies as$f){
    $plans=[];foreach($codes as$code)$plans[$code]=['id'=>1,'plan'=>$make('annual',['prior_amount'=>300000000,'increase_pct'=>1],[3,6,9,12],$f)];
    $matrix=(new Matrix())->build($catalog,[],[],2027,$plans);$seen=0;
    foreach($matrix['groups']as$group)foreach($group['rows']as$row)if(!$row['parent']){
        $seen++;$near($row['total']['value'],303000000,'Resumen anual de '.$row['code'].'/'.$f);
        foreach(range(1,12)as$m)$near($row['months'][$m]['value'],in_array($m,[3,6,9,12],true)?75750000:0,'Resumen mensual de '.$row['code']);
    }
    $check($seen===110,'Las 110 cuentas se validan sin omisiones');
}
echo "OK: $cases combinaciones metodo/calendario/pago y 110 cuentas por las cinco periodicidades; $checks verificaciones.\n";
