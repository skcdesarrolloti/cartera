<?php
declare(strict_types=1);
require __DIR__.'/../app/autoload.php';
use App\Services\AdvisorGrowth as Growth;
$check=static function($ok){if(!$ok)throw new RuntimeException('Error en el crecimiento por asesor');};
$team=[5=>['name'=>'A','targets'=>[14=>[4,6],9=>[2,3]],'history'=>[10,6,4,40]],
    900027001=>['name'=>'B','targets'=>[14=>[0,2],9=>[0,1]],'history'=>[100,50,40,700]]];
$src=[9=>['colocaciones'=>[
    ['year'=>2026,'month'=>1,'funcionario_id'=>5,'total'=>2,'canon'=>120],
    ['year'=>2026,'month'=>2,'funcionario_id'=>5,'total'=>1,'canon'=>90]
]],'exitDetail'=>['items'=>[
    ['month'=>1,'detalle'=>[['_ID'=>1,'id_empleado'=>5,'valor_canon'=>70]]],
    ['month'=>2,'detalle'=>[['_ID'=>2,'valor_canon'=>10]]]
]]];
$totals=[1=>[9=>2,'entryCop'=>120,50=>1,49=>70],2=>[9=>1,'entryCop'=>90,50=>1,49=>10]];
$rows=Growth::movements($src,$totals,$team,2026,2);
$check($rows[5]['running'][2]['net']===2.0&&$rows[5]['running'][2]['netCop']==140);
$check($rows[0]['months'][2]['net']===-1&&$rows[0]['running'][2]['netCop']==-10);
$check(!isset($rows[5]['months'][3]));
$totals[1][49]=100;
$check(!isset(Growth::movements($src,$totals,$team,2026,2)[5]['running'][2]['netCop']));
$plan=Growth::funnel($team,[],0,2027,0,0,[],[]);
$check(!$plan[900027001]['actual']&&$plan[5]['rates'][1]==[40,50]);
$check(Growth::funnel($team,[],0,2027,1,0,[],[])[900027001]['tasks']===0);
$check(array_sum(Growth::TASKS)===3091);
echo "Saldo, corte y tasas verificados\n";
$check($plan[5]['approved']===7&&$plan[5]['stages'][1][1]==70);
$check(Growth::consolidated($plan,[])['actual']['total']===10);
$parts=[0,0,0,0];
foreach([1,2] as $month){
    $monthly=Growth::consolidated(Growth::funnel($team,[],0,2027,$month,0,[],[]),[]);
    foreach(['tasks','studies','approved','deals'] as $i=>$field)$parts[$i]+=$monthly[$field];
}
$full=Growth::consolidated($plan,[]);
$check($parts===[$full['tasks'],$full['studies'],$full['approved'],$full['deals']]);
$check(Growth::approvals([128,72,53,651],217,102)===130);
$check(Growth::approvals([0,0,0,0],100,50)===null);
echo "Metas por etapa verificadas\n";
$annual=[5=>['history'=>[128,72,53,651]]];
$prevention=Growth::prevention($annual,[5=>['name'=>'A','studies'=>217,'approved'=>130,'deals'=>102]]);
$check($prevention[5]['reduce']===[7,1,6]);
$check($prevention[5]['expected']===[41,7,29]);
$observed=Growth::observations([], 'A', ['tasks'=>651,'total'=>128,'aprobados'=>72,'entregados'=>53],[],false);
$check($observed[0]['rates'][1]==56.25&&$observed[0]['actual']['tasks']===651);
