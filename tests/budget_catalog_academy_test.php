<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require dirname(__DIR__).'/app/autoload.php';
use App\Services\{BudgetAccountGuidance as Guidance,BudgetAccountAnalysisService as Analysis};
// Cuentas de detalle observadas en el catálogo activo el 3 de diciembre de 2026.
$codes=preg_split('/\s+/',trim('41301003 41550505 41550506 41559501 41559502 41559503 41559504 41559506 41559507 41559511 41559513 42100501 42100502 42100503 42101001 42106001 42359505 42505001 42553501 42950501 42958101
51050605 51051805 51052105 51052405 51052701 51053005 51053301 51053305 51053605 51053905 51055105 51056305 51056805 51056905 51057005 51057205 51058405 51059505 51100505 51102005 51102505 51103005 51103505 51109505 51150505 51151505 51154005 51201001 51209505 51209506 51209507 51251005 51302005 51350505 51350510 51351501 51352505 51353005 51353501 51353502 51354001 51355005 51356005 51357005 51359505 51359510 51400505 51401005 51401505 51409505 51451005 51452005 51454001 51454002 51501505 51550501 51551501 51551505 51559501 51600505 51602005 51603505 51603506 51603507 51651005 51950505 51950510 51951505 51952005 51952505 51953005 51953501 51955505 51956001 51956501 51956502 51959505 51959510 51959515 53152005 53152015 53952505 54050505 61300505
53050505 53050510 53051505 53052005 5305201'));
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
