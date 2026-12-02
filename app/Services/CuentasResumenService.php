<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\CuentasResumenRepository;

final class CuentasResumenService
{
  public function __construct(private CuentasResumenRepository $repository)
  {
  }

  public function buildReport(int $areaId, int $year, array $prefixes): array
  {
    $monthly = $this->repository->monthlyTotals($areaId, $year, $prefixes);
    $majorRows = $this->repository->totalsByMajor($areaId, $year, $prefixes);
    $auxRows = $this->repository->totalsByAux($areaId, $year, $prefixes);

    $summary = [
      'presupuesto' => 0.0,
      'resultado' => 0.0,
      'desviacion' => 0.0,
      'presupuesto_acumulado' => 0.0,
      'resultado_acumulado' => 0.0,
      'desviacion_acumulada' => 0.0,
      'mes_corte' => 0,
      'cuentas_mayor' => count($majorRows),
      'cuentas_aux' => count($auxRows),
    ];
    foreach ($majorRows as $row) {
      $summary['presupuesto'] += (float)($row['presupuesto'] ?? 0);
      $summary['resultado'] += (float)($row['resultado'] ?? 0);
    }
    $summary['desviacion'] = $summary['resultado'] - $summary['presupuesto'];
    $lastMonth = 0;
    foreach ($monthly as $month => $row) {
      $presupuestoMes = (float)($row['presupuesto'] ?? 0.0);
      $resultadoMes = (float)($row['resultado'] ?? 0.0);
      if ($presupuestoMes !== 0.0 || $resultadoMes !== 0.0) {
        $lastMonth = (int)$month;
      }
    }
    if ($lastMonth === 0) {
      $lastMonth = 12;
    }
    for ($month = 1; $month <= $lastMonth; $month++) {
      $row = (array)($monthly[$month] ?? ['presupuesto' => 0.0, 'resultado' => 0.0]);
      $summary['presupuesto_acumulado'] += (float)($row['presupuesto'] ?? 0.0);
      $summary['resultado_acumulado'] += (float)($row['resultado'] ?? 0.0);
    }
    $summary['desviacion_acumulada'] = $summary['resultado_acumulado'] - $summary['presupuesto_acumulado'];
    $summary['mes_corte'] = $lastMonth;
    $summary['cumplimiento_pct'] = $summary['presupuesto_acumulado'] != 0.0
      ? ($summary['resultado_acumulado'] / $summary['presupuesto_acumulado']) * 100.0
      : null;

    return [
      'monthly' => $monthly,
      'summary' => $summary,
      'major_rows' => $majorRows,
      'aux_rows' => $auxRows,
    ];
  }

  public function availableYears(int $areaId, array $prefixes): array
  {
    return $this->repository->availableYears($areaId, $prefixes);
  }
}
