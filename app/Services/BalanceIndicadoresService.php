<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\BalanceIndicadoresRepository;
use InvalidArgumentException;
use RuntimeException;

final class BalanceIndicadoresService
{
  public function __construct(private BalanceIndicadoresRepository $repository) {}

  public function importCsv(string $csvPath, string $source = 'subida_otros_indicadores', bool $replaceYears = false): array
  {
    return $this->importFile($csvPath, 'csv', $source, $replaceYears);
  }

  public function importFile(string $filePath, string $extension, string $source = 'subida_otros_indicadores', bool $replaceYears = false): array
  {
    if (!is_file($filePath)) {
      throw new InvalidArgumentException('No se encontro el archivo para procesar.');
    }
    $this->repository->ensureSchema();

    $conversion = ExcelLegacyConversionService::toXlsxIfNeeded($filePath, $extension);
    $effectivePath = (string)($conversion['path'] ?? $filePath);
    $effectiveExtension = strtolower(trim((string)($conversion['extension'] ?? $extension)));
    $cleanupConverted = !empty($conversion['cleanup']);
    if ($effectiveExtension === 'xlsx') {
      $rows = $this->readXlsxRows($effectivePath);
    } else {
      $rows = $this->readCsvRows($effectivePath);
    }
    if ($cleanupConverted && is_file($effectivePath)) {
      @unlink($effectivePath);
    }
    return $this->importRows($rows, $source, $replaceYears);
  }

  private function importRows(array $rows, string $source, bool $replaceYears): array
  {
    if ($rows === []) {
      throw new RuntimeException('El archivo no contiene filas para importar.');
    }

    $format = $this->detectFormat($rows);
    $yearsToReplace = $replaceYears ? $this->extractYearsFromRows($rows, $format) : [];
    $deletedRows = 0;
    if ($replaceYears && $yearsToReplace !== []) {
      $deletedRows = $this->repository->deleteByYears($yearsToReplace);
    }
    if ($format === 'year_code_value') {
      $result = $this->importYearCodeValueRows($rows, $source);
      if ($replaceYears) {
        $result['replace_mode'] = true;
        $result['replaced_years'] = $yearsToReplace;
        $result['deleted_rows'] = $deletedRows;
      }
      return $result;
    }
    if ($format === 'balance_matrix') {
      $result = $this->importBalanceMatrixRows($rows, $source);
      if ($replaceYears) {
        $result['replace_mode'] = true;
        $result['replaced_years'] = $yearsToReplace;
        $result['deleted_rows'] = $deletedRows;
      }
      return $result;
    }
    throw new RuntimeException('No se pudo identificar la estructura del archivo. Usa columnas anio/cuenta_codigo/valor o Cuenta/Aux/Nombre con columnas por anio.');
  }

  private function extractYearsFromRows(array $rows, string $format): array
  {
    $yearsMap = [];
    if ($format === 'year_code_value') {
      foreach ($rows as $row) {
        if (!is_array($row) || count($row) < 3) {
          continue;
        }
        $first = trim((string)($row[0] ?? ''));
        if ($first === '' || str_starts_with(strtoupper($first), 'ANIO') || str_starts_with(strtoupper($first), 'AÑO')) {
          continue;
        }
        $year = (int)($row[0] ?? 0);
        if ($year > 0) {
          $yearsMap[$year] = true;
        }
      }
    } elseif ($format === 'balance_matrix') {
      $headerData = $this->locateBalanceHeaderRow($rows);
      $headerRow = (array)($headerData['header'] ?? []);
      foreach ($headerRow as $header) {
        $year = $this->extractYearFromHeader((string)$header);
        if ($year >= 2000 && $year <= 2100) {
          $yearsMap[$year] = true;
        }
      }
    }
    $years = array_keys($yearsMap);
    sort($years, SORT_NUMERIC);
    return $years;
  }

  private function importYearCodeValueRows(array $rows, string $source): array
  {
    $processed = 0;
    $imported = 0;
    $yearsMap = [];
    foreach ($rows as $row) {
      if (count($row) < 3) {
        continue;
      }
      $first = trim((string)($row[0] ?? ''));
      if ($first === '' || str_starts_with(strtoupper($first), 'ANIO')) {
        continue;
      }
      $processed++;
      $year = (int)($row[0] ?? 0);
      $code = preg_replace('/\D+/', '', (string)($row[1] ?? '')) ?? '';
      $name = trim((string)($row[3] ?? ''));
      $value = $this->parseNumeric((string)($row[2] ?? '0'));
      if ($year <= 0 || $code === '' || $code === '0') {
        continue;
      }
      $this->repository->upsert($year, $code, $value, $source, $name);
      $yearsMap[$year] = true;
      $imported++;
    }

    $years = array_keys($yearsMap);
    sort($years, SORT_NUMERIC);
    return [
      'processed' => $processed,
      'imported' => $imported,
      'years' => $years,
      'format_detected' => 'anio_cuenta_valor',
    ];
  }

  private function importBalanceMatrixRows(array $rows, string $source): array
  {
    $headerData = $this->locateBalanceHeaderRow($rows);
    $headerRow = (array)($headerData['header'] ?? []);
    $headerRowIndex = (int)($headerData['index'] ?? -1);
    if ($headerRow === []) {
      throw new RuntimeException('No se encontro encabezado en el archivo.');
    }

    $codeIndex = $this->detectCodeColumnIndex($headerRow);
    $nameIndex = $this->detectNameColumnIndex($headerRow);
    $yearIndexes = [];
    foreach ($headerRow as $index => $header) {
      $year = $this->extractYearFromHeader((string)$header);
      if ($year >= 2000 && $year <= 2100) {
        $yearIndexes[(int)$index] = $year;
      }
    }
    if ($codeIndex < 0 || $yearIndexes === [] || $headerRowIndex < 0) {
      throw new RuntimeException('La estructura de balance requiere columna Cuenta y columnas de anio (ej: 2025, 2024...).');
    }
    $firstYearColumn = min(array_keys($yearIndexes));
    if ($nameIndex < 0 && $firstYearColumn > ($codeIndex + 1)) {
      $nameIndex = $firstYearColumn - 1;
    }
    $auxIndexes = $this->detectAuxColumnIndexes($headerRow);
    if ($auxIndexes === [] && $nameIndex > $codeIndex) {
      for ($idx = $codeIndex + 1; $idx < $nameIndex; $idx++) {
        $auxIndexes[] = $idx;
      }
    }

    $processed = 0;
    $imported = 0;
    $yearsMap = [];
    foreach ($rows as $rowIndex => $row) {
      $values = array_map(static fn($value): string => trim((string)$value), $row);
      if ((int)$rowIndex <= $headerRowIndex) {
        continue;
      }
      if (implode('', $values) === '') {
        continue;
      }
      $code = $this->extractBestAccountCode($values, $codeIndex, $auxIndexes);
      if ($code === '' || $code === '0') {
        continue;
      }
      $name = $nameIndex >= 0 ? trim((string)($values[$nameIndex] ?? '')) : '';
      $processed++;
      foreach ($yearIndexes as $index => $year) {
        $rawValue = (string)($values[$index] ?? '');
        if (trim($rawValue) === '') {
          continue;
        }
        $value = $this->parseNumeric($rawValue);
        $this->repository->upsert($year, $code, $value, $source, $name);
        $yearsMap[$year] = true;
        $imported++;
      }
    }

    $years = array_keys($yearsMap);
    sort($years, SORT_NUMERIC);
    return [
      'processed' => $processed,
      'imported' => $imported,
      'years' => $years,
      'format_detected' => 'balance_matriz',
    ];
  }

  private function detectFormat(array $rows): string
  {
    foreach ($rows as $row) {
      if (!is_array($row) || $row === []) {
        continue;
      }
      $first = strtoupper(trim((string)($row[0] ?? '')));
      if ($first === '') {
        continue;
      }
      if (str_starts_with($first, 'ANIO') || str_starts_with($first, 'AÑO')) {
        return 'year_code_value';
      }
      $joined = strtoupper(implode('|', array_map(static fn($value): string => trim((string)$value), $row)));
      if (str_contains($joined, 'CUENTA') && preg_match('/\b20\d{2}\b/', $joined) === 1) {
        return 'balance_matrix';
      }
      if (count($row) >= 3 && is_numeric(trim((string)($row[0] ?? ''))) && is_numeric(trim((string)($row[2] ?? '0')))) {
        return 'year_code_value';
      }
    }
    return 'unknown';
  }

  private function readCsvRows(string $csvPath): array
  {
    $handle = fopen($csvPath, 'rb');
    if ($handle === false) {
      throw new InvalidArgumentException('No fue posible abrir el archivo CSV.');
    }
    $rows = [];
    while (($row = fgetcsv($handle, 0, ';')) !== false) {
      if (is_array($row)) {
        $rows[] = $row;
      }
    }
    fclose($handle);
    return $rows;
  }

  private function readXlsxRows(string $xlsxPath): array
  {
    $sheets = XlsxReaderService::readSheets($xlsxPath);
    $sheetCandidates = [];
    foreach ($sheets as $sheetName => $sheetRows) {
      if (!is_array($sheetRows) || $sheetRows === []) {
        continue;
      }
      $rows = [];
      foreach ($sheetRows as $cells) {
        if (!is_array($cells)) {
          continue;
        }
        if ($cells === []) {
          continue;
        }
        $max = (int)max(array_keys($cells));
        $row = [];
        for ($index = 1; $index <= $max; $index++) {
          $row[] = (string)($cells[$index] ?? '');
        }
        $rows[] = $row;
      }
      if ($rows !== []) {
        $sheetCandidates[] = [
          'name' => (string)$sheetName,
          'rows' => $rows,
        ];
      }
    }
    if ($sheetCandidates === []) {
      return [];
    }
    $bestRows = [];
    $bestScore = -1;
    foreach ($sheetCandidates as $candidate) {
      $candidateRows = (array)($candidate['rows'] ?? []);
      $score = $this->scoreBalanceSheetRows($candidateRows);
      if ($score > $bestScore) {
        $bestScore = $score;
        $bestRows = $candidateRows;
      }
    }
    return $bestRows;
  }

  private function scoreBalanceSheetRows(array $rows): int
  {
    if ($rows === []) {
      return -1;
    }
    $headerData = $this->locateBalanceHeaderRow($rows);
    $headerRow = (array)($headerData['header'] ?? []);
    if ($headerRow === []) {
      return 0;
    }
    $headerJoined = strtoupper(implode('|', array_map(
      static fn($value): string => trim((string)$value),
      $headerRow
    )));
    $hasCuenta = str_contains($headerJoined, 'CUENTA') ? 1 : 0;
    $yearCount = 0;
    foreach ($headerRow as $headerCell) {
      $year = $this->extractYearFromHeader((string)$headerCell);
      if ($year >= 2000 && $year <= 2100) {
        $yearCount++;
      }
    }
    // Priorizamos hojas con "Cuenta" y varias columnas de anio.
    return ($hasCuenta * 100) + ($yearCount * 10) + min(9, count($rows));
  }

  private function locateBalanceHeaderRow(array $rows): array
  {
    $bestIndex = -1;
    $bestRow = [];
    $fallbackIndex = -1;
    $fallbackRow = [];
    foreach ($rows as $rowIndex => $row) {
      if (!is_array($row)) {
        continue;
      }
      $normalized = array_map(static fn($value): string => trim((string)$value), $row);
      if (implode('', $normalized) === '') {
        continue;
      }
      $joined = strtoupper(implode('|', $normalized));
      if ($fallbackIndex < 0) {
        $fallbackIndex = (int)$rowIndex;
        $fallbackRow = $normalized;
      }
      $hasCuenta = str_contains($joined, 'CUENTA');
      $hasNombre = str_contains($joined, 'NOMBRE') || str_contains($joined, 'CONCEPTO') || str_contains($joined, 'DESCRIP');
      $hasYear = preg_match('/\b20\d{2}\b/', $joined) === 1;
      if ($hasCuenta && $hasYear) {
        $bestIndex = (int)$rowIndex;
        $bestRow = $normalized;
        if ($hasNombre) {
          break;
        }
      }
    }
    if ($bestIndex >= 0) {
      return ['index' => $bestIndex, 'header' => $bestRow];
    }
    return ['index' => $fallbackIndex, 'header' => $fallbackRow];
  }

  private function extractYearFromHeader(string $header): int
  {
    $raw = trim($header);
    if ($raw === '') {
      return 0;
    }
    if (preg_match('/\b(20\d{2})\b/', $raw, $matches) === 1) {
      return (int)($matches[1] ?? 0);
    }
    $year = (int)$raw;
    return ($year >= 2000 && $year <= 2100) ? $year : 0;
  }

  private function detectCodeColumnIndex(array $headerRow): int
  {
    foreach ($headerRow as $index => $header) {
      $value = strtolower(trim((string)$header));
      if ($value === 'cuenta' || $value === 'codigo' || $value === 'cuenta_codigo') {
        return (int)$index;
      }
    }
    return -1;
  }

  private function detectNameColumnIndex(array $headerRow): int
  {
    foreach ($headerRow as $index => $header) {
      $value = strtolower(trim((string)$header));
      if ($value === 'nombre' || $value === 'concepto' || $value === 'descripcion') {
        return (int)$index;
      }
    }
    return -1;
  }

  private function detectAuxColumnIndexes(array $headerRow): array
  {
    $indexes = [];
    foreach ($headerRow as $index => $header) {
      $value = strtolower(trim((string)$header));
      $normalized = preg_replace('/[^a-z0-9]/', '', $value) ?? '';
      if ($normalized === '') {
        continue;
      }
      if (preg_match('/^aux([1-9][0-9]*)?$/', $normalized) === 1) {
        $indexes[] = (int)$index;
      }
    }
    sort($indexes, SORT_NUMERIC);
    return $indexes;
  }

  private function extractBestAccountCode(array $values, int $codeIndex, array $auxIndexes): string
  {
    $candidates = [];
    $base = preg_replace('/\D+/', '', (string)($values[$codeIndex] ?? '')) ?? '';
    if ($base !== '') {
      $candidates[] = $base;
    }
    foreach ($auxIndexes as $auxIndex) {
      $candidate = preg_replace('/\D+/', '', (string)($values[$auxIndex] ?? '')) ?? '';
      if ($candidate !== '') {
        $candidates[] = $candidate;
      }
    }
    if ($candidates === []) {
      return '';
    }

    usort($candidates, static function (string $a, string $b): int {
      $lenCmp = strlen($b) <=> strlen($a);
      if ($lenCmp !== 0) {
        return $lenCmp;
      }
      return strcmp($a, $b);
    });
    return (string)($candidates[0] ?? '');
  }

  private function parseNumeric(string $raw): float
  {
    $value = trim($raw);
    if ($value === '') {
      return 0.0;
    }
    $negativeByParens = false;
    if (preg_match('/^\((.*)\)$/', $value, $match) === 1) {
      $negativeByParens = true;
      $value = (string)($match[1] ?? '');
    }
    $value = str_replace(["\xC2\xA0", ' '], '', $value);
    $value = preg_replace('/[^0-9,\.\-]/', '', $value) ?? '';
    if ($value === '' || $value === '-' || $value === '.' || $value === ',') {
      return 0.0;
    }
    $lastDot = strrpos($value, '.');
    $lastComma = strrpos($value, ',');
    if ($lastDot !== false && $lastComma !== false) {
      if ($lastDot > $lastComma) {
        $value = str_replace(',', '', $value);
      } else {
        $value = str_replace('.', '', $value);
        $value = str_replace(',', '.', $value);
      }
    } elseif ($lastComma !== false) {
      $parts = explode(',', $value);
      $tail = (string)end($parts);
      if (count($parts) > 2 || strlen($tail) === 3) {
        $value = str_replace(',', '', $value);
      } else {
        $value = str_replace(',', '.', $value);
      }
    } elseif ($lastDot !== false) {
      $parts = explode('.', $value);
      $tail = (string)end($parts);
      if (count($parts) > 2 || strlen($tail) === 3) {
        $value = str_replace('.', '', $value);
      }
    }
    if (!is_numeric($value)) {
      return 0.0;
    }
    $number = (float)$value;
    return $negativeByParens ? -abs($number) : $number;
  }

  public function availableYears(): array
  {
    $this->repository->ensureSchema();
    return $this->repository->years();
  }

  public function deleteYears(array $years): int
  {
    $this->repository->ensureSchema();
    return $this->repository->deleteByYears($years);
  }
}
