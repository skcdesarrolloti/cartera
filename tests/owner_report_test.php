<?php
require __DIR__.'/../app/autoload.php';
use App\Services\{OwnerReport as R,OwnerReportPdf as Pdf,PromotionWatch as Watch};
$day='2026-12-22';
$input=['code'=>'108352','tipo'=>'Apartamento','barrio'=>'Crespo','mode'=>'arriendo','area'=>'360','habitaciones'=>'3','banos'=>'3','canon'=>'10000000','web'=>'si',
    'desde'=>'2026-08-13','last'=>'2026-08-13','due'=>'2026-11-11','casos'=>'1','postergados'=>'1','cotizaciones'=>'0','contratos'=>'0','destacados'=>'0','check'=>'1'];
$u=['estado_actual'=>'Público','modalidad'=>'mixta','codigo_inmueble'=>'10','ref'=>'ref1','promocion'=>['vence_revision'=>'2027-01-01']];
$list=R::catalog([$u,$u,['codigo_inmueble'=>'11','promocion'=>['vence_revision'=>'2027-01-02']]+$u,['codigo_inmueble'=>'']+$u],$day,Watch::rules());
if(count($list['rows'])!==1||$list['pending']!==1)throw new Exception('Corte o duplicados');
foreach([['code'=>'../../'],['check'=>''],['due'=>'2027-01-02'],['due'=>'2026-02-30'],['postergados'=>2],['desde'=>'2027-01-01']] as $bad){
    try{R::validate($bad+$input,$day,10);throw new Exception('Se aceptó un dato inválido');}
    catch(InvalidArgumentException){}
}
foreach([$input,['mode'=>'mixta','venta'=>'1500000000','due'=>'2027-01-01','portales'=>'3','leads'=>12,'toques'=>20,'visitas'=>4]+$input,
    ['mode'=>'venta','venta'=>'400000000','last'=>'','cotizaciones'=>'','casos'=>'','postergados'=>'','contratos'=>'']+$input] as $i=>$row){
    $pdf=Pdf::render(R::validate($row,$day,10));
    if(!str_starts_with($pdf,'%PDF')||!str_contains($pdf,'#108352')||($i===0&&!str_contains($pdf,'41 d'))||($i===1&&!str_contains($pdf,'10 d'))||($i===2&&!str_contains($pdf,'Sin dato')))throw new Exception('PDF');
    if(isset($argv[1]))file_put_contents($argv[1]."/report-$i.pdf",$pdf);
}
echo "PDF, filtros y validación OK\n";
$batch=R::importRows([$input,['code'=>'20','base'=>'publicacion','due'=>'2026-12-30']+$input],$day,10);
if(isset($batch[0]['casos'])||$batch[1]['base']!=='publicacion')throw new Exception('Campos del corte');
$data=R::combine($list,['rows'=>$batch,'day'=>$day]);
if(array_column($data['rows'],'code')!==['108352','20','10']||$data['fallback']!==2)throw new Exception('Orden de vencimiento');
$data=R::combine(['rows'=>[],'pending'=>0,'resolved'=>['20'=>true]],['rows'=>$batch,'day'=>$day]);
if(count($data['rows'])!==1)throw new Exception('Retiro de ficha renovada');
try{R::importRows([$input,$input],$day,10);throw new Exception('Repetido');}catch(InvalidArgumentException){}
echo "Corte provisional y orden OK\n";
$history=array_map(fn($r)=>['code'=>$r['code'],'advisor'=>'Nombre de prueba','last'=>$r['last'],'llamadas'=>5],$batch);
$saved=R::attachHistory(['rows'=>$batch,'day'=>$day],$history,$day);
$merged=R::combine($list,$saved);
$card=$merged['rows'][0];
if($card['llamadas']!==5||$card['advisor']!=='Nombre de prueba'||isset($card['leads']))throw new Exception('Historial mal atribuido');
$doc=Pdf::render(R::validate($card+['check'=>'1'],$day,10));
if(!str_contains($doc,'5 registros')||str_contains($doc,'Nombre de prueba'))throw new Exception('PDF de propietarios');
if(isset($argv[1]))file_put_contents($argv[1].'/history.pdf',$doc);
echo "Historial por código OK\n";
$inactive='Kathy Paulina Torres Rodriguez';
foreach([
    [null,'missing'],
    ['','missing'],
    [$inactive,'inactive'],
    [['nombre'=>$inactive,'vigente'=>true],'active'],
    [['nombre'=>'Prueba','vigente'=>false],'inactive'],
    [['nombre'=>'Otra prueba','activo'=>0],'inactive'],
    ['Alianza de prueba','unknown'],
] as [$assignment,$expected]){
    $api=R::catalog([['consultor_asignado'=>$assignment,'asesor_nombre'=>'Anterior']+$u],$day,Watch::rules());
    $result=R::combine($api,['history'=>['10'=>['advisor'=>'Anterior','last'=>'2020-01-01']]])['rows'][0];
    if($result['advisorStatus']!==$expected||$result['advisor']==='Anterior')throw new Exception('Vigencia incorrecta');
}
$history[0]['advisor']=$inactive;
$history[1]['advisor']=null;
$cut=R::attachHistory(['rows'=>$batch,'day'=>$day],$history,$day);
if(array_column(R::combine(['rows'=>[],'pending'=>0],$cut)['rows'],'advisorStatus')!==['inactive','missing'])throw new Exception('Alertas de corte provisional');
echo "Asignaciones y vigencia OK\n";
