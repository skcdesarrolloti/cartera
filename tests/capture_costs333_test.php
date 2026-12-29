<?php
require dirname(__DIR__).'/app/autoload.php';
use App\Services\CaptureCosts333 as Costs;
function check333($ok){if(!$ok)throw new RuntimeException('Control 333');}
$auth=['ok'=>true,'cargo'=>'Gerencia General','id_empleado'=>1];
check333(Costs::permitted($auth));
check333(!Costs::permitted(['cargo'=>'Consultor']+$auth));
check333(!Costs::permitted(['cargo'=>'Mercadeo']+$auth));
$s=[2026=>[1=>['51955505'=>['value'=>50]],2=>['51955505'=>['value'=>0]]]];
check333(Costs::controls($s,2026,0,2)['51955505']['amount']===50.0);
check333(Costs::controls($s,2026,2,2)['51955505']['amount']===0.0);
check333(Costs::controls($s,2026,0,3)['51955505']['amount']===null);
echo '333 OK';
