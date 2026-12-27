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
