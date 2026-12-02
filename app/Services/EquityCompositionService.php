<?php
declare(strict_types=1);
namespace App\Services;

/** Desglosa únicamente las cuentas ya incorporadas al Balance del perfil consultado. */
final class EquityCompositionService
{
  private function group(string $code): array
  {
    if(str_starts_with($code,'31'))return ['31','Capital social'];
    if(str_starts_with($code,'32'))return ['32','Superávit de capital'];
    if(str_starts_with($code,'3305'))return ['3305','Reserva legal'];
    if(str_starts_with($code,'33100505'))return ['33100505','Reserva voluntaria'];
    if(str_starts_with($code,'33'))return ['33','Otras reservas'];
    if(str_starts_with($code,'34'))return ['34','Revalorización del patrimonio'];
    if(str_starts_with($code,'35'))return ['35','Dividendos y participaciones decretados'];
    if(str_starts_with($code,'36'))return ['36','Resultado del ejercicio'];
    if(str_starts_with($code,'37'))return ['37','Resultados de ejercicios anteriores'];
    return [substr($code,0,2),'Otros componentes y ajustes patrimoniales'];
  }

  public function build(array $accountRows,?float $currentAssets,?float $previousAssets,?float $currentEquity,?float $previousEquity): array
  {
    $groups=[];$actualTotal=null;$previousTotal=null;
    foreach($accountRows as$row){$code=(string)($row['cuenta_aux']??'');if(!str_starts_with($code,'3'))continue;
      [$key,$name]=$this->group($code);$current=($row['present_year']??true)?(isset($row['total_year'])?(float)$row['total_year']:null):null;
      $previous=($row['present_compare_year']??true)?(isset($row['total_compare_year'])?(float)$row['total_compare_year']:null):null;
      if($current===null&&$previous===null)continue;
      $groups[$key]??=['code'=>$key,'name'=>$name,'actual'=>null,'previous'=>null,'accounts'=>[]];
      if($current!==null){$groups[$key]['actual']=($groups[$key]['actual']??0)+$current;$actualTotal=($actualTotal??0)+$current;}
      if($previous!==null){$groups[$key]['previous']=($groups[$key]['previous']??0)+$previous;$previousTotal=($previousTotal??0)+$previous;}
      $groups[$key]['accounts'][]=['code'=>$code,'name'=>(string)($row['nombre']??('Cuenta '.$code)),'actual'=>$current,'previous'=>$previous];
    }
    ksort($groups,SORT_STRING);
    $percent=static fn(?float $v,?float $base):?float=>$v!==null&&$base!==null&&abs($base)>.000001?$v/$base*100:null;
    foreach($groups as&$group){$group['vertical_actual']=$percent($group['actual'],$currentAssets);$group['vertical_previous']=$percent($group['previous'],$previousAssets);$group['within_equity']=$percent($group['actual'],$currentEquity);$group['variation']=$group['actual']!==null&&$group['previous']!==null?$group['actual']-$group['previous']:null;}unset($group);
    return ['rows'=>array_values($groups),'actual'=>$actualTotal,'previous'=>$previousTotal,'actual_vertical'=>$percent($actualTotal,$currentAssets),'previous_vertical'=>$percent($previousTotal,$previousAssets),
      'actual_difference'=>$actualTotal!==null&&$currentEquity!==null?round($actualTotal-$currentEquity,2):null,
      'previous_difference'=>$previousTotal!==null&&$previousEquity!==null?round($previousTotal-$previousEquity,2):null];
  }
}
