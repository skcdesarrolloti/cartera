<?php
use App\Services\FieldReview331;
use App\Services\AdvisorReview;
$e=static fn($v)=>htmlspecialchars((string)($v??'—'),ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
$table=static function($cols,$rows)use($e){
    echo '<div class="scroll"><table><thead><tr>';
    foreach($cols as $col)echo '<th>'.$e($col).'</th>';
    echo '</tr></thead><tbody>';
    foreach($rows as $row){
        echo '<tr>';
        foreach($row as $v)echo '<td>'.$e($v).'</td>';
        echo '</tr>';
    }
    echo '</tbody></table></div>';
};
?>
<div data-comparison331>
<?php if(!$audit): ?><p><?= $available?'Consulta pendiente. Vuelva a consultar.':'Seleccione un período cerrado comparable.' ?></p>
<?php else:
$years=[$yr-1,$yr];$hist=$audit['history'];$p=$audit['pad'];$q=$audit['quality'];$ads=$audit['ads'];
$periodName=$period?AdvisorReview::MONTHS[$period]:'Enero a '.mb_strtolower(AdvisorReview::MONTHS[$last]);
?>
<h3>¿Dónde se pierde la oportunidad de captar?</h3>
<p><?= $e($periodName) ?> · <?= $yr-1 ?> y <?= $yr ?>. <?= $selected331!==$yr?'Último período cerrado para planear '.$selected331.'.':'' ?> El padrón y la carga de avisos corresponden a sus propios cortes actuales.</p>
<h4>1. Club PPH · Afiliación y aporte al inventario</h4>
<?php
$metrics=['altas'=>'Altas del período','tarjeta'=>'Altas con tarjeta','refieren'=>'Altas que figuran con referidos','Arriendo'=>'Fichas nuevas de arriendo','Venta'=>'Fichas nuevas de venta','Arriendo/Venta'=>'Fichas mixtas','total'=>'Captaciones del Club'];
$rows=[];
foreach($metrics as $key=>$label){
    $a=$hist[$yr-1][$key]??null;$b=$hist[$yr][$key]??null;
    $rows[]=[$label,$a,$b,is_numeric($a)&&is_numeric($b)?(int)$b-(int)$a:null];
}
$table(['Indicador',...$years,'Cambio'],$rows);
foreach($hist as $y=>$g)if(isset($g['total'],$g['Arriendo'],$g['Venta'],$g['Arriendo/Venta'])&&$g['total']!=$g['Arriendo']+$g['Venta']+$g['Arriendo/Venta'])echo '<p>Revise la diferencia de fuentes en '.$y.'.</p>';
?>
<details><summary>¿Cómo leer estos datos?</summary><p>Las altas se agrupan por fecha de afiliación. Los referidos corresponden a esas fichas según el registro disponible. Las captaciones incluyen toda la red por fecha de publicación. Dividir las captaciones entre las altas mezclaría poblaciones. La tarjeta no acredita actividad, autorización ni calidad. Un guion indica información sin verificar.</p></details>
<?php if($p): ?>
<h4>Calidad del padrón · <?= $e(substr($p['corte']??'',0,10)) ?></h4>
<p><?= $e($p['fichas']) ?> afiliaciones · <?= $e($p['activas']) ?> activas · <?= $e($p['inactivas']) ?> inactivas. Identidad por verificar en <?= $e($p['identidad']['identidad_por_verificar']??null) ?> fichas.</p>
<p>De <?= $e($q['con_alerta']??null) ?> alertas, <?= $e($q['por_motivo']['falta_un_dato_indispensable']??null) ?> requieren datos indispensables y <?= $e($q['por_motivo']['solo_campos_sin_respuesta']??null) ?> solo tienen campos sin respuesta. Verifique primero el vínculo laboral, el conjunto y el canal permitido.</p>
<details><summary>¿En qué barrios trabaja la red?</summary>
<p>Se usa el lugar de trabajo. Los grupos protegidos se muestran con guion. Una afiliación activa no garantiza permiso para contactar.</p>
<?php $table(['Barrio','Fichas','Activas','Con alerta'],array_map(static fn($i)=>[$i['nombre'],$i['fichas'],$i['activas'],$i['con_alerta']],$p['por_barrio_trabajo']['items']??[])); ?>
</details>
<?php else: ?><p>Padrón actual pendiente.</p><?php endif ?>
<h4>2. Avisos en fachada · Carga operativa al <?= $today->format('d/m/Y') ?></h4>
<?php if($ads):
$rows=[];foreach($ads['counts'] as $k=>$v){
    if($k==='Por clasificar'&&!array_sum($v))continue;
    $rows[]=[$k,...$v,$v[2]?number_format(100*$v[3]/$v[2],1,',','.').' %':null];
}
$table(['Línea','Por colocar','Atrasados','En retoque','Vencidos','En alerta','% vencido'],$rows); ?>
<p><?= $ads['assigned'] ?> de <?= $ads['total'] ?> códigos tienen ruta y funcionario. Hay <?= $ads['conflicts'] ?> diferencias de ruta con el catálogo y <?= $ads['missing'] ?> casos con barrio sin ruta en catálogo. Los mixtos cuentan una vez. El porcentaje usa los avisos en retoque.</p>
<details><summary>Revisar instalaciones atrasadas y carga por ruta</summary>
<p>Confirme que el inmueble sigue público, el propietario autoriza el aviso y la fecha de origen es correcta. Los días reportados pueden incluir errores históricos. El listado solo incluye los avisos registrados.</p>
<?php if($ads['late'])$table(['Código','Línea','Barrio','Ruta','Días','Plazo'],$ads['late']);
$rows=[];foreach($ads['routes'] as $route=>$v)$rows[]=[$route,...$v];
$table(['Ruta','En retoque','Vencidos','Nuevos atrasados'],$rows); ?></details>
<?php else: ?><p>Sin corte conciliado de avisos.</p><?php endif ?>
<?php if($audit['out']): ?>
<h4>Rendimiento de fachada · <?= $e($periodName) ?></h4>
<?php foreach($audit['out'] as $y=>$res):
$rows=[];foreach($res['total']??[] as $k=>$v)if(is_numeric($v)||$v===null)$rows[]=[str_replace('_',' ',$k),$v]; ?>
<details><summary><?= $y ?> · Indicadores de Reportes</summary>
<?php if($rows)$table(['Indicador','Resultado'],$rows);else echo '<p>Sin detalle conciliado de rendimiento.</p>';
foreach($res['por_linea']??[] as $lineData){
    if(!is_array($lineData))continue;
    $metrics=[];foreach($lineData as $k=>$v)if(is_numeric($v)||$v===null)$metrics[]=[str_replace('_',' ',$k),$v];
    $table(['Indicador',$lineData['operacion']??$lineData['linea']??'Línea'],$metrics);
}
foreach($res['avisos']??[] as $notice)if(is_string($notice))echo '<p>'.$e($notice).'</p>';
?></details>
<?php endforeach;endif ?>
<?php endif ?>
</div>
