<?php
declare(strict_types=1);
namespace App\Services;

/** Reglas de lectura: nunca modifica códigos, saldos o patrimonio. */
final class BalanceMatrixService
{
  public function bucket(string $code,array $rule=[]): string
  {
    $first=substr($code,0,1);$class=strtoupper(trim((string)($rule['clasificacion_indicador']??'')));
    if($first==='1')return in_array($class,['AC','ANC'],true)?$class:(in_array(substr($code,0,2),['11','12','13','14'],true)?'AC':'ANC');
    if($first==='2')return in_array($class,['PC','PNC'],true)?$class:(in_array(substr($code,0,2),['21','22','23','24','25','28'],true)?'PC':'PNC');
    return $first==='3'?'PAT':'';
  }
  public function bucketOrigin(string $code,array $rule=[]): string
  {
    return in_array(strtoupper(trim((string)($rule['clasificacion_indicador']??''))),substr($code,0,1)==='1'?['AC','ANC']:(substr($code,0,1)==='2'?['PC','PNC']:['PAT']),true)?'Matriz guardada':'Regla por código: sin clasificación válida guardada';
  }
  /** Se resuelve la jerarquía ANTES de excluir por perfil: un padre nunca reaparece. */
  public function detailValues(array $values,array $rules=[],string $profile=''): array
  {
    $details=(new BalanceChartService())->leafValues($values);$out=[];
    $column=$profile==='niif'?'aplica_niif':($profile==='gerencial'?'aplica_gerencial':null);
    foreach($details as$code=>$value){$kind=$this->accountKind((string)$code,array_keys($values),$rules);if(in_array($kind,['PADRE','HEREDADO'],true))continue;if($column===null||(int)($rules[$code][$column]??2)!==0)$out[$code]=$value;}
    return $out;
  }
  /** Un auxiliar 00 necesita confirmación cuando procede de la jerarquía antigua. */
  public function accountKind(string $code,array $codes,array $rules=[]): string
  {
    foreach($codes as$other){$other=(string)$other;if(strlen($other)>strlen($code)&&str_starts_with($other,$code))return 'PADRE';}
    $type=strtoupper(trim((string)($rules[$code]['tipo_cuenta']??'')));
    if(in_array($type,['DETALLE','PADRE'],true))return $type;
    if(isset($rules[$code])&&strlen($code)>=8&&str_ends_with($code,'00')){
      $base=rtrim($code,'0');if(strlen($base)>=4)foreach($codes as$other){$other=(string)$other;if($other!==$code&&strlen($other)>strlen($base)&&str_starts_with($other,$base))return 'HEREDADO';}
    }
    return 'DETALLE';
  }
  public function classes(array $values,array $rules): array
  {
    $out=[];foreach($values as$code=>$_)$out[$code]=$this->bucket((string)$code,$rules[$code]??[]);return $out;
  }
  public function componentBucket(string $token): ?string
  {
    $token=strtoupper($token);if(str_starts_with($token,'C_'))$token=substr($token,2);
    return match($token){
      'ACTIVO_CORRIENTE','ACTIVOS_CORRIENTES'=>'AC',
      'ACTIVO_NO_CORRIENTE','ACTIVOS_NO_CORRIENTES'=>'ANC',
      'PASIVO_CORRIENTE','PASIVOS_CORRIENTES'=>'PC',
      'PASIVO_NO_CORRIENTE','PASIVOS_NO_CORRIENTES'=>'PNC',default=>null};
  }
  public function componentSeeds(array $values,array $rules,array $components): array
  {
    if($values===[])return [];
    $sum=['AC'=>0.0,'ANC'=>0.0,'PC'=>0.0,'PNC'=>0.0];$present=[];
    foreach($values as$code=>$value){$present[substr((string)$code,0,1)]=true;$bucket=$this->bucket((string)$code,$rules[$code]??[]);if(isset($sum[$bucket]))$sum[$bucket]+=(float)$value;}
    $out=[];foreach($components as$code=>$component){$bucket=$this->componentBucket((string)$code);if($bucket!==null&&(int)($component['activo']??1)===1)$out[$code]=isset($present[in_array($bucket,['AC','ANC'],true)?'1':'2'])?round($sum[$bucket],2):null;}return $out;
  }
  public function sourceAccount(string $code,float $value,array $rules,string $name=''): array
  {
    return ['code'=>$code,'effective'=>$code,'name'=>ReceivablesReviewService::name($code,$name!==''?$name:'Cuenta '.$code),'value'=>$value,
      'balance_class'=>$this->bucket($code,$rules[$code]??[]),
      'classification_origin'=>$this->bucketOrigin($code,$rules[$code]??[]),'matrix_applied'=>true];
  }
}
