<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Infrastructure\Database;
use App\Navigation\DashboardSidebarMenuBuilder;
use App\Repositories\AreaRepository;
use App\Repositories\CuentasResumenRepository;
use App\Repositories\IndicadoresFinancierosRepository;
use App\Repositories\WaccCapmRepository;
use App\Services\IndicadoresFinancierosService;
use App\Services\RequestContextService;
use Throwable;

final class DashboardController
{
  public function __construct(private Request $request) {}

  public function handle(): void
  {
    $db = Database::connection();
    $areas = (new AreaRepository($db))->allReadOnly();
    $selectedAreaId = RequestContextService::resolveAreaId($this->request, $areas);
    $financialAreaId = \App\Services\FinancialAreaScopeService::forcedAreaId($areas);
    $repository = new IndicadoresFinancierosRepository($db);
    if ((string)$this->request->query('ajax', '') === 'accounts') {
      $this->handleAccountsAjax($repository, $selectedAreaId, (int)$this->request->input('anio', date('Y')), (string)$this->request->input('cuenta_mayor', ''));
      return;
    }
    $availableYears = $repository->availableYears($financialAreaId);
    $selectedYear = RequestContextService::resolveYear($this->request, $availableYears);
    $availableYears = RequestContextService::buildYearOptions($availableYears, $selectedYear);
    $selectedCompareYear = $selectedYear - 1;
    $selectedMonth = max(0, min(12, (int)$this->request->input('mes', 0)));
    $read = new \App\Repositories\DashboardExecutiveRepository($db);
    $selectedIncomeProfile = $read->profile($financialAreaId, (string)$this->request->input('income_profile', ''));
    $executive = []; $errorMessage = ''; $historyWarning = '';
    try {
      $sources = (new \App\Repositories\IndicatorPeriodSourceRepository($db))->read($financialAreaId, $selectedYear - 1, $selectedYear, $selectedIncomeProfile);
      // Un cierre anual solo aporta diciembre; nunca completa enero a noviembre.
      $balances = new \App\Repositories\BalanceIndicadoresRepository($db);
      foreach ([$selectedYear - 1, $selectedYear] as $annualYear) {
        $hasDecember = false;
        foreach ($sources[$annualYear][12] ?? [] as $account) if (in_array(substr($account['code'], 0, 1), ['1','2','3'], true)) $hasDecember = true;
        if ($hasDecember) continue;
        $annual = $balances->chartSnapshot($financialAreaId, $annualYear, 12, $selectedIncomeProfile, true);
        if (($annual['source'] ?? '') === 'anual') foreach ($annual['values'] ?? [] as $code => $value)
          $sources[$annualYear][12][(string)$code] = (new \App\Services\BalanceMatrixService())->sourceAccount((string)$code,(float)$value,$annual['matrix_rules']??[],'Cuenta '.$code.' · cierre anual');
      }
      if ($selectedMonth === 0) {
        $months = array_keys($sources[$selectedYear] ?? []);
        $selectedMonth = $months !== [] ? max($months) : 12;
      }
      $configuration = $read->configuration($financialAreaId, $selectedIncomeProfile, $sources, $selectedYear);
      $waccRows = [];
      try { $waccRows = $read->waccHistory($financialAreaId, $selectedYear, $selectedMonth); }
      catch (Throwable $e) { $historyWarning = 'HistÃ³rico WACC/CAPM no disponible con la estructura existente. No se crean tablas ni se actualizan supuestos.'; }
      $collections = $repository->monthlyCollectionBase($selectedAreaId, $selectedYear);
      $executive = (new \App\Services\DashboardExecutiveService())->build($sources, $configuration['config'], $configuration['rows'], $selectedYear, $selectedMonth, $waccRows, $collections);
    } catch (Throwable $e) {
      $errorMessage = 'No fue posible completar la lectura del dashboard. Los datos existentes permanecen intactos.';
      error_log('Dashboard ejecutivo: '.$e->getMessage());
    }
    $sidebarSections = (new DashboardSidebarMenuBuilder())->build($selectedYear, $selectedMonth, $selectedAreaId, 0, '', 'informe_anio', '', '', '', $selectedIncomeProfile, $financialAreaId);
    $title = 'Dashboard financiero gerencial';
    $viewPath = dirname(__DIR__) . '/Views/finanzas/dashboard/index.php';
    require $viewPath;
  }

  private function handleAccountsAjax(
    IndicadoresFinancierosRepository $repository,
    int $areaId,
    int $year,
    string $major
  ): void {
    $majors = $repository->availableAccountMajors($areaId, $year);
    $accounts = $repository->availableAuxAccountsByMajor($areaId, $year, $major);
    $this->jsonResponse(200, [
      'ok' => true,
      'area_id' => $areaId,
      'anio' => $year,
      'selected_major' => $major,
      'majors' => $majors,
      'accounts' => $accounts,
    ]);
  }

  private function jsonResponse(int $status, array $payload): void
  {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
  }

  private function buildFinancialIndicatorSnapshot(
    IndicadoresFinancierosService $service,
    int $areaId,
    int $year,
    int $compareYear
  ): array {
    $default = [
      'labels' => [],
      'actual' => [],
      'compare' => [],
      'meta' => [],
      'direction' => [],
      'current_by_code' => [],
      'compare_by_code' => [],
    ];
    if ($areaId <= 0 || $year <= 0 || $compareYear <= 0) {
      return $default;
    }

    try {
      $current = $service->buildIndicatorsReport($areaId, $year, 'resultado', '', 'gerencial');
      $compare = $service->buildIndicatorsReport($areaId, $compareYear, 'resultado', '', 'gerencial');
    } catch (Throwable $e) {
      return $default;
    }

    $currentByCode = $this->mapIndicatorsByCode((array)($current['rows'] ?? []));
    $compareByCode = $this->mapIndicatorsByCode((array)($compare['rows'] ?? []));

    $config = [
      ['code' => 'RAZON_CORRIENTE', 'label' => 'Razon corriente', 'higher_better' => true],
      ['code' => 'INDICE_ENDEUDAMIENTO', 'label' => 'Indice endeudamiento', 'higher_better' => false],
      ['code' => 'MARGEN_UTILIDAD_NETA', 'label' => 'Margen neto', 'higher_better' => true],
      ['code' => 'ROA', 'label' => 'ROA', 'higher_better' => true],
      ['code' => 'DIAS_CARTERA', 'label' => 'Dias cartera', 'higher_better' => false],
      ['code' => 'EFECTIVIDAD_RECAUDO_PCT', 'label' => 'Efectividad recaudo', 'higher_better' => true],
    ];

    $labels = [];
    $actual = [];
    $compareValues = [];
    $meta = [];
    $direction = [];

    foreach ($config as $item) {
      $code = (string)($item['code'] ?? '');
      $label = (string)($item['label'] ?? $code);
      $higherBetter = (bool)($item['higher_better'] ?? true);
      $currentRow = (array)($currentByCode[$code] ?? []);
      $compareRow = (array)($compareByCode[$code] ?? []);
      $actualValue = isset($currentRow['anual']) && is_numeric($currentRow['anual'])
        ? (float)$currentRow['anual']
        : null;
      $compareValue = isset($compareRow['anual']) && is_numeric($compareRow['anual'])
        ? (float)$compareRow['anual']
        : null;
      $metaValue = null;
      if (isset($currentRow['meta']) && $currentRow['meta'] !== null && is_numeric($currentRow['meta'])) {
        $metaValue = (float)$currentRow['meta'];
      } elseif (isset($currentRow['meta_recomendada']) && $currentRow['meta_recomendada'] !== null && is_numeric($currentRow['meta_recomendada'])) {
        $metaValue = (float)$currentRow['meta_recomendada'];
      }

      $labels[] = $label;
      $actual[] = $actualValue;
      $compareValues[] = $compareValue;
      $meta[] = $metaValue;
      $direction[] = $higherBetter ? 'up' : 'down';
    }

    return [
      'labels' => $labels,
      'actual' => $actual,
      'compare' => $compareValues,
      'meta' => $meta,
      'direction' => $direction,
      'current_by_code' => $currentByCode,
      'compare_by_code' => $compareByCode,
    ];
  }

  private function mapIndicatorsByCode(array $rows): array
  {
    $out = [];
    foreach ($rows as $row) {
      if (!is_array($row)) {
        continue;
      }
      $code = strtoupper(trim((string)($row['codigo'] ?? '')));
      if ($code === '') {
        continue;
      }
      $out[$code] = $row;
    }
    return $out;
  }

  private function indicatorAnnualValue(array $byCode, array $codes): ?float
  {
    foreach ($codes as $code) {
      $safeCode = strtoupper(trim((string)$code));
      if ($safeCode === '' || !isset($byCode[$safeCode]) || !is_array($byCode[$safeCode])) {
        continue;
      }
      $value = $byCode[$safeCode]['anual'] ?? null;
      if ($value !== null && is_numeric($value)) {
        return (float)$value;
      }
    }
    return null;
  }

  private function growthPct(?float $actual, ?float $compare): ?float
  {
    if ($actual === null || $compare === null || abs($compare) <= 0.000001) {
      return null;
    }
    return (($actual - $compare) / abs($compare)) * 100.0;
  }

  private function deltaPp(?float $actual, ?float $compare): ?float
  {
    if ($actual === null || $compare === null) {
      return null;
    }
    return $actual - $compare;
  }

  private function buildExecutiveSnapshot(
    CuentasResumenRepository $cuentasRepository,
    IndicadoresFinancierosRepository $repository,
    array $report,
    array $financialIndicatorSnapshot,
    array $waccComparison,
    int $areaId,
    int $year,
    int $compareYear,
    int $selectedMonth
  ): array {
    $summary = (array)($report['summary'] ?? []);
    $monthlyRows = array_values(array_filter((array)($report['monthly'] ?? []), static fn($row): bool => is_array($row)));
    $collectionMonthly = array_values(array_filter((array)($report['collection_monthly'] ?? []), static fn($row): bool => is_array($row)));
    $monthLabels = [1 => 'Ene', 2 => 'Feb', 3 => 'Mar', 4 => 'Abr', 5 => 'May', 6 => 'Jun', 7 => 'Jul', 8 => 'Ago', 9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Dic'];
    $cutoffMonth = $selectedMonth >= 1 && $selectedMonth <= 12 ? $selectedMonth : 12;

    if ($selectedMonth === 0) {
      $latestMonth = 0;
      foreach ($collectionMonthly as $row) {
        $month = (int)($row['mes'] ?? 0);
        if ($month < 1 || $month > 12) {
          continue;
        }
        $movement = abs((float)($row['facturacion_resultado'] ?? 0.0))
          + abs((float)($row['recaudos_resultado'] ?? 0.0))
          + abs((float)($row['saldo_cartera_resultado'] ?? 0.0));
        if ($movement > 0.000001) {
          $latestMonth = max($latestMonth, $month);
        }
      }
      if ($latestMonth === 0) {
        foreach ($monthlyRows as $row) {
          $month = (int)($row['mes'] ?? 0);
          if ($month < 1 || $month > 12) {
            continue;
          }
          $movement = abs((float)($row['ingresos_resultado'] ?? 0.0))
            + abs((float)($row['gastos_resultado'] ?? 0.0));
          if ($movement > 0.000001) {
            $latestMonth = max($latestMonth, $month);
          }
        }
      }
      if ($latestMonth > 0) {
        $cutoffMonth = $latestMonth;
      }
    }

    $rowByMonth = [];
    foreach ($collectionMonthly as $row) {
      $month = (int)($row['mes'] ?? 0);
      if ($month >= 1 && $month <= 12) {
        $rowByMonth[$month] = $row;
      }
    }
    $cutoffRow = (array)($rowByMonth[$cutoffMonth] ?? []);
    $monthlyByMonth = [];
    foreach ($monthlyRows as $row) {
      $month = (int)($row['mes'] ?? 0);
      if ($month >= 1 && $month <= 12) {
        $monthlyByMonth[$month] = $row;
      }
    }
    $cutoffMonthlyRow = (array)($monthlyByMonth[$cutoffMonth] ?? []);
    $scopeLabel = 'Acumulado Ene-' . (string)($monthLabels[$cutoffMonth] ?? 'Dic');

    $sumSeriesUntil = static function (array $series, int $cutoff): float {
      $total = 0.0;
      for ($month = 1; $month <= $cutoff; $month++) {
        $total += (float)($series[$month] ?? 0.0);
      }
      return $total;
    };

    $balanceCurrent = $repository->balanceSnapshotTotals($areaId, $year, $cutoffMonth);
    $balanceCompare = $repository->balanceSnapshotTotals($areaId, $compareYear, $cutoffMonth);
    $balanceCurrentHasData = (bool)($balanceCurrent['has_data'] ?? false);
    $balanceCompareHasData = (bool)($balanceCompare['has_data'] ?? false);

    $currentIndicators = (array)($financialIndicatorSnapshot['current_by_code'] ?? []);
    $compareIndicators = (array)($financialIndicatorSnapshot['compare_by_code'] ?? []);

    $resultadoOperActual = $this->buildResultadoOperativoSnapshot($cuentasRepository, $areaId, $year, $cutoffMonth);
    $resultadoOperCompare = $this->buildResultadoOperativoSnapshot($cuentasRepository, $areaId, $compareYear, $cutoffMonth);

    $ingresosOperActual = (bool)($resultadoOperActual['has_data'] ?? false)
      ? (float)($resultadoOperActual['ingresos_operacionales'] ?? 0.0)
      : null;
    $ingresosOperCompare = (bool)($resultadoOperCompare['has_data'] ?? false)
      ? (float)($resultadoOperCompare['ingresos_operacionales'] ?? 0.0)
      : null;
    $utilOperActual = (bool)($resultadoOperActual['has_data'] ?? false)
      ? (float)($resultadoOperActual['utilidad_operacional'] ?? 0.0)
      : null;
    $utilOperCompare = (bool)($resultadoOperCompare['has_data'] ?? false)
      ? (float)($resultadoOperCompare['utilidad_operacional'] ?? 0.0)
      : null;

    $utilNetaActual = $this->indicatorAnnualValue($currentIndicators, ['UTILIDAD_NETA', 'C_UTILIDAD_NETA', 'GANANCIA_NETA', 'C_GANANCIA_NETA']);
    $utilNetaCompare = $this->indicatorAnnualValue($compareIndicators, ['UTILIDAD_NETA', 'C_UTILIDAD_NETA', 'GANANCIA_NETA', 'C_GANANCIA_NETA']);
    if ($utilNetaActual === null) {
      $utilNetaActual = $utilOperActual;
    }
    if ($utilNetaCompare === null) {
      $utilNetaCompare = $utilOperCompare;
    }

    $cajaActual = $balanceCurrentHasData && isset($balanceCurrent['caja_bancos']) ? (float)$balanceCurrent['caja_bancos'] : null;
    $cajaCompare = $balanceCompareHasData && isset($balanceCompare['caja_bancos']) ? (float)$balanceCompare['caja_bancos'] : null;
    $inversionesActual = $balanceCurrentHasData && isset($balanceCurrent['inversiones_12']) ? (float)$balanceCurrent['inversiones_12'] : null;
    $inversionesCompare = $balanceCompareHasData && isset($balanceCompare['inversiones_12']) ? (float)$balanceCompare['inversiones_12'] : null;
    $carteraNetaActual = $balanceCurrentHasData && isset($balanceCurrent['cartera_neta']) ? (float)$balanceCurrent['cartera_neta'] : null;
    $carteraNetaCompare = $balanceCompareHasData && isset($balanceCompare['cartera_neta']) ? (float)$balanceCompare['cartera_neta'] : null;
    $pasivoTotalActual = $balanceCurrentHasData && isset($balanceCurrent['pasivo_total']) ? (float)$balanceCurrent['pasivo_total'] : null;
    $pasivoTotalCompare = $balanceCompareHasData && isset($balanceCompare['pasivo_total']) ? (float)$balanceCompare['pasivo_total'] : null;
    $cartera1305Actual = $balanceCurrentHasData && isset($balanceCurrent['cartera_1305']) ? (float)$balanceCurrent['cartera_1305'] : null;
    $cartera1305Compare = $balanceCompareHasData && isset($balanceCompare['cartera_1305']) ? (float)$balanceCompare['cartera_1305'] : null;
    $cartera1380Actual = $balanceCurrentHasData && isset($balanceCurrent['cartera_1380']) ? (float)$balanceCurrent['cartera_1380'] : null;
    $cartera1380Compare = $balanceCompareHasData && isset($balanceCompare['cartera_1380']) ? (float)$balanceCompare['cartera_1380'] : null;

    $activoCorrienteActual = $balanceCurrentHasData && isset($balanceCurrent['activo_corriente']) ? (float)$balanceCurrent['activo_corriente'] : null;
    $pasivoCorrienteActual = $balanceCurrentHasData && isset($balanceCurrent['pasivo_corriente']) ? (float)$balanceCurrent['pasivo_corriente'] : null;
    $activoCorrienteCompare = $balanceCompareHasData && isset($balanceCompare['activo_corriente']) ? (float)$balanceCompare['activo_corriente'] : null;
    $pasivoCorrienteCompare = $balanceCompareHasData && isset($balanceCompare['pasivo_corriente']) ? (float)$balanceCompare['pasivo_corriente'] : null;
    $liquidezActual = ($activoCorrienteActual !== null && $pasivoCorrienteActual !== null && abs($pasivoCorrienteActual) > 0.000001)
      ? ($activoCorrienteActual / $pasivoCorrienteActual)
      : null;
    $liquidezCompare = ($activoCorrienteCompare !== null && $pasivoCorrienteCompare !== null && abs($pasivoCorrienteCompare) > 0.000001)
      ? ($activoCorrienteCompare / $pasivoCorrienteCompare)
      : null;

    $activoTotalActual = $balanceCurrentHasData && isset($balanceCurrent['activo_total']) ? (float)$balanceCurrent['activo_total'] : null;
    $activoTotalCompare = $balanceCompareHasData && isset($balanceCompare['activo_total']) ? (float)$balanceCompare['activo_total'] : null;
    $endeudamientoActual = ($pasivoTotalActual !== null && $activoTotalActual !== null && abs($activoTotalActual) > 0.000001)
      ? (($pasivoTotalActual / $activoTotalActual) * 100.0)
      : null;
    $endeudamientoCompare = ($pasivoTotalCompare !== null && $activoTotalCompare !== null && abs($activoTotalCompare) > 0.000001)
      ? (($pasivoTotalCompare / $activoTotalCompare) * 100.0)
      : null;

    $carteraVencidaActual = $repository->otherIndicatorByTokens($areaId, $year, $cutoffMonth, ['CARTERA VENCIDA', 'VENCIDA']);
    $carteraVencidaCompare = $repository->otherIndicatorByTokens($areaId, $compareYear, $cutoffMonth, ['CARTERA VENCIDA', 'VENCIDA']);

    $factArrSeriesCurrent = $repository->otherIndicatorSeriesByTokens($areaId, $year, ['FACTURACION ARRENDATARIOS']);
    $factArrSeriesCompare = $repository->otherIndicatorSeriesByTokens($areaId, $compareYear, ['FACTURACION ARRENDATARIOS']);
    $recaArrSeriesCurrent = $repository->otherIndicatorSeriesByTokens($areaId, $year, ['RECAUDOS TOTALES']);
    $recaArrSeriesCompare = $repository->otherIndicatorSeriesByTokens($areaId, $compareYear, ['RECAUDOS TOTALES']);
    $recovery1380SeriesCurrent = $repository->otherIndicatorSeriesByTokens($areaId, $year, ['RECUPERACION 1380', 'RECOBRADOS', 'AFIANZADORA', 'AFIANZADORAS', 'INCUMPLIMIENTO']);
    $recovery1380SeriesCompare = $repository->otherIndicatorSeriesByTokens($areaId, $compareYear, ['RECUPERACION 1380', 'RECOBRADOS', 'AFIANZADORA', 'AFIANZADORAS', 'INCUMPLIMIENTO']);

    $factArrAcumActual = $sumSeriesUntil($factArrSeriesCurrent, $cutoffMonth);
    $factArrAcumCompare = $sumSeriesUntil($factArrSeriesCompare, $cutoffMonth);
    $recaArrAcumActual = $sumSeriesUntil($recaArrSeriesCurrent, $cutoffMonth);
    $recaArrAcumCompare = $sumSeriesUntil($recaArrSeriesCompare, $cutoffMonth);
    $recaudoSobreFactArrActual = abs($factArrAcumActual) > 0.000001
      ? (($recaArrAcumActual / $factArrAcumActual) * 100.0)
      : null;
    $recaudoSobreFactArrCompare = abs($factArrAcumCompare) > 0.000001
      ? (($recaArrAcumCompare / $factArrAcumCompare) * 100.0)
      : null;

    $ingresosPropiosAcumActual = $ingresosOperActual;
    $ingresosPropiosAcumCompare = $ingresosOperCompare;

    $vencida1305RawActual = $repository->otherIndicatorByTokens($areaId, $year, $cutoffMonth, ['VENCIDA 1305', 'CARTERA VENCIDA 1305', '% VENCIDA 1305']);
    $vencida1305RawCompare = $repository->otherIndicatorByTokens($areaId, $compareYear, $cutoffMonth, ['VENCIDA 1305', 'CARTERA VENCIDA 1305', '% VENCIDA 1305']);
    $vencida1305PctActual = null;
    $vencida1305PctCompare = null;
    if ($vencida1305RawActual !== null) {
      $vencida1305PctActual = (abs($vencida1305RawActual) > 1000.0 && $cartera1305Actual !== null && abs($cartera1305Actual) > 0.000001)
        ? (($vencida1305RawActual / $cartera1305Actual) * 100.0)
        : $vencida1305RawActual;
    } elseif ($cartera1305Actual !== null && abs($cartera1305Actual) > 0.000001 && $cartera1380Actual !== null) {
      $vencida1305PctActual = ($cartera1380Actual / $cartera1305Actual) * 100.0;
    }
    if ($vencida1305RawCompare !== null) {
      $vencida1305PctCompare = (abs($vencida1305RawCompare) > 1000.0 && $cartera1305Compare !== null && abs($cartera1305Compare) > 0.000001)
        ? (($vencida1305RawCompare / $cartera1305Compare) * 100.0)
        : $vencida1305RawCompare;
    } elseif ($cartera1305Compare !== null && abs($cartera1305Compare) > 0.000001 && $cartera1380Compare !== null) {
      $vencida1305PctCompare = ($cartera1380Compare / $cartera1305Compare) * 100.0;
    }

    $recovery1380AcumActual = $sumSeriesUntil($recovery1380SeriesCurrent, $cutoffMonth);
    $recovery1380AcumCompare = $sumSeriesUntil($recovery1380SeriesCompare, $cutoffMonth);
    $recovery1380PctActual = ($cartera1380Actual !== null && abs($cartera1380Actual) > 0.000001)
      ? (($recovery1380AcumActual / $cartera1380Actual) * 100.0)
      : null;
    $recovery1380PctCompare = ($cartera1380Compare !== null && abs($cartera1380Compare) > 0.000001)
      ? (($recovery1380AcumCompare / $cartera1380Compare) * 100.0)
      : null;

    $normalizeCarteraVencidaPct = static function (?float $rawValue, ?float $carteraBase): ?float {
      if ($rawValue === null) {
        return null;
      }
      if (abs($rawValue) <= 100.0) {
        return $rawValue;
      }
      if ($carteraBase !== null && abs($carteraBase) > 0.000001) {
        return ($rawValue / $carteraBase) * 100.0;
      }
      return null;
    };
    $carteraVencidaPctActual = $normalizeCarteraVencidaPct($carteraVencidaActual, $carteraNetaActual);
    $carteraVencidaPctCompare = $normalizeCarteraVencidaPct($carteraVencidaCompare, $carteraNetaCompare);
    if ($carteraVencidaPctActual === null && $vencida1305PctActual !== null && abs($vencida1305PctActual) <= 100.0) {
      $carteraVencidaPctActual = $vencida1305PctActual;
    }
    if ($carteraVencidaPctCompare === null && $vencida1305PctCompare !== null && abs($vencida1305PctCompare) <= 100.0) {
      $carteraVencidaPctCompare = $vencida1305PctCompare;
    }

    $roicActual = isset($waccComparison['roic_actual_pct']) && $waccComparison['roic_actual_pct'] !== null ? (float)$waccComparison['roic_actual_pct'] : null;
    $roicCompare = isset($waccComparison['roic_compare_pct']) && $waccComparison['roic_compare_pct'] !== null ? (float)$waccComparison['roic_compare_pct'] : null;
    $roaActual = isset($waccComparison['roa_actual_pct']) && $waccComparison['roa_actual_pct'] !== null ? (float)$waccComparison['roa_actual_pct'] : null;
    $roaCompare = isset($waccComparison['roa_compare_pct']) && $waccComparison['roa_compare_pct'] !== null ? (float)$waccComparison['roa_compare_pct'] : null;
    $waccActual = isset($waccComparison['wacc_actual_pct']) && $waccComparison['wacc_actual_pct'] !== null ? (float)$waccComparison['wacc_actual_pct'] : null;
    $waccCompare = isset($waccComparison['wacc_compare_pct']) && $waccComparison['wacc_compare_pct'] !== null ? (float)$waccComparison['wacc_compare_pct'] : null;
    $spreadRoicActual = ($roicActual !== null && $waccActual !== null) ? ($roicActual - $waccActual) : null;
    $spreadRoicCompare = ($roicCompare !== null && $waccCompare !== null) ? ($roicCompare - $waccCompare) : null;
    $spreadRoaActual = ($roaActual !== null && $waccActual !== null) ? ($roaActual - $waccActual) : null;
    $spreadRoaCompare = ($roaCompare !== null && $waccCompare !== null) ? ($roaCompare - $waccCompare) : null;

    $estadoFinal = 'Sin base';
    $estadoColor = 'secondary';
    $spreadBase = $spreadRoicActual ?? $spreadRoaActual;
    if ($spreadBase !== null) {
      if ($spreadBase > 0.5) {
        $estadoFinal = 'GENERA VALOR';
        $estadoColor = 'success';
      } elseif ($spreadBase < -0.5) {
        $estadoFinal = 'DESTRUYE VALOR';
        $estadoColor = 'danger';
      } else {
        $estadoFinal = 'APENAS CUBRE COSTO DE CAPITAL';
        $estadoColor = 'warning';
      }
    }

    $card = function (
      string $id,
      string $label,
      string $unit,
      ?float $actual,
      ?float $compare,
      ?float $var,
      string $varType = 'pct',
      string $priority = 'normal',
      string $formula = '',
      string $source = ''
    ): array {
      return [
        'id' => $id,
        'label' => $label,
        'unit' => $unit,
        'actual' => $actual,
        'compare' => $compare,
        'var' => $var,
        'var_type' => $varType,
        'priority' => $priority,
        'formula' => $formula,
        'source' => $source,
      ];
    };

    $signal = static function (string $label, string $unit, ?float $actual, ?float $compare, string $stateLabel, string $stateLevel): array {
      $delta = null;
      if ($actual !== null && $compare !== null) {
        $delta = $actual - $compare;
      }
      return [
        'label' => $label,
        'unit' => $unit,
        'actual' => $actual,
        'compare' => $compare,
        'delta' => $delta,
        'state_label' => $stateLabel,
        'state_level' => $stateLevel,
      ];
    };
    $resumenRapido = [
      $signal(
        'Liquidez',
        'ratio',
        $liquidezActual,
        $liquidezCompare,
        $liquidezActual === null ? 'Sin base' : ($liquidezActual >= 1.30 ? 'Estable' : ($liquidezActual >= 1.00 ? 'Vigilado' : 'Alerta')),
        $liquidezActual === null ? 'na' : ($liquidezActual >= 1.30 ? 'ok' : ($liquidezActual >= 1.00 ? 'warn' : 'bad'))
      ),
      $signal(
        'Endeudamiento',
        'pct',
        $endeudamientoActual,
        $endeudamientoCompare,
        $endeudamientoActual === null ? 'Sin base' : ($endeudamientoActual <= 55.0 ? 'Controlado' : ($endeudamientoActual <= 70.0 ? 'Vigilado' : 'Alerta')),
        $endeudamientoActual === null ? 'na' : ($endeudamientoActual <= 55.0 ? 'ok' : ($endeudamientoActual <= 70.0 ? 'warn' : 'bad'))
      ),
      $signal(
        'Cartera vencida',
        'pct',
        $carteraVencidaPctActual,
        $carteraVencidaPctCompare,
        $carteraVencidaPctActual === null ? 'Sin base' : ($carteraVencidaPctActual <= 10.0 ? 'Controlado' : ($carteraVencidaPctActual <= 20.0 ? 'Vigilado' : 'Alerta')),
        $carteraVencidaPctActual === null ? 'na' : ($carteraVencidaPctActual <= 10.0 ? 'ok' : ($carteraVencidaPctActual <= 20.0 ? 'warn' : 'bad'))
      ),
      $signal(
        'Recuperacion 1380',
        'pct',
        $recovery1380PctActual,
        $recovery1380PctCompare,
        $recovery1380PctActual === null ? 'Sin base' : ($recovery1380PctActual >= 20.0 ? 'Bueno' : ($recovery1380PctActual >= 10.0 ? 'En progreso' : 'Alerta')),
        $recovery1380PctActual === null ? 'na' : ($recovery1380PctActual >= 20.0 ? 'ok' : ($recovery1380PctActual >= 10.0 ? 'warn' : 'bad'))
      ),
    ];

    $franjaOperativa = [
      $card(
        'facturacion_arr',
        'Facturacion a arrendatarios (acum.)',
        'cop',
        $factArrAcumActual,
        $factArrAcumCompare,
        $this->growthPct($factArrAcumActual, $factArrAcumCompare),
        'pct',
        'high',
        'Facturacion = SUM(resultado mensual facturacion arrendatarios, Ene-corte).',
        'Fuente: finanzas_otros_indicadores_mensual.'
      ),
      $card(
        'recaudo_arr',
        'Recaudo a arrendatarios (acum.)',
        'cop',
        $recaArrAcumActual,
        $recaArrAcumCompare,
        $this->growthPct($recaArrAcumActual, $recaArrAcumCompare),
        'pct',
        'high',
        'Recaudo = SUM(resultado mensual recaudos totales, Ene-corte).',
        'Fuente: finanzas_otros_indicadores_mensual.'
      ),
      $card(
        'recaudo_vs_fact',
        '% Recaudo / Facturacion',
        'pct',
        $recaudoSobreFactArrActual,
        $recaudoSobreFactArrCompare,
        $this->deltaPp($recaudoSobreFactArrActual, $recaudoSobreFactArrCompare),
        'pp',
        'high',
        '% Recaudo/Facturacion = (Recaudo acumulado / Facturacion acumulada) x 100.',
        'Fuente: calculado con facturacion y recaudo del dashboard.'
      ),
      $card(
        'ingresos_propios_acum',
        'Ingresos propios acumulados',
        'cop',
        $ingresosPropiosAcumActual,
        $ingresosPropiosAcumCompare,
        $this->growthPct($ingresosPropiosAcumActual, $ingresosPropiosAcumCompare),
        'pct',
        'normal',
        'Ingresos propios = SUM(cuentas 41, Ene-corte).',
        'Fuente: cuentas_proyeccion_mensual + cuentas_catalogo.'
      ),
    ];
    $franjaCartera = [
      $card(
        'cartera_1305',
        'Cartera 1305 operativa',
        'cop',
        $cartera1305Actual,
        $cartera1305Compare,
        $this->growthPct($cartera1305Actual, $cartera1305Compare),
        'pct',
        'high',
        'Cartera 1305 = saldo de cuentas 1305 al corte.',
        'Fuente: balance (leaf accounts) desde cuentas_proyeccion_mensual/finanzas_balance_detalle.'
      ),
      $card(
        'saldo_1380_corte',
        'Saldo 1380 (recuperacion)',
        'cop',
        $cartera1380Actual,
        $cartera1380Compare,
        $this->growthPct($cartera1380Actual, $cartera1380Compare),
        'pct',
        'high',
        'Saldo 1380 = saldo de cuentas 1380 al corte.',
        'Fuente: balance (leaf accounts) desde cuentas_proyeccion_mensual/finanzas_balance_detalle.'
      ),
      $card(
        'recuperacion_1380_acum',
        'Recuperacion 1380 acumulada',
        'cop',
        $recovery1380AcumActual,
        $recovery1380AcumCompare,
        $this->growthPct($recovery1380AcumActual, $recovery1380AcumCompare),
        'pct',
        'high',
        'Recuperacion 1380 acumulada (Ene-' . (string)($monthLabels[$cutoffMonth] ?? 'Dic') . ') = SUM(resultado mensual de RECUPERACION 1380/RECOBRADOS/AFIANZADORA/INCUMPLIMIENTO).',
        'Fuente: finanzas_otros_indicadores_mensual (campo resultado).'
      ),
      $card(
        'recuperacion_1380_pct',
        '% recuperacion 1380',
        'pct',
        $recovery1380PctActual,
        $recovery1380PctCompare,
        $this->deltaPp($recovery1380PctActual, $recovery1380PctCompare),
        'pp',
        'normal',
        '% recuperacion 1380 = (Recuperacion acumulada 1380 / Saldo 1380 al corte) x 100.',
        'Fuente: finanzas_otros_indicadores_mensual + balance.'
      ),
    ];
    $franjaSalud = [
      $card(
        'caja_disponible',
        'Caja disponible',
        'cop',
        $cajaActual,
        $cajaCompare,
        $this->growthPct($cajaActual, $cajaCompare),
        'pct',
        'normal',
        'Caja disponible = SUM(11*) al corte.',
        'Fuente: balance (leaf accounts) desde cuentas_proyeccion_mensual/finanzas_balance_detalle.'
      ),
      $card(
        'inversiones_12',
        'Inversiones (cuenta 12)',
        'cop',
        $inversionesActual,
        $inversionesCompare,
        $this->growthPct($inversionesActual, $inversionesCompare),
        'pct',
        'normal',
        'Inversiones = SUM(12*) al corte.',
        'Fuente: balance (leaf accounts) desde cuentas_proyeccion_mensual/finanzas_balance_detalle.'
      ),
      $card(
        'utilidad_operativa',
        'Utilidad operativa',
        'cop',
        $utilOperActual,
        $utilOperCompare,
        $this->growthPct($utilOperActual, $utilOperCompare),
        'pct',
        'high',
        (string)($resultadoOperActual['formula'] ?? 'Utilidad operativa = Ingresos operacionales (41) - Egresos operacionales (6 + 51/52).'),
        (string)($resultadoOperActual['source'] ?? 'Fuente: Estado de resultados.')
      ),
      $card(
        'liquidez_corriente',
        'Liquidez corriente',
        'ratio',
        $liquidezActual,
        $liquidezCompare,
        $this->deltaPp($liquidezActual, $liquidezCompare),
        'delta',
        'normal',
        'Liquidez corriente = Activo corriente / Pasivo corriente.',
        'Fuente: balance al corte.'
      ),
      $card(
        'endeudamiento',
        'Endeudamiento',
        'pct',
        $endeudamientoActual,
        $endeudamientoCompare,
        $this->deltaPp($endeudamientoActual, $endeudamientoCompare),
        'pp',
        'normal',
        'Endeudamiento = (Pasivo total / Activo total) x 100.',
        'Fuente: balance al corte.'
      ),
    ];

    $ingresosTrend = [];
    $factArrTrend = [];
    $recaArrTrend = [];
    for ($month = 1; $month <= 12; $month++) {
      $ingresosTrend[] = (float)(($resultadoOperActual['ingresos_mensuales'][$month] ?? 0.0));
      $factArrTrend[] = (float)($factArrSeriesCurrent[$month] ?? 0.0);
      $recaArrTrend[] = (float)($recaArrSeriesCurrent[$month] ?? 0.0);
    }

    $valor = [
      'impuesto_actual_pct' => isset($waccComparison['impuesto_actual_pct']) && $waccComparison['impuesto_actual_pct'] !== null ? (float)$waccComparison['impuesto_actual_pct'] : null,
      'impuesto_compare_pct' => isset($waccComparison['impuesto_compare_pct']) && $waccComparison['impuesto_compare_pct'] !== null ? (float)$waccComparison['impuesto_compare_pct'] : null,
      'nopat_actual_cop' => isset($waccComparison['nopat_actual_cop']) && $waccComparison['nopat_actual_cop'] !== null
        ? (float)$waccComparison['nopat_actual_cop']
        : (
          $utilOperActual !== null
          && isset($waccComparison['impuesto_actual_pct'])
          && $waccComparison['impuesto_actual_pct'] !== null
            ? ($utilOperActual * (1.0 - (max(0.0, min(100.0, (float)$waccComparison['impuesto_actual_pct'])) / 100.0)))
            : null
        ),
      'nopat_compare_cop' => isset($waccComparison['nopat_compare_cop']) && $waccComparison['nopat_compare_cop'] !== null
        ? (float)$waccComparison['nopat_compare_cop']
        : (
          $utilOperCompare !== null
          && isset($waccComparison['impuesto_compare_pct'])
          && $waccComparison['impuesto_compare_pct'] !== null
            ? ($utilOperCompare * (1.0 - (max(0.0, min(100.0, (float)$waccComparison['impuesto_compare_pct'])) / 100.0)))
            : null
        ),
      'roic_source' => (string)($waccComparison['roic_source'] ?? 'indicadores'),
      'roic_actual_pct' => $roicActual,
      'roic_compare_pct' => $roicCompare,
      'wacc_actual_pct' => $waccActual,
      'wacc_compare_pct' => $waccCompare,
      'spread_roic_actual_pp' => $spreadRoicActual,
      'spread_roic_compare_pp' => $spreadRoicCompare,
      'roa_actual_pct' => $roaActual,
      'roa_compare_pct' => $roaCompare,
      'spread_roa_actual_pp' => $spreadRoaActual,
      'spread_roa_compare_pp' => $spreadRoaCompare,
      'estado' => $estadoFinal,
      'estado_color' => $estadoColor,
      'semaforo' => $estadoColor === 'success' ? 'Verde' : ($estadoColor === 'warning' ? 'Amarillo' : ($estadoColor === 'danger' ? 'Rojo' : 'Sin base')),
    ];

    return [
      'cutoff_month' => $cutoffMonth,
      'month_label' => (string)($monthLabels[$cutoffMonth] ?? 'Dic'),
      'scope_label' => $scopeLabel,
      'resumen_rapido' => $resumenRapido,
      'franja_operativa' => $franjaOperativa,
      'franja_cartera' => $franjaCartera,
      'franja_salud' => $franjaSalud,
      'valor' => $valor,
      'trend' => [
        'labels' => array_values($monthLabels),
        'facturacion_arrendatarios' => $factArrTrend,
        'recaudo_arrendatarios' => $recaArrTrend,
        'ingresos_propios' => $ingresosTrend,
      ],
      'fuentes' => [
        'operativa' => 'finanzas_otros_indicadores_mensual',
        'cartera_y_balance' => 'finanzas_balance_detalle',
        'valor' => 'wacc_capm_supuestos + indicadores financieros',
      ],
    ];
  }

  private function buildWaccComparison(
    WaccCapmRepository $repository,
    int $areaId,
    int $year,
    int $compareYear,
    array $financialIndicatorSnapshot
  ): array {
    $default = [
      'labels' => ['Rf', 'Rm', 'Beta aplicado', 'Ke', 'Kd', 'WACC'],
      'actual' => [null, null, null, null, null, null],
      'compare' => [null, null, null, null, null, null],
      'roic_actual_pct' => null,
      'roic_compare_pct' => null,
      'roa_actual_pct' => null,
      'roa_compare_pct' => null,
      'wacc_actual_pct' => null,
      'wacc_compare_pct' => null,
      'roa_spread_actual_pp' => null,
      'roa_spread_compare_pp' => null,
      'impuesto_actual_pct' => null,
      'impuesto_compare_pct' => null,
      'nopat_actual_cop' => null,
      'nopat_compare_cop' => null,
      'roic_source' => 'indicadores',
      'capital_actual_cop' => null,
      'capital_compare_cop' => null,
      'retorno_roa_actual_cop' => null,
      'retorno_roa_compare_cop' => null,
      'costo_capital_actual_cop' => null,
      'costo_capital_compare_cop' => null,
      'brecha_valor_actual_cop' => null,
      'brecha_valor_compare_cop' => null,
      'ebit_actual_cop' => null,
      'ebit_compare_cop' => null,
      'ebitda_actual_cop' => null,
      'ebitda_compare_cop' => null,
      'margen_ebitda_actual_pct' => null,
      'margen_ebitda_compare_pct' => null,
      'source_note' => 'Datos WACC/CAPM tomados de supuestos guardados por anio.',
    ];
    if ($areaId <= 0 || $year <= 0 || $compareYear <= 0) {
      return $default;
    }

    $supuestosActual = $repository->getSupuestos($areaId, $year);
    $supuestosComparar = $repository->getSupuestos($areaId, $compareYear);
    $snapActual = $this->computeCapmWaccFromSupuestos($supuestosActual);
    $snapComparar = $this->computeCapmWaccFromSupuestos($supuestosComparar);
    $impuestoActualPct = is_array($supuestosActual) && isset($supuestosActual['impuesto_pct']) ? (float)$supuestosActual['impuesto_pct'] : null;
    $impuestoCompararPct = is_array($supuestosComparar) && isset($supuestosComparar['impuesto_pct']) ? (float)$supuestosComparar['impuesto_pct'] : null;

    $currentIndicators = (array)($financialIndicatorSnapshot['current_by_code'] ?? []);
    $compareIndicators = (array)($financialIndicatorSnapshot['compare_by_code'] ?? []);
    $roicActual = $this->indicatorAnnualValue($currentIndicators, ['ROIC', 'ROI_INV', 'RETORNO_CAPITAL_INVERTIDO']);
    $roicComparar = $this->indicatorAnnualValue($compareIndicators, ['ROIC', 'ROI_INV', 'RETORNO_CAPITAL_INVERTIDO']);
    $roaActual = $this->indicatorAnnualValue($currentIndicators, ['ROA']);
    $roaComparar = $this->indicatorAnnualValue($compareIndicators, ['ROA']);
    $ebitActual = $this->indicatorAnnualValue($currentIndicators, ['EBIT', 'C_EBIT', 'UTILIDAD_OPERACIONAL', 'C_UTILIDAD_OPERACIONAL']);
    $ebitComparar = $this->indicatorAnnualValue($compareIndicators, ['EBIT', 'C_EBIT', 'UTILIDAD_OPERACIONAL', 'C_UTILIDAD_OPERACIONAL']);
    $ebitdaActual = $this->indicatorAnnualValue($currentIndicators, ['EBITDA', 'C_EBITDA']);
    $ebitdaComparar = $this->indicatorAnnualValue($compareIndicators, ['EBITDA', 'C_EBITDA']);
    $ingresosActual = $this->indicatorAnnualValue($currentIndicators, ['INGRESOS_OPERACIONALES', 'C_INGRESOS_OPERATIVOS']);
    $ingresosComparar = $this->indicatorAnnualValue($compareIndicators, ['INGRESOS_OPERACIONALES', 'C_INGRESOS_OPERATIVOS']);

    $waccActualPct = isset($snapActual['wacc_pct']) && $snapActual['wacc_pct'] !== null ? (float)$snapActual['wacc_pct'] : null;
    $waccCompararPct = isset($snapComparar['wacc_pct']) && $snapComparar['wacc_pct'] !== null ? (float)$snapComparar['wacc_pct'] : null;
    $roaSpreadActualPp = ($roaActual !== null && $waccActualPct !== null) ? ($roaActual - $waccActualPct) : null;
    $roaSpreadCompararPp = ($roaComparar !== null && $waccCompararPct !== null) ? ($roaComparar - $waccCompararPct) : null;

    $capitalActual = isset($snapActual['capital_total']) && $snapActual['capital_total'] !== null ? (float)$snapActual['capital_total'] : null;
    $capitalComparar = isset($snapComparar['capital_total']) && $snapComparar['capital_total'] !== null ? (float)$snapComparar['capital_total'] : null;
    $nopatActual = ($ebitActual !== null && $impuestoActualPct !== null)
      ? ($ebitActual * (1.0 - (max(0.0, min(100.0, $impuestoActualPct)) / 100.0)))
      : null;
    $nopatComparar = ($ebitComparar !== null && $impuestoCompararPct !== null)
      ? ($ebitComparar * (1.0 - (max(0.0, min(100.0, $impuestoCompararPct)) / 100.0)))
      : null;
    $roicSource = 'indicadores';
    if ($roicActual === null && $nopatActual !== null && $capitalActual !== null && abs($capitalActual) > 0.000001) {
      $roicActual = ($nopatActual / $capitalActual) * 100.0;
      $roicSource = 'derivado_nopat';
    }
    if ($roicComparar === null && $nopatComparar !== null && $capitalComparar !== null && abs($capitalComparar) > 0.000001) {
      $roicComparar = ($nopatComparar / $capitalComparar) * 100.0;
      if ($roicSource !== 'derivado_nopat') {
        $roicSource = 'mixto';
      }
    }
    $retornoRoaActual = ($capitalActual !== null && $roaActual !== null) ? ($capitalActual * ($roaActual / 100.0)) : null;
    $retornoRoaComparar = ($capitalComparar !== null && $roaComparar !== null) ? ($capitalComparar * ($roaComparar / 100.0)) : null;
    $costoCapitalActual = ($capitalActual !== null && $waccActualPct !== null) ? ($capitalActual * ($waccActualPct / 100.0)) : null;
    $costoCapitalComparar = ($capitalComparar !== null && $waccCompararPct !== null) ? ($capitalComparar * ($waccCompararPct / 100.0)) : null;
    $brechaValorActual = ($retornoRoaActual !== null && $costoCapitalActual !== null) ? ($retornoRoaActual - $costoCapitalActual) : null;
    $brechaValorComparar = ($retornoRoaComparar !== null && $costoCapitalComparar !== null) ? ($retornoRoaComparar - $costoCapitalComparar) : null;

    $margenEbitdaActual = ($ebitdaActual !== null && $ingresosActual !== null && abs($ingresosActual) > 0.000001)
      ? (($ebitdaActual / $ingresosActual) * 100.0)
      : null;
    $margenEbitdaComparar = ($ebitdaComparar !== null && $ingresosComparar !== null && abs($ingresosComparar) > 0.000001)
      ? (($ebitdaComparar / $ingresosComparar) * 100.0)
      : null;

    return [
      'labels' => ['Rf', 'Rm', 'Beta aplicado', 'Ke', 'Kd', 'WACC'],
      'actual' => [
        $snapActual['rf_pct'],
        $snapActual['rm_pct'],
        $snapActual['beta_aplicado'],
        $snapActual['ke_pct'],
        $snapActual['kd_pct'],
        $snapActual['wacc_pct'],
      ],
      'compare' => [
        $snapComparar['rf_pct'],
        $snapComparar['rm_pct'],
        $snapComparar['beta_aplicado'],
        $snapComparar['ke_pct'],
        $snapComparar['kd_pct'],
        $snapComparar['wacc_pct'],
      ],
      'roic_actual_pct' => $roicActual,
      'roic_compare_pct' => $roicComparar,
      'roa_actual_pct' => $roaActual,
      'roa_compare_pct' => $roaComparar,
      'wacc_actual_pct' => $waccActualPct,
      'wacc_compare_pct' => $waccCompararPct,
      'roa_spread_actual_pp' => $roaSpreadActualPp,
      'roa_spread_compare_pp' => $roaSpreadCompararPp,
      'impuesto_actual_pct' => $impuestoActualPct,
      'impuesto_compare_pct' => $impuestoCompararPct,
      'nopat_actual_cop' => $nopatActual,
      'nopat_compare_cop' => $nopatComparar,
      'roic_source' => $roicSource,
      'capital_actual_cop' => $capitalActual,
      'capital_compare_cop' => $capitalComparar,
      'retorno_roa_actual_cop' => $retornoRoaActual,
      'retorno_roa_compare_cop' => $retornoRoaComparar,
      'costo_capital_actual_cop' => $costoCapitalActual,
      'costo_capital_compare_cop' => $costoCapitalComparar,
      'brecha_valor_actual_cop' => $brechaValorActual,
      'brecha_valor_compare_cop' => $brechaValorComparar,
      'ebit_actual_cop' => $ebitActual,
      'ebit_compare_cop' => $ebitComparar,
      'ebitda_actual_cop' => $ebitdaActual,
      'ebitda_compare_cop' => $ebitdaComparar,
      'margen_ebitda_actual_pct' => $margenEbitdaActual,
      'margen_ebitda_compare_pct' => $margenEbitdaComparar,
      'source_note' => 'Datos WACC/CAPM tomados de supuestos guardados por anio.',
    ];
  }

  /**
   * @param array<string,mixed>|null $supuestos
   * @return array{rf_pct:?float,rm_pct:?float,beta_aplicado:?float,ke_pct:?float,kd_pct:?float,wacc_pct:?float,deuda_valor:?float,patrimonio_valor:?float,capital_total:?float}
   */
  private function computeCapmWaccFromSupuestos(?array $supuestos): array
  {
    if (!is_array($supuestos)) {
      return [
        'rf_pct' => null,
        'rm_pct' => null,
        'beta_aplicado' => null,
        'ke_pct' => null,
        'kd_pct' => null,
        'wacc_pct' => null,
        'deuda_valor' => null,
        'patrimonio_valor' => null,
        'capital_total' => null,
      ];
    }

    $rfPct = isset($supuestos['rf_pct']) ? (float)$supuestos['rf_pct'] : 0.0;
    $rmPct = isset($supuestos['rm_pct']) ? (float)$supuestos['rm_pct'] : 0.0;
    $rf = $rfPct / 100.0;
    $rm = $rmPct / 100.0;
    $marketPremium = max(0.0, $rm - $rf);
    $betaU = isset($supuestos['beta_u']) ? (float)$supuestos['beta_u'] : 0.0;
    $betaTipoNegocio = isset($supuestos['beta_tipo_negocio']) ? (float)$supuestos['beta_tipo_negocio'] : 0.0;
    $betaTipoActivo = isset($supuestos['beta_tipo_activo']) ? (float)$supuestos['beta_tipo_activo'] : 0.0;
    $impuesto = max(0.0, min(1.0, ((float)($supuestos['impuesto_pct'] ?? 0.0)) / 100.0));
    $deuda = max(0.0, (float)($supuestos['deuda_valor'] ?? 0.0));
    $patrimonio = max(0.0, (float)($supuestos['patrimonio_valor'] ?? 0.0));
    $kd = max(0.0, ((float)($supuestos['kd_manual_pct'] ?? 0.0)) / 100.0);
    $primaPais = max(0.0, ((float)($supuestos['prima_pais_pct'] ?? 0.0)) / 100.0);
    $primaTamano = max(0.0, ((float)($supuestos['prima_tamano_pct'] ?? 0.0)) / 100.0);
    $primaEspecifica = max(0.0, ((float)($supuestos['prima_especifica_pct'] ?? 0.0)) / 100.0);
    $kePrimas = $primaPais + $primaTamano + $primaEspecifica;

    $deRatio = $patrimonio > 0.000001 ? ($deuda / $patrimonio) : null;
    $betaL = $deRatio !== null ? ($betaU * (1.0 + ((1.0 - $impuesto) * $deRatio))) : null;

    $betaCandidates = [];
    if ($betaL !== null) {
      $betaCandidates[] = $betaL;
    }
    if ($betaTipoNegocio > 0.000001) {
      $betaCandidates[] = $betaTipoNegocio;
    }
    if ($betaTipoActivo > 0.000001) {
      $betaCandidates[] = $betaTipoActivo;
    }
    if ($betaCandidates === [] && $betaU > 0.000001) {
      $betaCandidates[] = $betaU;
    }
    $betaAplicado = $betaCandidates !== [] ? (array_sum($betaCandidates) / count($betaCandidates)) : null;

    $ke = $betaAplicado !== null ? ($rf + ($betaAplicado * $marketPremium) + $kePrimas) : null;
    $totalCapital = $deuda + $patrimonio;
    $wd = $totalCapital > 0.000001 ? ($deuda / $totalCapital) : null;
    $we = $totalCapital > 0.000001 ? ($patrimonio / $totalCapital) : null;
    $wacc = ($wd !== null && $we !== null && $ke !== null)
      ? (($we * $ke) + ($wd * $kd * (1.0 - $impuesto)))
      : null;

    return [
      'rf_pct' => $rfPct,
      'rm_pct' => $rmPct,
      'beta_aplicado' => $betaAplicado,
      'ke_pct' => $ke !== null ? ($ke * 100.0) : null,
      'kd_pct' => $kd * 100.0,
      'wacc_pct' => $wacc !== null ? ($wacc * 100.0) : null,
      'deuda_valor' => $deuda,
      'patrimonio_valor' => $patrimonio,
      'capital_total' => $totalCapital,
    ];
  }

  private function buildResultadoOperativoSnapshot(
    CuentasResumenRepository $repository,
    int $areaId,
    int $year,
    int $cutoffMonth
  ): array {
    $default = [
      'ingresos_operacionales' => null,
      'egresos_operacionales' => null,
      'utilidad_operacional' => null,
      'has_data' => false,
      'formula' => 'Utilidad operativa = Ingresos operacionales (41) - Egresos operacionales (6 + 51/52).',
      'source' => 'Fuente: Estado de resultados (cuentas 41, 6, 51/52).',
      'ingresos_mensuales' => array_fill(1, 12, 0.0),
    ];
    $cutoffMonth = max(1, min(12, $cutoffMonth));
    if ($areaId <= 0 || $year <= 0) {
      return $default;
    }

    try {
      $monthly41 = $repository->monthlyTotals($areaId, $year, ['41'], true);
      $monthly5 = $repository->monthlyTotals($areaId, $year, ['51', '52'], true);
      $monthly6Leaf = $repository->monthlyTotals($areaId, $year, ['6'], true);
      $monthly6All = $repository->monthlyTotals($areaId, $year, ['6'], false);
    } catch (Throwable $e) {
      return $default;
    }

    $hasMovement = function (array $monthly) use ($cutoffMonth): bool {
      for ($month = 1; $month <= $cutoffMonth; $month++) {
        $row = (array)($monthly[$month] ?? ['presupuesto' => 0.0, 'resultado' => 0.0]);
        $amount = abs((float)($row['presupuesto'] ?? 0.0)) + abs((float)($row['resultado'] ?? 0.0));
        if ($amount > 0.009) {
          return true;
        }
      }
      return false;
    };
    $sumResult = static function (array $monthly, int $toMonth): float {
      $total = 0.0;
      for ($month = 1; $month <= $toMonth; $month++) {
        $row = (array)($monthly[$month] ?? []);
        $total += (float)($row['resultado'] ?? 0.0);
      }
      return $total;
    };

    $monthlyCostos = $monthly6Leaf;
    $costosSource = '6 (leaf)';
    if (!$hasMovement($monthly6Leaf) && $hasMovement($monthly6All)) {
      $monthlyCostos = $monthly6All;
      $costosSource = '6 (all)';
    }

    $fallbackCostosFrom5 = false;
    if (!$hasMovement($monthlyCostos) && $hasMovement($monthly5)) {
      $monthlyCostos = $monthly5;
      $fallbackCostosFrom5 = true;
      $costosSource = '51/52 (fallback costos)';
    }

    $ingresosOper = $sumResult($monthly41, $cutoffMonth);
    $costosOper = $sumResult($monthlyCostos, $cutoffMonth);
    $gastosOper = $fallbackCostosFrom5 ? 0.0 : $sumResult($monthly5, $cutoffMonth);
    $egresosOper = $costosOper + $gastosOper;
    $utilidadOper = $ingresosOper - $egresosOper;
    $hasData = (abs($ingresosOper) + abs($costosOper) + abs($gastosOper)) > 0.009;

    $ingresosMensuales = [];
    for ($month = 1; $month <= 12; $month++) {
      $row = (array)($monthly41[$month] ?? []);
      $ingresosMensuales[$month] = (float)($row['resultado'] ?? 0.0);
    }

    $formula = $fallbackCostosFrom5
      ? 'Utilidad operativa = Ingresos operacionales (41) - Costos operacionales (fallback 51/52).'
      : 'Utilidad operativa = Ingresos operacionales (41) - [Costos operacionales (6) + Gastos operacionales (51/52)].';

    return [
      'ingresos_operacionales' => $hasData ? $ingresosOper : null,
      'egresos_operacionales' => $hasData ? $egresosOper : null,
      'utilidad_operacional' => $hasData ? $utilidadOper : null,
      'has_data' => $hasData,
      'formula' => $formula,
      'source' => 'Fuente: Estado de resultados (41, 6 y 51/52). Costos base: ' . $costosSource . '.',
      'ingresos_mensuales' => $ingresosMensuales,
    ];
  }
}
