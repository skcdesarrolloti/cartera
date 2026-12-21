<?php
declare(strict_types=1);
require __DIR__.'/../app/autoload.php';
use App\Services\MarketOrigins;

function checkOrigins(bool $condition):void {
    if(!$condition)throw new RuntimeException('Falló la conciliación de procedencias');
}
$q=MarketOrigins::queries(2026,11,11);
checkOrigins(count($q)===9 && $q['prior_rent']['year']===2025 && $q['new_rent']['month_from']===11);
checkOrigins(MarketOrigins::queries(2026,12,11)===[]);
checkOrigins(MarketOrigins::queries(2026,0,11)['new_sale']['month_to']===11);
$source=[];
foreach($q as $key=>$query){
    $origin=['categoria'=>'Referido','total'=>isset($query['estado'])?1:2];
    $source[$key]=['total_year'=>$origin['total'],'por_categoria'=>[['categoria'=>$query['categoria']]],
        'por_procedencia'=>[$origin],'por_procedencia_por_mes'=>[$origin+['month'=>11]]];
}
$groups=MarketOrigins::build($source,11,11);
checkOrigins(array_column($groups,'total')===[4,2]&&array_column($groups,'linked')===[2,1]);
checkOrigins($groups['Arriendo y mixtos']['referrals']===4);
$source['new_mixed']['por_procedencia_por_mes'][0]['month']=10;
unset($source['prior_sale']);
$filtered=MarketOrigins::build($source,11,11);
checkOrigins(array_keys($filtered)===['Solo venta']&&$filtered['Solo venta']['previous']===null);
echo "Procedencias OK\n";
