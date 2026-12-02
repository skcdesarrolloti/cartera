<?php

declare(strict_types=1);

namespace App\Repositories;

use mysqli;

final class AccountAnalyticsRepository
{
  public function __construct(private mysqli $db)
  {
  }

  public function availableYears(int $areaId, array $prefixes): array
  {
    if ($areaId <= 0 || $prefixes === []) {
      return [];
    }

    [$wherePrefixes, $types, $values] = $this->prefixWhere($prefixes);
    $sql = "SELECT DISTINCT m.anio
            FROM cuentas_proyeccion_mensual m
            INNER JOIN cuentas_catalogo c ON c.id = m.catalogo_id
            WHERE c.area_id=? AND c.activo=1 AND ($wherePrefixes)
            ORDER BY m.anio DESC";
    $stmt = $this->db->prepare($sql);
    $stmt->bind_param('i' . $types, $areaId, ...$values);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $years = [];
    foreach ($rows as $row) {
      $year = (int)($row['anio'] ?? 0);
      if ($year > 0) {
        $years[] = $year;
      }
    }
    return $years;
  }

  public function monthlyTotals(int $areaId, int $year, array $prefixes): array
  {
    if ($areaId <= 0 || $year <= 0 || $prefixes === []) {
      return [];
    }

    [$wherePrefixes, $types, $values] = $this->prefixWhere($prefixes);
    $sql = "SELECT m.mes, c.cuenta_aux, SUM(m.presupuesto) AS presupuesto, SUM(m.resultado) AS resultado
            FROM cuentas_proyeccion_mensual m
            INNER JOIN cuentas_catalogo c ON c.id = m.catalogo_id
            WHERE c.area_id=? AND c.activo=1 AND m.anio=? AND ($wherePrefixes)
            GROUP BY m.mes, c.cuenta_aux
            ORDER BY m.mes ASC, c.cuenta_aux ASC";
    $stmt = $this->db->prepare($sql);
    $stmt->bind_param('ii' . $types, $areaId, $year, ...$values);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $totals = [];
    for ($m = 1; $m <= 12; $m++) {
      $totals[$m] = ['presupuesto' => 0.0, 'resultado' => 0.0];
    }
    foreach ($this->filterLeafRowsByMonth($rows) as $row) {
      $mes = (int)($row['mes'] ?? 0);
      if ($mes < 1 || $mes > 12) {
        continue;
      }
      $totals[$mes]['presupuesto'] += (float)($row['presupuesto'] ?? 0);
      $totals[$mes]['resultado'] += (float)($row['resultado'] ?? 0);
    }
    return $totals;
  }

  public function totalsByMajor(int $areaId, int $year, array $prefixes): array
  {
    if ($areaId <= 0 || $year <= 0 || $prefixes === []) {
      return [];
    }

    [$wherePrefixes, $types, $values] = $this->prefixWhere($prefixes);
    $sql = "SELECT c.cuenta_mayor, c.cuenta_aux, MAX(c.nombre) AS nombre,
                   SUM(m.presupuesto) AS presupuesto, SUM(m.resultado) AS resultado
            FROM cuentas_proyeccion_mensual m
            INNER JOIN cuentas_catalogo c ON c.id = m.catalogo_id
            WHERE c.area_id=? AND c.activo=1 AND m.anio=? AND ($wherePrefixes)
            GROUP BY c.cuenta_mayor, c.cuenta_aux
            ORDER BY c.cuenta_mayor ASC, c.cuenta_aux ASC";
    $stmt = $this->db->prepare($sql);
    $stmt->bind_param('ii' . $types, $areaId, $year, ...$values);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $byMajor = [];
    foreach ($this->filterLeafRows($rows) as $row) {
      $major = (string)($row['cuenta_mayor'] ?? '');
      if ($major === '') {
        continue;
      }
      if (!isset($byMajor[$major])) {
        $byMajor[$major] = [
          'cuenta_mayor' => $major,
          'nombre' => trim((string)($row['nombre'] ?? '')),
          'presupuesto' => 0.0,
          'resultado' => 0.0,
        ];
      }
      $byMajor[$major]['presupuesto'] += (float)($row['presupuesto'] ?? 0);
      $byMajor[$major]['resultado'] += (float)($row['resultado'] ?? 0);
    }

    $out = [];
    foreach ($byMajor as $row) {
      $presupuesto = (float)($row['presupuesto'] ?? 0);
      $resultado = (float)($row['resultado'] ?? 0);
      $out[] = [
        'cuenta_mayor' => (string)($row['cuenta_mayor'] ?? ''),
        'nombre' => trim((string)($row['nombre'] ?? '')),
        'presupuesto' => $presupuesto,
        'resultado' => $resultado,
        'desviacion' => $resultado - $presupuesto,
      ];
    }
    return $out;
  }

  public function totalsByAccount(int $areaId, int $year, array $prefixes, int $limit = 300): array
  {
    if ($areaId <= 0 || $year <= 0 || $prefixes === []) {
      return [];
    }
    $limit = max(1, min(2000, $limit));

    [$wherePrefixes, $types, $values] = $this->prefixWhere($prefixes);
    $sql = "SELECT c.cuenta_mayor, c.cuenta_aux, c.nombre,
                   SUM(m.presupuesto) AS presupuesto, SUM(m.resultado) AS resultado
            FROM cuentas_proyeccion_mensual m
            INNER JOIN cuentas_catalogo c ON c.id = m.catalogo_id
            WHERE c.area_id=? AND c.activo=1 AND m.anio=? AND ($wherePrefixes)
            GROUP BY c.cuenta_mayor, c.cuenta_aux, c.nombre
            ORDER BY ABS(SUM(m.resultado)) DESC, c.cuenta_aux ASC";
    $stmt = $this->db->prepare($sql);
    $stmt->bind_param('ii' . $types, $areaId, $year, ...$values);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $out = [];
    foreach ($this->filterLeafRows($rows) as $row) {
      $presupuesto = (float)($row['presupuesto'] ?? 0);
      $resultado = (float)($row['resultado'] ?? 0);
      $out[] = [
        'cuenta_mayor' => (string)($row['cuenta_mayor'] ?? ''),
        'cuenta_aux' => (string)($row['cuenta_aux'] ?? ''),
        'nombre' => trim((string)($row['nombre'] ?? '')),
        'presupuesto' => $presupuesto,
        'resultado' => $resultado,
        'desviacion' => $resultado - $presupuesto,
      ];
      if (count($out) >= $limit) {
        break;
      }
    }
    return $out;
  }

  private function normalizeAccountCode(string $code): string
  {
    return substr(preg_replace('/\D+/', '', $code) ?? '', 0, 12);
  }

  /**
   * @param array<int,array<string,mixed>> $rows
   * @return array<int,array<string,mixed>>
   */
  private function filterLeafRowsByMonth(array $rows): array
  {
    $byMonth = [];
    foreach ($rows as $row) {
      $month = (int)($row['mes'] ?? 0);
      if ($month < 1 || $month > 12) {
        continue;
      }
      $byMonth[$month][] = $row;
    }

    $out = [];
    foreach ($byMonth as $monthRows) {
      foreach ($this->filterLeafRows($monthRows) as $row) {
        $out[] = $row;
      }
    }
    return $out;
  }

  /**
   * @param array<int,array<string,mixed>> $rows
   * @return array<int,array<string,mixed>>
   */
  private function filterLeafRows(array $rows): array
  {
    $codes = [];
    foreach ($rows as $row) {
      $code = $this->normalizeAccountCode((string)($row['cuenta_aux'] ?? ''));
      if ($code !== '') {
        $codes[$code] = true;
      }
    }
    $allCodes = array_keys($codes);
    if ($allCodes === []) {
      return [];
    }

    $out = [];
    foreach ($rows as $row) {
      $code = $this->normalizeAccountCode((string)($row['cuenta_aux'] ?? ''));
      if ($code === '' || $this->hasChildAccountCode($code, $allCodes)) {
        continue;
      }
      $out[] = $row;
    }
    return $out;
  }

  /**
   * @param array<int,string> $sourceCodes
   */
  private function hasChildAccountCode(string $accountCode, array $sourceCodes): bool
  {
    $code = $this->normalizeAccountCode($accountCode);
    if ($code === '') {
      return false;
    }

    $prefixes = [$code];


    foreach ($sourceCodes as $candidateCode) {
      $candidate = $this->normalizeAccountCode((string)$candidateCode);
      if ($candidate === '' || $candidate === $code) {
        continue;
      }
      foreach ($prefixes as $prefix) {
        if (strlen($candidate) > strlen($prefix) && str_starts_with($candidate, $prefix)) {
          return true;
        }
      }
    }
    return false;
  }

  private function prefixWhere(array $prefixes): array
  {
    $normalized = [];
    foreach ($prefixes as $prefix) {
      $clean = preg_replace('/\D+/', '', (string)$prefix) ?? '';
      if ($clean !== '') {
        $normalized[$clean] = true;
      }
    }
    $values = array_keys($normalized);
    $parts = [];
    foreach ($values as $_) {
      $parts[] = "c.cuenta_aux LIKE CONCAT(?, '%')";
    }
    return [implode(' OR ', $parts), str_repeat('s', count($values)), $values];
  }
}
