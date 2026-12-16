<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\OtrosIndicadoresMensualesRepository;
use InvalidArgumentException;
use RuntimeException;

final class OtrosIndicadoresMensualesService
{
  public function __construct(private OtrosIndicadoresMensualesRepository $repository) {}

  /**
   * @return array{processed:int, imported:int, years: array<int,int>, deleted_rows:int, replace_mode: bool}
   */
  public function importFile(int $selectedAreaId, string $filePath, string $extension, bool $replaceYears): array
  {
    if (!is_file($filePath)) {
      throw new InvalidArgumentException('No se encontro el archivo para procesar.');
    }
    $this->repository->ensureSchema();

    $conversion = ExcelLegacyConversionService::toXlsxIfNeeded($filePath, $extension);
    $effectivePath = (string)($conversion['path'] ?? $filePath);
    $effectiveExtension = strtolower(trim((string)($conversion['extension'] ?? $extension)));
    $cleanupConverted = !empty($conversion['cleanup']);
    if ($effectiveExtension !== 'xlsx') {
      throw new RuntimeException('Solo se permiten archivos Excel (.xlsx o .xls).');
    }

    try {
      $rows = $this->readXlsxRows($effectivePath);
    } finally {
      if ($cleanupConverted && is_file($effectivePath)) {
        @unlink($effectivePath);
      }
    }

    if ($rows === []) {
      throw new RuntimeException('El archivo no contiene filas para importar.');
    }

    $parsed = $this->parseRows($rows, $selectedAreaId);
    $dataRows = (array)($parsed['rows'] ?? []);
    $years = (array)($parsed['years'] ?? []);
    $saved=$this->repository->importValidatedRows($selectedAreaId,$dataRows,$years,$replaceYears);

    return [
      'processed' => count($dataRows),
      'imported' => $saved['imported'],
      'years' => $years,
      'deleted_rows' => $saved['deleted_rows'],
      'replace_mode' => $replaceYears,
    ];
  }

  /**
   * @return array<int,int>
   */
  public function availableYears(int $areaId): array
  {
    return $this->repository->availableYears($areaId);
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
   * @return array{rows: array<int, array<string,mixed>>, years: array<int,int>}
   */
  private function parseRows(array $rows, int $selectedAreaId): array
  {
    $requiredHeaders = ['anio', 'mes', 'indicador', 'presupuesto', 'resultado'];
    $headerIndex = -1;
    $headerMap = [];
    $bestCandidateMap = [];
    foreach ($rows as $index => $row) {
      $map = $this->buildHeaderMap($row);
      if (isset($map['anio'], $map['mes'], $map['indicador']) && $bestCandidateMap === []) {
        $bestCandidateMap = $map;
      }
      $missingHeaders = array_values(array_diff($requiredHeaders, array_keys($map)));
      if ($missingHeaders === []) {
        $headerIndex = (int)$index;
        $headerMap = $map;
        break;
      }
    }
    if ($headerIndex < 0) {
      $message = 'No se pudo identificar la estructura del archivo de otros indicadores. Debe incluir columnas: anio, mes, indicador, presupuesto, resultado.';
      if ($bestCandidateMap !== []) {
        $missingFromBest = array_values(array_diff($requiredHeaders, array_keys($bestCandidateMap)));
        if ($missingFromBest !== []) {
          $message = 'Faltan columnas obligatorias en el archivo: ' . implode(', ', $missingFromBest) . '.';
        }
      }
      throw new RuntimeException($message . ' Alias aceptados para presupuesto: presupuesto_mes, presupuesto_mensual, ppto.');
    }

    $parsedRows = [];
    $yearsMap = [];
    for ($i = $headerIndex + 1, $count = count($rows); $i < $count; $i++) {
      $row = $rows[$i];
      $anio = (int)$this->valueAt($row, $headerMap, 'anio');
      $mes = (int)$this->valueAt($row, $headerMap, 'mes');
      $indicador = $this->canonicalizeIndicatorName($this->valueAt($row, $headerMap, 'indicador'));
      $collection=CollectionUploadReconciliationService::canonical($indicador);
      if($collection!==null)$indicador=$collection;
      if ($anio <= 0 && $mes <= 0 && $indicador === '') {
        continue;
      }
      if ($anio < 2000 || $anio > 2100 || $mes < 1 || $mes > 12 || $indicador === '') {
        if($collection!==null)throw new InvalidArgumentException('Carga rechazada: año o mes inválido en recaudos, fila '.($i+1).'. No se guardó ninguna fila.');
        continue;
      }

      $areaFromFile = (int)$this->valueAt($row, $headerMap, 'area_id');
      $areaId = $selectedAreaId > 0 ? $selectedAreaId : max(1, $areaFromFile);
      $funcionarioId = (int)$this->valueAt($row, $headerMap, 'funcionario_id');
      $unidad = trim($this->valueAt($row, $headerMap, 'unidad'));
      $peso = $this->parseNumeric($this->valueAt($row, $headerMap, 'peso'));
      $rawResultado=trim($this->valueAt($row,$headerMap,'resultado'));
      if($rawResultado==='')continue; // Un campo real vacío no equivale a cero confirmado.
      if($collection!==null)foreach(['resultado','presupuesto']as$field){
        $text=trim($this->valueAt($row,$headerMap,$field));$clean=str_ireplace(['COP','$'], '', $text);$clean=str_replace(["\xC2\xA0",' '],'',$clean);
        if($text===''||!preg_match('/^-?[0-9]+(?:[.,][0-9]+)*$/',$clean))throw new InvalidArgumentException('Carga rechazada: fila '.($i+1).' · '.$anio.'-'.str_pad((string)$mes,2,'0',STR_PAD_LEFT).' · '.$indicador.': '.$field.' debe ser un importe numérico; escribe 0 solo si corresponde. No se guardó ninguna fila.');
      }
      $presupuesto = $this->parseNumeric($this->valueAt($row, $headerMap, 'presupuesto'));
      $resultado = $this->parseNumeric($this->valueAt($row, $headerMap, 'resultado'));
      $observaciones = trim($this->valueAt($row, $headerMap, 'observaciones'));

      $parsedRows[] = [
        'area_id' => $areaId,
        'funcionario_id' => max(0, $funcionarioId),
        'anio' => $anio,
        'mes' => $mes,
        'indicador' => $indicador,
        'unidad' => $unidad,
        'peso' => $peso,
        'presupuesto' => $presupuesto,
        'resultado' => $resultado,
        'observaciones' => $observaciones,
      ];
      $yearsMap[$anio] = true;
    }

    if ($parsedRows === []) {
      throw new RuntimeException('El archivo no trae filas validas para importar.');
    }

    $years = array_keys($yearsMap);
    sort($years, SORT_NUMERIC);
    return ['rows' => $parsedRows, 'years' => $years];
  }

  /**
   * @param array<int, string> $headerRow
   * @return array<string, int>
   */
  private function buildHeaderMap(array $headerRow): array
  {
    $map = [];
    foreach ($headerRow as $idx => $raw) {
      $key = $this->normalizeHeader((string)$raw);
      if ($key === '') {
        continue;
      }
      if (in_array($key, ['area_id', 'areaid'], true)) {
        $map['area_id'] = (int)$idx;
      } elseif (in_array($key, ['funcionario_id', 'funcionarioid'], true)) {
        $map['funcionario_id'] = (int)$idx;
      } elseif (in_array($key, ['anio', 'ano'], true)) {
        $map['anio'] = (int)$idx;
      } elseif ($key === 'mes') {
        $map['mes'] = (int)$idx;
      } elseif ($key === 'indicador') {
        $map['indicador'] = (int)$idx;
      } elseif (in_array($key, ['unidad', 'unidad_medida', 'unidadmedida'], true)) {
        $map['unidad'] = (int)$idx;
      } elseif ($key === 'peso') {
        $map['peso'] = (int)$idx;
      } elseif (in_array($key, ['presupuesto', 'presupuesto_mes', 'presupuesto_mensual', 'presupuesto_valor', 'ppto', 'ppto_mes', 'meta', 'meta_mes'], true)) {
        $map['presupuesto'] = (int)$idx;
      } elseif (in_array($key, ['resultado', 'resultado_mes', 'resultado_mensual', 'ejecutado', 'ejecucion', 'real', 'valor_real'], true)) {
        $map['resultado'] = (int)$idx;
      } elseif (in_array($key, ['observaciones', 'observacion'], true)) {
        $map['observaciones'] = (int)$idx;
      }
    }
    return $map;
  }

  private function canonicalizeIndicatorName(string $value): string
  {
    $value = trim($value);
    if ($value === '') {
      return '';
    }

    $normalized = $this->normalizeHeader($value);
    $prestamosAliases = [
      'prestamos_a_propietarios',
      'prestamo_a_propietarios',
      'prestamos_a_propietario',
      'prestamo_a_propietario',
      'prestamos_propietarios',
      'prestamo_propietarios',
      'prestamos_propietario',
      'prestamo_propietario',
      'creditos_a_propietarios',
      'credito_a_propietarios',
      'creditos_a_propietario',
      'credito_a_propietario',
      'creditos_propietarios',
      'credito_propietarios',
      'creditos_propietario',
      'credito_propietario',
      'presupuesto_de_creditos_a_propietarios',
      'presupuesto_creditos_a_propietarios',
      'presupuesto_de_prestamos_a_propietarios',
      'presupuesto_prestamos_a_propietarios',
    ];
    if (in_array($normalized, $prestamosAliases, true)) {
      return 'Prestamos a Propietarios';
    }

    return $value;
  }

  private function normalizeHeader(string $value): string
  {
    $value = trim(mb_strtolower($value, 'UTF-8'));
    $transliterated = function_exists('iconv')
      ? @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value)
      : false;
    if (is_string($transliterated) && $transliterated !== '') {
      $value = $transliterated;
    }
    $value = str_replace(['á', 'é', 'í', 'ó', 'ú', 'ñ'], ['a', 'e', 'i', 'o', 'u', 'n'], $value);
    $value = preg_replace('/[^a-z0-9]+/', '_', $value) ?? '';
    return trim($value, '_');
  }

  /**
   * @param array<int, string> $row
   * @param array<string, int> $map
   */
  private function valueAt(array $row, array $map, string $field): string
  {
    if (!isset($map[$field])) {
      return '';
    }
    $idx = (int)$map[$field];
    return trim((string)($row[$idx] ?? ''));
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
}
