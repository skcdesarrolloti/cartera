<?php
declare(strict_types=1);
require dirname(__DIR__).'/app/autoload.php';
use App\Services\{InvestmentBudgetService as S,BudgetAccountMatrixService};
set_error_handler(static function($n,$m,$f,$l){throw new ErrorException($m,0,$n,$f,$l);});
$n=0;$check=static function($ok,$msg)use(&$n){if(!$ok)throw new RuntimeException($msg);$n++;};
function investmentFixture(int $year=2027,array $extra=[]):array{return array_replace(['id'=>'investment-test-01','entity'=>'Banco de prueba','reference'=>'CDT-001','holder'=>'Empresa de prueba','type'=>'cdt','state'=>'active','method'=>'rate','certainty'=>'contract','capital'=>100000000.,'start'=>$year.'-01-01','maturity'=>($year+1).'-01-01','rate_pct'=>10.,'rate_unit'=>'ea','day_basis'=>365,'frequency'=>'maturity','retention_mode'=>'percent','retention_pct'=>4.,'retention_base_pct'=>100.,'fee_monthly'=>0.,'return_capital'=>true,'alert_days'=>30,'months'=>[],'observations'=>'Tarifa sintética de prueba, no recomendación tributaria'],$extra);}
function portfolio(array $r,int $y=2027):array{return S::validate(['year'=>$y,'status'=>'included','instruments'=>[$r]],$y);}
$p=portfolio(investmentFixture());$original=json_encode($p);$c=S::calculate($p,'2026-12-12');
$check($c['annual']['gross']===10000000.,'EA: 365 días generan diez millones brutos');
$check($c['annual']['cash']===0.&&$c['annual']['capital']===0.,'Pago de enero siguiente no es caja del año');
$check(json_encode($p)===$original,'Cálculo no cambia la ficha');
$next=$p;$next['year']=2028;$r=S::calculate($next,'2027-12-12');
$check($r['annual']['gross']===0.&&$r['totals']['cash'][1]===10000000.,'El año del pago no vuelve a causar los intereses');
$check($r['annual']['withholding']===400000.&&$r['annual']['net']===9600000.,'Retención simulada se resta de caja, no del ingreso');
$check($r['annual']['capital']===100000000.,'Recuperación del principal separada del rendimiento');
$monthly=portfolio(investmentFixture(2027,['frequency'=>'monthly']));$m=S::calculate($monthly,'2026-12-12');
$check(abs($m['totals']['cash'][2]-(round(100000000*(pow(1.1,31/365)-1),2)))<.01,'Cupón de enero se paga el primero de febrero');
$check($m['annual']['gross']>0&&$m['annual']['gross']<10000000.,'No supone reinversión de cupones mensuales');
foreach($m['totals']['gross']as$v)$check($v>=0,'Rendimiento mensual no negativo para tasa fija positiva');
$pending=portfolio(investmentFixture(2027,['maturity'=>'2027-12-31','retention_mode'=>'pending','retention_pct'=>null]));$q=S::calculate($pending,'2027-12-15');
$check($q['annual']['gross']!==null&&$q['annual']['net']===null,'Retención desconocida no inventa neto ni bloquea bruto');
$check($q['instruments']['investment-test-01']['signal']==='soon','Alerta de vencimiento cercano');
$check(S::calculate($pending,'2028-01-02')['instruments']['investment-test-01']['signal']==='overdue','Vencimiento pasado requiere revisar');
$p2=portfolio(investmentFixture(2027,['state'=>'redeemed','maturity'=>'2027-12-31']));$check(S::calculate($p2,'2028-01-02')['instruments']['investment-test-01']['signal']==='closed','Redención confirmada no muestra alarma vencida');
$cancelled=S::calculate(portfolio(investmentFixture(2027,['state'=>'cancelled'])),'2026-12-12');$check($cancelled['annual']['gross']===0.&&$cancelled['annual']['capital']===0.,'Cancelada se excluye');
$blank=S::calculate(S::defaults(2027));$check($blank['annual']['gross']===null,'Portafolio vacío no se convierte en ingreso cero');
$none=S::defaults(2027);$none['status']='none';$check(S::calculate($none)['annual']['gross']===0.,'Cero explícito permitido');
$mrows=[];for($i=1;$i<=12;$i++)$mrows[$i]=['gross'=>$i===2?-100:1000,'cash'=>1000,'withholding'=>40,'fee'=>10];
$fid=portfolio(investmentFixture(2027,['type'=>'fiducia','method'=>'statement','maturity'=>null,'review_date'=>'2027-02-01','months'=>$mrows]));$f=S::calculate($fid,'2027-01-15');
$check($f['annual']['gross']===10900.&&$f['annual']['net']===11400.,'Detalle fiduciario respeta pérdidas y diferencia de caja');
$fid['instruments'][0]['months'][3]['gross']=null;$check(S::calculate($fid)['annual']['gross']===null,'Mes vacío de extracto no se sustituye por cero');
$fidRate=portfolio(investmentFixture(2027,['type'=>'fiducia','certainty'=>'contract']));$check($fidRate['instruments'][0]['certainty']==='estimate','Tasa fiduciaria es hipótesis');
$opening=portfolio(investmentFixture(2027,['start'=>'2027-01-31','maturity'=>'2027-04-30','frequency'=>'monthly']));$op=S::calculate($opening);$check($op['totals']['cash'][2]>0&&$op['totals']['gross'][1]>0,'Apertura al fin de mes ajusta fecha sin saltar períodos');
$input=['year'=>2027,'status'=>'included','instruments'=>[investmentFixture(),array_replace(investmentFixture(),['id'=>'investment-test-02','entity'=>'Otra entidad','reference'=>'002'])]];$two=S::calculate(S::validate($input,2027));$check($two['annual']['gross']===20000000.,'Suma títulos una sola vez');
$matrix=(new BudgetAccountMatrixService())->build(['42100503'=>['name'=>'RENDIMIENTOS FINANCIEROS']],[],[],2027,[],['42100503'=>['id'=>9,'plan'=>['investment_budget'=>$p],'calculation'=>$c]]);
$check($matrix['groups']['ingresos']['total']['value']===10000000.,'Resumen de ingresos usa bruto, no caja ni principal');
foreach([['maturity'=>'2026-01-01'],['alert_days'=>1.5],['rate_pct'=>-1],['capital'=>-1],['retention_pct'=>101]]as$bad){$failed=false;try{portfolio(investmentFixture(2027,$bad));}catch(InvalidArgumentException){$failed=true;}$check($failed,'Rechaza parámetro inválido');}
echo "OK: $n comprobaciones de tasas, causación, caja, retenciones, vencimientos e integración anual.\n";
