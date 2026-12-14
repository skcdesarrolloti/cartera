<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require dirname(__DIR__).'/app/autoload.php';
use App\Services\{BillingForecastService as F,BillingMonthlyHistoryService as H};
$n=0;$check=static function($ok,$why)use(&$n){if(!$ok)throw new RuntimeException($why);$n++;};
$source=[];for($y=2023;$y<=2025;$y++)for($m=1;$m<=12;$m++)$source[sprintf('%04d-%02d',$y,$m)]=['value'=>(float)($y*100+$m),'kind'=>'real','notes'=>'Facturación mensual real de prueba'];
$p=F::defaults(2026);$p['basis']='balance';$p['records']['2025-12']=['value'=>999.,'kind'=>'real','notes'=>'Saldo contable anterior'];$p['records']['2026-01']=['value'=>888.,'kind'=>'real','notes'=>'Otro saldo'];$p['observations']='Comentario general conservado';$before=$p;
$import=H::propose($p,$source);$loaded=$import['plan'];
$check($loaded['basis']==='billing'&&count(array_filter($loaded['records'],static fn($r)=>$r['value']!==null))===36,'Trae 36 datos mensuales sin mezclar saldos');
$check($loaded['records']['2025-12']['value']===202512.&&$loaded['records']['2026-01']['value']===null,'Cierre contable no reemplaza facturación ni llena huecos');
$check($before===$p&&$loaded['observations']===$p['observations'],'Propuesta no muta original y preserva observaciones generales');
$check(count($import['changes'])===37,'Vista previa incluye reemplazos y retiro de saldos sin fuente mensual');
$loaded['records']['2023-01']['value']=42.;$loaded['records']['2023-01']['notes']='Ajuste manual del analista';$loaded['records']['2023-02']=['value'=>null,'kind'=>'real','notes'=>''];
$again=H::propose($loaded,$source);$check($again['plan']['records']['2023-01']===$loaded['records']['2023-01']&&count($again['changes'])===1,'Completa solo vacíos en facturación; no pisa ajustes');
$zeroSource=$source;$zeroSource['2026-11']=['value'=>0.,'kind'=>'real','notes'=>'Cero en la fuente'];$zeroSource['2023-03']=['value'=>0.,'kind'=>'real','notes'=>'Cero histórico'];$z=H::propose($p,$zeroSource)['plan'];$check($z['records']['2026-11']['value']===null&&$z['records']['2023-03']['value']===0.,'Migración conserva pendiente del año base y cero histórico confirmado');
$pending=F::defaults(2026);$pending['records']['2026-12']['notes']='La fuente contiene cero; se mantiene sin dato hasta confirmación del analista.';$pendingSource=['2026-12'=>['value'=>0.,'kind'=>'real','notes'=>'Fuente aún en cero']];$check(H::propose($pending,$pendingSource)['plan']['records']['2026-12']===$pending['records']['2026-12'],'No convierte cero pendiente en diciembre real al refrescar');
$pending['records']['2026-12']=['value'=>100.,'kind'=>'estimate','notes'=>'Cierre estimado manual'];$check(H::propose($pending,$pendingSource)['plan']['records']['2026-12']===$pending['records']['2026-12'],'Cero de fuente sin confirmar no pisa cierre estimado');
$pendingSource['2026-12']=['value'=>120.,'kind'=>'real','notes'=>'Cierre real cargado'];$check(H::propose($pending,$pendingSource)['plan']['records']['2026-12']===$pendingSource['2026-12'],'Diciembre real cargado sustituye estimación en vista previa');
$replacement=H::propose($pending,$pendingSource)['plan'];$twice=H::propose($replacement,$pendingSource);
$check(count($twice['changes'])===0&&$twice['plan']===$replacement,'Repetir diciembre real es idempotente, no agrega filas ni valores');
$full=F::defaults(2026);for($m=1;$m<=11;$m++)$full['records'][sprintf('2026-%02d',$m)]=['value'=>10.,'kind'=>'real','notes'=>'Real'];$full['records']['2026-12']=['value'=>100.,'kind'=>'estimate','notes'=>'Estimado'];
$closed=H::propose($full,$pendingSource)['plan'];$closedCalculation=F::calculate($closed);
$check($closedCalculation['base_total']===230.&&$closedCalculation['base_estimated_months']===0,'Cierre suma once reales más diciembre real; nunca estimado más real');
$check(count($closed['records'])===60&&H::propose($closed,$pendingSource)['plan']===$closed,'Permanece una clave por mes al recargar');
$check(H::propose($p,[])['plan']===$p,'Sin fuente no vacía datos ni cambia naturaleza');
$calc=F::calculate($import['plan']);$check($calc['coverage'][2025]['real']===12&&$calc['coverage'][2025]['annual']===array_sum(array_column(array_slice($source,24,12),'value')),'Cobertura y suma anual sobre doce valores facturados');
$check(count($calc['origins'])===12&&$calc['recommended']!==null,'36 meses reales permiten comparar métodos sin datos inventados');
if($config=getenv('CARTERA_TEST_DB_CONFIG')){
    $c=json_decode(file_get_contents($config),true,512,JSON_THROW_ON_ERROR);
    if($c['host']!=='127.0.0.1'||(int)$c['port']!==13317||$c['database']!=='cartera_payroll_test')throw new RuntimeException('Solo base aislada');
    $db=new mysqli($c['host'],$c['user'],$c['pass'],$c['database'],$c['port']);$db->set_charset('utf8mb4');
    (new App\Repositories\OtrosIndicadoresMensualesRepository($db))->ensureSchema();$db->begin_transaction();
    try{
        $stmt=$db->prepare('INSERT INTO finanzas_otros_indicadores_mensual(area_id,funcionario_id,periodo_anio,periodo_mes,indicador,presupuesto,resultado)VALUES(?,?,?,?,?,999999,?)');
        $insert=static function($area,$person,$year,$month,$name,$value)use($stmt){$stmt->bind_param('iiiisd',$area,$person,$year,$month,$name,$value);$stmt->execute();};
        for($y=2023;$y<=2025;$y++)for($m=1;$m<=12;$m++)$insert(98763,null,$y,$m,'Facturacion Arrendatarios',(float)($y*100+$m));
        $insert(98763,null,2023,1,'Facturacion Arrendatarios',123.); // Última revisión general.
        $insert(98763,17,2023,1,'Facturacion Arrendatarios',888.); // No sumar a fila general.
        $insert(98763,null,2023,2,'Facturacion Nuevos Negocios',999.);
        $insert(98763,null,2023,2,'Facturacion Total',777.);
        $insert(98764,null,2023,2,'Facturacion Arrendatarios',666.);
        $insert(98763,17,2026,1,'Facturacion Arrendatarios',20.);$insert(98763,18,2026,1,'Facturacion Arrendatarios',30.);
        $insert(98763,null,2026,2,'Facturacion Arrendatarios',0.);
        $rows=(new App\Repositories\BillingMonthlyHistoryRepository($db))->read(98763,2026);
        $check(count($rows)===38,'SQL trae 36 meses históricos y solo dos meses actuales presentes');
        $check($rows['2023-01']['value']===123.,'Última revisión general prevalece sin duplicar funcionario');
        $check($rows['2023-02']['value']===202302.,'Excluye otra área, presupuesto, nuevos negocios y total alternativo');
        $check($rows['2026-01']['value']===50.&&$rows['2026-02']['value']===0.&&!isset($rows['2026-03']),'Suma funcionarios solo sin general, conserva cero y ausencia');
        $check(str_contains($rows['2025-12']['notes'],'2025-12')&&str_contains($rows['2025-12']['notes'],'área 98763'),'Origen auditable por mes');
    }finally{$db->rollback();}
}
echo "OK: $n comprobaciones de históricos mensuales, migración, origen y comparación.\n";
