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
