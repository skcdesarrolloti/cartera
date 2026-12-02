<?php
declare(strict_types=1);
namespace App\Services;

/** Lectura condicionada por las fuentes del modelo, sin recomendar ajustes contables. */
final class CashFlowDiagnosticService
{
  public function build(array $report,string $method='indirecto'):array
  {
    $method=$method==='directo'?'directo':'indirecto';$s=$report['summary']??[];$m=$report['metrics']??[];
    $read=static function(array $a,string $k):?float{$v=$a[$k]??null;return is_numeric($v)&&is_finite((float)$v)?(float)$v:null;};
    $money=static fn(float $v):string=>'$'.number_format(abs($v)<.005?0:$v,2,',','.');
    $operation=$read($s,'flujo_operacion_'.$method);$net=$read($s,'flujo_neto_'.$method);
    $investment=$read($s,'flujo_inversion');$financing=$read($s,'flujo_financiacion');
    $gap=$read($s,'conciliacion_'.($method==='directo'?'directa':'indirecta'));
    $profit=$read($s,'utilidad_neta_usada');$dep=$read($s,'depreciacion_usada');$cxc=$read($m,'variacion_cxc');$inv=$read($m,'variacion_inventarios');$cxp=$read($m,'variacion_cxp');
    $cards=[];$actions=[];
    if($operation===null)$cards[]=['title'=>'¿La operación genera o consume efectivo?','text'=>'Falta información para leer la operación. No se completa con cero.'];
    else{
      $text=$operation>0?'El modelo estima generación operativa de '.$money($operation).'.':($operation<0?'El modelo estima consumo operativo de '.$money(abs($operation)).'.':'El modelo estima una operación sin aporte neto de efectivo.');
      if($profit!==null&&$dep!==null&&$cxc!==null&&$inv!==null&&$cxp!==null){
        $working=-$cxc-$inv+$cxp;
        $text.=' La utilidad más depreciación aporta '.$money($profit+$dep).' y el cambio de cartera, inventarios y obligaciones aporta '.$money($working).'.';
        if($cxp>0)$text.=' El aumento de obligaciones de '.$money($cxp).' es parte del soporte de ese resultado: no equivale a un cobro y puede incluir recursos de terceros.';
      }
      $text.=' Es una reconstrucción; falta separar caja propia y ajena y verificar los movimientos efectivos.';
      $cards[]=['title'=>'¿La operación genera o consume efectivo?','text'=>$text];
      if($operation<0)$actions[]=['priority'=>'Operación','action'=>'Revisar los cobros pendientes y el calendario de pagos para identificar cómo se financia el consumo estimado. Un déficit operativo no equivale automáticamente a pérdida contable.'];
      if($profit!==null&&$profit>0&&$operation<0)$actions[]=['priority'=>'Utilidad frente a caja','action'=>'Hay utilidad contable y consumo operativo estimado: conciliar cartera, anticipos y obligaciones antes de interpretar la rentabilidad como disponibilidad de dinero.'];
    }
    if($operation!==null&&$investment!==null&&$financing!==null&&$net!==null){
      $uses=max(0,-$investment)+max(0,-$financing);
      $text='Inversión: '.$money($investment).'; financiación: '.$money($financing).'.';
      if($investment<0)$text.=' La inversión negativa es un uso estimado para activos; por sí sola no significa un mal resultado.';
      if($financing<0)$text.=' La financiación negativa indica reducción neta estimada de deuda/aportes/distribuciones según las cuentas; verificar los pagos, no interpretarla como pérdida.';
      if($operation>0&&$uses>0)$text.=$operation>=$uses?' En la reconstrucción, la operación alcanza a cubrir esos usos netos estimados.':' En la reconstrucción, la operación no alcanza a cubrir esos usos netos estimados.';
      if($operation<0&&$financing>0)$text.=' Hay consumo operativo y aporte de financiación: revisar la dependencia de recursos externos.';
      $text.=' El flujo neto calculado es '.$money($net).'. No es el saldo bancario ni un importe disponible para repartir.';
      $cards[]=['title'=>'¿A dónde va el efectivo y cómo se financia?','text'=>$text];
    }
    if($gap===null)$quality='No hay datos suficientes para comprobar la conciliación.';
    elseif(abs($gap)<=.01)$quality='La suma coincide aritméticamente con el cambio del efectivo. Esto no acredita los cobros/pagos ni que el dinero sea propio y libre.';
    elseif($gap<0)$quality='La diferencia es '.$money($gap).': el modelo explica '.$money(abs($gap)).' más de aumento del efectivo del que muestran los saldos. Es un pendiente de las fuentes, no un pago ni una pérdida demostrada.';
    else $quality='La diferencia es '.$money($gap).': el aumento observado del efectivo supera al explicado por el modelo. Falta identificar las partidas; no se trata automáticamente como un ingreso adicional.';
    $quality.=' La coincidencia del directo aproximado con el indirecto no es una validación independiente: ambos usan saldos y PYG.';
    $cards[]=['title'=>'¿Qué tan firme es esta conclusión?','text'=>$quality];
    foreach((array)($report['variaciones_auditoria']??[])as$group)foreach((array)($group['rows']??[])as$row){
      $code=(string)($row['cuenta_aux']??'');$change=(float)($row['variacion']??0);
      if($code==='13802001'&&abs($change)>.01)$actions[]=['priority'=>'Cartera y anticipos','action'=>'La 13802001 cambia '.$money($change).'. Separar comisiones propias, cartera administrada y anticipos asegurados; cruzar recobros con pagos por contrato.'];
      if($code==='28150501'&&abs($change)>.01)$actions[]=['priority'=>'Recursos de propietarios','action'=>'La 28150501 cambia '.$money($change).'. Conciliar liquidaciones y giros a propietarios; el aumento de una obligación ajena no es ingreso propio.'];
    }
    $actions[]=['priority'=>'Fuentes y pagos','action'=>'Completar la conciliación y los movimientos de caja/bancos; verificar impuestos, inversión y capital de deuda efectivamente pagados. Mantener el balance aprobado sin ajustes para forzar el flujo.'];
    return ['cards'=>$cards,'actions'=>$actions];
  }
}
