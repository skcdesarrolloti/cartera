<?php
$quarterData=(array)($notesQuarterReport??[]);
$quarterMoney=static fn($v,$unit='COP'):string=>$v===null?'Sin información':($unit==='COP'?'$':'').number_format((float)$v,2,',','.').($unit==='%'?' %':($unit==='veces'?' veces':''));
$quarterMissingText=static function(array $months)use($monthLabels):string{return implode(', ',array_map(static fn($m)=>$monthLabels[$m]??(string)$m,$months));};
?>
<section class="card shadow-sm mb-3" id="notas-informe-trimestral" aria-label="Informe trimestral de notas">
  <div class="card-body">
    <h2 class="h5"><?php echo $selectedQuarter===4?'Diciembre · notas formales de cierre anual':'T'.$selectedQuarter.' · Cómo vamos'; ?></h2>
    <p class="small mb-2">Cierre: <strong><?php echo $h('T'.$selectedQuarter.' '.$selectedYear.' · '.($monthLabels[$selectedMonth]??$selectedMonth)); ?></strong>.
      Perfil de cifras: <strong><?php echo $h(strtoupper($selectedIncomeProfile)); ?></strong>. Las notas son trimestrales; los saldos mensuales son insumos de cálculo.</p>
    <?php if($selectedQuarter===4): ?>
      <p class="small">Documento de cierre del ejercicio para revisión contable y presentación externa. Conserva las notas y su numeración; no incorpora el bloque interno de acciones de T1–T3.</p>
      <div class="alert alert-<?php echo !empty($quarterData['complete'])?'info':'warning'; ?> small mb-2">
        <strong><?php echo !empty($quarterData['complete'])?'Cifras disponibles para revisión; presentación pendiente de aprobación.':'BORRADOR · cierre anual con información pendiente de completar o conciliar.'; ?></strong>
        La disponibilidad de cifras y el cuadre del Balance no certifican las notas ni el cumplimiento de requisitos del banco. Verificar textos, soportes, comparativos, presentación y firmas antes del envío.
      </div>
      <?php if($selectedIncomeProfile!=='niif'): ?><div class="alert alert-warning small">El perfil activo es Gerencial. Para preparar el documento externo NIIF, revisar la selección y la configuración de perfil; no se cambia automáticamente.</div><?php endif; ?>
      <?php foreach($quarterData['missing']??[]as$qYear=>$missing):if(!$missing['pyg'])continue; ?><p class="small">PYG <?php echo (int)$qYear; ?>: faltan registros mensuales en <?php echo $h($quarterMissingText($missing['pyg'])); ?>. No se completan con cero ni se proyecta diciembre.</p><?php endforeach; ?>
      <?php if(isset($quarterData['difference'])): ?><p class="small mb-0">Control Activo − Pasivo − Patrimonio al cierre: <?php echo $h($quarterMoney($quarterData['difference'])); ?>. No se ajusta el patrimonio.</p><?php endif; ?>
    <?php elseif(!$quarterData): ?>
      <div class="alert alert-warning small mb-0">No hay información suficiente para construir el seguimiento trimestral. No se inventan cifras ni recomendaciones sobre resultados no disponibles.</div>
    <?php else: ?>
      <p class="small">PYG: <strong>enero–<?php echo $h($monthLabels[$selectedMonth]); ?> <?php echo (int)$selectedYear; ?></strong> frente al mismo acumulado de <?php echo (int)$selectedCompareYear; ?>.
        Balance: saldo al cierre; cada base indica el corte disponible. ROE y ROA utilizan utilidad acumulada y promedio de cierres enero–trimestre, sin anualizar.</p>
      <?php foreach($quarterData['missing']as$qYear=>$missing):if(!$missing['pyg']&&!$missing['balance'])continue; ?>
        <div class="alert alert-warning small py-2"><strong>Disponibilidad <?php echo (int)$qYear; ?>.</strong>
          <?php if($missing['pyg']): ?>PYG sin registro en: <?php echo $h($quarterMissingText($missing['pyg'])); ?>. No se informa variación de acumulados incompletos.<?php endif; ?>
          <?php if($missing['balance']): ?> Balance sin cierre en: <?php echo $h($quarterMissingText($missing['balance'])); ?>. No se fabrican promedios; si existe diciembre anterior, solo se usa como base de saldos identificada expresamente.<?php endif; ?>
        </div>
      <?php endforeach; ?>
      <?php foreach(['Desempeño acumulado y rentabilidad'=>['ingresos','egresos','operativa','neta','margen','roe','roa'],'Liquidez y solvencia al cierre'=>['caja','trabajo','corriente','endeudamiento']]as$qHeading=>$qKeys): ?>
        <?php $foldQuarterBlock=!$isPrintView&&$qHeading==='Liquidez y solvencia al cierre'; ?>
        <?php if($foldQuarterBlock): ?><details class="border rounded p-3 my-3"><summary class="fw-semibold"><?php echo $h($qHeading); ?></summary><?php else: ?>
        <h3 class="h6 mt-3"><?php echo $h($qHeading); ?></h3><?php endif; ?>
        <div class="table-responsive"><table class="table table-sm table-striped align-middle small" aria-label="<?php echo $h($qHeading); ?>">
          <thead><tr><th>Concepto</th><th><?php echo $h('T'.$selectedQuarter.' '.$selectedYear); ?></th><th>Base comparativa</th><th>Cambio en pesos / puntos</th><th>Variación %</th><th>Origen y cálculo</th></tr></thead>
          <tbody><?php foreach($qKeys as$key):$t=$quarterData['tiles'][$key]; ?>
            <tr><th scope="row"><?php echo $h($t['name']); ?></th><td><?php echo $h($quarterMoney($t['value'],$t['unit'])); ?></td><td><?php echo $h($quarterMoney($t['previous'],$t['unit'])); ?><div class="text-muted"><?php echo $h($t['base_label']); ?></div></td>
              <td><?php echo $h($quarterMoney($t['delta'],$t['unit']==='%'?'':$t['unit'])); ?><?php echo $t['delta']!==null&&$t['unit']==='%'?' pp':''; ?></td>
              <td><?php echo $t['unit']==='COP'?($t['growth']!==null?$h($quarterMoney($t['growth'],'%')):'N/A · base incompleta o cero'):'Se compara el cambio en puntos o veces'; ?></td>
              <td><details><summary class="text-primary">Ver fórmula</summary><p class="small mt-1"><code><?php echo $h($t['cut']['formula']); ?></code></p><p class="small"><?php echo $h($t['cut']['reason']??''); ?></p><?php foreach($t['cut']['variables']??[]as$v): ?><div class="small"><?php echo $h($v['codigo']); ?> = <?php echo $h($quarterMoney($v['valor']??null)); ?></div><?php endforeach; ?></details></td>
            </tr>
          <?php endforeach; ?></tbody>
        </table></div>
        <?php if($foldQuarterBlock): ?></details><?php endif; ?>
      <?php endforeach; ?>
      <h3 class="h6 mt-3">Lectura del trimestre</h3><ul class="small"><?php foreach($quarterData['observations']as$observation): ?><li><?php echo $h($observation); ?></li><?php endforeach; ?></ul>
      <?php if(!$isPrintView): ?><details class="border rounded p-3 my-3"><summary class="fw-semibold">Acciones recomendadas para la junta (<?php echo count($quarterData['actions']); ?>)</summary><div class="mt-2"><?php else: ?>
      <h3 class="h6 mt-3">Acciones recomendadas para discutir en junta</h3><?php endif; ?>
      <p class="small text-muted">Son propuestas sustentadas en los criterios indicados. No se asignan tareas ni se aprueban decisiones automáticamente; confirmar las causas y los soportes con el analista.</p>
      <div class="table-responsive"><table class="table table-sm small"><thead><tr><th>Criterio observado</th><th>Acción propuesta</th><th>Responsable propuesto</th><th>Plazo sugerido</th></tr></thead><tbody><?php foreach($quarterData['actions']as$action): ?><tr><td><?php echo $h($action['criterion']); ?></td><td><?php echo $h($action['action']); ?></td><td><?php echo $h($action['owner']); ?></td><td><?php echo $h($action['term']); ?></td></tr><?php endforeach; ?></tbody></table></div>
      <?php if(!$isPrintView): ?></div></details><?php endif; ?>
      <p class="small mb-0">La utilidad y el saldo del grupo 11 no son una autorización de dividendos. Revisar recursos de terceros, restricciones, obligaciones, CAPEX y margen de liquidez antes de proponer pagos. Este informe no modifica registros ni ajusta el patrimonio.</p>
    <?php endif; ?>
  </div>
</section>
