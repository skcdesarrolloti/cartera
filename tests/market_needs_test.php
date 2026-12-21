<?php
require __DIR__.'/../app/autoload.php';
use App\Services\PropertyNeeds as N;
$day='2026-12-21';
$r=N::report([],$day);
if(count($r['rows'])!==14||$r['pending']!==14||$r['managed'])throw new Exception('Initial');
$base=['slot'=>'1','owner'=>'Mercadeo','day'=>$day,'week'=>$day,'due'=>'2027-01-20','note'=>'Prueba'];
$ticket=N::event(['kind'=>'ticket','ref'=>'0012','zones'=>'Manga, manga, Los Alpes, Crespo','seq'=>'0']+$base,$r,$day);
if($ticket['ticket']!=='12'||$ticket['extra']!=='Los Alpes, Manga, Crespo')throw new Exception('Alternativas');
$rows=[];
foreach(['ticket','contact','contact','capture','publish','close'] as $idx=>$kind){
    $e=N::event(['kind'=>$kind,'ref'=>'12','seq'=>(string)$idx,'price'=>'950000','match'=>'1']+$base,N::report($rows,$day),$day);
    $rows[]=['slot'=>1,'kind'=>$kind,'seq'=>$idx+1,'day'=>$day,'ticket'=>$e['ticket'],'contact_ref'=>$e['contact'],'property_ref'=>$e['property'],'cost'=>0]+$base;
}
$a=N::report($rows,'2026-12-28');
if($a['pending']!==13||$a['initial']!==13||$a['captured']||$a['mature']||$a['searches']!==1||count($a['trend'])!==2)throw new Exception('Arrastre');
$b=N::report($rows,'2027-03-02',$day);
if($b['captured']!==1||$b['owners']!==1||$b['managed']!==1||$b['placed']!==1||$b['published']!==1)throw new Exception('Conteos');
if(N::report($rows,'2027-03-02')['won']!==1)throw new Exception('Maduración');
foreach([['kind'=>'close'],['kind'=>'capture','match'=>1,'ref'=>'12','price'=>'1000000'],['kind'=>'contact','seq'=>'1','ref'=>'7']] as $bad){
    try{N::event($bad+['seq'=>'0']+$base,$r,$day);throw new Exception('Debió fallar');}catch(InvalidArgumentException){}
}
echo "Necesidades, alternativas, etapas y cortes OK\n";
