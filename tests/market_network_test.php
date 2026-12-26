<?php
require __DIR__.'/../app/autoload.php';
use App\Services\{MarketNetwork as N,MarketRefresh as M};
$raw=['data'=>['por_motivo'=>[['categoria'=>'Venta']],'total_llamadas'=>2,'tickets_creados'=>1,'por_funcionario'=>['privado']]];
if(N::summary('Arriendo',$raw)||N::summary('Venta',$raw)['n']!==2)throw new RuntimeException('Motivo');
$club=N::summary('club',['por_barrio'=>[['barrio'=>'Manga','total'=>4,'correo'=>'privado']],'recientes'=>['privado']]);
if($club['barrios']!==[['Manga',4]]||str_contains(json_encode($club),'privado'))throw new RuntimeException('Club');
if(M::queries('red',2027,0,'2026-12-26',true)!==[]||M::queries('red',2026,7,'2026-12-26',true)['Venta']['month_from']!==7)throw new RuntimeException('Corte');
echo 'OK Red';
