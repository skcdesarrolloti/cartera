<?php
declare(strict_types=1);
namespace App\Services;

/** Informe de seguimiento de lectura; no escribe notas, cifras ni aprobaciones. */
final class NotesQuarterReportService
{
  public static function cutoff(int $month, ?int $quarter=null): int
  {
    $q=$quarter!==null&&$quarter>=1&&$quarter<=4?$quarter:(int)ceil(max(1,min(12,$month))/3);
    return $q*3;
  }

  /** Solo en notas de diciembre: resultado del ejercicio completo, no únicamente oct-dic. */
  public static function annualNoteReport(array $report,int $quarter): array
  {
    if($quarter!==4)return $report;
    $map=static function(array $row):array {
      foreach(['resultado','presupuesto','desviacion','variacion_pct']as$suffix){
        // Se remapea únicamente el acumulado ya calculado por el módulo de Resultados.
        $key='acum_'.$suffix;
        if(array_key_exists($key,$row))$row['quarter_'.$suffix]=$row[$key];
      }
      return $row;
    };
    foreach($report['rows']??[]as$i=>$row)$report['rows'][$i]=$map($row);
    foreach($report['summary']??[]as$key=>$row)if(is_array($row))$report['summary'][$key]=$map($row);
    return $report;
  }

  public function build(array $sources,array $config,array $catalog,int $year,int $quarter): array
  {
    $month=self::cutoff(12,$quarter);$quarter=(int)($month/3);
    $dashboard=(new DashboardExecutiveService())->build($sources,$config,$catalog,$year,$month);
    $tiles=$dashboard['tiles'];
    $expenses=['name'=>'Costos y gastos operacionales','unit'=>'COP','base_label'=>$tiles['ingresos']['base_label']];
    foreach(['value','previous']as$field)$expenses[$field]=$tiles['ingresos'][$field]!==null&&$tiles['operativa'][$field]!==null?$tiles['ingresos'][$field]-$tiles['operativa'][$field]:null;
    $expenses['delta']=$expenses['value']!==null&&$expenses['previous']!==null?$expenses['value']-$expenses['previous']:null;
    $expenses['growth']=$expenses['delta']!==null&&abs($expenses['previous'])>0.000001?$expenses['delta']/abs($expenses['previous'])*100:null;
    $expenses['cut']=['formula'=>'Ingresos operacionales − Utilidad operacional','variables'=>[
      ['codigo'=>'INGRESOS_OPERACIONALES','valor'=>$tiles['ingresos']['value']],['codigo'=>'UTILIDAD_OPERACIONAL','valor'=>$tiles['operativa']['value']]],
      'reason'=>'Diferencia de los conceptos del motor compartido: equivale a costos y gastos operacionales incluidos en la utilidad operacional.'];
    $tiles['egresos']=$expenses;
    $missing=[];
    foreach([$year,$year-1]as$y){$missing[$y]=['pyg'=>[],'balance'=>[]];for($m=1;$m<=$month;$m++){
      $hasPyg=false;$hasBalance=false;foreach($sources[$y][$m]??[]as$a){$first=substr($a['code'],0,1);if(in_array($first,['4','5','6','7'],true))$hasPyg=true;if(in_array($first,['1','2','3'],true))$hasBalance=true;}
      if(!$hasPyg)$missing[$y]['pyg'][]=$m;if(!$hasBalance)$missing[$y]['balance'][]=$m;
    }}
    $actions=[];$add=static function(string $reason,string $action,string $owner,string $term)use(&$actions):void{
      $actions[]=['criterion'=>$reason,'action'=>$action,'owner'=>$owner.' (propuesto)','term'=>$term,'status'=>'Propuesta para la junta'];
    };
    if($missing[$year]['pyg']||$tiles['neta']['value']===null)$add('El acumulado actual no tiene base completa para determinar la utilidad.','Conciliar los meses y cuentas pendientes antes de interpretar crecimiento o proponer distribución.','Contabilidad','Antes de presentar el informe');
    if($tiles['trabajo']['value']!==null&&$tiles['trabajo']['value']<0)$add('El capital de trabajo al cierre es negativo.','Preparar el calendario de cobros y pagos, identificar fondos propios y priorizar obligaciones de corto plazo.','Dirección financiera','Próximos 30 días');
    if($tiles['neta']['value']!==null&&$tiles['neta']['value']<0)$add('El período acumula una pérdida neta.','Revisar las cuentas de costos y gastos y separar partidas recurrentes y no recurrentes, con soportes.','Gerencia y Contabilidad','Próxima junta');
    if($expenses['growth']!==null&&$tiles['ingresos']['growth']!==null&&$expenses['growth']>$tiles['ingresos']['growth'])$add('Los costos y gastos operacionales crecen porcentualmente más que los ingresos frente al mismo acumulado anterior.','Examinar los rubros que explican la diferencia y proponer medidas de gasto, precio o productividad.','Gerencia','Próximos 30 días');
    if($tiles['neta']['growth']!==null&&$tiles['neta']['growth']<0)$add('La utilidad neta disminuye frente al mismo acumulado del año anterior.','Explicar las variaciones de ingresos, gastos e impuestos en las notas respectivas; no atribuir causas sin evidencia.','Dirección financiera','Próxima junta');
    if($missing[$year-1]['pyg'])$add('Faltan meses de PYG del año anterior para comparar períodos completos.','Documentar la falta de base comparable; no reemplazarla por el cierre anual ni por cero.','Contabilidad','Antes de concluir sobre variaciones');
    if($dashboard['difference']!==null&&abs($dashboard['difference'])>0.01)$add('Activo − Pasivo − Patrimonio presenta diferencia al cierre consultado.','Conciliar las cuentas y sus soportes sin incorporar una partida para forzar el cuadre.','Contabilidad','Antes de aprobar el informe');
    if(!$actions)$add('Las cifras disponibles no activan las alertas anteriores; esto no certifica ausencia de riesgos.','Revisar concentración de cartera, vencimientos, obligaciones y partidas no recurrentes con los soportes de cada nota.','Dirección financiera','Próxima junta');
    $observations=[];
    foreach(['ingresos','neta']as$key){$t=$tiles[$key];$observations[]=$t['value']===null?$t['name'].': sin información suficiente para el acumulado.':($t['growth']===null?$t['name'].': hay valor registrado, pero no variación porcentual comparable con base válida.':$t['name'].': '.($t['growth']>=0?'aumento':'disminución').' de '.number_format(abs($t['growth']),2,',','.').'% frente al mismo acumulado del año anterior.');}
    $observations[]=$tiles['trabajo']['value']===null?'Capital de trabajo: sin base para evaluar el cierre.':'Capital de trabajo '.($tiles['trabajo']['value']<0?'negativo':'no negativo').' al cierre. Su composición y vencimientos requieren revisión; no equivale a caja libre.';
    return ['quarter'=>$quarter,'month'=>$month,'year'=>$year,'formal'=>$quarter===4,'tiles'=>$tiles,'missing'=>$missing,'actions'=>$actions,'observations'=>$observations,
      'difference'=>$dashboard['difference'],'complete'=>$tiles['neta']['value']!==null&&$dashboard['difference']!==null&&abs($dashboard['difference'])<=0.01];
  }
}
