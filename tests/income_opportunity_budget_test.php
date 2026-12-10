<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require dirname(__DIR__).'/app/autoload.php';
use App\Services\{BillingForecastService as F,IncomeOpportunityBudgetService as S,BudgetAccountMatrixService as M};
$n=0;$check=static function($ok,$why)use(&$n){if(!$ok)throw new RuntimeException($why);$n++;};
$p=F::defaults(2026);$p['account_code']='41559502';$p['account_name']='Corretajes';$p['commercial_budget']=S::defaults();$p['commercial_budget']['foundation']='Plan de operaciones sintéticas de prueba';
$row=static fn($id,$fee,$month,$state='planned')=>['id'=>$id,'reference'=>'NEG-'.$id,'name'=>'Negocio '.$id,'fee'=>$fee,'month'=>$month,'status'=>$state,'foundation'=>'Soporte sintético de prueba','observations'=>'Observación del negocio'];
$p['commercial_budget']['rows']=[$row('a',3000000.,3),$row('b',2000000.,9,'closed'),$row('c',999999.,3,'cancelled')];$p=F::validate($p,2026);$r=F::calculate($p);
$check($r['selected']['annual']===5000000.&&$r['selected']['budget_months'][3]===3000000.&&$r['selected']['budget_months'][9]===2000000.,'Comisiones se ubican una sola vez en su mes');
$check($r['base_total']===null&&$r['selected']['growth_pct']===null,'Presupuesto por operaciones no inventa histórico para crecer');
$check($r['selected']['budget_months'][1]===0.&&count($r['selected']['budget_months'])===12,'Meses sin negocios son cero en propuesta completa');
$p['commercial_budget']['rows'][0]['status']='closed';$check(F::calculate($p)['selected']['annual']===5000000.,'Concretar no duplica la comisión');
array_splice($p['commercial_budget']['rows'],0,1);$check(F::calculate($p)['selected']['annual']===2000000.,'Quitar negocio retira su valor');
$p['commercial_budget']['method']='conservative';$p['commercial_budget']['reference_amount']=100.;$p['commercial_budget']['months']=[3,6,9,12];$r=F::calculate($p);
$check(abs($r['selected']['annual']-100.)<.001&&abs($r['selected']['months'][3]-25.)<.001&&$r['selected']['months'][1]===0.,'Escenario anual sustituye negocios y distribuye solo en meses elegidos');
$p['commercial_budget']['reference_amount']=100.01;$r=F::calculate($p);$check($r['selected']['months'][12]===25.01&&round(array_sum($r['selected']['months']),2)===100.01,'Centavos reconcilian exactamente');
$p['commercial_budget']['method']='opportunities';$p['commercial_budget']['rows'][0]['fee']=null;$check(F::calculate($p)['selected']['annual']===null,'Borrador incompleto no se adopta como cero');
$p['commercial_budget']['rows']=[];$check(F::calculate($p)['selected']['annual']===null,'Sin negocios no supone presupuesto cero');
$p['no_budget']=true;$p['no_budget_reason']='No se presupuesta por decisión expresa';$p=F::validate($p,2026);$r=F::calculate($p);$check($r['selected']['annual']===0.&&$r['commercial_budget']['method']==='excluded','Decisión expresa produce exclusión identificable');
$catalog=['4'=>['name'=>'Ingresos'],'41559502'=>['name'=>'Corretajes'],'41550506'=>['name'=>'Venta de edificaciones']];$snap=['41559502'=>['id'=>11,'plan'=>$p,'calculation'=>$r]];$m=(new M())->build($catalog,[],[],2027,[],$snap);$found=false;foreach($m['groups']['ingresos']['rows']as$item)if($item['code']==='41559502'){$found=true;$check($item['total']['status']==='excluido'&&$item['months'][1]['status']==='excluido','Resumen distingue decisión de falta de datos');}$check($found,'Cuenta excluida permanece en catálogo');
foreach([['rows'=>[$row('a',1,1),$row('a',2,2)]],['rows'=>[$row('a',1,13)]],['method'=>'otro']]as$bad){try{S::validate($bad);throw new RuntimeException('Debió rechazar');}catch(InvalidArgumentException $e){$n++;}}
$duplicate=$row('b',2,2);$duplicate['reference']='NEG-a';try{S::validate(['rows'=>[$row('a',1,1),$duplicate]]);throw new RuntimeException('Debió rechazar referencia duplicada');}catch(InvalidArgumentException $e){$n++;}
echo "OK: $n comprobaciones de operaciones, edición, estados, distribución y exclusión.\n";
