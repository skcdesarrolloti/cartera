<?php
require dirname(__DIR__).'/app/autoload.php';
use App\Services\DiscardAudit17 as A;
function testCase17($ok){if(!$ok)throw new Exception('Falla '.debug_backtrace()[0]['line']);}
foreach(['arriendo'=>94,'venta'=>35] as $line=>$n){
 $a=A::cases('2026-11',$line,[]);
 testCase17(count($a['rows'])===$n&&$a['archive']&&!$a['complete']);
 testCase17(array_sum(array_column(A::summary('2026-11',$line),'discard'))===$n);
}
$case=A::cases('2026-11','arriendo',[])['rows'][28190];
testCase17($case['priority']===1&&A::cases('2027-11','arriendo',[])['rows']===[]);
$fields=['independent'=>'1','authorized'=>'1','result'=>'recover','ref'=>'CASO 42','next'=>'2027-01-02'];
$check=fn($c,$f,$prior=null)=>A::validate($c,$f,12,'Supervisor',$prior,'2027-01-01');
testCase17($check($case,$fields)[0]==='recover');
testCase17($check($case,['result'=>'assigned','ref'=>'1234']+$fields,'recover')[0]==='assigned');
foreach([[['employee'=>12],[]],[['author'=>12],[]],[[],['authorized'=>'0']],[[],['result'=>'confirmed']],[[],['next'=>'']],[[],['independent'=>'0']],[[],['result'=>'assigned']],[[],['ref'=>'3000000000']],[['allowed'=>false],[]],[[],[],'blocked']] as $test){
 try{$check($test[0]+$case,$test[1]+$fields,$test[2]??null);throw new Exception('Permitido');}catch(DomainException|InvalidArgumentException){}
}
echo "OK controles de auditoría\n";
