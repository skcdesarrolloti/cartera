<?php
require __DIR__.'/../app/Services/InventoryMix.php';
use App\Services\InventoryMix as Mix;
if(Mix::rotation(['reduce'=>'0','speed'=>'23.55'])!==['speed'=>23.55,'reduce'=>0.0])throw new RuntimeException();
foreach(['100.01','-1','',[],true,'1.123'] as $bad){
    try{Mix::rotation(['reduce'=>'20','speed'=>$bad]);throw new RuntimeException();}
    catch(InvalidArgumentException){}
}
