<?php
declare(strict_types=1);
namespace App\Services;

/** ROE acumulado sobre promedio de cierres. No persiste ni anualiza importes. */
final class RoePeriodService
{
  public function build(int $year,int $month,array $cuts,array $profitMonths,array $profitAccounts=[]):array
  {
    $month=max(1,min(12,$month));$profitByMonth=array_column($profitMonths,null,'mes');
    $sumEquity=0.0;$sumProfit=0.0;$equityComplete=true;$profitComplete=true;$rows=[];$missingEquity=[];$missingProfit=[];$series=array_fill(1,12,null);
    foreach(range(1,$month)as$m){
      $cut=(array)($cuts[$m]??[]);$leaf=(new BalanceChartService())->leafValues((array)($cut['values']??[]));
      $leaf=array_filter($leaf,static fn($code)=>str_starts_with((string)$code,'3'),ARRAY_FILTER_USE_KEY);
      $accounts=[];foreach($leaf as$code=>$value)$accounts[]=['code'=>(string)$code,'name'=>(string)($cut['names'][$code]??('Cuenta '.$code)),'value'=>(float)$value];
      $equity=$accounts!==[]?array_sum(array_column($accounts,'value')):null;
      $p=$profitByMonth[$m]??[];$profit=!empty($p['available_metrics']['utilidad_final'])&&isset($p['resultado_total'])&&is_numeric($p['resultado_total'])?(float)$p['resultado_total']:null;
      if($equity===null){$equityComplete=false;$missingEquity[]=$m;}else $sumEquity+=$equity;
      if($profit===null){$profitComplete=false;$missingProfit[]=$m;}else $sumProfit+=$profit;
      $average=$equityComplete?$sumEquity/$m:null;$accumulated=$profitComplete?$sumProfit:null;
      $value=$average!==null&&$average>0&&$accumulated!==null?$accumulated/$average*100:null;
      $series[$m]=$value;$rows[]=['month'=>$m,'equity'=>$equity,'profit'=>$profit,'average'=>$average,'accumulated'=>$accumulated,'value'=>$value,'accounts'=>$accounts];
    }
    $last=end($rows);$reason=$missingEquity!==[]?'Faltan cierres mensuales de patrimonio.':($missingProfit!==[]?'Faltan meses de resultados.':(($last['average']??0)<=0?'Patrimonio promedio cero o negativo: ROE no interpretable.':'Acumulado del período, sin anualizar.'));
    return ['year'=>$year,'month'=>$month,'value'=>$last['value'],'profit'=>$last['accumulated'],'average'=>$last['average'],'sum_equity'=>$equityComplete?$sumEquity:null,
      'months'=>$rows,'missing_equity'=>$missingEquity,'missing_profit'=>$missingProfit,'series'=>$series,'reason'=>$reason,'profit_accounts'=>$profitAccounts];
  }

  public function apply(array $report,array $cut):array
  {
    $report['roe_cutoff']=$cut;
    foreach($report['rows']as&$row){if(!in_array(strtoupper((string)($row['codigo']??'')),['ROE','RETORNO_PATRIMONIO'],true))continue;
      $row['anual']=$cut['value'];$row['formula']='(C_UTILIDAD_NETA / C_PATRIMONIO_PROMEDIO) * 100';
      $row['variables_actual']=$this->variables($cut);$row['nombre']='ROE acumulado al corte';}
    unset($row);
    foreach(['ROE','RETORNO_PATRIMONIO']as$code)$report['monthly_by_code'][$code]=$cut['series'];
    if(in_array($report['selected_code']??'',['ROE','RETORNO_PATRIMONIO'],true))$report['selected_monthly']=$cut['series'];
    $report['summary']['con_valor']=count(array_filter($report['rows'],static fn($r)=>isset($r['anual'])));
    $report['summary']['sin_valor']=count($report['rows'])-$report['summary']['con_valor'];
    return $report;
  }
  public function variables(array $cut):array
  {
    return [['codigo'=>'C_UTILIDAD_NETA','nombre'=>'Utilidad acumulada enero–corte','valor'=>$cut['profit'],'unidad'=>'COP','origen'=>'PYG, meses 1 a '.$cut['month'].' de '.$cut['year']],
      ['codigo'=>'C_PATRIMONIO_PROMEDIO','nombre'=>'Promedio de cierres mensuales de patrimonio','valor'=>$cut['average'],'unidad'=>'COP','origen'=>'Suma de cierres de enero al mes '.$cut['month'].' / '.$cut['month']]];
  }
}
