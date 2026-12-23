<?php
declare(strict_types=1);
require __DIR__.'/../app/autoload.php';
use App\Services\MarketDemandTrend as T;
function series221(array $values):array{
    $months=array_combine(range(1,count($values)),$values);
    return ['mean'=>array_sum($values)/count($values),'series'=>array_map(fn($v)=>['n'=>$v],$months)];
}
$rent=T::compare(series221([161,147,159,160,186,172,201,123,157,149,121]),series221([149,112,178,125,135,144,134,99,124,129,100]));
$sale=T::compare(series221([20,33,29,29,20,19,31,44,36,36,34]),series221([41,48,64,54,55,54,37,25,27,30,9]));
$r=T::patterns($rent,[2025=>[1=>13,4=>11,10=>11],2026=>[1=>11,4=>10,10=>8]],2026);
$v=T::patterns($sale,[],2026);
if($r['high']!==[1,3,5,6,7]||$r['low']!==[2,8,9,10,11]||$r['review']!==[1,4,10]||$r['new']!==[4]||
   $v['high']!==[2]||$v['new']!==[7,8,9,10,11]||$v['fall']!==range(1,7)||$v['review'])throw new RuntimeException('Señales inconsistentes');
if(T::compare(series221([1,2]),series221([1]))||array_sum(array_column($rent,'delta'))!==307||array_sum(array_column($sale,'delta'))!==-113)throw new RuntimeException('Corte interanual');
echo "Estacionalidad de ambas líneas verificada\n";
