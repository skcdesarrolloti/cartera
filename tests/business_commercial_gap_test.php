<?php
declare(strict_types=1);
require dirname(__DIR__).'/app/autoload.php';
use App\Services\{BusinessCommercialGapService as Gap,BillingSeasonalityService as Season};
set_error_handler(static function($severity,$message,$file,$line){throw new ErrorException($message,0,$severity,$file,$line);});
$checks=0;$check=static function($v,$label)use(&$checks){if(!$v)throw new RuntimeException($label);$checks++;};
$weights=array_fill(1,12,1/12);$billing=['version'=>12,'reference_label'=>'SARIMA','reference'=>18000000000.,'target'=>18144000000.,'reference_months'=>Season::allocate(18000000000.,$weights),'target_months'=>Season::allocate(18144000000.,$weights)];
$model=static fn($count,$canon)=>['label'=>'Modelo probado','available'=>true,'count'=>$count,'canon'=>$canon,'months_count'=>array_fill(1,12,(int)($count/12)),'months_canon'=>array_fill(1,12,$canon/12),'rmse_count'=>3.];
$c=['inflation_pct'=>6.62,'flows'=>[]];foreach(['entries'=>[120.,240000000.],'exits'=>[60.,90000000.]]as$key=>[$count,$canon]){$m=$model($count,$canon);$c['flows'][$key]=['recommended'=>'model','base_count'=>100.,'base_canon'=>200000000.,'models'=>['model'=>$m],'selected'=>$m];}
$original=json_encode([$c,$billing]);$r=Gap::calculate($c,$billing,'auto_entries');
$check($r['available']&&$r['covered'],'Cubre brecha sin digitar porcentaje');
$check($r['additional_entries']===12,'Calcula doce contratos extra para 144 millones');
$check($r['selected']['entries']['count']===132,'Agrega solo el esfuerzo al modelo, no sustituye su base');
$check($r['selected']['exits']['count']==60,'No inventa una reducción de salidas');
$check(abs($r['comparison']['entries']['growth_vs_model']-10)<1e-8,'Calcula aumento del 10% frente al modelo');
$check(abs($r['comparison']['entries']['growth_vs_base']-32)<1e-8,'Distingue aumento del 32% frente al cierre');
$check($r['months'][1]['entries_contribution']===1000000.,'Entrada aporta medio mes inicial');
$check($r['months'][12]['entries_contribution']===23000000.,'Conserva cohortes de meses anteriores');
$check($r['contribution']===144000000.&&$r['remaining']===0.,'Cuadra brecha exacta anual');
$check($r['months'][1]['remaining']>0&&$r['months'][12]['cumulative_remaining']===0.,'Revela faltante inicial aun cubriendo el año');
$check(array_sum(array_column($r['months'],'explained'))===$r['explained'],'Doce meses de facturación explicada cuadran');
$check(json_encode([$c,$billing])===$original,'No modifica presupuesto de facturación ni histórico');
$p=Gap::calculate($c,$billing,'auto_price');$check($p['available']&&abs($p['alternatives']['price_pct']-.8)<1e-10,'Calcula incremento adicional equivalente');
$check($p['additional_entries']===0&&$p['avoided_exits']===0&&$p['contribution']===144000000.,'No suma alternativas simultáneamente');
$ret=Gap::calculate($c,$billing,'auto_retention');$check($ret['available']&&$ret['covered'],'Calcula retención necesaria');
foreach($ret['selected']['exits']['months_count']as$m=>$n){$check($n>=0&&$n<=5,'Retención acotada a salidas reales del modelo');$check($ret['selected']['exits']['months_canon'][$m]>=0,'No genera cánones negativos');}
$large=$billing;$large['target']=19000000000.;$large['target_months']=Season::allocate($large['target'],$weights);$max=Gap::calculate($c,$large,'auto_retention');$check(!$max['available']&&isset($max['alternatives']['retention']['maximum']),'Informa cuando toda la retención no alcanza');
$manual=$c;$manual['flows']['entries']['selected']=$r['selected']['entries'];$mr=Gap::calculate($manual,$billing,'manual');$check($mr['contribution']===144000000.,'Modo manual cuenta solo diferencia contra el modelo');
$zero=$billing;$zero['target']=$zero['reference'];$zero['target_months']=$zero['reference_months'];$z=Gap::calculate($c,$zero,'auto_entries');$check($z['additional_entries']===0&&$z['contribution']===0.,'Brecha cero no exige contratos adicionales');
$less=$zero;$less['target']-=1000;$less['target_months']=Season::allocate($less['target'],$weights);$l=Gap::calculate($c,$less,'auto_entries');$check($l['remaining']===-1000.,'Meta bajo modelo conserva el margen, no inventa ajuste negativo');
$none=Gap::calculate($c,[],'auto_entries');$check(!$none['available'],'Sin facturación no inventa una brecha');
$missing=$c;$missing['flows']['entries']['recommended']=null;$check(!Gap::calculate($missing,$billing,'auto_entries')['available'],'Sin pruebas comparables no selecciona un modelo arbitrario');
$vary=$c;$vary['flows']['exits']['models']['model']['months_canon'][1]=1.;$vary['flows']['exits']['models']['model']['canon']=array_sum($vary['flows']['exits']['models']['model']['months_canon']);$vr=Gap::calculate($vary,$billing,'auto_retention');$check($vr['available']&&$vr['selected']['exits']['months_canon'][1]>=0,'Usa canon por mes de salida para evitar pérdidas negativas');
$incomplete=$billing;unset($incomplete['target_months'][12]);$check(!Gap::calculate($c,$incomplete,'auto_entries')['available'],'No adopta una brecha con meses de facturación faltantes');
$unreconciled=$billing;$unreconciled['target_months'][1]+=1;$check(!Gap::calculate($c,$unreconciled,'auto_entries')['available'],'No acepta meses que no cuadran con el total anual');
echo "OK: $checks comprobaciones de brecha, metas automáticas y conciliación mensual.\n";
