<?php
declare(strict_types=1);
require __DIR__.'/rental_provisional_payroll_test.php';
use App\Services\{MonthlyPayrollService as Payroll,PayrollMonthlyInputsService as Inputs,BudgetAccountMatrixService as Matrix};
foreach($monthly as &$saved){
    foreach(['general1','general2'] as $id){
        $person=$saved['plan']['people'][1];$person['id']=$id;$person['name']='Funcionario administrativo '.$id;$person['role']='Administración';$person['commission_amount']=null;$person['commission_pending']=true;
        $saved['plan']['people'][]=$person;
    }
    $saved['plan']=Payroll::validate($saved['plan'],$catalog);
}unset($saved);
$before=Payroll::calculate($monthly[2]['plan'],2027,2,$catalog,null,$salesSnap,$snapshot);
$targets=Inputs::prepare($monthly,1,$monthly[1]['id'],$monthly[1]['plan'],[2=>['general1'=>['commission'=>100000.]]],[2=>$monthly[2]['id']],2027,$catalog);
$after=Payroll::calculate($targets[2]['plan'],2027,2,$catalog,null,$salesSnap,$snapshot);
$check($after['components']['comisiones']['amount']===null,'Other employee commission stays pending');
$check(abs($after['components']['comisiones']['known']-$before['components']['comisiones']['known']-100000.)<.011,'Known commission increases immediately by entered amount');
$beforeLines=array_column($before['lines'],null,'id');$afterLines=array_column($after['lines'],null,'id');
$check($afterLines['general1']['components']['pension_empresa']-$beforeLines['general1']['components']['pension_empresa']===12000.,'Employer contribution recalculates automatically');
$check(abs($afterLines['general1']['components']['prima']-$beforeLines['general1']['components']['prima']-8333.33)<.011,'Benefits recalculate automatically');
foreach(['p1','p2'] as $id)$check($beforeLines[$id]['components']===$afterLines[$id]['components'],'Sales and rental employee preserved: '.$id);
$monthly[2]=['id'=>200,'plan'=>json_decode(json_encode($targets[2]['plan']),true)];
$matrix=(new Matrix)->build($catalog,[],$monthly,2027,[],['41559503'=>$salesSnap],$snapshot);
$row=$find($matrix,'51051805');
$check($row['total']['status']==='parcial'&&$row['months'][2]['value']===null,'Yellow partial state persists while other commissions are missing');
$check(abs($row['months'][2]['known']-$after['components']['comisiones']['known'])<.011,'Annual summary uses newly saved known commission');
$targets=Inputs::prepare($monthly,1,$monthly[1]['id'],$monthly[1]['plan'],[2=>['general2'=>['commission'=>200000.]]],[2=>200],2027,$catalog);
$last=Payroll::calculate($targets[2]['plan'],2027,2,$catalog,null,$salesSnap,$snapshot);
$check(abs($last['components']['comisiones']['amount']-$before['components']['comisiones']['known']-300000.)<.011,'Second employee completes month without duplicating first amount or sources');
echo "OK: all-staff commissions, incremental summary, persistent partial status, benefits and retained commercial sources.\n";
