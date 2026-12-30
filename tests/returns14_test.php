<?php
require __DIR__.'/../app/autoload.php';
use App\Services\Returns14;
$events=[
 'a'=>[['2025-12-30','retirada','mixta','1'],['2026-01-02','reactivada','mixta','1'],['2026-02-01','retirada','mixta','1'],['2026-03-01','publicada','mixta','2']],
 'b'=>[['2026-12-01','retirada','venta','3']],
 'c'=>[['2025-10-01','retirada','arriendo','4'],['2025-10-05','anulada','arriendo','4']]
];
$r=Returns14::count($events,['a'=>['arriendo'=>['2026-03-03']]],'2026-12-30')['rows'];
if($r[2025]['total'][0]!==1||$r[2025]['arriendo'][2]!=3||$r[2025]['arriendo'][4]!==0||$r[2025]['total'][3]!==0)throw new RuntimeException('Retiro y reactivación');
if($r[2026]['venta'][0]!==2||$r[2026]['venta'][7]!==1||$r[2026]['arriendo'][4]!==1||$r[2026]['total'][3]!==1)throw new RuntimeException('Seguimiento');
echo 'OK ciclo, mixtos, anulaciones y corte';
