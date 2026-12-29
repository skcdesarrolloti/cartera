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

<p><?= $e($periodName) ?> · <?= $yr-1 ?> y <?= $yr ?>. <?= $selected331!==$yr?'Último período cerrado para planear '.$selected331.'.':'' ?> <?= !empty($facade331)?'Carga actual de avisos y rendimiento histórico de toda la empresa.':'El padrón corresponde a su propio corte actual.' ?></p>
<?php if(empty($facade331)): ?>
<h4>Club PPH · Afiliación y aporte al inventario</h4>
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
<?php
$loss=[];
foreach(FieldReview331::MODES as $label){
    if(isset($hist[$yr-1][$label],$hist[$yr][$label]))$loss[$label]=$hist[$yr-1][$label]-$hist[$yr][$label];
}
if(count($loss)===3&&max($loss)>0): ?>
<p><b>Mayor caída · <?= $e(array_search(max($loss),$loss,true)) ?>, <?= max($loss) ?> fichas menos.</b> Antes de buscar nuevas afiliaciones, revise qué aliados dejaron de aportar y si sus fichas cambiaron de procedencia. La API todavía no vincula aquí cada aporte con un aliado único.</p>
<?php endif ?>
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
<?php else: ?>
<h4>Avisos en fachada · Carga operativa al <?= $today->format('d/m/Y') ?></h4>
<?php if($ads):
$rows=[];foreach($ads['counts'] as $k=>$v){
    if($k==='Por clasificar'&&!array_sum($v))continue;
    $rows[]=[$k,...$v,$v[2]?number_format(100*$v[3]/$v[2],1,',','.').' %':null];
}
$table(['Línea','Por colocar','Atrasados','En retoque','Vencidos','En alerta','% vencido'],$rows); ?>
<p><?= $ads['assigned'] ?> de <?= $ads['total'] ?> códigos tienen ruta y funcionario. Diferencias de ruta con el catálogo · <?= $ads['conflicts'] ?>. Barrio sin ruta en catálogo · <?= $ads['missing'] ?>. Los mixtos cuentan una vez. El porcentaje usa los avisos en retoque.</p>
<?php $top=array_slice($ads['routes'],0,2,true);$load=array_sum(array_column($top,1))+array_sum(array_column($top,2)); if($load): ?>
<p><b>Primero revise las rutas <?= $e(implode(' y ',array_keys($top))) ?>.</b> Acumulan <?= $load ?> pendientes fuera de plazo entre instalaciones y retoques. Se ordenan por volumen, sin atribuirles ventas ni arriendos.</p>
<?php endif ?>
<details><summary>Revisar instalaciones atrasadas y carga por ruta</summary>
<p>Confirme que el inmueble sigue público, el propietario autoriza el aviso y la fecha de origen es correcta. Los días reportados pueden incluir errores históricos. El listado solo incluye los avisos registrados.</p>
<?php if($ads['late'])$table(['Código','Línea','Barrio','Ruta','Días','Plazo'],$ads['late']);
$rows=[];foreach($ads['routes'] as $route=>$v)$rows[]=[$route,...$v];
$table(['Ruta','En retoque','Vencidos','Nuevos atrasados'],$rows); ?></details>
<?php else: ?><p>Sin corte conciliado de avisos.</p><?php endif ?>
<?php if($audit['out']): ?>
<h4>Rendimiento de fachada · <?= $e($periodName) ?></h4>
<p>La instalación inicial mide qué tan pronto sale el aviso. El retoque mide mantenimiento. Cada porcentaje divide las tareas realizadas a tiempo entre las exigibles. Los totales de empresa incluyen los mixtos una sola vez. Las líneas se pueden superponer.</p>
<?php
$ratio=static function($row,$prefix){
    $n=$row[$prefix.'_a_tiempo']??null;$d=$row[$prefix.'_exigibles']??null;
    return is_numeric($n)&&is_numeric($d)&&$d>0&&$n<=$d?$n.' / '.$d.' · '.number_format(100*$n/$d,1,',','.').' %':null;
};
$results=[];
foreach($audit['out'] as $y=>$res){
    $results[$y]['Empresa']=$res['total']??[];
    foreach($res['por_linea']??[] as $lineData){
        $key=strtolower($lineData['operacion']??$lineData['linea']??'');
        if(in_array($key,['arriendo','venta'],true))$results[$y][ucfirst($key)]=$lineData;
    }
}
$rows=[];
foreach(['Empresa','Arriendo','Venta'] as $key)foreach($years as $y){
    $v=$results[$y][$key]??[];
    $rows[]=[$key.' · '.$y,$ratio($v,'instalaciones'),$ratio($v,'retoques'),$v['llamadas']??null,
        $v['busquedas_primer_contacto']??null,$v['busquedas_provisionales']??null,
        ($v['busquedas_primer_contacto']??0)>0?($v['negocios_unicos_atribuidos']??null):null];
}
$table(['Línea','Instalaciones a tiempo','Retoques a tiempo','Llamadas','Búsquedas por primer contacto','Provisionales','Negocios atribuidos al medio'],$rows);
$v=$results[$yr]['Empresa'];
if(isset($v['instalaciones_exigibles'],$v['instalaciones_a_tiempo'],$v['llamadas'],$v['llamadas_sin_codigo'])): ?>
<p><b><?= (int)$v['instalaciones_exigibles']-(int)$v['instalaciones_a_tiempo'] ?> instalaciones sin cumplimiento oportuno en <?= $yr ?>.</b> <?= (int)$v['llamadas_sin_codigo'] ?> de <?= (int)$v['llamadas'] ?> llamadas sin código de aviso. Antes de comparar rutas, revise la identificación del aviso en la llamada.</p>
<?php else: ?><p>Rendimiento del período pendiente de Reportes.</p><?php endif ?>
<details><summary>¿Qué se puede atribuir a la fachada?</summary>
<p>Una llamada no equivale a una búsqueda única. El primer contacto identifica el medio de llegada. Las búsquedas provisionales quedan aparte. Sin primer contacto verificable no se presenta un cero de negocios como prueba de bajo rendimiento. El negocio puede ser de otro inmueble y no demuestra el aporte adicional de un cargo.</p>
<?php foreach($audit['out'] as $y=>$res)foreach($res['avisos']??[] as $notice)if(is_string($notice))echo '<p>'.$y.' · '.$e($notice).'</p>'; ?>
</details>
<?php endif ?>
<?php endif ?>
<?php endif ?>
</div>
