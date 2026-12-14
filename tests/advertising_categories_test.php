<?php
declare(strict_types=1);require dirname(__DIR__).'/app/autoload.php';
use App\Services\{AdvertisingExpenseCalculator as A,CurrencyExpenseBudgetService as C};
$n=0;$check=static function($ok,$msg)use(&$n){$n++;if(!$ok)throw new RuntimeException($msg);};
$p=C::defaults();$p['advertising_categories']=['Vídeos de inmuebles','Eventos','eventos'];
foreach(['primera'=>20000,'segunda'=>60000]as$id=>$amount){$c=A::defaults('digital');$c['digital_type']='Vídeos de inmuebles';foreach($c['drivers']as&$d)$d['quantity']=0;unset($d);$c['drivers'][1]=['price'=>$amount,'quantity'=>1,'campaigns'=>1];$p['rows'][]=['id'=>$id,'name'=>$id,'category'=>'Publicidad digital','currency'=>'COP','observations'=>'Notas de '.$id,'calculator'=>$c];}
$v=C::validate($p);$check($v['advertising_categories']===['Vídeos de inmuebles','Eventos'],'Conserva categorías sin duplicar mayúsculas');$r=C::calculate($v);$check($r['annual']===80000.&&$r['months'][1]===80000.,'Suma cada campaña una sola vez');$round=C::validate(json_decode(json_encode($v),true));$check($round['advertising_categories']===$v['advertising_categories']&&$round['rows'][1]['calculator']['digital_type']==='Vídeos de inmuebles','Categoría sobrevive JSON');$check($round['rows'][0]['observations']==='Notas de primera'&&$round['rows'][1]['observations']==='Notas de segunda','Observaciones independientes');
foreach([[''],[str_repeat('a',161)],array_map(static fn($i)=>'Categoría '.$i,range(1,51)),'texto']as$invalid){$bad=$p;$bad['advertising_categories']=$invalid;try{C::validate($bad);$check(false,'Debe rechazar categoría inválida');}catch(InvalidArgumentException){$check(true,'Valida nombres y límite de categorías');}}
echo 'OK: '.$n." comprobaciones de categorías de publicidad.\n";
