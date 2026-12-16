<?php
declare(strict_types=1);
require dirname(__DIR__).'/app/autoload.php';
use App\Services\{BusinessApprovedScheduleService as S,BusinessMovementForecastService as F,BillingInflationService};
$n=0;$check=static function(bool $ok,string $message)use(&$n){$n++;if(!$ok)throw new RuntimeException($message);};
$p=F::defaults(2026);$p['planning_mode']='manual';$p['flows']['entries']=['mode'=>'count','value'=>292.,'selected'=>'analyst'];
$s=['year'=>2027,'billing_version'=>24,'input_signature'=>S::signature($p),'notes'=>'Edificio separado de la referencia; reales intactos.','months'=>[]];
foreach(range(1,12)as$m)$s['months'][$m]=['count'=>$m===1?18:25,'canon'=>($m===1?18:25)*2000000.];
$p['approved_schedule']=$s;$c=['flows'=>['entries'=>['base_canon'=>300000000.,'analyst'=>['nominal_growth'=>0.,'real_growth'=>0.],'selected'=>['count'=>1]]],'inflation_pct'=>6.];$before=serialize([$p,$c]);$r=S::apply($c,$p,['version'=>24]);
$check($r['flows']['entries']['selected']['months_count'][1]===18,'January survives recalculation');
$check($r['flows']['entries']['selected']['count']===293,'Annual sum derives from twelve months, never hardcoded');
$check($r['flows']['entries']['selected']['canon']===586000000.,'Annual canon reconciles');
$check($r['approved_schedule']['applied']===true&&serialize([$p,$c])===$before,'Pure calculation preserves actual inputs');
$roundTrip=json_decode(json_encode($p,JSON_THROW_ON_ERROR),true);$check(S::apply($c,$roundTrip,['version'=>24])['approved_schedule']['applied'],'Calendar survives JSON database round trip');
$check(!S::apply($c,$p,['version'=>25])['approved_schedule']['applied'],'Changed financial version requires review');
$changed=$p;$changed['flows']['entries']['value']=294.;$check(!S::apply($c,$changed,['version'=>24])['approved_schedule']['applied'],'New analyst input is not silently overridden');
foreach(['missing','fraction','value_without_count']as$case){$bad=$s;if($case==='missing')unset($bad['months'][12]);elseif($case==='fraction')$bad['months'][1]['count']=18.5;else{$bad['months'][1]['count']=0;$bad['months'][1]['canon']=1;}$rejected=false;try{S::validate($bad,2026);}catch(InvalidArgumentException){$rejected=true;}$check($rejected,'Reject invalid schedule '.$case);}
echo "OK: $n approved schedule checks.\n";
