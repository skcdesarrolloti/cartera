<?php
declare(strict_types=1);
namespace App\Services;

/** Bases de indicadores; no guarda ni reclasifica cuentas del P&G. */
final class FinancialIndicatorBasisService
{
  public static function apply(array &$components, array &$mappings, array &$indicators, bool $includeIndicator=false, bool $indicatorRowsAreList=false): void
  {
    $next=1;
    foreach($components as$c)$next=max($next,(int)($c['id']??0)+1);
    foreach([
      'C_COSTOS_FINANCIEROS_GRAVAMEN'=>['Gastos financieros y gravamen',['53050505','53050510','53051505','53052005']],
      'C_INTERESES_FINANCIEROS'=>['Intereses para cobertura',['53052005']],
    ]as$code=>[$name,$accounts]){
      $id=(int)($components[$code]['id']??0);
      if($id<=0)$id=$next++;
      $components[$code]=['id'=>$id,'codigo'=>$code,'nombre'=>$name,'seccion'=>'resultado','origen_tipo'=>'cuentas',
        'formula_text'=>'','unidad_medida'=>'COP','activo'=>1,'financial_basis'=>true,
        'descripcion'=>'Base por cuenta original, independiente de la clasificación operacional/no operacional: '.implode(', ',$accounts).'.'];
      $mappings[$id]=array_map(static fn($a)=>['fuente'=>'resultado','cuenta_codigo'=>$a,'match_mode'=>'exact','signo'=>1],$accounts);
    }
    // El componente histórico C_GASTOS_FINANCIEROS puede intervenir en fórmulas
    // de utilidad. Se conserva; el alias financiero usa una base específica.
    $id=(int)($components['GASTOS_FINANCIEROS']['id']??0);
    if($id<=0)$id=$next++;
    $components['GASTOS_FINANCIEROS']=['id'=>$id,'codigo'=>'GASTOS_FINANCIEROS','nombre'=>'Gastos financieros y gravamen',
      'seccion'=>'resultado','origen_tipo'=>'formula','formula_text'=>'C_COSTOS_FINANCIEROS_GRAVAMEN','unidad_medida'=>'COP','activo'=>1,'financial_basis'=>true];
    foreach($indicators as$key=>$row){
      if(strtoupper((string)($row['codigo']??$key))!=='COBERTURA_INTERESES')continue;
      $indicators[$key]['nombre']='Cobertura de intereses';
      $indicators[$key]['financial_basis']=true;
      $indicators[$key]['formula_text']='EBITDA / C_INTERESES_FINANCIEROS';
      if(array_key_exists('formula',$row))$indicators[$key]['formula']='EBITDA / C_INTERESES_FINANCIEROS';
      $indicators[$key]['descripcion']='Veces que el EBITDA acumulado cubre los intereses de la cuenta 53052005. No incluye gravamen, comisiones ni servicios bancarios; no mide el pago de capital de los créditos.';
    }
    if($includeIndicator){
      $code='PESO_GASTOS_FINANCIEROS_PCT';$existing=null;
      foreach($indicators as$key=>$row)if(strtoupper((string)($row['codigo']??$key))===$code){$existing=$key;break;}
      $definition=['codigo'=>$code,'nombre'=>'Impacto de la carga financiera','categoria'=>'Endeudamiento',
        'formula_text'=>'(C_COSTOS_FINANCIEROS_GRAVAMEN / C_INGRESOS_TOTALES) * 100',
        'formula'=>'(C_COSTOS_FINANCIEROS_GRAVAMEN / C_INGRESOS_TOTALES) * 100',
        'unidad_medida'=>'%','unidad'=>'%','activo'=>1,'financial_basis'=>true,
        'descripcion'=>'Sobre ingresos totales · incluye gravamen financiero. Porcentaje de ingresos totales propios destinado a gastos bancarios, gravamen, comisiones e intereses. Incluye 53050505, 53050510, 53051505 y 53052005. No se suman nuevamente los intereses. Menor es mejor con operación sostenible; sin meta automática.'];
      if($existing!==null)$indicators[$existing]=array_replace($indicators[$existing],$definition);
      elseif($indicatorRowsAreList)$indicators[]=$definition;
      else $indicators[$code]=$definition;
    }
  }
}
