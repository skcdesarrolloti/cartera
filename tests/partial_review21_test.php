<?php
require dirname(__DIR__).'/app/autoload.php';
use App\Services\MarketDemandProfile;
$d=['tipo_inmueble'=>'Casa','barrios_aceptados'=>['Manga','Centro'],'habitaciones'=>2,'estratos_aceptados'=>[3],'area_m2'=>90];
foreach([true,false] as $sales){
 $a=['id'=>7,'id_busqueda'=>'A','creada'=>'2026-11-03','responsable'=>['nombre'=>'A'],'demanda'=>$d];
 $b=['id'=>9,'creada'=>'2026-11-04','responsable'=>['nombre'=>'B'],'resultado_busqueda'=>['estado'=>'postergada']]+$a;
 $c=['id_busqueda'=>'C','demanda'=>[$sales?'precio_compra_maximo':'canon_tope'=>1500000]+$d]+$a;
 $rows=[$a,$c,$b];
 if(isset(MarketDemandProfile::profile($rows,$sales)['review21']))throw new Exception('Visible');
 $search=MarketDemandProfile::profile($rows,$sales,partialReview:true);
 if($search['levels']['partial']!==1||($search['review21']['B'][0]['state']??'')!=='later')throw new Exception('Clasificación');
 $h='htmlspecialchars';$label='Prueba';ob_start();require dirname(__DIR__).'/app/Views/finanzas/partials/parciales21.php';$html=ob_get_clean();
 if(!str_contains($html,'<td>9</td>')||str_contains($html,'<td>7</td>'))throw new Exception('Tarea');
}
echo "OK revisión parcial por línea y responsable\n";
