<?php
declare(strict_types=1);
require __DIR__.'/../app/autoload.php';
use App\Services\MarketOrigins;

function checkOrigins(bool $condition):void {
    if(!$condition)throw new RuntimeException('Falló la conciliación de procedencias');
}
$q=MarketOrigins::queries(2026,11,11);
checkOrigins(count($q)===10 && $q['prior_rent']['year']===2025 && $q['new_rent']['month_from']===11);
checkOrigins(MarketOrigins::queries(2026,12,11)===[]);
checkOrigins(MarketOrigins::queries(2026,0,11)['new_sale']['month_to']===11);
$source=[];
foreach($q as $key=>$query){
    $origin=['categoria'=>'Referido','total'=>isset($query['estado'])?1:2];
    $source[$key]=['por_funcionario'=>[['func_id'=>5,'funcionario'=>'Persona propia','total'=>$origin['total']]],'total_year'=>$origin['total'],'por_categoria'=>[['categoria'=>$query['categoria']]],
        'por_procedencia'=>[$origin],'por_procedencia_por_mes'=>[$origin+['month'=>11]]];
}
$closed331=['lineas'=>[['linea'=>'venta','total'=>['negocios'=>2]]],'negocios'=>[]];
foreach([['a','propia'],['a','propia'],['b','externa']] as [$code331,$broker331]){
    $closed331['negocios'][]=['id_negocio'=>$code331,'intermediacion'=>$broker331,'confirmada'=>true,'linea'=>'venta','fecha_ejecucion'=>'2026-11-03'];
}
$comparison331=MarketOrigins::comparison($source+['deals'=>$closed331],11,11,2026);
checkOrigins($comparison331['deals']['venta']===['count'=>1,'complete'=>true]);
checkOrigins(!isset($comparison331['deals']['arriendo']));
$groups=MarketOrigins::build($source,11,11);
checkOrigins($groups['rent']['totals']===[2,2,1,null]&&$groups['sale']['totals']===[2,2,null,1]);
checkOrigins($groups['mixed']['totals']===[2,2,1,1]);
checkOrigins($groups['mixed']['staff'][5]===[2,2,1,1]);
$auth=['ok'=>true,'id_empleado'=>5,'cargo'=>'Consultor de Arriendo'];
checkOrigins(MarketOrigins::scope($auth,0)===null&&MarketOrigins::scope($auth,5)===5);
checkOrigins(MarketOrigins::scope($auth,1508)===null&&MarketOrigins::scope([],0)===null);
checkOrigins(MarketOrigins::scope(['ok'=>true,'id_empleado'=>2997,'cargo'=>'Consultor de Venta'],5)===null);
checkOrigins(MarketOrigins::scope(['ok'=>true,'id_empleado'=>20,'cargo'=>'Mercadeo'],0)===0);
checkOrigins(count(array_filter(MarketOrigins::queries(2026,11,11,5),fn($r)=>$r['id_empleado']===5))===10);
$source['new_sale']['por_funcionario'][0]=['func_id'=>2997,'funcionario'=>'Persona ajena','total'=>2];
$person=5;$yr=2026;$period=11;$last=11;$partial=false;
$groups=MarketOrigins::build($source,11,11,5);
checkOrigins(!isset($groups['sale'])&&$groups['rent']['staff']===null);
ob_start();require __DIR__.'/../app/Views/finanzas/partials/captaciones_tabla.php';$html=ob_get_clean();
checkOrigins(str_contains($html,'Persona propia')&&!str_contains($html,'Persona ajena')&&!str_contains($html,'data-person'));
$source['new_mixed']['por_procedencia_por_mes'][0]['month']=10;
unset($source['prior_sale']);
$filtered=MarketOrigins::build($source,11,11);
checkOrigins(!isset($filtered['mixed'])&&$filtered['sale']['totals'][1]===null);
$source['state_rent']['por_funcionario'][0]['func_id']=1508;
checkOrigins(MarketOrigins::build($source,11,11,5)['rent']['totals'][2]===null);
$window=\App\Services\CaptureStrategy331::class;
checkOrigins($window::window(2028,0,new DateTimeImmutable('2027-12-29 12:00'))===[2027,11,true]);
checkOrigins($window::window(2028,0,new DateTimeImmutable('2028-01-15 12:00'))===[2027,12,true]);
checkOrigins($window::window(2028,0,new DateTimeImmutable('2028-06-10 12:00'))===[2028,5,true]);
checkOrigins($window::window(2028,6,new DateTimeImmutable('2028-06-10 12:00'))===[2028,5,false]);
checkOrigins($window::months(['por_procedencia_por_mes'=>[['categoria'=>'Por ruta','month'=>2,'total'=>4],['categoria'=>'Ruta','month'=>2,'total'=>8]]],0,3)[2]['Por ruta']===4);
$months=App\Services\CaptureStrategy331::months(['por_procedencia_por_mes'=>[['month'=>2,'categoria'=>'Club PPH','total'=>3]]],0,2);
checkOrigins($months[1]['Aviso']===0&&$months[2]['Club PPH']===3&&$months[2]['Captadores']===0);
echo "Procedencias y alcance individual OK\n";
