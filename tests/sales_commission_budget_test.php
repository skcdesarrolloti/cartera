<?php
declare(strict_types=1);
require dirname(__DIR__).'/app/autoload.php';
use App\Services\{SalesCommissionBudgetService as S,MonthlyPayrollService as P,BudgetAccountMatrixService as Matrix};
$n=0;$check=static function($ok,$label)use(&$n){$n++;if(!$ok)throw new RuntimeException($label);};
$advisor=static fn($id,$type,$employee='')=>['id'=>$id,'name'=>'Asesor '.$id,'type'=>$type,'employee_id'=>$employee,'notes'=>'Acuerdo conservado','months'=>array_fill(1,12,['sales'=>500000000,'fee_pct'=>3,'advisor_pct'=>40])];
$p=S::defaults();$p['foundation']='Metas comerciales por asesor';$p['advisors']=[$advisor('laboral','employee','p1'),$advisor('externo','external')];$p=S::validate($p);$c=S::calculate($p);
$check($c['totals']['gross'][1]===30000000.,'Ingreso bruto de dos asesores');$check($c['totals']['employee'][1]===6000000.&&$c['totals']['external'][1]===6000000.,'Separa vinculación');$check($c['annual']['gross']===360000000.,'Suma doce meses');$check($c['annual']['external']===72000000.,'Costo anual externo');$check($c['annual']['margin']===216000000.,'Margen antes de cargas');
$q=$p;$q['advisors'][0]['months'][1]['sales']=null;$check(S::calculate($q)['annual']['gross']===null,'No inventa cero faltante');$q['advisors'][0]['months'][1]['sales']=0.;$q['advisors'][0]['months'][1]['fee_pct']=null;$check(S::calculate($q)['totals']['gross'][1]===15000000.,'Cero explícito sin exigir tarifa');
foreach([static function()use($p){$p['advisors'][1]['months'][1]['fee_pct']=101;S::validate($p);},static function()use($p){$p['advisors'][]=$p['advisors'][0];S::validate($p);},static function()use($p){$p['advisors'][1]['type']='employee';$p['advisors'][1]['employee_id']='p1';S::validate($p);}]as$bad){try{$bad();$check(false,'Debe rechazar');}catch(InvalidArgumentException){$check(true,'Validación rechaza duplicados y tarifas');}}
$catalog=[];foreach(P::COMPONENTS as[$label,$kind,$code])if($code!=='')$catalog[$code]=['name'=>$label];foreach(['41559503'=>'COMISIONES VENTAS','51950505'=>'COMISIONES EXTERNAS']as$code=>$name)$catalog[$code]=['name'=>$name];
$plan=P::defaults(2027,$catalog);$plan['parameters']['minimum']=2000000;$plan['parameters']['transport']=0;$plan['people']=[['id'=>'p1','name'=>'Empleado real de prueba','role'=>'Asesor','salary'=>3000000,'days'=>30,'commission_amount'=>123,'exemption'=>'no','transport_mode'=>'no','arl'=>.522]];$plan=P::validate($plan,$catalog);
$snapshot=['id'=>42,'plan'=>['sales_commission_budget'=>$p],'calculation'=>$c];$copy=json_encode($plan);$base=P::calculate($plan,2027,1,$catalog);$calc=P::calculate($plan,2027,1,$catalog,null,$snapshot);
$check($calc['components']['comisiones']['amount']===6000000.,'Reemplaza manual, no 6000123');$check($calc['lines'][0]['benefits_base']===9000000.,'Comisión salarial integra prestaciones');$check(abs($calc['components']['prima']['amount']-750000)<.01,'Prima sobre base con comisión');$check($calc['components']['pension_empresa']['amount']===1080000.,'Aportes se recalculan');$check(json_encode($plan)===$copy,'No reescribe snapshot de nómina');
$snaps=[];for($m=1;$m<=12;$m++)$snaps[$m]=['id'=>$m,'plan'=>$plan];$check(!S::payrollIssues($p,$snaps,2027),'Vinculación completa');unset($snaps[3]);$check(count(S::payrollIssues($p,$snaps,2027))===1,'Detecta mes sin nómina');$snaps[3]=['id'=>3,'plan'=>$plan];$snaps[3]['plan']['people'][0]['benefits_override']=3000000;$check(count(S::payrollIssues($p,$snaps,2027))===1,'No adivina ajuste de base manual');$snaps[3]['plan']=$plan;
$matrix=(new Matrix())->build($catalog,[],$snaps,2027,[],['41559503'=>$snapshot]);$find=static function($mat,$code){foreach($mat['groups']as$g)foreach($g['rows']as$r)if($r['code']===$code)return$r;throw new RuntimeException('Falta cuenta '.$code);};
$check($find($matrix,'41559503')['total']['value']===360000000.,'Ingreso llega al resumen anual');$check($find($matrix,'51950505')['total']['value']===72000000.,'Costo externo llega al resumen anual');$check($find($matrix,'51051805')['total']['value']===72000000.,'Comisión laboral llega por nómina');$check(abs($find($matrix,'51053605')['total']['value']-9000000)<.01,'Prestaciones anuales incluyen comisión');
$matrix2=(new Matrix())->build($catalog,[],$snaps,2027,[],['41559503'=>$snapshot]);$check($matrix===$matrix2,'Recalcular no duplica fuentes');
$legacy=\App\Services\BudgetAccountAnalysisService::defaults();$legacy['no_budget']=true;$legacy['foundation']='Fuente anterior conservada';
$overridden=(new Matrix())->build($catalog,[],$snaps,2027,['51950505'=>['id'=>99,'plan'=>$legacy]],['41559503'=>$snapshot]);$check($find($overridden,'51950505')['total']['value']===72000000.,'Fuente externa reemplaza análisis anterior sin sumarlo');
$none=$p;$none['status']='none';$zero=S::calculate($none);$check($zero['annual']['gross']===0.&&$zero['employees']['p1'][1]===0.,'Cero explícito excluye comisiones vinculadas');
$badPlan=$plan;$badPlan['people'][0]['benefits_override']=1000000;$calc=P::calculate($badPlan,2027,1,$catalog,null,$snapshot);$check($calc['components']['prima']['amount']===null,'Base manual posterior queda pendiente en vez de omitir cargas');
// Una comisión pendiente de otro funcionario no oculta lo ya calculado del asesor de ventas.
$partial=$plan;$pending=$partial['people'][0];$pending['id']='p2';$pending['name']='Otro funcionario pendiente';$pending['commission_amount']=null;$pending['commission_pending']=true;$partial['people'][]=$pending;
$partialCalc=P::calculate($partial,2027,1,$catalog,null,$snapshot);
$check($partialCalc['components']['comisiones']['amount']===null&&$partialCalc['components']['comisiones']['known']===6000000.,'Componente parcial conserva comisión laboral conocida');
$partialSnaps=[];for($m=1;$m<=12;$m++)$partialSnaps[$m]=['id'=>$m,'plan'=>$partial];
$partialMatrix=(new Matrix())->build($catalog,[],$partialSnaps,2027,[],['41559503'=>$snapshot]);$commission=$find($partialMatrix,'51051805');
$check($commission['months'][1]['value']===null&&$commission['months'][1]['known']===6000000.,'51051805 muestra importe conocido y pendiente separado');
$check($commission['total']['value']===null&&$commission['total']['known']===72000000.,'Acumula comisión laboral conocida sin declarar cierre completo');
$check($find($partialMatrix,'51950505')['total']['value']===72000000.,'Mantiene separados consultores externos');
$check($partialMatrix===(new Matrix())->build($catalog,[],$partialSnaps,2027,[],['41559503'=>$snapshot]),'Recalcular importes conocidos no duplica comisiones');
echo "OK: $n comprobaciones de comisiones de venta, nómina y matriz anual.\n";
