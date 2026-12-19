<?php
declare(strict_types=1);
require dirname(__DIR__).'/app/autoload.php';
use App\Services\ServiceQuality as Q;
function verifyQ(bool $v):void{if(!$v)throw new RuntimeException('Validación fallida en línea '.debug_backtrace()[0]['line']);}
$a=['resultado'=>'busca','motivo'=>'precio','respuesta'=>'si','opciones'=>'na','seguimiento'=>'si','influencia'=>'neutral'];
$e=['evento'=>'abc','mes'=>1,'id_tarea'=>234,'id_empleado'=>5,'funcionario'=>'Prueba','accion'=>'cierre','estado'=>'respondida','acuse'=>true,'interno'=>['resultado'=>'directo','motivo'=>'precio'],'cliente'=>$a];
$d=['success'=>true,'tema'=>'Arriendo','year'=>2026,'month_from'=>1,'month_to'=>3,'meses_con_datos'=>[1,2],'completo'=>true,'total'=>4,
 'filas'=>[$e,['evento'=>'def','mes'=>2,'id_empleado'=>7,'funcionario'=>'Otra','accion'=>'postergacion','interno'=>['pausa'=>'si'],'cliente'=>['pausa'=>'no','influencia'=>'negativa']+$a]+$e,
 ['evento'=>'ghi','mes'=>2,'estado'=>'vencida','cliente'=>null]+$e,['evento'=>'jkl','mes'=>2,'cliente'=>['resultado'=>'directo']+$a]+$e]];
$agg=fn($input,$id=0,$manager=true)=>Q::aggregate($input,'Arriendo',2026,1,3,$id,$manager);
$r=$agg($d);$total=$r['total'];
verifyQ($total['sent']===4&&$total['answered']===3&&$total['diff']===2&&$total['match']===1&&$total['todo']===2);
verifyQ($total['denied']===1&&$total['deniedN']===1&&$total['fitN']===0&&$total['negativeN']===3&&$total['negative']===1);
verifyQ(!isset($r['monthly'][3])&&$r['monthly'][2]['answered']===2&&$r['team'][5]['events']===3);
verifyQ(!$agg($d,0,false)['cases']);
foreach([['tema'=>'Venta'],['total'=>3],['completo'=>false],['total'=>2,'filas'=>[$e,$e]],['meses_con_datos'=>[1]]] as $bad){
    try{$agg($bad+$d);throw new RuntimeException('Se admitió una muestra inválida');}catch(UnexpectedValueException){}
}
try{$agg($d,5);throw new RuntimeException('Se mezclaron consultores');}catch(UnexpectedValueException){}
$quality=['report'=>$r,'notice'=>''];$year=$current=2026;$month=$id=0;$cut=3;$manager=true;$sales=false;$pending=false;
$model=['people'=>$r['names'],'funnel'=>null];$base='';$url='/demanda';$sidebarSections=[];$now=new DateTimeImmutable();$tab='calidad';
ob_start();require dirname(__DIR__).'/app/Views/finanzas/demanda_arriendo.php';$html=ob_get_clean();
verifyQ(str_contains($html,'75,00 %')&&str_contains($html,'#234')&&str_contains($html,'33,33 %')&&str_contains($html,'Acumulado'));
$manager=false;$sales=true;$id=5;$quality['report']=$agg(['total'=>1,'filas'=>[$e]]+$d,5,false);
ob_start();require dirname(__DIR__).'/app/Views/finanzas/demanda_arriendo.php';$html=ob_get_clean();
verifyQ(!str_contains($html,'#234')&&!str_contains($html,'Comparativo por consultor'));
echo "OK calidad y permisos\n";
