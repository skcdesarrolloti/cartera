<?php
declare(strict_types=1);
namespace App\Services;

/** Índice de consulta: conserva títulos, números, textos y registros originales. */
final class NotesIndexService
{
  public function build(array $notes,array $sourcesByProfile,array $validation,int $year,int $month,string $validationProfile,array $balanceRelations=[]): array
  {
    $quarter=(int)ceil($month/3);$numbers=[];$rows=[];
    foreach($notes as$n){$number=$this->number((string)($n['titulo']??''));if($number!=='')$numbers[$number]=($numbers[$number]??0)+1;}
    foreach($notes as$n){
      $id=(int)($n['id']??0);$title=(string)($n['titulo']??'');$number=$this->number($title);
      $noteYear=(int)($n['anio']??0);$noteQuarter=(int)($n['trimestre']??0);
      $reference=$noteYear!==$year||$noteQuarter!==$quarter;
      $duplicate=$number!==''&&($numbers[$number]??0)>1;
      $relation=$this->relation($n,$number,$balanceRelations);
      $profiles=[];
      foreach(['niif','gerencial']as$profile){
        $accounts=[];$months=[];
        foreach($sourcesByProfile[$profile][$year]??[]as$m=>$source){
          if((int)$m>$month)continue;
          foreach($source as$a){$code=(string)$a['code'];$isBalance=in_array(substr($code,0,1),['1','2','3'],true);
            if($isBalance&&(int)$m!==$month)continue;
            $candidate=$isBalance?$code:(string)($a['effective']??$code);
            foreach($relation['prefixes']as$p)if(str_starts_with($candidate,$p)){
              $accounts[$code]=['code'=>$code,'name'=>(string)$a['name'],'classification'=>$candidate!==$code?$candidate:'','balance'=>$isBalance];$months[(int)$m]=true;break;
            }
          }
        }
        ksort($accounts,SORT_STRING);$observed=array_keys($months);sort($observed);
        $checks=['Confirmar el corte del texto y contrastar las cifras con el informe de este perfil.'];
        $checks[]=$profile==='niif'?'Revisar composición del saldo, criterios aplicados, soportes y coherencia de las revelaciones para presentación externa.':'Revisar causas de variaciones, riesgos, concentración, efecto en caja y acciones para socios y accionistas.';
        if($reference)$checks[]='Actualizar la referencia de otro período antes de usarla como nota del corte consultado.';
        if($duplicate)$checks[]='Número repetido en los títulos: confirmar con el analista sin renumerar automáticamente.';
        if($relation['suggested'])$checks[]='Confirmar la relación orientativa de cuentas; no constituye una parametrización guardada.';
        $profiles[$profile]=['accounts'=>array_values($accounts),'observed_months'=>$observed,'checks'=>$checks,
          'status'=>$reference?'Referencia de otro período':($duplicate?'Revisar número repetido':($number===''?'Confirmar número existente':'Pendiente de revisión '.($profile==='niif'?'NIIF':'Gerencial'))),
          'validation_available'=>$profile===$validationProfile];
      }
      $v=$validation[$id]??[];$tokens=(int)($v['token_count']??0);$unresolved=(int)($v['unresolved_count']??0);
      $auto=$v===[]?'Sin validación automática':($tokens===0?'Texto sin variables automáticas':($unresolved>0?'Variables pendientes: '.$unresolved:'Variables resueltas: '.(int)($v['resolved_count']??0)));
      $rows[]=['id'=>$id,'number'=>$number==='#S'?'Intro':($number!==''?$number:'Sin número en título'),'title'=>$title,'type'=>(string)($n['tipo']??'general'),
        'text_year'=>$noteYear,'text_quarter'=>$noteQuarter,'reference'=>$reference,'duplicate'=>$duplicate,
        'relation'=>$relation,'profiles'=>$profiles,'validation'=>$auto,'validation_profile'=>$validationProfile];
    }
    return ['rows'=>$rows,'year'=>$year,'month'=>$month,'validation_profile'=>$validationProfile,
      'references'=>count(array_filter($rows,static fn($r)=>$r['reference'])),
      'duplicates'=>count(array_filter($rows,static fn($r)=>$r['duplicate']))];
  }

  private function number(string $title): string
  {
    return preg_match('/\bNOTA\s*(S|[0-9]+(?:\.[0-9]+)?[A-Z]?)/iu',$title,$m)===1?'#'.strtoupper($m[1]):'';
  }

  private function relation(array $note,string $number,array $balanceRelations): array
  {
    $key=substr($number,1);
    if(ctype_digit($key)&&isset($balanceRelations[(int)$key]))return ['prefixes'=>array_map('strval',$balanceRelations[(int)$key]['prefixes']),
      'basis'=>'Relación por número que utiliza actualmente el informe de Balance. Confirmar que el título conserva ese alcance.','suggested'=>false];
    $text=strtoupper((string)($note['detalle']??''));$prefixes=[];
    $rules=[
      'INGRESOS_NO_OPERACIONALES'=>['42'],'INGRESOS_OPERACIONALES'=>['41'],
      'EGRESOS_OPERACIONALES'=>['51','52','6'],'GASTOS_OPERACIONALES'=>['51','52','6'],
      'GASTOS_NO_OPERACIONALES'=>['53'],'N19_'=>['54','59'],'IMPUESTO_GANAN'=>['54','59'],
      'N20_'=>['41','42','51','52','6','53','54','59'],'UTILIDAD_NETA'=>['41','42','51','52','6','53','54','59'],
      'UTILIDAD_OPERACIONAL'=>['41','51','52','6'],
    ];
    foreach($rules as$token=>$ps)if(str_contains($text,'{{'.$token))$prefixes=array_merge($prefixes,$ps);
    if($prefixes)return ['prefixes'=>array_values(array_unique($prefixes)),'basis'=>'Relación orientativa obtenida de las variables del texto; requiere confirmar su alcance.','suggested'=>true];
    return ['prefixes'=>[],'basis'=>'Sin relación automática de cuentas. Puede ser una nota general o requerir vinculación específica.','suggested'=>false];
  }
}
