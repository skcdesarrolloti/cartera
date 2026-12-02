<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\CuentaPerfilConfigRepository;
use InvalidArgumentException;
use RuntimeException;

final class CuentaPerfilConfigService
{
  public function __construct(private CuentaPerfilConfigRepository $repository) {}

  public function syncMissingFromCatalog(int $areaId): int
  {
    if ($areaId <= 0) {
      throw new InvalidArgumentException('Debes seleccionar un area valida.');
    }
    return $this->repository->syncMissingFromCatalog($areaId);
  }

  public function listByArea(int $areaId): array
  {
    return $this->repository->listMatrixByArea($areaId);
  }

  public function pendingCountByArea(int $areaId): int
  {
    return $this->repository->pendingCountByArea($areaId);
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
      $aux = (string)($row['cuenta_aux'] ?? '');
      $nombre = (string)($row['nombre'] ?? '');
      $niif = $this->parseFlag($row['niif'] ?? 2);
      $gerencial = $this->parseFlag($row['gerencial'] ?? 2);
      $flujo = $this->parseFlowClass($row['clasificacion_flujo'] ?? '');
      $indicador = $this->parseIndicatorClass($row['clasificacion_indicador'] ?? '');
      $revisada = $this->parseReviewed($row['revisada'] ?? 0);
      $cleanAux = substr(preg_replace('/\D+/', '', $aux) ?? '', 0, 20);
      if ($cleanAux === '') {
        continue;
      }
      $processed++;
      if ($this->repository->upsertMapping($areaId, $cleanAux, $nombre, $niif, $gerencial, $flujo, $indicador, $revisada, $updatedBy, array_key_exists('categoria_niif',$row)?$this->parseIndicatorClass($row['categoria_niif']):null, array_key_exists('categoria_gerencial',$row)?$this->parseIndicatorClass($row['categoria_gerencial']):null, isset($row['tipo_cuenta'])?(string)$row['tipo_cuenta']:null)) {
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
      throw new RuntimeException('No se encontraron columnas validas. Debe incluir: cuenta_aux, nombre, niif, gerencial.');
    }

    $headerIndex = (int)($headerData['index'] ?? 0);
    $map = (array)($headerData['map'] ?? []);
    $payload = [];
    for ($i = $headerIndex + 1, $count = count($rows); $i < $count; $i++) {
      $row = is_array($rows[$i] ?? null) ? (array)$rows[$i] : [];
      $aux = $this->cellValue($row, (int)($map['cuenta_aux'] ?? -1));
      $nombre = $this->cellValue($row, (int)($map['nombre'] ?? -1));
      $niifRaw = $this->cellValue($row, (int)($map['niif'] ?? -1));
      $gerRaw = $this->cellValue($row, (int)($map['gerencial'] ?? -1));
      $flujoRaw = $this->cellValue($row, (int)($map['clasificacion_flujo'] ?? -1));
      $indicadorRaw = $this->cellValue($row, (int)($map['clasificacion_indicador'] ?? -1));
      if (trim($aux) === '' && trim($nombre) === '') {
        continue;
      }
      $payload[] = [
        'cuenta_aux' => $aux,
        'nombre' => $nombre,
        'niif' => $niifRaw,
        'gerencial' => $gerRaw,
        'clasificacion_flujo' => $flujoRaw,
        'clasificacion_indicador' => $indicadorRaw,
        ...(isset($map['tipo_cuenta'])?['tipo_cuenta'=>strtoupper(trim($this->cellValue($row,(int)$map['tipo_cuenta'])))]:[]),
        ...(isset($map['categoria_niif'])?['categoria_niif'=>$this->cellValue($row,(int)$map['categoria_niif'])]:[]),
        ...(isset($map['categoria_gerencial'])?['categoria_gerencial'=>$this->cellValue($row,(int)$map['categoria_gerencial'])]:[]),
      ];
    }

    if ($payload === []) {
      throw new RuntimeException('No se detectaron filas de cuentas en el archivo.');
    }

    return $this->saveBulk($areaId, $payload, $updatedBy);
  }

  /**
   * @param array<int, array<string, mixed>> $rows
   * @return array<string, int>
   */
  public function decorateDetails(array $rows,array $values): array
  {
    $all=[];foreach($rows as$row)$all[(string)$row['cuenta_aux']]=0;
    $leaves=(new BalanceChartService())->leafValues($all);
    $rules=[];foreach($rows as$row)$rules[(string)$row['cuenta_aux']]=$row;
    foreach($rows as &$row){$code=(string)$row['cuenta_aux'];$row['es_padre_estructural']=!array_key_exists($code,$leaves);$row['tipo_lectura']=(new BalanceMatrixService())->accountKind($code,array_keys($all),$rules);$row['es_detalle']=$row['tipo_lectura']!=='PADRE';
      $row['saldo_corte']=array_key_exists($code,$values)?(float)$values[$code]:null;
    }unset($row);return $rows;
  }

  public function buildStats(array $rows): array
  {
    $stats = [
      'total' => 0,
      'padres'=>0,'detalles'=>0,'tipos_por_confirmar'=>0,
      'perfiles'=>['niif'=>['incluidos'=>0,'excluidos'=>0,'pendientes'=>0,'con_saldo'=>0,'en_cero'=>0,'sin_dato'=>0],'gerencial'=>['incluidos'=>0,'excluidos'=>0,'pendientes'=>0,'con_saldo'=>0,'en_cero'=>0,'sin_dato'=>0]],
      'pendientes' => 0,
      'configuradas' => 0,
      'revisadas' => 0,
      'ambos' => 0,
      'solo_niif' => 0,
      'solo_gerencial' => 0,
      'ninguno' => 0,
    ];
    foreach ($rows as $row) {
      $stats['total']++;
      if(array_key_exists('es_detalle',$row)&&!$row['es_detalle']){$stats['padres']++;continue;}
      $stats['detalles']++;if(($row['tipo_lectura']??'')==='HEREDADO')$stats['tipos_por_confirmar']++;
      foreach(['niif','gerencial']as$profile){$flag=$this->parseFlag($row['aplica_'.$profile]??2);$key=$flag===1?'incluidos':($flag===0?'excluidos':'pendientes');$stats['perfiles'][$profile][$key]++;
        if($flag!==0){$value=$row['saldo_corte']??null;$stats['perfiles'][$profile][$value===null?'sin_dato':(abs((float)$value)<0.005?'en_cero':'con_saldo')]++;}
      }

      $niif = $this->parseFlag($row['aplica_niif'] ?? 2);
      $ger = $this->parseFlag($row['aplica_gerencial'] ?? 2);
      if ($niif === 2 || $ger === 2 || !empty($row['pendiente'])) {
        $stats['pendientes']++;
        continue;
      }
      $stats['configuradas']++;
      if (!empty($row['revisada'])) {
        $stats['revisadas']++;
      }
      if ($niif === 1 && $ger === 1) {
        $stats['ambos']++;
      } elseif ($niif === 1 && $ger === 0) {
        $stats['solo_niif']++;
      } elseif ($niif === 0 && $ger === 1) {
        $stats['solo_gerencial']++;
      } else {
        $stats['ninguno']++;
      }
    }
    return $stats;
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
    $maxProbe = min(40, count($rows));
    for ($i = 0; $i < $maxProbe; $i++) {
      $map = $this->buildHeaderMap((array)$rows[$i]);
      if (isset($map['cuenta_aux'])) {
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
      if (in_array($header, ['cuenta_aux', 'cuentaaux', 'auxiliar', 'cuenta', 'codigo_cuenta', 'cuenta_codigo'], true)) {
        $map['cuenta_aux'] = (int)$index;
      } elseif (in_array($header, ['nombre', 'descripcion', 'concepto'], true)) {
        $map['nombre'] = (int)$index;
      } elseif (in_array($header, ['niif', 'niff'], true)) {
        $map['niif'] = (int)$index;
      } elseif (in_array($header, ['gerencial', 'gerencia', 'managerial'], true)) {
        $map['gerencial'] = (int)$index;
      } elseif (in_array($header, ['clasificacion_flujo', 'flujo', 'flujo_caja'], true)) {
        $map['clasificacion_flujo'] = (int)$index;
      } elseif (in_array($header, ['categoria_niif','categoria_gerencial','tipo_cuenta'], true)) {
        $map[$header]=(int)$index;
      } elseif (in_array($header, ['clasificacion_indicador', 'indicador_clase', 'clase_indicador'], true)) {
        $map['clasificacion_indicador'] = (int)$index;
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

  private function parseReviewed(mixed $raw): bool
  {
    if (is_bool($raw)) {
      return $raw;
    }
    if (is_int($raw)) {
      return $raw === 1;
    }
    $value = trim((string)$raw);
    if ($value === '') {
      return false;
    }
    $normalized = function_exists('mb_strtolower')
      ? mb_strtolower($value, 'UTF-8')
      : strtolower($value);
    return in_array($normalized, ['1', 'si', 's', 'true', 'x', 'on', 'checked', 'revisada'], true);
  }

  private function parseFlowClass(mixed $raw): string
  {
    $v = strtolower(trim((string)$raw));
    if (in_array($v, ['ope', 'operacion', 'operación'], true)) return 'OPE';
    if (in_array($v, ['inv', 'inversion', 'inversión'], true)) return 'INV';
    if (in_array($v, ['fin', 'financiacion', 'financiación'], true)) return 'FIN';
    if (in_array($v, ['na', ''], true)) return '';
    return '';
  }

  private function parseIndicatorClass(mixed $raw): string
  {
    $v = strtoupper(trim((string)$raw));
    $allowed = ['AC', 'ANC', 'PC', 'PNC', 'PAT', 'FIN', 'ING_OP', 'ING_NO_OP', 'GASTO_OP', 'GASTO_NO_OP', 'NA'];
    return in_array($v, $allowed, true) ? $v : '';
  }
}
