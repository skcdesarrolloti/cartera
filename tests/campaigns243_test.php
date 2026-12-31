<?php
require dirname(__DIR__).'/app/autoload.php';
use App\Services\{Goals18,Campaigns243};
$p=['date'=>'2026-12-31','partial'=>false,'zones'=>[],'signals'=>[],'units'=>[]];
foreach([20,18,12,8,7,6,5] as $i=>$n){
    $p['zones'][]=['key'=>$i,'name'=>'Barrio '.$i];
    $p['signals'][]=['month'=>'2026-10','n'=>$n,'single'=>true,'source'=>'direct','zones'=>[$i],'type'=>['Casa','Casa']];
    foreach(range(1,in_array($i,[1,3])?2:1) as $_)$p['units'][]=['zone'=>$i,'type'=>'Casa','available'=>$i!==0];
}
$p['units'][]=['zone'=>0,'type'=>'Casa','available'=>false];
$cuts=[['date'=>'2026-12-29','rows'=>[[0,'Arriendo',1,'Barrio 1','Casa']]],['date'=>'2027-01-01','rows'=>[[0,'venta',1,'Barrio 1','Casa']]]];
foreach(['arriendo','venta'] as $line){
    $b=Campaigns243::top($p,[],$cuts,$line,Goals18::LEAD243);
    $r=$b['rows'];
    if(count($r)!==5||$r[0]['n']!==18||$r[0]['kind']!=='defend'||count(array_unique(array_column($r,'kind')))!==4||
        $b['external']!==($line==='venta'?null:'2026-12-29')||$r[0]['coverage']!==($line==='venta'?45:55))throw new Exception($line);
}
echo "OK campañas 243\n";
