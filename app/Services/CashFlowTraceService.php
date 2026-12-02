<?php
declare(strict_types=1);
namespace App\Services;

/** Explica importes ya calculados; no cambia las fórmulas ni los registros. */
final class CashFlowTraceService
{
  public function describe(string $label, string $method, array $report): array
  {
    $s=(array)($report['summary']??[]);$p=(array)($report['pyg_trace']??[]);
    $audit=array_column((array)($report['variaciones_auditoria']??[]),null,'codigo');
    $n=static fn($v):string=>!is_numeric($v)?'Sin información':((float)$v<0?'−':'').'$'.number_format(abs((float)$v),2,',','.');
    $v=static fn($key)=>$s[$key]??null;
    $t=static fn($key)=>$p[$key]['total']??null;
    $d=static fn($key)=>$audit[$key]['variacion']??null;
    $out=['formula'=>'','reason'=>'','groups'=>[]];
    $group=function(string $code,int $factor=1,string $kind='balance')use(&$out,$audit,$p){
      $source=$kind==='pyg'?($p[$code]??[]):($audit[$code]??[]);
      $out['groups'][]=['kind'=>$kind,'code'=>$code,'factor'=>$factor,'source'=>$source];
    };
    $profitGroups=function()use($group){foreach(['ING_OP'=>1,'ING_NO_OP'=>1,'EGRESOS_OP'=>-1,'GASTOS_NO_OP'=>-1,'IMP_GANAN'=>-1]as$c=>$f)$group($c,$f,'pyg');};
    if(str_contains($label,'Utilidad neta')){
      $out['formula']=$n($t('ING_OP')).' + ('.$n($t('ING_NO_OP')).') − ('.$n($t('EGRESOS_OP')).') − ('.$n($t('GASTOS_NO_OP')).') − ('.$n($t('IMP_GANAN')).') = '.$n($v('utilidad_neta_usada'));
      $out['reason']='Ingresos suman; costos, gastos e impuesto del PYG restan. Se respeta el signo registrado de cada cuenta. La depreciación ya incluida en gastos no se resta de nuevo para obtener la utilidad.';$profitGroups();
    }elseif(str_contains($label,'Mas: depreciacion')){
      $out['formula']='+ ('.$n($v('depreciacion_usada')).')';$out['reason']='Se agrega la depreciación registrada al conciliar utilidad y caja porque no es un pago del período. No es un cobro ni la variación de la cuenta 1592. Un valor registrado negativo conserva su signo.';$group('DEP_ANUAL',1,'pyg');
    }elseif(str_contains($label,'variacion cuentas por cobrar')||str_contains($label,'variacion inventarios')){
      $code=str_contains($label,'cuentas por cobrar')?'VAR_CXC':'VAR_INVT';$out['formula']='− ('.$n($audit[$code]['saldo_actual']??null).' − ('.$n($audit[$code]['saldo_comparar']??null).')) = − ('.$n($d($code)).')';$out['reason']='Variación = cierre − apertura; el efecto usa el signo contrario. Si el saldo aumenta, retiene recursos y resta en la reconstrucción; si disminuye, el ajuste suma. No acredita por sí solo un cobro o pago bancario.';$group($code,-1);
    }elseif(str_contains($label,'variacion cuentas por pagar')){
      $out['formula']='+ ('.$n($audit['VAR_CXP']['saldo_actual']??null).' − ('.$n($audit['VAR_CXP']['saldo_comparar']??null).')) = + ('.$n($d('VAR_CXP')).')';$out['reason']='El modelo suma la variación: obligaciones que aumentan representan pagos aún no realizados; si disminuyen, el ajuste resta. El grupo 26 se incluye una sola vez. No se trata el aumento de una provisión como un cobro.';$group('VAR_CXP');
    }elseif(str_contains($label,'Cobros')){
      $out['formula']=$n($t('ING_OP')).' + ('.$n($t('ING_NO_OP')).') − ('.$n($d('VAR_CXC')).')';$out['reason']='Ingresos del PYG menos aumento de cartera; una caída de cartera cambia la resta por una suma. Es una reconstrucción, no el auxiliar bancario de cobros.';$group('ING_OP',1,'pyg');$group('ING_NO_OP',1,'pyg');$group('VAR_CXC',-1);
    }elseif(str_contains($label,'Pagos operativos')){
      $out['formula']='− [ '.$n($t('EGRESOS_OP')).' + ('.$n($t('GASTOS_NO_OP')).') − ('.$n($t('DEP_ANUAL')).') + ('.$n($d('VAR_INVT')).') − ('.$n($d('VAR_CXP')).') ]';$out['reason']='Se incluyen los gastos operacionales y no operacionales una sola vez y se retira la depreciación, que no es un pago. Se agrega el cambio de inventarios y se resta el cambio de obligaciones. El signo exterior presenta el resultado como salida estimada. Esto no reclasifica cuentas en la matriz ni certifica pagos bancarios; si el resultado cambia de signo, conserva su carácter de reconstrucción.';$group('EGRESOS_OP',-1,'pyg');$group('GASTOS_NO_OP',-1,'pyg');$group('DEP_ANUAL',1,'pyg');$group('VAR_INVT',-1);$group('VAR_CXP');
    }elseif(str_contains($label,'Pagos de impuesto')){
      $out['formula']='− ('.$n($v('impuesto_usado')).')';$out['reason']='Referencia contable del impuesto del PYG; no es un pago bancario verificado. Se conserva el cero registrado y no se sustituye por un porcentaje de la utilidad. Falta contrastar pagos efectivos y obligaciones tributarias; cero en el PYG no demuestra que no se hayan pagado impuestos.';$group('IMP_GANAN',-1,'pyg');
    }elseif(str_contains($label,'Flujo neto de operacion')){
      $out['formula']=$method==='indirecto'?$n($v('utilidad_neta_usada')).' + ('.$n($v('depreciacion_usada')).') − ('.$n($d('VAR_CXC')).') − ('.$n($d('VAR_INVT')).') + ('.$n($d('VAR_CXP')).')':'Cobros estimados − pagos operativos estimados − impuesto usado';$out['reason']='Suma algebraica de los renglones de operación de este método. Sus cuentas se abren en los renglones anteriores; no se vuelven a sumar auxiliares ni se introduce un ajuste.';
    }elseif(str_contains($label,'inversion')||str_contains($label,'activos (15-19')){
      $out['formula']='Inversión neta = − ('.$n($d('VAR_ANC')).' − ('.$n($d('VAR_ANC_NO_CAJA')).')) = '.$n($v('flujo_inversion'));
      if(str_contains($label,'Uso estimado'))$out['formula'].'. Uso = −máximo(0, −inversión neta)';
      if(str_contains($label,'Recuperacion'))$out['formula'].'. Recuperación = máximo(0, inversión neta)';
      $out['reason']='Se excluye la depreciación acumulada 1592 y se invierte el cambio de la base elegible. Un aumento de esa base resta; una disminución suma en la estimación. Cada auxiliar mostrado abajo pertenece a 15–19 sin 1592: no se incluyen cuentas padre dos veces. No demuestra pagos ni ventas cobradas.';$group('VAR_BASE_INVERSION',-1);
    }elseif(str_contains($label,'Variacion deuda financiera')){
      $out['formula']='+ ('.$n($d('VAR_DEUDA')).')';$out['reason']='La variación de deuda suma si aumenta y resta si disminuye. Deben distinguirse desembolsos, amortización y movimientos sin efectivo.';$group('VAR_DEUDA');
    }elseif(str_contains($label,'Aportes de capital')){
      $out['formula']='+ ('.$n($d('VAR_APORTES')).')';$out['reason']='El modelo suma el cambio de 31/32. Una capitalización o reclasificación sin ingreso de efectivo no acredita caja y requiere soporte.';$group('VAR_APORTES');
    }elseif(str_contains($label,'Dividendos decretados')){
      $out['formula']='− máximo(0, '.$n($d('VAR_DIV')).')';$out['reason']='La regla se aplica al cambio total del grupo 35, no a cada auxiliar por separado. Un cambio negativo no se interpreta como cobro. Los valores del detalle explican el cambio del grupo; decretar dividendos no acredita su pago.';$group('VAR_DIV');
    }elseif(str_contains($label,'Flujo neto de financiacion')){
      $out['formula']=$n($d('VAR_DEUDA')).' + ('.$n($d('VAR_APORTES')).') − máximo(0, '.$n($d('VAR_DIV')).')';$out['reason']='Deuda y aportes se suman con su signo; solo el aumento neto positivo de dividendos se resta según la regla actual del modelo. No se vuelve a incluir el grupo 28 en financiación.';$group('VAR_DEUDA');$group('VAR_APORTES');$group('VAR_DIV');
    }elseif(str_contains($label,'Flujo neto del periodo')){
      $out['formula']=$n($v('flujo_operacion_'.$method)).' + ('.$n($v('flujo_inversion')).') + ('.$n($v('flujo_financiacion')).')';$out['reason']='Suma de operación, inversión y financiación con sus signos; no es la suma de saldos contables entre meses.';
    }elseif(str_contains($label,'Variacion real de efectivo')){
      $out['formula']=$n($v('efectivo_final')).' − ('.$n($v('efectivo_inicial')).')';$out['reason']='Saldo final menos inicial del grupo 11. Se muestra el cambio observado, no se aplica la regla de signo contrario de cartera.';$group('VAR_EFECTIVO');
    }elseif(str_contains($label,'Diferencia de conciliacion')){
      $out['formula']=$n($v('variacion_efectivo')).' − ('.$n($v('flujo_neto_'.$method)).')';$out['reason']='Compara el cambio observado con el flujo calculado. Un resultado negativo indica que la explicación supera al cambio observado; uno positivo indica que explica menos. La diferencia no se agrega como partida de caja.';
    }
    return $out;
  }
}
