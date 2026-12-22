<?php
require __DIR__.'/../app/autoload.php';
use App\Services\{MarketPotential as P,MarketDemandProfile as D,MarketUnmet};
function check24($v){if(!$v)throw new Exception('Revisar línea '.debug_backtrace()[0]['line']);}
$directory=['items'=>array_map(fn($name)=>['ciudad'=>'Cartagena','barrio'=>$name],['Manga','Crespo','Bosque','Manga'])];
$unit=['ref'=>'a','barrio'=>'Manga','modalidad'=>'mixta','situacion_al_corte'=>'disponible'];
$stock=['inmuebles'=>[$unit,$unit,['ref'=>'b','modalidad'=>'venta','barrio'=>'Crespo','situacion_al_corte'=>'incierto']]];
$task=['id_busqueda'=>'u','creada'=>'2026-01-01','demanda'=>['barrios_aceptados'=>['Manga','Crespo']]];
foreach([false,true] as $sales){
 $map=P::join(P::stock($directory,$stock,$sales),D::profile([$task,$task],$sales));
 check24(count($map['zones'])===3&&$map['linked']===1);
 check24(array_sum(array_column($map['zones'],'direct'))===2);
 check24(array_sum(array_column($map['zones'],'available'))===1);
 check24(array_sum(array_column($map['zones'],'uncertain'))===(int)$sales);
}
check24(P::stock([],$stock,true)===[]);
$rental=$unit+['canon'=>2400000,'precio_venta'=>400000000,'area_m2'=>80,'estrato'=>5,'amoblado'=>'No','tipo'=>'Apartamento'];
foreach([false,true] as $sale){
 $sample=P::stock($directory,['inmuebles'=>[$rental,$rental]],$sale);
 check24(count($sample['units'])===1&&$sample['units'][0]['rate']==($sale?5000000:30000));
 check24($sample['units'][0]['furniture']==='Sin amoblar'&&$sample['units'][0]['stratum']==='5');
 $defaults=\App\Services\MarketPilot::goals($sale?'venta':'arriendo');
 check24(isset($defaults['clients'])&&array_key_exists('uplift',$defaults)!==$sale);
 $input=array_map('strval',$defaults);
 $input['cost']='30000';
 check24(\App\Services\MarketPilot::goals($sale?'venta':'arriendo',$input)['cost']===30000);
 $input['conversion']='101';
 try{\App\Services\MarketPilot::goals($sale?'venta':'arriendo',$input);check24(false);}catch(InvalidArgumentException){}
}
check24(array_column(MarketUnmet::CONTROLS,1)===['100 %','100 %','Máximo 5 %']);
echo "OK controles, barrios alternativos, líneas y oferta mixta\n";
