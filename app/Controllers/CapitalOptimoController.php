<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Infrastructure\Database;
use App\Repositories\AreaRepository;
use App\Repositories\BalanceIndicadoresRepository;
use App\Repositories\CapitalOptimoRepository;
use App\Repositories\WaccCapmRepository;
use App\Services\RequestContextService;
use App\Services\WaccSupuestosApiService;
use Throwable;

final class CapitalOptimoController
{
  public function __construct(private Request $request) {}

  public function handle(): void
  {
    $selectedAreaId = max(1, (int)$this->request->query('area_id', 1));
    $selectedYear = max(2000, min(3000, (int)$this->request->query('anio', (int)date('Y'))));
    $selectedCompareYear = max(2000, min(3000, (int)$this->request->query('anio_comparar', $selectedYear - 1)));
    $messages = [];
    $errors = [];

    try {
      $db = Database::connection();
      $areas = (new AreaRepository($db))->all();
      $repo = new CapitalOptimoRepository($db);
      $waccRepo = new WaccCapmRepository($db);
      $balanceRepo = new BalanceIndicadoresRepository($db);
      $apiService = new WaccSupuestosApiService();

      $selectedAreaId = RequestContextService::resolveAreaId($this->request, $areas);
      $availableYears = range(2022, 2030);
      $selectedYear = RequestContextService::resolveYear($this->request, $availableYears, 2000, 3000);
      if (!in_array($selectedCompareYear, $availableYears, true)) {
        $selectedCompareYear = max(2022, $selectedYear - 1);
      }

      if ($this->request->method() === 'POST') {
        $selectedAreaId = max(1, (int)$this->request->post('area_id', $selectedAreaId));
        $selectedYear = max(2000, min(3000, (int)$this->request->post('anio', $selectedYear)));
        $selectedCompareYear = max(2000, min(3000, (int)$this->request->post('anio_comparar', $selectedYear - 1)));
        $action = strtolower(trim((string)$this->request->post('action', '')));

      try {
        if ($action === 'save_inputs') {
          $currentInputs = $repo->getInputs($selectedAreaId, $selectedYear) ?? [];
          $tasaBancoBase = $this->parseNumeric((string)$this->request->post('tasa_banco_base_pct', '0'));
          $ibr = $this->parseNumeric((string)$this->request->post('ibr_pct', '0'));
          $usarIbr = (int)$this->request->post('usar_ibr', 0) === 1 ? 1 : 0;
          $tasaTotalCobrada = $tasaBancoBase + ($usarIbr === 1 ? $ibr : 0.0);
          $repo->saveInputs($selectedAreaId, $selectedYear, [
            'mercado_fecha_corte' => (string)($currentInputs['mercado_fecha_corte'] ?? ''),
            'mercado_fuente' => (string)($currentInputs['mercado_fuente'] ?? ''),
            'acciones' => $this->parseNumeric((string)$this->request->post('acciones', '0')),
            'flujos_anuales' => $this->parseNumeric((string)$this->request->post('flujos_anuales', '0')),
            'tasa_banco_base_pct' => $tasaBancoBase,
            'spread_ibr_pct' => $tasaTotalCobrada,
            'ibr_pct' => $ibr,
            'usar_ibr' => $usarIbr,
            'beta_u' => $this->parseNumeric((string)$this->request->post('beta_u', '0')),
            'beta_l_ref' => $this->parseNumeric((string)$this->request->post('beta_l_ref', '0')),
            'rf_pct' => $this->parseNumeric((string)$this->request->post('rf_pct', '0')),
            'rm_pct' => $this->parseNumeric((string)$this->request->post('rm_pct', '0')),
            'impuesto_pct' => $this->parseNumeric((string)$this->request->post('impuesto_pct', '0')),
            'deuda_valor' => $this->parseNumeric((string)$this->request->post('deuda_valor', '0')),
            'patrimonio_valor' => $this->parseNumeric((string)$this->request->post('patrimonio_valor', '0')),
            'notas' => trim((string)$this->request->post('notas', '')),
          ]);
          $messages[] = 'Supuestos de Capital Optimo guardados.';
        } elseif ($action === 'save_escenarios') {
          $wdList = (array)$this->request->post('wd_pct', []);
          $kdList = (array)$this->request->post('kd_pct', []);
          $rows = [];
          $count = max(count($wdList), count($kdList));
          for ($i = 0; $i < $count; $i++) {
            $rows[] = [
              'orden' => $i + 1,
              'wd_pct' => $this->parseNumeric((string)($wdList[$i] ?? '0')),
              'kd_pct' => $this->parseNumeric((string)($kdList[$i] ?? '0')),
            ];
          }
          $repo->saveEscenarios($selectedAreaId, $selectedYear, $rows);
          $messages[] = 'Escenarios de deuda guardados.';
        } elseif ($action === 'sync_supuestos_api') {
          $apiResponse = $apiService->fetch($selectedAreaId, $selectedYear);
          if ((bool)($apiResponse['ok'] ?? false) !== true) {
            $errors[] = (string)($apiResponse['message'] ?? 'No fue posible sincronizar desde API.');
          } else {
            $values = (array)($apiResponse['values'] ?? []);
            $supuestosActuales = $repo->getInputs($selectedAreaId, $selectedYear) ?? [];
            $repo->saveInputs($selectedAreaId, $selectedYear, array_merge($supuestosActuales, [
              'rf_pct' => (float)($values['rf_pct'] ?? 0.0),
              'rm_pct' => (float)($values['rm_pct'] ?? 0.0),
              'beta_u' => (float)($values['beta_u'] ?? 0.0),
              'impuesto_pct' => (float)($values['impuesto_pct'] ?? 0.0),
              'mercado_fecha_corte' => (new \DateTimeImmutable('now', new \DateTimeZone('America/Bogota')))->format('Y-m-d H:i:s'),
              'mercado_fuente' => 'API WACC interna',
            ]));
            $messages[] = 'Supuestos base sincronizados desde API WACC.';
          }
        } elseif ($action === 'sync_market_rates') {
          $supuestosActuales = $repo->getInputs($selectedAreaId, $selectedYear) ?? [];
          $banrep = $this->fetchBanrepIbrRate();
          $damodaran = $this->fetchDamodaranErp();
          if ((bool)($banrep['ok'] ?? false) !== true) {
            $errors[] = (string)($banrep['message'] ?? 'No fue posible consultar IBR (BanRep).');
          } else {
            $rfPct = (float)($banrep['rate_pct'] ?? 0.0);
            $ibrPct = $rfPct;
            $erpPct = (bool)($damodaran['ok'] ?? false) ? (float)($damodaran['erp_pct'] ?? 0.0) : 4.67;
            $rmPct = $rfPct + max(0.0, $erpPct);
            $repo->saveInputs($selectedAreaId, $selectedYear, array_merge($supuestosActuales, [
              'ibr_pct' => $ibrPct,
              'rf_pct' => $rfPct,
              'rm_pct' => $rmPct,
              'mercado_fecha_corte' => trim((string)($banrep['date_label'] ?? '')) !== '' ? (string)$banrep['date_label'] : (new \DateTimeImmutable('now', new \DateTimeZone('America/Bogota')))->format('Y-m-d'),
              'mercado_fuente' => (bool)($damodaran['ok'] ?? false)
                ? 'BanRep IBR + Damodaran ERP'
                : 'BanRep IBR + ERP referencia 4.67%',
            ]));
            $messages[] = 'Mercado actualizado: IBR/Rf desde BanRep y Rm calibrado con ERP de Damodaran.';
            if ((bool)($damodaran['ok'] ?? false) !== true) {
              $errors[] = (string)($damodaran['message'] ?? 'No fue posible leer ERP de Damodaran. Se uso ERP 4.67%.');
            }
          }
        }
      } catch (Throwable $e) {
        $errors[] = $e->getMessage();
      }
      }

      $waccSupuestos = $waccRepo->getSupuestos($selectedAreaId, $selectedYear) ?? [];
      $inputs = $repo->getInputs($selectedAreaId, $selectedYear);
      if (!is_array($inputs)) {
        $inputs = $this->defaultInputsFromWacc($waccSupuestos);
      } else {
        $inputs = array_merge($this->defaultInputsFromWacc($waccSupuestos), $inputs);
      }
      $inputs = $this->enrichInputsWithBusinessDefaults($inputs, $waccSupuestos, $balanceRepo, $selectedAreaId, $selectedYear);

      $escenarios = $repo->listEscenarios($selectedAreaId, $selectedYear);
      if ($escenarios === []) {
        $escenarios = $this->defaultEscenarios((float)($inputs['tasa_banco_base_pct'] ?? 0.0));
      }

      $simulation = $this->simulate($inputs, $escenarios);
      $historical = $this->buildHistorical($repo, $waccRepo, $selectedAreaId, $availableYears, $selectedYear, $escenarios);
      $judgementMatrix = $this->buildJudgementMatrix($inputs, $simulation);
      $legendRows = $this->buildLegendRows();
      $excelFormulaRows = $this->excelFormulaRows();
      $valuationFormulaRows = $this->valuationFormulaRows();
      $chartCompare = $this->buildChartCompare($historical, $selectedYear, $selectedCompareYear);
      $decisionPanel = $this->buildDecisionPanel($inputs, $simulation);
      $executionPlan = $this->buildExecutionPlan($decisionPanel);
      $reportMode = (int)$this->request->query('print_decision', 0) === 1;

      $title = 'Capital Optimo';
      $apiConfigured = $apiService->isConfigured();
      $viewPath = $reportMode
        ? dirname(__DIR__) . '/Views/finanzas/modulos/capital_optimo_reporte.php'
        : dirname(__DIR__) . '/Views/finanzas/modulos/capital_optimo.php';
      require $viewPath;
    } catch (Throwable $e) {
      $title = 'Capital Optimo';
      $summary = 'Ocurrio un error interno en el modulo. Revisa configuracion de base de datos/APIs y vuelve a intentar.';
      $nextSteps = [
        'Validar que la tabla finanzas_capital_optimo_inputs exista y tenga las columnas nuevas.',
        'Revisar log PHP/Apache del servidor para ver el detalle tecnico del error.',
        'Confirmar despliegue completo de archivos del modulo Capital Optimo.',
        'Detalle tecnico: ' . $e->getMessage(),
      ];
      $areaId = $selectedAreaId;
      $anio = $selectedYear;
      $viewPath = dirname(__DIR__) . '/Views/finanzas/modulos/en_construccion.php';
      require $viewPath;
    }
  }

  /**
   * @param array<string,mixed> $wacc
   * @return array<string,mixed>
   */
  private function defaultInputsFromWacc(array $wacc): array
  {
    return [
      'acciones' => 18000.0,
      'flujos_anuales' => (float)($wacc['nopat_anual'] ?? 0.0),
      'tasa_banco_base_pct' => 5.0,
      'spread_ibr_pct' => 0.0,
      'ibr_pct' => (float)($wacc['rf_pct'] ?? 0.0),
      'usar_ibr' => 1,
      'beta_u' => (float)($wacc['beta_u'] ?? 1.2),
      'beta_l_ref' => 0.0,
      'rf_pct' => (float)($wacc['rf_pct'] ?? 5.0),
      'rm_pct' => (float)($wacc['rm_pct'] ?? 15.0),
      'impuesto_pct' => (float)($wacc['impuesto_pct'] ?? 30.0),
      'deuda_valor' => (float)($wacc['deuda_valor'] ?? 0.0),
      'patrimonio_valor' => (float)($wacc['patrimonio_valor'] ?? 0.0),
      'mercado_fecha_corte' => '',
      'mercado_fuente' => '',
      'notas' => trim((string)($wacc['notas'] ?? '')),
    ];
  }

  /**
   * @param array<string,mixed> $inputs
   * @param array<string,mixed> $waccSupuestos
   * @return array<string,mixed>
   */
  private function enrichInputsWithBusinessDefaults(
    array $inputs,
    array $waccSupuestos,
    BalanceIndicadoresRepository $balanceRepo,
    int $areaId,
    int $selectedYear
  ): array {
    if ((float)($inputs['acciones'] ?? 0.0) <= 0.000001) {
      $inputs['acciones'] = 18000.0;
    }

    $balanceData = $this->resolveBalanceDataForTargetYear($balanceRepo, $balanceRepo->years(), $areaId, $selectedYear);
    if ((float)($inputs['deuda_valor'] ?? 0.0) <= 0.000001 && (bool)($balanceData['disponible'] ?? false)) {
      $deudaFinanciera = (float)($balanceData['deuda_financiera_valor'] ?? 0.0);
      $inputs['deuda_valor'] = $deudaFinanciera > 0.000001
        ? $deudaFinanciera
        : (float)($balanceData['pasivo_valor'] ?? 0.0);
    }
    if ((float)($inputs['patrimonio_valor'] ?? 0.0) <= 0.000001 && (bool)($balanceData['disponible'] ?? false)) {
      $inputs['patrimonio_valor'] = (float)($balanceData['patrimonio_valor'] ?? 0.0);
    }

    if ($selectedYear >= 2026) {
      // Regla solicitada: desde 2026 tomar referencia estricta del ultimo balance disponible.
      $inputs['flujos_anuales'] = (float)($balanceData['patrimonio_valor'] ?? 0.0);
      $inputs['flujos_origen'] = 'ultimo_balance';
    } elseif ((float)($inputs['flujos_anuales'] ?? 0.0) <= 0.000001) {
      $inputs['flujos_anuales'] = $this->deriveFlujoAnual($waccSupuestos);
      $inputs['flujos_origen'] = 'wacc_base';
    }

    $deuda = max(0.0, (float)($inputs['deuda_valor'] ?? 0.0));
    $patrimonio = max(0.0, (float)($inputs['patrimonio_valor'] ?? 0.0));
    $tax = max(0.0, min(1.0, ((float)($inputs['impuesto_pct'] ?? 0.0)) / 100.0));
    $total = $deuda + $patrimonio;
    $deRatio = $patrimonio > 0.000001 ? ($deuda / $patrimonio) : 0.0;
    $betaU = (float)($inputs['beta_u'] ?? 0.0);
    $betaL = $betaU * (1.0 + (1.0 - $tax) * $deRatio);
    $inputs['beta_l_ref'] = $betaL;

    if ((float)($inputs['tasa_banco_base_pct'] ?? 0.0) <= 0.000001) {
      $inputs['tasa_banco_base_pct'] = 5.0;
    }
    $inputs['spread_ibr_pct'] = (float)($inputs['tasa_banco_base_pct'] ?? 0.0)
      + ((int)($inputs['usar_ibr'] ?? 1) === 1 ? (float)($inputs['ibr_pct'] ?? 0.0) : 0.0);
    if (!isset($inputs['balance_source_year'])) {
      $inputs['balance_source_year'] = (int)($balanceData['source_year'] ?? 0);
      $inputs['balance_updated_at'] = (string)($balanceData['updated_at'] ?? '');
    }
    return $inputs;
  }

  /**
   * @return array<int,array<string,string>>
   */
  private function excelFormulaRows(): array
  {
    return [
      ['celda' => 'D20', 'concepto' => 'We', 'formula' => '=1-C20'],
      ['celda' => 'E20', 'concepto' => 'D/C', 'formula' => '=C20/D20'],
      ['celda' => 'F20', 'concepto' => 'Kd after tax', 'formula' => '=B20*(1-$C$7)'],
      ['celda' => 'G20', 'concepto' => 'Beta apalancada', 'formula' => '=$C$4*(1+(1-$C$7)*E20)'],
      ['celda' => 'H20', 'concepto' => 'Ke CAPM', 'formula' => '=$C$6+G20*($C$5-$C$6)'],
      ['celda' => 'I20', 'concepto' => 'WACC', 'formula' => '=C20*F20 + D20*H20'],
      ['celda' => 'J20', 'concepto' => 'Valor de la empresa', 'formula' => '=($C$8*(1-$C$7))/I20'],
      ['celda' => 'K20', 'concepto' => 'Valor mercado deuda', 'formula' => '=J20*C20'],
      ['celda' => 'L20', 'concepto' => 'Valor mercado capital', 'formula' => '=J20*D20'],
      ['celda' => 'M20', 'concepto' => 'Acciones base ponderadas', 'formula' => '=$C$9*D20'],
      ['celda' => 'N20', 'concepto' => 'Precio por accion', 'formula' => '=L20/M20'],
      ['celda' => 'O20', 'concepto' => 'Acciones recompradas', 'formula' => '=K20/N20'],
      ['celda' => 'P20', 'concepto' => 'Acciones post recompra', 'formula' => '=$C$9-O20'],
      ['celda' => 'Q20', 'concepto' => 'Gasto por interes', 'formula' => '=K20*B20'],
      ['celda' => 'R20', 'concepto' => 'Utilidad neta', 'formula' => '=($C$8-Q20)*(1-$C$7)'],
      ['celda' => 'S20', 'concepto' => 'UPA', 'formula' => '=R20/P20'],
      ['celda' => 'C11', 'concepto' => 'Valor maximo empresa', 'formula' => '=MAX(J20:J29)'],
      ['celda' => 'C12', 'concepto' => 'Precio maximo accion', 'formula' => '=MAX(N20:N29)'],
    ];
  }

  /**
   * @param array<int,array<string,mixed>> $historical
   * @return array<string,mixed>
   */
  private function buildChartCompare(array $historical, int $selectedYear, int $compareYear): array
  {
    $selected = null;
    $previous = null;
    foreach ($historical as $row) {
      $year = (int)($row['anio'] ?? 0);
      if ($year === $selectedYear) {
        $selected = $row;
      } elseif ($year === $compareYear) {
        $previous = $row;
      }
    }
    $hasSelectedData = is_array($selected);
    $hasCompareData = is_array($previous);
    if (!$hasSelectedData) {
      $selected = ['anio' => $selectedYear, 'wacc_optimo_pct' => 0.0, 'wd_optimo_pct' => 0.0, 'we_optimo_pct' => 0.0, 'valor_empresa_max' => 0.0, 'precio_accion_max' => 0.0];
    }
    if (!$hasCompareData) {
      $previous = ['anio' => $compareYear, 'wacc_optimo_pct' => 0.0, 'wd_optimo_pct' => 0.0, 'we_optimo_pct' => 0.0, 'valor_empresa_max' => 0.0, 'precio_accion_max' => 0.0];
    }
    return [
      'labels' => [(string)($previous['anio'] ?? ($selectedYear - 1)), (string)($selected['anio'] ?? $selectedYear)],
      'wacc' => [(float)($previous['wacc_optimo_pct'] ?? 0.0), (float)($selected['wacc_optimo_pct'] ?? 0.0)],
      'valor' => [(float)($previous['valor_empresa_max'] ?? 0.0), (float)($selected['valor_empresa_max'] ?? 0.0)],
      'precio' => [(float)($previous['precio_accion_max'] ?? 0.0), (float)($selected['precio_accion_max'] ?? 0.0)],
      'has_selected_data' => $hasSelectedData,
      'has_compare_data' => $hasCompareData,
      'selected_year' => $selectedYear,
      'compare_year' => $compareYear,
    ];
  }

  /**
   * @param array<string,mixed> $inputs
   * @param array<string,mixed> $simulation
   * @return array<string,mixed>
   */
  private function buildDecisionPanel(array $inputs, array $simulation): array
  {
    $rows = (array)($simulation['rows'] ?? []);
    $best = (array)($simulation['best_by_value'] ?? []);
    $current = is_array($rows[0] ?? null) ? (array)$rows[0] : [];

    $currentWd = (float)($current['wd_pct'] ?? 0.0);
    $targetWd = (float)($best['wd_pct'] ?? 0.0);
    $currentWacc = (float)($current['wacc_pct'] ?? 0.0);
    $targetWacc = (float)($best['wacc_pct'] ?? 0.0);
    $targetValue = (float)($best['valor_empresa'] ?? 0.0);
    $targetPrice = (float)($best['precio_accion'] ?? 0.0);

    $ibr = (float)($inputs['ibr_pct'] ?? 0.0);
    $spread = (float)($inputs['spread_ibr_pct'] ?? 0.0);
    $base = (float)($inputs['tasa_banco_base_pct'] ?? 0.0);
    $usarIbr = (int)($inputs['usar_ibr'] ?? 1) === 1;
    $currentOffer = $base + ($usarIbr ? $ibr : 0.0) + $spread;

    // Tasa umbral simple: Kd donde el valor objetivo cae al valor actual (aprox).
    $currentValue = (float)($current['valor_empresa'] ?? 0.0);
    $targetKd = (float)($best['kd_pct'] ?? $currentOffer);
    $maxKd = $targetKd;
    foreach ($rows as $r) {
      if (!is_array($r)) {
        continue;
      }
      $v = (float)($r['valor_empresa'] ?? 0.0);
      $kd = (float)($r['kd_pct'] ?? 0.0);
      if ($v >= $currentValue && $kd > $maxKd) {
        $maxKd = $kd;
      }
    }

    $deudaActual = max(0.0, (float)($inputs['deuda_valor'] ?? 0.0));
    $patrimonioActual = max(0.0, (float)($inputs['patrimonio_valor'] ?? 0.0));
    $capitalActual = $deudaActual + $patrimonioActual;
    $deudaObjetivo = $capitalActual > 0.000001 ? ($capitalActual * ($targetWd / 100.0)) : 0.0;
    $montoAdicional = max(0.0, $deudaObjetivo - $deudaActual);
    $montoMaximoComprometer = max($montoAdicional, $deudaActual * 0.35);

    $signal = 'verde';
    $action = 'Mantener plan y negociar tasa dentro de objetivo.';
    if ($targetWd > 65.0 || $targetWacc > $currentWacc) {
      $signal = 'rojo';
      $action = 'No incrementar deuda en estas condiciones. Priorizar refinanciacion y mejora operativa.';
    } elseif ($targetWd > 55.0 || $targetWacc > ($currentWacc - 0.10)) {
      $signal = 'amarillo';
      $action = 'Crece valor, pero con vigilancia: fijar cupo y tasa techo antes de firmar.';
    }

    return [
      'estructura_actual' => ['wd_pct' => $currentWd, 'we_pct' => max(0.0, 100.0 - $currentWd), 'wacc_pct' => $currentWacc],
      'estructura_objetivo' => ['wd_pct' => $targetWd, 'we_pct' => max(0.0, 100.0 - $targetWd), 'wacc_pct' => $targetWacc],
      'tasa_objetivo_pct' => $targetKd,
      'tasa_maxima_pct' => $maxKd,
      'tasa_oferta_actual_pct' => $currentOffer,
      'valor_empresa_objetivo' => $targetValue,
      'precio_accion_objetivo' => $targetPrice,
      'monto_adicional_recomendado' => $montoAdicional,
      'monto_maximo_comprometer' => $montoMaximoComprometer,
      'signal' => $signal,
      'action' => $action,
    ];
  }

  /**
   * @param array<string,mixed> $decisionPanel
   * @return array<int,string>
   */
  private function buildExecutionPlan(array $decisionPanel): array
  {
    $signal = strtolower(trim((string)($decisionPanel['signal'] ?? 'amarillo')));
    $targetRate = (float)($decisionPanel['tasa_objetivo_pct'] ?? 0.0);
    $maxRate = (float)($decisionPanel['tasa_maxima_pct'] ?? 0.0);
    $maxDebt = (float)($decisionPanel['monto_maximo_comprometer'] ?? 0.0);
    if ($signal === 'rojo') {
      return [
        'No firmar nuevo credito hasta ajustar estructura y cobertura.',
        'Renegociar tasa total por debajo de ' . number_format($targetRate, 2, ',', '.') . '%.',
        'Definir tope temporal de deuda nueva en ' . number_format($maxDebt, 2, ',', '.') . '.',
        'Activar plan de eficiencia operativa para mejorar spread ROA - WACC.',
      ];
    }
    if ($signal === 'amarillo') {
      return [
        'Negociar tasa objetivo <= ' . number_format($targetRate, 2, ',', '.') . '%.',
        'No exceder tasa maxima de ' . number_format($maxRate, 2, ',', '.') . '% para no destruir valor.',
        'Aprobar endeudamiento por tramos, con tope acumulado de ' . number_format($maxDebt, 2, ',', '.') . '.',
        'Monitorear mensual WACC, cobertura y liquidez.',
      ];
    }
    return [
      'Ejecutar cierre financiero dentro de la tasa objetivo <= ' . number_format($targetRate, 2, ',', '.') . '%.',
      'Mantener disciplina para no superar tasa maxima de ' . number_format($maxRate, 2, ',', '.') . '%.',
      'Comprometer deuda nueva con tope tecnico de ' . number_format($maxDebt, 2, ',', '.') . '.',
      'Revisar trimestralmente estructura objetivo y actualizar comparativos.',
    ];
  }

  /**
   * @return array<int,array<string,string>>
   */
  private function valuationFormulaRows(): array
  {
    return [
      [
        'grupo' => 'Base CAPM + WACC',
        'nombre' => 'Beta apalancada',
        'formula' => 'BetaL = BetaU * [1 + (1 - t) * (D/E)]',
        'nota' => 'Ajusta riesgo del patrimonio por nivel de deuda.',
      ],
      [
        'grupo' => 'Base CAPM + WACC',
        'nombre' => 'Costo del patrimonio (CAPM)',
        'formula' => 'Ke = Rf + BetaL * (Rm - Rf)',
        'nota' => 'Rendimiento exigido por accionistas.',
      ],
      [
        'grupo' => 'Base CAPM + WACC',
        'nombre' => 'WACC',
        'formula' => 'WACC = Wd * Kd * (1 - t) + We * Ke',
        'nota' => 'Costo promedio ponderado de capital.',
      ],
      [
        'grupo' => 'Aproximacion Excel',
        'nombre' => 'Valor empresa (perpetuidad simple)',
        'formula' => 'V0 = [EBIT * (1 - t)] / WACC',
        'nota' => 'Aproximacion sin crecimiento explicito.',
      ],
      [
        'grupo' => 'Valoracion con crecimiento',
        'nombre' => 'Perpetuidad con crecimiento (Gordon)',
        'formula' => 'V0 = FCF1 / (WACC - g), con FCF1 = FCF0 * (1 + g)',
        'nota' => 'Requiere g < WACC.',
      ],
      [
        'grupo' => 'Valoracion con horizonte + perpetuidad',
        'nombre' => 'DCF explicito + valor terminal',
        'formula' => 'V0 = Σ[FCFt/(1+WACC)^t] + [FCF(n+1)/(WACC-g)]/(1+WACC)^n',
        'nota' => 'Suma horizonte proyectado y perpetuidad terminal.',
      ],
      [
        'grupo' => 'Valor patrimonial',
        'nombre' => 'Valor del equity',
        'formula' => 'Equity = ValorEmpresa - DeudaMercado',
        'nota' => 'Valor atribuible a accionistas.',
      ],
      [
        'grupo' => 'Valor por accion',
        'nombre' => 'Precio estimado',
        'formula' => 'PrecioAccion = Equity / NumeroAcciones',
        'nota' => 'Indicador final para socios/accionistas.',
      ],
    ];
  }

  /**
   * @param array<string,mixed> $waccSupuestos
   */
  private function deriveFlujoAnual(array $waccSupuestos): float
  {
    $nopat = (float)($waccSupuestos['nopat_anual'] ?? 0.0);
    if ($nopat > 0.000001) {
      return $nopat;
    }
    $flujosText = trim((string)($waccSupuestos['flujos_proyecto_text'] ?? ''));
    if ($flujosText === '') {
      return 0.0;
    }
    $parts = preg_split('/[\n,;|]+/', $flujosText) ?: [];
    $sum = 0.0;
    $count = 0;
    foreach ($parts as $part) {
      $value = $this->parseNumeric((string)$part);
      if (abs($value) > 0.000001) {
        $sum += $value;
        $count++;
      }
    }
    return $count > 0 ? ($sum / $count) : 0.0;
  }

  /**
   * @return array<int,array<string,mixed>>
   */
  private function defaultEscenarios(float $baseKdPct): array
  {
    $wd = [0, 10, 20, 30, 40, 50, 60, 70, 80, 90];
    $kd = [8.00, 8.00, 8.10, 8.50, 9.00, 11.00, 14.00, 17.00, 20.00, 23.00];
    $out = [];
    foreach ($wd as $i => $wdPct) {
      $out[] = [
        'orden' => $i + 1,
        'wd_pct' => (float)$wdPct,
        'kd_pct' => $baseKdPct > 0 ? $baseKdPct : (float)$kd[$i],
      ];
    }
    return $out;
  }

  /**
   * @param array<string,mixed> $inputs
   * @param array<int,array<string,mixed>> $escenarios
   * @return array<string,mixed>
   */
  private function simulate(array $inputs, array $escenarios): array
  {
    $rows = [];
    $bestByValue = null;
    $bestByPrice = null;
    $flujos = max(0.0, (float)($inputs['flujos_anuales'] ?? 0.0));
    $acciones = max(0.0, (float)($inputs['acciones'] ?? 0.0));
    $betaU = (float)($inputs['beta_u'] ?? 0.0);
    $rf = ((float)($inputs['rf_pct'] ?? 0.0)) / 100.0;
    $rm = ((float)($inputs['rm_pct'] ?? 0.0)) / 100.0;
    $tax = ((float)($inputs['impuesto_pct'] ?? 0.0)) / 100.0;
    $baseRate = (float)($inputs['tasa_banco_base_pct'] ?? 0.0);
    $ibrPct = (float)($inputs['ibr_pct'] ?? 0.0);
    $tasaTotalCobradaPct = (float)($inputs['spread_ibr_pct'] ?? ($baseRate + $ibrPct));
    $usarIbr = (int)($inputs['usar_ibr'] ?? 1) === 1;

    $kdStepPp = 0.10; // incremento de una decima por tramo
    foreach ($escenarios as $idx => $scenario) {
      $wdPct = max(0.0, min(100.0, (float)($scenario['wd_pct'] ?? 0.0)));
      $wePct = max(0.0, 100.0 - $wdPct);
      $wd = $wdPct / 100.0;
      $we = $wePct / 100.0;

      $offerKd = $usarIbr ? $tasaTotalCobradaPct : $baseRate;
      $kdPct = $offerKd + ($idx * $kdStepPp);
      $kd = $kdPct / 100.0;

      $deRatio = $we > 0.0000001 ? ($wd / $we) : 0.0;
      $kdAfterTax = $kd * (1.0 - $tax);
      $betaL = $betaU * (1.0 + (1.0 - $tax) * $deRatio);
      $ke = $rf + $betaL * ($rm - $rf);
      $wacc = ($wd * $kdAfterTax) + ($we * $ke);
      $valorEmpresa = $wacc > 0.0000001 ? (($flujos * (1.0 - $tax)) / $wacc) : 0.0;
      $valorDeuda = $valorEmpresa * $wd;
      $valorCapital = $valorEmpresa * $we;
      $precioAccion = $acciones > 0.0000001 ? ($valorCapital / $acciones) : 0.0;

      $row = [
        'orden' => (int)($scenario['orden'] ?? 0),
        'wd_pct' => $wdPct,
        'we_pct' => $wePct,
        'kd_pct' => $kdPct,
        'kd_after_tax_pct' => $kdAfterTax * 100.0,
        'de_ratio' => $deRatio,
        'beta_l' => $betaL,
        'ke_pct' => $ke * 100.0,
        'wacc_pct' => $wacc * 100.0,
        'valor_empresa' => $valorEmpresa,
        'valor_deuda' => $valorDeuda,
        'valor_capital' => $valorCapital,
        'precio_accion' => $precioAccion,
      ];
      $rows[] = $row;
      if ($bestByValue === null || $row['valor_empresa'] > $bestByValue['valor_empresa']) {
        $bestByValue = $row;
      }
      if ($bestByPrice === null || $row['precio_accion'] > $bestByPrice['precio_accion']) {
        $bestByPrice = $row;
      }
    }

    return [
      'rows' => $rows,
      'best_by_value' => $bestByValue,
      'best_by_price' => $bestByPrice,
    ];
  }

  /**
   * @param array<int,int> $availableYears
   * @param array<int,array<string,mixed>> $baseEscenarios
   * @return array<int,array<string,mixed>>
   */
  private function buildHistorical(
    CapitalOptimoRepository $repo,
    WaccCapmRepository $waccRepo,
    int $areaId,
    array $availableYears,
    int $selectedYear,
    array $baseEscenarios
  ): array {
    $years = array_values(array_unique(array_map('intval', $availableYears)));
    if (!in_array($selectedYear, $years, true)) {
      $years[] = $selectedYear;
    }
    rsort($years);
    $out = [];
    foreach ($years as $year) {
      $wacc = $waccRepo->getSupuestos($areaId, $year) ?? [];
      $inputs = $repo->getInputs($areaId, $year);
      $inputs = is_array($inputs) ? array_merge($this->defaultInputsFromWacc($wacc), $inputs) : $this->defaultInputsFromWacc($wacc);
      $escenarios = $repo->listEscenarios($areaId, $year);
      if ($escenarios === []) {
        $escenarios = $baseEscenarios;
      }
      $sim = $this->simulate($inputs, $escenarios);
      $best = (array)($sim['best_by_value'] ?? []);
      $out[] = [
        'anio' => $year,
        'wacc_optimo_pct' => isset($best['wacc_pct']) ? (float)$best['wacc_pct'] : 0.0,
        'wd_optimo_pct' => isset($best['wd_pct']) ? (float)$best['wd_pct'] : 0.0,
        'we_optimo_pct' => isset($best['we_pct']) ? (float)$best['we_pct'] : 0.0,
        'valor_empresa_max' => isset($best['valor_empresa']) ? (float)$best['valor_empresa'] : 0.0,
        'precio_accion_max' => isset($best['precio_accion']) ? (float)$best['precio_accion'] : 0.0,
      ];
    }
    return $out;
  }

  private function parseNumeric(string $raw): float
  {
    $value = trim($raw);
    if ($value === '') {
      return 0.0;
    }
    $value = str_replace(["\xc2\xa0", ' '], '', $value);
    $value = str_replace('.', '', $value);
    $value = str_replace(',', '.', $value);
    return is_numeric($value) ? (float)$value : 0.0;
  }

  /**
   * @param array<int,int> $balanceYears
   * @return array<string,mixed>
   */
  private function resolveBalanceDataForTargetYear(
    BalanceIndicadoresRepository $balanceRepository,
    array $balanceYears,
    int $areaId,
    int $targetYear
  ): array {
    if (!method_exists($balanceRepository, 'comparativeByYear')) {
      return ['disponible' => false];
    }
    $years = array_values(array_unique(array_map('intval', $balanceYears)));
    rsort($years, SORT_NUMERIC);
    $sourceYear = null;
    foreach ($years as $y) {
      if ($y <= $targetYear) {
        $sourceYear = $y;
        break;
      }
    }
    if ($sourceYear === null && $years !== []) {
      $sourceYear = $years[0];
    }
    if ($sourceYear === null) {
      return ['disponible' => false];
    }
    $compareYear = $sourceYear;
    foreach ($years as $y) {
      if ($y < $sourceYear) {
        $compareYear = $y;
        break;
      }
    }
    $comparative = $balanceRepository->comparativeByYear($sourceYear, $compareYear, 500, $areaId);
    $structured = isset($comparative['structured_rows']) && is_array($comparative['structured_rows'])
      ? (array)$comparative['structured_rows'] : [];
    $root = [];
    foreach ($structured as $row) {
      if (!is_array($row) || (int)($row['nivel'] ?? 0) !== 1) {
        continue;
      }
      $code = trim((string)($row['codigo'] ?? ''));
      if ($code !== '') {
        $root[$code] = $row;
      }
    }
    $updated = method_exists($balanceRepository, 'lastUpdateByYear')
      ? (string)$balanceRepository->lastUpdateByYear($sourceYear)
      : '';
    $deudaFinanciera = $this->extractFinancialDebtFromStructuredRows($structured);
    return [
      'disponible' => isset($root['2'], $root['3']),
      'source_year' => $sourceYear,
      'updated_at' => trim($updated),
      'pasivo_valor' => (float)(is_array($root['2'] ?? null) ? ($root['2']['total_year'] ?? 0.0) : 0.0),
      'patrimonio_valor' => (float)(is_array($root['3'] ?? null) ? ($root['3']['total_year'] ?? 0.0) : 0.0),
      'deuda_financiera_valor' => $deudaFinanciera,
    ];
  }

  /**
   * Suma deuda financiera usando cuentas de balance asociadas a obligaciones financieras,
   * evitando tomar pasivo total.
   *
   * @param array<int,mixed> $rows
   */
  private function extractFinancialDebtFromStructuredRows(array $rows): float
  {
    $sum = 0.0;
    $codePrefixes = [
      '2105', // Obligaciones financieras nacionales
      '2115', // Obligaciones financieras del exterior
      '2205', // Proveedores (se filtra por nombre, no se suma por prefijo)
      '2305', // Cuentas por pagar (igual, controlado por nombre)
    ];
    $nameTokens = [
      'OBLIGACIONES FINANCIERAS',
      'CREDITO',
      'CREDITOS',
      'PRESTAMO',
      'PRESTAMOS',
      'LEASING',
      'DEUDA FINANCIERA',
      'PAGARES',
      'BANCARIO',
    ];
    foreach ($rows as $row) {
      if (!is_array($row)) {
        continue;
      }
      $nivel = (int)($row['nivel'] ?? 0);
      if ($nivel <= 0) {
        continue;
      }
      $code = preg_replace('/\D+/', '', (string)($row['codigo'] ?? '')) ?? '';
      $name = strtoupper(trim((string)($row['nombre'] ?? '')));
      $value = (float)($row['total_year'] ?? 0.0);
      if ($value <= 0.0) {
        continue;
      }

      $matchByPrefix = false;
      foreach ($codePrefixes as $prefix) {
        if ($prefix === '2205' || $prefix === '2305') {
          continue;
        }
        if ($code !== '' && str_starts_with($code, $prefix)) {
          $matchByPrefix = true;
          break;
        }
      }

      $matchByName = false;
      foreach ($nameTokens as $token) {
        if ($name !== '' && str_contains($name, $token)) {
          $matchByName = true;
          break;
        }
      }

      // Evita sumar cuentas operativas de pasivo que no son deuda financiera.
      if ($matchByPrefix || $matchByName) {
        $sum += $value;
      }
    }
    return $sum;
  }

  /**
   * @return array{ok:bool,rate_pct?:float,date_label?:string,message?:string}
   */
  private function fetchBanrepIbrRate(): array
  {
    $url = 'https://totoro.banrep.gov.co/estadisticas-economicas/';
    $html = $this->httpGetText($url, 20);
    if ($html === null || trim($html) === '') {
      return ['ok' => false, 'message' => 'No se pudo leer BanRep en este momento.'];
    }
    $pattern = '/Indicador Bancario de Referencia \\(IBR\\) overnight, nominal.*?'
      . '<span class="valor-indicador-principal">\\s*([0-9\\.,]+)\\s*%\\s*<\\/span>.*?'
      . '<span class="fecha-indicador-principal">\\s*([^<]+)\\s*<\\/span>/si';
    if (!preg_match($pattern, $html, $m)) {
      return ['ok' => false, 'message' => 'BanRep cambio formato de IBR.'];
    }
    $rate = $this->parseNumeric((string)($m[1] ?? ''));
    if ($rate <= 0.000001) {
      return ['ok' => false, 'message' => 'IBR no valido desde BanRep.'];
    }
    return [
      'ok' => true,
      'rate_pct' => $rate,
      'date_label' => trim((string)($m[2] ?? '')),
    ];
  }

  /**
   * @return array{ok:bool,erp_pct?:float,year?:int,message?:string}
   */
  private function fetchDamodaranErp(): array
  {
    $url = 'https://pages.stern.nyu.edu/~adamodar/New_Home_Page/datafile/histimpl.html';
    $html = $this->httpGetText($url, 20);
    if ($html === null || trim($html) === '') {
      return ['ok' => false, 'message' => 'No se pudo leer Damodaran ERP.'];
    }
    if (!preg_match_all('/<tr>\\s*<td[^>]*>\\s*(\\d{4})\\s*<\\/td>.*?<td[^>]*>\\s*([0-9\\.,-]+)\\s*<\\/td>\\s*<\\/tr>/si', $html, $matches, PREG_SET_ORDER)) {
      return ['ok' => false, 'message' => 'No fue posible parsear la tabla ERP de Damodaran.'];
    }
    $bestYear = 0;
    $erp = 0.0;
    foreach ($matches as $row) {
      $year = (int)($row[1] ?? 0);
      $value = $this->parseNumeric((string)($row[2] ?? '0'));
      if ($year > $bestYear && $value > 0.0) {
        $bestYear = $year;
        $erp = $value;
      }
    }
    if ($bestYear <= 0 || $erp <= 0.0) {
      return ['ok' => false, 'message' => 'Damodaran no devolvio ERP utilizable.'];
    }
    return ['ok' => true, 'erp_pct' => $erp, 'year' => $bestYear];
  }

  private function httpGetText(string $url, int $timeoutSeconds = 20): ?string
  {
    if (function_exists('curl_init')) {
      $ch = curl_init($url);
      if ($ch === false) {
        return null;
      }
      curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
      curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
      curl_setopt($ch, CURLOPT_TIMEOUT, max(3, min(60, $timeoutSeconds)));
      curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, max(3, min(20, $timeoutSeconds)));
      curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
      curl_setopt($ch, CURLOPT_USERAGENT, 'SKC-CapitalOptimo/1.0');
      $body = curl_exec($ch);
      $statusCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
      curl_close($ch);
      if (!is_string($body) || $statusCode < 200 || $statusCode >= 400) {
        return null;
      }
      return $body;
    }
    $ctx = stream_context_create(['http' => ['method' => 'GET', 'timeout' => max(3, min(60, $timeoutSeconds))]]);
    $body = @file_get_contents($url, false, $ctx);
    return is_string($body) ? $body : null;
  }

  /**
   * @param array<string,mixed> $inputs
   * @param array<string,mixed> $simulation
   * @return array<int,array<string,mixed>>
   */
  private function buildJudgementMatrix(array $inputs, array $simulation): array
  {
    $best = (array)($simulation['best_by_value'] ?? []);
    $rows = (array)($simulation['rows'] ?? []);
    $first = is_array($rows[0] ?? null) ? (array)$rows[0] : [];

    $currentWd = (float)($first['wd_pct'] ?? 0.0);
    $currentWacc = (float)($first['wacc_pct'] ?? 0.0);
    $currentValue = (float)($first['valor_empresa'] ?? 0.0);
    $currentPrice = (float)($first['precio_accion'] ?? 0.0);
    $currentKd = (float)($first['kd_pct'] ?? 0.0);

    $bestWd = (float)($best['wd_pct'] ?? 0.0);
    $bestWacc = (float)($best['wacc_pct'] ?? 0.0);
    $bestValue = (float)($best['valor_empresa'] ?? 0.0);
    $bestPrice = (float)($best['precio_accion'] ?? 0.0);
    $bestKd = (float)($best['kd_pct'] ?? 0.0);

    $gainValuePct = $currentValue > 0.000001 ? (($bestValue / $currentValue) - 1.0) * 100.0 : 0.0;
    $gainPricePct = $currentPrice > 0.000001 ? (($bestPrice / $currentPrice) - 1.0) * 100.0 : 0.0;
    $waccDeltaPp = $bestWacc - $currentWacc;
    $wdDeltaPp = $bestWd - $currentWd;

    $liquidityStress = max(0.0, $bestWd - 60.0);
    $leverageRiskScore = max(0.0, min(100.0, ($bestWd * 0.7) + ($bestKd * 1.2)));

    return [
      [
        'variable' => 'Tasa efectiva de deuda (Kd)',
        'actual' => $currentKd,
        'simulada' => $bestKd,
        'meta' => '<= actual',
        'unidad' => 'pct',
        'semaforo' => $bestKd <= $currentKd ? 'verde' : ($bestKd <= $currentKd + 1.0 ? 'amarillo' : 'rojo'),
        'lectura' => 'Si Kd baja o se mantiene, la oferta bancaria es sostenible.',
      ],
      [
        'variable' => 'Estructura de deuda objetivo (Wd)',
        'actual' => $currentWd,
        'simulada' => $bestWd,
        'meta' => '30% a 55%',
        'unidad' => 'pct',
        'semaforo' => $bestWd >= 30.0 && $bestWd <= 55.0 ? 'verde' : ($bestWd <= 65.0 ? 'amarillo' : 'rojo'),
        'lectura' => 'Fuera del rango prudente aumenta vulnerabilidad financiera.',
      ],
      [
        'variable' => 'WACC',
        'actual' => $currentWacc,
        'simulada' => $bestWacc,
        'meta' => 'Reducir',
        'unidad' => 'pct',
        'semaforo' => $waccDeltaPp <= -0.10 ? 'verde' : ($waccDeltaPp < 0.20 ? 'amarillo' : 'rojo'),
        'lectura' => 'Entre menor WACC, mayor valor presente de la empresa.',
      ],
      [
        'variable' => 'Valor maximo de la empresa',
        'actual' => $currentValue,
        'simulada' => $bestValue,
        'meta' => 'Aumentar',
        'unidad' => 'cop',
        'semaforo' => $gainValuePct >= 5.0 ? 'verde' : ($gainValuePct >= 0.0 ? 'amarillo' : 'rojo'),
        'lectura' => 'Debe crecer para justificar mayor endeudamiento.',
      ],
      [
        'variable' => 'Precio maximo por accion',
        'actual' => $currentPrice,
        'simulada' => $bestPrice,
        'meta' => 'Aumentar',
        'unidad' => 'cop',
        'semaforo' => $gainPricePct >= 5.0 ? 'verde' : ($gainPricePct >= 0.0 ? 'amarillo' : 'rojo'),
        'lectura' => 'Mide el beneficio para el accionista por la estructura propuesta.',
      ],
      [
        'variable' => 'Brecha de apalancamiento (pp)',
        'actual' => 0.0,
        'simulada' => $wdDeltaPp,
        'meta' => 'Cercana a 0',
        'unidad' => 'pp',
        'semaforo' => abs($wdDeltaPp) <= 10.0 ? 'verde' : (abs($wdDeltaPp) <= 20.0 ? 'amarillo' : 'rojo'),
        'lectura' => 'Brecha alta implica plan de ajuste gradual (no salto brusco).',
      ],
      [
        'variable' => 'Estres de liquidez por deuda alta',
        'actual' => 0.0,
        'simulada' => $liquidityStress,
        'meta' => '<= 5',
        'unidad' => 'pp',
        'semaforo' => $liquidityStress <= 5.0 ? 'verde' : ($liquidityStress <= 10.0 ? 'amarillo' : 'rojo'),
        'lectura' => 'Si supera 5 pp sobre 60% deuda, exigir plan de caja y contingencia.',
      ],
      [
        'variable' => 'Indice compuesto de riesgo financiero',
        'actual' => ($currentWd * 0.7) + ($currentKd * 1.2),
        'simulada' => $leverageRiskScore,
        'meta' => '<= 55',
        'unidad' => 'score',
        'semaforo' => $leverageRiskScore <= 55.0 ? 'verde' : ($leverageRiskScore <= 70.0 ? 'amarillo' : 'rojo'),
        'lectura' => 'Resumen rápido de tensión por mezcla de deuda y costo de crédito.',
      ],
    ];
  }

  /**
   * @return array<int,array<string,string>>
   */
  private function buildLegendRows(): array
  {
    return [
      [
        'factor' => 'Kd (Costo de deuda)',
        'definicion' => 'Costo anual esperado del crédito bancario.',
        'lectura' => 'Sube Kd => sube presión financiera y puede destruir valor.',
      ],
      [
        'factor' => 'Wd / We',
        'definicion' => 'Porcentaje deuda (Wd) y patrimonio (We) en el financiamiento.',
        'lectura' => 'Más deuda mejora escudo fiscal hasta cierto punto; exceso aumenta riesgo.',
      ],
      [
        'factor' => 'WACC',
        'definicion' => 'Costo promedio ponderado de capital.',
        'lectura' => 'Es la tasa mínima que debe rendir la empresa para crear valor.',
      ],
      [
        'factor' => 'Valor empresa',
        'definicion' => 'Valor presente de flujos netos bajo cada estructura.',
        'lectura' => 'Debe subir con la estructura propuesta para justificar la decisión.',
      ],
      [
        'factor' => 'Precio por acción',
        'definicion' => 'Valor del patrimonio dividido por número de acciones.',
        'lectura' => 'Ayuda a evaluar creación de valor para socios/accionistas.',
      ],
      [
        'factor' => 'Brecha de apalancamiento',
        'definicion' => 'Diferencia entre la deuda actual y la deuda óptima simulada.',
        'lectura' => 'Brecha alta requiere hoja de ruta por fases, no cambios bruscos.',
      ],
      [
        'factor' => 'Semáforo',
        'definicion' => 'Clasificación ejecutiva verde/amarillo/rojo por variable.',
        'lectura' => 'Verde: seguir. Amarillo: ajustar condiciones. Rojo: no aprobar así.',
      ],
    ];
  }
}
