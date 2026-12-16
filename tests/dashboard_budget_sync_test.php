<?php
declare(strict_types=1);
require dirname(__DIR__).'/app/autoload.php';
use App\Services\{DashboardBudgetApi as API,DashboardBudgetSyncService as Sync,DashboardBudgetExportService as Export};
$n=0;$check=static function(bool $ok,string $why)use(&$n){$n++;if(!$ok)throw new RuntimeException($why);};
$rows=[];$writes=[];$timeout=false;$remote=new API(static function($route,$data,$write)use(&$rows,&$writes,&$timeout){
 if(!$write)return ['success'=>true,'presupuestos'=>$rows];$writes[]=$data;
 $rows=array_values(array_filter($rows,static fn($r)=>!($r['year']==$data['year']&&$r['id_empleado']==$data['id_empleado']&&$r['id_area']==$data['id_area']&&$r['id_tipo']==$data['id_tipo']&&$r['tipo_valor']==$data['tipo_valor'])));
 foreach(range(1,12)as$m)$rows[]=$data+['_ID'=>(string)(100+$m),'month'=>$m,'cantidad'=>$data['tipo_valor']==='cantidad'?$data['mes_'.$m]:0,'amount'=>$data['tipo_valor']==='valor'?$data['mes_'.$m]:0];
 if($timeout){$timeout=false;throw new RuntimeException('Ambiguous timeout after persistence');}return ['success'=>true];
});
$target=[];foreach(range(1,12)as$m)$target[]=['year'=>2027,'month'=>$m,'id_empleado'=>'5','nombre_funcionario'=>'Asesor existente','id_area'=>'1','area'=>'Arrendamientos','id_tipo'=>'9','tipo_presupuesto'=>'Numero de negocios','tipo_valor'=>'cantidad','cantidad'=>$m===1?18:25,'amount'=>0,'currency'=>'COP','commission_pct'=>99];
$a=$remote->upsert($target);$check($a['action']==='created'&&count($rows)===12,'Creates exactly twelve monthly targets');$check(!isset($writes[0]['commission_pct'])&&isset($writes[0]['mes_12'])&&!isset($writes[0]['month']),'Uses verified 12-month API contract; never commissions');
$check($remote->upsert($target)['action']==='unchanged'&&count($writes)===1,'Repeated synchronization is a no-op');
$moved=$target;foreach($moved as&$v)$v['id_empleado']='1508';unset($v);$failed=false;try{$remote->upsert($moved,$target[0]);}catch(RuntimeException){$failed=true;}$check($failed&&count($writes)===1,'Rebinding cannot leave old employee budget and create a duplicate');
$target[1]['cantidad']=30;$check($remote->upsert($target)['action']==='updated'&&count($rows)===12,'Changed target replaces, does not add');
$target[2]['cantidad']=40;$timeout=true;$failed=false;try{$remote->upsert($target);}catch(RuntimeException){$failed=true;}$check($failed,'Unknown response is not reported successful');$before=count($writes);$check($remote->upsert($target)['action']==='unchanged'&&count($writes)===$before&&count($rows)===12,'Retry after timeout reads existing data; no duplicate');
$rows[]=$rows[0];$failed=false;try{$remote->upsert($target);}catch(RuntimeException){$failed=true;}$check($failed&&count($writes)===$before,'Existing duplicate blocks writes without deleting data');array_pop($rows);
$wrong=$target;$wrong[0]['year']=2026;$failed=false;try{$remote->upsert($wrong);}catch(InvalidArgumentException){$failed=true;}$check($failed,'Mixed periods rejected');
$missing=$target;array_pop($missing);$failed=false;try{$remote->upsert($missing);}catch(InvalidArgumentException){$failed=true;}$check($failed,'Missing months are not zero-filled');
$groups=['approved'=>['hash'=>'a','label'=>'Completo','destination'=>'comercial','issues'=>[],'rows'=>$target],'pending'=>['hash'=>'b','label'=>'Pendiente','destination'=>'administrativo','issues'=>['Cartera provisional'],'rows'=>[]]];
$manifest=Sync::manifest($groups,'todos');$check(count($manifest['rows'])===1&&count($manifest['rows'][0]['data'])===12&&isset($manifest['blocked']['pending']),'Only complete approved series sent; pending tracked');
$check(count(Sync::manifest($groups,'administrativo')['rows'])===0,'Administrative draft not exported');
$dup=$groups;$dup['copy']=$groups['approved'];$failed=false;try{Sync::manifest($dup,'comercial');}catch(RuntimeException){$failed=true;}$check($failed,'Two sources cannot map to same remote target');
$c=Sync::manifest($groups,'comercial');$groups['approved']['hash']='new-version';$check($c['source_hash']!==Sync::manifest($groups,'comercial')['source_hash'],'Approved source version changes invalidate old run');
$values=$target;foreach($values as&$value){$value['tipo_valor']='valor';$value['cantidad']=0;$value['amount']=1000000;$value['_source']='rental:advisor-fixture:canon';}unset($value);
$remote->upsert($values);$quantityRows=array_values(array_filter($rows,static fn($r)=>$r['tipo_valor']==='cantidad'));$before=count($writes);
$reclassified=$values;foreach($reclassified as&$value)$value['id_tipo']='10';unset($value);$failed=false;try{$remote->upsert($reclassified);}catch(RuntimeException){$failed=true;}
$check($failed&&count($writes)===$before&&count($rows)===24,'Remote reclassification from rental values 10 to 9 blocks a second semantic series');
$values[11]['amount']=700000;$check($remote->upsert($values)['action']==='updated'&&count($rows)===24,'Explicit binding to existing rental values replaces the series');
$check($quantityRows===array_values(array_filter($rows,static fn($r)=>$r['tipo_valor']==='cantidad')),'Values under indicator 9 preserve the quantity series with that same indicator');
echo "OK: $n synchronization contract, replacement, retry, duplicate and approval checks.\n";
