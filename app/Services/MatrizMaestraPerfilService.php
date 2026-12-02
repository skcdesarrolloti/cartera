<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\MatrizMaestraPerfilRepository;
use InvalidArgumentException;
use RuntimeException;

final class MatrizMaestraPerfilService
{
  public function __construct(private MatrizMaestraPerfilRepository $repository) {}

  /**
   * @return array{cuentas_agregadas:int, indicadores_agregados:int}
   */
  public function syncMissing(int $areaId): array
  {
    if ($areaId <= 0) {
      throw new InvalidArgumentException('Debes seleccionar un area valida.');
    }
    return $this->repository->syncMissing($areaId);
  }

  public function backfillParticipationFormula(int $areaId, string $updatedBy = 'sistema'): int
  {
    if ($areaId <= 0) {
      throw new InvalidArgumentException('Debes seleccionar un area valida.');
    }
    return $this->repository->backfillParticipationFormula($areaId, $updatedBy);
  }

  /**
   * @return array<int, array<string, mixed>>
   */
  public function listByArea(int $areaId): array
  {
    return $this->repository->listByArea($areaId);
  }

  /**
   * @param array<int, array<string, mixed>> $rows
   * @return array{processed:int, imported:int}
   */
  public function saveBulk(int $areaId, array $rows, string $updatedBy = 'usuario'): array
  {
    if ($areaId <= 0) {
      throw new InvalidArgumentException('Debes seleccionar un area valida.');
    }

    $processed = 0;
    $imported = 0;
    foreach ($rows as $row) {
      $itemType = $this->parseItemType((string)($row['item_tipo'] ?? ''));
      $itemCode = $this->parseItemCode($itemType, (string)($row['item_codigo'] ?? ''));
      if ($itemCode === '') {
        continue;
      }

      $processed++;
      $ok = $this->repository->upsert(
        $areaId,
        $itemType,
        $itemCode,
        (string)($row['item_nombre'] ?? ''),
        $this->parseFlag($row['aplica_niif'] ?? 2),
        $this->parseFlag($row['aplica_gerencial'] ?? 2),
        (string)($row['niif_resultado_grupo'] ?? ''),
        (string)($row['gerencial_resultado_grupo'] ?? ''),
        (string)($row['niif_balance_clase'] ?? ''),
        (string)($row['gerencial_balance_clase'] ?? ''),
        (string)($row['participacion_formula'] ?? ''),
        $this->parseReviewed($row['revisado'] ?? 0),
        $updatedBy
      );
      if ($ok) {
        $imported++;
      }
    }

    return ['processed' => $processed, 'imported' => $imported];
  }

  /**
   * @return array{processed:int, imported:int}
   */
  public function importFile(int $areaId, string $filePath, string $extension, string $updatedBy = 'usuario'): array
  {
    if ($areaId <= 0) {
      throw new InvalidArgumentException('Debes seleccionar un area valida.');
    }
    if (!is_file($filePath)) {
      throw new InvalidArgumentException('No se encontro el archivo para procesar.');
    }

    $rows = [];
    $effectiveExtension = strtolower(trim($extension));
    if ($effectiveExtension === 'xlsx' || $effectiveExtension === 'xls') {
      $conversion = ExcelLegacyConversionService::toXlsxIfNeeded($filePath, $effectiveExtension);
      $effectivePath = (string)($conversion['path'] ?? $filePath);
      $cleanupConverted = !empty($conversion['cleanup']);
      try {
        $rows = $this->readXlsxRows($effectivePath);
      } finally {
        if ($cleanupConverted && is_file($effectivePath)) {
          @unlink($effectivePath);
        }
      }
    } else {
      $rows = $this->readCsvRows($filePath);
    }

    if ($rows === []) {
      throw new RuntimeException('El archivo no contiene filas para importar.');
    }

    $headerData = $this->detectHeader($rows);
    if ($headerData === null) {
      throw new RuntimeException('No se encontraron columnas validas. Debe incluir: item_tipo, item_codigo, item_nombre, aplica_niif, aplica_gerencial.');
    }

    $headerIndex = (int)($headerData['index'] ?? 0);
    $map = (array)($headerData['map'] ?? []);
    $payload = [];
    for ($i = $headerIndex + 1, $count = count($rows); $i < $count; $i++) {
      $row = is_array($rows[$i] ?? null) ? (array)$rows[$i] : [];
      $itemType = $this->cellValue($row, (int)($map['item_tipo'] ?? -1));
      $itemCode = $this->cellValue($row, (int)($map['item_codigo'] ?? -1));
      $itemName = $this->cellValue($row, (int)($map['item_nombre'] ?? -1));
      if (trim($itemCode) === '' && trim($itemName) === '') {
        continue;
      }
      $payload[] = [
        'item_tipo' => $itemType,
        'item_codigo' => $itemCode,
        'item_nombre' => $itemName,
        'aplica_niif' => $this->cellValue($row, (int)($map['aplica_niif'] ?? -1)),
        'aplica_gerencial' => $this->cellValue($row, (int)($map['aplica_gerencial'] ?? -1)),
        'niif_resultado_grupo' => $this->cellValue($row, (int)($map['niif_resultado_grupo'] ?? -1)),
        'gerencial_resultado_grupo' => $this->cellValue($row, (int)($map['gerencial_resultado_grupo'] ?? -1)),
        'niif_balance_clase' => $this->cellValue($row, (int)($map['niif_balance_clase'] ?? -1)),
        'gerencial_balance_clase' => $this->cellValue($row, (int)($map['gerencial_balance_clase'] ?? -1)),
        'participacion_formula' => $this->cellValue($row, (int)($map['participacion_formula'] ?? -1)),
        'revisado' => $this->cellValue($row, (int)($map['revisado'] ?? -1)),
      ];
    }

    if ($payload === []) {
      throw new RuntimeException('No se detectaron filas validas en el archivo.');
    }

    return $this->saveBulk($areaId, $payload, $updatedBy);
  }

  /**
   * @param array<int, array<string, mixed>> $rows
   * @return array<string, int>
   */
  public function buildStats(array $rows): array
  {
    $stats = [
      'total' => 0,
      'total_cuentas' => 0,
      'total_indicadores' => 0,
      'pendientes' => 0,
      'pendientes_cuentas' => 0,
      'pendientes_indicadores' => 0,
      'configuradas' => 0,
    ];
    foreach ($rows as $row) {
      $type = $this->parseItemType((string)($row['item_tipo'] ?? 'cuenta'));
      $niif = $this->parseFlag($row['aplica_niif'] ?? 2);
      $ger = $this->parseFlag($row['aplica_gerencial'] ?? 2);
      $pending = ($niif === 2 || $ger === 2);

      $stats['total']++;
      if ($type === 'indicador') {
        $stats['total_indicadores']++;
      } else {
        $stats['total_cuentas']++;
      }

      if ($pending) {
        $stats['pendientes']++;
        if ($type === 'indicador') {
          $stats['pendientes_indicadores']++;
        } else {
          $stats['pendientes_cuentas']++;
        }
      } else {
        $stats['configuradas']++;
      }
    }
    return $stats;
  }

  /**
   * @param array<int, array<string, mixed>> $rows
   * @return array<int, array<int, string>>
   */
  public function exportRows(array $rows): array
  {
    $export = [];
    foreach ($rows as $row) {
      $type = $this->parseItemType((string)($row['item_tipo'] ?? 'cuenta'));
      $subtype = strtolower(trim((string)($row['item_subtipo'] ?? '')));
      $export[] = [
        $type,
        $subtype,
        (string)($row['item_codigo'] ?? ''),
        (string)($row['item_nombre'] ?? ''),
        (string)($row['aplica_niif'] ?? '2'),
        (string)($row['aplica_gerencial'] ?? '2'),
        (string)($row['niif_resultado_grupo'] ?? ''),
        (string)($row['gerencial_resultado_grupo'] ?? ''),
        (string)($row['niif_balance_clase'] ?? ''),
        (string)($row['gerencial_balance_clase'] ?? ''),
        (string)($row['participacion_formula'] ?? ''),
        (string)($row['revisado'] ?? '0'),
      ];
    }
    return $export;
  }

  /**
   * @return array<int, array<int, string>>
   */
  private function readCsvRows(string $csvPath): array
  {
    $handle = fopen($csvPath, 'rb');
    if ($handle === false) {
      throw new InvalidArgumentException('No fue posible abrir el archivo CSV.');
    }
    $rows = [];
    while (($row = fgetcsv($handle, 0, ';')) !== false) {
      if (is_array($row)) {
        $rows[] = array_map(static fn($value): string => trim((string)$value), $row);
      }
    }
    fclose($handle);
    return $rows;
  }

  /**
   * @return array<int, array<int, string>>
   */
  private function readXlsxRows(string $xlsxPath): array
  {
    $sheets = XlsxReaderService::readSheets($xlsxPath);
    foreach ($sheets as $sheetRows) {
      if (!is_array($sheetRows) || $sheetRows === []) {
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
        $rows[] = $row;
      }
      if ($rows !== []) {
        return $rows;
      }
    }
    return [];
  }

  /**
   * @param array<int, array<int, string>> $rows
   * @return array{index:int, map:array<string,int>}|null
   */
  private function detectHeader(array $rows): ?array
  {
    $maxProbe = min(60, count($rows));
    for ($i = 0; $i < $maxProbe; $i++) {
      $map = $this->buildHeaderMap((array)$rows[$i]);
      if (isset($map['item_tipo']) && isset($map['item_codigo'])) {
        return ['index' => $i, 'map' => $map];
      }
    }
    return null;
  }

  /**
   * @param array<int, string> $headerRow
   * @return array<string,int>
   */
  private function buildHeaderMap(array $headerRow): array
  {
    $map = [];
    foreach ($headerRow as $index => $rawHeader) {
      $header = $this->normalizeHeader((string)$rawHeader);
      if ($header === '') {
        continue;
      }
      if (in_array($header, ['item_tipo', 'tipo_item', 'tipo'], true)) {
        $map['item_tipo'] = (int)$index;
      } elseif (in_array($header, ['item_codigo', 'codigo', 'cuenta_aux', 'cuenta_codigo', 'indicador_codigo'], true)) {
        $map['item_codigo'] = (int)$index;
      } elseif (in_array($header, ['item_nombre', 'nombre', 'descripcion', 'concepto'], true)) {
        $map['item_nombre'] = (int)$index;
      } elseif (in_array($header, ['aplica_niif', 'niif', 'perfil_niif'], true)) {
        $map['aplica_niif'] = (int)$index;
      } elseif (in_array($header, ['aplica_gerencial', 'gerencial', 'perfil_gerencial', 'gerencia'], true)) {
        $map['aplica_gerencial'] = (int)$index;
      } elseif (in_array($header, ['niif_resultado_grupo', 'grupo_resultado_niif', 'niif_grupo_resultado'], true)) {
        $map['niif_resultado_grupo'] = (int)$index;
      } elseif (in_array($header, ['gerencial_resultado_grupo', 'grupo_resultado_gerencial', 'gerencial_grupo_resultado'], true)) {
        $map['gerencial_resultado_grupo'] = (int)$index;
      } elseif (in_array($header, ['niif_balance_clase', 'clase_balance_niif', 'niif_clase_balance'], true)) {
        $map['niif_balance_clase'] = (int)$index;
      } elseif (in_array($header, ['gerencial_balance_clase', 'clase_balance_gerencial', 'gerencial_clase_balance'], true)) {
        $map['gerencial_balance_clase'] = (int)$index;
      } elseif (in_array($header, ['participacion_formula', 'participacion', 'criterio_participacion'], true)) {
        $map['participacion_formula'] = (int)$index;
      } elseif (in_array($header, ['revisado', 'aprobado', 'reviewed'], true)) {
        $map['revisado'] = (int)$index;
      }
    }
    return $map;
  }

  private function normalizeHeader(string $value): string
  {
    $value = trim($value);
    if ($value === '') {
      return '';
    }
    $value = function_exists('mb_strtolower') ? mb_strtolower($value, 'UTF-8') : strtolower($value);
    $transliterated = function_exists('iconv') ? @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value) : false;
    if (is_string($transliterated) && $transliterated !== '') {
      $value = $transliterated;
    }
    $value = preg_replace('/[^a-z0-9]+/', '_', $value) ?? '';
    return trim($value, '_');
  }

  /**
   * @param array<int, string> $row
   */
  private function cellValue(array $row, int $index): string
  {
    if ($index < 0) {
      return '';
    }
    return trim((string)($row[$index] ?? ''));
  }

  private function parseItemType(string $raw): string
  {
    $normalized = function_exists('mb_strtolower')
      ? mb_strtolower(trim($raw), 'UTF-8')
      : strtolower(trim($raw));
    if (in_array($normalized, ['indicador', 'indicadores', 'kpi'], true)) {
      return 'indicador';
    }
    return 'cuenta';
  }

  private function parseItemCode(string $itemType, string $raw): string
  {
    if ($itemType === 'indicador') {
      $code = strtoupper(trim($raw));
      $code = preg_replace('/[^A-Z0-9_]/', '', $code) ?? '';
      return substr($code, 0, 30);
    }
    $code = preg_replace('/\D+/', '', $raw) ?? '';
    return substr($code, 0, 20);
  }

  private function parseFlag(mixed $raw): int
  {
    if (is_int($raw) && ($raw === 0 || $raw === 1 || $raw === 2)) {
      return $raw;
    }
    $value = trim((string)$raw);
    if ($value === '') {
      return 2;
    }
    $normalized = function_exists('mb_strtolower')
      ? mb_strtolower($value, 'UTF-8')
      : strtolower($value);
    $transliterated = function_exists('iconv')
      ? @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $normalized)
      : false;
    if (is_string($transliterated) && $transliterated !== '') {
      $normalized = $transliterated;
    }
    $normalized = preg_replace('/[^a-z0-9]+/', '', $normalized) ?? '';
    if (in_array($normalized, ['1', 'si', 's', 'x', 'true', 'aplica'], true)) {
      return 1;
    }
    if (in_array($normalized, ['0', 'no', 'n', 'false', 'noaplica'], true)) {
      return 0;
    }
    if (in_array($normalized, ['2', 'pendiente', 'pend'], true)) {
      return 2;
    }
    return 2;
  }

  private function parseReviewed(mixed $raw): int
  {
    if (is_int($raw)) {
      return $raw === 1 ? 1 : 0;
    }
    $value = trim((string)$raw);
    if ($value === '') {
      return 0;
    }
    $normalized = function_exists('mb_strtolower')
      ? mb_strtolower($value, 'UTF-8')
      : strtolower($value);
    $normalized = preg_replace('/[^a-z0-9]+/', '', $normalized) ?? '';
    if (in_array($normalized, ['1', 'si', 's', 'true', 'revisado', 'aprobado', 'ok'], true)) {
      return 1;
    }
    return 0;
  }
}
