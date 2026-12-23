<?php
require __DIR__.'/../app/autoload.php';
use App\Services\MarketDemandProfile;
foreach([true,false] as $sales){
    $ad=['ref'=>'A','relacion'=>'consultado'];
    $base=['creada'=>'2026-02-02','medio'=>'Portal','id_cliente_anonimo'=>'stable-01','demanda'=>['anuncios_relacionados'=>[$ad,$ad,['ref'=>'B','relacion'=>'cotizado'],['ref'=>'C','relacion'=>'consultado']]]];
    $rows=[['id_busqueda'=>'1']+$base,['id_busqueda'=>'1','creada'=>'2026-01-01','medio'=>'Web']+$base,['id_busqueda'=>'2','medio_primer_contacto'=>'Web']+$base,['id_busqueda'=>'3','estado'=>['grupo'=>'excluida']]+$base,['id_busqueda'=>'4','creada'=>'2026-02-01']];
    $b=MarketDemandProfile::profile($rows,$sales,null,['A'=>['tipo'=>'Casa','barrio'=>'Centro'],'B'=>[]],[])['behavior'];
    $data=MarketDemandProfile::profile($rows,$sales,null,[
        'A'=>['tipo'=>'Casa','barrio'=>'Centro'],'B'=>['barrio'=>'Manga'],'C'=>['barrio'=>'CENTRO']
    ],[])['behavior']['concentration'];
    if(count($data)!==1||$data[0]['total']!==2||$data[0]['units']!==2||$data[0]['ties']!==2||$data[0]['n']!==2)
        throw new RuntimeException('Error al contar búsquedas del barrio y anuncios empatados');
    if($b['identified']!==2||$b['people']!==1||$b['repeated']!==1||$b['linked']!==2||$b['properties']!==1||$b['list'][0]['n']!==2||$b['media']['Web']!==['first'=>1,'task'=>1]||$b['media']['Sin dato']['task']!==1||str_contains(json_encode($b),'stable-01'))throw new RuntimeException('Error de deduplicación');
}
echo "Comportamiento verificado en ambas líneas\n";

$stock=['corte'=>['fecha'=>'2026-01-31','ventana_desde'=>'2026-01-01'],'inmuebles'=>[]];
foreach([['i_a','123',null],['i_b','234','235'],['i_c',null,456],['i_d','777',null],['i_e','777',null],['i_f','i_f',null]] as [$ref,$code,$promo]){
    $stock['inmuebles'][]=['ref'=>$ref,'codigo_inmueble'=>$code,'promocion'=>['codigo'=>$promo],'modalidad'=>'mixta','barrio'=>'Centro'];
}
$index=App\Services\MarketDemandAttributes::index($stock,'2026-01-01','2026-01-31',false);
if(array_column($index,'codigo_inmueble')!==['123','456'])throw new RuntimeException('Código ambiguo');
$ad=['demanda'=>['anuncios_relacionados'=>[['ref'=>'i_a','relacion'=>'consultado']]]];
$codes=App\Services\MarketBehavior::summarize([[$ad],[$ad]],$index);
if($codes['concentration'][0]['code']!=='123'||$codes['list'][0]['code']!=='123')throw new RuntimeException('Código comercial');

foreach([false,true] as $sale){
    $sample=[];
    for($j=1;$j<=1736;$j++){
        $sample[]=['id_busqueda'=>$j,'creada'=>sprintf('2026-%02d-05',1+$j%11),'estado'=>['grupo'=>$j%2?'perdida':'postergada']];
    }
    $sample[]=['id_busqueda'=>1,'creada'=>'2026-11-29','estado'=>['comercial'=>$sale?'Vendido':'Entregado']];
    $sample[]=['id_busqueda'=>1737,'creada'=>'2026-11-30','estado'=>['grupo'=>'excluida']];
    $short=MarketDemandProfile::comparisonVolume($sample,$sale);
    $full=MarketDemandProfile::profile($sample,$sale);
    $summary=static fn($s)=>App\Services\MarketDemandTrend::summarize($s,2026,1,11);
    if($short['count']!==1736||count($short['crosses'])!==11||$summary($short)!=$summary($full))
        throw new RuntimeException('Diferencia en la comparación anual');
}

foreach([false,true] as $sales){
    $win=['estado'=>['comercial'=>$sales?'Vendido':'Entregado']];
    $sample=[
        ['creada'=>'2026-01-02','id_busqueda'=>'a','medio'=>'Web']+$win,
        ['creada'=>'2026-01-01','id_busqueda'=>'a','medio'=>'Portal']+$win,
        ['creada'=>'2026-01-01','id_busqueda'=>'b','medio_primer_contacto'=>'Aviso']+$win,
        ['creada'=>'2026-01-01','id_busqueda'=>'c','medio_primer_contacto'=>'Aviso'],
        ['creada'=>'2026-01-02','id_busqueda'=>'c','medio_primer_contacto'=>'Web']+$win,
    ];
    $short=MarketDemandProfile::comparisonVolume($sample,$sales)['behavior'];
    $full=MarketDemandProfile::profile($sample,$sales,null,null,[])['behavior'];
    if($short['wins']!==$full['wins']||$short['wins']['Portal']['task']!==1||$short['wins']['Aviso']['first']!==1
        ||$short['wins']['Por conciliar']['task']!==1||count($short['wins'])!==3)throw new RuntimeException('Medios por búsqueda');
}

$catalog=['A'=>['codigo_inmueble'=>'111','barrio'=>'Centro','tipo'=>'Local'],'B'=>['codigo_inmueble'=>'222','barrio'=>'Centro'],'C'=>['codigo_inmueble'=>'333']];
$ad=['ref'=>'A','relacion'=>'consultado'];
$one=['medio_primer_contacto'=>'Web','demanda'=>['anuncios_relacionados'=>[$ad,$ad,['ref'=>'B','relacion'=>'cotizado']]]];
$two=['demanda'=>['anuncios_relacionados'=>[$ad,['ref'=>'B','relacion'=>'consultado']]]];
$lookup=App\Services\MarketBehavior::summarize([[$one,$one],[$two]],$catalog)['lookup'];
if(array_slice($lookup['111'],2,7)!==[2,2,2,1,1,'Web',1]||$lookup['222'][2]!==1||$lookup['333'][2]!==0)
    throw new RuntimeException('Consulta por código y atribución');

$u225=['intervalos'=>[['inicio'=>'2026-01-03','fin'=>'2026-01-10','motivo_fin'=>'Arrendado'],['inicio'=>'2026-01-11','fin'=>'2026-02-01','motivo_fin'=>'Arrendado']]];
$hist=App\Services\MarketBehavior::history($u225,'2026-01-01','2026-01-31',false);
if($hist['days']!==7||App\Services\MarketBehavior::history($u225,'2026-01-01','2026-01-31',true))throw new RuntimeException('Corte de vitrina');
$one['creada']='2026-01-05';
$catalog['A']['history225']=$hist;
$d=App\Services\MarketBehavior::summarize([[$one,$one]],$catalog,false,['Postergadas'])['lookup']['111'];
if($d[14]['delay']!==5||$d[15]!==['Postergadas'=>1])throw new RuntimeException('Resultado de búsqueda por código');

$one['creada']='2026-01-01';
$d=App\Services\MarketBehavior::summarize([[$one]],$catalog,false)['lookup']['111'][14];
if($d['before']!==1||$d['inside']!==0||isset($d['delay']))throw new RuntimeException('Consulta previa al ciclo');
