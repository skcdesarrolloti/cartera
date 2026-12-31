<?php
require dirname(__DIR__).'/app/autoload.php';
use App\Services\{PortalReview,Goals18};
function check17($ok){if(!$ok)throw new Exception('Control de descartes '.debug_backtrace()[0]['line']);}
$base=['descartes_validados'=>4,'descartes_justificados'=>3,'visitas_descartadas'=>2,'visitas_descartadas_sin_revision'=>1];
check17(PortalReview::review17($base)===['percent'=>75,'visits'=>2,'missing'=>1]);
check17(PortalReview::review17(['descartes_validados'=>0]+$base)===['percent'=>null,'visits'=>null,'missing'=>null]);
check17(PortalReview::review17(['descartes_validados'=>1,'visitas_sin_gestion'=>0])['missing']===null);
check17(PortalReview::review17(['visitas_descartadas_sin_revision'=>0]+$base)['missing']===0);
$input=['version'=>'0','amber'=>80,'justified17'=>98,'unreviewed17'=>1];
$s=Goals18::revise([],2027,'venta',$input,1);
check17(Goals18::lights($s,2027,'venta')['justified17']===98);
check17(Goals18::lights($s,2027,'arriendo')['justified17']===100&&Goals18::lights($s,2028,'venta')['unreviewed17']===0);
foreach([['unreviewed17'=>''],['unreviewed17'=>-1],['justified17'=>101]] as $bad){
 try{Goals18::revise([],2027,'venta',$bad+$input,1);throw new Exception('Invalid');}catch(InvalidArgumentException){}
}
echo "OK revisión mensual\n";
