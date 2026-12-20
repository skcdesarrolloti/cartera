<?php
require __DIR__.'/../app/autoload.php';
use App\Services\{AdvisorDevelopment,AdvisorMonthlyPdf};
$data=['month'=>1,'goals'=>[1=>[9=>5,14=>8]],'actual'=>[9=>4,'total'=>11,'entregados'=>4,'tasks'=>59,'linked'=>9],
    'name'=>'Prueba','date'=>'01/02/2026','period'=>'Enero 2026'];
$bins=['total'=>[[4,58]],'first'=>[[3,28]],'quote'=>[0=>[3,34],3=>[1,3]],'after'=>[2=>[0,15],3=>[2,39],4=>[1,1],6=>[1,3]]];
$d=AdvisorDevelopment::summary($data,$bins,[]);
if(array_column($d['service'],4)!==['25','16','49']||$d['rates'][1][2]!=='15,25 %'||$d['rates'][2][3]!=='62,50 %')throw new Exception('Referencias');
if(AdvisorDevelopment::summary($data,null,null)['service'][2][2]!=='—')throw new Exception('Sin base');
$data['development']=$d;
$pdf=AdvisorMonthlyPdf::render($data);
if(!str_contains($pdf,'BORRADOR')||!str_contains($pdf,'/Count 2'))throw new Exception('Borrador');
$data['reviewed']='Supervisor #1';
$data['notes']=['Notas'=>str_repeat('Prueba ',160)];
$pdf=AdvisorMonthlyPdf::render($data);
if(str_contains($pdf,'BORRADOR')||!str_contains($pdf,'Supervisor #1'))throw new Exception('Revisión');
echo "Informe de desarrollo verificado\n";
