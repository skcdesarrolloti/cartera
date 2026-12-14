<?php
declare(strict_types=1);
require dirname(__DIR__).'/app/autoload.php';
use App\Services\{TechnologyExpenseCalculator as T,CurrencyExpenseBudgetService as C,TechnologyExpenseImportService as I,BudgetAccountAnalysisService as A};
$checks=0;$check=static function($ok,$message)use(&$checks){$checks++;if(!$ok)throw new RuntimeException($message);};
$c=T::defaults();$check(T::months(T::validate($c))[1]===null,'No inventa tarifa ni calendario');
$c['price']=100000;$c['quantity']=2;$c['payment_months']=[2,6,10];$c['increase_pct']=10;$c['increase_from']=6;$v=T::validate($c);$m=T::months($v);$check($m[1]===0.&&$m[2]===200000.&&$m[6]===220000.&&$m[10]===220000.,'Respeta calendario exacto y aumento desde junio');
$v['frequency']='quarterly';$v['start']=2;$m=T::months($v);$check($m[2]===200000.&&$m[5]===200000.&&$m[8]===220000.&&$m[11]===220000.&&$m[6]===0.,'Trimestre no equivale a cuatro meses');
$v['frequency']='annual';$v['start']=3;$m=T::months($v);$check(array_sum($m)===200000.&&$m[3]===200000.,'Renovación completa en marzo');
$v['mode']='usage';$v['monthly_quantities']=array_fill(1,12,0.);$v['monthly_quantities'][7]=3.;$m=T::months($v);$check($m[7]===330000.&&$m[1]===0.,'Consumo variable por mes');
$v['scope']='review';$check(T::months($v)[1]===null,'Destino pendiente no se convierte en cero');$v['scope']='outside';$check(array_sum(T::months($v))===0.,'Fuera de presupuesto conserva factores sin costo');
$v['scope']='company';$v['enabled']=false;$check(array_sum(T::months($v))===0.,'Desactivado no borra factores');
$row=static fn($id,$currency,$technology)=>['id'=>$id,'name'=>'Servicio sintético '.$id,'category'=>'Licencias','currency'=>$currency,'observations'=>'Soporte de prueba','months'=>array_fill(1,12,999999),'technology'=>$technology];
$p=C::defaults();$p['annual_fx']=4000;$p['rows']=[$row('uno','USD',$c),$row('dos','COP',$c)];$p=C::validate($p);$r=C::calculate($p);$check($r['annual']===640000.*4001,'Importes calculados sustituyen valores enviados por el cliente');
$roundtrip=C::calculate(json_decode(json_encode($p),true));$check($roundtrip['annual']===$r['annual']&&$roundtrip['months']===$r['months'],'Guardar y leer JSON no convierte cero en pendiente');
$p['annual_fx']=5000;$check(C::calculate($p)['annual']===640000.*5001,'Dólar modifica solo las partidas USD');
$p['annual_fx']=null;$check(C::calculate($p)['annual']===null&&C::calculate($p)['known_annual']===640000.,'Sin dólar conserva COP y marca USD pendiente');
$p['rows'][0]['calculator']=[];try{C::validate($p);$check(false,'Debe rechazar dos calculadores');}catch(InvalidArgumentException){$check(true,'Una fórmula por servicio');}
$invalid=$c;$invalid['payment_months']=[13];try{T::validate($invalid);$check(false,'Debe rechazar mes13');}catch(InvalidArgumentException){$check(true,'Calendario validado');}
$draft=A::defaults();$draft['technology_draft']=['config'=>C::defaults()];$check(A::calculate($draft)['annual']===null,'Propuesta no se aplica al presupuesto');
$source=getenv('CARTERA_TECH_SOURCE_XLSX');if($source){$imp=I::read($source,basename($source),2027);$check(count($imp['config']['rows'])===19,'Lee los19 servicios');$check($imp['reference']['calculated_annual']===$imp['reference']['cached_annual'],'Reconciliación independiente con resumen Excel');$licenses=array_values(array_filter($imp['config']['rows'],static fn($r)=>str_contains($r['name'],'Microsoft 365')));$check(count($licenses)===2&&$licenses[0]['technology']['scope']==='company'&&$licenses[1]['technology']['scope']==='company','Incluye ambas licencias por separado');foreach($licenses as$l)$check($l['months'][3]===506000.&&array_sum($l['months'])===506000.,'Licencia con aumento y mes conservado');try{I::read($source,basename($source),2028);$check(false,'Debe rechazar otra vigencia');}catch(InvalidArgumentException){$check(true,'Año importado validado');}}
echo 'OK: '.$checks." comprobaciones de tecnología.\n";
