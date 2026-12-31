<?php
require dirname(__DIR__).'/app/autoload.php';
$h='htmlspecialchars';$csrf='test';$manager=$mayUpdate=true;$m=3;$cut=2;
$year=2027;$marketYears=[2026,2027];$line='arriendo';
ob_start();
require dirname(__DIR__).'/app/Views/finanzas/partials/gestion_resultados.php';
$html=ob_get_clean();
if(!preg_match('~<script>(.*?)</script>~s',$html,$script))throw new RuntimeException();
$test=explode('const root=document',$script[1])[0].<<<'JS'
const assert=require('node:assert/strict')
const fmt=x=>String(x)
const a=series1('venta')
assert.equal(a.distance1(90,95,'%'),'Faltan 5 pp')
assert.equal(a.distance1(40,35,'n'),'Supera por 5')
const x={goal:80,actual:1,base:2},y={goal:90,actual:9,base:10}
assert.equal(a.roll16([x,y],true).goal,1060/12)
assert.equal(a.roll16([x,y],true).color,'warn16')
assert.equal(a.roll16([x],true).color,'bad16')
assert.equal(a.roll16([y],true).color,'ok16')
assert.equal(a.roll16([y,{...x,actual:null}],true).color,'')
assert.equal(a.roll16([{...x,partial:true}],true).color,'')
})()
JS;
foreach([['node','--check','-'],['node','-']] as $cmd){
 $proc=proc_open($cmd,[['pipe','r'],STDOUT,STDERR],$pipes);
 fwrite($pipes[0],count($cmd)===3?$script[1]:$test);
 fclose($pipes[0]);if(proc_close($proc))throw new RuntimeException();
}
echo "OK panel gerencial\n";
