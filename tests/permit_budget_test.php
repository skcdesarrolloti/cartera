<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require dirname(__DIR__).'/app/autoload.php';
use App\Services\{PermitBudgetService as Permit,BudgetAccountAnalysisService as Analysis,BudgetAccountMatrixService as Matrix};
use App\Repositories\BudgetAccountAnalysisRepository;
set_error_handler(static function($s,$m,$f,$l){throw new ErrorException($m,0,$s,$f,$l);});
$n=0;$check=static function($ok,$why)use(&$n){if(!$ok)throw new RuntimeException($why);$n++;};
$fail=static function($fn,$why)use($check){try{$fn();}catch(InvalidArgumentException){$check(true,$why);return;}$check(false,$why);};
$normalize=static fn($rows)=>Analysis::validate(['foundation'=>'Trámites operativos con soporte y calendario','observations'=>'Prueba sintética, sin valores de SKC','rows'=>$rows],false,false,Permit::ACCOUNT);
$templates=Permit::templates();$plan=$normalize($templates);$c=Analysis::calculate($plan);
$check(count($plan['rows'])===5&&$c['annual']===null,'Plantilla no inventa importes ni cero completo');
$check($plan['rows'][0]['months']===[],'No inventa mes de pago');
$publication=$templates[0];$publication['method']='quantity_annual';$publication['permit']['calculator']=['model'=>'manual'];$publication['permit']['status']='estimated';$publication['permit']['destination']='expense';$publication['quantity']=2;$publication['unit_price']=150000;$publication['months']=[3,9];$publication['observations']='Dos publicaciones previstas, referencia no cotizada';
$p=$normalize([$publication]);$c=Analysis::calculate($p);
$check($c['annual']===300000.&&$c['months'][3]===150000.&&$c['months'][9]===150000.&&$c['months'][1]===0.,'Cantidad anual distribuida sin repetir');
$pct=$templates[3];$pct['method']='percentage_annual';$pct['permit']['calculator']=['model'=>'manual'];$pct['permit']['status']='estimated';$pct['permit']['destination']='expense';$pct['base_amount']=10000000;$pct['rate_pct']=5;$pct['months']=[4];
$check(Analysis::calculate($normalize([$pct]))['annual']===500000.,'Porcentaje divide entre 100');
$pct['permit']['rate_unit']='permille';$check(Analysis::calculate($normalize([$pct]))['annual']===50000.,'Por mil divide entre 1000');
$pct['rate_pct']=1000;$check(Analysis::calculate($normalize([$pct]))['annual']===10000000.,'Admite mil por mil con validación explícita');$pct['rate_pct']=5;
$pct['increase_pct']=10;$pct['participation_pct']=50;$check(Analysis::calculate($normalize([$pct]))['annual']===27500.,'Incremento y participación se aplican una vez');
$investment=$publication;$investment['permit']['destination']='investment';$investment['observations']='Incluido en presupuesto de construcción, capítulo licencias';
$c=Analysis::calculate($normalize([$investment]));$check($c['annual']===0.&&$c['lines'][0]['reference_annual']===300000.,'Inversión mantiene referencia sin duplicar P&G');
$investment['permit']['destination']='third_party';$check(Analysis::calculate($normalize([$investment]))['annual']===0.,'Costo de tercero no carga gasto');
$investment['observations']='';$fail(fn()=>$normalize([$investment]),'Exige motivo de exclusión');
$pending=$publication;$pending['permit']['key']='';$pending['permit']['status']='pending';$c=Analysis::calculate($normalize([$publication,$pending]));
$check($c['annual']===null&&$c['known_annual']===300000.,'Pendiente mantiene total parcial sin esconder importe conocido');
$fail(fn()=>$normalize([$publication,$publication]),'Rechaza duplicación de plantilla');
$quoted=$publication;$quoted['permit']['status']='quoted';$fail(fn()=>$normalize([$quoted]),'Cotización requiere entidad y referencia');
$quoted['permit']['authority']='Periódico de prueba';$quoted['permit']['reference']='Cotización sintética del 12/12/2026';$check($normalize([$quoted])['rows'][0]['permit']['reference']===$quoted['permit']['reference'],'Conserva soporte');
$missing=$quoted;$missing['unit_price']=null;$fail(fn()=>$normalize([$missing]),'Cotizado requiere importes definidos');
$fail(fn()=>Analysis::validate($p,false,false,'51401005'),'No habilita modelo en otra cuenta');
$invalid=$publication;$invalid['permit']['destination']='x';$fail(fn()=>$normalize([$invalid]),'Rechaza destino desconocido');
$thirds=$publication;$thirds['quantity']=1;$thirds['unit_price']=100;$thirds['months']=[3,6,9];$c=Analysis::calculate($normalize([$thirds]));$check($c['annual']===100.&&round(array_sum($c['months']),2)===100.&&$c['months'][9]===33.34,'Reparto conserva centavos exactos');
$catalog=['5140'=>['name'=>'Gastos legales'],'51401505'=>['name'=>'Trámites y licencias']];
$summary=static function($plan)use($catalog){$m=(new Matrix())->build($catalog,[],[],2027,[Permit::ACCOUNT=>['id'=>1,'plan'=>$plan]]);foreach($m['groups']['costos-gastos']['rows']as$r)if($r['code']===Permit::ACCOUNT)return$r;throw new RuntimeException('Falta cuenta en resumen');};
$check($summary($p)['total']['value']===300000.,'Resumen anual usa el presupuesto guardado de la cuenta');
$mixed=$normalize([$publication,$pending]);$check($summary($mixed)['total']['status']==='parcial','Resumen marca cuenta con datos pendientes');
$cfg=getenv('CARTERA_TEST_DB_CONFIG');
if($cfg){
    $dbConfig=json_decode(file_get_contents($cfg),true,512,JSON_THROW_ON_ERROR);
    if($dbConfig['host']!=='127.0.0.1'||(int)$dbConfig['port']!==13317||$dbConfig['database']!=='cartera_payroll_test')throw new RuntimeException('Solo base temporal local');
    mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);$db=new mysqli($dbConfig['host'],$dbConfig['user'],$dbConfig['pass'],$dbConfig['database'],$dbConfig['port']);$db->set_charset('utf8mb4');
    $repo=new BudgetAccountAnalysisRepository($db);$area=random_int(1000000,2000000000);
    try{
        $first=$repo->append($area,2027,Permit::ACCOUNT,$p,0);$stored=$repo->latestByYear($area,2027)[Permit::ACCOUNT]['plan'];
        $check($stored['rows'][0]['observations']===$publication['observations']&&$stored['rows'][0]['permit']===$p['rows'][0]['permit'],'Recarga real conserva observaciones y variables');
        $check($summary($stored)['total']['value']===300000.,'Resumen anual después de lectura de base de datos');
        $repo->append($area,2027,Permit::ACCOUNT,$p,$first);$stored=$repo->latestByYear($area,2027)[Permit::ACCOUNT]['plan'];
        $check($summary($stored)['total']['value']===300000.&&count($repo->versions($area,2027,Permit::ACCOUNT))===2,'Guardar otra vez conserva historial sin duplicar total');
    }finally{$s=$db->prepare('DELETE FROM finanzas_presupuesto_analisis_cuenta WHERE area_id=?');$s->bind_param('i',$area);$s->execute();$s->close();$db->close();}
}
echo "OK: $n comprobaciones de trámites y licencias.\n";
