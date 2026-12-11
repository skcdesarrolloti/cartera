<?php
declare(strict_types=1);
require dirname(__DIR__).'/app/autoload.php';
use App\Services\{InterestBudgetService as Interest,InterestPdfService as Pdf};
$checks=0;function check($ok,$label){global $checks;if(!$ok)throw new RuntimeException($label);$checks++;}
$base=Interest::defaults(2027);$base['loans_status']='none';$base['owners_status']='none';
$q=['id'=>'lease','name'=>'Ejemplo maquinaria','product_type'=>'leasing_financial','mode'=>'schedule','balance'=>1200,'schedule_text'=>"2027-02-01;500;12\n2027-03-01;500;7\n2027-04-01;200;2",'currency'=>'COP','asset_description'=>'Equipo de prueba','option_amount'=>200,'option_date'=>'2027-04-01','interest_treatment'=>'finance'];
foreach(array_keys(Interest::PRODUCTS)as$type){$test=$q;$test['product_type']=$type;$test['product_other']=$type==='other'?'Línea especial de prueba':'';$raw=$base;$raw['quotes']=[$test];check(Interest::validate($raw)['quotes'][0]['product_type']===$type,'Persists '.$type);}
$base['quotes']=[$q];$base['selected_quote']='lease';$base['new_start_date']='2027-01-01';$r=Interest::calculate(Interest::validate($base));check($r['annual']===21.&&$r['capital_annual']===1200.,'Lease expense excludes capital and option is counted once');check(array_sum($r['inflow'])===0.,'Lease asset financing is not company cash inflow');
$base['quotes'][0]['option_date']='2027-05-01';$r=Interest::calculate(Interest::validate($base));check($r['annual']===null,'Does not invent missing purchase option in table');
$base['quotes'][0]=$q;$base['quotes'][0]['interest_treatment']='pending';check(Interest::calculate(Interest::validate($base))['annual']===null,'Requires lease classification');
$base['quotes'][0]['interest_treatment']='rent';check(Interest::calculate(Interest::validate($base))['annual']===0.,'Does not post operating rent as interest');
$base['quotes'][0]=$q;$base['quotes'][0]['currency']='UVR';check(Interest::calculate(Interest::validate($base))['annual']===null,'Does not treat UVR as COP');
$r=Pdf::fromLines(['Valor Crédito solicitado $ 1.000,00','Fecha Capital Intereses','01/02/2027 $500,00 $10,00','01/03/2027 $500,00 $5,00'],'Ejemplo.pdf');check($r['balance']===1000.&&$r['detected_rows']===2,'Reads explicit capital-interest rows');
$r=Pdf::fromLines(['Total Cuota Pago de intereses Pago de capital Saldo de Capital','1 01/02/2027 $510,00 $10,00 $500,00 $500,00','2 01/03/2027 $505,00 $5,00 $500,00 $0'],'Ejemplo.pdf');check($r['detected_rows']===2&&$r['balance']===1000.,'Reconciles payment and decreasing balance');
$r=Pdf::fromLines(['Total Cuota Pago de intereses Pago de capital Saldo de Capital','1 01/02/2027 $530,00 $10,00 $500,00 $500,00'],'Ejemplo.pdf');check($r['detected_rows']===0,'Does not silently include insurance as interest');
$r=Pdf::fromLines([],'Escaneado.pdf');check($r['detected_rows']===0&&$r['balance']===null,'Does not invent scanned content');
echo "OK: $checks comprobaciones de productos, leasing y extracción de tablas.\n";
