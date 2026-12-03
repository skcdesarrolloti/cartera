<?php
declare(strict_types=1);
require dirname(__DIR__).'/app/autoload.php';
use App\Services\{BillingForecastService as F,BillingAccountHistoryService as H};
$n=0;$check=static function($ok,$message)use(&$n){if(!$ok)throw new RuntimeException($message);$n++;};
$source=[2023=>[1=>['1380'=>['value'=>9999],'13802001'=>['value'=>100],'138025'=>['value'=>888]]],2026=>[10=>['13802001'=>['value'=>0]],11=>['13802001'=>['value'=>200]]]];
$import=H::fill(F::defaults(2026),$source);$p=$import['plan'];
$check(count($import['changes'])===3,'Solo trae auxiliar exacto, no padre ni otra subcuenta');
$check($p['records']['2023-01']['value']===100.&&$p['records']['2026-10']['value']===0.,'Valor real y cero registrado conservados');
$check($p['records']['2024-01']['value']===null,'Ausencias no inventan ceros');
$check($p['basis']==='balance'&&str_contains($p['records']['2026-11']['notes'],'13802001'),'Naturaleza y origen conservados');
$p['records']['2026-11']['value']=250.;$p['records']['2026-11']['notes']='Ajuste manual del analista';
$again=H::fill($p,$source);$check($again['plan']['records']['2026-11']===$p['records']['2026-11']&&!$again['changes'],'No sobreescribe dato ni observaciones existentes');
$p['growth_pct']=10;$p['selected']='analyst';$r=F::calculate($p);
$check($r['base_total']===250.&&$r['models']['naive']['annual']===250.,'Cierre de saldo no suma doce saldos');
$check($r['selected']['annual']===275.&&count(array_filter($r['selected']['months'],static fn($v)=>$v===275.))===12,'Crecimiento del saldo se aplica una vez sin dividir entre doce');
$check($r['coverage'][2023]['annual']===null,'Sin diciembre no presenta saldo anual inventado');
$manual=F::defaults(2026);$manual['records']['2026-11']['value']=10;
try{H::fill($manual,$source);throw new RuntimeException('Mezcló saldos con facturación');}catch(InvalidArgumentException $e){$check(true,'Impide mezcla de naturalezas');}
$check(H::fill(F::defaults(2026),[])['plan']['basis']==='billing','Sin fuente no cambia naturaleza');
if($config=getenv('CARTERA_TEST_DB_CONFIG')){
    $c=json_decode(file_get_contents($config),true,512,JSON_THROW_ON_ERROR);
    if($c['host']!=='127.0.0.1'||(int)$c['port']!==13317||$c['database']!=='cartera_payroll_test')throw new RuntimeException('Solo base aislada');
    $db=new mysqli($c['host'],$c['user'],$c['pass'],$c['database'],$c['port']);$db->set_charset('utf8mb4');$db->begin_transaction();
    try{
        $db->query("INSERT INTO cuentas_catalogo(area_id,cuenta_aux,nombre,activo) VALUES(98761,'13802001','Arrendatarios prueba',1) ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id)");$id=$db->insert_id;
        $db->query("INSERT INTO cuentas_proyeccion_mensual(catalogo_id,anio,mes,resultado,updated_at) VALUES($id,2034,1,100,'2034-01-01'),($id,2034,2,0,'2034-01-01'),($id,2034,3,200,'2034-01-01') ON DUPLICATE KEY UPDATE resultado=VALUES(resultado),updated_at=VALUES(updated_at)");
        $db->query("INSERT INTO finanzas_resultado_ausencias(catalogo_id,anio,mes,created_at) VALUES($id,2034,3,'2034-01-02')");
        $src=(new App\Repositories\IndicatorPeriodSourceRepository($db))->read(98761,2031,2034,'gerencial',true);
        $loaded=H::fill(F::defaults(2034),$src)['plan'];
        $check($loaded['records']['2034-01']['value']===100.&&$loaded['records']['2034-02']['value']===0.,'SQL trae resultados reales y cero');
        $check($loaded['records']['2034-03']['value']===null,'SQL respeta ausencia declarada');
        $repo=new App\Repositories\BillingForecastRepository($db);$latest=$repo->versions(98761,2034);$id=$repo->append(98761,2034,$loaded,F::calculate($loaded),(int)($latest[0]['id']??0),false);
        $saved=$repo->versions(98761,2034)[0]['plan'];$check($saved==$loaded,'Persistencia conserva fuente, valores y observaciones');
    }finally{$db->rollback();}
}
echo "OK: $n comprobaciones de fuente 1380, ceros, ausencias, edición y pronósticos de saldos.\n";

