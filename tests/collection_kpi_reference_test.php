<?php
require dirname(__DIR__).'/app/autoload.php';
use App\Services\CollectionKpiReferenceService as S;
$control=['movement_version'=>3,'months'=>[]];$movement=['id'=>3,'calculation'=>['flows'=>['entries'=>['selected'=>['months_count'=>[],'months_canon'=>[]]]]]];$advisor=['result'=>['months'=>[]]];
for($m=1;$m<=12;$m++){$control['months'][$m]=['entries_count'=>10,'entries_canon'=>20000000.];$movement['calculation']['flows']['entries']['selected']['months_count'][$m]=10;$movement['calculation']['flows']['entries']['selected']['months_canon'][$m]=20000000.;$advisor['result']['months'][$m]=['count'=>10,'canon'=>20000000.];}
$n=0;$check=function($ok,$why)use(&$n){if(!$ok)throw new RuntimeException($why);$n++;};
$r=S::compare($control,$movement,$advisor);$check($r['count']===120.&&$r['canon']===240000000.,'Linked annual totals derive from complete months');$check($r['movement_match']&&$r['advisor_match']&&!$r['issues'],'Matching sources reconcile all months');
$copy=[$control,$movement,$advisor];$advisor['result']['months'][1]['count']=9;$r=S::compare($control,$movement,$advisor);$check(!$r['advisor_match']&&$r['movement_match']&&$r['issues'],'Advisor difference flagged without changing control');$check($control===$copy[0],'Audit cannot overwrite source values');
$advisor=$copy[2];$movement['id']=4;$r=S::compare($control,$movement,$advisor);$check($r['movement_match']&&$r['issues'],'Changed source version is visible even with equal amounts');
unset($control['months'][12]);$r=S::compare($control,$movement,$advisor);$check($r['count']===null&&$r['canon']===null,'Incomplete reference not totalled as complete');
$r=S::compare([],null,null);$check(!$r['movement_match']&&!$r['advisor_match']&&$r['issues'],'Missing references remain pending');
echo "OK: $n KPI source reconciliation checks\n";
