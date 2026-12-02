<?php
declare(strict_types=1);
namespace App\Services;

/** Series comparables y trazables; no cambia el cálculo ni las fuentes del corte principal. */
final class CashFlowTrendService
{
  public function build(array $snapshots,array $profitRows,int $year,int $cut):array
  {
    $cut=max(1,min(12,$cut));$profit=[];
    foreach($profitRows as$y=>$rows)foreach($rows as$r)$profit[(int)$y][(int)$r['mes']]=$r;
    $make=function(int $startYear,int $startMonth,int $endYear,int $endMonth,array $range)use($snapshots):array{
      $point=$this->point($snapshots[$startYear][$startMonth]??[],$snapshots[$endYear][$endMonth]??[],$range);
      $point['opening_source']=$snapshots['_source_notes'][$startYear][$startMonth]??'Saldo suministrado para la apertura.';
      $point['closing_source']=$snapshots['_source_notes'][$endYear][$endMonth]??'Saldo suministrado para el cierre.';
      if($point['available'])$point['reason'].=' Apertura: '.$point['opening_source'].' Cierre: '.$point['closing_source'];
      return $point;
    };
    $monthly=[];$accumulated=[];
    foreach([$year-1,$year]as$y)for($m=1;$m<=12;$m++){
      if($m>$cut){$point=['available'=>false,'reason'=>'Posterior al mes seleccionado.'];$monthly[$y][$m]=$point;$accumulated[$y][$m]=$point;continue;}
      $startYear=$m===1?$y-1:$y;$startMonth=$m===1?12:$m-1;
      $monthly[$y][$m]=$make($startYear,$startMonth,$y,$m,[$profit[$y][$m]??null]);
      $range=[];for($i=1;$i<=$m;$i++)$range[]=$profit[$y][$i]??null;
      $accumulated[$y][$m]=$make($y-1,12,$y,$m,$range);
    }
    $annual=[];$annualFull=[];
    for($y=max(1900,$year-4);$y<=$year;$y++){
      $range=[];for($i=1;$i<=$cut;$i++)$range[]=$profit[$y][$i]??null;
      $annual[$y]=$make($y-1,12,$y,$cut,$range);
      $fullRange=[];for($i=1;$i<=12;$i++)$fullRange[]=$profit[$y][$i]??null;
      $annualFull[$y]=$make($y-1,12,$y,12,$fullRange);
    }
    return ['year'=>$year,'cut'=>$cut,'monthly'=>$monthly,'accumulated'=>$accumulated,'annual'=>$annual,'annual_full'=>$annualFull];
  }

  private function point(array $opening,array $closing,array $profits):array
  {
    // Un corte sin saldos no acredita una apertura o un cierre cero de la entidad.
    if(!$this->hasBase($opening))return ['available'=>false,'reason'=>'Falta un corte de apertura con saldos reales suficientes.'];
    if(!$this->hasBase($closing))return ['available'=>false,'reason'=>'Falta un corte de cierre con saldos reales suficientes.'];
    $totals=array_fill_keys(['resultado_total','resultado_depreciacion','resultado_ing_oper','resultado_ing_no_oper','resultado_egresos_oper','resultado_gastos_no_oper','resultado_impuesto'],0.0);
    foreach($profits as$r){
      if(!is_array($r)||empty($r['available_metrics']['utilidad_final']))return ['available'=>false,'reason'=>'Faltan resultados del período; no se completan con cero.'];
      foreach($totals as$k=>$_){$v=$r[$k]??null;if(!is_numeric($v)||!is_finite((float)$v))return ['available'=>false,'reason'=>'Hay componentes del PYG sin valor numérico.'];$totals[$k]+=(float)$v;}
    }
    $codes=array_unique([...array_keys($opening),...array_keys($closing)]);
    $leaves=array_filter($codes,static function($code)use($codes){foreach($codes as$other)if((string)$other!==(string)$code&&str_starts_with((string)$other,(string)$code))return false;return true;});
    $sum=static function(array $values,array $prefixes)use($leaves):float{$total=0.0;foreach($leaves as$c)foreach($prefixes as$p)if(str_starts_with((string)$c,$p)){$total+=(float)($values[$c]??0);break;}return $total;};
    $delta=static fn(array $prefixes):float=>$sum($closing,$prefixes)-$sum($opening,$prefixes);
    $cxc=$delta(['13']);$inv=$delta(['14']);$cxp=$delta(['22','23','24','25','26','28']);
    $profit=$totals['resultado_total'];$dep=$totals['resultado_depreciacion'];
    $indirect=$profit+$dep-$cxc-$inv+$cxp;
    $payments=CashFlowFormulaService::estimatedOperatingPayments($totals['resultado_egresos_oper'],$totals['resultado_gastos_no_oper'],$dep,$inv,$cxp);
    $direct=$totals['resultado_ing_oper']+$totals['resultado_ing_no_oper']-$cxc-$payments-$totals['resultado_impuesto'];
    $investment=CashFlowFormulaService::estimatedInvestment($delta(['15','16','17','18','19']),$delta(['1592']));
    $financing=$delta(['21'])+$delta(['31','32'])-max(0.0,$delta(['35']));$cash=$delta(['11']);
    $out=['available'=>true,'reason'=>'Reconstrucción con saldos reales y PYG; cobros, pagos y recursos de terceros pendientes de verificar.',
      'utilidad'=>$profit,'depreciacion'=>$dep,'variacion_cxc'=>$cxc,'variacion_inventarios'=>$inv,'variacion_cxp'=>$cxp,
      'efectivo_inicial'=>$sum($opening,['11']),'efectivo_final'=>$sum($closing,['11']),
      'flujo_operacion_indirecto'=>$indirect,'flujo_operacion_directo'=>$direct,'flujo_inversion'=>$investment,'flujo_financiacion'=>$financing,
      'flujo_neto_indirecto'=>$indirect+$investment+$financing,'flujo_neto_directo'=>$direct+$investment+$financing,'variacion_efectivo'=>$cash];
    $out['conciliacion_indirecta']=$cash-$out['flujo_neto_indirecto'];$out['conciliacion_directa']=$cash-$out['flujo_neto_directo'];
    foreach($out as$k=>$v)if(is_float($v))$out[$k]=round($v,2);
    return $out;
  }

  private function hasBase(array $values):bool
  {
    foreach($values as$value)if(is_numeric($value)&&abs((float)$value)>.000001)return true;return false;
  }
}
