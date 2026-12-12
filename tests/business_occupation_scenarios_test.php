<?php
declare(strict_types=1);
require dirname(__DIR__).'/app/autoload.php';
use App\Services\{BusinessOccupationScenarioService as S,BusinessCaptureValueService as Capture};
$n=0;$check=static function($v,$m)use(&$n){if(!$v)throw new RuntimeException($m);$n++;};
$billing=['version'=>10,'reference'=>18259368986.29,'target'=>19150102611.];$row=['name'=>'Escenario trimestral','date'=>'2026-12-12','notes'=>'Supuesto comercial, no ejecución real','count'=>75,'canon'=>2000000,'months'=>6];
$original=json_encode([$row,$billing]);$a=S::calculate(S::validate([$row]),$billing)[0];
$check($a['contribution']===900000000.&&$a['required_count']===75,'75 × 2 millones × seis meses');
$check($a['projection']===19159368986.29&&$a['remaining']===-9266375.29&&$a['covered'],'Proyección y margen frente a la meta');
$four=S::calculate(S::validate([array_replace($row,['months'=>4])]),$billing)[0];$check($four['contribution']===600000000.&&$four['required_count']===112&&!$four['covered'],'Cuatro meses reducen el aporte y aumentan negocios necesarios');
$higher=S::calculate(S::validate([array_replace($row,['canon'=>3000000])]),$billing)[0];$check($higher['contribution']===1350000000.&&$higher['required_count']===50,'Un canon mayor cambia la proyección');
$fraction=S::calculate(S::validate([array_replace($row,['months'=>5.98])]),$billing)[0];$check($fraction['contribution']===897000000.,'Promedio decimal reproduce la referencia del calendario');
$zero=S::calculate(S::validate([array_replace($row,['count'=>0])]),$billing)[0];$check($zero['contribution']===0.&&$zero['projection']===$billing['reference'],'Cero adicionales conserva solo la referencia');
$check(json_encode([$row,$billing])===$original,'No modifica meta, referencia ni observaciones');
$saved=Capture::validate(['basis'=>'average','average_canon'=>2000000,'scenarios'=>[$row],'scenarios_present'=>'1'],false);$check($saved['scenarios'][0]['notes']===$row['notes']&&$saved['scenarios'][0]['months']===6.,'Conserva supuestos y observaciones');
$empty=Capture::validate(['scenarios'=>[],'scenarios_present'=>'1'],false);$check($empty['scenarios_initialized']&&$empty['scenarios']===[],'Conserva eliminación explícita de escenarios');
foreach([['months'=>0],['months'=>13],['months'=>-1],['canon'=>0],['count'=>1.5],['count'=>-1],['date'=>'2026-02-30'],['canon'=>1e11,'count'=>1000000,'months'=>12]]as$bad){$failed=false;try{S::validate([array_replace($row,$bad)]);}catch(InvalidArgumentException){$failed=true;}$check($failed,'Rechaza supuesto inválido');}
echo "OK: $n comprobaciones de canon, meses, escenarios y conservación de la meta.\n";
