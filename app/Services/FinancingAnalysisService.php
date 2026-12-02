<?php
declare(strict_types=1);
namespace App\Services;

/** Análisis de lectura: no guarda supuestos, saldos ni históricos. */
final class FinancingAnalysisService
{
  public function balance(array $sources,int $year,int $month): array
  {
    $accounts=$sources[$year][$month]??[];
    $out=['assets'=>null,'liabilities'=>null,'equity'=>null,'debt'=>null,'cash'=>null,'debt_accounts'=>[],'equity_accounts'=>[],'difference'=>null];
    foreach($accounts as$a){
      $code=(string)$a['code'];$v=(float)$a['value'];
      foreach(['assets'=>'1','liabilities'=>'2','equity'=>'3','debt'=>'21','cash'=>'11']as$key=>$prefix)
        if(str_starts_with($code,$prefix))$out[$key]=($out[$key]??0)+$v;
      if(str_starts_with($code,'21'))$out['debt_accounts'][]=$a;
      if(str_starts_with($code,'3'))$out['equity_accounts'][]=$a;
    }
    if($out['assets']!==null&&$out['liabilities']!==null&&$out['equity']!==null)$out['difference']=round($out['assets']-$out['liabilities']-$out['equity'],2);
    return $out;
  }

  public function capital(?float $debt,?float $equity,array $inputs): array
  {
    $out=['valid'=>false,'reason'=>'Faltan deuda identificada, patrimonio positivo o supuestos válidos.','beta_l'=>null,'ke'=>null,'wacc'=>null,'wacc_no_tax'=>null,'wd'=>null,'we'=>null,'tax_saving'=>null];
    foreach(['rf_pct','rm_pct','beta_u','impuesto_pct','kd_manual_pct']as$key)if(!isset($inputs[$key])||!is_numeric($inputs[$key])||!is_finite((float)$inputs[$key]))return $out;
    if($debt===null||$equity===null||!is_finite($debt)||!is_finite($equity)||!is_finite($debt+$equity)||$debt<0||$equity<=0)return $out;
    foreach(['prima_pais_pct','prima_tamano_pct','prima_especifica_pct']as$key)if(array_key_exists($key,$inputs)&&(!is_numeric($inputs[$key])||!is_finite((float)$inputs[$key])))return $out;
    $rf=(float)$inputs['rf_pct'];$rm=(float)$inputs['rm_pct'];$beta=(float)$inputs['beta_u'];$t=(float)$inputs['impuesto_pct']/100;$kd=(float)$inputs['kd_manual_pct'];
    if($beta<0||$t<0||$t>1||$kd<0||$rm<$rf){$out['reason']='Revisar beta, prima de mercado, tasa de deuda y efecto fiscal (0–100%).';return $out;}
    $premiums=(float)($inputs['prima_pais_pct']??0)+(float)($inputs['prima_tamano_pct']??0)+(float)($inputs['prima_especifica_pct']??0);
    $bl=$beta*(1+(1-$t)*$debt/$equity);$ke=$rf+$bl*($rm-$rf)+$premiums;$wd=$debt/($debt+$equity);$we=1-$wd;
    if(!is_finite($bl)||!is_finite($ke)||!is_finite($we*$ke+$wd*$kd))return $out;
    return ['valid'=>true,'reason'=>'Referencia con deuda identificada y patrimonio contable; alcance y supuestos pendientes de validación.','beta_l'=>$bl,'ke'=>$ke,'wacc'=>$we*$ke+$wd*$kd*(1-$t),
      'wacc_no_tax'=>$we*$ke+$wd*$kd,'wd'=>$wd,'we'=>$we,'tax_saving'=>$debt*$kd/100*$t];
  }

  public function build(array $sources,array $inputs,array $credits,array $history,int $year,int $month,string $profile): array
  {
    $cut=$this->balance($sources,$year,$month);$capital=$this->capital($cut['debt'],$cut['equity'],$inputs);
    $inventory=['count'=>count($credits),'balance'=>null,'installments'=>null,'kd'=>null];$weighted=0;
    foreach($credits as$c){$v=(float)$c['saldo_actual'];$inventory['balance']=($inventory['balance']??0)+$v;$inventory['installments']=($inventory['installments']??0)+(float)$c['cuota_mensual'];$weighted+=$v*(float)$c['tasa_efectiva_anual_pct'];}
    if($inventory['balance']!==null&&$inventory['balance']>0)$inventory['kd']=$weighted/$inventory['balance'];
    $gap=$cut['debt']!==null&&$inventory['balance']!==null?$cut['debt']-$inventory['balance']:null;
    $monthly=['labels'=>[],'current'=>[],'previous'=>[]];$annual=[];
    for($m=1;$m<=12;$m++){$monthly['labels'][]=$m;$monthly['current'][]=$m<=$month?$this->balance($sources,$year,$m)['debt']:null;$monthly['previous'][]=$this->balance($sources,$year-1,$m)['debt'];}
    for($y=$year-4;$y<=$year;$y++){$m=$y===$year?$month:12;$annual[]=['year'=>$y,'month'=>$m,'debt'=>$this->balance($sources,$y,$m)['debt']];}
    $history=array_values(array_filter($history,static fn($r)=>(int)$r['anio']>=$year-4&&(int)$r['anio']<=$year&&((int)$r['anio']<$year||(int)$r['mes']<=$month)));
    $eva=null;$roic=null;$cap=(float)($inputs['capital_invertido']??0);
    if($capital['valid']&&$cap>0&&isset($inputs['nopat_anual'])){$roic=(float)$inputs['nopat_anual']/$cap*100;$eva=(float)$inputs['nopat_anual']-$cap*$capital['wacc']/100;}
    return compact('cut','capital','inventory','gap','monthly','annual','history','eva','roic','year','month','profile');
  }
}
