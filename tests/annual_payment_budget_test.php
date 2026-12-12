<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require dirname(__DIR__).'/app/autoload.php';
use App\Services\{BudgetAccountAnalysisService as Analysis,BudgetAccountMatrixService as Matrix,BudgetAccountAcademy as Academy};
use App\Repositories\BudgetAccountAnalysisRepository;
$n=0;$check=static function($ok,$label)use(&$n){if(!$ok)throw new RuntimeException($label);$n++;};
$fail=static function($fn,$label)use($check){try{$fn();}catch(InvalidArgumentException){$check(true,$label);return;}$check(false,$label);};
$raw=['foundation'=>'Pólizas anuales según vigencia y soporte de referencia','observations'=>'Programación sintética de pagos, no dato de SKC','rows'=>[['name'=>'SOAT de ejemplo','description'=>'Pago anual completo con renovación en abril','observations'=>'Ejemplo sin tarifa oficial','method'=>'annual_payment','prior_amount'=>1000000,'increase_pct'=>7,'participation_pct'=>100,'payment_month'=>4,'months'=>range(1,12),'payment_frequency'=>'monthly']]];
$validate=static fn($p,$draft=false)=>Analysis::validate($p,false,$draft,'51302005');
$p=$validate($raw);$c=Analysis::calculate($p);$check($p['rows'][0]['months']===[4]&&$p['rows'][0]['payment_frequency']==='annual','Mes único normalizado desde selector, aunque se envíen doce meses');
$check($c['annual']===1070000.&&$c['months'][4]===1070000.,'Valor anual e incremento se cargan completos en abril');
foreach(range(1,12)as$m)if($m!==4)$check($c['months'][$m]===0.,'Otros once meses son cero '.$m);
foreach(range(1,12)as$m){$r=$raw;$r['rows'][0]['payment_month']=$m;$t=Analysis::calculate($validate($r));$check($t['months'][$m]===1070000.&&array_sum($t['months'])==1070000.,'Funciona para cada mes del año '.$m);}
foreach([null,0,13,2.5,'abril']as$m){$r=$raw;$r['rows'][0]['payment_month']=$m;$fail(fn()=>$validate($r),'Rechaza mes ausente o inválido');}
$missing=$raw;$missing['rows'][0]['payment_month']=null;$draft=$validate($missing,true);$check(Analysis::calculate($draft)['annual']===null,'Sin mes no convierte el presupuesto en cero');
$small=$raw;$small['rows'][0]['prior_amount']=100.01;$small['rows'][0]['increase_pct']=1;$small['rows'][0]['participation_pct']=50;$t=Analysis::calculate($validate($small));$check($t['annual']===50.51&&$t['months'][4]===50.51,'Centavos, incremento y participación se aplican una vez');
$two=$raw;$two['rows'][1]=$two['rows'][0];$two['rows'][1]['name']='Otra póliza';$two['rows'][1]['payment_month']=9;$two['rows'][1]['prior_amount']=2000000;$t=Analysis::calculate($validate($two));$check($t['months'][4]===1070000.&&$t['months'][9]===2140000.&&$t['annual']===3210000.,'Obligaciones con distintos vencimientos suman sin repartirlas');
$legacy=$raw;$legacy['rows'][0]['method']='quantity_annual';$legacy['rows'][0]['quantity']=1;$legacy['rows'][0]['unit_price']=1000000;$before=Analysis::calculate($validate($legacy));$after=Analysis::calculate($validate($raw));$check($before['annual']===$after['annual'],'Cambiar distribución conserva total de cantidad anual equivalente');
$catalog=['5130'=>['name'=>'Seguros'],'51302005'=>['name'=>'Seguros de vehículos']];
$summary=static function($plan)use($catalog){$m=(new Matrix())->build($catalog,[],[],2027,['51302005'=>['id'=>1,'plan'=>$plan]]);foreach($m['groups']['costos-gastos']['rows']as$r)if($r['code']==='51302005')return$r;throw new RuntimeException('Cuenta ausente');};
$s=$summary($p);$check($s['total']['value']===1070000.&&$s['months'][4]['value']===1070000.,'Resumen anual conserva importe de abril');
foreach(require __DIR__.'/fixtures/budget_catalog_codes.php'as$code){$q=Analysis::validate($raw,false,false,$code);$check(Analysis::calculate($q)['annual']===1070000.,'Método disponible sin restringir cuenta '.$code);}
$check(isset(Academy::methods()['annual_payment']),'Incluye academia del nuevo método');
$cfg=getenv('CARTERA_TEST_DB_CONFIG');if($cfg){$x=json_decode(file_get_contents($cfg),true,512,JSON_THROW_ON_ERROR);if($x['host']!=='127.0.0.1'||(int)$x['port']!==13317||$x['database']!=='cartera_payroll_test')throw new RuntimeException('Solo base local de pruebas');$db=new mysqli($x['host'],$x['user'],$x['pass'],$x['database'],$x['port']);$db->set_charset('utf8mb4');$repo=new BudgetAccountAnalysisRepository($db);$area=random_int(1000000,2000000000);try{$id=$repo->append($area,2027,'51302005',$p,0);$saved=$repo->latestByYear($area,2027)['51302005']['plan'];$check($saved===json_decode(json_encode($p,JSON_THROW_ON_ERROR),true,512,JSON_THROW_ON_ERROR),'Recarga conserva precio, mes y observaciones');$check($summary($saved)['total']['value']===1070000.,'Resumen usa valor anual guardado');$repo->append($area,2027,'51302005',$saved,$id);$check($summary($repo->latestByYear($area,2027)['51302005']['plan'])['total']['value']===1070000.,'Otra versión no duplica presupuesto');}finally{$q=$db->prepare('DELETE FROM finanzas_presupuesto_analisis_cuenta WHERE area_id=?');$q->bind_param('i',$area);$q->execute();$q->close();$db->close();}}
echo "OK: $n verificaciones de pago anual en un mes.\n";
