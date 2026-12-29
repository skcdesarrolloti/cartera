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

$s[2026][1]+=['110505'=>['value'=>99],'620001'=>['value'=>22,'name'=>'Servicio'],'410001'=>['value'=>0],'720001'=>['value'=>-10]];
$a=Costs::controls($s,2026,1,2);
check333(!isset($a['110505'])&&$a['620001']['name']==='Servicio'&&$a['720001']['amount']===-10.0&&$a['410001']['amount']===0.0);
check333(Costs::controls($s,2026,0,2)['620001']['missing']===[2]);
check333(Costs::controls($s,2026,3,2)===[]);
