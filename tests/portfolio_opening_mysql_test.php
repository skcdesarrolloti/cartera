<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit;
require dirname(__DIR__).'/app/autoload.php';
use App\Services\{PortfolioOpeningService as O,RoleCollectionBudgetService as B};
use App\Repositories\{PortfolioOpeningRepository as Opening,OtrosIndicadoresMensualesRepository as Actual,RoleCollectionBudgetRepository as Budget};
// Fixed isolated local test database, never application credentials.
$db=new mysqli('127.0.0.1','root','','collection_upload_test',13327);$db->set_charset('utf8mb4');
$actual=new Actual($db);$actual->ensureSchema();$budget=new Budget($db);$opening=new Opening($db);$n=0;$check=function($v,$why)use(&$n){if(!$v)throw new RuntimeException($why);$n++;};
$actual->upsert(1,0,2039,11,'Saldos de Cartera','COP',0,0,600,'Prueba','test');$actual->upsert(1,0,2039,12,'Saldos de Cartera','COP',0,0,0,'Marcador pendiente','test');
$db->query("UPDATE finanzas_otros_indicadores_mensual SET updated_at='2000-01-01 00:00:00' WHERE area_id=1 AND periodo_anio=2039 AND periodo_mes=12 AND indicador='Saldos de Cartera'");
$proposal=O::proposal($opening->read(1,2039),['value'=>100.,'kind'=>'estimate'],90.,2039,1);
$p=B::defaults();$p['portfolio']['opening']=$proposal['estimate'];$p['portfolio']['opening_source']=$proposal['source'];$p['portfolio']['opening_mode']='auto';$p['portfolio']['opening_baseline']=$proposal['baseline'];$p['portfolio']['scope_confirmed']=true;
for($m=1;$m<=12;$m++){$p['portfolio']['months'][$m]=['excluded_receipts'=>0.,'adjustments'=>0.,'observations'=>'Escenario de prueba'];$p['months'][$m]=['current_pct'=>90.,'recovery'=>0.,'first_pct'=>40.,'observations'=>''];}$p=B::validate($p);
$versions=$budget->versions(1,2040);$r=B::calculate($p,array_fill(1,12,100.),[],$proposal);$id=$budget->append(1,2040,$p,$r,(int)($versions[0]['id']??0));
$check($budget->versions(1,2040)[0]['result']['portfolio']['opening_link']['kind']==='estimate','Initial zero placeholder remains estimate after DB reload');
$row=['area_id'=>1,'funcionario_id'=>0,'anio'=>2039,'mes'=>12,'indicador'=>'Saldos de Cartera','unidad'=>'COP','peso'=>0,'presupuesto'=>0,'resultado'=>700,'observaciones'=>'Cierre real sintético'];
$actual->importValidatedRows(1,[$row],[2039],false);
$new=O::proposal($opening->read(1,2039),['value'=>100.,'kind'=>'estimate'],90.,2039,1);$loaded=$budget->versions(1,2040)[0];$recalculated=B::calculate(B::validate($loaded['plan']),array_fill(1,12,100.),[],$new);
$check($recalculated['portfolio']['months'][1]['opening']===700.&&$recalculated['portfolio']['closing']===820.,'Real import replaces opening once throughout twelve months');
$check($loaded['plan']['portfolio']['opening']==610,'Backup estimate is retained, not added');
$check($loaded['result']['portfolio']['opening_link']['kind']==='estimate','Old snapshot is unchanged by actual import');
$newId=$budget->append(1,2040,$loaded['plan'],$recalculated,$id);$saved=$budget->versions(1,2040)[0];$check((int)$saved['id']===$newId&&$saved['result']['portfolio']['opening_link']['kind']==='real','New version stores actual provenance');
$before=$opening->read(1,2039);$bad=$row;$bad['resultado']=999;$badReceipts=$row;$badReceipts['indicador']='Recaudos Totales';$badReceipts['resultado']=100;
try{$actual->importValidatedRows(1,[$bad,$badReceipts],[2039],false);throw new RuntimeException('Invalid upload accepted');}catch(InvalidArgumentException){$check($before===$opening->read(1,2039),'Rejected upload cannot replace opening or budget');}
$row['resultado']=0;$actual->importValidatedRows(1,[$row],[2039],false);$zero=O::proposal($opening->read(1,2039),['value'=>100.,'kind'=>'estimate'],90.,2039,1);$resolved=O::resolve($p['portfolio'],$zero);
$check($resolved['kind']==='real'&&$resolved['value']===0.,'Explicit new real zero replaces estimate, old zero did not');
$check((int)$budget->versions(1,2040)[0]['id']===$newId,'Loading actuals does not silently rewrite saved version');
echo "OK: $n isolated actual upload and estimate replacement checks\n";
