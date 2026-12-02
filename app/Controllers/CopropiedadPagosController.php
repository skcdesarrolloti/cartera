<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Infrastructure\Database;
use App\Repositories\AreaRepository;
use App\Repositories\CopropiedadPagosRepository;
use App\Services\CsvResponseService;
use App\Services\ExcelLegacyConversionService;
use App\Services\RequestContextService;
use App\Services\SmtpMailerService;
use App\Services\UploadValidationService;
use App\Services\XlsxReaderService;
use Throwable;

final class CopropiedadPagosController
{
  /**
   * @var array<int,string>
   */
  private const MONTH_NAMES = [
    1 => 'Enero',
    2 => 'Febrero',
    3 => 'Marzo',
    4 => 'Abril',
    5 => 'Mayo',
    6 => 'Junio',
    7 => 'Julio',
    8 => 'Agosto',
    9 => 'Septiembre',
    10 => 'Octubre',
    11 => 'Noviembre',
    12 => 'Diciembre',
  ];

  /**
   * @var array<int,string>
   */
  private const JELPIT_HEADERS = [
    'Referencia de pago',
    'Referencia 2',
    'Valor a pagar',
    'Identificador Referencia',
    'Tipo documento',
    'Número documento',
    'Nombre y Apellido',
    'Teléfono fijo',
    'Celular',
    'Correo electrónico',
  ];

  /**
   * @var array<int,string>
   */
  private const NOTIFICATION_HEADERS = [
    'Canal sugerido',
    'Copropiedad',
    'NIT',
    'Valor pagado',
    'Periodo',
    'Fecha notificacion',
    'Telefono',
    'Correo',
    'Asunto',
    'Mensaje',
  ];

  public function __construct(private Request $request) {}

  public function handle(): void
  {
    $db = Database::connection();
    $areaRepository = new AreaRepository($db);
    $areas = $areaRepository->all();
    $selectedAreaId = RequestContextService::resolveAreaId($this->request, $areas);
    $requestedAreaId = (int)$this->request->input('area_id', 0);
    if ($requestedAreaId <= 0) {
      $preferredAreaId = $this->findAreaIdByName($areas, 'COPROPIEDAD');
      if ($preferredAreaId > 0) {
        $selectedAreaId = $preferredAreaId;
      }
    }

    $repository = new CopropiedadPagosRepository($db);
    $repository->ensureSchema();
    $selectedAreaName = $this->findAreaNameById($areas, $selectedAreaId);
    $isCommercialMode = false;

    $availableYears = $repository->availableYears($selectedAreaId);
    $selectedYear = RequestContextService::resolveYear($this->request, $availableYears);
    $monthInput = (int)$this->request->input('mes', (int)date('n'));
    $selectedMonth = max(0, min(12, $monthInput));
    $searchQuery = trim((string)$this->request->input('q', ''));
    $selectedCoproNombre = trim((string)$this->request->input('copro_nombre', ''));
    $searchField = strtolower(trim((string)$this->request->input('search_field', 'nombre')));
    if (!in_array($searchField, ['nit', 'nombre'], true)) {
      $searchField = 'nombre';
    }
    $download = trim((string)$this->request->input('download', ''));

    if ($download !== '') {
      if ($download === 'plantilla_simi_xlsx') {
        $path = $this->resolveTemplateFilePath('plantilla_simi_cargue_completo.xlsx');
        if ($path === '') {
          throw new \RuntimeException('No se encontro la plantilla Excel SIMI.');
        }
        $this->downloadBinaryFile($path, 'plantilla_simi_cargue_completo.xlsx');
        return;
      }
      if ($download === 'plantilla_complementaria_xlsx') {
        $path = $this->resolveTemplateFilePath('plantilla_complementaria_copropiedades.xlsx');
        if ($path === '') {
          throw new \RuntimeException('No se encontro la plantilla complementaria Excel.');
        }
        $this->downloadBinaryFile($path, 'plantilla_complementaria_copropiedades.xlsx');
        return;
      }
      if ($download === 'plantilla_simi') {
        CsvResponseService::download('plantilla_simi_copropiedades.csv', $this->simiTemplateHeaders(), $this->simiTemplateRows(), 1000);
        return;
      }
      if ($download === 'plantilla_banco') {
        CsvResponseService::download('plantilla_banco_dispersion.csv', self::JELPIT_HEADERS, $this->bankTemplateRows(), 1000);
        return;
      }
      if ($download === 'plantilla_admin_master') {
        CsvResponseService::download(
          'plantilla_administraciones_master.csv',
          $this->administracionesMasterTemplateHeaders(),
          $this->administracionesMasterTemplateRows(),
          1000
        );
        return;
      }
    }

    $messages = [];
    $errors = [];

    if ($this->request->method() === 'POST') {
      $action = trim((string)$this->request->post('action', 'upload_admones'));
      $selectedAreaId = max(1, (int)$this->request->post('area_id', $selectedAreaId));
      $selectedYear = max(1900, min(3000, (int)$this->request->post('anio', $selectedYear)));
      $selectedMonth = max(1, min(12, (int)$this->request->post('mes', $selectedMonth)));
      $selectedAreaName = $this->findAreaNameById($areas, $selectedAreaId);
      $isCommercialMode = false;


      try {
        if ($action === 'upload_admones') {
          $files = $this->request->allFiles();
          $file = $files['admones_file'] ?? null;
          $clearPrevious = trim((string)$this->request->post('clear_previous', '1')) === '1';
          if (!$clearPrevious) {
            $existingRows = $repository->detailRowsBySource($selectedAreaId, $selectedYear, $selectedMonth, 'admones_davivienda');
            if ($existingRows !== []) {
              throw new \RuntimeException('Ya existe informacion cargada para este periodo. Marca "Borrar informacion anterior" para reemplazarla.');
            }
          }
          $tmpPath = UploadValidationService::requireUploadedFile(is_array($file) ? $file : null, ['xlsx', 'xls', 'csv']);
          $fileName = is_array($file) ? (string)($file['name'] ?? '') : 'archivo_admones.csv';
          $extension = strtolower((string)pathinfo($fileName, PATHINFO_EXTENSION));
          $parseResult = $this->parseAdmonesFile($tmpPath, $extension !== '' ? $extension : 'csv');

          $detailRows = (array)($parseResult['rows'] ?? []);
          $rejectedRows = (array)($parseResult['rejected_rows'] ?? []);
          $totalRows = (int)($parseResult['total_rows'] ?? 0);
          $validRows = (int)($parseResult['valid_rows'] ?? 0);
          $totalAmount = (float)($parseResult['total_amount'] ?? 0.0);
          $notes = trim((string)($parseResult['notes'] ?? ''));

          if ($detailRows === []) {
            $extra = $notes !== '' ? (' ' . $notes) : '';
            throw new \RuntimeException('El archivo no trajo filas validas para procesar.' . $extra);
          }

          $uploadId = $repository->createUploadBatch(
            $selectedAreaId,
            $selectedYear,
            $selectedMonth,
            'admones_davivienda',
            $fileName,
            $totalRows,
            $validRows,
            $totalAmount,
            $notes
          );
          $inserted = $repository->replaceDetailRows(
            $selectedAreaId,
            $selectedYear,
            $selectedMonth,
            'admones_davivienda',
            $uploadId,
            $detailRows
          );
          $rejectedSaved = $repository->replaceRejectedRows(
            $selectedAreaId,
            $selectedYear,
            $selectedMonth,
            'admones_davivienda',
            $rejectedRows
          );
          $summaryRows = $this->buildSummaryRows($detailRows, $repository, $selectedAreaId, $selectedYear, $selectedMonth);
          $summarySaved = $repository->replaceSummaryRows($selectedAreaId, $selectedYear, $selectedMonth, $summaryRows);

          $messages[] = 'Archivo cargado: filas leídas ' . $totalRows
            . ', filas válidas ' . $validRows
            . ', detalle guardado ' . $inserted
            . ', copropiedades consolidadas ' . $summarySaved . '.';
          $messages[] = 'Filas rechazadas: ' . $rejectedSaved . '.';
          if ($notes !== '') {
            $messages[] = $notes;
          }
        } elseif ($action === 'upload_bank_cajasocial') {
          $files = $this->request->allFiles();
          $file = $files['bank_file'] ?? null;
          $bankSourceAccount = trim((string)$this->request->post('bank_source_account', ''));
          $bankSourceAccount = preg_replace('/[^0-9A-Za-z\-_\.\s]/', '', $bankSourceAccount) ?? '';
          $bankSourceAccount = trim((string)$bankSourceAccount);
          if ($bankSourceAccount === '') {
            throw new \RuntimeException('Debes indicar el # de cuenta origen del banco para este cargue.');
          }
          $clearPrevious = trim((string)$this->request->post('clear_bank_previous', '1')) === '1';
          if (!$clearPrevious) {
            $existingRows = $repository->detailRowsBySourceAndAccount($selectedAreaId, $selectedYear, $selectedMonth, 'banco_caja_social', $bankSourceAccount);
            if ($existingRows !== []) {
              throw new \RuntimeException('Ya existe archivo de banco cargado para este periodo y esta cuenta. Marca "Reemplazar esta cuenta" para actualizarla.');
            }
          }
          $tmpPath = UploadValidationService::requireUploadedFile(is_array($file) ? $file : null, ['xlsx', 'xls', 'csv']);
          $fileName = is_array($file) ? (string)($file['name'] ?? '') : 'banco_caja_social.csv';
          $extension = strtolower((string)pathinfo($fileName, PATHINFO_EXTENSION));
          $parseResult = $this->parseBankPaymentsFile($tmpPath, $extension !== '' ? $extension : 'csv');

          $detailRows = (array)($parseResult['rows'] ?? []);
          $rejectedRows = (array)($parseResult['rejected_rows'] ?? []);
          $totalRows = (int)($parseResult['total_rows'] ?? 0);
          $validRows = (int)($parseResult['valid_rows'] ?? 0);
          $totalAmount = (float)($parseResult['total_amount'] ?? 0.0);
          $successRows = (int)($parseResult['success_rows'] ?? 0);
          $successAmount = (float)($parseResult['success_amount'] ?? 0.0);
          $notes = trim((string)($parseResult['notes'] ?? ''));

          if ($detailRows === []) {
            $extra = $notes !== '' ? (' ' . $notes) : '';
            throw new \RuntimeException('El archivo de banco no trajo filas validas para procesar.' . $extra);
          }

          $uploadId = $repository->createUploadBatch(
            $selectedAreaId,
            $selectedYear,
            $selectedMonth,
            'banco_caja_social',
            $fileName,
            $totalRows,
            $validRows,
            $totalAmount,
            $notes,
            $bankSourceAccount
          );
          $inserted = $repository->replaceDetailRows(
            $selectedAreaId,
            $selectedYear,
            $selectedMonth,
            'banco_caja_social',
            $uploadId,
            $detailRows,
            $bankSourceAccount
          );
          $rejectedSaved = $repository->replaceRejectedRows(
            $selectedAreaId,
            $selectedYear,
            $selectedMonth,
            'banco_caja_social',
            $rejectedRows,
            $bankSourceAccount
          );
          $messages[] = 'Archivo banco cargado (cuenta ' . $bankSourceAccount . '): filas leidas ' . $totalRows
            . ', filas validas ' . $validRows
            . ', detalle guardado ' . $inserted . '.';
          $messages[] = 'Transacciones exitosas: ' . $successRows . ' por '
            . number_format($successAmount, 2, ',', '.') . '.';
          $messages[] = 'Filas rechazadas: ' . $rejectedSaved . '.';
          if ($notes !== '') {
            $messages[] = $notes;
          }
        } elseif ($action === 'clear_bank_period') {
          $counts = $repository->clearSourcePeriod($selectedAreaId, $selectedYear, $selectedMonth, 'banco_caja_social');
          $messages[] = 'Historico banco borrado del periodo '
            . ($this->monthName($selectedMonth)) . ' ' . $selectedYear
            . '. Detalle: ' . (int)($counts['detail'] ?? 0)
            . ', rechazadas: ' . (int)($counts['rejected'] ?? 0)
            . ', cargas: ' . (int)($counts['uploads'] ?? 0) . '.';
        } elseif ($action === 'clear_bank_year') {
          $counts = $repository->clearSourceYear($selectedAreaId, $selectedYear, 'banco_caja_social');
          $messages[] = 'Historico banco borrado del anio ' . $selectedYear
            . '. Detalle: ' . (int)($counts['detail'] ?? 0)
            . ', rechazadas: ' . (int)($counts['rejected'] ?? 0)
            . ', cargas: ' . (int)($counts['uploads'] ?? 0) . '.';
        } elseif ($action === 'upload_admin_master') {
          $files = $this->request->allFiles();
          $file = $files['admin_master_file'] ?? null;
          $clearPrevious = trim((string)$this->request->post('clear_admin_master', '1')) === '1';
          if (!$clearPrevious) {
            $existingMaster = $repository->administracionesMaster($selectedAreaId, 1);
            if ($existingMaster !== []) {
              throw new \RuntimeException('Ya existe catalogo de administraciones maestras. Marca "Reemplazar" para actualizarlo.');
            }
          }

          $tmpPath = UploadValidationService::requireUploadedFile(is_array($file) ? $file : null, ['xlsx', 'xls', 'csv']);
          $fileName = is_array($file) ? (string)($file['name'] ?? '') : 'administraciones_master.csv';
          $extension = strtolower((string)pathinfo($fileName, PATHINFO_EXTENSION));
          $parseResult = $this->parseAdministracionesMasterFile($tmpPath, $extension !== '' ? $extension : 'csv');

          $masterRows = (array)($parseResult['rows'] ?? []);
          $totalRows = (int)($parseResult['total_rows'] ?? 0);
          $validRows = (int)($parseResult['valid_rows'] ?? 0);
          $notes = trim((string)($parseResult['notes'] ?? ''));

          if ($masterRows === []) {
            $extra = $notes !== '' ? (' ' . $notes) : '';
            throw new \RuntimeException('El archivo de administraciones no trajo filas validas.' . $extra);
          }

          $saved = $repository->replaceAdministracionesMaster($selectedAreaId, $masterRows);
          $messages[] = 'Catalogo maestro actualizado. Filas leidas: ' . $totalRows . '. Filas validas: ' . $validRows . '. Guardadas: ' . $saved . '.';
          if ($notes !== '') {
            $messages[] = $notes;
          }
        } elseif ($action === 'save_terceros_catalogo') {
          $tipo = strtolower(trim((string)$this->request->post('tercero_tipo', 'tercero')));
          if (!in_array($tipo, ['copropiedad', 'propietario', 'tercero'], true)) {
            $tipo = 'tercero';
          }
          $nit = trim((string)$this->request->post('tercero_nit', ''));
          $cuenta = trim((string)$this->request->post('tercero_cuenta', ''));
          $referencia = trim((string)$this->request->post('tercero_referencia', ''));
          $nombre = trim((string)$this->request->post('tercero_nombre', ''));
          $terceroKey = $this->buildTerceroKey($nit, $cuenta, $referencia, $nombre);
          $rowsSave = [];
          if ($terceroKey !== 'SIN_IDENTIFICAR') {
            $rowsSave[] = [
              'tercero_key' => $terceroKey,
              'tipo_tercero' => $tipo,
              'nombre_referencia' => $nombre,
              'nit' => $nit,
              'cuenta' => $cuenta,
            ];
          }
          $bulkText = trim((string)$this->request->post('terceros_bulk', ''));
          if ($bulkText !== '') {
            $lines = preg_split('/\r\n|\n|\r/', $bulkText) ?: [];
            foreach ($lines as $line) {
              $line = trim((string)$line);
              if ($line === '') {
                continue;
              }
              $parts = str_getcsv($line, ';');
              $bTipo = strtolower(trim((string)($parts[0] ?? 'tercero')));
              if (!in_array($bTipo, ['copropiedad', 'propietario', 'tercero'], true)) {
                $bTipo = 'tercero';
              }
              $bNit = trim((string)($parts[1] ?? ''));
              $bCuenta = trim((string)($parts[2] ?? ''));
              $bRef = trim((string)($parts[3] ?? ''));
              $bNombre = trim((string)($parts[4] ?? ''));
              $bKey = $this->buildTerceroKey($bNit, $bCuenta, $bRef, $bNombre);
              if ($bKey === 'SIN_IDENTIFICAR') {
                continue;
              }
              $rowsSave[] = [
                'tercero_key' => $bKey,
                'tipo_tercero' => $bTipo,
                'nombre_referencia' => $bNombre,
                'nit' => $bNit,
                'cuenta' => $bCuenta,
              ];
            }
          }
          if ($rowsSave === []) {
            throw new \RuntimeException('No se encontraron datos validos para guardar en el catalogo de terceros.');
          }
          $saved = $repository->upsertTercerosCatalogo($selectedAreaId, $rowsSave);
          $messages[] = 'Catalogo de terceros actualizado. Registros guardados: ' . $saved . '.';
        } elseif ($action === 'rebuild_summary') {
          $detailRows = $repository->detailRowsBySource($selectedAreaId, $selectedYear, $selectedMonth, 'admones_davivienda');
          $summaryRows = $this->buildSummaryRows($detailRows, $repository, $selectedAreaId, $selectedYear, $selectedMonth);
          $summarySaved = $repository->replaceSummaryRows($selectedAreaId, $selectedYear, $selectedMonth, $summaryRows);
          $messages[] = 'Resumen recalculado correctamente. Copropiedades procesadas: ' . $summarySaved . '.';
        } elseif ($action === 'export_jelpit') {
          $summaryRows = $repository->summaryRows($selectedAreaId, $selectedYear, $selectedMonth);
          $detailRows = $repository->detailRowsBySource($selectedAreaId, $selectedYear, $selectedMonth, 'admones_davivienda');
          if ($summaryRows === []) {
            throw new \RuntimeException('No hay resumen para exportar. Primero carga el archivo SIMI.');
          }
          $jelpitRows = $this->buildJelpitRows($summaryRows, $detailRows);
          $fileName = 'jelpit_salida_copropiedades_' . $selectedYear . '_m' . str_pad((string)$selectedMonth, 2, '0', STR_PAD_LEFT) . '.csv';
          CsvResponseService::download($fileName, self::JELPIT_HEADERS, $jelpitRows, 50000);
          return;
        } elseif ($action === 'export_notifications') {
          $summaryRows = $repository->summaryRows($selectedAreaId, $selectedYear, $selectedMonth);
          $detailRows = $repository->detailRowsBySource($selectedAreaId, $selectedYear, $selectedMonth, 'admones_davivienda');
          if ($summaryRows === []) {
            throw new \RuntimeException('No hay resumen para notificar. Primero carga el archivo SIMI.');
          }
          $notificationRows = $this->buildNotificationRows($summaryRows, $detailRows, $selectedYear, $selectedMonth);
          $fileName = 'notificaciones_copropiedades_' . $selectedYear . '_m' . str_pad((string)$selectedMonth, 2, '0', STR_PAD_LEFT) . '.csv';
          CsvResponseService::download($fileName, self::NOTIFICATION_HEADERS, $notificationRows, 50000);
          return;
        } elseif ($action === 'export_full_detail') {
          $detailRows = $repository->detailRowsBySource($selectedAreaId, $selectedYear, $selectedMonth, 'admones_davivienda');
          if ($detailRows === []) {
            throw new \RuntimeException('No hay detalle para exportar. Primero carga el archivo SIMI.');
          }
          $fullDetail = $this->buildFullDetailExport($detailRows);
          $fileName = 'detalle_completo_simi_' . $selectedYear . '_m' . str_pad((string)$selectedMonth, 2, '0', STR_PAD_LEFT) . '.csv';
          CsvResponseService::download($fileName, (array)($fullDetail['headers'] ?? []), (array)($fullDetail['rows'] ?? []), 100000);
          return;
        } elseif ($action === 'export_rejected_rows') {
          $rejectedRows = $repository->rejectedRows($selectedAreaId, $selectedYear, $selectedMonth, 'admones_davivienda', 20000);
          if ($rejectedRows === []) {
            throw new \RuntimeException('No hay filas rechazadas para exportar en este periodo.');
          }
          $headers = ['fila_num', 'motivo', 'inmueble_ref', 'copropiedad_nombre', 'nit', 'valor', 'row_json'];
          $rows = [];
          foreach ($rejectedRows as $row) {
            $rows[] = [
              (string)((int)($row['fila_num'] ?? 0)),
              trim((string)($row['motivo'] ?? '')),
              trim((string)($row['inmueble_ref'] ?? '')),
              trim((string)($row['copropiedad_nombre'] ?? '')),
              trim((string)($row['nit'] ?? '')),
              number_format((float)($row['valor'] ?? 0.0), 2, '.', ''),
              trim((string)($row['row_json'] ?? '')),
            ];
          }
          $fileName = 'rechazados_simi_' . $selectedYear . '_m' . str_pad((string)$selectedMonth, 2, '0', STR_PAD_LEFT) . '.csv';
          CsvResponseService::download($fileName, $headers, $rows, 100000);
          return;
        } elseif ($action === 'save_smtp_config') {
          $enabled = trim((string)$this->request->post('smtp_enabled', '0')) === '1' ? 1 : 0;
          $host = trim((string)$this->request->post('smtp_host', ''));
          $port = (int)$this->request->post('smtp_port', 587);
          $encryption = trim((string)$this->request->post('smtp_encryption', 'tls'));
          $username = trim((string)$this->request->post('smtp_username', ''));
          $passwordInput = trim((string)$this->request->post('smtp_password', ''));
          $fromName = trim((string)$this->request->post('smtp_from_name', ''));
          $fromEmail = trim((string)$this->request->post('smtp_from_email', ''));

          $current = $repository->smtpConfig($selectedAreaId);
          $password = $passwordInput !== '' ? $passwordInput : trim((string)($current['smtp_password'] ?? ''));

          if ($enabled === 1) {
            if ($host === '' || $username === '' || $password === '' || $fromEmail === '') {
              throw new \RuntimeException('Para habilitar SMTP debes completar host, usuario, password y correo remitente.');
            }
            if (!filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) {
              throw new \RuntimeException('El correo remitente SMTP no tiene un formato valido.');
            }
          }

          $saved = $repository->saveSmtpConfig(
            $selectedAreaId,
            $enabled,
            $host,
            $port > 0 ? $port : 587,
            $encryption,
            $username,
            $password,
            $fromName,
            $fromEmail
          );
          if (!$saved) {
            throw new \RuntimeException('No se pudo guardar la configuracion SMTP.');
          }
          $messages[] = 'Configuracion SMTP guardada correctamente.';
        } elseif ($action === 'save_auto_send_config') {
          $smtpConfig = $repository->smtpConfig($selectedAreaId);
          if ((int)($smtpConfig['enabled'] ?? 0) !== 1) {
            throw new \RuntimeException('Primero habilita SMTP para activar el procesamiento automatico.');
          }
          $autoEnabled = trim((string)$this->request->post('auto_enabled', '0')) === '1' ? 1 : 0;
          $intervalMinutes = max(1, min(240, (int)$this->request->post('auto_interval_minutes', 5)));
          $batchLimit = max(1, min(100, (int)$this->request->post('auto_batch_limit', 10)));
          $saved = $repository->saveAutoSendConfig($selectedAreaId, $autoEnabled, $intervalMinutes, $batchLimit);
          if (!$saved) {
            throw new \RuntimeException('No se pudo guardar la configuracion de procesamiento automatico.');
          }
          if ($autoEnabled === 1) {
            $messages[] = 'Procesamiento automatico activado. Intervalo: ' . $intervalMinutes . ' minuto(s). Lote: ' . $batchLimit . '.';
          } else {
            $messages[] = 'Procesamiento automatico desactivado para esta area.';
          }
        } elseif ($action === 'queue_email_notifications') {
          $summaryRows = $repository->summaryRows($selectedAreaId, $selectedYear, $selectedMonth);
          $detailRows = $repository->detailRowsBySource($selectedAreaId, $selectedYear, $selectedMonth, 'admones_davivienda');
          if ($summaryRows === []) {
            throw new \RuntimeException('No hay resumen para programar notificaciones.');
          }
          $intervalMinutes = max(1, min(240, (int)$this->request->post('interval_minutes', 5)));
          $clearQueue = trim((string)$this->request->post('clear_queue', '1')) === '1';
          if ($clearQueue) {
            $repository->clearEmailQueue($selectedAreaId, $selectedYear, $selectedMonth);
          }
          $queueRows = $this->buildEmailQueueRows($summaryRows, $detailRows, $selectedYear, $selectedMonth, $intervalMinutes);
          $saved = $repository->enqueueEmailRows($selectedAreaId, $selectedYear, $selectedMonth, $queueRows);
          $messages[] = 'Programacion creada. Correos en cola: ' . $saved . '. Intervalo: ' . $intervalMinutes . ' minuto(s).';
        } elseif ($action === 'process_email_batch') {
          $smtpConfig = $repository->smtpConfig($selectedAreaId);
          if ((int)($smtpConfig['enabled'] ?? 0) !== 1) {
            throw new \RuntimeException('SMTP no esta habilitado para esta area.');
          }
          $batchLimit = max(1, min(100, (int)$this->request->post('batch_limit', 10)));
          $due = $repository->dueEmailRows($selectedAreaId, $selectedYear, $selectedMonth, $batchLimit);
          $sent = 0;
          $failed = 0;
          foreach ($due as $row) {
            $id = (int)($row['id'] ?? 0);
            if ($id <= 0) {
              continue;
            }
            try {
              SmtpMailerService::send(
                $smtpConfig,
                trim((string)($row['to_email'] ?? '')),
                trim((string)($row['subject'] ?? 'Notificacion de pago')),
                trim((string)($row['message_text'] ?? ''))
              );
              $repository->markEmailSent($id);
              $sent++;
            } catch (Throwable $mailError) {
              $repository->markEmailError($id, $mailError->getMessage());
              $failed++;
            }
          }
          $messages[] = 'Lote procesado. Enviados: ' . $sent . '. Fallidos: ' . $failed . '.';
        } elseif ($action === 'run_auto_scheduler_now') {
          $smtpConfig = $repository->smtpConfig($selectedAreaId);
          if ((int)($smtpConfig['enabled'] ?? 0) !== 1) {
            throw new \RuntimeException('SMTP no esta habilitado para esta area.');
          }
          $batchLimit = max(1, min(100, (int)($smtpConfig['auto_batch_limit'] ?? 10)));
          $due = $repository->dueEmailRowsAnyPeriod($selectedAreaId, $batchLimit);
          $sent = 0;
          $failed = 0;
          foreach ($due as $row) {
            $id = (int)($row['id'] ?? 0);
            if ($id <= 0) {
              continue;
            }
            try {
              SmtpMailerService::send(
                $smtpConfig,
                trim((string)($row['to_email'] ?? '')),
                trim((string)($row['subject'] ?? 'Notificacion de pago')),
                trim((string)($row['message_text'] ?? ''))
              );
              $repository->markEmailSent($id);
              $sent++;
            } catch (Throwable $mailError) {
              $repository->markEmailError($id, $mailError->getMessage());
              $failed++;
            }
          }
          $interval = max(1, min(240, (int)($smtpConfig['auto_interval_minutes'] ?? 5)));
          $repository->markAutoSchedulerRun($selectedAreaId, $interval);
          $messages[] = 'Ejecucion automatica manual completada. Enviados: ' . $sent . '. Fallidos: ' . $failed . '.';
        } elseif ($action === 'save_anticipo_decision') {
          $adminKey = trim((string)$this->request->post('anticipo_admin_key', ''));
          $adminNombre = trim((string)$this->request->post('anticipo_admin_nombre', ''));
          $estado = strtolower(trim((string)$this->request->post('anticipo_estado', 'pendiente')));
          $montoAprobado = (float)$this->request->post('anticipo_monto_aprobado', 0);
          $motivo = trim((string)$this->request->post('anticipo_motivo', ''));
          $scoreRiesgo = (float)$this->request->post('anticipo_score_riesgo', 0);
          $scoreFidelidad = (float)$this->request->post('anticipo_score_fidelidad', 0);
          $cupoSugerido = (float)$this->request->post('anticipo_cupo_sugerido', 0);
          $nitAdmin = trim((string)$this->request->post('anticipo_nit_admin', ''));
          $ventana = trim((string)$this->request->post('anticipo_ventana', ''));
          if ($adminKey === '' || $adminNombre === '') {
            throw new \RuntimeException('No se pudo identificar la administracion para guardar la decision.');
          }
          if (!in_array($estado, ['pendiente', 'aprobado', 'rechazado'], true)) {
            $estado = 'pendiente';
          }
          if ($estado === 'rechazado' && $motivo === '') {
            throw new \RuntimeException('Para rechazar un anticipo debes indicar motivo.');
          }
          $actor = $this->currentActorLabel();
          $ok = $repository->upsertAnticipoDecision(
            $selectedAreaId,
            $selectedYear,
            $selectedMonth,
            $actor,
            [
              'admin_key' => $adminKey,
              'admin_nombre' => $adminNombre,
              'nit_admin' => $nitAdmin,
              'score_riesgo' => $scoreRiesgo,
              'score_fidelidad' => $scoreFidelidad,
              'cupo_sugerido' => $cupoSugerido,
              'estado' => $estado,
              'monto_aprobado' => $montoAprobado,
              'motivo' => $motivo,
              'ventana_anticipo' => $ventana,
            ]
          );
          if (!$ok) {
            throw new \RuntimeException('No se pudo guardar la decision del anticipo.');
          }
          $messages[] = 'Decision guardada para ' . $adminNombre . ': ' . strtoupper($estado) . '.';
        } elseif ($action === 'save_anticipo_insumos') {
          $adminKey = trim((string)$this->request->post('anticipo_admin_key', ''));
          $adminNombre = trim((string)$this->request->post('anticipo_admin_nombre', ''));
          $nitAdmin = trim((string)$this->request->post('anticipo_nit_admin', ''));
          $canonMensual = (float)$this->request->post('canon_mensual', 0);
          $fechaInicio = trim((string)$this->request->post('fecha_inicio', ''));
          $fechaFin = trim((string)$this->request->post('fecha_fin', ''));
          $tieneSiniestro = trim((string)$this->request->post('tiene_siniestro', '0')) === '1' ? 1 : 0;
          $inmueblesSiniestro = max(0, (int)$this->request->post('inmuebles_siniestro', 0));
          $valorAfectadoSiniestro = max(0.0, (float)$this->request->post('valor_afectado_siniestro', 0));
          $inmueblesNuevos = max(0, (int)$this->request->post('inmuebles_nuevos', 0));
          $notas = trim((string)$this->request->post('anticipo_notas', ''));
          if ($adminKey === '' || $adminNombre === '') {
            throw new \RuntimeException('No se pudo identificar la administracion para guardar insumos.');
          }
          $actor = $this->currentActorLabel();
          $ok = $repository->upsertAnticipoInsumos(
            $selectedAreaId,
            $selectedYear,
            $selectedMonth,
            $actor,
            [
              'admin_key' => $adminKey,
              'admin_nombre' => $adminNombre,
              'nit_admin' => $nitAdmin,
              'canon_mensual' => $canonMensual,
              'fecha_inicio' => $fechaInicio,
              'fecha_fin' => $fechaFin,
              'tiene_siniestro' => $tieneSiniestro,
              'inmuebles_siniestro' => $inmueblesSiniestro,
              'valor_afectado_siniestro' => $valorAfectadoSiniestro,
              'inmuebles_nuevos' => $inmueblesNuevos,
              'notas' => $notas,
            ]
          );
          if (!$ok) {
            throw new \RuntimeException('No se pudieron guardar los insumos del analisis de anticipo.');
          }
          $messages[] = 'Insumos de analisis guardados para ' . $adminNombre . '.';
        }
      } catch (Throwable $e) {
        $errors[] = $e->getMessage();
      }
    }

    $isYearScope = $selectedMonth === 0;
    $summaryRowsAll = $isYearScope
      ? $this->aggregateSummaryRowsYear($repository, $selectedAreaId, $selectedYear)
      : $repository->summaryRows($selectedAreaId, $selectedYear, $selectedMonth);
    $detailRowsAll = $isYearScope
      ? $this->aggregateDetailRowsYear($repository, $selectedAreaId, $selectedYear, 'admones_davivienda')
      : $repository->detailRowsBySource($selectedAreaId, $selectedYear, $selectedMonth, 'admones_davivienda');
    $summaryRows = $summaryRowsAll;
    $detailRows = $detailRowsAll;
    $rejectedRows = $selectedMonth >= 1
      ? $repository->rejectedRows($selectedAreaId, $selectedYear, $selectedMonth, 'admones_davivienda', 300)
      : [];
    $smtpConfig = $repository->smtpConfig($selectedAreaId);
    $emailQueueStats = $selectedMonth >= 1
      ? $repository->emailQueueStats($selectedAreaId, $selectedYear, $selectedMonth)
      : ['pending' => 0, 'sent' => 0, 'error' => 0];
    $emailQueueRows = $selectedMonth >= 1
      ? $repository->listEmailQueue($selectedAreaId, $selectedYear, $selectedMonth, 200)
      : [];
    $uploadHistory = $selectedMonth >= 1
      ? $repository->uploadHistory($selectedAreaId, $selectedYear, $selectedMonth, 20)
      : [];
    $administracionesMasterRows = $repository->administracionesMaster($selectedAreaId, 2000);
    $monthlySummaryRowsRaw = $repository->monthlySummaryByYear($selectedAreaId, $selectedYear);
    $monthForAnticipos = $selectedMonth >= 1 ? $selectedMonth : (int)date('n');
    $anticiposDecisionMap = $repository->anticiposDecisionMap($selectedAreaId, $selectedYear, $monthForAnticipos);
    $approvedInCourseMap = $repository->latestApprovedAnticipoMapUpToPeriod($selectedAreaId, $selectedYear, $monthForAnticipos);
    $anticiposInsumosMap = $repository->anticipoInsumosMap($selectedAreaId, $selectedYear, $monthForAnticipos);
    $anticiposLogRows = $repository->anticiposLogRows($selectedAreaId, $selectedYear, $monthForAnticipos, 400);
    $anticipoLookbackMonths = max(3, min(24, (int)$this->request->input('anticipo_lookback', 6)));
    $anticipoBasePct = max(1.0, min(80.0, (float)$this->request->input('anticipo_base_pct', 25)));
    $anticipoGrowthBonusPct = max(0.0, min(40.0, (float)$this->request->input('anticipo_growth_bonus_pct', 8)));
    $anticipoPropertyBonusPct = max(0.0, min(200.0, (float)$this->request->input('anticipo_property_bonus_pct', 100)));
    $anticipoRiskWeightPct = max(0.0, min(100.0, (float)$this->request->input('anticipo_risk_weight_pct', 60)));
    $anticipoGrowthTier1Pct = max(0.0, min(100.0, (float)$this->request->input('anticipo_growth_tier1_pct', 15)));
    $anticipoGrowthTier2Pct = max(0.0, min(100.0, (float)$this->request->input('anticipo_growth_tier2_pct', 20)));
    $anticipoGrowthTier3Pct = max(0.0, min(100.0, (float)$this->request->input('anticipo_growth_tier3_pct', 25)));
    $anticipoGrowthTier4Pct = max(0.0, min(100.0, (float)$this->request->input('anticipo_growth_tier4_pct', 30)));

    $monthTotals = [];
    foreach (range(1, 12) as $monthNumber) {
      $monthTotals[$monthNumber] = [
        'mes' => $monthNumber,
        'total_transfer' => 0.0,
        'total_copropiedades' => 0,
        'total_inmuebles' => 0,
      ];
    }
    foreach ($monthlySummaryRowsRaw as $monthlyRow) {
      $monthNumber = max(1, min(12, (int)($monthlyRow['mes'] ?? 0)));
      $monthTotals[$monthNumber] = [
        'mes' => $monthNumber,
        'total_transfer' => (float)($monthlyRow['total_transfer'] ?? 0.0),
        'total_copropiedades' => (int)($monthlyRow['total_copropiedades'] ?? 0),
        'total_inmuebles' => (int)($monthlyRow['total_inmuebles'] ?? 0),
      ];
    }
    $monthlyControlRows = array_values($monthTotals);

    $coproNameOptions = $this->extractCopropiedadNames($summaryRowsAll, $detailRowsAll, $administracionesMasterRows);
    $coproNameMatches = [];
    if ($searchField === 'nombre' && $searchQuery !== '') {
      $needleNorm = $this->normalizeText($searchQuery);
      foreach ($coproNameOptions as $nameOption) {
        if (str_contains($this->normalizeText($nameOption), $needleNorm)) {
          $coproNameMatches[] = $nameOption;
        }
      }
      sort($coproNameMatches, SORT_NATURAL | SORT_FLAG_CASE);
      $coproNameMatches = array_values(array_unique($coproNameMatches));
    }
    if ($selectedCoproNombre === '' && $searchField === 'nombre' && count($coproNameMatches) === 1) {
      $selectedCoproNombre = (string)($coproNameMatches[0] ?? '');
    }

    $targetNitsByName = [];
    if ($selectedCoproNombre !== '') {
      $targetNitsByName = $this->resolveTargetNitsForName($selectedCoproNombre, $administracionesMasterRows);
      $summaryRows = $this->filterSummaryRowsByExactName($summaryRows, $selectedCoproNombre);
      $detailRows = $this->filterDetailRowsByExactName($detailRows, $selectedCoproNombre);
    } elseif ($searchQuery !== '') {
      $detailRows = $this->filterDetailRows($detailRows, $searchQuery, $searchField);
      $summaryRows = $this->filterSummaryRows($summaryRows, $searchQuery, $searchField);
    }

    $coproMonthlyTraceRows = [];
    if ($selectedCoproNombre !== '') {
      $coproMonthlyTraceRows = $this->buildCoproMonthlyTraceRows(
        $repository,
        $selectedAreaId,
        $selectedYear,
        $selectedCoproNombre,
        array_keys($targetNitsByName)
      );
    }
    $principalIsCoproTrace = $selectedCoproNombre !== '' && $coproMonthlyTraceRows !== [];
    if ($principalIsCoproTrace) {
      $monthlyControlRows = $coproMonthlyTraceRows;
      $summaryCards['total_transfer'] = round(array_sum(array_map(static fn(array $r): float => (float)($r['causado'] ?? 0.0), $coproMonthlyTraceRows)), 2);
      $summaryCards['total_copropiedades'] = 1;
      $summaryCards['total_inmuebles'] = array_sum(array_map(static fn(array $r): int => (int)($r['tx_total'] ?? 0), $coproMonthlyTraceRows));
      $summaryCards['promedio_copropiedad'] = (float)$summaryCards['total_transfer'];
      $summaryCards['promedio_inmueble'] = 0.0;
    }

    $summaryCards = $this->buildSummaryCards($summaryRows);
    $bankDetailRows = $isYearScope
      ? $this->aggregateDetailRowsYear($repository, $selectedAreaId, $selectedYear, 'banco_caja_social')
      : $repository->detailRowsBySource($selectedAreaId, $selectedYear, $selectedMonth, 'banco_caja_social');
    $bankAudit = $this->buildBankAuditRows($summaryRows, $bankDetailRows);
    $bankAuditRowsAll = (array)($bankAudit['rows'] ?? []);
    $bankAuditCardsAll = $this->buildBankAuditCards($bankAuditRowsAll);

    $masterNameByNit = [];
    foreach ($administracionesMasterRows as $mRow) {
      $mNit = preg_replace('/\D+/', '', (string)($mRow['nit_admin'] ?? $mRow['nitaa_admon'] ?? '')) ?? '';
      $mName = trim((string)($mRow['nom_admin'] ?? ''));
      if ($mNit !== '' && $mName !== '' && !isset($masterNameByNit[$mNit])) {
        $masterNameByNit[$mNit] = $mName;
      }
    }
    foreach ($bankAuditRowsAll as &$bankRowRef) {
      $rowNit = preg_replace('/\D+/', '', (string)($bankRowRef['nit'] ?? '')) ?? '';
      $rowName = trim((string)($bankRowRef['copropiedad_nombre'] ?? ''));
      $isGenericName = $rowName === ''
        || str_starts_with(strtoupper($rowName), 'REF ')
        || str_starts_with(strtoupper($rowName), 'NIT ')
        || str_starts_with(strtoupper($rowName), 'PAGO BANCO FILA')
        || str_starts_with(strtoupper($rowName), 'SIN IDENTIFICAR');
      if ($rowNit !== '' && isset($masterNameByNit[$rowNit]) && $isGenericName) {
        $bankRowRef['copropiedad_nombre'] = (string)$masterNameByNit[$rowNit];
      }
    }
    unset($bankRowRef);

    $bankAuditRows = $this->filterBankAuditRows($bankAuditRowsAll, $selectedCoproNombre, $searchQuery, $searchField);

    $searchByName = strtolower($searchField) === 'nombre';
    if ($bankAuditRows === [] && ($selectedCoproNombre !== '' || ($searchByName && $searchQuery !== ''))) {
      $targetNits = [];
      $targetName = $this->normalizeText($selectedCoproNombre !== '' ? $selectedCoproNombre : $searchQuery);
      foreach ($administracionesMasterRows as $mRow) {
        $mName = $this->normalizeText((string)($mRow['nom_admin'] ?? ''));
        if ($mName === '') {
          continue;
        }
        $nameMatch = $selectedCoproNombre !== ''
          ? ($mName === $targetName)
          : str_contains($mName, $targetName);
        if (!$nameMatch) {
          continue;
        }
        $mNit = preg_replace('/\D+/', '', (string)($mRow['nit_admin'] ?? $mRow['nitaa_admon'] ?? '')) ?? '';
        if ($mNit !== '') {
          $targetNits[$mNit] = true;
        }
      }
      if ($targetNits !== []) {
        $bankAuditRows = array_values(array_filter($bankAuditRowsAll, static function (array $row) use ($targetNits): bool {
          $nit = preg_replace('/\D+/', '', (string)($row['nit'] ?? '')) ?? '';
          return $nit !== '' && isset($targetNits[$nit]);
        }));
      }
    }

    if ($bankAuditRows === [] && $bankAuditRowsAll !== [] && ($selectedCoproNombre !== '' || $searchQuery !== '')) {
      $bankAuditRows = $bankAuditRowsAll;
      $messages[] = 'No se logro cruce exacto por nombre para la copropiedad seleccionada; se muestra trazabilidad banco del periodo para facilitar validacion.';
    }

    if ($selectedCoproNombre !== '' && $targetNitsByName === []) {
      $targetNameNorm = $this->normalizeText($selectedCoproNombre);
      foreach ($bankAuditRowsAll as $bankRowCandidate) {
        $candidateNameNorm = $this->normalizeText((string)($bankRowCandidate['copropiedad_nombre'] ?? ''));
        if (
          $candidateNameNorm === ''
          || !(
            $candidateNameNorm === $targetNameNorm
            || str_contains($candidateNameNorm, $targetNameNorm)
            || str_contains($targetNameNorm, $candidateNameNorm)
            || $this->fuzzyNameMatch($targetNameNorm, $candidateNameNorm)
          )
        ) {
          continue;
        }
        $candidateNit = preg_replace('/\D+/', '', (string)($bankRowCandidate['nit'] ?? '')) ?? '';
        if ($candidateNit !== '') {
          $targetNitsByName[$candidateNit] = true;
        }
      }
    }

    $bankAuditCards = $this->buildBankAuditCards($bankAuditRows);
    $bankMonthlyOverviewRows = $this->buildBankMonthlyOverviewRows($repository, $selectedAreaId, $selectedYear);
    $bankGerencialTrace = $this->buildBankGerencialTraceabilityRows($repository, $selectedAreaId, $selectedYear);
    $bankGerencialRowsAll = (array)($bankGerencialTrace['rows'] ?? []);
    $bankGerencialRows = $bankGerencialRowsAll;
    foreach ($bankGerencialRows as &$gerRowRef) {
      $rowNit = preg_replace('/\D+/', '', (string)($gerRowRef['nit'] ?? '')) ?? '';
      $rowName = trim((string)($gerRowRef['copropiedad_nombre'] ?? ''));
      $isGenericName = $rowName === ''
        || str_starts_with(strtoupper($rowName), 'REF ')
        || str_starts_with(strtoupper($rowName), 'NIT ')
        || str_starts_with(strtoupper($rowName), 'PAGO BANCO FILA')
        || str_starts_with(strtoupper($rowName), 'SIN IDENTIFICAR');
      if ($rowNit !== '' && isset($masterNameByNit[$rowNit]) && $isGenericName) {
        $gerRowRef['copropiedad_nombre'] = (string)$masterNameByNit[$rowNit];
      }
    }
    unset($gerRowRef);
    if ($selectedCoproNombre !== '' || $searchQuery !== '') {
      $bankGerencialRows = $this->filterBankAuditRows($bankGerencialRows, $selectedCoproNombre, $searchQuery, $searchField);
      if ($bankGerencialRows === [] && $searchByName && ($selectedCoproNombre !== '' || $searchQuery !== '')) {
        $targetNits = [];
        $targetName = $this->normalizeText($selectedCoproNombre !== '' ? $selectedCoproNombre : $searchQuery);
        foreach ($administracionesMasterRows as $mRow) {
          $mName = $this->normalizeText((string)($mRow['nom_admin'] ?? ''));
          if ($mName === '') {
            continue;
          }
          $nameMatch = $selectedCoproNombre !== ''
            ? ($mName === $targetName)
            : str_contains($mName, $targetName);
          if (!$nameMatch) {
            continue;
          }
          $mNit = preg_replace('/\D+/', '', (string)($mRow['nit_admin'] ?? $mRow['nitaa_admon'] ?? '')) ?? '';
          if ($mNit !== '') {
            $targetNits[$mNit] = true;
          }
        }
        if ($targetNits !== []) {
          $bankGerencialRows = array_values(array_filter($bankGerencialRowsAll, static function (array $row) use ($targetNits): bool {
            $nit = preg_replace('/\D+/', '', (string)($row['nit'] ?? '')) ?? '';
            return $nit !== '' && isset($targetNits[$nit]);
          }));
        }
      }
    }
    if ($bankGerencialRows === [] && $bankGerencialRowsAll !== [] && ($selectedCoproNombre !== '' || $searchQuery !== '')) {
      $bankGerencialRows = $bankGerencialRowsAll;
    }
    $bankGerencialCards = [
      'copropiedades' => count($bankGerencialRows),
      'total_anual' => round(array_sum(array_map(static fn(array $r): float => (float)($r['total_anual'] ?? 0.0), $bankGerencialRows)), 2),
      'total_causado_anual' => round(array_sum(array_map(static fn(array $r): float => (float)($r['causado_anual'] ?? 0.0), $bankGerencialRows)), 2),
      'total_pagado_exitoso_anual' => round(array_sum(array_map(static fn(array $r): float => (float)($r['pagado_exitoso_anual'] ?? 0.0), $bankGerencialRows)), 2),
      'total_saldo_anual' => round(array_sum(array_map(static fn(array $r): float => (float)($r['saldo_anual'] ?? 0.0), $bankGerencialRows)), 2),
      'tx_total' => array_sum(array_map(static fn(array $r): int => (int)($r['tx_total'] ?? 0), $bankGerencialRows)),
      'tx_exitosas' => array_sum(array_map(static fn(array $r): int => (int)($r['tx_exitosas'] ?? 0), $bankGerencialRows)),
    ];
    if (($principalSummaryRows ?? []) === [] && $bankGerencialRows !== []) {
      $principalSummaryRows = array_map(static fn(array $r): array => [
        'copro_key' => (string)($r['copro_key'] ?? ''),
        'copropiedad_nombre' => (string)($r['copropiedad_nombre'] ?? ''),
        'nit' => (string)($r['nit'] ?? ''),
        'total_giro' => (float)($r['total_anual'] ?? 0.0),
        'inmuebles_count' => (int)($r['tx_total'] ?? 0),
      ], $bankGerencialRows);
    }
    $tercerosCatalogoRows = $repository->tercerosCatalogo($selectedAreaId, 5000);
    $tercerosCatalogoMap = [];
    foreach ($tercerosCatalogoRows as $catalogRow) {
      $catalogKey = trim((string)($catalogRow['tercero_key'] ?? ''));
      if ($catalogKey !== '') {
        $tercerosCatalogoMap[$catalogKey] = $catalogRow;
      }
    }
    $bankUnclassifiedRows = [];
    foreach ($bankDetailRows as $bankRow) {
      $raw = json_decode((string)($bankRow['raw_json'] ?? ''), true);
      $raw = is_array($raw) ? $raw : [];
      $terceroKey = trim((string)($bankRow['tercero_key'] ?? ($raw['tercero_key'] ?? '')));
      if ($terceroKey === '') {
        $terceroKey = $this->buildTerceroKey(
          (string)($bankRow['nit'] ?? ''),
          (string)($bankRow['cuenta'] ?? ''),
          (string)($raw['referencia'] ?? ''),
          (string)($bankRow['copropiedad_nombre'] ?? '')
        );
      }
      if ($terceroKey === '' || isset($tercerosCatalogoMap[$terceroKey])) {
        continue;
      }
      $bankUnclassifiedRows[] = [
        'tercero_key' => $terceroKey,
        'copropiedad_nombre' => trim((string)($bankRow['copropiedad_nombre'] ?? '')),
        'nit' => trim((string)($bankRow['nit'] ?? '')),
        'cuenta' => trim((string)($bankRow['cuenta'] ?? '')),
        'valor' => (float)($bankRow['valor'] ?? 0.0),
        'referencia' => trim((string)($raw['referencia'] ?? '')),
      ];
    }
    $bankUnclassifiedByMonth = [];
    foreach (range(1, 12) as $m) {
      $monthRows = $repository->detailRowsBySource($selectedAreaId, $selectedYear, $m, 'banco_caja_social');
      $pendingKeys = [];
      foreach ($monthRows as $monthRow) {
        $raw = json_decode((string)($monthRow['raw_json'] ?? ''), true);
        $raw = is_array($raw) ? $raw : [];
        $tKey = trim((string)($monthRow['tercero_key'] ?? ($raw['tercero_key'] ?? '')));
        if ($tKey === '') {
          $tKey = $this->buildTerceroKey(
            (string)($monthRow['nit'] ?? ''),
            (string)($monthRow['cuenta'] ?? ''),
            (string)($raw['referencia'] ?? ''),
            (string)($monthRow['copropiedad_nombre'] ?? '')
          );
        }
        if ($tKey !== '' && !isset($tercerosCatalogoMap[$tKey])) {
          $pendingKeys[$tKey] = true;
        }
      }
      $bankUnclassifiedByMonth[] = [
        'mes' => $m,
        'pendientes' => count($pendingKeys),
      ];
    }
    $principalDataSource = 'simi';
    $principalSummaryRows = $summaryRows;
    $jelpitPreviewRows = $this->buildJelpitRows($summaryRows, $detailRows);
    $notificationPreviewRows = $this->buildNotificationRows($summaryRows, $detailRows, $selectedYear, $monthForAnticipos);
    $analysisRows = $this->buildCopropiedadAnalysisRows($summaryRows, $detailRows);
    $rawFieldNames = $this->collectRawFieldNames($detailRows);
    $topRowsSource = $summaryRowsAll;
    $topDifferences = $this->topDifferencesByAmount($topRowsSource, max(12, count($topRowsSource)));

    $hasSimiData = (float)($summaryCards['total_transfer'] ?? 0.0) > 0.009;
    $hasBankData = (float)($bankAuditCardsAll['total_girado_banco'] ?? 0.0) > 0.009;
    if (!$hasSimiData && $hasBankData) {
      $principalDataSource = 'banco';
      $txMes = 0;
      foreach ($bankAuditRows as $bankRow) {
        $txMes += max(0, (int)($bankRow['tx_total'] ?? 0));
      }
      $summaryCards['total_transfer'] = round((float)($bankAuditCards['total_girado_banco'] ?? 0.0), 2);
      $summaryCards['total_copropiedades'] = (int)($bankAuditCards['copropiedades'] ?? 0);
      $summaryCards['total_inmuebles'] = $txMes;
      $summaryCards['promedio_copropiedad'] = ((int)$summaryCards['total_copropiedades'] > 0)
        ? round(((float)$summaryCards['total_transfer']) / (int)$summaryCards['total_copropiedades'], 2)
        : 0.0;

      if (!$principalIsCoproTrace) {
        $monthlyControlRows = [];
        foreach ($bankMonthlyOverviewRows as $bankMonthRow) {
          $monthlyControlRows[] = [
            'mes' => max(1, min(12, (int)($bankMonthRow['mes'] ?? 0))),
            'total_transfer' => round((float)($bankMonthRow['girado_banco'] ?? 0.0), 2),
            'total_copropiedades' => max(0, (int)($bankMonthRow['copropiedades'] ?? 0)),
            'total_inmuebles' => max(0, (int)($bankMonthRow['tx_total'] ?? 0)),
          ];
        }
      }

      $topDifferences = [];
      foreach ($bankAuditRowsAll as $bankRow) {
        $topDifferences[] = [
          'copro_key' => (string)($bankRow['copro_key'] ?? ''),
          'copropiedad_nombre' => (string)($bankRow['copropiedad_nombre'] ?? ''),
          'nit' => (string)($bankRow['nit'] ?? ''),
          'total_giro' => round((float)($bankRow['girado_banco'] ?? 0.0), 2),
          'inmuebles_count' => max(0, (int)($bankRow['tx_total'] ?? 0)),
        ];
      }
      usort($topDifferences, static fn(array $a, array $b): int => ((float)($b['total_giro'] ?? 0.0)) <=> ((float)($a['total_giro'] ?? 0.0)));
      $topDifferences = array_values(array_filter($topDifferences, static fn(array $row): bool => (float)($row['total_giro'] ?? 0.0) > 0.0));

      $principalSummaryRows = [];
      foreach ($bankAuditRows as $bankRow) {
        $principalSummaryRows[] = [
          'copro_key' => (string)($bankRow['copro_key'] ?? ''),
          'copropiedad_nombre' => (string)($bankRow['copropiedad_nombre'] ?? ''),
          'nit' => (string)($bankRow['nit'] ?? ''),
          'total_giro' => round((float)($bankRow['girado_banco'] ?? 0.0), 2),
          'inmuebles_count' => max(0, (int)($bankRow['tx_total'] ?? 0)),
        ];
      }
      usort($principalSummaryRows, static fn(array $a, array $b): int => strcmp((string)($a['copropiedad_nombre'] ?? ''), (string)($b['copropiedad_nombre'] ?? '')));
    }
    if ($selectedCoproNombre !== '') {
      $summaryCards['total_copropiedades'] = 1;
    }
    $topDifferences = array_values(array_filter($topDifferences, fn(array $row): bool => !$this->isGenericBankLabel((string)($row['copropiedad_nombre'] ?? ''))));
    if ($topDifferences === []) {
      $topDifferences = $this->topDifferencesByAmount($topRowsSource, max(12, count($topRowsSource)));
    }
    $principalSummaryRows = array_values(array_filter((array)$principalSummaryRows, fn(array $row): bool => !$this->isGenericBankLabel((string)($row['copropiedad_nombre'] ?? ''))));
    if ($principalSummaryRows === [] && $selectedCoproNombre !== '') {
      $targetNits = array_keys($targetNitsByName);
      $nitForSelected = $targetNits !== [] ? (string)$targetNits[0] : '';
      $principalSummaryRows[] = [
        'copro_key' => $this->buildCoproKey($nitForSelected, $selectedCoproNombre),
        'copropiedad_nombre' => $selectedCoproNombre,
        'nit' => $nitForSelected,
        'total_giro' => 0.0,
        'inmuebles_count' => 0,
      ];
    }
    $principalStats = $this->buildPrincipalStats($principalSummaryRows);
    $scopeCoproKeys = [];
    foreach ($summaryRows as $summaryRowScope) {
      $scopeKey = trim((string)($summaryRowScope['copro_key'] ?? ''));
      if ($scopeKey !== '') {
        $scopeCoproKeys[$scopeKey] = true;
      }
    }
    $scopeCoproKeys = array_keys($scopeCoproKeys);
    $allCoproKeysCurrent = [];
    foreach ($summaryRowsAll as $summaryRowAll) {
      $allKey = trim((string)($summaryRowAll['copro_key'] ?? ''));
      if ($allKey !== '') {
        $allCoproKeysCurrent[$allKey] = true;
      }
    }
    $allCoproKeysCurrent = array_keys($allCoproKeysCurrent);
    if (!$principalIsCoproTrace && $scopeCoproKeys !== [] && count($scopeCoproKeys) < count($allCoproKeysCurrent)) {
      $scopeSet = array_fill_keys($scopeCoproKeys, true);
      $filteredMonthTotals = [];
      foreach (range(1, 12) as $monthNumber) {
        $filteredMonthTotals[$monthNumber] = [
          'mes' => $monthNumber,
          'total_transfer' => 0.0,
          'total_copropiedades' => 0,
          'total_inmuebles' => 0,
        ];
        $rowsMonth = $repository->summaryRows($selectedAreaId, $selectedYear, $monthNumber);
        foreach ($rowsMonth as $rowMonth) {
          $rowKey = trim((string)($rowMonth['copro_key'] ?? ''));
          if ($rowKey === '' || !isset($scopeSet[$rowKey])) {
            continue;
          }
          $filteredMonthTotals[$monthNumber]['total_transfer'] += (float)($rowMonth['total_giro'] ?? 0.0);
          $filteredMonthTotals[$monthNumber]['total_copropiedades']++;
          $filteredMonthTotals[$monthNumber]['total_inmuebles'] += max(0, (int)($rowMonth['inmuebles_count'] ?? 0));
        }
        $filteredMonthTotals[$monthNumber]['total_transfer'] = round((float)$filteredMonthTotals[$monthNumber]['total_transfer'], 2);
      }
      $monthlyControlRows = array_values($filteredMonthTotals);
    }
    $histCoproKey = trim((string)$this->request->input('hist_copro_key', ''));
    if ($histCoproKey === '' && $selectedCoproNombre !== '' && $principalSummaryRows !== []) {
      $targetNameNorm = $this->normalizeText($selectedCoproNombre);
      foreach ($principalSummaryRows as $rowCandidate) {
        $rowNameNorm = $this->normalizeText((string)($rowCandidate['copropiedad_nombre'] ?? ''));
        if (
          $rowNameNorm === $targetNameNorm
          || str_contains($rowNameNorm, $targetNameNorm)
          || str_contains($targetNameNorm, $rowNameNorm)
          || $this->fuzzyNameMatch($targetNameNorm, $rowNameNorm)
        ) {
          $histCoproKey = trim((string)($rowCandidate['copro_key'] ?? ''));
          if ($histCoproKey !== '') {
            break;
          }
        }
      }
    }
    if ($histCoproKey === '' && $selectedCoproNombre !== '') {
      $targetNits = array_keys($targetNitsByName);
      if ($targetNits !== []) {
        $histCoproKey = $this->buildCoproKey((string)$targetNits[0], $selectedCoproNombre);
      } else {
        $histCoproKey = $this->buildCoproKey('', $selectedCoproNombre);
      }
    }
    if ($histCoproKey === '' && $principalSummaryRows !== []) {
      $histCoproKey = (string)($principalSummaryRows[0]['copro_key'] ?? '');
    }
    if ($histCoproKey === '' && $summaryRowsAll !== []) {
      $histCoproKey = (string)($summaryRowsAll[0]['copro_key'] ?? '');
    }
    if ($selectedCoproNombre !== '' && $histCoproKey !== '') {
      $hasHistOption = false;
      foreach ($principalSummaryRows as $row) {
        if ((string)($row['copro_key'] ?? '') === $histCoproKey) {
          $hasHistOption = true;
          break;
        }
      }
      if (!$hasHistOption) {
        $targetNits = array_keys($targetNitsByName);
        $principalSummaryRows[] = [
          'copro_key' => $histCoproKey,
          'copropiedad_nombre' => $selectedCoproNombre,
          'nit' => $targetNits !== [] ? (string)$targetNits[0] : '',
          'total_giro' => 0.0,
          'inmuebles_count' => 0,
        ];
      }
    }
    if ($hasBankData) {
      $copropiedadHistoryRows = $this->buildBankCopropiedadHistoryRows($repository, $selectedAreaId, $histCoproKey, $selectedYear, 3);
    } else {
      $copropiedadHistoryRows = $repository->copropiedadHistory($selectedAreaId, $histCoproKey, 60);
    }
    $coproYearTraceRows = $this->buildCoproYearTraceabilityRows(
      $repository,
      $selectedAreaId,
      $selectedYear,
      $selectedCoproNombre !== '' ? $selectedCoproNombre : $searchQuery,
      $administracionesMasterRows,
      4
    );
    $coproAccountState = [
      'anio' => $selectedYear,
      'causado' => 0.0,
      'pagado_exitoso' => 0.0,
      'saldo' => 0.0,
      'pct_conciliacion' => 0.0,
      'has_data' => false,
    ];
    if ($selectedCoproNombre !== '' || $searchQuery !== '') {
      if ($coproMonthlyTraceRows !== []) {
        $causadoAnual = 0.0;
        $pagadoExitosoAnual = 0.0;
        foreach ($coproMonthlyTraceRows as $row) {
          $causadoAnual += (float)($row['causado'] ?? 0.0);
          $pagadoExitosoAnual += (float)($row['pagado_exitoso'] ?? 0.0);
        }
        $causadoAnual = round($causadoAnual, 2);
        $pagadoExitosoAnual = round($pagadoExitosoAnual, 2);
        $saldoAnual = round($causadoAnual - $pagadoExitosoAnual, 2);
        $pctConciliacion = $causadoAnual > 0.0 ? round(($pagadoExitosoAnual / $causadoAnual) * 100.0, 2) : 0.0;
        $coproAccountState = [
          'anio' => $selectedYear,
          'causado' => $causadoAnual,
          'pagado_exitoso' => $pagadoExitosoAnual,
          'saldo' => $saldoAnual,
          'pct_conciliacion' => $pctConciliacion,
          'has_data' => true,
        ];
      } else {
        foreach ($coproYearTraceRows as $yRow) {
          if ((int)($yRow['anio'] ?? 0) !== $selectedYear) {
            continue;
          }
          $causadoAnual = round((float)($yRow['causado'] ?? 0.0), 2);
          $pagadoExitosoAnual = round((float)($yRow['pagado_exitoso'] ?? 0.0), 2);
          $saldoAnual = round((float)($yRow['saldo'] ?? ($causadoAnual - $pagadoExitosoAnual)), 2);
          $pctConciliacion = $causadoAnual > 0.0 ? round(($pagadoExitosoAnual / $causadoAnual) * 100.0, 2) : 0.0;
          $coproAccountState = [
            'anio' => $selectedYear,
            'causado' => $causadoAnual,
            'pagado_exitoso' => $pagadoExitosoAnual,
            'saldo' => $saldoAnual,
            'pct_conciliacion' => $pctConciliacion,
            'has_data' => true,
          ];
          break;
        }
      }
    }
    $anticipoResult = $this->buildAnticiposDashboard(
      $repository,
      $selectedAreaId,
      $selectedYear,
      $monthForAnticipos,
      $anticipoLookbackMonths,
      $administracionesMasterRows,
      $summaryRows,
      $scopeCoproKeys,
      $anticiposDecisionMap,
      $approvedInCourseMap,
      $anticiposInsumosMap,
      $anticipoBasePct,
      $anticipoGrowthBonusPct,
      $anticipoPropertyBonusPct,
      $anticipoRiskWeightPct,
      $anticipoGrowthTier1Pct,
      $anticipoGrowthTier2Pct,
      $anticipoGrowthTier3Pct,
      $anticipoGrowthTier4Pct
    );
    $anticiposRows = (array)($anticipoResult['rows'] ?? []);
    $anticiposCards = (array)($anticipoResult['cards'] ?? []);
    $selectedCoproPromedio = 0.0;
    foreach ($copropiedadHistoryRows as $historyRow) {
      $hYear = (int)($historyRow['anio'] ?? 0);
      $hMonth = (int)($historyRow['mes'] ?? 0);
      if ($hYear === $selectedYear && ($selectedMonth === 0 || $hMonth === $selectedMonth)) {
        $selectedCoproPromedio = round((float)($historyRow['promedio_inmueble'] ?? 0.0), 2);
        break;
      }
    }
    if ($selectedCoproPromedio <= 0.0 && $copropiedadHistoryRows !== []) {
      $selectedCoproPromedio = round((float)($copropiedadHistoryRows[0]['promedio_inmueble'] ?? 0.0), 2);
    }
    $selectedCoproTotal = 0.0;
    $selectedCoproInmuebles = 0;
    foreach ($copropiedadHistoryRows as $historyRow) {
      $hYear = (int)($historyRow['anio'] ?? 0);
      $hMonth = (int)($historyRow['mes'] ?? 0);
      if ($hYear === $selectedYear && ($selectedMonth === 0 || $hMonth === $selectedMonth)) {
        $selectedCoproTotal = round((float)($historyRow['total_giro'] ?? 0.0), 2);
        $selectedCoproInmuebles = max(0, (int)($historyRow['inmuebles_count'] ?? 0));
        break;
      }
    }
    if ($selectedCoproTotal <= 0.0 && $copropiedadHistoryRows !== []) {
      $selectedCoproTotal = round((float)($copropiedadHistoryRows[0]['total_giro'] ?? 0.0), 2);
      $selectedCoproInmuebles = max(0, (int)($copropiedadHistoryRows[0]['inmuebles_count'] ?? 0));
    }
    $rowPromedioIngresado = round((float)($anticiposRows[0]['promedio_ingresado'] ?? 0.0), 2);
    $rowAdminNombre = trim((string)($anticiposRows[0]['admin_nombre'] ?? ''));
    $rowTotalMes = 0.0;
    $rowInmuebles = 0;
    if ($anticiposRows !== []) {
      $monthlyRow = (array)($anticiposRows[0]['monthly'] ?? []);
      $rowTotalMes = round((float)($monthlyRow[0] ?? 0.0), 2);
      $rowInmuebles = max(0, (int)($anticiposRows[0]['inmuebles_count'] ?? 0));
    }
    $anticiposCards['selected_copro_promedio'] = $selectedCoproPromedio;
    $anticiposCards['scope_copropiedades'] = count($summaryRows);
    $anticiposCards['selected_copro_total'] = $selectedCoproTotal;
    $anticiposCards['selected_copro_inmuebles'] = $selectedCoproInmuebles;
    $anticiposCards['row_promedio_ingresado'] = $rowPromedioIngresado;
    $anticiposCards['row_admin_nombre'] = $rowAdminNombre;
    $anticiposCards['row_total_mes'] = $rowTotalMes;
    $anticiposCards['row_inmuebles'] = $rowInmuebles;
    $anticiposChartLabels = (array)($anticipoResult['chart_labels'] ?? []);
    $anticiposChartValues = (array)($anticipoResult['chart_values'] ?? []);
    $anticiposRiskValues = (array)($anticipoResult['risk_values'] ?? []);
    $printComercial = trim((string)$this->request->input('print_comercial', '0')) === '1';
    $printAdminKey = trim((string)$this->request->input('print_admin_key', ''));
    $printRow = [];
    if ($printAdminKey !== '') {
      foreach ($anticiposRows as $row) {
        if (trim((string)($row['admin_key'] ?? '')) === $printAdminKey) {
          $printRow = $row;
          break;
        }
      }
    }

    $monthlyLabels = [];
    $monthlyTotals = [];
    $monthlyCoproCounts = [];
    $monthlyPaid = [];
    foreach ($monthlyControlRows as $row) {
      $monthNumber = (int)($row['mes'] ?? 0);
      $monthlyLabels[] = (string)(self::MONTH_NAMES[$monthNumber] ?? ('Mes ' . $monthNumber));
      if ($principalIsCoproTrace) {
        $monthlyTotals[] = round((float)($row['causado'] ?? 0.0), 2);
        $monthlyCoproCounts[] = 0;
        $monthlyPaid[] = round((float)($row['pagado_exitoso'] ?? 0.0), 2);
      } else {
        $monthlyTotals[] = round((float)($row['total_transfer'] ?? 0.0), 2);
        $monthlyCoproCounts[] = (int)($row['total_copropiedades'] ?? 0);
        $monthlyPaid[] = 0.0;
      }
    }

    $topChartLabels = [];
    $topChartValues = [];
    foreach ($topDifferences as $row) {
      $topChartLabels[] = (string)($row['copropiedad_nombre'] ?? '');
      $topChartValues[] = round((float)($row['total_giro'] ?? 0.0), 2);
    }

    $historyChartLabels = [];
    $historyChartValues = [];
    $historyRowsAsc = $copropiedadHistoryRows;
    usort($historyRowsAsc, static function (array $a, array $b): int {
      $aYear = (int)($a['anio'] ?? 0);
      $bYear = (int)($b['anio'] ?? 0);
      if ($aYear === $bYear) {
        return (int)($a['mes'] ?? 0) <=> (int)($b['mes'] ?? 0);
      }
      return $aYear <=> $bYear;
    });
    foreach ($historyRowsAsc as $row) {
      $m = (int)($row['mes'] ?? 0);
      $y = (int)($row['anio'] ?? 0);
      $historyChartLabels[] = (string)(self::MONTH_NAMES[$m] ?? ('Mes ' . $m)) . ' ' . $y;
      $historyChartValues[] = round((float)($row['total_giro'] ?? 0.0), 2);
    }

    $monthlyLabelsJson = json_encode($monthlyLabels, JSON_UNESCAPED_UNICODE);
    $monthlyTotalsJson = json_encode($monthlyTotals, JSON_UNESCAPED_UNICODE);
    $monthlyCoproCountsJson = json_encode($monthlyCoproCounts, JSON_UNESCAPED_UNICODE);
    $monthlyPaidJson = json_encode($monthlyPaid, JSON_UNESCAPED_UNICODE);
    $topChartLabelsJson = json_encode($topChartLabels, JSON_UNESCAPED_UNICODE);
    $topChartValuesJson = json_encode($topChartValues, JSON_UNESCAPED_UNICODE);
    $historyChartLabelsJson = json_encode($historyChartLabels, JSON_UNESCAPED_UNICODE);
    $historyChartValuesJson = json_encode($historyChartValues, JSON_UNESCAPED_UNICODE);
    $historyAnnualCompare = $this->buildAnnualCompareSeries($copropiedadHistoryRows, $selectedYear, 3);
    $historyAnnualLabelsJson = json_encode((array)($historyAnnualCompare['labels'] ?? []), JSON_UNESCAPED_UNICODE);
    $historyAnnualDatasetsJson = json_encode((array)($historyAnnualCompare['datasets'] ?? []), JSON_UNESCAPED_UNICODE);
    $anticiposChartLabelsJson = json_encode($anticiposChartLabels, JSON_UNESCAPED_UNICODE);
    $anticiposChartValuesJson = json_encode($anticiposChartValues, JSON_UNESCAPED_UNICODE);
    $anticiposRiskValuesJson = json_encode($anticiposRiskValues, JSON_UNESCAPED_UNICODE);

    $yearOptions = RequestContextService::buildYearOptions($availableYears, $selectedYear, 6, 2, 2020, 3000);
    $monthOptions = [0 => 'Todo el año'] + self::MONTH_NAMES;
    $jelpitHeaders = self::JELPIT_HEADERS;
    $notificationHeaders = self::NOTIFICATION_HEADERS;

    $title = 'Gestion a la Copropiedad';
    if ($printComercial && $printRow !== []) {
      $title = 'Ficha Comercial - Fidelizacion Copropiedades';
      $viewPath = dirname(__DIR__) . '/Views/finanzas/modulos/copropiedad_pagos_ficha_print.php';
      require $viewPath;
      return;
    }
    $viewPath = dirname(__DIR__) . '/Views/finanzas/modulos/copropiedad_pagos.php';
    require $viewPath;
  }

  /**
   * @param array<int,array<string,mixed>> $masterRows
   * @return array<int,array<string,mixed>>
   */
  private function buildCoproYearTraceabilityRows(
    CopropiedadPagosRepository $repository,
    int $areaId,
    int $selectedYear,
    string $selectedName,
    array $masterRows,
    int $yearsBack = 4
  ): array {
    $nameNorm = $this->normalizeText($selectedName);
    if ($nameNorm === '') {
      return [];
    }
    $targetNits = [];
    foreach ($masterRows as $mRow) {
      $mName = $this->normalizeText((string)($mRow['nom_admin'] ?? ''));
      if ($mName === '') {
        continue;
      }
      if ($mName === $nameNorm || str_contains($mName, $nameNorm) || str_contains($nameNorm, $mName) || $this->fuzzyNameMatch($nameNorm, $mName)) {
        $mNit = preg_replace('/\D+/', '', (string)($mRow['nit_admin'] ?? $mRow['nitaa_admon'] ?? '')) ?? '';
        if ($mNit !== '') {
          $targetNits[$mNit] = true;
        }
      }
    }

    $rows = [];
    for ($i = max(1, $yearsBack) - 1; $i >= 0; $i--) {
      $year = $selectedYear - $i;
      $causado = 0.0;
      $girado = 0.0;
      $pagadoExitoso = 0.0;
      $txTotal = 0;
      $txOk = 0;
      foreach (range(1, 12) as $mes) {
        $sRows = $repository->summaryRows($areaId, $year, $mes);
        foreach ($sRows as $sRow) {
          $sName = $this->normalizeText((string)($sRow['copropiedad_nombre'] ?? ''));
          $sNit = preg_replace('/\D+/', '', (string)($sRow['nit'] ?? '')) ?? '';
        $nameMatch = $sName !== '' && ($sName === $nameNorm || str_contains($sName, $nameNorm) || str_contains($nameNorm, $sName));
        $nitMatch = $sNit !== '' && isset($targetNits[$sNit]);
        if ($targetNits !== []) {
          $nameMatch = false;
        }
        if (!$nameMatch && !$nitMatch) {
          continue;
        }
          $causado += (float)($sRow['total_giro'] ?? 0.0);
        }

        $bRows = $repository->detailRowsBySource($areaId, $year, $mes, 'banco_caja_social');
        foreach ($bRows as $bRow) {
          $bankIdentity = $this->resolveBankIdentity($bRow);
          $bName = $this->normalizeText((string)($bankIdentity['name'] ?? ''));
          $bNit = preg_replace('/\D+/', '', (string)($bankIdentity['nit'] ?? '')) ?? '';
          $nameMatch = $bName !== '' && ($bName === $nameNorm || str_contains($bName, $nameNorm) || str_contains($nameNorm, $bName));
          $nitMatch = $bNit !== '' && isset($targetNits[$bNit]);
          if ($targetNits !== []) {
            $nameMatch = false;
          }
          if (!$nameMatch && !$nitMatch) {
            continue;
          }
          $value = (float)($bRow['valor'] ?? 0.0);
          $girado += $value;
          $txTotal++;
          $raw = json_decode((string)($bRow['raw_json'] ?? ''), true);
          $raw = is_array($raw) ? $raw : [];
          $estado = trim((string)($raw['estado_transferencia'] ?? ''));
          $isSuccess = ((int)($raw['is_success'] ?? 0) === 1) || $this->isBankSuccessStatus($estado);
          if ($isSuccess) {
            $pagadoExitoso += $value;
            $txOk++;
          }
        }
      }
      $causado = round($causado, 2);
      $girado = round($girado, 2);
      $pagadoExitoso = round($pagadoExitoso, 2);
      $saldo = round($causado - $pagadoExitoso, 2);
      $estado = 'SIN MOVIMIENTO';
      if ($causado > 0.0 && abs($saldo) <= 0.009) {
        $estado = 'CONCILIADO';
      } elseif ($causado > 0.0 && $pagadoExitoso > 0.0 && $saldo > 0.009) {
        $estado = 'PARCIAL';
      } elseif ($causado > 0.0 && $pagadoExitoso > 0.0 && $saldo < -0.009) {
        $estado = 'SOBREGIRO';
      } elseif ($causado > 0.0 && $txTotal === 0) {
        $estado = 'PENDIENTE BANCO';
      } elseif ($causado <= 0.0 && $pagadoExitoso > 0.0) {
        $estado = 'BANCO SIN CAUSACION';
      }
      $rows[] = [
        'anio' => $year,
        'causado' => $causado,
        'girado' => $girado,
        'pagado_exitoso' => $pagadoExitoso,
        'saldo' => $saldo,
        'tx_total' => $txTotal,
        'tx_exitosas' => $txOk,
        'estado' => $estado,
      ];
    }
    return $rows;
  }

  /**
   * @return array{rows:array<int,array<string,mixed>>,total_rows:int,valid_rows:int,total_amount:float,notes:string}
   */
  private function parseAdmonesFile(string $tmpPath, string $extension): array
  {
    $safeExtension = strtolower(trim($extension));
    if ($safeExtension === 'csv') {
      $csvRows = $this->readCsvRows($tmpPath);
      return $this->parseAdmonesSheets(['SIMI_CSV' => $csvRows]);
    }

    $converted = [
      'path' => $tmpPath,
      'cleanup' => false,
      'extension' => $safeExtension,
    ];
    try {
      try {
        $converted = ExcelLegacyConversionService::toXlsxIfNeeded($tmpPath, $safeExtension);
        $sheets = XlsxReaderService::readSheets((string)$converted['path']);
        return $this->parseAdmonesSheets($sheets);
      } catch (Throwable $e) {
        if ($safeExtension === 'xls') {
          $legacyRows = $this->readLegacyXlsRowsWithoutConverter($tmpPath);
          if ($legacyRows !== []) {
            return $this->parseAdmonesSheets(['SIMI_XLS_LEGACY' => $legacyRows]);
          }
        }
        throw $e;
      }
    } finally {
      if (($converted['cleanup'] ?? false) === true) {
        $path = (string)($converted['path'] ?? '');
        if ($path !== '' && is_file($path)) {
          @unlink($path);
        }
      }
    }
  }

  /**
   * @return array{rows:array<int,array<string,mixed>>,rejected_rows:array<int,array<string,mixed>>,total_rows:int,valid_rows:int,total_amount:float,success_rows:int,success_amount:float,notes:string}
   */
  private function parseBankPaymentsFile(string $tmpPath, string $extension): array
  {
    $safeExtension = strtolower(trim($extension));
    if ($safeExtension === 'csv') {
      $csvRows = $this->readCsvRows($tmpPath);
      return $this->parseBankPaymentsSheets(['BANCO_CSV' => $csvRows]);
    }

    $converted = [
      'path' => $tmpPath,
      'cleanup' => false,
      'extension' => $safeExtension,
    ];
    try {
      try {
        $converted = ExcelLegacyConversionService::toXlsxIfNeeded($tmpPath, $safeExtension);
        $sheets = XlsxReaderService::readSheets((string)$converted['path']);
        return $this->parseBankPaymentsSheets($sheets);
      } catch (Throwable $e) {
        if ($safeExtension === 'xls') {
          $legacyRows = $this->readLegacyXlsRowsWithoutConverter($tmpPath);
          if ($legacyRows !== []) {
            $legacyParsed = $this->parseBankPaymentsSheets(['BANCO_XLS_LEGACY' => $legacyRows]);
            $legacyValidRows = (int)($legacyParsed['valid_rows'] ?? 0);
            $legacyNotes = trim((string)($legacyParsed['notes'] ?? ''));
            if ($legacyValidRows > 0) {
              return $legacyParsed;
            }
            throw new \RuntimeException(
              'No fue posible convertir el archivo XLS del banco en el servidor. '
              . 'Para este formato de Caja Social, sube el archivo en XLSX o CSV.'
              . ($legacyNotes !== '' ? (' Detalle: ' . $legacyNotes) : ''),
              0,
              $e
            );
          }
          throw new \RuntimeException(
            'No fue posible convertir el archivo XLS del banco en el servidor. '
            . 'Para este formato de Caja Social, sube el archivo en XLSX o CSV.',
            0,
            $e
          );
        }
        throw $e;
      }
    } finally {
      if (($converted['cleanup'] ?? false) === true) {
        $path = (string)($converted['path'] ?? '');
        if ($path !== '' && is_file($path)) {
          @unlink($path);
        }
      }
    }
  }

  /**
   * @param array<mixed> $sheets
   * @return array{rows:array<int,array<string,mixed>>,rejected_rows:array<int,array<string,mixed>>,total_rows:int,valid_rows:int,total_amount:float,success_rows:int,success_amount:float,notes:string}
   */
  private function parseBankPaymentsSheets(array $sheets): array
  {
    $targetSheetRows = [];
    $targetSheetName = '';
    $bestSheetScore = -1;
    foreach ($sheets as $sheetName => $rows) {
      if (!is_array($rows) || $rows === []) {
        continue;
      }
      $headerRowIndexCandidate = $this->detectBankHeaderRowIndex($rows);
      if ($headerRowIndexCandidate < 0 || !isset($rows[$headerRowIndexCandidate]) || !is_array($rows[$headerRowIndexCandidate])) {
        continue;
      }
      $headerCandidate = array_values((array)$rows[$headerRowIndexCandidate]);
      $mapCandidate = $this->mapBankColumns($headerCandidate);
      $score = count($mapCandidate) * 10;
      if (isset($mapCandidate['valor'])) {
        $score += 20;
      }
      if (isset($mapCandidate['estado'])) {
        $score += 10;
      }
      if (isset($mapCandidate['copropiedad']) || isset($mapCandidate['beneficiario'])) {
        $score += 8;
      }
      if (isset($mapCandidate['referencia']) || isset($mapCandidate['nit'])) {
        $score += 6;
      }
      $sheetNameNorm = $this->normalizeText((string)$sheetName);
      if (str_contains($sheetNameNorm, 'PAGO') || str_contains($sheetNameNorm, 'BANCO')) {
        $score += 4;
      }
      if ($score > $bestSheetScore) {
        $bestSheetScore = $score;
        $targetSheetRows = $rows;
        $targetSheetName = (string)$sheetName;
      }
    }

    if ($targetSheetRows === [] || $bestSheetScore < 12) {
      return [
        'rows' => [],
        'rejected_rows' => [],
        'total_rows' => 0,
        'valid_rows' => 0,
        'total_amount' => 0.0,
        'success_rows' => 0,
        'success_amount' => 0.0,
        'notes' => 'No se encontro una hoja con estructura de pagos de banco.',
      ];
    }

    $headerRowIndex = $this->detectBankHeaderRowIndex($targetSheetRows);
    if ($headerRowIndex < 0) {
      $headerRowIndex = 0;
    }
    $header = array_values((array)$targetSheetRows[$headerRowIndex]);
    $columnMap = $this->mapBankColumns($header);
    $inferredValor = false;
    if (!isset($columnMap['valor'])) {
      $inferIdx = $this->inferBankValueColumnIndex($targetSheetRows, $headerRowIndex);
      if ($inferIdx >= 0) {
        $columnMap['valor'] = $inferIdx;
        $inferredValor = true;
      } else {
        $detectedColumns = implode(', ', array_keys($columnMap));
        if ($detectedColumns === '') {
          $detectedColumns = 'ninguna';
        }
        return [
          'rows' => [],
          'rejected_rows' => [],
          'total_rows' => count($targetSheetRows),
          'valid_rows' => 0,
          'total_amount' => 0.0,
          'success_rows' => 0,
          'success_amount' => 0.0,
          'notes' => 'No se detecto columna de valor en el archivo de banco. Hoja: ' . $targetSheetName . '. Columnas detectadas: ' . $detectedColumns . '.',
        ];
      }
    }

    $rowsOut = [];
    $rejectedRows = [];
    $totalAmount = 0.0;
    $successAmount = 0.0;
    $successRows = 0;
    $validRows = 0;
    $valueFingerprint = [];
    $totalRows = max(0, count($targetSheetRows) - ($headerRowIndex + 1));
    $headerValues = array_map(static fn($value): string => trim((string)$value), $header);

    for ($i = $headerRowIndex + 1; $i < count($targetSheetRows); $i++) {
      $row = array_values((array)$targetSheetRows[$i]);
      $copropiedad = $this->columnValue($row, $columnMap, 'copropiedad');
      $beneficiario = $this->columnValue($row, $columnMap, 'beneficiario');
      if ($copropiedad === '') {
        $copropiedad = $beneficiario;
      }
      $nit = preg_replace('/\D+/', '', $this->columnValue($row, $columnMap, 'nit')) ?? '';
      $valor = $this->parseNumeric($this->columnValue($row, $columnMap, 'valor'));
      $estado = $this->columnValue($row, $columnMap, 'estado');
      $fechaPago = $this->normalizeDateValue($this->columnValue($row, $columnMap, 'fecha_pago'));
      $referencia = $this->columnValue($row, $columnMap, 'referencia');
      $inmuebleRefRaw = $this->columnValue($row, $columnMap, 'inmueble');
      $inmuebleRef = $inmuebleRefRaw !== '' ? $inmuebleRefRaw : $referencia;
      $cuenta = $this->columnValue($row, $columnMap, 'cuenta');
      $banco = $this->columnValue($row, $columnMap, 'banco');
      $tipoCuenta = $this->columnValue($row, $columnMap, 'tipo_cuenta');

      $identity = trim(implode(' ', array_filter([
        $copropiedad,
        $beneficiario,
        $referencia,
        $inmuebleRef,
        $cuenta,
        $nit,
      ], static fn($v): bool => trim((string)$v) !== '')));

      if ($identity === '' && abs($valor) <= 0.000001) {
        continue;
      }
      if ($identity === '') {
        $rejectedRows[] = [
          'fila_num' => $i + 1,
          'motivo' => 'SIN_IDENTIFICADOR',
          'inmueble_ref' => '',
          'copropiedad_nombre' => '',
          'nit' => $nit,
          'valor' => $valor,
          'row_data' => $this->buildRawAllFields($headerValues, $row),
        ];
        continue;
      }
      if (abs($valor) <= 0.000001) {
        $rejectedRows[] = [
          'fila_num' => $i + 1,
          'motivo' => 'VALOR_INVALIDO',
          'inmueble_ref' => $inmuebleRef,
          'copropiedad_nombre' => $copropiedad !== '' ? $copropiedad : $beneficiario,
          'nit' => $nit,
          'valor' => $valor,
          'row_data' => $this->buildRawAllFields($headerValues, $row),
        ];
        continue;
      }
      if ($inmuebleRef === '') {
        $inmuebleRef = 'ROW_' . ($i + 1);
      }
      if ($copropiedad === '') {
        if ($beneficiario !== '') {
          $copropiedad = $beneficiario;
        } elseif ($referencia !== '') {
          $copropiedad = 'REF ' . $referencia;
        } elseif ($cuenta !== '') {
          $copropiedad = 'CUENTA ' . $cuenta;
        } elseif ($nit !== '') {
          $copropiedad = 'NIT ' . $nit;
        } else {
          $copropiedad = 'PAGO BANCO FILA ' . ($i + 1);
        }
      }

      $inmuebleKey = $this->normalizeJoinKey($inmuebleRef);
      if ($inmuebleKey === '') {
        $inmuebleKey = $this->normalizeJoinKey($copropiedad . '|' . $nit . '|' . ($i + 1));
      }

      $isSuccess = $this->isBankSuccessStatus($estado);
      $terceroKey = $this->buildTerceroKey($nit, $cuenta, $referencia, $copropiedad !== '' ? $copropiedad : $beneficiario);
      if ($isSuccess) {
        $successRows++;
        $successAmount += $valor;
      }
      $rowsOut[] = [
        'inmueble_ref' => $inmuebleRef,
        'inmueble_key' => $inmuebleKey,
        'copropiedad_nombre' => $copropiedad,
        'tercero_nombre' => $beneficiario !== '' ? $beneficiario : $copropiedad,
        'valor' => $valor,
        'nit' => $nit,
        'cuenta' => $cuenta,
        'tipo_cuenta' => $tipoCuenta,
        'banco' => $banco,
        'tercero_key' => $terceroKey,
        'raw' => [
          'raw_all' => $this->buildRawAllFields($headerValues, $row),
          'estado_transferencia' => $estado,
          'fecha_pago' => $fechaPago,
          'referencia' => $referencia,
          'tercero_key' => $terceroKey,
          'is_success' => $isSuccess ? 1 : 0,
          'sheet' => $targetSheetName,
        ],
      ];
      $validRows++;
      $totalAmount += $valor;
      $valueFingerprint[(string)round($valor, 2)] = true;
    }

    // Proteccion: cuando toma "total del lote" como valor por cada fila.
    if ($validRows >= 5 && count($valueFingerprint) === 1) {
      return [
        'rows' => [],
        'rejected_rows' => $rejectedRows,
        'total_rows' => $totalRows,
        'valid_rows' => 0,
        'total_amount' => 0.0,
        'success_rows' => 0,
        'success_amount' => 0.0,
        'notes' => 'Se detecto valor identico en todas las filas (posible columna TOTAL del lote). Revisa/selecciona el valor por transaccion.',
      ];
    }

    return [
      'rows' => $rowsOut,
      'rejected_rows' => $rejectedRows,
      'total_rows' => $totalRows,
      'valid_rows' => $validRows,
      'total_amount' => round($totalAmount, 2),
      'success_rows' => $successRows,
      'success_amount' => round($successAmount, 2),
      'notes' => 'Hoja banco procesada: ' . $targetSheetName . ($inferredValor ? ' (columna valor inferida automaticamente).' : '.'),
    ];
  }

  /**
   * @param array<int,mixed> $header
   * @return array<string,int>
   */
  private function mapBankColumns(array $header): array
  {
    $map = [];
    foreach ($header as $index => $value) {
      $normalized = $this->normalizeText((string)$value);
      $compact = str_replace(' ', '', $normalized);
      if ($compact === '') {
        continue;
      }
      if (
        in_array($compact, ['COPROPIEDAD', 'ADMINISTRACION', 'NOMBRECOPROPIEDAD', 'PROYECTO'], true)
        || str_contains($compact, 'COPROPIEDAD')
        || str_contains($compact, 'ADMINISTRACION')
      ) {
        $map['copropiedad'] = $index;
      } elseif (
        in_array($compact, ['BENEFICIARIO', 'NOMBREBENEFICIARIO', 'GIRARAA', 'NOMBREYAPELLIDO', 'NOMBRETERCERO', 'NOMBREDELTERCERO', 'TERCERO'], true)
        || str_contains($compact, 'BENEFICIARIO')
        || str_contains($compact, 'TERCERO')
      ) {
        $map['beneficiario'] = $index;
      } elseif (
        in_array($compact, ['NIT', 'NUMERODOCUMENTO', 'DOCUMENTO', 'IDENTIFICACION'], true)
        || str_contains($compact, 'NIT')
        || str_contains($compact, 'DOCUMENTO')
        || str_contains($compact, 'IDENTIFICACION')
      ) {
        $map['nit'] = $index;
      } elseif (
        in_array($compact, ['VALOR', 'VALORPAGAR', 'VALORPAGADO', 'MONTO', 'IMPORTE', 'VRGIRO', 'VLR', 'VALORTRANSACCION', 'VALORTRANSFERENCIA'], true)
        || str_contains($compact, 'VALOR')
        || str_contains($compact, 'MONTO')
        || str_contains($compact, 'IMPORTE')
        || str_contains($compact, 'VR')
      ) {
        // Evita tomar columnas agregadas de total lote/total archivo.
        if (
          str_contains($compact, 'TOTAL')
          || str_contains($compact, 'LOTE')
          || str_contains($compact, 'ACUM')
          || str_contains($compact, 'RESUMEN')
        ) {
          // no usar como valor transaccional
        } else {
          $map['valor'] = $index;
        }
      } elseif (
        in_array($compact, ['ESTADO', 'RESULTADO', 'RESPUESTA', 'ESTATUSTRANSACCION', 'NOTA', 'OBSERVACION'], true)
        || str_contains($compact, 'ESTADO')
        || str_contains($compact, 'RESULTADO')
      ) {
        $map['estado'] = $index;
      } elseif (
        in_array($compact, ['FECHA', 'FECHAPAGO', 'FECHAAPLICACION', 'FECHATRANSACCION'], true)
        || str_contains($compact, 'FECHA')
      ) {
        $map['fecha_pago'] = $index;
      } elseif (in_array($compact, ['REFERENCIA', 'REFERENCIADEPAGO', 'COMPROBANTE', 'IDTRANSACCION', 'TRANSACCION', 'REF1', 'REF2'], true)) {
        $map['referencia'] = $index;
      } elseif (in_array($compact, ['INMUEBLE', 'UNIDAD', 'REFERENCIAINMUEBLE'], true)) {
        $map['inmueble'] = $index;
      } elseif ($compact === 'CUENTA') {
        $map['cuenta'] = $index;
      } elseif ($compact === 'BANCO') {
        $map['banco'] = $index;
      } elseif ($compact === 'TIPOCUENTA') {
        $map['tipo_cuenta'] = $index;
      }
    }
    return $map;
  }

  /**
   * @param array<int,mixed> $rows
   */
  private function inferBankValueColumnIndex(array $rows, int $headerRowIndex): int
  {
    $start = max(0, $headerRowIndex + 1);
    $end = min(count($rows) - 1, $start + 30);
    if ($end < $start) {
      return -1;
    }
    $scores = [];
    $samplesByCol = [];
    for ($r = $start; $r <= $end; $r++) {
      $row = array_values((array)($rows[$r] ?? []));
      foreach ($row as $c => $cell) {
        $raw = trim((string)$cell);
        if ($raw === '') {
          continue;
        }
        if (!isset($samplesByCol[$c])) {
          $samplesByCol[$c] = [];
        }
        $samplesByCol[$c][] = $raw;
        $value = $this->parseNumeric($raw);
        if (abs($value) <= 0.0) {
          continue;
        }
        if (!isset($scores[$c])) {
          $scores[$c] = 0;
        }
        // premiar montos útiles de transferencias
        if ($value >= 1000) {
          $scores[$c] += 3;
        } else {
          $scores[$c] += 1;
        }
        if (str_contains($raw, '$') || str_contains($raw, ',') || str_contains($raw, '.')) {
          $scores[$c] += 2;
        }
      }
    }
    foreach ($samplesByCol as $c => $samples) {
      $onlyLongIntegers = true;
      foreach ($samples as $sample) {
        $s = preg_replace('/\s+/', '', (string)$sample) ?? (string)$sample;
        $s = preg_replace('/[^0-9\-]/', '', $s) ?? $s;
        if ($s === '' || strlen($s) < 8) {
          $onlyLongIntegers = false;
          break;
        }
      }
      if ($onlyLongIntegers && isset($scores[$c])) {
        // penaliza columnas que parecen documento/ID
        $scores[$c] -= 8;
      }
    }
    if ($scores === []) {
      return -1;
    }
    arsort($scores);
    $bestCol = (int)array_key_first($scores);
    $bestScore = (int)($scores[$bestCol] ?? 0);
    if ($bestScore < 40) {
      return -1;
    }
    return $bestCol >= 0 ? $bestCol : -1;
  }

  /**
   * @param array<int,mixed> $rows
   */
  private function detectBankHeaderRowIndex(array $rows): int
  {
    $maxScan = min(20, count($rows));
    $bestIdx = -1;
    $bestScore = -1;
    for ($i = 0; $i < $maxScan; $i++) {
      $header = array_values((array)($rows[$i] ?? []));
      if ($header === []) {
        continue;
      }
      $map = $this->mapBankColumns($header);
      $score = count($map);
      // puntaje adicional por tokens típicos de encabezado
      foreach ($header as $cell) {
        $cellNorm = $this->normalizeText((string)$cell);
        if ($cellNorm === '') {
          continue;
        }
        if (
          str_contains($cellNorm, 'VALOR')
          || str_contains($cellNorm, 'NIT')
          || str_contains($cellNorm, 'BENEFICIARIO')
          || str_contains($cellNorm, 'COPROPIEDAD')
          || str_contains($cellNorm, 'ESTADO')
          || str_contains($cellNorm, 'FECHA')
          || str_contains($cellNorm, 'REFERENCIA')
        ) {
          $score++;
        }
      }
      if ($score > $bestScore) {
        $bestScore = $score;
        $bestIdx = $i;
      }
    }
    return $bestScore >= 2 ? $bestIdx : -1;
  }

  private function isBankSuccessStatus(string $status): bool
  {
    $normalized = $this->normalizeText($status);
    if ($normalized === '') {
      return false;
    }
    $positive = [
      'EXITOSA',
      'EXITOSO',
      'EXITO',
      'APROBADA',
      'APROBADO',
      'AUTORIZADO',
      'AUTORIZADA',
      'PROCESADO',
      'PROCESADA',
      'AUTORIZADO PROCESADO',
      'EXITO TOTAL',
      'OK',
    ];
    foreach ($positive as $ok) {
      if (str_contains($normalized, $ok)) {
        return true;
      }
    }
    return false;
  }

  private function normalizeDateValue(string $value): string
  {
    $raw = trim($value);
    if ($raw === '') {
      return '';
    }
    $raw = str_replace(['.', '/'], '-', $raw);
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw) === 1) {
      return $raw;
    }
    if (preg_match('/^(\d{1,2})-(\d{1,2})-(\d{4})$/', $raw, $m) === 1) {
      return sprintf('%04d-%02d-%02d', (int)$m[3], (int)$m[2], (int)$m[1]);
    }
    return $raw;
  }

  private function buildTerceroKey(string $nit, string $cuenta, string $referencia, string $nombre): string
  {
    $nitClean = preg_replace('/\D+/', '', trim($nit)) ?? '';
    if ($nitClean !== '') {
      return 'NIT:' . $nitClean;
    }
    $cuentaClean = preg_replace('/\s+/', '', trim($cuenta)) ?? '';
    if ($cuentaClean !== '') {
      return 'CTA:' . strtoupper($cuentaClean);
    }
    $refClean = preg_replace('/\s+/', '', trim($referencia)) ?? '';
    if ($refClean !== '') {
      return 'REF:' . strtoupper($refClean);
    }
    $nombreKey = $this->normalizeJoinKey($nombre);
    if ($nombreKey !== '') {
      return 'NOM:' . strtoupper($nombreKey);
    }
    return 'SIN_IDENTIFICAR';
  }

  /**
   * @return array{rows:array<int,array<string,mixed>>,total_rows:int,valid_rows:int,notes:string}
   */
  private function parseAdministracionesMasterFile(string $tmpPath, string $extension): array
  {
    $safeExtension = strtolower(trim($extension));
    if ($safeExtension === 'csv') {
      $csvRows = $this->readCsvRows($tmpPath);
      return $this->parseAdministracionesMasterSheets(['ADMIN_MASTER_CSV' => $csvRows]);
    }

    $converted = [
      'path' => $tmpPath,
      'cleanup' => false,
      'extension' => $safeExtension,
    ];
    try {
      try {
        $converted = ExcelLegacyConversionService::toXlsxIfNeeded($tmpPath, $safeExtension);
        $sheets = XlsxReaderService::readSheets((string)$converted['path']);
        return $this->parseAdministracionesMasterSheets($sheets);
      } catch (Throwable $e) {
        if ($safeExtension === 'xls') {
          $legacyRows = $this->readLegacyXlsRowsWithoutConverter($tmpPath);
          if ($legacyRows !== []) {
            return $this->parseAdministracionesMasterSheets(['ADMIN_MASTER_XLS_LEGACY' => $legacyRows]);
          }
        }
        throw $e;
      }
    } finally {
      if (($converted['cleanup'] ?? false) === true) {
        $path = (string)($converted['path'] ?? '');
        if ($path !== '' && is_file($path)) {
          @unlink($path);
        }
      }
    }
  }

  /**
   * @param array<mixed> $sheets
   * @return array{rows:array<int,array<string,mixed>>,total_rows:int,valid_rows:int,notes:string}
   */
  private function parseAdministracionesMasterSheets(array $sheets): array
  {
    $targetSheetRows = [];
    $targetSheetName = '';
    foreach ($sheets as $sheetName => $rows) {
      if (!is_array($rows) || $rows === []) {
        continue;
      }
      $headerRowIndex = $this->detectAdministracionesHeaderRowIndex($rows);
      if ($headerRowIndex >= 0 || str_contains($this->normalizeText((string)$sheetName), 'ADMIN')) {
        $targetSheetRows = $rows;
        $targetSheetName = (string)$sheetName;
        break;
      }
    }

    if ($targetSheetRows === []) {
      return [
        'rows' => [],
        'total_rows' => 0,
        'valid_rows' => 0,
        'notes' => 'No se encontro una hoja con estructura de administraciones maestras.',
      ];
    }

    $headerRowIndex = $this->detectAdministracionesHeaderRowIndex($targetSheetRows);
    if ($headerRowIndex < 0) {
      $headerRowIndex = 0;
    }
    $header = array_values((array)$targetSheetRows[$headerRowIndex]);
    $columnMap = $this->mapAdministracionesColumns($header);
    if (!isset($columnMap['nom_admin']) && !isset($columnMap['nit_admin'])) {
      return [
        'rows' => [],
        'total_rows' => count($targetSheetRows),
        'valid_rows' => 0,
        'notes' => 'No se detectaron columnas clave (NomAdmin/NitAdmin) en la hoja ' . $targetSheetName . '.',
      ];
    }

    $rowsOut = [];
    $validRows = 0;
    $totalRows = max(0, count($targetSheetRows) - ($headerRowIndex + 1));
    $headerValues = array_map(static fn($value): string => trim((string)$value), $header);
    for ($i = $headerRowIndex + 1; $i < count($targetSheetRows); $i++) {
      $row = array_values((array)$targetSheetRows[$i]);

      $nomAdmin = $this->columnValue($row, $columnMap, 'nom_admin');
      $nitAdmin = $this->columnValue($row, $columnMap, 'nit_admin');
      if ($nomAdmin === '' && $nitAdmin === '') {
        continue;
      }

      $rowsOut[] = [
        'id_admon' => $this->columnValue($row, $columnMap, 'id_admon'),
        'nit_admin' => $nitAdmin,
        'nom_admin' => $nomAdmin,
        'dir_admin' => $this->columnValue($row, $columnMap, 'dir_admin'),
        'tel_admin' => $this->columnValue($row, $columnMap, 'tel_admin'),
        'correo_ad' => $this->columnValue($row, $columnMap, 'correo_ad'),
        'email2' => $this->columnValue($row, $columnMap, 'email2'),
        'email3' => $this->columnValue($row, $columnMap, 'email3'),
        'email4' => $this->columnValue($row, $columnMap, 'email4'),
        'nom_banco' => $this->columnValue($row, $columnMap, 'nom_banco'),
        'nom_ciudad' => $this->columnValue($row, $columnMap, 'nom_ciudad'),
        'descripcion_dia' => $this->columnValue($row, $columnMap, 'descripcion_dia'),
        'nom_tipo_pago' => $this->columnValue($row, $columnMap, 'nom_tipo_pago'),
        'nom_administrador' => $this->columnValue($row, $columnMap, 'nom_administrador'),
        'tipo_pago_admon' => $this->columnValue($row, $columnMap, 'tipo_pago_admon'),
        'dia_pago_adm' => $this->columnValue($row, $columnMap, 'dia_pago_adm'),
        'girara_admon' => $this->columnValue($row, $columnMap, 'girara_admon'),
        'nitaa_admon' => $this->columnValue($row, $columnMap, 'nitaa_admon'),
        'banco_code' => $this->columnValue($row, $columnMap, 'banco_code'),
        'tipo_cuenta_admi' => $this->columnValue($row, $columnMap, 'tipo_cuenta_admi'),
        'raw' => [
          'raw_all' => $this->buildRawAllFields($headerValues, $row),
          'sheet' => $targetSheetName,
        ],
      ];
      $validRows++;
    }

    return [
      'rows' => $rowsOut,
      'total_rows' => $totalRows,
      'valid_rows' => $validRows,
      'notes' => 'Hoja procesada: ' . $targetSheetName . '.',
    ];
  }

  /**
   * @param array<int,mixed> $header
   * @return array<string,int>
   */
  private function mapAdministracionesColumns(array $header): array
  {
    $map = [];
    foreach ($header as $index => $value) {
      $normalized = $this->normalizeText((string)$value);
      $compact = str_replace(' ', '', $normalized);
      if ($compact === '') {
        continue;
      }
      if (in_array($compact, ['IDADMON', 'IDADMIN', 'IDADMINISTRACION'], true)) {
        $map['id_admon'] = $index;
      } elseif (in_array($compact, ['NITADMIN', 'NITADMON', 'NITADMINISTRACION'], true)) {
        $map['nit_admin'] = $index;
      } elseif (in_array($compact, ['NOMADMIN', 'NOMBREADMIN', 'ADMINISTRACION', 'NOMBREADMINISTRACION'], true)) {
        $map['nom_admin'] = $index;
      } elseif (in_array($compact, ['DIRADMIN', 'DIRECCIONADMIN', 'DIRECCION'], true)) {
        $map['dir_admin'] = $index;
      } elseif (in_array($compact, ['TELADMIN', 'TELEFONOADMIN', 'TELEFONO'], true)) {
        $map['tel_admin'] = $index;
      } elseif (in_array($compact, ['CORREOAD', 'CORREOADMIN', 'EMAILADMIN', 'EMAIL'], true)) {
        $map['correo_ad'] = $index;
      } elseif ($compact === 'EMAIL2') {
        $map['email2'] = $index;
      } elseif ($compact === 'EMAIL3') {
        $map['email3'] = $index;
      } elseif ($compact === 'EMAIL4') {
        $map['email4'] = $index;
      } elseif ($compact === 'NOMBANCO') {
        $map['nom_banco'] = $index;
      } elseif (in_array($compact, ['NOMCIUDAD', 'CIUDAD'], true)) {
        $map['nom_ciudad'] = $index;
      } elseif (in_array($compact, ['DESCRIPCIONDIA', 'DESCRIPDIA', 'DIA'], true)) {
        $map['descripcion_dia'] = $index;
      } elseif (in_array($compact, ['NOMTIPOPAGO', 'TIPOPAGO'], true)) {
        $map['nom_tipo_pago'] = $index;
      } elseif (in_array($compact, ['NOMADMINISTRADOR', 'ADMINISTRADOR'], true)) {
        $map['nom_administrador'] = $index;
      } elseif (in_array($compact, ['TIPOPAGOADMON', 'TIPOPAGOADMIN'], true)) {
        $map['tipo_pago_admon'] = $index;
      } elseif (in_array($compact, ['DIAPAGOADM', 'DIAPAGOADMON'], true)) {
        $map['dia_pago_adm'] = $index;
      } elseif (in_array($compact, ['GIRARAADMON', 'GIRARAADMIN'], true)) {
        $map['girara_admon'] = $index;
      } elseif (in_array($compact, ['NITAAADMON', 'NITAAADMIN'], true)) {
        $map['nitaa_admon'] = $index;
      } elseif (in_array($compact, ['BANCOCODE', 'BANCOCODIGO', 'BANCO'], true)) {
        $map['banco_code'] = $index;
      } elseif (in_array($compact, ['TIPOCUENTAADMI', 'TIPOCUENTAADMIN'], true)) {
        $map['tipo_cuenta_admi'] = $index;
      }
    }
    return $map;
  }

  /**
   * @param array<int,mixed> $rows
   */
  private function detectAdministracionesHeaderRowIndex(array $rows): int
  {
    $maxScan = min(20, count($rows));
    for ($i = 0; $i < $maxScan; $i++) {
      $header = array_values((array)($rows[$i] ?? []));
      if ($header === []) {
        continue;
      }
      $map = $this->mapAdministracionesColumns($header);
      if (isset($map['nom_admin']) || isset($map['nit_admin']) || isset($map['id_admon'])) {
        return $i;
      }
    }
    return -1;
  }

  /**
   * @return array<int,array<int,string>>
   */
  private function readLegacyXlsRowsWithoutConverter(string $path): array
  {
    if (!is_file($path)) {
      return [];
    }
    $content = @file_get_contents($path);
    if (!is_string($content) || $content === '') {
      return [];
    }
    $content = str_replace("\0", '', $content);

    $htmlRows = $this->extractRowsFromHtmlTable($content);
    if ($htmlRows !== []) {
      return $htmlRows;
    }

    $rows = [];
    $lines = preg_split('/\r\n|\n|\r/', $content) ?: [];
    foreach ($lines as $line) {
      $line = trim((string)$line);
      if ($line === '') {
        continue;
      }
      $delimiter = "\t";
      if (!str_contains($line, "\t")) {
        if (str_contains($line, ';')) {
          $delimiter = ';';
        } elseif (str_contains($line, ',')) {
          $delimiter = ',';
        } else {
          continue;
        }
      }
      $parts = $delimiter === "\t"
        ? explode("\t", $line)
        : str_getcsv($line, $delimiter);
      $parts = array_map(static fn($value): string => trim((string)$value), $parts);
      if ($parts !== []) {
        $rows[] = $parts;
      }
    }
    return $rows;
  }

  /**
   * @return array<int,array<int,string>>
   */
  private function extractRowsFromHtmlTable(string $content): array
  {
    if (!class_exists(\DOMDocument::class)) {
      return [];
    }
    $lower = strtolower($content);
    if (!str_contains($lower, '<table') && !str_contains($lower, '<tr')) {
      return [];
    }

    $dom = new \DOMDocument();
    $internal = libxml_use_internal_errors(true);
    try {
      if (!$dom->loadHTML($content)) {
        return [];
      }
    } catch (Throwable) {
      return [];
    } finally {
      libxml_clear_errors();
      libxml_use_internal_errors($internal);
    }

    $rows = [];
    $trs = $dom->getElementsByTagName('tr');
    foreach ($trs as $tr) {
      $cells = [];
      foreach ($tr->childNodes as $cellNode) {
        if (!$cellNode instanceof \DOMElement) {
          continue;
        }
        $tag = strtolower($cellNode->tagName);
        if ($tag !== 'td' && $tag !== 'th') {
          continue;
        }
        $cells[] = trim(html_entity_decode((string)$cellNode->textContent, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
      }
      if ($cells !== []) {
        $rows[] = $cells;
      }
    }
    return $rows;
  }

  /**
   * @return array<int,array<int,string>>
   */
  private function readCsvRows(string $path): array
  {
    if (!is_file($path)) {
      return [];
    }
    $rows = [];
    $handle = fopen($path, 'rb');
    if ($handle === false) {
      return [];
    }

    $line = 0;
    while (($data = fgetcsv($handle, 0, ';')) !== false) {
      $line++;
      if ($line === 1 && isset($data[0])) {
        $data[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string)$data[0]) ?? (string)$data[0];
      }
      if (count($data) <= 1) {
        $dataComma = str_getcsv((string)($data[0] ?? ''), ',');
        if (count($dataComma) > 1) {
          $data = $dataComma;
        }
      }
      $rows[] = array_map(static fn($value): string => trim((string)$value), $data);
    }
    fclose($handle);
    return $rows;
  }

  /**
   * @param array<int,string> $header
   * @param array<int,mixed> $row
   * @return array<string,string>
   */
  private function buildRawAllFields(array $header, array $row): array
  {
    $fields = [];
    $used = [];
    $max = max(count($header), count($row));
    for ($i = 0; $i < $max; $i++) {
      $label = trim((string)($header[$i] ?? ''));
      if ($label === '') {
        $label = 'COL_' . ($i + 1);
      }
      $label = preg_replace('/\s+/', ' ', $label) ?? $label;
      $base = $label;
      $suffix = 2;
      while (isset($used[$label])) {
        $label = $base . '_' . $suffix;
        $suffix++;
      }
      $used[$label] = true;
      $fields[$label] = trim((string)($row[$i] ?? ''));
    }
    return $fields;
  }

  /**
   * @param array<mixed> $sheets
   * @return array{rows:array<int,array<string,mixed>>,total_rows:int,valid_rows:int,total_amount:float,notes:string}
   */
  private function parseAdmonesSheets(array $sheets): array
  {
    $targetSheetRows = [];
    $targetSheetName = '';
    foreach ($sheets as $sheetName => $rows) {
      if (!is_array($rows) || $rows === []) {
        continue;
      }
      $headerRowIndex = $this->detectHeaderRowIndex($rows);
      if ($headerRowIndex >= 0 || str_contains($this->normalizeText((string)$sheetName), 'ADMON')) {
        $targetSheetRows = $rows;
        $targetSheetName = (string)$sheetName;
        break;
      }
    }

    if ($targetSheetRows === []) {
      return [
        'rows' => [],
        'total_rows' => 0,
        'valid_rows' => 0,
        'total_amount' => 0.0,
        'notes' => 'No se encontró una hoja con estructura SIMI/ADMONES.',
      ];
    }

    $headerRowIndex = $this->detectHeaderRowIndex($targetSheetRows);
    if ($headerRowIndex < 0) {
      $headerRowIndex = 0;
    }
    $header = array_values((array)$targetSheetRows[$headerRowIndex]);
    $columnMap = $this->mapAdmonesColumns($header);

    if (!isset($columnMap['valor'])) {
      $detected = implode(', ', array_keys($columnMap));
      return [
        'rows' => [],
        'total_rows' => count($targetSheetRows),
        'valid_rows' => 0,
        'total_amount' => 0.0,
        'notes' => 'La hoja "' . $targetSheetName . '" no trae columna de valor/giro. Campos detectados: ' . ($detected !== '' ? $detected : 'ninguno') . '.',
      ];
    }
    if (!isset($columnMap['inmueble']) && !isset($columnMap['ref1']) && !isset($columnMap['ref2'])) {
      $detected = implode(', ', array_keys($columnMap));
      return [
        'rows' => [],
        'total_rows' => count($targetSheetRows),
        'valid_rows' => 0,
        'total_amount' => 0.0,
        'notes' => 'No se detecto la columna de numero de inmueble. Campos detectados: ' . ($detected !== '' ? $detected : 'ninguno') . '.',
      ];
    }

    $rowsOut = [];
    $rejectedRows = [];
    $totalAmount = 0.0;
    $validRows = 0;
    $missingInmueble = 0;
    $totalRows = max(0, count($targetSheetRows) - ($headerRowIndex + 1));
    $headerValues = array_map(static fn($value): string => trim((string)$value), $header);

    for ($i = $headerRowIndex + 1; $i < count($targetSheetRows); $i++) {
      $row = array_values((array)$targetSheetRows[$i]);
      $inmuebleRef = $this->columnValue($row, $columnMap, 'inmueble');
      $valor = $this->parseNumeric($this->columnValue($row, $columnMap, 'valor'));
      $copropiedad = $this->columnValue($row, $columnMap, 'administracion');
      $tercero = $this->columnValue($row, $columnMap, 'girar_a');
      $nit = $this->columnValue($row, $columnMap, 'nit_giro');
      if ($nit === '') {
        $nit = $this->columnValue($row, $columnMap, 'nit');
      }
      $cuenta = $this->columnValue($row, $columnMap, 'cuenta');
      $tipoCuenta = $this->columnValue($row, $columnMap, 'tipo_cuenta');
      $banco = $this->columnValue($row, $columnMap, 'banco');
      $telefono = $this->columnValue($row, $columnMap, 'telefono_admin');
      $correo = $this->columnValue($row, $columnMap, 'correo');
      $direccion = $this->columnValue($row, $columnMap, 'direccion');
      $ref1 = $this->columnValue($row, $columnMap, 'ref1');
      $ref2 = $this->columnValue($row, $columnMap, 'ref2');

      if ($copropiedad === '' && $tercero === '' && $nit === '' && abs($valor) <= 0.000001) {
        continue;
      }
      if ($copropiedad === '' && $tercero === '' && $nit === '') {
        continue;
      }
      if ($inmuebleRef === '') {
        $inmuebleRef = $ref1 !== '' ? $ref1 : $ref2;
      }
      if ($inmuebleRef === '') {
        $missingInmueble++;
        $rejectedRows[] = [
          'fila_num' => $i + 1,
          'motivo' => 'SIN_INMUEBLE',
          'inmueble_ref' => '',
          'copropiedad_nombre' => $copropiedad !== '' ? $copropiedad : $tercero,
          'nit' => $nit,
          'valor' => $valor,
          'row_data' => $this->buildRawAllFields($headerValues, $row),
        ];
        continue;
      }
      if ($copropiedad === '') {
        $copropiedad = $tercero !== '' ? $tercero : ('COPROPIEDAD ' . $inmuebleRef);
      }
      $inmuebleKey = $this->normalizeJoinKey($inmuebleRef);
      if ($inmuebleKey === '') {
        $missingInmueble++;
        $rejectedRows[] = [
          'fila_num' => $i + 1,
          'motivo' => 'INMUEBLE_INVALIDO',
          'inmueble_ref' => $inmuebleRef,
          'copropiedad_nombre' => $copropiedad !== '' ? $copropiedad : $tercero,
          'nit' => $nit,
          'valor' => $valor,
          'row_data' => $this->buildRawAllFields($headerValues, $row),
        ];
        continue;
      }

      $rowsOut[] = [
        'inmueble_ref' => $inmuebleRef,
        'inmueble_key' => $inmuebleKey,
        'copropiedad_nombre' => $copropiedad,
        'tercero_nombre' => $tercero !== '' ? $tercero : $copropiedad,
        'valor' => $valor,
        'nit' => $nit,
        'cuenta' => $cuenta,
        'tipo_cuenta' => $tipoCuenta,
        'banco' => $banco,
        'raw' => [
          'raw_all' => $this->buildRawAllFields($headerValues, $row),
          'telefono_admin' => $telefono,
          'correo' => $correo,
          'direccion' => $direccion,
          'ref1' => $ref1,
          'ref2' => $ref2,
          'sheet' => $targetSheetName,
        ],
      ];
      $validRows++;
      $totalAmount += $valor;
    }

    $notes = 'Hoja procesada: ' . $targetSheetName . '.';
    if ($validRows === 0) {
      $detected = implode(', ', array_keys($columnMap));
      $notes = 'La hoja ' . $targetSheetName . ' se leyo, pero no se detectaron filas validas. Campos detectados: '
        . ($detected !== '' ? $detected : 'ninguno') . '.';
    } elseif ($missingInmueble > 0) {
      $notes .= ' Filas omitidas por no traer numero de inmueble: ' . $missingInmueble . '.';
    }
    return [
      'rows' => $rowsOut,
      'rejected_rows' => $rejectedRows,
      'total_rows' => $totalRows,
      'valid_rows' => $validRows,
      'total_amount' => round($totalAmount, 2),
      'notes' => $notes,
    ];
  }

  /**
   * @param array<int,mixed> $header
   * @return array<string,int>
   */
  private function mapAdmonesColumns(array $header): array
  {
    $map = [];
    foreach ($header as $index => $value) {
      $normalized = $this->normalizeText((string)$value);
      $compact = str_replace(' ', '', $normalized);
      if ($normalized === '') {
        continue;
      }
      if (in_array($compact, ['INMUEBLE', 'INMUEBLEID', 'INMUEBLEREF', 'UNIDAD', 'REFERENCIA', 'REFERENCIA1', 'INMUEBLECODIGO', 'CODIGOINMUEBLE', 'NUMEROINMUEBLE', 'NOINMUEBLE', 'NROINMUEBLE'], true)) {
        $map['inmueble'] = $index;
      } elseif (in_array($compact, ['ADMINISTRACION', 'COPROPIEDAD', 'PROYECTO'], true)) {
        $map['administracion'] = $index;
      } elseif (in_array($compact, ['GIRARA', 'BENEFICIARIO', 'TERCERO'], true)) {
        $map['girar_a'] = $index;
      } elseif ($compact === 'NITGIRO') {
        $map['nit_giro'] = $index;
      } elseif ($compact === 'NIT') {
        $map['nit'] = $index;
      } elseif (in_array($compact, ['VRGIRO', 'VALOR', 'VALORPAGAR', 'VALORAPAGAR', 'VALORGIRO', 'VRPAGAR', 'TOTALPAGAR', 'SALDOAPAGAR', 'PAGO'], true)) {
        $map['valor'] = $index;
      } elseif ($compact === 'CUENTA') {
        $map['cuenta'] = $index;
      } elseif ($compact === 'TIPOCUENTA') {
        $map['tipo_cuenta'] = $index;
      } elseif ($compact === 'BANCO') {
        $map['banco'] = $index;
      } elseif (in_array($compact, ['TELADMIN', 'TELEFONO', 'CELULAR', 'TELEFONOADMIN'], true)) {
        $map['telefono_admin'] = $index;
      } elseif (in_array($compact, ['CORREO', 'EMAIL', 'MAIL', 'CORREOELECTRONICO', 'ELECTRONICO'], true)) {
        $map['correo'] = $index;
      } elseif ($compact === 'DIRECCION') {
        $map['direccion'] = $index;
      } elseif ($compact === 'REF1') {
        $map['ref1'] = $index;
      } elseif ($compact === 'REF2') {
        $map['ref2'] = $index;
      }
    }
    return $map;
  }

  /**
   * @param array<int,mixed> $row
   * @param array<string,int> $columnMap
   */
  private function columnValue(array $row, array $columnMap, string $key): string
  {
    if (!isset($columnMap[$key])) {
      return '';
    }
    $index = (int)$columnMap[$key];
    return trim((string)($row[$index] ?? ''));
  }

  /**
   * @param array<int,mixed> $rows
   */
  private function detectHeaderRowIndex(array $rows): int
  {
    $maxScan = min(20, count($rows));
    for ($i = 0; $i < $maxScan; $i++) {
      $header = array_values((array)($rows[$i] ?? []));
      if ($header === []) {
        continue;
      }
      $map = $this->mapAdmonesColumns($header);
      if (
        isset($map['valor'])
        && (isset($map['inmueble']) || isset($map['administracion']) || isset($map['girar_a']) || isset($map['nit']) || isset($map['nit_giro']))
      ) {
        return $i;
      }
    }
    return -1;
  }

  /**
   * @param array<int,array<string,mixed>> $detailRows
   * @return array<int,array<string,mixed>>
   */
  private function buildSummaryRows(
    array $detailRows,
    CopropiedadPagosRepository $repository,
    int $areaId,
    int $anio,
    int $mes
  ): array {
    $grouped = [];
    foreach ($detailRows as $row) {
      $copropiedad = trim((string)($row['copropiedad_nombre'] ?? ''));
      if ($copropiedad === '') {
        continue;
      }
      $nit = preg_replace('/\D+/', '', (string)($row['nit'] ?? '')) ?? '';
      $coproKey = $this->buildCoproKey($nit, $copropiedad);
      if (!isset($grouped[$coproKey])) {
        $grouped[$coproKey] = [
          'copro_key' => $coproKey,
          'nit' => $nit,
          'copropiedad_nombre' => $copropiedad,
          'total_giro' => 0.0,
          'inmuebles' => [],
        ];
      }
      $grouped[$coproKey]['total_giro'] += (float)($row['valor'] ?? 0.0);
      $inmuebleKey = trim((string)($row['inmueble_key'] ?? ''));
      if ($inmuebleKey !== '') {
        $grouped[$coproKey]['inmuebles'][$inmuebleKey] = true;
      }
      if ($grouped[$coproKey]['nit'] === '' && $nit !== '') {
        $grouped[$coproKey]['nit'] = $nit;
      }
    }

    $previousMap = $repository->previousYearTotalsByCopro($areaId, $anio, $mes);
    $summary = [];
    foreach ($grouped as $coproKey => $row) {
      $total = round((float)($row['total_giro'] ?? 0.0), 2);
      $inmueblesCount = max(1, count((array)($row['inmuebles'] ?? [])));
      $promedio = round($total / $inmueblesCount, 2);
      $prev = (float)($previousMap[$coproKey] ?? 0.0);
      $incrementPct = 0.0;
      $incrementState = 'sin_base';
      if ($prev > 0.000001) {
        $incrementPct = (($total - $prev) / $prev) * 100.0;
        $incrementState = $this->incrementState($incrementPct);
      }

      $summary[] = [
        'copro_key' => $coproKey,
        'nit' => (string)($row['nit'] ?? ''),
        'copropiedad_nombre' => (string)($row['copropiedad_nombre'] ?? ''),
        'total_giro' => $total,
        'inmuebles_count' => $inmueblesCount,
        'promedio_inmueble' => $promedio,
        'incremento_anual_pct' => $incrementPct,
        'incremento_estado' => $incrementState,
      ];
    }

    usort($summary, static fn(array $a, array $b): int => ((float)($b['total_giro'] ?? 0)) <=> ((float)($a['total_giro'] ?? 0)));
    return $summary;
  }

  /**
   * @param array<int,array<string,mixed>> $summaryRows
   * @param array<int,array<string,mixed>> $detailRows
   * @return array<int,array<int,string>>
   */
  private function buildJelpitRows(array $summaryRows, array $detailRows): array
  {
    $contactMap = $this->extractContactMap($detailRows);

    $rows = [];
    $usedReferences = [];
    $counter = 1;
    foreach ($summaryRows as $summary) {
      $coproName = trim((string)($summary['copropiedad_nombre'] ?? ''));
      if ($coproName === '') {
        continue;
      }
      $nit = preg_replace('/\D+/', '', (string)($summary['nit'] ?? '')) ?? '';
      $coproKey = (string)($summary['copro_key'] ?? $this->buildCoproKey($nit, $coproName));
      $contact = is_array($contactMap[$coproKey] ?? null) ? (array)$contactMap[$coproKey] : [];

      $reference = $this->generateJelpitReference($nit, $counter, $usedReferences);
      $usedReferences[$reference] = true;
      $counter++;

      $ref2 = trim((string)($contact['inmueble_ref'] ?? ''));
      if ($ref2 === '') {
        $ref2 = $coproName;
      }

      $valor = round((float)($summary['total_giro'] ?? 0.0), 2);
      $tipoDocumento = $nit !== '' ? 'NIT' : 'CEDULA';
      $numeroDocumento = $nit !== '' ? $nit : $reference;
      $telefono = trim((string)($contact['telefono'] ?? ''));
      $correo = trim((string)($contact['correo'] ?? ''));

      $rows[] = [
        $reference,
        $ref2,
        number_format($valor, 2, '.', ''),
        'COPROPIEDAD',
        $tipoDocumento,
        $numeroDocumento,
        $coproName,
        $telefono,
        $telefono,
        $correo,
      ];
    }

    return $rows;
  }

  /**
   * @param array<int,array<string,mixed>> $summaryRows
   * @param array<int,array<string,mixed>> $detailRows
   * @return array<int,array<int,string>>
   */
  private function buildNotificationRows(array $summaryRows, array $detailRows, int $anio, int $mes): array
  {
    $contactMap = $this->extractContactMap($detailRows);
    $rows = [];
    $monthLabel = (string)(self::MONTH_NAMES[$mes] ?? ('Mes ' . $mes));
    $periodLabel = $monthLabel . ' ' . $anio;
    $subject = 'Confirmacion de pago administracion ' . $periodLabel;
    $today = date('Y-m-d');

    foreach ($summaryRows as $summary) {
      $coproName = trim((string)($summary['copropiedad_nombre'] ?? ''));
      if ($coproName === '') {
        continue;
      }
      $nit = preg_replace('/\D+/', '', (string)($summary['nit'] ?? '')) ?? '';
      $coproKey = (string)($summary['copro_key'] ?? $this->buildCoproKey($nit, $coproName));
      $contact = is_array($contactMap[$coproKey] ?? null) ? (array)$contactMap[$coproKey] : [];
      $telefono = trim((string)($contact['telefono'] ?? ''));
      $correo = trim((string)($contact['correo'] ?? ''));
      $canal = $this->resolveNotificationChannel($telefono, $correo);
      $valor = round((float)($summary['total_giro'] ?? 0.0), 2);
      $mensaje = $this->composeNotificationMessage($coproName, $periodLabel, $valor);
      $rows[] = [
        $canal,
        $coproName,
        $nit,
        number_format($valor, 2, '.', ''),
        $periodLabel,
        $today,
        $telefono,
        $correo,
        $subject,
        $mensaje,
      ];
    }

    return $rows;
  }

  /**
   * @param array<int,array<string,mixed>> $summaryRows
   * @param array<int,array<string,mixed>> $detailRows
   * @return array<int,array<string,mixed>>
   */
  private function buildEmailQueueRows(array $summaryRows, array $detailRows, int $anio, int $mes, int $intervalMinutes): array
  {
    $contactMap = $this->extractContactMap($detailRows);
    $monthLabel = (string)(self::MONTH_NAMES[$mes] ?? ('Mes ' . $mes));
    $periodLabel = $monthLabel . ' ' . $anio;
    $subject = 'Confirmacion de pago administracion ' . $periodLabel;
    $start = new \DateTimeImmutable('now');
    $offset = 0;
    $rows = [];

    foreach ($summaryRows as $summary) {
      $coproName = trim((string)($summary['copropiedad_nombre'] ?? ''));
      if ($coproName === '') {
        continue;
      }
      $nit = preg_replace('/\D+/', '', (string)($summary['nit'] ?? '')) ?? '';
      $coproKey = (string)($summary['copro_key'] ?? $this->buildCoproKey($nit, $coproName));
      $contact = is_array($contactMap[$coproKey] ?? null) ? (array)$contactMap[$coproKey] : [];
      $toEmail = trim((string)($contact['correo'] ?? ''));
      if ($toEmail === '' || !filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
        continue;
      }
      $valor = round((float)($summary['total_giro'] ?? 0.0), 2);
      $message = $this->composeNotificationMessage($coproName, $periodLabel, $valor);
      $scheduled = $start->modify('+' . ($offset * $intervalMinutes) . ' minutes');
      $rows[] = [
        'copro_key' => $coproKey,
        'copropiedad_nombre' => $coproName,
        'nit' => $nit,
        'to_email' => $toEmail,
        'subject' => $subject,
        'message_text' => $message,
        'scheduled_at' => $scheduled->format('Y-m-d H:i:s'),
      ];
      $offset++;
    }
    return $rows;
  }

  /**
   * @param array<int,array<string,mixed>> $detailRows
   * @return array<string,array<string,string>>
   */
  private function extractContactMap(array $detailRows): array
  {
    $contactMap = [];
    foreach ($detailRows as $detail) {
      $coproKey = $this->buildCoproKey(
        preg_replace('/\D+/', '', (string)($detail['nit'] ?? '')) ?? '',
        (string)($detail['copropiedad_nombre'] ?? '')
      );
      if ($coproKey === '') {
        continue;
      }
      if (!isset($contactMap[$coproKey])) {
        $contactMap[$coproKey] = [
          'telefono' => '',
          'correo' => '',
          'inmueble_ref' => trim((string)($detail['inmueble_ref'] ?? '')),
        ];
      }
      $rawJson = trim((string)($detail['raw_json'] ?? ''));
      if ($rawJson !== '') {
        $raw = json_decode($rawJson, true);
        if (is_array($raw)) {
          $phone = trim((string)($raw['telefono_admin'] ?? ''));
          if ($contactMap[$coproKey]['telefono'] === '' && $phone !== '') {
            $contactMap[$coproKey]['telefono'] = $phone;
          }
          $email = trim((string)($raw['correo'] ?? ''));
          if ($contactMap[$coproKey]['correo'] === '' && $email !== '') {
            $contactMap[$coproKey]['correo'] = $email;
          }
        }
      }
      if ($contactMap[$coproKey]['inmueble_ref'] === '') {
        $contactMap[$coproKey]['inmueble_ref'] = trim((string)($detail['inmueble_ref'] ?? ''));
      }
    }
    return $contactMap;
  }

  private function composeNotificationMessage(string $copropiedad, string $periodo, float $valor): string
  {
    $safeName = trim($copropiedad) !== '' ? trim($copropiedad) : 'copropiedad';
    $money = '$' . number_format($valor, 2, ',', '.');
    return 'Hola ' . $safeName . ', confirmamos que el pago de administracion del periodo '
      . $periodo . ' fue realizado por ' . $money . '.'
      . ' Si requieren soporte de giro, por favor responder este mensaje.';
  }

  private function resolveTemplateFilePath(string $fileName): string
  {
    $baseDir = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'tmp' . DIRECTORY_SEPARATOR;
    $safeName = basename($fileName);
    $path = $baseDir . $safeName;
    if (!is_file($path)) {
      return '';
    }
    return $path;
  }

  private function downloadBinaryFile(string $path, string $downloadName): void
  {
    if (!is_file($path)) {
      throw new \RuntimeException('No se encontro el archivo para descarga.');
    }
    $safeName = preg_replace('/[^A-Za-z0-9_\-.]+/', '_', $downloadName) ?? 'plantilla.xlsx';
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $safeName . '"');
    header('Content-Length: ' . (string)filesize($path));
    readfile($path);
  }

  /**
   * @return array<int,string>
   */
  private function simiTemplateHeaders(): array
  {
    return [
      'Administracion',
      'Inmueble',
      'Vr. Giro',
      'NIT Giro',
      'Cuenta',
      'Tipo Cuenta',
      'Banco',
      'Tel Admin',
      'Correo',
      'Direccion',
      'Ref1',
      'Ref2',
    ];
  }

  /**
   * @return array<int,array<int,string>>
   */
  private function simiTemplateRows(): array
  {
    return [
      [
        'CONJUNTO BOSQUES DEL NORTE',
        'A-101',
        '275000',
        '900123456',
        '000123456789',
        'AHORROS',
        'DAVIVIENDA',
        '3001234567',
        'admin@bosquesnorte.com',
        'CL 100 # 10-20',
        'A-101',
        'ABR-2026',
      ],
      [
        'EDIFICIO PORTAL CENTRAL',
        'T2-503',
        '315500',
        '901234567',
        '001234567890',
        'CORRIENTE',
        'BANCOLOMBIA',
        '3117654321',
        'tesoreria@portalcentral.com',
        'CRA 45 # 70-30',
        'T2-503',
        'ABR-2026',
      ],
    ];
  }

  /**
   * @return array<int,array<int,string>>
   */
  private function bankTemplateRows(): array
  {
    return [
      [
        '900123456',
        'A-101',
        '275000.00',
        'COPROPIEDAD',
        'NIT',
        '900123456',
        'CONJUNTO BOSQUES DEL NORTE',
        '3001234567',
        '3001234567',
        'admin@bosquesnorte.com',
      ],
      [
        '901234567',
        'T2-503',
        '315500.00',
        'COPROPIEDAD',
        'NIT',
        '901234567',
        'EDIFICIO PORTAL CENTRAL',
        '3117654321',
        '3117654321',
        'tesoreria@portalcentral.com',
      ],
    ];
  }

  /**
   * @return array<int,string>
   */
  private function administracionesMasterTemplateHeaders(): array
  {
    return [
      'idAdmon',
      'NitAdmin',
      'NomAdmin',
      'DirAdmin',
      'TelAdmin',
      'CorreoAd',
      'Email2',
      'Email3',
      'Email4',
      'NomBanco',
      'NomCiudad',
      'descripciondia',
      'NomTipoPago',
      'NomAdministrador',
      'TipoPagoAdmon',
      'DiaPagoAdm',
      'GiraraAdmon',
      'NitaaAdmon',
      'Banco',
      'TipoCuentaAdmi',
    ];
  }

  /**
   * @return array<int,array<int,string>>
   */
  private function administracionesMasterTemplateRows(): array
  {
    return [
      [
        '1001',
        '900123456',
        'CONJUNTO BOSQUES DEL NORTE',
        'CL 100 # 10-20',
        '3001234567',
        'admin@bosquesnorte.com',
        '',
        '',
        '',
        'DAVIVIENDA',
        'BOGOTA',
        '15 de cada mes',
        'TRANSFERENCIA',
        'MARIA PEREZ',
        'MENSUAL',
        '15',
        'CONJUNTO BOSQUES DEL NORTE',
        '900123456',
        '51',
        'AHORROS',
      ],
      [
        '1002',
        '901234567',
        'EDIFICIO PORTAL CENTRAL',
        'CRA 45 # 70-30',
        '3117654321',
        'tesoreria@portalcentral.com',
        '',
        '',
        '',
        'BANCOLOMBIA',
        'MEDELLIN',
        '10 de cada mes',
        'TRANSFERENCIA',
        'JUAN GARCIA',
        'MENSUAL',
        '10',
        'EDIFICIO PORTAL CENTRAL',
        '901234567',
        '7',
        'CORRIENTE',
      ],
    ];
  }

  /**
   * @param array<int,array<string,mixed>> $summaryRows
   * @param array<int,array<string,mixed>> $detailRows
   * @return array<int,array<string,mixed>>
   */
  private function buildCopropiedadAnalysisRows(array $summaryRows, array $detailRows): array
  {
    $contactMap = $this->extractContactMap($detailRows);
    $totalGeneral = 0.0;
    foreach ($summaryRows as $summary) {
      $totalGeneral += (float)($summary['total_giro'] ?? 0.0);
    }
    if ($totalGeneral <= 0.000001) {
      $totalGeneral = 1.0;
    }

    $rows = [];
    foreach ($summaryRows as $summary) {
      $coproName = trim((string)($summary['copropiedad_nombre'] ?? ''));
      if ($coproName === '') {
        continue;
      }
      $nit = preg_replace('/\D+/', '', (string)($summary['nit'] ?? '')) ?? '';
      $coproKey = (string)($summary['copro_key'] ?? $this->buildCoproKey($nit, $coproName));
      $contact = is_array($contactMap[$coproKey] ?? null) ? (array)$contactMap[$coproKey] : [];
      $total = round((float)($summary['total_giro'] ?? 0.0), 2);
      $rows[] = [
        'copropiedad_nombre' => $coproName,
        'nit' => $nit,
        'inmuebles_count' => (int)($summary['inmuebles_count'] ?? 0),
        'total_giro' => $total,
        'promedio_inmueble' => round((float)($summary['promedio_inmueble'] ?? 0.0), 2),
        'participacion_pct' => round(($total / $totalGeneral) * 100.0, 2),
        'telefono' => trim((string)($contact['telefono'] ?? '')),
        'correo' => trim((string)($contact['correo'] ?? '')),
        'canal' => $this->resolveNotificationChannel(
          trim((string)($contact['telefono'] ?? '')),
          trim((string)($contact['correo'] ?? ''))
        ),
      ];
    }
    return $rows;
  }

  /**
   * @param array<int,array<string,mixed>> $administracionesMasterRows
   * @param array<int,array<string,mixed>> $currentSummaryRows
   * @return array<string,mixed>
   */
  private function buildAnticiposDashboard(
    CopropiedadPagosRepository $repository,
    int $areaId,
    int $selectedYear,
    int $selectedMonth,
    int $lookbackMonths,
    array $administracionesMasterRows,
    array $currentSummaryRows,
    array $scopeCoproKeys,
    array $decisionMap,
    array $approvedInCourseMap,
    array $insumosMap,
    float $basePct,
    float $growthBonusPct,
    float $propertyBonusPct,
    float $riskWeightPct,
    float $growthTier1Pct,
    float $growthTier2Pct,
    float $growthTier3Pct,
    float $growthTier4Pct
  ): array {
    $periods = $this->recentPeriods($selectedYear, $selectedMonth, $lookbackMonths);
    $periodCount = count($periods);
    if ($periodCount <= 0) {
      return ['rows' => [], 'cards' => [], 'chart_labels' => [], 'chart_values' => [], 'risk_values' => []];
    }

    $scopeKeySet = [];
    foreach ($scopeCoproKeys as $scopeKey) {
      $k = trim((string)$scopeKey);
      if ($k !== '') {
        $scopeKeySet[$k] = true;
      }
    }

    $coproSeries = [];
    foreach ($periods as $index => $period) {
      $rows = $repository->summaryRows($areaId, (int)($period['anio'] ?? $selectedYear), (int)($period['mes'] ?? $selectedMonth));
      foreach ($rows as $row) {
        $coproKey = trim((string)($row['copro_key'] ?? ''));
        if ($coproKey === '') {
          continue;
        }
        if ($scopeKeySet !== [] && !isset($scopeKeySet[$coproKey])) {
          continue;
        }
        if (!isset($coproSeries[$coproKey])) {
          $coproSeries[$coproKey] = [
            'copro_key' => $coproKey,
            'copropiedad_nombre' => trim((string)($row['copropiedad_nombre'] ?? '')),
            'nit' => preg_replace('/\D+/', '', (string)($row['nit'] ?? '')) ?? '',
            'inmuebles_count' => 0,
            'monthly' => array_fill(0, $periodCount, 0.0),
          ];
        }
        $coproSeries[$coproKey]['monthly'][$index] = round((float)($row['total_giro'] ?? 0.0), 2);
        if ($index === 0) {
          $coproSeries[$coproKey]['inmuebles_count'] = max(0, (int)($row['inmuebles_count'] ?? 0));
          $name = trim((string)($row['copropiedad_nombre'] ?? ''));
          if ($name !== '') {
            $coproSeries[$coproKey]['copropiedad_nombre'] = $name;
          }
          $nit = preg_replace('/\D+/', '', (string)($row['nit'] ?? '')) ?? '';
          if ($nit !== '') {
            $coproSeries[$coproKey]['nit'] = $nit;
          }
        }
      }
    }

    foreach ($currentSummaryRows as $row) {
      $coproKey = trim((string)($row['copro_key'] ?? ''));
      if ($coproKey === '') {
        continue;
      }
      if (!isset($coproSeries[$coproKey])) {
        $coproSeries[$coproKey] = [
          'copro_key' => $coproKey,
          'copropiedad_nombre' => trim((string)($row['copropiedad_nombre'] ?? '')),
          'nit' => preg_replace('/\D+/', '', (string)($row['nit'] ?? '')) ?? '',
          'inmuebles_count' => max(0, (int)($row['inmuebles_count'] ?? 0)),
          'monthly' => array_fill(0, $periodCount, 0.0),
        ];
      }
    }

    $masterByNit = [];
    $masterByName = [];
    foreach ($administracionesMasterRows as $master) {
      $nit = preg_replace('/\D+/', '', (string)($master['nit_admin'] ?? '')) ?? '';
      $name = $this->normalizeJoinKey((string)($master['nom_admin'] ?? ''));
      if ($nit !== '' && !isset($masterByNit[$nit])) {
        $masterByNit[$nit] = $master;
      }
      if ($name !== '' && !isset($masterByName[$name])) {
        $masterByName[$name] = $master;
      }
    }

    $adminAgg = [];
    foreach ($coproSeries as $copro) {
      $coproNit = (string)($copro['nit'] ?? '');
      $coproName = (string)($copro['copropiedad_nombre'] ?? '');
      $match = null;
      if ($coproNit !== '' && isset($masterByNit[$coproNit])) {
        $match = $masterByNit[$coproNit];
      } else {
        $nameKey = $this->normalizeJoinKey($coproName);
        if ($nameKey !== '' && isset($masterByName[$nameKey])) {
          $match = $masterByName[$nameKey];
        }
      }

      $adminKey = '';
      $adminName = $coproName !== '' ? $coproName : 'Administracion';
      $adminNit = $coproNit;
      $adminEmail = '';
      $adminDiaPago = '';
      if (is_array($match)) {
        $adminKey = trim((string)($match['id_admon'] ?? ''));
        if ($adminKey === '') {
          $adminKey = 'NIT_' . (preg_replace('/\D+/', '', (string)($match['nit_admin'] ?? '')) ?? '');
        }
        if ($adminKey === '') {
          $adminKey = 'NOM_' . $this->normalizeJoinKey((string)($match['nom_admin'] ?? ''));
        }
        $adminName = trim((string)($match['nom_admin'] ?? $adminName));
        $adminNit = preg_replace('/\D+/', '', (string)($match['nit_admin'] ?? $adminNit)) ?? $adminNit;
        $adminEmail = trim((string)($match['correo_ad'] ?? ''));
        $adminDiaPago = trim((string)($match['dia_pago_adm'] ?? ''));
      } else {
        $adminKey = 'COPRO_' . $this->normalizeJoinKey($coproName . '|' . $coproNit);
      }

      if (!isset($adminAgg[$adminKey])) {
        $adminAgg[$adminKey] = [
          'admin_key' => $adminKey,
          'admin_nombre' => $adminName,
          'nit_admin' => $adminNit,
          'correo_admin' => $adminEmail,
          'dia_pago_adm' => $adminDiaPago,
          'copropiedades_count' => 0,
          'inmuebles_count' => 0,
          'monthly' => array_fill(0, $periodCount, 0.0),
        ];
      }

      $adminAgg[$adminKey]['copropiedades_count']++;
      $adminAgg[$adminKey]['inmuebles_count'] += max(0, (int)($copro['inmuebles_count'] ?? 0));
      $monthly = is_array($copro['monthly'] ?? null) ? (array)$copro['monthly'] : [];
      for ($i = 0; $i < $periodCount; $i++) {
        $adminAgg[$adminKey]['monthly'][$i] += round((float)($monthly[$i] ?? 0.0), 2);
      }
      if ($adminAgg[$adminKey]['correo_admin'] === '' && $adminEmail !== '') {
        $adminAgg[$adminKey]['correo_admin'] = $adminEmail;
      }
      if ($adminAgg[$adminKey]['dia_pago_adm'] === '' && $adminDiaPago !== '') {
        $adminAgg[$adminKey]['dia_pago_adm'] = $adminDiaPago;
      }
    }

    $rows = [];
    $eligible = 0;
    $riskTotal = 0.0;
    $cupoTotal = 0.0;
    $giroAdicionalTotal = 0.0;
    $promedioIngresadoTotal = 0.0;
    foreach ($adminAgg as $admin) {
      $monthly = array_map(static fn($v): float => round((float)$v, 2), (array)($admin['monthly'] ?? []));
      $monthsWithData = 0;
      foreach ($monthly as $value) {
        if ($value > 0.000001) {
          $monthsWithData++;
        }
      }
      $coveragePct = $periodCount > 0 ? ($monthsWithData / $periodCount) * 100.0 : 0.0;
      $recentSlice = array_slice($monthly, 0, min(3, count($monthly)));
      $priorSlice = array_slice($monthly, 3, 3);
      $avgRecent = $this->averageFloat($recentSlice);
      $avgPrior = $this->averageFloat($priorSlice);
      $growthPct = 0.0;
      if ($avgPrior > 0.000001) {
        $growthPct = (($avgRecent - $avgPrior) / $avgPrior) * 100.0;
      }
      $avgAll = $this->averageFloat($monthly);
      $stdAll = $this->stddevFloat($monthly);
      $cv = $avgAll > 0.000001 ? ($stdAll / $avgAll) : 1.5;

      $riskCoverage = (1.0 - max(0.0, min(1.0, $coveragePct / 100.0))) * 35.0;
      $riskVolatility = max(0.0, min(1.0, $cv / 1.20)) * 30.0;
      $riskTrend = $growthPct < 0 ? max(0.0, min(1.0, abs($growthPct) / 40.0)) * 25.0 : 0.0;
      $riskContact = trim((string)($admin['correo_admin'] ?? '')) === '' ? 10.0 : 0.0;
      $riskDueDate = trim((string)($admin['dia_pago_adm'] ?? '')) === '' ? 5.0 : 0.0;
      $riskScore = round(max(0.0, min(100.0, $riskCoverage + $riskVolatility + $riskTrend + $riskContact + $riskDueDate)), 2);
      $fidelityScore = round(max(0.0, 100.0 - $riskScore), 2);

      $inmueblesCount = max(0, (int)($admin['inmuebles_count'] ?? 0));

      $dueDay = $this->extractDueDay((string)($admin['dia_pago_adm'] ?? ''));
      $window = 'No definida';
      if ($dueDay > 0) {
        $fromDay = max(1, $dueDay - 5);
        $toDay = max($fromDay, $dueDay - 1);
        $window = 'Dia ' . $fromDay . ' a ' . $toDay;
      }
      $totalMesActual = round((float)($monthly[0] ?? 0.0), 2);
      $promedioMesActual = $inmueblesCount > 0 ? round($totalMesActual / max(1, $inmueblesCount), 2) : 0.0;
      $canonDefault = $promedioMesActual > 0.0
        ? $promedioMesActual
        : ($inmueblesCount > 0 ? round($avgRecent / max(1, $inmueblesCount), 2) : round($avgRecent, 2));
      $insumo = is_array($insumosMap[(string)($admin['admin_key'] ?? '')] ?? null) ? (array)$insumosMap[(string)($admin['admin_key'] ?? '')] : [];
      // Regla operativa actual: el valor base siempre usa promedio por inmueble calculado, no valor manual.
      $canonMensual = $canonDefault;
      $fechaInicio = trim((string)($insumo['fecha_inicio'] ?? ''));
      $fechaFin = trim((string)($insumo['fecha_fin'] ?? ''));
      $tieneSiniestro = ((int)($insumo['tiene_siniestro'] ?? 0)) === 1 ? 1 : 0;
      $inmueblesSiniestro = max(0, (int)($insumo['inmuebles_siniestro'] ?? 0));
      $valorAfectadoSiniestro = round(max(0.0, (float)($insumo['valor_afectado_siniestro'] ?? 0.0)), 2);
      $inmueblesNuevos = max(0, (int)($insumo['inmuebles_nuevos'] ?? 0));
      $inmueblesTotalesProyectados = max(0, $inmueblesCount + $inmueblesNuevos);
      $notasInsumo = trim((string)($insumo['notas'] ?? ''));
      if ($tieneSiniestro === 0) {
        $inmueblesSiniestro = 0;
        $valorAfectadoSiniestro = 0.0;
      }
      if ($inmueblesCount > 0 && $inmueblesSiniestro > $inmueblesCount) {
        $inmueblesSiniestro = $inmueblesCount;
      }
      if ($tieneSiniestro === 1 && $inmueblesSiniestro === 0 && $inmueblesCount > 0) {
        $inmueblesSiniestro = 1;
      }
      $growthAppliedPct = $this->resolveGrowthTierPct(
        $inmueblesNuevos,
        $growthTier1Pct,
        $growthTier2Pct,
        $growthTier3Pct,
        $growthTier4Pct
      );
      // Regla comercial acordada:
      // 1) Base = promedio ingresado x 3
      // 2) Bono crecimiento = base x %tramo segun nuevas propiedades
      // 3) Bono propiedad = promedio ingresado x %bono propiedad (si hay nuevas)
      $baseCupo = round($canonMensual * 3.0, 2);
      $growthBonus = round($baseCupo * ($growthAppliedPct / 100.0), 2);
      $propertyBonus = $inmueblesNuevos > 0 ? round($canonMensual * max(0.0, $propertyBonusPct) / 100.0, 2) : 0.0;
      $grossCupo = round($baseCupo + $growthBonus + $propertyBonus, 2);
      $finalCupoModelo = $grossCupo;
      $isEligible = $finalCupoModelo > 0.0 && $riskScore <= 65.0 && $monthsWithData >= 3;
      $topeCanon = round(max(0.0, $canonMensual * 3.0), 2);
      $cupoFinalReglaCanon = $topeCanon > 0.0 ? min($finalCupoModelo, $topeCanon) : $finalCupoModelo;
      $cupoFinalReglaCanon = round(max(0.0, $cupoFinalReglaCanon), 2);
      $ajusteSiniestro = 0.0;
      if ($tieneSiniestro === 1) {
        if ($valorAfectadoSiniestro > 0.0) {
          $ajusteSiniestro = $valorAfectadoSiniestro;
        } elseif ($inmueblesCount > 0 && $inmueblesSiniestro > 0) {
          $basePorInmueble = ($canonMensual * 3.0) / max(1, $inmueblesCount);
          $ajusteSiniestro = round($basePorInmueble * $inmueblesSiniestro, 2);
        }
      }
      $cupoAjustadoSiniestro = round(max(0.0, $cupoFinalReglaCanon - $ajusteSiniestro), 2);
      $anticipoEnCurso = round((float)($approvedInCourseMap[(string)($admin['admin_key'] ?? '')]['monto_aprobado'] ?? 0.0), 2);
      $giroAdicionalSugerido = round(max(0.0, $cupoAjustadoSiniestro - $anticipoEnCurso), 2);

      $monthsRemaining = $this->monthsBetweenNowAndEnd($fechaFin);
      $siniestroBloqueante = ($tieneSiniestro === 1 && $inmueblesCount <= 1) ? 1 : 0;
      $plazoSugerido = $this->resolvePlazoSugerido($monthsRemaining, $siniestroBloqueante);
      if ($tieneSiniestro === 1 && $inmueblesCount <= 1) {
        $cupoAjustadoSiniestro = 0.0;
        $isEligible = false;
      }
      if ($cupoAjustadoSiniestro <= 0.0) {
        $isEligible = false;
      }
      if ($plazoSugerido <= 0) {
        $isEligible = false;
      }
      if ($isEligible) {
        $eligible++;
      }

      $rowData = [
        'admin_key' => (string)($admin['admin_key'] ?? ''),
        'admin_nombre' => (string)($admin['admin_nombre'] ?? ''),
        'nit_admin' => (string)($admin['nit_admin'] ?? ''),
        'correo_admin' => (string)($admin['correo_admin'] ?? ''),
        'dia_pago_adm' => (string)($admin['dia_pago_adm'] ?? ''),
        'ventana_anticipo' => $window,
        'copropiedades_count' => max(0, (int)($admin['copropiedades_count'] ?? 0)),
        'inmuebles_count' => $inmueblesCount,
        'inmuebles_nuevos' => $inmueblesNuevos,
        'inmuebles_totales_proyectados' => $inmueblesTotalesProyectados,
        'promedio_3m' => round($avgRecent, 2),
        'crecimiento_pct' => round($growthAppliedPct, 2),
        'crecimiento_historico_pct' => round($growthPct, 2),
        'cobertura_pct' => round($coveragePct, 2),
        'volatilidad_cv' => round($cv, 4),
        'score_riesgo' => $riskScore,
        'score_fidelidad' => $fidelityScore,
        'cupo_base' => $baseCupo,
        'bono_crecimiento' => $growthBonus,
        'bono_propiedades' => $propertyBonus,
        'cupo_sugerido_modelo' => $finalCupoModelo,
        'cupo_sugerido' => $cupoAjustadoSiniestro,
        'anticipo_en_curso' => $anticipoEnCurso,
        'giro_adicional_sugerido' => $giroAdicionalSugerido,
        'canon_mensual' => $canonMensual,
        'promedio_ingresado' => $canonMensual,
        'canon_default' => $canonDefault,
        'tope_por_canon' => $topeCanon,
        'tope_por_promedio' => $topeCanon,
        'ajuste_siniestro' => $ajusteSiniestro,
        'fecha_inicio' => $fechaInicio,
        'fecha_fin' => $fechaFin,
        'meses_restantes' => $monthsRemaining,
        'plazo_sugerido' => $plazoSugerido,
        'tiene_siniestro' => $tieneSiniestro,
        'inmuebles_siniestro' => $inmueblesSiniestro,
        'valor_afectado_siniestro' => $valorAfectadoSiniestro,
        'notas_insumo' => $notasInsumo,
        'estado_decision' => 'pendiente',
        'monto_aprobado' => 0.0,
        'motivo_decision' => '',
        'decided_by' => '',
        'decided_at' => '',
        'es_elegible' => $isEligible ? 1 : 0,
        'monthly' => $monthly,
      ];
      $savedDecision = is_array($decisionMap[$rowData['admin_key']] ?? null) ? (array)$decisionMap[$rowData['admin_key']] : [];
      if ($savedDecision !== []) {
        $savedEstado = strtolower(trim((string)($savedDecision['estado'] ?? 'pendiente')));
        if (in_array($savedEstado, ['pendiente', 'aprobado', 'rechazado'], true)) {
          $rowData['estado_decision'] = $savedEstado;
        }
        $rowData['monto_aprobado'] = round((float)($savedDecision['monto_aprobado'] ?? 0.0), 2);
        $rowData['motivo_decision'] = trim((string)($savedDecision['motivo'] ?? ''));
        $rowData['decided_by'] = trim((string)($savedDecision['decided_by'] ?? ''));
        $rowData['decided_at'] = trim((string)($savedDecision['decided_at'] ?? ''));
        $rowData['cupo_sugerido'] = round((float)($savedDecision['cupo_sugerido'] ?? $rowData['cupo_sugerido']), 2);
        if ($savedEstado === 'aprobado') {
          $rowData['anticipo_en_curso'] = round((float)($savedDecision['monto_aprobado'] ?? $rowData['anticipo_en_curso']), 2);
        }
      }
      $rowData['giro_adicional_sugerido'] = round(max(0.0, (float)($rowData['cupo_sugerido'] ?? 0.0) - (float)($rowData['anticipo_en_curso'] ?? 0.0)), 2);
      $rows[] = $rowData;
      $riskTotal += $riskScore;
      $cupoTotal += (float)($rowData['cupo_sugerido'] ?? 0.0);
      $giroAdicionalTotal += (float)($rowData['giro_adicional_sugerido'] ?? 0.0);
      $promedioIngresadoTotal += (float)($rowData['promedio_ingresado'] ?? 0.0);
    }

    usort($rows, static fn(array $a, array $b): int => ((float)($b['cupo_sugerido'] ?? 0.0)) <=> ((float)($a['cupo_sugerido'] ?? 0.0)));
    $rowsCount = count($rows);
    $avgRisk = $rowsCount > 0 ? round($riskTotal / $rowsCount, 2) : 0.0;
    $avgPromedioIngresado = $rowsCount > 0 ? round($promedioIngresadoTotal / $rowsCount, 2) : 0.0;

    $chartLabels = [];
    $chartValues = [];
    $riskValues = [];
    foreach (array_slice($rows, 0, 12) as $row) {
      $chartLabels[] = (string)($row['admin_nombre'] ?? '');
      $chartValues[] = round((float)($row['cupo_sugerido'] ?? 0.0), 2);
      $riskValues[] = round((float)($row['score_riesgo'] ?? 0.0), 2);
    }

    return [
      'rows' => $rows,
      'cards' => [
        'total_admins' => $rowsCount,
        'eligible_admins' => $eligible,
        'avg_risk' => $avgRisk,
        'avg_promedio_ingresado' => $avgPromedioIngresado,
        'total_cupo' => round($cupoTotal, 2),
        'total_giro_adicional' => round($giroAdicionalTotal, 2),
      ],
      'chart_labels' => $chartLabels,
      'chart_values' => $chartValues,
      'risk_values' => $riskValues,
    ];
  }

  /**
   * @return array<int,array{anio:int,mes:int}>
   */
  private function recentPeriods(int $year, int $month, int $count): array
  {
    $safeCount = max(1, min(36, $count));
    $y = $year;
    $m = $month;
    $periods = [];
    for ($i = 0; $i < $safeCount; $i++) {
      $periods[] = ['anio' => $y, 'mes' => $m];
      $m--;
      if ($m <= 0) {
        $m = 12;
        $y--;
      }
    }
    return $periods;
  }

  /**
   * @param array<int,float> $values
   */
  private function averageFloat(array $values): float
  {
    if ($values === []) {
      return 0.0;
    }
    $sum = 0.0;
    foreach ($values as $value) {
      $sum += (float)$value;
    }
    return $sum / max(1, count($values));
  }

  /**
   * @param array<int,float> $values
   */
  private function stddevFloat(array $values): float
  {
    if ($values === []) {
      return 0.0;
    }
    $avg = $this->averageFloat($values);
    $sum = 0.0;
    foreach ($values as $value) {
      $diff = ((float)$value - $avg);
      $sum += ($diff * $diff);
    }
    return sqrt($sum / max(1, count($values)));
  }

  private function extractDueDay(string $diaPago): int
  {
    if (preg_match('/\b([0-2]?[0-9]|3[0-1])\b/', $diaPago, $m) === 1) {
      $day = (int)($m[1] ?? 0);
      return max(1, min(31, $day));
    }
    return 0;
  }

  private function monthsBetweenNowAndEnd(string $fechaFin): int
  {
    $safe = trim($fechaFin);
    if ($safe === '') {
      return 0;
    }
    try {
      $now = new \DateTimeImmutable(date('Y-m-d'));
      $end = new \DateTimeImmutable($safe);
      if ($end < $now) {
        return 0;
      }
      $diff = $now->diff($end);
      $months = ((int)$diff->y * 12) + (int)$diff->m;
      if ((int)$diff->d > 0) {
        $months++;
      }
      return max(0, $months);
    } catch (Throwable) {
      return 0;
    }
  }

  private function resolvePlazoSugerido(int $monthsRemaining, int $tieneSiniestro): int
  {
    if ($tieneSiniestro === 1) {
      return 0;
    }
    // Regla comercial acordada: para administraciones no aplica n-1.
    // Se otorga maximo 3 meses solo si el contrato tiene vigencia superior a 3 meses.
    if ($monthsRemaining <= 3) {
      return 0;
    }
    return 3;
  }

  private function resolveGrowthTierPct(
    int $inmueblesNuevos,
    float $tier1Pct,
    float $tier2Pct,
    float $tier3Pct,
    float $tier4Pct
  ): float {
    $n = max(0, $inmueblesNuevos);
    if ($n <= 0) {
      return 0.0;
    }
    if ($n === 1) {
      return round(max(0.0, $tier1Pct), 2);
    }
    if ($n === 2) {
      return round(max(0.0, $tier2Pct), 2);
    }
    if ($n === 3) {
      return round(max(0.0, $tier3Pct), 2);
    }
    return round(max(0.0, $tier4Pct), 2);
  }

  private function resolveNotificationChannel(string $telefono, string $correo): string
  {
    if ($correo !== '') {
      return 'EMAIL';
    }
    if ($telefono !== '') {
      return 'WHATSAPP';
    }
    return 'SIN_CONTACTO';
  }

  /**
   * @param array<int,array<string,mixed>> $detailRows
   * @return array<int,string>
   */
  private function collectRawFieldNames(array $detailRows): array
  {
    $names = [];
    foreach ($detailRows as $detail) {
      $raw = $this->decodeRawDetail($detail);
      $rawAll = (array)($raw['raw_all'] ?? []);
      foreach ($rawAll as $key => $value) {
        $safe = trim((string)$key);
        if ($safe === '') {
          continue;
        }
        if (!isset($names[$safe])) {
          $names[$safe] = true;
        }
      }
    }
    return array_keys($names);
  }

  /**
   * @param array<int,array<string,mixed>> $detailRows
   * @return array{headers:array<int,string>,rows:array<int,array<int,string>>}
   */
  private function buildFullDetailExport(array $detailRows): array
  {
    $baseHeaders = [
      'inmueble_ref',
      'inmueble_key',
      'copropiedad_nombre',
      'tercero_nombre',
      'nit',
      'valor',
      'cuenta',
      'tipo_cuenta',
      'banco',
    ];
    $rawHeaders = $this->collectRawFieldNames($detailRows);
    $headers = array_merge($baseHeaders, $rawHeaders);
    $rows = [];

    foreach ($detailRows as $detail) {
      $raw = $this->decodeRawDetail($detail);
      $rawAll = (array)($raw['raw_all'] ?? []);
      $line = [
        trim((string)($detail['inmueble_ref'] ?? '')),
        trim((string)($detail['inmueble_key'] ?? '')),
        trim((string)($detail['copropiedad_nombre'] ?? '')),
        trim((string)($detail['tercero_nombre'] ?? '')),
        trim((string)($detail['nit'] ?? '')),
        number_format((float)($detail['valor'] ?? 0.0), 2, '.', ''),
        trim((string)($detail['cuenta'] ?? '')),
        trim((string)($detail['tipo_cuenta'] ?? '')),
        trim((string)($detail['banco'] ?? '')),
      ];
      foreach ($rawHeaders as $rawHeader) {
        $line[] = trim((string)($rawAll[$rawHeader] ?? ''));
      }
      $rows[] = $line;
    }

    return [
      'headers' => $headers,
      'rows' => $rows,
    ];
  }

  /**
   * @param array<string,mixed> $detail
   * @return array<string,mixed>
   */
  private function decodeRawDetail(array $detail): array
  {
    $rawJson = trim((string)($detail['raw_json'] ?? ''));
    if ($rawJson === '') {
      return [];
    }
    $decoded = json_decode($rawJson, true);
    return is_array($decoded) ? $decoded : [];
  }

  /**
   * @param array<string,mixed> $row
   * @return array{name:string,nit:string}
   */
  private function resolveBankIdentity(array $row): array
  {
    $name = trim((string)($row['copropiedad_nombre'] ?? ''));
    $terceroName = trim((string)($row['tercero_nombre'] ?? ''));
    $nit = preg_replace('/\D+/', '', (string)($row['nit'] ?? '')) ?? '';

    $raw = $this->decodeRawDetail($row);
    $rawAll = is_array($raw['raw_all'] ?? null) ? (array)$raw['raw_all'] : [];
    $rawBeneficiario = '';
    $rawNit = '';
    foreach ($rawAll as $rawKey => $rawValue) {
      $keyNorm = str_replace(' ', '', $this->normalizeText((string)$rawKey));
      $valueText = trim((string)$rawValue);
      if ($valueText === '') {
        continue;
      }
      if (
        $rawBeneficiario === ''
        && (str_contains($keyNorm, 'NOMBRETERCERO') || str_contains($keyNorm, 'BENEFICIARIO') || str_contains($keyNorm, 'TERCERO'))
      ) {
        $rawBeneficiario = $valueText;
      }
      if (
        $rawNit === ''
        && (str_contains($keyNorm, 'NIT') || str_contains($keyNorm, 'DOCUMENTO') || str_contains($keyNorm, 'IDENTIFICACION'))
      ) {
        $candidateNit = preg_replace('/\D+/', '', $valueText) ?? '';
        if ($candidateNit !== '') {
          $rawNit = $candidateNit;
        }
      }
    }

    if ($nit === '' && $rawNit !== '') {
      $nit = $rawNit;
    }

    if ($this->isGenericBankLabel($name)) {
      if ($terceroName !== '') {
        $name = $terceroName;
      }
      if ($rawBeneficiario !== '') {
        $name = $rawBeneficiario;
      }
    }
    if ($name === '' && $terceroName !== '') {
      $name = $terceroName;
    }
    if ($name === '' && $rawBeneficiario !== '') {
      $name = $rawBeneficiario;
    }
    if ($name === '' && $nit !== '') {
      $name = 'NIT ' . $nit;
    }

    return [
      'name' => trim($name),
      'nit' => $nit,
    ];
  }

  private function generateJelpitReference(string $nit, int $counter, array $usedReferences): string
  {
    $digits = preg_replace('/\D+/', '', $nit) ?? '';
    if ($digits !== '' && !isset($usedReferences[$digits])) {
      return $digits;
    }
    $base = 9000000 + max(1, $counter);
    $candidate = (string)$base;
    while (isset($usedReferences[$candidate])) {
      $base++;
      $candidate = (string)$base;
    }
    return $candidate;
  }

  private function incrementState(float $pct): string
  {
    if ($pct >= 20.0) {
      return 'alerta_alza';
    }
    if ($pct >= 8.0) {
      return 'revision';
    }
    if ($pct <= -20.0) {
      return 'alerta_baja';
    }
    return 'estable';
  }

  private function buildCoproKey(string $nit, string $copropiedad): string
  {
    $safeNit = preg_replace('/\D+/', '', $nit) ?? '';
    $safeName = $this->normalizeJoinKey($copropiedad);
    if ($safeNit !== '') {
      return 'NIT_' . $safeNit;
    }
    return $safeName;
  }

  private function normalizeJoinKey(string $value): string
  {
    $text = $this->normalizeText($value);
    $text = preg_replace('/[^A-Z0-9]+/', '', $text) ?? '';
    return substr($text, 0, 80);
  }

  private function normalizeText(string $value): string
  {
    $upper = strtoupper(trim($value));
    $upper = strtr($upper, [
      'Ã' => 'A',
      'Ã‰' => 'E',
      'Ã' => 'I',
      'Ã“' => 'O',
      'Ãš' => 'U',
      'Ãœ' => 'U',
      'Ã‘' => 'N',
      'ÃƒÂ' => 'A',
      'Ãƒâ€°' => 'E',
      'ÃƒÂ' => 'I',
      'Ãƒâ€œ' => 'O',
      'ÃƒÅ¡' => 'U',
      'ÃƒÅ“' => 'U',
      'Ãƒâ€˜' => 'N',
      '.' => '',
      ',' => '',
      ';' => '',
      ':' => '',
      '#' => '',
    ]);
    $upper = preg_replace('/\s+/', ' ', $upper) ?? '';
    return trim($upper);
  }

  private function parseNumeric(mixed $raw): float
  {
    $value = trim((string)$raw);
    if ($value === '') {
      return 0.0;
    }
    $negativeByParens = false;
    if (str_starts_with($value, '(') && str_ends_with($value, ')')) {
      $negativeByParens = true;
      $value = substr($value, 1, -1);
    }

    $value = str_replace(["\u{00A0}", ' '], '', $value);
    // remover símbolos/monedas/texto y conservar solo dígitos, separadores y signo
    $value = preg_replace('/[^0-9,\.\-\(\)]/u', '', $value) ?? $value;
    $hasComma = str_contains($value, ',');
    $hasDot = str_contains($value, '.');
    if ($hasComma && $hasDot) {
      $value = str_replace('.', '', $value);
      $value = str_replace(',', '.', $value);
    } elseif ($hasComma && !$hasDot) {
      $value = str_replace(',', '.', $value);
    } else {
      $parts = explode('.', $value);
      if (count($parts) > 2) {
        $decimal = array_pop($parts);
        $value = implode('', $parts) . '.' . $decimal;
      }
    }
    if (!is_numeric($value)) {
      return 0.0;
    }
    $number = (float)$value;
    return $negativeByParens ? -abs($number) : $number;
  }

  /**
   * @param array<int,array<string,mixed>> $rows
   * @return array<int,array<string,mixed>>
   */
  private function filterSummaryRows(array $rows, string $query, string $searchField = 'general'): array
  {
    $needle = strtoupper(trim($query));
    if ($needle === '') {
      return $rows;
    }
    return array_values(array_filter($rows, static function (array $row) use ($needle, $searchField): bool {
      $field = strtolower(trim((string)($searchField ?? 'general')));
      $haystack = '';
      if ($field === 'nit') {
        $haystack = strtoupper((string)($row['nit'] ?? ''));
      } elseif ($field === 'nombre') {
        $haystack = strtoupper((string)($row['copropiedad_nombre'] ?? ''));
      } else {
        $haystack = strtoupper(
          (string)($row['copropiedad_nombre'] ?? '')
          . ' '
          . (string)($row['nit'] ?? '')
          . ' '
          . (string)($row['copro_key'] ?? '')
        );
      }
      return str_contains($haystack, $needle);
    }));
  }

  /**
   * @param array<int,array<string,mixed>> $rows
   * @return array<int,array<string,mixed>>
   */
  private function filterSummaryRowsByExactName(array $rows, string $exactName): array
  {
    $needle = $this->normalizeText($exactName);
    if ($needle === '') {
      return $rows;
    }
    return array_values(array_filter($rows, fn(array $row): bool => $this->normalizeText((string)($row['copropiedad_nombre'] ?? '')) === $needle));
  }

  /**
   * @param array<int,array<string,mixed>> $rows
   * @return array<int,array<string,mixed>>
   */
  private function filterDetailRows(array $rows, string $query, string $searchField = 'general'): array
  {
    $needle = strtoupper(trim($query));
    if ($needle === '') {
      return $rows;
    }
    return array_values(array_filter($rows, function (array $row) use ($needle, $searchField): bool {
      $field = strtolower(trim($searchField));
      $raw = $this->decodeRawDetail($row);
      $rawAll = is_array($raw['raw_all'] ?? null) ? (array)$raw['raw_all'] : [];
      $barrioRaw = '';
      foreach ($rawAll as $k => $v) {
        $key = strtoupper(trim((string)$k));
        if (str_contains($key, 'BARRIO')) {
          $barrioRaw .= ' ' . trim((string)$v);
        }
      }
      $barrioRaw = trim($barrioRaw . ' ' . trim((string)($raw['barrio'] ?? '')));
      $direccion = trim((string)($raw['direccion'] ?? ''));

      if ($field === 'nit') {
        $haystack = strtoupper((string)($row['nit'] ?? ''));
      } elseif ($field === 'nombre') {
        $haystack = strtoupper(
          (string)($row['copropiedad_nombre'] ?? '')
          . ' '
          . (string)($row['tercero_nombre'] ?? '')
        );
      } elseif ($field === 'barrio') {
        $haystack = strtoupper($barrioRaw . ' ' . $direccion);
      } else {
        $haystack = strtoupper(
          (string)($row['inmueble_ref'] ?? '')
          . ' '
          . (string)($row['copropiedad_nombre'] ?? '')
          . ' '
          . (string)($row['tercero_nombre'] ?? '')
          . ' '
          . (string)($row['nit'] ?? '')
          . ' '
          . $barrioRaw
          . ' '
          . $direccion
        );
      }
      return str_contains($haystack, $needle);
    }));
  }

  /**
   * @param array<int,array<string,mixed>> $rows
   * @return array<int,array<string,mixed>>
   */
  private function filterDetailRowsByExactName(array $rows, string $exactName): array
  {
    $needle = $this->normalizeText($exactName);
    if ($needle === '') {
      return $rows;
    }
    return array_values(array_filter($rows, function (array $row) use ($needle): bool {
      $name1 = $this->normalizeText((string)($row['copropiedad_nombre'] ?? ''));
      $name2 = $this->normalizeText((string)($row['tercero_nombre'] ?? ''));
      return $name1 === $needle || $name2 === $needle;
    }));
  }

  /**
   * @param array<int,array<string,mixed>> $masterRows
   * @return array<string,bool>
   */
  private function resolveTargetNitsForName(string $selectedName, array $masterRows): array
  {
    $target = $this->normalizeText($selectedName);
    if ($target === '') {
      return [];
    }
    $nits = [];
    foreach ($masterRows as $mRow) {
      $name = $this->normalizeText((string)($mRow['nom_admin'] ?? ''));
      if ($name === '') {
        continue;
      }
      $match = $name === $target;
      if (!$match) {
        continue;
      }
      $nit = preg_replace('/\D+/', '', (string)($mRow['nit_admin'] ?? $mRow['nitaa_admon'] ?? '')) ?? '';
      if ($nit !== '') {
        $nits[$nit] = true;
      }
    }
    return $nits;
  }

  /**
   * @param array<int,array<string,mixed>> $summaryRows
   * @param array<int,array<string,mixed>> $detailRows
   * @return array<int,string>
   */
  private function extractCopropiedadNames(array $summaryRows, array $detailRows, array $masterRows = []): array
  {
    $namesByKey = [];
    $registerName = function (string $rawName) use (&$namesByKey): void {
      $name = trim($rawName);
      if ($name === '') {
        return;
      }
      $normalized = $this->normalizeText($name);
      if ($normalized === '') {
        return;
      }
      if (!isset($namesByKey[$normalized])) {
        $namesByKey[$normalized] = $name;
        return;
      }
      $current = (string)$namesByKey[$normalized];
      $scoreCurrent = strlen($current) + substr_count($current, ' ');
      $scoreIncoming = strlen($name) + substr_count($name, ' ');
      if ($scoreIncoming > $scoreCurrent) {
        $namesByKey[$normalized] = $name;
      }
    };

    foreach ($summaryRows as $row) {
      $registerName((string)($row['copropiedad_nombre'] ?? ''));
    }
    foreach ($detailRows as $row) {
      $registerName((string)($row['copropiedad_nombre'] ?? ''));
      $registerName((string)($row['tercero_nombre'] ?? ''));
    }
    foreach ($masterRows as $row) {
      $registerName((string)($row['nom_admin'] ?? ''));
    }
    $names = array_values($namesByKey);
    sort($names, SORT_NATURAL | SORT_FLAG_CASE);
    return $names;
  }

  /**
   * @return array<int,array<string,mixed>>
   */
  private function aggregateSummaryRowsYear(CopropiedadPagosRepository $repository, int $areaId, int $anio): array
  {
    $map = [];
    foreach (range(1, 12) as $mes) {
      $rows = $repository->summaryRows($areaId, $anio, $mes);
      foreach ($rows as $row) {
        $coproName = trim((string)($row['copropiedad_nombre'] ?? ''));
        $nit = trim((string)($row['nit'] ?? ''));
        $key = trim((string)($row['copro_key'] ?? $this->buildCoproKey($nit, $coproName)));
        if ($key === '') {
          continue;
        }
        if (!isset($map[$key])) {
          $map[$key] = [
            'copro_key' => $key,
            'copropiedad_nombre' => $coproName,
            'nit' => $nit,
            'total_giro' => 0.0,
            'inmuebles_count' => 0,
            'incremento_pct' => 0.0,
            'incremento_estado' => 'estable',
            'promedio_inmueble' => 0.0,
          ];
        }
        $map[$key]['total_giro'] = round((float)($map[$key]['total_giro'] ?? 0.0) + (float)($row['total_giro'] ?? 0.0), 2);
        $map[$key]['inmuebles_count'] = (int)($map[$key]['inmuebles_count'] ?? 0) + max(0, (int)($row['inmuebles_count'] ?? 0));
        if (trim((string)($map[$key]['copropiedad_nombre'] ?? '')) === '' && $coproName !== '') {
          $map[$key]['copropiedad_nombre'] = $coproName;
        }
        if (trim((string)($map[$key]['nit'] ?? '')) === '' && $nit !== '') {
          $map[$key]['nit'] = $nit;
        }
      }
    }
    $rowsOut = array_values($map);
    foreach ($rowsOut as &$rowOut) {
      $inm = max(0, (int)($rowOut['inmuebles_count'] ?? 0));
      $tot = (float)($rowOut['total_giro'] ?? 0.0);
      $rowOut['promedio_inmueble'] = $inm > 0 ? round($tot / $inm, 2) : 0.0;
    }
    unset($rowOut);
    usort($rowsOut, static fn(array $a, array $b): int => strcmp((string)($a['copropiedad_nombre'] ?? ''), (string)($b['copropiedad_nombre'] ?? '')));
    return $rowsOut;
  }

  /**
   * @return array<int,array<string,mixed>>
   */
  private function aggregateDetailRowsYear(CopropiedadPagosRepository $repository, int $areaId, int $anio, string $sourceType): array
  {
    $rows = [];
    foreach (range(1, 12) as $mes) {
      $monthRows = $repository->detailRowsBySource($areaId, $anio, $mes, $sourceType);
      foreach ($monthRows as $monthRow) {
        $rows[] = $monthRow;
      }
    }
    return $rows;
  }

  /**
   * @param array<int,array<string,mixed>> $rows
   * @return array<int,array<string,mixed>>
   */
  private function filterBankAuditRows(array $rows, string $selectedCoproNombre, string $searchQuery, string $searchField): array
  {
    $filtered = $rows;
    $exactName = $this->normalizeText($selectedCoproNombre);
    if ($exactName !== '') {
      $filtered = array_values(array_filter($filtered, function (array $row) use ($exactName): bool {
        $rowName = $this->normalizeText((string)($row['copropiedad_nombre'] ?? ''));
        return $rowName === $exactName;
      }));
    } elseif (trim($searchQuery) !== '') {
      $needle = strtoupper(trim($searchQuery));
      $field = strtolower(trim($searchField));
      $filtered = array_values(array_filter($filtered, static function (array $row) use ($needle, $field): bool {
        $haystack = $field === 'nit'
          ? strtoupper((string)($row['nit'] ?? ''))
          : strtoupper((string)($row['copropiedad_nombre'] ?? ''));
        return str_contains($haystack, $needle);
      }));
    }
    return $filtered;
  }

  private function fuzzyNameMatch(string $needleNorm, string $candidateNorm): bool
  {
    $needle = trim($needleNorm);
    $candidate = trim($candidateNorm);
    if ($needle === '' || $candidate === '') {
      return false;
    }
    $stop = [
      'CENTRO',
      'COMERCIAL',
      'CONJUNTO',
      'RESIDENCIAL',
      'EDIFICIO',
      'PROPIEDAD',
      'HORIZONTAL',
      'TORRE',
      'TORRES',
      'LA',
      'EL',
      'DE',
      'DEL',
      'Y',
      'PH',
    ];
    $tokenize = static function (string $text) use ($stop): array {
      $parts = preg_split('/\s+/', trim($text)) ?: [];
      $tokens = [];
      foreach ($parts as $p) {
        $t = trim((string)$p);
        if ($t === '' || strlen($t) < 3 || in_array($t, $stop, true)) {
          continue;
        }
        $tokens[$t] = true;
      }
      return array_keys($tokens);
    };
    $needleTokens = $tokenize($needle);
    $candidateTokens = $tokenize($candidate);
    if ($needleTokens === [] || $candidateTokens === []) {
      return false;
    }
    $hits = 0;
    $candidateSet = array_fill_keys($candidateTokens, true);
    foreach ($needleTokens as $token) {
      if (isset($candidateSet[$token])) {
        $hits++;
      }
    }
    return $hits >= 2;
  }

  /**
   * @param array<int,array<string,mixed>> $rows
   * @return array<string,mixed>
   */
  private function buildBankAuditCards(array $rows): array
  {
    $totalCausado = 0.0;
    $totalGirado = 0.0;
    $totalExitoso = 0.0;
    foreach ($rows as $row) {
      $totalCausado += (float)($row['causado'] ?? 0.0);
      $totalGirado += (float)($row['girado_banco'] ?? 0.0);
      $totalExitoso += (float)($row['pagado_exitoso'] ?? 0.0);
    }
    return [
      'total_causado' => round($totalCausado, 2),
      'total_girado_banco' => round($totalGirado, 2),
      'total_pagado_exitoso' => round($totalExitoso, 2),
      'total_diferencia' => round($totalCausado - $totalExitoso, 2),
      'copropiedades' => count($rows),
    ];
  }

  /**
   * @param array<int,array<string,mixed>> $rows
   * @return array<string,mixed>
   */
  private function buildPrincipalStats(array $rows): array
  {
    $values = [];
    foreach ($rows as $row) {
      $value = round((float)($row['total_giro'] ?? 0.0), 2);
      if ($value > 0.0) {
        $values[] = $value;
      }
    }
    sort($values, SORT_NUMERIC);
    $count = count($values);
    $total = $count > 0 ? round((float)array_sum($values), 2) : 0.0;
    $avg = $count > 0 ? round($total / $count, 2) : 0.0;
    $median = 0.0;
    if ($count > 0) {
      $mid = intdiv($count, 2);
      $median = ($count % 2 === 1)
        ? (float)$values[$mid]
        : round((((float)$values[$mid - 1]) + ((float)$values[$mid])) / 2.0, 2);
    }
    $variance = 0.0;
    if ($count > 1) {
      foreach ($values as $v) {
        $variance += (($v - $avg) ** 2);
      }
      $variance /= $count;
    }
    $stddev = round(sqrt(max(0.0, $variance)), 2);
    $low = 0;
    $normal = 0;
    $high = 0;
    if ($count > 0) {
      if ($stddev <= 0.0) {
        $normal = $count;
      } else {
        $lower = $avg - $stddev;
        $upper = $avg + $stddev;
        foreach ($values as $v) {
          if ($v < $lower) {
            $low++;
          } elseif ($v > $upper) {
            $high++;
          } else {
            $normal++;
          }
        }
      }
    }

    return [
      'count_active' => $count,
      'total_paid' => $total,
      'avg_paid' => $avg,
      'median_paid' => round($median, 2),
      'stddev_paid' => $stddev,
      'sigma_low' => $low,
      'sigma_normal' => $normal,
      'sigma_high' => $high,
    ];
  }

  /**
   * @return array<int,array<string,mixed>>
   */
  private function buildCoproMonthlyTraceRows(
    CopropiedadPagosRepository $repository,
    int $areaId,
    int $anio,
    string $selectedName,
    array $targetNits = []
  ): array {
    $nameNorm = $this->normalizeText($selectedName);
    if ($nameNorm === '' && $targetNits === []) {
      return [];
    }

    $targetNitSet = [];
    foreach ($targetNits as $nit) {
      $cleanNit = preg_replace('/\D+/', '', (string)$nit) ?? '';
      if ($cleanNit !== '') {
        $targetNitSet[$cleanNit] = true;
      }
    }

    $rows = [];
    foreach (range(1, 12) as $mes) {
      $causado = 0.0;
      $girado = 0.0;
      $pagadoExitoso = 0.0;
      $txTotal = 0;
      $txOk = 0;

      $summaryRows = $repository->summaryRows($areaId, $anio, $mes);
      foreach ($summaryRows as $sRow) {
        $sName = $this->normalizeText((string)($sRow['copropiedad_nombre'] ?? ''));
        $sNit = preg_replace('/\D+/', '', (string)($sRow['nit'] ?? '')) ?? '';
        $nameMatch = $nameNorm !== '' && ($sName === $nameNorm || str_contains($sName, $nameNorm) || str_contains($nameNorm, $sName));
        $nitMatch = $sNit !== '' && isset($targetNitSet[$sNit]);
        if ($targetNitSet !== []) {
          $nameMatch = false;
        }
        if (!$nameMatch && !$nitMatch) {
          continue;
        }
        $causado += (float)($sRow['total_giro'] ?? 0.0);
      }

      $bankRows = $repository->detailRowsBySource($areaId, $anio, $mes, 'banco_caja_social');
      foreach ($bankRows as $bRow) {
        $bankIdentity = $this->resolveBankIdentity($bRow);
        $bName = $this->normalizeText((string)($bankIdentity['name'] ?? ''));
        $bNit = preg_replace('/\D+/', '', (string)($bankIdentity['nit'] ?? '')) ?? '';
        $nameMatch = $nameNorm !== '' && ($bName === $nameNorm || str_contains($bName, $nameNorm) || str_contains($nameNorm, $bName));
        $nitMatch = $bNit !== '' && isset($targetNitSet[$bNit]);
        if ($targetNitSet !== []) {
          $nameMatch = false;
        }
        if (!$nameMatch && !$nitMatch) {
          continue;
        }
        $value = (float)($bRow['valor'] ?? 0.0);
        $girado += $value;
        $txTotal++;
        $raw = json_decode((string)($bRow['raw_json'] ?? ''), true);
        $raw = is_array($raw) ? $raw : [];
        $estado = trim((string)($raw['estado_transferencia'] ?? ''));
        $isSuccess = ((int)($raw['is_success'] ?? 0) === 1) || $this->isBankSuccessStatus($estado);
        if ($isSuccess) {
          $pagadoExitoso += $value;
          $txOk++;
        }
      }

      $causado = round($causado, 2);
      $girado = round($girado, 2);
      $pagadoExitoso = round($pagadoExitoso, 2);
      $saldo = round($causado - $pagadoExitoso, 2);
      $estado = 'SIN MOVIMIENTO';
      if ($causado > 0.0 && abs($saldo) <= 0.009) {
        $estado = 'CONCILIADO';
      } elseif ($causado > 0.0 && $pagadoExitoso > 0.0 && $saldo > 0.009) {
        $estado = 'PARCIAL';
      } elseif ($causado > 0.0 && $pagadoExitoso > 0.0 && $saldo < -0.009) {
        $estado = 'SOBREGIRO';
      } elseif ($causado > 0.0 && $txTotal === 0) {
        $estado = 'PENDIENTE BANCO';
      } elseif ($causado <= 0.0 && $pagadoExitoso > 0.0) {
        $estado = 'BANCO SIN CAUSACION';
      }

      $rows[] = [
        'mes' => $mes,
        'total_transfer' => $causado,
        'total_copropiedades' => 1,
        'total_inmuebles' => $txTotal,
        'causado' => $causado,
        'girado_banco' => $girado,
        'pagado_exitoso' => $pagadoExitoso,
        'saldo' => $saldo,
        'tx_total' => $txTotal,
        'tx_exitosas' => $txOk,
        'estado' => $estado,
      ];
    }
    return $rows;
  }

  private function isGenericBankLabel(string $name): bool
  {
    $n = strtoupper(trim($name));
    if ($n === '') {
      return true;
    }
    return str_starts_with($n, 'REF ')
      || str_starts_with($n, 'NIT ')
      || str_starts_with($n, 'PAGO BANCO FILA')
      || str_starts_with($n, 'SIN IDENTIFICAR')
      || str_starts_with($n, 'PAGO ADMON');
  }

  /**
   * @param array<int,array<string,mixed>> $summaryRows
   * @param array<int,array<string,mixed>> $bankDetailRows
   * @return array{rows:array<int,array<string,mixed>>,cards:array<string,mixed>}
   */
  private function buildBankAuditRows(array $summaryRows, array $bankDetailRows): array
  {
    $causadoMap = [];
    foreach ($summaryRows as $row) {
      $key = (string)($row['copro_key'] ?? '');
      if ($key === '') {
        $key = $this->buildCoproKey((string)($row['nit'] ?? ''), (string)($row['copropiedad_nombre'] ?? ''));
      }
      if ($key === '') {
        continue;
      }
      $causadoMap[$key] = [
        'copro_key' => $key,
        'copropiedad_nombre' => trim((string)($row['copropiedad_nombre'] ?? '')),
        'nit' => trim((string)($row['nit'] ?? '')),
        'causado' => round((float)($row['total_giro'] ?? 0.0), 2),
      ];
    }

    $bankMap = [];
    foreach ($bankDetailRows as $row) {
      $bankIdentity = $this->resolveBankIdentity($row);
      $name = trim((string)($bankIdentity['name'] ?? ''));
      $nit = trim((string)($bankIdentity['nit'] ?? ''));
      $key = $this->buildCoproKey($nit, $name);
      if ($key === '') {
        continue;
      }
      if (!isset($bankMap[$key])) {
        $bankMap[$key] = [
          'copro_key' => $key,
          'copropiedad_nombre' => $name,
          'nit' => $nit,
          'girado_banco' => 0.0,
          'pagado_exitoso' => 0.0,
          'tx_total' => 0,
          'tx_exitosas' => 0,
          'ultima_fecha_pago' => '',
        ];
      }
      $valor = round((float)($row['valor'] ?? 0.0), 2);
      $bankMap[$key]['girado_banco'] += $valor;
      $bankMap[$key]['tx_total']++;

      $raw = json_decode((string)($row['raw_json'] ?? ''), true);
      $raw = is_array($raw) ? $raw : [];
      $estado = trim((string)($raw['estado_transferencia'] ?? ''));
      $fechaPago = trim((string)($raw['fecha_pago'] ?? ''));
      $isSuccess = ((int)($raw['is_success'] ?? 0) === 1) || $this->isBankSuccessStatus($estado);
      if ($isSuccess) {
        $bankMap[$key]['pagado_exitoso'] += $valor;
        $bankMap[$key]['tx_exitosas']++;
      }
      if ($fechaPago !== '') {
        if ($bankMap[$key]['ultima_fecha_pago'] === '' || strcmp($fechaPago, (string)$bankMap[$key]['ultima_fecha_pago']) > 0) {
          $bankMap[$key]['ultima_fecha_pago'] = $fechaPago;
        }
      }
      if ($bankMap[$key]['copropiedad_nombre'] === '' && $name !== '') {
        $bankMap[$key]['copropiedad_nombre'] = $name;
      }
      if ($bankMap[$key]['nit'] === '' && $nit !== '') {
        $bankMap[$key]['nit'] = $nit;
      }
    }

    $allKeys = array_values(array_unique(array_merge(array_keys($causadoMap), array_keys($bankMap))));
    $rows = [];
    $totalCausado = 0.0;
    $totalPagadoExitoso = 0.0;
    $totalGiradoBanco = 0.0;
    foreach ($allKeys as $key) {
      $causadoRow = (array)($causadoMap[$key] ?? []);
      $bankRow = (array)($bankMap[$key] ?? []);
      $causado = round((float)($causadoRow['causado'] ?? 0.0), 2);
      $giradoBanco = round((float)($bankRow['girado_banco'] ?? 0.0), 2);
      $pagadoExitoso = round((float)($bankRow['pagado_exitoso'] ?? 0.0), 2);
      $diff = round($causado - $pagadoExitoso, 2);
      $txTotal = (int)($bankRow['tx_total'] ?? 0);
      $txExitosas = (int)($bankRow['tx_exitosas'] ?? 0);
      $hasCausado = $causado > 0.009;
      $hasBanco = $giradoBanco > 0.009 || $txTotal > 0;
      $estado = 'SIN MOVIMIENTO';
      $observacion = 'Sin causacion ni movimientos banco.';
      if ($hasCausado && !$hasBanco) {
        $estado = 'PENDIENTE BANCO';
        $observacion = 'Existe causacion SIMI, pero no hay archivo/movimientos de banco.';
      } elseif ($hasCausado && $hasBanco && $txExitosas === 0) {
        $estado = 'NO EXITOSA';
        $observacion = 'Hay movimientos de banco, pero ninguna transaccion EXITOSA.';
      } elseif ($hasCausado && $pagadoExitoso > 0.0) {
        if (abs($diff) <= 0.009) {
          $estado = 'CONCILIADO';
          $observacion = 'Causado SIMI coincide con pagado exitoso banco.';
        } elseif ($diff > 0) {
          $estado = 'PARCIAL';
          $observacion = 'Pagado exitoso menor al causado.';
        } else {
          $estado = 'SOBREGIRO';
          $observacion = 'Pagado exitoso mayor al causado.';
        }
      } elseif (!$hasCausado && $hasBanco) {
        if ($txExitosas > 0) {
          $estado = 'BANCO SIN CAUSACION';
          $observacion = 'Banco reporta exitoso, pero no existe causacion SIMI en el periodo.';
        } else {
          $estado = 'SIN CRUCE';
          $observacion = 'Movimientos banco sin exito y sin causacion; revisar mapeo/archivo.';
        }
      }
      $rows[] = [
        'copro_key' => $key,
        'copropiedad_nombre' => (string)($causadoRow['copropiedad_nombre'] ?? $bankRow['copropiedad_nombre'] ?? ''),
        'nit' => (string)($causadoRow['nit'] ?? $bankRow['nit'] ?? ''),
        'causado' => $causado,
        'girado_banco' => $giradoBanco,
        'pagado_exitoso' => $pagadoExitoso,
        'diferencia' => $diff,
        'estado' => $estado,
        'observacion' => $observacion,
        'tx_total' => $txTotal,
        'tx_exitosas' => $txExitosas,
        'ultima_fecha_pago' => (string)($bankRow['ultima_fecha_pago'] ?? ''),
      ];
      $totalCausado += $causado;
      $totalPagadoExitoso += $pagadoExitoso;
      $totalGiradoBanco += $giradoBanco;
    }

    usort($rows, static fn(array $a, array $b): int => strcmp((string)($a['copropiedad_nombre'] ?? ''), (string)($b['copropiedad_nombre'] ?? '')));
    return [
      'rows' => $rows,
      'cards' => [
        'total_causado' => round($totalCausado, 2),
        'total_girado_banco' => round($totalGiradoBanco, 2),
        'total_pagado_exitoso' => round($totalPagadoExitoso, 2),
        'total_diferencia' => round($totalCausado - $totalPagadoExitoso, 2),
        'copropiedades' => count($rows),
      ],
    ];
  }

  /**
   * @return array<int,array<string,mixed>>
   */
  private function buildBankMonthlyOverviewRows(CopropiedadPagosRepository $repository, int $areaId, int $anio): array
  {
    $rows = [];
    foreach (range(1, 12) as $mes) {
      $summaryRows = $repository->summaryRows($areaId, $anio, $mes);
      $bankRows = $repository->detailRowsBySource($areaId, $anio, $mes, 'banco_caja_social');
      $audit = $this->buildBankAuditRows($summaryRows, $bankRows);
      $cards = (array)($audit['cards'] ?? []);
      $txTotal = 0;
      $txExitosas = 0;
      foreach ($bankRows as $bankRow) {
        $txTotal++;
        $raw = json_decode((string)($bankRow['raw_json'] ?? ''), true);
        $raw = is_array($raw) ? $raw : [];
        $estado = trim((string)($raw['estado_transferencia'] ?? ''));
        $isSuccess = ((int)($raw['is_success'] ?? 0) === 1) || $this->isBankSuccessStatus($estado);
        if ($isSuccess) {
          $txExitosas++;
        }
      }
      $rows[] = [
        'mes' => $mes,
        'causado' => round((float)($cards['total_causado'] ?? 0.0), 2),
        'girado_banco' => round((float)($cards['total_girado_banco'] ?? 0.0), 2),
        'pagado_exitoso' => round((float)($cards['total_pagado_exitoso'] ?? 0.0), 2),
        'diferencia' => round((float)($cards['total_diferencia'] ?? 0.0), 2),
        'copropiedades' => (int)($cards['copropiedades'] ?? 0),
        'tx_total' => $txTotal,
        'tx_exitosas' => $txExitosas,
        'archivo_subido' => $txTotal > 0 ? 1 : 0,
      ];
    }
    return $rows;
  }

  /**
   * @return array<int,array<string,mixed>>
   */
  private function buildBankCopropiedadHistoryRows(CopropiedadPagosRepository $repository, int $areaId, string $coproKey, int $selectedYear, int $yearsBack = 3): array
  {
    $targetKey = trim($coproKey);
    if ($targetKey === '') {
      return [];
    }
    $years = [];
    for ($i = max(1, $yearsBack); $i >= 1; $i--) {
      $years[] = $selectedYear - ($i - 1);
    }
    $rows = [];
    foreach ($years as $year) {
      foreach (range(1, 12) as $mes) {
        $detailRows = $repository->detailRowsBySource($areaId, $year, $mes, 'banco_caja_social');
        $total = 0.0;
        $count = 0;
        foreach ($detailRows as $row) {
          $bankIdentity = $this->resolveBankIdentity($row);
          $name = trim((string)($bankIdentity['name'] ?? ''));
          $nit = trim((string)($bankIdentity['nit'] ?? ''));
          $rowKey = $this->buildCoproKey($nit, $name);
          if ($rowKey !== $targetKey) {
            continue;
          }
          $total += (float)($row['valor'] ?? 0.0);
          $count++;
        }
        if ($total <= 0.0 && $count === 0) {
          continue;
        }
        $rows[] = [
          'anio' => $year,
          'mes' => $mes,
          'total_giro' => round($total, 2),
          'inmuebles_count' => $count,
          'promedio_inmueble' => $count > 0 ? round($total / $count, 2) : 0.0,
        ];
      }
    }
    usort($rows, static function (array $a, array $b): int {
      $ay = (int)($a['anio'] ?? 0);
      $by = (int)($b['anio'] ?? 0);
      if ($ay === $by) {
        return (int)($a['mes'] ?? 0) <=> (int)($b['mes'] ?? 0);
      }
      return $ay <=> $by;
    });
    return $rows;
  }

  /**
   * @param array<int,array<string,mixed>> $historyRows
   * @return array{labels:array<int,string>,datasets:array<int,array<string,mixed>>}
   */
  private function buildAnnualCompareSeries(array $historyRows, int $selectedYear, int $yearsBack = 3): array
  {
    $labels = [];
    foreach (range(1, 12) as $m) {
      $labels[] = (string)(self::MONTH_NAMES[$m] ?? ('Mes ' . $m));
    }
    $years = [];
    for ($i = max(1, $yearsBack); $i >= 1; $i--) {
      $years[] = $selectedYear - ($i - 1);
    }
    $map = [];
    foreach ($historyRows as $row) {
      $y = (int)($row['anio'] ?? 0);
      $m = (int)($row['mes'] ?? 0);
      if ($m < 1 || $m > 12) {
        continue;
      }
      if (!isset($map[$y])) {
        $map[$y] = array_fill(1, 12, 0.0);
      }
      $map[$y][$m] = round((float)($row['total_giro'] ?? 0.0), 2);
    }

    $palette = ['#0d6efd', '#20c997', '#fd7e14', '#6f42c1', '#198754'];
    $datasets = [];
    foreach ($years as $idx => $year) {
      $series = $map[$year] ?? array_fill(1, 12, 0.0);
      $datasets[] = [
        'label' => (string)$year,
        'data' => array_values($series),
        'borderColor' => $palette[$idx % count($palette)],
        'backgroundColor' => $palette[$idx % count($palette)],
      ];
    }

    return [
      'labels' => $labels,
      'datasets' => $datasets,
    ];
  }

  /**
   * @return array{rows:array<int,array<string,mixed>>,cards:array<string,mixed>}
   */
  private function buildBankGerencialTraceabilityRows(CopropiedadPagosRepository $repository, int $areaId, int $anio): array
  {
    $map = [];
    $totalAnual = 0.0;
    $totalTx = 0;
    $totalTxExitosas = 0;
    $totalCausadoAnual = 0.0;
    $totalPagadoExitosoAnual = 0.0;

    foreach (range(1, 12) as $mes) {
      $summaryRows = $repository->summaryRows($areaId, $anio, $mes);
      foreach ($summaryRows as $sRow) {
        $nombre = trim((string)($sRow['copropiedad_nombre'] ?? ''));
        $nit = trim((string)($sRow['nit'] ?? ''));
        $key = trim((string)($sRow['copro_key'] ?? $this->buildCoproKey($nit, $nombre)));
        if ($key === '') {
          continue;
        }
        if (!isset($map[$key])) {
          $meses = [];
          foreach (range(1, 12) as $m) {
            $meses[$m] = 0.0;
          }
          $map[$key] = [
            'copro_key' => $key,
            'copropiedad_nombre' => $nombre !== '' ? $nombre : 'SIN IDENTIFICAR',
            'nit' => $nit,
            'meses' => $meses,
            'total_anual' => 0.0,
            'causado_anual' => 0.0,
            'pagado_exitoso_anual' => 0.0,
            'saldo_anual' => 0.0,
            'estado_conciliacion' => 'SIN MOVIMIENTO',
            'tx_total' => 0,
            'tx_exitosas' => 0,
            'ultima_fecha_pago' => '',
          ];
        }
        $causadoMes = round((float)($sRow['total_giro'] ?? 0.0), 2);
        $map[$key]['causado_anual'] = round((float)($map[$key]['causado_anual'] ?? 0.0) + $causadoMes, 2);
        if (trim((string)($map[$key]['copropiedad_nombre'] ?? '')) === '' && $nombre !== '') {
          $map[$key]['copropiedad_nombre'] = $nombre;
        }
        if (trim((string)($map[$key]['nit'] ?? '')) === '' && $nit !== '') {
          $map[$key]['nit'] = $nit;
        }
      }

      $bankRows = $repository->detailRowsBySource($areaId, $anio, $mes, 'banco_caja_social');
      foreach ($bankRows as $row) {
        $bankIdentity = $this->resolveBankIdentity($row);
        $nombre = trim((string)($bankIdentity['name'] ?? ''));
        $nit = trim((string)($bankIdentity['nit'] ?? ''));
        $key = $this->buildCoproKey($nit, $nombre);
        if ($key === '') {
          $fallback = trim((string)($row['inmueble_ref'] ?? ''));
          if ($fallback === '') {
            $fallback = trim((string)($row['cuenta'] ?? ''));
          }
          if ($fallback === '') {
            $fallback = 'SIN IDENTIFICAR';
          }
          $key = 'FALLBACK::' . $this->normalizeJoinKey($fallback);
          if ($nombre === '') {
            $nombre = 'SIN IDENTIFICAR (' . $fallback . ')';
          }
        }

        if (!isset($map[$key])) {
          $meses = [];
          foreach (range(1, 12) as $m) {
            $meses[$m] = 0.0;
          }
          $map[$key] = [
            'copro_key' => $key,
            'copropiedad_nombre' => $nombre !== '' ? $nombre : 'SIN IDENTIFICAR',
            'nit' => $nit,
            'meses' => $meses,
            'total_anual' => 0.0,
            'causado_anual' => 0.0,
            'pagado_exitoso_anual' => 0.0,
            'saldo_anual' => 0.0,
            'estado_conciliacion' => 'SIN MOVIMIENTO',
            'tx_total' => 0,
            'tx_exitosas' => 0,
            'ultima_fecha_pago' => '',
          ];
        }

        $valor = round((float)($row['valor'] ?? 0.0), 2);
        $map[$key]['meses'][$mes] = round((float)($map[$key]['meses'][$mes] ?? 0.0) + $valor, 2);
        $map[$key]['total_anual'] = round((float)($map[$key]['total_anual'] ?? 0.0) + $valor, 2);
        $map[$key]['tx_total'] = (int)($map[$key]['tx_total'] ?? 0) + 1;

        $raw = json_decode((string)($row['raw_json'] ?? ''), true);
        $raw = is_array($raw) ? $raw : [];
        $estado = trim((string)($raw['estado_transferencia'] ?? ''));
        $fechaPago = trim((string)($raw['fecha_pago'] ?? ''));
        $isSuccess = ((int)($raw['is_success'] ?? 0) === 1) || $this->isBankSuccessStatus($estado);
        if ($isSuccess) {
          $map[$key]['tx_exitosas'] = (int)($map[$key]['tx_exitosas'] ?? 0) + 1;
          $map[$key]['pagado_exitoso_anual'] = round((float)($map[$key]['pagado_exitoso_anual'] ?? 0.0) + $valor, 2);
        }
        if ($fechaPago !== '') {
          $currentDate = trim((string)($map[$key]['ultima_fecha_pago'] ?? ''));
          if ($currentDate === '' || strcmp($fechaPago, $currentDate) > 0) {
            $map[$key]['ultima_fecha_pago'] = $fechaPago;
          }
        }

        $totalAnual += $valor;
        $totalTx++;
        if ($isSuccess) {
          $totalTxExitosas++;
        }
      }
    }

    $rows = array_values($map);
    foreach ($rows as &$row) {
      $causado = round((float)($row['causado_anual'] ?? 0.0), 2);
      $pagado = round((float)($row['pagado_exitoso_anual'] ?? 0.0), 2);
      $saldo = round($causado - $pagado, 2);
      $txTotal = (int)($row['tx_total'] ?? 0);
      $txOk = (int)($row['tx_exitosas'] ?? 0);
      $estado = 'SIN MOVIMIENTO';
      if ($causado > 0.0 && $pagado > 0.0 && abs($saldo) <= 0.009) {
        $estado = 'CONCILIADO';
      } elseif ($causado > 0.0 && $pagado > 0.0 && $saldo > 0.009) {
        $estado = 'PARCIAL';
      } elseif ($causado > 0.0 && $pagado > 0.0 && $saldo < -0.009) {
        $estado = 'SOBREGIRO';
      } elseif ($causado > 0.0 && $pagado <= 0.0 && $txTotal === 0) {
        $estado = 'PENDIENTE BANCO';
      } elseif ($causado > 0.0 && $txTotal > 0 && $txOk === 0) {
        $estado = 'NO EXITOSA';
      } elseif ($causado <= 0.0 && $pagado > 0.0) {
        $estado = 'BANCO SIN CAUSACION';
      }
      $row['saldo_anual'] = $saldo;
      $row['estado_conciliacion'] = $estado;
      $totalCausadoAnual += $causado;
      $totalPagadoExitosoAnual += $pagado;
    }
    unset($row);

    usort($rows, static fn(array $a, array $b): int => ((float)($b['total_anual'] ?? 0.0)) <=> ((float)($a['total_anual'] ?? 0.0)));

    return [
      'rows' => $rows,
      'cards' => [
        'copropiedades' => count($rows),
        'total_anual' => round($totalAnual, 2),
        'total_causado_anual' => round($totalCausadoAnual, 2),
        'total_pagado_exitoso_anual' => round($totalPagadoExitosoAnual, 2),
        'total_saldo_anual' => round($totalCausadoAnual - $totalPagadoExitosoAnual, 2),
        'tx_total' => $totalTx,
        'tx_exitosas' => $totalTxExitosas,
      ],
    ];
  }

  /**
   * @param array<int,array<string,mixed>> $summaryRows
   * @return array<string,mixed>
   */
  private function buildSummaryCards(array $summaryRows): array
  {
    $totalTransfer = 0.0;
    $totalCopropiedades = count($summaryRows);
    $totalInmuebles = 0;
    $alertaAlza = 0;
    $revision = 0;
    $alertaBaja = 0;

    foreach ($summaryRows as $row) {
      $totalTransfer += (float)($row['total_giro'] ?? 0.0);
      $totalInmuebles += (int)($row['inmuebles_count'] ?? 0);
      $state = (string)($row['incremento_estado'] ?? 'sin_base');
      if ($state === 'alerta_alza') {
        $alertaAlza++;
      } elseif ($state === 'revision') {
        $revision++;
      } elseif ($state === 'alerta_baja') {
        $alertaBaja++;
      }
    }

    $promedioCopro = $totalCopropiedades > 0 ? ($totalTransfer / $totalCopropiedades) : 0.0;
    $promedioInmueble = $totalInmuebles > 0 ? ($totalTransfer / $totalInmuebles) : 0.0;

    return [
      'total_transfer' => round($totalTransfer, 2),
      'total_copropiedades' => $totalCopropiedades,
      'total_inmuebles' => $totalInmuebles,
      'promedio_copropiedad' => round($promedioCopro, 2),
      'promedio_inmueble' => round($promedioInmueble, 2),
      'alerta_alza' => $alertaAlza,
      'revision' => $revision,
      'alerta_baja' => $alertaBaja,
    ];
  }

  /**
   * @param array<int,array<string,mixed>> $summaryRows
   * @return array<int,array<string,mixed>>
   */
  private function topDifferencesByAmount(array $summaryRows, int $limit = 12): array
  {
    $safeLimit = max(1, min(30, $limit));
    $rows = $summaryRows;
    usort($rows, static fn(array $a, array $b): int => ((float)($b['total_giro'] ?? 0.0)) <=> ((float)($a['total_giro'] ?? 0.0)));
    return array_slice($rows, 0, $safeLimit);
  }

  /**
   * @param array<int,array<string,mixed>> $areas
   */
  private function findAreaIdByName(array $areas, string $needle): int
  {
    $safeNeedle = $this->normalizeText($needle);
    foreach ($areas as $area) {
      $name = $this->normalizeText((string)($area['nombre'] ?? ''));
      if ($name !== '' && str_contains($name, $safeNeedle)) {
        return max(0, (int)($area['id'] ?? 0));
      }
    }
    return 0;
  }

  /**
   * @param array<int,array<string,mixed>> $areas
   */
  private function findAreaNameById(array $areas, int $id): string
  {
    foreach ($areas as $area) {
      if ((int)($area['id'] ?? 0) === $id) {
        return trim((string)($area['nombre'] ?? ''));
      }
    }
    return '';
  }

  private function monthName(int $month): string
  {
    $safeMonth = max(1, min(12, $month));
    return (string)(self::MONTH_NAMES[$safeMonth] ?? ('Mes ' . $safeMonth));
  }

  private function currentActorLabel(): string
  {
    $auth = $_SESSION['cartera_auth'] ?? null;
    if (is_array($auth)) {
      $nombre = trim((string)($auth['nombre'] ?? ''));
      $user = trim((string)($auth['user'] ?? ''));
      if ($nombre !== '' && $user !== '') {
        return $nombre . ' (' . $user . ')';
      }
      if ($nombre !== '') {
        return $nombre;
      }
      if ($user !== '') {
        return $user;
      }
    }
    return 'sistema';
  }
}



