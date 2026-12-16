<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit;
require dirname(__DIR__).'/app/autoload.php';
use App\Services\{CollectionUploadReconciliationService as Guard,OtrosIndicadoresMensualesService as Import,FinancialMonthlyTemplateService as Template};
use App\Repositories\OtrosIndicadoresMensualesRepository as Repo;
// Deliberately fixed to an isolated local test server, never a production configuration.
$db=new mysqli('127.0.0.1','root','','collection_upload_test',13327);$db->set_charset('utf8mb4');$db->query("SET SESSION sql_mode='STRICT_ALL_TABLES'");
$n=0;$check=function($ok,$why)use(&$n){if(!$ok)throw new RuntimeException($why);$n++;};
$repo=new Repo($db);$service=new Import($repo);$repo->ensureSchema();
$db->query('DELETE FROM finanzas_otros_indicadores_mensual'); // Only the fixed local test database above.
$budgetRepo=new App\Repositories\RoleCollectionBudgetRepository($db);$budgetVersions=$budgetRepo->versions(1,2036);
$budgetPlan=App\Services\RoleCollectionBudgetService::defaults();$budgetPlan['foundation']='Presupuesto sintético que la carga no puede modificar';
$budgetRepo->append(1,2036,$budgetPlan,App\Services\RoleCollectionBudgetService::calculate($budgetPlan,array_fill(1,12,100.)),(int)($budgetVersions[0]['id']??0));
$budgetSnapshot=fn()=>json_encode($db->query('SELECT * FROM finanzas_kpi_recaudo_presupuesto ORDER BY id')->fetch_all(MYSQLI_ASSOC));
$group=function($m=11,$person=0){$rows=[];foreach(Guard::INDICATORS as$i=>$k)$rows[]=[2035,$m,$k,[40,30,20,10,100][$i],[50,20,20,10,100][$i],$person,'Prueba sintética'];return $rows;};
$fixture=function(array $rows):string{
 $p=Template::build(dirname(__DIR__).'/public/templates/plantilla_otros_indicadores_2026.xlsx',2035,11,1);$z=new ZipArchive();$z->open($p);$ns='http://schemas.openxmlformats.org/spreadsheetml/2006/main';$d=new DOMDocument('1.0','UTF-8');$sheet=$d->createElementNS($ns,'worksheet');$d->appendChild($sheet);$data=$d->createElementNS($ns,'sheetData');$sheet->appendChild($data);
 foreach([['anio','mes','indicador','presupuesto','resultado','funcionario_id','observaciones'],...$rows]as$i=>$values){$r=$d->createElementNS($ns,'row');$r->setAttribute('r',(string)($i+1));foreach($values as$j=>$v){$c=$d->createElementNS($ns,'c');$c->setAttribute('r',chr(65+$j).($i+1));$c->setAttribute('t','inlineStr');$is=$d->createElementNS($ns,'is');$t=$d->createElementNS($ns,'t');$t->appendChild($d->createTextNode((string)$v));$is->appendChild($t);$c->appendChild($is);$r->appendChild($c);}$data->appendChild($r);}$z->addFromString('xl/worksheets/sheet1.xml',$d->saveXML());$z->close();return $p;
};
$run=function($rows,$replace=false)use($fixture,$service,$budgetSnapshot,$check){$p=$fixture($rows);$before=$budgetSnapshot();try{return $service->importFile(1,$p,'xlsx',$replace);}finally{unlink($p);$check($budgetSnapshot()===$before,'Saved budget unchanged after valid or rejected import');}};
$snapshot=fn()=>json_encode($db->query('SELECT * FROM finanzas_otros_indicadores_mensual ORDER BY id')->fetch_all(MYSQLI_ASSOC));
$reject=function($rows,$replace=false,$text='')use($run,$snapshot,$check){$before=$snapshot();try{$run($rows,$replace);throw new RuntimeException('Expected import rejection');}catch(InvalidArgumentException|mysqli_sql_exception $e){$check($text===''||str_contains($e->getMessage(),$text),'Rejection explains '.$text);}$check($snapshot()===$before,'Rejected file leaves every prior row unchanged');};
$r=$run($group());$check($r['imported']===5,'Valid file imported');$check((int)$db->query('SELECT COUNT(*) n FROM finanzas_otros_indicadores_mensual')->fetch_assoc()['n']===5,'Exactly five records');
$bad=$group();$bad[4][4]=101;$reject($bad,false,'Resultado real');$reject($bad,true,'Resultado real');
$bad=$group();$bad[4][3]=101;$reject($bad,false,'Presupuesto');
$reject(array_slice($group(12),0,4),false,'faltan');
$rows=$group();$rows[0][4]=55;$rows[4][4]=105;$r=$run([$rows[0],$rows[4]]);$check($r['imported']===2,'Partial correction reconciles with stored values');
$bad=[$rows[0]];$bad[0][4]=56;$reject($bad,false,'diferencia');
$reject([$rows[0]],true,'faltan');
$reject([$rows[0],$rows[0],$rows[4]],false,'duplicado');
$bad=$group();$bad[0][4]='pendiente';$reject($bad,false,'importe numérico');
$bad=$group();$bad[0][3]='';$reject($bad,false,'importe numérico');
$bad=$group();$bad[0][1]=13;$reject($bad,false,'mes inválido');
$bad=$group();$bad[]=[2035,11,'Saldos de Cartera',100,50,0,str_repeat('x',300)];$reject($bad,true); // Late SQL failure, after deletion and successful writes.
$zero=$group(12);foreach($zero as&$row)$row[3]=$row[4]=0;unset($row);$check($run($zero)['imported']===5,'Explicit balanced zeros import');
$r=$run([[2035,11,'Facturacion Arrendatarios',100,200,0,'Otro indicador']]);$check($r['imported']===1,'Unrelated indicators supported');
$r=$run($group(11,7));$check($r['imported']===5,'Employee breakdown isolated from consolidated scope');
$r=$run([[2035,11,'Saldos de Cartera',100,30,0,'Registro válido'],[2035,11,'Recaudos Totales',100,'',0,'Real vacío']]);$check($r['imported']===1,'Blank actual is not imported as zero');
$r=$run([...$group(),...$group(12)],true);$check($r['imported']===10&&$r['deleted_rows']>0,'Balanced replacement imports after validation');
$check((int)$db->query('SELECT COUNT(*) n FROM finanzas_otros_indicadores_mensual')->fetch_assoc()['n']===10,'Valid replacement leaves exactly the submitted rows');
echo "OK: $n isolated MySQL import checks\n";
