<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Infrastructure\Database;
use App\Repositories\AreaRepository;
use App\Repositories\BalanceIndicadoresRepository;
use App\Repositories\IndicadoresFinancierosRepository;
use App\Repositories\WaccCapmRepository;
use App\Services\IndicadoresFinancierosService;
use App\Services\RequestContextService;
use App\Services\WaccSupuestosApiService;
use Throwable;

final class WaccCapmController
{
  private const PRACTICAL_ERP_GLOBAL_PCT = 4.67;

  /**
   * @var array<int,string>
   */
  private const TABS = ['wacc', 'mm', 'creditos', 'simulaciones', 'academia'];

  /**
   * @var array<int,string>
   */
  private const DOCUMENT_SOURCES = [
    'HISTORICO 6342.pdf',
    'HISTORICO 4657.pdf',
    'PROYECCION 4657.pdf',
    'Manual',
  ];

  public function __construct(private Request $request) {}

  public function handle(): void
  {
    $db = Database::connection();
    $areas = (new AreaRepository($db))->allReadOnly();
    $readRepository = new \App\Repositories\FinancingAnalysisRepository($db);
    $repository = new WaccCapmRepository($db);
    $apiService = new WaccSupuestosApiService();

    $selectedAreaId = RequestContextService::resolveAreaId($this->request, $areas);
    $defaultFinancialAreaId = $this->resolveFinancialDefaultAreaId($areas);
    $queryAreaRaw = trim((string)$this->request->query('area_id', ''));
    if ($defaultFinancialAreaId > 0) {
      $selectedAreaId = $defaultFinancialAreaId;
    }
    $availableYears = $readRepository->years($selectedAreaId);
    $selectedYear = RequestContextService::resolveYear($this->request, $availableYears, 2000, 3000);
    $now = new \DateTimeImmutable('now', new \DateTimeZone('America/Bogota'));
    $requestedMonth = (int)$this->request->query('mes', (int)$now->format('n'));
    $selectedMonth = $requestedMonth === 0 ? 12 : max(1, min(12, $requestedMonth));
    $selectedIncomeProfile = strtolower(trim((string)$this->request->query('income_profile', 'niif'))) === 'gerencial' ? 'gerencial' : 'niif';
    $defaultTab = $this->request->path() === '/finanzas/analisis/control-deuda' ? 'creditos' : 'wacc';
    $selectedTab = RequestContextService::resolveInputEnum($this->request, 'tab', self::TABS, $defaultTab);
    $messages = [];
    $errors = [];
    $apiSyncState = [
      'configured' => $apiService->isConfigured(),
      'auto_sync' => $apiService->isAutoSyncEnabled(),
      'source' => $apiService->sourceLabel(),
      'last_mode' => '',
      'last_message' => '',
    ];

    if ($this->request->method() === 'POST') {
      $selectedAreaId = max(0, (int)$this->request->post('area_id', $selectedAreaId));
      if ($defaultFinancialAreaId > 0) {
        $selectedAreaId = $defaultFinancialAreaId;
      }
      $selectedYear = max(2000, min(3000, (int)$this->request->post('anio', $selectedYear)));
      $selectedMonth = max(1, min(12, (int)$this->request->post('mes', $selectedMonth)));
      $selectedIncomeProfile = strtolower(trim((string)$this->request->post('income_profile', $selectedIncomeProfile))) === 'gerencial' ? 'gerencial' : 'niif';
      $selectedTab = RequestContextService::resolveInputEnum($this->request, 'tab', self::TABS, $selectedTab);
      $action = strtolower(trim((string)$this->request->post('action', '')));

      try {
        if ($action === 'save_supuestos') {
          $repository->saveSupuestos($selectedAreaId, $selectedYear, [
            'rf_pct' => $this->parseNumeric((string)$this->request->post('rf_pct', '0')),
            'rm_pct' => $this->parseNumeric((string)$this->request->post('rm_pct', '0')),
            'beta_u' => $this->parseNumeric((string)$this->request->post('beta_u', '0')),
            'prima_pais_pct' => $this->parseNumeric((string)$this->request->post('prima_pais_pct', '0')),
            'prima_tamano_pct' => $this->parseNumeric((string)$this->request->post('prima_tamano_pct', '0')),
            'prima_especifica_pct' => $this->parseNumeric((string)$this->request->post('prima_especifica_pct', '0')),
            'beta_tipo_negocio' => $this->parseNumeric((string)$this->request->post('beta_tipo_negocio', '0')),
            'beta_tipo_activo' => $this->parseNumeric((string)$this->request->post('beta_tipo_activo', '0')),
            'beta_fuente_nombre' => trim((string)$this->request->post('beta_fuente_nombre', '')),
            'beta_fuente_url' => trim((string)$this->request->post('beta_fuente_url', '')),
            'beta_fuente_fecha' => trim((string)$this->request->post('beta_fuente_fecha', '')),
            'impuesto_pct' => $this->parseNumeric((string)$this->request->post('impuesto_pct', '0')),
            'deuda_valor' => $this->parseNumeric((string)$this->request->post('deuda_valor', '0')),
            'patrimonio_valor' => $this->parseNumeric((string)$this->request->post('patrimonio_valor', '0')),
            'kd_manual_pct' => $this->parseNumeric((string)$this->request->post('kd_manual_pct', '0')),
            'vu_valor' => $this->parseNumeric((string)$this->request->post('vu_valor', '0')),
            'inversion_inicial' => $this->parseNumeric((string)$this->request->post('inversion_inicial', '0')),
            'flujos_proyecto_text' => trim((string)$this->request->post('flujos_proyecto_text', '')),
            'nopat_anual' => $this->parseNumeric((string)$this->request->post('nopat_anual', '0')),
            'capital_invertido' => $this->parseNumeric((string)$this->request->post('capital_invertido', '0')),
            'sens_rf_pp' => $this->parseNumeric((string)$this->request->post('sens_rf_pp', '1')),
            'sens_mrp_pp' => $this->parseNumeric((string)$this->request->post('sens_mrp_pp', '1')),
            'sens_beta' => $this->parseNumeric((string)$this->request->post('sens_beta', '0.1')),
            'sens_kd_pp' => $this->parseNumeric((string)$this->request->post('sens_kd_pp', '1')),
            'sens_deuda_pp' => $this->parseNumeric((string)$this->request->post('sens_deuda_pp', '5')),
            'meta_spread_2026_pp' => $this->parseNumeric((string)$this->request->post('meta_spread_2026_pp', '0')),
            'meta_spread_2027_pp' => $this->parseNumeric((string)$this->request->post('meta_spread_2027_pp', '1')),
            'meta_spread_2028_pp' => $this->parseNumeric((string)$this->request->post('meta_spread_2028_pp', '2')),
            'meta_wacc_delta_2026_pp' => $this->parseNumeric((string)$this->request->post('meta_wacc_delta_2026_pp', '0.30')),
            'meta_wacc_delta_2027_pp' => $this->parseNumeric((string)$this->request->post('meta_wacc_delta_2027_pp', '0.70')),
            'meta_wacc_delta_2028_pp' => $this->parseNumeric((string)$this->request->post('meta_wacc_delta_2028_pp', '1.00')),
            'meta_kd_delta_2026_pp' => $this->parseNumeric((string)$this->request->post('meta_kd_delta_2026_pp', '0.30')),
            'meta_kd_delta_2027_pp' => $this->parseNumeric((string)$this->request->post('meta_kd_delta_2027_pp', '0.70')),
            'meta_kd_delta_2028_pp' => $this->parseNumeric((string)$this->request->post('meta_kd_delta_2028_pp', '1.00')),
            'meta_eva_2026_cop' => $this->parseNumeric((string)$this->request->post('meta_eva_2026_cop', '0')),
            'meta_eva_2027_cop' => $this->parseNumeric((string)$this->request->post('meta_eva_2027_cop', '0')),
            'meta_eva_2028_cop' => $this->parseNumeric((string)$this->request->post('meta_eva_2028_cop', '0')),
            'meta_deuda_min_pct' => $this->parseNumeric((string)$this->request->post('meta_deuda_min_pct', '30')),
            'meta_deuda_max_pct' => $this->parseNumeric((string)$this->request->post('meta_deuda_max_pct', '45')),
            'usar_balance_estados' => (int)$this->request->post('usar_balance_estados', 0) === 1 ? 1 : 0,
            'usar_saldo_creditos' => (int)$this->request->post('usar_saldo_creditos', 0) === 1 ? 1 : 0,
            'notas' => trim((string)$this->request->post('notas', '')),
          ]);
          $messages[] = 'Supuestos guardados para el anio ' . $selectedYear . '.';
        } elseif ($action === 'save_api_source') {
          $repository->saveApiSource($selectedAreaId, $selectedYear, [
            'rf_pct' => $this->parseNumeric((string)$this->request->post('api_rf_pct', '0')),
            'rm_pct' => $this->parseNumeric((string)$this->request->post('api_rm_pct', '0')),
            'beta_u' => $this->parseNumeric((string)$this->request->post('api_beta_u', '0')),
            'impuesto_pct' => $this->parseNumeric((string)$this->request->post('api_impuesto_pct', '0')),
            'embi_pct' => $this->parseNumeric((string)$this->request->post('api_embi_pct', '0')),
            'cds_pct' => $this->parseNumeric((string)$this->request->post('api_cds_pct', '0')),
            'embi_fuente' => trim((string)$this->request->post('api_embi_fuente', '')),
            'cds_fuente' => trim((string)$this->request->post('api_cds_fuente', '')),
            'embi_updated_at' => trim((string)$this->request->post('api_embi_updated_at', '')),
            'cds_updated_at' => trim((string)$this->request->post('api_cds_updated_at', '')),
            'fuente' => trim((string)$this->request->post('api_fuente', 'manual')),
          ]);
          $messages[] = 'Fuente API interna guardada para el anio ' . $selectedYear . '.';
        } elseif ($action === 'sync_supuestos_api') {
          $apiResponse = $apiService->fetch($selectedAreaId, $selectedYear, $selectedMonth);
          $apiSyncState['last_mode'] = 'manual';
          $apiSyncState['last_message'] = (string)($apiResponse['message'] ?? '');
          if ((bool)($apiResponse['ok'] ?? false) === true) {
            $apiValues = (array)($apiResponse['values'] ?? []);
            $this->applyApiCoreSupuestos(
              $repository,
              $selectedAreaId,
              $selectedYear,
              $apiValues,
              true
            );
            $apiCurrent = $repository->getApiSource($selectedAreaId, $selectedYear);
            $apiFuente = trim((string)($apiValues['fuente'] ?? ''));
            $repository->saveApiSource(
              $selectedAreaId,
              $selectedYear,
              $this->mergeApiSourceValues(
                is_array($apiCurrent) ? $apiCurrent : [],
                $apiValues,
                $apiFuente !== '' ? $apiFuente : 'api_externa'
              )
            );
            if ($apiService->isCountryRiskAutoApplyEnabled()) {
              $countryRiskResult = $this->applyCountryRiskToSupuestos(
                $repository,
                $selectedAreaId,
                $selectedYear,
                (float)($apiValues['embi_pct'] ?? 0.0),
                (float)($apiValues['cds_pct'] ?? 0.0),
                $apiService->countryRiskMethod()
              );
              if ($countryRiskResult['message'] !== '') {
                $messages[] = $countryRiskResult['message'];
              }
            }
            $messages[] = 'Supuestos base (Rf, Rm, Beta_u, Impuesto) actualizados desde API.';
          } else {
            $errors[] = (string)($apiResponse['message'] ?? 'No fue posible sincronizar supuestos desde API.');
          }
        } elseif ($action === 'apply_practical_rf_rm') {
          $current = $repository->getSupuestos($selectedAreaId, $selectedYear) ?? $this->defaultSupuestos($selectedAreaId, $selectedYear);
          $apiSource = $repository->getApiSource($selectedAreaId, $selectedYear);

          $rfSuggested = is_array($apiSource) ? (float)($apiSource['rf_pct'] ?? 0.0) : 0.0;
          if ($rfSuggested <= 0.000001) {
            $rfSuggested = (float)($current['rf_pct'] ?? 0.0);
          }
          if ($rfSuggested <= 0.000001) {
            $rfSuggested = 9.14;
          }

          $erpSuggested = $this->parseNumeric((string)$this->request->post('erp_global_ref_pct', (string)self::PRACTICAL_ERP_GLOBAL_PCT));
          if ($erpSuggested <= 0.000001) {
            $erpSuggested = self::PRACTICAL_ERP_GLOBAL_PCT;
          }
          $rmSuggested = $rfSuggested + $erpSuggested;

          $current['rf_pct'] = $rfSuggested;
          $current['rm_pct'] = $rmSuggested;
          $repository->saveSupuestos($selectedAreaId, $selectedYear, $current);

          $messages[] = 'Referencia practica aplicada: Rf='
            . number_format($rfSuggested, 2, ',', '.') . '% y Rm='
            . number_format($rmSuggested, 2, ',', '.') . '% (Rm = Rf + ERP '
            . number_format($erpSuggested, 2, ',', '.') . '%).';
        } elseif ($action === 'apply_country_risk') {
          $apiCurrent = $repository->getApiSource($selectedAreaId, $selectedYear);
          $embiPct = $this->parseNumeric((string)$this->request->post('embi_pct', '0'));
          $cdsPct = $this->parseNumeric((string)$this->request->post('cds_pct', '0'));
          if ($embiPct <= 0.0 && is_array($apiCurrent)) {
            $embiPct = (float)($apiCurrent['embi_pct'] ?? 0.0);
          }
          if ($cdsPct <= 0.0 && is_array($apiCurrent)) {
            $cdsPct = (float)($apiCurrent['cds_pct'] ?? 0.0);
          }
          $countryRiskMethod = strtolower(trim((string)$this->request->post('country_risk_method', 'promedio')));
          if (is_array($apiCurrent) || $embiPct > 0.0 || $cdsPct > 0.0) {
            $repository->saveApiSource($selectedAreaId, $selectedYear, array_merge(is_array($apiCurrent) ? $apiCurrent : [], [
              'embi_pct' => $embiPct,
              'cds_pct' => $cdsPct,
              'embi_fuente' => is_array($apiCurrent) ? (string)($apiCurrent['embi_fuente'] ?? 'Aplicacion manual CRP') : 'Aplicacion manual CRP',
              'cds_fuente' => is_array($apiCurrent) ? (string)($apiCurrent['cds_fuente'] ?? 'Aplicacion manual CRP') : 'Aplicacion manual CRP',
              'embi_updated_at' => is_array($apiCurrent) ? (string)($apiCurrent['embi_updated_at'] ?? '') : '',
              'cds_updated_at' => is_array($apiCurrent) ? (string)($apiCurrent['cds_updated_at'] ?? '') : '',
              'fuente' => is_array($apiCurrent) ? (string)($apiCurrent['fuente'] ?? 'manual') : 'manual',
            ]));
          }
          $countryRiskResult = $this->applyCountryRiskToSupuestos(
            $repository,
            $selectedAreaId,
            $selectedYear,
            $embiPct,
            $cdsPct,
            $countryRiskMethod
          );
          $messages[] = $countryRiskResult['message'];
        } elseif ($action === 'sync_rf_banrep_ibr') {
          $current = $repository->getSupuestos($selectedAreaId, $selectedYear) ?? $this->defaultSupuestos($selectedAreaId, $selectedYear);
          $banrep = $this->fetchBanrepIbrRate();
          if ((bool)($banrep['ok'] ?? false) !== true) {
            $errors[] = (string)($banrep['message'] ?? 'No fue posible consultar IBR en BanRep.');
          } else {
            $rfFromBanrep = (float)($banrep['rate_pct'] ?? 0.0);
            $dateLabel = trim((string)($banrep['date_label'] ?? ''));
            if ($rfFromBanrep <= 0.000001) {
              $errors[] = 'BanRep respondio, pero no trajo un valor valido de IBR.';
            } else {
              $current['rf_pct'] = $rfFromBanrep;
              $repository->saveSupuestos($selectedAreaId, $selectedYear, $current);
              $repository->saveApiSource($selectedAreaId, $selectedYear, [
                'rf_pct' => $rfFromBanrep,
                'rm_pct' => (float)($current['rm_pct'] ?? 0.0),
                'beta_u' => (float)($current['beta_u'] ?? 0.0),
                'impuesto_pct' => (float)($current['impuesto_pct'] ?? 0.0),
                'fuente' => 'BanRep IBR overnight nominal' . ($dateLabel !== '' ? ' (' . $dateLabel . ')' : ''),
              ]);
              $messages[] = 'Rf actualizado desde BanRep (IBR overnight): '
                . number_format($rfFromBanrep, 3, ',', '.') . '%'
                . ($dateLabel !== '' ? ' | fecha: ' . $dateLabel : '') . '.';
            }
          }
        } elseif ($action === 'copy_creditos_prev_year') {
          $fromYear = $repository->latestCreditYear($selectedAreaId, $selectedYear - 1);
          if ($fromYear === null) {
            $errors[] = 'No hay creditos en anios anteriores para copiar.';
          } else {
            $copied = $repository->copyCreditosFromYear($selectedAreaId, $fromYear, $selectedYear);
            if ($copied > 0) {
              $messages[] = 'Se copiaron ' . $copied . ' creditos desde ' . $fromYear . ' hacia ' . $selectedYear . '.';
            } else {
              $messages[] = 'No hubo creditos nuevos para copiar desde ' . $fromYear . '.';
            }
          }
        } elseif ($action === 'add_credito') {
          $codigo = strtoupper(trim((string)$this->request->post('codigo_credito', '')));
          if ($codigo === '') {
            $errors[] = 'El codigo del credito es obligatorio.';
          } elseif ($readRepository->hasActiveCredit($selectedAreaId, $selectedYear, $codigo)) {
            $errors[] = 'Ese contrato ya está activo en el inventario del año. Revísalo antes de agregar otro registro.';
          } else {
            $newId = $repository->addCredito($selectedAreaId, $selectedYear, [
              'codigo_credito' => $codigo,
              'entidad' => trim((string)$this->request->post('entidad', '')),
              'producto' => trim((string)$this->request->post('producto', '')),
              'fecha_inicio' => trim((string)$this->request->post('fecha_inicio', '')),
              'fecha_fin' => trim((string)$this->request->post('fecha_fin', '')),
              'saldo_inicial' => $this->parseNumeric((string)$this->request->post('saldo_inicial', '0')),
              'saldo_actual' => $this->parseNumeric((string)$this->request->post('saldo_actual', '0')),
              'cuota_mensual' => $this->parseNumeric((string)$this->request->post('cuota_mensual', '0')),
              'tasa_efectiva_anual_pct' => $this->parseNumeric((string)$this->request->post('tasa_efectiva_anual_pct', '0')),
              'fuente_documento' => trim((string)$this->request->post('fuente_documento', '')),
              'observaciones' => trim((string)$this->request->post('observaciones', '')),
            ]);
            if ($newId > 0) {
              $messages[] = 'Credito agregado correctamente.';
            } else {
              $errors[] = 'No fue posible agregar el credito.';
            }
          }
        } elseif ($action === 'delete_credito') {
          $creditId = max(0, (int)$this->request->post('credit_id', 0));
          if ($creditId <= 0) {
            $errors[] = 'Identificador de credito invalido.';
          } else {
            $deleted = $repository->deleteCredito($selectedAreaId, $selectedYear, $creditId);
            if ($deleted) {
              $messages[] = 'Credito eliminado del control.';
            } else {
              $errors[] = 'No fue posible eliminar el credito seleccionado.';
            }
          }
        }
      } catch (Throwable $e) {
        $errors[] = $e->getMessage();
      }

      $availableYears = $readRepository->years($selectedAreaId);

      if ($this->requestExpectsJson()) {
        $this->jsonResponse(200, [
          'ok' => $errors === [],
          'messages' => array_values($messages),
          'errors' => array_values($errors),
          'data' => $this->buildAjaxPayload($repository, $selectedAreaId, $selectedYear, $apiService),
        ]);
        return;
      }
    }

    // Una consulta no sincroniza supuestos ni sobrescribe observaciones históricas.
    $selectedTab = $selectedTab === 'mm' ? 'academia' : $selectedTab;
    $yearOptions = RequestContextService::buildYearOptions($availableYears, $selectedYear);
    $financeData = $selectedTab === 'academia'
      ? ['inputs'=>[], 'credits'=>[], 'history'=>[], 'sources'=>[], 'warnings'=>[]]
      : $readRepository->read($selectedAreaId, $selectedYear, $selectedMonth, $selectedIncomeProfile, $selectedTab === 'creditos', $selectedTab === 'wacc');
    $financeReport = (new \App\Services\FinancingAnalysisService())->build(
      $financeData['sources'], $financeData['inputs'], $financeData['credits'], $financeData['history'],
      $selectedYear, $selectedMonth, $selectedIncomeProfile
    );
    $title = 'Financiación y costo de capital';
    require dirname(__DIR__).'/Views/finanzas/modulos/financiacion.php';
  }

  private function requestExpectsJson(): bool
  {
    $accept = strtolower(trim((string)$this->request->server('HTTP_ACCEPT', '')));
    if (str_contains($accept, 'application/json')) {
      return true;
    }

    $xhr = strtolower(trim((string)$this->request->server('HTTP_X_REQUESTED_WITH', '')));
    return $xhr === 'xmlhttprequest';
  }

  /**
   * @return array<string,mixed>
   */
  private function buildAjaxPayload(
    WaccCapmRepository $repository,
    int $areaId,
    int $anio,
    WaccSupuestosApiService $apiService
  ): array {
    $supuestos = $repository->getSupuestos($areaId, $anio) ?? $this->defaultSupuestos($areaId, $anio);
    $apiSourceValues = $repository->getApiSource($areaId, $anio);
    if (!is_array($apiSourceValues)) {
      $apiSourceValues = [
        'area_id' => $areaId,
        'anio' => $anio,
        'rf_pct' => (float)($supuestos['rf_pct'] ?? 0.0),
        'rm_pct' => (float)($supuestos['rm_pct'] ?? 0.0),
        'beta_u' => (float)($supuestos['beta_u'] ?? 0.0),
        'impuesto_pct' => (float)($supuestos['impuesto_pct'] ?? 0.0),
        'embi_pct' => 0.0,
        'cds_pct' => 0.0,
        'embi_fuente' => '',
        'cds_fuente' => '',
        'embi_updated_at' => '',
        'cds_updated_at' => '',
        'fuente' => 'manual',
        'updated_at' => '',
      ];
    }

    return [
      'supuestos' => $supuestos,
      'api_source' => $apiSourceValues,
      'api_meta' => [
        'configured' => $apiService->isConfigured(),
        'auto_sync' => $apiService->isAutoSyncEnabled(),
        'source' => $apiService->sourceLabel(),
      ],
    ];
  }

  /**
   * @param array<string,mixed> $payload
   */
  private function jsonResponse(int $statusCode, array $payload): void
  {
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
  }

  /**
   * @param array<int,array<string,mixed>> $areas
   */
  private function resolveFinancialDefaultAreaId(array $areas): int
  {
    foreach ($areas as $areaRow) {
      if (!is_array($areaRow)) {
        continue;
      }
      $name = strtolower(trim((string)($areaRow['nombre'] ?? '')));
      if ($name === 'gestion financiera' || $name === 'gestión financiera') {
        return max(0, (int)($areaRow['id'] ?? 0));
      }
    }
    return 0;
  }

  /**
   * @return array<string,mixed>
   */
  private function defaultSupuestos(int $areaId, int $anio): array
  {
    return [
      'area_id' => $areaId,
      'anio' => $anio,
      'rf_pct' => 9.14,
      'rm_pct' => 14.00,
      'beta_u' => 0.135,
      'prima_pais_pct' => 0.0,
      'prima_tamano_pct' => 0.0,
      'prima_especifica_pct' => 0.0,
      'beta_tipo_negocio' => 0.0,
      'beta_tipo_activo' => 0.0,
      'beta_fuente_nombre' => 'Damodaran - Betas by Sector | Sector base: Real Estate (Operations & Services)',
      'beta_fuente_url' => 'https://pages.stern.nyu.edu/~adamodar/New_Home_Page/datafile/Betas.html',
      'beta_fuente_fecha' => '',
      'impuesto_pct' => 35.0,
      'deuda_valor' => 0.0,
      'patrimonio_valor' => 0.0,
      'kd_manual_pct' => 0.0,
      'vu_valor' => 0.0,
      'inversion_inicial' => 0.0,
      'flujos_proyecto_text' => '',
      'nopat_anual' => 0.0,
      'capital_invertido' => 0.0,
      'sens_rf_pp' => 1.0,
      'sens_mrp_pp' => 1.0,
      'sens_beta' => 0.1,
      'sens_kd_pp' => 1.0,
      'sens_deuda_pp' => 5.0,
      'meta_spread_2026_pp' => 0.0,
      'meta_spread_2027_pp' => 1.0,
      'meta_spread_2028_pp' => 2.0,
      'meta_wacc_delta_2026_pp' => 0.30,
      'meta_wacc_delta_2027_pp' => 0.70,
      'meta_wacc_delta_2028_pp' => 1.00,
      'meta_kd_delta_2026_pp' => 0.30,
      'meta_kd_delta_2027_pp' => 0.70,
      'meta_kd_delta_2028_pp' => 1.00,
      'meta_eva_2026_cop' => 0.0,
      'meta_eva_2027_cop' => 0.0,
      'meta_eva_2028_cop' => 0.0,
      'meta_deuda_min_pct' => 30.0,
      'meta_deuda_max_pct' => 45.0,
      'usar_balance_estados' => 1,
      'usar_saldo_creditos' => 1,
      'notas' => 'Completar estructura real de deuda y patrimonio para el periodo.',
      'updated_at' => '',
    ];
  }

  /**
   * @param array<string,mixed> $apiValues
   */
  private function applyApiCoreSupuestos(WaccCapmRepository $repository, int $areaId, int $anio, array $apiValues, bool $markBetaApiSource = false): void
  {
    if ($areaId <= 0 || $anio <= 0) {
      return;
    }

    $current = $repository->getSupuestos($areaId, $anio) ?? $this->defaultSupuestos($areaId, $anio);
    $rfPct = (float)($apiValues['rf_pct'] ?? $current['rf_pct'] ?? 0.0);
    $rmPct = (float)($apiValues['rm_pct'] ?? $current['rm_pct'] ?? 0.0);
    $betaU = (float)($apiValues['beta_u'] ?? $current['beta_u'] ?? 0.0);
    $impuestoPct = (float)($apiValues['impuesto_pct'] ?? $current['impuesto_pct'] ?? 0.0);

    $current['rf_pct'] = $rfPct;
    $current['rm_pct'] = $rmPct;
    $current['beta_u'] = $betaU;
    $current['impuesto_pct'] = $impuestoPct;
    if ($markBetaApiSource) {
      $current['beta_fuente_nombre'] = 'API interna WACC (beta_u)';
      $current['beta_fuente_url'] = '/api/wacc/supuestos';
      $current['beta_fuente_fecha'] = (new \DateTimeImmutable('now', new \DateTimeZone('America/Bogota')))->format('Y-m-d');
    }

    $repository->saveSupuestos($areaId, $anio, $current);
  }

  /**
   * @param array<string,mixed> $current
   * @param array<string,mixed> $apiValues
   * @return array<string,mixed>
   */
  private function mergeApiSourceValues(array $current, array $apiValues, string $fuente): array
  {
    $merged = array_merge($current, [
      'rf_pct' => (float)($apiValues['rf_pct'] ?? $current['rf_pct'] ?? 0.0),
      'rm_pct' => (float)($apiValues['rm_pct'] ?? $current['rm_pct'] ?? 0.0),
      'beta_u' => (float)($apiValues['beta_u'] ?? $current['beta_u'] ?? 0.0),
      'impuesto_pct' => (float)($apiValues['impuesto_pct'] ?? $current['impuesto_pct'] ?? 0.0),
      'fuente' => trim($fuente) !== '' ? $fuente : (string)($current['fuente'] ?? 'manual'),
    ]);

    $embiPct = (float)($apiValues['embi_pct'] ?? 0.0);
    $cdsPct = (float)($apiValues['cds_pct'] ?? 0.0);
    $embiFuente = trim((string)($apiValues['embi_fuente'] ?? ''));
    $cdsFuente = trim((string)($apiValues['cds_fuente'] ?? ''));
    $embiUpdatedAt = trim((string)($apiValues['embi_updated_at'] ?? ''));
    $cdsUpdatedAt = trim((string)($apiValues['cds_updated_at'] ?? ''));

    if ($embiPct > 0.0 || $embiFuente !== '' || $embiUpdatedAt !== '') {
      $merged['embi_pct'] = $embiPct;
      $merged['embi_fuente'] = $embiFuente !== '' ? $embiFuente : (string)($current['embi_fuente'] ?? '');
      $merged['embi_updated_at'] = $embiUpdatedAt !== '' ? $embiUpdatedAt : (string)($current['embi_updated_at'] ?? '');
    }

    if ($cdsPct > 0.0 || $cdsFuente !== '' || $cdsUpdatedAt !== '') {
      $merged['cds_pct'] = $cdsPct;
      $merged['cds_fuente'] = $cdsFuente !== '' ? $cdsFuente : (string)($current['cds_fuente'] ?? '');
      $merged['cds_updated_at'] = $cdsUpdatedAt !== '' ? $cdsUpdatedAt : (string)($current['cds_updated_at'] ?? '');
    }

    return $merged;
  }

  /**
   * @return array{prima_pais_pct:float|null,method:string,message:string}
   */
  private function applyCountryRiskToSupuestos(
    WaccCapmRepository $repository,
    int $areaId,
    int $anio,
    float $embiPct,
    float $cdsPct,
    string $countryRiskMethod
  ): array {
    $current = $repository->getSupuestos($areaId, $anio) ?? $this->defaultSupuestos($areaId, $anio);
    $method = strtolower(trim($countryRiskMethod));
    if (!in_array($method, ['promedio', 'max', 'embi', 'cds'], true)) {
      $method = 'promedio';
    }

    $candidates = [];
    if ($embiPct > 0.0) {
      $candidates[] = $embiPct;
    }
    if ($cdsPct > 0.0) {
      $candidates[] = $cdsPct;
    }

    if ($candidates === []) {
      $primaActual = (float)($current['prima_pais_pct'] ?? 0.0);
      return [
        'prima_pais_pct' => $primaActual,
        'method' => $method,
        'message' => 'Prima pais sin cambios: no ingresaste EMBI/CDS. Se conserva valor actual '
          . number_format($primaActual, 2, ',', '.') . '%.',
      ];
    }

    if ($method === 'embi') {
      $primaPais = $embiPct > 0 ? $embiPct : $candidates[0];
    } elseif ($method === 'cds') {
      $primaPais = $cdsPct > 0 ? $cdsPct : $candidates[0];
    } elseif ($method === 'max') {
      $primaPais = max($candidates);
    } else {
      $primaPais = array_sum($candidates) / count($candidates);
      $method = 'promedio';
    }

    $current['prima_pais_pct'] = $primaPais;
    $repository->saveSupuestos($areaId, $anio, $current);

    return [
      'prima_pais_pct' => $primaPais,
      'method' => $method,
      'message' => 'Prima pais aplicada en CAPM: '
        . number_format($primaPais, 2, ',', '.') . '% (metodo: '
        . strtoupper($method) . '; EMBI=' . number_format($embiPct, 2, ',', '.')
        . '%; CDS=' . number_format($cdsPct, 2, ',', '.') . '%).',
    ];
  }

  private function resolveAppliedBeta(?float $betaL, float $betaTipoNegocio, float $betaTipoActivo): ?float
  {
    $candidates = [];
    if ($betaL !== null) {
      $candidates[] = $betaL;
    }
    if ($betaTipoNegocio > 0.000001) {
      $candidates[] = $betaTipoNegocio;
    }
    if ($betaTipoActivo > 0.000001) {
      $candidates[] = $betaTipoActivo;
    }
    if ($candidates === []) {
      return null;
    }
    return array_sum($candidates) / count($candidates);
  }

  /**
   * @return array<int,float>
   */
  private function parseCashFlowSeries(string $raw): array
  {
    $normalized = trim($raw);
    if ($normalized === '') {
      return [];
    }
    $normalized = str_replace(["\r\n", "\r", ';', '|'], "\n", $normalized);
    $parts = preg_split('/[\n,]+/', $normalized) ?: [];
    $flows = [];
    foreach ($parts as $part) {
      $token = trim((string)$part);
      if ($token === '') {
        continue;
      }
      $value = $this->parseNumeric($token);
      $flows[] = $value;
    }
    return $flows;
  }

  /**
   * @param array<int,float> $cashFlows
   */
  private function npvAtRate(array $cashFlows, float $rate): ?float
  {
    if ($cashFlows === []) {
      return null;
    }
    $npv = 0.0;
    foreach ($cashFlows as $period => $cashFlow) {
      $denominator = pow(1.0 + $rate, (float)$period);
      if (abs($denominator) <= 0.000000001) {
        return null;
      }
      $npv += ((float)$cashFlow) / $denominator;
    }
    return $npv;
  }

  /**
   * @param array<int,float> $cashFlows
   */
  private function estimateIrr(array $cashFlows): ?float
  {
    if (count($cashFlows) < 2) {
      return null;
    }

    $hasPositive = false;
    $hasNegative = false;
    foreach ($cashFlows as $cashFlow) {
      if ($cashFlow > 0.0000001) {
        $hasPositive = true;
      }
      if ($cashFlow < -0.0000001) {
        $hasNegative = true;
      }
    }
    if (!$hasPositive || !$hasNegative) {
      return null;
    }

    $low = -0.99;
    $high = 5.0;
    $npvLow = $this->npvAtRate($cashFlows, $low);
    $npvHigh = $this->npvAtRate($cashFlows, $high);
    if ($npvLow === null || $npvHigh === null) {
      return null;
    }

    $expansions = 0;
    while (($npvLow * $npvHigh) > 0 && $expansions < 25) {
      $high += 2.0;
      $npvHigh = $this->npvAtRate($cashFlows, $high);
      if ($npvHigh === null) {
        return null;
      }
      $expansions++;
    }
    if (($npvLow * $npvHigh) > 0) {
      return null;
    }

    for ($i = 0; $i < 120; $i++) {
      $mid = ($low + $high) / 2.0;
      $npvMid = $this->npvAtRate($cashFlows, $mid);
      if ($npvMid === null) {
        return null;
      }
      if (abs($npvMid) < 0.00001) {
        return $mid;
      }
      if (($npvLow * $npvMid) < 0) {
        $high = $mid;
        $npvHigh = $npvMid;
      } else {
        $low = $mid;
        $npvLow = $npvMid;
      }
    }

    return ($low + $high) / 2.0;
  }

  /**
   * @param array<int,float> $cashFlows
   * @return array<string,mixed>
   */
  private function scenarioMetrics(
    string $label,
    float $rf,
    float $marketPremium,
    ?float $betaAplicado,
    float $kePrimas,
    float $kdPreTax,
    float $impuesto,
    float $wd,
    float $we,
    array $cashFlows,
    float $nopatAnual,
    float $capitalInvertido
  ): array {
    $safeWd = min(0.95, max(0.05, $wd));
    $safeWe = min(0.95, max(0.05, $we));
    $sum = $safeWd + $safeWe;
    if ($sum > 0.0000001) {
      $safeWd = $safeWd / $sum;
      $safeWe = $safeWe / $sum;
    }
    $safeBeta = $betaAplicado ?? 0.0;
    $safeMarketPremium = max(0.0, $marketPremium);
    $safeRf = max(0.0, $rf);
    $safeKd = max(0.0, $kdPreTax);
    $ke = $safeRf + ($safeBeta * $safeMarketPremium) + $kePrimas;
    $wacc = ($safeWe * $ke) + ($safeWd * $safeKd * (1.0 - $impuesto));
    $vpn = $cashFlows !== [] ? $this->npvAtRate($cashFlows, $wacc) : null;
    $eva = $nopatAnual - ($capitalInvertido * $wacc);
    return [
      'label' => $label,
      'rf_pct' => $safeRf * 100.0,
      'market_premium_pct' => $safeMarketPremium * 100.0,
      'beta' => $safeBeta,
      'ke_pct' => $ke * 100.0,
      'kd_pct' => $safeKd * 100.0,
      'wd_pct' => $safeWd * 100.0,
      'we_pct' => $safeWe * 100.0,
      'wacc_pct' => $wacc * 100.0,
      'vpn' => $vpn,
      'eva' => $eva,
    ];
  }

  /**
   * @return array{estado:string,detalle:string}
   */
  private function buildDecisionSignal(?float $vpn, ?float $tir, ?float $wacc, ?float $eva): array
  {
    if ($vpn === null || $tir === null || $wacc === null || $eva === null) {
      return [
        'estado' => 'sin_dato',
        'detalle' => 'Completa inversion inicial, flujos, NOPAT y capital invertido para activar el motor de decision.',
      ];
    }

    $spreadPp = ($tir - $wacc) * 100.0;
    if ($vpn < 0.0 || $spreadPp < 0.0 || $eva < 0.0) {
      return [
        'estado' => 'destruye_valor',
        'detalle' => 'VPN negativo, TIR por debajo del WACC o EVA negativo.',
      ];
    }
    if ($spreadPp < 1.0 || $eva <= 0.0001) {
      return [
        'estado' => 'apenas_cubre',
        'detalle' => 'El proyecto cubre costo de capital, pero con margen estrecho.',
      ];
    }
    return [
      'estado' => 'crea_valor',
      'detalle' => 'VPN positivo, TIR por encima del WACC y EVA positivo.',
    ];
  }

  /**
   * @param array<string,mixed> $indicatorSnapshot
   * @param array<string,mixed> $metrics
   * @return array<string,mixed>
   */
  private function buildStrategicRoute(array $indicatorSnapshot, array $metrics, ?float $roaPct, int $selectedYear, array $supuestos): array
  {
    $waccPct = isset($metrics['wacc_pct']) && $metrics['wacc_pct'] !== null ? (float)$metrics['wacc_pct'] : null;
    $roaSpreadPp = ($roaPct !== null && $waccPct !== null) ? ($roaPct - $waccPct) : null;
    $riskCount = (int)($indicatorSnapshot['risks_count'] ?? 0);
    $strengthCount = (int)($indicatorSnapshot['strengths_count'] ?? 0);
    $score = (int)($indicatorSnapshot['score'] ?? 0);
    $criticalAudit = (int)($indicatorSnapshot['audit_critical'] ?? 0);
    $kdBasePct = isset($metrics['kd_creditos_pct']) && $metrics['kd_creditos_pct'] !== null
      ? (float)$metrics['kd_creditos_pct']
      : (float)($metrics['kd_pre_tax_pct'] ?? 0.0);
    $wdPct = isset($metrics['wd_pct']) && $metrics['wd_pct'] !== null ? (float)$metrics['wd_pct'] : null;
    $ahorroFiscal = (float)($metrics['ahorro_fiscal_anual_estimado'] ?? 0.0);

    $waccTargetMid = $waccPct !== null ? max(0.0, $waccPct - 0.50) : null;
    $waccTargetLong = $waccPct !== null ? max(0.0, $waccPct - 1.00) : null;
    $kdTargetMid = max(0.0, $kdBasePct - 0.50);
    $kdTargetLong = max(0.0, $kdBasePct - 1.00);
    $metaDeudaMin = max(0.0, (float)($supuestos['meta_deuda_min_pct'] ?? 30.0));
    $metaDeudaMax = max(0.0, (float)($supuestos['meta_deuda_max_pct'] ?? 45.0));
    if ($metaDeudaMin > $metaDeudaMax) {
      [$metaDeudaMin, $metaDeudaMax] = [$metaDeudaMax, $metaDeudaMin];
    }
    $debtBand = $this->debtBandTarget($metaDeudaMin, $metaDeudaMax);

    $shareholdersFocus = 'Definir explicitamente retorno economico esperado por accionistas (ROA/ROIC sobre WACC) y dar seguimiento mensual.';
    if ($roaSpreadPp !== null) {
      if ($roaSpreadPp >= 1.0) {
        $shareholdersFocus = 'Mantener spread ROA - WACC positivo y reinvertir con disciplina para sostener ventaja economica.';
      } elseif ($roaSpreadPp >= 0.0) {
        $shareholdersFocus = 'Elevar el spread ROA - WACC por encima de +1,0 pp para consolidar creacion de valor para accionistas.';
      } else {
        $shareholdersFocus = 'Cerrar brecha negativa ROA - WACC de forma prioritaria; hoy el retorno operativo no cubre totalmente el costo de capital.';
      }
    }

    $headline = 'Ruta financiera ' . $selectedYear . ': pasar de indicadores a decisiones de valor en empresa en marcha.';
    if ($criticalAudit > 0) {
      $headline = 'Ruta financiera ' . $selectedYear . ': primero calidad de informacion y luego optimizacion de valor.';
    }

    $shortSpreadLine = $roaSpreadPp !== null
      ? 'Meta de corto plazo: llevar ROA - WACC a >= 0,0 pp (actual: ' . number_format($roaSpreadPp, 2, ',', '.') . ' pp).'
      : 'Meta de corto plazo: medir y reportar ROA/ROIC mensual frente a WACC para activar brecha de valor.';

    $midSpreadLine = $roaSpreadPp !== null
      ? 'Meta de mediano plazo: ROA - WACC >= +1,0 pp de forma consistente.'
      : 'Meta de mediano plazo: consolidar spread ROA - WACC >= +1,0 pp.';

    $longSpreadLine = $roaSpreadPp !== null
      ? 'Meta de largo plazo: ROA - WACC >= +2,0 pp y EVA anual positivo.'
      : 'Meta de largo plazo: sostener ROA/ROIC > WACC + 2,0 pp y EVA positivo.';

    $waccMidLine = $waccTargetMid !== null
      ? 'Objetivo WACC mediano plazo: <= ' . number_format($waccTargetMid, 2, ',', '.') . '%.'
      : 'Objetivo WACC mediano plazo: definir banda objetivo y mantener trazabilidad mensual.';
    $waccLongLine = $waccTargetLong !== null
      ? 'Objetivo WACC largo plazo: <= ' . number_format($waccTargetLong, 2, ',', '.') . '%.'
      : 'Objetivo WACC largo plazo: converger a costo de capital competitivo para el sector.';

    return [
      'headline' => $headline,
      'contexto' => 'Esto no se usa solo para evaluar proyectos aislados. En empresa en marcha, CAPM + WACC guian decisiones de financiamiento, rentabilidad y crecimiento con criterio economico.',
      'shareholders_focus' => $shareholdersFocus,
      'kpis_base' => [
        'wacc_pct' => $waccPct,
        'roa_pct' => $roaPct,
        'spread_roa_wacc_pp' => $roaSpreadPp,
        'kd_base_pct' => $kdBasePct,
        'wd_pct' => $wdPct,
        'ahorro_fiscal' => $ahorroFiscal,
        'riesgos' => $riskCount,
        'fortalezas' => $strengthCount,
        'score' => $score,
      ],
      'horizontes' => [
        [
          'plazo' => 'Corto plazo (0-6 meses)',
          'objetivo' => 'Orden financiero y control de brechas de valor.',
          'metas' => [
            'Reducir riesgos de indicadores: pasar de ' . $riskCount . ' a ' . max(0, $riskCount - 1) . ' riesgos prioritarios.',
            $shortSpreadLine,
            'Cerrar 100% del inventario de deuda financiera para que Kd refleje el costo real.',
          ],
        ],
        [
          'plazo' => 'Mediano plazo (6-18 meses)',
          'objetivo' => 'Optimizar estructura de capital y costo financiero.',
          'metas' => [
            $waccMidLine,
            'Objetivo Kd mediano plazo: <= ' . number_format($kdTargetMid, 2, ',', '.') . '%.',
            $midSpreadLine,
          ],
        ],
        [
          'plazo' => 'Largo plazo (18-36 meses)',
          'objetivo' => 'Crecimiento rentable y sostenible para accionistas.',
          'metas' => [
            $waccLongLine,
            'Objetivo Kd largo plazo: <= ' . number_format($kdTargetLong, 2, ',', '.') . '%.',
            $longSpreadLine,
            'Mantener banda de deuda sobre valor total (D/V): ' . $debtBand . '.',
          ],
        ],
      ],
      'metas_accionistas' => $this->buildShareholderGoals($indicatorSnapshot, $metrics, $roaPct, $supuestos),
    ];
  }

  /**
   * @param array<int,array<string,mixed>> $rows
   * @return array<string,mixed>
   */
  private function buildMonthlyMetricSummary(array $rows): array
  {
    $count = count($rows);
    $latestMonth = null;
    $latestYear = null;
    if ($count > 0) {
      $latest = $rows[$count - 1];
      $latestMonth = isset($latest['mes']) ? (int)$latest['mes'] : null;
      $latestYear = isset($latest['anio']) ? (int)$latest['anio'] : null;
    }

    $stats = [
      'wacc_pct' => $this->summarizeMonthlySeries($rows, 'wacc_pct', false, 0.10),
      'rf_pct' => $this->summarizeMonthlySeries($rows, 'rf_pct', false, 0.10),
      'rm_pct' => $this->summarizeMonthlySeries($rows, 'rm_pct', false, 0.10),
      'kd_pre_tax_pct' => $this->summarizeMonthlySeries($rows, 'kd_pre_tax_pct', false, 0.10),
      'wd_pct' => $this->summarizeMonthlySeries($rows, 'wd_pct', false, 0.50),
      'spread_roa_wacc_pp' => $this->summarizeMonthlySeries($rows, 'spread_roa_wacc_pp', true, 0.20),
      'eva_cop' => $this->summarizeMonthlySeries($rows, 'eva_cop', true, 1000000.0),
      'risk_count' => $this->summarizeMonthlySeries($rows, 'risk_count', false, 1.0),
    ];

    return [
      'available' => $count > 0,
      'count' => $count,
      'latest_month' => $latestMonth,
      'latest_year' => $latestYear,
      'stats' => $stats,
    ];
  }

  /**
   * @param array<int,array<string,mixed>> $rows
   * @return array<string,mixed>
   */
  private function summarizeMonthlySeries(array $rows, string $key, bool $higherBetter, float $tolerance): array
  {
    $series = [];
    foreach ($rows as $row) {
      if (!is_array($row) || !array_key_exists($key, $row) || $row[$key] === null) {
        continue;
      }
      $series[] = (float)$row[$key];
    }
    if ($series === []) {
      return [
        'latest' => null,
        'previous' => null,
        'delta' => null,
        'avg' => null,
        'min' => null,
        'max' => null,
        'state' => 'sin_dato',
      ];
    }

    $latest = $series[count($series) - 1];
    $previous = count($series) >= 2 ? $series[count($series) - 2] : null;
    $delta = $previous !== null ? ($latest - $previous) : null;
    $avg = array_sum($series) / count($series);
    $min = min($series);
    $max = max($series);
    $state = 'sin_dato';
    if ($delta !== null) {
      if ($higherBetter) {
        if ($delta >= $tolerance) {
          $state = 'mejoro';
        } elseif ($delta <= -$tolerance) {
          $state = 'desmejoro';
        } else {
          $state = 'estable';
        }
      } else {
        if ($delta <= -$tolerance) {
          $state = 'mejoro';
        } elseif ($delta >= $tolerance) {
          $state = 'desmejoro';
        } else {
          $state = 'estable';
        }
      }
    }

    return [
      'latest' => $latest,
      'previous' => $previous,
      'delta' => $delta,
      'avg' => $avg,
      'min' => $min,
      'max' => $max,
      'state' => $state,
    ];
  }

  /**
   * @param array<string,mixed> $metrics
   * @param array<string,mixed> $indicatorSnapshot
   * @param array<string,mixed> $supuestos
   * @return array<string,mixed>
   */
  private function buildCapitalCapacityPanel(array $metrics, array $indicatorSnapshot, ?float $roaPct, array $supuestos): array
  {
    $decisionState = strtolower(trim((string)($metrics['decision_estado'] ?? 'sin_dato')));
    $inversionState = $this->decisionToGoalState($decisionState);
    $inversionLabel = $this->goalSignalLabel($inversionState);
    $vpn = isset($metrics['vpn_wacc']) && $metrics['vpn_wacc'] !== null ? (float)$metrics['vpn_wacc'] : null;
    $spreadTirWacc = isset($metrics['spread_tir_wacc_pp']) && $metrics['spread_tir_wacc_pp'] !== null ? (float)$metrics['spread_tir_wacc_pp'] : null;
    $eva = isset($metrics['eva']) && $metrics['eva'] !== null ? (float)$metrics['eva'] : null;
    $tirPct = isset($metrics['tir_pct']) && $metrics['tir_pct'] !== null ? (float)$metrics['tir_pct'] : null;
    $waccPct = isset($metrics['wacc_pct']) && $metrics['wacc_pct'] !== null ? (float)$metrics['wacc_pct'] : null;

    $inversionInterpretacion = 'Faltan datos del motor (inversion, flujos, NOPAT y capital invertido) para dictamen completo.';
    $inversionAlerta = 'Completar datos del proyecto y recalcular antes de aprobar CAPEX.';
    if ($inversionState === 'verde') {
      $inversionInterpretacion = 'Con los supuestos actuales, la empresa tiene respaldo tecnico para invertir y crear valor economico.';
      $inversionAlerta = 'Mantener disciplina de aprobacion: exigir VPN > 0, TIR > WACC y EVA > 0 en cada proyecto.';
    } elseif ($inversionState === 'amarillo') {
      $inversionInterpretacion = 'La inversion cubre costo de capital, pero con margen estrecho; cualquier desviacion puede destruir valor.';
      $inversionAlerta = 'Revisar supuestos de flujos, costos y riesgo antes de aprobar.';
    } elseif ($inversionState === 'rojo') {
      $inversionInterpretacion = 'Hoy no hay capacidad de inversion rentable bajo estos supuestos (destruye valor).';
      $inversionAlerta = 'Pausar aprobaciones nuevas y reestructurar el caso financiero del proyecto.';
    }

    $metaDeudaMin = max(0.0, (float)($supuestos['meta_deuda_min_pct'] ?? 30.0));
    $metaDeudaMax = max(0.0, (float)($supuestos['meta_deuda_max_pct'] ?? 45.0));
    if ($metaDeudaMin > $metaDeudaMax) {
      [$metaDeudaMin, $metaDeudaMax] = [$metaDeudaMax, $metaDeudaMin];
    }
    $wdPct = isset($metrics['wd_pct']) && $metrics['wd_pct'] !== null ? (float)$metrics['wd_pct'] : null;
    $kdBasePct = isset($metrics['kd_creditos_pct']) && $metrics['kd_creditos_pct'] !== null
      ? (float)$metrics['kd_creditos_pct']
      : (isset($metrics['kd_pre_tax_pct']) && $metrics['kd_pre_tax_pct'] !== null ? (float)$metrics['kd_pre_tax_pct'] : null);
    $kdDelta2026 = max(0.0, (float)($supuestos['meta_kd_delta_2026_pp'] ?? 0.30));
    $kdTarget2026 = $kdBasePct !== null ? max(0.0, $kdBasePct - $kdDelta2026) : null;
    $deudaBandSignal = $this->evaluateBandSignal($wdPct, $metaDeudaMin, $metaDeudaMax, 5.0);
    $kdSignal = $this->evaluateGoalSignal($kdBasePct, $kdTarget2026, false, 0.30);
    $financiacionState = $this->worstGoalSignal([
      (string)($deudaBandSignal['estado'] ?? 'sin_dato'),
      (string)($kdSignal['estado'] ?? 'sin_dato'),
    ]);
    $financiacionLabel = $this->goalSignalLabel($financiacionState);
    $financiacionInterpretacion = 'Sin datos suficientes para validar la estructura de financiamiento.';
    $financiacionAlerta = 'Completar deuda/patrimonio y costo de deuda por creditos para concluir.';
    if ($financiacionState === 'verde') {
      $financiacionInterpretacion = 'La estructura deuda/patrimonio y el costo de deuda estan en banda objetivo.';
      $financiacionAlerta = 'Sostener negociacion bancaria y control de mezcla D/V.';
    } elseif ($financiacionState === 'amarillo') {
      $financiacionInterpretacion = 'La financiacion esta en vigilancia: mezcla de capital o costo de deuda cerca de limite.';
      $financiacionAlerta = 'Ajustar la mezcla D/V y renegociar tasa efectiva para volver a meta.';
    } elseif ($financiacionState === 'rojo') {
      $financiacionInterpretacion = 'La estructura actual aumenta riesgo financiero o encarece el capital.';
      $financiacionAlerta = 'Priorizar refinanciacion, desapalancamiento selectivo o fortalecimiento patrimonial.';
    }

    $riskCount = (int)($indicatorSnapshot['risks_count'] ?? 0);
    $criticalAudit = (int)($indicatorSnapshot['audit_critical'] ?? 0);
    $spreadRoaWacc = ($roaPct !== null && $waccPct !== null) ? ($roaPct - $waccPct) : null;
    $operacionState = 'sin_dato';
    if ($spreadRoaWacc !== null) {
      if ($spreadRoaWacc >= 1.0 && $riskCount === 0 && $criticalAudit === 0) {
        $operacionState = 'verde';
      } elseif ($spreadRoaWacc >= 0.0 && $riskCount <= 1 && $criticalAudit === 0) {
        $operacionState = 'amarillo';
      } else {
        $operacionState = 'rojo';
      }
    } elseif ($riskCount >= 2 || $criticalAudit > 0) {
      $operacionState = 'rojo';
    }
    $operacionLabel = $this->goalSignalLabel($operacionState);
    $operacionInterpretacion = 'No se puede cerrar lectura operativa sin ROA y calidad completa de indicadores.';
    $operacionAlerta = 'Completar calculo de ROA/ROIC y depurar indicadores criticos.';
    if ($operacionState === 'verde') {
      $operacionInterpretacion = 'La operacion esta generando retorno por encima del costo de capital con riesgo controlado.';
      $operacionAlerta = 'Mantener control mensual de margen, rotacion y productividad del capital.';
    } elseif ($operacionState === 'amarillo') {
      $operacionInterpretacion = 'La operacion cubre costo de capital, pero aun sin holgura sostenible.';
      $operacionAlerta = 'Ejecutar plan de mejora operacional para ampliar spread ROA - WACC.';
    } elseif ($operacionState === 'rojo') {
      $operacionInterpretacion = 'La operacion no compensa suficientemente el costo de capital o presenta riesgos altos.';
      $operacionAlerta = 'Activar plan correctivo de rentabilidad y control de riesgos antes de crecer.';
    }

    $overallState = $this->worstGoalSignal([$inversionState, $financiacionState, $operacionState]);
    $overallLabel = $this->goalSignalLabel($overallState);
    $overallDetail = 'Lectura consolidada para decidir asignacion de capital.';
    if ($overallState === 'verde') {
      $overallDetail = 'La empresa muestra capacidad favorable para inversion, financiacion y operacion.';
    } elseif ($overallState === 'amarillo') {
      $overallDetail = 'Hay capacidad parcial: proceder con vigilancia en variables sensibles antes de escalar decisiones.';
    } elseif ($overallState === 'rojo') {
      $overallDetail = 'No hay condiciones robustas para expandir capital sin antes corregir brechas clave.';
    } elseif ($overallState === 'sin_dato') {
      $overallDetail = 'No hay informacion suficiente para emitir dictamen consolidado.';
    }

    $deudaFuente = trim((string)($metrics['deuda_fuente'] ?? 'finanzas_wacc_supuestos.deuda_valor'));
    $patrimonioFuente = trim((string)($metrics['patrimonio_fuente'] ?? 'finanzas_wacc_supuestos.patrimonio_valor'));
    $deudaFuenteFecha = trim((string)($metrics['deuda_fuente_fecha'] ?? ''));
    $patrimonioFuenteFecha = trim((string)($metrics['patrimonio_fuente_fecha'] ?? ''));
    $sourceDebtLine = $deudaFuente;
    if ($deudaFuenteFecha !== '') {
      $sourceDebtLine .= ' (fecha: ' . $deudaFuenteFecha . ')';
    }
    $sourceEquityLine = $patrimonioFuente;
    if ($patrimonioFuenteFecha !== '') {
      $sourceEquityLine .= ' (fecha: ' . $patrimonioFuenteFecha . ')';
    }

    return [
      'overall_state' => $overallState,
      'overall_label' => $overallLabel,
      'overall_detail' => $overallDetail,
      'note' => 'Semaforo ejecutivo construido con la misma metodologia del modulo: CAPM + WACC + metas + diagnostico financiero.',
      'items' => [
        [
          'dimension' => 'Capacidad de inversion',
          'state' => $inversionState,
          'state_label' => $inversionLabel,
          'formula' => 'VPN > 0, TIR > WACC y EVA > 0',
          'sources' => [
            'Proyecto: finanzas_wacc_supuestos.inversion_inicial + flujos_proyecto_text',
            'Rentabilidad economica: finanzas_wacc_supuestos.nopat_anual y capital_invertido',
          ],
          'resultado' => 'VPN: ' . ($vpn !== null ? number_format($vpn, 2, ',', '.') . ' COP' : 'N/A')
            . ' | TIR: ' . ($tirPct !== null ? number_format($tirPct, 2, ',', '.') . '%' : 'N/A')
            . ' | WACC: ' . ($waccPct !== null ? number_format($waccPct, 2, ',', '.') . '%' : 'N/A')
            . ' | Spread TIR-WACC: ' . ($spreadTirWacc !== null ? number_format($spreadTirWacc, 2, ',', '.') . ' pp' : 'N/A')
            . ' | EVA: ' . ($eva !== null ? number_format($eva, 2, ',', '.') . ' COP' : 'N/A'),
          'interpretacion' => $inversionInterpretacion,
          'alerta' => $inversionAlerta,
        ],
        [
          'dimension' => 'Capacidad de financiacion',
          'state' => $financiacionState,
          'state_label' => $financiacionLabel,
          'formula' => 'Control D/V en banda objetivo + reduccion Kd (meta anual)',
          'sources' => [
            'Deuda aplicada: ' . $sourceDebtLine,
            'Patrimonio aplicado: ' . $sourceEquityLine,
            'Metas: finanzas_wacc_supuestos.meta_deuda_min_pct, meta_deuda_max_pct y meta_kd_delta_2026_pp',
          ],
          'resultado' => 'D/V: ' . ($wdPct !== null ? number_format($wdPct, 2, ',', '.') . '%' : 'N/A')
            . ' (banda: ' . number_format($metaDeudaMin, 2, ',', '.') . '% - ' . number_format($metaDeudaMax, 2, ',', '.') . '%)'
            . ' | Kd pre-impuestos: ' . ($kdBasePct !== null ? number_format($kdBasePct, 2, ',', '.') . '%' : 'N/A')
            . ' | WACC: ' . ($waccPct !== null ? number_format($waccPct, 2, ',', '.') . '%' : 'N/A'),
          'interpretacion' => $financiacionInterpretacion,
          'alerta' => $financiacionAlerta,
        ],
        [
          'dimension' => 'Capacidad de operacion',
          'state' => $operacionState,
          'state_label' => $operacionLabel,
          'formula' => 'Spread operativo = ROA - WACC, ajustado por riesgos criticos del diagnostico',
          'sources' => [
            'ROA: motor de indicadores financieros del periodo seleccionado',
            'WACC: calculo CAPM + estructura de capital en este modulo',
            'Riesgos: indicatorSnapshot (risks_count y audit_critical)',
          ],
          'resultado' => 'ROA: ' . ($roaPct !== null ? number_format($roaPct, 2, ',', '.') . '%' : 'N/A')
            . ' | WACC: ' . ($waccPct !== null ? number_format($waccPct, 2, ',', '.') . '%' : 'N/A')
            . ' | Spread ROA-WACC: ' . ($spreadRoaWacc !== null ? number_format($spreadRoaWacc, 2, ',', '.') . ' pp' : 'N/A')
            . ' | Riesgos: ' . $riskCount
            . ' | Auditoria critica: ' . $criticalAudit,
          'interpretacion' => $operacionInterpretacion,
          'alerta' => $operacionAlerta,
        ],
      ],
    ];
  }

  /**
   * @param array<string,mixed> $indicatorSnapshot
   * @param array<string,mixed> $metrics
   * @return array<string,mixed>
   */
  private function buildShareholderGoals(array $indicatorSnapshot, array $metrics, ?float $roaPct, array $supuestos): array
  {
    $waccPct = isset($metrics['wacc_pct']) && $metrics['wacc_pct'] !== null ? (float)$metrics['wacc_pct'] : null;
    $kdBasePct = isset($metrics['kd_creditos_pct']) && $metrics['kd_creditos_pct'] !== null
      ? (float)$metrics['kd_creditos_pct']
      : (isset($metrics['kd_pre_tax_pct']) ? (float)$metrics['kd_pre_tax_pct'] : null);
    $wdPct = isset($metrics['wd_pct']) && $metrics['wd_pct'] !== null ? (float)$metrics['wd_pct'] : null;
    $eva = isset($metrics['eva']) && $metrics['eva'] !== null ? (float)$metrics['eva'] : null;
    $capitalInvertido = (float)($metrics['capital_invertido'] ?? 0.0);
    $riskCount = (int)($indicatorSnapshot['risks_count'] ?? 0);
    $spreadRoaWacc = ($roaPct !== null && $waccPct !== null) ? ($roaPct - $waccPct) : null;

    $waccDelta2026 = max(0.0, (float)($supuestos['meta_wacc_delta_2026_pp'] ?? 0.30));
    $waccDelta2027 = max(0.0, (float)($supuestos['meta_wacc_delta_2027_pp'] ?? 0.70));
    $waccDelta2028 = max(0.0, (float)($supuestos['meta_wacc_delta_2028_pp'] ?? 1.00));
    $waccTarget2026 = $waccPct !== null ? max(0.0, $waccPct - $waccDelta2026) : null;
    $waccTarget2027 = $waccPct !== null ? max(0.0, $waccPct - $waccDelta2027) : null;
    $waccTarget2028 = $waccPct !== null ? max(0.0, $waccPct - $waccDelta2028) : null;

    $kdDelta2026 = max(0.0, (float)($supuestos['meta_kd_delta_2026_pp'] ?? 0.30));
    $kdDelta2027 = max(0.0, (float)($supuestos['meta_kd_delta_2027_pp'] ?? 0.70));
    $kdDelta2028 = max(0.0, (float)($supuestos['meta_kd_delta_2028_pp'] ?? 1.00));
    $kdTarget2026 = $kdBasePct !== null ? max(0.0, $kdBasePct - $kdDelta2026) : null;
    $kdTarget2027 = $kdBasePct !== null ? max(0.0, $kdBasePct - $kdDelta2027) : null;
    $kdTarget2028 = $kdBasePct !== null ? max(0.0, $kdBasePct - $kdDelta2028) : null;

    $spreadTarget2026 = (float)($supuestos['meta_spread_2026_pp'] ?? 0.0);
    $spreadTarget2027 = (float)($supuestos['meta_spread_2027_pp'] ?? 1.0);
    $spreadTarget2028 = (float)($supuestos['meta_spread_2028_pp'] ?? 2.0);

    $evaTarget2026 = (float)($supuestos['meta_eva_2026_cop'] ?? 0.0);
    $evaTarget2027Cfg = (float)($supuestos['meta_eva_2027_cop'] ?? 0.0);
    $evaTarget2028Cfg = (float)($supuestos['meta_eva_2028_cop'] ?? 0.0);
    $evaTarget2027 = $evaTarget2027Cfg > 0.000001
      ? $evaTarget2027Cfg
      : ($capitalInvertido > 0.000001 ? ($capitalInvertido * 0.01) : max(0.0, (float)($eva ?? 0.0) * 1.10));
    $evaTarget2028 = $evaTarget2028Cfg > 0.000001
      ? $evaTarget2028Cfg
      : ($capitalInvertido > 0.000001 ? ($capitalInvertido * 0.02) : max(0.0, (float)($eva ?? 0.0) * 1.20));

    $metaDeudaMin = max(0.0, (float)($supuestos['meta_deuda_min_pct'] ?? 30.0));
    $metaDeudaMax = max(0.0, (float)($supuestos['meta_deuda_max_pct'] ?? 45.0));
    if ($metaDeudaMin > $metaDeudaMax) {
      [$metaDeudaMin, $metaDeudaMax] = [$metaDeudaMax, $metaDeudaMin];
    }

    $spreadSignal = $this->evaluateGoalSignal($spreadRoaWacc, $spreadTarget2026, true, 0.50);
    $waccSignal = $this->evaluateGoalSignal($waccPct, $waccTarget2026, false, 0.30);
    $kdSignal = $this->evaluateGoalSignal($kdBasePct, $kdTarget2026, false, 0.30);
    $evaSignal = $this->evaluateGoalSignal($eva, $evaTarget2026, true, max(1000000.0, abs($evaTarget2026) * 0.10));
    $riskSignal = $this->evaluateGoalSignal((float)$riskCount, (float)max(0, $riskCount - 1), false, 1.00);
    $debtSignal = $this->evaluateBandSignal($wdPct, $metaDeudaMin, $metaDeudaMax, 5.0);

    return [
      'periodo' => '2026-2028',
      'nota' => 'Metas guia para junta y gerencia. Deben ajustarse segun sector, ciclo del negocio y apetito de riesgo de accionistas.',
      'rows' => [
        [
          'indicador' => 'Spread ROA - WACC',
          'unidad' => 'pp',
          'base' => $spreadRoaWacc,
          'target_2026' => $spreadTarget2026,
          'target_2027' => $spreadTarget2027,
          'target_2028' => $spreadTarget2028,
          'responsable' => 'Gerencia + Finanzas',
          'fundamento' => 'Si ROA supera WACC, la operacion crea valor economico para accionistas.',
          'semaforo_estado' => $spreadSignal['estado'],
          'semaforo_label' => $spreadSignal['label'],
        ],
        [
          'indicador' => 'WACC',
          'unidad' => 'pct',
          'base' => $waccPct,
          'target_2026' => $waccTarget2026,
          'target_2027' => $waccTarget2027,
          'target_2028' => $waccTarget2028,
          'responsable' => 'Finanzas',
          'fundamento' => 'Disminuir WACC mejora el valor presente de flujos y la competitividad financiera.',
          'semaforo_estado' => $waccSignal['estado'],
          'semaforo_label' => $waccSignal['label'],
        ],
        [
          'indicador' => 'Kd (costo de deuda pre-impuestos)',
          'unidad' => 'pct',
          'base' => $kdBasePct,
          'target_2026' => $kdTarget2026,
          'target_2027' => $kdTarget2027,
          'target_2028' => $kdTarget2028,
          'responsable' => 'Tesoreria + Finanzas',
          'fundamento' => 'Refinanciacion y gestion bancaria reducen costo financiero y fortalecen cobertura.',
          'semaforo_estado' => $kdSignal['estado'],
          'semaforo_label' => $kdSignal['label'],
        ],
        [
          'indicador' => 'EVA anual',
          'unidad' => 'cop',
          'base' => $eva,
          'target_2026' => $evaTarget2026,
          'target_2027' => $evaTarget2027,
          'target_2028' => $evaTarget2028,
          'responsable' => 'Gerencia + Operaciones + Finanzas',
          'fundamento' => 'EVA positivo confirma que la utilidad operativa supera el cargo por capital.',
          'semaforo_estado' => $evaSignal['estado'],
          'semaforo_label' => $evaSignal['label'],
        ],
        [
          'indicador' => 'Riesgos financieros prioritarios',
          'unidad' => 'count',
          'base' => (float)$riskCount,
          'target_2026' => (float)max(0, $riskCount - 1),
          'target_2027' => (float)max(0, $riskCount - 2),
          'target_2028' => 0.0,
          'responsable' => 'Gerencia + Control de gestion',
          'fundamento' => 'Menos riesgos criticos mejora resiliencia financiera y consistencia de resultados.',
          'semaforo_estado' => $riskSignal['estado'],
          'semaforo_label' => $riskSignal['label'],
        ],
        [
          'indicador' => 'Deuda / capital total (D/V)',
          'unidad' => 'pct',
          'base' => $wdPct,
          'target_2026_label' => number_format($metaDeudaMin, 2, ',', '.') . '% - ' . number_format($metaDeudaMax, 2, ',', '.') . '%',
          'target_2027_label' => number_format($metaDeudaMin, 2, ',', '.') . '% - ' . number_format($metaDeudaMax, 2, ',', '.') . '%',
          'target_2028_label' => number_format($metaDeudaMin, 2, ',', '.') . '% - ' . number_format($metaDeudaMax, 2, ',', '.') . '%',
          'responsable' => 'Gerencia + Finanzas',
          'fundamento' => 'Banda guia para balancear escudo fiscal, riesgo de liquidez y flexibilidad de crecimiento.',
          'semaforo_estado' => $debtSignal['estado'],
          'semaforo_label' => $debtSignal['label'],
        ],
      ],
    ];
  }

  /**
   * @return array{estado:string,label:string}
   */
  private function evaluateGoalSignal(?float $base, ?float $target, bool $higherBetter, float $tolerance): array
  {
    if ($base === null || $target === null) {
      return ['estado' => 'sin_dato', 'label' => 'Sin dato'];
    }
    $safeTolerance = max(0.0, $tolerance);
    if ($higherBetter) {
      if ($base >= $target) {
        return ['estado' => 'verde', 'label' => 'En meta'];
      }
      if ($base >= ($target - $safeTolerance)) {
        return ['estado' => 'amarillo', 'label' => 'En vigilancia'];
      }
      return ['estado' => 'rojo', 'label' => 'Fuera de meta'];
    }
    if ($base <= $target) {
      return ['estado' => 'verde', 'label' => 'En meta'];
    }
    if ($base <= ($target + $safeTolerance)) {
      return ['estado' => 'amarillo', 'label' => 'En vigilancia'];
    }
    return ['estado' => 'rojo', 'label' => 'Fuera de meta'];
  }

  /**
   * @return array{estado:string,label:string}
   */
  private function evaluateBandSignal(?float $base, float $lower, float $upper, float $tolerance): array
  {
    if ($base === null) {
      return ['estado' => 'sin_dato', 'label' => 'Sin dato'];
    }
    $safeTolerance = max(0.0, $tolerance);
    if ($base >= $lower && $base <= $upper) {
      return ['estado' => 'verde', 'label' => 'En meta'];
    }
    if ($base >= ($lower - $safeTolerance) && $base <= ($upper + $safeTolerance)) {
      return ['estado' => 'amarillo', 'label' => 'En vigilancia'];
    }
    return ['estado' => 'rojo', 'label' => 'Fuera de meta'];
  }

  private function decisionToGoalState(string $decisionState): string
  {
    $normalized = strtolower(trim($decisionState));
    if ($normalized === 'crea_valor') {
      return 'verde';
    }
    if ($normalized === 'apenas_cubre') {
      return 'amarillo';
    }
    if ($normalized === 'destruye_valor') {
      return 'rojo';
    }
    return 'sin_dato';
  }

  /**
   * @param array<int,string> $states
   */
  private function worstGoalSignal(array $states): string
  {
    $hasVerde = false;
    $hasAmarillo = false;
    $hasRojo = false;
    $hasSinDato = false;

    foreach ($states as $state) {
      $normalized = strtolower(trim((string)$state));
      if ($normalized === 'rojo') {
        $hasRojo = true;
      } elseif ($normalized === 'amarillo') {
        $hasAmarillo = true;
      } elseif ($normalized === 'verde') {
        $hasVerde = true;
      } else {
        $hasSinDato = true;
      }
    }

    if ($hasRojo) {
      return 'rojo';
    }
    if ($hasAmarillo) {
      return 'amarillo';
    }
    if ($hasSinDato && $hasVerde) {
      return 'amarillo';
    }
    if ($hasSinDato) {
      return 'sin_dato';
    }
    if ($hasVerde) {
      return 'verde';
    }
    return 'sin_dato';
  }

  private function goalSignalLabel(string $state): string
  {
    $normalized = strtolower(trim($state));
    if ($normalized === 'verde') {
      return 'En meta';
    }
    if ($normalized === 'amarillo') {
      return 'En vigilancia';
    }
    if ($normalized === 'rojo') {
      return 'Fuera de meta';
    }
    return 'Sin dato';
  }

  private function debtBandTarget(float $lowerPct, float $upperPct): string
  {
    $safeLower = max(0.0, min(100.0, $lowerPct));
    $safeUpper = max($safeLower, min(100.0, $upperPct));
    return number_format($safeLower, 1, ',', '.') . '% a ' . number_format($safeUpper, 1, ',', '.') . '%';
  }

  /**
   * @return array<string,mixed>
   */
  private function defaultBalanceData(): array
  {
    return [
      'disponible' => false,
      'source_year' => null,
      'compare_year' => null,
      'updated_at' => '',
      'activo_valor' => 0.0,
      'pasivo_valor' => 0.0,
      'patrimonio_valor' => 0.0,
      'activo_compare_valor' => null,
      'pasivo_compare_valor' => null,
      'patrimonio_compare_valor' => null,
      'activo_var_pct' => null,
      'pasivo_var_pct' => null,
      'patrimonio_var_pct' => null,
      'ratio_pasivo_activo_pct' => null,
      'ratio_pasivo_activo_compare_pct' => null,
      'ratio_pasivo_activo_delta_pp' => null,
      'tendencia_estado' => 'sin_dato',
      'tendencia_detalle' => 'No hay dos cortes de balance para medir mejora/desmejora.',
    ];
  }

  /**
   * @param array<int,int> $balanceYears
   * @return array<string,mixed>
   */
  private function resolveBalanceDataForTargetYear(
    BalanceIndicadoresRepository $balanceRepository,
    array $balanceYears,
    int $areaId,
    int $targetYear,
    int $targetMonth
  ): array {
    if (!method_exists($balanceRepository, 'comparativeByYear')) {
      return $this->defaultBalanceData();
    }

    $normalizedYears = [];
    foreach ($balanceYears as $balanceYear) {
      $yearInt = (int)$balanceYear;
      if ($yearInt > 0) {
        $normalizedYears[$yearInt] = true;
      }
    }
    $years = array_keys($normalizedYears);
    rsort($years, SORT_NUMERIC);

    $balanceSourceYear = null;
    $balanceSourceKind = 'annual';
    $balanceSourceMonth = 0;
    $normalizedTargetMonth = max(1, min(12, $targetMonth));
    if (
      $areaId > 0
      && method_exists($balanceRepository, 'monthlySnapshotValues')
    ) {
      $monthlyValues = $balanceRepository->monthlySnapshotValues($areaId, $targetYear, $normalizedTargetMonth);
      $hasMonthlyValues = false;
      foreach ($monthlyValues as $value) {
        if (abs((float)$value) > 0.000001) {
          $hasMonthlyValues = true;
          break;
        }
      }
      if ($hasMonthlyValues) {
        $balanceSourceYear = $targetYear;
        $balanceSourceKind = 'monthly';
        $balanceSourceMonth = $normalizedTargetMonth;
      }
    }
    if ($balanceSourceYear === null) {
      foreach ($years as $yearInt) {
        if ($yearInt <= $targetYear) {
          $balanceSourceYear = $yearInt;
          break;
        }
      }
      if ($balanceSourceYear === null && $years !== []) {
        $balanceSourceYear = $years[0];
      }
    }

    $balanceCompareYear = null;
    if ($balanceSourceYear !== null) {
      foreach ($years as $yearInt) {
        if ($yearInt < $balanceSourceYear) {
          $balanceCompareYear = $yearInt;
          break;
        }
      }
    }

    $balanceData = $this->defaultBalanceData();
    $balanceData['source_year'] = $balanceSourceYear;
    $balanceData['compare_year'] = $balanceCompareYear;
    $balanceData['source_kind'] = $balanceSourceKind;
    $balanceData['source_month'] = $balanceSourceMonth;
    $balanceData['source_cut_label'] = $balanceSourceKind === 'monthly'
      ? $this->formatMonthYearLabel($balanceSourceMonth, $balanceSourceYear ?? $targetYear)
      : (string)($balanceSourceYear ?? '');
    $balanceData['source_label'] = $balanceSourceKind === 'monthly'
      ? 'cuentas_proyeccion_mensual (corte ' . $balanceData['source_cut_label'] . ')'
      : 'finanzas_balance_detalle (anio ' . (int)($balanceSourceYear ?? 0) . ')';
    if ($balanceSourceYear === null) {
      return $balanceData;
    }

    $compareYearForBalance = $balanceCompareYear ?? $balanceSourceYear;
    $balanceFilters = [];
    if ($balanceSourceKind === 'monthly' && $balanceSourceMonth >= 1 && $balanceSourceMonth <= 12) {
      $balanceFilters['source_month_override_year'] = $balanceSourceMonth;
    }
    $balanceComparative = $balanceRepository->comparativeByYear($balanceSourceYear, $compareYearForBalance, 500, $areaId, $balanceFilters);
    $structuredRows = isset($balanceComparative['structured_rows']) && is_array($balanceComparative['structured_rows'])
      ? (array)$balanceComparative['structured_rows']
      : [];
    $rootRows = [];
    foreach ($structuredRows as $row) {
      if (!is_array($row) || (int)($row['nivel'] ?? 0) !== 1) {
        continue;
      }
      $rootCode = trim((string)($row['codigo'] ?? ''));
      if ($rootCode !== '') {
        $rootRows[$rootCode] = $row;
      }
    }

    $hasCompare = $balanceCompareYear !== null;
    $activoValor = (float)(is_array($rootRows['1'] ?? null) ? ($rootRows['1']['total_year'] ?? 0.0) : 0.0);
    $pasivoValor = (float)(is_array($rootRows['2'] ?? null) ? ($rootRows['2']['total_year'] ?? 0.0) : 0.0);
    $patrimonioValorBalance = (float)(is_array($rootRows['3'] ?? null) ? ($rootRows['3']['total_year'] ?? 0.0) : 0.0);
    $activoCompareValor = $hasCompare ? (float)(is_array($rootRows['1'] ?? null) ? ($rootRows['1']['total_compare_year'] ?? 0.0) : 0.0) : null;
    $pasivoCompareValor = $hasCompare ? (float)(is_array($rootRows['2'] ?? null) ? ($rootRows['2']['total_compare_year'] ?? 0.0) : 0.0) : null;
    $patrimonioCompareValor = $hasCompare ? (float)(is_array($rootRows['3'] ?? null) ? ($rootRows['3']['total_compare_year'] ?? 0.0) : 0.0) : null;

    $activoVarPct = null;
    $pasivoVarPct = null;
    $patrimonioVarPct = null;
    if ($hasCompare && $activoCompareValor !== null && abs($activoCompareValor) > 0.000001) {
      $activoVarPct = (($activoValor - $activoCompareValor) / $activoCompareValor) * 100.0;
    }
    if ($hasCompare && $pasivoCompareValor !== null && abs($pasivoCompareValor) > 0.000001) {
      $pasivoVarPct = (($pasivoValor - $pasivoCompareValor) / $pasivoCompareValor) * 100.0;
    }
    if ($hasCompare && $patrimonioCompareValor !== null && abs($patrimonioCompareValor) > 0.000001) {
      $patrimonioVarPct = (($patrimonioValorBalance - $patrimonioCompareValor) / $patrimonioCompareValor) * 100.0;
    }

    $ratioPasivoActivoPct = abs($activoValor) > 0.000001 ? (($pasivoValor / $activoValor) * 100.0) : null;
    $ratioPasivoActivoComparePct = ($hasCompare && $activoCompareValor !== null && abs($activoCompareValor) > 0.000001 && $pasivoCompareValor !== null)
      ? (($pasivoCompareValor / $activoCompareValor) * 100.0)
      : null;
    $ratioPasivoActivoDeltaPp = ($ratioPasivoActivoPct !== null && $ratioPasivoActivoComparePct !== null)
      ? ($ratioPasivoActivoPct - $ratioPasivoActivoComparePct)
      : null;

    $tendenciaEstado = 'sin_dato';
    $tendenciaDetalle = 'No hay dos cortes de balance para medir mejora/desmejora.';
    if ($ratioPasivoActivoDeltaPp !== null) {
      if ($ratioPasivoActivoDeltaPp <= -1.0) {
        $tendenciaEstado = 'mejoro';
      } elseif ($ratioPasivoActivoDeltaPp >= 1.0) {
        $tendenciaEstado = 'desmejoro';
      } else {
        $tendenciaEstado = 'estable';
      }
      $ratioWord = $ratioPasivoActivoDeltaPp >= 0 ? 'subio' : 'bajo';
      $tendenciaDetalle = 'Pasivo/Activo ' . $ratioWord . ' '
        . number_format(abs($ratioPasivoActivoDeltaPp), 2, ',', '.')
        . ' pp frente a ' . $compareYearForBalance . '.';
      if ($patrimonioVarPct !== null) {
        $patrimonioWord = $patrimonioVarPct >= 0 ? 'crecio' : 'cayo';
        $tendenciaDetalle .= ' Patrimonio ' . $patrimonioWord . ' '
          . number_format(abs($patrimonioVarPct), 2, ',', '.')
          . '%.';
      }
    }

    $updatedAt = '';
    if (method_exists($balanceRepository, 'lastUpdateByYear')) {
      try {
        $updatedAtRaw = $balanceRepository->lastUpdateByYear($balanceSourceYear);
        $updatedAt = is_string($updatedAtRaw) ? trim($updatedAtRaw) : '';
      } catch (Throwable $e) {
        $updatedAt = '';
      }
    }

    return [
      'disponible' => isset($rootRows['2'], $rootRows['3']),
      'source_kind' => $balanceSourceKind,
      'source_year' => $balanceSourceYear,
      'source_month' => $balanceSourceMonth,
      'source_label' => (string)($balanceData['source_label'] ?? ''),
      'source_cut_label' => (string)($balanceData['source_cut_label'] ?? ''),
      'compare_year' => $balanceCompareYear,
      'updated_at' => $updatedAt,
      'activo_valor' => $activoValor,
      'pasivo_valor' => $pasivoValor,
      'patrimonio_valor' => $patrimonioValorBalance,
      'activo_compare_valor' => $activoCompareValor,
      'pasivo_compare_valor' => $pasivoCompareValor,
      'patrimonio_compare_valor' => $patrimonioCompareValor,
      'activo_var_pct' => $activoVarPct,
      'pasivo_var_pct' => $pasivoVarPct,
      'patrimonio_var_pct' => $patrimonioVarPct,
      'ratio_pasivo_activo_pct' => $ratioPasivoActivoPct,
      'ratio_pasivo_activo_compare_pct' => $ratioPasivoActivoComparePct,
      'ratio_pasivo_activo_delta_pp' => $ratioPasivoActivoDeltaPp,
      'tendencia_estado' => $tendenciaEstado,
      'tendencia_detalle' => $tendenciaDetalle,
    ];
  }

  private function formatMonthYearLabel(int $month, int $year): string
  {
    $map = [
      1 => 'Ene', 2 => 'Feb', 3 => 'Mar', 4 => 'Abr', 5 => 'May', 6 => 'Jun',
      7 => 'Jul', 8 => 'Ago', 9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Dic',
    ];
    return ($map[$month] ?? ('Mes ' . $month)) . ' ' . $year;
  }

  /**
   * @return array<string,mixed>|null
   */
  private function buildWaccSnapshotForYear(
    WaccCapmRepository $repository,
    int $areaId,
    int $year
  ): ?array {
    $supuestos = $repository->getSupuestos($areaId, $year);
    if (!is_array($supuestos)) {
      return null;
    }

    $creditRows = $repository->listCreditos($areaId, $year);
    $saldoCreditos = 0.0;
    $weightedDebtCost = 0.0;
    foreach ($creditRows as $row) {
      $saldo = max(0.0, (float)($row['saldo_actual'] ?? 0.0));
      $tasaEaPct = max(0.0, (float)($row['tasa_efectiva_anual_pct'] ?? 0.0));
      if ($saldo > 0.000001) {
        $saldoCreditos += $saldo;
        $weightedDebtCost += ($saldo * ($tasaEaPct / 100.0));
      }
    }
    $kdCreditosPct = $saldoCreditos > 0.000001 ? (($weightedDebtCost / $saldoCreditos) * 100.0) : null;

    $usarBalanceEstados = (int)($supuestos['usar_balance_estados'] ?? 1) === 1;
    $usarSaldoCreditos = (int)($supuestos['usar_saldo_creditos'] ?? 0) === 1;

    $deudaValorManual = (float)($supuestos['deuda_valor'] ?? 0.0);
    $patrimonioValorManual = (float)($supuestos['patrimonio_valor'] ?? 0.0);
    $deudaValorBase = $deudaValorManual;
    $patrimonioValor = $patrimonioValorManual;
    $deudaValor = $usarSaldoCreditos && $saldoCreditos > 0.000001 ? $saldoCreditos : $deudaValorBase;

    $deudaFuente = 'manual';
    if ($usarBalanceEstados) {
      $deudaFuente = 'config_balance';
    }
    if ($usarSaldoCreditos && $saldoCreditos > 0.000001) {
      $deudaFuente = 'creditos';
    }

    $totalCapital = $deudaValor + $patrimonioValor;
    $wd = $totalCapital > 0.000001 ? ($deudaValor / $totalCapital) : null;
    $we = $totalCapital > 0.000001 ? ($patrimonioValor / $totalCapital) : null;
    $deRatio = abs($patrimonioValor) > 0.000001 ? ($deudaValor / $patrimonioValor) : null;

    $rf = ((float)($supuestos['rf_pct'] ?? 0.0)) / 100.0;
    $rm = ((float)($supuestos['rm_pct'] ?? 0.0)) / 100.0;
    $betaU = (float)($supuestos['beta_u'] ?? 0.0);
    $impuesto = ((float)($supuestos['impuesto_pct'] ?? 0.0)) / 100.0;
    $marketPremium = $rm - $rf;
    $betaL = $deRatio !== null ? ($betaU * (1.0 + ((1.0 - $impuesto) * $deRatio))) : null;
    $betaAplicado = $this->resolveAppliedBeta(
      $betaL,
      (float)($supuestos['beta_tipo_negocio'] ?? 0.0),
      (float)($supuestos['beta_tipo_activo'] ?? 0.0)
    );
    $primaPais = ((float)($supuestos['prima_pais_pct'] ?? 0.0)) / 100.0;
    $primaTamano = ((float)($supuestos['prima_tamano_pct'] ?? 0.0)) / 100.0;
    $primaEspecifica = ((float)($supuestos['prima_especifica_pct'] ?? 0.0)) / 100.0;
    $keCapmBase = $betaAplicado !== null ? ($rf + ($betaAplicado * $marketPremium)) : null;
    $keCapm = $keCapmBase !== null ? ($keCapmBase + $primaPais + $primaTamano + $primaEspecifica) : null;
    $kdPreTaxPct = $kdCreditosPct ?? (float)($supuestos['kd_manual_pct'] ?? 0.0);
    $kdPreTax = $kdPreTaxPct / 100.0;
    $wacc = ($we !== null && $wd !== null && $keCapm !== null)
      ? (($we * $keCapm) + ($wd * $kdPreTax * (1.0 - $impuesto)))
      : null;

    return [
      'anio' => $year,
      'wacc_pct' => $wacc !== null ? ($wacc * 100.0) : null,
      'ke_pct' => $keCapm !== null ? ($keCapm * 100.0) : null,
      'kd_pct' => $kdPreTaxPct,
      'wd_pct' => $wd !== null ? ($wd * 100.0) : null,
      'we_pct' => $we !== null ? ($we * 100.0) : null,
      'rf_pct' => $rf * 100.0,
      'beta_u' => $betaU,
      'beta_aplicado' => $betaAplicado,
      'deuda_valor' => $deudaValor,
      'patrimonio_valor' => $patrimonioValor,
      'deuda_fuente' => $deudaFuente,
      'balance_source_year' => null,
      'usar_balance_estados' => $usarBalanceEstados,
      'usar_saldo_creditos' => $usarSaldoCreditos,
    ];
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
      if (preg_match('/^-?\d{1,3}(,\d{3}){2,}$/', $value) === 1) {
        $value = str_replace(',', '', $value);
      } else {
        $value = str_replace(',', '.', $value);
      }
    } elseif ($lastDot !== false) {
      if (preg_match('/^-?\d{1,3}(\.\d{3}){2,}$/', $value) === 1) {
        $value = str_replace('.', '', $value);
      }
    }
    if (!is_numeric($value)) {
      return 0.0;
    }
    $number = (float)$value;
    return $negativeByParens ? -abs($number) : $number;
  }

  /**
   * @return array{ok:bool,rate_pct?:float,date_label?:string,message?:string}
   */
  private function fetchBanrepIbrRate(): array
  {
    $url = 'https://totoro.banrep.gov.co/estadisticas-economicas/';
    $html = $this->httpGetText($url, 20);
    if ($html === null || trim($html) === '') {
      return [
        'ok' => false,
        'message' => 'No se pudo leer BanRep en este momento.',
      ];
    }

    $pattern = '/Indicador Bancario de Referencia \\(IBR\\) overnight, nominal.*?'
      . '<span class="valor-indicador-principal">\\s*([0-9\\.,]+)\\s*%\\s*<\\/span>.*?'
      . '<span class="fecha-indicador-principal">\\s*([^<]+)\\s*<\\/span>/si';
    if (!preg_match($pattern, $html, $m)) {
      return [
        'ok' => false,
        'message' => 'BanRep cambio el formato y no fue posible leer IBR automatico.',
      ];
    }

    $rateRaw = trim((string)($m[1] ?? ''));
    $dateLabel = trim((string)($m[2] ?? ''));
    $rate = $this->parseNumeric($rateRaw);
    if ($rate <= 0.000001) {
      return [
        'ok' => false,
        'message' => 'BanRep no devolvio un valor IBR valido.',
      ];
    }

    return [
      'ok' => true,
      'rate_pct' => $rate,
      'date_label' => $dateLabel,
    ];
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
      curl_setopt($ch, CURLOPT_USERAGENT, 'SKC-WACC/1.0 (+https://finanzas.skcinmobiliaria.com)');
      $body = curl_exec($ch);
      $statusCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
      curl_close($ch);
      if (!is_string($body) || $statusCode < 200 || $statusCode >= 400) {
        return null;
      }
      return $body;
    }

    $context = stream_context_create([
      'http' => [
        'method' => 'GET',
        'timeout' => max(3, min(60, $timeoutSeconds)),
        'header' => "User-Agent: SKC-WACC/1.0\r\n",
      ],
    ]);
    $body = @file_get_contents($url, false, $context);
    return is_string($body) ? $body : null;
  }
}
