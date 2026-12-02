<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\Sync4142Repository;
use InvalidArgumentException;
use RuntimeException;

final class Sync4142ExcelService
{
  private const MAX_YEARS_FILTER = 24;
  private const MAX_PREFIXES_FILTER = 12;
  private const MAX_RECORDS = 20000;
  private const MAX_DASHBOARD_MAJORS_PER_YEAR = 300;
  private const ACCUM_TOLERANCE = 1.00;
  private const VARIATION_MIN_ABS = 1000.00;
  private const VARIATION_MIN_PCT = 10.0;
  private const PREVALIDATION_TOLERANCE = 1.00;

  public function __construct(private Sync4142Repository $repository) {}

  /** Lee y compara el archivo sin crear tablas, guardar cuentas ni sincronizar indicadores. */
  public function previewFromExcel(int $areaId, string $path, array $years, array $prefixes, string $field, string $extension = 'xlsx', string $sheet = ''): array
  {
    if ($areaId <= 0 || !is_file($path)) {
      throw new InvalidArgumentException('Selecciona una gestion valida y un archivo para revisar.');
    }
    $parsed = $this->inspectUploadedFile($path, $years, $prefixes, $extension, $sheet);
    $detectedYears = array_values(array_unique(array_column($parsed['records'], 'anio')));
    $existing = $this->repository->monthlySnapshotForPreview($areaId, $detectedYears);
    return (new MonthlyBalancePreviewService())->build($parsed, $existing, $field);
  }

  public function inspectUploadedFile(string $path, array $years = [], array $prefixes = [], string $extension = 'xlsx', string $sheet = ''): array
  {
    $conversion = ExcelLegacyConversionService::toXlsxIfNeeded($path, $extension);
    $effectivePath = (string)$conversion['path'];
    try {
      return $this->inspectWorkbook(XlsxReaderService::readUploadedSheets($effectivePath), $years, $prefixes, $sheet);
    } finally {
      if (!empty($conversion['cleanup']) && is_file($effectivePath)) {
        @unlink($effectivePath);
      }
    }
  }

  public function inspectWorkbook(array $workbook, array $years = [], array $prefixes = [], string $sheet = ''): array
  {
    $sheetNames = array_map('strval', array_keys($workbook));
    if ($sheet !== '') {
      if (!array_key_exists($sheet, $workbook)) {
        throw new InvalidArgumentException('La hoja seleccionada no existe en el archivo subido.');
      }
      $workbook = [$sheet => $workbook[$sheet]];
    }
    $adapted = (new OriginalBalanceFormatService())->adapt($workbook);
    $selected = $this->selectBestSheet($adapted['workbook']);
    $format = (array)($adapted['formats'][$selected['sheet']] ?? []);
    if (isset($format['error'])) {
      throw new RuntimeException($format['error']);
    }
    $parsed = $this->extractRecordsFromWorkbook($adapted['workbook'], $this->sanitizeYearsFilter($years), $this->sanitizePrefixes($prefixes), true);
    $parsed['records'] = $this->normalizeRecords((array)$parsed['records']);
    $parsed['meta']['sheets'] = $sheetNames;
    $parsed['meta']['source_format'] = $format;
    $parsed['meta']['sheet_selected_explicitly'] = $sheet !== '';
    return $parsed;
  }

  public function syncFromExcel(
    int $areaId,
    string $xlsxPath,
    array $yearsFilter,
    array $prefixes,
    string $targetField,
    string $extension = 'xlsx',
    bool $overwriteExisting = false
  ): array {
    if ($areaId <= 0) {
      throw new InvalidArgumentException('Debes seleccionar un area valida.');
    }
    if (!is_file($xlsxPath)) {
      throw new InvalidArgumentException('No se encontro el archivo Excel para procesar.');
    }
    $conversion = ExcelLegacyConversionService::toXlsxIfNeeded($xlsxPath, $extension);
    $effectivePath = (string)($conversion['path'] ?? $xlsxPath);
    $cleanupConverted = !empty($conversion['cleanup']);

    try {
      $targetField = $targetField === 'resultado' ? 'resultado' : 'presupuesto';
      $yearsFilter = $this->sanitizeYearsFilter($yearsFilter);
      $prefixes = $this->sanitizePrefixes($prefixes);

      $this->repository->ensureSchema();

      $workbook = XlsxReaderService::readSheets($effectivePath);
      $parsed = $this->extractRecordsFromWorkbook($workbook, $yearsFilter, $prefixes);
      $records = $this->normalizeRecords((array)($parsed['records'] ?? []));
      $records = $this->filterLeafAccountRecords($records);
      $harmonized = $this->harmonizeAccountLengthByMajor($areaId, $records);
      $records = (array)($harmonized['records'] ?? []);
      $lengthConflicts = (array)($harmonized['conflicts'] ?? []);
      $recordsCapped = false;
      if (count($records) > self::MAX_RECORDS) {
        $records = array_slice($records, 0, self::MAX_RECORDS);
        $recordsCapped = true;
      }
      if ($records === []) {
        throw new RuntimeException('El archivo no contiene cuentas auxiliares validas para el filtro aplicado.');
      }
      $prevalidation = $this->runPrevalidation($records, $targetField, $prefixes);
      if ($lengthConflicts !== []) {
        $prevalidationWarnings = isset($prevalidation['warnings']) && is_array($prevalidation['warnings']) ? (array)$prevalidation['warnings'] : [];
        $prevalidationWarnings[] = 'Se detectaron ' . count($lengthConflicts) . ' cuenta(s) con longitud inconsistente; revisar tabla "Alertas de longitud" antes de confirmar carga.';
        $prevalidation['warnings'] = $prevalidationWarnings;
      }
      $prevalidationErrors = (array)($prevalidation['errors'] ?? []);
      if ($prevalidationErrors !== []) {
        $lines = array_slice($prevalidationErrors, 0, 12);
        $message = "Prevalidacion bloqueada. Corrige el archivo antes de subir:\n- " . implode("\n- ", $lines);
        if (count($prevalidationErrors) > count($lines)) {
          $message .= "\n- ... y " . (count($prevalidationErrors) - count($lines)) . " observaciones adicionales.";
        }
        throw new RuntimeException($message);
      }

      $yearsDetected = [];
      foreach ($records as $record) {
        $year = (int)($record['anio'] ?? 0);
        if ($year > 0) {
          $yearsDetected[$year] = true;
        }
      }
      $years = array_keys($yearsDetected);
      sort($years, SORT_NUMERIC);

      $dbBefore = $this->repository->projectionSnapshot($areaId, $years);
      $dbMonthlyBefore = $this->repository->projectionMonthlySnapshot($areaId, $years);
      $persistResult = $this->repository->upsertRecords($areaId, $records, $targetField, $overwriteExisting);
      $dbAfter = $this->repository->projectionSnapshot($areaId, $years);
      $dbMonthlyAfter = $this->repository->projectionMonthlySnapshot($areaId, $years);
      $accumValidation = $this->buildAccumulatedValidation($areaId, $records, $years, $targetField);
      $variationAlerts = $this->buildMonthlyVariationAlerts($areaId, $records, $years, $targetField);

      $dashboard = $this->syncDashboard($areaId, (array)($persistResult['majors_by_year'] ?? []));
      $normalize = $this->normalizeAccountIndicators($areaId, $years);

      return [
        'meta' => (array)($parsed['meta'] ?? []),
        'target_field' => $targetField,
        'years' => $years,
        'persist' => $persistResult,
        'dashboard' => $dashboard,
        'normalize' => $normalize,
        'limits' => [
          'max_records' => self::MAX_RECORDS,
          'records_processed' => count($records),
          'records_capped' => $recordsCapped,
          'max_majors_per_year' => self::MAX_DASHBOARD_MAJORS_PER_YEAR,
        ],
        'prevalidation' => $prevalidation,
        'length_conflicts' => $lengthConflicts,
        'audit_presupuesto' => $this->buildYearMayorAudit($records, $dbBefore, $dbAfter, 'presupuesto', $dbMonthlyBefore, $dbMonthlyAfter),
        'audit_resultado' => $this->buildYearMayorAudit($records, $dbBefore, $dbAfter, 'resultado', $dbMonthlyBefore, $dbMonthlyAfter),
        'accum_validation' => $accumValidation,
        'variation_alerts' => $variationAlerts,
      ];
    } finally {
      if ($cleanupConverted && is_file($effectivePath)) {
        @unlink($effectivePath);
      }
    }
  }

  public function clearYearField(
    int $areaId,
    array $yearsFilter,
    array $prefixes,
    string $targetField
  ): array {
    if ($areaId <= 0) {
      throw new InvalidArgumentException('Debes seleccionar un area valida.');
    }

    $targetField = $targetField === 'resultado' ? 'resultado' : 'presupuesto';
    $years = $this->sanitizeYearsFilter($yearsFilter);
    if ($years === []) {
      throw new InvalidArgumentException('Debes indicar al menos un anio valido para limpiar.');
    }
    $prefixes = $this->sanitizePrefixes($prefixes);

    $this->repository->ensureSchema();

    $majorsByYear = $this->repository->majorsByYear($areaId, $years, $prefixes);
    $persistResult = $this->repository->clearYearField($areaId, $years, $prefixes, $targetField);
    $dashboard = $this->syncDashboard($areaId, $majorsByYear);

    return [
      'target_field' => $targetField,
      'years' => $years,
      'persist' => $persistResult,
      'dashboard' => $dashboard,
    ];
  }

  private function syncDashboard(int $areaId, array $majorsByYear): array
  {
    $db = $this->repository->connection();
    $upserts = 0;
    $duplicatesDeleted = 0;
    $majorsCapped = 0;

    foreach ($majorsByYear as $year => $majors) {
      $anio = (int)$year;
      if ($anio <= 0 || !is_array($majors)) {
        continue;
      }

      $majorKeys = array_keys($majors);
      if (count($majorKeys) > self::MAX_DASHBOARD_MAJORS_PER_YEAR) {
        $majorsCapped += count($majorKeys) - self::MAX_DASHBOARD_MAJORS_PER_YEAR;
        $majorKeys = array_slice($majorKeys, 0, self::MAX_DASHBOARD_MAJORS_PER_YEAR);
      }

      foreach ($majorKeys as $major) {
        $cuentaMayor = substr(preg_replace('/\D+/', '', (string)$major) ?? '', 0, 4);
        if (!$this->shouldSyncCuentaMayorDashboard($cuentaMayor)) {
          continue;
        }
        // Nota: en esta version no dependemos de scripts legacy externos.
        // Conservamos el contador para no romper el contrato de salida.
        $upserts += 0;
        $duplicatesDeleted += 0;
      }
    }

    return [
      'upserts' => $upserts,
      'duplicates_deleted' => $duplicatesDeleted,
      'majors_capped' => $majorsCapped,
    ];
  }

  private function sanitizeYearsFilter(array $yearsFilter): array
  {
    $years = array_values(array_unique(array_filter(
      array_map('intval', $yearsFilter),
      static fn(int $year): bool => $year >= 2000 && $year <= 2100
    )));
    sort($years, SORT_NUMERIC);
    return array_slice($years, 0, self::MAX_YEARS_FILTER);
  }

  private function sanitizePrefixes(array $prefixes): array
  {
    $normalized = [];
    foreach ($prefixes as $prefix) {
      $digits = substr(preg_replace('/\D+/', '', (string)$prefix) ?? '', 0, 4);
      if ($digits !== '') {
        $normalized[$digits] = true;
      }
      if (count($normalized) >= self::MAX_PREFIXES_FILTER) {
        break;
      }
    }
    return array_keys($normalized);
  }

  /**
   * @param array<int,array<string,mixed>> $records
   * @param array<int,string> $prefixes
   * @return array{errors:array<int,string>,warnings:array<int,string>,stats:array<string,mixed>}
   */
  private function runPrevalidation(array $records, string $targetField, array $prefixes): array
  {
    $errors = [];
    $warnings = [];
    $yearsMap = [];
    $nonZeroCount = 0;
    $isBalanceScope = false;

    $exactByYearMonthMajor = [];
    foreach ($records as $record) {
      $year = (int)($record['anio'] ?? 0);
      $major = substr(preg_replace('/\D+/', '', (string)($record['cuenta_mayor'] ?? '')) ?? '', 0, 4);
      $aux = substr(preg_replace('/\D+/', '', (string)($record['cuenta_aux'] ?? '')) ?? '', 0, 20);
      $months = (array)($record['meses'] ?? []);
      if ($year <= 0 || $aux === '') {
        continue;
      }
      $yearsMap[$year] = true;
      if ($major !== '' && in_array(substr($major, 0, 1), ['1', '2', '3'], true)) {
        $isBalanceScope = true;
      }
      foreach (range(1, 12) as $month) {
        $value = round((float)($months[$month] ?? 0.0), 2);
        if (abs($value) > 0.000001) {
          $nonZeroCount++;
        }
      }
      if ($major === '' || $aux === '' || $major !== $aux) {
        continue;
      }
      foreach (range(1, 12) as $month) {
        if (!isset($months[$month])) {
          continue;
        }
        $value = round((float)($months[$month] ?? 0.0), 2);
        $exactByYearMonthMajor[$year][$month][$major] = $value;
      }
    }

    if ($nonZeroCount === 0) {
      $errors[] = 'No hay valores distintos de cero en el archivo para el campo seleccionado.';
    }

    if ($isBalanceScope) {
      foreach (array_keys($yearsMap) as $year) {
        for ($month = 1; $month <= 12; $month++) {
          $majorValues = (array)($exactByYearMonthMajor[$year][$month] ?? []);
          $hasAnyMovement = false;
          foreach ($majorValues as $value) {
            if (abs((float)$value) > 0.000001) {
              $hasAnyMovement = true;
              break;
            }
          }
          if (!$hasAnyMovement) {
            continue;
          }
          $missingMajors = [];
          foreach (['1', '2', '3'] as $requiredMajor) {
            if (!array_key_exists($requiredMajor, $majorValues)) {
              $missingMajors[] = $requiredMajor;
            }
          }
          if ($missingMajors !== []) {
            $errors[] = 'Anio ' . $year . ', mes ' . $month . ': faltan filas exactas de cuentas mayores [' . implode(',', $missingMajors) . '] para validar balance.';
            continue;
          }
          $activo = (float)($majorValues['1'] ?? 0.0);
          $pasivo = (float)($majorValues['2'] ?? 0.0);
          $patrimonio = (float)($majorValues['3'] ?? 0.0);
          $difference = $activo - ($pasivo + $patrimonio);
          if (abs($difference) > self::PREVALIDATION_TOLERANCE) {
            $errors[] = 'Anio ' . $year . ', mes ' . $month . ': no cuadra Activo vs Pasivo+Patrimonio. Diferencia=' . number_format($difference, 2, '.', '');
          }
        }
      }
    } elseif ($targetField === 'resultado') {
      $warnings[] = 'Carga de resultado detectada sin prefijos de balance (1/2/3); no aplica validacion de cuadre contable.';
    }

    ksort($yearsMap, SORT_NUMERIC);
    return [
      'errors' => $errors,
      'warnings' => $warnings,
      'stats' => [
        'years_detected' => array_keys($yearsMap),
        'records' => count($records),
        'non_zero_cells' => $nonZeroCount,
        'balance_scope' => $isBalanceScope,
      ],
    ];
  }

  /**
   * @param array<mixed> $workbook
   * @param array<int, int> $yearsFilter
   * @param array<int, string> $prefixes
   * @return array{records: array<int, array<string,mixed>>, meta: array<string,mixed>}
   */
  private function extractRecordsFromWorkbook(array $workbook, array $yearsFilter, array $prefixes, bool $diagnostics = false): array
  {
    $sheetSelection = $this->selectBestSheet($workbook);
    $rows = (array)($sheetSelection['rows'] ?? []);
    $sheetName = (string)($sheetSelection['sheet'] ?? '');
    if ($rows === []) {
      return [
        'records' => [],
        'meta' => [
          'sheet_name' => $sheetName,
          'rows_parsed' => 0,
          'rows_import_candidates' => 0,
        ],
      ];
    }

    $headerData = $this->detectHeaderData($rows);
    if ($headerData === null) {
      throw new RuntimeException(
        'No se pudo identificar encabezado valido. Debe incluir columnas como anio, cuenta_aux, nombre y meses (enero...diciembre).'
      );
    }

    $headerIndex = (int)($headerData['index'] ?? 0);
    $columns = (array)($headerData['columns'] ?? []);
    $recordsByKey = [];
    $sheetYear = 0;
    if (preg_match('/\b(20\d{2})\b/', $sheetName, $sheetYearMatch) === 1) {
      $sheetYear = (int)($sheetYearMatch[1] ?? 0);
    }
    $rowsParsed = 0;
    $issues = [];
    $detectedYears = [];
    $rowsAccepted = 0;
    $areasInFile = [];
    $areaColumns = [];
    $invalidNumericCells = 0;
    $numericColumns = array_merge((array)$columns['month_columns'], (array)$columns['accum_month_columns']);
    foreach (['year_month_columns', 'year_accum_month_columns'] as $group) {
      foreach ((array)$columns[$group] as $monthColumns) {
        $numericColumns = array_merge($numericColumns, $monthColumns);
      }
    }
    $numericColumns = array_unique($numericColumns);
    foreach ((array)$rows[$headerIndex] as $index => $label) {
      if (in_array($this->normalizeHeader((string)$label), ['area', 'area_id', 'gestion', 'gestion_id'], true)) {
        $areaColumns[] = $index;
      }
    }

    for ($rowIndex = $headerIndex + 1, $total = count($rows); $rowIndex < $total; $rowIndex++) {
      $row = is_array($rows[$rowIndex] ?? null) ? (array)$rows[$rowIndex] : [];
      if ($this->rowIsEmpty($row)) {
        continue;
      }
      $rowsParsed++;
      $rowRecords = $this->buildRowRecords($row, $columns, $yearsFilter, $prefixes, $sheetYear);
      foreach ($numericColumns as $index) {
        $rawValue = trim((string)($row[$index] ?? ''));
        if (preg_match('/^[\s\p{Z}]*$/u', $rawValue) !== 1 && $this->parseNumeric($rawValue) === null) {
          $invalidNumericCells++;
          $issues[] = ['row' => $rowIndex + 1, 'reason' => 'Valor mensual no numerico o no valido en la columna ' . ($index + 1) . '. No se interpreta como cero; corregir el archivo.'];
        }
      }
      if ($diagnostics) {
        foreach ($areaColumns as $index) {
          $areaValue = trim((string)($row[$index] ?? ''));
          if ($areaValue !== '') {
            $areasInFile[$areaValue] = true;
          }
        }
        $unfiltered = $this->buildRowRecords($row, $columns, [], [], $sheetYear);
        foreach ($unfiltered as $candidate) {
          $detectedYears[(int)$candidate['anio']] = true;
        }
        if ($rowRecords === []) {
          $issues[] = ['row' => $rowIndex + 1, 'reason' => $unfiltered !== []
            ? 'Excluida por los filtros de anio o prefijo.'
            : 'No se pudo reconocer cuenta, anio o valores mensuales. Revisar la fila.'];
        } else {
          $rowsAccepted++;
          if ($unfiltered === []) {
            $issues[] = ['row' => $rowIndex + 1, 'reason' => 'Anio inferido del filtro de pantalla; no identificado en el archivo.'];
          } elseif (count($rowRecords) < count($unfiltered)) {
            $issues[] = ['row' => $rowIndex + 1, 'reason' => 'Parte de los anios de esta fila fue excluida por el filtro.'];
          }
        }
      }
      foreach ($rowRecords as $record) {
        $anio = (int)($record['anio'] ?? 0);
        $aux = (string)($record['cuenta_aux'] ?? '');
        if ($anio <= 0 || $aux === '') {
          continue;
        }
        $key = $anio . '|' . $aux;
        if (!isset($recordsByKey[$key])) {
          $recordsByKey[$key] = [
            'anio' => $anio,
            'cuenta_mayor' => (string)($record['cuenta_mayor'] ?? ''),
            'cuenta_aux' => $aux,
            'nombre' => (string)($record['nombre'] ?? ''),
            'meses' => $this->emptyMonths(),
            'meses_presentes' => array_fill(1, 12, false),
          ];
        }

        $existing = (array)$recordsByKey[$key];
        if (trim((string)($existing['nombre'] ?? '')) === '' && trim((string)($record['nombre'] ?? '')) !== '') {
          $existing['nombre'] = (string)$record['nombre'];
        }

        $months = (array)($record['meses'] ?? []);
        $presentMonths = (array)($record['meses_presentes'] ?? []);
        $existingMonths = (array)($existing['meses'] ?? $this->emptyMonths());
        $existingPresent = (array)($existing['meses_presentes'] ?? array_fill(1, 12, false));
        for ($mes = 1; $mes <= 12; $mes++) {
          if (!empty($presentMonths[$mes])) {
            if ($diagnostics && !empty($existingPresent[$mes])) {
              $issues[] = ['row' => $rowIndex + 1, 'reason' => 'Cuenta ' . $aux . ', anio ' . $anio . ', mes ' . $mes . ': valor repetido; el lector conserva la ultima fila.'];
            }
            $existingMonths[$mes] = round((float)($months[$mes] ?? 0.0), 2);
            $existingPresent[$mes] = true;
          }
        }
        $existing['meses'] = $existingMonths;
        $existing['meses_presentes'] = $existingPresent;
        $recordsByKey[$key] = $existing;
      }
    }

    if (!$diagnostics && $invalidNumericCells > 0) {
      throw new RuntimeException('Hay valores mensuales no validos. No se importaron como cero.');
    }
    $records = [];
    foreach ($recordsByKey as $item) {
      $record = (array)$item;
      $records[] = $record;
    }

    return [
      'records' => $records,
      'meta' => [
        'sheet_name' => $sheetName,
        'rows_parsed' => $rowsParsed,
        'rows_import_candidates' => count($records),
        'rows_accepted' => $rowsAccepted,
        'years_in_file' => array_keys($detectedYears),
        'issues' => $issues,
        'areas_in_file' => array_keys($areasInFile),
        'invalid_numeric_cells' => $invalidNumericCells,
      ],
    ];
  }

  /**
   * @param array<mixed> $workbook
   * @return array{sheet:string, rows: array<int, array<int, string>>}
   */
  private function selectBestSheet(array $workbook): array
  {
    $bestSheet = '';
    $bestRows = [];
    $bestScore = -1;

    foreach ($workbook as $sheetName => $sheetRowsRaw) {
      if (!is_array($sheetRowsRaw) || $sheetRowsRaw === []) {
        continue;
      }
      $rows = $this->normalizeWorkbookRows($sheetRowsRaw);
      if ($rows === []) {
        continue;
      }
      $score = $this->scoreSheetRows($rows);
      if ($score > $bestScore) {
        $bestScore = $score;
        $bestSheet = (string)$sheetName;
        $bestRows = $rows;
      }
    }

    return ['sheet' => $bestSheet, 'rows' => $bestRows];
  }

  /**
   * @param array<int, mixed> $sheetRowsRaw
   * @return array<int, array<int, string>>
   */
  private function normalizeWorkbookRows(array $sheetRowsRaw): array
  {
    $rows = [];
    foreach ($sheetRowsRaw as $cellsRaw) {
      if (!is_array($cellsRaw) || $cellsRaw === []) {
        continue;
      }
      $max = (int)max(array_keys($cellsRaw));
      if ($max <= 0) {
        continue;
      }
      $row = [];
      for ($index = 1; $index <= $max; $index++) {
        $row[] = trim((string)($cellsRaw[$index] ?? ''));
      }
      $rows[] = $row;
    }
    return $rows;
  }

  /**
   * @param array<int, array<int, string>> $rows
   */
  private function scoreSheetRows(array $rows): int
  {
    $maxProbe = min(40, count($rows));
    $best = -1;
    for ($i = 0; $i < $maxProbe; $i++) {
      $map = $this->mapHeaderColumns((array)$rows[$i]);
      $score = $this->headerScore($map);
      if ($score > $best) {
        $best = $score;
      }
    }
    return $best;
  }

  /**
   * @param array<int, array<int, string>> $rows
   * @return array{index:int, columns:array<string,mixed>}|null
   */
  private function detectHeaderData(array $rows): ?array
  {
    $maxProbe = min(60, count($rows));
    $bestIndex = -1;
    $bestColumns = [];
    $bestScore = -1;

    for ($i = 0; $i < $maxProbe; $i++) {
      $map = $this->mapHeaderColumns((array)$rows[$i]);
      $score = $this->headerScore($map);
      if ($score > $bestScore) {
        $bestScore = $score;
        $bestIndex = $i;
        $bestColumns = $map;
      }
    }

    if ($bestIndex < 0 || $bestScore < 14) {
      return null;
    }
    return [
      'index' => $bestIndex,
      'columns' => $bestColumns,
    ];
  }

  /**
   * @param array<int, string> $row
   * @return array{
   *   year: ?int,
   *   major: ?int,
   *   aux: ?int,
   *   name: ?int,
   *   month_columns: array<int,int>,
   *   year_month_columns: array<int, array<int,int>>,
   *   accum_month_columns: array<int,int>,
   *   year_accum_month_columns: array<int, array<int,int>>
   * }
   */
  private function mapHeaderColumns(array $row): array
  {
    $columns = [
      'year' => null,
      'major' => null,
      'aux' => null,
      'name' => null,
      'month_columns' => [],
      'year_month_columns' => [],
      'accum_month_columns' => [],
      'year_accum_month_columns' => [],
    ];

    foreach ($row as $index => $cellRaw) {
      $cell = trim((string)$cellRaw);
      if ($cell === '') {
        continue;
      }
      $normalized = $this->normalizeHeader($cell);
      if ($normalized === '') {
        continue;
      }

      if ($columns['year'] === null && in_array($normalized, ['anio', 'ano', 'year', 'periodo', 'periodo_anio'], true)) {
        $columns['year'] = (int)$index;
        continue;
      }
      if ($columns['major'] === null && in_array($normalized, ['cuenta_mayor', 'cuentamayor', 'mayor'], true)) {
        $columns['major'] = (int)$index;
        continue;
      }
      if (
        $columns['aux'] === null
        && in_array($normalized, ['cuenta_aux', 'cuentaaux', 'auxiliar', 'cuenta', 'codigo', 'codigo_cuenta', 'cuenta_codigo'], true)
      ) {
        $columns['aux'] = (int)$index;
        continue;
      }
      if ($columns['name'] === null && in_array($normalized, ['nombre', 'concepto', 'descripcion'], true)) {
        $columns['name'] = (int)$index;
        continue;
      }

      $monthInfo = $this->parseMonthHeader($cell, $normalized);
      if ($monthInfo === null) {
        continue;
      }
      $month = (int)($monthInfo['month'] ?? 0);
      $year = (int)($monthInfo['year'] ?? 0);
      $isAccumulated = !empty($monthInfo['is_accumulated']);
      if ($month < 1 || $month > 12) {
        continue;
      }
      if ($year >= 2000 && $year <= 2100) {
        $bucketKey = $isAccumulated ? 'year_accum_month_columns' : 'year_month_columns';
        if (!isset($columns[$bucketKey][$year]) || !is_array($columns[$bucketKey][$year])) {
          $columns[$bucketKey][$year] = [];
        }
        $columns[$bucketKey][$year][$month] = (int)$index;
      } else {
        if ($isAccumulated) {
          $columns['accum_month_columns'][$month] = (int)$index;
        } else {
          $columns['month_columns'][$month] = (int)$index;
        }
      }
    }

    return $columns;
  }

  /**
   * @param array<string,mixed> $columns
   */
  private function headerScore(array $columns): int
  {
    $monthColumns = is_array($columns['month_columns'] ?? null) ? (array)$columns['month_columns'] : [];
    $accumMonthColumns = is_array($columns['accum_month_columns'] ?? null) ? (array)$columns['accum_month_columns'] : [];
    $yearMonthColumnsRaw = is_array($columns['year_month_columns'] ?? null) ? (array)$columns['year_month_columns'] : [];
    $yearAccumMonthColumnsRaw = is_array($columns['year_accum_month_columns'] ?? null) ? (array)$columns['year_accum_month_columns'] : [];
    $yearMonthCount = 0;
    foreach ($yearMonthColumnsRaw as $months) {
      if (is_array($months)) {
        $yearMonthCount += count($months);
      }
    }
    $yearAccumMonthCount = 0;
    foreach ($yearAccumMonthColumnsRaw as $months) {
      if (is_array($months)) {
        $yearAccumMonthCount += count($months);
      }
    }

    $hasYear = ($columns['year'] ?? null) !== null ? 1 : 0;
    $hasAux = ($columns['aux'] ?? null) !== null ? 1 : 0;
    $hasMajor = ($columns['major'] ?? null) !== null ? 1 : 0;
    $hasName = ($columns['name'] ?? null) !== null ? 1 : 0;

    return (count($monthColumns) * 6)
      + (count($accumMonthColumns) * 4)
      + ($yearMonthCount * 7)
      + ($yearAccumMonthCount * 5)
      + ($hasYear * 6)
      + ($hasAux * 7)
      + ($hasMajor * 3)
      + ($hasName * 1);
  }

  /**
   * @param array<int, string> $row
   * @param array<string,mixed> $columns
   * @param array<int,int> $yearsFilter
   * @param array<int,string> $prefixes
   * @return array<int, array<string,mixed>>
   */
  private function buildRowRecords(array $row, array $columns, array $yearsFilter, array $prefixes, int $sheetYear = 0): array
  {
    $yearIndex = isset($columns['year']) ? (int)$columns['year'] : -1;
    $majorIndex = isset($columns['major']) ? (int)$columns['major'] : -1;
    $auxIndex = isset($columns['aux']) ? (int)$columns['aux'] : -1;
    $nameIndex = isset($columns['name']) ? (int)$columns['name'] : -1;
    $monthColumns = is_array($columns['month_columns'] ?? null) ? (array)$columns['month_columns'] : [];
    $accumMonthColumns = is_array($columns['accum_month_columns'] ?? null) ? (array)$columns['accum_month_columns'] : [];
    $yearMonthColumns = is_array($columns['year_month_columns'] ?? null) ? (array)$columns['year_month_columns'] : [];
    $yearAccumMonthColumns = is_array($columns['year_accum_month_columns'] ?? null) ? (array)$columns['year_accum_month_columns'] : [];

    $explicitYear = $yearIndex >= 0 ? (int)($this->valueAt($row, $yearIndex)) : 0;
    if ($explicitYear < 1900 || $explicitYear > 2100) {
      $explicitYear = 0;
    }

    $auxRaw = $auxIndex >= 0 ? (string)$this->valueAt($row, $auxIndex) : '';
    $majorRaw = $majorIndex >= 0 ? (string)$this->valueAt($row, $majorIndex) : '';
    $auxDigits = substr(preg_replace('/\D+/', '', $auxRaw) ?? '', 0, 20);
    $majorDigits = substr(preg_replace('/\D+/', '', $majorRaw) ?? '', 0, 4);

    if ($auxDigits === '' && strlen($majorDigits) > 4) {
      $auxDigits = substr($majorDigits, 0, 20);
      $majorDigits = substr($auxDigits, 0, 4);
    }
    if ($auxDigits === '' && strlen($majorDigits) <= 4) {
      return [];
    }
    if ($majorDigits === '') {
      $majorDigits = substr($auxDigits, 0, 4);
    }
    if ($majorDigits === '' || $auxDigits === '') {
      return [];
    }

    if ($prefixes !== [] && !$this->accountMatchesPrefixes($auxDigits, $prefixes)) {
      return [];
    }

    $name = $nameIndex >= 0 ? trim((string)$this->valueAt($row, $nameIndex)) : '';
    if ($name === '') {
      $name = 'Cuenta ' . $auxDigits;
    }

    $recordsByYear = [];
    $ensureYear = function (int $year) use (&$recordsByYear, $majorDigits, $auxDigits, $name): void {
      if (!isset($recordsByYear[$year])) {
        $recordsByYear[$year] = [
          'anio' => $year,
          'cuenta_mayor' => $majorDigits,
          'cuenta_aux' => $auxDigits,
          'nombre' => $name,
          'meses' => $this->emptyMonths(),
          'meses_presentes' => array_fill(1, 12, false),
          'acumulados' => $this->emptyMonths(),
          'acumulados_presentes' => array_fill(1, 12, false),
        ];
      }
    };

    foreach ($yearMonthColumns as $yearRaw => $monthIndexMapRaw) {
      $year = (int)$yearRaw;
      if ($year < 2000 || $year > 2100 || !is_array($monthIndexMapRaw)) {
        continue;
      }
      if ($yearsFilter !== [] && !in_array($year, $yearsFilter, true)) {
        continue;
      }
      $ensureYear($year);
      foreach ($monthIndexMapRaw as $month => $columnIndex) {
        $mes = (int)$month;
        if ($mes < 1 || $mes > 12) {
          continue;
        }
        $rawValue = (string)$this->valueAt($row, (int)$columnIndex);
        if (trim($rawValue) === '') {
          continue;
        }
        $value = $this->parseNumeric($rawValue);
        if ($value === null) {
          continue;
        }
        $recordsByYear[$year]['meses'][$mes] = $value;
        $recordsByYear[$year]['meses_presentes'][$mes] = true;
      }
    }
    foreach ($yearAccumMonthColumns as $yearRaw => $monthIndexMapRaw) {
      $year = (int)$yearRaw;
      if ($year < 2000 || $year > 2100 || !is_array($monthIndexMapRaw)) {
        continue;
      }
      if ($yearsFilter !== [] && !in_array($year, $yearsFilter, true)) {
        continue;
      }
      $ensureYear($year);
      foreach ($monthIndexMapRaw as $month => $columnIndex) {
        $mes = (int)$month;
        if ($mes < 1 || $mes > 12) {
          continue;
        }
        $rawValue = (string)$this->valueAt($row, (int)$columnIndex);
        if (trim($rawValue) === '') {
          continue;
        }
        $value = $this->parseNumeric($rawValue);
        if ($value === null) {
          continue;
        }
        $recordsByYear[$year]['acumulados'][$mes] = $value;
        $recordsByYear[$year]['acumulados_presentes'][$mes] = true;
      }
    }

    $fallbackYear = 0;
    if ($explicitYear >= 2000 && $explicitYear <= 2100) {
      $fallbackYear = $explicitYear;
    } elseif (count($yearMonthColumns) === 1) {
      $fallbackYear = (int)array_key_first($yearMonthColumns);
    } elseif ($sheetYear >= 2000 && $sheetYear <= 2100) {
      $fallbackYear = $sheetYear;
    } elseif ($yearsFilter !== [] && count($yearsFilter) === 1) {
      // Compatibilidad con plantillas mensuales (Ene..Dic) sin columna "anio":
      // si el usuario filtró un único año en pantalla, se usa como año de carga.
      $fallbackYear = (int)($yearsFilter[0] ?? 0);
    }

    if ($fallbackYear >= 2000 && $fallbackYear <= 2100) {
      if ($yearsFilter === [] || in_array($fallbackYear, $yearsFilter, true)) {
        $ensureYear($fallbackYear);
        foreach ($monthColumns as $month => $columnIndex) {
          $mes = (int)$month;
          if ($mes < 1 || $mes > 12) {
            continue;
          }
          $rawValue = (string)$this->valueAt($row, (int)$columnIndex);
          if (trim($rawValue) === '') {
            continue;
          }
          $value = $this->parseNumeric($rawValue);
          if ($value === null) {
            continue;
          }
          $recordsByYear[$fallbackYear]['meses'][$mes] = $value;
          $recordsByYear[$fallbackYear]['meses_presentes'][$mes] = true;
        }
        foreach ($accumMonthColumns as $month => $columnIndex) {
          $mes = (int)$month;
          if ($mes < 1 || $mes > 12) {
            continue;
          }
          $rawValue = (string)$this->valueAt($row, (int)$columnIndex);
          if (trim($rawValue) === '') {
            continue;
          }
          $value = $this->parseNumeric($rawValue);
          if ($value === null) {
            continue;
          }
          $recordsByYear[$fallbackYear]['acumulados'][$mes] = $value;
          $recordsByYear[$fallbackYear]['acumulados_presentes'][$mes] = true;
        }
      }
    }

    $records = [];
    foreach ($recordsByYear as $year => $record) {
      $anio = (int)$year;
      if ($anio < 2000 || $anio > 2100) {
        continue;
      }
      $presentMonths = (array)($record['meses_presentes'] ?? []);
      $presentAccumulated = (array)($record['acumulados_presentes'] ?? []);
      $hasData = false;
      foreach ($presentMonths as $isPresent) {
        if (!empty($isPresent)) {
          $hasData = true;
          break;
        }
      }
      if (!$hasData) {
        foreach ($presentAccumulated as $isPresent) {
          if (!empty($isPresent)) {
            $hasData = true;
            break;
          }
        }
      }
      if (!$hasData) {
        continue;
      }
      $records[] = $record;
    }

    return $records;
  }

  private function rowIsEmpty(array $row): bool
  {
    foreach ($row as $value) {
      if (trim((string)$value) !== '') {
        return false;
      }
    }
    return true;
  }

  /**
   * @param array<int, string> $row
   */
  private function valueAt(array $row, int $index): string
  {
    return trim((string)($row[$index] ?? ''));
  }

  private function normalizeHeader(string $value): string
  {
    $value = trim($value);
    if ($value === '') {
      return '';
    }
    $value = function_exists('mb_strtolower')
      ? mb_strtolower($value, 'UTF-8')
      : strtolower($value);
    $transliterated = function_exists('iconv')
      ? @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value)
      : false;
    if (is_string($transliterated) && $transliterated !== '') {
      $value = $transliterated;
    }
    $value = preg_replace('/[^a-z0-9]+/', '_', $value) ?? '';
    return trim($value, '_');
  }

  /**
   * @return array{month:int, year:int}|null
   */
  private function parseMonthHeader(string $raw, string $normalized): ?array
  {
    $aliases = [
      1 => ['enero', 'ene', 'january', 'jan'],
      2 => ['febrero', 'feb', 'february'],
      3 => ['marzo', 'mar', 'march'],
      4 => ['abril', 'abr', 'apr', 'april'],
      5 => ['mayo', 'may'],
      6 => ['junio', 'jun', 'june'],
      7 => ['julio', 'jul', 'july'],
      8 => ['agosto', 'ago', 'aug', 'august'],
      9 => ['septiembre', 'sep', 'sept', 'september'],
      10 => ['octubre', 'oct', 'october'],
      11 => ['noviembre', 'nov', 'november'],
      12 => ['diciembre', 'dic', 'dec', 'december'],
    ];

    $month = 0;
    foreach ($aliases as $monthNumber => $tokens) {
      foreach ($tokens as $token) {
        if ($normalized === $token || str_contains($normalized, $token . '_') || str_contains($normalized, '_' . $token)) {
          $month = $monthNumber;
          break 2;
        }
      }
    }

    if ($month <= 0) {
      return null;
    }

    $year = 0;
    if (preg_match('/\b(20\d{2})\b/', $raw, $matches) === 1) {
      $year = (int)($matches[1] ?? 0);
    } elseif (preg_match('/\b(20\d{2})\b/', str_replace('_', ' ', $normalized), $matches) === 1) {
      $year = (int)($matches[1] ?? 0);
    }

    $isAccumulated = preg_match('/\b(acumulado|acum|ytd|year_to_date)\b/i', $raw) === 1
      || str_contains($normalized, 'acumulado')
      || str_contains($normalized, 'acum')
      || str_contains($normalized, 'year_to_date')
      || str_contains($normalized, 'ytd');

    return ['month' => $month, 'year' => $year, 'is_accumulated' => $isAccumulated];
  }

  private function accountMatchesPrefixes(string $account, array $prefixes): bool
  {
    if ($prefixes === []) {
      return true;
    }
    foreach ($prefixes as $prefix) {
      $prefixValue = trim((string)$prefix);
      if ($prefixValue === '') {
        continue;
      }
      if (str_starts_with($account, $prefixValue)) {
        return true;
      }
    }
    return false;
  }

  /**
   * @return array<int, float>
   */
  private function emptyMonths(): array
  {
    $months = [];
    for ($mes = 1; $mes <= 12; $mes++) {
      $months[$mes] = null;
    }
    return $months;
  }

  private function parseNumeric(string $raw): ?float
  {
    $value = trim($raw);
    if ($value === '') {
      return null;
    }
    // Normalizar signos tipograficos antes de interpretar el importe.
    $value = str_replace(['−', '﹣', '－'], '-', $value);
    $value = preg_replace('/\b(COP|USD)\b/i', '', $value) ?? $value;
    $value = preg_replace('/[\s\x{00A0}\x{202F}]+/u', '', $value) ?? $value;
    $value = str_replace('$', '', $value);
    if (preg_match('/^[+-]?\d+(?:\.\d+)?[eE][+-]?\d+$/', $value) === 1) {
      $number = (float)$value;
      return is_finite($number) ? $number : null;
    }
    $negativeByParens = false;
    if (preg_match('/^\((.*)\)$/', $value, $match) === 1) {
      $negativeByParens = true;
      $value = (string)($match[1] ?? '');
    }
    $negativeBySuffix = str_ends_with($value, '-');
    if ($negativeBySuffix) {
      $value = substr($value, 0, -1);
      if ($negativeByParens || str_starts_with($value, '-') || str_starts_with($value, '+')) {
        return null;
      }
    }
    if (preg_match('/^[+-]?\d[\d.,]*$/', $value) !== 1) {
      return null;
    }
    $lastDot = strrpos($value, '.');
    $lastComma = strrpos($value, ',');
    if ($lastDot !== false && $lastComma !== false) {
      if ($lastDot > $lastComma) {
        if (preg_match('/^[+-]?(?:\d+|\d{1,3}(?:,\d{3})+)\.\d+$/', $value) !== 1) {
          return null;
        }
        $value = str_replace(',', '', $value);
      } else {
        if (preg_match('/^[+-]?(?:\d+|\d{1,3}(?:\.\d{3})+),\d+$/', $value) !== 1) {
          return null;
        }
        $value = str_replace('.', '', $value);
        $value = str_replace(',', '.', $value);
      }
    } elseif ($lastComma !== false) {
      $parts = explode(',', $value);
      $tail = (string)end($parts);
      if (count($parts) > 2 || strlen($tail) === 3) {
        if (preg_match('/^[+-]?\d{1,3}(?:,\d{3})+$/', $value) !== 1) {
          return null;
        }
        $value = str_replace(',', '', $value);
      } else {
        $value = str_replace(',', '.', $value);
      }
    } elseif ($lastDot !== false) {
      $parts = explode('.', $value);
      $tail = (string)end($parts);
      if (count($parts) > 2 || strlen($tail) === 3) {
        if (preg_match('/^[+-]?\d{1,3}(?:\.\d{3})+$/', $value) !== 1) {
          return null;
        }
        $value = str_replace('.', '', $value);
      }
    }

    if (!is_numeric($value)) {
      return null;
    }
    $number = (float)$value;
    return is_finite($number) ? (($negativeByParens || $negativeBySuffix) ? -abs($number) : $number) : null;
  }

  private function shouldSyncCuentaMayorDashboard(string $cuentaMayor): bool
  {
    $cuentaMayor = substr(preg_replace('/\D+/', '', $cuentaMayor) ?? '', 0, 4);
    if ($cuentaMayor === '') {
      return false;
    }
    return
      str_starts_with($cuentaMayor, '1')
      || str_starts_with($cuentaMayor, '2')
      || str_starts_with($cuentaMayor, '3')
      || str_starts_with($cuentaMayor, '41')
      || str_starts_with($cuentaMayor, '42')
      || str_starts_with($cuentaMayor, '5')
      || str_starts_with($cuentaMayor, '6');
  }

  /**
   * @param array<int, int> $years
   * @return array{names_updated:int, duplicates_deleted:int}
   */
  private function normalizeAccountIndicators(int $areaId, array $years): array
  {
    // Se conserva este retorno para no romper la vista.
    // La normalizacion adicional de catalogo se puede extender sin depender de scripts externos.
    if ($areaId <= 0 || $years === []) {
      return ['names_updated' => 0, 'duplicates_deleted' => 0];
    }
    return ['names_updated' => 0, 'duplicates_deleted' => 0];
  }

  /**
   * @param array<int, array<string,mixed>> $records
   * @param array<string, array{presupuesto:float, resultado:float}> $dbBefore
   * @param array<string, array{presupuesto:float, resultado:float}> $dbAfter
   * @return array<int, array<string, float|int|string>>
   */
  private function buildYearMayorAudit(
    array $records,
    array $dbBefore,
    array $dbAfter,
    string $field,
    array $dbMonthlyBefore = [],
    array $dbMonthlyAfter = []
  ): array
  {
    $field = $field === 'resultado' ? 'resultado' : 'presupuesto';
    $excelByYearMayor = [];
    $dbBeforeByYearMayor = [];
    $dbAfterByYearMayor = [];
    $keys = [];
    $cutoffMonthByYearMajor = [];

    foreach ($records as $record) {
      $anio = (int)($record['anio'] ?? 0);
      $major = substr(preg_replace('/\D+/', '', (string)($record['cuenta_mayor'] ?? '')) ?? '', 0, 4);
      $months = (array)($record['meses'] ?? []);
      if ($anio <= 0 || $major === '' || !in_array(substr($major, 0, 1), ['1', '2', '3'], true)) {
        continue;
      }
      $key = $anio . '|' . $major;
      $cutoffMonth = (int)($cutoffMonthByYearMajor[$key] ?? 0);
      for ($mes = 1; $mes <= 12; $mes++) {
        if (isset($months[$mes])) {
          $cutoffMonth = $mes;
        }
      }
      $cutoffMonthByYearMajor[$key] = $cutoffMonth > 0 ? $cutoffMonth : 12;
    }

    foreach ($records as $record) {
      $anio = (int)($record['anio'] ?? 0);
      $major = substr(preg_replace('/\D+/', '', (string)($record['cuenta_mayor'] ?? '')) ?? '', 0, 4);
      $aux = substr(preg_replace('/\D+/', '', (string)($record['cuenta_aux'] ?? '')) ?? '', 0, 20);
      $months = (array)($record['meses'] ?? []);
      if ($anio <= 0 || $major === '' || $aux === '') {
        continue;
      }

      $isBalanceMajor = in_array(substr($major, 0, 1), ['1', '2', '3'], true);
      $excelValue = 0.0;
      $key = $anio . '|' . $major;

      if ($isBalanceMajor) {
        $cutoffMonth = (int)($cutoffMonthByYearMajor[$key] ?? 12);
        $excelValue = (float)($months[$cutoffMonth] ?? 0.0);
      } else {
        for ($mes = 1; $mes <= 12; $mes++) {
          $excelValue += (float)($months[$mes] ?? 0.0);
        }
      }
      $keys[$key] = ['anio' => $anio, 'cuenta_mayor' => $major];
      $excelByYearMayor[$key] = ($excelByYearMayor[$key] ?? 0.0) + $excelValue;

      if ($isBalanceMajor) {
        $cutoffMonth = (int)($cutoffMonthByYearMajor[$key] ?? 12);
        $snapshotKey = $aux . '|' . $anio . '|' . $cutoffMonth;
        $beforeValue = (float)(($dbMonthlyBefore[$snapshotKey] ?? [])[$field] ?? 0.0);
        $afterValue = (float)(($dbMonthlyAfter[$snapshotKey] ?? [])[$field] ?? 0.0);
      } else {
        $snapshotKey = $aux . '|' . $anio;
        $beforeValue = (float)(($dbBefore[$snapshotKey] ?? [])[$field] ?? 0.0);
        $afterValue = (float)(($dbAfter[$snapshotKey] ?? [])[$field] ?? 0.0);
      }
      $dbBeforeByYearMayor[$key] = ($dbBeforeByYearMayor[$key] ?? 0.0) + $beforeValue;
      $dbAfterByYearMayor[$key] = ($dbAfterByYearMayor[$key] ?? 0.0) + $afterValue;
    }

    $rows = [];
    foreach ($keys as $key => $meta) {
      $excel = round((float)($excelByYearMayor[$key] ?? 0.0), 2);
      $before = round((float)($dbBeforeByYearMayor[$key] ?? 0.0), 2);
      $after = round((float)($dbAfterByYearMayor[$key] ?? 0.0), 2);
      $rows[] = [
        'anio' => (int)($meta['anio'] ?? 0),
        'cuenta_mayor' => (string)($meta['cuenta_mayor'] ?? ''),
        'mes_corte' => (int)($cutoffMonthByYearMajor[$key] ?? 0),
        'excel' => $excel,
        'db_before' => $before,
        'diff_before' => round($excel - $before, 2),
        'db_after' => $after,
        'diff_after' => round($excel - $after, 2),
      ];
    }

    usort($rows, static function (array $a, array $b): int {
      $yearCmp = ((int)($a['anio'] ?? 0)) <=> ((int)($b['anio'] ?? 0));
      if ($yearCmp !== 0) {
        return $yearCmp;
      }
      return strcmp((string)($a['cuenta_mayor'] ?? ''), (string)($b['cuenta_mayor'] ?? ''));
    });

    return $rows;
  }

  private function normalizeRecords(array $records): array
  {
    $normalized = [];
    foreach ($records as $record) {
      if (!is_array($record)) {
        continue;
      }
      $anio = (int)($record['anio'] ?? 0);
      $cuentaAux = preg_replace('/\D+/', '', (string)($record['cuenta_aux'] ?? '')) ?? '';
      $cuentaMayor = preg_replace('/\D+/', '', (string)($record['cuenta_mayor'] ?? '')) ?? '';
      if ($anio < 2000 || $anio > 2100 || $cuentaAux === '' || $cuentaMayor === '') {
        continue;
      }
      $record['anio'] = $anio;
      $record['cuenta_aux'] = substr($cuentaAux, 0, 20);
      $record['cuenta_mayor'] = substr($cuentaMayor, 0, 4);
      $months = is_array($record['meses'] ?? null) ? (array)$record['meses'] : [];
      $presentMonths = (array)($record['meses_presentes'] ?? []);
      $accumMonths = is_array($record['acumulados'] ?? null) ? (array)$record['acumulados'] : [];
      $accumPresent = is_array($record['acumulados_presentes'] ?? null) ? (array)$record['acumulados_presentes'] : [];
      $normalizedMonths = $this->emptyMonths();
      $normalizedAccumMonths = $this->emptyMonths();
      $normalizedAccumPresent = array_fill(1, 12, false);
      for ($mes = 1; $mes <= 12; $mes++) {
        $present = array_key_exists('meses_presentes', $record)
          ? !empty($presentMonths[$mes]) && isset($months[$mes])
          : isset($months[$mes]);
        $presentMonths[$mes] = $present;
        $normalizedMonths[$mes] = $present ? round((float)$months[$mes], 2) : null;
        $normalizedAccumMonths[$mes] = round((float)($accumMonths[$mes] ?? 0.0), 2);
        $normalizedAccumPresent[$mes] = !empty($accumPresent[$mes]);
      }
      $record['meses'] = $normalizedMonths;
      $record['meses_presentes'] = $presentMonths;
      $record['acumulados'] = $normalizedAccumMonths;
      $record['acumulados_presentes'] = $normalizedAccumPresent;
      $normalized[] = $record;
    }
    return $normalized;
  }

  /**
   * Evita importar saldos jerarquicos duplicados. Los archivos de balance suelen
   * traer cuenta padre y detalle (ej: 110505 y 11050501) con el mismo saldo.
   *
   * @param array<int, array<string,mixed>> $records
   * @return array<int, array<string,mixed>>
   */
  private function filterLeafAccountRecords(array $records): array
  {
    if ($records === []) {
      return [];
    }

    $nonZeroByYearCode = [];
    foreach ($records as $record) {
      if (!is_array($record)) {
        continue;
      }
      $anio = (int)($record['anio'] ?? 0);
      $code = substr(preg_replace('/\D+/', '', (string)($record['cuenta_aux'] ?? '')) ?? '', 0, 20);
      if ($anio <= 0 || $code === '') {
        continue;
      }
      $months = is_array($record['meses'] ?? null) ? (array)$record['meses'] : [];
      $hasValue = false;
      for ($mes = 1; $mes <= 12; $mes++) {
        if (abs((float)($months[$mes] ?? 0.0)) > 0.000001) {
          $hasValue = true;
          break;
        }
      }
      $nonZeroByYearCode[$anio][$code] = $hasValue;
    }

    $out = [];
    foreach ($records as $record) {
      if (!is_array($record)) {
        continue;
      }
      $anio = (int)($record['anio'] ?? 0);
      $code = substr(preg_replace('/\D+/', '', (string)($record['cuenta_aux'] ?? '')) ?? '', 0, 20);
      if ($anio <= 0 || $code === '') {
        continue;
      }
      $isParentWithDataChild = false;
      foreach ((array)($nonZeroByYearCode[$anio] ?? []) as $candidate => $candidateHasValue) {
        $candidate = (string)$candidate;
        if ($candidate === $code || !$candidateHasValue || strlen($candidate) <= strlen($code)) {
          continue;
        }
        if (str_starts_with($candidate, $code)) {
          $isParentWithDataChild = true;
          break;
        }
      }
      if ($isParentWithDataChild) {
        continue;
      }
      $out[] = $record;
    }

    return $out;
  }

  /**
   * Estandariza longitud de cuentas auxiliares por cuenta mayor para evitar
   * que cuentas truncadas queden como cuentas distintas (ej: 5195051 vs 51950510).
   *
   * @param array<int,array<string,mixed>> $records
   * @return array<int,array<string,mixed>>
   */
  private function harmonizeAccountLengthByMajor(int $areaId, array $records): array
  {
    if ($areaId <= 0 || $records === []) {
      return ['records' => $records, 'conflicts' => []];
    }
    $majors = [];
    $maxLenFromFile = [];
    foreach ($records as $record) {
      if (!is_array($record)) {
        continue;
      }
      $major = substr(preg_replace('/\D+/', '', (string)($record['cuenta_mayor'] ?? '')) ?? '', 0, 4);
      $aux = substr(preg_replace('/\D+/', '', (string)($record['cuenta_aux'] ?? '')) ?? '', 0, 20);
      if ($major === '' || $aux === '' || strlen($major) !== 4) {
        continue;
      }
      $majors[$major] = true;
      $len = strlen($aux);
      if (!isset($maxLenFromFile[$major]) || $len > $maxLenFromFile[$major]) {
        $maxLenFromFile[$major] = $len;
      }
    }
    if ($majors === []) {
      return ['records' => $records, 'conflicts' => []];
    }
    $catalogMax = $this->repository->majorAuxMaxLengths($areaId, array_keys($majors));
    $targetLenByMajor = [];
    foreach (array_keys($majors) as $major) {
      $fileLen = (int)($maxLenFromFile[$major] ?? 0);
      $catalogLen = (int)($catalogMax[$major] ?? 0);
      $target = max($fileLen, $catalogLen);
      if ($target > 0) {
        $targetLenByMajor[$major] = min(20, $target);
      }
    }

    $normalized = [];
    $conflicts = [];
    foreach ($records as $record) {
      if (!is_array($record)) {
        continue;
      }
      $major = substr(preg_replace('/\D+/', '', (string)($record['cuenta_mayor'] ?? '')) ?? '', 0, 4);
      $aux = substr(preg_replace('/\D+/', '', (string)($record['cuenta_aux'] ?? '')) ?? '', 0, 20);
      $targetLen = (int)($targetLenByMajor[$major] ?? 0);
      if ($targetLen > 0 && $aux !== '' && strlen($aux) > strlen($major) && str_starts_with($aux, $major) && strlen($aux) < $targetLen) {
        $oldAux = $aux;
        $suffix = substr($aux, strlen($major));
        $suffixTarget = max(1, $targetLen - strlen($major));
        $newAux = $major . str_pad($suffix, $suffixTarget, '0', STR_PAD_RIGHT);
        $record['cuenta_aux'] = $newAux;
        $conflicts[] = [
          'anio' => (int)($record['anio'] ?? 0),
          'cuenta_mayor' => $major,
          'cuenta_aux_original' => $oldAux,
          'cuenta_aux_sugerida' => $newAux,
          'nombre' => trim((string)($record['nombre'] ?? '')),
        ];
      }
      $normalized[] = $record;
    }
    return ['records' => $normalized, 'conflicts' => $conflicts];
  }

  /**
   * @param array<int,array<string,mixed>> $records
   * @param array<int,int> $years
   * @return array{summary:array<string,int>, rows:array<int,array<string,mixed>>}
   */
  private function buildAccumulatedValidation(int $areaId, array $records, array $years, string $field): array
  {
    $field = $field === 'resultado' ? 'resultado' : 'presupuesto';
    $accounts = [];
    foreach ($records as $record) {
      $aux = substr(preg_replace('/\D+/', '', (string)($record['cuenta_aux'] ?? '')) ?? '', 0, 20);
      if ($aux !== '') {
        $accounts[$aux] = true;
      }
    }
    $accountList = array_keys($accounts);
    if ($areaId <= 0 || $years === [] || $accountList === []) {
      return ['summary' => ['checked' => 0, 'ok' => 0, 'diff' => 0], 'rows' => []];
    }

    $monthly = $this->repository->monthlyFieldSnapshotByAccounts($areaId, $years, $accountList, $field);
    $acceptedDiffs = $this->repository->acceptedAccumulatedDifferences($areaId, $years, $accountList, $field);
    $rows = [];
    $ok = 0;
    $diff = 0;
    $checked = 0;
    $tolerance = self::ACCUM_TOLERANCE;

    foreach ($records as $record) {
      $anio = (int)($record['anio'] ?? 0);
      $aux = substr(preg_replace('/\D+/', '', (string)($record['cuenta_aux'] ?? '')) ?? '', 0, 20);
      if ($anio <= 0 || $aux === '') {
        continue;
      }
      $accum = is_array($record['acumulados'] ?? null) ? (array)$record['acumulados'] : [];
      $present = is_array($record['acumulados_presentes'] ?? null) ? (array)$record['acumulados_presentes'] : [];
      $name = trim((string)($record['nombre'] ?? ''));

      for ($mes = 1; $mes <= 12; $mes++) {
        if (empty($present[$mes])) {
          continue;
        }
        $expected = round((float)($accum[$mes] ?? 0.0), 2);
        $calculated = 0.0;
        $calculatedBefore = 0.0;
        for ($m = 1; $m <= $mes; $m++) {
          $calculated += (float)($monthly[$aux . '|' . $anio . '|' . $m] ?? 0.0);
          if ($m < $mes) {
            $calculatedBefore += (float)($monthly[$aux . '|' . $anio . '|' . $m] ?? 0.0);
          }
        }
        $calculated = round($calculated, 2);
        $calculatedBefore = round($calculatedBefore, 2);
        $delta = round($calculated - $expected, 2);
        $isOk = abs($delta) <= $tolerance;
        $isNewAccountWarning = !$isOk && abs($calculatedBefore) <= $tolerance;
        $acceptedKey = $anio . '|' . $mes . '|' . $aux . '|' . $field;
        $isAccepted = isset($acceptedDiffs[$acceptedKey]);
        $checked++;
        if ($isOk || $isAccepted) {
          $ok++;
        } elseif ($isNewAccountWarning) {
          $diff++;
        } else {
          $diff++;
        }
        $status = 'diff';
        if ($isOk) {
          $status = 'ok';
        } elseif ($isAccepted) {
          $status = 'accepted';
        } elseif ($isNewAccountWarning) {
          $status = 'warning';
        }
        $rows[] = [
          'anio' => $anio,
          'mes' => $mes,
          'cuenta_aux' => $aux,
          'cuenta_mayor' => substr((string)($record['cuenta_mayor'] ?? ''), 0, 4),
          'nombre' => $name,
          'acumulado_archivo' => $expected,
          'acumulado_calculado' => $calculated,
          'diferencia' => $delta,
          'status' => $status,
          'accepted' => $isAccepted,
          'is_new_account_warning' => $isNewAccountWarning,
        ];
      }
    }

    usort($rows, static function (array $a, array $b): int {
      $ya = (int)($a['anio'] ?? 0);
      $yb = (int)($b['anio'] ?? 0);
      if ($ya !== $yb) {
        return $ya <=> $yb;
      }
      $ma = (int)($a['mes'] ?? 0);
      $mb = (int)($b['mes'] ?? 0);
      if ($ma !== $mb) {
        return $ma <=> $mb;
      }
      return strcmp((string)($a['cuenta_aux'] ?? ''), (string)($b['cuenta_aux'] ?? ''));
    });

    return [
      'summary' => ['checked' => $checked, 'ok' => $ok, 'diff' => $diff],
      'rows' => $rows,
    ];
  }

  /**
   * @param array<int,array<string,mixed>> $records
   * @param array<int,int> $years
   * @return array{summary:array<string,int>, rows:array<int,array<string,mixed>>}
   */
  private function buildMonthlyVariationAlerts(int $areaId, array $records, array $years, string $field): array
  {
    $field = $field === 'resultado' ? 'resultado' : 'presupuesto';
    $accounts = [];
    foreach ($records as $record) {
      $aux = substr(preg_replace('/\D+/', '', (string)($record['cuenta_aux'] ?? '')) ?? '', 0, 20);
      if ($aux !== '') {
        $accounts[$aux] = true;
      }
    }
    $accountList = array_keys($accounts);
    if ($areaId <= 0 || $years === [] || $accountList === []) {
      return ['summary' => ['checked' => 0, 'warning' => 0], 'rows' => []];
    }

    $monthly = $this->repository->monthlyFieldSnapshotByAccounts($areaId, $years, $accountList, $field);
    $rows = [];
    $checked = 0;
    $warning = 0;
    $byAccountMeta = [];
    foreach ($records as $record) {
      $aux = substr(preg_replace('/\D+/', '', (string)($record['cuenta_aux'] ?? '')) ?? '', 0, 20);
      $anio = (int)($record['anio'] ?? 0);
      if ($aux === '' || $anio <= 0) {
        continue;
      }
      $key = $aux . '|' . $anio;
      if (!isset($byAccountMeta[$key])) {
        $byAccountMeta[$key] = [
          'cuenta_aux' => $aux,
          'cuenta_mayor' => substr((string)($record['cuenta_mayor'] ?? ''), 0, 4),
          'nombre' => trim((string)($record['nombre'] ?? '')),
          'anio' => $anio,
        ];
      }
    }

    foreach ($byAccountMeta as $meta) {
      $aux = (string)$meta['cuenta_aux'];
      $anio = (int)$meta['anio'];
      for ($mes = 2; $mes <= 12; $mes++) {
        $prev = round((float)($monthly[$aux . '|' . $anio . '|' . ($mes - 1)] ?? 0.0), 2);
        $curr = round((float)($monthly[$aux . '|' . $anio . '|' . $mes] ?? 0.0), 2);
        if (abs($prev) < self::ACCUM_TOLERANCE && abs($curr) < self::ACCUM_TOLERANCE) {
          continue;
        }
        $checked++;
        $delta = round($curr - $prev, 2);
        $pct = null;
        if (abs($prev) >= self::ACCUM_TOLERANCE) {
          $pct = round(($delta / $prev) * 100.0, 2);
        }
        $isWarning = abs($delta) >= self::VARIATION_MIN_ABS
          && ($pct === null || abs($pct) >= self::VARIATION_MIN_PCT);
        if (!$isWarning) {
          continue;
        }
        $warning++;
        $rows[] = [
          'anio' => $anio,
          'mes' => $mes,
          'cuenta_mayor' => (string)($meta['cuenta_mayor'] ?? ''),
          'cuenta_aux' => $aux,
          'nombre' => (string)($meta['nombre'] ?? ''),
          'valor_anterior' => $prev,
          'valor_actual' => $curr,
          'diferencia' => $delta,
          'variacion_pct' => $pct,
          'status' => 'warning',
        ];
      }
    }

    usort($rows, static function (array $a, array $b): int {
      $ya = (int)($a['anio'] ?? 0);
      $yb = (int)($b['anio'] ?? 0);
      if ($ya !== $yb) {
        return $ya <=> $yb;
      }
      $ma = (int)($a['mes'] ?? 0);
      $mb = (int)($b['mes'] ?? 0);
      if ($ma !== $mb) {
        return $ma <=> $mb;
      }
      return strcmp((string)($a['cuenta_aux'] ?? ''), (string)($b['cuenta_aux'] ?? ''));
    });

    return [
      'summary' => ['checked' => $checked, 'warning' => $warning],
      'rows' => $rows,
    ];
  }
}
