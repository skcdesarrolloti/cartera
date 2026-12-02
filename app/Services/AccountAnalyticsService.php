<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\AccountAnalyticsRepository;

final class AccountAnalyticsService
{
  public function __construct(private AccountAnalyticsRepository $repository) {}

  public function prefixesByType(string $tipo): array
  {
    if ($tipo === 'gastos') {
      return ['5', '6', '7'];
    }
    if ($tipo === 'balance') {
      return ['1', '2', '3'];
    }
    return ['4'];
  }

  public function prefixesByGroup(string $group): array
  {
    $clean = preg_replace('/\D+/', '', $group) ?? '';
    if ($clean === '') {
      return ['41'];
    }
    return [substr($clean, 0, 4)];
  }

  public function availableYears(int $areaId, array $prefixes): array
  {
    return $this->repository->availableYears($areaId, $prefixes);
  }

  public function buildAnalisisReport(int $areaId, int $year, string $tipo): array
  {
    $prefixes = $this->prefixesByType($tipo);
    return $this->buildReport($areaId, $year, $prefixes);
  }

  public function buildDriversReport(int $areaId, int $year, string $group): array
  {
    $prefixes = $this->prefixesByGroup($group);
    $report = $this->buildReport($areaId, $year, $prefixes);
    $totalResultado = (float)($report['summary']['resultado'] ?? 0.0);

    $majorRows = [];
    foreach ((array)($report['major_rows'] ?? []) as $row) {
      $resultado = (float)($row['resultado'] ?? 0);
      $row['participacion_pct'] = $totalResultado != 0.0 ? ($resultado / $totalResultado) * 100.0 : null;
      $majorRows[] = $row;
    }

    $accountRows = [];
    foreach ((array)($report['account_rows'] ?? []) as $row) {
      $resultado = (float)($row['resultado'] ?? 0);
      $row['participacion_pct'] = $totalResultado != 0.0 ? ($resultado / $totalResultado) * 100.0 : null;
      $accountRows[] = $row;
    }

    $report['major_rows'] = $majorRows;
    $report['account_rows'] = $accountRows;
    return $report;
  }

  private function buildReport(int $areaId, int $year, array $prefixes): array
  {
    $monthly = $this->repository->monthlyTotals($areaId, $year, $prefixes);
    $majorRows = $this->repository->totalsByMajor($areaId, $year, $prefixes);
    $accountRows = $this->repository->totalsByAccount($areaId, $year, $prefixes);

    $summary = ['presupuesto' => 0.0, 'resultado' => 0.0, 'desviacion' => 0.0];
    foreach ($monthly as $row) {
      $summary['presupuesto'] += (float)($row['presupuesto'] ?? 0);
      $summary['resultado'] += (float)($row['resultado'] ?? 0);
    }
    $summary['desviacion'] = $summary['resultado'] - $summary['presupuesto'];
    $summary['presupuesto_acumulado'] = 0.0;
    $summary['resultado_acumulado'] = 0.0;
    $summary['desviacion_acumulada'] = 0.0;
    $summary['mes_corte'] = 0;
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
      $monthly[$month]['presupuesto_acumulado'] = $summary['presupuesto_acumulado'];
      $monthly[$month]['resultado_acumulado'] = $summary['resultado_acumulado'];
      $monthly[$month]['cumplimiento_acumulado_pct'] = $summary['presupuesto_acumulado'] != 0.0
        ? ($summary['resultado_acumulado'] / $summary['presupuesto_acumulado']) * 100.0
        : null;
    }
    for ($month = $lastMonth + 1; $month <= 12; $month++) {
      $monthly[$month]['presupuesto_acumulado'] = $summary['presupuesto_acumulado'];
      $monthly[$month]['resultado_acumulado'] = $summary['resultado_acumulado'];
      $monthly[$month]['cumplimiento_acumulado_pct'] = $summary['presupuesto_acumulado'] != 0.0
        ? ($summary['resultado_acumulado'] / $summary['presupuesto_acumulado']) * 100.0
        : null;
    }
    $summary['desviacion_acumulada'] = $summary['resultado_acumulado'] - $summary['presupuesto_acumulado'];
    $summary['mes_corte'] = $lastMonth;
    $summary['cumplimiento_pct'] = $summary['presupuesto_acumulado'] != 0.0
      ? ($summary['resultado_acumulado'] / $summary['presupuesto_acumulado']) * 100.0
      : null;
    $summary['cuentas_mayor'] = count($majorRows);
    $summary['cuentas_aux'] = count($accountRows);

    return [
      'monthly' => $monthly,
      'major_rows' => $majorRows,
      'account_rows' => $accountRows,
      'summary' => $summary,
    ];
  }
}
