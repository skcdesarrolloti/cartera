<?php $fcTrace=(new \App\Services\CashFlowTraceService())->describe($fcLabel,$fcMethod,(array)$flujoCajaReport); ?>
<?php if ($fcTrace['formula']!=='' || $fcTrace['groups']!==[]): ?>
<details class="mt-2" data-fc-trace>
<summary class="text-primary fw-semibold">Ver operación, cuentas y explicación del signo</summary>
<div class="border rounded bg-light p-3 mt-2">
<p class="mb-2"><strong>Operación:</strong> <?php echo $h($fcTrace['formula']); ?> <strong>· Importe de este renglón: <?php echo $flowShow($fcValue); ?></strong></p>
<p class="mb-2"><?php echo $h($fcTrace['reason']); ?></p>
<?php foreach($fcTrace['groups'] as $fcTraceGroup):
$fcTraceSource=$fcTraceGroup['source'];$fcIsPyg=$fcTraceGroup['kind']==='pyg';$fcIsDividend=$fcTraceGroup['code']==='VAR_DIV';
$fcTraceNames=['ING_OP'=>'Ingresos operacionales · perfil vigente','ING_NO_OP'=>'Ingresos no operacionales · perfil vigente','EGRESOS_OP'=>'Costos y gastos operacionales · perfil vigente','GASTOS_NO_OP'=>'Gastos no operacionales · perfil vigente','DEP_ANUAL'=>'Depreciación del PYG','IMP_GANAN'=>'Impuesto registrado en el PYG'];
$fcGroupLabel=$fcIsPyg?($fcTraceNames[$fcTraceGroup['code']]??$fcTraceGroup['code']):(string)($fcTraceSource['factor']??$fcTraceGroup['code']);
$fcTraceRows=(array)($fcTraceSource['rows']??[]);$fcExpected=$fcIsPyg?($fcTraceSource['total']??null):($fcTraceSource['variacion']??null);
$fcSum=0.0;
?>
<details class="border rounded p-2 mb-2 bg-white" data-fc-trace-group>
<summary class="fw-semibold"><?php echo $h($fcGroupLabel); ?> · Valor de origen <?php echo $flowShow($fcExpected!==null?(float)$fcExpected:null); ?></summary>
<p class="small mt-2 mb-2"><?php echo $fcIsPyg?'Fuente: cuentas del PYG del intervalo utilizado por el flujo; se conserva la clasificación del perfil consultado.':'Fuente: saldos de apertura y cierre utilizados por el modelo. Variación = cierre − apertura.'; ?> <?php if($fcIsDividend): ?>El detalle muestra el cambio del grupo 35; la regla −máximo(variación total, 0) se aplica al conjunto, no a cada cuenta.<?php else: ?>Cada valor se multiplica por <?php echo $fcTraceGroup['factor']<0?'−1':'＋1'; ?> en este componente del cálculo.<?php endif; ?></p>
<?php if($fcTraceRows===[]): ?><p class="small mb-0">No hay auxiliares disponibles en este detalle. Esto no prueba que el valor de origen sea cero ni que exista un pago comprobado.</p>
<?php else: ?><div class="table-responsive"><table class="table table-sm small align-middle mb-1"><thead><tr><th>Cuenta</th><th>Nombre</th><?php if($fcIsPyg): ?><th class="text-end">Valor del PYG del intervalo</th><?php else: ?><th class="text-end"><?php echo $h($flujoPeriodoCompararLabel); ?></th><th class="text-end"><?php echo $h($flujoPeriodoActualLabel); ?></th><th class="text-end">Variación</th><?php endif; ?><th>Signo / operación</th><th class="text-end"><?php echo $fcIsDividend?'Cambio aportado al grupo 35':'Contribución a este cálculo'; ?></th></tr></thead><tbody>
<?php foreach($fcTraceRows as $fcAccount):
$fcRaw=$fcIsPyg?(float)($fcAccount['resultado']??0):(float)($fcAccount['variacion']??0);$fcSum+=$fcRaw;
$fcEffect=$fcIsDividend?$fcRaw:$fcRaw*$fcTraceGroup['factor'];
?><tr><td><?php echo $h((string)($fcAccount['cuenta_aux']??'')); ?></td><td><?php echo $h((string)($fcAccount['nombre']??'')); ?></td>
<?php if($fcIsPyg): ?><td class="text-end"><?php echo $flowShow($fcRaw); ?></td><?php else: ?><td class="text-end"><?php echo $flowShow(isset($fcAccount['saldo_comparar'])?(float)$fcAccount['saldo_comparar']:null); ?></td><td class="text-end"><?php echo $flowShow(isset($fcAccount['saldo_actual'])?(float)$fcAccount['saldo_actual']:null); ?></td><td class="text-end"><?php echo $flowShow($fcRaw); ?></td><?php endif; ?>
<td><?php echo $fcIsDividend?'Se evalúa el cambio total':('× '.($fcTraceGroup['factor']<0?'(−1)':'(+1)').' → '.($fcEffect>0?'suma':($fcEffect<0?'resta':'sin efecto'))); ?></td><td class="text-end"><?php echo $flowShow($fcEffect); ?></td></tr><?php endforeach; ?>
<tr class="table-light fw-semibold"><th colspan="<?php echo $fcIsPyg?'2':'4'; ?>">Suma del detalle de origen</th><td class="text-end"><?php echo $flowShow($fcSum); ?></td><td><?php echo $fcIsDividend?'Cambio del grupo':('× '.($fcTraceGroup['factor']<0?'(−1)':'(+1)')); ?></td><td class="text-end"><?php echo $flowShow($fcIsDividend?$fcSum:$fcSum*$fcTraceGroup['factor']); ?></td></tr>
</tbody></table></div>
<?php if($fcExpected!==null&&abs(round($fcSum-(float)$fcExpected,2))>0.01): ?><p class="small text-danger mb-0">El detalle disponible difiere del valor de origen en <?php echo $flowShow(round($fcSum-(float)$fcExpected,2)); ?>. Se conserva visible para revisar selección, jerarquía o alcance; no se modifica el importe del informe.</p><?php endif; ?>
<?php endif; ?>
</details>
<?php endforeach; ?>
</div></details>
<?php endif; ?>
