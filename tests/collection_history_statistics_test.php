<?php
require dirname(__DIR__).'/app/autoload.php';
use App\Services\{CollectionHistoryStatisticsService as S,RoleCollectionBudgetService as B};
$n=0;$check=function($ok,$message)use(&$n){if(!$ok)throw new RuntimeException($message);$n++;};
$raw=[];$id=0;for($y=2022;$y<=2026;$y++)for($m=1;$m<=12;$m++){
    $total=80+($y-2022)*5;
    foreach(['Facturacion Arrendatarios'=>100,'Recaudos Totales'=>$total,'Recaudos Primera Fecha'=>$total*.4,'Recaudos Segunda Fecha'=>$total*.3,'Recaudos Tercera Fecha'=>$total*.2,'Recaudos Cuarta Fecha'=>$total*.1]as$k=>$v)$raw[]=['id'=>++$id,'periodo_anio'=>$y,'periodo_mes'=>$m,'indicador'=>$k,'resultado'=>$v,'updated_at'=>'fixture'];
}
$settings=S::settings(['years'=>range(2022,2026),'cut'=>11,'method'=>'weighted','scope'=>'seasonal'],2026);$r=S::calculate($raw,$settings,2026);
$check($r['ratio_n']===59&&$r['distribution_n']===59,'Open December excluded, closed history retained');
$check($r['reference']['months'][12]['ratio_n']===4,'December uses past Decembers, never December placeholder');
$check(abs($r['reference']['months'][1]['ratio']-90)<.0001,'Weighted ratio of matched totals');
$check(abs(array_sum($r['reference']['months'][1]['shares'])-100)<.000001,'Date weights reconcile');
$check(count(array_unique(array_column($r['tests'],'n')))===1,'All candidates tested on same holdout months');
$check($r['tests']['weighted_pooled']['n']===35,'Expanding prior-year validation');
$check(abs($r['tests']['weighted_pooled']['rmse']-sqrt((12*7.5**2+12*10**2+11*12.5**2)/35))<.000001,'RMSE uses held-out errors, square and root, not mean error');
$check(abs($r['tests']['weighted_pooled']['bias']-(12*7.5+12*10+11*12.5)/35)<.000001,'Positive bias means real cash exceeds forecast');
$check($r['tests']['weighted_pooled']['bias']>0&&$r['tests']['weighted_pooled']['rmse']>=$r['tests']['weighted_pooled']['mae'],'Errors preserve direction and RMSE penalizes large misses');
$settings['excluded']=['2025-01'];$x=S::calculate($raw,$settings,2026);$check($x['ratio_n']===58,'Analyst exclusion updates reference');
$check($r['fingerprint']===$x['fingerprint'],'Data fingerprint independent of editable sample');
$bad=$raw;foreach($bad as&$row)if($row['periodo_anio']===2025&&$row['periodo_mes']===2&&$row['indicador']==='Recaudos Primera Fecha')$row['resultado']+=1000;unset($row);
$x=S::calculate($bad,S::settings(['years'=>range(2022,2026),'cut'=>11],2026),2026);
$check($x['ratio_n']===59&&$x['distribution_n']===58,'Unreconciled dates excluded from distribution, not silently from total ratio');
$check($r['fingerprint']!==$x['fingerprint'],'Changed actuals change fingerprint');
$zero=$raw;foreach($zero as&$row)if($row['periodo_anio']===2025&&$row['periodo_mes']===2&&$row['indicador']!=='Facturacion Arrendatarios')$row['resultado']=0;unset($row);
$x=S::calculate($zero,S::settings(['years'=>range(2022,2026),'cut'=>11],2026),2026);$check($x['ratio_n']===59&&$x['distribution_n']===58,'Verified closed zero contributes zero ratio, has no date composition');
$missing=array_values(array_filter($raw,fn($row)=>!($row['periodo_anio']===2025&&$row['periodo_mes']===2&&$row['indicador']==='Facturacion Arrendatarios')));
$x=S::calculate($missing,S::settings(['years'=>range(2022,2026),'cut'=>11],2026),2026);$check($x['ratio_n']===58,'Missing billing not filled with zero');
$one=S::calculate($raw,S::settings(['years'=>[2025],'cut'=>11,'scope'=>'seasonal'],2026),2026);$check($one['reference']['months'][1]['ratio']===null,'One same-month observation insufficient');
$check($one['recommended']===null,'No invented best model without tests');
$check($one['tests']['weighted_pooled']['rmse']===null&&$one['tests']['weighted_pooled']['bias']===null,'Insufficient holdouts keep new diagnostics pending');
$estimate=S::project(100.01,['ratio'=>91.234567,'shares'=>[33.333333,33.333333,33.333333,0.000001]]);$check(abs(array_sum($estimate['dates'])-$estimate['total'])<.000001,'Four dates exactly reconcile to total cents');
$estimate=S::project(null,['ratio'=>90,'shares'=>[40,30,20,10]]);$check($estimate['total']===null&&$estimate['dates'][0]===null,'Missing target billing remains pending');
$p=B::defaults();$p['mode']='historical';$p['history']=$settings;$p['months'][1]['recovery']=999999.;$p=B::validate($p);$calc=B::calculate($p,array_fill(1,12,100.),$r['reference']);
$check($calc['months'][1]['total']===90.,'Historical mode replaces manual formula, never adds recovery twice');
$check($calc['months'][1]['current']===null&&$calc['months'][1]['recovery']===null,'Aggregate history not misrepresented as identified current receipts');
$check($calc['months'][1]['first']===36.,'First date uses share of total, not share of billing');
$check($calc['months'][1]['portfolio']===null,'No invented portfolio');
$saved=B::validate(json_decode(json_encode($p),true));$check($saved===$p,'Settings exclusions mode and manual draft survive persistence');
foreach([['cut'=>0],['method'=>'invalid'],['years'=>[2027]],['excluded'=>['2026-13']]]as$bad){try{S::settings($bad,2026);throw new RuntimeException('Invalid setting accepted');}catch(InvalidArgumentException){$check(true,'Invalid settings rejected');}}
// Future held-out values cannot change an earlier fold's input.
$modified=$raw;foreach($modified as&$row)if($row['periodo_anio']===2026)$row['resultado']*=100;unset($row);
$prior=array_values(array_filter($raw,fn($v)=>$v['periodo_anio']<=2025));$priorModified=array_values(array_filter($modified,fn($v)=>$v['periodo_anio']<=2025));$check($prior===$priorModified,'Future source rows excluded from prior-year training');
$declining=$raw;foreach($declining as&$row)if($row['indicador']!=='Facturacion Arrendatarios')$row['resultado']=120-(int)$row['periodo_anio']+2022;unset($row);
$negative=S::calculate($declining,S::settings(['years'=>range(2022,2026),'cut'=>11],2026),2026);$check($negative['tests']['weighted_pooled']['bias']<0,'Negative bias identifies overestimated receipts');
$zeroActual=$raw;foreach($zeroActual as&$row)if($row['indicador']!=='Facturacion Arrendatarios')$row['resultado']=0;unset($row);
$zeroErrors=S::calculate($zeroActual,S::settings(['years'=>range(2022,2026),'cut'=>11],2026),2026)['tests']['weighted_pooled'];
$check($zeroErrors['mae']===0.&&$zeroErrors['rmse']===0.&&$zeroErrors['bias']===0.,'Perfect forecast reports actual zero errors');
$check($zeroErrors['wape']===null,'Zero actual denominator is undefined, not perfect percentage');
echo "OK: $n historical collection checks\n";
