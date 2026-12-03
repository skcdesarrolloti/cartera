<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require dirname(__DIR__).'/app/autoload.php';
use App\Services\{BudgetAccountGuidance as Guidance,BudgetAccountAnalysisService as Analysis};
// Cuentas de detalle observadas en el catálogo activo el 3 de diciembre de 2026.
$codes=require __DIR__.'/fixtures/budget_catalog_codes.php';
$checks=0;$check=static function(bool $ok,string $why)use(&$checks){if(!$ok)throw new RuntimeException($why);$checks++;};
$check(count($codes)===110&&count(array_unique($codes))===110,'Cobertura de todas las cuentas activas de detalle, sin repetidas');
$componentRows=[];
foreach($codes as $code){
    $g=Guidance::profile($code,'Cuenta '.$code);
    $check($g['specific'],'Guia propia, no solo fallback de familia, para '.$code);
    $check(isset(Analysis::METHODS[$g['method']]),'Metodo soportado '.$code);
    foreach(['scope','support','calculation','control','foundation','observations']as$field)$check(mb_strlen($g[$field])>20,'Contenido completo '.$field.' '.$code);
    $componentRows[]=['code'=>$code,'name'=>'Cuenta '.$code,'parent'=>false];
}
$g=Guidance::profile('51454002','ADECUACION AGENCIA');$check(str_contains($g['control'],'no coincide'),'Nombre y proyecto prevalecen frente a familia de transporte');
$check(str_contains(Guidance::profile('51209506','afiliacion a la lonja')['control'],'dos auxiliares'),'Alerta duplicidad de cuotas de lonja');
$check(str_contains(Guidance::profile('53050510','GRAVAMEN FINANCIERO')['scope'],'Gravamen'),'GMF no recibe solo guia generica de intereses');
$check(Guidance::profile('59999999','Nuevo gasto futuro')['specific']===false,'Nuevos auxiliares se identifican como guia de familia para revisar');
$actualSource=[2026=>[1=>['51103005'=>['value'=>120]],2=>['51103005'=>['value'=>0]]]];
$budgetYear=2027;$profile='gerencial';$selectedCategory=null;$previousActualError=false;$budgetPath='/variables';
$h=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');$link=static fn($path,$extra=[])=>$path.'?'.http_build_query($extra);
$original=$componentRows;ob_start();require dirname(__DIR__).'/app/Views/finanzas/partials/presupuesto_academia_catalogo.php';$html=ob_get_clean();
$check(substr_count($html,'class="border rounded p-3 mb-3 catalog-account-guide"')===110,'Todas las fichas renderizan sin omitir componentes');
$check(str_contains($html,'110 cuentas de detalle · 110 con guía específica.'),'Cobertura total visible');
$check(str_contains($html,'2/12 meses cargados')&&str_contains($html,'120,00 COP'),'Referencia real parcial visible y cero informado conserva cobertura');
$check(str_contains($html,'Ley 43 de 1990')&&str_contains($html,'Fundamento normativo explicado'),'Contable y nomina muestran articulos explicados');
$check(!str_contains($html,'type="submit"')&&!str_contains($html,'save_account_analysis'),'Documentacion no permite guardar importes');
$check($componentRows===$original,'Renderizar no modifica catalogo o importes');
echo "OK: $checks comprobaciones de cobertura de 110 cuentas y academia completa.\n";
