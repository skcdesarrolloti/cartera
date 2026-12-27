<?php
require __DIR__.'/../app/Services/InventoryValue.php';
use App\Services\InventoryValue as Value;
function check314($ok){if(!$ok)throw new RuntimeException('Meta de valor incorrecta');}
foreach(['arriendo','venta'] as $line){
    $v=Value::proposal($line);
    check314(Value::validate($line,$v)===$v);
    foreach($v as $key=>$goals){
        [$n,$valid,$avg,$median,$rate,$cv]=Value::BASE[$line][$key];
        check314($valid>=10&&$valid<=$n&&$goals[2]>$rate&&$goals[3]<$cv);
        check314($goals[1]>= $median);
    }
    foreach([-1,0,'1.20','5e5',[],null] as $x){
        $bad=$v;$bad['home'][2]=$x;
        try{Value::validate($line,$bad);check314(false);}catch(InvalidArgumentException){}
    }
    echo json_encode($v).PHP_EOL;
}
check314(!isset(Value::proposal('venta')['businessF']));
check314(Value::proposal('arriendo')['home'][2]===36131);
check314(Value::proposal('arriendo')['homeF'][3]===36.0);
require __DIR__.'/../app/Services/InventoryStrategy.php';
$span=['inicio'=>'2026-03-04','fin'=>'2026-03-24','motivo_fin'=>'Arrendado'];
$unit=['ref'=>'a','intervalos'=>[$span,$span,['fin_desconocido'=>true]+$span,['motivo_fin'=>'Vendido','fin'=>'2026-03-30']+$span]];
$rows=Value::exits([$unit,$unit],'2026-03-01','2026-03-31');
check314(count($rows)===2&&$rows[0]['duration']===20&&$rows[1]['duration']===26);
check314(Value::exits([$unit],'2026-04-01','2026-04-30')===[]);
