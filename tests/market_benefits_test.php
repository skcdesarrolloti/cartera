<?php
require __DIR__.'/../app/Services/MarketBenefits.php';
use App\Services\MarketBenefits;
$input=['name'=>'Rango','value'=>'Ficha','actors'=>['Propietarios activos','Nuevos propietarios'],'version'=>'0','line'=>'Ambos','state'=>'Borrador'];
$rows=MarketBenefits::save([],$input,1);
$id=array_key_first($rows);
$update=['id'=>$id,'state'=>'Archivado','version'=>'1']+$input;
$rows=MarketBenefits::save($rows,$update,2);
if(count($rows)!==1||$rows[$id]['state']!=='Archivado'||$rows[$id]['version']!==2)throw new Exception('edición');
foreach([$update,['actors'=>[]],['actors'=>['Otro']],['state'=>'Activo'],['start'=>'2027-02-29'],['quota'=>'0'],['cost'=>'-5']] as $bad){
    try{MarketBenefits::save($rows,$bad+$input,1);throw new Exception('Validación');}
    catch(InvalidArgumentException){}
}
$combo=MarketBenefits::save([],['actors'=>['Porteros','Captadores externos','Porteros']]+$input,1);
if(reset($combo)['actors']!==['Porteros','Captadores externos'])throw new Exception('Beneficio compartido');
echo "OK beneficios\n";
