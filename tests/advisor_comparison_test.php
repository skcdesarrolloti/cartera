<?php
declare(strict_types=1);
require __DIR__.'/../app/autoload.php';
use App\Services\AdvisorComparison;

$base=['id_area'=>1,'id_empleado'=>5,'id_tipo'=>9,'tipo_valor'=>'cantidad'];
$budgets=[['month'=>1,'cantidad'=>3]+$base,['month'=>2,'cantidad'=>5]+$base];
$team=[5=>['name'=>'A']];
$events=['year'=>2026,'funcionario_id'=>5];
$sources=[
    9=>['colocaciones'=>[
        ['month'=>1,'total'=>1,'canon'=>3]+$events,
        ['month'=>1,'total'=>2,'canon'=>6]+$events,
        ['month'=>2,'total'=>1,'canon'=>5]+$events,
        ['month'=>3,'total'=>12,'canon'=>38]+$events
    ],'embudo_medio'=>[
        ['month'=>1,'tareas'=>5,'con_estudio'=>3]+$events,
        ['month'=>2,'tareas'=>15,'con_estudio'=>1]+$events
    ]],
    14=>['por_funcionario'=>[['id_empleado'=>5,'total'=>12,'entregados'=>5]]],
    'open'=>['por_funcionario'=>[['id_empleado'=>5,'total'=>2,'entregados'=>1]]],
    'selected'=>['por_funcionario'=>[['id_empleado'=>5,'total'=>8,'entregados'=>3]]]
];
$results=[1=>[9=>3,'entryCop'=>9,'tasks'=>5,'linked'=>3,'total'=>2,'entregados'=>1],
          2=>[9=>1,'entryCop'=>5,'tasks'=>15,'linked'=>1,'total'=>8,'entregados'=>3]];
$check=static function($ok){if(!$ok)throw new RuntimeException('Comparativo incorrecto');};
$year=AdvisorComparison::build($sources,$results,$budgets,$team,2026,0,2)[5];
$check($year['actual']['entryCop']===14&&array_slice($year['rates'],0,4)==[50,20,40,2]);
$month=AdvisorComparison::build($sources,$results,$budgets,$team,2026,2,2)[5];
$check($month['rates'][2]===37.5&&$month['rates'][0]==20);
$plan=AdvisorComparison::build([],[],$budgets,$team,2027,0,0)[5];
$check($plan['plan'][9]===8&&!$plan['actual']&&$plan['rates'][0]===null);
unset($sources['open']);
$check(AdvisorComparison::build($sources,$results,$budgets,$team,2026,0,2)[5]['rates'][2]===null);
echo "Comparación por asesor verificada\n";
