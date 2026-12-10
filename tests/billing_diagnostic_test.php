<?php
declare(strict_types=1);
require dirname(__DIR__).'/app/autoload.php';
use App\Services\BillingDiagnosticService as D;
$n=0;$check=static function($ok,$why)use(&$n){if(!$ok)throw new RuntimeException($why);$n++;};
$records=[];for($y=2022;$y<=2026;$y++)for($m=1;$m<=12;$m++)$records[sprintf('%d-%02d',$y,$m)]=['value'=>1000*pow(1.1,$y-2022)*(1+$m/20),'kind'=>'real'];
$original=$records;$d=D::build($records,2026);$check(count($d['series'])===60,'Cinco años sin comprimir fechas');$check($d['series'][10]['moving_average_12']===null&&$d['series'][11]['moving_average_12']!==null,'Promedio exige doce meses');$check($d['outliers']['status']==='insufficient_dispersion','Crecimiento constante no inventa señales');$check(count($d['outliers']['candidates'])===0,'Sin falsos atípicos con patrón estable');
foreach($d['years']as$y)$check(abs(array_sum($y['shares_pct'])-100)<1e-8,'Participaciones suman cien');
$records['2026-12']['kind']='estimate';$d=D::build($records,2026);$check($d['years'][2026]['estimated_months']===1&&$d['years'][2026]['total']!==null,'Cierre provisional completo');$check($d['series'][59]['moving_average_12']===null,'Estimado no participa en media real');$check($d['outliers']['pair_count']===47,'Estimado no participa en atípicos');
$records['2025-04']['value']=null;$records['2024-02']['value']=0.;$d=D::build($records,2026);$check($d['years'][2025]['total']===null&&$d['years'][2025]['shares_pct'][1]===null,'No total ni participación inventados');$check($d['series'][25]['value']===0.,'Cero real conserva su valor');$check($d['series'][39]['moving_average_12']===null,'Hueco no se comprime para media');
$records=$original;foreach($records as$date=>&$r)$r['value']*=1+((int)substr($date,5)%5)*.004*((int)substr($date,0,4)-2022);unset($r);$records['2024-06']['value']*=5;$before=$records;$d=D::build($records,2026);$dates=array_column($d['outliers']['candidates'],'date');$check(in_array('2024-06',$dates,true)&&in_array('2025-06',$dates,true),'Señala salto y base anterior extraordinaria');$check($records===$before&&$d['outliers']['excluded_count']===0,'Diagnóstico no altera ni excluye originales');
echo "OK: $n comprobaciones de gráficas y diagnóstico.\n";
