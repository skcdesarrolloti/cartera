<?php
declare(strict_types=1);
require dirname(__DIR__).'/app/autoload.php';
use App\Services\{InterestBudgetService as Interest,FinancingDecisionService as Decision};
$checks=0;function check($ok,$label){global $checks;if(!$ok)throw new RuntimeException($label);$checks++;}
$request=['purpose'=>'equipment','description'=>'Compra de equipo de prueba','investment_cost'=>1500,'own_funds'=>300,'requested_amount'=>1200,'monthly_capacity'=>700,'max_term'=>36,'useful_life'=>36,'preferred_product'=>'any','priority'=>'cost','restrictions'=>'Revisar garantías','observations'=>'Ejemplo de decisión'];
$quotes=[['id'=>'short','name'=>'Dos meses','product_type'=>'equipment','balance'=>1200,'schedule_text'=>"2027-02-01;600;20\n2027-03-01;600;10",'upfront_cost'=>0,'monthly_cost'=>0],['id'=>'long','name'=>'Cuatro meses','product_type'=>'equipment','balance'=>1200,'schedule_text'=>"2027-02-01;300;20\n2027-03-01;300;15\n2027-04-01;300;10\n2027-05-01;300;5",'upfront_cost'=>0,'monthly_cost'=>0]];
$cfg=Interest::defaults(2027);$cfg['quotes']=$quotes;$cfg=Interest::validate($cfg);$quotes=$cfg['quotes'];
$d=Decision::analyze($request,$quotes,'2027-01-01');check($d['suggested_amount']===1200.,'Derives financing gap');check($d['recommended']==='short','Lowest nominal cost among feasible offers');check($d['rows'][0]['metrics']['cost']===30.&&$d['rows'][0]['metrics']['peak']===620.,'Exact full-term cost and monthly peak');
$request['monthly_capacity']=500;$d=Decision::analyze($request,$quotes,'2027-01-01');check($d['recommended']==='long'&&$d['rows'][0]['status']==='outside','Lower interest does not override cash capacity');
$request['monthly_capacity']=700;$request['priority']='payment';check(Decision::analyze($request,$quotes,'2027-01-01')['recommended']==='long','Can prioritize lower maximum monthly outflow');
$request['priority']='cost';$quotes[0]['upfront_cost']=100;check(Decision::analyze($request,$quotes,'2027-01-01')['recommended']==='long','Fees can reverse ranking');
$quotes[0]['upfront_cost']=null;$d=Decision::analyze($request,$quotes,'2027-01-01');check($d['rows'][0]['status']==='incomplete'&&$d['rows'][0]['metrics']['cost']===null,'Missing cost is not zero');
$quotes[0]['upfront_cost']=0;$quotes[1]['balance']=1300;check(Decision::analyze($request,$quotes,'2027-01-01')['recommended']!=='long','Different financing amounts cannot win a comparable ranking');$quotes[1]['balance']=1200;
$request['useful_life']=2;check(Decision::analyze($request,$quotes,'2027-01-01')['recommended']==='short','Rejects term beyond declared useful life');$request['useful_life']=36;
$request['max_term']=1;check(Decision::analyze($request,$quotes,'2027-01-01')['recommended']===null,'No default winner if all violate constraints');$request['max_term']=36;
$request['monthly_capacity']=0;check(Decision::analyze($request,$quotes,'2027-01-01')['recommended']===null,'Zero available cash does not support debt');$request['monthly_capacity']=700;
$quotes[0]['monthly_cost']=10;$d=Decision::analyze($request,$quotes,'2027-01-01');check($d['rows'][0]['metrics']['fees']===30.&&$d['rows'][0]['metrics']['total']===1260.,'Monthly costs from initiation through last due month without counting duplicated installments');
$d=Decision::analyze($request,$quotes,null);check($d['recommended']===null&&in_array('Fecha prevista de inicio',$d['missing'],true),'Does not guess funding date');
$cfg['loans_status']='none';$cfg['owners_status']='none';$cfg['selected_quote']='none';$cfg['financing_request']=$request;$cfg['quotes']=$quotes;$r=Interest::calculate(Interest::validate($cfg));check($r['annual']===0.&&$r['financing_review']['recommended']===null,'Decision guide cannot select a loan or affect budget');
$quotes[0]['schedule_text']='2027-02-01;600;20';$d=Decision::analyze($request,$quotes,'2027-01-01');check($d['rows'][0]['status']==='incomplete','Incomplete amortization cannot win');
$quotes[0]=$cfg['quotes'][0];$quotes[0]['currency']='USD';check(Decision::analyze($request,$quotes,'2027-01-01')['rows'][0]['status']==='incomplete','Cannot compare dollar amounts as pesos');
echo "OK: $checks comprobaciones de necesidad, costos, capacidad, plazos y recomendación.\n";
