<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require dirname(__DIR__).'/app/Services/BudgetPreviousActualService.php';
use App\Services\BudgetPreviousActualService as Actual;
$checks=0;$check=static function(bool $ok,string $why)use(&$checks){if(!$ok)throw new RuntimeException($why);$checks++;};
$code='51103005';$source=[2026=>[1=>[$code=>['value'=>100]],2=>[$code=>['value'=>0]],3=>[$code=>['value'=>-10]],4=>['511030'=>['value'=>9999]],5=>['51102505'=>['value'=>9999]]],2025=>[1=>[$code=>['value'=>9999]]]];
$r=Actual::summarize($source,2026,$code);
$check($r['count']===3&&$r['known']===90.0,'Solo cuenta exacta y anio solicitado; reversos conservan signo');
$check($r['months'][2]===0.0&&$r['months'][4]===null,'Cero real no se confunde con ausencia o agrupadora');
$check($r['annual']===null,'Cobertura incompleta no fabrica anual ni extrapola');
$r=Actual::summarize([],2026,$code);$check($r['known']===null&&$r['count']===0,'Sin resultados no se presenta cero');
for($m=1;$m<=12;$m++)$source[2026][$m]=[$code=>['value'=>100.25]];
$r=Actual::summarize($source,2026,$code);$check($r['annual']===1203.0&&$r['count']===12,'Anual solo con doce meses disponibles');
$source[2026][12][$code]['value']=null;$check(Actual::summarize($source,2026,$code)['annual']===null,'Resultado null nunca completa cobertura');
echo "OK: $checks comprobaciones de referencia real anterior.\n";
