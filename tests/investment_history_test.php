<?php
declare(strict_types=1);
require __DIR__.'/../app/autoload.php';
use App\Services\{InvestmentBudgetService as S,InvestmentHistoryService as H,InvestmentDecisionService as D};
$n=0;$check=static function($ok,$msg)use(&$n){if(!$ok)throw new RuntimeException($msg);$n++;};
$fund=['id'=>'history-fund-01','type'=>'fiducia','entity'=>'Aval','reference'=>'001','capital'=>13008893.66,'start'=>'2027-01-01','balance_date'=>'2026-10-31','method'=>'rate','rate_pct'=>9.03,'rate_unit'=>'ea','fee_monthly'=>0,'fee_included'=>true,'fund_fee_ea'=>1.5,'accumulate'=>true,'return_capital'=>false];
$bank=['id'=>'history-bank-01','type'=>'cdt','entity'=>'Ban100','reference'=>'541200','capital'=>8700000.,'start'=>'2026-04-27','maturity'=>'2027-04-27','method'=>'certificate','certified_interest'=>1104900.,'rate_pct'=>12.7,'frequency'=>'maturity','retention_mode'=>'percent','retention_pct'=>4,'fee_monthly'=>0];
$p=S::validate(['year'=>2027,'instruments'=>[$fund,$bank]],2027);$before=S::calculate($p);$h=H::validate(['year'=>2026,'instruments'=>[$fund['id']=>['months'=>[10=>['statement_income'=>95173.51,'statement_opening'=>12913720.15,'statement_closing'=>13008893.66,'support'=>'Extracto octubre 2026']]]]],2026,$p['instruments']);
$source=[2026=>[7=>['42100503'=>['value'=>9964410.92]],10=>['42100503'=>['value'=>0.]],12=>['42100503'=>['value'=>0.]]]];$c=H::calculate($h,$source,$p,'2026-11');
$check($c['months'][7]['unassigned']===9964410.92,'July remains unassigned, never distributed without auxiliary');
$check($c['months'][10]['support_known']===95173.51&&$c['months'][10]['book_known']===null,'Documented return is separate from accounting attribution');
$check($c['instruments'][$fund['id']][10]['difference']===null,'Partial sources never claim reconciliation');
$check(abs($c['instruments'][$fund['id']][10]['period_pct']-.7369953)<.000001,'Monthly realized yield from statement opening');
$check($c['months'][12]['pyg']===null&&!$c['months'][12]['closed'],'December placeholder is not a real zero');
$check(abs(array_sum(array_column($c['instruments'][$bank['id']],'estimated_income'))-739333.3)<.01,'Bank 2026 accrual estimate is separated from 2027');
$check($h['instruments'][$bank['id']]['months'][11]['book_income']===null,'Estimated bank schedule never fills actual accounting fields');
$v=&$h['instruments'][$fund['id']]['months'][10];$v['book_income']=100000.;$v['book_fee']=4826.49;$v['presentation']='gross';$v['ledger_ref']='SIMI comprobante 123';$c=H::calculate($h,$source,$p,'2026-11');
$check($c['instruments'][$fund['id']][10]['difference']===0.,'Gross accounting normalized to net before matching statement');
$v['book_fee']=null;$c=H::calculate($h,$source,$p,'2026-11');$check($c['instruments'][$fund['id']][10]['difference']===null,'Unknown internal fee blocks gross/net reconciliation');
$v['ledger_ref']='';try{H::validate($h,2026,$p['instruments']);throw new RuntimeException('Missing source accepted');}catch(InvalidArgumentException){$n++;}
$check(S::calculate($p)===$before,'History calculation cannot change approved forecast');
$d=D::compare($p,$before);$check(abs($d['rows'][1]['rate']-12.7)<.00001&&$d['rows'][1]['maturity']==='2027-04-27','Comparable bank rate and contractual maturity');
echo "$n investment history checks passed\n";
