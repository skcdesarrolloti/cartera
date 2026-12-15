<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Infrastructure\Database;
use App\Repositories\AreaRepository;
use App\Repositories\OtrosIndicadoresMensualesRepository;
use App\Services\RequestContextService;

final class ModuloPlaceholderController
{
  private const COBRANZA_CONFIG_TABLE = 'recaudos_cobranza_config';
  /**
   * @var array<string, array{title: string, summary: string, next_steps: array<int, string>}>
   */
  private const MODULES = [
    '/finanzas/analisis/control-deuda' => [
      'title' => 'Control de deuda financiera',
      'summary' => 'Modulo reservado para control de cupo de deuda, cobertura de servicio y alertas de riesgo financiero.',
      'next_steps' => [
        'Definir politicas de endeudamiento por tipo de credito.',
        'Incluir relacion deuda/EBITDA y cobertura de intereses.',
        'Conectar escenarios de pago y capacidad de endeudamiento.',
      ],
    ],
    '/finanzas/analisis/wacc-capm' => [
      'title' => 'Estructura de Capital',
      'summary' => 'Modulo reservado para decisiones de inversion, financiacion y operacion basadas en CAPM + WACC.',
      'next_steps' => [
        'Configurar tasa libre de riesgo, beta y prima de mercado.',
        'Calcular costo de deuda despues de impuestos.',
        'Publicar WACC por periodo con trazabilidad completa.',
      ],
    ],
    '/finanzas/analisis/capital-optimo' => [
      'title' => 'Capital Optimo',
      'summary' => 'Modulo reservado para evaluar la combinacion optima entre deuda y patrimonio segun escenarios financieros.',
      'next_steps' => [
        'Definir variables base y supuestos por escenario.',
        'Calcular sensibilidad del costo de capital y estructura objetivo.',
        'Publicar recomendaciones de mezcla deuda/patrimonio por periodo.',
      ],
    ],
    '/finanzas/recaudos/por-fecha' => [
      'title' => 'Recaudos por fecha',
      'summary' => 'Consulta de recaudos por primera, segunda, tercera y cuarta fecha del mes.',
      'next_steps' => [
        'Revisar variaciones fuertes entre meses.',
        'Validar cumplimiento frente al presupuesto anual.',
        'Comparar contra el anio anterior para detectar tendencia.',
      ],
    ],
    '/finanzas/recaudos/totales' => [
      'title' => 'Recaudos totales',
      'summary' => 'Consolidado mensual y anual de recaudos totales.',
      'next_steps' => [
        'Monitorear cumplimiento anual.',
        'Comparar tendencia de recaudo contra anio anterior.',
        'Revisar desviacion mensual para acciones de cobranza.',
      ],
    ],
    '/finanzas/recaudos/indicadores-cobranza' => [
      'title' => 'Indicadores de cobranza (MM)',
      'summary' => 'Panel de indicadores derivados de facturacion, recaudos y saldo de cartera para seguimiento mensual.',
      'next_steps' => [
        'Monitorear efectividad de recaudo mes a mes.',
        'Cruzar cobertura de recaudo contra saldo de cartera.',
        'Usar la serie para soporte del analisis de estructura de capital.',
      ],
    ],
    '/finanzas/recaudos/saldo-cartera' => [
      'title' => 'Saldo de cartera por mes',
      'summary' => 'Seguimiento mensual del saldo de cartera.',
      'next_steps' => [
        'Identificar meses con mayor incremento de cartera.',
        'Comparar contra anio anterior para medir deterioro o mejora.',
        'Cruzar con recaudos para priorizar acciones de gestion.',
      ],
    ],
    '/finanzas/recaudos/facturado-mes' => [
      'title' => 'Valor facturado en el mes',
      'summary' => 'Seguimiento mensual de facturacion (arrendatarios y nuevos negocios).',
      'next_steps' => [
        'Comparar facturacion contra presupuesto.',
        'Comparar resultado contra anio anterior.',
        'Detectar meses de baja facturacion para accion comercial.',
      ],
    ],
    '/finanzas/recaudos/incumplimiento-contrato' => [
      'title' => 'Incumplimiento de contrato',
      'summary' => 'Seguimiento mensual de ingresos por incumplimiento de contrato.',
      'next_steps' => [
        'Comparar resultado vs presupuesto.',
        'Comparar comportamiento anual entre periodos.',
        'Usar tendencia para gestionar riesgo contractual.',
      ],
    ],
    '/finanzas/recaudos/prestamos-propietarios' => [
      'title' => 'Prestamos a Propietarios',
      'summary' => 'Seguimiento mensual de desembolsos y cumplimiento presupuestal de prestamos a propietarios.',
      'next_steps' => [
        'Comparar resultado mensual frente al presupuesto del periodo.',
        'Validar crecimiento acumulado frente al anio anterior.',
        'Monitorear participacion del indicador dentro del total de recaudos/indicadores cargados.',
      ],
    ],
    '/finanzas/recaudos/recobros-afianzadoras' => [
      'title' => 'Valores recobrados a las afianzadoras',
      'summary' => 'Consulta de valores recobrados asociados a afianzadoras.',
      'next_steps' => [
        'Si no hay datos, cargar indicadores relacionados con recobros.',
        'Comparar cumplimiento frente al presupuesto del periodo.',
        'Monitorear variacion anual.',
      ],
    ],
  ];

  /**
   * @var array<string, array{
   *   indicator_tokens: array<int, string>,
   *   indicator_hint: string,
   *   show_collection_kpis?: bool,
   *   prefer_component_tokens?: bool,
   *   component_tokens?: array<int, string>,
   *   total_tokens?: array<int, string>
   * }>
   */
  private const RECAUDOS_CONFIG = [
    '/finanzas/recaudos/por-fecha' => [
      'indicator_tokens' => ['RECAUDOS PRIMERA FECHA', 'RECAUDOS SEGUNDA FECHA', 'RECAUDOS TERCERA FECHA', 'RECAUDOS CUARTA FECHA'],
      'indicator_hint' => 'Recaudos Primera/Segunda/Tercera/Cuarta Fecha',
    ],
    '/finanzas/recaudos/totales' => [
      'indicator_tokens' => ['RECAUDOS TOTALES'],
      'indicator_hint' => 'Recaudos Totales',
    ],
    '/finanzas/recaudos/indicadores-cobranza' => [
      'indicator_tokens' => [
        'RECAUDOS TOTALES',
        'FACTURACION ARRENDATARIOS',
        'FACTURACION NUEVOS NEGOCIOS',
        'FACTURADO',
        'SALDOS DE CARTERA',
        'SALDO CARTERA',
      ],
      'indicator_hint' => 'Recaudos Totales + Facturacion + Saldos de Cartera',
      'show_collection_kpis' => true,
    ],
    '/finanzas/recaudos/saldo-cartera' => [
      'indicator_tokens' => ['SALDOS DE CARTERA', 'SALDO CARTERA'],
      'indicator_hint' => 'Saldos de Cartera',
    ],
    '/finanzas/recaudos/facturado-mes' => [
      'indicator_tokens' => ['FACTURACION ARRENDATARIOS', 'FACTURACION NUEVOS NEGOCIOS', 'FACTURADO'],
      'indicator_hint' => 'Facturacion Arrendatarios / Facturacion Nuevos Negocios',
      'prefer_component_tokens' => true,
      'component_tokens' => ['FACTURACION ARRENDATARIOS', 'FACTURACION NUEVOS NEGOCIOS'],
      'total_tokens' => ['FACTURADO', 'FACTURACION TOTAL', 'VALOR FACTURADO EN EL MES'],
    ],
    '/finanzas/recaudos/incumplimiento-contrato' => [
      'indicator_tokens' => ['INCUMPLIMIENTO DE CONTRATO', 'INCUMPLIMIENTO CONTRATO'],
      'indicator_hint' => 'Ingresos por Incumplimiento de Contrato',
    ],
    '/finanzas/recaudos/prestamos-propietarios' => [
      'indicator_tokens' => [
        'PRESTAMOS A PROPIETARIOS',
        'PRESTAMO A PROPIETARIOS',
        'PRESTAMOS A PROPIETARIO',
        'PRESTAMOS PROPIETARIOS',
        'PRESTAMOS PROPIETARIO',
        'PRESTAMO PROPIETARIO',
        'PRESTAMO PROPIETARIOS',
        'CREDITOS A PROPIETARIOS',
        'CREDITO A PROPIETARIOS',
        'CREDITOS A PROPIETARIO',
        'CREDITO A PROPIETARIO',
        'CREDITOS PROPIETARIOS',
        'CREDITOS PROPIETARIO',
        'CREDITO PROPIETARIO',
        'CREDITO PROPIETARIOS',
      ],
      'indicator_hint' => 'Prestamos a Propietarios',
    ],
    '/finanzas/recaudos/recobros-afianzadoras' => [
      'indicator_tokens' => ['AFIANZADORA', 'AFIANZADORAS', 'RECOBRO', 'RECOBRADOS'],
      'indicator_hint' => 'Indicadores de recobros a afianzadoras',
    ],
  ];

  public function __construct(private Request $request) {}

  public function handle(): void
  {
    $path = $this->request->path();
    if ($path === '/finanzas/presupuestos/creditos-propietarios') {
      $this->redirectToOtrosIndicadoresMensual();
      return;
    }
    if (isset(self::RECAUDOS_CONFIG[$path])) {
      $this->handleRecaudosReport($path);
      return;
    }

    $module = self::MODULES[$path] ?? [
      'title' => 'Modulo en construccion',
      'summary' => 'Esta pantalla aun no tiene implementacion funcional.',
      'next_steps' => [
        'Definir requerimientos funcionales.',
        'Configurar estructura de datos.',
        'Publicar panel operativo.',
      ],
    ];

    $title = (string)$module['title'];
    $summary = (string)$module['summary'];
    $nextSteps = (array)$module['next_steps'];
    $areaId = max(1, (int)$this->request->query('area_id', 1));
    $anio = max(1900, (int)$this->request->query('anio', (int)date('Y')));

    $viewPath = dirname(__DIR__) . '/Views/finanzas/modulos/en_construccion.php';
    require $viewPath;
  }

  private function handleRecaudosReport(string $path): void
  {
    $db = Database::connection();
    $areas = (new AreaRepository($db))->all();
    if($path==='/finanzas/recaudos/facturado-mes'){$areas=\App\Services\FinancialAreaScopeService::onlyFinancialArea($areas);$selectedAreaId=\App\Services\FinancialAreaScopeService::forcedAreaId($areas);}else{$selectedAreaId = RequestContextService::resolveAreaId($this->request, $areas);}
    if($path==='/finanzas/recaudos/saldo-cartera'&&$this->request->query('area_id')===null)$selectedAreaId=\App\Services\FinancialAreaScopeService::forcedAreaId($areas);

    $repository = new OtrosIndicadoresMensualesRepository($db);
    $availableYears = $repository->availableYears($selectedAreaId);
    $selectedYear = RequestContextService::resolveYear($this->request, $availableYears);
    $selectedMonth = max(0, min(12, (int)$this->request->query('mes', 0)));
    $selectedIndicatorFocus = trim((string)$this->request->query('indicador_focus', ''));

    $module = self::MODULES[$path];
    $config = self::RECAUDOS_CONFIG[$path];
    $showCollectionKpis = (bool)($config['show_collection_kpis'] ?? false);
    $requestedCompareYear = (int)$this->request->query('anio_comparar', 0);
    $selectedCompareYear = $this->resolveCompareYear($requestedCompareYear, $selectedYear, $availableYears);
    $uiMessage = '';

    $cobranzaConfig = null;
    if ($path === '/finanzas/recaudos/indicadores-cobranza') {
      $this->ensureCobranzaConfigTable($db);
      $cobranzaConfig = $this->loadCobranzaConfig($db, $selectedAreaId, $selectedYear);
      if ((int)$this->request->query('save_config', 0) === 1) {
        $payload = $this->parseCobranzaConfigPayload($cobranzaConfig);
        $this->saveCobranzaConfig($db, $selectedAreaId, $selectedYear, $payload);
        $cobranzaConfig = $payload;
        $uiMessage = 'Configuracion guardada para area ' . $selectedAreaId . ' y anio ' . $selectedYear . '.';
      }
    }

    $allYearsRows = $repository->monthlyRowsByYears($selectedAreaId, $availableYears);
    $saldoSource=null;
    if($path==='/finanzas/recaudos/saldo-cartera'){
      $financialId=\App\Services\FinancialAreaScopeService::forcedAreaId($areas);
      $sourceRows=$selectedAreaId===$financialId?$allYearsRows:$repository->monthlyRowsByYears($financialId,$repository->availableYears($financialId));
      foreach($sourceRows as $sourceRow){
        if(!$this->indicatorMatches((string)$sourceRow['indicador'],['SALDOS DE CARTERA','SALDO CARTERA'])||abs((float)$sourceRow['resultado'])<.000001)continue;
        $period=(int)$sourceRow['anio']*100+(int)$sourceRow['mes'];
        if($saldoSource===null||$period>$saldoSource['period'])$saldoSource=['area_id'=>$financialId,'year'=>(int)$sourceRow['anio'],'month'=>(int)$sourceRow['mes'],'period'=>$period,'result'=>(float)$sourceRow['resultado']];
      }
    }
    $coverageTokens = (array)($config['indicator_tokens'] ?? []);
    if ($path === '/finanzas/recaudos/indicadores-cobranza') {
      $coverageTokens = array_values(array_unique(array_merge(
        $coverageTokens,
        [
          'INCUMPLIMIENTO DE CONTRATO',
          'INCUMPLIMIENTO CONTRATO',
          'AFIANZADORA',
          'AFIANZADORAS',
          'RECOBRO',
          'RECOBRADOS',
          'RECAUDOS PRIMERA FECHA',
          'RECAUDOS SEGUNDA FECHA',
          'RECAUDOS TERCERA FECHA',
          'RECAUDOS CUARTA FECHA',
        ]
      )));
    }
    $matchingStats = $this->findMatchingIndicatorStats(
      $allYearsRows,
      $coverageTokens,
      (bool)($config['prefer_component_tokens'] ?? false),
      (array)($config['component_tokens'] ?? []),
      (array)($config['total_tokens'] ?? [])
    );
    $matchingYears = array_values(array_map('intval', (array)($matchingStats['years'] ?? [])));
    $autoYearMessage = '';

    if ($matchingYears !== [] && !in_array($selectedYear, $matchingYears, true)) {
      $autoYearMessage = 'No se encontraron datos para el anio ' . $selectedYear
        . ' con los indicadores de ' . (string)($config['indicator_hint'] ?? 'esta vista')
        . '. Se mantiene el anio seleccionado para que puedas validar el faltante.';
    }

    $yearOptions = RequestContextService::buildYearOptions(
      array_merge($availableYears, $matchingYears, [$selectedCompareYear]),
      $selectedYear
    );

    $queryYears = $selectedYear === $selectedCompareYear
      ? [$selectedYear]
      : [$selectedYear, $selectedCompareYear];
    $rows = $repository->monthlyRowsByYears($selectedAreaId, $queryYears);
    if ($selectedIndicatorFocus !== '') {
      $focusNorm = $this->normalizeText($selectedIndicatorFocus);
      $rows = array_values(array_filter($rows, function (array $row) use ($focusNorm): bool {
        $raw = trim((string)($row['indicador'] ?? ''));
        if ($raw === '') {
          return false;
        }
        $canonical = $this->canonicalCobranzaIndicatorLabel($raw);
        return $this->normalizeText($canonical) === $focusNorm;
      }));
    }
    if ($selectedMonth > 0) {
      $rows = array_values(array_filter($rows, static fn(array $row): bool => (int)($row['mes'] ?? 0) === $selectedMonth));
    }
    $reportTokens = (array)$config['indicator_tokens'];
    if ($path === '/finanzas/recaudos/indicadores-cobranza') {
      $reportTokens = $coverageTokens;
    }
    $report = $this->buildRecaudosReport(
      $rows,
      $selectedYear,
      $selectedCompareYear,
      $reportTokens,
      $showCollectionKpis,
      $allYearsRows,
      (bool)($config['prefer_component_tokens'] ?? false),
      (array)($config['component_tokens'] ?? []),
      (array)($config['total_tokens'] ?? [])
    );
    if ($selectedMonth > 0) {
      $report['monthly_rows'] = array_values(array_filter(
        (array)($report['monthly_rows'] ?? []),
        static fn(array $row): bool => (int)($row['mes'] ?? 0) === $selectedMonth
      ));
      $monthRow = ((array)($report['monthly_rows'] ?? []) !== []) ? (array)$report['monthly_rows'][0] : [];
      if ($monthRow !== []) {
        $report['totals']['presupuesto_anio'] = (float)($monthRow['presupuesto_anio'] ?? 0.0);
        $report['totals']['resultado_anio'] = (float)($monthRow['resultado_anio'] ?? 0.0);
        $report['totals']['presupuesto_comparar'] = (float)($monthRow['presupuesto_comparar'] ?? 0.0);
        $report['totals']['resultado_comparar'] = (float)($monthRow['resultado_comparar'] ?? 0.0);
        $report['totals']['cumplimiento_anio_pct'] = $monthRow['cumplimiento_anio_pct'] ?? null;
        $report['totals']['cumplimiento_comparar_pct'] = $monthRow['cumplimiento_comparar_pct'] ?? null;
        $report['totals']['variacion_abs'] = (float)($monthRow['variacion_abs'] ?? 0.0);
        $report['totals']['variacion_pct'] = $monthRow['variacion_pct'] ?? null;
      }
    }
    $report['selected_month'] = $selectedMonth;
    $report['selected_indicator_focus'] = $selectedIndicatorFocus;
    $report['matching_years'] = $matchingYears;
    $report['matching_indicators_all_years'] = (array)($matchingStats['indicators'] ?? []);
    $report['auto_year_message'] = $autoYearMessage;
    if ($path === '/finanzas/recaudos/indicadores-cobranza') {
      $report['expected_indicators'] = [
        'Recaudos Totales',
        'Facturacion Arrendatarios',
        'Facturacion Nuevos Negocios',
        'Saldos de Cartera',
        'Ingresos por Incumplimiento de Contrato',
        'Recobros a la Aseguradora',
        'Recaudos Primera Fecha',
        'Recaudos Segunda Fecha',
        'Recaudos Tercera Fecha',
        'Recaudos Cuarta Fecha',
      ];
      $report['ui_defaults'] = $cobranzaConfig ?? [
        'w_cumpl' => 50.0,
        'w_crec' => 30.0,
        'w_cob' => 20.0,
        'meta_efectividad' => 95.0,
        'meta_cobertura' => 1.50,
        'meta_saldo_fact' => 50.0,
        'combo_series_a' => '',
        'combo_metric_a' => 'resultado_anio',
        'combo_series_b' => '',
        'combo_metric_b' => 'resultado_anio',
        'combo_series_c' => '',
        'combo_metric_c' => 'resultado_anio',
      ];
      $report['ui_message'] = $uiMessage;
    }

    $title = (string)$module['title'];
    $summary = (string)$module['summary'];
    $indicatorHint = (string)($config['indicator_hint'] ?? '');
    $nextSteps = (array)$module['next_steps'];

    $viewPath = dirname(__DIR__) . '/Views/finanzas/modulos/recaudos_reporte.php';
    require $viewPath;
  }

  private function ensureCobranzaConfigTable(\mysqli $db): void
  {
    $db->query("CREATE TABLE IF NOT EXISTS " . self::COBRANZA_CONFIG_TABLE . " (
      id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
      area_id INT UNSIGNED NOT NULL,
      anio SMALLINT NOT NULL,
      w_cumpl DECIMAL(8,2) NOT NULL DEFAULT 50.00,
      w_crec DECIMAL(8,2) NOT NULL DEFAULT 30.00,
      w_cob DECIMAL(8,2) NOT NULL DEFAULT 20.00,
      meta_efectividad DECIMAL(10,2) NOT NULL DEFAULT 95.00,
      meta_cobertura DECIMAL(10,2) NOT NULL DEFAULT 1.50,
      meta_saldo_fact DECIMAL(10,2) NOT NULL DEFAULT 50.00,
      combo_series_a VARCHAR(180) NOT NULL DEFAULT '',
      combo_metric_a VARCHAR(40) NOT NULL DEFAULT 'resultado_anio',
      combo_series_b VARCHAR(180) NOT NULL DEFAULT '',
      combo_metric_b VARCHAR(40) NOT NULL DEFAULT 'resultado_anio',
      combo_series_c VARCHAR(180) NOT NULL DEFAULT '',
      combo_metric_c VARCHAR(40) NOT NULL DEFAULT 'resultado_anio',
      updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      UNIQUE KEY uq_area_anio (area_id, anio)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
  }

  /**
   * @return array<string,mixed>|null
   */
  private function loadCobranzaConfig(\mysqli $db, int $areaId, int $anio): ?array
  {
    if ($areaId <= 0 || $anio <= 0) {
      return null;
    }
    $sql = "SELECT w_cumpl,w_crec,w_cob,meta_efectividad,meta_cobertura,meta_saldo_fact,
                   combo_series_a,combo_metric_a,combo_series_b,combo_metric_b,combo_series_c,combo_metric_c
            FROM " . self::COBRANZA_CONFIG_TABLE . "
            WHERE area_id = ? AND anio = ?
            LIMIT 1";
    $stmt = $db->prepare($sql);
    $stmt->bind_param('ii', $areaId, $anio);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!is_array($row)) {
      return null;
    }
    return [
      'w_cumpl' => (float)($row['w_cumpl'] ?? 50.0),
      'w_crec' => (float)($row['w_crec'] ?? 30.0),
      'w_cob' => (float)($row['w_cob'] ?? 20.0),
      'meta_efectividad' => (float)($row['meta_efectividad'] ?? 95.0),
      'meta_cobertura' => (float)($row['meta_cobertura'] ?? 1.5),
      'meta_saldo_fact' => (float)($row['meta_saldo_fact'] ?? 50.0),
      'combo_series_a' => (string)($row['combo_series_a'] ?? ''),
      'combo_metric_a' => (string)($row['combo_metric_a'] ?? 'resultado_anio'),
      'combo_series_b' => (string)($row['combo_series_b'] ?? ''),
      'combo_metric_b' => (string)($row['combo_metric_b'] ?? 'resultado_anio'),
      'combo_series_c' => (string)($row['combo_series_c'] ?? ''),
      'combo_metric_c' => (string)($row['combo_metric_c'] ?? 'resultado_anio'),
    ];
  }

  /**
   * @param array<string,mixed>|null $base
   * @return array<string,mixed>
   */
  private function parseCobranzaConfigPayload(?array $base): array
  {
    $fromBase = static fn(string $k, $d) => is_array($base) && array_key_exists($k, $base) ? $base[$k] : $d;
    return [
      'w_cumpl' => max(0.0, min(100.0, (float)$this->request->query('w_cumpl', (float)$fromBase('w_cumpl', 50.0)))),
      'w_crec' => max(0.0, min(100.0, (float)$this->request->query('w_crec', (float)$fromBase('w_crec', 30.0)))),
      'w_cob' => max(0.0, min(100.0, (float)$this->request->query('w_cob', (float)$fromBase('w_cob', 20.0)))),
      'meta_efectividad' => max(0.0, min(999.0, (float)$this->request->query('meta_efectividad', (float)$fromBase('meta_efectividad', 95.0)))),
      'meta_cobertura' => max(0.0, min(999.0, (float)$this->request->query('meta_cobertura', (float)$fromBase('meta_cobertura', 1.5)))),
      'meta_saldo_fact' => max(0.0, min(999.0, (float)$this->request->query('meta_saldo_fact', (float)$fromBase('meta_saldo_fact', 50.0)))),
      'combo_series_a' => substr(trim((string)$this->request->query('combo_series_a', (string)$fromBase('combo_series_a', ''))), 0, 180),
      'combo_metric_a' => substr(trim((string)$this->request->query('combo_metric_a', (string)$fromBase('combo_metric_a', 'resultado_anio'))), 0, 40),
      'combo_series_b' => substr(trim((string)$this->request->query('combo_series_b', (string)$fromBase('combo_series_b', ''))), 0, 180),
      'combo_metric_b' => substr(trim((string)$this->request->query('combo_metric_b', (string)$fromBase('combo_metric_b', 'resultado_anio'))), 0, 40),
      'combo_series_c' => substr(trim((string)$this->request->query('combo_series_c', (string)$fromBase('combo_series_c', ''))), 0, 180),
      'combo_metric_c' => substr(trim((string)$this->request->query('combo_metric_c', (string)$fromBase('combo_metric_c', 'resultado_anio'))), 0, 40),
    ];
  }

  /**
   * @param array<string,mixed> $payload
   */
  private function saveCobranzaConfig(\mysqli $db, int $areaId, int $anio, array $payload): void
  {
    $sql = "INSERT INTO " . self::COBRANZA_CONFIG_TABLE . "
      (area_id, anio, w_cumpl, w_crec, w_cob, meta_efectividad, meta_cobertura, meta_saldo_fact,
       combo_series_a, combo_metric_a, combo_series_b, combo_metric_b, combo_series_c, combo_metric_c)
      VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
      ON DUPLICATE KEY UPDATE
        w_cumpl = VALUES(w_cumpl),
        w_crec = VALUES(w_crec),
        w_cob = VALUES(w_cob),
        meta_efectividad = VALUES(meta_efectividad),
        meta_cobertura = VALUES(meta_cobertura),
        meta_saldo_fact = VALUES(meta_saldo_fact),
        combo_series_a = VALUES(combo_series_a),
        combo_metric_a = VALUES(combo_metric_a),
        combo_series_b = VALUES(combo_series_b),
        combo_metric_b = VALUES(combo_metric_b),
        combo_series_c = VALUES(combo_series_c),
        combo_metric_c = VALUES(combo_metric_c)";
    $stmt = $db->prepare($sql);
    $wCumpl = (float)$payload['w_cumpl'];
    $wCrec = (float)$payload['w_crec'];
    $wCob = (float)$payload['w_cob'];
    $metaEf = (float)$payload['meta_efectividad'];
    $metaCob = (float)$payload['meta_cobertura'];
    $metaSaldo = (float)$payload['meta_saldo_fact'];
    $sA = (string)$payload['combo_series_a'];
    $mA = (string)$payload['combo_metric_a'];
    $sB = (string)$payload['combo_series_b'];
    $mB = (string)$payload['combo_metric_b'];
    $sC = (string)$payload['combo_series_c'];
    $mC = (string)$payload['combo_metric_c'];
    $stmt->bind_param(
      'iiddddddssssss',
      $areaId,
      $anio,
      $wCumpl,
      $wCrec,
      $wCob,
      $metaEf,
      $metaCob,
      $metaSaldo,
      $sA,
      $mA,
      $sB,
      $mB,
      $sC,
      $mC
    );
    $stmt->execute();
    $stmt->close();
  }

  private function redirectToOtrosIndicadoresMensual(): void
  {
    $areaId = max(1, (int)$this->request->input('area_id', 1));
    $anio = max(1900, (int)$this->request->input('anio', (int)date('Y')));

    $basePath = rtrim(str_replace('\\', '/', dirname((string)$this->request->server('SCRIPT_NAME', '/index.php'))), '/');
    $basePath = $basePath === '.' ? '' : $basePath;
    $location = ($basePath !== '' ? $basePath : '') . '/finanzas/subidas/otros-indicadores-mensual'
      . '?area_id=' . urlencode((string)$areaId)
      . '&anio=' . urlencode((string)$anio);

    header('Location: ' . $location, true, 302);
  }

  /**
   * @param array<int,array{indicador:string,anio:int,mes:int,presupuesto:float,resultado:float}> $rows
   * @param array<int,string> $indicatorTokens
   * @param array<int,string> $componentTokens
   * @param array<int,string> $totalTokens
   * @return array{
   *   years: array<int,int>,
   *   indicators: array<int,string>
   * }
   */
  private function findMatchingIndicatorStats(
    array $rows,
    array $indicatorTokens,
    bool $preferComponentTokens = false,
    array $componentTokens = [],
    array $totalTokens = []
  ): array {
    $tokens = array_values(array_filter(array_map(
      fn(string $token): string => $this->normalizeText($token),
      $indicatorTokens
    )));
    if ($tokens === []) {
      return ['years' => [], 'indicators' => []];
    }

    $componentNormalizedTokens = array_values(array_filter(array_map(
      fn(string $token): string => $this->normalizeText($token),
      $componentTokens
    )));
    $totalNormalizedTokens = array_values(array_filter(array_map(
      fn(string $token): string => $this->normalizeText($token),
      $totalTokens
    )));

    $hasComponentRows = false;
    if ($preferComponentTokens && $componentNormalizedTokens !== []) {
      foreach ($rows as $row) {
        $indicator = trim((string)($row['indicador'] ?? ''));
        if ($indicator !== '' && $this->indicatorMatches($indicator, $componentNormalizedTokens)) {
          $hasComponentRows = true;
          break;
        }
      }
    }

    $yearsMap = [];
    $indicatorsMap = [];
    foreach ($rows as $row) {
      $indicator = trim((string)($row['indicador'] ?? ''));
      if ($indicator === '' || !$this->indicatorMatches($indicator, $tokens)) {
        continue;
      }
      if ($preferComponentTokens && $hasComponentRows && $this->indicatorMatches($indicator, $totalNormalizedTokens)) {
        continue;
      }
      $year = (int)($row['anio'] ?? 0);
      if ($year > 0) {
        $yearsMap[$year] = true;
      }
      $indicatorsMap[$indicator] = true;
    }

    $years = array_values(array_map('intval', array_keys($yearsMap)));
    sort($years, SORT_NUMERIC);

    $indicators = array_values(array_map('strval', array_keys($indicatorsMap)));
    usort($indicators, fn(string $left, string $right): int => $this->compareIndicatorsForDisplay($left, $right));

    return [
      'years' => $years,
      'indicators' => $indicators,
    ];
  }

  /**
   * @param array<int,array{indicador:string,anio:int,mes:int,presupuesto:float,resultado:float}> $rows
   * @param array<int,string> $indicatorTokens
   * @param array<int,array{indicador:string,anio:int,mes:int,presupuesto:float,resultado:float}> $allYearsRows
   * @return array<string,mixed>
   */
  private function buildRecaudosReport(
    array $rows,
    int $selectedYear,
    int $selectedCompareYear,
    array $indicatorTokens,
    bool $showCollectionKpis = false,
    array $allYearsRows = [],
    bool $preferComponentTokens = false,
    array $componentTokens = [],
    array $totalTokens = []
  ): array
  {
    $tokens = array_values(array_filter(array_map(
      fn(string $token): string => $this->normalizeText($token),
      $indicatorTokens
    )));
    $componentNormalizedTokens = array_values(array_filter(array_map(
      fn(string $token): string => $this->normalizeText($token),
      $componentTokens
    )));
    $totalNormalizedTokens = array_values(array_filter(array_map(
      fn(string $token): string => $this->normalizeText($token),
      $totalTokens
    )));
    $facturacionArrendatariosTokens = array_values(array_filter(array_map(
      fn(string $token): string => $this->normalizeText($token),
      ['FACTURACION ARRENDATARIOS']
    )));
    $facturacionNuevosTokens = array_values(array_filter(array_map(
      fn(string $token): string => $this->normalizeText($token),
      ['FACTURACION NUEVOS NEGOCIOS']
    )));
    $facturacionTotalDefaultTokens = array_values(array_filter(array_map(
      fn(string $token): string => $this->normalizeText($token),
      ['FACTURADO', 'FACTURACION TOTAL', 'VALOR FACTURADO EN EL MES', 'FACTURADO EN EL MES']
    )));
    $facturacionTotalDetectionTokens = array_values(array_unique(array_merge(
      $facturacionTotalDefaultTokens,
      $totalNormalizedTokens
    )));
    $facturacionComponentDetectionTokens = array_values(array_unique(array_merge(
      $componentNormalizedTokens,
      $facturacionArrendatariosTokens,
      $facturacionNuevosTokens
    )));
    $rowsForYearly = $allYearsRows !== [] ? $allYearsRows : $rows;
    $hasComponentRows = false;
    if ($preferComponentTokens && $componentNormalizedTokens !== []) {
      foreach ($rows as $row) {
        $indicator = trim((string)($row['indicador'] ?? ''));
        if ($indicator !== '' && $this->indicatorMatches($indicator, $componentNormalizedTokens)) {
          $hasComponentRows = true;
          break;
        }
      }
    }
    $hasComponentRowsYearly = false;
    if ($preferComponentTokens && $componentNormalizedTokens !== []) {
      foreach ($rowsForYearly as $row) {
        $indicator = trim((string)($row['indicador'] ?? ''));
        if ($indicator !== '' && $this->indicatorMatches($indicator, $componentNormalizedTokens)) {
          $hasComponentRowsYearly = true;
          break;
        }
      }
    }
    $yearByMonth = [];
    $compareByMonth = [];
    $indicatorTotals = [];
    $matchedIndicators = [];

    for ($month = 1; $month <= 12; $month++) {
      $yearByMonth[$month] = ['presupuesto' => 0.0, 'resultado' => 0.0];
      $compareByMonth[$month] = ['presupuesto' => 0.0, 'resultado' => 0.0];
    }
    $factMonthlyAggregation = [
      'anio' => [],
      'comparar' => [],
    ];
    for ($month = 1; $month <= 12; $month++) {
      $factMonthlyAggregation['anio'][$month] = [
        'total_presupuesto' => 0.0,
        'total_resultado' => 0.0,
        'total_found' => false,
        'arr_presupuesto' => 0.0,
        'arr_resultado' => 0.0,
        'arr_found' => false,
        'new_presupuesto' => 0.0,
        'new_resultado' => 0.0,
        'new_found' => false,
        'components_presupuesto' => 0.0,
        'components_resultado' => 0.0,
      ];
      $factMonthlyAggregation['comparar'][$month] = [
        'total_presupuesto' => 0.0,
        'total_resultado' => 0.0,
        'total_found' => false,
        'arr_presupuesto' => 0.0,
        'arr_resultado' => 0.0,
        'arr_found' => false,
        'new_presupuesto' => 0.0,
        'new_resultado' => 0.0,
        'new_found' => false,
        'components_presupuesto' => 0.0,
        'components_resultado' => 0.0,
      ];
    }

    foreach ($rows as $row) {
      $indicatorRaw = trim((string)($row['indicador'] ?? ''));
      if ($indicatorRaw === '' || !$this->indicatorMatches($indicatorRaw, $tokens)) {
        continue;
      }
      if ($preferComponentTokens && $hasComponentRows && $this->indicatorMatches($indicatorRaw, $totalNormalizedTokens)) {
        continue;
      }
      $indicator = $this->canonicalCobranzaIndicatorLabel($indicatorRaw);

      $matchedIndicators[$indicator] = true;
      $year = (int)($row['anio'] ?? 0);
      $month = (int)($row['mes'] ?? 0);
      $presupuesto = (float)($row['presupuesto'] ?? 0.0);
      $resultado = (float)($row['resultado'] ?? 0.0);
      $isFactTotal = $this->indicatorMatches($indicatorRaw, $facturacionTotalDetectionTokens);
      $isFactArr = $this->indicatorMatches($indicatorRaw, $facturacionArrendatariosTokens);
      $isFactNuevos = $this->indicatorMatches($indicatorRaw, $facturacionNuevosTokens);
      $isFactComponent = $this->indicatorMatches($indicatorRaw, $facturacionComponentDetectionTokens);
      $isFacturacionCandidate = $isFactTotal || $isFactComponent;

      if (!isset($indicatorTotals[$indicator])) {
        $indicatorTotals[$indicator] = [
          'indicador' => $indicator,
          'presupuesto_anio' => 0.0,
          'resultado_anio' => 0.0,
          'presupuesto_comparar' => 0.0,
          'resultado_comparar' => 0.0,
        ];
      }

      if ($year === $selectedYear) {
        if (isset($yearByMonth[$month])) {
          if ($isFacturacionCandidate) {
            if ($isFactTotal) {
              $factMonthlyAggregation['anio'][$month]['total_presupuesto'] += $presupuesto;
              $factMonthlyAggregation['anio'][$month]['total_resultado'] += $resultado;
              $factMonthlyAggregation['anio'][$month]['total_found'] = true;
            } elseif ($isFactArr) {
              $factMonthlyAggregation['anio'][$month]['arr_presupuesto'] += $presupuesto;
              $factMonthlyAggregation['anio'][$month]['arr_resultado'] += $resultado;
              $factMonthlyAggregation['anio'][$month]['arr_found'] = true;
              $factMonthlyAggregation['anio'][$month]['components_presupuesto'] += $presupuesto;
              $factMonthlyAggregation['anio'][$month]['components_resultado'] += $resultado;
            } elseif ($isFactNuevos) {
              $factMonthlyAggregation['anio'][$month]['new_presupuesto'] += $presupuesto;
              $factMonthlyAggregation['anio'][$month]['new_resultado'] += $resultado;
              $factMonthlyAggregation['anio'][$month]['new_found'] = true;
              $factMonthlyAggregation['anio'][$month]['components_presupuesto'] += $presupuesto;
              $factMonthlyAggregation['anio'][$month]['components_resultado'] += $resultado;
            } else {
              $factMonthlyAggregation['anio'][$month]['components_presupuesto'] += $presupuesto;
              $factMonthlyAggregation['anio'][$month]['components_resultado'] += $resultado;
            }
          } else {
            $yearByMonth[$month]['presupuesto'] += $presupuesto;
            $yearByMonth[$month]['resultado'] += $resultado;
          }
        }
        $indicatorTotals[$indicator]['presupuesto_anio'] += $presupuesto;
        $indicatorTotals[$indicator]['resultado_anio'] += $resultado;
      } elseif ($year === $selectedCompareYear) {
        if (isset($compareByMonth[$month])) {
          if ($isFacturacionCandidate) {
            if ($isFactTotal) {
              $factMonthlyAggregation['comparar'][$month]['total_presupuesto'] += $presupuesto;
              $factMonthlyAggregation['comparar'][$month]['total_resultado'] += $resultado;
              $factMonthlyAggregation['comparar'][$month]['total_found'] = true;
            } elseif ($isFactArr) {
              $factMonthlyAggregation['comparar'][$month]['arr_presupuesto'] += $presupuesto;
              $factMonthlyAggregation['comparar'][$month]['arr_resultado'] += $resultado;
              $factMonthlyAggregation['comparar'][$month]['arr_found'] = true;
              $factMonthlyAggregation['comparar'][$month]['components_presupuesto'] += $presupuesto;
              $factMonthlyAggregation['comparar'][$month]['components_resultado'] += $resultado;
            } elseif ($isFactNuevos) {
              $factMonthlyAggregation['comparar'][$month]['new_presupuesto'] += $presupuesto;
              $factMonthlyAggregation['comparar'][$month]['new_resultado'] += $resultado;
              $factMonthlyAggregation['comparar'][$month]['new_found'] = true;
              $factMonthlyAggregation['comparar'][$month]['components_presupuesto'] += $presupuesto;
              $factMonthlyAggregation['comparar'][$month]['components_resultado'] += $resultado;
            } else {
              $factMonthlyAggregation['comparar'][$month]['components_presupuesto'] += $presupuesto;
              $factMonthlyAggregation['comparar'][$month]['components_resultado'] += $resultado;
            }
          } else {
            $compareByMonth[$month]['presupuesto'] += $presupuesto;
            $compareByMonth[$month]['resultado'] += $resultado;
          }
        }
        $indicatorTotals[$indicator]['presupuesto_comparar'] += $presupuesto;
        $indicatorTotals[$indicator]['resultado_comparar'] += $resultado;
      }
    }

    for ($month = 1; $month <= 12; $month++) {
      foreach (['anio', 'comparar'] as $scope) {
        $bucket = (array)($factMonthlyAggregation[$scope][$month] ?? []);
        if ((bool)($bucket['total_found'] ?? false)) {
          $factPresupuesto = (float)($bucket['total_presupuesto'] ?? 0.0);
          $factResultado = (float)($bucket['total_resultado'] ?? 0.0);
        } elseif ((bool)($bucket['arr_found'] ?? false)) {
          // Regla de negocio: arrendatarios ya incluye nuevos negocios.
          $factPresupuesto = (float)($bucket['arr_presupuesto'] ?? 0.0);
          $factResultado = (float)($bucket['arr_resultado'] ?? 0.0);
        } elseif ((bool)($bucket['new_found'] ?? false)) {
          $factPresupuesto = (float)($bucket['new_presupuesto'] ?? 0.0);
          $factResultado = (float)($bucket['new_resultado'] ?? 0.0);
        } else {
          $factPresupuesto = (float)($bucket['components_presupuesto'] ?? 0.0);
          $factResultado = (float)($bucket['components_resultado'] ?? 0.0);
        }

        if ($scope === 'anio') {
          $yearByMonth[$month]['presupuesto'] += $factPresupuesto;
          $yearByMonth[$month]['resultado'] += $factResultado;
          continue;
        }
        $compareByMonth[$month]['presupuesto'] += $factPresupuesto;
        $compareByMonth[$month]['resultado'] += $factResultado;
      }
    }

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

    $monthlyRows = [];
    $monthlyTotalsLabels = [];
    $monthlyTotalsResultadoAnio = [];
    $monthlyTotalsPresupuestoAnio = [];
    $monthlyTotalsResultadoComparar = [];
    $monthlyTotalsPresupuestoComparar = [];
    $totals = [
      'presupuesto_anio' => 0.0,
      'resultado_anio' => 0.0,
      'presupuesto_comparar' => 0.0,
      'resultado_comparar' => 0.0,
    ];
    for ($month = 1; $month <= 12; $month++) {
      $presupuestoAnio = (float)$yearByMonth[$month]['presupuesto'];
      $resultadoAnio = (float)$yearByMonth[$month]['resultado'];
      $presupuestoComparar = (float)$compareByMonth[$month]['presupuesto'];
      $resultadoComparar = (float)$compareByMonth[$month]['resultado'];
      $variacionAbs = $resultadoAnio - $resultadoComparar;
      $variacionPct = abs($resultadoComparar) > 0.000001
        ? ($variacionAbs / abs($resultadoComparar)) * 100.0
        : null;
      $cumplimientoAnio = abs($presupuestoAnio) > 0.000001
        ? ($resultadoAnio / $presupuestoAnio) * 100.0
        : null;
      $cumplimientoComparar = abs($presupuestoComparar) > 0.000001
        ? ($resultadoComparar / $presupuestoComparar) * 100.0
        : null;

      $monthlyRows[] = [
        'mes' => $month,
        'label' => $monthLabels[$month],
        'presupuesto_anio' => $presupuestoAnio,
        'resultado_anio' => $resultadoAnio,
        'presupuesto_comparar' => $presupuestoComparar,
        'resultado_comparar' => $resultadoComparar,
        'variacion_abs' => $variacionAbs,
        'variacion_pct' => $variacionPct,
        'cumplimiento_anio_pct' => $cumplimientoAnio,
        'cumplimiento_comparar_pct' => $cumplimientoComparar,
      ];
      $monthlyTotalsLabels[] = $monthLabels[$month];
      $monthlyTotalsResultadoAnio[] = $resultadoAnio;
      $monthlyTotalsPresupuestoAnio[] = $presupuestoAnio;
      $monthlyTotalsResultadoComparar[] = $resultadoComparar;
      $monthlyTotalsPresupuestoComparar[] = $presupuestoComparar;

      $totals['presupuesto_anio'] += $presupuestoAnio;
      $totals['resultado_anio'] += $resultadoAnio;
      $totals['presupuesto_comparar'] += $presupuestoComparar;
      $totals['resultado_comparar'] += $resultadoComparar;
    }

    $totalVariacionAbs = (float)$totals['resultado_anio'] - (float)$totals['resultado_comparar'];
    $totalVariacionPct = abs((float)$totals['resultado_comparar']) > 0.000001
      ? ($totalVariacionAbs / abs((float)$totals['resultado_comparar'])) * 100.0
      : null;
    $totalCumplimiento = abs((float)$totals['presupuesto_anio']) > 0.000001
      ? (((float)$totals['resultado_anio'] / (float)$totals['presupuesto_anio']) * 100.0)
      : null;
    $totalCumplimientoComparar = abs((float)$totals['presupuesto_comparar']) > 0.000001
      ? (((float)$totals['resultado_comparar'] / (float)$totals['presupuesto_comparar']) * 100.0)
      : null;
    $totals['variacion_abs'] = $totalVariacionAbs;
    $totals['variacion_pct'] = $totalVariacionPct;
    $totals['cumplimiento_anio_pct'] = $totalCumplimiento;
    $totals['cumplimiento_comparar_pct'] = $totalCumplimientoComparar;
    $selectedYearHasData = abs((float)$totals['resultado_anio']) > 0.000001 || abs((float)$totals['presupuesto_anio']) > 0.000001;
    $compareYearHasData = abs((float)$totals['resultado_comparar']) > 0.000001 || abs((float)$totals['presupuesto_comparar']) > 0.000001;

    $indicatorRows = array_values($indicatorTotals);
    usort(
      $indicatorRows,
      fn(array $a, array $b): int => $this->compareIndicatorsForDisplay(
        (string)($a['indicador'] ?? ''),
        (string)($b['indicador'] ?? '')
      )
    );
    foreach ($indicatorRows as &$row) {
      $row['variacion_abs'] = (float)$row['resultado_anio'] - (float)$row['resultado_comparar'];
      $row['variacion_pct'] = abs((float)$row['resultado_comparar']) > 0.000001
        ? (((float)$row['variacion_abs'] / abs((float)$row['resultado_comparar'])) * 100.0)
        : null;
      $row['cumplimiento_anio_pct'] = abs((float)$row['presupuesto_anio']) > 0.000001
        ? (((float)$row['resultado_anio'] / (float)$row['presupuesto_anio']) * 100.0)
        : null;
      $row['cumplimiento_comparar_pct'] = abs((float)$row['presupuesto_comparar']) > 0.000001
        ? (((float)$row['resultado_comparar'] / (float)$row['presupuesto_comparar']) * 100.0)
        : null;
      $row['mes_corte'] = 0;
      $row['mes_corte_label'] = 'N/A';
      $row['cumplimiento_mes_pct'] = null;
      $row['crecimiento_mes_pct'] = null;
      $row['cumplimiento_acum_pct'] = null;
      $row['crecimiento_acum_pct'] = null;
    }
    unset($row);

    $indicatorMonthly = [];
    foreach ($rows as $row) {
      $indicatorRaw = trim((string)($row['indicador'] ?? ''));
      if ($indicatorRaw === '' || !$this->indicatorMatches($indicatorRaw, $tokens)) {
        continue;
      }
      if ($preferComponentTokens && $hasComponentRows && $this->indicatorMatches($indicatorRaw, $totalNormalizedTokens)) {
        continue;
      }
      $indicator = $this->canonicalCobranzaIndicatorLabel($indicatorRaw);
      $year = (int)($row['anio'] ?? 0);
      $month = (int)($row['mes'] ?? 0);
      if ($month < 1 || $month > 12 || ($year !== $selectedYear && $year !== $selectedCompareYear)) {
        continue;
      }
      if (!isset($indicatorMonthly[$indicator])) {
        $indicatorMonthly[$indicator] = [
          'presupuesto_anio' => array_fill(1, 12, 0.0),
          'resultado_anio' => array_fill(1, 12, 0.0),
          'presupuesto_comparar' => array_fill(1, 12, 0.0),
          'resultado_comparar' => array_fill(1, 12, 0.0),
        ];
      }
      $presupuesto = (float)($row['presupuesto'] ?? 0.0);
      $resultado = (float)($row['resultado'] ?? 0.0);
      if ($year === $selectedYear) {
        $indicatorMonthly[$indicator]['presupuesto_anio'][$month] += $presupuesto;
        $indicatorMonthly[$indicator]['resultado_anio'][$month] += $resultado;
      } else {
        $indicatorMonthly[$indicator]['presupuesto_comparar'][$month] += $presupuesto;
        $indicatorMonthly[$indicator]['resultado_comparar'][$month] += $resultado;
      }
    }

    $indicatorMonthlyCharts = [];
    $seenMonthlyChartSignatures = [];
    foreach ($indicatorMonthly as $indicator => $series) {
      $labels = [];
      $presupuestoAnioSeries = [];
      $resultadoAnioSeries = [];
      $presupuestoCompararSeries = [];
      $resultadoCompararSeries = [];
      $hasSelectedValues = false;
      for ($month = 1; $month <= 12; $month++) {
        $labels[] = $monthLabels[$month];
        $pa = (float)($series['presupuesto_anio'][$month] ?? 0.0);
        $ra = (float)($series['resultado_anio'][$month] ?? 0.0);
        $pc = (float)($series['presupuesto_comparar'][$month] ?? 0.0);
        $rc = (float)($series['resultado_comparar'][$month] ?? 0.0);
        $presupuestoAnioSeries[] = $pa;
        $resultadoAnioSeries[] = $ra;
        $presupuestoCompararSeries[] = $pc;
        $resultadoCompararSeries[] = $rc;
        if (abs($pa) > 0.000001 || abs($ra) > 0.000001) {
          $hasSelectedValues = true;
        }
      }
      if (!$hasSelectedValues) {
        continue;
      }
      $resultadoAnioTotal = array_sum($resultadoAnioSeries);
      $presupuestoAnioTotal = array_sum($presupuestoAnioSeries);
      $participacionResultado = abs((float)$totals['resultado_anio']) > 0.000001
        ? (($resultadoAnioTotal / (float)$totals['resultado_anio']) * 100.0)
        : null;
      $participacionPresupuesto = abs((float)$totals['presupuesto_anio']) > 0.000001
        ? (($presupuestoAnioTotal / (float)$totals['presupuesto_anio']) * 100.0)
        : null;
      $signaturePayload = [
        $labels,
        $presupuestoAnioSeries,
        $resultadoAnioSeries,
        $presupuestoCompararSeries,
        $resultadoCompararSeries,
      ];
      $signatureJson = json_encode($signaturePayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
      $seriesSignature = md5(is_string($signatureJson) ? $signatureJson : '');
      $normalizedIndicatorKey = $this->normalizeText($indicator);
      $dedupKey = ($normalizedIndicatorKey !== '' ? $normalizedIndicatorKey : $indicator) . '|' . $seriesSignature;
      if (isset($seenMonthlyChartSignatures[$dedupKey])) {
        continue;
      }
      $seenMonthlyChartSignatures[$dedupKey] = true;
      $keyBase = strtolower((string)(preg_replace('/[^a-z0-9_-]+/i', '-', $indicator) ?? 'indicador'));
      $keyBase = trim($keyBase, '-');
      $indicatorMonthlyCharts[] = [
        'key' => ($keyBase !== '' ? $keyBase : 'indicador') . '-monthly',
        'indicador' => $indicator,
        'labels' => $labels,
        'presupuesto_anio' => $presupuestoAnioSeries,
        'resultado_anio' => $resultadoAnioSeries,
        'presupuesto_comparar' => $presupuestoCompararSeries,
        'resultado_comparar' => $resultadoCompararSeries,
        'resultado_anio_total' => $resultadoAnioTotal,
        'presupuesto_anio_total' => $presupuestoAnioTotal,
        'participacion_resultado_pct' => $participacionResultado,
        'participacion_presupuesto_pct' => $participacionPresupuesto,
      ];
    }
    usort(
      $indicatorMonthlyCharts,
      fn(array $a, array $b): int => $this->compareIndicatorsForDisplay(
        (string)($a['indicador'] ?? ''),
        (string)($b['indicador'] ?? '')
      )
    );

    // Calcular mes/acumulado por indicador para lectura ejecutiva uniforme.
    $monthValueAt = static function (array $series, int $month): float {
      if ($month < 1 || $month > 12) {
        return 0.0;
      }
      return (float)($series[$month] ?? 0.0);
    };
    $sumUntil = static function (array $series, int $month): float {
      if ($month < 1) {
        return 0.0;
      }
      $sum = 0.0;
      for ($m = 1; $m <= $month; $m++) {
        $sum += (float)($series[$m] ?? 0.0);
      }
      return $sum;
    };
    $growthPct = static function (float $current, float $base): ?float {
      if (abs($base) <= 0.000001) {
        return null;
      }
      return (($current - $base) / abs($base)) * 100.0;
    };
    $cumplPct = static function (float $actual, float $budget): ?float {
      if (abs($budget) <= 0.000001) {
        return null;
      }
      return ($actual / $budget) * 100.0;
    };

    $indicatorRowIndex = [];
    foreach ($indicatorRows as $idx => $row) {
      $name = trim((string)($row['indicador'] ?? ''));
      if ($name !== '') {
        $indicatorRowIndex[$name] = $idx;
      }
    }
    foreach ($indicatorMonthly as $indicator => $series) {
      if (!array_key_exists($indicator, $indicatorRowIndex)) {
        continue;
      }
      $latestMonthByResult = 0;
      $latestMonthByBudget = 0;
      for ($m = 1; $m <= 12; $m++) {
        $res = (float)($series['resultado_anio'][$m] ?? 0.0);
        $pres = (float)($series['presupuesto_anio'][$m] ?? 0.0);
        if (abs($res) > 0.000001) {
          $latestMonthByResult = $m;
        }
        if (abs($pres) > 0.000001) {
          $latestMonthByBudget = $m;
        }
      }
      $latestMonth = $latestMonthByResult > 0 ? $latestMonthByResult : $latestMonthByBudget;
      if ($latestMonth <= 0) {
        continue;
      }

      $mesActual = $monthValueAt((array)$series['resultado_anio'], $latestMonth);
      $mesPres = $monthValueAt((array)$series['presupuesto_anio'], $latestMonth);
      $mesComp = $monthValueAt((array)$series['resultado_comparar'], $latestMonth);
      $acumActual = $sumUntil((array)$series['resultado_anio'], $latestMonth);
      $acumPres = $sumUntil((array)$series['presupuesto_anio'], $latestMonth);
      $acumComp = $sumUntil((array)$series['resultado_comparar'], $latestMonth);

      $rowIdx = (int)$indicatorRowIndex[$indicator];
      $indicatorRows[$rowIdx]['mes_corte'] = $latestMonth;
      $indicatorRows[$rowIdx]['mes_corte_label'] = (string)($monthLabels[$latestMonth] ?? ('M' . $latestMonth));
      $indicatorRows[$rowIdx]['cumplimiento_mes_pct'] = $cumplPct($mesActual, $mesPres);
      $indicatorRows[$rowIdx]['crecimiento_mes_pct'] = $growthPct($mesActual, $mesComp);
      $indicatorRows[$rowIdx]['cumplimiento_acum_pct'] = $cumplPct($acumActual, $acumPres);
      $indicatorRows[$rowIdx]['crecimiento_acum_pct'] = $growthPct($acumActual, $acumComp);
    }

    $indicatorYearly = [];
    foreach ($rowsForYearly as $row) {
      $indicatorRaw = trim((string)($row['indicador'] ?? ''));
      if ($indicatorRaw === '' || !$this->indicatorMatches($indicatorRaw, $tokens)) {
        continue;
      }
      if ($preferComponentTokens && $hasComponentRowsYearly && $this->indicatorMatches($indicatorRaw, $totalNormalizedTokens)) {
        continue;
      }
      $indicator = $this->canonicalCobranzaIndicatorLabel($indicatorRaw);
      $year = (int)($row['anio'] ?? 0);
      if ($year <= 0) {
        continue;
      }
      if (!isset($indicatorYearly[$indicator])) {
        $indicatorYearly[$indicator] = [];
      }
      if (!isset($indicatorYearly[$indicator][$year])) {
        $indicatorYearly[$indicator][$year] = [
          'presupuesto' => 0.0,
          'resultado' => 0.0,
        ];
      }
      $yearPresupuesto = (float)($row['presupuesto'] ?? 0.0);
      $yearResultado = (float)($row['resultado'] ?? 0.0);
      $indicatorYearly[$indicator][$year]['presupuesto'] += $yearPresupuesto;
      $indicatorYearly[$indicator][$year]['resultado'] += $yearResultado;
    }

    $yearSet = [];
    foreach ($rowsForYearly as $row) {
      $yearValue = (int)($row['anio'] ?? 0);
      if ($yearValue > 0) {
        $yearSet[$yearValue] = true;
      }
    }
    $windowYears = array_values(array_map('intval', array_keys($yearSet)));
    sort($windowYears, SORT_NUMERIC);
    if ($windowYears === []) {
      $windowYears = [$selectedYear];
    }
    $indicatorYearlyCharts = [];
    $seenYearlyChartSignatures = [];
    foreach ($indicatorYearly as $indicator => $yearlyTotals) {
      $labels = [];
      $presupuestoSeries = [];
      $resultadoSeries = [];
      $hasValues = false;
      foreach ($windowYears as $year) {
        $labels[] = (string)$year;
        $yearPresupuesto = (float)($yearlyTotals[$year]['presupuesto'] ?? 0.0);
        $yearResultado = (float)($yearlyTotals[$year]['resultado'] ?? 0.0);
        $presupuestoSeries[] = $yearPresupuesto;
        $resultadoSeries[] = $yearResultado;
        if (abs($yearPresupuesto) > 0.000001 || abs($yearResultado) > 0.000001) {
          $hasValues = true;
        }
      }
      if (!$hasValues) {
        continue;
      }
      $selectedYearResultado = (float)($yearlyTotals[$selectedYear]['resultado'] ?? 0.0);
      $selectedYearPresupuesto = (float)($yearlyTotals[$selectedYear]['presupuesto'] ?? 0.0);
      $participacionResultado = abs((float)$totals['resultado_anio']) > 0.000001
        ? (($selectedYearResultado / (float)$totals['resultado_anio']) * 100.0)
        : null;
      $participacionPresupuesto = abs((float)$totals['presupuesto_anio']) > 0.000001
        ? (($selectedYearPresupuesto / (float)$totals['presupuesto_anio']) * 100.0)
        : null;
      $signaturePayload = [
        $labels,
        $presupuestoSeries,
        $resultadoSeries,
      ];
      $signatureJson = json_encode($signaturePayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
      $seriesSignature = md5(is_string($signatureJson) ? $signatureJson : '');
      $normalizedIndicatorKey = $this->normalizeText($indicator);
      $dedupKey = ($normalizedIndicatorKey !== '' ? $normalizedIndicatorKey : $indicator) . '|' . $seriesSignature;
      if (isset($seenYearlyChartSignatures[$dedupKey])) {
        continue;
      }
      $seenYearlyChartSignatures[$dedupKey] = true;
      $keyBase = strtolower((string)(preg_replace('/[^a-z0-9_-]+/i', '-', $indicator) ?? 'indicador'));
      $keyBase = trim($keyBase, '-');
      $indicatorYearlyCharts[] = [
        'key' => ($keyBase !== '' ? $keyBase : 'indicador') . '-yearly',
        'indicador' => $indicator,
        'labels' => $labels,
        'presupuesto' => $presupuestoSeries,
        'resultado' => $resultadoSeries,
        'resultado_anio_total' => $selectedYearResultado,
        'presupuesto_anio_total' => $selectedYearPresupuesto,
        'participacion_resultado_pct' => $participacionResultado,
        'participacion_presupuesto_pct' => $participacionPresupuesto,
      ];
    }
    usort(
      $indicatorYearlyCharts,
      fn(array $a, array $b): int => $this->compareIndicatorsForDisplay(
        (string)($a['indicador'] ?? ''),
        (string)($b['indicador'] ?? '')
      )
    );

    $collectionKpis = $this->buildCollectionKpisReport(
      $allYearsRows !== [] ? $allYearsRows : $rows,
      $selectedYear,
      $selectedCompareYear
    );

    return [
      'matched_indicators' => array_values(array_keys($matchedIndicators)),
      'indicator_rows' => $indicatorRows,
      'monthly_rows' => $monthlyRows,
      'indicator_monthly_charts' => $indicatorMonthlyCharts,
      'indicator_yearly_charts' => $indicatorYearlyCharts,
      'monthly_totals_chart' => [
        'key' => 'totales-vista-mensual',
        'title' => 'Total mensual consolidado',
        'labels' => $monthlyTotalsLabels,
        'resultado_anio' => $monthlyTotalsResultadoAnio,
        'presupuesto_anio' => $monthlyTotalsPresupuestoAnio,
        'resultado_comparar' => $monthlyTotalsResultadoComparar,
        'presupuesto_comparar' => $monthlyTotalsPresupuestoComparar,
      ],
      'totals' => $totals,
      'selected_year_has_data' => $selectedYearHasData,
      'compare_year_has_data' => $compareYearHasData,
      'collection_kpi_rows' => $showCollectionKpis ? (array)($collectionKpis['kpi_rows'] ?? []) : [],
      'collection_summary_rows' => $showCollectionKpis ? (array)($collectionKpis['summary_rows'] ?? []) : [],
      'collection_monthly_rows' => $showCollectionKpis ? (array)($collectionKpis['monthly_rows'] ?? []) : [],
      'collection_yearly_charts' => $showCollectionKpis ? (array)($collectionKpis['yearly_charts'] ?? []) : [],
      'collection_monthly_charts' => $showCollectionKpis ? (array)($collectionKpis['monthly_charts'] ?? []) : [],
      'collection_has_data' => $showCollectionKpis ? (bool)($collectionKpis['has_data'] ?? false) : false,
      'has_data' => (
        $indicatorRows !== []
        || $indicatorYearlyCharts !== []
        || abs((float)$totals['resultado_anio']) > 0.000001
        || abs((float)$totals['resultado_comparar']) > 0.000001
      ),
    ];
  }

  /**
   * @param array<int,array{indicador:string,anio:int,mes:int,presupuesto:float,resultado:float}> $rows
   * @return array{
   *   kpi_rows: array<int, array<string, mixed>>,
   *   summary_rows: array<int, array<string, mixed>>,
   *   monthly_rows: array<int, array<string, mixed>>,
   *   yearly_charts: array<int, array<string, mixed>>,
   *   monthly_charts: array<int, array<string, mixed>>,
   *   has_data: bool
   * }
   */
  private function buildCollectionKpisReport(array $rows, int $selectedYear, int $selectedCompareYear): array
  {
    $facturacionArrendatariosTokens = array_values(array_filter(array_map(
      fn(string $token): string => $this->normalizeText($token),
      ['FACTURACION ARRENDATARIOS']
    )));
    $facturacionNuevosTokens = array_values(array_filter(array_map(
      fn(string $token): string => $this->normalizeText($token),
      ['FACTURACION NUEVOS NEGOCIOS']
    )));
    $facturacionTokens = array_values(array_filter(array_map(
      fn(string $token): string => $this->normalizeText($token),
      ['FACTURACION ARRENDATARIOS', 'FACTURACION NUEVOS NEGOCIOS', 'FACTURADO']
    )));
    $recaudosTokens = array_values(array_filter(array_map(
      fn(string $token): string => $this->normalizeText($token),
      ['RECAUDOS TOTALES']
    )));
    $saldoTokens = array_values(array_filter(array_map(
      fn(string $token): string => $this->normalizeText($token),
      ['SALDOS DE CARTERA', 'SALDO CARTERA']
    )));

    $facturacionTotalTokens = array_values(array_filter(array_map(
      fn(string $token): string => $this->normalizeText($token),
      ['FACTURADO', 'FACTURACION TOTAL', 'VALOR FACTURADO EN EL MES']
    )));
    $facturacionComponentTokens = array_values(array_filter(array_map(
      fn(string $token): string => $this->normalizeText($token),
      ['FACTURACION ARRENDATARIOS', 'FACTURACION NUEVOS NEGOCIOS']
    )));
    $saldoPrimaryTokens = array_values(array_filter(array_map(
      fn(string $token): string => $this->normalizeText($token),
      ['SALDOS DE CARTERA', 'SALDO DE CARTERA', 'SALDO DE CARTERA POR MES']
    )));
    $saldoAliasTokens = array_values(array_filter(array_map(
      fn(string $token): string => $this->normalizeText($token),
      ['SALDO CARTERA']
    )));

    $base = [];
    for ($month = 1; $month <= 12; $month++) {
      $base[$month] = [
        'facturacion_anio_resultado' => 0.0,
        'facturacion_anio_presupuesto' => 0.0,
        'recaudos_anio_resultado' => 0.0,
        'recaudos_anio_presupuesto' => 0.0,
        'saldo_anio_resultado' => 0.0,
        'saldo_anio_presupuesto' => 0.0,
        'facturacion_comparar_resultado' => 0.0,
        'facturacion_comparar_presupuesto' => 0.0,
        'recaudos_comparar_resultado' => 0.0,
        'recaudos_comparar_presupuesto' => 0.0,
        'saldo_comparar_resultado' => 0.0,
        'saldo_comparar_presupuesto' => 0.0,
      ];
    }
    $annualSeries = [];
    $monthlyAggregation = [];

    foreach ($rows as $row) {
      $indicator = trim((string)($row['indicador'] ?? ''));
      $year = (int)($row['anio'] ?? 0);
      $month = (int)($row['mes'] ?? 0);
      $presupuesto = (float)($row['presupuesto'] ?? 0.0);
      $resultado = (float)($row['resultado'] ?? 0.0);
      if ($indicator === '' || $year <= 0 || $month < 1 || $month > 12) {
        continue;
      }

      $isFacturacion = $this->indicatorMatches($indicator, $facturacionTokens);
      $isRecaudo = $this->indicatorMatches($indicator, $recaudosTokens);
      $isSaldo = $this->indicatorMatches($indicator, $saldoTokens);
      if (!$isFacturacion && !$isRecaudo && !$isSaldo) {
        continue;
      }

      if (!isset($monthlyAggregation[$year])) {
        $monthlyAggregation[$year] = [];
      }
      if (!isset($monthlyAggregation[$year][$month])) {
        $monthlyAggregation[$year][$month] = [
          'fact_total_resultado' => 0.0,
          'fact_total_presupuesto' => 0.0,
          'fact_total_found' => false,
          'fact_arrendatarios_resultado' => 0.0,
          'fact_arrendatarios_presupuesto' => 0.0,
          'fact_arrendatarios_found' => false,
          'fact_nuevos_resultado' => 0.0,
          'fact_nuevos_presupuesto' => 0.0,
          'fact_nuevos_found' => false,
          'fact_components_resultado' => 0.0,
          'fact_components_presupuesto' => 0.0,
          'recaudos_resultado' => 0.0,
          'recaudos_presupuesto' => 0.0,
          'saldo_primary_resultado' => 0.0,
          'saldo_primary_presupuesto' => 0.0,
          'saldo_primary_found' => false,
          'saldo_alias_resultado' => 0.0,
          'saldo_alias_presupuesto' => 0.0,
          'saldo_alias_found' => false,
        ];
      }

      if ($isFacturacion) {
        if ($this->indicatorMatches($indicator, $facturacionTotalTokens)) {
          $monthlyAggregation[$year][$month]['fact_total_resultado'] += $resultado;
          $monthlyAggregation[$year][$month]['fact_total_presupuesto'] += $presupuesto;
          $monthlyAggregation[$year][$month]['fact_total_found'] = true;
        } elseif ($this->indicatorMatches($indicator, $facturacionArrendatariosTokens)) {
          $monthlyAggregation[$year][$month]['fact_arrendatarios_resultado'] += $resultado;
          $monthlyAggregation[$year][$month]['fact_arrendatarios_presupuesto'] += $presupuesto;
          $monthlyAggregation[$year][$month]['fact_arrendatarios_found'] = true;
          $monthlyAggregation[$year][$month]['fact_components_resultado'] += $resultado;
          $monthlyAggregation[$year][$month]['fact_components_presupuesto'] += $presupuesto;
        } elseif ($this->indicatorMatches($indicator, $facturacionNuevosTokens)) {
          $monthlyAggregation[$year][$month]['fact_nuevos_resultado'] += $resultado;
          $monthlyAggregation[$year][$month]['fact_nuevos_presupuesto'] += $presupuesto;
          $monthlyAggregation[$year][$month]['fact_nuevos_found'] = true;
          $monthlyAggregation[$year][$month]['fact_components_resultado'] += $resultado;
          $monthlyAggregation[$year][$month]['fact_components_presupuesto'] += $presupuesto;
        } elseif ($this->indicatorMatches($indicator, $facturacionComponentTokens)) {
          $monthlyAggregation[$year][$month]['fact_components_resultado'] += $resultado;
          $monthlyAggregation[$year][$month]['fact_components_presupuesto'] += $presupuesto;
        }
      }
      if ($isRecaudo) {
        $monthlyAggregation[$year][$month]['recaudos_resultado'] += $resultado;
        $monthlyAggregation[$year][$month]['recaudos_presupuesto'] += $presupuesto;
      }
      if ($isSaldo) {
        if ($this->indicatorMatches($indicator, $saldoPrimaryTokens)) {
          $monthlyAggregation[$year][$month]['saldo_primary_resultado'] += $resultado;
          $monthlyAggregation[$year][$month]['saldo_primary_presupuesto'] += $presupuesto;
          $monthlyAggregation[$year][$month]['saldo_primary_found'] = true;
        } elseif ($this->indicatorMatches($indicator, $saldoAliasTokens)) {
          $monthlyAggregation[$year][$month]['saldo_alias_resultado'] += $resultado;
          $monthlyAggregation[$year][$month]['saldo_alias_presupuesto'] += $presupuesto;
          $monthlyAggregation[$year][$month]['saldo_alias_found'] = true;
        }
      }
    }

    foreach ($monthlyAggregation as $year => $months) {
      if (!isset($annualSeries[$year])) {
        $annualSeries[$year] = [
          'facturacion_resultado' => 0.0,
          'facturacion_presupuesto' => 0.0,
          'recaudos_resultado' => 0.0,
          'recaudos_presupuesto' => 0.0,
          'saldo_cierre_resultado' => 0.0,
          'saldo_cierre_presupuesto' => 0.0,
          'saldo_cierre_resultado_mes' => 0,
          'saldo_cierre_presupuesto_mes' => 0,
        ];
      }
      for ($month = 1; $month <= 12; $month++) {
        if (!isset($months[$month])) {
          continue;
        }
        $monthData = $months[$month];
        $factResult = (bool)$monthData['fact_total_found']
          ? (float)$monthData['fact_total_resultado']
          : ((bool)$monthData['fact_arrendatarios_found']
            ? (float)$monthData['fact_arrendatarios_resultado']
            : ((bool)$monthData['fact_nuevos_found']
              ? (float)$monthData['fact_nuevos_resultado']
              : (float)$monthData['fact_components_resultado']));
        $factBudget = (bool)$monthData['fact_total_found']
          ? (float)$monthData['fact_total_presupuesto']
          : ((bool)$monthData['fact_arrendatarios_found']
            ? (float)$monthData['fact_arrendatarios_presupuesto']
            : ((bool)$monthData['fact_nuevos_found']
              ? (float)$monthData['fact_nuevos_presupuesto']
              : (float)$monthData['fact_components_presupuesto']));
        $saldoResult = (bool)$monthData['saldo_primary_found']
          ? (float)$monthData['saldo_primary_resultado']
          : ((bool)$monthData['saldo_alias_found'] ? (float)$monthData['saldo_alias_resultado'] : 0.0);
        $saldoBudget = (bool)$monthData['saldo_primary_found']
          ? (float)$monthData['saldo_primary_presupuesto']
          : ((bool)$monthData['saldo_alias_found'] ? (float)$monthData['saldo_alias_presupuesto'] : 0.0);
        $recaResult = (float)$monthData['recaudos_resultado'];
        $recaBudget = (float)$monthData['recaudos_presupuesto'];

        $annualSeries[$year]['facturacion_resultado'] += $factResult;
        $annualSeries[$year]['facturacion_presupuesto'] += $factBudget;
        $annualSeries[$year]['recaudos_resultado'] += $recaResult;
        $annualSeries[$year]['recaudos_presupuesto'] += $recaBudget;
        if ($month >= (int)$annualSeries[$year]['saldo_cierre_resultado_mes']) {
          $annualSeries[$year]['saldo_cierre_resultado_mes'] = $month;
          $annualSeries[$year]['saldo_cierre_resultado'] = $saldoResult;
        }
        if ($month >= (int)$annualSeries[$year]['saldo_cierre_presupuesto_mes']) {
          $annualSeries[$year]['saldo_cierre_presupuesto_mes'] = $month;
          $annualSeries[$year]['saldo_cierre_presupuesto'] = $saldoBudget;
        }

        if (($year === $selectedYear || $year === $selectedCompareYear) && isset($base[$month])) {
          $suffix = $year === $selectedYear ? 'anio' : 'comparar';
          $base[$month]['facturacion_' . $suffix . '_resultado'] += $factResult;
          $base[$month]['facturacion_' . $suffix . '_presupuesto'] += $factBudget;
          $base[$month]['recaudos_' . $suffix . '_resultado'] += $recaResult;
          $base[$month]['recaudos_' . $suffix . '_presupuesto'] += $recaBudget;
          $base[$month]['saldo_' . $suffix . '_resultado'] += $saldoResult;
          $base[$month]['saldo_' . $suffix . '_presupuesto'] += $saldoBudget;
        }
      }
    }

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
    $ratioPct = static function (float $num, float $den): ?float {
      return abs($den) > 0.000001 ? (($num / $den) * 100.0) : null;
    };
    $ratioRaw = static function (float $num, float $den): ?float {
      return abs($den) > 0.000001 ? ($num / $den) : null;
    };
    $avg = static function (array $values): ?float {
      $clean = array_values(array_filter($values, static fn($item): bool => $item !== null && is_numeric($item)));
      if ($clean === []) {
        return null;
      }
      return array_sum(array_map('floatval', $clean)) / count($clean);
    };

    $monthlyRows = [];
    $totals = [
      'facturacion_anio' => 0.0,
      'recaudos_anio' => 0.0,
      'facturacion_comparar' => 0.0,
      'recaudos_comparar' => 0.0,
    ];
    $monthlyLabels = [];
    $facturacionMesResultadoAnio = [];
    $facturacionMesPresupuestoAnio = [];
    $facturacionMesResultadoComparar = [];
    $recaudosMesResultadoAnio = [];
    $recaudosMesPresupuestoAnio = [];
    $recaudosMesResultadoComparar = [];
    $saldoMesResultadoAnio = [];
    $saldoMesPresupuestoAnio = [];
    $saldoMesResultadoComparar = [];
    $coberturaAnioValues = [];
    $coberturaCompararValues = [];
    $saldoFactAnioValues = [];
    $saldoFactCompararValues = [];
    $hasData = false;
    $latestMonthWithSelectedData = 0;
    $latestMonthWithCompareData = 0;

    for ($month = 1; $month <= 12; $month++) {
      $factAnioResultado = (float)$base[$month]['facturacion_anio_resultado'];
      $factAnioPresupuesto = (float)$base[$month]['facturacion_anio_presupuesto'];
      $recaAnioResultado = (float)$base[$month]['recaudos_anio_resultado'];
      $recaAnioPresupuesto = (float)$base[$month]['recaudos_anio_presupuesto'];
      $saldoAnioResultado = (float)$base[$month]['saldo_anio_resultado'];
      $saldoAnioPresupuesto = (float)$base[$month]['saldo_anio_presupuesto'];
      $factCompararResultado = (float)$base[$month]['facturacion_comparar_resultado'];
      $factCompararPresupuesto = (float)$base[$month]['facturacion_comparar_presupuesto'];
      $recaCompararResultado = (float)$base[$month]['recaudos_comparar_resultado'];
      $recaCompararPresupuesto = (float)$base[$month]['recaudos_comparar_presupuesto'];
      $saldoCompararResultado = (float)$base[$month]['saldo_comparar_resultado'];
      $saldoCompararPresupuesto = (float)$base[$month]['saldo_comparar_presupuesto'];

      // Mes corte debe reflejar avance real cargado (resultado), no presupuesto anual.
      $hasSelectedMonthData = (
        abs($factAnioResultado) > 0.000001
        || abs($recaAnioResultado) > 0.000001
        || abs($saldoAnioResultado) > 0.000001
      );
      if ($hasSelectedMonthData) {
        $latestMonthWithSelectedData = $month;
      }

      $hasCompareMonthData = (
        abs($factCompararResultado) > 0.000001
        || abs($recaCompararResultado) > 0.000001
        || abs($saldoCompararResultado) > 0.000001
      );
      if ($hasCompareMonthData) {
        $latestMonthWithCompareData = $month;
      }

      if (
        abs($factAnioResultado) > 0.000001 || abs($recaAnioResultado) > 0.000001 || abs($saldoAnioResultado) > 0.000001
        || abs($factCompararResultado) > 0.000001 || abs($recaCompararResultado) > 0.000001 || abs($saldoCompararResultado) > 0.000001
      ) {
        $hasData = true;
      }

      $efectividadAnio = $ratioPct($recaAnioResultado, $factAnioResultado);
      $efectividadComparar = $ratioPct($recaCompararResultado, $factCompararResultado);
      $coberturaAnio = $ratioRaw($recaAnioResultado, $saldoAnioResultado);
      $coberturaComparar = $ratioRaw($recaCompararResultado, $saldoCompararResultado);
      $saldoFactAnio = $ratioPct($saldoAnioResultado, $factAnioResultado);
      $saldoFactComparar = $ratioPct($saldoCompararResultado, $factCompararResultado);

      if ($coberturaAnio !== null) {
        $coberturaAnioValues[] = $coberturaAnio;
      }
      if ($coberturaComparar !== null) {
        $coberturaCompararValues[] = $coberturaComparar;
      }
      if ($saldoFactAnio !== null) {
        $saldoFactAnioValues[] = $saldoFactAnio;
      }
      if ($saldoFactComparar !== null) {
        $saldoFactCompararValues[] = $saldoFactComparar;
      }

      $monthlyRows[] = [
        'mes' => $month,
        'label' => (string)($monthLabels[$month] ?? ('M' . $month)),
        'efectividad_anio_pct' => $efectividadAnio,
        'cobertura_anio_pct' => $coberturaAnio,
        'saldo_fact_anio_pct' => $saldoFactAnio,
        'efectividad_comparar_pct' => $efectividadComparar,
        'cobertura_comparar_pct' => $coberturaComparar,
        'saldo_fact_comparar_pct' => $saldoFactComparar,
      ];

      $monthlyLabels[] = (string)($monthLabels[$month] ?? ('M' . $month));
      $facturacionMesResultadoAnio[] = $factAnioResultado;
      $facturacionMesPresupuestoAnio[] = $factAnioPresupuesto;
      $facturacionMesResultadoComparar[] = $factCompararResultado;
      $recaudosMesResultadoAnio[] = $recaAnioResultado;
      $recaudosMesPresupuestoAnio[] = $recaAnioPresupuesto;
      $recaudosMesResultadoComparar[] = $recaCompararResultado;
      $saldoMesResultadoAnio[] = $saldoAnioResultado;
      $saldoMesPresupuestoAnio[] = $saldoAnioPresupuesto;
      $saldoMesResultadoComparar[] = $saldoCompararResultado;

      $totals['facturacion_anio'] += $factAnioResultado;
      $totals['recaudos_anio'] += $recaAnioResultado;
      $totals['facturacion_comparar'] += $factCompararResultado;
      $totals['recaudos_comparar'] += $recaCompararResultado;
    }

    $efectividadAnio = $ratioPct((float)$totals['recaudos_anio'], (float)$totals['facturacion_anio']);
    $efectividadComparar = $ratioPct((float)$totals['recaudos_comparar'], (float)$totals['facturacion_comparar']);
    $coberturaAnio = $avg($coberturaAnioValues);
    $coberturaComparar = $avg($coberturaCompararValues);
    $saldoFactAnio = $avg($saldoFactAnioValues);
    $saldoFactComparar = $avg($saldoFactCompararValues);

    $cutMonth = $latestMonthWithSelectedData;
    if ($cutMonth <= 0) {
      for ($month = 1; $month <= 12; $month++) {
        $factBudget = (float)$base[$month]['facturacion_anio_presupuesto'];
        $recaBudget = (float)$base[$month]['recaudos_anio_presupuesto'];
        $saldoBudget = (float)$base[$month]['saldo_anio_presupuesto'];
        if (abs($factBudget) > 0.000001 || abs($recaBudget) > 0.000001 || abs($saldoBudget) > 0.000001) {
          $cutMonth = $month;
        }
      }
    }
    $cutMonthLabel = $cutMonth > 0 ? (string)($monthLabels[$cutMonth] ?? ('M' . $cutMonth)) : 'N/A';
    $monthMetric = static function (array $rows, int $month, string $key): ?float {
      if ($month < 1) {
        return null;
      }
      $index = $month - 1;
      if (!isset($rows[$index]) || !is_array($rows[$index])) {
        return null;
      }
      $value = $rows[$index][$key] ?? null;
      return is_numeric($value) ? (float)$value : null;
    };

    $efectividadMesAnio = $monthMetric($monthlyRows, $cutMonth, 'efectividad_anio_pct');
    $efectividadMesComparar = $monthMetric($monthlyRows, $cutMonth, 'efectividad_comparar_pct');
    $coberturaMesAnio = $monthMetric($monthlyRows, $cutMonth, 'cobertura_anio_pct');
    $coberturaMesComparar = $monthMetric($monthlyRows, $cutMonth, 'cobertura_comparar_pct');
    $saldoFactMesAnio = $monthMetric($monthlyRows, $cutMonth, 'saldo_fact_anio_pct');
    $saldoFactMesComparar = $monthMetric($monthlyRows, $cutMonth, 'saldo_fact_comparar_pct');
    $seriesMetric = static function (array $values, int $month): float {
      if ($month < 1) {
        return 0.0;
      }
      $index = $month - 1;
      $value = $values[$index] ?? 0.0;
      return (float)$value;
    };
    $sumUntilMonth = static function (array $values, int $month): float {
      if ($month < 1) {
        return 0.0;
      }
      $sum = 0.0;
      foreach ($values as $index => $value) {
        $seriesMonth = (int)$index + 1;
        if ($seriesMonth > $month) {
          break;
        }
        $sum += (float)$value;
      }
      return $sum;
    };
    $avgUntilMonth = static function (array $values, int $month): ?float {
      if ($month < 1) {
        return null;
      }
      $sum = 0.0;
      $count = 0;
      foreach ($values as $index => $value) {
        $seriesMonth = (int)$index + 1;
        if ($seriesMonth > $month) {
          break;
        }
        $numeric = (float)$value;
        if (abs($numeric) <= 0.000001) {
          continue;
        }
        $sum += $numeric;
        $count++;
      }
      if ($count <= 0) {
        return null;
      }
      return $sum / $count;
    };
    $growthPct = static function (?float $current, ?float $previous): ?float {
      if ($current === null || $previous === null || abs($previous) <= 0.000001) {
        return null;
      }
      return (($current - $previous) / abs($previous)) * 100.0;
    };
    $compliancePct = static function (?float $actual, ?float $budget): ?float {
      if ($actual === null || $budget === null || abs($budget) <= 0.000001) {
        return null;
      }
      return ($actual / $budget) * 100.0;
    };

    $factMesAnioValor = $seriesMetric($facturacionMesResultadoAnio, $cutMonth);
    $factMesAnioPresupuesto = $seriesMetric($facturacionMesPresupuestoAnio, $cutMonth);
    $factMesCompararValor = $seriesMetric($facturacionMesResultadoComparar, $cutMonth);
    $recaMesAnioValor = $seriesMetric($recaudosMesResultadoAnio, $cutMonth);
    $recaMesAnioPresupuesto = $seriesMetric($recaudosMesPresupuestoAnio, $cutMonth);
    $recaMesCompararValor = $seriesMetric($recaudosMesResultadoComparar, $cutMonth);
    $saldoMesAnioValor = $seriesMetric($saldoMesResultadoAnio, $cutMonth);
    $saldoMesAnioPresupuesto = $seriesMetric($saldoMesPresupuestoAnio, $cutMonth);
    $saldoMesCompararValor = $seriesMetric($saldoMesResultadoComparar, $cutMonth);

    $factAcumAnioValor = $sumUntilMonth($facturacionMesResultadoAnio, $cutMonth);
    $factAcumAnioPresupuesto = $sumUntilMonth($facturacionMesPresupuestoAnio, $cutMonth);
    $factAcumCompararValor = $sumUntilMonth($facturacionMesResultadoComparar, $cutMonth);
    $recaAcumAnioValor = $sumUntilMonth($recaudosMesResultadoAnio, $cutMonth);
    $recaAcumAnioPresupuesto = $sumUntilMonth($recaudosMesPresupuestoAnio, $cutMonth);
    $recaAcumCompararValor = $sumUntilMonth($recaudosMesResultadoComparar, $cutMonth);
    $saldoAcumAnioValor = $avgUntilMonth($saldoMesResultadoAnio, $cutMonth);
    $saldoAcumAnioPresupuesto = $avgUntilMonth($saldoMesPresupuestoAnio, $cutMonth);
    $saldoAcumCompararValor = $avgUntilMonth($saldoMesResultadoComparar, $cutMonth);

    $summaryRows = [
      [
        'codigo' => 'FACTURACION_TOTAL',
        'nombre' => 'Facturacion total',
        'mes_corte' => $cutMonth,
        'mes_corte_label' => $cutMonthLabel,
        'mes_anio_valor' => $factMesAnioValor,
        'mes_anio_presupuesto' => $factMesAnioPresupuesto,
        'mes_comparar_valor' => $factMesCompararValor,
        'crecimiento_mes_pct' => $growthPct($factMesAnioValor, $factMesCompararValor),
        'cumplimiento_mes_pct' => $compliancePct($factMesAnioValor, $factMesAnioPresupuesto),
        'acum_anio_valor' => $factAcumAnioValor,
        'acum_anio_presupuesto' => $factAcumAnioPresupuesto,
        'acum_comparar_valor' => $factAcumCompararValor,
        'crecimiento_acum_pct' => $growthPct($factAcumAnioValor, $factAcumCompararValor),
        'cumplimiento_acum_pct' => $compliancePct($factAcumAnioValor, $factAcumAnioPresupuesto),
        'acum_label' => 'Acum.',
      ],
      [
        'codigo' => 'RECAUDOS_TOTALES',
        'nombre' => 'Recaudo total',
        'mes_corte' => $cutMonth,
        'mes_corte_label' => $cutMonthLabel,
        'mes_anio_valor' => $recaMesAnioValor,
        'mes_anio_presupuesto' => $recaMesAnioPresupuesto,
        'mes_comparar_valor' => $recaMesCompararValor,
        'crecimiento_mes_pct' => $growthPct($recaMesAnioValor, $recaMesCompararValor),
        'cumplimiento_mes_pct' => $compliancePct($recaMesAnioValor, $recaMesAnioPresupuesto),
        'acum_anio_valor' => $recaAcumAnioValor,
        'acum_anio_presupuesto' => $recaAcumAnioPresupuesto,
        'acum_comparar_valor' => $recaAcumCompararValor,
        'crecimiento_acum_pct' => $growthPct($recaAcumAnioValor, $recaAcumCompararValor),
        'cumplimiento_acum_pct' => $compliancePct($recaAcumAnioValor, $recaAcumAnioPresupuesto),
        'acum_label' => 'Acum.',
      ],
      [
        'codigo' => 'SALDO_CARTERA',
        'nombre' => 'Saldo de cartera',
        'mes_corte' => $cutMonth,
        'mes_corte_label' => $cutMonthLabel,
        'mes_anio_valor' => $saldoMesAnioValor,
        'mes_anio_presupuesto' => $saldoMesAnioPresupuesto,
        'mes_comparar_valor' => $saldoMesCompararValor,
        'crecimiento_mes_pct' => $growthPct($saldoMesAnioValor, $saldoMesCompararValor),
        'cumplimiento_mes_pct' => $compliancePct($saldoMesAnioValor, $saldoMesAnioPresupuesto),
        'acum_anio_valor' => $saldoAcumAnioValor,
        'acum_anio_presupuesto' => $saldoAcumAnioPresupuesto,
        'acum_comparar_valor' => $saldoAcumCompararValor,
        'crecimiento_acum_pct' => $growthPct($saldoAcumAnioValor, $saldoAcumCompararValor),
        'cumplimiento_acum_pct' => $compliancePct($saldoAcumAnioValor, $saldoAcumAnioPresupuesto),
        'acum_label' => 'Acum. prom.',
      ],
    ];

    $kpiRows = [
      [
        'codigo' => 'EFECTIVIDAD_RECAUDO_PCT',
        'nombre' => 'Efectividad de recaudo',
        'formula' => '(RECAUDOS_TOTALES / FACTURACION_TOTAL) * 100',
        'unidad' => '%',
        'unidad_variacion' => 'p.p.',
        'anio_pct' => $efectividadAnio,
        'comparar_pct' => $efectividadComparar,
        'mes_corte' => $cutMonth,
        'mes_corte_label' => $cutMonthLabel,
        'mes_anio_pct' => $efectividadMesAnio,
        'mes_comparar_pct' => $efectividadMesComparar,
        'variacion_mes_pp' => ($efectividadMesAnio !== null && $efectividadMesComparar !== null) ? ($efectividadMesAnio - $efectividadMesComparar) : null,
        'variacion_pp' => ($efectividadAnio !== null && $efectividadComparar !== null) ? ($efectividadAnio - $efectividadComparar) : null,
        'base_mes_num' => $recaMesAnioValor,
        'base_mes_den' => $factMesAnioValor,
        'base_acum_num' => $recaAcumAnioValor,
        'base_acum_den' => $factAcumAnioValor,
      ],
      [
        'codigo' => 'COBERTURA_RECAUDO_CARTERA_PCT',
        'nombre' => 'Cobertura recaudo/cartera',
        'formula' => '(RECAUDOS_TOTALES / SALDO_CARTERA_FIN_MES)',
        'unidad' => 'veces',
        'unidad_variacion' => 'veces',
        'anio_pct' => $coberturaAnio,
        'comparar_pct' => $coberturaComparar,
        'mes_corte' => $cutMonth,
        'mes_corte_label' => $cutMonthLabel,
        'mes_anio_pct' => $coberturaMesAnio,
        'mes_comparar_pct' => $coberturaMesComparar,
        'variacion_mes_pp' => ($coberturaMesAnio !== null && $coberturaMesComparar !== null) ? ($coberturaMesAnio - $coberturaMesComparar) : null,
        'variacion_pp' => ($coberturaAnio !== null && $coberturaComparar !== null) ? ($coberturaAnio - $coberturaComparar) : null,
        'base_mes_num' => $recaMesAnioValor,
        'base_mes_den' => $saldoMesAnioValor,
        'base_acum_num' => $recaAcumAnioValor,
        'base_acum_den' => $saldoAcumAnioValor,
      ],
      [
        'codigo' => 'SALDO_CARTERA_SOBRE_FACTURACION_PCT',
        'nombre' => 'Saldo cartera/facturacion',
        'formula' => '(SALDO_CARTERA_FIN_MES / FACTURACION_TOTAL) * 100',
        'unidad' => '%',
        'unidad_variacion' => 'p.p.',
        'anio_pct' => $saldoFactAnio,
        'comparar_pct' => $saldoFactComparar,
        'mes_corte' => $cutMonth,
        'mes_corte_label' => $cutMonthLabel,
        'mes_anio_pct' => $saldoFactMesAnio,
        'mes_comparar_pct' => $saldoFactMesComparar,
        'variacion_mes_pp' => ($saldoFactMesAnio !== null && $saldoFactMesComparar !== null) ? ($saldoFactMesAnio - $saldoFactMesComparar) : null,
        'variacion_pp' => ($saldoFactAnio !== null && $saldoFactComparar !== null) ? ($saldoFactAnio - $saldoFactComparar) : null,
        'base_mes_num' => $saldoMesAnioValor,
        'base_mes_den' => $factMesAnioValor,
        'base_acum_num' => $saldoAcumAnioValor,
        'base_acum_den' => $factAcumAnioValor,
      ],
    ];

    $yearLabels = [];
    $facturacionResultadoAnual = [];
    $facturacionPresupuestoAnual = [];
    $recaudosResultadoAnual = [];
    $recaudosPresupuestoAnual = [];
    $saldoResultadoAnual = [];
    $saldoPresupuestoAnual = [];

    $windowStartYear = max(1900, $selectedYear - 4);
    $windowYears = range($windowStartYear, $selectedYear);
    foreach ($windowYears as $year) {
      $series = $annualSeries[$year] ?? [
        'facturacion_resultado' => 0.0,
        'facturacion_presupuesto' => 0.0,
        'recaudos_resultado' => 0.0,
        'recaudos_presupuesto' => 0.0,
        'saldo_cierre_resultado' => 0.0,
        'saldo_cierre_presupuesto' => 0.0,
      ];
      $yearLabels[] = (string)$year;
      $facturacionResultadoAnual[] = (float)($series['facturacion_resultado'] ?? 0.0);
      $facturacionPresupuestoAnual[] = (float)($series['facturacion_presupuesto'] ?? 0.0);
      $recaudosResultadoAnual[] = (float)($series['recaudos_resultado'] ?? 0.0);
      $recaudosPresupuestoAnual[] = (float)($series['recaudos_presupuesto'] ?? 0.0);
      $saldoResultadoAnual[] = (float)($series['saldo_cierre_resultado'] ?? 0.0);
      $saldoPresupuestoAnual[] = (float)($series['saldo_cierre_presupuesto'] ?? 0.0);
    }

    $availableYears = array_map('intval', array_keys($annualSeries));
    sort($availableYears, SORT_NUMERIC);
    $latestYear = null;
    foreach ($availableYears as $year) {
      if ($year <= $selectedYear) {
        $latestYear = $year;
      }
    }
    if ($latestYear === null && $availableYears !== []) {
      $latestYear = max($availableYears);
    }
    $latestFacturacionPresupuesto = $latestYear !== null ? (float)($annualSeries[$latestYear]['facturacion_presupuesto'] ?? 0.0) : null;
    $latestRecaudosPresupuesto = $latestYear !== null ? (float)($annualSeries[$latestYear]['recaudos_presupuesto'] ?? 0.0) : null;
    $latestSaldoPresupuesto = $latestYear !== null ? (float)($annualSeries[$latestYear]['saldo_cierre_presupuesto'] ?? 0.0) : null;

    $hasAnyValue = static function (array $values): bool {
      foreach ($values as $value) {
        if (abs((float)$value) > 0.000001) {
          return true;
        }
      }
      return false;
    };
    $buildReferenceSeries = static function (?float $value, int $points): array {
      if ($value === null || $points <= 0) {
        return [];
      }
      return array_fill(0, $points, $value);
    };

    $yearlyCharts = [];
    if ($yearLabels !== []) {
      $yearlyCharts[] = [
        'key' => 'facturacion_anual',
        'title' => 'Facturacion total ano a ano',
        'subtitle' => 'Resultado anual frente al presupuesto anual.',
        'labels' => $yearLabels,
        'resultado' => $facturacionResultadoAnual,
        'presupuesto' => $facturacionPresupuestoAnual,
        'presupuesto_referencia' => $buildReferenceSeries($latestFacturacionPresupuesto, count($yearLabels)),
        'presupuesto_referencia_label' => $latestYear !== null ? ('Presupuesto ' . (string)$latestYear) : 'Presupuesto ultimo ano',
        'ultimo_presupuesto_anio' => $latestYear,
        'ultimo_presupuesto' => $latestFacturacionPresupuesto,
      ];
      $yearlyCharts[] = [
        'key' => 'recaudos_anual',
        'title' => 'Recaudos totales ano a ano',
        'subtitle' => 'Resultado anual frente al presupuesto anual.',
        'labels' => $yearLabels,
        'resultado' => $recaudosResultadoAnual,
        'presupuesto' => $recaudosPresupuestoAnual,
        'presupuesto_referencia' => $buildReferenceSeries($latestRecaudosPresupuesto, count($yearLabels)),
        'presupuesto_referencia_label' => $latestYear !== null ? ('Presupuesto ' . (string)$latestYear) : 'Presupuesto ultimo ano',
        'ultimo_presupuesto_anio' => $latestYear,
        'ultimo_presupuesto' => $latestRecaudosPresupuesto,
      ];
      $yearlyCharts[] = [
        'key' => 'saldo_anual',
        'title' => 'Saldo de cartera de cierre ano a ano',
        'subtitle' => 'Cierre del ultimo mes disponible en cada ano (ideal: diciembre).',
        'labels' => $yearLabels,
        'resultado' => $saldoResultadoAnual,
        'presupuesto' => $saldoPresupuestoAnual,
        'presupuesto_referencia' => $buildReferenceSeries($latestSaldoPresupuesto, count($yearLabels)),
        'presupuesto_referencia_label' => $latestYear !== null ? ('Presupuesto ' . (string)$latestYear) : 'Presupuesto ultimo ano',
        'ultimo_presupuesto_anio' => $latestYear,
        'ultimo_presupuesto' => $latestSaldoPresupuesto,
      ];
    }

    $yearlyCharts = array_values(array_filter(
      $yearlyCharts,
      static function (array $chart) use ($hasAnyValue): bool {
        return $hasAnyValue((array)($chart['resultado'] ?? [])) || $hasAnyValue((array)($chart['presupuesto'] ?? []));
      }
    ));

    $monthlyCharts = [
      [
        'key' => 'facturacion_mensual',
        'title' => 'Facturacion mes a mes',
        'subtitle' => 'Compara resultado del ano actual contra presupuesto y ano anterior.',
        'labels' => $monthlyLabels,
        'resultado_anio' => $facturacionMesResultadoAnio,
        'presupuesto_anio' => $facturacionMesPresupuestoAnio,
        'resultado_comparar' => $facturacionMesResultadoComparar,
      ],
      [
        'key' => 'recaudos_mensual',
        'title' => 'Recaudos mes a mes',
        'subtitle' => 'Compara resultado del ano actual contra presupuesto y ano anterior.',
        'labels' => $monthlyLabels,
        'resultado_anio' => $recaudosMesResultadoAnio,
        'presupuesto_anio' => $recaudosMesPresupuestoAnio,
        'resultado_comparar' => $recaudosMesResultadoComparar,
      ],
      [
        'key' => 'saldo_mensual',
        'title' => 'Saldo de cartera mes a mes',
        'subtitle' => 'Comportamiento mensual del saldo de cartera frente al presupuesto.',
        'labels' => $monthlyLabels,
        'resultado_anio' => $saldoMesResultadoAnio,
        'presupuesto_anio' => $saldoMesPresupuestoAnio,
        'resultado_comparar' => $saldoMesResultadoComparar,
      ],
    ];

    $monthlyCharts = array_values(array_filter(
      $monthlyCharts,
      static function (array $chart) use ($hasAnyValue): bool {
        return $hasAnyValue((array)($chart['resultado_anio'] ?? []))
          || $hasAnyValue((array)($chart['presupuesto_anio'] ?? []));
      }
    ));
    if ($yearlyCharts !== []) {
      $hasData = true;
    }

    return [
      'kpi_rows' => $kpiRows,
      'summary_rows' => $summaryRows,
      'monthly_rows' => $monthlyRows,
      'yearly_charts' => $yearlyCharts,
      'monthly_charts' => $monthlyCharts,
      'has_data' => $hasData,
    ];
  }

  /**
   * @param array<int,string> $tokens
   */
  private function indicatorMatches(string $indicator, array $tokens): bool
  {
    $haystack = $this->normalizeText($indicator);
    if ($haystack === '' || $tokens === []) {
      return false;
    }
    foreach ($tokens as $token) {
      if ($token === '') {
        continue;
      }
      if (str_contains($haystack, $token)) {
        return true;
      }
    }
    return false;
  }

  private function compareIndicatorsForDisplay(string $left, string $right): int
  {
    $leftOrder = $this->extractDateOrderFromIndicator($left);
    $rightOrder = $this->extractDateOrderFromIndicator($right);
    if ($leftOrder !== $rightOrder) {
      return $leftOrder <=> $rightOrder;
    }

    return strcmp($left, $right);
  }

  private function canonicalCobranzaIndicatorLabel(string $indicator): string
  {
    $raw = trim($indicator);
    if ($raw === '') {
      return '';
    }
    $normalized = $this->normalizeText($raw);
    if ($normalized === '') {
      return $raw;
    }
    if (str_contains($normalized, 'FACTURACION ARRENDATARIO')) {
      return 'Facturacion Arrendatarios';
    }
    if (str_contains($normalized, 'FACTURACION NUEVOS NEGOCIO')) {
      return 'Facturacion Nuevos Negocios';
    }
    if (str_contains($normalized, 'RECAUDOS TOTALES') || str_contains($normalized, 'RECAUDO TOTAL')) {
      return 'Recaudos Totales';
    }
    if (str_contains($normalized, 'SALDOS DE CARTERA') || str_contains($normalized, 'SALDO CARTERA')) {
      return 'Saldos de Cartera';
    }
    if (str_contains($normalized, 'INCUMPLIMIENTO DE CONTRATO') || str_contains($normalized, 'INCUMPLIMIENTO CONTRATO')) {
      return 'Ingresos por Incumplimiento de Contrato';
    }
    if (str_contains($normalized, 'RECAUDOS PRIMERA FECHA') || str_contains($normalized, 'RECAUDO PRIMERA FECHA')) {
      return 'Recaudos Primera Fecha';
    }
    if (str_contains($normalized, 'RECAUDOS SEGUNDA FECHA') || str_contains($normalized, 'RECAUDO SEGUNDA FECHA')) {
      return 'Recaudos Segunda Fecha';
    }
    if (str_contains($normalized, 'RECAUDOS TERCERA FECHA') || str_contains($normalized, 'RECAUDO TERCERA FECHA')) {
      return 'Recaudos Tercera Fecha';
    }
    if (str_contains($normalized, 'RECAUDOS CUARTA FECHA') || str_contains($normalized, 'RECAUDO CUARTA FECHA')) {
      return 'Recaudos Cuarta Fecha';
    }
    if (str_contains($normalized, 'AFIANZADORA') || str_contains($normalized, 'RECOBRO')) {
      return 'Recobros a la Aseguradora';
    }
    return $raw;
  }

  private function extractDateOrderFromIndicator(string $indicator): int
  {
    $normalized = $this->normalizeText($indicator);
    if ($normalized === '') {
      return PHP_INT_MAX;
    }

    if (
      str_contains($normalized, 'PRIMERA FECHA')
      || str_contains($normalized, '1RA FECHA')
      || str_contains($normalized, '1A FECHA')
      || str_contains($normalized, 'FECHA 1')
      || preg_match('/\bPRIMERA\b/', $normalized) === 1
    ) {
      return 1;
    }

    if (
      str_contains($normalized, 'SEGUNDA FECHA')
      || str_contains($normalized, '2DA FECHA')
      || str_contains($normalized, '2A FECHA')
      || str_contains($normalized, 'FECHA 2')
      || preg_match('/\bSEGUNDA\b/', $normalized) === 1
    ) {
      return 2;
    }

    if (
      str_contains($normalized, 'TERCERA FECHA')
      || str_contains($normalized, '3RA FECHA')
      || str_contains($normalized, '3A FECHA')
      || str_contains($normalized, 'FECHA 3')
      || preg_match('/\bTERCERA\b/', $normalized) === 1
    ) {
      return 3;
    }

    if (
      str_contains($normalized, 'CUARTA FECHA')
      || str_contains($normalized, '4TA FECHA')
      || str_contains($normalized, '4A FECHA')
      || str_contains($normalized, 'FECHA 4')
      || preg_match('/\bCUARTA\b/', $normalized) === 1
    ) {
      return 4;
    }

    return PHP_INT_MAX;
  }

  private function normalizeText(string $value): string
  {
    $value = trim($value);
    $ascii = function_exists('iconv')
      ? @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value)
      : false;
    if (is_string($ascii) && $ascii !== '') {
      $value = $ascii;
    }
    $value = strtoupper($value);
    $value = str_replace(
      ['Á', 'É', 'Í', 'Ó', 'Ú', 'Ñ', 'Ã¡', 'Ã©', 'Ã­', 'Ã³', 'Ãº', 'Ã±'],
      ['A', 'E', 'I', 'O', 'U', 'N', 'A', 'E', 'I', 'O', 'U', 'N'],
      $value
    );
    $value = preg_replace('/[^A-Z0-9 ]+/', ' ', $value) ?? '';
    $value = preg_replace('/\s+/', ' ', $value) ?? '';
    return trim($value);
  }

  /**
   * @param array<int,int> $availableYears
   */
  private function resolveCompareYear(int $requestedCompareYear, int $selectedYear, array $availableYears): int
  {
    if ($requestedCompareYear > 0 && $requestedCompareYear !== $selectedYear) {
      return $requestedCompareYear;
    }
    return max(1900, $selectedYear - 1);
  }
}
