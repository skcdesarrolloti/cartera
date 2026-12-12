<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require dirname(__DIR__).'/app/autoload.php';
use App\Services\{MercantileBudgetService as Mercantile,PermitChargeCalculator as Charge,PermitBudgetService as Permit,BudgetAccountAnalysisService as Analysis,BudgetAccountMatrixService as Matrix};
set_error_handler(static function($s,$m,$f,$l){throw new ErrorException($m,0,$s,$f,$l);});
$n=0;$check=static function($ok,$m)use(&$n){if(!$ok)throw new RuntimeException($m);$n++;};$near=static fn($a,$b,$m)=>$check(abs($a-$b)<.011,$m);
$fail=static function($fn,$m)use($check){try{$fn();}catch(InvalidArgumentException){$check(true,$m);return;}$check(false,$m);};
$m=Mercantile::defaults(2026,['year'=>2025,'month'=>12,'assets'=>500000000,'liabilities'=>300000000,'equity'=>200000000,'difference'=>0,'id'=>'fixture','reference'=>'Ejemplo ficticio']);$m['establishments'][0]['jurisdiction']='same';$m['forms']=1;$m['certificates']=1;
$c=Mercantile::calculate(Mercantile::validate($m));$near($c['annual'],1812600,'Ejemplo oficial 2026 concilia sociedad, establecimiento y extras');$check($c['months'][3]==1812600.&&$c['cash_total']===1812600.,'Caja y gasto se informan sin sumar dos veces');
$m['allocation']='monthly';$c=Mercantile::calculate($m);$near(array_sum($c['months']),1812600,'Distribución doce meses concilia total');
$m['establishments'][0]['jurisdiction']='different';$c=Mercantile::calculate($m);$check($c['lines'][1]['annual']===388000.,'Otra jurisdicción usa factor distinto');
$m['balance']['assets']=10000000000;$m['establishments'][0]['jurisdiction']='same';$c=Mercantile::calculate($m);$check($c['lines'][1]['annual']===339000.,'Quinto tramo establecimiento es 28 UVB');
foreach([78715000=>6500,302750000=>25000,787150000=>65000,7871500000=>650000,24220000000=>2000000]as$a=>$upper){$m['balance']['assets']=$a;$c=Mercantile::calculate($m);$check($c['mercantile_details']['upper_uvb']===$upper,'Límite superior inclusivo '.$a);$m['balance']['assets']=$a+.01;$c=Mercantile::calculate($m);$check($c['mercantile_details']['lower_uvb']===$upper,'Un centavo cambia de rango '.$a);}
$m['balance']['assets']=1000000000000;$c=Mercantile::calculate($m);$check($c['lines'][0]['annual']===12110000.,'Tope sociedad 1000 UVB');$check($c['annual']>$c['lines'][0]['annual'],'Tope no elimina establecimientos ni extras');
$m['balance']['assets']=null;$check(Mercantile::calculate($m)['annual']===null,'Balance ausente no es cero');
$m=Mercantile::defaults(2027);$check($m['uvb']===null&&$m['minimum']===null,'No inventa parámetros oficiales de 2027');
$m['accounting_confirmed']=true;$fail(fn()=>Mercantile::validate($m),'No aprueba cierre ausente');
$m=Mercantile::defaults(2026,['month'=>12,'assets'=>500000000,'difference'=>78991.91]);$m['accounting_confirmed']=true;$fail(fn()=>Mercantile::validate($m),'No confirma balance descuadrado');
$m['accounting_confirmed']=false;$m['establishments'][]=$m['establishments'][0];$fail(fn()=>Mercantile::validate($m),'No duplica establecimiento');
$cfg=Charge::defaults('curator');$cfg['segments']=[['use'=>'housing','stratum'=>4,'area'=>100]];$cfg['nonrecoverable_vat_pct']=100;$c=Charge::calculate($cfg);
$expected=(10.01*52374*1.5*.9)+(20.02*52374*1.5*.45*.9);$near($c['net'],round($expected,2),'Cargo fijo también aplica i y m');$near($c['gross'],round(round($expected,2)*1.19,2),'IVA separado');$near($c['amount'],$c['gross'],'IVA no recuperable sí es costo');
$cfg['nonrecoverable_vat_pct']=0;$c=Charge::calculate($cfg);$near($c['amount'],$c['net'],'IVA recuperable no infla gasto');
$cfg['segments'][]=['use'=>'commercial','stratum'=>null,'area'=>50];$c=Charge::calculate($cfg);$expected+=20.02*52374*2.9*.45*.9;$near($c['net'],round($expected,2),'Usos mixtos: fijo único, variable por uso');
$cfg['segments'][0]['area']=null;$check(Charge::calculate($cfg)['amount']===null,'Área faltante mantiene pendiente');
$d=Charge::defaults('license_tax');$d['work_budget']=100000000;$d['minimum_budget']=120000000;$d['land_excluded']=true;$d['minimum_checked']=true;$d['advance_paid']=1560000;$c=Charge::calculate($d);$near($c['amount'],1800000,'Impuesto sobre mayor base y referencia de cierre');$d['charge']='advance';$near(Charge::calculate($d)['amount'],1560000,'Anticipo 1,3 %');$d['charge']='balance';$near(Charge::calculate($d)['amount'],240000,'Saldo descuenta anticipo');$d['minimum_checked']=false;$check(Charge::calculate($d)['amount']===null,'No ignora revisión de mínimo fiscal');
$r=Charge::defaults('raa');$r['era']='ana';$r['quantity']=2;$r['projection_pct']=7;$near(Charge::calculate($r)['amount'],2238996.4,'RAA cantidad por tarifa de ERA y proyección');$r['quantity']=1.5;$fail(fn()=>Charge::calculate($r),'Titulares enteros');
$rows=Permit::templates();$rows[1]['permit']['calculator']=Charge::defaults('curator');$rows[1]['permit']['calculator']['segments']=[['use'=>'housing','stratum'=>3,'area'=>100]];$rows[1]['permit']['calculator']['nonrecoverable_vat_pct']=0;
$s=Charge::defaults('culture');$s['base_mode']='curator_net';$c=Charge::calculate($s,$rows);$cur=Charge::calculate($rows[1]['permit']['calculator']);$near($c['amount'],round($cur['net']*.01,2),'Pro Cultura usa base de expensas calculada');$s['included']=true;$check(Charge::calculate($s,$rows)['amount']===0.,'Cobro incluido no se repite');
$press=Charge::defaults('press');$press['quantity']=10;$press['unit_price']=5000;$press['editions']=2;$press['vat_pct']=0;$press['nonrecoverable_vat_pct']=0;$near(Charge::calculate($press)['amount'],100000,'Periódico calcula desde unidad cotizada y ediciones');
$row=$rows[1];$row['permit']['status']='estimated';$row['permit']['destination']='expense';$row['months']=[4,8,12];$row['prior_amount']=999999999; // submitted total must never override bases
$plan=Analysis::validate(['foundation'=>'Prueba de fórmula y fuentes, sin valores reales','observations'=>'Fuente identificada','rows'=>[$row]],false,false,Permit::ACCOUNT);$c=Analysis::calculate($plan);$near($c['annual'],$cur['amount'],'Servidor recalcula sin confiar en total enviado');$near(array_sum($c['months']),$cur['amount'],'Fórmula y distribución mensual concilian');
$check(count($c['lines'][0]['permit_calculation']['steps'])>2,'Devuelve pasos de cálculo para el analista');
$m=Mercantile::defaults(2026,['month'=>12,'assets'=>500000000,'difference'=>0]);$m['establishments'][0]['jurisdiction']='same';$plan=Analysis::validate(['foundation'=>'Renovación de ejemplo sin datos reales','mercantile_budget'=>$m],false,false,Mercantile::ACCOUNT);
$matrix=(new Matrix())->build(['5140'=>['name'=>'Gastos legales'],'51401005'=>['name'=>'Registro mercantil']],[],[],2026,[Mercantile::ACCOUNT=>['id'=>1,'plan'=>$plan]]);foreach($matrix['groups']['costos-gastos']['rows']as$row)if($row['code']===Mercantile::ACCOUNT)$near($row['total']['value'],1792000,'Matriz usa única fuente mercantil guardada');
echo "OK: $n comprobaciones de bases regulatorias y renovación mercantil.\n";
