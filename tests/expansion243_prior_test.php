<?php
namespace App\Services;
require 'app/autoload.php';
class ReportesApi {
public static function many($q,...$a){
 if($q["detail"]["month_from"]>1)return [];
 return ['detail'=>[json_encode(['paginacion'=>['total'=>1],'tema'=>'Arriendo','filas'=>[['id'=>123,'tema'=>'Arriendo','id_busqueda'=>'AB','creada'=>'2025-11-20','demanda'=>['barrios_aceptados'=>['Manga'],'tipo_inmueble'=>'Casa']]]]),200]];
}
public static function valid($x){return true;}
}
$r=Expansion243::demand('2025-12',false,true);
if($r['count']!==1||$r['signals'][0]['month']!=='2025-11')throw new \RuntimeException();
echo 'OK serie anual';
