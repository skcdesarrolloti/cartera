<?php
declare(strict_types=1);
namespace App\Services;

/** Motor de períodos: solo calcula sobre una fotografía de fuentes reales. */
final class IndicatorPeriodService
{
  private array $components=[];
  private array $mappings=[];
  private array $sources=[];
  private array $memo=[];
  private array $stack=[];
  private array $trace=[];
  private int $year=0;
  private int $month=0;
  private bool $average=false;

  public function __construct()
  {
    require_once dirname(__DIR__,2).'/public/includes/finanzas_indicadores_engine.php';
  }

  public function build(array $rows,array $config,array $sources,int $year,int $month,bool $details=false,array $tenantBilling=[]): array
  {
    $this->components=(array)($config['components']??[]);$this->mappings=(array)($config['mappings']??[]);
    FinancialIndicatorBasisService::apply($this->components,$this->mappings,$rows,true,true);
    $this->sources=$sources;$this->year=$year;$this->month=max(1,min(12,$month));$out=[];
    foreach($rows as$r){$key=strtoupper((string)($r['codigo']??''));if($key!==''&&!isset($this->components[$key]))$this->components[$key]=[
      'nombre'=>$r['nombre']??$key,'formula_text'=>$r['formula']??'','unidad_medida'=>$r['unidad']??'','indicator'=>true];}
    foreach($rows as$row){
      $code=strtoupper((string)($row['codigo']??''));$formula=strtoupper(trim((string)($row['formula']??'')));
      if(in_array($code,['ROE','RETORNO_PATRIMONIO'],true))$formula='(C_UTILIDAD_NETA / C_PATRIMONIO_TOTAL) * 100';
      $formula=\fi_normalize_indicator_formula(['formula_text'=>$formula,'unidad_medida'=>$row['unidad']??'']);
      if($code===''||$formula==='')continue;
      // Los recaudos usan una fuente operativa independiente de las cuentas contables.
      if(in_array($code,['EFECTIVIDAD_RECAUDO_PCT','COBERTURA_RECAUDO_CARTERA_PCT','SALDO_CARTERA_SOBRE_FACTURACION_PCT'],true))continue;
      $types=$this->types($formula);$this->average=$types['balance']&&$types['resultado'];
      $series=array_fill(1,12,null);$cuts=[];
      for($m=1;$m<=max(1,min(12,$month));$m++){
        $this->month=$m;$this->memo=[];$this->stack=[];$this->trace=[];
        $periodFormula=$formula;
        if($this->average&&in_array(strtolower((string)($row['unidad']??'')),['dias','días'],true)){
          $periodFormula=preg_replace('/\b(?:360|365)\b/','DIAS_PERIODO',$periodFormula);
        }
        $calc=\fi_evaluate_formula($periodFormula,fn($token)=>$this->resolve($token));
        $value=$calc['value'];$reason=(string)$calc['error'];
        if($code==='PESO_GASTOS_FINANCIEROS_PCT'&&($this->resolve('C_INGRESOS_TOTALES')??0)<=0){$value=null;$reason='El impacto de la carga financiera requiere ingresos totales positivos y todos los meses del período.';}
        if(in_array($code,['ROE','RETORNO_PATRIMONIO','ROA','ROCE','ROI','ROI_INV','ROIC','RETORNO_CAPITAL_INVERTIDO'],true)){
          foreach(\fi_extract_formula_identifiers($periodFormula)as$token){$tokenTypes=$this->types($token);
            if($tokenTypes['balance']&&!$tokenTypes['resultado']&&($this->memo[$token]??0)<=0){$value=null;$reason='Capital promedio cero o negativo: retorno no interpretable.';}}
        }
        $variables=[];$displayFormula=$periodFormula;
        foreach(\fi_extract_formula_identifiers($periodFormula)as$token){
          $tokenTypes=$this->types($token);$isAverage=$this->average&&$tokenTypes['balance']&&!$tokenTypes['resultado'];
          $displayCode=$isAverage?'PROMEDIO_'.$token:$token;
          $displayFormula=preg_replace('/\b'.preg_quote($token,'/').'\b/',$displayCode,$displayFormula);
          $variables[]=['codigo'=>$displayCode,'nombre'=>(string)($this->components[$token]['nombre']??$token),
            'valor'=>$this->memo[$token]??$this->resolve($token),'unidad'=>$token==='DIAS_PERIODO'?'dias':($this->components[$token]['unidad_medida']??'COP'),
            'origen'=>$isAverage?'Suma de cierres enero–mes / '.$m:($tokenTypes['balance']?'Saldo real del corte':($tokenTypes['resultado']?'Acumulado real enero–mes':'Parámetro de la fórmula'))];
        }
        $missing=[];foreach($this->trace as$t)foreach($t['months']??[]as$tm)if($tm['value']===null)$missing[$tm['month']]=true;
        if($value===null&&$missing!==[])$reason='Faltan fuentes reales en meses: '.implode(', ',array_keys($missing)).'. No se sustituyen por cero, presupuesto ni diciembre.';
        $series[$m]=$value;
        $calculationTrace=$this->trace;
        $financialCosts=$code==='COBERTURA_INTERESES'?$this->resolve('C_COSTOS_FINANCIEROS_GRAVAMEN'):null;
        $financialRevenue=$code==='COBERTURA_INTERESES'?$this->resolve('C_INGRESOS_TOTALES'):null;
        $financialWeight=$financialCosts!==null&&$financialRevenue!==null&&$financialRevenue>0?$financialCosts/$financialRevenue*100:null;
        $retainedTrace=$details&&$m===$month?array_values($calculationTrace):[];
        $cuts[$m]=['month'=>$m,'value'=>$value,'formula'=>$displayFormula,'variables'=>$variables,'trace'=>$retainedTrace,
          'financial_costs_with_tax'=>$financialCosts,
          'financial_revenue'=>$financialRevenue,'financial_weight_pct'=>$financialWeight,
          'reason'=>$reason!==''?$reason:($this->average?'Flujos acumulados y saldos promedio del mismo intervalo; sin anualizar.':($types['balance']?'Saldos reales del mismo corte.':'Resultados acumulados del mismo intervalo.'))];
      }
      $this->month=max(1,min(12,$month));
      $out[$code]=['code'=>$code,'name'=>(string)($row['nombre']??$code),'category'=>(string)($row['categoria']??'Rentabilidad'),'unit'=>(string)($row['unidad']??''),'year'=>$year,
        'mixed'=>$this->average,'balance'=>$types['balance'],'flow'=>$types['resultado'],'series'=>$series,'cuts'=>$cuts,'cut'=>$cuts[$this->month],
        'goal_reading'=>IndicatorGoalReadingService::describe($code,(string)($row['unidad']??'')),
        'terminology'=>IndicatorTerminologyService::describe($code,(string)($row['unidad']??''))];
    }
    return ReceivablesReviewService::applyPeriods($out,$sources,$year,$month,$this->components,$tenantBilling);
  }

  public function apply(array $report,array $periods): array
  {
    $report['period_indicators']=$periods;
    foreach($report['rows']as&$row){$code=strtoupper((string)($row['codigo']??''));if(!isset($periods[$code]))continue;
      if($code==='COBERTURA_INTERESES')$row['nombre']='Cobertura de intereses';
      if(!empty($periods[$code]['validation_pending'])){$row['nombre']=$periods[$code]['name'];$row['validation_pending']=true;$row['cumplimiento_meta_pct']=null;}
      $row['anual']=$periods[$code]['cut']['value'];$row['formula']=$periods[$code]['cut']['formula'];$row['error']=$row['anual']===null?$periods[$code]['cut']['reason']:'';
      $row['variables_actual']=$periods[$code]['cut']['variables'];$report['monthly_by_code'][$code]=$periods[$code]['series'];}
    unset($row);
    $existing=array_fill_keys(array_column($report['rows'],'codigo'),true);
    $rowsByCode=array_column($report['rows'],null,'codigo');
    foreach($periods as$code=>$p)if(!isset($existing[$code])){
      $base=$code==='ROI'?($rowsByCode['ROI_INV']??[]):[];
      $suggestion=$report['recommended_targets_profiles']['gerencial'][$code]??[];
      $report['rows'][]=array_replace($base,['codigo'=>$code,'nombre'=>$p['name'],'categoria'=>$p['category']??'Rentabilidad','unidad'=>$p['unit'],'formula'=>$p['cut']['formula'],'anual'=>$p['cut']['value'],'variables_actual'=>$p['cut']['variables']],
        isset($suggestion['meta'])?['meta_recomendada'=>$suggestion['meta'],'meta_recomendada_observacion'=>$suggestion['observacion']??'Propuesta inicial compartida; pendiente de adoptar.']:[]);
    }
    foreach($periods as$code=>$p)$report['monthly_by_code'][$code]=$p['series'];
    if(isset($periods[$report['selected_code']??'']))$report['selected_monthly']=$periods[$report['selected_code']]['series'];
    $report['summary']['con_valor']=count(array_filter($report['rows'],static fn($r)=>isset($r['anual'])));
    $report['summary']['indicadores']=count($report['rows']);
    $report['summary']['sin_valor']=count($report['rows'])-$report['summary']['con_valor'];return $report;
  }

  /** La fuente de recaudos sigue separada del Balance de la gestión financiera. */
  public function collections(array $base,int $year,int $month): array
  {
    $base=array_column($base,null,'mes');$out=[];
    $definitions=[
      'EFECTIVIDAD_RECAUDO_PCT'=>['Efectividad del recaudo','%','recaudos','facturacion',false,100],
      'COBERTURA_RECAUDO_CARTERA_PCT'=>['Cobertura recaudo/cartera','veces','recaudos','saldo_cartera',true,1],
      'SALDO_CARTERA_SOBRE_FACTURACION_PCT'=>['Cartera promedio / facturación acumulada','%','saldo_cartera','facturacion',true,100],
    ];
    foreach($definitions as$code=>$def){[$name,$unit,$numKey,$denKey,$mixed,$scale]=$def;$series=array_fill(1,12,null);$cuts=[];
      for($m=1;$m<=$month;$m++){$values=[];$complete=true;$trace=[];
        foreach([$numKey,$denKey]as$key){$sum=0.0;$months=[];$keyComplete=true;
          for($i=1;$i<=$m;$i++){$present=!empty($base[$i][$key.'_present']);$v=$present?(float)$base[$i][$key.'_resultado']:null;
            if(!$present){$complete=false;$keyComplete=false;}else$sum+=$v;$months[]=['month'=>$i,'value'=>$v,'accounts'=>[]];}
          $divisor=$key==='saldo_cartera'?$m:1;$values[$key]=$sum/$divisor;
          $trace[]=['code'=>strtoupper($key),'mode'=>'Otros indicadores mensuales, gestión de recaudos; '.($divisor>1?'promedio de saldos':'acumulado'),'sum'=>$keyComplete?$sum:null,'divisor'=>$divisor,'value'=>$keyComplete?$sum/$divisor:null,'months'=>$months];
        }
        $value=$complete&&$values[$denKey]>0?$values[$numKey]/$values[$denKey]*$scale:null;$series[$m]=$value;
        $formula=strtoupper(($numKey==='saldo_cartera'?'PROMEDIO_':'ACUM_').$numKey.' / '.($denKey==='saldo_cartera'?'PROMEDIO_':'ACUM_').$denKey).($scale===100?' * 100':'');
        $variables=[];foreach([$numKey,$denKey]as$key)$variables[]=['codigo'=>strtoupper(($key==='saldo_cartera'?'PROMEDIO_':'ACUM_').$key),'nombre'=>$key,'valor'=>$complete?$values[$key]:null,'unidad'=>'COP','origen'=>'Fuente operativa de recaudos, enero–corte'];
        $cuts[$m]=['month'=>$m,'value'=>$value,'formula'=>$formula,'variables'=>$variables,'trace'=>$m===$month?$trace:[],
          'reason'=>$value===null?'Faltan registros de la fuente operativa o el denominador no es positivo.':'Fuente operativa de recaudos; acumulados y cartera promedio del mismo intervalo. No son cuentas del Balance.'];
      }
      $out[$code]=['code'=>$code,'name'=>$name,'unit'=>$unit,'year'=>$year,'mixed'=>$mixed,'balance'=>false,'flow'=>true,'series'=>$series,'cuts'=>$cuts,'cut'=>$cuts[$month],'terminology'=>IndicatorTerminologyService::describe($code,$unit)];
    }
    return $out;
  }

  private function types(string $formula,array $seen=[]): array
  {
    $types=['balance'=>false,'resultado'=>false];
    foreach(\fi_extract_formula_identifiers($formula)as$token){
      if(isset($seen[$token]))continue;$seen[$token]=true;
      if($this->canonical($token)!==null){$types['resultado']=true;continue;}
      $c=$this->components[$token]??[];$nested=trim((string)($c['formula_text']??''));
      if($nested!==''){$child=$this->types($nested,$seen);foreach($types as$key=>$_)$types[$key]=$types[$key]||$child[$key];}
      else foreach($this->mappings[(int)($c['id']??0)]??[]as$map){$source=($map['fuente']??'resultado')==='balance'?'balance':'resultado';$types[$source]=true;}
    }
    return $types;
  }

  private function resolve(string $token): ?float
  {
    if(array_key_exists($token,$this->memo))return $this->memo[$token];
    if(isset($this->stack[$token]))return null;$this->stack[$token]=true;
    if($token==='DIAS_PERIODO')$value=$this->month*30.0;
    elseif(($kind=$this->canonical($token))!==null)$value=$this->profit($token,$kind);
    else{
      $component=$this->components[$token]??[];$formula=trim((string)($component['formula_text']??''));
      if((int)($component['activo']??1)!==1){unset($this->stack[$token]);return $this->memo[$token]=null;}
      $bucket=(new BalanceMatrixService())->componentBucket($token);
      $matrixAvailable=false;foreach($this->sources[$this->year]??[]as$accounts)foreach($accounts as$a)if(!empty($a['matrix_applied'])){$matrixAvailable=true;break 2;}
      if($bucket!==null&&$matrixAvailable)$value=$this->classifiedBalance($token,$component,$bucket);
      elseif($formula!==''){
        if(!empty($component['indicator'])&&in_array(strtolower((string)($component['unidad_medida']??'')),['dias','días'],true))$formula=preg_replace('/\b(?:360|365)\b/','DIAS_PERIODO',$formula);
        $value=\fi_evaluate_formula($formula,fn($ref)=>$this->resolve($ref))['value'];
        if(\fi_extract_formula_identifiers($formula)===[])$this->trace[$token]=['code'=>$token,'mode'=>'Parámetro configurado: '.$formula.'; no es un pago ni dato fiscal verificado','value'=>$value,'months'=>[]];
      }
      else $value=$this->mapped($token,$component);
    }
    unset($this->stack[$token]);return $this->memo[$token]=$value;
  }

  private function classifiedBalance(string $token,array $component,string $bucket): ?float
  {
    $months=$this->average?range(1,$this->month):[$this->month];$total=0.0;$complete=true;$detail=[];$root=in_array($bucket,['AC','ANC'],true)?'1':'2';
    foreach($months as$m){$sum=0.0;$present=false;$accounts=[];
      foreach($this->sources[$this->year][$m]??[]as$a){if(!str_starts_with((string)$a['code'],$root))continue;$present=true;if(($a['balance_class']??'')!==$bucket)continue;
        $sum+=(float)$a['value'];$accounts[]=['code'=>$a['code'],'name'=>$a['name'],'value'=>$a['value'],'sign'=>1,'contribution'=>$a['value'],'balance_class'=>$bucket,'classification_origin'=>$a['classification_origin']??'Matriz'];}
      if(!$present)$complete=false;$total+=$sum;$detail[]=['month'=>$m,'value'=>$present?$sum:null,'accounts'=>$accounts];
    }
    $value=$complete?($this->average?$total/$this->month:$total):null;
    $this->trace[$token]=['code'=>$token,'name'=>$component['nombre']??$token,'mode'=>($this->average?'Promedio de cierres':'Saldo del corte').' · clasificación '.$bucket.' de la matriz','sum'=>$complete?$total:null,'divisor'=>$this->average?$this->month:1,'value'=>$value,'months'=>$detail];return $value;
  }

  private function mapped(string $token,array $component): ?float
  {
    $maps=$this->mappings[(int)($component['id']??0)]??[];
    if($maps===[]){$this->trace[$token]=['code'=>$token,'mode'=>'Sin mapeo','months'=>[]];return null;}
    $balance=($component['seccion']??'')==='balance';$months=$balance&&!$this->average?[$this->month]:range(1,$this->month);
    $total=0.0;$complete=true;$detail=[];
    foreach($months as$m){$accounts=$this->sources[$this->year][$m]??[];$sum=0.0;$accountTrace=[];$available=true;
      foreach($maps as$map){$source=($map['fuente']??'resultado')==='balance'?'balance':'resultado';
        $prefix=(string)($map['cuenta_codigo']??'');$sign=((int)($map['signo']??1))<0?-1:1;
        $category=$source==='balance'?substr($prefix,0,1):'pyg';$present=false;
        foreach($accounts as$a){$first=substr($a['code'],0,1);if(($category==='pyg'&&in_array($first,['4','5','6','7'],true))||$first===$category)$present=true;
          $candidate=($map['match_mode']??'exact')==='prefix'?$a['effective']:$a['code'];
          $matches=($map['match_mode']??'exact')==='prefix'?str_starts_with($candidate,$prefix):$candidate===$prefix;
          if(!$matches)continue;$amount=$a['value']*$sign;$sum+=$amount;
          $accountTrace[]=['code'=>$a['code'],'name'=>$a['name'],'value'=>$a['value'],'sign'=>$sign,'contribution'=>$amount];}
        if(!$present)$available=false;
      }
      $detail[]=['month'=>$m,'value'=>$available?$sum:null,'accounts'=>$accountTrace];if(!$available)$complete=false;$total+=$sum;
    }
    $mode=$balance?($this->average?'Promedio de cierres':'Saldo del corte'):'Acumulado enero–corte';
    $value=$complete?($balance&&$this->average?$total/$this->month:$total):null;
    $this->trace[$token]=['code'=>$token,'name'=>$component['nombre']??$token,'mode'=>$mode,'sum'=>$complete?$total:null,'divisor'=>$balance&&$this->average?$this->month:1,'value'=>$value,'months'=>$detail];return $value;
  }

  private function canonical(string $token): ?string
  {
    return match($token){
      'C_UTILIDAD_NETA','C_GANANCIA_NETA','UTILIDAD_NETA','GANANCIA_NETA','UTIL_NETA'=>'net',
      'C_EBIT','EBIT','C_UTILIDAD_OPERACIONAL','UTILIDAD_OPERACIONAL','UTIL_OP'=>'operating',
      'C_INGRESOS_OPERATIVOS','INGRESOS_OPERATIVOS'=>'revenue',
      'C_INGRESOS_TOTALES','INGRESOS_TOTALES'=>'total_revenue',default=>null};
  }

  private function profit(string $token,string $kind): ?float
  {
    $total=0.0;$detail=[];$complete=true;$has54=false;
    foreach($this->sources[$this->year]??[]as$accounts)foreach($accounts as$a)if(str_starts_with($a['effective'],'54'))$has54=true;
    foreach(range(1,$this->month)as$m){$sum=0.0;$present=false;$accountTrace=[];
      foreach($this->sources[$this->year][$m]??[]as$a){$code=$a['effective'];if(!in_array(substr($a['code'],0,1),['4','5','6','7'],true))continue;$present=true;$sign=0;
        if(str_starts_with($code,'41'))$sign=1;
        if(in_array($kind,['net','total_revenue'],true)&&str_starts_with($code,'42'))$sign=1;
        if(in_array($kind,['net','operating'],true))foreach(['51','52','6']as$p)if(str_starts_with($code,$p))$sign=-1;
        if($kind==='net'&&(str_starts_with($code,'53')||str_starts_with($code,$has54?'54':'59')))$sign=-1;
        if($sign===0)continue;$sum+=$a['value']*$sign;$accountTrace[]=['code'=>$a['code'],'name'=>$a['name'],'value'=>$a['value'],'sign'=>$sign,'contribution'=>$a['value']*$sign];
      }
      $detail[]=['month'=>$m,'value'=>$present?$sum:null,'accounts'=>$accountTrace];if(!$present)$complete=false;$total+=$sum;
    }
    $value=$complete?$total:null;$this->trace[$token]=['code'=>$token,'mode'=>'Acumulado real del PYG, con clasificación del perfil','sum'=>$value,'divisor'=>1,'value'=>$value,'months'=>$detail];return $value;
  }
}
