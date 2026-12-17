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
