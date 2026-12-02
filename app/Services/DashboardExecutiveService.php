<?php
declare(strict_types=1);
namespace App\Services;

/** Presentación gerencial sobre el mismo motor de períodos de Indicadores. */
final class DashboardExecutiveService
{
  public function build(array $sources,array $config,array $catalog,int $year,int $month,array $wacc=[],array $collections=[]): array
  {
    $month=max(1,min(12,$month));
    $byCode=array_column($catalog,null,'codigo');
    // Estos dos conceptos son saldos informativos del Balance, no caja libre.
    foreach(['DASH_CAJA'=>['11','Caja y bancos registrados'],'DASH_DEUDA'=>['21','Obligaciones financieras registradas']] as $code=>$d){
      $id=$code==='DASH_CAJA'?-9001:-9002;
      $config['components'][$code]=['id'=>$id,'nombre'=>$d[1],'seccion'=>'balance'];
      $config['mappings'][$id]=[['fuente'=>'balance','cuenta_codigo'=>$d[0],'match_mode'=>'prefix','signo'=>1]];
    }
    $defs=[
      'ingresos'=>['Ingresos operacionales propios','C_INGRESOS_OPERATIVOS','COP','resultado'],
      'operativa'=>['Utilidad operacional','C_EBIT','COP','resultado'],
      'neta'=>['Utilidad neta','C_UTILIDAD_NETA','COP','resultado'],
      'margen'=>['Margen neto','MARGEN_NETO','%','resultado'],
      'caja'=>['Caja y bancos registrados','DASH_CAJA','COP','liquidez'],
      'trabajo'=>['Capital de trabajo','CAPITAL_TRABAJO_VALOR','COP','liquidez'],
      'corriente'=>['Razón corriente','RAZON_CORRIENTE','veces','liquidez'],
      'deuda'=>['Deuda financiera · grupo 21','DASH_DEUDA','COP','liquidez'],
      'roe'=>['ROE acumulado al corte','ROE','%','rentabilidad'],
      'roa'=>['ROA acumulado al corte','ROA','%','rentabilidad'],
      'endeudamiento'=>['Endeudamiento total','INDICE_ENDEUDAMIENTO','%','rentabilidad'],
      'activos'=>['Activo total','C_ACTIVOS_TOTALES','COP','balance'],
      'pasivos'=>['Pasivo total','C_PASIVOS_TOTALES','COP','balance'],
      'patrimonio'=>['Patrimonio registrado','C_PATRIMONIO_TOTAL','COP','balance'],
    ];
    $rows=[];
    foreach($defs as $key=>$d){
      [$name,$token,$unit]=$d;
      $row=$byCode[$token]??null;
      // Las tasas se toman del catálogo, sin inventar una fórmula cuando no existe.
      $isIndicator=in_array($key,['margen','trabajo','corriente','roe','roa','endeudamiento'],true);
      $rows[]=['codigo'=>'DASH_'.strtoupper($key),'nombre'=>$name,'unidad'=>$unit,
        'formula'=>$isIndicator?($row['formula']??''): $token];
      if($key==='roe')$rows[array_key_last($rows)]['codigo']='ROE';
      if($key==='roa')$rows[array_key_last($rows)]['codigo']='ROA';
    }
    $engine=new IndicatorPeriodService();
    $current=$engine->build($rows,$config,$sources,$year,$month,true);
    $previous=$engine->build($rows,$config,$sources,$year-1,$month,true);
    $previousFull=$engine->build($rows,$config,$sources,$year-1,12,true);
    $tiles=[];$series=[];$monthNames=[1=>'Ene',2=>'Feb',3=>'Mar',4=>'Abr',5=>'May',6=>'Jun',7=>'Jul',8=>'Ago',9=>'Sep',10=>'Oct',11=>'Nov',12=>'Dic'];
    foreach($defs as $key=>$d){
      $code=in_array($key,['roe','roa'],true)?strtoupper($key):'DASH_'.strtoupper($key);
      $p=$current[$code]??[];$cut=$p['cut']??['value'=>null,'formula'=>'Sin fórmula configurada','variables'=>[],'trace'=>[],'reason'=>'El indicador no está configurado en el módulo de Indicadores.'];
      $base=$previous[$code]['cut']??['value'=>null];$baseLabel='Ene–'.$monthNames[$month].' '.($year-1);
      if(!empty($p['balance'])&&empty($p['flow'])){
        $baseLabel=$monthNames[$month].' '.($year-1);
        if($base['value']===null&&isset($previousFull[$code]['cut']['value'])){$base=$previousFull[$code]['cut'];$baseLabel='Dic '.($year-1).' · cierre disponible';}
      }
      $a=$cut['value'];$b=$base['value'];
      $tiles[$key]=['key'=>$key,'name'=>$d[0],'unit'=>$d[2],'group'=>$d[3],
        'value'=>$a,'previous'=>$b,'base_label'=>$baseLabel,'delta'=>$a!==null&&$b!==null?$a-$b:null,
        'growth'=>$a!==null&&$b!==null&&abs($b)>0.000001?($a-$b)/abs($b)*100:null,
        'cut'=>$cut,'previous_cut'=>$base];
      $series[$key]=['current'=>array_values($p['series']??array_fill(1,12,null)),
        'previous'=>array_values($previousFull[$code]['series']??array_fill(1,12,null)),'name'=>$d[0],'unit'=>$d[2]];
    }
    $a=$tiles['activos']['value'];$l=$tiles['pasivos']['value'];$e=$tiles['patrimonio']['value'];
    $difference=$a!==null&&$l!==null&&$e!==null?round($a-$l-$e,2):null;
    $alerts=[];
    if($tiles['trabajo']['value']===null)$alerts[]='Liquidez sin base completa en el corte elegido: revisar disponibilidad de Balance antes de decidir pagos.';
    elseif($tiles['trabajo']['value']<0)$alerts[]='Capital de trabajo negativo: priorizar el calendario de cobros y obligaciones de corto plazo.';
    else $alerts[]='Capital de trabajo positivo. Confirmar los vencimientos: esta cifra no equivale a caja libre.';
    if($tiles['neta']['value']===null)$alerts[]='Utilidad neta sin información completa enero–corte; no se reemplaza por utilidad operacional.';
    elseif($tiles['neta']['value']<0)$alerts[]='El período acumula pérdida neta: revisar los rubros de costos y gastos en Resultados.';
    elseif($tiles['neta']['growth']!==null)$alerts[]='La utilidad neta '.($tiles['neta']['growth']>=0?'aumentó':'disminuyó').' frente al mismo período anterior. Revisar sus causas en Resultados.';
    else $alerts[]='Hay utilidad neta registrada; falta una base comparable completa para evaluar su crecimiento interanual.';
    $alerts[]=$difference===null?'No hay base completa para comprobar Activo − Pasivo − Patrimonio.':(abs($difference)>0.01?'Existe una diferencia de cuadre al corte; se conserva para conciliación, sin ajustar patrimonio.':'El Balance cuadra al corte. Esto no certifica caja disponible para dividendos.');
    $waccByCut=[];foreach($wacc as $r){$y=(int)$r['anio'];$m=(int)$r['mes'];if($y<$year-4||$y>$year||$m<1||$m>12||($y===$year&&$m>$month))continue;$waccByCut[$y.'-'.$m]=$r;}
    $history=['labels'=>[],'wacc'=>[],'capm'=>[]];
    for($y=$year-4;$y<=$year;$y++)for($m=1;$m<=($y===$year?$month:12);$m++){
      $r=$waccByCut[$y.'-'.$m]??[];$history['labels'][]=sprintf('%02d/%d',$m,$y);
      foreach(['wacc'=>'wacc_pct','capm'=>'ke_capm_pct'] as $key=>$field)$history[$key][]=isset($r[$field])?(float)$r[$field]:null;
    }
    // Evitar años vacíos al inicio; los huecos entre registros sí permanecen.
    $first=null;foreach($history['labels']as$i=>$_)if($history['wacc'][$i]!==null||$history['capm'][$i]!==null){$first=$i;break;}
    if($first!==null)foreach($history as &$values)$values=array_slice($values,$first);
    unset($values);
    $collectionPeriods=$engine->collections($collections,$year,$month);
    $operational=[];
    foreach($collectionPeriods['EFECTIVIDAD_RECAUDO_PCT']['cut']['trace']??[]as$t){
      $key=(string)$t['code'];$operational[]=['name'=>$key==='FACTURACION'?'Facturación administrada acumulada':'Recaudos administrados acumulados','unit'=>'COP',
        'cut'=>['value'=>$t['value']??null,'formula'=>$key.' · suma enero–corte','reason'=>'Fuente operativa independiente; no es ingreso propio ni caja libre.','trace'=>[$t]]];
    }
    return ['year'=>$year,'month'=>$month,'tiles'=>$tiles,'series'=>$series,'difference'=>$difference,'alerts'=>$alerts,
      'wacc'=>$history,'wacc_rows'=>array_values($waccByCut),'collections'=>$collectionPeriods,'operational'=>$operational];
  }
}
