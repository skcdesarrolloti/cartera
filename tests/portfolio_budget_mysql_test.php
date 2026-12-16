<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit;
require dirname(__DIR__).'/app/autoload.php';
use App\Services\RoleCollectionBudgetService as S;
use App\Repositories\RoleCollectionBudgetRepository as R;
// Fixed isolated local test database; never reads application DB credentials.
$db=new mysqli('127.0.0.1','root','','collection_upload_test',13327);$db->set_charset('utf8mb4');
$repo=new R($db);$n=0;$check=function($v,$why)use(&$n){if(!$v)throw new RuntimeException($why);$n++;};
$old=$repo->versions(1,2037);$p=S::defaults();$p['foundation']='Prueba sintética de cartera mensual';$p['mode']='historical';
$p['portfolio']['opening']=600000000.;$p['portfolio']['opening_source']='Saldo estimado sintético al 31 de diciembre';$p['portfolio']['scope_confirmed']=true;
for($m=1;$m<=12;$m++)$p['portfolio']['months'][$m]=['excluded_receipts'=>0.,'adjustments'=>0.,'observations'=>'Sin ajustes; soporte de prueba'];
$p['portfolio']['months'][2]=['excluded_receipts'=>1000000.,'adjustments'=>-500000.,'observations'=>'Anticipo y nota crédito de prueba'];$p=S::validate($p);
$b=array_fill(1,12,100000000.);$ref=['months'=>array_fill(1,12,['ratio'=>98.,'shares'=>[40.,30.,20.,10.]])];$r=S::calculate($p,$b,$ref);$r['sources']=['billing'=>123,'history'=>'synthetic'];
$id=$repo->append(1,2037,$p,$r,(int)($old[0]['id']??0));$saved=$repo->versions(1,2037)[0];
$check((int)$saved['id']===$id,'Latest saved version found');
$check(S::validate($saved['plan'])===$p,'All opening, scope, monthly values and observations survive DB reload');
$check((float)$saved['result']['portfolio']['closing']===624500000.,'Saved annual closing retains exclusions and signed adjustments');
$check((float)$saved['result']['months'][2]['portfolio']===604500000.,'Monthly KPI follows saved closing');
$check($saved['result']['sources']===$r['sources'],'Linked source versions retained');
$check(S::calculate(S::validate($saved['plan']),$b,$ref)['portfolio']===$r['portfolio'],'Reload recalculates identical portfolio');
$b[1]=110000000.;$new=S::calculate(S::validate($saved['plan']),$b,$ref);$check($new['portfolio']['closing']!==$r['portfolio']['closing'],'Source change recalculates preview');
$check((float)$repo->versions(1,2037)[0]['result']['portfolio']['closing']===624500000.,'Recalculation does not mutate saved snapshot');
try{$repo->append(1,2037,$p,$r,(int)($old[0]['id']??0));throw new RuntimeException('Stale write accepted');}catch(RuntimeException $e){$check(str_contains($e->getMessage(),'versión más reciente'),'Concurrent old version rejected');}
$check((int)$repo->versions(1,2037)[0]['id']===$id,'Rejected save preserves latest snapshot');
$p['portfolio']['opening']=null;$p['portfolio']['opening_source']='Diciembre aún pendiente de cierre; no asumir cero';$p['portfolio']['months'][3]['adjustments']=null;
$p=S::validate($p);$pendingResult=S::calculate($p,$b,$ref);$pendingId=$repo->append(1,2037,$p,$pendingResult,$id);$loaded=$repo->versions(1,2037);
$check((int)$loaded[0]['id']===$pendingId&&$loaded[0]['plan']['portfolio']['opening']===null,'Missing December stays null through save and reload');
$check($loaded[0]['plan']['portfolio']['months'][3]['adjustments']===null&&$loaded[0]['result']['portfolio']['closing']===null,'Missing adjustment and closing never stored as zero');
$check($loaded[0]['plan']['portfolio']['opening_source']===$p['portfolio']['opening_source']&&$loaded[0]['plan']['portfolio']['months'][2]['observations']===$p['portfolio']['months'][2]['observations'],'Pending bases and monthly notes persist');
$check((int)$loaded[1]['id']===$id&&(float)$loaded[1]['result']['portfolio']['closing']===624500000.,'Later pending version preserves earlier complete snapshot');
echo "OK: $n isolated portfolio persistence checks\n";
