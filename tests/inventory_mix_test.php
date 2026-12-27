<?php
use App\Services\InventoryMix;
require __DIR__.'/../app/Services/InventoryMix.php';
foreach(['arriendo','venta'] as $line){
    $values=InventoryMix::proposal($line);
    InventoryMix::validate($values);
    foreach(array_keys($values) as $key){
        foreach([null,120,-1,'0.999','5,5',1.34] as $bad){
            $copy=$values;
            $copy[$key][0]=$bad;
            try{InventoryMix::validate($copy);}catch(InvalidArgumentException){continue;}
            throw new RuntimeException("Se aceptó un valor inválido en $key");
        }
    }
}
echo "OK metas por línea y validación de sumas\n";
