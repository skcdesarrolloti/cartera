<?php
declare(strict_types=1);
namespace App\Services;

/** Cuadro de consulta. No guarda, adopta ni anualiza metas o resultados. */
final class IndicatorAnnualPlanningService
{
  public static function review(array $metrics,array $targets,array $suggestions,int $year,int $month): array
  {
    $out=[];
    foreach($metrics as$code=>$metric){
      // Las mismas exclusiones de inventario de la consulta gerencial vigente.
      if(in_array($code,['ROTACION_INVENTARIOS','DIAS_INVENTARIO','CICLO_CAJA','PRUEBA_ACIDA'],true))continue;
      if(in_array($code,['ENDEUDAMIENTO_TOTAL','ROI_INV','MARGEN_UTILIDAD_NETA'],true)&&isset($metrics[match($code){'ROI_INV'=>'ROI','MARGEN_UTILIDAD_NETA'=>'MARGEN_NETO',default=>'INDICE_ENDEUDAMIENTO'}]))continue;
      $unit=(string)$metric['unit'];$reading=IndicatorGoalReadingService::describe($code,$unit);
      $saved=$targets[$code]['meta']??null;$source=$saved!==null?'Meta guardada '.$year:'Sin meta guardada';
      if(isset($targets[$code]['review_profile']))$source.=' · '.$targets[$code]['review_profile'];
      if($saved===null&&$code==='ROI'&&isset($targets['ROI_INV']['meta'])){$saved=$targets['ROI_INV']['meta'];$source='Meta guardada '.$year.' bajo el código ROI_INV; se conserva su valor.'.(isset($targets['ROI_INV']['review_profile'])?' · '.$targets['ROI_INV']['review_profile']:'');}
      $value=$metric['cut']['value']??null;$saved=is_numeric($saved)?(float)$saved:null;
      $proposal=$saved??(isset($suggestions[$code]['meta'])?(float)$suggestions[$code]['meta']:null);
      if($proposal===null&&$code==='ROIC')$proposal=8.0;
      $reason=$saved!==null?'Mantener inicialmente el objetivo vigente; revisar con el cierre y el presupuesto del año siguiente.':'Propuesta inicial pendiente de adoptar, basada en la referencia interna; no modifica el año actual.';
      $notes=[];$percentage=null;$state='Sin meta guardada';
      if($saved!==null&&is_numeric($value)&&in_array($reading['type'],['min','max'],true)){
        $state=$reading['type']==='min'?($value>=$saved?'Alcanza la referencia':'Debajo del mínimo'):($value<=$saved?'Dentro del máximo':'Supera el máximo');
        if($saved>0&&$value>=0){if($reading['type']==='min')$percentage=$value/$saved*100;elseif($value>0)$percentage=$saved/$value*100;}
      }
      if($reading['type']==='review'){$state='Definir dirección o rango con soporte';$notes[]='No se impone automáticamente un mínimo o máximo.';}
      $partial=$month<12&&(!empty($metric['mixed'])||strtolower($unit)==='cop'&&empty($metric['balance']));
      if($partial){$notes[]='Corte parcial: el porcentaje es aritmético contra la referencia guardada, no una certificación de cumplimiento anual ni del hito del mes.';$state='Avance parcial · revisar hito';}
      if($code==='CAPITAL_TRABAJO_VALOR'&&$saved===1.0&&strtolower($unit)==='cop'){
        $notes[]='La meta guardada es $1 COP: se conserva, pero requiere confirmar la unidad y el objetivo.';
        $percentage=null;$proposal=null;$state='Meta de $1 COP pendiente de validar';
        if(is_numeric($value)&&$value>0){$proposal=ceil($value/1000000)*1000000;$reason='Propuesta provisional: conservar al menos el capital de trabajo del corte, redondeado hacia arriba al millón. Validar al cierre, con vencimientos y recursos de terceros; no equivale a caja disponible.';}
      }
      if($code==='ROI')$notes[]='La meta guardada en ROI_INV puede diferir de la referencia académica que mostraba la fila ROI. Aquí se identifica su origen sin sobrescribir ninguno.';
      if(!is_numeric($value)){$state='Sin resultado real comparable';$percentage=null;}
      if($code==='ROCE'&&$saved!==null)$notes[]='Confirmar que el objetivo guardado corresponde a esta fórmula y a un periodo anual; no se sustituye por una referencia menor.';
      if($month<12)$reason.=' Base real enero–mes '.$month.' de '.$year.'; falta el cierre completo. No se proyecta multiplicando por 12/mes.';
      if(!empty($metric['validation_pending'])){$percentage=null;$state='Base por conciliar · referencia provisional';$notes[]=$metric['cut']['reason'];}
      $out[]=['code'=>$code,'name'=>$metric['name'],'unit'=>$unit,'type'=>$reading['type'],'saved'=>$saved,'source'=>$source,'value'=>$value,'percentage'=>$percentage,'state'=>$state,'notes'=>$notes,'proposal'=>$proposal,'reason'=>$reason];
    }
    return ['base_year'=>$year,'proposal_year'=>$year+1,'month'=>$month,'rows'=>$out];
  }
}
