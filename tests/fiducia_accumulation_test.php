<?php
declare(strict_types=1);
require __DIR__.'/../app/autoload.php';
use App\Services\InvestmentBudgetService as S;
$n=0;$check=static function($ok,$msg)use(&$n){if(!$ok)throw new RuntimeException($msg);$n++;};
$row=['id'=>'fiducia-test-01','type'=>'fiducia','entity'=>'Aval','reference'=>'001','holder'=>'Empresa','capital'=>13008893.66,'balance_date'=>'2026-10-31','start'=>'2027-01-01','method'=>'rate','rate_pct'=>9.03,'rate_unit'=>'ea','frequency'=>'monthly','fee_monthly'=>0,'fee_included'=>true,'fund_fee_ea'=>1.5,'accumulate'=>true,'return_capital'=>false,'months'=>[]];
$p=S::validate(['year'=>2027,'instruments'=>[$row]],2027);$c=S::calculate($p,'2026-12-17');$a=$c['instruments'][$row['id']]['accumulation'];
$check(abs($a['opening']-13008893.66*pow(1.0903,61/365))<.02,'Opening includes exactly November and December bridge');
$check(abs($c['annual']['gross']-$a['opening']*.0903)<.06,'Only 2027 interest enters annual income');
$check(abs($a['closing']-$a['opening']-$c['annual']['gross'])<.01,'Monthly interest reconciles to closing balance');
$check($c['annual']['cash']===0.&&$c['annual']['fees']===0.,'No fictitious coupon and no second fund commission');
$check($a['months'][2]['opening']===$a['months'][1]['closing'],'Next month includes previous earnings');
$row['fee_monthly']=100.;try{S::validate(['year'=>2027,'instruments'=>[$row]],2027);throw new RuntimeException('Accepted duplicated fee');}catch(InvalidArgumentException){$n++;}
$row['fee_monthly']=0;$row['reinvestment']=['enabled'=>true];try{S::validate(['year'=>2027,'instruments'=>[$row]],2027);throw new RuntimeException('Accepted double reinvestment');}catch(InvalidArgumentException){$n++;}
$row['reinvestment']=[];$row['method']='variable';$row['historical_rates']=[11=>9.03,12=>9.03];$row['variable_rates']=array_fill(1,12,9.03);$v=S::calculate(S::validate(['year'=>2027,'instruments'=>[$row]],2027));$check(abs($v['annual']['gross']-$c['annual']['gross'])<.01,'Equal monthly EA assumptions equal constant EA');
$row['variable_rates'][5]=null;$v=S::calculate(S::validate(['year'=>2027,'instruments'=>[$row]],2027));$check($v['annual']['gross']===null&&$v['totals']['gross'][4]!==null&&$v['totals']['gross'][5]===null,'Missing future rate propagates pending without deleting prior months');
$row['method']='rate';$row['capital']=null;$v=S::calculate(S::validate(['year'=>2027,'instruments'=>[$row]],2027));$check($v['annual']['gross']===null,'Missing capital is pending');
echo "$n fiducia checks passed\n";
