<?php
declare(strict_types=1);
require __DIR__.'/../app/autoload.php';
use App\Services\DiscardGoals;
$base=__DIR__.'/../app/Data/';
$rows=json_decode(file_get_contents($base.'descartes-2026-12-30.json'),true,512,JSON_THROW_ON_ERROR);
$pp=json_decode(file_get_contents($base.'proppit-2026-12-30.json'),true,512,JSON_THROW_ON_ERROR);
$expected=['arriendo'=>[[2057,1464,6,12],[192,111,3,6],[485,422,1,10]],
           'venta'=>[[384,276,5,12],[149,109,1,4],[168,147,0,6]]];
foreach($expected as $line=>$cases){
    $limit=DiscardGoals::get([],$line)['rate'];
    $rows[$line][]=$pp[$line];
    foreach($cases as $portal=>$case){
        $calls=$discard=array_fill(1,12,0);
        $seen=[];
        foreach($rows[$line][$portal] as [$name,$months]){
            foreach($months as [$m,$n,$d]){
                if(isset($seen[$name][$m])||$m<1||$m>12||$d<0||$n<$d)throw new RuntimeException($name);
                $seen[$name][$m]=true;
                $calls[$m]+=$n;
                $discard[$m]+=$d;
            }
        }
        $eligible=array_filter($calls,fn($n)=>$n>=10);
        $passed=array_filter($eligible,fn($n,$m)=>100*$discard[$m]<=$limit*$n,ARRAY_FILTER_USE_BOTH);
        if([array_sum($calls),array_sum($discard),count($passed),count($eligible)]!==$case)throw new RuntimeException("$line $portal");
    }
}
echo "OK corte mensual · tres portales y dos operaciones\n";
