<?php
require __DIR__.'/../app/autoload.php';
use App\Services\{RentalOffer,RentalOfferPdf,DemandEvidence};
function checkOffer($ok){if(!$ok)throw new RuntimeException('Error en oferta');}
$base=['inventario_actual'=>[['id_funcionario'=>5,'arriendo'=>2,'canon_n'=>1,'canon_sum'=>1000000]],
'por_barrio_historico_por_mes'=>[['categoria'=>'Manga','total'=>1]],
'por_valor_arriendo_historico_por_mes'=>[['categoria'=>'1M','total'=>1]]];
$p=RentalOffer::portfolio(['rent'=>$base,'mixed'=>$base],5);
checkOffer($p['count']===2&&$p['mix']['barrio']['Manga']===2&&$p['mix']['valor_arriendo']['1M']===1);
$ticket=['id'=>12,'id_busqueda'=>'q','creada'=>'2026-11-02','estado'=>['comercial'=>'Desistido','grupo'=>'perdida'],'demanda'=>['tipo_inmueble'=>'Casa','barrios_pedidos'=>['Manga','Centro'],'canon_minimo'=>1,'canon_maximo'=>3]];
$profiles=DemandEvidence::summarize([$ticket,$ticket])['profiles'];
$s=['full'=>true,'catalog'=>['manga'=>true,'centro'=>true],'dates'=>['manga'=>['casa'=>[['2026-11-01','2026-11-25',false]]]]];
$c=RentalOffer::coverage($profiles,$s);
checkOffer($c['measured']===1&&$c['gap']===0&&$c['ranges']===1);
unset($s['dates']);checkOffer(RentalOffer::coverage($profiles,$s)['gap']===1);
unset($s['catalog']['manga']);checkOffer(RentalOffer::coverage($profiles,$s)['measured']===0);
$pdf=RentalOfferPdf::render(['portfolio'=>$p,'goals'=>[],'coverage'=>$c,'results'=>[]],'Test',2026,11,11,new DateTimeImmutable(),5);
checkOffer(str_starts_with($pdf,'%PDF'));
echo "Oferta, rangos, cobertura y PDF verificados\n";
