<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require dirname(__DIR__).'/app/autoload.php';
use App\Services\{BillingForecastService as F,IncomeForecastHistoryService as H,BudgetAccountMatrixService as M,IncomeForecastAcademy as A};
$n=0;$check=static function($ok,$why)use(&$n){if(!$ok)throw new RuntimeException($why);$n++;};
$p=F::defaults(2026);$p['account_code']='41559501';$p['account_name']='Comisión';$p['observations']='Revisar contratos';$p['records']['2026-12']=['value'=>123.,'kind'=>'estimate','notes'=>'Estimado del analista'];
$source=[2026=>[1=>['41559501'=>['value'=>100.],'41559502'=>['value'=>9999.]],2=>['41559501'=>['value'=>0.]],3=>['41559501'=>['value'=>-10.]]]];
$r=H::propose($p,$source,$p['account_code'])['plan'];
$check($r['records']['2026-01']['value']===100.&&$r['records']['2026-02']['value']===0.,'No mezcla otra cuenta y conserva cero real');
$check($r['records']['2026-03']['value']===-10.&&$r['records']['2026-04']['value']===null,'Conserva ajustes y ausencias');
$check($r['records']['2026-12']===$p['records']['2026-12']&&$r['observations']===$p['observations'],'Conserva estimado sin fuente y observaciones');
$source[2026][12]['41559501']['value']=140.;$check(H::propose($r,$source,'41559501')['plan']['records']['2026-12']['kind']==='real','Real cargado sustituye diciembre estimado');
$check(F::validate($r,2026)['account_code']==='41559501','Identidad de cuenta persiste al validar');
$catalog=['4'=>['name'=>'Ingresos'],'41'=>['name'=>'Operacionales'],'41559501'=>['name'=>'Comisiones'],'41559502'=>['name'=>'Corretaje'],'13802001'=>['name'=>'Facturación']];
$snap=static fn($id,$amount)=>['id'=>$id,'calculation'=>['selected'=>['budget_months'=>array_fill(1,12,$amount),'annual'=>12*$amount]]];
$forecast=['41559501'=>$snap(101,10.25),'41559502'=>$snap(102,20.),'13802001'=>$snap(103,999999.)];
$m=(new M())->build($catalog,[],[],2027,[],$forecast);
$check($m['groups']['ingresos']['total']['value']===363.,'Total solo ingresos de detalle sin facturación ni duplicar padres');
$check($m['groups']['ingresos']['months'][1]['value']===30.25,'Mes suma cuentas y centavos exactamente');
$manual=\App\Services\BudgetAccountAnalysisService::defaults();$manual['foundation']='Soporte de prueba';$manual['rows']=[['name'=>'Concepto anterior','description'=>'Prueba aislada','method'=>'monthly','prior_amount'=>9999,'months'=>range(1,12)]];$manual=\App\Services\BudgetAccountAnalysisService::validate($manual,false);
$m=(new M())->build($catalog,[],[],2027,['41559501'=>['id'=>100,'plan'=>$manual]],$forecast);
$check($m['groups']['ingresos']['total']['value']===363.,'El pronóstico sustituye el detalle anterior de la misma cuenta sin sumarlo');
$forecast['41559502']=$snap(104,0.);$m=(new M())->build($catalog,[],[],2027,[],$forecast);
$check($m['groups']['ingresos']['total']['value']===123.,'Presupuesto cero explícito es completo');
unset($forecast['41559502']);$m=(new M())->build($catalog,[],[],2027,[],$forecast);
$check($m['groups']['ingresos']['total']['value']===null&&$m['groups']['ingresos']['total']['known']===123.,'Cuenta faltante se conserva pendiente sin inventar cero');
foreach(['41301003','41550505','41550506','41559501','41559502','41559503','41559504','41559506','41559507','41559511','41559513','42100501','42100502','42100503','42101001','42106001','42359505','42505001','42553501','42950501','42958101']as$code){$a=A::account($code,'Cuenta');$check(count($a)===4&&!in_array('',array_values($a),true),'Academia específica '.$code);}
echo "OK: $n comprobaciones de fuentes, identidad, academia y consolidación de ingresos.\n";
