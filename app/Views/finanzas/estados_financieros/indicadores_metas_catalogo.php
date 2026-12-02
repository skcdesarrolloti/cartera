<?php
// Reutiliza el catálogo, academia y series calculadas para el perfil consultado.
$goalCatalog=[];
foreach($indicadoresGroupedRows as $category=>$rows) foreach($rows as $r) {
  $code=strtoupper((string)($r['codigo']??''));if($code==='')continue;
  $metric=$indicadoresReport['period_indicators'][$code]??null;$actuals=[];
  foreach($indicadoresReport['period_history']??[] as $year=>$metrics) foreach(($metrics[$code]['series']??[]) as $m=>$v) {
    if((int)$year>$selectedYear || ((int)$year===$selectedYear && (int)$m>$selectedMonth))continue;
    $actuals[sprintf('%04d-%02d',$year,$m)]=is_numeric($v)?(float)$v:null;
  }
  $cut=$metric['cut']??[];
  $basis=$metric?(!empty($metric['mixed'])?'Flujos acumulados y saldos promedio enero–corte; sin anualizar. Consulta el orden en la fórmula.':(!empty($metric['balance'])?'Saldos reales al cierre del mes.':'Resultados acumulados enero–corte.')):'Indicador sin serie homologada: consulta su ficha antes de fijar una meta.';
  $goalValue=is_numeric($r['_goal_value']??null)?(float)$r['_goal_value']:null;
  $goalUnit=(string)($r['unidad']??'');$goalDirection=$resolveIndicadorGoalDirection($r);$goalTolerance=is_numeric($r['_policy_warning_tolerance_pct']??null)?(float)$r['_policy_warning_tolerance_pct']:null;
  $goalHealth=$buildThresholdReading($code,$goalUnit,$indicadoresHealthThresholds,$formatThresholdValue,$goalValue,$goalTolerance,$goalDirection);
  $goalFocus=$buildThresholdStatus(is_numeric($cut['value']??null)?(float)$cut['value']:null,$code,$goalUnit,$indicadoresHealthThresholds,$goalValue,$goalTolerance,$goalDirection);
  $goalSource=(string)($r['_goal_source']??'Sin meta');
  if($goalSource==='Meta configurada' && isset($indicadoresReport['targets_profile']))$goalSource.=' · base '.strtoupper((string)$indicadoresReport['targets_profile']).' del informe';
  $goalCatalog[$code]=['code'=>$code,'direction'=>$goalDirection,'name'=>(string)($r['nombre']??$code),'category'=>$category,'unit'=>$goalUnit,'basis'=>$basis,'formula'=>(string)($cut['formula']??$r['_formula_clean']??''),'value'=>is_numeric($cut['value']??null)?(float)$cut['value']:null,'actuals'=>$actuals,'definition'=>(string)($r['_academic_what_measures']??$r['descripcion']??''),'interpretation'=>(string)($r['_academic_interpretation']??''),'reference'=>$goalValue,'reference_source'=>$goalSource,'health_ranges'=>$goalHealth,'health_source'=>isset($indicadoresHealthThresholds[$code])?'Umbrales internos del informe; no son límites legales ni un estándar sectorial.':($goalValue!==null?'Banda derivada de la meta existente y su tolerancia interna; no es un rango externo validado.':'Sin rango interno suficiente; requiere definir una referencia con soporte.'),'focus'=>(string)($goalFocus['focus']??''),'partial_return'=>!empty($metric['mixed'])&&$selectedMonth<12&&in_array($code,['ROE','ROA','ROI','ROIC','ROCE','ROI_INV','RETORNO_PATRIMONIO'],true)];
}
// Incluye también indicadores calculados que no tienen una fila de catálogo propia.
foreach($indicadoresReport['period_indicators']??[]as$code=>$metric){
  if(isset($goalCatalog[$code]))continue;$actuals=[];
  foreach($indicadoresReport['period_history']??[]as$year=>$metrics)foreach($metrics[$code]['series']??[]as$month=>$value){if((int)$year>$selectedYear||((int)$year===$selectedYear&&(int)$month>$selectedMonth))continue;$actuals[sprintf('%04d-%02d',$year,$month)]=is_numeric($value)?(float)$value:null;}
  $goalCatalog[$code]=['code'=>$code,'name'=>$metric['name']??$code,'category'=>'Otros indicadores calculados','unit'=>$metric['unit']??'','basis'=>!empty($metric['mixed'])?'Flujos acumulados y saldos promedio enero–corte; sin anualizar. Consulta el orden en la fórmula.':(!empty($metric['balance'])?'Saldos reales al cierre del mes.':'Resultados acumulados enero–corte.'),'formula'=>$metric['cut']['formula']??'','value'=>$metric['cut']['value']??null,'actuals'=>$actuals,'definition'=>'Consulta la ficha y las cuentas de este indicador en el informe.','interpretation'=>'','reference'=>null,'reference_source'=>'Sin meta de referencia configurada para este código.','health_ranges'=>'Consulta los rangos y el contexto del indicador antes de fijar el objetivo.','health_source'=>'Sin rango asignado automáticamente.','focus'=>'Define el objetivo para la unidad y el periodo mostrados.','direction'=>'','partial_return'=>!empty($metric['mixed'])&&$selectedMonth<12&&in_array($code,['ROE','ROA','ROI','ROIC','ROCE','ROI_INV','RETORNO_PATRIMONIO'],true)];
}
foreach($goalCatalog as$code=>&$entry){$entry['terminology']=\App\Services\IndicatorTerminologyService::describe($code,$entry['unit']);$metric=$indicadoresReport['period_indicators'][$code]??[];$entry['goal_reading']=\App\Services\IndicatorGoalReadingService::describe($code,$entry['unit']);$entry['stock_only']=!empty($metric['balance'])&&empty($metric['flow']);}unset($entry);
// Solo la tolerancia explícita guardada permite calificar cercanía; no usar el 10 % de respaldo visual.
foreach($indicadoresGroupedRows as$rows)foreach($rows as$r){$code=strtoupper((string)($r['codigo']??''));if(isset($goalCatalog[$code]))$goalCatalog[$code]['reference_tolerance_pct']=isset($r['umbral_pct'])&&is_numeric($r['umbral_pct'])&&((float)$r['umbral_pct']>=0)?(float)$r['umbral_pct']:null;}
if(isset($goalCatalog['PESO_GASTOS_FINANCIEROS_PCT'])&&$goalCatalog['PESO_GASTOS_FINANCIEROS_PCT']['reference']===null){
  $goalCatalog['PESO_GASTOS_FINANCIEROS_PCT']['reference']=4.0;
  $goalCatalog['PESO_GASTOS_FINANCIEROS_PCT']['reference_source']='Propuesta interna editable: máximo 4,00 %. No adoptada ni guardada; no es límite normativo ni referencia sectorial validada.';
}
$goalData=['catalog'=>$goalCatalog,'profile'=>$selectedIncomeProfile,'year'=>$selectedYear,'month'=>$selectedMonth,'area'=>$selectedAreaId,'endpoint'=>$url('finanzas/estados-financieros')];
?>
