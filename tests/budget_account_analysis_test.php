<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/payroll_ipc_test.php';
use App\Services\{BudgetAccountAnalysisService as Analysis,BudgetAccountMatrixService};
use App\Repositories\BudgetAccountAnalysisRepository;
$accountPlan=['foundation'=>'Honorarios de junta aprobados segun acta de prueba','observations'=>'Observacion libre de prueba','rows'=>[['name'=>'Accionista de prueba','description'=>'Honorarios mensuales por participacion en junta','prior_amount'=>3000000,'increase_pct'=>0,'months'=>range(1,12)]]];
$analysis=Analysis::validate($accountPlan,false);$calc=Analysis::calculate($analysis);
near($calc['months'][1],3000000,'Honorarios mensuales del ejemplo');near($calc['annual'],36000000,'Honorarios anuales del ejemplo');
$variant=$analysis;$variant['rows'][0]['increase_pct']=10;$variant['rows'][0]['months']=[4,8,12];$c=Analysis::calculate($variant);
near($c['annual'],9900000,'Incremento y meses especificos');near($c['months'][1],0,'No distribuye en meses no seleccionados');
$variant=$analysis;$variant['rows'][]=$analysis['rows'][0];near(Analysis::calculate($variant)['annual'],72000000,'Suma dos accionistas sin duplicar subtotales');
foreach(['name','description']as$key){$variant=$analysis;$variant['rows'][0][$key]='';rejects(fn()=>Analysis::validate($variant,false),'Exige '.$key);}
$variant=$analysis;$variant['rows'][0]['prior_amount']=null;rejects(fn()=>Analysis::validate($variant,false),'Importe vacio no es cero');
$variant=$analysis;$variant['rows'][0]['months']=[13];rejects(fn()=>Analysis::validate($variant,false),'Mes invalido');
$variant=$analysis;$variant['rows'][0]['increase_pct']=-101;rejects(fn()=>Analysis::validate($variant,false),'No permite valor negativo por reduccion superior a cien');
rejects(fn()=>Analysis::validate($analysis,true),'No permite duplicar cuenta de nomina');
$notes=Analysis::validate(['foundation'=>'Fundamento desde nomina','observations'=>'Comentario de control','rows'=>[]],true);check($notes['source']==='payroll','Analisis de nomina solo documental');
$zero=Analysis::validate(['foundation'=>'Cuenta sin necesidad presupuestada','no_budget'=>true,'rows'=>[]],false);near(Analysis::calculate($zero)['annual'],0,'Cero anual explicito con fundamento');
$accountCatalog=$matrixCatalog+['51100505'=>['name'=>'Junta directiva'],'5110'=>['name'=>'Honorarios']];
$m=(new BudgetAccountMatrixService())->build($accountCatalog,[],[],2027,['51100505'=>['id'=>1,'plan'=>$analysis]]);
near($row($m,'costos-gastos','51100505')['total']['value'],36000000,'Analisis alimenta matriz anual');near($row($m,'costos-gastos','5110')['total']['value'],36000000,'Agrupador no duplica detalle');
$conflict=(new BudgetAccountMatrixService())->build($accountCatalog,[],[1=>['id'=>2,'plan'=>$savedPlan]],2027,['51050605'=>['id'=>1,'plan'=>$analysis]]);
near($row($conflict,'costos-gastos','51050605')['months'][1]['value'],3000000,'Nomina prevalece ante detalle manual historico');check($conflict['warnings']!==[],'Advierte colision de fuentes');
$cfgPath=getenv('CARTERA_TEST_DB_CONFIG');
if($cfgPath){
$c=json_decode(file_get_contents($cfgPath),true,512,JSON_THROW_ON_ERROR);
if($c['host']!=='127.0.0.1'||(int)$c['port']!==13317||$c['database']!=='cartera_payroll_test')throw new RuntimeException('Solo base temporal local');
mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);$db=new mysqli($c['host'],$c['user'],$c['pass'],$c['database'],$c['port']);$db->set_charset('utf8mb4');
$repo=new BudgetAccountAnalysisRepository($db);$area=random_int(1000000,2000000000);
try{
$id=$repo->append($area,2027,'51100505',$analysis,0);check($id>0,'Guardado real de analisis');
$stored=$repo->latestByYear($area,2027);check($stored['51100505']['plan']['observations']===$analysis['observations'],'Lectura real de observaciones');
try { $repo->append($area,2027,'51100505',$analysis,0); check(false,'Debia rechazar conflicto'); } catch (RuntimeException $e) { check(str_contains($e->getMessage(),'versión'),'Conflicto de version rechazado'); }
$second=$repo->append($area,2027,'51100505',$zero,$id);check($second>$id&&count($repo->versions($area,2027,'51100505'))===2,'Conserva historial');
check($repo->latestByYear($area,2028)===[],'Aisla anios');
$db->query("INSERT INTO cuentas_catalogo(area_id,cuenta_aux,nombre,activo) SELECT 1,'51100505','JUNTA DIRECTIVA DEMOSTRACION',1 WHERE NOT EXISTS (SELECT 1 FROM cuentas_catalogo WHERE area_id=1 AND cuenta_aux='51100505')");
}finally{$s=$db->prepare('DELETE FROM finanzas_presupuesto_analisis_cuenta WHERE area_id=?');$s->bind_param('i',$area);$s->execute();$s->close();}
}
echo "OK: $checks comprobaciones acumuladas con analisis por cuenta.\n";
