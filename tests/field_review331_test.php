<?php
declare(strict_types=1);
require dirname(__DIR__).'/app/autoload.php';
use App\Services\FieldReview331;
function checkField331(bool $value):void{if(!$value)throw new RuntimeException('Fallo de conciliación');}
$base=['codigo'=>'15','tipo_negocio'=>'Arriendo/Venta','funcionario'=>'Privado','ruta'=>'4','barrio'=>'Manga','es_nuevo'=>true,'es_retoque'=>false,'estado'=>'atrasado','dias'=>10,'max'=>1];
$touch=['codigo'=>'16','tipo_negocio'=>'Venta','es_retoque'=>true,'es_nuevo'=>false,'estado'=>'vencido']+$base;
$ads=FieldReview331::ads([$base,$touch]);
checkField331($ads['counts']['Empresa']===[1,1,1,1,0]&&$ads['counts']['Arriendo'][0]===0);
checkField331($ads['total']===2&&!str_contains(json_encode($ads),'Privado'));
checkField331(FieldReview331::ads([$base,$base])===[]&&FieldReview331::ads([])===[]);
$yr=2028;$period=0;$last=5;$available=true;$selected331=$yr;$today=new DateTimeImmutable('2028-06-20');
$audit=['ads'=>$ads,'pad'=>[],'quality'=>[],'history'=>[2027=>[],2028=>[]],'out'=>[2027=>[],2028=>['por_linea'=>[['operacion'=>'venta','instalaciones_exigibles'=>4,'instalaciones_a_tiempo'=>3]]]]];
ob_start();
require dirname(__DIR__).'/app/Views/finanzas/partials/captacion331_field.php';
$club=ob_get_clean();
checkField331(str_contains($club,'Club PPH')&&!str_contains($club,'Avisos en fachada')&&!str_contains($club,'Rendimiento de fachada'));
$facade331=true;
ob_start();
require dirname(__DIR__).'/app/Views/finanzas/partials/captacion331_field.php';
$html=ob_get_clean();
checkField331(!str_contains($html,'Club PPH')&&str_contains($html,'3 / 4 · 75,0 %')&&str_contains($html,'Venta · 2028')&&!str_contains($html,'Privado'));
echo "OK 3.3.1 · carga, mixtos, datos faltantes y períodos";
