<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require dirname(__DIR__).'/app/autoload.php';
use App\Services\{FinancialMonthlyTemplateService as T,XlsxReaderService as X,BillingForecastService as F};
use App\Repositories\{BillingForecastRepository as R,BillingClosingResetRepository as Reset};
$n=0;$check=static function($ok,$why)use(&$n){if(!$ok)throw new RuntimeException($why);$n++;};
$path=T::build(dirname(__DIR__).'/public/templates/plantilla_otros_indicadores_2026.xlsx',2026,11,1);
try{$sheets=X::readUploadedSheets($path);$rows=array_values(reset($sheets));$check(count($rows)===10,'Plantilla mensual con cabecera y nueve indicadores');foreach(array_slice($rows,1)as$row){$check((int)$row[1]===1&&$row[2]==='Gestión Financiera'&&(int)$row[5]===2026&&(int)$row[6]===11,'Gestión y período correctos en plantilla');$check(!isset($row[10])&&!isset($row[11]),'Importes vacíos no simulan datos reales');}}finally{unlink($path);}
$check(Reset::isIncome('Facturación Arrendatarios')&&Reset::isIncome('Facturacion Nuevos Negocios')&&Reset::isIncome('Ingresos por Incumplimiento de Contrato')&&!Reset::isIncome('Recaudos Totales')&&!Reset::isIncome('Saldos de Cartera'),'Alcance del reinicio excluye saldos y recaudos');
if($config=getenv('CARTERA_TEST_DB_CONFIG')){
 $c=json_decode(file_get_contents($config),true,512,JSON_THROW_ON_ERROR);if($c['host']!=='127.0.0.1'||(int)$c['port']!==13317||$c['database']!=='cartera_payroll_test')throw new RuntimeException('Solo base local aislada');
 $db=new mysqli($c['host'],$c['user'],$c['pass'],$c['database'],$c['port']);$db->set_charset('utf8mb4');(new App\Repositories\OtrosIndicadoresMensualesRepository($db))->ensureSchema();$repo=new R($db);$plan=F::defaults(2034);foreach($plan['records']as&$row)$row['value']=100.;unset($row);$plan['close_mode']='last_two';$latest=$repo->versions(98765,2034);$id=$repo->append(98765,2034,$plan,F::calculate($plan),(int)($latest[0]['id']??0),false);
 try{
  $db->query("INSERT INTO finanzas_otros_indicadores_mensual(area_id,periodo_anio,periodo_mes,indicador,resultado) VALUES(98765,2034,11,'Facturacion Arrendatarios',500),(98765,2034,12,'Facturacion Arrendatarios',600),(98765,2034,11,'Recaudos Totales',700),(98766,2034,11,'Facturacion Arrendatarios',800)");
  $parser=new ReflectionMethod(App\Services\OtrosIndicadoresMensualesService::class,'parseRows');$parsed=$parser->invoke(new App\Services\OtrosIndicadoresMensualesService(new App\Repositories\OtrosIndicadoresMensualesRepository($db)),[['area_id','anio','mes','indicador','presupuesto','resultado'],[4,2034,11,'Facturacion Arrendatarios',100,''],[4,2034,12,'Facturacion Arrendatarios',100,'0']],1);$check(count($parsed['rows'])===1&&$parsed['rows'][0]['area_id']===1&&$parsed['rows'][0]['mes']===12&&$parsed['rows'][0]['resultado']===0.,'Carga fija financiera, no importa reales vacíos y conserva cero expreso');
  $reset=new Reset($db);$next=$reset->run(98765,2034,$id);$saved=$repo->versions(98765,2034)[0];$check($saved['plan']['records']['2034-11']['value']===null&&$saved['plan']['records']['2034-12']['value']===null&&$saved['calculation']['base_total']===null,'Reinicio retira ambos datos y estimaciones activas');
  $check($saved['plan']['records']['2034-10']['value']==100&&$saved['plan']['close_mode']==='december_only','Conserva otros meses e impide regeneración de noviembre');
  $check((int)$db->query("SELECT COUNT(*) n FROM finanzas_otros_indicadores_mensual WHERE area_id=98765 AND periodo_anio=2034 AND indicador='Facturacion Arrendatarios'")->fetch_assoc()['n']===0,'Retira fuente de facturación para nueva carga');
  $check((int)$db->query("SELECT COUNT(*) n FROM finanzas_otros_indicadores_mensual WHERE area_id IN(98765,98766) AND resultado IN(700,800)")->fetch_assoc()['n']===2,'Preserva recaudos y otras gestiones');
  try{$reset->run(98765,2034,$id);throw new RuntimeException('Ignoró concurrencia');}catch(RuntimeException $e){$check(str_contains($e->getMessage(),'más reciente'),'Versión obsoleta no reinicia');}
  $reset->run(98765,2034,$next,true);$check((int)$db->query("SELECT COUNT(*) n FROM finanzas_otros_indicadores_mensual WHERE area_id=98765 AND indicador='Facturacion Arrendatarios'")->fetch_assoc()['n']===2,'Respaldo restaura filas originales por acción normal del módulo');
  $check($repo->versions(98765,2034)[0]['plan']['records']['2034-11']['value']==100,'Restaura la propuesta sin destruir su historial');
 }finally{$db->query('DELETE FROM finanzas_otros_indicadores_mensual WHERE area_id IN(98765,98766)');$db->query('DELETE FROM finanzas_facturacion_pronosticos WHERE area_id=98765');$db->query('DELETE FROM finanzas_facturacion_reinicios WHERE area_id=98765');}
}
echo "OK: $n comprobaciones de plantilla financiera y reinicio reversible.\n";
