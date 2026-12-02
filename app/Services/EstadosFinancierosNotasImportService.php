<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\EstadosFinancierosNotasRepository;
use RuntimeException;

final class EstadosFinancierosNotasImportService
{
  public function __construct(private EstadosFinancierosNotasRepository $repository)
  {
  }

  public function importFile(
    string $filePath,
    string $extension,
    int $areaId,
    int $year,
    int $quarter,
    array $options = []
  ): array {
    if (!is_file($filePath)) {
      throw new RuntimeException('No se encontro el archivo para importar notas.');
    }
    if ($areaId <= 0 || $year <= 0 || $quarter < 1 || $quarter > 4) {
      throw new RuntimeException('Parametros invalidos para importar notas.');
    }

    $this->repository->ensureSchema();

    $normalizedExt = strtolower(trim($extension));
    $sheets = match ($normalizedExt) {
      'csv' => ['CSV' => $this->readCsvRows($filePath)],
      'xlsx' => $this->readXlsxSheets($filePath),
      'xls' => $this->readXlsSheets($filePath),
      default => throw new RuntimeException('Formato no soportado para notas. Usa CSV, XLSX o XLS.'),
    };

    $replacePeriod = !empty($options['replace_period']);
    $updateExisting = !array_key_exists('update_existing', $options) || !empty($options['update_existing']);

    $notes = $this->extractNotesFromSheets($sheets);
    if ($notes === []) {
      throw new RuntimeException('No se detectaron notas en el archivo. Verifica una hoja llamada NOTAS o columnas de nota/titulo/detalle.');
    }

    if ($replacePeriod) {
      $this->repository->softDeleteByPeriod($areaId, $year, $quarter);
    }

    $existingRows = $this->repository->listByPeriod($areaId, $year, $quarter);
    $existingByKey = [];
    foreach ($existingRows as $row) {
      $key = $this->noteKey((string)($row['tipo'] ?? ''), (string)($row['titulo'] ?? ''));
      if ($key !== '') {
        $existingByKey[$key] = $row;
      }
    }

    $created = 0;
    $updated = 0;
    $skipped = 0;
    $order = 100;
    foreach ($notes as $note) {
      $type = $this->normalizeType((string)($note['tipo'] ?? 'general'));
      $title = trim((string)($note['titulo'] ?? ''));
      $detail = trim((string)($note['detalle'] ?? ''));
      $source = trim((string)($note['origen'] ?? ''));
      if ($title === '' || $detail === '') {
        $skipped++;
        continue;
      }

      $key = $this->noteKey($type, $title);
      $targetOrder = max(1, (int)($note['orden'] ?? $order));
      if ($updateExisting && isset($existingByKey[$key])) {
        $existingId = (int)($existingByKey[$key]['id'] ?? 0);
        if ($existingId > 0) {
          $ok = $this->repository->update(
            $existingId,
            $areaId,
            $year,
            $quarter,
            $type,
            $title,
            $detail,
            $source,
            $targetOrder
          );
          if ($ok) {
            $updated++;
          } else {
            $skipped++;
          }
        } else {
          $skipped++;
        }
      } else {
        $id = $this->repository->create(
          $areaId,
          $year,
          $quarter,
          $type,
          $title,
          $detail,
          $source,
          $targetOrder
        );
        if ($id > 0) {
          $created++;
        } else {
          $skipped++;
        }
      }
      $order += 10;
    }

    return [
      'detected' => count($notes),
      'created' => $created,
      'updated' => $updated,
      'skipped' => $skipped,
      'replace_period' => $replacePeriod,
      'update_existing' => $updateExisting,
      'format' => $normalizedExt,
    ];
  }

  private function noteKey(string $type, string $title): string
  {
    $normalizedType = $this->normalizeType($type);
    $normalizedTitle = strtolower(trim($title));
    if ($normalizedType === '' || $normalizedTitle === '') {
      return '';
    }
    return $normalizedType . '|' . $normalizedTitle;
  }

  private function normalizeType(string $type): string
  {
    $candidate = strtolower(trim($type));
    $allowed = $this->repository->noteTypes();
    return in_array($candidate, $allowed, true) ? $candidate : 'general';
  }

  private function readCsvRows(string $filePath): array
  {
    $handle = fopen($filePath, 'rb');
    if ($handle === false) {
      return [];
    }
    $rows = [];
    while (($line = fgets($handle)) !== false) {
      $line = trim($line);
      if ($line === '') {
        continue;
      }
      $delimiter = str_contains($line, ';') ? ';' : ',';
      $row = str_getcsv($line, $delimiter);
      if (is_array($row)) {
        $rows[] = array_map(static fn($value): string => trim((string)$value), $row);
      }
    }
    fclose($handle);
    return $rows;
  }

  private function readXlsxSheets(string $filePath): array
  {
    $sheets = XlsxReaderService::readSheets($filePath);
    $out = [];
    if (!is_array($sheets)) {
      return $out;
    }
    $sheetCounter = 1;
    foreach ($sheets as $sheetRows) {
      if (!is_array($sheetRows)) {
        $sheetCounter++;
        continue;
      }
      $rows = [];
      foreach ($sheetRows as $cells) {
        if (!is_array($cells) || $cells === []) {
          continue;
        }
        $max = (int)max(array_keys($cells));
        $row = [];
        for ($index = 1; $index <= $max; $index++) {
          $row[] = trim((string)($cells[$index] ?? ''));
        }
        if ($row !== []) {
          $rows[] = $row;
        }
      }
      $out['Hoja ' . $sheetCounter] = $rows;
      $sheetCounter++;
    }
    return $out;
  }

  private function readXlsSheets(string $filePath): array
  {
    $commandData = $this->buildPowerShellXlsCommand($filePath);
    $command = (string)($commandData['command'] ?? '');
    $scriptPath = (string)($commandData['script_path'] ?? '');
    if ($command === '') {
      throw new RuntimeException('No se pudo preparar el lector XLS. Convierte el archivo a XLSX e intenta de nuevo.');
    }
    $lines = [];
    $exitCode = 0;
    try {
      @exec($command, $lines, $exitCode);
    } finally {
      if ($scriptPath !== '' && is_file($scriptPath)) {
        @unlink($scriptPath);
      }
    }
    if ($exitCode !== 0 || $lines === []) {
      throw new RuntimeException('No se pudo leer el archivo XLS automaticamente. Guardalo como XLSX y vuelve a subirlo.');
    }

    $out = [];
    $currentSheet = '';
    foreach ($lines as $lineRaw) {
      $line = (string)$lineRaw;
      if (str_starts_with($line, '__SHEET__' . "\t")) {
        $currentSheet = trim(substr($line, strlen('__SHEET__' . "\t")));
        if ($currentSheet === '') {
          $currentSheet = 'Hoja';
        }
        if (!isset($out[$currentSheet])) {
          $out[$currentSheet] = [];
        }
        continue;
      }
      if ($currentSheet === '') {
        continue;
      }
      $row = array_map(static fn($value): string => trim((string)$value), explode("\t", $line));
      if ((implode('', $row) !== '')) {
        $out[$currentSheet][] = $row;
      }
    }
    return $out;
  }

  private function buildPowerShellXlsCommand(string $filePath): array
  {
    $psScript = <<<'POWERSHELL'
$ErrorActionPreference = 'Stop'
param([string]$WorkbookPath)
$excel = $null
$workbook = $null
try {
  $excel = New-Object -ComObject Excel.Application
  $excel.Visible = $false
  $excel.DisplayAlerts = $false
  $workbook = $excel.Workbooks.Open($WorkbookPath)
  foreach ($ws in $workbook.Worksheets) {
    $name = [string]$ws.Name
    Write-Output ("__SHEET__`t" + $name)
    $used = $ws.UsedRange
    $rows = [Math]::Min(800, $used.Rows.Count)
    $cols = [Math]::Min(12, $used.Columns.Count)
    for ($r = 1; $r -le $rows; $r++) {
      $vals = @()
      for ($c = 1; $c -le $cols; $c++) {
        $value = [string]$ws.Cells.Item($r, $c).Text
        if ($null -eq $value) { $value = '' }
        $value = $value -replace "`r|`n", ' '
        $value = $value -replace "`t", ' '
        $vals += $value.Trim()
      }
      $raw = ($vals -join '')
      $raw = $raw -replace '\s', ''
      if ($raw -ne '') {
        Write-Output ($vals -join "`t")
      }
    }
  }
} finally {
  if ($workbook -ne $null) { $workbook.Close($false) | Out-Null }
  if ($excel -ne $null) { $excel.Quit() | Out-Null }
}
POWERSHELL;

    $tmpScript = tempnam(sys_get_temp_dir(), 'xls_notes_');
    if ($tmpScript === false) {
      return ['command' => '', 'script_path' => ''];
    }
    $scriptPath = $tmpScript . '.ps1';
    @unlink($tmpScript);
    $written = @file_put_contents($scriptPath, $psScript);
    if ($written === false) {
      return ['command' => '', 'script_path' => ''];
    }

    $command = 'powershell -NoProfile -ExecutionPolicy Bypass -File '
      . escapeshellarg($scriptPath)
      . ' -WorkbookPath '
      . escapeshellarg($filePath);
    return ['command' => $command, 'script_path' => $scriptPath];
  }

  private function extractNotesFromSheets(array $sheets): array
  {
    if ($sheets === []) {
      return [];
    }
    $targetSheets = [];
    foreach ($sheets as $name => $rows) {
      $sheetName = strtoupper(trim((string)$name));
      if (str_contains($sheetName, 'NOTA')) {
        $targetSheets[$name] = $rows;
      }
    }
    if ($targetSheets === []) {
      $targetSheets = $sheets;
    }

    $notes = [];
    foreach ($targetSheets as $sheetName => $rows) {
      $parsedStructured = $this->parseStructuredRows((array)$rows, (string)$sheetName);
      if ($parsedStructured !== []) {
        $notes = array_merge($notes, $parsedStructured);
        continue;
      }
      $parsedNarrative = $this->parseNarrativeRows((array)$rows, (string)$sheetName);
      if ($parsedNarrative !== []) {
        $notes = array_merge($notes, $parsedNarrative);
      }
    }

    // Deduplicar por tipo + titulo manteniendo el primer detalle no vacio.
    $unique = [];
    foreach ($notes as $note) {
      $type = $this->normalizeType((string)($note['tipo'] ?? 'general'));
      $title = trim((string)($note['titulo'] ?? ''));
      $detail = trim((string)($note['detalle'] ?? ''));
      if ($title === '' || $detail === '') {
        continue;
      }
      $key = $this->noteKey($type, $title);
      if ($key === '') {
        continue;
      }
      if (!isset($unique[$key])) {
        $unique[$key] = $note;
      }
    }
    return array_values($unique);
  }

  private function parseStructuredRows(array $rows, string $sheetName): array
  {
    if ($rows === []) {
      return [];
    }

    $headerIndex = -1;
    $titleCol = -1;
    $detailCol = -1;
    $typeCol = -1;
    $sourceCol = -1;
    $orderCol = -1;
    foreach ($rows as $index => $row) {
      if (!is_array($row)) {
        continue;
      }
      $normalized = array_map(static fn($value): string => strtolower(trim((string)$value)), $row);
      foreach ($normalized as $col => $value) {
        if ($titleCol < 0 && in_array($value, ['titulo', 'title', 'nota', 'nombre nota'], true)) {
          $titleCol = (int)$col;
          $headerIndex = (int)$index;
        }
        if ($detailCol < 0 && in_array($value, ['detalle', 'descripcion', 'texto'], true)) {
          $detailCol = (int)$col;
          $headerIndex = (int)$index;
        }
        if ($typeCol < 0 && in_array($value, ['tipo', 'categoria'], true)) {
          $typeCol = (int)$col;
          $headerIndex = (int)$index;
        }
        if ($sourceCol < 0 && in_array($value, ['origen', 'fuente', 'source'], true)) {
          $sourceCol = (int)$col;
          $headerIndex = (int)$index;
        }
        if ($orderCol < 0 && in_array($value, ['orden', 'orden_vis', 'order'], true)) {
          $orderCol = (int)$col;
          $headerIndex = (int)$index;
        }
      }
      if ($titleCol >= 0 && $detailCol >= 0) {
        break;
      }
    }
    if ($headerIndex < 0 || $titleCol < 0 || $detailCol < 0) {
      return [];
    }

    $notes = [];
    $order = 100;
    for ($i = $headerIndex + 1; $i < count($rows); $i++) {
      $row = is_array($rows[$i]) ? $rows[$i] : [];
      $title = trim((string)($row[$titleCol] ?? ''));
      $detail = trim((string)($row[$detailCol] ?? ''));
      if ($title === '' || $detail === '') {
        continue;
      }
      $type = $typeCol >= 0 ? trim((string)($row[$typeCol] ?? '')) : $this->inferType($title, $detail);
      $source = $sourceCol >= 0 ? trim((string)($row[$sourceCol] ?? '')) : ('Importado desde ' . $sheetName);
      $targetOrder = $orderCol >= 0 ? (int)($row[$orderCol] ?? 0) : 0;
      if ($targetOrder <= 0) {
        $targetOrder = $order;
      }
      $notes[] = [
        'tipo' => $this->normalizeType($type),
        'titulo' => $title,
        'detalle' => $detail,
        'origen' => $source,
        'orden' => $targetOrder,
      ];
      $order += 10;
    }
    return $notes;
  }

  private function parseNarrativeRows(array $rows, string $sheetName): array
  {
    if ($rows === []) {
      return [];
    }
    $notes = [];
    $current = null;
    $order = 100;
    foreach ($rows as $row) {
      $cells = is_array($row) ? array_map(static fn($value): string => trim((string)$value), $row) : [];
      if ($cells === []) {
        continue;
      }
      $first = (string)($cells[0] ?? '');
      $second = (string)($cells[1] ?? '');
      $anchor = trim($first . ' ' . $second);

      if (preg_match('/\bNOTA\s*([0-9A-Z\.]+)/i', $anchor, $match) === 1) {
        if (is_array($current) && trim((string)($current['detalle'] ?? '')) !== '') {
          $notes[] = $current;
        }
        $noteNumber = trim((string)($match[1] ?? ''));
        $titleCandidate = trim((string)preg_replace('/\bNOTA\s*[0-9A-Z\.]+\s*[:\.\-]?\s*/i', '', $anchor));
        if ($titleCandidate === '') {
          $titleCandidate = 'Nota ' . $noteNumber;
        }
        $current = [
          'tipo' => 'general',
          'titulo' => 'NOTA ' . $noteNumber . ' - ' . $titleCandidate,
          'detalle' => '',
          'origen' => 'Importado desde ' . $sheetName,
          'orden' => $order,
        ];
        $order += 10;
        continue;
      }

      if (!is_array($current)) {
        continue;
      }

      $lineParts = [];
      foreach ($cells as $index => $cell) {
        if ($cell === '') {
          continue;
        }
        // En las notas narrativas suele venir texto principal en la columna 2.
        if ($index <= 0 && preg_match('/^NOTA\s*[0-9A-Z\.]+/i', $cell) === 1) {
          continue;
        }
        $lineParts[] = $cell;
      }
      $line = trim(implode(' ', $lineParts));
      if ($line === '') {
        continue;
      }

      $detail = trim((string)($current['detalle'] ?? ''));
      if ($detail === '') {
        $current['detalle'] = $line;
      } else {
        $current['detalle'] = $detail . ' ' . $line;
      }
      $current['tipo'] = $this->inferType((string)($current['titulo'] ?? ''), (string)$current['detalle']);
    }

    if (is_array($current) && trim((string)($current['detalle'] ?? '')) !== '') {
      $notes[] = $current;
    }

    return $notes;
  }

  private function inferType(string $title, string $detail): string
  {
    $haystack = strtoupper(trim($title . ' ' . $detail));
    $hasAny = static function (string $target, array $keywords): bool {
      foreach ($keywords as $keyword) {
        if ($keyword !== '' && str_contains($target, $keyword)) {
          return true;
        }
      }
      return false;
    };

    if ($hasAny($haystack, ['ACTIVO', 'PASIVO', 'PATRIMONIO', 'SITUACION FINANCIERA', 'BALANCE'])) {
      return 'balance';
    }
    if ($hasAny($haystack, ['INGRESO', 'GASTO', 'UTILIDAD', 'RESULTADO', 'COSTO'])) {
      return 'resultado';
    }
    if ($hasAny($haystack, ['INDICADOR', 'RAZON', 'ROTACION', 'ROA', 'ROE', 'ENDEUDAMIENTO'])) {
      return 'indicadores';
    }
    return 'general';
  }

}
