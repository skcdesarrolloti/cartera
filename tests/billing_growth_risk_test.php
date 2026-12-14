<?php
declare(strict_types=1);
require dirname(__DIR__).'/app/autoload.php';
use App\Services\BillingGrowthRiskService as Risk;
$n=0;$check=static function($v,$why)use(&$n){$n++;if(!$v)throw new RuntimeException($why);};
$a=['base_total'=>16652263140.,'base_estimated_months'=>1,'target'=>19150102611.,'nonoverlapping_annual_windows'=>2,'models'=>['sarima'=>['annual'=>18259368986.29,'annual_metrics'=>['bias'=>-966479940.99],'conditional_probability'=>['annual_sd'=>1000000000.,'coverage'=>['n'=>17,'inside80'=>8,'inside95'=>13]],'scenarios'=>[['annual'=>18000000000.],['annual'=>19000000000.]]]]];
$original=$a;$r=Risk::compare($a);$check($a===$original,'No modifica meta, históricos ni modelo');$check($r===Risk::compare($a),'Simulación reproducible');$check($r['status']==='conditional_not_validated'&&$r['nonoverlapping_windows']===2,'Conserva limitaciones sin certificar probabilidad');
$check(array_column($r['rows'],'additional_businesses_6_months')===[33,47,61,75],'Calcula esfuerzo para metas 12 a 15 sin cambiar canon ni meses');
$last=INF;foreach($r['rows']as$row){$check(abs($row['monte_carlo_pct']-$row['conditional_pct'])<1.,'Monte Carlo coincide con control analítico dentro de tolerancia de muestreo');$check($row['monte_carlo_pct']<=$last,'Menor meta no tiene menor probabilidad con sorteos comunes');$last=$row['monte_carlo_pct'];$check($row['bias_stress_pct']<$row['conditional_pct'],'Sesgo negativo se presenta como sensibilidad separada');$check($row['historical_n']===2,'No convierte simulaciones en tamaño de muestra histórica');}
$check($r['rows'][0]['target']===18650534716.8&&$r['rows'][3]['target']===19150102611.,'Metas en COP con redondeo de centavos');
$a['models']['sarima']['conditional_probability']['annual_sd']=null;$missing=Risk::compare($a);$check(!$missing['available']&&$missing['rows'][0]['monte_carlo_pct']===null,'Falta de dispersión no produce una probabilidad inventada');
$a['base_total']=null;$missing=Risk::compare($a);$check($missing['rows'][0]['target']===null&&$missing['rows'][0]['monte_carlo_pct']===null,'Base ausente permanece pendiente');
echo "OK: $n comprobaciones de sensibilidad de metas, Monte Carlo condicionado y no mutación.\n";
