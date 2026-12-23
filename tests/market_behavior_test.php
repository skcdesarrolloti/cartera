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
