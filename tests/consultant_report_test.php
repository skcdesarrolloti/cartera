<?php
declare(strict_types=1);
require __DIR__.'/../app/autoload.php';
use App\Services\{AdvisorReview as R,AdvisorDevelopment as D,AdvisorMonthlyPdf as P,MarketIntelligence as M,SalesReview as Sales};
$results=array_fill(1,11,[9=>5,3=>20,5=>10,'total'=>8,'tasks'=>50,'linked'=>8,'entregados'=>4]);
$goals=array_fill(1,12,[9=>5,3=>25,5=>20,14=>8,'staff'=>1]);
[$actual,$t,$annualGoals,$series]=R::summary($results,$goals,11);
$data=compact('results','goals','annualGoals','series','actual')+['name'=>'Prueba','period'=>'2026','month'=>0,'date'=>'20/12/2026','cut'=>11,'aggregate'=>R::values($actual,$t),'metrics'=>[],'kpi'=>[],'meeting'=>['discussion'=>'PRIVADO']];
$d=D::summary($data,null,null);
$d['review']=D::review($data,['count'=>20,'known'=>18],null,null,null,null,null);
$d['progress']=D::progress(['month'=>11]+$data,2026,[],null);
$d['annual']=true;
$pdf=P::render(['development'=>$d]+$data);
foreach(['Oferta inmobiliaria propia','Sin canon','Eficiencia','Productividad','Calidad del servicio','alertas','mensual y conversi','Faltaron 110'] as $word){
    if(!str_contains($pdf,$word))throw new Exception($word);
}
if(substr_count($pdf,'ESTE INFORME ES PERSONAL Y DE ALTA CONFIDENCIALIDAD. NO PUEDE SER DISTRIBUIDO.')!==substr_count($pdf,'/Type /Page '))throw new Exception('Aviso incompleto');
if(!str_contains($pdf,'Cuatro indicadores')||!str_contains($pdf,'Reglamento Interno de Trabajo'))throw new Exception('Informe visual');
if(str_contains($pdf,'PRIVADO')||str_contains($pdf,'Cupos asignados'))throw new Exception('Privacidad');
if(Sales::personalLine(['cargo'=>'Consultor de Arriendo'])!=='arriendo'||Sales::personalLine(['cargo'=>'Mercadeo'])!==null)throw new Exception('Perfil');
$portal=M::diagnosis(['Portales'=>['Prueba'=>['tareas'=>40,'con_estudio'=>9,'con_aprobado'=>5,'colocadas'=>4]]],[]);
if(!str_contains($portal['Prueba'],'31 sin estudio, 4 con estudio sin aprobación y 1 con aprobación sin colocación'))throw new Exception('Diagnóstico');
echo "PDF integrado, roles y embudo verificados\n";
