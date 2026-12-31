<?php
require dirname(__DIR__).'/app/autoload.php';
use App\Services\Recovery234 as R;
function check234(bool $ok):void{if(!$ok)throw new RuntimeException('Fallo en recuperación');}
$a=R::key('search1');$b=R::key('search2');
$source=R::snapshot([
    ['Ana','visit','2026-11-22',[7,8],'Aviso','Centro','Casa','Sin confirmar',$a],
    ['Luis','none','2026-10-04',[10],'Web','Manga','Local','Sin confirmar',$b],
    ['Luis','none','2026-10-04',[],'Web','Manga','Local','Sin confirmar',R::key('missing')]
]);
check234(count($source)===2);
$both=R::selection(json_encode([$a,$a,$b]));
$rent=$sale=[];
check234(R::update($rent,'transfer',$both,$source,1,'2026')===2);
check234(R::update($rent,'transfer',$both,$source,2,'2026-11')===0);
check234(R::update($sale,'transfer',[$a=>true],$source,1,'2026')===1);
check234(R::update($rent,'remove',[$b=>true],[],2,'2026')===1);
try{R::update($rent,'transfer',$both,[$a=>$source[$a]],1,'2026');throw new RuntimeException('Caso ajeno');}catch(InvalidArgumentException){}
$created=0;
$create=function($n)use(&$created){check234($n===1);++$created;return 87;};
try{R::update($rent,'campaign',$both,[],1,'2026',$create);throw new RuntimeException('Selección caducada');}catch(DomainException){}
check234(R::update($rent,'campaign',[$a=>true],[],1,'2026',$create)===1);
try{R::update($rent,'campaign',[$a=>true],[],1,'2026',$create);throw new RuntimeException('Repetido');}catch(DomainException){}
check234(R::update($rent,'transfer',$both,$source,1,'2026')===1);
check234($created===1&&$rent['campaigns'][87][$a]['row'][3]===[7,8]&&isset($sale['pending'][$a])&&!isset($rent['pending'][$a]));
echo "OK recuperación por línea, vigencia de selección, varios tickets, reintentos, retiro y campaña única\n";
