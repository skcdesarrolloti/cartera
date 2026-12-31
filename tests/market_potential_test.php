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
$base24=\App\Services\MarketLeaseBaseline::ROWS;
check24(count($base24)===153 && max(array_column($base24,6))===11);
$apt24=array_filter($base24,fn($r)=>$r[1]==='Apartamento'&&$r[7]==='Vivienda');
$counts24=array_count_values(array_column($apt24,2));
ksort($counts24);
check24($counts24===[2=>5,3=>52,4=>21,5=>10,6=>4]);
check24(!isset(\App\Services\MarketPilot::goals('venta')['share_1']));
$levels24=\App\Services\MarketPilot::goals('arriendo');
$levels24['daysHigh_3']=90;
try{\App\Services\MarketPilot::goals('arriendo',array_map('strval',$levels24));check24(false);}catch(InvalidArgumentException){}
// Empty periods must leave the following menu panels inside main.
$cut=12;$refMonth=11;$months=[1=>'Enero',12=>'Diciembre'];
$year=2027;
$m=0;
$range='Todo el año';
$h='htmlspecialchars';
$profile=[];
foreach([false,true] as $closed){
 foreach(['arriendo','venta'] as $line){
  $sales=$line==='venta';
  $refYear=2026;
  $refLabel='Enero a noviembre';
  $refQuery=['line'=>$line,'year'=>$refYear,'month'=>0];
  $canRoutes241=true;
  ob_start();
  require __DIR__.'/../app/Views/finanzas/partials/mercados_potencial.php';
  $html=ob_get_clean();
  check24(substr_count($html,'data-view243=')===6&&$plan243===2028&&$next243===1);
  check24(substr_count($html,'id="strategy24"')===1&&str_contains($html,'aria-controls="strategy24"'));
  check24(str_contains($html,'data-line="'.$line.'"')&&substr_count($html,'data-strategy="')===6);
  if(!$closed)check24(str_contains($html,'year=2026')&&str_contains($html,'routes241=1'));
  foreach(explode('</section>', $html) as $panel){
   check24(substr_count($panel,'<div')===substr_count($panel,'</div>'));
  }
 }
}
echo "OK controles, barrios alternativos, líneas y oferta mixta\n";
