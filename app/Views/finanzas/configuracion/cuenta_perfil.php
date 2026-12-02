<?php

declare(strict_types=1);

$h = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$basePath = rtrim(str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/index.php'))), '/');
$basePath = $basePath === '.' ? '' : $basePath;
$url = static fn(string $path): string => ($basePath !== '' ? $basePath : '') . '/' . ltrim($path, '/');
$matrixNavContext=['area_id'=>(int)$selectedAreaId,'recaudos_area_id'=>(int)$selectedNavAreaId,'anio'=>(int)$selectedYear,'mes'=>(int)$selectedMonth,'income_profile'=>$selectedIncomeProfile];
$matrixReportUrl=static fn(string $module):string=>$url('finanzas/estados-financieros').'?' . http_build_query($matrixNavContext+['modulo'=>$module]);
$matrixMonthNames=[1=>'Enero',2=>'Febrero',3=>'Marzo',4=>'Abril',5=>'Mayo',6=>'Junio',7=>'Julio',8=>'Agosto',9=>'Septiembre',10=>'Octubre',11=>'Noviembre',12=>'Diciembre'];

?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo $h($title); ?></title>
  <link href="<?php echo htmlspecialchars(\App\Support\LocalFinancialAssets::url('bootstrap-css'), ENT_QUOTES, 'UTF-8'); ?>" rel="stylesheet">
</head>
<body class="bg-light">
  <main class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <div><div class="small text-primary fw-semibold">CONFIGURACIÓN FINANCIERA</div><h1 class="h4 m-0"><?php echo $h($title); ?></h1></div>
      <div class="d-flex gap-2">
        <a class="btn btn-primary btn-sm" href="<?php echo $h($url('finanzas/dashboard').'?' . http_build_query(['area_id'=>$selectedNavAreaId,'anio'=>$selectedYear,'mes'=>$selectedMonth,'income_profile'=>$selectedIncomeProfile])); ?>">Menú principal</a>
        <a class="btn btn-outline-secondary btn-sm" href="<?php echo $h($matrixReportUrl('balance')); ?>">Balance</a>
        <a class="btn btn-outline-secondary btn-sm" href="<?php echo $h($matrixReportUrl('resultado')); ?>">Estado de resultados</a>
        <a class="btn btn-outline-secondary btn-sm" href="<?php echo $h($matrixReportUrl('indicadores')); ?>">Indicadores</a>
      </div>
    </div>
    <div class="alert alert-info py-2 mb-3">
      Esta es la <strong>fuente unica</strong> para configurar matriz NIIF/Gerencial de cuentas.
      La configuracion se guarda por <strong>area</strong> y aplica a <strong>todos los anios</strong> (solo la cambias si decides una nueva politica).
      <br><strong>Esta matriz se conserva.</strong> Elegir NIIF o Gerencial en un informe consulta estas reglas; no las cambia. El año y mes permiten revisar saldos y descargar el detalle, sin cambiar las reglas de la matriz.
      <br>La categoría se consulta por separado para NIIF y Gerencial; las columnas NIIF/Gerencial determinan si cada cuenta se incluye en el perfil. En resultados, ingresos y gastos se agrupan segun esa clasificacion, conservando sus importes originales.
    </div>

    <?php foreach ((array)$messages as $message): ?>
      <div class="alert alert-success"><?php echo $h((string)$message); ?></div>
    <?php endforeach; ?>
    <?php foreach ((array)$errors as $error): ?>
      <div class="alert alert-danger"><?php echo $h((string)$error); ?></div>
    <?php endforeach; ?>

    <div class="small text-muted mb-3">Contexto de navegación: <strong><?php echo $h($matrixMonthNames[$selectedMonth].' '.$selectedYear); ?></strong> · informe de regreso <strong><?php echo $h(strtoupper($selectedIncomeProfile)); ?></strong>. Las reglas de la matriz incluyen ambos perfiles y no son mensuales.</div>
    <div class="card shadow-sm mb-3">
      <div class="card-body">
        <form method="get" class="row g-3 align-items-end">
          <input type="hidden" name="income_profile" value="<?php echo $h($selectedIncomeProfile); ?>">
          <input type="hidden" name="recaudos_area_id" value="<?php echo (int)$selectedNavAreaId; ?>">
          <div class="col-md-4">
            <label class="form-label">Área de trabajo</label>
            <input type="hidden" name="area_id" value="<?php echo (int)$selectedAreaId; ?>">
            <input class="form-control fw-semibold" aria-label="Área de trabajo" value="<?php echo $h((string)($areas[0]['nombre'] ?? 'Gestión Financiera')); ?>" readonly>
            <div class="form-text">Área de trabajo fija para la información financiera. Los registros existentes no se trasladan.</div>
          </div>
          <div class="col-md-2">
            <label class="form-label">Año del corte</label>
            <input class="form-control" type="number" min="1900" max="3000" name="anio" value="<?php echo (int)$selectedYear; ?>">
            <div class="form-text">La consulta no cambia las reglas guardadas.</div>
          </div>
          <div class="col-md-3"><label class="form-label" for="matrix-cut-month">Mes del corte</label><select class="form-select" id="matrix-cut-month" name="mes"><?php foreach($matrixMonthNames as $month=>$label): ?><option value="<?php echo (int)$month; ?>" <?php echo (int)$month===$selectedMonth?'selected':''; ?>><?php echo $h($label); ?></option><?php endforeach; ?></select></div>
          <div class="col-md-3">
            <button class="btn btn-primary w-100">Consultar corte</button>
          </div>
        </form>
      </div>
    </div>

    <div class="card shadow-sm mb-3"><div class="card-body">
      <h2 class="h6">Verificación de cifras NIIF y Gerencial</h2>
      <p class="mb-2">Descarga el corte <strong><?php echo $h($matrixMonthNames[$selectedMonth].' '.$selectedYear); ?></strong> con las cuentas, descripciones, valores de ambos perfiles y subtotales por grupo y rubro. Incluye el PYG acumulado de enero al corte y una referencia del resultado frente a la reserva voluntaria registrada.</p>
      <a class="btn btn-outline-success" href="<?php echo $h($url('finanzas/config/cuentas-perfil').'?' . http_build_query($matrixNavContext+['download_detail'=>1])); ?>">Descargar detalle de cuentas NIIF y Gerencial</a>
      <p class="small text-muted mt-2 mb-0">Usa los datos guardados al descargar. No guarda la matriz ni incluye ediciones pendientes del formulario. Para otro período, elige año y mes y pulsa «Consultar corte» antes de descargar.</p>
    </div></div>
    <div class="card shadow-sm mb-3">
      <div class="card-body">
        <h2 class="h6">Resumen de cuentas de detalle por perfil</h2>
        <p>Catálogo: <strong><?php echo (int)$stats['total']; ?></strong> cuentas · Detalles / tipo por confirmar: <strong><?php echo (int)($stats['detalles']??0); ?></strong> · Padres / totalizadoras: <strong><?php echo (int)($stats['padres']??0); ?></strong> (no suman).</p>
        <div class="table-responsive"><table class="table table-sm table-bordered"><thead><tr><th>Perfil</th><th>Incluidas — Sí</th><th>Excluidas — No</th><th>Pendientes</th><th>Con saldo</th><th>En cero</th><th>Sin dato del corte</th></tr></thead><tbody>
        <?php foreach(['niif'=>'NIIF','gerencial'=>'Gerencial']as$key=>$label): $counts=$stats['perfiles'][$key]??[]; ?>
        <tr><th><?php echo $label; ?></th><?php foreach(['incluidos','excluidos','pendientes','con_saldo','en_cero','sin_dato']as$count): ?><td><?php echo (int)($counts[$count]??0); ?></td><?php endforeach; ?></tr>
        <?php endforeach; ?></tbody></table></div>
        <?php if((int)($stats['tipos_por_confirmar']??0)>0): ?><div class="alert alert-warning py-2">Tipo pendiente de confirmar: <strong><?php echo (int)$stats['tipos_por_confirmar']; ?></strong> cuentas. Se conserva su tratamiento anterior para evitar duplicar representaciones históricas. Confirma «Detalle» solo con el auxiliar original. Esta advertencia es distinta de «Pendiente» en la inclusión NIIF/Gerencial.</div><?php endif; ?>
        <p class="small text-muted mb-0">Incluidas, excluidas y pendientes cuentan solo detalles. Con saldo, en cero y sin dato describen los detalles no excluidos del corte <?php echo $h($matrixMonthNames[$selectedMonth].' '.$selectedYear); ?>, incluidos los pendientes que el lector conserva provisionalmente. Una cuenta puede estar incluida en ambos perfiles. Saldo cero se conserva internamente; sin dato no equivale a cero.</p>
      </div>
    </div>

    <div class="row g-3 mb-3">
      <div class="col-lg-6">
        <div class="card shadow-sm h-100">
          <div class="card-body">
            <h2 class="h6">Plantilla e importacion</h2>
            <form method="post" enctype="multipart/form-data" class="row g-2">
              <input type="hidden" name="action" value="import_file">
              <input type="hidden" name="area_id" value="<?php echo (int)$selectedAreaId; ?>">
              <input type="hidden" name="anio" value="<?php echo (int)$selectedYear; ?>">
              <input type="hidden" name="mes" value="<?php echo (int)$selectedMonth; ?>">
              <input type="hidden" name="income_profile" value="<?php echo $h($selectedIncomeProfile); ?>">
              <input type="hidden" name="recaudos_area_id" value="<?php echo (int)$selectedNavAreaId; ?>">
              <div class="col-12">
                <label class="form-label">Archivo de matriz (CSV/XLSX/XLS)</label>
                <input class="form-control" type="file" name="config_file" accept=".csv,.xlsx,.xls,text/csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/vnd.ms-excel" required>
              </div>
              <div class="col-12 text-muted small">
                Columnas: <code>cuenta_aux</code>, <code>nombre</code>, <code>niif</code>, <code>gerencial</code>, <code>clasificacion_flujo</code>, <code>clasificacion_indicador</code> (base anterior), <code>categoria_niif</code>, <code>categoria_gerencial</code>, <code>tipo_cuenta</code> (DETALLE/PADRE), <code>revisada</code>.
                Valores: 1=Si, 0=No, 2=Pendiente.
              </div>
              <div class="col-6">
                <button class="btn btn-primary w-100">Importar matriz</button>
              </div>
              <div class="col-6 d-flex justify-content-end">
                <a class="btn btn-outline-secondary" href="?area_id=<?php echo (int)$selectedAreaId; ?>&anio=<?php echo (int)$selectedYear; ?>&download_template=1">Descargar plantilla</a>
              </div>
            </form>
          </div>
        </div>
      </div>
      <div class="col-lg-6">
        <div class="card shadow-sm h-100">
          <div class="card-body">
            <h2 class="h6">Deteccion de cuentas nuevas</h2>
            <p class="text-muted small mb-3">
              Ejecuta este boton cuando se creen cuentas nuevas. El sistema las agrega como <strong>Pendiente</strong> para que las configures una sola vez.
            </p>
            <form method="post" class="row g-2">
              <input type="hidden" name="action" value="sync_missing">
              <input type="hidden" name="area_id" value="<?php echo (int)$selectedAreaId; ?>">
              <input type="hidden" name="anio" value="<?php echo (int)$selectedYear; ?>">
              <input type="hidden" name="mes" value="<?php echo (int)$selectedMonth; ?>">
              <input type="hidden" name="income_profile" value="<?php echo $h($selectedIncomeProfile); ?>">
              <input type="hidden" name="recaudos_area_id" value="<?php echo (int)$selectedNavAreaId; ?>">
              <div class="col-md-6">
                <button class="btn btn-outline-primary w-100">Detectar nuevas cuentas</button>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>

    <div class="card shadow-sm">
      <div class="card-body">
        <h2 class="h6">Matriz por cuenta</h2><p class="small">Cada perfil tiene su propia categoría. Ambos heredan la clasificación existente hasta que el analista guarde una modificación. Los padres se conservan como referencia y nunca se suman. Confirmar el tipo de una cuenta afecta todos los cortes: revisa su histórico antes de guardar. Terminar en 00 no basta para declararla padre. Las representaciones de la jerarquía antigua quedan por confirmar y conservan la regla anterior hasta que el analista confirme su tipo.</p><details class="mb-3"><summary>Qué categoría asignar</summary><p>AC: activo corriente · ANC: activo no corriente · PC: pasivo corriente · PNC: pasivo no corriente · PAT: patrimonio. En resultados: ingreso o gasto operacional / no operacional; FIN identifica partidas financieras. Elige la categoría según la naturaleza y vencimiento de la cuenta. Incluir una cuenta y clasificarla son decisiones distintas.</p><p>Una categoría incompatible con la familia de la cuenta no la transforma en otra familia: el lector conserva la regla por código y lo identifica en el cálculo. Los padres no se editan aquí. Las cuentas en cero continúan en la matriz aunque se oculten al presentar cifras.</p></details>
        <div class="border rounded p-3 mb-3 bg-light" id="matrix-filters">
          <div class="row g-3">
            <div class="col-md-3"><label class="form-label" for="matrix-filter-profile">Perfil para revisar</label><select class="form-select" id="matrix-filter-profile"><option value="niif" <?php echo $selectedIncomeProfile==='niif'?'selected':''; ?>>NIIF</option><option value="gerencial" <?php echo $selectedIncomeProfile==='gerencial'?'selected':''; ?>>Gerencial</option></select></div>
            <div class="col-md-3"><label class="form-label" for="matrix-filter-status">Cuentas a mostrar</label><select class="form-select" id="matrix-filter-status"><option value="todos">Todas (incluye padres de referencia)</option><option value="incluidos">Incluidas — Sí</option><option value="excluidos">Excluidas — No</option><option value="pendientes">Pendientes</option><option value="con_saldo">Con saldo</option><option value="en_cero">En cero</option><option value="sin_dato">Sin dato del corte</option></select></div>
            <div class="col-md-3"><label class="form-label" for="matrix-filter-digits">Dígitos del número de cuenta</label><select class="form-select" id="matrix-filter-digits"><option value="">Todas las longitudes</option></select></div>
            <div class="col-md-3"><label class="form-label" for="matrix-filter-digit-mode">Mostrar códigos de</label><select class="form-select" id="matrix-filter-digit-mode"><option value="exact">Exactamente esa cantidad</option><option value="minimum">Esa cantidad o más dígitos</option></select></div>
          </div>
          <p class="small mt-2 mb-0">Se cuenta el código de la columna Auxiliar: 1 dígito → 1, 2, 3…; 2 → 11, 12…; 4 → 1105, 1110…; 6 → 110505…; 8 → 11050501…. Para ver 1105 y códigos de más dígitos, elige 4 y «Esa cantidad o más dígitos». Esto solo filtra la lista; no agrupa ni suma cuentas.</p>
          <p class="fw-semibold text-primary mt-3 mb-1" id="matrix-filter-context" aria-live="polite"></p>
          <p class="small mb-0">Filtrar no guarda ni cambia la matriz y conserva las ediciones del formulario. Las seis condiciones muestran solo cuentas de detalle o con tipo por confirmar. Con saldo, En cero y Sin dato excluyen las marcadas «No» en el perfil elegido, igual que el resumen. El saldo corresponde al corte consultado, antes de aplicar exclusiones del perfil.</p>
        </div>
        <form method="post" id="matrix-edit-form">
          <input type="hidden" name="action" value="save_bulk">
          <input type="hidden" name="area_id" value="<?php echo (int)$selectedAreaId; ?>">
          <input type="hidden" name="anio" value="<?php echo (int)$selectedYear; ?>">
              <input type="hidden" name="mes" value="<?php echo (int)$selectedMonth; ?>">
              <input type="hidden" name="income_profile" value="<?php echo $h($selectedIncomeProfile); ?>">
              <input type="hidden" name="recaudos_area_id" value="<?php echo (int)$selectedNavAreaId; ?>">
          <div class="table-responsive">
            <table class="table table-sm table-striped align-middle">
              <thead>
                <tr>
                  <th>Mayor</th>
                  <th>Auxiliar</th>
                  <th>Nombre / tipo</th>
                  <th data-matrix-profile="niif">Incluye NIIF</th>
                  <th data-matrix-profile="gerencial">Incluye Gerencial</th>
                  <th>Flujo</th>
                  <th data-matrix-profile="niif">Categoría NIIF</th><th data-matrix-profile="gerencial">Categoría Gerencial</th>
                  <th>Revisada</th>
                  <th>Estado</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ((array)$rows as $index => $row): ?>
                  <?php
                  $niif = (int)($row['aplica_niif'] ?? 2);
                  $gerencial = (int)($row['aplica_gerencial'] ?? 2);
                  $clasFlujo = strtoupper(trim((string)($row['clasificacion_flujo'] ?? '')));
                  $clasIndicador = strtoupper(trim((string)($row['clasificacion_indicador'] ?? '')));
                  $isDetail=(bool)($row['es_detalle']??true);
                  $pending = !empty($row['pendiente']);
                  $reviewed = !empty($row['revisada']);
                  ?>
                  <tr data-matrix-row data-account-code="<?php echo $h((string)($row['cuenta_aux']??'')); ?>" data-detail="<?php echo $isDetail?'1':'0'; ?>" data-balance="<?php echo ($row['saldo_corte']??null)===null?'missing':(abs((float)$row['saldo_corte'])<0.005?'zero':'nonzero'); ?>" class="<?php echo $reviewed ? 'table-success' : ''; ?>">
                    <td><?php echo $h((string)($row['cuenta_mayor'] ?? '')); ?></td>
                    <td>
                      <?php echo $h((string)($row['cuenta_aux'] ?? '')); ?>
                    <input type="hidden" name="row_clasificacion_indicador[]" value="<?php echo $h((string)($row['clasificacion_indicador']??'')); ?>">
                      <input type="hidden" name="row_cuenta_aux[]" value="<?php echo $h((string)($row['cuenta_aux'] ?? '')); ?>">
                    </td>
                    <td>
                      <?php echo $h((string)($row['nombre'] ?? '')); ?><br><span class="badge <?php echo $isDetail?'text-bg-primary':'text-bg-secondary'; ?>"><?php echo ($row['tipo_lectura']??'')==='HEREDADO'?'Tipo por confirmar':($isDetail?'Detalle':'Padre — no suma'); ?></span><?php if($isDetail): ?><div class="small text-muted"><?php echo ($row['saldo_corte']??null)===null?'Sin dato del corte':('Saldo: '.number_format((float)$row['saldo_corte'],2,',','.')); ?></div><?php endif; ?>
                      <?php if($isDetail): foreach(['niif','gerencial']as$warningProfile): $categoryWarning=(new \App\Services\ResultadoClassificationService())->categoryWarning((string)($row['cuenta_aux']??''),(string)($row['categoria_'.$warningProfile]??$row['clasificacion_indicador']??'')); if($categoryWarning==='')continue; ?><div data-matrix-profile="<?php echo $warningProfile; ?>" class="small text-danger fw-semibold mt-1"><?php echo $h(strtoupper($warningProfile).': '.$categoryWarning); ?></div><?php endforeach; endif; ?>
                      <?php if(!empty($row['es_padre_estructural'])): ?><input type="hidden" name="row_tipo_cuenta[]" value="<?php echo $h((string)($row['tipo_cuenta']??'')); ?>"><?php else: ?>
                      <label class="small fw-semibold mt-2" for="matrix-account-kind-<?php echo (int)$index; ?>">¿Esta cuenta se suma al informe?</label>
                      <select class="form-select form-select-sm mt-1" id="matrix-account-kind-<?php echo (int)$index; ?>" name="row_tipo_cuenta[]" aria-describedby="matrix-account-kind-help-<?php echo (int)$index; ?>">
                        <option value="" <?php echo empty($row['tipo_cuenta'])?'selected':''; ?>><?php echo ($row['tipo_lectura']??'')==='HEREDADO'?'Sin confirmar — conserva el tratamiento actual':'Automático — tratada como cuenta de detalle'; ?></option>
                        <option value="DETALLE" <?php echo ($row['tipo_cuenta']??'')==='DETALLE'?'selected':''; ?>>Detalle — se suma si el perfil la incluye</option>
                        <option value="PADRE" <?php echo ($row['tipo_cuenta']??'')==='PADRE'?'selected':''; ?>>Totalizadora — no se suma para evitar duplicados</option>
                      </select>
                      <details class="small mt-1" id="matrix-account-kind-help-<?php echo (int)$index; ?>"><summary>Qué elegir y por qué</summary><p class="mb-1"><strong>Detalle:</strong> cuenta con saldo propio que se incorpora al cálculo si NIIF o Gerencial la incluye. Una cuenta de detalle en cero conserva su tipo.</p><p class="mb-1"><strong>Totalizadora:</strong> resume otras cuentas. Se muestra como referencia y no se vuelve a sumar. Ejemplo: Caja total $100 y sus detalles $60 + $40; se suman los detalles para obtener $100, sin añadir otra vez el total.</p><p class="mb-1"><strong>Sin confirmar / Automático:</strong> mantiene la identificación que ya utiliza el lector. Confirma el tipo con el auxiliar original; no lo decidas solo por terminar en 00.</p><p class="mb-0">Este campo define cómo se usa la cuenta en los totales. Es distinto de incluirla en NIIF/Gerencial y de clasificarla como corriente/no corriente. Solo se aplica al pulsar «Guardar matriz» y afecta todos los cortes.</p></details><?php endif; ?>
                      <input type="hidden" name="row_nombre[]" value="<?php echo $h((string)($row['nombre'] ?? '')); ?>">
                    </td>
                    <td data-matrix-profile="niif">
                      <?php if(!$isDetail): ?><input type="hidden" name="row_niif[]" value="<?php echo $h((string)$niif); ?>"><?php endif; ?><select class="form-select form-select-sm" name="row_niif[]" <?php echo !$isDetail?'disabled':''; ?>>
                        <option value="2" <?php echo $niif === 2 ? 'selected' : ''; ?>>Pendiente</option>
                        <option value="1" <?php echo $niif === 1 ? 'selected' : ''; ?>>Si</option>
                        <option value="0" <?php echo $niif === 0 ? 'selected' : ''; ?>>No</option>
                      </select>
                    </td>
                    <td data-matrix-profile="gerencial">
                      <?php if(!$isDetail): ?><input type="hidden" name="row_gerencial[]" value="<?php echo $h((string)$gerencial); ?>"><?php endif; ?><select class="form-select form-select-sm" name="row_gerencial[]" <?php echo !$isDetail?'disabled':''; ?>>
                        <option value="2" <?php echo $gerencial === 2 ? 'selected' : ''; ?>>Pendiente</option>
                        <option value="1" <?php echo $gerencial === 1 ? 'selected' : ''; ?>>Si</option>
                        <option value="0" <?php echo $gerencial === 0 ? 'selected' : ''; ?>>No</option>
                      </select>
                    </td>
                    <td>
                      <?php if(!$isDetail): ?><input type="hidden" name="row_clasificacion_flujo[]" value="<?php echo $h((string)$clasFlujo); ?>"><?php endif; ?><select class="form-select form-select-sm" name="row_clasificacion_flujo[]" <?php echo !$isDetail?'disabled':''; ?>>
                        <option value="OPE" <?php echo $clasFlujo === 'OPE' ? 'selected' : ''; ?>>Operacion</option>
                        <option value="INV" <?php echo $clasFlujo === 'INV' ? 'selected' : ''; ?>>Inversion</option>
                        <option value="FIN" <?php echo $clasFlujo === 'FIN' ? 'selected' : ''; ?>>Financiacion</option>
                        <option value="NA" <?php echo $clasFlujo === 'NA' ? 'selected' : ''; ?>>No aplica</option>
                      </select>
                    </td>
                    <?php foreach(['niif','gerencial']as$categoryProfile): ?>
                    <td data-matrix-profile="<?php echo $categoryProfile; ?>">
                      <?php $clasIndicador=(string)($row['categoria_'.$categoryProfile]??$row['clasificacion_indicador']??''); ?>
                      <?php if(!$isDetail): ?><input type="hidden" name="row_categoria_<?php echo $categoryProfile; ?>[]" value="<?php echo $h($clasIndicador); ?>"><?php endif; ?><select class="form-select form-select-sm" name="row_categoria_<?php echo $categoryProfile; ?>[]" <?php echo !$isDetail?'disabled':''; ?>>
                        <option value="AC" <?php echo $clasIndicador === 'AC' ? 'selected' : ''; ?>>AC (Activo cte)</option>
                        <option value="ANC" <?php echo $clasIndicador === 'ANC' ? 'selected' : ''; ?>>ANC (Activo no cte)</option>
                        <option value="PC" <?php echo $clasIndicador === 'PC' ? 'selected' : ''; ?>>PC (Pasivo cte)</option>
                        <option value="PNC" <?php echo $clasIndicador === 'PNC' ? 'selected' : ''; ?>>PNC (Pasivo no cte)</option>
                        <option value="PAT" <?php echo $clasIndicador === 'PAT' ? 'selected' : ''; ?>>PAT (Patrimonio)</option>
                        <option value="FIN" <?php echo $clasIndicador === 'FIN' ? 'selected' : ''; ?>>Financieros</option>
                        <option value="ING_OP" <?php echo $clasIndicador === 'ING_OP' ? 'selected' : ''; ?>>Ingreso operacional</option>
                        <option value="ING_NO_OP" <?php echo $clasIndicador === 'ING_NO_OP' ? 'selected' : ''; ?>>Ingreso no operacional</option>
                        <option value="GASTO_OP" <?php echo $clasIndicador === 'GASTO_OP' ? 'selected' : ''; ?>>Gasto operacional</option>
                        <option value="GASTO_NO_OP" <?php echo $clasIndicador === 'GASTO_NO_OP' ? 'selected' : ''; ?>>Gasto no operacional</option>
                        <option value="NA" <?php echo $clasIndicador === 'NA' ? 'selected' : ''; ?>>No aplica</option>
                      </select>
                    </td>
                    <?php endforeach; ?>
                    <td>
                      <div class="form-check">
                        <input
                          class="form-check-input"
                          type="checkbox"
                          name="row_revisada[<?php echo (int)$index; ?>]"
                          value="1"
                          <?php echo $reviewed ? 'checked' : ''; ?>
                        >
                      </div>
                    </td>
                    <td>
                      <?php if ($reviewed): ?>
                        <span class="badge text-bg-success">Revisada</span>
                      <?php elseif ($pending): ?>
                        <span class="badge text-bg-warning">Pendiente</span>
                      <?php else: ?>
                        <span class="badge text-bg-success">Configurada</span>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
                <tr id="matrix-filter-empty" hidden><td colspan="10" class="text-muted">No hay cuentas que cumplan este filtro en el perfil seleccionado.</td></tr>
                <?php if ($rows === []): ?>
                  <tr>
                    <td colspan="10" class="text-muted">No hay cuentas activas para esta area.</td>
                  </tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
          <div class="d-flex justify-content-end">
            <button class="btn btn-success">Guardar matriz</button>
          </div>
        </form>
      </div>
    </div>
  </main>
  <script><?php readfile(dirname(__DIR__,3).'/Assets/vendor/account-matrix-filters.js'); ?></script>
</body>
</html>
