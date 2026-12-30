<?php
require __DIR__.'/../app/autoload.php';
use App\Services\MarketSalesTargets as Targets;

function verifySales($ok){if(!$ok)throw new RuntimeException('Fallo en metas de ventas');}
$data=[];
foreach([200,240,285,337,394,457,526,600,677,758,842,926] as $i=>$v){
    $data[]=['id_empleado'=>2997,'month'=>$i+1,'year'=>2027,'area'=>'Ventas','id_tipo'=>26,'tipo_valor'=>'valor','amount'=>$v*1000000];
}
foreach([1223,1225] as $id)$data[]=array_replace($data[0],['id_empleado'=>$id,'amount'=>0]);
$data[]=array_replace($data[0],['area'=>'Arriendos']);
$all=Targets::plans($data,2027);
verifySales(array_keys($all)===[2997]);
$data[12]['amount']=500000000;
verifySales(count(Targets::plans($data,2027))===2);
$duplicate=false;
try{Targets::plans([...$data,$data[0]],2027);}catch(RuntimeException){$duplicate=true;}
verifySales($duplicate);
$p=$all[2997]+['price'=>290000000,'buyers'=>2,'rotation'=>10,'share'=>72.2222,'inventory'=>0,'strict'=>false];
$totals=static fn($rows)=>array_map(fn($key)=>array_sum(array_column($rows,$key)),['budget','sales','buyers','marketing','captures']);
verifySales($totals(Targets::calculate($p))===[6242000000,22,1100,795,220]);
$pilot=Targets::calculate($p);
$team=[['rows'=>$pilot,'ref'=>['channels'=>[67,10,15,9,3],'share'=>72.2222]]];
$channels=Targets::portals($team,0);
verifySales($channels['marketing']===[512,76,115,69,23]);
verifySales($channels['digitalOffers']===[41,6,9,6,2]);
foreach(['marketing','digitalOffers'] as $metric){
    $sum=array_fill(0,5,0);
    foreach($pilot as $n=>$row){
        $monthPlan=Targets::portals($team,$n)[$metric];
        verifySales(array_sum($monthPlan)===$row[$metric]);
        foreach($monthPlan as $i=>$v)$sum[$i]+=$v;
    }
    verifySales($sum===$channels[$metric]);
}
verifySales(Targets::portals([['rows'=>$pilot,'ref'=>[]]],0)===[]);
$rent=['plan'=>array_map(fn($n)=>array_fill(0,11,0)+[11=>$n],[1219,221,151,144,89])];
$ads=['annual'=>64580300,'months'=>array_fill(1,12,0)];
foreach(['Finca raíz'=>13680000,'Proppit'=>10750000,'Ciencuadras'=>5654000,'Otros'=>34496300] as $name=>$amount){
    $series=array_fill(1,12,0);
    if($name==='Finca raíz')$series=array_fill(1,12,1140000);
    else $series[12]=$amount;
    foreach($series as $m=>$value)$ads['months'][$m]+=$value;
    $ads['lines'][]=['name'=>$name,'months_values'=>$series];
}
$split=App\Services\MarketAdSplit::build($ads,$rent,$team);
verifySales($split['periods'][0]['total']===64580300);
foreach($split['periods'] as $n=>$part)verifySales($part['rent']+$part['sale']===($n?$ads['months'][$n]:64580300));
$empty=Targets::reference([],1223,11);
$references=Targets::allianceReferences([1223=>$empty,2997=>$team[0]['ref']+['price'=>290000000,'sales'=>1,'all'=>144]]);
verifySales($references[1223]['teamPrice']==290000000&&$references[1223]['teamShare']===72.2222);
$expanded=[...$team,['ref'=>$references[1223],'rows'=>[1=>$pilot[1]]]];
$next=App\Services\MarketAdSplit::build($ads,$rent,$expanded);
verifySales($next['periods'][0]['sale']>$split['periods'][0]['sale']&&$next['periods'][0]['total']===64580300);
verifySales(array_sum(Targets::portals($expanded,0)['history'])===104);
$annual=Targets::totals([['rows'=>$pilot]],0);
verifySales([$annual['owners'],$annual['attributed'],$annual['offers'],$annual['digitalOffers']] === [126,88,88,64]);
verifySales($pilot[1]['owners']===6&&$pilot[1]['attributed']===4&&$pilot[1]['digitalOffers']===3);
$adjusted=Targets::totals([['rows'=>Targets::calculate($p+['offerRate'=>20,'ownerShare'=>0])]],0);
verifySales($adjusted['offers']===110&&$adjusted['owners']===0);
$p['strict']=true;
verifySales($totals(Targets::calculate($p))===[6242000000,27,1350,975,270]);
$p['inventory']=15;
verifySales($totals(Targets::calculate($p))[4]===255);
$p['price']=null;
verifySales(Targets::calculate($p)[1]['sales']===null);
$deal=['_ID'=>1,'id_empleado'=>2997,'precio_venta'=>290000000];
$ref=Targets::reference(['sale'=>['items'=>[['month'=>8,'detalle'=>[$deal,$deal]]]],2997=>['total_year'=>144,'por_funcionario'=>[['id_empleado'=>2997]],'por_medio'=>[['categoria'=>'Finca Raíz','total'=>104],['categoria'=>'Otro','total'=>40]]]],2997,11);
verifySales($ref['sales']===1&&$ref['share']===72.2222);
$data[]=array_replace($data[0],['id_tipo'=>19,'tipo_valor'=>'cantidad','cantidad'=>25]);
$data[]=array_replace($data[0],['id_tipo'=>57,'tipo_valor'=>'cantidad','cantidad'=>20]);
$plans=Targets::plans($data,2027);
$p['price']=290000000;
foreach($plans as &$item)$item['rows']=Targets::calculate($item+$p);
unset($item);
$jan=Targets::totals($plans,1);
verifySales($jan['budget']===700000000&&$jan['sales']===3&&$jan['pre']===null);
verifySales(Targets::totals([2997=>$plans[2997]],1)['pre']===25.0);
verifySales(Targets::totals($plans,2)['budget']===240000000);
echo "OK ventas\n";
$sampleQuota=['id_area'=>1,'year'=>2027,'month'=>1,'tipo_valor'=>'cantidad','id_tipo'=>5,'cantidad'=>12];
$teamQuota=[['id_empleado'=>1]+$sampleQuota,['id_empleado'=>2]+$sampleQuota];
verifySales(Targets::rentalQuota($teamQuota,2027)[1]===['people'=>2,'value'=>12.0]);
$teamQuota[1]['cantidad']=20;
verifySales(Targets::rentalQuota($teamQuota,2027)[1]['value']===null);
$checkPlan=['price'=>290000000,'budget'=>[1=>200000000,2=>240000000],'quota'=>[1=>12,2=>20],'captureGoal'=>[2=>0],'rotation'=>10,'buyers'=>2,'inventory'=>0,'strict'=>false,'share'=>null];
$checkRows=Targets::calculate($checkPlan);
verifySales($checkRows[1]['captureReference']===12&&$checkRows[2]['captureReference']===0);
