<?php
require dirname(__DIR__).'/app/autoload.php';
use App\Services\SocialGoals454;
if(SocialGoals454::business(2027)!==['posts'=>2,'talks'=>2,'meetings'=>1])throw new RuntimeException();
try{SocialGoals454::business(2027,['posts'=>-1]);throw new RuntimeException();}catch(InvalidArgumentException){}
$mixRecords=$valueRecords=$rotationRecords=[];
$mayUpdate=$manager=$actor=1;
$csrf='test';$h='htmlspecialchars';$m=1;
foreach(['arriendo','venta'] as $line)foreach([2027,2028] as $year){
 $rates42=[$line=>['version'=>0,'values'=>['small'=>30,'medium'=>20,'large'=>15,'close'=>10]]];
 ob_start();
 require dirname(__DIR__).'/app/Views/finanzas/partials/objetivos163.php';
 $html=ob_get_clean();
 if(substr_count($html,'central163=1')!==($year===2027?4:1)||str_contains($html,'line='.($line==='venta'?'arriendo':'venta')))throw new RuntimeException('operación');
}
echo "OK metas por línea y vigencia\n";
