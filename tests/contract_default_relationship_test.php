<?php
declare(strict_types=1);
require __DIR__.'/../app/autoload.php';
use App\Services\ContractDefaultRelationshipService as S;
$checks=0;$check=static function(bool $ok,string $message)use(&$checks){if(!$ok)throw new RuntimeException($message);$checks++;};
$rows=[];$add=static function(int $year,int $month,string $name,mixed $value)use(&$rows){$rows[]=['periodo_anio'=>$year,'periodo_mes'=>$month,'indicador'=>$name,'resultado'=>$value];};
foreach([[2026,10,1000,10],[2026,11,3000,90],[2026,12,2000,0],[2025,12,1000,0],[2024,1,0,100]]as[$y,$m,$b,$i]){$add($y,$m,'Facturacion Arrendatarios',$b);$add($y,$m,'Ingresos por Incumplimiento de Contrato',$i);}
$add(2026,9,'Facturacion Arrendatarios',1000);
$records=['2026-10'=>['kind'=>'real','value'=>15],'2026-11'=>['kind'=>'estimate','value'=>90]];
$original=serialize([$rows,$records]);$r=S::analyze($rows,$records,2026,11,20000);
$check(count($r['pairs'])===3,'Open December, missing numerator and zero denominator excluded');
$check(abs($r['annual'][2026]['ratio']-2.5)<1e-9,'Ratio is weighted by billing, not mean of monthly percentages');
$check($r['annual'][2026]['projection']===500.,'Annual projection applies coefficient once');
$check($r['annual'][2026]['difference']===null,'Estimated accounting values cannot reconcile actual indicators');
$check($r['annual'][2025]['ratio']===0.,'A closed actual zero numerator is valid');
$check($original===serialize([$rows,$records]),'Analysis cannot mutate sources');
$records['2026-11']=['kind'=>'real','value'=>95];$r=S::analyze($rows,$records,2026,11,null);
$check($r['annual'][2026]['difference']===10.,'Distinct accounting and management sources are compared');
$check($r['annual'][2026]['projection']===null,'Missing approved billing remains pending');
$check(S::analyze([],[],2026,11,100)['annual']===[],'Missing history is not fabricated');
$future=S::analyze($rows,$records,2027,0,null,'2026-11');
$check(!isset($future['pairs']['2026-12']),'Projecting 2028 must still exclude open December 2026');
$check(abs($future['annual'][2026]['account_ratio']-2.75)<1e-9,'Accounting ratio remains distinct from the indicator ratio');
$check($future['annual'][2026]['months']===2,'Future planning does not invent 2027 actuals');
echo "$checks checks passed\n";
