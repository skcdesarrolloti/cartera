<?php
require dirname(__DIR__).'/app/autoload.php';
use App\Services\SocialGoals454 as Goals;
foreach(['arriendo'=>[34,5],'venta'=>[18,4]] as $line=>[$contacts,$listings]){
    $v=Goals::values(2027,$line);
    if(count($v)!==4||array_sum(array_column($v,'contacts'))!==$contacts||array_sum(array_column($v,'listings'))!==$listings)throw new RuntimeException('metas');
    $v['Instagram']['conversion']='4.75';
    if(Goals::values(2027,$line,$v)['Instagram']['conversion']!==4.75)throw new RuntimeException('decimal');
    foreach(['contacts'=>-1,'listings'=>'1.2','conversion'=>'101','quality'=>'','contacts2'=>null] as $k=>$bad){
        $x=$v;
        if($bad===null)unset($x['TikTok']);else $x['Instagram'][$k]=$bad;
        try{Goals::values(2027,$line,$x);throw new RuntimeException('dato inválido');}catch(InvalidArgumentException){}
    }
    if(Goals::values(2028,$line)['Facebook']['quality']!==null)throw new RuntimeException('año');
}
echo "OK\n";
