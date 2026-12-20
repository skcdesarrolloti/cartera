<?php
require __DIR__.'/../app/autoload.php';
use App\Services\MarketIntelligence as M;
$a=['year'=>2026,'month'=>11,'medio'=>'Finca Raíz','tareas'=>3,'con_estudio'=>2,'con_aprobado'=>1,'colocadas'=>1,'canon'=>1200000];
$rows=[$a,['medio'=>'Finca Raiz']+$a,['medio'=>'Referido']+$a,['month'=>12]+$a,['year'=>2025]+$a];
$data=M::channels($rows,2026,11,11,9,6);
if($data['Portales']['Finca Raíz']['tareas']!==6||$data['Otros medios']['Referido']['tareas']!==3)throw new Exception('Fallo en canales');
if(M::channels($rows,2026,12,11,3,2)||M::channels($rows,2026,11,11,9,5))throw new Exception('No conciliado');
if(!str_contains(M::pdf($data,'Noviembre 2026'),'Total Portales'))throw new Exception('PDF');
echo "Canales por origen, períodos, conciliación y PDF correctos\n";
