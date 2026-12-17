<?php
declare(strict_types=1);
require __DIR__.'/../app/autoload.php';
use App\Services\InvestmentBudgetService as S;
$row=['id'=>'certificate-test-01','entity'=>'BANCIEN S.A.','reference'=>'541200','type'=>'cdt','capital'=>8700000.,'start'=>'2026-04-27','maturity'=>'2027-04-27','method'=>'certificate','frequency'=>'maturity','rate_pct'=>12.7,'rate_unit'=>'ea','certified_interest'=>1104900.,'retention_mode'=>'percent','retention_pct'=>4.,'retention_base_pct'=>100.,'fee_monthly'=>0,'return_capital'=>true,'months'=>[]];
$n=0;$check=static function($ok,$msg)use(&$n){if(!$ok)throw new RuntimeException($msg);$n++;};
$p=S::validate(['year'=>2027,'instruments'=>[$row]],2027);$c=S::calculate($p);$check($c['annual']['gross']===365566.70,'Only 2027 earned interest enters income');$check($c['annual']['cash']===1104900.,'Full certificate coupon is paid in April');$check($c['annual']['withholding']===44196.&&$c['annual']['net']===1060704.,'Documented withholding reconciles to certified net');$check($c['totals']['cash'][4]===1104900.&&$c['totals']['capital'][4]===8700000.,'Principal and coupon are distinct');$check($c['totals']['gross'][5]===0.,'No automatic renewal');
$p26=S::validate(['year'=>2026,'instruments'=>[$row]],2026);$c26=S::calculate($p26);$check(round($c26['annual']['gross']+$c['annual']['gross'],2)===1104900.,'Sum of year accruals equals certificate, no double counting');
$p['instruments'][0]['day_basis']=360;$check(S::calculate($p)['annual']['gross']===$c['annual']['gross'],'Certified amount is not changed by ambiguous day basis');
$row['certified_interest']=null;$check(S::calculate(S::validate(['year'=>2027,'instruments'=>[$row]],2027))['annual']['gross']===null,'Missing certified amount stays pending');
echo "$n certified-interest checks passed\n";
