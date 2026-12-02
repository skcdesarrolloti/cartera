<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Infrastructure\Database;
use App\Repositories\AreaRepository;
use App\Repositories\AuditoriaFacturacionRepository;
use App\Services\CsvResponseService;
use App\Services\ExcelResponseService;
use App\Services\ExcelLegacyConversionService;
use App\Services\RequestContextService;
use App\Services\UploadValidationService;
use App\Services\XlsxReaderService;
use RuntimeException;
use Throwable;

final class AuditoriaFacturacionController
{
  /**
   * @var array<string,array{label:string,role:string,hint:string}>
   */
  private const SOURCE_CONFIG = [
    'arrendatarios_1380' => [
      'label' => '1380 Arrendatarios',
      'role' => 'arrendatario',
      'hint' => 'Obligacion cobrada al arrendatario',
    ],
    'facturas_arrendatario' => [
      'label' => 'Facturas Arrendatario',
      'role' => 'arrendatario',
      'hint' => 'Facturas emitidas al arrendatario',
    ],
    'propietarios_2815' => [
      'label' => '2815 Propietarios',
      'role' => 'propietario',
      'hint' => 'Distribucion/causacion a propietarios',
    ],
    'admones' => [
      'label' => 'Admones',
      'role' => 'copropiedad',
      'hint' => 'Cobros/pagos de administracion',
    ],
    'fianza_bgota' => [
      'label' => 'Fianza Bogota',
      'role' => 'seguro',
      'hint' => 'Seguro/afianzadora',
    ],
    'libertador' => [
      'label' => 'Libertador',
      'role' => 'seguro',
      'hint' => 'Seguro/afianzadora',
    ],
    'unifianza' => [
      'label' => 'Unifianza',
      'role' => 'seguro',
      'hint' => 'Seguro/afianzadora',
    ],
  ];

  /**
   * @var array<string,array{label:string,required:bool,example:string}>
   */
  private const BASE_FIELDS = [
    'inmueble' => ['label' => 'Numero o codigo del inmueble', 'required' => true, 'example' => 'Apto-402 / 12045'],
    'factura' => ['label' => 'Numero de factura/documento', 'required' => false, 'example' => 'FA-000123'],
    'concepto' => ['label' => 'Concepto del cobro/pago', 'required' => false, 'example' => 'Canon mayo / Seguro / Admon'],
    'arrendatario' => ['label' => 'Nombre del arrendatario', 'required' => false, 'example' => 'ARRENDATARIO EJEMPLO'],
    'propietario' => ['label' => 'Nombre del propietario', 'required' => false, 'example' => 'PROPIETARIO EJEMPLO'],
    'copropiedad' => ['label' => 'Nombre de la copropiedad', 'required' => false, 'example' => 'COPROPIEDAD EJEMPLO'],
    'aseguradora' => ['label' => 'Nombre de la aseguradora/afianzadora', 'required' => false, 'example' => 'ASEGURADORA EJEMPLO'],
    'tercero' => ['label' => 'Nombre tercero (arrendatario/propietario/aseguradora/admon)', 'required' => false, 'example' => 'JUAN PEREZ'],
    'nit' => ['label' => 'NIT o documento tercero', 'required' => false, 'example' => '900123456'],
    'valor' => ['label' => 'Valor de la transaccion', 'required' => true, 'example' => '1250000'],
    'estado' => ['label' => 'Estado (Activo, Anulada, Nota credito)', 'required' => false, 'example' => 'Activo'],
    'referencia' => ['label' => 'Referencia auxiliar', 'required' => false, 'example' => 'REF-778899'],
  ];

  /**
   * @var array<string,array<int,string>>
   */
  private const SOURCE_TEMPLATE_COLUMNS = [
    'arrendatarios_1380' => ['inmueble', 'factura', 'arrendatario', 'nit', 'concepto', 'valor', 'estado', 'referencia'],
    'facturas_arrendatario' => ['inmueble', 'factura', 'arrendatario', 'nit', 'concepto', 'valor', 'estado', 'referencia'],
    'propietarios_2815' => ['inmueble', 'factura', 'propietario', 'nit', 'concepto', 'valor', 'estado', 'referencia'],
    'admones' => ['inmueble', 'factura', 'copropiedad', 'nit', 'concepto', 'valor', 'estado', 'referencia'],
    'fianza_bgota' => ['inmueble', 'factura', 'aseguradora', 'nit', 'concepto', 'valor', 'estado', 'referencia'],
    'libertador' => ['inmueble', 'factura', 'aseguradora', 'nit', 'concepto', 'valor', 'estado', 'referencia'],
    'unifianza' => ['inmueble', 'factura', 'aseguradora', 'nit', 'concepto', 'valor', 'estado', 'referencia'],
  ];

  /**
   * Encabezados sugeridos para copia/pega directa desde auxiliares SIMI.
   * @var array<int,string>
   */
  private const SIMI_EXPORT_HEADERS = [
    'Tipo',
    'No. Transaccion',
    'Nit',
    'Fecha',
    'Detalle',
    'Debito',
    'Credito',
    'Saldo Contable',
    'Centro C.',
    'No. Inm',
    'TipoCaus',
    'Mes Numero',
    'Año',
  ];

  /**
   * Reglas por codigo Tipo de SIMI.
   * include=false significa que no participa en la auditoria de facturacion.
   * @var array<string,array{label:string,include:bool,sign:int,estado:string}>
   */
  private const SIMI_TYPE_RULES = [
    'F' => ['label' => 'Factura Canon', 'include' => true, 'sign' => 1, 'estado' => 'activo'],
    'AD' => ['label' => 'Reversion Factura', 'include' => true, 'sign' => -1, 'estado' => 'anulada'],
    'E' => ['label' => 'Egreso', 'include' => true, 'sign' => 1, 'estado' => 'activo'],
    'TB' => ['label' => 'Egreso transferencia bancaria', 'include' => true, 'sign' => 1, 'estado' => 'activo'],
    'NN' => ['label' => 'Nota de Contabilidad', 'include' => true, 'sign' => 0, 'estado' => 'ajuste_contable'],
    'NC' => ['label' => 'Recaudo Bancario', 'include' => false, 'sign' => 0, 'estado' => 'no_facturable'],
    'I' => ['label' => 'Ingreso', 'include' => false, 'sign' => 0, 'estado' => 'no_facturable'],
  ];

  public function __construct(private Request $request) {}

  public function handle(): void
  {
    $db = Database::connection();
    $areas = (new AreaRepository($db))->all();
    $selectedAreaId = RequestContextService::resolveAreaId($this->request, $areas);
    $selectedYear = max(1900, (int)$this->request->input('anio', (int)date('Y')));
    $selectedMonth = max(1, min(12, (int)$this->request->input('mes', (int)date('n'))));
    $selectedAreaName = $this->findAreaNameById($areas, $selectedAreaId);

    $repository = new AuditoriaFacturacionRepository($db);
    $repository->ensureSchema();

    $download = trim((string)$this->request->query('download', ''));
    if ($download === 'template') {
      $sourceCode = trim((string)$this->request->query('source_code', ''));
      if (!isset(self::SOURCE_CONFIG[$sourceCode])) {
        throw new RuntimeException('Fuente no valida para descargar plantilla.');
      }
      $format = strtolower(trim((string)$this->request->query('format', 'xls')));
      if ($format === 'csv') {
        $headers = $this->simiTemplateHeaders();
        $example = $this->simiTemplateExampleRow($sourceCode);
        CsvResponseService::download(
          'plantilla_simi_auditoria_' . $sourceCode . '.csv',
          $headers,
          [$example],
          1000
        );
        return;
      }
      $headers = $this->simiTemplateHeaders();
      $example = $this->simiTemplateExampleRow($sourceCode);
      ExcelResponseService::download(
        'plantilla_simi_auditoria_' . $sourceCode . '.xls',
        $headers,
        [$example],
        1000
      );
      return;
    }

    $messages = [];
    $errors = [];

    if ($this->request->method() === 'POST') {
      $selectedAreaId = max(1, (int)$this->request->post('area_id', $selectedAreaId));
      $selectedYear = max(1900, (int)$this->request->post('anio', $selectedYear));
      $selectedMonth = max(1, min(12, (int)$this->request->post('mes', $selectedMonth)));
      $action = trim((string)$this->request->post('action', ''));
      try {
        if ($action === 'upload_source') {
          $sourceCode = trim((string)$this->request->post('source_code', ''));
          if (!isset(self::SOURCE_CONFIG[$sourceCode])) {
            throw new RuntimeException('Fuente no valida para auditoria.');
          }
          $source = self::SOURCE_CONFIG[$sourceCode];
          $files = $this->request->allFiles();
          $file = $files['audit_file'] ?? null;
          $tmpPath = UploadValidationService::requireUploadedFile(is_array($file) ? $file : null, ['csv', 'xlsx', 'xls']);
          $fileName = is_array($file) ? (string)($file['name'] ?? '') : ($sourceCode . '.csv');
          $extension = strtolower((string)pathinfo($fileName, PATHINFO_EXTENSION));
          $parse = $this->parseSourceFile($tmpPath, $extension !== '' ? $extension : 'csv', $sourceCode, $source['role']);

          $rows = (array)($parse['rows'] ?? []);
          $rejected = (array)($parse['rejected_rows'] ?? []);
          $totalRows = (int)($parse['total_rows'] ?? 0);
          $validRows = (int)($parse['valid_rows'] ?? 0);
          $totalAmount = (float)($parse['total_amount'] ?? 0.0);
          $notes = trim((string)($parse['notes'] ?? ''));

          if ($rows === []) {
            throw new RuntimeException('No se encontraron filas validas para la fuente ' . $source['label'] . '. ' . $notes);
          }

          $uploadId = $repository->createUploadBatch(
            $selectedAreaId,
            $selectedYear,
            $selectedMonth,
            $sourceCode,
            $source['role'],
            $fileName,
            $totalRows,
            $validRows,
            $totalAmount,
            $notes
          );
          $saved = $repository->replaceDetailRows(
            $selectedAreaId,
            $selectedYear,
            $selectedMonth,
            $sourceCode,
            $source['role'],
            $uploadId,
            $rows
          );
          $rejectedSaved = $repository->replaceRejectedRows(
            $selectedAreaId,
            $selectedYear,
            $selectedMonth,
            $sourceCode,
            $rejected
          );
          $messages[] = 'Fuente ' . $source['label'] . ' cargada. Filas leidas: ' . $totalRows
            . ', validas: ' . $validRows
            . ', guardadas: ' . $saved
            . ', rechazadas: ' . $rejectedSaved . '.';
          if ($notes !== '') {
            $messages[] = $notes;
          }
        } elseif ($action === 'clear_source') {
          $sourceCode = trim((string)$this->request->post('source_code', ''));
          if (!isset(self::SOURCE_CONFIG[$sourceCode])) {
            throw new RuntimeException('Fuente no valida para borrado.');
          }
          $counts = $repository->clearSourcePeriod($selectedAreaId, $selectedYear, $selectedMonth, $sourceCode);
          $messages[] = 'Fuente ' . self::SOURCE_CONFIG[$sourceCode]['label'] . ' borrada para el periodo. '
            . 'Detalle: ' . (int)($counts['detail'] ?? 0)
            . ', rechazadas: ' . (int)($counts['rejected'] ?? 0)
            . ', cargas: ' . (int)($counts['uploads'] ?? 0) . '.';
        }
      } catch (Throwable $e) {
        $errors[] = $e->getMessage();
      }
    }

    $uploads = $repository->uploadsByPeriod($selectedAreaId, $selectedYear, $selectedMonth);
    $details = $repository->detailRowsByPeriod($selectedAreaId, $selectedYear, $selectedMonth);
    $rejected = $repository->rejectedRowsByPeriod($selectedAreaId, $selectedYear, $selectedMonth, 300);
    $report = $this->buildAuditReport($details);
    $sourceFieldDocs = $this->buildSourceFieldDocs();

    if ($download === 'pdf') {
      $title = 'Informe mensual de auditoria de facturacion';
      $viewPath = dirname(__DIR__) . '/Views/finanzas/modulos/auditoria_facturacion_pdf.php';
      require $viewPath;
      return;
    }

    $title = 'AUDITORIA DE FACTURACION';
    $sourceConfig = self::SOURCE_CONFIG;
    $viewPath = dirname(__DIR__) . '/Views/finanzas/modulos/auditoria_facturacion.php';
    require $viewPath;
  }

  /**
   * @param array<int,array<string,mixed>> $areas
   */
  private function findAreaNameById(array $areas, int $areaId): string
  {
    foreach ($areas as $area) {
      if ((int)($area['id'] ?? 0) === $areaId) {
        return trim((string)($area['nombre'] ?? 'AREA ' . $areaId));
      }
    }
    return 'AREA ' . $areaId;
  }

  /**
   * @return array<int,string>
   */
  private function simiTemplateHeaders(): array
  {
    return self::SIMI_EXPORT_HEADERS;
  }

  /**
   * @return array<int,string>
   */
  private function simiTemplateExampleRow(string $sourceCode): array
  {
    $source = (array)(self::SOURCE_CONFIG[$sourceCode] ?? []);
    $detalle = 'AUXILIAR ' . strtoupper((string)($source['label'] ?? 'FUENTE'));
    return [
      'Comprobante',
      'TRX-00001',
      '900123456',
      date('Y-m-d'),
      $detalle . ' - INMUEBLE 12045',
      '1250000',
      '0',
      '1250000',
      'CC01',
      '12045',
      'NORMAL',
      date('n'),
      date('Y'),
    ];
  }

  /**
   * @return array<string,array{label:string,hint:string,role:string,columns:array<int,array{field:string,label:string,required:bool,example:string}>}>
   */
  private function buildSourceFieldDocs(): array
  {
    $docs = [];
    $fieldDocMap = [
      'Tipo' => ['label' => 'Tipo de comprobante/movimiento SIMI', 'required' => false, 'example' => 'Comprobante'],
      'No. Transaccion' => ['label' => 'Consecutivo de transaccion', 'required' => false, 'example' => 'TRX-00001'],
      'Nit' => ['label' => 'NIT del tercero', 'required' => false, 'example' => '900123456'],
      'Fecha' => ['label' => 'Fecha del movimiento', 'required' => false, 'example' => '2026-05-01'],
      'Detalle' => ['label' => 'Descripcion del movimiento', 'required' => false, 'example' => 'Canon mes mayo inmueble 12045'],
      'Debito' => ['label' => 'Valor debito (si aplica)', 'required' => false, 'example' => '1250000'],
      'Credito' => ['label' => 'Valor credito (si aplica)', 'required' => false, 'example' => '0'],
      'Saldo Contable' => ['label' => 'Saldo contable', 'required' => false, 'example' => '1250000'],
      'Centro C.' => ['label' => 'Centro de costo', 'required' => false, 'example' => 'CC01'],
      'No. Inm' => ['label' => 'Numero de inmueble', 'required' => true, 'example' => '12045'],
      'TipoCaus' => ['label' => 'Tipo de causacion/movimiento', 'required' => false, 'example' => 'NORMAL'],
      'Mes Numero' => ['label' => 'Mes del movimiento', 'required' => false, 'example' => '5'],
      'Año' => ['label' => 'Año del movimiento', 'required' => false, 'example' => '2026'],
    ];
    foreach (self::SOURCE_CONFIG as $sourceCode => $source) {
      $cols = [];
      foreach ($this->simiTemplateHeaders() as $field) {
        $base = $fieldDocMap[$field] ?? [
          'label' => 'Campo libre',
          'required' => false,
          'example' => '',
        ];
        $cols[] = [
          'field' => $field,
          'label' => (string)$base['label'],
          'required' => (bool)$base['required'],
          'example' => (string)$base['example'],
        ];
      }
      $docs[$sourceCode] = [
        'label' => (string)$source['label'],
        'hint' => (string)$source['hint'],
        'role' => (string)$source['role'],
        'columns' => $cols,
      ];
    }
    return $docs;
  }

  /**
   * @return array{rows:array<int,array<string,mixed>>,rejected_rows:array<int,array<string,mixed>>,total_rows:int,valid_rows:int,total_amount:float,notes:string}
   */
  private function parseSourceFile(string $tmpPath, string $extension, string $sourceCode, string $sourceRole): array
  {
    $safeExtension = strtolower(trim($extension));
    if ($safeExtension === 'csv') {
      $rows = $this->readCsvRows($tmpPath);
      return $this->parseRowsFromSheets(['CSV' => $rows], $sourceCode, $sourceRole);
    }

    $converted = [
      'path' => $tmpPath,
      'cleanup' => false,
    ];
    try {
      try {
        $converted = ExcelLegacyConversionService::toXlsxIfNeeded($tmpPath, $safeExtension);
        $sheets = XlsxReaderService::readSheets((string)$converted['path']);
        return $this->parseRowsFromSheets($sheets, $sourceCode, $sourceRole);
      } catch (Throwable $e) {
        if ($safeExtension === 'xls') {
          $legacyRows = $this->readLegacyXlsRowsWithoutConverter($tmpPath);
          if ($legacyRows !== []) {
            $parsed = $this->parseRowsFromSheets(['XLS_LEGACY' => $legacyRows], $sourceCode, $sourceRole);
            if ((int)($parsed['valid_rows'] ?? 0) > 0) {
              return $parsed;
            }
          }
          throw new RuntimeException(
            'No fue posible interpretar este XLS en el servidor. Convierte a XLSX o CSV para esta fuente.',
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
   * @return array{rows:array<int,array<string,mixed>>,rejected_rows:array<int,array<string,mixed>>,total_rows:int,valid_rows:int,total_amount:float,notes:string}
   */
  private function parseRowsFromSheets(array $sheets, string $sourceCode, string $sourceRole): array
  {
    $bestRows = [];
    $bestMap = [];
    $bestHeaderIndex = -1;
    $bestSheetName = '';
    $bestScore = -1;

    foreach ($sheets as $sheetName => $rows) {
      if (!is_array($rows) || $rows === []) {
        continue;
      }
      $headerIndex = $this->detectHeaderRowIndex($rows, $sourceCode, $sourceRole);
      if ($headerIndex < 0 || !isset($rows[$headerIndex]) || !is_array($rows[$headerIndex])) {
        continue;
      }
      $header = array_values((array)$rows[$headerIndex]);
      $map = $this->mapColumns($header, $sourceCode, $sourceRole);
      $score = count($map) * 10;
      if (isset($map['inmueble'])) {
        $score += 15;
      }
      if (isset($map['valor'])) {
        $score += 20;
      }
      if (isset($map['debito']) || isset($map['credito'])) {
        $score += 16;
      }
      if (isset($map['factura'])) {
        $score += 8;
      }
      if (isset($map['estado'])) {
        $score += 5;
      }
      if ($score > $bestScore) {
        $bestScore = $score;
        $bestRows = $rows;
        $bestMap = $map;
        $bestHeaderIndex = $headerIndex;
        $bestSheetName = (string)$sheetName;
      }
    }

    if ($bestRows === [] || $bestHeaderIndex < 0 || $bestScore < 20) {
      return [
        'rows' => [],
        'rejected_rows' => [],
        'total_rows' => 0,
        'valid_rows' => 0,
        'total_amount' => 0.0,
        'notes' => 'No se detecto una hoja con encabezados validos para la fuente.',
      ];
    }

    $hasValueColumn = isset($bestMap['valor']);
    $hasDebitCredit = isset($bestMap['debito']) || isset($bestMap['credito']);
    if (!$hasValueColumn && !$hasDebitCredit) {
      return [
        'rows' => [],
        'rejected_rows' => [],
        'total_rows' => max(0, count($bestRows) - ($bestHeaderIndex + 1)),
        'valid_rows' => 0,
        'total_amount' => 0.0,
        'notes' => 'No se detecto columna de valor ni columnas Debito/Credito en la hoja seleccionada.',
      ];
    }

    $headerValues = array_values((array)$bestRows[$bestHeaderIndex]);
    $rowsOut = [];
    $rejectedRows = [];
    $totalAmount = 0.0;
    $validRows = 0;
    $totalRows = max(0, count($bestRows) - ($bestHeaderIndex + 1));
    $omittedByTipo = 0;
    $omittedByInmueble = 0;

    for ($i = $bestHeaderIndex + 1; $i < count($bestRows); $i++) {
      $row = array_values((array)$bestRows[$i]);
      if ($this->rowLooksEmpty($row)) {
        continue;
      }

      $tipoCode = strtoupper(trim($this->columnValue($row, $bestMap, 'tipo')));
      if ($tipoCode === '') {
        $tipoCode = strtoupper(trim($this->columnValue($row, $bestMap, 'tipo_caus')));
      }
      $tipoRule = $this->resolveSimiTypeRule($tipoCode);
      if (!$tipoRule['include']) {
        $omittedByTipo++;
        continue;
      }

      $valorRaw = $this->columnValue($row, $bestMap, 'valor');
      $valor = $this->parseNumeric($valorRaw);
      $debito = $this->parseNumeric($this->columnValue($row, $bestMap, 'debito'));
      $credito = $this->parseNumeric($this->columnValue($row, $bestMap, 'credito'));
      if ($debito > 0 || $credito > 0) {
        if ($debito > 0 && $credito > 0) {
          $valor = abs($debito - $credito);
        } else {
          $valor = max($debito, $credito);
        }
      }
      if (abs($valor) <= 0.000001) {
        $valor = abs($this->parseNumeric($valorRaw));
      }

      $facturaRef = $this->columnValue($row, $bestMap, 'factura');
      if ($facturaRef === '') {
        $facturaRef = $this->columnValue($row, $bestMap, 'referencia');
      }
      if ($facturaRef === '') {
        $facturaRef = $this->columnValue($row, $bestMap, 'transaccion');
      }
      $concepto = $this->columnValue($row, $bestMap, 'concepto');
      $terceroNombre = $this->columnValue($row, $bestMap, 'tercero');
      if ($terceroNombre === '') {
        $terceroNombre = $this->columnValue($row, $bestMap, 'propietario');
      }
      if ($terceroNombre === '') {
        $terceroNombre = $this->columnValue($row, $bestMap, 'arrendatario');
      }
      $terceroNit = preg_replace('/\D+/', '', $this->columnValue($row, $bestMap, 'nit')) ?? '';
      $estadoRaw = $this->columnValue($row, $bestMap, 'estado');
      if ($estadoRaw === '') {
        $estadoRaw = $this->columnValue($row, $bestMap, 'tipo');
      }
      if ($estadoRaw === '') {
        $estadoRaw = $this->columnValue($row, $bestMap, 'tipo_caus');
      }

      $inmuebleExtract = $this->extractInmuebleFromRow($row, $bestMap, $facturaRef, $concepto);
      $inmuebleRef = (string)($inmuebleExtract['ref'] ?? '');
      $inmuebleKey = (string)($inmuebleExtract['key'] ?? '');
      $inmuebleError = (string)($inmuebleExtract['error'] ?? '');

      if ($inmuebleKey === '') {
        $omittedByInmueble++;
        $rejectedRows[] = [
          'row_num' => $i + 1,
          'motivo' => $inmuebleError !== '' ? $inmuebleError : 'SIN_INMUEBLE',
          'inmueble_ref' => $inmuebleRef,
          'factura_ref' => $facturaRef,
          'valor' => $valor,
          'row_data' => $this->buildRawAllFields($headerValues, $row),
        ];
        continue;
      }
      if (abs($valor) <= 0.000001) {
        $rejectedRows[] = [
          'row_num' => $i + 1,
          'motivo' => 'VALOR_CERO',
          'inmueble_ref' => $inmuebleRef,
          'factura_ref' => $facturaRef,
          'valor' => $valor,
          'row_data' => $this->buildRawAllFields($headerValues, $row),
        ];
        continue;
      }

      $estadoTag = (string)$tipoRule['estado'];
      if ($estadoTag === 'ajuste_contable') {
        if ($debito > 0 && $credito > 0) {
          $valorSigned = round($debito - $credito, 2);
        } elseif ($debito > 0) {
          $valorSigned = round($debito, 2);
        } elseif ($credito > 0) {
          $valorSigned = round(-$credito, 2);
        } else {
          $valorSigned = round($this->applySignedByState($valor, $this->inferEstadoTag($estadoRaw, $facturaRef, $concepto, $valor)), 2);
        }
      } else {
        $sign = (int)$tipoRule['sign'];
        if ($sign === 0) {
          $estadoTag = $this->inferEstadoTag($estadoRaw, $facturaRef, $concepto, $valor);
          $valorSigned = round($this->applySignedByState($valor, $estadoTag), 2);
        } else {
          $valorSigned = round(abs($valor) * $sign, 2);
        }
      }

      $validRows++;
      $totalAmount += $valorSigned;
      $rowsOut[] = [
        'row_num' => $i + 1,
        'inmueble_ref' => $inmuebleRef,
        'inmueble_key' => $inmuebleKey,
        'factura_ref' => $facturaRef,
        'tercero_nombre' => $terceroNombre,
        'tercero_nit' => $terceroNit,
        'concepto' => $concepto,
        'estado_tag' => $estadoTag,
        'valor' => round($valor, 2),
        'valor_signed' => round($valorSigned, 2),
        'tipo_code' => $tipoCode,
        'source_code' => $sourceCode,
        'source_role' => $sourceRole,
        'raw' => $this->buildRawAllFields($headerValues, $row),
      ];
    }

    $notes = 'Hoja procesada: ' . $bestSheetName . '.';
    if ($omittedByTipo > 0) {
      $notes .= ' Filas omitidas por Tipo no facturable (NC/I): ' . $omittedByTipo . '.';
    }
    if ($omittedByInmueble > 0) {
      $notes .= ' Filas con inmueble invalido (no 5 digitos): ' . $omittedByInmueble . '.';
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
   * @param array<int,mixed> $rows
   */
  private function detectHeaderRowIndex(array $rows, string $sourceCode, string $sourceRole): int
  {
    $maxScan = min(25, count($rows));
    $bestIndex = -1;
    $bestScore = -1;
    for ($i = 0; $i < $maxScan; $i++) {
      $header = array_values((array)($rows[$i] ?? []));
      if ($header === []) {
        continue;
      }
      $map = $this->mapColumns($header, $sourceCode, $sourceRole);
      $score = count($map);
      foreach ($header as $cell) {
        $token = $this->normalizeText((string)$cell);
        if ($token === '') {
          continue;
        }
        if (
          str_contains($token, 'INMUEBLE')
          || str_contains($token, 'NO INM')
          || str_contains($token, 'FACTURA')
          || str_contains($token, 'TRANSACCION')
          || str_contains($token, 'VALOR')
          || str_contains($token, 'DEBITO')
          || str_contains($token, 'CREDITO')
          || str_contains($token, 'NIT')
          || str_contains($token, 'PROPIET')
          || str_contains($token, 'ARRENDAT')
          || str_contains($token, 'CONCEPTO')
          || str_contains($token, 'DETALLE')
          || str_contains($token, 'REFERENCIA')
        ) {
          $score++;
        }
      }
      if ($score > $bestScore) {
        $bestScore = $score;
        $bestIndex = $i;
      }
    }
    return $bestScore >= 2 ? $bestIndex : -1;
  }

  /**
   * @param array<int,mixed> $header
   * @return array<string,int>
   */
  private function mapColumns(array $header, string $sourceCode, string $sourceRole): array
  {
    $map = [];
    foreach ($header as $index => $value) {
      $normalized = $this->normalizeText((string)$value);
      $compact = str_replace(' ', '', $normalized);
      if ($compact === '') {
        continue;
      }
      if (
        in_array($compact, ['INMUEBLE', 'INMUEBLEREF', 'CODIGOINMUEBLE', 'NUMEROINMUEBLE', 'UNIDAD', 'REFINMUEBLE', 'NOINM', 'NOINMUEBLE', 'NUMINM'], true)
        || str_contains($compact, 'INMUEBLE')
      ) {
        $map['inmueble'] = $index;
      } elseif (
        in_array($compact, ['REFERENCIA', 'REF1', 'REF2', 'IDINMUEBLE', 'CODIGO', 'IDENTIFICADOR', 'NOTRANSACCION'], true)
        || str_contains($compact, 'REFERENCIA')
      ) {
        if (!isset($map['referencia'])) {
          $map['referencia'] = $index;
        }
      } elseif (
        in_array($compact, ['FACTURA', 'NUMEROFACTURA', 'NROFACTURA', 'DOCUMENTO', 'NUMERODOCUMENTO', 'DOC', 'NOTRANSACCION', 'TRANSACCION'], true)
        || str_contains($compact, 'FACTURA')
        || str_contains($compact, 'TRANSACCION')
      ) {
        $map['factura'] = $index;
        $map['transaccion'] = $index;
      } elseif (
        in_array($compact, ['CONCEPTO', 'DETALLE', 'DESCRIPCION', 'DESCRIPCIONCONCEPTO'], true)
        || str_contains($compact, 'CONCEPTO')
        || str_contains($compact, 'DETALLE')
      ) {
        $map['concepto'] = $index;
      } elseif (
        in_array($compact, ['TIPO', 'TIPOCAUS', 'TIPOCAUSACION'], true)
      ) {
        if ($compact === 'TIPO') {
          $map['tipo'] = $index;
        } else {
          $map['tipo_caus'] = $index;
        }
      } elseif (
        in_array($compact, ['PROPIETARIO', 'NOMBREPROPIETARIO', 'PROPIETARIOS', 'GIRARA', 'BENEFICIARIO', 'TERCERO'], true)
        || str_contains($compact, 'PROPIET')
        || str_contains($compact, 'BENEFICIARIO')
      ) {
        $map['propietario'] = $index;
      } elseif (
        in_array($compact, ['ARRENDATARIO', 'NOMBREARRENDATARIO', 'INQUILINO'], true)
        || str_contains($compact, 'ARRENDAT')
      ) {
        $map['arrendatario'] = $index;
      } elseif (
        in_array($compact, ['TERCERO', 'NOMBRETERCERO', 'NOMBREYAPELLIDO', 'NOMBRE'], true)
        || str_contains($compact, 'TERCERO')
        || str_contains($compact, 'COPROPIEDAD')
        || str_contains($compact, 'ADMINISTRACION')
        || str_contains($compact, 'ASEGURADORA')
        || str_contains($compact, 'AFIANZADORA')
      ) {
        $map['tercero'] = $index;
      } elseif (
        in_array($compact, ['NIT', 'NITTERCERO', 'NUMEROIDENTIFICACION', 'IDENTIFICACION', 'DOCUMENTO'], true)
        || (str_contains($compact, 'NIT') && !str_contains($compact, 'DIGITO'))
      ) {
        $map['nit'] = $index;
      } elseif (
        in_array($compact, ['VALOR', 'VR', 'VLR', 'TOTAL', 'MONTO', 'IMPORTE', 'VALORFACTURA', 'VALORCOBRO', 'VALORPAGAR', 'VALORPAGADO'], true)
        || str_contains($compact, 'VALOR')
        || str_contains($compact, 'MONTO')
      ) {
        $map['valor'] = $index;
      } elseif (
        in_array($compact, ['DEBITO', 'DEBE'], true)
        || str_contains($compact, 'DEBITO')
      ) {
        $map['debito'] = $index;
      } elseif (
        in_array($compact, ['CREDITO', 'HABER'], true)
        || str_contains($compact, 'CREDITO')
      ) {
        $map['credito'] = $index;
      } elseif (
        in_array($compact, ['ESTADO', 'STATUS', 'OBSERVACION', 'TIPOMOVIMIENTO', 'MOVIMIENTO', 'TIPODOCUMENTO', 'CLASE'], true)
        || str_contains($compact, 'ESTADO')
        || str_contains($compact, 'ANUL')
      ) {
        $map['estado'] = $index;
      }
    }

    if ($sourceRole === 'arrendatario' && !isset($map['arrendatario']) && isset($map['tercero'])) {
      $map['arrendatario'] = $map['tercero'];
    }
    if ($sourceRole === 'propietario' && !isset($map['propietario']) && isset($map['tercero'])) {
      $map['propietario'] = $map['tercero'];
    }
    if (!isset($map['tercero'])) {
      if (isset($map['propietario'])) {
        $map['tercero'] = $map['propietario'];
      } elseif (isset($map['arrendatario'])) {
        $map['tercero'] = $map['arrendatario'];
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
   * @param array<int,mixed> $row
   */
  private function rowLooksEmpty(array $row): bool
  {
    foreach ($row as $cell) {
      if (trim((string)$cell) !== '') {
        return false;
      }
    }
    return true;
  }

  private function inferEstadoTag(string $estadoRaw, string $facturaRef, string $concepto, float $valor): string
  {
    $merged = $this->normalizeText($estadoRaw . ' ' . $facturaRef . ' ' . $concepto);
    if (
      str_contains($merged, 'NOTA CREDITO')
      || str_contains($merged, 'NC')
      || str_contains($merged, 'CREDITO')
    ) {
      return 'nota_credito';
    }
    if (
      str_contains($merged, 'ANUL')
      || str_contains($merged, 'REVERS')
      || str_contains($merged, 'REVERSION')
      || str_contains($merged, 'VOID')
    ) {
      return 'anulada';
    }
    if ($valor < 0) {
      return 'nota_credito';
    }
    return 'activo';
  }

  private function applySignedByState(float $valor, string $estadoTag): float
  {
    $abs = abs($valor);
    if ($estadoTag === 'anulada' || $estadoTag === 'nota_credito') {
      return -$abs;
    }
    return $abs;
  }

  /**
   * @return array{label:string,include:bool,sign:int,estado:string}
   */
  private function resolveSimiTypeRule(string $tipoCode): array
  {
    $code = strtoupper(trim($tipoCode));
    if (isset(self::SIMI_TYPE_RULES[$code])) {
      return self::SIMI_TYPE_RULES[$code];
    }
    return [
      'label' => 'Tipo no clasificado',
      'include' => true,
      'sign' => 0,
      'estado' => 'activo',
    ];
  }

  /**
   * @param array<int,mixed> $row
   * @param array<string,int> $columnMap
   * @return array{ref:string,key:string,error:string}
   */
  private function extractInmuebleFromRow(array $row, array $columnMap, string $facturaRef, string $concepto): array
  {
    $inmuebleRaw = $this->columnValue($row, $columnMap, 'inmueble');
    $key = $this->normalizeInmuebleKey($inmuebleRaw);
    if ($key !== '') {
      return ['ref' => $inmuebleRaw, 'key' => $key, 'error' => ''];
    }
    if (trim($inmuebleRaw) !== '') {
      return ['ref' => $inmuebleRaw, 'key' => '', 'error' => 'INMUEBLE_NO_5_DIGITOS'];
    }

    $fallbacks = [
      $this->columnValue($row, $columnMap, 'referencia'),
      $facturaRef,
      $concepto,
    ];
    foreach ($fallbacks as $text) {
      $token = $this->extractFiveDigitToken($text);
      if ($token !== '') {
        return ['ref' => $token, 'key' => $token, 'error' => ''];
      }
    }

    return ['ref' => '', 'key' => '', 'error' => 'SIN_INMUEBLE'];
  }

  private function extractFiveDigitToken(string $value): string
  {
    $text = trim($value);
    if ($text === '') {
      return '';
    }
    if (preg_match('/(?<!\d)(\d{5})(?!\d)/', $text, $m) === 1) {
      return (string)($m[1] ?? '');
    }
    return '';
  }

  private function normalizeInmuebleKey(string $value): string
  {
    $trim = trim($value);
    if ($trim === '') {
      return '';
    }
    $digitsOnly = preg_replace('/\D+/', '', $trim) ?? '';
    if (strlen($digitsOnly) === 5) {
      return $digitsOnly;
    }
    if (preg_match('/(?<!\d)(\d{5})(?!\d)/', $trim, $m) === 1) {
      return (string)($m[1] ?? '');
    }
    return '';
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
      $parts = $delimiter === "\t" ? explode("\t", $line) : str_getcsv($line, $delimiter);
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

  private function parseNumeric(string $raw): float
  {
    $value = trim($raw);
    if ($value === '') {
      return 0.0;
    }
    $normalized = str_replace(["\xc2\xa0", ' '], '', $value);
    if (str_contains($normalized, ',') && str_contains($normalized, '.')) {
      $lastComma = strrpos($normalized, ',');
      $lastDot = strrpos($normalized, '.');
      if ($lastComma !== false && $lastDot !== false && $lastComma > $lastDot) {
        $normalized = str_replace('.', '', $normalized);
        $normalized = str_replace(',', '.', $normalized);
      } else {
        $normalized = str_replace(',', '', $normalized);
      }
    } elseif (str_contains($normalized, ',')) {
      if (preg_match('/,\d{1,2}$/', $normalized) === 1) {
        $normalized = str_replace('.', '', $normalized);
        $normalized = str_replace(',', '.', $normalized);
      } else {
        $normalized = str_replace(',', '', $normalized);
      }
    }
    $normalized = preg_replace('/[^0-9\.\-]/', '', $normalized) ?? '';
    if ($normalized === '' || $normalized === '-' || $normalized === '.') {
      return 0.0;
    }
    return (float)$normalized;
  }

  private function normalizeText(string $value): string
  {
    $value = trim($value);
    $ascii = function_exists('iconv')
      ? @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value)
      : false;
    if (is_string($ascii) && $ascii !== '') {
      $value = $ascii;
    }
    $value = strtoupper($value);
    $value = preg_replace('/[^A-Z0-9 ]+/', ' ', $value) ?? '';
    $value = preg_replace('/\s+/', ' ', $value) ?? '';
    return trim($value);
  }

  /**
   * @param array<int,array<string,mixed>> $details
   * @return array<string,mixed>
   */
  private function buildAuditReport(array $details): array
  {
    $rows = [];
    foreach ($details as $detail) {
      if (!is_array($detail)) {
        continue;
      }
      $rows[] = [
        'source_code' => trim((string)($detail['source_code'] ?? '')),
        'source_role' => trim((string)($detail['source_role'] ?? '')),
        'inmueble_key' => trim((string)($detail['inmueble_key'] ?? '')),
        'inmueble_ref' => trim((string)($detail['inmueble_ref'] ?? '')),
        'factura_ref' => trim((string)($detail['factura_ref'] ?? '')),
        'tercero_nombre' => trim((string)($detail['tercero_nombre'] ?? '')),
        'tercero_nit' => trim((string)($detail['tercero_nit'] ?? '')),
        'concepto' => trim((string)($detail['concepto'] ?? '')),
        'estado_tag' => trim((string)($detail['estado_tag'] ?? 'activo')),
        'valor' => (float)($detail['valor'] ?? 0),
        'valor_signed' => (float)($detail['valor_signed'] ?? 0),
      ];
    }

    $kpi = [
      'rows_total' => count($rows),
      'inmuebles_total' => 0,
      'sum_arrendatario' => 0.0,
      'sum_propietario' => 0.0,
      'sum_copropiedad' => 0.0,
      'sum_seguro' => 0.0,
      'sum_descuadre_abs' => 0.0,
      'inmuebles_descuadrados' => 0,
    ];

    if ($rows === []) {
      return [
        'kpi' => $kpi,
        'duplicate_invoices' => [],
        'conciliation_by_inmueble' => [],
        'seguros_duplicados' => [],
        'copropiedades_duplicadas' => [],
        'anulaciones_parciales' => [],
        'acciones_simi' => [],
        'hallazgos_resumen' => [
          'facturas_duplicadas' => 0,
          'inmuebles_descuadrados' => 0,
          'seguros_duplicados' => 0,
          'copropiedades_duplicadas' => 0,
          'anulaciones_parciales' => 0,
        ],
      ];
    }

    $concByInmueble = [];
    $dupCandidate = [];
    $seguroByInmueble = [];
    $coproByInmueble = [];
    $ownerGroups = [];

    foreach ($rows as $row) {
      $inmuebleKey = (string)$row['inmueble_key'];
      if ($inmuebleKey === '') {
        continue;
      }
      if (!isset($concByInmueble[$inmuebleKey])) {
        $concByInmueble[$inmuebleKey] = [
          'inmueble_key' => $inmuebleKey,
          'inmueble_ref' => (string)$row['inmueble_ref'],
          'arrendatario' => 0.0,
          'propietario' => 0.0,
          'copropiedad' => 0.0,
          'seguro' => 0.0,
          'expected' => 0.0,
          'diff' => 0.0,
        ];
      }

      $role = (string)$row['source_role'];
      $signed = (float)$row['valor_signed'];
      if ($role === 'arrendatario') {
        $concByInmueble[$inmuebleKey]['arrendatario'] += $signed;
        $kpi['sum_arrendatario'] += $signed;
      } elseif ($role === 'propietario') {
        $concByInmueble[$inmuebleKey]['propietario'] += $signed;
        $kpi['sum_propietario'] += $signed;
      } elseif ($role === 'copropiedad') {
        $concByInmueble[$inmuebleKey]['copropiedad'] += $signed;
        $kpi['sum_copropiedad'] += $signed;
      } elseif ($role === 'seguro') {
        $concByInmueble[$inmuebleKey]['seguro'] += $signed;
        $kpi['sum_seguro'] += $signed;
      }

      if ($role === 'arrendatario' && (string)$row['estado_tag'] === 'activo') {
        $dupKey = implode('|', [
          $inmuebleKey,
          strtoupper(trim((string)$row['factura_ref'])),
          number_format(abs((float)$row['valor']), 2, '.', ''),
          strtoupper(trim((string)$row['concepto'])),
        ]);
        if (!isset($dupCandidate[$dupKey])) {
          $dupCandidate[$dupKey] = [
            'inmueble_key' => $inmuebleKey,
            'factura_ref' => (string)$row['factura_ref'],
            'concepto' => (string)$row['concepto'],
            'valor' => (float)$row['valor'],
            'count' => 0,
          ];
        }
        $dupCandidate[$dupKey]['count']++;
      }

      if ($role === 'seguro' && (string)$row['estado_tag'] === 'activo' && $signed > 0) {
        $segKey = $inmuebleKey . '|' . strtoupper((string)$row['source_code']);
        if (!isset($seguroByInmueble[$segKey])) {
          $seguroByInmueble[$segKey] = [
            'inmueble_key' => $inmuebleKey,
            'source_code' => (string)$row['source_code'],
            'count' => 0,
            'total' => 0.0,
          ];
        }
        $seguroByInmueble[$segKey]['count']++;
        $seguroByInmueble[$segKey]['total'] += $signed;
      }

      if ($role === 'copropiedad' && (string)$row['estado_tag'] === 'activo' && $signed > 0) {
        $copKey = $inmuebleKey . '|' . strtoupper(trim((string)$row['factura_ref']));
        if (!isset($coproByInmueble[$copKey])) {
          $coproByInmueble[$copKey] = [
            'inmueble_key' => $inmuebleKey,
            'factura_ref' => (string)$row['factura_ref'],
            'count' => 0,
            'total' => 0.0,
          ];
        }
        $coproByInmueble[$copKey]['count']++;
        $coproByInmueble[$copKey]['total'] += $signed;
      }

      if ($role === 'propietario') {
        $factRef = strtoupper(trim((string)$row['factura_ref']));
        if ($factRef === '') {
          $factRef = 'SIN_FACTURA';
        }
        $groupKey = $inmuebleKey . '|' . $factRef;
        if (!isset($ownerGroups[$groupKey])) {
          $ownerGroups[$groupKey] = [
            'inmueble_key' => $inmuebleKey,
            'factura_ref' => (string)$row['factura_ref'],
            'owners_active' => [],
            'owners_cancel' => [],
            'active_sum' => 0.0,
            'cancel_sum' => 0.0,
          ];
        }
        $ownerName = strtoupper(trim((string)$row['tercero_nombre']));
        if ($ownerName === '') {
          $ownerName = 'SIN_NOMBRE';
        }
        $tag = (string)$row['estado_tag'];
        if ($tag === 'activo' && (float)$row['valor_signed'] > 0) {
          $ownerGroups[$groupKey]['owners_active'][$ownerName] = true;
          $ownerGroups[$groupKey]['active_sum'] += (float)$row['valor_signed'];
        } else {
          $ownerGroups[$groupKey]['owners_cancel'][$ownerName] = true;
          $ownerGroups[$groupKey]['cancel_sum'] += (float)$row['valor_signed'];
        }
      }
    }

    $conciliation = [];
    foreach ($concByInmueble as $inmuebleKey => $row) {
      $expected = round((float)$row['propietario'] + (float)$row['copropiedad'] + (float)$row['seguro'], 2);
      $diff = round((float)$row['arrendatario'] - $expected, 2);
      $row['expected'] = $expected;
      $row['diff'] = $diff;
      $conciliation[] = $row;
      if (abs($diff) > 1) {
        $kpi['inmuebles_descuadrados']++;
        $kpi['sum_descuadre_abs'] += abs($diff);
      }
    }

    usort($conciliation, static fn(array $a, array $b): int => abs((float)$b['diff']) <=> abs((float)$a['diff']));
    $kpi['inmuebles_total'] = count($concByInmueble);

    $duplicates = [];
    foreach ($dupCandidate as $item) {
      if ((int)($item['count'] ?? 0) > 1) {
        $duplicates[] = $item;
      }
    }
    usort($duplicates, static fn(array $a, array $b): int => ((int)$b['count']) <=> ((int)$a['count']));

    $segurosDuplicados = [];
    $seguroAgg = [];
    foreach ($seguroByInmueble as $row) {
      $inmuebleKey = (string)$row['inmueble_key'];
      if (!isset($seguroAgg[$inmuebleKey])) {
        $seguroAgg[$inmuebleKey] = [
          'inmueble_key' => $inmuebleKey,
          'fuentes' => [],
          'count_total' => 0,
          'total' => 0.0,
        ];
      }
      $seguroAgg[$inmuebleKey]['fuentes'][] = (string)$row['source_code'];
      $seguroAgg[$inmuebleKey]['count_total'] += (int)($row['count'] ?? 0);
      $seguroAgg[$inmuebleKey]['total'] += (float)($row['total'] ?? 0);
    }
    foreach ($seguroAgg as $item) {
      $item['fuentes'] = array_values(array_unique((array)$item['fuentes']));
      if (count((array)$item['fuentes']) > 1 || (int)($item['count_total'] ?? 0) > 1) {
        $segurosDuplicados[] = $item;
      }
    }
    usort($segurosDuplicados, static fn(array $a, array $b): int => ((int)$b['count_total']) <=> ((int)$a['count_total']));

    $coproDuplicadas = [];
    foreach ($coproByInmueble as $row) {
      if ((int)($row['count'] ?? 0) > 1) {
        $coproDuplicadas[] = $row;
      }
    }
    usort($coproDuplicadas, static fn(array $a, array $b): int => ((int)$b['count']) <=> ((int)$a['count']));

    $anulacionesParciales = [];
    foreach ($ownerGroups as $group) {
      $activeOwners = array_keys((array)($group['owners_active'] ?? []));
      $cancelOwners = array_keys((array)($group['owners_cancel'] ?? []));
      if (count($activeOwners) <= 1 || $cancelOwners === []) {
        continue;
      }
      $missing = array_values(array_diff($activeOwners, $cancelOwners));
      $net = round((float)($group['active_sum'] ?? 0.0) + (float)($group['cancel_sum'] ?? 0.0), 2);
      if ($missing !== [] || abs($net) > 1) {
        $anulacionesParciales[] = [
          'inmueble_key' => (string)($group['inmueble_key'] ?? ''),
          'factura_ref' => (string)($group['factura_ref'] ?? ''),
          'owners_total' => count($activeOwners),
          'owners_cancelados' => count($cancelOwners),
          'owners_faltantes' => implode(', ', $missing),
          'neto_pendiente' => $net,
        ];
      }
    }
    usort($anulacionesParciales, static fn(array $a, array $b): int => abs((float)$b['neto_pendiente']) <=> abs((float)$a['neto_pendiente']));

    $actions = $this->buildSimiActions(
      $duplicates,
      $conciliation,
      $segurosDuplicados,
      $coproDuplicadas,
      $anulacionesParciales
    );

    return [
      'kpi' => $kpi,
      'duplicate_invoices' => array_slice($duplicates, 0, 300),
      'conciliation_by_inmueble' => array_slice($conciliation, 0, 500),
      'seguros_duplicados' => array_slice($segurosDuplicados, 0, 300),
      'copropiedades_duplicadas' => array_slice($coproDuplicadas, 0, 300),
      'anulaciones_parciales' => array_slice($anulacionesParciales, 0, 300),
      'acciones_simi' => $actions,
      'hallazgos_resumen' => [
        'facturas_duplicadas' => count($duplicates),
        'inmuebles_descuadrados' => (int)$kpi['inmuebles_descuadrados'],
        'seguros_duplicados' => count($segurosDuplicados),
        'copropiedades_duplicadas' => count($coproDuplicadas),
        'anulaciones_parciales' => count($anulacionesParciales),
      ],
    ];
  }

  /**
   * @param array<int,array<string,mixed>> $duplicates
   * @param array<int,array<string,mixed>> $conciliation
   * @param array<int,array<string,mixed>> $segurosDuplicados
   * @param array<int,array<string,mixed>> $coproDuplicadas
   * @param array<int,array<string,mixed>> $anulacionesParciales
   * @return array<int,array<string,mixed>>
   */
  private function buildSimiActions(
    array $duplicates,
    array $conciliation,
    array $segurosDuplicados,
    array $coproDuplicadas,
    array $anulacionesParciales
  ): array {
    $actions = [];

    foreach (array_slice($duplicates, 0, 12) as $row) {
      if (!is_array($row)) {
        continue;
      }
      $actions[] = [
        'prioridad' => 'ALTA',
        'tipo' => 'Factura duplicada',
        'inmueble_key' => (string)($row['inmueble_key'] ?? ''),
        'factura_ref' => (string)($row['factura_ref'] ?? ''),
        'mensaje' => 'En SIMI valida esta factura del arrendatario; existe mas de una vez con mismo valor/concepto.',
        'accion' => 'Anular el duplicado o emitir nota credito antes del cierre del periodo.',
      ];
    }

    foreach (array_slice($conciliation, 0, 20) as $row) {
      if (!is_array($row)) {
        continue;
      }
      $diff = (float)($row['diff'] ?? 0);
      if (abs($diff) <= 1) {
        continue;
      }
      $actions[] = [
        'prioridad' => abs($diff) > 10000 ? 'ALTA' : 'MEDIA',
        'tipo' => 'Descuadre por inmueble',
        'inmueble_key' => (string)($row['inmueble_key'] ?? ''),
        'factura_ref' => '',
        'mensaje' => 'En SIMI el cobro al arrendatario no cuadra contra propietarios + seguro + copropiedad.',
        'accion' => 'Revisar auxiliares del inmueble y corregir faltantes/excesos hasta llevar diferencia a 0.',
      ];
    }

    foreach (array_slice($segurosDuplicados, 0, 10) as $row) {
      if (!is_array($row)) {
        continue;
      }
      $actions[] = [
        'prioridad' => 'ALTA',
        'tipo' => 'Seguro duplicado',
        'inmueble_key' => (string)($row['inmueble_key'] ?? ''),
        'factura_ref' => '',
        'mensaje' => 'Se detecto mas de un cobro de seguro/afianzadora para el mismo inmueble en el mes.',
        'accion' => 'Conservar un solo cobro valido y anular/reversar los demas para evitar pago doble.',
      ];
    }

    foreach (array_slice($coproDuplicadas, 0, 10) as $row) {
      if (!is_array($row)) {
        continue;
      }
      $actions[] = [
        'prioridad' => 'MEDIA',
        'tipo' => 'Copropiedad duplicada',
        'inmueble_key' => (string)($row['inmueble_key'] ?? ''),
        'factura_ref' => (string)($row['factura_ref'] ?? ''),
        'mensaje' => 'Se detecto cobro repetido de copropiedad para el mismo inmueble.',
        'accion' => 'Revisar en SIMI y dejar un unico registro correcto por periodo.',
      ];
    }

    foreach (array_slice($anulacionesParciales, 0, 10) as $row) {
      if (!is_array($row)) {
        continue;
      }
      $actions[] = [
        'prioridad' => 'ALTA',
        'tipo' => 'Anulacion parcial propietarios',
        'inmueble_key' => (string)($row['inmueble_key'] ?? ''),
        'factura_ref' => (string)($row['factura_ref'] ?? ''),
        'mensaje' => 'La anulacion/nota credito no impacto a todos los propietarios asociados al inmueble.',
        'accion' => 'Aplicar anulacion o nota credito a todos los propietarios del mismo comprobante.',
      ];
    }

    usort($actions, static function (array $a, array $b): int {
      $rank = ['ALTA' => 3, 'MEDIA' => 2, 'BAJA' => 1];
      $ra = (int)($rank[(string)($a['prioridad'] ?? 'BAJA')] ?? 1);
      $rb = (int)($rank[(string)($b['prioridad'] ?? 'BAJA')] ?? 1);
      if ($ra !== $rb) {
        return $rb <=> $ra;
      }
      return strcmp((string)($a['inmueble_key'] ?? ''), (string)($b['inmueble_key'] ?? ''));
    });

    return array_slice($actions, 0, 60);
  }
}
