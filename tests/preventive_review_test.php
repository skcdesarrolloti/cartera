<?php
declare(strict_types=1);
use App\Services\PreventiveReview as P;
use App\Services\AdvisorMonthlyPdf as Pdf;
require __DIR__.'/../app/Services/PreventiveReview.php';
require __DIR__.'/../app/Services/AdvisorMonthlyPdf.php';
function verify($check){if(!$check)throw new RuntimeException('Falló control preventivo');}
$r=['tema_ayuda'=>'Venta','funcionario_id'=>12,'estado_ticket'=>'En proceso','estado_comercial'=>'Mostrando','sla_status'=>'atrasado'];
$a=['completo'=>true,'mes'=>'2026-11','tema'=>'Venta','id_empleado'=>12,'auditados'=>4,'con_respuesta'=>2,'requieren_apoyo'=>1,'intervenidos'=>2,'con_avance'=>1,'negocios'=>1];
$report=['cumplimiento_detalle'=>[
    ['_ID'=>1]+$r,['_ID'=>1]+$r,['_ID'=>2,'funcionario_id'=>13]+$r,['_ID'=>3,'tema_ayuda'=>'Arriendo']+$r,
    ['_ID'=>4,'estado_comercial'=>'Desistido']+$r,['_ID'=>5,'estado_comercial'=>'Postergado','nivel_seguimiento'=>3]+$r,
    ['_ID'=>6,'nivel_seguimiento'=>3,'sla_status'=>'al_dia']+$r,['_ID'=>7,'seguimiento_pausado'=>true]+$r,
    ['_ID'=>8,'nivel_seguimiento'=>0]+$r
],'seguimiento_preventivo'=>[$a]];
$x=P::screen($report,'Venta',12,'2026-11');
verify($x['counts']===['check'=>2,'pause'=>2,'reconcile'=>1,'ok'=>1,'unknown'=>0]);
verify($x['rows'][0]['ticket']===6&&$x['audit']['negocios']===1);
verify(P::screen($report,'Venta',13,'2026-11')['audit']===null);
verify(P::screen($report,'Venta',12,'2026-12')['audit']===null);
$report['seguimiento_preventivo'][0]['negocios']=3;
verify(P::screen($report,'Venta',12,'2026-11')['audit']===null);
verify(str_contains(implode(' ',P::diagnosis(null,null)),'Pendiente de integración'));
$lines=P::diagnosis($x,['clear'=>2,'fault'=>1,'pending'=>1,'unknown'=>0]);
$pdf=Pdf::encode([Pdf::supportPage($lines,'Ventas · Noviembre de 2026','Ejemplo de prueba')]);
verify(str_contains($pdf,'Negocios 1')&&str_contains($pdf,'Compensaciones'));
if(isset($argv[1]))file_put_contents($argv[1],$pdf);
echo "OK revisión preventiva y diagnóstico mensual\n";
