<?php
$indexProfiles=$isPrintView?[$selectedIncomeProfile]:['niif','gerencial'];
$indexAudience=['niif'=>['NIIF · presentación externa / bancos','Revisar composición, criterios contables, soportes y coherencia entre estados y notas.'],
  'gerencial'=>['Gerencial · socios y accionistas','Profundizar en causas, riesgos, recuperabilidad, concentración, liquidez y acciones de gestión.']];
?>
<style>
@media print {
  #notas-indice .table-responsive { overflow: visible; }
  #notas-indice table { width: 100%; font-size: 10px; }
  #notas-indice td, #notas-indice th { min-width: 0 !important; white-space: normal !important; overflow-wrap: anywhere; }
  #notas-indice details > :not(summary) { display: none !important; }
  #notas-indice summary { list-style: none; }
}
</style>
<section class="card shadow-sm mb-3" id="notas-indice" aria-label="Índice de notas por perfil">
  <div class="card-body">
    <h2 class="h5 mb-2">Índice de notas y revisión por perfil</h2>
    <p class="small mb-2">Consulta: <strong><?php echo $h('T'.$selectedQuarter.' '.$selectedYear.' · cierre '.($monthLabels[$selectedMonth]??$selectedMonth)); ?></strong>.
      Perfil de cifras y validación de esta página: <strong><?php echo $h(strtoupper($selectedIncomeProfile)); ?></strong>.</p>
    <?php if(!$isPrintView): ?><details class="small border rounded p-2 mb-2"><summary class="text-primary">Cómo funcionan los perfiles y la revisión</summary><div class="mt-2"><?php else: ?><div class="alert alert-info small py-2"><?php endif; ?>
      Los textos existentes son compartidos entre perfiles y se conservan sin cambios. Las pestañas consultan las cuentas relacionadas de cada perfil; no cambian las cifras ni el perfil del informe abierto.
      Para consultar las cifras del otro perfil, selecciónalo arriba en «Perfil del informe» y pulsa «Analizar trimestre».
      <strong>No hay aprobaciones contables independientes por perfil registradas para este índice.</strong> Resolver variables no equivale a aprobar una nota.
    </div><?php if(!$isPrintView): ?></details><?php endif; ?>
    <?php if(($notesIndexReport['references']??0)>0): ?><div class="alert alert-warning small py-2">
      <?php echo (int)$notesIndexReport['references']; ?> notas pertenecen a otro período. Se identifican como referencias pendientes de actualizar; no deben confundirse con notas propias del corte consultado.
    </div><?php endif; ?>
    <?php if(($notesIndexWarning??'')!==''): ?><p class="text-danger small"><?php echo $h($notesIndexWarning); ?></p><?php endif; ?>
    <?php if(!$isPrintView): ?><ul class="nav nav-tabs mb-3" role="tablist" aria-label="Perfil del índice de notas">
      <?php foreach($indexProfiles as$indexProfile): ?><li class="nav-item" role="presentation"><button type="button" class="nav-link <?php echo $indexProfile===$selectedIncomeProfile?'active':''; ?>" id="notes-index-tab-<?php echo $indexProfile; ?>" data-bs-toggle="tab" data-bs-target="#notes-index-panel-<?php echo $indexProfile; ?>" role="tab" aria-controls="notes-index-panel-<?php echo $indexProfile; ?>" aria-selected="<?php echo $indexProfile===$selectedIncomeProfile?'true':'false'; ?>"><?php echo $h($indexAudience[$indexProfile][0]); ?></button></li><?php endforeach; ?>
    </ul><?php endif; ?>
    <div class="tab-content">
    <?php foreach($indexProfiles as$indexProfile): ?>
      <div id="notes-index-panel-<?php echo $indexProfile; ?>" class="<?php echo $isPrintView?'':'tab-pane fade '.($indexProfile===$selectedIncomeProfile?'show active':''); ?>" <?php if(!$isPrintView): ?>role="tabpanel" aria-labelledby="notes-index-tab-<?php echo $indexProfile; ?>"<?php endif; ?>>
        <p class="small"><strong><?php echo $h($indexAudience[$indexProfile][0]); ?>.</strong> <?php echo $h($indexAudience[$indexProfile][1]); ?></p>
        <div class="table-responsive"><table class="table table-sm table-striped align-middle small" aria-label="Índice de notas <?php echo $h(strtoupper($indexProfile)); ?>">
          <thead><tr><th scope="col"># Nota</th><th scope="col">Título existente</th><th scope="col">Cuentas relacionadas · <?php echo $h(strtoupper($indexProfile)); ?></th><th scope="col">Corte del texto</th><th scope="col">Estado de revisión</th><th scope="col">Control de variables</th><?php if(!$isPrintView): ?><th scope="col">Detalle</th><?php endif; ?></tr></thead>
          <tbody><?php foreach($notesIndexReport['rows']??[]as$indexRow):$indexData=$indexRow['profiles'][$indexProfile]; ?>
            <tr>
              <th scope="row" class="text-nowrap"><?php echo $h($indexRow['number']); ?></th>
              <td style="min-width:180px"><?php echo $h($indexRow['title']); ?><div class="text-muted small"><?php echo $h(ucfirst($indexRow['type'])); ?></div><?php if($indexRow['duplicate']): ?><span class="badge text-bg-warning">Número repetido · confirmar</span><?php endif; ?></td>
              <td style="min-width:210px">
                <?php if($indexRow['relation']['prefixes']): ?><div class="small">Prefijos: <?php echo $h(implode(', ',$indexRow['relation']['prefixes'])); ?></div><?php endif; ?>
                <?php if($indexData['accounts']): ?>
                  <details class="mt-1"><summary class="small text-primary"><?php echo count($indexData['accounts']); ?> cuentas observadas · <?php echo $h($selectedYear); ?></summary>
                    <p class="small text-muted"><?php echo $h($indexRow['relation']['basis']); ?></p>
                    <p class="small mt-2">Balance: solo el mes <?php echo $h($monthLabels[$selectedMonth]??$selectedMonth); ?>. PYG: cuentas presentes de enero al mes consultado. Esta lista no calcula saldos ni sustituye la conciliación.</p>
                    <ul class="small ps-3 mb-1"><?php foreach($indexData['accounts']as$indexAccount): ?><li><strong><?php echo $h($indexAccount['code']); ?></strong> <?php echo $h($indexAccount['name']); ?><?php if($indexAccount['classification']!==''): ?> · rubro según matriz: <?php echo $h($indexAccount['classification']); ?><?php endif; ?></li><?php endforeach; ?></ul>
                  </details>
                <?php else: ?><details class="mt-1"><summary class="small text-primary"><?php echo $indexRow['relation']['prefixes']?'Sin cuentas observadas':'Sin vínculo específico'; ?></summary><p class="small text-muted"><?php echo $h($indexRow['relation']['basis']); ?></p><?php if($indexRow['relation']['prefixes']): ?><p class="small">No hay cuentas observadas para esta relación y perfil en los cortes consultados. No equivale a saldo cero.</p><?php endif; ?></details><?php endif; ?>
              </td>
              <td class="small text-nowrap"><?php echo $indexRow['text_year']>0&&$indexRow['text_quarter']>=1&&$indexRow['text_quarter']<=4?$h('T'.$indexRow['text_quarter'].' '.$indexRow['text_year']):'Sin corte documentado'; ?><div class="text-muted">Trimestral</div></td>
              <td style="min-width:190px"><span class="badge text-bg-<?php echo $indexRow['reference']||$indexRow['duplicate']?'warning':'secondary'; ?> text-wrap"><?php echo $h($indexData['status']); ?></span><details class="mt-1"><summary class="small text-primary">Qué revisar · <?php echo $h(strtoupper($indexProfile)); ?></summary><ul class="small ps-3 mt-2"><?php foreach($indexData['checks']as$check): ?><li><?php echo $h($check); ?></li><?php endforeach; ?></ul></details></td>
              <td class="small"><?php if($indexData['validation_available']): ?><?php echo $h($indexRow['validation']); ?><div class="text-muted">Automático · <?php echo $h(strtoupper($indexRow['validation_profile'])); ?></div><?php else: ?>No evaluado para <?php echo $h(strtoupper($indexProfile)); ?>.<div class="text-muted">Página validada en <?php echo $h(strtoupper($selectedIncomeProfile)); ?></div><?php endif; ?></td>
              <?php if(!$isPrintView): ?><td><a class="btn btn-sm btn-outline-primary" href="#nota-<?php echo (int)$indexRow['id']; ?>">Abrir nota</a></td><?php endif; ?>
            </tr>
          <?php endforeach; ?>
          <?php if(empty($notesIndexReport['rows'])): ?><tr><td colspan="7">No hay notas para indexar en la consulta actual.</td></tr><?php endif; ?>
          </tbody>
        </table></div>
      </div>
    <?php endforeach; ?>
    </div>
    <p class="small text-muted mb-0">Las notas se revisan por trimestre; no se exige una nota por cada mes. Se conserva el número escrito en cada título y se enlaza al registro original. No se renumera, no se copian notas, no se guardan estados y no se ajusta el patrimonio. Los semáforos existentes son controles automáticos, no una aprobación para presentar los estados.</p>
  </div>
</section>
