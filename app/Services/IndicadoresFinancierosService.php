<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\IndicadoresFinancierosRepository;

final class IndicadoresFinancierosService
{
  public function __construct(private IndicadoresFinancierosRepository $repository)
  {
  }

  public function availableYears(int $areaId): array
  {
    return $this->repository->availableYears($areaId);
  }

  public function refreshPeriodAnalysis(array $report,int $month,string $profile): array
  {
    $rows=$report['rows'];
    foreach($rows as&$row){$p=$report['period_indicators'][$row['codigo']??'']??[];
      if((!empty($p['mixed'])&&$month<12)||!empty($p['validation_pending']))$row['anual']=null;}
    unset($row);
    $report['analysis']=$this->buildCompanyFinancialAnalysis($rows,[],$profile);
    $report['analysis']['observations'][]=['nombre'=>'Base temporal revisada','lectura'=>'Los retornos acumulados parciales no se califican contra metas anuales. Consulte los promedios, meses y cuentas en el detalle del indicador.'];
    return $report;
  }

  /**
   * @return array<string, array<string,mixed>>
   */
  public function thresholdMatrix(int $areaId, int $year, string $mode, string $incomeProfile = 'gerencial'): array
  {
    return $this->repository->thresholdMatrix($areaId, $year, $mode, $incomeProfile);
  }

  public function saveThresholdMatrixRow(
    int $areaId,
    int $year,
    string $mode,
    string $incomeProfile,
    string $indicatorCode,
    array $payload
  ): void {
    $this->repository->saveThresholdMatrixRow($areaId, $year, $mode, $incomeProfile, $indicatorCode, $payload);
  }

  public function applySkcThresholdPlaybook(
    int $areaId,
    int $year,
    string $mode,
    array $rows,
    string $incomeProfile = 'gerencial'
  ): int {
    $applied = 0;
    foreach ($rows as $row) {
      if (!is_array($row)) {
        continue;
      }
      $code = strtoupper(trim((string)($row['codigo'] ?? '')));
      if ($code === '') {
        continue;
      }
      $name = strtoupper(trim((string)($row['nombre'] ?? '')));
      $formula = strtoupper(trim((string)($row['formula'] ?? '')));
      $unit = strtolower(trim((string)($row['unidad'] ?? '')));
      $payload = null;

      // B. Razon corriente
      if ($code === 'RAZON_CORRIENTE' || str_contains($name, 'RAZON CORRIENTE')) {
        $payload = [
          'naturaleza' => 'rango_optimo',
          'fuente' => 'Balance',
          'frecuencia' => 'mensual',
          'accion_correctiva' => 'Si <1,2: reforzar caja y reprogramar pasivos; si >3,0: revisar calidad y uso del activo corriente.',
          'unidad' => $unit !== '' ? $unit : 'veces',
          'umbral_rojo' => 1.20,
          'umbral_amarillo' => 1.50,
          'umbral_verde' => 2.50,
          'umbral_exceso' => 3.00,
        ];
      }

      // A. Capital de trabajo en meses de gasto operativo
      if ($payload === null && (str_contains($name, 'CAPITAL DE TRABAJO') || $code === 'CAPITAL_TRABAJO_VALOR' || $code === 'CAPITAL_TRABAJO')) {
        $payload = [
          'naturaleza' => 'rango_optimo',
          'fuente' => 'Balance + Resultado',
          'frecuencia' => 'mensual',
          'accion_correctiva' => 'Si <2 meses: ajustar caja/cobranza y plazos; si >6: revisar eficiencia y capital ocioso.',
          'unidad' => 'meses',
          'umbral_rojo' => 2.00,
          'umbral_amarillo' => 3.00,
          'umbral_verde' => 6.00,
          'umbral_exceso' => 9.00,
        ];
      }

      // C. Flujo de caja operativo / ingresos
      if ($payload === null && ($code === 'FLUJO_CAJA_OPERATIVO_PCT' || (str_contains($formula, 'FLUJO_CAJA_OPERATIVO') && str_contains($formula, 'INGRESOS_OPERATIVOS')))) {
        $payload = [
          'naturaleza' => 'mayor_es_mejor',
          'fuente' => 'Resultado',
          'frecuencia' => 'mensual',
          'accion_correctiva' => 'Si <5%: plan de choque de gasto y recaudo; meta minima 10%, ideal >=15%.',
          'unidad' => '%',
          'umbral_rojo' => 5.00,
          'umbral_amarillo' => 10.00,
          'umbral_verde' => 15.00,
          'umbral_exceso' => 30.00,
        ];
      }

      // D. Gastos operativos / ingresos operativos
      if ($payload === null && ($code === 'GASTOS_OPERATIVOS_SOBRE_INGRESOS_PCT' || (str_contains($formula, 'C_GASTOS_OPERATIVOS') && str_contains($formula, 'C_INGRESOS_OPERATIVOS')))) {
        $payload = [
          'naturaleza' => 'menor_es_mejor',
          'fuente' => 'Resultado',
          'frecuencia' => 'mensual',
          'accion_correctiva' => 'Si >90%: recorte y productividad inmediata; objetivo estable <=85%.',
          'unidad' => '%',
          'umbral_rojo' => 90.00,
          'umbral_amarillo' => 85.00,
          'umbral_verde' => 75.00,
          'umbral_exceso' => 60.00,
        ];
      }

      // E. Flujo operativo / capital de trabajo
      if ($payload === null && ($code === 'FLUJO_OPERATIVO_SOBRE_CAPITAL_TRABAJO_PCT' || (str_contains($formula, 'FLUJO_CAJA_OPERATIVO') && (str_contains($formula, 'CAPITAL_TRABAJO') || str_contains($formula, 'C_CAPITAL_TRABAJO'))))) {
        $payload = [
          'naturaleza' => 'mayor_es_mejor',
          'fuente' => 'Balance + Resultado',
          'frecuencia' => 'mensual',
          'accion_correctiva' => 'Anualizar flujo si es parcial. Si <5%: capital atrapado; llevar a >=10%.',
          'unidad' => '%',
          'umbral_rojo' => 5.00,
          'umbral_amarillo' => 10.00,
          'umbral_verde' => 20.00,
          'umbral_exceso' => 35.00,
        ];
      }

      // Dias de cartera prioritario SKC
      if ($payload === null && $code === 'DIAS_CARTERA') {
        $payload = [
          'naturaleza' => 'menor_es_mejor',
          'fuente' => 'Cartera + Resultado',
          'frecuencia' => 'mensual',
          'accion_correctiva' => 'Recaudo diario y segmentacion por antiguedad. Objetivo <=30 dias.',
          'unidad' => 'dias',
          'umbral_rojo' => 60.00,
          'umbral_amarillo' => 45.00,
          'umbral_verde' => 30.00,
          'umbral_exceso' => 10.00,
        ];
      }

      if ($payload === null) {
        continue;
      }
      $this->repository->saveThresholdMatrixRow($areaId, $year, $mode, $incomeProfile, $code, $payload);
      $applied++;
    }
    return $applied;
  }

  public function buildIndicatorsReport(
    int $areaId,
    int $year,
    string $mode,
    string $selectedCode,
    string $incomeProfile = 'niif',
    ?int $collectionAreaId = null
  ): array
  {
    $normalizedIncomeProfile = strtolower(trim($incomeProfile)) === 'gerencial' ? 'gerencial' : 'niif';
    $normalizedTargetsProfile = 'gerencial';
    $dataset = $this->repository->buildIndicatorsDataset($areaId, $year, $mode, null, $normalizedIncomeProfile);
    $targetsByCode = $this->repository->indicatorTargets($areaId, $year, $mode, $normalizedTargetsProfile);
    $recommendedTargetsNiif = $this->recommendedTargets('niif');
    $recommendedTargetsGerencial = $this->recommendedTargets('gerencial');
    $recommendedTargetsByCode = $recommendedTargetsGerencial;
    $indicators = (array)($dataset['indicators'] ?? []);
    $yearData = (array)(($dataset['years'] ?? [])[$year] ?? []);
    $annual = (array)($yearData['indicator_annual'] ?? []);
    $monthly = (array)($yearData['indicator_monthly'] ?? []);
    $errors = (array)($yearData['indicator_errors'] ?? []);
    $componentAnnual = (array)($yearData['component_annual'] ?? []);
    $componentMonthly = (array)($yearData['component_monthly'] ?? []);
    $componentMonthlyNorm = [];
    foreach ($componentMonthly as $cmpCode => $cmpSeries) {
      $safeCmpCode = strtoupper(trim((string)$cmpCode));
      if ($safeCmpCode === '' || !is_array($cmpSeries)) {
        continue;
      }
      $componentMonthlyNorm[$safeCmpCode] = (array)$cmpSeries;
    }
    $annualOf = function (string $code) use ($annual, $componentAnnual): ?float {
      $safeCode = strtoupper(trim($code));
      if ($safeCode === '') {
        return null;
      }
      if (array_key_exists($safeCode, $annual) && $annual[$safeCode] !== null && is_numeric((string)$annual[$safeCode])) {
        return (float)$annual[$safeCode];
      }
      if (array_key_exists($safeCode, $componentAnnual) && $componentAnnual[$safeCode] !== null && is_numeric((string)$componentAnnual[$safeCode])) {
        return (float)$componentAnnual[$safeCode];
      }

      $aliasCode = str_starts_with($safeCode, 'C_') ? substr($safeCode, 2) : ('C_' . $safeCode);
      if ($aliasCode !== '') {
        if (array_key_exists($aliasCode, $annual) && $annual[$aliasCode] !== null && is_numeric((string)$annual[$aliasCode])) {
          return (float)$annual[$aliasCode];
        }
        if (array_key_exists($aliasCode, $componentAnnual) && $componentAnnual[$aliasCode] !== null && is_numeric((string)$componentAnnual[$aliasCode])) {
          return (float)$componentAnnual[$aliasCode];
        }
      }

      // Fallback tecnico para NOPAT cuando no viene anual directo.
      if ($safeCode === 'NOPAT' || $safeCode === 'C_NOPAT') {
        $ebit = null;
        $ebitCandidates = ['EBIT', 'C_EBIT', 'UTILIDAD_OPERACIONAL', 'C_UTILIDAD_OPERACIONAL'];
        foreach ($ebitCandidates as $candidate) {
          if (array_key_exists($candidate, $annual) && $annual[$candidate] !== null && is_numeric((string)$annual[$candidate])) {
            $ebit = (float)$annual[$candidate];
            break;
          }
          if (array_key_exists($candidate, $componentAnnual) && $componentAnnual[$candidate] !== null && is_numeric((string)$componentAnnual[$candidate])) {
            $ebit = (float)$componentAnnual[$candidate];
            break;
          }
        }
        if ($ebit === null) {
          return null;
        }

        $taxRate = 0.35;
        if (array_key_exists('C_TASA_IMPUESTO_EFECTIVA', $componentAnnual) && $componentAnnual['C_TASA_IMPUESTO_EFECTIVA'] !== null && is_numeric((string)$componentAnnual['C_TASA_IMPUESTO_EFECTIVA'])) {
          $taxRate = (float)$componentAnnual['C_TASA_IMPUESTO_EFECTIVA'];
        } elseif (array_key_exists('TASA_IMPUESTO_EFECTIVA', $componentAnnual) && $componentAnnual['TASA_IMPUESTO_EFECTIVA'] !== null && is_numeric((string)$componentAnnual['TASA_IMPUESTO_EFECTIVA'])) {
          $taxRate = (float)$componentAnnual['TASA_IMPUESTO_EFECTIVA'];
        } elseif (array_key_exists('C_TASA_IMPUESTO_EFECTIVA', $annual) && $annual['C_TASA_IMPUESTO_EFECTIVA'] !== null && is_numeric((string)$annual['C_TASA_IMPUESTO_EFECTIVA'])) {
          $taxRate = (float)$annual['C_TASA_IMPUESTO_EFECTIVA'];
        }
        return $ebit * (1.0 - $taxRate);
      }

      // Fallback tecnico para ROCE cuando no viene anual directo del motor.
      if ($safeCode === 'ROCE') {
        $ebit = null;
        $ebitCandidates = ['C_EBIT', 'EBIT', 'C_UTILIDAD_OPERACIONAL', 'UTILIDAD_OPERACIONAL', 'UTIL_OP'];
        foreach ($ebitCandidates as $candidate) {
          if (array_key_exists($candidate, $annual) && $annual[$candidate] !== null && is_numeric((string)$annual[$candidate])) {
            $ebit = (float)$annual[$candidate];
            break;
          }
          if (array_key_exists($candidate, $componentAnnual) && $componentAnnual[$candidate] !== null && is_numeric((string)$componentAnnual[$candidate])) {
            $ebit = (float)$componentAnnual[$candidate];
            break;
          }
        }
        if ($ebit === null) {
          return null;
        }

        $activos = null;
        foreach (['C_ACTIVOS_TOTALES', 'ACTIVOS_TOTALES'] as $candidate) {
          if (array_key_exists($candidate, $annual) && $annual[$candidate] !== null && is_numeric((string)$annual[$candidate])) {
            $activos = (float)$annual[$candidate];
            break;
          }
          if (array_key_exists($candidate, $componentAnnual) && $componentAnnual[$candidate] !== null && is_numeric((string)$componentAnnual[$candidate])) {
            $activos = (float)$componentAnnual[$candidate];
            break;
          }
        }

        $pasivoCorriente = null;
        foreach (['C_PASIVO_CORRIENTE', 'PASIVO_CORRIENTE'] as $candidate) {
          if (array_key_exists($candidate, $annual) && $annual[$candidate] !== null && is_numeric((string)$annual[$candidate])) {
            $pasivoCorriente = (float)$annual[$candidate];
            break;
          }
          if (array_key_exists($candidate, $componentAnnual) && $componentAnnual[$candidate] !== null && is_numeric((string)$componentAnnual[$candidate])) {
            $pasivoCorriente = (float)$componentAnnual[$candidate];
            break;
          }
        }

        if ($activos === null || $pasivoCorriente === null) {
          return null;
        }
        $capitalEmpleado = $activos - $pasivoCorriente;
        if (abs($capitalEmpleado) <= 0.000001) {
          return null;
        }
        return ($ebit / $capitalEmpleado) * 100.0;
      }

      return null;
    };

    $rows = [];
    foreach ($indicators as $code => $meta) {
      // Evita duplicidad: MARGEN_UTILIDAD_NETA replica exactamente MARGEN_NETO.
      if (strtoupper(trim((string)$code)) === 'MARGEN_UTILIDAD_NETA') {
        continue;
      }
      if ((int)($meta['activo'] ?? 1) !== 1) {
        continue;
      }
      $rows[] = [
        'codigo' => (string)$code,
        'nombre' => trim((string)($meta['nombre'] ?? $code)),
        'categoria' => trim((string)($meta['categoria'] ?? 'General')),
        'formula' => $this->resolveIndicatorFormula((string)$code, (string)($meta['formula_text'] ?? '')),
        'unidad' => strtolower(trim((string)($meta['unidad_medida'] ?? ''))),
        'anual' => $annualOf((string)$code),
        'error' => trim((string)(($errors[$code]['annual'] ?? '') ?: '')),
        'meta' => isset($targetsByCode[$code]['meta']) ? (float)$targetsByCode[$code]['meta'] : null,
        'umbral_pct' => array_key_exists('umbral_pct', (array)($targetsByCode[$code] ?? [])) && $targetsByCode[$code]['umbral_pct'] !== null
          ? (float)$targetsByCode[$code]['umbral_pct']
          : null,
        'meta_observacion' => isset($targetsByCode[$code]['observacion']) ? (string)$targetsByCode[$code]['observacion'] : '',
        'meta_source' => isset($targetsByCode[$code]['source']) ? (string)$targetsByCode[$code]['source'] : '',
        'meta_modified_by' => isset($targetsByCode[$code]['modified_by']) ? (string)$targetsByCode[$code]['modified_by'] : '',
        'meta_updated_at' => isset($targetsByCode[$code]['updated_at']) ? (string)$targetsByCode[$code]['updated_at'] : '',
        'meta_result_snapshot' => array_key_exists('result_snapshot', (array)($targetsByCode[$code] ?? [])) && $targetsByCode[$code]['result_snapshot'] !== null
          ? (float)$targetsByCode[$code]['result_snapshot']
          : null,
        'meta_result_trend' => isset($targetsByCode[$code]['result_trend']) ? (string)$targetsByCode[$code]['result_trend'] : 'sin_base',
        'meta_trend_updated_at' => isset($targetsByCode[$code]['trend_updated_at']) ? (string)$targetsByCode[$code]['trend_updated_at'] : '',
        'plan_responsable' => isset($targetsByCode[$code]['plan_owner']) ? (string)$targetsByCode[$code]['plan_owner'] : '',
        'plan_fecha_compromiso' => isset($targetsByCode[$code]['plan_due_date']) ? (string)$targetsByCode[$code]['plan_due_date'] : '',
        'plan_avance_pct' => array_key_exists('plan_progress_pct', (array)($targetsByCode[$code] ?? [])) && $targetsByCode[$code]['plan_progress_pct'] !== null
          ? (float)$targetsByCode[$code]['plan_progress_pct']
          : 0.0,
        'plan_updated_at' => isset($targetsByCode[$code]['plan_updated_at']) ? (string)$targetsByCode[$code]['plan_updated_at'] : '',
        'meta_recomendada' => isset($recommendedTargetsByCode[$code]['meta']) ? (float)$recommendedTargetsByCode[$code]['meta'] : null,
        'meta_recomendada_observacion' => isset($recommendedTargetsByCode[$code]['observacion']) ? (string)$recommendedTargetsByCode[$code]['observacion'] : '',
        'meta_recomendada_justificacion' => isset($recommendedTargetsByCode[$code]['justificacion']) ? (string)$recommendedTargetsByCode[$code]['justificacion'] : '',
        'meta_recomendada_alternativas' => isset($recommendedTargetsByCode[$code]['alternativas']) ? (string)$recommendedTargetsByCode[$code]['alternativas'] : '',
        'meta_recomendada_alternativas_justificacion' => isset($recommendedTargetsByCode[$code]['alternativas_justificacion']) ? (string)$recommendedTargetsByCode[$code]['alternativas_justificacion'] : '',
        'meta_recomendada_prioridad' => isset($recommendedTargetsByCode[$code]['prioridad']) ? (string)$recommendedTargetsByCode[$code]['prioridad'] : '',
        'meta_recomendada_horizonte_dias' => isset($recommendedTargetsByCode[$code]['horizonte_dias']) ? (int)$recommendedTargetsByCode[$code]['horizonte_dias'] : null,
      ];
    }

    foreach ($rows as &$row) {
      $annualValue = $row['anual'] !== null ? (float)$row['anual'] : null;
      $targetValue = $row['meta'] !== null ? (float)$row['meta'] : null;
      $row['brecha_meta'] = ($annualValue !== null && $targetValue !== null) ? ($annualValue - $targetValue) : null;
      $row['cumplimiento_meta_pct'] = null;
      if ($annualValue !== null && $targetValue !== null && abs($targetValue) > 0.000001) {
        $row['cumplimiento_meta_pct'] = ($annualValue / $targetValue) * 100.0;
      }
    }
    unset($row);

    $monthlySeriesHasNonZero = static function (array $series): bool {
      for ($m = 1; $m <= 12; $m++) {
        $key = (string)$m;
        $value = array_key_exists($m, $series) ? $series[$m] : ($series[$key] ?? null);
        if ($value !== null && is_numeric((string)$value) && abs((float)$value) > 0.000001) {
          return true;
        }
      }
      return false;
    };
    $componentSeries = static function (array $componentMonthlyMap, array $codes): array {
      foreach ($codes as $codeRaw) {
        $code = strtoupper(trim((string)$codeRaw));
        if ($code === '') {
          continue;
        }
        if (isset($componentMonthlyMap[$code]) && is_array($componentMonthlyMap[$code])) {
          $series = [];
          for ($m = 1; $m <= 12; $m++) {
            $raw = $componentMonthlyMap[$code][$m] ?? $componentMonthlyMap[$code][(string)$m] ?? null;
            $series[$m] = ($raw !== null && is_numeric((string)$raw)) ? (float)$raw : null;
          }
          return $series;
        }
      }
      return [];
    };
    $buildRatioSeries = static function (array $numSeries, array $denSeries, bool $asPct = true): array {
      $out = [];
      for ($m = 1; $m <= 12; $m++) {
        $num = $numSeries[$m] ?? null;
        $den = $denSeries[$m] ?? null;
        if ($num === null || $den === null || abs((float)$den) <= 0.000001) {
          $out[$m] = null;
          continue;
        }
        $ratio = ((float)$num / (float)$den);
        $out[$m] = $asPct ? ($ratio * 100.0) : $ratio;
      }
      return $out;
    };

    // Fallback mensual para indicadores de rentabilidad/retorno cuando el motor no entrega serie.
    $roeCurrent = isset($monthly['ROE']) && is_array($monthly['ROE']) ? (array)$monthly['ROE'] : [];
    $retPatCurrent = isset($monthly['RETORNO_PATRIMONIO']) && is_array($monthly['RETORNO_PATRIMONIO']) ? (array)$monthly['RETORNO_PATRIMONIO'] : [];
    if (!$monthlySeriesHasNonZero($roeCurrent) && !$monthlySeriesHasNonZero($retPatCurrent)) {
      $utilNetaSeries = $componentSeries($componentMonthlyNorm, ['C_UTILIDAD_NETA', 'UTILIDAD_NETA', 'GANANCIA_NETA', 'C_GANANCIA_NETA']);
      $patrimonioSeries = $componentSeries($componentMonthlyNorm, ['C_PATRIMONIO_TOTAL', 'PATRIMONIO_TOTAL']);
      $roeSeries = $buildRatioSeries($utilNetaSeries, $patrimonioSeries, true);
      if ($monthlySeriesHasNonZero($roeSeries)) {
        $monthly['ROE'] = $roeSeries;
        $monthly['RETORNO_PATRIMONIO'] = $roeSeries;
      }
    }
    $roaCurrent = isset($monthly['ROA']) && is_array($monthly['ROA']) ? (array)$monthly['ROA'] : [];
    if (!$monthlySeriesHasNonZero($roaCurrent)) {
      $utilNetaSeries = $componentSeries($componentMonthlyNorm, ['C_UTILIDAD_NETA', 'UTILIDAD_NETA', 'GANANCIA_NETA', 'C_GANANCIA_NETA']);
      $activosSeries = $componentSeries($componentMonthlyNorm, ['C_ACTIVOS_TOTALES', 'ACTIVOS_TOTALES']);
      $roaSeries = $buildRatioSeries($utilNetaSeries, $activosSeries, true);
      if ($monthlySeriesHasNonZero($roaSeries)) {
        $monthly['ROA'] = $roaSeries;
      }
    }
    $roiCurrent = isset($monthly['ROI']) && is_array($monthly['ROI']) ? (array)$monthly['ROI'] : [];
    $roiInvCurrent = isset($monthly['ROI_INV']) && is_array($monthly['ROI_INV']) ? (array)$monthly['ROI_INV'] : [];
    if (!$monthlySeriesHasNonZero($roiCurrent) && !$monthlySeriesHasNonZero($roiInvCurrent)) {
      $gananciaSeries = $componentSeries($componentMonthlyNorm, ['C_GANANCIA_NETA', 'C_UTILIDAD_NETA', 'GANANCIA_NETA', 'UTILIDAD_NETA']);
      $inversionSeries = $componentSeries($componentMonthlyNorm, ['C_INVERSION_TOTAL', 'INVERSION_TOTAL', 'C_CAPITAL_INVERTIDO', 'CAPITAL_INVERTIDO']);
      $roiSeries = $buildRatioSeries($gananciaSeries, $inversionSeries, true);
      if ($monthlySeriesHasNonZero($roiSeries)) {
        $monthly['ROI'] = $roiSeries;
        $monthly['ROI_INV'] = $roiSeries;
      }
    }
    $roceCurrent = isset($monthly['ROCE']) && is_array($monthly['ROCE']) ? (array)$monthly['ROCE'] : [];
    if (!$monthlySeriesHasNonZero($roceCurrent)) {
      $ebitSeries = $componentSeries($componentMonthlyNorm, ['C_EBIT', 'EBIT', 'C_UTILIDAD_OPERACIONAL', 'UTILIDAD_OPERACIONAL']);
      $activosSeries = $componentSeries($componentMonthlyNorm, ['C_ACTIVOS_TOTALES', 'ACTIVOS_TOTALES']);
      $pasivoCorrSeries = $componentSeries($componentMonthlyNorm, ['C_PASIVO_CORRIENTE', 'PASIVO_CORRIENTE']);
      $capitalEmplSeries = [];
      for ($m = 1; $m <= 12; $m++) {
        $a = $activosSeries[$m] ?? null;
        $p = $pasivoCorrSeries[$m] ?? null;
        $capitalEmplSeries[$m] = ($a !== null && $p !== null) ? ((float)$a - (float)$p) : null;
      }
      $roceSeries = $buildRatioSeries($ebitSeries, $capitalEmplSeries, true);
      if ($monthlySeriesHasNonZero($roceSeries)) {
        $monthly['ROCE'] = $roceSeries;
      }
    }
    $capTrabajoCurrent = isset($monthly['CAPITAL_TRABAJO_VALOR']) && is_array($monthly['CAPITAL_TRABAJO_VALOR']) ? (array)$monthly['CAPITAL_TRABAJO_VALOR'] : [];
    if (!$monthlySeriesHasNonZero($capTrabajoCurrent)) {
      $actCorrSeries = $componentSeries($componentMonthlyNorm, ['C_ACTIVO_CORRIENTE', 'ACTIVO_CORRIENTE']);
      $pasCorrSeries = $componentSeries($componentMonthlyNorm, ['C_PASIVO_CORRIENTE', 'PASIVO_CORRIENTE']);
      $capTrabajoSeries = [];
      for ($m = 1; $m <= 12; $m++) {
        $a = $actCorrSeries[$m] ?? null;
        $p = $pasCorrSeries[$m] ?? null;
        $capTrabajoSeries[$m] = ($a !== null && $p !== null) ? ((float)$a - (float)$p) : null;
      }
      if ($monthlySeriesHasNonZero($capTrabajoSeries)) {
        $monthly['CAPITAL_TRABAJO_VALOR'] = $capTrabajoSeries;
        $monthly['CAPITAL_TRABAJO'] = $capTrabajoSeries;
      }
    }
    $razonCurrent = isset($monthly['RAZON_CORRIENTE']) && is_array($monthly['RAZON_CORRIENTE']) ? (array)$monthly['RAZON_CORRIENTE'] : [];
    if (!$monthlySeriesHasNonZero($razonCurrent)) {
      $actCorrSeries = $componentSeries($componentMonthlyNorm, ['C_ACTIVO_CORRIENTE', 'ACTIVO_CORRIENTE']);
      $pasCorrSeries = $componentSeries($componentMonthlyNorm, ['C_PASIVO_CORRIENTE', 'PASIVO_CORRIENTE']);
      $razonSeries = $buildRatioSeries($actCorrSeries, $pasCorrSeries, false);
      if ($monthlySeriesHasNonZero($razonSeries)) {
        $monthly['RAZON_CORRIENTE'] = $razonSeries;
      }
    }
    $nopatCurrent = isset($monthly['NOPAT']) && is_array($monthly['NOPAT']) ? (array)$monthly['NOPAT'] : [];
    $cnopatCurrent = isset($monthly['C_NOPAT']) && is_array($monthly['C_NOPAT']) ? (array)$monthly['C_NOPAT'] : [];
    if (!$monthlySeriesHasNonZero($nopatCurrent) && !$monthlySeriesHasNonZero($cnopatCurrent)) {
      $ebitSeries = $componentSeries($componentMonthlyNorm, ['C_EBIT', 'EBIT', 'C_UTILIDAD_OPERACIONAL', 'UTILIDAD_OPERACIONAL']);
      $taxSeries = $componentSeries($componentMonthlyNorm, ['C_TASA_IMPUESTO_EFECTIVA', 'TASA_IMPUESTO_EFECTIVA']);
      $nopatSeries = [];
      for ($m = 1; $m <= 12; $m++) {
        $ebit = $ebitSeries[$m] ?? null;
        $tax = $taxSeries[$m] ?? 0.35;
        if ($ebit === null) {
          $nopatSeries[$m] = null;
          continue;
        }
        $nopatSeries[$m] = (float)$ebit * (1.0 - (float)$tax);
      }
      if ($monthlySeriesHasNonZero($nopatSeries)) {
        $monthly['NOPAT'] = $nopatSeries;
        $monthly['C_NOPAT'] = $nopatSeries;
      }
    }
    $roicCurrent = isset($monthly['ROIC']) && is_array($monthly['ROIC']) ? (array)$monthly['ROIC'] : [];
    $retCapInvCurrent = isset($monthly['RETORNO_CAPITAL_INVERTIDO']) && is_array($monthly['RETORNO_CAPITAL_INVERTIDO']) ? (array)$monthly['RETORNO_CAPITAL_INVERTIDO'] : [];
    if (!$monthlySeriesHasNonZero($roicCurrent) && !$monthlySeriesHasNonZero($retCapInvCurrent)) {
      $nopatSeries = isset($monthly['NOPAT']) && is_array($monthly['NOPAT']) ? (array)$monthly['NOPAT'] : [];
      if (!$monthlySeriesHasNonZero($nopatSeries)) {
        $nopatSeries = $componentSeries($componentMonthlyNorm, ['C_NOPAT', 'NOPAT']);
      }
      $inversionSeries = $componentSeries($componentMonthlyNorm, ['C_INVERSION_TOTAL', 'INVERSION_TOTAL', 'C_CAPITAL_INVERTIDO', 'CAPITAL_INVERTIDO']);
      $roicSeries = $buildRatioSeries($nopatSeries, $inversionSeries, true);
      if ($monthlySeriesHasNonZero($roicSeries)) {
        $monthly['ROIC'] = $roicSeries;
        $monthly['RETORNO_CAPITAL_INVERTIDO'] = $roicSeries;
      }
    }
    $apalCurrent = isset($monthly['APALANCAMIENTO']) && is_array($monthly['APALANCAMIENTO']) ? (array)$monthly['APALANCAMIENTO'] : [];
    if (!$monthlySeriesHasNonZero($apalCurrent)) {
      $pasTotal = $componentSeries($componentMonthlyNorm, ['C_PASIVOS_TOTALES', 'PASIVOS_TOTALES', 'C_PASIVO_TOTAL', 'PASIVO_TOTAL']);
      $patTotal = $componentSeries($componentMonthlyNorm, ['C_PATRIMONIO_TOTAL', 'PATRIMONIO_TOTAL']);
      $apalSeries = $buildRatioSeries($pasTotal, $patTotal, false);
      if ($monthlySeriesHasNonZero($apalSeries)) {
        $monthly['APALANCAMIENTO'] = $apalSeries;
      }
    }
    $indEndCurrent = isset($monthly['INDICE_ENDEUDAMIENTO']) && is_array($monthly['INDICE_ENDEUDAMIENTO']) ? (array)$monthly['INDICE_ENDEUDAMIENTO'] : [];
    if (!$monthlySeriesHasNonZero($indEndCurrent)) {
      $pasTotal = $componentSeries($componentMonthlyNorm, ['C_PASIVOS_TOTALES', 'PASIVOS_TOTALES', 'C_PASIVO_TOTAL', 'PASIVO_TOTAL']);
      $actTotal = $componentSeries($componentMonthlyNorm, ['C_ACTIVOS_TOTALES', 'ACTIVOS_TOTALES']);
      $indSeries = $buildRatioSeries($pasTotal, $actTotal, true);
      if ($monthlySeriesHasNonZero($indSeries)) {
        $monthly['INDICE_ENDEUDAMIENTO'] = $indSeries;
      }
    }
    $rotActCurrent = isset($monthly['ROTACION_ACTIVOS']) && is_array($monthly['ROTACION_ACTIVOS']) ? (array)$monthly['ROTACION_ACTIVOS'] : [];
    if (!$monthlySeriesHasNonZero($rotActCurrent)) {
      $ingSeries = $componentSeries($componentMonthlyNorm, ['C_INGRESOS_OPERATIVOS', 'INGRESOS_OPERATIVOS']);
      $actTotal = $componentSeries($componentMonthlyNorm, ['C_ACTIVOS_TOTALES', 'ACTIVOS_TOTALES']);
      $rotSeries = $buildRatioSeries($ingSeries, $actTotal, false);
      if ($monthlySeriesHasNonZero($rotSeries)) {
        $monthly['ROTACION_ACTIVOS'] = $rotSeries;
      }
    }
    $diasProvCurrent = isset($monthly['DIAS_PROVEEDORES']) && is_array($monthly['DIAS_PROVEEDORES']) ? (array)$monthly['DIAS_PROVEEDORES'] : [];
    if (!$monthlySeriesHasNonZero($diasProvCurrent)) {
      $provSeries = $componentSeries($componentMonthlyNorm, ['C_PROVEEDORES', 'PROVEEDORES', 'CUENTAS_POR_PAGAR_PROVEEDORES']);
      $comprasSeries = $componentSeries($componentMonthlyNorm, ['C_COMPRAS', 'COMPRAS', 'C_GASTOS_OPERATIVOS', 'GASTOS_OPERATIVOS']);
      $diasSeries = [];
      for ($m = 1; $m <= 12; $m++) {
        $prov = $provSeries[$m] ?? null;
        $comp = $comprasSeries[$m] ?? null;
        if ($prov === null || $comp === null || abs((float)$comp) <= 0.000001) {
          $diasSeries[$m] = null;
          continue;
        }
        $diasSeries[$m] = ((float)$prov / (float)$comp) * 360.0;
      }
      if ($monthlySeriesHasNonZero($diasSeries)) {
        $monthly['DIAS_PROVEEDORES'] = $diasSeries;
      }
    }

    // Respaldo por prefijos contables mensuales directos (evita dependencia de alias de componente).
    $prefixSeries = function (array $prefixes, string $modeForPrefix = 'resultado') use ($areaId, $year): array {
      $stats = $this->repository->monthlyPrefixesStats($areaId, $year, $prefixes, $modeForPrefix);
      $seriesRaw = isset($stats['series']) && is_array($stats['series']) ? (array)$stats['series'] : [];
      $series = [];
      for ($m = 1; $m <= 12; $m++) {
        $raw = $seriesRaw[$m] ?? $seriesRaw[(string)$m] ?? null;
        $series[$m] = ($raw !== null && is_numeric((string)$raw)) ? (float)$raw : null;
      }
      return $series;
    };
    $subSeries = static function (array $a, array $b): array {
      $out = [];
      for ($m = 1; $m <= 12; $m++) {
        $av = $a[$m] ?? null;
        $bv = $b[$m] ?? null;
        $out[$m] = ($av !== null && $bv !== null) ? ((float)$av - (float)$bv) : null;
      }
      return $out;
    };

    $actCorrPrefix = $prefixSeries(['11', '12', '13', '14']);
    $pasCorrPrefix = $prefixSeries(['21', '22', '23', '24', '25', '28']);
    $actTotalPrefix = $prefixSeries(['1']);
    $pasTotalPrefix = $prefixSeries(['2']);
    $patTotalPrefix = $prefixSeries(['3']);
    $ingOpPrefix = $prefixSeries(['41']);
    $gastosOpPrefix = $prefixSeries(['51']);

    $capTrabajoCurrent = isset($monthly['CAPITAL_TRABAJO_VALOR']) && is_array($monthly['CAPITAL_TRABAJO_VALOR']) ? (array)$monthly['CAPITAL_TRABAJO_VALOR'] : [];
    if (!$monthlySeriesHasNonZero($capTrabajoCurrent)) {
      $capTrabajoPrefix = $subSeries($actCorrPrefix, $pasCorrPrefix);
      if ($monthlySeriesHasNonZero($capTrabajoPrefix)) {
        $monthly['CAPITAL_TRABAJO_VALOR'] = $capTrabajoPrefix;
        $monthly['CAPITAL_TRABAJO'] = $capTrabajoPrefix;
      }
    }

    $razonCurrent = isset($monthly['RAZON_CORRIENTE']) && is_array($monthly['RAZON_CORRIENTE']) ? (array)$monthly['RAZON_CORRIENTE'] : [];
    if (!$monthlySeriesHasNonZero($razonCurrent)) {
      $razonPrefix = $buildRatioSeries($actCorrPrefix, $pasCorrPrefix, false);
      if ($monthlySeriesHasNonZero($razonPrefix)) {
        $monthly['RAZON_CORRIENTE'] = $razonPrefix;
      }
    }

    $indEndCurrent = isset($monthly['INDICE_ENDEUDAMIENTO']) && is_array($monthly['INDICE_ENDEUDAMIENTO']) ? (array)$monthly['INDICE_ENDEUDAMIENTO'] : [];
    if (!$monthlySeriesHasNonZero($indEndCurrent)) {
      $indPrefix = $buildRatioSeries($pasTotalPrefix, $actTotalPrefix, true);
      if ($monthlySeriesHasNonZero($indPrefix)) {
        $monthly['INDICE_ENDEUDAMIENTO'] = $indPrefix;
        $monthly['ENDEUDAMIENTO_TOTAL'] = $indPrefix;
      }
    }

    $apalCurrent = isset($monthly['APALANCAMIENTO']) && is_array($monthly['APALANCAMIENTO']) ? (array)$monthly['APALANCAMIENTO'] : [];
    if (!$monthlySeriesHasNonZero($apalCurrent)) {
      $apalPrefix = $buildRatioSeries($pasTotalPrefix, $patTotalPrefix, false);
      if ($monthlySeriesHasNonZero($apalPrefix)) {
        $monthly['APALANCAMIENTO'] = $apalPrefix;
      }
    }

    $rotActCurrent = isset($monthly['ROTACION_ACTIVOS']) && is_array($monthly['ROTACION_ACTIVOS']) ? (array)$monthly['ROTACION_ACTIVOS'] : [];
    if (!$monthlySeriesHasNonZero($rotActCurrent)) {
      $rotPrefix = $buildRatioSeries($ingOpPrefix, $actTotalPrefix, false);
      if ($monthlySeriesHasNonZero($rotPrefix)) {
        $monthly['ROTACION_ACTIVOS'] = $rotPrefix;
      }
    }

    $diasProvCurrent = isset($monthly['DIAS_PROVEEDORES']) && is_array($monthly['DIAS_PROVEEDORES']) ? (array)$monthly['DIAS_PROVEEDORES'] : [];
    if (!$monthlySeriesHasNonZero($diasProvCurrent)) {
      $provPrefix = $prefixSeries(['22']);
      $diasProvPrefix = [];
      for ($m = 1; $m <= 12; $m++) {
        $prov = $provPrefix[$m] ?? null;
        $gOp = $gastosOpPrefix[$m] ?? null;
        if ($prov === null || $gOp === null || abs((float)$gOp) <= 0.000001) {
          $diasProvPrefix[$m] = null;
          continue;
        }
        $diasProvPrefix[$m] = ((float)$prov / (float)$gOp) * 360.0;
      }
      if ($monthlySeriesHasNonZero($diasProvPrefix)) {
        $monthly['DIAS_PROVEEDORES'] = $diasProvPrefix;
      }
    }

    // Ultimo respaldo para rentabilidad (ROA/ROE/ROCE/ROI/ROIC) con prefijos contables mensuales.
    $ingNoOpPrefix = $prefixSeries(['42']);
    $gastosFinPrefix = $prefixSeries(['53']);
    $imp54Prefix = $prefixSeries(['54']);
    $imp59Prefix = $prefixSeries(['59']);
    $impPrefix = [];
    $ebitPrefix = [];
    $utilNetaPrefix = [];
    for ($m = 1; $m <= 12; $m++) {
      $ingOp = $ingOpPrefix[$m] ?? null;
      $ingNoOp = $ingNoOpPrefix[$m] ?? 0.0;
      $gOp = $gastosOpPrefix[$m] ?? null;
      $gFin = $gastosFinPrefix[$m] ?? 0.0;
      $i54 = $imp54Prefix[$m] ?? 0.0;
      $i59 = $imp59Prefix[$m] ?? 0.0;
      if ($ingOp === null || $gOp === null) {
        $ebitPrefix[$m] = null;
        $utilNetaPrefix[$m] = null;
        $impPrefix[$m] = null;
        continue;
      }
      $ebit = ((float)$ingOp + (float)$ingNoOp) - (float)$gOp;
      $imp = abs((float)$i54) > 0.000001 ? (float)$i54 : (float)$i59;
      $utilAntesImp = $ebit - (float)$gFin;
      $utilNeta = $utilAntesImp - (float)$imp;
      $ebitPrefix[$m] = $ebit;
      $utilNetaPrefix[$m] = $utilNeta;
      $impPrefix[$m] = $imp;
    }

    $roaCurrent = isset($monthly['ROA']) && is_array($monthly['ROA']) ? (array)$monthly['ROA'] : [];
    if (!$monthlySeriesHasNonZero($roaCurrent)) {
      $roaPrefix = $buildRatioSeries($utilNetaPrefix, $actTotalPrefix, true);
      if ($monthlySeriesHasNonZero($roaPrefix)) {
        $monthly['ROA'] = $roaPrefix;
      }
    }

    $roeCurrent = isset($monthly['ROE']) && is_array($monthly['ROE']) ? (array)$monthly['ROE'] : [];
    $retPatCurrent = isset($monthly['RETORNO_PATRIMONIO']) && is_array($monthly['RETORNO_PATRIMONIO']) ? (array)$monthly['RETORNO_PATRIMONIO'] : [];
    if (!$monthlySeriesHasNonZero($roeCurrent) && !$monthlySeriesHasNonZero($retPatCurrent)) {
      $roePrefix = $buildRatioSeries($utilNetaPrefix, $patTotalPrefix, true);
      if ($monthlySeriesHasNonZero($roePrefix)) {
        $monthly['ROE'] = $roePrefix;
        $monthly['RETORNO_PATRIMONIO'] = $roePrefix;
      }
    }

    $roceCurrent = isset($monthly['ROCE']) && is_array($monthly['ROCE']) ? (array)$monthly['ROCE'] : [];
    if (!$monthlySeriesHasNonZero($roceCurrent)) {
      $capitalEmpPrefix = $subSeries($actTotalPrefix, $pasCorrPrefix);
      $rocePrefix = $buildRatioSeries($ebitPrefix, $capitalEmpPrefix, true);
      if ($monthlySeriesHasNonZero($rocePrefix)) {
        $monthly['ROCE'] = $rocePrefix;
      }
    }

    $inversionBasePrefix = $componentSeries($componentMonthlyNorm, ['C_INVERSION_TOTAL', 'INVERSION_TOTAL', 'C_CAPITAL_INVERTIDO', 'CAPITAL_INVERTIDO']);
    if (!$monthlySeriesHasNonZero($inversionBasePrefix)) {
      $inversionBasePrefix = $actTotalPrefix;
    }

    $roiCurrent = isset($monthly['ROI']) && is_array($monthly['ROI']) ? (array)$monthly['ROI'] : [];
    $roiInvCurrent = isset($monthly['ROI_INV']) && is_array($monthly['ROI_INV']) ? (array)$monthly['ROI_INV'] : [];
    if (!$monthlySeriesHasNonZero($roiCurrent) && !$monthlySeriesHasNonZero($roiInvCurrent)) {
      $roiPrefix = $buildRatioSeries($utilNetaPrefix, $inversionBasePrefix, true);
      if ($monthlySeriesHasNonZero($roiPrefix)) {
        $monthly['ROI'] = $roiPrefix;
        $monthly['ROI_INV'] = $roiPrefix;
      }
    }

    $roicCurrent = isset($monthly['ROIC']) && is_array($monthly['ROIC']) ? (array)$monthly['ROIC'] : [];
    $retCapInvCurrent = isset($monthly['RETORNO_CAPITAL_INVERTIDO']) && is_array($monthly['RETORNO_CAPITAL_INVERTIDO']) ? (array)$monthly['RETORNO_CAPITAL_INVERTIDO'] : [];
    if (!$monthlySeriesHasNonZero($roicCurrent) && !$monthlySeriesHasNonZero($retCapInvCurrent)) {
      $nopatSeries = isset($monthly['NOPAT']) && is_array($monthly['NOPAT']) ? (array)$monthly['NOPAT'] : [];
      if (!$monthlySeriesHasNonZero($nopatSeries)) {
        $nopatSeries = [];
        for ($m = 1; $m <= 12; $m++) {
          $ebit = $ebitPrefix[$m] ?? null;
          $imp = $impPrefix[$m] ?? null;
          if ($ebit === null) {
            $nopatSeries[$m] = null;
            continue;
          }
          if ($imp !== null && abs((float)$ebit) > 0.000001) {
            $taxRate = max(0.0, min(0.6, (float)$imp / abs((float)$ebit)));
            $nopatSeries[$m] = (float)$ebit * (1.0 - $taxRate);
          } else {
            $nopatSeries[$m] = (float)$ebit * 0.65;
          }
        }
      }
      $roicPrefix = $buildRatioSeries($nopatSeries, $inversionBasePrefix, true);
      if ($monthlySeriesHasNonZero($roicPrefix)) {
        $monthly['ROIC'] = $roicPrefix;
        $monthly['RETORNO_CAPITAL_INVERTIDO'] = $roicPrefix;
      }
    }

    $appendIndicatorIfMissing = function (string $code, string $fallbackCode = '') use (&$rows, $targetsByCode, $recommendedTargetsByCode, $annualOf): void {
      $safeCode = strtoupper(trim($code));
      if ($safeCode === '') {
        return;
      }

      foreach ($rows as $row) {
        if (strtoupper(trim((string)($row['codigo'] ?? ''))) === $safeCode) {
          return;
        }
      }

      $safeFallback = strtoupper(trim($fallbackCode));
      $annualValue = $annualOf($safeCode);
      if ($annualValue === null && $safeFallback !== '') {
        $annualValue = $annualOf($safeFallback);
      }

      $targetRow = isset($targetsByCode[$safeCode]) && is_array($targetsByCode[$safeCode])
        ? (array)$targetsByCode[$safeCode]
        : [];
      if ($targetRow === [] && $safeFallback !== '' && isset($targetsByCode[$safeFallback]) && is_array($targetsByCode[$safeFallback])) {
        $targetRow = (array)$targetsByCode[$safeFallback];
      }
      $recommendedRow = isset($recommendedTargetsByCode[$safeCode]) && is_array($recommendedTargetsByCode[$safeCode])
        ? (array)$recommendedTargetsByCode[$safeCode]
        : [];
      if ($recommendedRow === [] && $safeFallback !== '' && isset($recommendedTargetsByCode[$safeFallback]) && is_array($recommendedTargetsByCode[$safeFallback])) {
        $recommendedRow = (array)$recommendedTargetsByCode[$safeFallback];
      }

      $unit = '%';
      $name = $safeCode;
      $category = 'Generacion de valor';
      if ($safeCode === 'NOPAT') {
        $unit = 'cop';
        $name = 'NOPAT';
        $category = 'Rentabilidad';
      } elseif ($safeCode === 'ROCE') {
        $unit = '%';
        $name = 'ROCE';
        $category = 'Generacion de valor';
      }

      $targetValue = array_key_exists('meta', $targetRow) && $targetRow['meta'] !== null ? (float)$targetRow['meta'] : null;
      $gap = ($annualValue !== null && $targetValue !== null) ? ($annualValue - $targetValue) : null;
      $compliance = ($annualValue !== null && $targetValue !== null && abs($targetValue) > 0.000001)
        ? (($annualValue / $targetValue) * 100.0)
        : null;

      $rows[] = [
        'codigo' => $safeCode,
        'nombre' => $name,
        'categoria' => $category,
        'formula' => $this->resolveIndicatorFormula($safeCode, ''),
        'unidad' => $unit,
        'anual' => $annualValue,
        'error' => '',
        'meta' => $targetValue,
        'umbral_pct' => array_key_exists('umbral_pct', $targetRow) && $targetRow['umbral_pct'] !== null ? (float)$targetRow['umbral_pct'] : null,
        'meta_observacion' => isset($targetRow['observacion']) ? (string)$targetRow['observacion'] : '',
        'meta_source' => isset($targetRow['source']) ? (string)$targetRow['source'] : '',
        'meta_modified_by' => isset($targetRow['modified_by']) ? (string)$targetRow['modified_by'] : '',
        'meta_updated_at' => isset($targetRow['updated_at']) ? (string)$targetRow['updated_at'] : '',
        'meta_result_snapshot' => array_key_exists('result_snapshot', $targetRow) && $targetRow['result_snapshot'] !== null
          ? (float)$targetRow['result_snapshot']
          : null,
        'meta_result_trend' => isset($targetRow['result_trend']) ? (string)$targetRow['result_trend'] : 'sin_base',
        'meta_trend_updated_at' => isset($targetRow['trend_updated_at']) ? (string)$targetRow['trend_updated_at'] : '',
        'plan_responsable' => isset($targetRow['plan_owner']) ? (string)$targetRow['plan_owner'] : '',
        'plan_fecha_compromiso' => isset($targetRow['plan_due_date']) ? (string)$targetRow['plan_due_date'] : '',
        'plan_avance_pct' => array_key_exists('plan_progress_pct', $targetRow) && $targetRow['plan_progress_pct'] !== null
          ? (float)$targetRow['plan_progress_pct']
          : 0.0,
        'plan_updated_at' => isset($targetRow['plan_updated_at']) ? (string)$targetRow['plan_updated_at'] : '',
        'meta_recomendada' => isset($recommendedRow['meta']) ? (float)$recommendedRow['meta'] : null,
        'meta_recomendada_observacion' => isset($recommendedRow['observacion']) ? (string)$recommendedRow['observacion'] : '',
        'meta_recomendada_justificacion' => isset($recommendedRow['justificacion']) ? (string)$recommendedRow['justificacion'] : '',
        'meta_recomendada_alternativas' => isset($recommendedRow['alternativas']) ? (string)$recommendedRow['alternativas'] : '',
        'meta_recomendada_alternativas_justificacion' => isset($recommendedRow['alternativas_justificacion']) ? (string)$recommendedRow['alternativas_justificacion'] : '',
        'meta_recomendada_prioridad' => isset($recommendedRow['prioridad']) ? (string)$recommendedRow['prioridad'] : '',
        'meta_recomendada_horizonte_dias' => isset($recommendedRow['horizonte_dias']) ? (int)$recommendedRow['horizonte_dias'] : null,
        'brecha_meta' => $gap,
        'cumplimiento_meta_pct' => $compliance,
      ];
    };

    // Garantiza disponibilidad para planeacion futura, incluso si solo existe el alias tecnico.
    $appendIndicatorIfMissing('NOPAT', 'C_NOPAT');
    $appendIndicatorIfMissing('ROCE');

    usort($rows, static function (array $a, array $b): int {
      $ac = strtoupper((string)($a['categoria'] ?? ''));
      $bc = strtoupper((string)($b['categoria'] ?? ''));
      if ($ac !== $bc) {
        return $ac <=> $bc;
      }
      return strtoupper((string)($a['codigo'] ?? '')) <=> strtoupper((string)($b['codigo'] ?? ''));
    });

    [$rows, $inventoryHiddenByPolicy] = $this->excludeInventoryIndicators($rows);
    [$calculationRows, $inventoryRelatedCount] = $this->buildIndicatorCalculationRows($rows, $dataset);
    $recommendedCalculationRows = array_values(array_filter(
      $calculationRows,
      static fn(array $row): bool => (bool)($row['inventory_related'] ?? false) === false
    ));
    // Mantener todos los indicadores visibles (excepto exclusiones explicitas como inventarios),
    // para no ocultar bloques criticos como ROI/ROE/ROCE/NOPAT cuando haya faltantes tecnicos.
    $visibleRows = $rows;

    $monthNames = [1 => 'Ene', 2 => 'Feb', 3 => 'Mar', 4 => 'Abr', 5 => 'May', 6 => 'Jun', 7 => 'Jul', 8 => 'Ago', 9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Dic'];
    $toMonthLabel = static function (array $months) use ($monthNames): string {
      $labels = [];
      foreach ($months as $m) {
        $labels[] = (string)($monthNames[(int)$m] ?? ('Mes ' . (string)$m));
      }
      return implode(', ', $labels);
    };
    $ingresos41Stats = $this->repository->monthlyPrefixStats($areaId, $year, '41', $mode);
    $cartera13Stats = $this->repository->monthlyPrefixStats($areaId, $year, '13', $mode);
    $cxpOperativaStats = $this->repository->monthlyPrefixesStats($areaId, $year, ['22', '23', '24', '25', '28'], $mode);
    $gastos51Stats = $this->repository->monthlyPrefixStats($areaId, $year, '51', $mode);
    $dep5160Stats = $this->repository->monthlyPrefixStats($areaId, $year, '5160', $mode);
    $resolvedCollectionAreaId = $collectionAreaId !== null && $collectionAreaId > 0 ? $collectionAreaId : $areaId;
    $collectionBaseForYear = $this->repository->monthlyCollectionBase($resolvedCollectionAreaId, $year);
    $saldoSeriesFromCollection = [];
    foreach ($collectionBaseForYear as $cRow) {
      if (!is_array($cRow)) {
        continue;
      }
      $m = (int)($cRow['mes'] ?? 0);
      if ($m < 1 || $m > 12) {
        continue;
      }
      $saldoSeriesFromCollection[$m] = (float)($cRow['saldo_cartera_resultado'] ?? 0.0);
    }
    $saldoSum12FromCollection = 0.0;
    $saldoLoadedFromCollection = 0;
    $missingSaldoFromCollection = [];
    for ($m = 1; $m <= 12; $m++) {
      $v = array_key_exists($m, $saldoSeriesFromCollection) ? (float)$saldoSeriesFromCollection[$m] : 0.0;
      $saldoSum12FromCollection += $v;
      if (array_key_exists($m, $saldoSeriesFromCollection)) {
        $saldoLoadedFromCollection++;
      } else {
        $missingSaldoFromCollection[] = $m;
      }
    }
    $saldoAvg12FromCollection = $saldoSum12FromCollection / 12.0;
    $cxpOperativaProm12 = is_numeric((string)($cxpOperativaStats['average'] ?? null)) ? (float)$cxpOperativaStats['average'] : null;
    $cxpLoaded = (int)($cxpOperativaStats['months_loaded'] ?? 0);
    $faltanCxp = $toMonthLabel((array)($cxpOperativaStats['missing_months'] ?? []));
    $gastosOperSeries = [];
    $gastosPresence = [];
    $g51Series = is_array($gastos51Stats['series'] ?? null) ? (array)$gastos51Stats['series'] : [];
    $depSeries = is_array($dep5160Stats['series'] ?? null) ? (array)$dep5160Stats['series'] : [];
    $g51MissingMap = array_fill_keys(array_map('intval', (array)($gastos51Stats['missing_months'] ?? [])), true);
    $depMissingMap = array_fill_keys(array_map('intval', (array)($dep5160Stats['missing_months'] ?? [])), true);
    for ($m = 1; $m <= 12; $m++) {
      $gastosOperSeries[$m] = (float)($g51Series[$m] ?? 0.0) - (float)($depSeries[$m] ?? 0.0);
      $gastosPresence[$m] = !isset($g51MissingMap[$m]) || !isset($depMissingMap[$m]);
    }
    $gastosOperProm12 = array_sum($gastosOperSeries) / 12.0;
    $gastosLoaded = 0;
    $faltanGastosArr = [];
    for ($m = 1; $m <= 12; $m++) {
      if (!empty($gastosPresence[$m])) {
        $gastosLoaded++;
      } else {
        $faltanGastosArr[] = $m;
      }
    }
    $faltanGastos = $toMonthLabel($faltanGastosArr);
    $ingresosProm12 = is_numeric((string)($ingresos41Stats['average'] ?? null)) ? (float)$ingresos41Stats['average'] : null;
    $carteraProm12 = is_numeric((string)($cartera13Stats['average'] ?? null)) ? (float)$cartera13Stats['average'] : null;
    $ingresosLoaded = (int)($ingresos41Stats['months_loaded'] ?? 0);
    $carteraLoaded = (int)($cartera13Stats['months_loaded'] ?? 0);
    $faltanIngresos = $toMonthLabel((array)($ingresos41Stats['missing_months'] ?? []));
    $faltanCartera = $toMonthLabel((array)($cartera13Stats['missing_months'] ?? []));
    $faltanCarteraRecaudos = $toMonthLabel($missingSaldoFromCollection);
    foreach ($visibleRows as &$analysisRow) {
      $code = strtoupper(trim((string)($analysisRow['codigo'] ?? '')));
      if (!in_array($code, ['DIAS_CARTERA', 'ROTACION_CARTERA_DIAS', 'DIAS_PROVEEDORES'], true)) {
        continue;
      }
      if ($code === 'DIAS_PROVEEDORES') {
        if ($cxpOperativaProm12 === null || $cxpLoaded <= 0 || abs($gastosOperProm12) <= 0.000001) {
          continue;
        }
        $analysisRow['anual'] = (360.0 * $cxpOperativaProm12) / $gastosOperProm12;
        $messages = [];
        if ($cxpLoaded < 12) {
          $messages[] = 'CxP operativa (22+23+24+25+28) meses: ' . $cxpLoaded . '/12'
            . ($faltanCxp !== '' ? ' | faltan: ' . $faltanCxp : '');
        }
        if ($gastosLoaded < 12) {
          $messages[] = 'Gastos operativos (51-5160) meses: ' . $gastosLoaded . '/12'
            . ($faltanGastos !== '' ? ' | faltan: ' . $faltanGastos : '');
        }
        $analysisRow['error'] = $messages !== [] ? ('Promedio anual 12M incompleto. ' . implode(' || ', $messages)) : '';
        $analysisRow['variables_actual'] = [
          [
            'codigo' => 'CUENTAS_POR_PAGAR',
            'nombre' => 'Cuentas por pagar operativas promedio anual (12M)',
            'valor' => $cxpOperativaProm12,
            'origen' => 'Balance mensual prefijos 22+23+24+25+28 (promedio 12M, meses con dato: ' . $cxpLoaded . '/12'
              . ($faltanCxp !== '' ? ' | faltan: ' . $faltanCxp : '') . ')',
            'unidad' => 'COP',
          ],
          [
            'codigo' => 'C_GASTOS_OPERATIVOS',
            'nombre' => 'Gastos operativos promedio anual (12M)',
            'valor' => $gastosOperProm12,
            'origen' => 'Resultado mensual (51 - 5160) promedio 12M, meses con dato: ' . $gastosLoaded . '/12'
              . ($faltanGastos !== '' ? ' | faltan: ' . $faltanGastos : ''),
            'unidad' => 'COP',
          ],
          [
            'codigo' => '360',
            'nombre' => 'Constante',
            'valor' => 360.0,
            'origen' => 'Constante',
            'unidad' => '',
          ],
        ];
        continue;
      }
      // Fallback: si no hay base mensual para algun componente, no se reemplaza
      // con cero; se mantiene la lectura anual ya calculada por el motor.
      if ($ingresosProm12 === null || $ingresosLoaded <= 0) {
        continue;
      }
      $carteraValueForCalc = null;
      $carteraSourceLabel = '';
      if ($carteraProm12 !== null && $carteraLoaded > 0) {
        $carteraValueForCalc = $carteraProm12;
        $carteraSourceLabel = 'Balance mensual prefijo 13';
      } elseif ($saldoLoadedFromCollection > 0) {
        $carteraValueForCalc = $saldoAvg12FromCollection;
        $carteraSourceLabel = 'Otros indicadores mensual (SALDO_CARTERA_FIN_MES)';
      } else {
        continue;
      }
      if ($code === 'DIAS_CARTERA') {
        if (abs($ingresosProm12) > 0.000001 && $carteraValueForCalc !== null) {
          $analysisRow['anual'] = ($carteraValueForCalc / $ingresosProm12) * 360.0;
        }
      } else {
        if ($carteraValueForCalc !== null && abs($carteraValueForCalc) > 0.000001) {
          $analysisRow['anual'] = $ingresosProm12 / $carteraValueForCalc;
        }
      }
      $messages = [];
      if ($ingresosLoaded < 12) {
        $messages[] = 'Ingreso op (41) meses: ' . $ingresosLoaded . '/12' . ($faltanIngresos !== '' ? ' | faltan: ' . $faltanIngresos : '');
      }
      if ($carteraSourceLabel === 'Balance mensual prefijo 13' && $carteraLoaded < 12) {
        $messages[] = 'Cartera (13) meses: ' . $carteraLoaded . '/12' . ($faltanCartera !== '' ? ' | faltan: ' . $faltanCartera : '');
      }
      if ($carteraSourceLabel === 'Otros indicadores mensual (SALDO_CARTERA_FIN_MES)' && $saldoLoadedFromCollection < 12) {
        $messages[] = 'Saldo cartera (otros indicadores) meses: ' . $saldoLoadedFromCollection . '/12'
          . ($faltanCarteraRecaudos !== '' ? ' | faltan: ' . $faltanCarteraRecaudos : '');
      }
      $analysisRow['error'] = $messages !== [] ? ('Promedio anual 12M incompleto. ' . implode(' || ', $messages)) : '';
      $analysisRow['variables_actual'] = [
        [
          'codigo' => 'C_INGRESOS_OPERATIVOS',
          'nombre' => 'Ingresos operativos promedio anual (12M)',
          'valor' => $ingresosProm12,
          'origen' => 'Resultado mensual prefijo 41 (promedio 12M, meses con dato: ' . $ingresosLoaded . '/12' . ($faltanIngresos !== '' ? ' | faltan: ' . $faltanIngresos : '') . ')',
          'unidad' => 'COP',
        ],
        [
          'codigo' => 'C_CARTERA_CLIENTES',
          'nombre' => 'Cartera clientes promedio anual (12M)',
          'valor' => $carteraValueForCalc,
          'origen' => ($carteraSourceLabel === 'Balance mensual prefijo 13'
              ? 'Balance mensual prefijo 13 (promedio 12M, meses con dato: ' . $carteraLoaded . '/12' . ($faltanCartera !== '' ? ' | faltan: ' . $faltanCartera : '') . ')'
              : 'Otros indicadores mensual (SALDO_CARTERA_FIN_MES, promedio 12M, meses con dato: ' . $saldoLoadedFromCollection . '/12' . ($faltanCarteraRecaudos !== '' ? ' | faltan: ' . $faltanCarteraRecaudos : '') . ')'),
          'unidad' => 'COP',
        ],
        [
          'codigo' => '360',
          'nombre' => 'Constante',
          'valor' => 360.0,
          'origen' => 'Constante',
          'unidad' => '',
        ],
      ];
    }
    unset($analysisRow);
    $collectionIndicators = $this->buildCollectionIndicators($resolvedCollectionAreaId, $year, $mode, $targetsByCode, $recommendedTargetsByCode);
    $collectionRows = isset($collectionIndicators['rows']) && is_array($collectionIndicators['rows']) ? $collectionIndicators['rows'] : [];
    $collectionMonthly = isset($collectionIndicators['monthly']) && is_array($collectionIndicators['monthly']) ? $collectionIndicators['monthly'] : [];
    $collectionBaseMonthly = isset($collectionIndicators['base']) && is_array($collectionIndicators['base']) ? $collectionIndicators['base'] : [];
    if ($collectionRows !== []) {
      $visibleRows = array_merge($visibleRows, $collectionRows);
      foreach ($collectionMonthly as $collectionCode => $collectionSeries) {
        $safeCode = strtoupper(trim((string)$collectionCode));
        if ($safeCode === '' || !is_array($collectionSeries)) {
          continue;
        }
        $normalizedCollectionSeries = [];
        $hasCollectionNonZero = false;
        for ($m = 1; $m <= 12; $m++) {
          $raw = $collectionSeries[$m] ?? $collectionSeries[(string)$m] ?? null;
          $value = ($raw !== null && is_numeric((string)$raw)) ? (float)$raw : null;
          $normalizedCollectionSeries[$m] = $value;
          if ($value !== null && abs($value) > 0.000001) {
            $hasCollectionNonZero = true;
          }
        }
        $existingSeries = isset($monthly[$safeCode]) && is_array($monthly[$safeCode]) ? (array)$monthly[$safeCode] : [];
        $hasExistingNonZero = false;
        for ($m = 1; $m <= 12; $m++) {
          $existing = $existingSeries[$m] ?? $existingSeries[(string)$m] ?? null;
          if ($existing !== null && is_numeric((string)$existing) && abs((float)$existing) > 0.000001) {
            $hasExistingNonZero = true;
            break;
          }
        }
        if (!$hasExistingNonZero || $hasCollectionNonZero) {
          $monthly[$safeCode] = $normalizedCollectionSeries;
        }
      }
      usort($visibleRows, static function (array $a, array $b): int {
        $ac = strtoupper((string)($a['categoria'] ?? ''));
        $bc = strtoupper((string)($b['categoria'] ?? ''));
        if ($ac !== $bc) {
          return $ac <=> $bc;
        }
        return strtoupper((string)($a['codigo'] ?? '')) <=> strtoupper((string)($b['codigo'] ?? ''));
      });
    }

    $hasRealMonthlySeries = static function (array $series): bool {
      for ($m = 1; $m <= 12; $m++) {
        $key = (string)$m;
        $value = array_key_exists($m, $series) ? $series[$m] : ($series[$key] ?? null);
        if ($value !== null && is_numeric((string)$value) && abs((float)$value) > 0.000001) {
          return true;
        }
      }
      return false;
    };
    foreach ($visibleRows as $row) {
      if (!is_array($row)) {
        continue;
      }
      $code = strtoupper(trim((string)($row['codigo'] ?? '')));
      if ($code === '') {
        continue;
      }
      $existingSeries = isset($monthly[$code]) && is_array($monthly[$code]) ? (array)$monthly[$code] : [];
      if ($hasRealMonthlySeries($existingSeries)) {
        continue;
      }
      $name = strtoupper(trim((string)($row['nombre'] ?? '')));
      $tokens = [$code];
      if ($name !== '') {
        foreach (preg_split('/[^A-Z0-9_]+/i', $name) ?: [] as $part) {
          $token = strtoupper(trim((string)$part));
          if ($token !== '' && strlen($token) >= 3) {
            $tokens[] = $token;
          }
        }
      }
      $tokens = array_values(array_unique($tokens));
      $fallbackSeries = $this->repository->otherIndicatorSeriesByTokens($areaId, $year, $tokens);
      if (!is_array($fallbackSeries) || $fallbackSeries === []) {
        continue;
      }
      $normalizedSeries = [];
      for ($m = 1; $m <= 12; $m++) {
        $raw = array_key_exists($m, $fallbackSeries) ? $fallbackSeries[$m] : ($fallbackSeries[(string)$m] ?? null);
        $normalizedSeries[$m] = ($raw !== null && is_numeric((string)$raw)) ? (float)$raw : null;
      }
      if ($hasRealMonthlySeries($normalizedSeries)) {
        $monthly[$code] = $normalizedSeries;
      }
    }

    $selected = strtoupper(trim($selectedCode));
    $selectedFound = false;
    foreach ($visibleRows as $row) {
      if (strtoupper(trim((string)($row['codigo'] ?? ''))) === $selected) {
        $selectedFound = true;
        break;
      }
    }
    if (!$selectedFound && $visibleRows !== []) {
      $selected = (string)($visibleRows[0]['codigo'] ?? '');
    }
    if(ReceivablesReviewService::enabled((array)($dataset['components']??[])))$visibleRows=ReceivablesReviewService::holdRows($visibleRows,$monthly);
    $selectedMonthly = (array)($monthly[$selected] ?? []);

    $summary = [
      'indicadores' => count($visibleRows),
      'con_valor' => 0,
      'sin_valor' => 0,
      'con_meta' => 0,
      'ocultos_inventario' => max(0, ($inventoryHiddenByPolicy + $inventoryRelatedCount)),
    ];
    foreach ($visibleRows as $row) {
      if ($row['anual'] === null) {
        $summary['sin_valor']++;
      } else {
        $summary['con_valor']++;
      }
      if (isset($row['meta']) && $row['meta'] !== null) {
        $summary['con_meta']++;
      }
    }

    $selectedTarget = (array)($targetsByCode[$selected] ?? ['meta' => null, 'observacion' => '']);
    $selectedRecommendedTarget = (array)($recommendedTargetsByCode[$selected] ?? ['meta' => null, 'observacion' => '']);
    $sourcesAnnual = isset($yearData['sources_annual']) && is_array($yearData['sources_annual']) ? (array)$yearData['sources_annual'] : [];
    $resultAnnualSource = isset($sourcesAnnual['resultado']) && is_array($sourcesAnnual['resultado']) ? (array)$sourcesAnnual['resultado'] : [];
    $balanceAnnualSource = isset($sourcesAnnual['balance']) && is_array($sourcesAnnual['balance']) ? (array)$sourcesAnnual['balance'] : [];
    $analysisRows = $visibleRows;
    $componentChecklist = $this->buildComponentChecklist($analysisRows, $dataset, $componentAnnual, $resultAnnualSource, $balanceAnnualSource);
    $componentChecklistRows = isset($componentChecklist['rows']) && is_array($componentChecklist['rows']) ? $componentChecklist['rows'] : [];
    $auditRows = $this->buildIndicatorAuditRows($visibleRows, $componentChecklistRows);
    $corporateTraffic = $this->buildCorporateTrafficLight($visibleRows, $auditRows);
    $visibleRows = isset($corporateTraffic['rows']) && is_array($corporateTraffic['rows']) ? $corporateTraffic['rows'] : $visibleRows;
    $auditRows = isset($corporateTraffic['audit_rows']) && is_array($corporateTraffic['audit_rows']) ? $corporateTraffic['audit_rows'] : $auditRows;
    $analysis = $this->buildCompanyFinancialAnalysis($visibleRows, $auditRows, $normalizedIncomeProfile);
    $analysis['corporate_traffic_summary'] = isset($corporateTraffic['summary']) && is_array($corporateTraffic['summary'])
      ? (array)$corporateTraffic['summary']
      : [];
    $analysis['corporate_traffic_by_category'] = isset($corporateTraffic['by_category']) && is_array($corporateTraffic['by_category'])
      ? (array)$corporateTraffic['by_category']
      : [];

    $summary['semaforo_desempeno'] = isset($corporateTraffic['summary']['performance']) && is_array($corporateTraffic['summary']['performance'])
      ? (array)$corporateTraffic['summary']['performance']
      : ['verde' => 0, 'amarillo' => 0, 'rojo' => 0, 'gris' => 0];
    $summary['semaforo_calidad'] = isset($corporateTraffic['summary']['quality']) && is_array($corporateTraffic['summary']['quality'])
      ? (array)$corporateTraffic['summary']['quality']
      : ['verde' => 0, 'amarillo' => 0, 'rojo' => 0, 'gris' => 0];
    $summary['semaforo_corporativo'] = isset($corporateTraffic['summary']['corporate']) && is_array($corporateTraffic['summary']['corporate'])
      ? (array)$corporateTraffic['summary']['corporate']
      : ['verde' => 0, 'amarillo' => 0, 'rojo' => 0, 'gris' => 0];
    $summary['semaforo_corporativo_worst'] = (string)($corporateTraffic['summary']['worst_level'] ?? 'gris');

    return [
      'summary' => $summary,
      'rows' => $visibleRows,
      'period_config' => ['components'=>$dataset['components']??[], 'mappings'=>$dataset['mappings']??[]],
      'selected_code' => $selected,
      'selected_monthly' => $selectedMonthly,
      'monthly_by_code' => $monthly,
      'collection_base_monthly' => $collectionBaseMonthly,
      'income_profile' => $normalizedIncomeProfile,
      'income_profile_label' => 'NIIF (41 operativo / 42 no operativo) + Metas Gerencial',
      'targets_profile' => $normalizedTargetsProfile,
      'recommended_targets_profiles' => [
        'niif' => $recommendedTargetsNiif,
        'gerencial' => $recommendedTargetsGerencial,
      ],
      'selected_target' => [
        'meta' => isset($selectedTarget['meta']) ? (float)$selectedTarget['meta'] : null,
        'umbral_pct' => array_key_exists('umbral_pct', $selectedTarget) && $selectedTarget['umbral_pct'] !== null ? (float)$selectedTarget['umbral_pct'] : null,
        'observacion' => (string)($selectedTarget['observacion'] ?? ''),
        'source' => (string)($selectedTarget['source'] ?? ''),
        'modified_by' => (string)($selectedTarget['modified_by'] ?? ''),
        'updated_at' => (string)($selectedTarget['updated_at'] ?? ''),
        'result_snapshot' => array_key_exists('result_snapshot', $selectedTarget) && $selectedTarget['result_snapshot'] !== null ? (float)$selectedTarget['result_snapshot'] : null,
        'result_trend' => (string)($selectedTarget['result_trend'] ?? 'sin_base'),
        'trend_updated_at' => (string)($selectedTarget['trend_updated_at'] ?? ''),
        'plan_responsable' => (string)($selectedTarget['plan_owner'] ?? ''),
        'plan_fecha_compromiso' => (string)($selectedTarget['plan_due_date'] ?? ''),
        'plan_avance_pct' => array_key_exists('plan_progress_pct', $selectedTarget) && $selectedTarget['plan_progress_pct'] !== null
          ? (float)$selectedTarget['plan_progress_pct']
          : 0.0,
        'plan_updated_at' => (string)($selectedTarget['plan_updated_at'] ?? ''),
        'meta_recomendada' => isset($selectedRecommendedTarget['meta']) ? (float)$selectedRecommendedTarget['meta'] : null,
        'observacion_recomendada' => (string)($selectedRecommendedTarget['observacion'] ?? ''),
        'justificacion_recomendada' => (string)($selectedRecommendedTarget['justificacion'] ?? ''),
        'alternativas_recomendada' => (string)($selectedRecommendedTarget['alternativas'] ?? ''),
        'alternativas_justificacion_recomendada' => (string)($selectedRecommendedTarget['alternativas_justificacion'] ?? ''),
        'prioridad_recomendada' => (string)($selectedRecommendedTarget['prioridad'] ?? ''),
        'horizonte_dias_recomendada' => array_key_exists('horizonte_dias', $selectedRecommendedTarget) && $selectedRecommendedTarget['horizonte_dias'] !== null
          ? (int)$selectedRecommendedTarget['horizonte_dias']
          : null,
      ],
      'component_checklist' => $componentChecklist,
      'audit_rows' => $auditRows,
      'analysis' => $analysis,
      'calculation_rows' => $calculationRows,
      'recommended_calculation_rows' => $recommendedCalculationRows,
      'inventory_related_count' => $inventoryRelatedCount,
      'corporate_traffic' => [
        'summary' => isset($corporateTraffic['summary']) && is_array($corporateTraffic['summary']) ? (array)$corporateTraffic['summary'] : [],
        'by_category' => isset($corporateTraffic['by_category']) && is_array($corporateTraffic['by_category']) ? (array)$corporateTraffic['by_category'] : [],
        'by_code' => isset($corporateTraffic['by_code']) && is_array($corporateTraffic['by_code']) ? (array)$corporateTraffic['by_code'] : [],
        'rows' => isset($corporateTraffic['detail_rows']) && is_array($corporateTraffic['detail_rows']) ? (array)$corporateTraffic['detail_rows'] : [],
      ],
    ];
  }

  /**
   * @param array<string, array{meta: float|null, observacion: string}> $targetsByCode
   * @param array<string, array{meta: float|null, observacion: string}> $recommendedTargetsByCode
   * @return array{rows: array<int, array<string, mixed>>, monthly: array<string, array<int, float|null>>, base: array<int, array<string, mixed>>}
   */
  private function buildCollectionIndicators(
    int $areaId,
    int $year,
    string $mode,
    array $targetsByCode,
    array $recommendedTargetsByCode
  ): array {
    $monthlyBase = $this->repository->monthlyCollectionBase($areaId, $year);

    $modeKey = $mode === 'presupuesto' ? 'presupuesto' : 'resultado';

    $monthly = [
      'EFECTIVIDAD_RECAUDO_PCT' => [],
      'COBERTURA_RECAUDO_CARTERA_PCT' => [],
      'SALDO_CARTERA_SOBRE_FACTURACION_PCT' => [],
    ];
    $facturacionTotal = 0.0;
    $recaudosTotal = 0.0;
    $facturacionSeries = [];
    $recaudosSeries = [];
    $saldoCarteraSeries = [];
    $hasBaseData = false;
    $monthsWithLoad = [];

    foreach ($monthlyBase as $row) {
      $month = (int)($row['mes'] ?? 0);
      if ($month < 1 || $month > 12) {
        continue;
      }
      $facturacion = (float)($row['facturacion_' . $modeKey] ?? 0.0);
      $recaudos = (float)($row['recaudos_' . $modeKey] ?? 0.0);
      $saldoCartera = (float)($row['saldo_cartera_' . $modeKey] ?? 0.0);

      if (
        abs($facturacion) > 0.000001
        || abs($recaudos) > 0.000001
        || abs($saldoCartera) > 0.000001
      ) {
        $hasBaseData = true;
        $monthsWithLoad[$month] = true;
      }

      $facturacionTotal += $facturacion;
      $recaudosTotal += $recaudos;
      $facturacionSeries[$month] = $facturacion;
      $recaudosSeries[$month] = $recaudos;
      $saldoCarteraSeries[$month] = $saldoCartera;

      $efectividad = abs($facturacion) > 0.000001 ? (($recaudos / $facturacion) * 100.0) : null;
      $cobertura = abs($saldoCartera) > 0.000001 ? ($recaudos / $saldoCartera) : null;
      $saldoSobreFact = abs($facturacion) > 0.000001 ? (($saldoCartera / $facturacion) * 100.0) : null;

      $monthly['EFECTIVIDAD_RECAUDO_PCT'][$month] = $efectividad;
      $monthly['COBERTURA_RECAUDO_CARTERA_PCT'][$month] = $cobertura;
      $monthly['SALDO_CARTERA_SOBRE_FACTURACION_PCT'][$month] = $saldoSobreFact;
    }

    for ($month = 1; $month <= 12; $month++) {
      if (!array_key_exists($month, $monthly['EFECTIVIDAD_RECAUDO_PCT'])) {
        $monthly['EFECTIVIDAD_RECAUDO_PCT'][$month] = null;
      }
      if (!array_key_exists($month, $monthly['COBERTURA_RECAUDO_CARTERA_PCT'])) {
        $monthly['COBERTURA_RECAUDO_CARTERA_PCT'][$month] = null;
      }
      if (!array_key_exists($month, $monthly['SALDO_CARTERA_SOBRE_FACTURACION_PCT'])) {
        $monthly['SALDO_CARTERA_SOBRE_FACTURACION_PCT'][$month] = null;
      }
    }
    ksort($monthly['EFECTIVIDAD_RECAUDO_PCT']);
    ksort($monthly['COBERTURA_RECAUDO_CARTERA_PCT']);
    ksort($monthly['SALDO_CARTERA_SOBRE_FACTURACION_PCT']);

    $avg = static function (array $values): ?float {
      $clean = array_values(array_filter($values, static function ($item): bool {
        return $item !== null && is_numeric($item);
      }));
      if ($clean === []) {
        return null;
      }
      return array_sum(array_map('floatval', $clean)) / count($clean);
    };
    $avgPairRatio = static function (array $numeratorSeries, array $denominatorSeries, float $multiplier = 1.0): ?float {
      $validNumerator = [];
      $validDenominator = [];
      for ($month = 1; $month <= 12; $month++) {
        if (!array_key_exists($month, $numeratorSeries) || !array_key_exists($month, $denominatorSeries)) {
          continue;
        }
        $num = (float)$numeratorSeries[$month];
        $den = (float)$denominatorSeries[$month];
        // Para anual por promedios, solo se consideran meses con base valida en ambas series.
        if (abs($den) <= 0.000001) {
          continue;
        }
        if (abs($num) <= 0.000001 && abs($den) <= 0.000001) {
          continue;
        }
        $validNumerator[] = $num;
        $validDenominator[] = $den;
      }
      if ($validNumerator === [] || $validDenominator === []) {
        return null;
      }
      $numAvg = array_sum($validNumerator) / count($validNumerator);
      $denAvg = array_sum($validDenominator) / count($validDenominator);
      if (abs($denAvg) <= 0.000001) {
        return null;
      }
      return ($numAvg / $denAvg) * $multiplier;
    };
    // Criterio anual unificado: promedio de ultimos 12 meses.
    $recaudosPromedio12 = $avg(array_values($recaudosSeries));
    $facturacionPromedio12 = $avg(array_values($facturacionSeries));
    $saldoCarteraPromedio = $avg(array_values($saldoCarteraSeries));
    $annualEfectividad = (is_numeric((string)$facturacionPromedio12) && abs((float)$facturacionPromedio12) > 0.000001 && $recaudosPromedio12 !== null)
      ? (((float)$recaudosPromedio12 / (float)$facturacionPromedio12) * 100.0)
      : null;
    $annualCobertura = (is_numeric((string)$saldoCarteraPromedio) && abs((float)$saldoCarteraPromedio) > 0.000001 && $recaudosPromedio12 !== null)
      ? (((float)$recaudosPromedio12 / (float)$saldoCarteraPromedio))
      : null;
    $annualSaldoSobreFact = (is_numeric((string)$facturacionPromedio12) && abs((float)$facturacionPromedio12) > 0.000001 && $saldoCarteraPromedio !== null)
      ? (((float)$saldoCarteraPromedio / (float)$facturacionPromedio12) * 100.0)
      : null;
    $missingMonths = [];
    for ($month = 1; $month <= 12; $month++) {
      if (!isset($monthsWithLoad[$month])) {
        $missingMonths[] = $month;
      }
    }
    $missingMonthsLabel = '';
    if ($missingMonths !== []) {
      $monthNames = [1 => 'Ene', 2 => 'Feb', 3 => 'Mar', 4 => 'Abr', 5 => 'May', 6 => 'Jun', 7 => 'Jul', 8 => 'Ago', 9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Dic'];
      $missingLabels = [];
      foreach ($missingMonths as $m) {
        $missingLabels[] = (string)($monthNames[$m] ?? ('Mes ' . (string)$m));
      }
      $missingMonthsLabel = implode(', ', $missingLabels);
    }

    $buildRow = static function (
      string $code,
      string $name,
      string $formula,
      string $unit,
      ?float $annualValue,
      bool $hasData,
      array $targets,
      array $recommended,
      array $variablesActual = [],
      string $missingMonthsLabel = ''
    ): array {
      $target = isset($targets[$code]['meta']) ? (float)$targets[$code]['meta'] : null;
      $targetObservation = isset($targets[$code]['observacion']) ? (string)$targets[$code]['observacion'] : '';
      $targetSource = isset($targets[$code]['source']) ? (string)$targets[$code]['source'] : '';
      $targetModifiedBy = isset($targets[$code]['modified_by']) ? (string)$targets[$code]['modified_by'] : '';
      $targetUpdatedAt = isset($targets[$code]['updated_at']) ? (string)$targets[$code]['updated_at'] : '';
      $targetResultSnapshot = array_key_exists('result_snapshot', (array)($targets[$code] ?? [])) && $targets[$code]['result_snapshot'] !== null
        ? (float)$targets[$code]['result_snapshot']
        : null;
      $targetResultTrend = isset($targets[$code]['result_trend']) ? (string)$targets[$code]['result_trend'] : 'sin_base';
      $targetTrendUpdatedAt = isset($targets[$code]['trend_updated_at']) ? (string)$targets[$code]['trend_updated_at'] : '';
      $targetPlanOwner = isset($targets[$code]['plan_owner']) ? (string)$targets[$code]['plan_owner'] : '';
      $targetPlanDueDate = isset($targets[$code]['plan_due_date']) ? (string)$targets[$code]['plan_due_date'] : '';
      $targetPlanProgressPct = array_key_exists('plan_progress_pct', (array)($targets[$code] ?? [])) && $targets[$code]['plan_progress_pct'] !== null
        ? (float)$targets[$code]['plan_progress_pct']
        : 0.0;
      $targetPlanUpdatedAt = isset($targets[$code]['plan_updated_at']) ? (string)$targets[$code]['plan_updated_at'] : '';
      $recommendedTarget = isset($recommended[$code]['meta']) ? (float)$recommended[$code]['meta'] : null;
      $recommendedObservation = isset($recommended[$code]['observacion']) ? (string)$recommended[$code]['observacion'] : '';
      $recommendedJustification = isset($recommended[$code]['justificacion']) ? (string)$recommended[$code]['justificacion'] : '';
      $recommendedAlternatives = isset($recommended[$code]['alternativas']) ? (string)$recommended[$code]['alternativas'] : '';
      $recommendedAlternativesJustification = isset($recommended[$code]['alternativas_justificacion']) ? (string)$recommended[$code]['alternativas_justificacion'] : '';
      $recommendedPriority = isset($recommended[$code]['prioridad']) ? (string)$recommended[$code]['prioridad'] : '';
      $recommendedHorizonDays = isset($recommended[$code]['horizonte_dias']) ? (int)$recommended[$code]['horizonte_dias'] : null;
      $gap = ($annualValue !== null && $target !== null) ? ($annualValue - $target) : null;
      $compliance = ($annualValue !== null && $target !== null && abs($target) > 0.000001)
        ? (($annualValue / $target) * 100.0)
        : null;

      return [
        'codigo' => $code,
        'nombre' => $name,
        'categoria' => 'Eficiencia recaudos',
        'formula' => $formula,
        'unidad' => $unit,
        'anual' => $annualValue,
        'error' => !$hasData
          ? 'Sin base mensual cargada en recaudos/facturacion/saldo cartera.'
          : ($missingMonthsLabel !== ''
            ? 'Faltan meses por cargar para lectura anual consistente (12 meses): ' . $missingMonthsLabel . '.'
            : ''),
        'meta' => $target,
        'meta_observacion' => $targetObservation,
        'meta_source' => $targetSource,
        'meta_modified_by' => $targetModifiedBy,
        'meta_updated_at' => $targetUpdatedAt,
        'meta_result_snapshot' => $targetResultSnapshot,
        'meta_result_trend' => $targetResultTrend,
        'meta_trend_updated_at' => $targetTrendUpdatedAt,
        'plan_responsable' => $targetPlanOwner,
        'plan_fecha_compromiso' => $targetPlanDueDate,
        'plan_avance_pct' => $targetPlanProgressPct,
        'plan_updated_at' => $targetPlanUpdatedAt,
        'meta_recomendada' => $recommendedTarget,
        'meta_recomendada_observacion' => $recommendedObservation,
        'meta_recomendada_justificacion' => $recommendedJustification,
        'meta_recomendada_alternativas' => $recommendedAlternatives,
        'meta_recomendada_alternativas_justificacion' => $recommendedAlternativesJustification,
        'meta_recomendada_prioridad' => $recommendedPriority,
        'meta_recomendada_horizonte_dias' => $recommendedHorizonDays,
        'brecha_meta' => $gap,
        'cumplimiento_meta_pct' => $compliance,
        'variables_actual' => $variablesActual,
      ];
    };

    $saldoCarteraMesesBase = 0;
    $recaudosMesesBase = 0;
    $facturacionMesesBase = 0;
    foreach ($saldoCarteraSeries as $saldoItem) {
      if (is_numeric((string)$saldoItem) && abs((float)$saldoItem) > 0.000001) {
        $saldoCarteraMesesBase++;
      }
    }
    foreach ($recaudosSeries as $recItem) {
      if (is_numeric((string)$recItem) && abs((float)$recItem) > 0.000001) {
        $recaudosMesesBase++;
      }
    }
    foreach ($facturacionSeries as $facItem) {
      if (is_numeric((string)$facItem) && abs((float)$facItem) > 0.000001) {
        $facturacionMesesBase++;
      }
    }
    $baseVariables = [
      'RECAUDOS_TOTALES' => [
        'codigo' => 'RECAUDOS_TOTALES',
        'nombre' => 'Recaudos promedio mensual (12M)',
        'valor' => $recaudosPromedio12,
        'origen' => 'Otros indicadores mensual (promedio 12M, meses con dato: ' . (string)$recaudosMesesBase . '/12)'
          . ($missingMonthsLabel !== '' ? ' | Faltan: ' . $missingMonthsLabel : ''),
        'unidad' => 'COP',
      ],
      'FACTURACION_TOTAL' => [
        'codigo' => 'FACTURACION_TOTAL',
        'nombre' => 'Facturacion promedio mensual (12M)',
        'valor' => $facturacionPromedio12,
        'origen' => 'Otros indicadores mensual (promedio 12M, meses con dato: ' . (string)$facturacionMesesBase . '/12)'
          . ($missingMonthsLabel !== '' ? ' | Faltan: ' . $missingMonthsLabel : ''),
        'unidad' => 'COP',
      ],
      'SALDO_CARTERA_FIN_MES' => [
        'codigo' => 'SALDO_CARTERA_FIN_MES',
        'nombre' => 'Saldo cartera fin de mes (promedio mensual)',
        'valor' => $saldoCarteraPromedio,
        'origen' => 'Otros indicadores mensual (promedio meses con dato: ' . (string)$saldoCarteraMesesBase . '/12)'
          . ($missingMonthsLabel !== '' ? ' | Faltan: ' . $missingMonthsLabel : ''),
        'unidad' => 'COP',
      ],
    ];
    if ($missingMonthsLabel !== '') {
      $baseVariables['CONTROL_12_MESES'] = [
        'codigo' => 'CONTROL_12_MESES',
        'nombre' => 'Control cobertura de datos',
        'valor' => 12 - count($missingMonths),
        'origen' => 'Meses cargados: ' . (string)(12 - count($missingMonths)) . '/12. Faltan: ' . $missingMonthsLabel,
        'unidad' => 'meses',
      ];
    }

    $rows = [
      $buildRow(
        'EFECTIVIDAD_RECAUDO_PCT',
        'Efectividad de recaudo',
        '(RECAUDOS_TOTALES / FACTURACION_TOTAL) * 100',
        '%',
        $annualEfectividad,
        $hasBaseData,
        $targetsByCode,
        $recommendedTargetsByCode,
        [
          $baseVariables['RECAUDOS_TOTALES'],
          $baseVariables['FACTURACION_TOTAL'],
          ...($missingMonthsLabel !== '' ? [$baseVariables['CONTROL_12_MESES']] : []),
        ],
        $missingMonthsLabel
      ),
      $buildRow(
        'COBERTURA_RECAUDO_CARTERA_PCT',
        'Cobertura de recaudo sobre cartera',
        '(RECAUDOS_TOTALES / SALDO_CARTERA_FIN_MES)',
        'veces',
        $annualCobertura,
        $hasBaseData,
        $targetsByCode,
        $recommendedTargetsByCode,
        [
          $baseVariables['RECAUDOS_TOTALES'],
          $baseVariables['SALDO_CARTERA_FIN_MES'],
          ...($missingMonthsLabel !== '' ? [$baseVariables['CONTROL_12_MESES']] : []),
        ],
        $missingMonthsLabel
      ),
      $buildRow(
        'SALDO_CARTERA_SOBRE_FACTURACION_PCT',
        'Saldo de cartera sobre facturacion',
        '(SALDO_CARTERA_FIN_MES / FACTURACION_TOTAL) * 100',
        '%',
        $annualSaldoSobreFact,
        $hasBaseData,
        $targetsByCode,
        $recommendedTargetsByCode,
        [
          $baseVariables['SALDO_CARTERA_FIN_MES'],
          $baseVariables['FACTURACION_TOTAL'],
          ...($missingMonthsLabel !== '' ? [$baseVariables['CONTROL_12_MESES']] : []),
        ],
        $missingMonthsLabel
      ),
    ];

    return ['rows' => $rows, 'monthly' => $monthly, 'base' => $monthlyBase];
  }

  public function recommendedTargets(string $incomeProfile): array
  {
    $profile = IndicatorGoalPolicyService::storageProfile($incomeProfile);

    $diasCarteraMeta = $profile === 'gerencial' ? 180.0 : 120.0;
    $rotacionCarteraMeta = $profile === 'gerencial' ? 2.0 : 3.0;
    $coberturaRecaudoMeta = $profile === 'gerencial' ? 8.0 : 12.0;
    $saldoCarteraSobreFacturacionMeta = $profile === 'gerencial' ? 150.0 : 100.0;
    $margenNetoMeta = $profile === 'gerencial' ? 5.0 : 6.0;
    $margenBrutoMeta = $profile === 'gerencial' ? 25.0 : 30.0;
    $margenEbitdaMeta = $profile === 'gerencial' ? 12.0 : 15.0;
    $margenOperacionalMeta = $profile === 'gerencial' ? 8.0 : 10.0;
    $roaMeta = $profile === 'gerencial' ? 3.0 : 4.0;
    $roiMeta = $profile === 'gerencial' ? 7.0 : 8.0;
    $roicMeta = $profile === 'gerencial' ? 8.0 : 9.0;
    $roeMeta = $profile === 'gerencial' ? 10.0 : 12.0;
    $roceMeta = $profile === 'gerencial' ? 8.0 : 10.0;
    $apalancamientoMeta = $profile === 'gerencial' ? 2.0 : 2.5;
    $coberturaInteresesMeta = $profile === 'gerencial' ? 2.5 : 3.0;
    $rotacionActivosMeta = $profile === 'gerencial' ? 0.8 : 1.0;

    $target = static function (
      float $meta,
      string $observacion,
      string $justificacionGerencial,
      string $alternativasGerencial,
      string $justificacionNiif = '',
      string $alternativasNiif = ''
    ) use ($profile): array {
      $justificacion = $profile === 'gerencial'
        ? $justificacionGerencial
        : ($justificacionNiif !== '' ? $justificacionNiif : $justificacionGerencial);
      $alternativas = $profile === 'gerencial'
        ? $alternativasGerencial
        : ($alternativasNiif !== '' ? $alternativasNiif : $alternativasGerencial);

      return [
        'meta' => $meta,
        'observacion' => $observacion,
        'justificacion' => $justificacion,
        'alternativas' => $alternativas,
      ];
    };

    $targets = [
      'PESO_GASTOS_FINANCIEROS_PCT' => $target(
        4.0,
        'Propuesta interna editable: máximo 4,00 %. No es un límite normativo ni una referencia sectorial validada.',
        'Primer objetivo de gestión: reducir desde 4,26 % a un máximo de 4,00 %, sujeto a revisión de Gerencia y a los ingresos y gastos presupuestados.',
        'Revisar intereses, comisiones, cargos bancarios y transacciones sujetas a gravamen; validar sostenibilidad de ingresos. Adoptar o modificar la propuesta en el módulo de metas.'
      ),
      'RAZON_CORRIENTE' => $target(
        1.30,
        'Meta sugerida: cobertura minima saludable de corto plazo.',
        'Un nivel cercano a 1,30x equilibra liquidez de corto plazo sin inmovilizar caja en exceso.',
        '1) Acelerar recaudo y depurar cartera vencida. 2) Extender plazos con proveedores estrategicos. 3) Refinanciar pasivos de corto a plazos mas largos.',
        'Referencia prudencial para lectura de solvencia de corto plazo en reportes externos.',
        '1) Revisar reclasificacion de pasivos corrientes/no corrientes. 2) Fortalecer notas de liquidez y vencimientos. 3) Confirmar politicas de deterioro de cartera.'
      ),
      'INDICE_ENDEUDAMIENTO' => $target(
        60.0,
        'Meta sugerida: mantener apalancamiento total bajo control.',
        'Un techo cercano al 60% reduce riesgo financiero y preserva capacidad de endeudamiento futuro.',
        '1) Reducir deuda onerosa de corto plazo. 2) Capitalizar utilidades segun politica interna. 3) Priorizacion de inversion con retorno superior al costo de deuda.',
        'Referencia prudencial para estructura de capital frente a terceros.',
        '1) Verificar medicion NIIF de obligaciones y arrendamientos. 2) Reperfilamiento de deuda con cronograma soportado. 3) Actualizar revelaciones de riesgo financiero.'
      ),
      'ENDEUDAMIENTO_TOTAL' => $target(
        60.0,
        'Meta sugerida: mantener pasivo total <= 60% del activo.',
        'Controlar pasivo sobre activo evita deterioro de solvencia y presion excesiva sobre flujo de caja.',
        '1) Renegociar condiciones de deuda. 2) Limitar crecimiento de gastos fijos financiados con deuda. 3) Fortalecer capital propio con utilidades retenidas.',
        'Parametro prudencial para comparabilidad con bancos y terceros.',
        '1) Revisar clasificacion NIIF de pasivos financieros. 2) Ajustar politica de provisiones y contingencias. 3) Monitorear covenant financiero trimestral.'
      ),
      'APALANCAMIENTO' => $target(
        $apalancamientoMeta,
        'Meta sugerida para relacion pasivo/patrimonio controlada.',
        'Mantener apalancamiento moderado protege el patrimonio y reduce sensibilidad a tasas de interes.',
        '1) Reducir deuda financiera neta. 2) Reforzar patrimonio via utilidad retenida. 3) Pausar inversiones no estrategicas de alto consumo de deuda.',
        'Parametro prudencial para lectura de riesgo de capital por terceros.',
        '1) Homologar patrimonio NIIF ajustado. 2) Actualizar medicion de deuda financiera. 3) Mantener trazabilidad de ajustes contables.'
      ),
      'COBERTURA_INTERESES' => $target(
        $coberturaInteresesMeta,
        'Meta sugerida de capacidad mínima para cubrir intereses (53052005); excluye gravamen, comisiones y servicios bancarios del denominador.',
        'Cobertura > 2,5x mitiga riesgo de tension de caja y mejora perfil de credito.',
        '1) Mejorar EBITDA operativo. 2) Refinanciar deuda para bajar tasa efectiva. 3) Reducir deuda costosa con excedentes de caja.',
        'Referencia prudencial para evaluacion bancaria de servicio de deuda.',
        '1) Revisar presentacion NIIF de costos financieros. 2) Separar ingresos/gastos no recurrentes. 3) Documentar supuestos de cobertura.'
      ),
      'MARGEN_UTILIDAD_NETA' => $target(
        $margenNetoMeta,
        'Meta sugerida para rentabilidad neta del periodo.',
        'El margen neto objetivo asegura que el crecimiento se traduzca en utilidad real despues de costos, gastos e impuestos.',
        '1) Optimizar estructura de costos. 2) Mejorar mezcla de ingresos de mayor margen. 3) Control estricto de gasto administrativo y financiero.',
        'Referencia de comparabilidad NIIF para resultados del periodo.',
        '1) Depurar partidas no recurrentes. 2) Validar politica tributaria y provisiones. 3) Explicar variaciones relevantes en notas.'
      ),
      'MARGEN_BRUTO' => $target(
        $margenBrutoMeta,
        'Meta sugerida para eficiencia comercial y de costos directos.',
        'El margen bruto mide la capacidad de capturar valor en el negocio antes de gastos operativos.',
        '1) Ajuste de precios por segmento. 2) Renegociar costos directos y contratos. 3) Reducir descuentos no estrategicos.',
        'Referencia de comparabilidad NIIF para eficiencia operativa primaria.',
        '1) Verificar reconocimiento de ingresos y costos NIIF. 2) Separar efectos extraordinarios. 3) Mejorar revelacion de politica de ingresos.'
      ),
      'MARGEN_EBITDA' => $target(
        $margenEbitdaMeta,
        'Meta sugerida de rentabilidad operativa antes de depreciacion e impuestos.',
        'Un EBITDA saludable sostiene inversion, deuda y crecimiento sin comprometer caja.',
        '1) Mejorar productividad operativa. 2) Reducir costos indirectos recurrentes. 3) Priorizar lineas con mayor contribucion.',
        'Referencia de comparabilidad NIIF para rentabilidad operativa recurrente.',
        '1) Homologar conciliacion EBITDA-NIIF. 2) Segregar no recurrentes. 3) Trazar puente PYG -> EBITDA.'
      ),
      'MARGEN_OPERACIONAL' => $target(
        $margenOperacionalMeta,
        'Meta sugerida de eficiencia del negocio despues de gastos operativos.',
        'Evalua la fortaleza del modelo operativo para generar utilidad antes del costo financiero.',
        '1) Mejorar eficiencia administrativa. 2) Reestructurar gastos operativos de bajo impacto. 3) Potenciar ingresos recurrentes rentables.',
        'Referencia NIIF para lectura de desempeno operativo recurrente.',
        '1) Depurar rubros extraordinarios del resultado operativo. 2) Revisar clasificaciones contables. 3) Complementar con notas de variacion.'
      ),
      'ROA' => $target(
        $roaMeta,
        'Meta sugerida de retorno sobre activos.',
        'ROA objetivo confirma que los activos de la empresa generan rentabilidad suficiente en la operacion.',
        '1) Aumentar utilidad operativa. 2) Rotar o vender activos ociosos. 3) Mejorar productividad por activo instalado.',
        'Referencia prudencial de rentabilidad sobre base de activos NIIF.',
        '1) Revisar valuacion y deterioro de activos NIIF. 2) Depurar activos improductivos. 3) Fortalecer revelaciones de gestion de activos.'
      ),
      'ROI' => $target(
        $roiMeta,
        'Meta sugerida de politica interna para retorno sobre inversion.',
        'ROI objetivo asegura que las inversiones superen un rendimiento minimo esperado por la direccion.',
        '1) Priorizacion de proyectos por TIR/ROI. 2) Reducir capex de bajo retorno. 3) Plan de captura de beneficios con hitos trimestrales.',
        'Referencia de presentacion para inversionistas y financiadores.',
        '1) Unificar base de inversion bajo NIIF. 2) Separar resultados no recurrentes. 3) Reportar conciliacion de inversion vs retorno.'
      ),
      'ROI_INV' => $target(
        $roiMeta,
        'Meta sugerida minima para retorno de inversion.',
        'Meta minima para validar que el capital invertido esta generando retorno economico aceptable.',
        '1) Reasignar capital a proyectos de mayor retorno. 2) Corregir desviaciones de presupuesto. 3) Reducir tiempos de maduracion de proyectos.',
        'Referencia NIIF para consistencia de retorno frente a inversion registrada.',
        '1) Validar base de inversion en estados NIIF. 2) Ajustar efectos extraordinarios. 3) Documentar supuestos del indicador.'
      ),
      'ROIC' => $target(
        $roicMeta,
        'Meta sugerida de politica interna: retorno sobre capital invertido.',
        'ROIC por encima del costo de capital es clave para confirmar creacion de valor economico.',
        '1) Incrementar NOPAT sostenible. 2) Optimizar capital invertido (inventarios, cartera, activos improductivos). 3) Exigir retorno minimo por linea de negocio.',
        'Referencia NIIF para evaluar retorno del capital invertido reportado.',
        '1) Validar componentes NIIF del capital invertido. 2) Ajustar no recurrentes en NOPAT. 3) Documentar puente entre gestion y NIIF.'
      ),
      'RETORNO_CAPITAL_INVERTIDO' => $target(
        $roicMeta,
        'Meta sugerida de politica interna: retorno sobre capital invertido.',
        'Mismo criterio de creacion de valor economico sobre capital total comprometido.',
        '1) Mejorar rentabilidad operativa. 2) Reducir capital atrapado en activos de baja productividad. 3) Revisar portafolio de proyectos.',
        'Referencia NIIF para comparabilidad de retorno del capital total.',
        '1) Homologar capital invertido NIIF. 2) Controlar partidas extraordinarias. 3) Explicar variaciones en notas.'
      ),
      'ROE' => $target(
        $roeMeta,
        'Meta sugerida de politica interna para retorno al accionista.',
        'ROE objetivo muestra si el patrimonio genera retorno competitivo frente al riesgo asumido.',
        '1) Mejorar utilidad neta recurrente. 2) Optimizar estructura de capital. 3) Gestionar dividendos segun plan de crecimiento y solvencia.',
        'Referencia NIIF para lectura de rentabilidad del patrimonio.',
        '1) Verificar patrimonio NIIF depurado. 2) Segregar efectos no recurrentes. 3) Soportar politica de distribucion con notas.'
      ),
      'RETORNO_PATRIMONIO' => $target(
        $roeMeta,
        'Meta sugerida de politica interna para retorno al accionista.',
        'Evalua la eficiencia en uso del patrimonio para generar utilidad sostenible.',
        '1) Aumentar margen neto. 2) Mejorar eficiencia operativa. 3) Reducir costos financieros para proteger utilidad.',
        'Referencia NIIF de rentabilidad para terceros.',
        '1) Mantener consistencia de base patrimonial NIIF. 2) Ajustar efectos extraordinarios. 3) Documentar analisis en notas.'
      ),
      'ROCE' => $target(
        $roceMeta,
        'Meta sugerida de politica interna para retorno sobre capital empleado.',
        'ROCE permite medir rendimiento operativo de largo plazo sobre recursos realmente utilizados.',
        '1) Mejorar EBIT. 2) Reducir activos de bajo uso. 3) Ajustar estructura operativa para mayor productividad.',
        'Referencia NIIF para rendimiento operativo del capital empleado.',
        '1) Validar EBIT y capital empleado NIIF. 2) Excluir no recurrentes. 3) Integrar con lectura de ROIC/WACC.'
      ),
      'NOPAT' => $target(
        0.0,
        'Meta base: NOPAT positivo (> 0) para no destruir valor.',
        'NOPAT positivo confirma que la operacion, despues de impuestos, aporta valor economico.',
        '1) Mejorar EBIT operativo. 2) Optimizar tasa efectiva de impuesto dentro del marco legal. 3) Controlar gastos operativos recurrentes.',
        'Referencia NIIF para lectura de utilidad operativa neta de impuestos.',
        '1) Homologar base fiscal/contable. 2) Ajustar partidas extraordinarias. 3) Explicar reconciliacion de impuesto.'
      ),
      'C_NOPAT' => $target(
        0.0,
        'Meta base: NOPAT positivo (> 0) para no destruir valor.',
        'NOPAT componente debe ser positivo para sostener ROIC y EVA.',
        '1) Elevar margen operativo. 2) Revisar estructura de costos. 3) Mejorar eficiencia comercial y de recaudo.',
        'Referencia NIIF de utilidad operativa despues de impuestos.',
        '1) Validar consistencia con estado de resultados NIIF. 2) Revisar impuestos diferidos. 3) Soportar reconciliaciones.'
      ),
      'DIAS_CARTERA' => $target(
        $diasCarteraMeta,
        'Meta sugerida de recaudo segun perfil operativo.',
        'Reducir dias de cartera libera caja y disminuye riesgo de incobrabilidad.',
        '1) Fortalecer gestion de cobro preventivo. 2) Incentivar pronto pago. 3) Escalar cobranza juridica para cartera critica.',
        'Parametro prudencial para riesgo de credito en reportes externos.',
        '1) Revisar deterioro NIIF de cartera. 2) Segmentar antiguedad de saldos. 3) Ajustar politicas de provision.'
      ),
      'ROTACION_CARTERA_DIAS' => $target(
        $rotacionCarteraMeta,
        'Meta sugerida de rotacion anual de cartera (veces).',
        'Mayor rotacion implica conversion mas rapida de ventas en efectivo.',
        '1) Disminuir plazos promedio de cobro. 2) Mejorar calidad de originacion de cartera. 3) Aplicar seguimiento semanal de recaudo.',
        'Referencia NIIF para lectura de eficiencia de cobranza.',
        '1) Validar base de cartera y ventas reconocidas. 2) Controlar castigos y recuperaciones. 3) Documentar metodologia de calculo.'
      ),
      'ROTACION_CARTERA' => $target(
        $rotacionCarteraMeta,
        'Meta sugerida de rotacion anual de cartera (veces).',
        'Mide que tan rapido se recupera la cartera comercial durante el ano.',
        '1) Mejorar politicas de credito. 2) Gestion de cobro por segmentos de riesgo. 3) Reducir excepciones comerciales de plazo.',
        'Referencia NIIF para comparabilidad de eficiencia de cobranza.',
        '1) Homologar definicion de cartera promedio. 2) Depurar saldos extraordinarios. 3) Explicar variaciones relevantes.'
      ),
      'EFECTIVIDAD_RECAUDO_PCT' => $target(
        95.0,
        'Meta sugerida: recaudar al menos 95% de la facturacion del periodo.',
        'Mantener efectividad alta protege liquidez operacional y reduce necesidad de financiacion externa.',
        '1) Seguimiento diario de recaudo. 2) Alertas tempranas de mora. 3) Plan comercial vinculado a recaudo efectivo.',
        'Referencia NIIF para relacion entre ingreso reconocido y recaudo.',
        '1) Conciliar ingresos vs recaudos por periodo. 2) Revisar cortes contables. 3) Fortalecer soportes de conciliacion.'
      ),
      'COBERTURA_RECAUDO_CARTERA_PCT' => $target(
        $coberturaRecaudoMeta,
        'Meta sugerida: recuperar ' . number_format($coberturaRecaudoMeta, 2, ',', '.') . 'x del saldo de cartera en el periodo.',
        'Mide capacidad de recuperar cartera acumulada y sostener ciclo de caja.',
        '1) Concentrar gestion en tramos de mayor antiguedad. 2) Acuerdos de pago con seguimiento estricto. 3) Normalizar cartera en disputa.',
        'Referencia prudencial para exposicion de cartera.',
        '1) Revisar politicas de deterioro NIIF. 2) Segmentar cartera por riesgo. 3) Divulgar supuestos de recuperacion.'
      ),
      'SALDO_CARTERA_SOBRE_FACTURACION_PCT' => $target(
        $saldoCarteraSobreFacturacionMeta,
        'Meta sugerida: mantener el saldo de cartera controlado frente a la facturacion.',
        'Un saldo de cartera desproporcionado frente a facturacion anticipa tension de caja y mayor riesgo de mora.',
        '1) Endurecer criterios de credito. 2) Programas de normalizacion de cartera. 3) Priorizacion de recaudo en clientes de alto saldo.',
        'Referencia prudencial para analisis de riesgo de cartera.',
        '1) Conciliar antiguedad de cartera NIIF. 2) Revisar provisiones por segmento. 3) Ajustar politicas de reconocimiento de ingresos.'
      ),
      'DIAS_PROVEEDORES' => $target(
        60.0,
        'Meta sugerida de ciclo de pago sostenible.',
        'Un plazo de pago cercano a 60 dias equilibra liquidez y relacion comercial con proveedores.',
        '1) Negociar terminos de pago por volumen. 2) Priorizar pagos segun impacto operativo. 3) Evitar mora que genere sobrecostos o bloqueos.',
        'Referencia prudencial de gestion de pasivos operativos.',
        '1) Revisar vencimientos NIIF de cuentas por pagar. 2) Documentar acuerdos comerciales. 3) Controlar provisiones por intereses/mora.'
      ),
      'DIAS_PROVEEDC' => $target(
        60.0,
        'Meta sugerida de ciclo de pago sostenible.',
        'Alias de dias de proveedores para mantener criterio unico de politica.',
        '1) Estandarizar codigos de indicador. 2) Consolidar lectura por grupo proveedor. 3) Ajustar calendario de pagos.',
        'Referencia prudencial para consistencia de reporte externo.',
        '1) Homologar alias NIIF/gerencial. 2) Conciliar cuentas por pagar. 3) Validar periodicidad del corte.'
      ),
      'CAPITAL_TRABAJO_VALOR' => $target(
        0.0,
        'Meta base: capital de trabajo positivo.',
        'Capital de trabajo positivo reduce riesgo de iliquidez operativa y dependencia de deuda de corto plazo.',
        '1) Mejorar razon corriente. 2) Reducir dias de cartera. 3) Extender plazo de proveedores sin deteriorar relacion comercial.',
        'Referencia prudencial de liquidez neta en estados financieros.',
        '1) Revisar clasificaciones corrientes/no corrientes NIIF. 2) Conciliar cuentas operativas. 3) Fortalecer notas de capital de trabajo.'
      ),
      'FLUJO_CAJA_OPERATIVO' => $target(
        0.0,
        'Meta sugerida: mantener flujo de caja operativo positivo (> 0).',
        'Flujo operativo positivo asegura sostenibilidad de la operacion sin depender de financiacion externa recurrente.',
        '1) Acelerar recaudo. 2) Priorizar gastos de alto impacto y diferir no estrategicos. 3) Revisar politicas de anticipos y pagos.',
        'Referencia prudencial para lectura de caja operativa.',
        '1) Conciliar metodo de flujo NIIF. 2) Separar flujos no operativos. 3) Sustentar variaciones en notas.'
      ),
      'C_FLUJO_CAJA_OPERATIVO' => $target(
        0.0,
        'Meta sugerida: mantener flujo de caja operativo positivo (> 0).',
        'Componente de caja operativa debe sostener liquidez diaria del negocio.',
        '1) Mejorar recaudo neto. 2) Ajustar calendario de pagos. 3) Reducir salidas operativas no prioritarias.',
        'Referencia NIIF de caja operativa para terceros.',
        '1) Validar clasificacion de flujos NIIF. 2) Conciliar con estado de flujo. 3) Explicar desviaciones de periodo.'
      ),
      'ROTACION_ACTIVOS' => $target(
        $rotacionActivosMeta,
        'Meta sugerida de eficiencia en uso de activos.',
        'Mayor rotacion de activos indica mejor aprovechamiento de la base instalada.',
        '1) Incrementar ingresos sin ampliar activos improductivos. 2) Desinvertir activos ociosos. 3) Elevar productividad comercial y operativa.',
        'Referencia NIIF para eficiencia de activos reportados.',
        '1) Depurar base de activos NIIF. 2) Revisar deterioros y bajas. 3) Documentar cambios de capacidad instalada.'
      ),
    ];

    // Alias de codigos para mantener consistencia cuando cambian nombres tecnicos.
    $targets['MARGEN_NETO'] = $targets['MARGEN_UTILIDAD_NETA'];
    foreach ($targets as $code => &$definition) {
      $definition['alternativas_justificacion'] = $this->buildAlternativesRationale(
        (string)$code,
        (string)($definition['alternativas'] ?? ''),
        (string)($definition['justificacion'] ?? ''),
        $profile
      );
      $execution = $this->buildAlternativesExecutionPlan((string)$code, $profile);
      $definition['prioridad'] = (string)($execution['prioridad'] ?? 'Media');
      $definition['horizonte_dias'] = array_key_exists('horizonte_dias', $execution) && $execution['horizonte_dias'] !== null
        ? (int)$execution['horizonte_dias']
        : 90;
    }
    unset($definition);

    return $targets;
  }

  private function buildAlternativesExecutionPlan(string $code, string $profile): array
  {
    $scope = strtoupper(trim($code));
    $isGerencial = $profile === 'gerencial';

    $liquidityImmediate = [
      'FLUJO_CAJA_OPERATIVO',
      'C_FLUJO_CAJA_OPERATIVO',
      'DIAS_CARTERA',
      'EFECTIVIDAD_RECAUDO_PCT',
      'RAZON_CORRIENTE',
      'CAPITAL_TRABAJO_VALOR',
    ];
    if (in_array($scope, $liquidityImmediate, true)) {
      return [
        'prioridad' => $isGerencial ? 'Alta' : 'Media',
        'horizonte_dias' => $isGerencial ? 30 : 90,
      ];
    }

    if (
      str_contains($scope, 'CARTERA')
      || str_contains($scope, 'COBERTURA_RECAUDO')
      || str_contains($scope, 'SALDO_CARTERA')
      || str_contains($scope, 'DIAS_PROVEED')
      || str_contains($scope, 'ROTACION_CARTERA')
    ) {
      return [
        'prioridad' => $isGerencial ? 'Alta' : 'Media',
        'horizonte_dias' => 90,
      ];
    }

    if (
      str_contains($scope, 'ENDEUD')
      || str_contains($scope, 'APALANC')
      || str_contains($scope, 'COBERTURA_INTERESES')
    ) {
      return [
        'prioridad' => $isGerencial ? 'Alta' : 'Media',
        'horizonte_dias' => 180,
      ];
    }

    if (
      str_contains($scope, 'MARGEN')
      || str_contains($scope, 'ROI')
      || str_contains($scope, 'ROA')
      || str_contains($scope, 'ROE')
      || str_contains($scope, 'ROIC')
      || str_contains($scope, 'ROCE')
      || str_contains($scope, 'NOPAT')
      || str_contains($scope, 'ROTACION_ACTIVOS')
    ) {
      return [
        'prioridad' => $isGerencial ? 'Alta' : 'Media',
        'horizonte_dias' => $isGerencial ? 90 : 180,
      ];
    }

    return [
      'prioridad' => $isGerencial ? 'Media' : 'Baja',
      'horizonte_dias' => $isGerencial ? 90 : 180,
    ];
  }

  private function suggestedPlanDueDate(?int $horizonDays): ?string
  {
    if ($horizonDays === null || $horizonDays <= 0) {
      return null;
    }
    $safeDays = max(1, min(3650, $horizonDays));
    $timestamp = strtotime('+' . $safeDays . ' days');
    if ($timestamp === false) {
      return null;
    }
    return date('Y-m-d', $timestamp);
  }

  private function buildAlternativesRationale(string $code, string $alternatives, string $thesis, string $profile): string
  {
    $alt = trim($alternatives);
    if ($alt === '') {
      return '';
    }

    $scope = strtoupper(trim($code));
    $profileLabel = $profile === 'gerencial' ? 'Gerencial' : 'NIIF';
    $focus = 'sostener disciplina financiera y trazabilidad de decisiones';
    $impact = 'mejora gradual del indicador y menor riesgo de desviacion';
    $risk = 'la meta pierde credibilidad y el semaforo se vuelve reactivo';

    if (
      str_contains($scope, 'RAZON_CORRIENTE')
      || str_contains($scope, 'CAPITAL_TRABAJO')
      || str_contains($scope, 'FLUJO_CAJA')
      || str_contains($scope, 'CARTERA')
      || str_contains($scope, 'DIAS_')
    ) {
      $focus = 'liquidez, rotacion de caja y control del ciclo operativo';
      $impact = 'liberacion de caja operativa, menor tension de pagos y menor riesgo de cartera';
      $risk = 'presion de caja, mayor dependencia de deuda de corto plazo y deterioro del recaudo';
    } elseif (
      str_contains($scope, 'ENDEUD')
      || str_contains($scope, 'APALANC')
      || str_contains($scope, 'COBERTURA_INTERESES')
    ) {
      $focus = 'solvencia, apalancamiento sostenible y cobertura del costo financiero';
      $impact = 'menor riesgo financiero, mejor perfil de credito y mayor margen de maniobra';
      $risk = 'incremento de riesgo de incumplimiento financiero y costo de deuda mas alto';
    } elseif (
      str_contains($scope, 'MARGEN')
      || str_contains($scope, 'ROI')
      || str_contains($scope, 'ROA')
      || str_contains($scope, 'ROE')
      || str_contains($scope, 'ROIC')
      || str_contains($scope, 'ROCE')
      || str_contains($scope, 'NOPAT')
      || str_contains($scope, 'ROTACION_ACTIVOS')
    ) {
      $focus = 'rentabilidad recurrente, productividad del capital y generacion de valor';
      $impact = 'mejor retorno sobre activos/capital y mayor capacidad de reinversion';
      $risk = 'crecimiento sin valor economico y menor capacidad de financiacion futura';
    }

    $thesisText = trim($thesis) !== '' ? trim($thesis) : 'sostener una politica financiera consistente';

    return 'Criterio de seleccion (' . $profileLabel . '): priorizar alternativas por impacto en ' . $focus . '. '
      . 'Justificacion tecnica: ' . $thesisText . '. '
      . 'Impacto esperado: ' . $impact . '. '
      . 'Riesgo de no ejecutar: ' . $risk . '. '
      . 'Gobierno recomendado: definir responsable, fecha de corte y meta intermedia trimestral por alternativa.';
  }

  public function applyRecommendedTargets(int $areaId, int $year, string $mode, array $rows, string $incomeProfile, bool $overwrite = false): int
  {
    $normalizedIncomeProfile = strtolower(trim($incomeProfile)) === 'gerencial' ? 'gerencial' : 'niif';
    $recommended = $this->recommendedTargets($normalizedIncomeProfile);
    if ($recommended === []) {
      return 0;
    }
    $existing = $this->repository->indicatorTargets($areaId, $year, $mode, $normalizedIncomeProfile);
    $applied = 0;

    foreach ($rows as $row) {
      if (!is_array($row)) {
        continue;
      }
      $code = strtoupper(trim((string)($row['codigo'] ?? '')));
      if ($code === '' || !isset($recommended[$code])) {
        continue;
      }
      if (!$overwrite && isset($existing[$code]) && array_key_exists('meta', (array)$existing[$code]) && $existing[$code]['meta'] !== null) {
        continue;
      }

      $meta = (float)($recommended[$code]['meta'] ?? 0.0);
      $obs = trim((string)($recommended[$code]['observacion'] ?? ''));
      $annualValue = array_key_exists('anual', $row) && $row['anual'] !== null && is_numeric((string)$row['anual'])
        ? (float)$row['anual']
        : null;
      $previousSnapshot = isset($existing[$code]['result_snapshot']) && $existing[$code]['result_snapshot'] !== null && is_numeric((string)$existing[$code]['result_snapshot'])
        ? (float)$existing[$code]['result_snapshot']
        : null;
      $direction = $this->inferIndicatorDirection(
        $code,
        trim((string)($row['categoria'] ?? '')),
        trim((string)($row['nombre'] ?? ''))
      );
      $trend = $this->computeResultTrend($previousSnapshot, $annualValue, $direction);
      $recommendedHorizonDays = isset($recommended[$code]['horizonte_dias']) && is_numeric((string)$recommended[$code]['horizonte_dias'])
        ? (int)$recommended[$code]['horizonte_dias']
        : null;
      $existingPlanOwner = trim((string)($existing[$code]['plan_owner'] ?? ''));
      $existingPlanDueDate = trim((string)($existing[$code]['plan_due_date'] ?? ''));
      $existingPlanProgress = array_key_exists('plan_progress_pct', (array)($existing[$code] ?? [])) && $existing[$code]['plan_progress_pct'] !== null && is_numeric((string)$existing[$code]['plan_progress_pct'])
        ? (float)$existing[$code]['plan_progress_pct']
        : 0.0;
      $planOwner = $existingPlanOwner !== '' ? $existingPlanOwner : 'Pendiente definir';
      $planDueDate = $existingPlanDueDate !== '' ? $existingPlanDueDate : $this->suggestedPlanDueDate($recommendedHorizonDays);
      $planProgress = $existingPlanProgress;
      $this->repository->saveIndicatorTarget(
        $areaId,
        $year,
        $mode,
        $code,
        $meta,
        $obs,
        $normalizedIncomeProfile,
        'sugerida_perfil',
        'Sistema',
        $annualValue,
        $trend,
        null,
        $planOwner,
        $planDueDate,
        $planProgress
      );
      $applied++;
    }

    return $applied;
  }

  public function buildFormulaBuilderContext(int $areaId, int $year, array $rows, string $selectedCode = ''): array
  {
    $selected = strtoupper(trim($selectedCode));
    if ($selected === '' && $rows !== []) {
      $selected = (string)($rows[0]['codigo'] ?? '');
    }

    $accounts = $this->repository->availableAuxAccounts($areaId, $year);
    $variables = $this->repository->availableFormulaVariables($areaId, $selected);
    $constants = $this->defaultFormulaConstants();
    $accounts = array_merge($variables, $constants, $accounts);
    $terms = $selected !== '' ? $this->repository->indicatorFormulaTerms($areaId, $selected) : [];

    if ($terms === []) {
      $terms[] = [
        'operador' => '',
        'cuenta_aux' => '',
        'source_type' => 'account',
        'nombre' => '',
      ];
    }

    return [
      'selected_indicator_code' => $selected,
      'accounts' => $accounts,
      'terms' => $terms,
    ];
  }

  private function defaultFormulaConstants(): array
  {
    $values = ['30', '90', '180', '360', '365'];
    $out = [];
    foreach ($values as $value) {
      $out[] = [
        'cuenta_mayor' => '',
        'cuenta_aux' => $value,
        'term_value' => 'CONST:' . $value,
        'source_type' => 'constant',
        'nombre' => 'Constante ' . $value,
        'clasificacion' => 'Constante',
      ];
    }
    return $out;
  }

  public function saveIndicatorFormula(int $areaId, string $indicatorCode, array $payload): array
  {
    $operators = is_array($payload['term_operator'] ?? null) ? (array)$payload['term_operator'] : [];
    $accounts = is_array($payload['term_account'] ?? null) ? (array)$payload['term_account'] : [];
    $names = is_array($payload['term_name'] ?? null) ? (array)$payload['term_name'] : [];

    $count = max(count($operators), count($accounts), count($names));
    $terms = [];
    for ($i = 0; $i < $count; $i++) {
      $terms[] = [
        'operador' => (string)($operators[$i] ?? '+'),
        'cuenta_aux' => (string)($accounts[$i] ?? ''),
        'nombre' => (string)($names[$i] ?? ''),
      ];
    }

    return $this->repository->saveIndicatorFormulaTerms($areaId, $indicatorCode, $terms);
  }

  public function createFormulaVariable(int $areaId, string $code, string $name): string
  {
    return $this->repository->createFormulaVariable($areaId, $code, $name);
  }

  public function ensureEssentialInmobiliariaIndicators(int $areaId): array
  {
    return $this->repository->ensureEssentialInmobiliariaIndicators($areaId);
  }

  public function saveIndicatorTarget(
    int $areaId,
    int $year,
    string $mode,
    string $indicatorCode,
    float $targetValue,
    string $notes = '',
    string $incomeProfile = 'niif',
    string $targetSource = 'usuario',
    string $modifiedBy = 'Usuario',
    ?float $thresholdPct = null,
    string $planOwner = '',
    ?string $planDueDate = null,
    ?float $planProgressPct = null
  ): void
  {
    $normalizedIncomeProfile = strtolower(trim($incomeProfile)) === 'gerencial' ? 'gerencial' : 'niif';
    $snapshotIncomeProfile = 'niif';
    $normalizedSource = $this->normalizeTargetSource($targetSource);
    $normalizedActor = $this->normalizeModifiedBy($modifiedBy);
    $normalizedPlanOwner = $this->normalizePlanOwner($planOwner);
    $normalizedPlanDueDate = $this->normalizePlanDueDate($planDueDate);
    $normalizedPlanProgress = $this->normalizePlanProgress($planProgressPct);
    $safeCode = strtoupper(trim($indicatorCode));
    $safeCode = preg_replace('/[^A-Z0-9_]/', '', $safeCode) ?? '';

    $currentAnnual = $this->resolveIndicatorAnnualValue($areaId, $year, $mode, $safeCode, $snapshotIncomeProfile);
    $existing = $this->repository->indicatorTargets($areaId, $year, $mode, $normalizedIncomeProfile);
    $previousSnapshot = isset($existing[$safeCode]['result_snapshot']) && $existing[$safeCode]['result_snapshot'] !== null && is_numeric((string)$existing[$safeCode]['result_snapshot'])
      ? (float)$existing[$safeCode]['result_snapshot']
      : null;
    $direction = $this->inferIndicatorDirection($safeCode);
    $trend = $this->computeResultTrend($previousSnapshot, $currentAnnual, $direction);

    $this->repository->saveIndicatorTarget(
      $areaId,
      $year,
      $mode,
      $safeCode,
      $targetValue,
      $notes,
      $normalizedIncomeProfile,
      $normalizedSource,
      $normalizedActor,
      $currentAnnual,
      $trend,
      $thresholdPct,
      $normalizedPlanOwner,
      $normalizedPlanDueDate,
      $normalizedPlanProgress
    );
  }

  private function normalizeTargetSource(string $targetSource): string
  {
    $normalized = strtolower(trim($targetSource));
    return match ($normalized) {
      'sugerida_perfil', 'sugerida', 'sistema' => 'sugerida_perfil',
      default => 'usuario',
    };
  }

  private function normalizeModifiedBy(string $modifiedBy): string
  {
    $value = substr(trim($modifiedBy), 0, 120);
    return $value !== '' ? $value : 'Usuario';
  }

  private function normalizePlanOwner(string $planOwner): string
  {
    return substr(trim($planOwner), 0, 120);
  }

  private function normalizePlanDueDate(?string $planDueDate): ?string
  {
    $value = trim((string)$planDueDate);
    if ($value === '') {
      return null;
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
      return null;
    }
    $parts = explode('-', $value);
    if (count($parts) !== 3) {
      return null;
    }
    $year = (int)$parts[0];
    $month = (int)$parts[1];
    $day = (int)$parts[2];
    if (!checkdate($month, $day, $year)) {
      return null;
    }
    return sprintf('%04d-%02d-%02d', $year, $month, $day);
  }

  private function normalizePlanProgress(?float $progress): float
  {
    if ($progress === null || !is_finite($progress)) {
      return 0.0;
    }
    $value = (float)$progress;
    if ($value < 0) {
      $value = 0.0;
    } elseif ($value > 100) {
      $value = 100.0;
    }
    return round($value, 2);
  }

  private function inferIndicatorDirection(string $code, string $category = '', string $name = ''): string
  {
    $reading=IndicatorGoalReadingService::describe($code);
    if($reading['type']==='max')return 'lower_is_better';
    if($reading['type']==='min')return 'higher_is_better';
    if(strtoupper(trim($code))==='COBERTURA_INTERESES')return 'higher_is_better';
    $scope = strtolower(trim($code . ' ' . $category . ' ' . $name));
    if (
      str_contains($scope, 'endeud')
      || str_contains($scope, 'dias')
      || str_contains($scope, 'cartera')
      || str_contains($scope, 'mora')
      || str_contains($scope, 'saldo cartera')
    ) {
      return 'lower_is_better';
    }
    return 'higher_is_better';
  }

  private function computeResultTrend(?float $previousSnapshot, ?float $currentAnnual, string $direction): string
  {
    if ($currentAnnual === null) {
      return 'sin_dato';
    }
    if ($previousSnapshot === null) {
      return 'sin_base';
    }
    if (abs($currentAnnual - $previousSnapshot) <= 0.000001) {
      return 'igual';
    }

    if ($direction === 'lower_is_better') {
      return $currentAnnual < $previousSnapshot ? 'mejor' : 'peor';
    }
    return $currentAnnual > $previousSnapshot ? 'mejor' : 'peor';
  }

  private function resolveIndicatorAnnualValue(int $areaId, int $year, string $mode, string $indicatorCode, string $incomeProfile): ?float
  {
    $safeCode = strtoupper(trim($indicatorCode));
    if ($safeCode === '' || $areaId <= 0 || $year <= 0) {
      return null;
    }

    $report = $this->buildIndicatorsReport($areaId, $year, $mode, $safeCode, $incomeProfile);
    $rows = isset($report['rows']) && is_array($report['rows']) ? $report['rows'] : [];
    foreach ($rows as $row) {
      if (!is_array($row)) {
        continue;
      }
      $code = strtoupper(trim((string)($row['codigo'] ?? '')));
      if ($code !== $safeCode) {
        continue;
      }
      if (!array_key_exists('anual', $row) || $row['anual'] === null || !is_numeric((string)$row['anual'])) {
        return null;
      }
      return (float)$row['anual'];
    }
    return null;
  }

  private function resolveIndicatorFormula(string $code, string $formulaText): string
  {
    $key = strtoupper(trim($code));
    $formula = strtoupper(trim($formulaText));
    if ($key === 'DIAS_PROVEEDORES' && $formula !== '') {
      $formula = str_replace('365', '360', $formula);
      $formula = str_replace('COSTOS_OPERACIONALES', 'C_GASTOS_OPERATIVOS', $formula);
    }
    $fallback = [
      'RAZON_CORRIENTE' => 'ACTIVO_CORRIENTE / PASIVO_CORRIENTE',
      'INDICE_ENDEUDAMIENTO' => '(C_PASIVOS_TOTALES / C_ACTIVOS_TOTALES) * 100',
      'ENDEUDAMIENTO_TOTAL' => '(C_PASIVOS_TOTALES / C_ACTIVOS_TOTALES) * 100',
      'CAPITAL_TRABAJO' => 'C_ACTIVO_CORRIENTE - C_PASIVO_CORRIENTE',
      'C_CAPITAL_TRABAJO' => 'C_ACTIVO_CORRIENTE - C_PASIVO_CORRIENTE',
      'CAPITAL_TRABAJO_VALOR' => 'C_ACTIVO_CORRIENTE - C_PASIVO_CORRIENTE',
      'MARGEN_UTILIDAD_NETA' => '(C_UTILIDAD_NETA / C_INGRESOS_TOTALES) * 100',
      'ROI' => '(C_GANANCIA_NETA / C_INVERSION_TOTAL) * 100',
      'ROI_INV' => '(C_GANANCIA_NETA / C_INVERSION_TOTAL) * 100',
      'ROIC' => '(C_NOPAT / C_INVERSION_TOTAL) * 100',
      'RETORNO_CAPITAL_INVERTIDO' => '(C_NOPAT / C_INVERSION_TOTAL) * 100',
      'ROE' => '(C_UTILIDAD_NETA / C_PATRIMONIO_TOTAL) * 100',
      'RETORNO_PATRIMONIO' => '(C_UTILIDAD_NETA / C_PATRIMONIO_TOTAL) * 100',
      'ROCE' => '(C_EBIT / (C_ACTIVOS_TOTALES - C_PASIVO_CORRIENTE)) * 100',
      'ROA' => '(C_UTILIDAD_NETA / C_ACTIVOS_TOTALES) * 100',
      'NOPAT' => 'C_EBIT * (1 - C_TASA_IMPUESTO_EFECTIVA)',
      'C_NOPAT' => 'C_EBIT * (1 - C_TASA_IMPUESTO_EFECTIVA)',
      'DIAS_CARTERA' => '(C_CARTERA_CLIENTES / C_INGRESOS_OPERATIVOS) * 360',
      'ROTACION_CARTERA_DIAS' => 'C_INGRESOS_OPERATIVOS / C_CARTERA_CLIENTES',
      'FLUJO_CAJA_OPERATIVO' => 'C_INGRESOS_OPERATIVOS - C_GASTOS_OPERATIVOS',
      'EFECTIVIDAD_RECAUDO_PCT' => '(RECAUDOS_TOTALES / FACTURACION_TOTAL) * 100',
      'COBERTURA_RECAUDO_CARTERA_PCT' => '(RECAUDOS_TOTALES / SALDO_CARTERA_FIN_MES)',
      'SALDO_CARTERA_SOBRE_FACTURACION_PCT' => '(SALDO_CARTERA_FIN_MES / FACTURACION_TOTAL) * 100',
      'ACTIVO_TOTAL' => 'C_ACTIVOS_TOTALES',
      'ACTIVO_CORRIENTE' => 'C_ACTIVO_CORRIENTE',
      'ACTIVO_NO_CORRIENTE' => 'C_ACTIVO_NO_CORRIENTE',
      'PASIVO_TOTAL' => 'C_PASIVOS_TOTALES',
      'PASIVO_CORRIENTE' => 'C_PASIVO_CORRIENTE',
      'PASIVO_NO_CORRIENTE' => 'C_PASIVO_NO_CORRIENTE',
      'PATRIMONIO' => 'C_PATRIMONIO_TOTAL',
      'PASIVO_PATRIMONIO' => 'C_PASIVO_PATRIMONIO',
      'INGRESOS_TOTALES' => 'C_INGRESOS_TOTALES',
      'INGRESOS_OPERATIVOS' => 'C_INGRESOS_OPERATIVOS',
      'GANANCIA_NETA' => 'C_GANANCIA_NETA',
      'UTILIDAD_NETA' => 'C_UTILIDAD_NETA',
      'INVERSION_TOTAL' => 'C_INVERSION_TOTAL',
      'CUENTAS_POR_COBRAR' => 'C_CARTERA_CLIENTES',
      'CUENTAS_POR_PAGAR' => 'C_CUENTAS_POR_PAGAR',
      'INVENTARIOS' => 'C_INVENTARIOS',
    ];

    if ($formula === '') {
      return isset($fallback[$key]) ? $fallback[$key] : '';
    }

    // Si la formula guardada es solo un alias tecnico (ej: CAPITAL_TRABAJO o C_NOPAT),
    // la expandimos para mostrar una expresion completa en academia y auditoria.
    if (preg_match('/^\(?\s*([A-Z_][A-Z0-9_]*)\s*\)?$/', $formula, $matches) === 1) {
      $alias = strtoupper(trim((string)($matches[1] ?? '')));
      if ($alias !== '' && isset($fallback[$alias])) {
        return $fallback[$alias];
      }
    }

    // Si llega en formato de razon y el indicador es de margen/ratio porcentual,
    // mostrarlo en escala porcentaje para evitar lectura 0-1 como si fuera 0-100.
    if (
      str_contains($formula, '/')
      && !str_contains($formula, '*100')
      && !str_contains($formula, '* 100')
      && (
        str_starts_with($key, 'MARGEN_')
        || str_contains($key, 'PORC')
        || str_contains($key, '_PCT')
      )
    ) {
      return '((' . $formula . ') * 100)';
    }

    return $formula;
  }

  public function applyDefaultThresholds(int $areaId, int $year, string $mode, array $rows, string $incomeProfile, bool $overwrite = false): int
  {
    $normalizedIncomeProfile = strtolower(trim($incomeProfile)) === 'gerencial' ? 'gerencial' : 'niif';
    $existing = $this->repository->indicatorTargets($areaId, $year, $mode, $normalizedIncomeProfile);
    $applied = 0;

    foreach ($rows as $row) {
      if (!is_array($row)) {
        continue;
      }
      $code = strtoupper(trim((string)($row['codigo'] ?? '')));
      if ($code === '') {
        continue;
      }
      $currentTarget = isset($existing[$code]) && is_array($existing[$code]) ? (array)$existing[$code] : [];
      $currentThreshold = array_key_exists('umbral_pct', $currentTarget) && $currentTarget['umbral_pct'] !== null && is_numeric((string)$currentTarget['umbral_pct'])
        ? (float)$currentTarget['umbral_pct']
        : null;
      if (!$overwrite && $currentThreshold !== null) {
        continue;
      }

      $metaFromTarget = array_key_exists('meta', $currentTarget) && $currentTarget['meta'] !== null && is_numeric((string)$currentTarget['meta'])
        ? (float)$currentTarget['meta']
        : null;
      $metaFromRow = array_key_exists('meta', $row) && $row['meta'] !== null && is_numeric((string)$row['meta'])
        ? (float)$row['meta']
        : null;
      $metaSuggested = array_key_exists('meta_recomendada', $row) && $row['meta_recomendada'] !== null && is_numeric((string)$row['meta_recomendada'])
        ? (float)$row['meta_recomendada']
        : null;
      $meta = $metaFromTarget ?? $metaFromRow ?? $metaSuggested;
      if ($meta === null) {
        continue;
      }

      $direction = $this->resolveIndicatorDirection($row);
      $thresholdPct = $this->resolveIndicatorTolerancePct($code, $direction);
      $annualValue = array_key_exists('anual', $row) && $row['anual'] !== null && is_numeric((string)$row['anual'])
        ? (float)$row['anual']
        : null;
      $previousSnapshot = array_key_exists('result_snapshot', $currentTarget) && $currentTarget['result_snapshot'] !== null && is_numeric((string)$currentTarget['result_snapshot'])
        ? (float)$currentTarget['result_snapshot']
        : null;
      $trend = $this->computeResultTrend($previousSnapshot, $annualValue, $direction);

      $notes = trim((string)($currentTarget['observacion'] ?? ''));
      if ($notes === '') {
        $notes = trim((string)($row['meta_observacion'] ?? ''));
      }
      $targetSource = trim((string)($currentTarget['source'] ?? ''));
      if ($targetSource === '') {
        $targetSource = $metaFromTarget !== null || $metaFromRow !== null ? 'usuario' : 'sugerida_perfil';
      }
      $planOwner = trim((string)($currentTarget['plan_owner'] ?? ''));
      if ($planOwner === '') {
        $planOwner = 'Pendiente definir';
      }
      $planDueDate = trim((string)($currentTarget['plan_due_date'] ?? ''));
      $planProgress = array_key_exists('plan_progress_pct', $currentTarget) && $currentTarget['plan_progress_pct'] !== null && is_numeric((string)$currentTarget['plan_progress_pct'])
        ? (float)$currentTarget['plan_progress_pct']
        : 0.0;

      $this->repository->saveIndicatorTarget(
        $areaId,
        $year,
        $mode,
        $code,
        $meta,
        $notes,
        $normalizedIncomeProfile,
        $targetSource,
        'Sistema',
        $annualValue,
        $trend,
        $thresholdPct,
        $planOwner,
        $planDueDate !== '' ? $planDueDate : null,
        $planProgress
      );
      $applied++;
    }

    return $applied;
  }

  private function buildIndicatorCalculationRows(array $rows, array $dataset): array
  {
    $componentsByCode = isset($dataset['components']) && is_array($dataset['components']) ? (array)$dataset['components'] : [];
    $mappingsByComponent = isset($dataset['mappings']) && is_array($dataset['mappings']) ? (array)$dataset['mappings'] : [];

    $out = [];
    $inventoryRelatedCount = 0;

    foreach ($rows as $row) {
      $indicatorCode = strtoupper(trim((string)($row['codigo'] ?? '')));
      $indicatorName = trim((string)($row['nombre'] ?? ''));
      $indicatorFormula = strtoupper(trim((string)($row['formula'] ?? '')));
      if ($indicatorCode === '') {
        continue;
      }

      $componentCodes = [];
      $stack = [];
      $this->collectReferencedComponents($indicatorFormula, $componentsByCode, $componentCodes, $stack);

      $bySource = [
        'balance' => [],
        'resultado' => [],
      ];

      foreach (array_keys($componentCodes) as $componentCode) {
        $component = (array)($componentsByCode[$componentCode] ?? []);
        $componentId = (int)($component['id'] ?? 0);
        $componentName = trim((string)($component['nombre'] ?? $componentCode));
        $defaultSource = strtolower(trim((string)($component['seccion'] ?? 'resultado')));
        $defaultSource = $defaultSource === 'balance' ? 'balance' : 'resultado';
        $componentMappings = ($componentId > 0 && isset($mappingsByComponent[$componentId]) && is_array($mappingsByComponent[$componentId]))
          ? (array)$mappingsByComponent[$componentId]
          : [];

        foreach ($componentMappings as $mapping) {
          $mappingSource = strtolower(trim((string)($mapping['fuente'] ?? $defaultSource)));
          $source = $mappingSource === 'balance' ? 'balance' : 'resultado';
          $accountCode = substr(preg_replace('/\D+/', '', (string)($mapping['cuenta_codigo'] ?? '')) ?? '', 0, 12);
          if ($accountCode === '') {
            continue;
          }
          $matchMode = strtolower(trim((string)($mapping['match_mode'] ?? 'exact')));
          $matchMode = $matchMode === 'prefix' ? 'prefix' : 'exact';
          $sign = ((int)($mapping['signo'] ?? 1)) < 0 ? -1 : 1;
          $key = implode('|', [$accountCode, $matchMode, (string)$sign, $source]);
          if (!isset($bySource[$source][$key])) {
            $bySource[$source][$key] = [
              'cuenta_codigo' => $accountCode,
              'match_mode' => $matchMode,
              'signo' => $sign,
              'componentes' => [$componentCode],
              'componentes_nombre' => [$componentName],
            ];
            continue;
          }
          if (!in_array($componentCode, $bySource[$source][$key]['componentes'], true)) {
            $bySource[$source][$key]['componentes'][] = $componentCode;
          }
          if (!in_array($componentName, $bySource[$source][$key]['componentes_nombre'], true)) {
            $bySource[$source][$key]['componentes_nombre'][] = $componentName;
          }
        }
      }

      $balanceAccounts = array_values($bySource['balance']);
      $resultAccounts = array_values($bySource['resultado']);
      usort($balanceAccounts, static fn(array $a, array $b): int => strcmp((string)($a['cuenta_codigo'] ?? ''), (string)($b['cuenta_codigo'] ?? '')));
      usort($resultAccounts, static fn(array $a, array $b): int => strcmp((string)($a['cuenta_codigo'] ?? ''), (string)($b['cuenta_codigo'] ?? '')));

      $inventoryRelated = $this->isInventoryRelatedIndicator(
        $indicatorCode,
        $indicatorName,
        $indicatorFormula,
        array_keys($componentCodes),
        array_merge($balanceAccounts, $resultAccounts)
      );
      if ($inventoryRelated) {
        $inventoryRelatedCount++;
      }

      $isCoreKeyword = $this->containsAnyKeyword(
        strtoupper($indicatorCode . ' ' . $indicatorName),
        ['ROI', 'MARGEN', 'ENDEUD', 'CARTERA', 'FLUJO', 'LIQUIDEZ', 'SOLVENCIA', 'COBRO']
      );

      $out[] = [
        'codigo' => $indicatorCode,
        'nombre' => $indicatorName,
        'anual' => $row['anual'] ?? null,
        'formula' => $indicatorFormula,
        'componentes' => array_keys($componentCodes),
        'cuentas_balance' => $balanceAccounts,
        'cuentas_resultado' => $resultAccounts,
        'balance_count' => count($balanceAccounts),
        'resultado_count' => count($resultAccounts),
        'inventory_related' => $inventoryRelated,
        'is_core_keyword' => $isCoreKeyword,
      ];
    }

    usort($out, static function (array $a, array $b): int {
      $aCore = (bool)($a['is_core_keyword'] ?? false);
      $bCore = (bool)($b['is_core_keyword'] ?? false);
      if ($aCore !== $bCore) {
        return $aCore ? -1 : 1;
      }
      return strcmp((string)($a['codigo'] ?? ''), (string)($b['codigo'] ?? ''));
    });

    return [$out, $inventoryRelatedCount];
  }

  private function buildComponentChecklist(array $rows, array $dataset, array $componentAnnual, array $resultAnnualSource = [], array $balanceAnnualSource = []): array
  {
    $componentsByCode = isset($dataset['components']) && is_array($dataset['components']) ? (array)$dataset['components'] : [];
    $mappingsByComponent = isset($dataset['mappings']) && is_array($dataset['mappings']) ? (array)$dataset['mappings'] : [];

    $indicatorCodes = [];
    foreach ($rows as $row) {
      $code = strtoupper(trim((string)($row['codigo'] ?? '')));
      if ($code !== '') {
        $indicatorCodes[$code] = true;
      }
    }

    $requiredCodes = [];
    $usageByCode = [];
    foreach ($rows as $row) {
      $indicatorCode = strtoupper(trim((string)($row['codigo'] ?? '')));
      if ($indicatorCode === '') {
        continue;
      }
      $formula = strtoupper(trim((string)($row['formula'] ?? '')));
      $collector = [];
      $stack = [];
      $this->collectReferencedComponents($formula, $componentsByCode, $collector, $stack);

      foreach (array_keys($collector) as $identifier) {
        $requiredCodes[$identifier] = true;
        $usageByCode[$identifier][$indicatorCode] = true;
      }

      foreach ($this->extractFormulaIdentifiers($formula) as $identifier) {
        if (isset($indicatorCodes[$identifier])) {
          continue;
        }
        if (isset($componentsByCode[$identifier])) {
          continue;
        }
        $requiredCodes[$identifier] = true;
        $usageByCode[$identifier][$indicatorCode] = true;
      }
    }

    $out = [];
    foreach (array_keys($requiredCodes) as $code) {
      if (!isset($componentsByCode[$code])) {
        $indicators = isset($usageByCode[$code]) && is_array($usageByCode[$code]) ? array_keys($usageByCode[$code]) : [];
        sort($indicators);
        $out[] = [
          'codigo' => $code,
          'nombre' => 'Variable no definida en componentes',
          'seccion' => '',
          'origen' => 'sin_definicion',
          'criterio' => 'No existe componente/base con este codigo.',
          'mapeos' => 0,
          'anual' => null,
          'estado' => 'faltante',
          'indicadores' => $indicators,
          'indicadores_count' => count($indicators),
        ];
        continue;
      }

      $component = (array)$componentsByCode[$code];
      $componentId = (int)($component['id'] ?? 0);
      $componentMappings = ($componentId > 0 && isset($mappingsByComponent[$componentId]) && is_array($mappingsByComponent[$componentId]))
        ? (array)$mappingsByComponent[$componentId]
        : [];
      $indicators = isset($usageByCode[$code]) && is_array($usageByCode[$code]) ? array_keys($usageByCode[$code]) : [];
      sort($indicators);

      $origin = strtolower(trim((string)($component['origen_tipo'] ?? 'cuentas')));
      if ($origin !== 'formula') {
        $origin = 'cuentas';
      }
      $criteria = $this->componentCriteriaDescription($origin, $componentMappings, (string)($component['formula_text'] ?? ''));
      $annualValue = array_key_exists($code, $componentAnnual) ? $componentAnnual[$code] : null;
      $status = 'ok';
      if ($origin === 'cuentas' && $componentMappings === []) {
        $status = 'sin_mapeo';
      } elseif ($annualValue === null) {
        $status = 'sin_valor';
      }

      $mappingDetails = [];
      foreach ($componentMappings as $mapping) {
        $source = strtolower(trim((string)($mapping['fuente'] ?? 'resultado'))) === 'balance' ? 'balance' : 'resultado';
        $accountCode = trim((string)($mapping['cuenta_codigo'] ?? ''));
        $matchMode = strtolower(trim((string)($mapping['match_mode'] ?? 'exact'))) === 'prefix' ? 'prefix' : 'exact';
        $sign = ((int)($mapping['signo'] ?? 1)) < 0 ? -1 : 1;
        $sourceData = $source === 'balance' ? $balanceAnnualSource : $resultAnnualSource;
        $rawAmount = $this->sumMappingAmount($sourceData, $accountCode, $matchMode);
        $appliedAmount = round($rawAmount * $sign, 2);
        $mappingDetails[] = [
          'fuente' => $source,
          'cuenta_codigo' => $accountCode,
          'match_mode' => $matchMode,
          'signo' => $sign,
          'valor_base' => $rawAmount,
          'valor_aplicado' => $appliedAmount,
        ];
      }

      $out[] = [
        'codigo' => $code,
        'nombre' => trim((string)($component['nombre'] ?? $code)),
        'seccion' => strtolower(trim((string)($component['seccion'] ?? ''))),
        'origen' => $origin,
        'criterio' => $criteria,
        'mapeos' => count($componentMappings),
        'anual' => $annualValue,
        'estado' => $status,
        'formula_text' => trim((string)($component['formula_text'] ?? '')),
        'mapeos_detalle' => $mappingDetails,
        'indicadores' => $indicators,
        'indicadores_count' => count($indicators),
      ];
    }

    $statusOrder = ['faltante' => 0, 'sin_mapeo' => 1, 'sin_valor' => 2, 'ok' => 3];
    usort($out, static function (array $a, array $b) use ($statusOrder): int {
      $aStatus = (string)($a['estado'] ?? '');
      $bStatus = (string)($b['estado'] ?? '');
      $aWeight = $statusOrder[$aStatus] ?? 99;
      $bWeight = $statusOrder[$bStatus] ?? 99;
      if ($aWeight !== $bWeight) {
        return $aWeight <=> $bWeight;
      }
      return strcmp((string)($a['codigo'] ?? ''), (string)($b['codigo'] ?? ''));
    });

    $summary = [
      'total' => count($out),
      'ok' => 0,
      'sin_mapeo' => 0,
      'sin_valor' => 0,
      'faltante' => 0,
    ];
    foreach ($out as $row) {
      $status = (string)($row['estado'] ?? '');
      if (isset($summary[$status])) {
        $summary[$status]++;
      }
    }

    return [
      'rows' => $out,
      'summary' => $summary,
    ];
  }

  private function sumMappingAmount(array $sourceByCode, string $accountCode, string $matchMode): float
  {
    $normalizedAccount = preg_replace('/\D+/', '', strtoupper(trim($accountCode))) ?? '';
    if ($normalizedAccount === '') {
      return 0.0;
    }
    $mode = strtolower(trim($matchMode)) === 'prefix' ? 'prefix' : 'exact';
    $sum = 0.0;
    foreach ($sourceByCode as $rawCode => $rawValue) {
      $normalizedCode = preg_replace('/\D+/', '', strtoupper(trim((string)$rawCode))) ?? '';
      if ($normalizedCode === '') {
        continue;
      }
      $matches = $mode === 'prefix'
        ? str_starts_with($normalizedCode, $normalizedAccount)
        : ($normalizedCode === $normalizedAccount);
      if (!$matches) {
        continue;
      }
      if (!is_numeric((string)$rawValue)) {
        continue;
      }
      $sum += (float)$rawValue;
    }
    return round($sum, 2);
  }

  private function componentCriteriaDescription(string $origin, array $mappings, string $formulaText): string
  {
    if ($origin === 'formula') {
      $formula = strtoupper(trim($formulaText));
      return $formula !== '' ? $formula : 'Formula sin definir.';
    }
    if ($mappings === []) {
      return 'Sin mapeo contable.';
    }

    $parts = [];
    foreach ($mappings as $mapping) {
      $source = strtolower(trim((string)($mapping['fuente'] ?? 'resultado'))) === 'balance' ? 'balance' : 'resultado';
      $accountCode = substr(preg_replace('/\D+/', '', (string)($mapping['cuenta_codigo'] ?? '')) ?? '', 0, 12);
      if ($accountCode === '') {
        continue;
      }
      $mode = strtolower(trim((string)($mapping['match_mode'] ?? 'exact'))) === 'prefix' ? 'prefijo' : 'exacta';
      $sign = ((int)($mapping['signo'] ?? 1)) < 0 ? '-' : '+';
      $parts[] = $source . ': ' . $sign . $accountCode . ' (' . $mode . ')';
    }

    return $parts !== [] ? implode(' | ', $parts) : 'Sin mapeo contable.';
  }

  private function collectReferencedComponents(string $formula, array $componentsByCode, array &$collector, array &$stack): void
  {
    foreach ($this->extractFormulaIdentifiers($formula) as $identifier) {
      if (!isset($componentsByCode[$identifier])) {
        continue;
      }
      $collector[$identifier] = true;
      if (isset($stack[$identifier])) {
        continue;
      }
      $stack[$identifier] = true;
      $nestedFormula = strtoupper(trim((string)($componentsByCode[$identifier]['formula_text'] ?? '')));
      if ($nestedFormula !== '') {
        $this->collectReferencedComponents($nestedFormula, $componentsByCode, $collector, $stack);
      }
      unset($stack[$identifier]);
    }
  }

  private function extractFormulaIdentifiers(string $formula): array
  {
    preg_match_all('/[A-Z_][A-Z0-9_]*/', strtoupper($formula), $matches);
    $identifiers = array_values(array_unique($matches[0] ?? []));
    return array_filter($identifiers, static fn(string $item): bool => $item !== '');
  }

  private function isInventoryRelatedIndicator(string $code, string $name, string $formula, array $componentCodes, array $accounts): bool
  {
    $combined = strtoupper(trim($code . ' ' . $name . ' ' . $formula . ' ' . implode(' ', $componentCodes)));
    if ($this->containsAnyKeyword($combined, ['INVENT', 'STOCK', 'MERCANCIA'])) {
      return true;
    }
    return false;
  }

  /**
   * Excluye indicadores relacionados con inventario y los que dependan de ellos.
   * Esto evita mostrar filas no aplicables para operaciones sin inventario.
   *
   * @return array{0: array<int,array<string,mixed>>, 1: int}
   */
  private function excludeInventoryIndicators(array $rows): array
  {
    if ($rows === []) {
      return [$rows, 0];
    }

    $rowsByCode = [];
    foreach ($rows as $row) {
      $code = strtoupper(trim((string)($row['codigo'] ?? '')));
      if ($code === '') {
        continue;
      }
      $rowsByCode[$code] = $row;
    }

    if ($rowsByCode === []) {
      return [$rows, 0];
    }

    $hiddenCodes = [];
    foreach ($rowsByCode as $code => $row) {
      $name = strtoupper(trim((string)($row['nombre'] ?? '')));
      $formula = strtoupper(trim((string)($row['formula'] ?? '')));
      $combined = $code . ' ' . $name . ' ' . $formula;
      if ($this->containsAnyKeyword($combined, ['INVENTARIO', 'INVENTARIOS', 'INVENT', 'STOCK', 'MERCANCIA'])) {
        $hiddenCodes[$code] = true;
      }
    }

    // Oculta dependencias encadenadas (ej: CICLO_CAJA si depende de DIAS_INVENTARIO).
    $changed = true;
    while ($changed) {
      $changed = false;
      foreach ($rowsByCode as $code => $row) {
        if (isset($hiddenCodes[$code])) {
          continue;
        }
        $formula = strtoupper(trim((string)($row['formula'] ?? '')));
        if ($formula === '') {
          continue;
        }
        $identifiers = $this->extractFormulaIdentifiers($formula);
        foreach ($identifiers as $identifier) {
          if (isset($hiddenCodes[$identifier])) {
            $hiddenCodes[$code] = true;
            $changed = true;
            break;
          }
        }
      }
    }

    if ($hiddenCodes === []) {
      return [$rows, 0];
    }

    $visible = array_values(array_filter(
      $rows,
      static fn(array $row): bool => !isset($hiddenCodes[strtoupper(trim((string)($row['codigo'] ?? '')))])
    ));

    return [$visible, count($hiddenCodes)];
  }

  private function containsAnyKeyword(string $haystack, array $keywords): bool
  {
    $target = strtoupper($haystack);
    foreach ($keywords as $keyword) {
      $needle = strtoupper(trim((string)$keyword));
      if ($needle === '') {
        continue;
      }
      if (str_contains($target, $needle)) {
        return true;
      }
    }
    return false;
  }

  private function buildIndicatorAuditRows(array $rows, array $componentChecklistRows): array
  {
    $statusWeight = ['critico' => 0, 'medio' => 1, 'ok' => 2];
    $componentStateByIndicator = [];

    $componentChecklistByCode = [];
    foreach ($componentChecklistRows as $componentRow) {
      $componentCode = strtoupper(trim((string)($componentRow['codigo'] ?? '')));
      if ($componentCode !== '') {
        $componentChecklistByCode[$componentCode] = $componentRow;
      }
      $state = strtolower(trim((string)($componentRow['estado'] ?? 'ok')));
      $indicators = isset($componentRow['indicadores']) && is_array($componentRow['indicadores']) ? $componentRow['indicadores'] : [];
      foreach ($indicators as $indicatorCodeRaw) {
        $indicatorCode = strtoupper(trim((string)$indicatorCodeRaw));
        if ($indicatorCode === '') {
          continue;
        }
        if (!isset($componentStateByIndicator[$indicatorCode])) {
          $componentStateByIndicator[$indicatorCode] = [
            'variables_total' => 0,
            'variables_alerta' => 0,
            'faltante' => 0,
            'sin_mapeo' => 0,
            'sin_valor' => 0,
            'componentes' => [],
          ];
        }
        $componentStateByIndicator[$indicatorCode]['variables_total']++;
        if (in_array($state, ['faltante', 'sin_mapeo', 'sin_valor'], true)) {
          $componentStateByIndicator[$indicatorCode]['variables_alerta']++;
        }
        if (isset($componentStateByIndicator[$indicatorCode][$state])) {
          $componentStateByIndicator[$indicatorCode][$state]++;
        }
        if ($componentCode !== '') {
          $componentStateByIndicator[$indicatorCode]['componentes'][] = $componentCode;
        }
      }
    }

    $auditRows = [];
    foreach ($rows as $row) {
      $code = strtoupper(trim((string)($row['codigo'] ?? '')));
      if ($code === '') {
        continue;
      }
      $componentState = (array)($componentStateByIndicator[$code] ?? [
        'variables_total' => 0,
        'variables_alerta' => 0,
        'faltante' => 0,
        'sin_mapeo' => 0,
        'sin_valor' => 0,
        'componentes' => [],
      ]);
      $annual = array_key_exists('anual', $row) && $row['anual'] !== null ? (float)$row['anual'] : null;
      $error = trim((string)($row['error'] ?? ''));

      $state = 'ok';
      if ((int)($componentState['faltante'] ?? 0) > 0 || (int)($componentState['sin_mapeo'] ?? 0) > 0 || $error !== '') {
        $state = 'critico';
      } elseif ((int)($componentState['sin_valor'] ?? 0) > 0 || $annual === null) {
        $state = 'medio';
      }

      $components = isset($componentState['componentes']) && is_array($componentState['componentes']) ? $componentState['componentes'] : [];
      $components = array_values(array_unique(array_filter(array_map(static fn($item): string => strtoupper(trim((string)$item)), $components))));
      sort($components);

      $auditRows[] = [
        'codigo' => $code,
        'nombre' => trim((string)($row['nombre'] ?? '')),
        'categoria' => trim((string)($row['categoria'] ?? '')),
        'formula' => trim((string)($row['formula'] ?? '')),
        'anual' => $annual,
        'error' => $error,
        'estado' => $state,
        'variables_total' => (int)($componentState['variables_total'] ?? 0),
        'variables_alerta' => (int)($componentState['variables_alerta'] ?? 0),
        'faltante' => (int)($componentState['faltante'] ?? 0),
        'sin_mapeo' => (int)($componentState['sin_mapeo'] ?? 0),
        'sin_valor' => (int)($componentState['sin_valor'] ?? 0),
        'componentes' => $components,
        'componentes_detalle' => $this->buildIndicatorComponentTrace($components, $componentChecklistByCode),
      ];
    }

    usort($auditRows, static function (array $a, array $b) use ($statusWeight): int {
      $aState = (string)($a['estado'] ?? 'ok');
      $bState = (string)($b['estado'] ?? 'ok');
      $aWeight = $statusWeight[$aState] ?? 99;
      $bWeight = $statusWeight[$bState] ?? 99;
      if ($aWeight !== $bWeight) {
        return $aWeight <=> $bWeight;
      }
      return strcmp((string)($a['codigo'] ?? ''), (string)($b['codigo'] ?? ''));
    });

    return $auditRows;
  }

  private function buildIndicatorComponentTrace(array $components, array $componentChecklistByCode): array
  {
    $trace = [];
    foreach ($components as $componentCodeRaw) {
      $componentCode = strtoupper(trim((string)$componentCodeRaw));
      if ($componentCode === '' || !isset($componentChecklistByCode[$componentCode]) || !is_array($componentChecklistByCode[$componentCode])) {
        continue;
      }
      $row = (array)$componentChecklistByCode[$componentCode];
      $trace[] = [
        'codigo' => $componentCode,
        'nombre' => trim((string)($row['nombre'] ?? $componentCode)),
        'origen' => trim((string)($row['origen'] ?? '')),
        'estado' => trim((string)($row['estado'] ?? 'ok')),
        'anual' => array_key_exists('anual', $row) && $row['anual'] !== null ? (float)$row['anual'] : null,
        'formula_text' => trim((string)($row['formula_text'] ?? '')),
        'mapeos_detalle' => isset($row['mapeos_detalle']) && is_array($row['mapeos_detalle']) ? (array)$row['mapeos_detalle'] : [],
      ];
    }
    return $trace;
  }

  private function buildCorporateTrafficLight(array $rows, array $auditRows): array
  {
    $auditByCode = [];
    foreach ($auditRows as $auditRow) {
      $code = strtoupper(trim((string)($auditRow['codigo'] ?? '')));
      if ($code === '') {
        continue;
      }
      $auditByCode[$code] = $auditRow;
    }

    $performanceCounter = $this->trafficCounterTemplate();
    $qualityCounter = $this->trafficCounterTemplate();
    $corporateCounter = $this->trafficCounterTemplate();
    $categorySummary = [];
    $detailRows = [];
    $byCode = [];
    $annotatedRows = [];

    foreach ($rows as $row) {
      $code = strtoupper(trim((string)($row['codigo'] ?? '')));
      if ($code === '') {
        $annotatedRows[] = $row;
        continue;
      }

      $category = trim((string)($row['categoria'] ?? 'General'));
      if ($category === '') {
        $category = 'General';
      }

      $performance = $this->resolvePerformanceSignal($row);
      $quality = $this->resolveQualitySignal(isset($auditByCode[$code]) ? (array)$auditByCode[$code] : null);
      $corporate = $this->resolveCorporateSignal($performance, $quality);

      $this->incrementTrafficCounter($performanceCounter, (string)($performance['level'] ?? 'gris'));
      $this->incrementTrafficCounter($qualityCounter, (string)($quality['level'] ?? 'gris'));
      $this->incrementTrafficCounter($corporateCounter, (string)($corporate['level'] ?? 'gris'));

      if (!isset($categorySummary[$category])) {
        $categorySummary[$category] = [
          'performance' => $this->trafficCounterTemplate(),
          'quality' => $this->trafficCounterTemplate(),
          'corporate' => $this->trafficCounterTemplate(),
        ];
      }
      $this->incrementTrafficCounter($categorySummary[$category]['performance'], (string)($performance['level'] ?? 'gris'));
      $this->incrementTrafficCounter($categorySummary[$category]['quality'], (string)($quality['level'] ?? 'gris'));
      $this->incrementTrafficCounter($categorySummary[$category]['corporate'], (string)($corporate['level'] ?? 'gris'));

      $detailRow = [
        'codigo' => $code,
        'nombre' => trim((string)($row['nombre'] ?? $code)),
        'categoria' => $category,
        'performance' => $performance,
        'quality' => $quality,
        'corporate' => $corporate,
      ];
      $detailRows[] = $detailRow;
      $byCode[$code] = $detailRow;

      $annotated = $row;
      $annotated['_traffic_performance_level'] = (string)($performance['level'] ?? 'gris');
      $annotated['_traffic_performance_label'] = (string)($performance['label'] ?? 'Gris');
      $annotated['_traffic_performance_reason'] = (string)($performance['reason'] ?? '');
      $annotated['_traffic_quality_level'] = (string)($quality['level'] ?? 'gris');
      $annotated['_traffic_quality_label'] = (string)($quality['label'] ?? 'Gris');
      $annotated['_traffic_quality_reason'] = (string)($quality['reason'] ?? '');
      $annotated['_traffic_corporate_level'] = (string)($corporate['level'] ?? 'gris');
      $annotated['_traffic_corporate_label'] = (string)($corporate['label'] ?? 'Gris');
      $annotated['_traffic_corporate_reason'] = (string)($corporate['reason'] ?? '');
      $annotatedRows[] = $annotated;
    }

    $annotatedAuditRows = [];
    foreach ($auditRows as $auditRow) {
      $code = strtoupper(trim((string)($auditRow['codigo'] ?? '')));
      if ($code === '' || !isset($byCode[$code])) {
        $annotatedAuditRows[] = $auditRow;
        continue;
      }
      $traffic = (array)$byCode[$code];
      $enhancedAudit = $auditRow;
      $enhancedAudit['_traffic_performance_level'] = (string)($traffic['performance']['level'] ?? 'gris');
      $enhancedAudit['_traffic_performance_label'] = (string)($traffic['performance']['label'] ?? 'Gris');
      $enhancedAudit['_traffic_quality_level'] = (string)($traffic['quality']['level'] ?? 'gris');
      $enhancedAudit['_traffic_quality_label'] = (string)($traffic['quality']['label'] ?? 'Gris');
      $enhancedAudit['_traffic_corporate_level'] = (string)($traffic['corporate']['level'] ?? 'gris');
      $enhancedAudit['_traffic_corporate_label'] = (string)($traffic['corporate']['label'] ?? 'Gris');
      $enhancedAudit['_traffic_corporate_reason'] = (string)($traffic['corporate']['reason'] ?? '');
      $annotatedAuditRows[] = $enhancedAudit;
    }

    $categoryOutput = [];
    foreach ($categorySummary as $category => $counters) {
      $corporateCategoryCounter = isset($counters['corporate']) && is_array($counters['corporate'])
        ? (array)$counters['corporate']
        : $this->trafficCounterTemplate();
      $worstLevel = $this->worstLevelFromCounter($corporateCategoryCounter);
      $categoryOutput[$category] = [
        'performance' => isset($counters['performance']) && is_array($counters['performance']) ? (array)$counters['performance'] : $this->trafficCounterTemplate(),
        'quality' => isset($counters['quality']) && is_array($counters['quality']) ? (array)$counters['quality'] : $this->trafficCounterTemplate(),
        'corporate' => $corporateCategoryCounter,
        'worst_level' => $worstLevel,
        'worst_label' => $this->trafficLabel($worstLevel),
      ];
    }
    ksort($categoryOutput);

    $summaryWorst = $this->worstLevelFromCounter($corporateCounter);
    $summary = [
      'rule_version' => 'v2_dual_signal',
      'rule_description' => 'Semaforo corporativo = desempeno vs meta + calidad de dato. Si calidad es roja, el corporativo es rojo. Si calidad es amarilla y desempeno verde, corporativo amarillo. En los demas casos, prevalece el peor estado.',
      'performance' => $performanceCounter,
      'quality' => $qualityCounter,
      'corporate' => $corporateCounter,
      'worst_level' => $summaryWorst,
      'worst_label' => $this->trafficLabel($summaryWorst),
    ];

    return [
      'rows' => $annotatedRows,
      'audit_rows' => $annotatedAuditRows,
      'detail_rows' => $detailRows,
      'by_code' => $byCode,
      'summary' => $summary,
      'by_category' => $categoryOutput,
    ];
  }

  private function resolvePerformanceSignal(array $row): array
  {
    $code = strtoupper(trim((string)($row['codigo'] ?? '')));
    $direction = $this->resolveIndicatorDirection($row);
    $customTolerancePct = array_key_exists('umbral_pct', $row) && $row['umbral_pct'] !== null && is_numeric((string)$row['umbral_pct'])
      ? (float)$row['umbral_pct']
      : null;
    $tolerancePct = $customTolerancePct !== null
      ? max(0.0, min(100.0, $customTolerancePct))
      : $this->resolveIndicatorTolerancePct($code, $direction);
    $result = array_key_exists('anual', $row) && $row['anual'] !== null && is_numeric($row['anual'])
      ? (float)$row['anual']
      : null;

    $configuredTarget = array_key_exists('meta', $row) && $row['meta'] !== null && is_numeric($row['meta'])
      ? (float)$row['meta']
      : null;
    $suggestedTarget = array_key_exists('meta_recomendada', $row) && $row['meta_recomendada'] !== null && is_numeric($row['meta_recomendada'])
      ? (float)$row['meta_recomendada']
      : null;
    $target = $configuredTarget ?? $suggestedTarget;
    $targetSource = $configuredTarget !== null ? 'Meta configurada' : ($suggestedTarget !== null ? 'Meta sugerida' : 'Sin meta');

    if ($result === null) {
      return [
        'level' => 'gris',
        'label' => 'Gris',
        'reason' => 'Sin resultado anual para comparar contra meta.',
        'result' => null,
        'target' => $target,
        'target_source' => $targetSource,
        'direction' => $direction,
        'tolerance_pct' => $tolerancePct,
      ];
    }

    if ($target === null) {
      return [
        'level' => 'gris',
        'label' => 'Gris',
        'reason' => 'Sin meta configurada ni sugerida para evaluar desempeno.',
        'result' => $result,
        'target' => null,
        'target_source' => $targetSource,
        'direction' => $direction,
        'tolerance_pct' => $tolerancePct,
      ];
    }

    $eps = 0.000001;
    if (abs($target) <= $eps) {
      if ($direction === 'higher_is_better') {
        if ($result > $eps) {
          return [
            'level' => 'verde',
            'label' => 'Verde',
            'reason' => 'Resultado positivo sobre meta base 0.',
            'result' => $result,
            'target' => $target,
            'target_source' => $targetSource,
            'direction' => $direction,
            'tolerance_pct' => $tolerancePct,
          ];
        }
        if (abs($result) <= $eps) {
          return [
            'level' => 'amarillo',
            'label' => 'Amarillo',
            'reason' => 'Resultado en punto de equilibrio frente a meta 0.',
            'result' => $result,
            'target' => $target,
            'target_source' => $targetSource,
            'direction' => $direction,
            'tolerance_pct' => $tolerancePct,
          ];
        }
        return [
          'level' => 'rojo',
          'label' => 'Rojo',
          'reason' => 'Resultado negativo frente a meta base 0.',
          'result' => $result,
          'target' => $target,
          'target_source' => $targetSource,
          'direction' => $direction,
          'tolerance_pct' => $tolerancePct,
        ];
      }

      if ($result <= $eps) {
        return [
          'level' => 'verde',
          'label' => 'Verde',
          'reason' => 'Resultado en o por debajo de meta base 0.',
          'result' => $result,
          'target' => $target,
          'target_source' => $targetSource,
          'direction' => $direction,
          'tolerance_pct' => $tolerancePct,
        ];
      }
      return [
        'level' => 'rojo',
        'label' => 'Rojo',
        'reason' => 'Resultado por encima de meta base 0.',
        'result' => $result,
        'target' => $target,
        'target_source' => $targetSource,
        'direction' => $direction,
        'tolerance_pct' => $tolerancePct,
      ];
    }

    $targetAbs = max(abs($target), $eps);
    $toleranceFactor = max(0.0, $tolerancePct) / 100.0;
    if ($direction === 'higher_is_better') {
      $warningThreshold = $target - ($targetAbs * $toleranceFactor);
      if ($result >= $target) {
        return [
          'level' => 'verde',
          'label' => 'Verde',
          'reason' => 'Cumple o supera la meta.',
          'result' => $result,
          'target' => $target,
          'target_source' => $targetSource,
          'direction' => $direction,
          'tolerance_pct' => $tolerancePct,
        ];
      }
      if ($result >= $warningThreshold) {
        return [
          'level' => 'amarillo',
          'label' => 'Amarillo',
          'reason' => 'Cercano a meta dentro de banda de advertencia.',
          'result' => $result,
          'target' => $target,
          'target_source' => $targetSource,
          'direction' => $direction,
          'tolerance_pct' => $tolerancePct,
        ];
      }
      return [
        'level' => 'rojo',
        'label' => 'Rojo',
        'reason' => 'Por debajo de la banda de advertencia de meta.',
        'result' => $result,
        'target' => $target,
        'target_source' => $targetSource,
        'direction' => $direction,
        'tolerance_pct' => $tolerancePct,
      ];
    }

    $warningThreshold = $target + ($targetAbs * $toleranceFactor);
    if ($result <= $target) {
      return [
        'level' => 'verde',
        'label' => 'Verde',
        'reason' => 'Cumple meta maxima permitida.',
        'result' => $result,
        'target' => $target,
        'target_source' => $targetSource,
        'direction' => $direction,
        'tolerance_pct' => $tolerancePct,
      ];
    }
    if ($result <= $warningThreshold) {
      return [
        'level' => 'amarillo',
        'label' => 'Amarillo',
        'reason' => 'Por encima de meta, pero dentro de banda de advertencia.',
        'result' => $result,
        'target' => $target,
        'target_source' => $targetSource,
        'direction' => $direction,
        'tolerance_pct' => $tolerancePct,
      ];
    }
    return [
      'level' => 'rojo',
      'label' => 'Rojo',
      'reason' => 'Supera el limite de advertencia de meta.',
      'result' => $result,
      'target' => $target,
      'target_source' => $targetSource,
      'direction' => $direction,
      'tolerance_pct' => $tolerancePct,
    ];
  }

  private function resolveQualitySignal(?array $auditRow): array
  {
    if ($auditRow === null) {
      return [
        'level' => 'gris',
        'label' => 'Gris',
        'reason' => 'Sin auditoria tecnica para este indicador.',
        'audit_state' => 'sin_auditoria',
      ];
    }

    $auditState = strtolower(trim((string)($auditRow['estado'] ?? 'ok')));
    if ($auditState === 'critico') {
      $reason = 'Hallazgo critico de calidad de dato.';
      return [
        'level' => 'rojo',
        'label' => 'Rojo',
        'reason' => $reason,
        'audit_state' => $auditState,
      ];
    }
    if ($auditState === 'medio') {
      $reason = 'Hallazgo medio de calidad de dato, requiere cierre.';
      return [
        'level' => 'amarillo',
        'label' => 'Amarillo',
        'reason' => $reason,
        'audit_state' => $auditState,
      ];
    }

    return [
      'level' => 'verde',
      'label' => 'Verde',
      'reason' => 'Calidad de dato validada en auditoria tecnica.',
      'audit_state' => $auditState,
    ];
  }

  private function resolveCorporateSignal(array $performance, array $quality): array
  {
    $performanceLevel = $this->normalizeTrafficLevel((string)($performance['level'] ?? 'gris'));
    $qualityLevel = $this->normalizeTrafficLevel((string)($quality['level'] ?? 'gris'));

    if ($qualityLevel === 'rojo') {
      return [
        'level' => 'rojo',
        'label' => 'Rojo',
        'reason' => 'Bloqueante: calidad de dato en rojo.',
      ];
    }

    if ($qualityLevel === 'amarillo' && $performanceLevel === 'verde') {
      return [
        'level' => 'amarillo',
        'label' => 'Amarillo',
        'reason' => 'Regla preventiva: calidad amarilla evita verde corporativo.',
      ];
    }

    $worstLevel = $this->worstLevel([$performanceLevel, $qualityLevel]);
    return [
      'level' => $worstLevel,
      'label' => $this->trafficLabel($worstLevel),
      'reason' => 'Regla general: prevalece el peor estado entre desempeno y calidad.',
    ];
  }

  private function resolveIndicatorDirection(array $row): string
  {
    $reading=IndicatorGoalReadingService::describe((string)($row['codigo']??''),(string)($row['unidad']??''));
    if($reading['type']==='max')return 'lower_is_better';
    if($reading['type']==='min')return 'higher_is_better';
    $category = strtolower(trim((string)($row['categoria'] ?? '')));
    $code = strtoupper(trim((string)($row['codigo'] ?? '')));
    if($code==='COBERTURA_INTERESES')return 'higher_is_better';
    $name = strtolower(trim((string)($row['nombre'] ?? '')));
    $scope = $category . ' ' . $code . ' ' . $name;

    if (
      str_contains($scope, 'endeud')
      || str_contains($scope, 'dias')
      || str_contains($scope, 'cartera')
      || str_contains($scope, 'mora')
      || str_contains($scope, 'saldo cartera')
    ) {
      return 'lower_is_better';
    }

    return 'higher_is_better';
  }

  private function resolveIndicatorTolerancePct(string $code, string $direction): float
  {
    $normalizedCode = strtoupper(trim($code));
    $toleranceByCode = [
      'RAZON_CORRIENTE' => 5.0,
      'INDICE_ENDEUDAMIENTO' => 5.0,
      'ENDEUDAMIENTO_TOTAL' => 5.0,
      'MARGEN_UTILIDAD_NETA' => 10.0,
      'ROA' => 10.0,
      'ROI' => 10.0,
      'ROI_INV' => 10.0,
      'ROIC' => 8.0,
      'RETORNO_CAPITAL_INVERTIDO' => 8.0,
      'ROE' => 10.0,
      'RETORNO_PATRIMONIO' => 10.0,
      'ROCE' => 8.0,
      'DIAS_CARTERA' => 5.0,
      'EFECTIVIDAD_RECAUDO_PCT' => 3.0,
      'COBERTURA_RECAUDO_CARTERA_PCT' => 5.0,
      'SALDO_CARTERA_SOBRE_FACTURACION_PCT' => 5.0,
      'DIAS_PROVEEDORES' => 8.0,
      'NOPAT' => 0.0,
      'C_NOPAT' => 0.0,
    ];

    if (isset($toleranceByCode[$normalizedCode])) {
      return (float)$toleranceByCode[$normalizedCode];
    }

    return $direction === 'lower_is_better' ? 8.0 : 10.0;
  }

  private function trafficCounterTemplate(): array
  {
    return ['verde' => 0, 'amarillo' => 0, 'rojo' => 0, 'gris' => 0];
  }

  private function incrementTrafficCounter(array &$counter, string $level): void
  {
    $normalized = $this->normalizeTrafficLevel($level);
    if (!isset($counter[$normalized])) {
      $counter[$normalized] = 0;
    }
    $counter[$normalized]++;
  }

  private function normalizeTrafficLevel(string $level): string
  {
    $normalized = strtolower(trim($level));
    return match ($normalized) {
      'verde', 'amarillo', 'rojo', 'gris' => $normalized,
      default => 'gris',
    };
  }

  private function trafficLevelWeight(string $level): int
  {
    $normalized = $this->normalizeTrafficLevel($level);
    return match ($normalized) {
      'rojo' => 4,
      'amarillo' => 3,
      'gris' => 2,
      default => 1,
    };
  }

  private function worstLevel(array $levels): string
  {
    $worst = 'verde';
    foreach ($levels as $level) {
      $normalized = $this->normalizeTrafficLevel((string)$level);
      if ($this->trafficLevelWeight($normalized) > $this->trafficLevelWeight($worst)) {
        $worst = $normalized;
      }
    }
    return $worst;
  }

  private function worstLevelFromCounter(array $counter): string
  {
    if ((int)($counter['rojo'] ?? 0) > 0) {
      return 'rojo';
    }
    if ((int)($counter['amarillo'] ?? 0) > 0) {
      return 'amarillo';
    }
    if ((int)($counter['gris'] ?? 0) > 0) {
      return 'gris';
    }
    if ((int)($counter['verde'] ?? 0) > 0) {
      return 'verde';
    }
    return 'gris';
  }

  private function trafficLabel(string $level): string
  {
    $normalized = $this->normalizeTrafficLevel($level);
    return match ($normalized) {
      'verde' => 'Verde',
      'amarillo' => 'Amarillo',
      'rojo' => 'Rojo',
      default => 'Gris',
    };
  }

  private function buildCompanyFinancialAnalysis(array $rows, array $auditRows, string $incomeProfile): array
  {
    $rowByCode = [];
    foreach ($rows as $row) {
      $code = strtoupper(trim((string)($row['codigo'] ?? '')));
      if ($code !== '') {
        $rowByCode[$code] = $row;
      }
    }

    $valueOf = static function (array $map, array $codes): ?float {
      foreach ($codes as $code) {
        $key = strtoupper(trim((string)$code));
        if (!isset($map[$key])) {
          continue;
        }
        $value = $map[$key]['anual'] ?? null;
        if ($value !== null) {
          return (float)$value;
        }
      }
      return null;
    };

    $targetOf = static function (array $map, array $codes): ?float {
      foreach ($codes as $code) {
        $key = strtoupper(trim((string)$code));
        if (!isset($map[$key])) {
          continue;
        }
        if (!array_key_exists('meta', $map[$key])) {
          continue;
        }
        $meta = $map[$key]['meta'];
        if ($meta === null) {
          continue;
        }
        return (float)$meta;
      }
      return null;
    };

    $diagnostics = [];
    $addDiagnostic = static function (array &$items, string $code, string $label, ?float $value, string $unit, string $state, string $insight): void {
      if ($value === null) {
        return;
      }
      $items[] = [
        'codigo' => $code,
        'nombre' => $label,
        'valor' => $value,
        'unidad' => $unit,
        'estado' => $state,
        'lectura' => $insight,
      ];
    };

    $razonCorriente = $valueOf($rowByCode, ['RAZON_CORRIENTE']);
    if ($razonCorriente !== null) {
      $razonMeta = $targetOf($rowByCode, ['RAZON_CORRIENTE']);
      if ($razonMeta !== null && $razonMeta > 0.0) {
        $razonUmbralObs = $razonMeta * 0.85;
        $state = $razonCorriente >= $razonMeta ? 'fortaleza' : ($razonCorriente >= $razonUmbralObs ? 'observacion' : 'riesgo');
        $insight = $state === 'fortaleza'
          ? 'Cumple meta de liquidez (meta: ' . number_format($razonMeta, 2, ',', '.') . 'x).'
          : ($state === 'observacion'
            ? 'Liquidez cercana a meta; reforzar capital de trabajo (meta: ' . number_format($razonMeta, 2, ',', '.') . 'x).'
            : 'Liquidez bajo meta; priorizar caja y cobranza (meta: ' . number_format($razonMeta, 2, ',', '.') . 'x).');
      } else {
        $state = $razonCorriente >= 1.2 ? 'fortaleza' : ($razonCorriente >= 1.0 ? 'observacion' : 'riesgo');
        $insight = $state === 'fortaleza'
          ? 'Cobertura saludable de pasivos de corto plazo.'
          : ($state === 'observacion' ? 'Liquidez justa; monitorear capital de trabajo.' : 'Liquidez comprometida para el corto plazo.');
      }
      $addDiagnostic($diagnostics, 'RAZON_CORRIENTE', 'Razon corriente', $razonCorriente, 'veces', $state, $insight);
    }

    $capitalTrabajo = $valueOf($rowByCode, ['CAPITAL_TRABAJO_VALOR']);
    if ($capitalTrabajo !== null) {
      $state = $capitalTrabajo > 0 ? 'fortaleza' : 'riesgo';
      $insight = $state === 'fortaleza'
        ? 'Capital de trabajo positivo para sostener la operacion.'
        : 'Capital de trabajo negativo; revisar caja y ciclo operativo.';
      $addDiagnostic($diagnostics, 'CAPITAL_TRABAJO_VALOR', 'Capital de trabajo', $capitalTrabajo, 'COP', $state, $insight);
    }

    $endeudamiento = $valueOf($rowByCode, ['ENDEUDAMIENTO_TOTAL', 'INDICE_ENDEUDAMIENTO']);
    if ($endeudamiento !== null) {
      $endeudamientoMeta = $targetOf($rowByCode, ['ENDEUDAMIENTO_TOTAL', 'INDICE_ENDEUDAMIENTO']);
      if ($endeudamientoMeta !== null && $endeudamientoMeta > 0.0) {
        $endeudamientoUmbralObs = $endeudamientoMeta * 1.15;
        $state = $endeudamiento <= $endeudamientoMeta ? 'fortaleza' : ($endeudamiento <= $endeudamientoUmbralObs ? 'observacion' : 'riesgo');
        $insight = $state === 'fortaleza'
          ? 'Endeudamiento controlado segun meta (meta: ' . number_format($endeudamientoMeta, 2, ',', '.') . '%).'
          : ($state === 'observacion'
            ? 'Endeudamiento por encima de meta, pero controlable (meta: ' . number_format($endeudamientoMeta, 2, ',', '.') . '%).'
            : 'Endeudamiento fuera de meta; requiere ajuste de apalancamiento (meta: ' . number_format($endeudamientoMeta, 2, ',', '.') . '%).');
      } else {
        $state = $endeudamiento <= 55.0 ? 'fortaleza' : ($endeudamiento <= 70.0 ? 'observacion' : 'riesgo');
        $insight = $state === 'fortaleza'
          ? 'Nivel de apalancamiento manejable.'
          : ($state === 'observacion' ? 'Endeudamiento medio; cuidar costo financiero.' : 'Endeudamiento alto; requiere plan de despalancamiento.');
      }
      $addDiagnostic($diagnostics, 'ENDEUDAMIENTO_TOTAL', 'Endeudamiento total', $endeudamiento, '%', $state, $insight);
    }

    $margenNeto = $valueOf($rowByCode, ['MARGEN_UTILIDAD_NETA']);
    if ($margenNeto !== null) {
      $margenMeta = $targetOf($rowByCode, ['MARGEN_UTILIDAD_NETA']);
      if ($margenMeta !== null && $margenMeta > 0.0) {
        $margenUmbralObs = $margenMeta * 0.85;
        $state = $margenNeto >= $margenMeta ? 'fortaleza' : ($margenNeto >= $margenUmbralObs ? 'observacion' : 'riesgo');
        $insight = $state === 'fortaleza'
          ? 'Margen neto en objetivo (meta: ' . number_format($margenMeta, 2, ',', '.') . '%).'
          : ($state === 'observacion'
            ? 'Margen neto cercano a meta; revisar eficiencia operativa (meta: ' . number_format($margenMeta, 2, ',', '.') . '%).'
            : 'Margen neto por debajo de meta; revisar mezcla de ingresos y costos (meta: ' . number_format($margenMeta, 2, ',', '.') . '%).');
      } else {
        $state = $margenNeto >= 8.0 ? 'fortaleza' : ($margenNeto >= 3.0 ? 'observacion' : 'riesgo');
        $insight = $state === 'fortaleza'
          ? 'Rentabilidad neta consistente.'
          : ($state === 'observacion' ? 'Rentabilidad estrecha; mejorar eficiencia operativa.' : 'Rentabilidad baja; revisar estructura de costos.');
      }
      $addDiagnostic($diagnostics, 'MARGEN_UTILIDAD_NETA', 'Margen utilidad neta', $margenNeto, '%', $state, $insight);
    }

    $roa = $valueOf($rowByCode, ['ROA']);
    if ($roa !== null) {
      $roaMeta = $targetOf($rowByCode, ['ROA']);
      if ($roaMeta !== null && $roaMeta > 0.0) {
        $roaUmbralObs = $roaMeta * 0.85;
        $state = $roa >= $roaMeta ? 'fortaleza' : ($roa >= $roaUmbralObs ? 'observacion' : 'riesgo');
        $insight = $state === 'fortaleza'
          ? 'ROA en nivel objetivo (meta: ' . number_format($roaMeta, 2, ',', '.') . '%).'
          : ($state === 'observacion'
            ? 'ROA cercano a meta; revisar productividad de activos (meta: ' . number_format($roaMeta, 2, ',', '.') . '%).'
            : 'ROA por debajo de meta; optimizar rotacion y rentabilidad de activos (meta: ' . number_format($roaMeta, 2, ',', '.') . '%).');
      } else {
        $state = $roa >= 4.0 ? 'fortaleza' : ($roa >= 2.0 ? 'observacion' : 'riesgo');
        $insight = $state === 'fortaleza'
          ? 'Buen retorno de los activos.'
          : ($state === 'observacion' ? 'Retorno moderado sobre activos.' : 'Bajo retorno de activos; revisar productividad comercial.');
      }
      $addDiagnostic($diagnostics, 'ROA', 'ROA', $roa, '%', $state, $insight);
    }

    $diasCartera = $valueOf($rowByCode, ['DIAS_CARTERA']);
    if ($diasCartera !== null) {
      $diasCarteraMeta = $targetOf($rowByCode, ['DIAS_CARTERA']);
      $contextNote = ' Este indicador depende de la composicion de cartera (cuenta 13) y del nivel de ingresos operativos del periodo.';
      if ($diasCarteraMeta !== null && $diasCarteraMeta > 0.0) {
        $diasCarteraUmbralObs = $diasCarteraMeta * 1.15;
        $state = $diasCartera <= $diasCarteraMeta ? 'fortaleza' : ($diasCartera <= $diasCarteraUmbralObs ? 'observacion' : 'riesgo');
        $insight = $state === 'fortaleza'
          ? 'Cartera dentro de meta de recaudo (meta: ' . number_format($diasCarteraMeta, 2, ',', '.') . ' dias).' . $contextNote
          : ($state === 'observacion'
            ? 'Cartera cerca del limite de meta; reforzar cobranza preventiva (meta: ' . number_format($diasCarteraMeta, 2, ',', '.') . ' dias).' . $contextNote
            : 'Cartera fuera de meta; riesgo de caja y mora (meta: ' . number_format($diasCarteraMeta, 2, ',', '.') . ' dias).' . $contextNote);
      } else {
        // Umbrales por perfil: gerencial admite ciclos mas largos de recaudo en negocio inmobiliario.
        $diasFortaleza = $incomeProfile === 'gerencial' ? 180.0 : 90.0;
        $diasObservacion = $incomeProfile === 'gerencial' ? 270.0 : 150.0;
        $state = $diasCartera <= $diasFortaleza ? 'fortaleza' : ($diasCartera <= $diasObservacion ? 'observacion' : 'riesgo');
        $insight = $state === 'fortaleza'
          ? 'Recuperacion de cartera en tiempos sanos para el perfil actual.' . $contextNote
          : ($state === 'observacion'
            ? 'Cartera en rango de observacion; reforzar cobranza y segmentar cartera comercial vs otras cuentas por cobrar.' . $contextNote
            : 'Cartera lenta; riesgo de caja y mora. Revisar composicion de cuenta 13 y politica de recaudo.' . $contextNote);
      }
      $addDiagnostic($diagnostics, 'DIAS_CARTERA', 'Dias de cartera', $diasCartera, 'dias', $state, $insight);
    }

    $efectividadRecaudo = $valueOf($rowByCode, ['EFECTIVIDAD_RECAUDO_PCT']);
    if ($efectividadRecaudo !== null) {
      $efectividadMeta = $targetOf($rowByCode, ['EFECTIVIDAD_RECAUDO_PCT']);
      if ($efectividadMeta !== null && $efectividadMeta > 0.0) {
        $efectividadUmbralObs = $efectividadMeta * 0.90;
        $state = $efectividadRecaudo >= $efectividadMeta ? 'fortaleza' : ($efectividadRecaudo >= $efectividadUmbralObs ? 'observacion' : 'riesgo');
        $insight = $state === 'fortaleza'
          ? 'Recaudo efectivo frente a facturacion (meta: ' . number_format($efectividadMeta, 2, ',', '.') . '%).'
          : ($state === 'observacion'
            ? 'Recaudo cercano a meta; reforzar gestion de cobranza temprana (meta: ' . number_format($efectividadMeta, 2, ',', '.') . '%).'
            : 'Recaudo bajo frente a facturacion; riesgo de acumulacion de cartera (meta: ' . number_format($efectividadMeta, 2, ',', '.') . '%).');
      } else {
        $state = $efectividadRecaudo >= 95.0 ? 'fortaleza' : ($efectividadRecaudo >= 85.0 ? 'observacion' : 'riesgo');
        $insight = $state === 'fortaleza'
          ? 'Buen nivel de recaudo sobre la facturacion.'
          : ($state === 'observacion'
            ? 'Recaudo moderado; vigilar envejecimiento de cartera.'
            : 'Recaudo insuficiente para el nivel facturado.');
      }
      $addDiagnostic($diagnostics, 'EFECTIVIDAD_RECAUDO_PCT', 'Efectividad de recaudo', $efectividadRecaudo, '%', $state, $insight);
    }

    $coberturaRecaudo = $valueOf($rowByCode, ['COBERTURA_RECAUDO_CARTERA_PCT']);
    if ($coberturaRecaudo !== null) {
      $coberturaMeta = $targetOf($rowByCode, ['COBERTURA_RECAUDO_CARTERA_PCT']);
      if ($coberturaMeta !== null && $coberturaMeta > 0.0) {
        $coberturaUmbralObs = $coberturaMeta * 0.85;
        $state = $coberturaRecaudo >= $coberturaMeta ? 'fortaleza' : ($coberturaRecaudo >= $coberturaUmbralObs ? 'observacion' : 'riesgo');
        $insight = $state === 'fortaleza'
          ? 'Buen ritmo de recuperacion mensual sobre saldo de cartera (meta: ' . number_format($coberturaMeta, 2, ',', '.') . 'x).'
          : ($state === 'observacion'
            ? 'Cobertura de recaudo en observacion; acelerar gestion de cartera (meta: ' . number_format($coberturaMeta, 2, ',', '.') . 'x).'
            : 'Cobertura de recaudo baja para el saldo de cartera; priorizar recuperacion.');
      } else {
        $defaultMeta = $incomeProfile === 'gerencial' ? 8.0 : 12.0;
        $coberturaUmbralObs = $defaultMeta * 0.85;
        $state = $coberturaRecaudo >= $defaultMeta ? 'fortaleza' : ($coberturaRecaudo >= $coberturaUmbralObs ? 'observacion' : 'riesgo');
        $insight = $state === 'fortaleza'
          ? 'Cobertura saludable de recaudo sobre cartera.'
          : ($state === 'observacion'
            ? 'Cobertura de recaudo moderada; seguir cartera semanalmente.'
            : 'Cobertura de recaudo insuficiente frente al saldo de cartera.');
      }
      $addDiagnostic($diagnostics, 'COBERTURA_RECAUDO_CARTERA_PCT', 'Cobertura recaudo/cartera', $coberturaRecaudo, 'veces', $state, $insight);
    }

    $saldoCarteraSobreFacturacion = $valueOf($rowByCode, ['SALDO_CARTERA_SOBRE_FACTURACION_PCT']);
    if ($saldoCarteraSobreFacturacion !== null) {
      $saldoSobreFactMeta = $targetOf($rowByCode, ['SALDO_CARTERA_SOBRE_FACTURACION_PCT']);
      if ($saldoSobreFactMeta !== null && $saldoSobreFactMeta > 0.0) {
        $saldoSobreFactUmbralObs = $saldoSobreFactMeta * 1.15;
        $state = $saldoCarteraSobreFacturacion <= $saldoSobreFactMeta ? 'fortaleza' : ($saldoCarteraSobreFacturacion <= $saldoSobreFactUmbralObs ? 'observacion' : 'riesgo');
        $insight = $state === 'fortaleza'
          ? 'Saldo de cartera controlado frente a facturacion (meta: ' . number_format($saldoSobreFactMeta, 2, ',', '.') . '%).'
          : ($state === 'observacion'
            ? 'Saldo de cartera en observacion frente a facturacion; reforzar recaudo.'
            : 'Saldo de cartera alto frente a facturacion; riesgo de tension de caja.');
      } else {
        $defaultMeta = $incomeProfile === 'gerencial' ? 150.0 : 100.0;
        $saldoSobreFactUmbralObs = $defaultMeta * 1.15;
        $state = $saldoCarteraSobreFacturacion <= $defaultMeta ? 'fortaleza' : ($saldoCarteraSobreFacturacion <= $saldoSobreFactUmbralObs ? 'observacion' : 'riesgo');
        $insight = $state === 'fortaleza'
          ? 'Saldo de cartera en rango saludable frente a facturacion.'
          : ($state === 'observacion'
            ? 'Saldo de cartera por encima de referencia; monitorear aging.'
            : 'Saldo de cartera elevado frente a facturacion.');
      }
      $addDiagnostic($diagnostics, 'SALDO_CARTERA_SOBRE_FACTURACION_PCT', 'Saldo cartera/facturacion', $saldoCarteraSobreFacturacion, '%', $state, $insight);
    }

    $diasProveedores = $valueOf($rowByCode, ['DIAS_PROVEEDORES']);
    if ($diasProveedores !== null) {
      $state = ($diasProveedores >= 30.0 && $diasProveedores <= 120.0) ? 'fortaleza' : 'observacion';
      $insight = $state === 'fortaleza'
        ? 'Ciclo de pago a proveedores equilibrado.'
        : 'Revisar politica de pagos para balancear caja y relacion con proveedores.';
      $addDiagnostic($diagnostics, 'DIAS_PROVEEDORES', 'Dias de proveedores', $diasProveedores, 'dias', $state, $insight);
    }

    $score = 0;
    $strengths = [];
    $risks = [];
    $observations = [];
    foreach ($diagnostics as $item) {
      $state = (string)($item['estado'] ?? '');
      if ($state === 'fortaleza') {
        $score += 1;
        $strengths[] = $item;
      } elseif ($state === 'riesgo') {
        $score -= 1;
        $risks[] = $item;
      } else {
        $observations[] = $item;
      }
    }

    $criticalAudit = 0;
    $mediumAudit = 0;
    foreach ($auditRows as $auditRow) {
      $state = (string)($auditRow['estado'] ?? '');
      if ($state === 'critico') {
        $criticalAudit++;
      } elseif ($state === 'medio') {
        $mediumAudit++;
      }
    }

    $headline = 'Panorama financiero estable.';
    if ($score <= -1 || $criticalAudit > 0) {
      $headline = 'Panorama financiero con riesgos prioritarios.';
    } elseif ($score >= 3 && $criticalAudit === 0) {
      $headline = 'Panorama financiero favorable y con base para crecimiento.';
    }

    $priorities = [];
    if ($risks !== []) {
      $priorities[] = [
        'titulo' => 'Mitigar riesgos de liquidez y rentabilidad',
        'detalle' => 'Atacar los indicadores en riesgo con acciones sobre cobranza, costos y estructura de deuda.',
      ];
    }
    if ($mediumAudit > 0 || $criticalAudit > 0) {
      $priorities[] = [
        'titulo' => 'Depurar la base de calculo indicador por indicador',
        'detalle' => 'Revisar variables con alerta en la hoja de auditoria y cerrar faltantes/mapeos antes de definir metas.',
      ];
    }
    $priorities[] = [
      'titulo' => 'Gestion por enfoque de ingresos',
      'detalle' => $incomeProfile === 'gerencial'
        ? 'Usar el perfil gerencial para evaluar operacion core (arriendos + administracion).'
        : 'Usar NIIF para comparabilidad contable y perfil gerencial para gestion interna.',
    ];

    return [
      'headline' => $headline,
      'income_profile' => $incomeProfile,
      'score' => $score,
      'diagnostics' => $diagnostics,
      'strengths' => $strengths,
      'risks' => $risks,
      'observations' => $observations,
      'audit_critical' => $criticalAudit,
      'audit_medium' => $mediumAudit,
      'priorities' => $priorities,
    ];
  }

  public function buildKpiCargosReport(
    int $areaId,
    int $year,
    array $accountFilters = [],
    int $selectedMonth = 0,
    int $compareYear = 0
  ): array
  {
    $selectedMonth = max(0, min(12, $selectedMonth));
    $compareYear = $compareYear > 0 ? $compareYear : max(1900, $year - 1);
    $totals = $this->repository->kpiTotals($areaId, $year, $accountFilters, $selectedMonth);
    $totalsCompare = $this->repository->kpiTotals($areaId, $compareYear, $accountFilters, $selectedMonth);
    $monthlyTotals = $this->repository->kpiMonthlyTotals($areaId, $year, $accountFilters);
    $monthlyTotalsCompare = $this->repository->kpiMonthlyTotals($areaId, $compareYear, $accountFilters);
    $topAccounts = $this->repository->topAccounts($areaId, $year, 25, $accountFilters, $selectedMonth);
    $collectionCurrent = $this->repository->monthlyCollectionBase($areaId, $year);
    $collectionCompare = $this->repository->monthlyCollectionBase($areaId, $compareYear);

    $ingresos = (array)($totals['ingresos'] ?? ['presupuesto' => 0.0, 'resultado' => 0.0]);
    $gastos = (array)($totals['gastos'] ?? ['presupuesto' => 0.0, 'resultado' => 0.0]);
    $ingresosCompare = (array)($totalsCompare['ingresos'] ?? ['presupuesto' => 0.0, 'resultado' => 0.0]);
    $gastosCompare = (array)($totalsCompare['gastos'] ?? ['presupuesto' => 0.0, 'resultado' => 0.0]);
    $margenResultado = (float)($ingresos['resultado'] ?? 0) - (float)($gastos['resultado'] ?? 0);
    $margenPresupuesto = (float)($ingresos['presupuesto'] ?? 0) - (float)($gastos['presupuesto'] ?? 0);
    $margenResultadoCompare = (float)($ingresosCompare['resultado'] ?? 0) - (float)($gastosCompare['resultado'] ?? 0);
    $margenPresupuestoCompare = (float)($ingresosCompare['presupuesto'] ?? 0) - (float)($gastosCompare['presupuesto'] ?? 0);
    $cumplimientoMargen = $margenPresupuesto > 0.0 ? ($margenResultado / $margenPresupuesto) * 100.0 : null;
    $cumplimientoMargenCompare = $margenPresupuestoCompare > 0.0 ? ($margenResultadoCompare / $margenPresupuestoCompare) * 100.0 : null;
    $monthLabels = [
      1 => 'Ene',
      2 => 'Feb',
      3 => 'Mar',
      4 => 'Abr',
      5 => 'May',
      6 => 'Jun',
      7 => 'Jul',
      8 => 'Ago',
      9 => 'Sep',
      10 => 'Oct',
      11 => 'Nov',
      12 => 'Dic',
    ];
    $summaryScopeLabel = $selectedMonth > 0
      ? 'Acumulado Ene-' . (string)$monthLabels[$selectedMonth]
      : 'Total anual';

    $mapByMonth = static function (array $rows): array {
      $base = [];
      for ($month = 1; $month <= 12; $month++) {
        $base[$month] = [];
      }
      foreach ($rows as $row) {
        $month = (int)($row['mes'] ?? 0);
        if ($month < 1 || $month > 12) {
          continue;
        }
        $base[$month] = is_array($row) ? $row : [];
      }
      return $base;
    };
    $monthlyCurrentByMonth = $mapByMonth($monthlyTotals);
    $monthlyCompareByMonth = $mapByMonth($monthlyTotalsCompare);
    $collectionCurrentByMonth = $mapByMonth($collectionCurrent);
    $collectionCompareByMonth = $mapByMonth($collectionCompare);

    $growthPct = static function (float $actual, float $compare): ?float {
      if (abs($compare) <= 0.000001) {
        return null;
      }
      return (($actual - $compare) / abs($compare)) * 100.0;
    };
    $monthly = [];
    $collectionMonthly = [];
    for ($month = 1; $month <= 12; $month++) {
      $currentRow = (array)($monthlyCurrentByMonth[$month] ?? []);
      $compareRow = (array)($monthlyCompareByMonth[$month] ?? []);
      $monthlyIngresosPresupuesto = (float)($currentRow['ingresos_presupuesto'] ?? 0.0);
      $monthlyIngresosResultado = (float)($currentRow['ingresos_resultado'] ?? 0.0);
      $monthlyGastosPresupuesto = (float)($currentRow['gastos_presupuesto'] ?? 0.0);
      $monthlyGastosResultado = (float)($currentRow['gastos_resultado'] ?? 0.0);
      $monthlyIngresosResultadoCompare = (float)($compareRow['ingresos_resultado'] ?? 0.0);
      $monthlyGastosResultadoCompare = (float)($compareRow['gastos_resultado'] ?? 0.0);
      $monthlyMargenPresupuesto = $monthlyIngresosPresupuesto - $monthlyGastosPresupuesto;
      $monthlyMargenResultado = $monthlyIngresosResultado - $monthlyGastosResultado;
      $monthlyMargenResultadoCompare = $monthlyIngresosResultadoCompare - $monthlyGastosResultadoCompare;
      $monthly[] = [
        'mes' => $month,
        'label' => (string)$monthLabels[$month],
        'ingresos_presupuesto' => $monthlyIngresosPresupuesto,
        'ingresos_resultado' => $monthlyIngresosResultado,
        'gastos_presupuesto' => $monthlyGastosPresupuesto,
        'gastos_resultado' => $monthlyGastosResultado,
        'ingresos_resultado_compare' => $monthlyIngresosResultadoCompare,
        'gastos_resultado_compare' => $monthlyGastosResultadoCompare,
        'margen_presupuesto' => $monthlyMargenPresupuesto,
        'margen_resultado' => $monthlyMargenResultado,
        'margen_resultado_compare' => $monthlyMargenResultadoCompare,
        'cumplimiento_margen_pct' => $monthlyMargenPresupuesto > 0.0 ? ($monthlyMargenResultado / $monthlyMargenPresupuesto) * 100.0 : null,
        'variacion_ingresos_yoy_pct' => $growthPct($monthlyIngresosResultado, $monthlyIngresosResultadoCompare),
        'variacion_gastos_yoy_pct' => $growthPct($monthlyGastosResultado, $monthlyGastosResultadoCompare),
        'variacion_margen_yoy_pct' => $growthPct($monthlyMargenResultado, $monthlyMargenResultadoCompare),
      ];

      $collectionCurrentRow = (array)($collectionCurrentByMonth[$month] ?? []);
      $collectionCompareRow = (array)($collectionCompareByMonth[$month] ?? []);
      $factCurrent = (float)($collectionCurrentRow['facturacion_resultado'] ?? 0.0);
      $factCompare = (float)($collectionCompareRow['facturacion_resultado'] ?? 0.0);
      $recaCurrent = (float)($collectionCurrentRow['recaudos_resultado'] ?? 0.0);
      $recaCompare = (float)($collectionCompareRow['recaudos_resultado'] ?? 0.0);
      $saldoCurrent = (float)($collectionCurrentRow['saldo_cartera_resultado'] ?? 0.0);
      $saldoCompare = (float)($collectionCompareRow['saldo_cartera_resultado'] ?? 0.0);
      $collectionMonthly[] = [
        'mes' => $month,
        'label' => (string)$monthLabels[$month],
        'facturacion_resultado' => $factCurrent,
        'facturacion_resultado_compare' => $factCompare,
        'recaudos_resultado' => $recaCurrent,
        'recaudos_resultado_compare' => $recaCompare,
        'saldo_cartera_resultado' => $saldoCurrent,
        'saldo_cartera_resultado_compare' => $saldoCompare,
        'variacion_facturacion_yoy_pct' => $growthPct($factCurrent, $factCompare),
        'variacion_recaudos_yoy_pct' => $growthPct($recaCurrent, $recaCompare),
        'variacion_saldo_cartera_yoy_pct' => $growthPct($saldoCurrent, $saldoCompare),
      ];
    }

    $operationalCutoffMonth = $selectedMonth > 0 ? $selectedMonth : 12;
    $hasCurrentOperationalBase = false;
    $hasCompareOperationalBase = false;
    foreach ($monthly as $row) {
      $month = (int)($row['mes'] ?? 0);
      if ($month < 1 || $month > $operationalCutoffMonth) {
        continue;
      }
      $currentAbs = abs((float)($row['ingresos_resultado'] ?? 0.0)) + abs((float)($row['gastos_resultado'] ?? 0.0));
      $compareAbs = abs((float)($row['ingresos_resultado_compare'] ?? 0.0)) + abs((float)($row['gastos_resultado_compare'] ?? 0.0));
      if ($currentAbs > 0.000001) {
        $hasCurrentOperationalBase = true;
      }
      if ($compareAbs > 0.000001) {
        $hasCompareOperationalBase = true;
      }
    }

    $cutoffMonth = $selectedMonth > 0 ? $selectedMonth : 12;
    $sumUntil = static function (array $rows, string $key, int $cutoff) : float {
      $total = 0.0;
      foreach ($rows as $row) {
        $month = (int)($row['mes'] ?? 0);
        if ($month < 1 || $month > $cutoff) {
          continue;
        }
        $total += (float)($row[$key] ?? 0.0);
      }
      return $total;
    };
    $valueAtMonth = static function (array $rows, string $key, int $month): float {
      foreach ($rows as $row) {
        if ((int)($row['mes'] ?? 0) === $month) {
          return (float)($row[$key] ?? 0.0);
        }
      }
      return 0.0;
    };

    $facturacionYtd = $sumUntil($collectionMonthly, 'facturacion_resultado', $cutoffMonth);
    $facturacionYtdCompare = $sumUntil($collectionMonthly, 'facturacion_resultado_compare', $cutoffMonth);
    $recaudosYtd = $sumUntil($collectionMonthly, 'recaudos_resultado', $cutoffMonth);
    $recaudosYtdCompare = $sumUntil($collectionMonthly, 'recaudos_resultado_compare', $cutoffMonth);
    $saldoCarteraCut = $valueAtMonth($collectionMonthly, 'saldo_cartera_resultado', $cutoffMonth);
    $saldoCarteraCutCompare = $valueAtMonth($collectionMonthly, 'saldo_cartera_resultado_compare', $cutoffMonth);
    $efectividadRecaudo = abs($facturacionYtd) > 0.000001 ? (($recaudosYtd / $facturacionYtd) * 100.0) : null;
    $efectividadRecaudoCompare = abs($facturacionYtdCompare) > 0.000001 ? (($recaudosYtdCompare / $facturacionYtdCompare) * 100.0) : null;
    $efectividadDeltaPp = ($efectividadRecaudo !== null && $efectividadRecaudoCompare !== null)
      ? ($efectividadRecaudo - $efectividadRecaudoCompare)
      : null;

    $ingresosGrowthPct = $growthPct((float)($ingresos['resultado'] ?? 0.0), (float)($ingresosCompare['resultado'] ?? 0.0));
    $gastosGrowthPct = $growthPct((float)($gastos['resultado'] ?? 0.0), (float)($gastosCompare['resultado'] ?? 0.0));
    $margenGrowthPct = $growthPct($margenResultado, $margenResultadoCompare);
    $recaudosGrowthPct = $growthPct($recaudosYtd, $recaudosYtdCompare);
    $facturacionGrowthPct = $growthPct($facturacionYtd, $facturacionYtdCompare);
    $saldoCarteraGrowthPct = $growthPct($saldoCarteraCut, $saldoCarteraCutCompare);

    $scoreHigherBetter = static function (?float $growth): int {
      if ($growth === null) {
        return 50;
      }
      if ($growth >= 10.0) {
        return 100;
      }
      if ($growth >= 0.0) {
        return 75;
      }
      if ($growth >= -10.0) {
        return 50;
      }
      return 25;
    };
    $scoreLowerBetter = static function (?float $growth): int {
      if ($growth === null) {
        return 50;
      }
      if ($growth <= -10.0) {
        return 100;
      }
      if ($growth <= 0.0) {
        return 75;
      }
      if ($growth <= 10.0) {
        return 50;
      }
      return 25;
    };
    $scoreEfectividad = static function (?float $deltaPp): int {
      if ($deltaPp === null) {
        return 50;
      }
      if ($deltaPp >= 3.0) {
        return 100;
      }
      if ($deltaPp >= 0.0) {
        return 75;
      }
      if ($deltaPp >= -3.0) {
        return 50;
      }
      return 25;
    };
    $scoreResultados = $scoreHigherBetter($margenGrowthPct);
    if ($margenResultado < 0.0) {
      $scoreResultados = min($scoreResultados, 25);
    }
    $scoreCobranza = $scoreEfectividad($efectividadDeltaPp);
    $scoreCartera = $scoreLowerBetter($saldoCarteraGrowthPct);
    $scoreGeneral = (int)round(($scoreResultados + $scoreCobranza + $scoreCartera) / 3);

    return [
      'summary' => [
        'ingresos_presupuesto' => (float)($ingresos['presupuesto'] ?? 0),
        'ingresos_resultado' => (float)($ingresos['resultado'] ?? 0),
        'gastos_presupuesto' => (float)($gastos['presupuesto'] ?? 0),
        'gastos_resultado' => (float)($gastos['resultado'] ?? 0),
        'ingresos_presupuesto_compare' => (float)($ingresosCompare['presupuesto'] ?? 0),
        'ingresos_resultado_compare' => (float)($ingresosCompare['resultado'] ?? 0),
        'gastos_presupuesto_compare' => (float)($gastosCompare['presupuesto'] ?? 0),
        'gastos_resultado_compare' => (float)($gastosCompare['resultado'] ?? 0),
        'margen_presupuesto' => $margenPresupuesto,
        'margen_resultado' => $margenResultado,
        'margen_presupuesto_compare' => $margenPresupuestoCompare,
        'margen_resultado_compare' => $margenResultadoCompare,
        'cumplimiento_margen_pct' => $cumplimientoMargen,
        'cumplimiento_margen_pct_compare' => $cumplimientoMargenCompare,
        'scope_label' => $summaryScopeLabel,
        'selected_month' => $selectedMonth,
        'compare_year' => $compareYear,
        'ingresos_growth_pct' => $ingresosGrowthPct,
        'gastos_growth_pct' => $gastosGrowthPct,
        'margen_growth_pct' => $margenGrowthPct,
        'facturacion_ytd' => $facturacionYtd,
        'facturacion_ytd_compare' => $facturacionYtdCompare,
        'facturacion_growth_pct' => $facturacionGrowthPct,
        'recaudos_ytd' => $recaudosYtd,
        'recaudos_ytd_compare' => $recaudosYtdCompare,
        'recaudos_growth_pct' => $recaudosGrowthPct,
        'saldo_cartera_corte' => $saldoCarteraCut,
        'saldo_cartera_corte_compare' => $saldoCarteraCutCompare,
        'saldo_cartera_growth_pct' => $saldoCarteraGrowthPct,
        'efectividad_recaudo_pct' => $efectividadRecaudo,
        'efectividad_recaudo_pct_compare' => $efectividadRecaudoCompare,
        'efectividad_recaudo_delta_pp' => $efectividadDeltaPp,
        'score_resultados' => $scoreResultados,
        'score_cobranza' => $scoreCobranza,
        'score_cartera' => $scoreCartera,
        'score_general' => $scoreGeneral,
        'cumplimiento_disponible' => $margenPresupuesto > 0.0,
        'has_current_operational_base' => $hasCurrentOperationalBase,
        'has_compare_operational_base' => $hasCompareOperationalBase,
      ],
      'monthly' => $monthly,
      'collection_monthly' => $collectionMonthly,
      'top_accounts' => $topAccounts,
    ];
  }
}
