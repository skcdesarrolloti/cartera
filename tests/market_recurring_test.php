<?php
require __DIR__.'/../app/autoload.php';
use App\Services\MarketRecurring as R;
if(!R::allowed(['cargo'=>'Gerencia General'])||R::allowed(['cargo'=>'Supervisor'])||R::allowed(['cargo'=>'Consultor de arriendo'])||R::allowed([]))throw new Exception('Permisos');
$r=['id_cliente_anonimo'=>'secreto','id_busqueda'=>'A','creada'=>'2026-01-01','demanda'=>['anuncios_relacionados'=>[['ref'=>'11','relacion'=>'consultado'],['ref'=>'12','relacion'=>'cotizado']]]];
$rows=[['id'=>1]+$r,['id'=>2]+$r,['id'=>3,'id_busqueda'=>'B']+$r,['id'=>4,'id_busqueda'=>'C','estado'=>['grupo'=>'excluida']]+$r];
$v=R::detail($rows,['11'=>['codigo_inmueble'=>'98765']]);
if(count($v)!==2||$v[0][3]!=='#98765'||$v[0][4]!==1||str_contains(json_encode($v),'secreto'))throw new Exception('Agrupación');
$rows[0]['id_cliente_anonimo']='otro';
if(R::detail($rows,[]))throw new Exception('Identidad ambigua');
echo "OK recurrentes\n";
$rows[0]['id_cliente_anonimo']='secreto';
$rows[2]['demanda']+=['tipo_inmueble'=>'Casa','barrios_pedidos'=>['Manga'],'precio_compra_maximo'=>250000000,'canon_tope'=>2000000];
$rows[2]['visits224']=1;
$rows[2]['cierre']=['causa_confirmada_cliente'=>'precio'];
foreach([true,false] as $sales){
    $v=R::detail($rows,['12'=>['codigo_inmueble'=>'98765','tipo'=>'Casa','barrio'=>'Manga']],$sales);
    if(!str_contains($v[1][7],$sales?'250.000.000':'2.000.000')||$v[1][8]!=='#98765 Casa Manga'||$v[1][9]!==1||$v[1][10]!=='Precio · Cliente'||$v[0][9]!=='—')throw new Exception('Perfil y oferta por línea');
}
$rows[2]['responsable']=['nombre'=>'Consultor Prueba'];
$rows[2]['medio_primer_contacto']='Referido';
$rows[2]['demanda']+=['habitaciones'=>2,'forma_pago'=>'Contado','estratos_aceptados'=>[3,4]];
foreach([false,true] as $sales){
    $detail=R::detail($rows,[],$sales)[1];
    if(!str_contains($detail[11],'Habitaciones 2')||str_contains($detail[11],'Contado')!==$sales||$detail[12]!=='#3 Consultor Prueba'||$detail[13]!=='Referido')throw new Exception('Contexto por cliente y línea');
}
