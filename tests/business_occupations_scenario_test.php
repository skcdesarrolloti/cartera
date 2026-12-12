<?php
declare(strict_types=1);
use App\Services\{BusinessCommercialGapService as Gap,BillingSeasonalityService as Season};
require __DIR__.'/business_commercial_gap_test.php';
$c['flows']['entries']['seasonality']=['weights'=>$weights,'years'=>[2023,2024,2025]];
$c['flows']['exits']['recommended']=null;
$c['flows']['exits']['selected']['label']='Meta de salidas previamente guardada';
$before=json_encode([$c,$billing]);
$b=$billing;$b['target']=$b['reference']+890733624.71;$b['target_months']=Season::allocate($b['target'],$weights);
$r=Gap::calculate($c,$b,'occupations',['average_canon'=>2000000.]);
$check($r['available']&&$r['covered'],'No requiere un modelo de desocupaciones');
$check($r['occupations']['initial_count']===75,'Aproximación de seis meses: 75 adicionales');
$check($r['selected']['entries']['count']==$c['flows']['entries']['models']['model']['count']+$r['additional_entries'],'Normal más adicionales una sola vez');
$check($r['selected']['exits']===$c['flows']['exits']['selected'],'Conserva exactamente la selección de desocupaciones');
$check($r['avoided_exits']===0,'No incluye retención');
$check($r['occupations']['canon']===2000000.,'Canon explícito independiente del modelo');
$check(count($r['comparison'])===1&&!isset($r['comparison']['exits']),'Solo compara ocupaciones');
$check(json_encode([$c,$billing])===$before,'No modifica fuentes, presupuesto ni configuración original');
$sum=0.;$active=0;
foreach($r['months']as$m=>$row){$extra=$row['additional_entries'];$check(is_int($extra)&&$extra>=0,'Adicionales enteros');$sum+=($active+$extra/2)*2000000;$active+=$extra;$check(abs($row['entries_contribution']-($active-$extra/2)*2000000)<.01,'Valora cohortes desde su mes de ingreso');$check($row['retention_contribution']===0.&&$row['price_contribution']===0.,'Sin mezcla de acciones');}
$check(abs($sum-$r['contribution'])<.01,'Doce aportes cuadran con el total');
$check(abs($r['explained']-($b['reference']+$sum))<.01,'Solo agrega esfuerzo al pronóstico financiero');
$c['flows']['entries']['seasonality']['weights']=array_fill(1,12,0.);$c['flows']['entries']['seasonality']['weights'][12]=1.;
$late=Gap::calculate($c,$b,'occupations',['average_canon'=>2000000.]);
$check($late['additional_entries']===891&&$late['occupations']['effective_months']===.5,'Un calendario tardío exige más que 75');
$check($late['months'][1]['additional_entries']===0&&$late['months'][12]['entries_contribution']===891000000.,'Respeta estacionalidad y medio mes de diciembre');
$b['target']=$b['reference'];$b['target_months']=$b['reference_months'];$zero=Gap::calculate($c,$b,'occupations',['average_canon'=>2000000.]);
$check($zero['additional_entries']===0&&$zero['contribution']===0.,'Brecha cero no inventa esfuerzo');
echo "OK: $checks comprobaciones incluyendo escenario exclusivo de ocupaciones.\n";
