<?php
require __DIR__.'/../app/autoload.php';
use App\Services\Withdrawal14;
$e=$d=$stock=[];
foreach(['Desistido','Vetado','Arrendado','Vendido','Ocupado','Desistido','Desistido','Desistido','Desistido'] as $i=>$reason){
    $e[$i]=[['2026-01-01','retirada','mixta','A']];
    $d[$i]['2026-01-01']=['reason'=>$reason];
    $stock[$i]=['barrio'=>'Centro','situacion_al_corte'=>'no','canon'=>10,'precio_venta'=>200,'consultas'=>['tareas'=>2]];
}
$e[5][]=['2026-02-01','publicada','mixta','B'];
$stock[6]['contrato_al_corte']=['activo'=>true];
$stock[7]['situacion_al_corte']='incierto';
$e[8][]=['2026-02-01','anulada','mixta','A'];
$r=Withdrawal14::build($e,$d,[],$stock,2026,'2026-12-30');
if($r['total']['n']!==8||$r['total']['activity']['Con tareas']!==1||$r['arriendo']['revisar']['Centro']!==[1,1,10,1]||$r['venta']['revisar']['Centro']!==[1,1,200,1])throw new RuntimeException('Revisar exclusiones');
echo 'OK 1.4 retiros y mixtos';
$prior=['total'=>['barrios'=>['Santa Lucía'=>2,'Otro'=>5],'stock'=>['Santa Lucía'=>5]]];
$current=['total'=>['barrios'=>['Santa Lucia'=>4],'entradas'=>['Santa Lucia'=>1],'stock'=>['Santa Lucia'=>2,'Nuevo'=>1]]];
$c=Withdrawal14::compare($current,$prior,'2025-12-30')['total']['comparison'];
if(count($c)!==3||$c[0]!==['Santa Lucia',2,0,5,4,1,2])throw new RuntimeException('Variación por barrio');
