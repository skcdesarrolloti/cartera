<?php
declare(strict_types=1);
require __DIR__.'/../app/autoload.php';
use App\Services\InvestmentLedgerReviewService as L;
$n=0;$check=static function($ok,$msg)use(&$n){if(!$ok)throw new RuntimeException($msg);$n++;};
$row=static fn($i,$type,$credit,$debit=0.)=>['source_row'=>$i,'type'=>$type,'voucher'=>$type==='C'?'same-month-voucher':'note-'.$i,'party'=>'Entidad '.$i,'date'=>'2026-07-31','description'=>'Soporte original','credit'=>$credit,'debit'=>$debit];
$raw=['file_name'=>'Auxiliar.xls','sheet'=>'Auxiliar','sha256'=>str_repeat('a',64),'control_total'=>330.,'rows'=>[$row(4,'NN',100.),$row(5,'NN',200.),$row(6,'C',10.),$row(7,'C',20.),$row(8,'SA',50.),$row(9,'SA',0.,50.)]];
$l=L::validate($raw,2026);$source=[2026=>[7=>['42100503'=>['value'=>330.]],9=>['42100503'=>['value'=>0.]],12=>['42100503'=>['value'=>0.]]]];$r=L::calculate($l,$source,2026,'2026-11');
$check(count($r['pending_notes'])===2&&$r['pending_notes_total']===300.,'Two notes remain pending; no assignment to investment');
$check($r['income_total']===330.&&$r['opening_net']===0.&&$r['movements']===4,'Opening reclassifications excluded from current income');
$check($r['months'][7]['difference']===0.,'Source reconciles with monthly P&G');
$check($r['months'][9]['auxiliary']===null&&$r['months'][9]['difference']===null,'Absent movement does not confirm zero');
$check($r['months'][12]['pyg']===null&&$r['months'][12]['auxiliary']===null,'Open December remains pending');
$check($l['rows'][2]['voucher']===$l['rows'][3]['voucher']&&$r['income_total']===330.,'Distinct rows sharing a voucher are preserved');
$bad=$raw;$bad['rows'][]=$raw['rows'][0];try{L::validate($bad,2026);throw new RuntimeException('Duplicate row accepted');}catch(InvalidArgumentException){$n++;}
$bad=$raw;$bad['control_total']=331.;try{L::validate($bad,2026);throw new RuntimeException('Incorrect control accepted');}catch(InvalidArgumentException){$n++;}
$bad=$raw;$bad['rows'][0]['date']='2027-07-31';try{L::validate($bad,2026);throw new RuntimeException('Incorrect year accepted');}catch(InvalidArgumentException){$n++;}
$check(L::validate($l,2026)===$l,'Saving and reloading normalized evidence is stable');
echo "$n auxiliary review checks passed\n";
