<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\ProyeccionesRepository;
use InvalidArgumentException;

final class ProyeccionesService
{
  private const FORECAST_METHOD_BEST_GLOBAL = 'best_global';
  private const FORECAST_METHOD_NAIVE = 'naive_seasonal';
  private const FORECAST_METHOD_MEAN = 'mean_seasonal';
  private const FORECAST_METHOD_TREND = 'trend_seasonal';
  private const FORECAST_METHOD_GROWTH = 'growth_seasonal';

  public function __construct(private ProyeccionesRepository $repository)
  {
  }

  public function buildProjectionReport(
    int $areaId,
    int $validationYear,
    int $projectionYear,
    string $prefix,
    string $decisionMethod = self::FORECAST_METHOD_BEST_GLOBAL,
    float $growthPct = 0.0,
    string $detailAccount = '',
    int $quarter = 4
  ): array {
    $this->repository->ensureGlobalDecisionSchema();
    $quarter = max(1, min(4, $quarter));
    $cutoffMonth = $quarter * 3;

    $monthly = $this->repository->monthlyTotals($areaId, $validationYear, $prefix);
    $accounts = $this->repository->annualByAccount($areaId, $validationYear, $prefix);

    $summary = [
      'presupuesto' => 0.0,
      'resultado' => 0.0,
      'desviacion' => 0.0,
    ];
    for ($month = 1; $month <= $cutoffMonth; $month++) {
      $row = (array)($monthly[$month] ?? []);
      $summary['presupuesto'] += (float)($row['presupuesto'] ?? 0);
      $summary['resultado'] += (float)($row['resultado'] ?? 0);
    }
    $summary['desviacion'] = $summary['resultado'] - $summary['presupuesto'];
    $summary['cumplimiento_pct'] = $summary['presupuesto'] != 0.0
      ? ($summary['resultado'] / $summary['presupuesto']) * 100.0
      : null;
    $summary['cutoff_month'] = $cutoffMonth;
    $summary['quarter'] = $quarter;

    $projectionYear = $projectionYear > 0 ? $projectionYear : ($validationYear + 1);
    $incomeMonthlyRows = $this->repository->incomeMonthlyByAccountYear($areaId, $prefix);
    $incomeAnnualRows = $this->repository->incomeAnnualByAccountYear($areaId, $prefix);
    $savedGlobalDecision = $this->repository->findGlobalIncomeDecision($areaId, $validationYear, $projectionYear, $prefix);

    $decisionMethod = $this->normalizeDecisionMethod($decisionMethod);
    $growthPct = $this->clampGrowthPct($growthPct);
    $detailAccount = substr(preg_replace('/\D+/', '', $detailAccount) ?? '', 0, 20);

    $incomeSimple = $this->buildSimpleIncomeProjection(
      $incomeMonthlyRows,
      $validationYear,
      $projectionYear,
      $decisionMethod,
      $growthPct,
      $detailAccount,
      $quarter,
      $cutoffMonth
    );

    return [
      'monthly' => $monthly,
      'accounts' => $accounts,
      'accounts_by_year' => $incomeAnnualRows,
      'income_year_summary' => $this->buildIncomeYearSummaryFromMonthly($incomeMonthlyRows, $validationYear, $cutoffMonth),
      'income_simple' => $incomeSimple,
      'global_decision' => [
        'saved' => $savedGlobalDecision !== null,
        'projection_year' => $savedGlobalDecision !== null ? (int)($savedGlobalDecision['projection_year'] ?? $projectionYear) : $projectionYear,
        'metodo_pronostico' => (string)($savedGlobalDecision['metodo_pronostico'] ?? ''),
        'crecimiento_pct' => $savedGlobalDecision !== null ? (float)($savedGlobalDecision['crecimiento_pct'] ?? 0.0) : null,
        'notas' => (string)($savedGlobalDecision['notas'] ?? ''),
        'updated_at' => (string)($savedGlobalDecision['updated_at'] ?? ''),
      ],
      'summary' => $summary,
    ];
  }

  public function availableYears(int $areaId): array
  {
    return $this->repository->availableYears($areaId);
  }

  /**
   * @return array<string, mixed>|null
   */
  public function getGlobalIncomeDecision(int $areaId, int $validationYear, int $projectionYear, string $prefix): ?array
  {
    $this->repository->ensureGlobalDecisionSchema();
    return $this->repository->findGlobalIncomeDecision($areaId, $validationYear, $projectionYear, $prefix);
  }

  public function saveGlobalIncomeDecision(
    int $areaId,
    int $validationYear,
    int $projectionYear,
    string $prefix,
    string $method,
    float $growthPct,
    string $notes
  ): void {
    if ($areaId <= 0) {
      throw new InvalidArgumentException('Debes seleccionar un area valida.');
    }
    if ($validationYear < 2000 || $validationYear > 2100) {
      throw new InvalidArgumentException('El anio de validacion no es valido.');
    }
    if ($projectionYear < 2000 || $projectionYear > 2100) {
      throw new InvalidArgumentException('El anio de proyeccion no es valido.');
    }

    $method = $this->normalizeDecisionMethod($method);
    $growthPct = $this->clampGrowthPct($growthPct);
    $prefix = substr(preg_replace('/\D+/', '', $prefix) ?? '', 0, 4);
    $notes = substr(trim($notes), 0, 500);

    $this->repository->ensureGlobalDecisionSchema();
    $this->repository->upsertGlobalIncomeDecision(
      $areaId,
      $validationYear,
      $projectionYear,
      $prefix,
      $method,
      $growthPct,
      $notes
    );
  }

  /**
   * @param array<int, array<string, mixed>> $incomeMonthlyRows
   * @return array<string, mixed>
   */
  private function buildSimpleIncomeProjection(
    array $incomeMonthlyRows,
    int $validationYear,
    int $projectionYear,
    string $decisionMethod,
    float $growthPct,
    string $detailAccount,
    int $quarter,
    int $cutoffMonth
  ): array {
    $grouped = $this->groupIncomeMonthlyRows($incomeMonthlyRows);
    $accounts = (array)($grouped['accounts'] ?? []);
    $historicalYears = (array)($grouped['years'] ?? []);
    $methodKeys = $this->forecastMethodKeys();
    $globalMethodStats = [];
    foreach ($methodKeys as $methodKey) {
      $globalMethodStats[$methodKey] = ['sum_sq' => 0.0, 'points' => 0];
    }

    $rows = [];
    foreach ($accounts as $account) {
      $seriesByYear = (array)($account['series_by_year'] ?? []);
      if ($seriesByYear === []) {
        continue;
      }
      ksort($seriesByYear, SORT_NUMERIC);

      $actualValidationMonthly = isset($seriesByYear[$validationYear])
        ? $this->normalizeMonthlyVector((array)$seriesByYear[$validationYear])
        : $this->emptyMonthlyVector();
      $actualValidationTotal = $this->periodTotal($actualValidationMonthly, $cutoffMonth);
      $trainForValidation = $this->extractTrainSeries($seriesByYear, $validationYear);
      $trainForProjection = $this->extractTrainSeries($seriesByYear, $projectionYear);
      $historyMonthlyByYear = [];
      $historyTotalsByYear = [];
      foreach ($seriesByYear as $year => $monthly) {
        $normalizedMonthly = $this->normalizeMonthlyVector((array)$monthly);
        $historyMonthlyByYear[(int)$year] = $normalizedMonthly;
        $historyTotalsByYear[(int)$year] = $this->annualTotal($normalizedMonthly);
      }

      $methods = [];
      $bestMethod = '';
      $bestRmse = null;

      foreach ($methodKeys as $methodKey) {
        $validationMonthly = $this->predictMonthly($methodKey, $trainForValidation, $validationYear);
        $projectionMonthly = $this->predictMonthly($methodKey, $trainForProjection, $projectionYear);
        $validationMonthly = $validationMonthly ?? $this->emptyMonthlyVector();
        $projectionMonthly = $projectionMonthly ?? $this->emptyMonthlyVector();

        $rmseData = $this->computeRmse($actualValidationMonthly, $validationMonthly, $cutoffMonth);
        $validationTotal = $this->periodTotal($validationMonthly, $cutoffMonth);
        $errorAbsTotal = $actualValidationTotal - $validationTotal;
        $errorPctTotal = abs($actualValidationTotal) > 0.0000001
          ? (abs($errorAbsTotal) / abs($actualValidationTotal)) * 100.0
          : null;

        $methods[$methodKey] = [
          'validation_monthly' => $validationMonthly,
          'validation_total' => $validationTotal,
          'validation_rmse' => $rmseData['rmse'],
          'validation_error_abs_total' => $errorAbsTotal,
          'validation_error_pct_total' => $errorPctTotal,
          'projection_monthly' => $projectionMonthly,
          'projection_total' => $this->annualTotal($projectionMonthly),
        ];

        $rmse = $rmseData['rmse'];
        if ($rmse !== null && ($bestRmse === null || $rmse < $bestRmse)) {
          $bestRmse = $rmse;
          $bestMethod = $methodKey;
        }

        $globalMethodStats[$methodKey]['sum_sq'] += (float)$rmseData['sum_sq'];
        $globalMethodStats[$methodKey]['points'] += (int)$rmseData['points'];
      }

      if ($bestMethod === '') {
        $bestMethod = self::FORECAST_METHOD_MEAN;
      }

      $rows[] = [
        'cuenta_mayor' => (string)($account['cuenta_mayor'] ?? ''),
        'cuenta_aux' => (string)($account['cuenta_aux'] ?? ''),
        'nombre' => (string)($account['nombre'] ?? ''),
        'actual_validation_monthly' => $actualValidationMonthly,
        'actual_validation_total' => $actualValidationTotal,
        'history_monthly_by_year' => $historyMonthlyByYear,
        'history_totals_by_year' => $historyTotalsByYear,
        'best_method' => $bestMethod,
        'best_rmse' => $bestRmse,
        'methods' => $methods,
      ];
    }

    $globalRecommendedMethod = $this->pickGlobalRecommendedMethod($globalMethodStats);
    $globalAppliedMethod = $decisionMethod === self::FORECAST_METHOD_BEST_GLOBAL
      ? $globalRecommendedMethod
      : $decisionMethod;
    $globalAppliedMethod = in_array($globalAppliedMethod, $methodKeys, true)
      ? $globalAppliedMethod
      : self::FORECAST_METHOD_MEAN;
    $growthPct = $this->clampGrowthPct($growthPct);
    $growthFactor = 1.0 + ($growthPct / 100.0);

    $summary = [
      'cuentas' => count($rows),
      'actual_validation_total' => 0.0,
      'projection_global_base_total' => 0.0,
      'projection_global_adjusted_total' => 0.0,
      'global_method_rmse' => $this->globalMethodRmse($globalMethodStats, $globalAppliedMethod),
    ];
    foreach ($methodKeys as $methodKey) {
      $summary['validation_total_' . $methodKey] = 0.0;
    }

    foreach ($rows as $index => $row) {
      $methods = (array)($row['methods'] ?? []);
      $globalBaseMonthly = (array)(($methods[$globalAppliedMethod]['projection_monthly'] ?? []) ?: $this->emptyMonthlyVector());
      $globalBaseTotal = $this->periodTotal($globalBaseMonthly, $cutoffMonth);
      $globalAdjustedMonthly = [];
      for ($month = 1; $month <= 12; $month++) {
        $globalAdjustedMonthly[$month] = (float)($globalBaseMonthly[$month] ?? 0.0) * $growthFactor;
      }
      $globalAdjustedTotal = $this->periodTotal($globalAdjustedMonthly, $cutoffMonth);

      $rows[$index]['global_projection_base_monthly'] = $globalBaseMonthly;
      $rows[$index]['global_projection_adjusted_monthly'] = $globalAdjustedMonthly;
      $rows[$index]['global_projection_base_total'] = $globalBaseTotal;
      $rows[$index]['global_projection_adjusted_total'] = $globalAdjustedTotal;

      $validationByApplied = (float)($methods[$globalAppliedMethod]['validation_total'] ?? 0.0);
      $actualValidationTotal = (float)($row['actual_validation_total'] ?? 0.0);
      $rows[$index]['distance_applied_vs_actual_validation_abs'] = $actualValidationTotal - $validationByApplied;
      $rows[$index]['distance_applied_vs_actual_validation_pct'] = abs($actualValidationTotal) > 0.0000001
        ? (abs($actualValidationTotal - $validationByApplied) / abs($actualValidationTotal)) * 100.0
        : null;

      $summary['actual_validation_total'] += $actualValidationTotal;
      $summary['projection_global_base_total'] += $globalBaseTotal;
      $summary['projection_global_adjusted_total'] += $globalAdjustedTotal;
      foreach ($methodKeys as $methodKey) {
        $summary['validation_total_' . $methodKey] += (float)($methods[$methodKey]['validation_total'] ?? 0.0);
      }
    }

    usort($rows, static function (array $a, array $b): int {
      return (float)($b['actual_validation_total'] ?? 0.0) <=> (float)($a['actual_validation_total'] ?? 0.0);
    });

    $selectedAccount = $detailAccount;
    if ($selectedAccount === '' && $rows !== []) {
      $selectedAccount = (string)($rows[0]['cuenta_aux'] ?? '');
    }
    $detailRow = null;
    foreach ($rows as $row) {
      if ((string)($row['cuenta_aux'] ?? '') === $selectedAccount) {
        $detailRow = $row;
        break;
      }
    }

    $detailMonthly = [];
    if (is_array($detailRow)) {
      $detailMethods = (array)($detailRow['methods'] ?? []);
      for ($month = 1; $month <= 12; $month++) {
        $monthRow = [
          'mes' => $month,
          'real_validacion' => (float)($detailRow['actual_validation_monthly'][$month] ?? 0.0),
          'proyeccion_global_base' => (float)($detailRow['global_projection_base_monthly'][$month] ?? 0.0),
          'proyeccion_global_ajustada' => (float)($detailRow['global_projection_adjusted_monthly'][$month] ?? 0.0),
        ];
        foreach ($methodKeys as $methodKey) {
          $monthRow['validacion_' . $methodKey] = (float)($detailMethods[$methodKey]['validation_monthly'][$month] ?? 0.0);
          $monthRow['proyeccion_' . $methodKey] = (float)($detailMethods[$methodKey]['projection_monthly'][$month] ?? 0.0);
        }
        $detailMonthly[] = $monthRow;
      }
    }

    return [
      'validation_year' => $validationYear,
      'projection_year' => $projectionYear,
      'selected_quarter' => $quarter,
      'cutoff_month' => $cutoffMonth,
      'historical_years' => $historicalYears,
      'method_keys' => $methodKeys,
      'method_labels' => $this->forecastMethodLabels(),
      'decision_method_options' => $this->decisionMethodOptions(),
      'decision_selected_method' => $decisionMethod,
      'global_recommended_method' => $globalRecommendedMethod,
      'global_applied_method' => $globalAppliedMethod,
      'growth_pct' => $growthPct,
      'rows' => $rows,
      'selected_account' => $selectedAccount,
      'detail_row' => $detailRow,
      'detail_monthly' => $detailMonthly,
      'summary' => $summary,
    ];
  }

  /**
   * @param array<string, array{sum_sq: float, points: int}> $globalMethodStats
   */
  private function pickGlobalRecommendedMethod(array $globalMethodStats): string
  {
    $bestMethod = self::FORECAST_METHOD_MEAN;
    $bestRmse = null;
    foreach ($this->forecastMethodKeys() as $methodKey) {
      $rmse = $this->globalMethodRmse($globalMethodStats, $methodKey);
      if ($rmse === null) {
        continue;
      }
      if ($bestRmse === null || $rmse < $bestRmse) {
        $bestRmse = $rmse;
        $bestMethod = $methodKey;
      }
    }
    return $bestMethod;
  }

  /**
   * @param array<string, array{sum_sq: float, points: int}> $globalMethodStats
   */
  private function globalMethodRmse(array $globalMethodStats, string $methodKey): ?float
  {
    $stats = (array)($globalMethodStats[$methodKey] ?? []);
    $points = (int)($stats['points'] ?? 0);
    if ($points <= 0) {
      return null;
    }
    $sumSq = (float)($stats['sum_sq'] ?? 0.0);
    return sqrt($sumSq / $points);
  }

  /**
   * @param array<int, float> $actual
   * @param array<int, float> $predicted
   * @return array{rmse: float|null, sum_sq: float, points: int}
   */
  private function computeRmse(array $actual, array $predicted, int $cutoffMonth = 12): array
  {
    $cutoffMonth = max(1, min(12, $cutoffMonth));
    $sumSq = 0.0;
    $points = 0;
    for ($month = 1; $month <= $cutoffMonth; $month++) {
      $error = (float)($actual[$month] ?? 0.0) - (float)($predicted[$month] ?? 0.0);
      $sumSq += $error * $error;
      $points++;
    }
    if ($points <= 0) {
      return ['rmse' => null, 'sum_sq' => 0.0, 'points' => 0];
    }
    return ['rmse' => sqrt($sumSq / $points), 'sum_sq' => $sumSq, 'points' => $points];
  }

  /**
   * @param array<int, array<string, mixed>> $rows
   * @return array<string, mixed>
   */
  private function groupIncomeMonthlyRows(array $rows): array
  {
    $accounts = [];
    $years = [];

    foreach ($rows as $row) {
      $year = (int)($row['anio'] ?? 0);
      $month = (int)($row['mes'] ?? 0);
      $account = trim((string)($row['cuenta_aux'] ?? ''));
      if ($year <= 0 || $month < 1 || $month > 12 || $account === '') {
        continue;
      }

      if (!isset($accounts[$account])) {
        $accounts[$account] = [
          'cuenta_mayor' => (string)($row['cuenta_mayor'] ?? ''),
          'cuenta_aux' => $account,
          'nombre' => trim((string)($row['nombre'] ?? '')),
          'series_by_year' => [],
        ];
      }
      if (!isset($accounts[$account]['series_by_year'][$year])) {
        $accounts[$account]['series_by_year'][$year] = $this->emptyMonthlyVector();
      }

      $accounts[$account]['series_by_year'][$year][$month] = (float)($row['resultado'] ?? 0.0);
      $years[$year] = true;
    }

    foreach ($accounts as $key => $account) {
      $seriesByYear = (array)($account['series_by_year'] ?? []);
      ksort($seriesByYear, SORT_NUMERIC);
      $accounts[$key]['series_by_year'] = $seriesByYear;
    }

    $yearList = array_map('intval', array_keys($years));
    sort($yearList, SORT_NUMERIC);

    return [
      'accounts' => array_values($accounts),
      'years' => $yearList,
    ];
  }

  /**
   * @param array<int, array<int, float>> $seriesByYear
   * @return array<int, array<int, float>>
   */
  private function extractTrainSeries(array $seriesByYear, int $targetYear): array
  {
    $out = [];
    foreach ($seriesByYear as $year => $monthly) {
      if ((int)$year < $targetYear) {
        $out[(int)$year] = $this->normalizeMonthlyVector((array)$monthly);
      }
    }
    ksort($out, SORT_NUMERIC);
    return $out;
  }

  /**
   * @param array<int, array<int, float>> $trainSeries
   * @return array<int, float>|null
   */
  private function predictMonthly(string $method, array $trainSeries, int $targetYear): ?array
  {
    if ($trainSeries === []) {
      return null;
    }

    if ($method === self::FORECAST_METHOD_NAIVE) {
      return $this->forecastNaiveSeasonal($trainSeries);
    }
    if ($method === self::FORECAST_METHOD_MEAN) {
      return $this->forecastMeanSeasonal($trainSeries);
    }
    if ($method === self::FORECAST_METHOD_TREND) {
      return $this->forecastTrendSeasonal($trainSeries, $targetYear);
    }
    if ($method === self::FORECAST_METHOD_GROWTH) {
      return $this->forecastGrowthSeasonal($trainSeries);
    }

    return null;
  }

  /**
   * @param array<int, array<int, float>> $trainSeries
   * @return array<int, float>|null
   */
  private function forecastNaiveSeasonal(array $trainSeries): ?array
  {
    if ($trainSeries === []) {
      return null;
    }
    $years = array_keys($trainSeries);
    sort($years, SORT_NUMERIC);
    $lastYear = (int)$years[count($years) - 1];
    return $this->normalizeMonthlyVector((array)($trainSeries[$lastYear] ?? []));
  }

  /**
   * @param array<int, array<int, float>> $trainSeries
   * @return array<int, float>|null
   */
  private function forecastMeanSeasonal(array $trainSeries): ?array
  {
    if ($trainSeries === []) {
      return null;
    }
    $countYears = count($trainSeries);
    if ($countYears <= 0) {
      return null;
    }

    $forecast = $this->emptyMonthlyVector();
    foreach ($trainSeries as $monthly) {
      $normalized = $this->normalizeMonthlyVector((array)$monthly);
      for ($month = 1; $month <= 12; $month++) {
        $forecast[$month] += (float)($normalized[$month] ?? 0.0);
      }
    }
    for ($month = 1; $month <= 12; $month++) {
      $forecast[$month] = $forecast[$month] / $countYears;
    }
    return $forecast;
  }

  /**
   * @param array<int, array<int, float>> $trainSeries
   * @return array<int, float>|null
   */
  private function forecastTrendSeasonal(array $trainSeries, int $targetYear): ?array
  {
    if (count($trainSeries) < 2) {
      return null;
    }
    $totalsByYear = [];
    foreach ($trainSeries as $year => $monthly) {
      $totalsByYear[(int)$year] = $this->annualTotal((array)$monthly);
    }
    if (count($totalsByYear) < 2) {
      return null;
    }

    $n = count($totalsByYear);
    $sumX = 0.0;
    $sumY = 0.0;
    $sumXY = 0.0;
    $sumX2 = 0.0;
    foreach ($totalsByYear as $year => $total) {
      $x = (float)$year;
      $y = (float)$total;
      $sumX += $x;
      $sumY += $y;
      $sumXY += $x * $y;
      $sumX2 += $x * $x;
    }
    $den = ($n * $sumX2) - ($sumX * $sumX);
    if (abs($den) < 0.0000001) {
      return null;
    }

    $b = (($n * $sumXY) - ($sumX * $sumY)) / $den;
    $a = ($sumY - ($b * $sumX)) / $n;
    $predTotal = $a + ($b * (float)$targetYear);
    if (!is_finite($predTotal)) {
      return null;
    }
    $predTotal = max(0.0, $predTotal);

    $weights = $this->buildSeasonalityWeights($trainSeries);
    $forecast = $this->emptyMonthlyVector();
    for ($month = 1; $month <= 12; $month++) {
      $forecast[$month] = $predTotal * (float)($weights[$month] ?? (1.0 / 12.0));
    }
    return $forecast;
  }

  /**
   * @param array<int, array<int, float>> $trainSeries
   * @return array<int, float>|null
   */
  private function forecastGrowthSeasonal(array $trainSeries): ?array
  {
    if (count($trainSeries) < 2) {
      return null;
    }

    $totalsByYear = [];
    foreach ($trainSeries as $year => $monthly) {
      $totalsByYear[(int)$year] = $this->annualTotal((array)$monthly);
    }
    ksort($totalsByYear, SORT_NUMERIC);
    if (count($totalsByYear) < 2) {
      return null;
    }

    $years = array_keys($totalsByYear);
    $growthRates = [];
    for ($i = 1; $i < count($years); $i++) {
      $prev = (float)($totalsByYear[(int)$years[$i - 1]] ?? 0.0);
      $curr = (float)($totalsByYear[(int)$years[$i]] ?? 0.0);
      if (abs($prev) < 0.0000001) {
        continue;
      }
      $growthRates[] = ($curr - $prev) / $prev;
    }

    $avgGrowth = $growthRates !== [] ? array_sum($growthRates) / count($growthRates) : 0.0;
    $avgGrowth = max(-0.90, min(3.00, $avgGrowth));
    $lastYear = (int)$years[count($years) - 1];
    $lastTotal = (float)($totalsByYear[$lastYear] ?? 0.0);
    $predTotal = max(0.0, $lastTotal * (1.0 + $avgGrowth));

    $weights = $this->buildSeasonalityWeights($trainSeries);
    $forecast = $this->emptyMonthlyVector();
    for ($month = 1; $month <= 12; $month++) {
      $forecast[$month] = $predTotal * (float)($weights[$month] ?? (1.0 / 12.0));
    }
    return $forecast;
  }

  /**
   * @param array<int, array<int, float>> $trainSeries
   * @return array<int, float>
   */
  private function buildSeasonalityWeights(array $trainSeries): array
  {
    $weights = $this->emptyMonthlyVector();
    $validYears = 0;

    foreach ($trainSeries as $monthly) {
      $normalized = $this->normalizeMonthlyVector((array)$monthly);
      $positiveTotal = 0.0;
      for ($month = 1; $month <= 12; $month++) {
        $positiveTotal += max(0.0, (float)($normalized[$month] ?? 0.0));
      }
      if ($positiveTotal <= 0.0) {
        continue;
      }
      for ($month = 1; $month <= 12; $month++) {
        $weights[$month] += max(0.0, (float)($normalized[$month] ?? 0.0)) / $positiveTotal;
      }
      $validYears++;
    }

    if ($validYears <= 0) {
      return $this->uniformSeasonality();
    }
    for ($month = 1; $month <= 12; $month++) {
      $weights[$month] = $weights[$month] / $validYears;
    }

    $sumWeights = array_sum($weights);
    if ($sumWeights <= 0.0) {
      return $this->uniformSeasonality();
    }
    for ($month = 1; $month <= 12; $month++) {
      $weights[$month] = $weights[$month] / $sumWeights;
    }
    return $weights;
  }

  /**
   * @return array<int, float>
   */
  private function uniformSeasonality(): array
  {
    $weights = $this->emptyMonthlyVector();
    for ($month = 1; $month <= 12; $month++) {
      $weights[$month] = 1.0 / 12.0;
    }
    return $weights;
  }

  /**
   * @param array<int, float> $monthly
   */
  private function annualTotal(array $monthly): float
  {
    $total = 0.0;
    for ($month = 1; $month <= 12; $month++) {
      $total += (float)($monthly[$month] ?? 0.0);
    }
    return $total;
  }

  /**
   * @param array<int, float> $monthly
   */
  private function periodTotal(array $monthly, int $cutoffMonth): float
  {
    $cutoffMonth = max(1, min(12, $cutoffMonth));
    $total = 0.0;
    for ($month = 1; $month <= $cutoffMonth; $month++) {
      $total += (float)($monthly[$month] ?? 0.0);
    }
    return $total;
  }

  /**
   * @param array<int, mixed> $monthly
   * @return array<int, float>
   */
  private function normalizeMonthlyVector(array $monthly): array
  {
    $out = $this->emptyMonthlyVector();
    for ($month = 1; $month <= 12; $month++) {
      $out[$month] = (float)($monthly[$month] ?? 0.0);
    }
    return $out;
  }

  /**
   * @return array<int, float>
   */
  private function emptyMonthlyVector(): array
  {
    $out = [];
    for ($month = 1; $month <= 12; $month++) {
      $out[$month] = 0.0;
    }
    return $out;
  }

  /**
   * @return array<int, string>
   */
  private function forecastMethodKeys(): array
  {
    return [
      self::FORECAST_METHOD_NAIVE,
      self::FORECAST_METHOD_MEAN,
      self::FORECAST_METHOD_TREND,
      self::FORECAST_METHOD_GROWTH,
    ];
  }

  /**
   * @return array<string, string>
   */
  private function forecastMethodLabels(): array
  {
    return [
      self::FORECAST_METHOD_NAIVE => 'Estacional ingenuo',
      self::FORECAST_METHOD_MEAN => 'Promedio estacional',
      self::FORECAST_METHOD_TREND => 'Tendencia lineal + estacionalidad',
      self::FORECAST_METHOD_GROWTH => 'Crecimiento promedio + estacionalidad',
    ];
  }

  /**
   * @return array<string, string>
   */
  private function decisionMethodOptions(): array
  {
    return [
      self::FORECAST_METHOD_BEST_GLOBAL => 'Metodo con menor error global (recomendado)',
      self::FORECAST_METHOD_NAIVE => 'Estacional ingenuo',
      self::FORECAST_METHOD_MEAN => 'Promedio estacional',
      self::FORECAST_METHOD_TREND => 'Tendencia lineal + estacionalidad',
      self::FORECAST_METHOD_GROWTH => 'Crecimiento promedio + estacionalidad',
    ];
  }

  private function normalizeDecisionMethod(string $method): string
  {
    $method = strtolower(trim($method));
    if ($method === self::FORECAST_METHOD_BEST_GLOBAL) {
      return $method;
    }
    return in_array($method, $this->forecastMethodKeys(), true)
      ? $method
      : self::FORECAST_METHOD_BEST_GLOBAL;
  }

  private function clampGrowthPct(float $value): float
  {
    if (!is_finite($value)) {
      return 0.0;
    }
    if ($value < -90.0) {
      return -90.0;
    }
    if ($value > 300.0) {
      return 300.0;
    }
    return $value;
  }

  /**
   * @param array<int, array<string, mixed>> $rows
   * @return array<int, array<string, float|int>>
   */
  private function buildIncomeYearSummary(array $rows, int $validationYear = 0): array
  {
    $summary = [];
    foreach ($rows as $row) {
      $year = (int)($row['anio'] ?? 0);
      if ($year <= 0) {
        continue;
      }
      // El historico anual debe respetar el anio de validacion seleccionado.
      // Evita mezclar anios futuros (ej: 2026) cuando se valida 2025.
      if ($validationYear > 0 && $year > $validationYear) {
        continue;
      }
      if (!isset($summary[$year])) {
        $summary[$year] = [
          'anio' => $year,
          'presupuesto' => 0.0,
          'resultado' => 0.0,
          'desviacion' => 0.0,
        ];
      }
      $summary[$year]['presupuesto'] += (float)($row['presupuesto'] ?? 0.0);
      $summary[$year]['resultado'] += (float)($row['resultado'] ?? 0.0);
      $summary[$year]['desviacion'] = $summary[$year]['resultado'] - $summary[$year]['presupuesto'];
    }
    krsort($summary, SORT_NUMERIC);
    return array_values($summary);
  }

  /**
   * @param array<int, array<string, mixed>> $rows
   * @return array<int, array<string, float|int>>
   */
  private function buildIncomeYearSummaryFromMonthly(array $rows, int $validationYear, int $cutoffMonth): array
  {
    $cutoffMonth = max(1, min(12, $cutoffMonth));
    $summary = [];
    foreach ($rows as $row) {
      $year = (int)($row['anio'] ?? 0);
      $month = (int)($row['mes'] ?? 0);
      if ($year <= 0 || $month < 1 || $month > $cutoffMonth) {
        continue;
      }
      if ($validationYear > 0 && $year > $validationYear) {
        continue;
      }
      if (!isset($summary[$year])) {
        $summary[$year] = [
          'anio' => $year,
          'presupuesto' => 0.0,
          'resultado' => 0.0,
          'desviacion' => 0.0,
        ];
      }
      $summary[$year]['presupuesto'] += (float)($row['presupuesto'] ?? 0.0);
      $summary[$year]['resultado'] += (float)($row['resultado'] ?? 0.0);
      $summary[$year]['desviacion'] = $summary[$year]['resultado'] - $summary[$year]['presupuesto'];
    }
    krsort($summary, SORT_NUMERIC);
    return array_values($summary);
  }
}
