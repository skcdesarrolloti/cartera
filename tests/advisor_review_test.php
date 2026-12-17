<?php
declare(strict_types=1);
require __DIR__.'/../app/autoload.php';
use App\Services\{AdvisorReview as R,AdvisorMonthlyPdf};
function verifyReview(bool $condition):void{if(!$condition)throw new RuntimeException('Invalid review');}
$monthly=[123,164,187,170,141,171,180,108,185,135,176,84];
$channels=R::channels($monthly);
verifyReview(array_map('array_sum',$channels)===$monthly);
verifyReview(array_map('array_sum',array_map(null,...$channels))===[1219,221,151,144,89]);
verifyReview(count(R::EVENTS)===12&&isset(R::EVENTS[0],R::EVENTS[11]));
verifyReview(R::pct(292,575)==='50,78 %'&&R::pct(0,5)==='0,00 %'&&R::pct(null,5)==='Pendiente'&&R::pct(1,0)==='Pendiente');
$kpi=R::indicators([9=>4,'total'=>11,'entregados'=>4,'aprobados'=>9,'tasks'=>59,'linked'=>9],[9=>5,14=>8]);
verifyReview(array_column($kpi,2)===['80,00 %','15,25 %','36,36 %','4','Pendiente','81,82 %','44,44 %','137,50 %']);
verifyReview(R::actual(2199,1,5)===[]);
$bytes=AdvisorMonthlyPdf::render(['metrics'=>[],'date'=>'2026','period'=>'Noviembre','name'=>'Prueba','kpi'=>$kpi,'targetRate'=>'62,50 %','notes'=>['Notas'=>str_repeat('Texto (de prueba) ',70)]]);
verifyReview(str_starts_with($bytes,'%PDF-')&&str_ends_with($bytes,'%%EOF'));
echo "Indicadores, distribución y PDF correctos\n";
$reports=[
    14=>['filters'=>['id_empleado'=>'5'],'serie_mensual'=>[
        ['month'=>11,'total'=>11,'entregados'=>4,'rechazados'=>0],['month'=>12,'total'=>6]]],
    'tasks'=>['filters'=>['id_empleado'=>5],'serie_mensual'=>[['month'=>11,'total_tickets'=>59,'tickets_con_estudio'=>9]]],
    3=>['items'=>[['month'=>11,'ejecutado'=>8],['month'=>12,'ejecutado'=>2]]],
    9=>['colocaciones'=>[
        ['year'=>2026,'month'=>11,'funcionario_id'=>'5','total'=>2],
        ['year'=>2026,'month'=>11,'funcionario_id'=>'5','total'=>2],
        ['year'=>2026,'month'=>11,'funcionario_id'=>'1508','total'=>9],
        ['year'=>2026,'month'=>12,'funcionario_id'=>'5','total'=>1]]]
];
$yearRows=R::monthlyRows($reports,2026,5,11);
verifyReview(count($yearRows)===12&&$yearRows[12]===[]&&$yearRows[1]===[]);
verifyReview($yearRows[11][9]===4&&$yearRows[11]['total']===11&&$yearRows[11]['rechazados']===0);
verifyReview($yearRows[11]['tasks']===59&&$yearRows[11]['linked']===9&&$yearRows[11][3]===8);
$target=['id_area'=>1,'id_empleado'=>5,'month'=>1,'id_tipo'=>9,'tipo_valor'=>'cantidad','cantidad'=>0];
$goals=R::yearGoals([$target],5);
verifyReview($goals[1][9]===0&&$goals[2]===[]&&R::yearGoals([$target],1508)[1]===[]);
$duplicate=false;
try{R::yearGoals([$target,$target],5);}catch(RuntimeException){$duplicate=true;}
verifyReview($duplicate);
echo "Doce meses, corte, metas y asesor verificados\n";
$goal1=array_replace($target,['cantidad'=>4]);
$goal2=array_replace($target,['id_empleado'=>6,'cantidad'=>6]);
$g=R::yearGoals([$goal1,$goal2,array_replace($goal1,['month'=>2])],0);
verifyReview($g[1][9]===10&&$g[1]['staff']===2);
$observations=[1=>[9=>5,'total'=>10,'entregados'=>3],2=>[9=>4,'total'=>2,'entregados'=>2],3=>[9=>8]];
[$acc,$targets,$annual,$series]=R::summary($observations,$g,2);
$totals=R::values($acc,$targets);
verifyReview($totals[3]==3&&R::format(0,$totals[0])==='64,29 %'&&R::format(2,$totals[2])==='41,67 %');
verifyReview($series[3][0]===null&&$series[1][3]===2.5);
$combined=R::monthlyRows([9=>$reports[9]],2026,0,11);
verifyReview($combined[11][9]===13&&$combined[12]===[]);
$pdf=AdvisorMonthlyPdf::render(['metrics'=>[],'date'=>'2026','period'=>'Enero','name'=>'Empresa','kpi'=>[],'targetRate'=>'50 %','notes'=>[],'series'=>$series,'month'=>1,'aggregate'=>$totals,'goals'=>$g,'annualGoals'=>$annual,'results'=>$observations]);
verifyReview(str_contains($pdf,'/Count 3')&&str_contains($pdf,'41,67 %'));
echo "Empresa, tasas ponderadas, productividad y tres páginas PDF verificadas\n";
$rows=[];
foreach([[9,'cantidad',4],[9,'valor',8000000.25],[49,'valor',1200000.50],[50,'cantidad',1],[14,'valor',3200000]]as[$code,$kind,$v]){
 $rows[]=['id_area'=>1,'month'=>1,'id_empleado'=>$code>40?1443:5,'id_tipo'=>$code,'tipo_valor'=>$kind,'value'=>$v,'cantidad'=>$v];
}
$plans=R::yearGoals($rows,0);
$sample=R::monthlyRows([
 9=>['colocaciones'=>[['year'=>2026,'month'=>1,'funcionario_id'=>5,'total'=>2,'canon'=>4000000,'admin'=>240000]]],
 'exits'=>['modo'=>'desocupaciones','totales'=>['total_eventos'=>1],'serie_mensual_eventos'=>[['month'=>1,'total'=>1,'total_valor'=>1200000]]],
 'exitDetail'=>['items'=>[['month'=>1,'detalle'=>[['_ID'=>12,'id_empleado'=>5,'valor_canon'=>1200000,'valor_administracion'=>3000000]]]]]
],2026,0,1);
$money=App\Services\AdvisorAmounts::build($sample,$plans,1,true);
verifyReview($money['sum']['netCop']==2800000&&$money['sum']['net']==1&&$money['sum']['entryGross']==4240000);
verifyReview($money['budget']['netCop']==6799999.75&&$money['budget']['studyCop']==3200000);
verifyReview($money['actual'][1]['reviewFee']==3000000&&!isset($money['actual'][2][50]));
verifyReview(!isset(R::yearGoals($rows,5)[1][50])&&!isset($money['annual']['entryCop']));
$moneyPdf=AdvisorMonthlyPdf::render(['metrics'=>[],'date'=>'2026','period'=>'Enero','name'=>'Empresa','kpi'=>[],'targetRate'=>'50 %','notes'=>[],'month'=>1,'amounts'=>$money]);
verifyReview(str_contains($moneyPdf,'2.800.000'));
echo "Valores, salidas, alertas y saldo verificados\n";
