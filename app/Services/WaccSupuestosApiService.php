<?php

declare(strict_types=1);

namespace App\Services;

use App\Infrastructure\Database;
use App\Repositories\WaccCapmRepository;

final class WaccSupuestosApiService
{
  /**
   * @var array<string,mixed>
   */
  private array $config;

  public function __construct()
  {
    $this->config = $this->loadConfig();
  }

  public function isConfigured(): bool
  {
    return trim((string)($this->config['url'] ?? '')) !== '';
  }

  public function isAutoSyncEnabled(): bool
  {
    return (bool)($this->config['auto_sync'] ?? false);
  }

  public function isCountryRiskAutoApplyEnabled(): bool
  {
    return (bool)($this->config['country_risk_auto_apply'] ?? false);
  }

  public function countryRiskMethod(): string
  {
    $method = strtolower(trim((string)($this->config['country_risk_method'] ?? 'promedio')));
    if (!in_array($method, ['promedio', 'max', 'embi', 'cds'], true)) {
      return 'promedio';
    }
    return $method;
  }

  public function sourceLabel(): string
  {
    if ($this->isInternalApiPathConfigured()) {
      return 'API interna (/api/wacc/supuestos + BanRep/Damodaran/FRED)';
    }

    $url = $this->resolveConfiguredUrl();
    if ($url === '') {
      return 'No configurada';
    }

    $parts = parse_url($url);
    if (!is_array($parts)) {
      return $url;
    }
    $host = (string)($parts['host'] ?? '');
    $path = (string)($parts['path'] ?? '');
    $label = trim($host . $path);
    return $label !== '' ? $label : $url;
  }

  /**
   * @return array<string,mixed>
   */
  public function fetch(int $areaId, int $anio, ?int $mes = null): array
  {
    if ($areaId <= 0 || $anio <= 0) {
      return [
        'ok' => false,
        'message' => 'Parametros invalidos para sincronizar supuestos.',
        'values' => null,
      ];
    }

    if (!$this->isConfigured()) {
      return [
        'ok' => false,
        'message' => 'La API de WACC no esta configurada.',
        'values' => null,
      ];
    }

    if ($this->isInternalApiPathConfigured()) {
      return $this->fetchInternalApi($areaId, $anio, $mes);
    }

    $method = strtoupper(trim((string)($this->config['method'] ?? 'GET')));
    if (!in_array($method, ['GET', 'POST'], true)) {
      $method = 'GET';
    }

    $url = $this->resolveConfiguredUrl();
    if ($url === '') {
      return [
        'ok' => false,
        'message' => 'La URL de la API WACC no es valida.',
        'values' => null,
      ];
    }
    $headers = ['Accept: application/json'];
    $token = trim((string)($this->config['token'] ?? ''));
    if ($token !== '') {
      $headers[] = 'Authorization: Bearer ' . $token;
    }
    foreach ((array)($this->config['headers'] ?? []) as $header) {
      $headerValue = trim((string)$header);
      if ($headerValue !== '') {
        $headers[] = $headerValue;
      }
    }

    $payload = [
      'area_id' => $areaId,
      'anio' => $anio,
    ];
    if ($mes !== null && $mes >= 1 && $mes <= 12) {
      $payload['mes'] = $mes;
    }
    $body = null;
    if ($method === 'GET') {
      $url = $this->appendQuery($url, $payload);
    } else {
      $headers[] = 'Content-Type: application/json';
      $json = json_encode($payload, JSON_UNESCAPED_UNICODE);
      $body = is_string($json) ? $json : '{}';
    }

    $timeout = (int)($this->config['timeout'] ?? 15);
    if ($timeout < 3) {
      $timeout = 3;
    }
    if ($timeout > 120) {
      $timeout = 120;
    }

    $http = $this->requestJson($url, $method, $headers, $body, $timeout);
    if ((bool)($http['ok'] ?? false) !== true) {
      return [
        'ok' => false,
        'message' => (string)($http['message'] ?? 'No fue posible consultar la API de supuestos.'),
        'values' => null,
      ];
    }

    $responseData = (array)($http['data'] ?? []);
    $values = $this->extractValues($responseData);
    if (!is_array($values)) {
      return [
        'ok' => false,
        'message' => 'La API respondio, pero no trajo rf/rm/beta_u/impuesto en formato valido.',
        'values' => null,
      ];
    }

    return [
      'ok' => true,
      'message' => 'Supuestos sincronizados desde API.',
      'values' => $values,
    ];
  }

  private function isInternalApiPathConfigured(): bool
  {
    $rawUrl = trim((string)($this->config['url'] ?? ''));
    if ($rawUrl === '') {
      return false;
    }
    $path = parse_url($rawUrl, PHP_URL_PATH);
    if (!is_string($path) || $path === '') {
      return false;
    }
    $normalized = '/' . ltrim($path, '/');
    return str_ends_with($normalized, '/api/wacc/supuestos');
  }

  /**
   * @return array<string,mixed>
   */
  public function resolveInternalValues(int $areaId, int $anio, ?int $mes = null): array
  {
    $repository = new WaccCapmRepository(Database::connection());
    $source = $repository->getApiSource($areaId, $anio);
    $supuestos = $repository->getSupuestos($areaId, $anio);

    if (!is_array($source)) {
      if (is_array($supuestos)) {
        $source = [
          'rf_pct' => (float)($supuestos['rf_pct'] ?? 9.14),
          'rm_pct' => (float)($supuestos['rm_pct'] ?? 14.00),
          'beta_u' => (float)($supuestos['beta_u'] ?? 0.135),
          'impuesto_pct' => (float)($supuestos['impuesto_pct'] ?? 35.00),
          'embi_pct' => 0.0,
          'cds_pct' => 0.0,
          'embi_fuente' => '',
          'cds_fuente' => '',
          'embi_updated_at' => '',
          'cds_updated_at' => '',
          'fuente' => 'fallback_supuestos',
        ];
      } else {
        $source = [
          'rf_pct' => 9.14,
          'rm_pct' => 14.00,
          'beta_u' => 0.135,
          'impuesto_pct' => 35.00,
          'embi_pct' => 0.0,
          'cds_pct' => 0.0,
          'embi_fuente' => '',
          'cds_fuente' => '',
          'embi_updated_at' => '',
          'cds_updated_at' => '',
          'fuente' => 'fallback_default',
        ];
      }
    }

    $rfPct = (float)($source['rf_pct'] ?? 9.14);
    $rmPct = (float)($source['rm_pct'] ?? 14.00);
    $betaU = (float)($source['beta_u'] ?? 0.135);
    $impuestoPct = (float)($source['impuesto_pct'] ?? 35.00);
    $embiPct = (float)($source['embi_pct'] ?? 0.0);
    $cdsPct = (float)($source['cds_pct'] ?? 0.0);
    $embiFuente = trim((string)($source['embi_fuente'] ?? 'API interna'));
    $cdsFuente = trim((string)($source['cds_fuente'] ?? 'API interna'));
    $embiUpdatedAt = trim((string)($source['embi_updated_at'] ?? ''));
    $cdsUpdatedAt = trim((string)($source['cds_updated_at'] ?? ''));
    $fuente = trim((string)($source['fuente'] ?? 'manual'));
    $cutMonth = $this->normalizeMonth($mes);
    $cutLabel = $this->formatCutLabel($anio, $cutMonth);
    $cutApplied = $cutMonth !== null;

    $rfCutSourceLabel = '';
    $embiCutSourceLabel = '';

    if ($cutApplied) {
      $rfHistorical = $this->fetchMacroHistoricalValue('TASA_BANREP', $anio, $cutMonth, 2);
      if ((bool)($rfHistorical['ok'] ?? false) === true) {
        $rfPct = (float)($rfHistorical['value_pct'] ?? $rfPct);
        $rfCutSourceLabel = trim((string)($rfHistorical['cut_source_label'] ?? ''));
      }
    }

    if ($rfCutSourceLabel === '') {
      $banrep = $this->fetchBanrepIbrRate();
      if ((bool)($banrep['ok'] ?? false) === true) {
        $rfPct = (float)($banrep['rate_pct'] ?? $rfPct);
        $rfCutSourceLabel = 'BanRep IBR overnight vigente'
          . (trim((string)($banrep['date_label'] ?? '')) !== '' ? ' (' . trim((string)($banrep['date_label'] ?? '')) . ')' : '');
      }
    }

    $damodaranErp = $this->fetchDamodaranErp();
    $erpSourceLabel = 'ERP Damodaran vigente';
    if ((bool)($damodaranErp['ok'] ?? false) === true) {
      $erpPct = (float)($damodaranErp['erp_pct'] ?? 0.0);
      if ($erpPct > 0.0) {
        $rmPct = $rfPct + $erpPct;
        $erpYear = (int)($damodaranErp['year'] ?? 0);
        if ($erpYear > 0) {
          $erpSourceLabel = 'ERP Damodaran vigente (' . $erpYear . ')';
        }
      }
    } else {
      $fallbackErpPct = max(0.0, $rmPct - $rfPct);
      if ($fallbackErpPct <= 0.000001) {
        $fallbackErpPct = 4.67;
      }
      $rmPct = $rfPct + $fallbackErpPct;
      $erpSourceLabel = 'ERP estructural de respaldo (' . number_format($fallbackErpPct, 2, '.', '') . '%)';
    }

    if ($cutApplied) {
      $embiHistorical = $this->fetchMacroHistoricalValue('RIESGO_PAIS', $anio, $cutMonth, 2);
      if ((bool)($embiHistorical['ok'] ?? false) === true) {
        $embiPct = (float)($embiHistorical['value_pct'] ?? $embiPct);
        $embiFuente = trim((string)($embiHistorical['source_label'] ?? 'Macro interno RIESGO_PAIS'));
        $embiUpdatedAt = trim((string)($embiHistorical['source_period_label'] ?? $embiUpdatedAt));
        $embiCutSourceLabel = trim((string)($embiHistorical['cut_source_label'] ?? ''));
      }
    }

    if ($embiCutSourceLabel === '') {
      $fredSpread = $this->fetchFredCountrySpreadProxy();
      if ((bool)($fredSpread['ok'] ?? false) === true) {
        $embiPct = (float)($fredSpread['spread_pct'] ?? $embiPct);
        $embiFuente = trim((string)($fredSpread['source_label'] ?? 'FRED/OECD spread COL-US 10Y'));
        $embiUpdatedAt = trim((string)($fredSpread['date_label'] ?? $embiUpdatedAt));
        $embiCutSourceLabel = 'Spread COL-US 10Y vigente'
          . ($embiUpdatedAt !== '' ? ' (' . $embiUpdatedAt . ')' : '');
      }
    }

    $countryRisk = $this->fetchDamodaranCountryRiskPremium('Colombia');
    if ((bool)($countryRisk['ok'] ?? false) === true) {
      $defaultSpreadPct = (float)($countryRisk['adj_default_spread_pct'] ?? 0.0);
      if ($defaultSpreadPct > 0.0) {
        $cdsPct = $defaultSpreadPct;
        $cdsFuente = trim((string)($countryRisk['source_label'] ?? 'Damodaran adjusted default spread (proxy CDS)'));
        $cdsUpdatedAt = trim((string)($countryRisk['updated_label'] ?? $cdsUpdatedAt));
      }
    }

    if ($cutApplied) {
      $cutParts = [];
      if ($rfCutSourceLabel !== '') {
        $cutParts[] = 'Rf: ' . $rfCutSourceLabel;
      }
      $cutParts[] = 'Rm: ' . $erpSourceLabel;
      if ($embiCutSourceLabel !== '') {
        $cutParts[] = 'Riesgo pais: ' . $embiCutSourceLabel;
      }
      $fuente = 'Corte historico interno ' . $cutLabel . ' | ' . implode(' | ', $cutParts);
    } elseif ($fuente === '' || $fuente === 'manual' || str_starts_with($fuente, 'fallback_')) {
      $fuente = 'Mercado externo vigente | Rf: ' . ($rfCutSourceLabel !== '' ? $rfCutSourceLabel : 'BanRep')
        . ' | Rm: ' . $erpSourceLabel
        . ' | Riesgo pais: ' . ($embiCutSourceLabel !== '' ? $embiCutSourceLabel : 'FRED/OECD + Damodaran');
    }

    return [
      'area_id' => $areaId,
      'anio' => $anio,
      'mes' => $cutMonth ?? 0,
      'cut_label' => $cutLabel,
      'historical_cut_applied' => $cutApplied,
      'rf_pct' => round($rfPct, 6),
      'rm_pct' => round($rmPct, 6),
      'beta_u' => round($betaU, 6),
      'impuesto_pct' => round($impuestoPct, 6),
      'embi_pct' => round($embiPct, 6),
      'cds_pct' => round($cdsPct, 6),
      'embi_fuente' => $embiFuente !== '' ? $embiFuente : 'FRED/OECD spread COL-US 10Y',
      'cds_fuente' => $cdsFuente !== '' ? $cdsFuente : 'Damodaran adjusted default spread (proxy CDS)',
      'embi_updated_at' => $embiUpdatedAt,
      'cds_updated_at' => $cdsUpdatedAt,
      'fuente' => $fuente !== '' ? $fuente : 'mercado_externo',
      'country_risk_prima_pct_ref' => (bool)($countryRisk['ok'] ?? false) === true
        ? (float)($countryRisk['country_risk_premium_pct'] ?? 0.0)
        : 0.0,
      'country_risk_prima_fuente_ref' => (bool)($countryRisk['ok'] ?? false) === true
        ? trim((string)($countryRisk['source_label'] ?? 'Damodaran CRP'))
        : '',
    ];
  }

  /**
   * @return array<string,mixed>
   */
  private function fetchInternalApi(int $areaId, int $anio, ?int $mes = null): array
  {
    $source = $this->resolveInternalValues($areaId, $anio, $mes);

    return [
      'ok' => true,
      'message' => 'Supuestos sincronizados desde API interna con mercado externo.',
      'values' => [
        'rf_pct' => (float)($source['rf_pct'] ?? 9.14),
        'rm_pct' => (float)($source['rm_pct'] ?? 14.00),
        'beta_u' => (float)($source['beta_u'] ?? 0.135),
        'impuesto_pct' => (float)($source['impuesto_pct'] ?? 35.00),
        'embi_pct' => (float)($source['embi_pct'] ?? 0.0),
        'cds_pct' => (float)($source['cds_pct'] ?? 0.0),
        'embi_fuente' => trim((string)($source['embi_fuente'] ?? 'API interna')),
        'cds_fuente' => trim((string)($source['cds_fuente'] ?? 'API interna')),
        'embi_updated_at' => trim((string)($source['embi_updated_at'] ?? '')),
        'cds_updated_at' => trim((string)($source['cds_updated_at'] ?? '')),
        'fuente' => trim((string)($source['fuente'] ?? 'mercado_externo')),
        'cut_label' => trim((string)($source['cut_label'] ?? '')),
        'historical_cut_applied' => (bool)($source['historical_cut_applied'] ?? false),
        'country_risk_prima_pct_ref' => (float)($source['country_risk_prima_pct_ref'] ?? 0.0),
        'country_risk_prima_fuente_ref' => trim((string)($source['country_risk_prima_fuente_ref'] ?? '')),
      ],
    ];
  }

  private function normalizeMonth(?int $month): ?int
  {
    if ($month === null) {
      return null;
    }
    if ($month < 1 || $month > 12) {
      return null;
    }
    return $month;
  }

  private function formatCutLabel(int $year, ?int $month): string
  {
    if ($month === null) {
      return (string)$year;
    }

    $map = [
      1 => 'Ene', 2 => 'Feb', 3 => 'Mar', 4 => 'Abr', 5 => 'May', 6 => 'Jun',
      7 => 'Jul', 8 => 'Ago', 9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Dic',
    ];

    return ($map[$month] ?? ('Mes ' . $month)) . ' ' . $year;
  }

  /**
   * @return array<string,mixed>
   */
  private function fetchMacroHistoricalValue(string $code, int $cutYear, int $cutMonth, int $preferredAreaId = 2): array
  {
    $db = Database::connection();
    $normalizedCode = strtoupper(trim($code));
    if ($normalizedCode === '' || $cutYear <= 0 || $cutMonth < 1 || $cutMonth > 12) {
      return ['ok' => false];
    }

    $preferredAreaIds = array_values(array_unique(array_filter([$preferredAreaId, 2], static fn(int $value): bool => $value > 0)));
    $cutOrder = ($cutYear * 100) + $cutMonth;
    $targetCutLabel = $this->formatCutLabel($cutYear, $cutMonth);

    foreach ($preferredAreaIds as $areaId) {
      $sql = 'SELECT mi.area_id, mi.nombre, mi.fuente_nombre, mi.fuente_url, mv.periodo_anio, mv.periodo_mes, mv.valor, mv.observado_en
              FROM macro_indicadores mi
              INNER JOIN macro_indicadores_valores mv ON mv.indicador_id = mi.id
              WHERE mi.area_id = ?
                AND mi.codigo = ?
                AND mv.periodo_orden <= ?
              ORDER BY mv.periodo_orden DESC, mv.id DESC
              LIMIT 1';
      $st = $db->prepare($sql);
      if (!$st) {
        break;
      }
      $st->bind_param('isi', $areaId, $normalizedCode, $cutOrder);
      $st->execute();
      $row = $st->get_result()->fetch_assoc();
      $st->close();
      if (!is_array($row)) {
        continue;
      }

      $rawValue = (float)($row['valor'] ?? 0.0);
      $periodYear = max(0, (int)($row['periodo_anio'] ?? 0));
      $periodMonth = max(0, (int)($row['periodo_mes'] ?? 0));
      $periodLabel = $this->formatCutLabel($periodYear, $periodMonth > 0 ? $periodMonth : null);
      $valuePct = $normalizedCode === 'RIESGO_PAIS' ? ($rawValue / 100.0) : $rawValue;
      $sourceLabel = trim((string)($row['fuente_nombre'] ?? (string)($row['nombre'] ?? $normalizedCode)));
      $cutSourceLabel = $periodLabel === $targetCutLabel
        ? 'dato mensual exacto ' . $periodLabel
        : 'ultimo dato disponible <= corte: ' . $periodLabel;

      return [
        'ok' => true,
        'area_id' => (int)($row['area_id'] ?? $areaId),
        'code' => $normalizedCode,
        'value_pct' => round($valuePct, 6),
        'source_label' => $sourceLabel,
        'source_url' => trim((string)($row['fuente_url'] ?? '')),
        'source_period_label' => $periodLabel,
        'observed_at' => trim((string)($row['observado_en'] ?? '')),
        'cut_source_label' => $cutSourceLabel,
      ];
    }

    return ['ok' => false];
  }

  /**
   * @return array<string,mixed>
   */
  private function loadConfig(): array
  {
    $defaults = [
      'url' => '',
      'token' => '',
      'method' => 'GET',
      'timeout' => 15,
      'auto_sync' => false,
      'country_risk_auto_apply' => false,
      'country_risk_method' => 'promedio',
      'headers' => [],
    ];

    $fileConfig = [];
    $filePath = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'wacc_api.php';
    if (is_file($filePath)) {
      $loaded = require $filePath;
      if (is_array($loaded)) {
        $fileConfig = $loaded;
      }
    }

    $config = array_merge($defaults, $fileConfig);

    $envUrl = getenv('WACC_SUPUESTOS_API_URL');
    if ($envUrl !== false) {
      $config['url'] = (string)$envUrl;
    }

    $envToken = getenv('WACC_SUPUESTOS_API_TOKEN');
    if ($envToken !== false) {
      $config['token'] = (string)$envToken;
    }

    $envMethod = getenv('WACC_SUPUESTOS_API_METHOD');
    if ($envMethod !== false) {
      $config['method'] = (string)$envMethod;
    }

    $envTimeout = getenv('WACC_SUPUESTOS_API_TIMEOUT');
    if ($envTimeout !== false && is_numeric($envTimeout)) {
      $config['timeout'] = (int)$envTimeout;
    }

    $envAuto = getenv('WACC_SUPUESTOS_API_AUTO_SYNC');
    if ($envAuto !== false) {
      $config['auto_sync'] = $this->parseBool((string)$envAuto);
    }

    $envHeaders = getenv('WACC_SUPUESTOS_API_HEADERS');
    if ($envHeaders !== false) {
      $config['headers'] = $this->parseHeaders((string)$envHeaders);
    }

    $envCountryRiskAuto = getenv('WACC_SUPUESTOS_API_COUNTRY_RISK_AUTO_APPLY');
    if ($envCountryRiskAuto !== false) {
      $config['country_risk_auto_apply'] = $this->parseBool((string)$envCountryRiskAuto);
    }

    $envCountryRiskMethod = getenv('WACC_SUPUESTOS_API_COUNTRY_RISK_METHOD');
    if ($envCountryRiskMethod !== false) {
      $config['country_risk_method'] = (string)$envCountryRiskMethod;
    }

    if (!is_array($config['headers'])) {
      $config['headers'] = [];
    }

    return $config;
  }

  private function parseBool(string $value): bool
  {
    $normalized = strtolower(trim($value));
    return in_array($normalized, ['1', 'true', 'yes', 'si', 'on'], true);
  }

  /**
   * @return array<int,string>
   */
  private function parseHeaders(string $headersRaw): array
  {
    $raw = trim($headersRaw);
    if ($raw === '') {
      return [];
    }

    $decoded = json_decode($raw, true);
    if (is_array($decoded)) {
      $out = [];
      foreach ($decoded as $key => $value) {
        if (is_string($key) && $key !== '' && is_scalar($value)) {
          $out[] = trim($key) . ': ' . trim((string)$value);
          continue;
        }
        if (is_scalar($value)) {
          $candidate = trim((string)$value);
          if ($candidate !== '') {
            $out[] = $candidate;
          }
        }
      }
      return $out;
    }

    $parts = array_filter(array_map('trim', explode('|', $raw)), static fn(string $item): bool => $item !== '');
    return array_values($parts);
  }

  /**
   * @param array<string,mixed> $query
   */
  private function appendQuery(string $url, array $query): string
  {
    $pairs = [];
    foreach ($query as $key => $value) {
      $pairs[] = rawurlencode((string)$key) . '=' . rawurlencode((string)$value);
    }
    if ($pairs === []) {
      return $url;
    }
    $separator = str_contains($url, '?') ? '&' : '?';
    return $url . $separator . implode('&', $pairs);
  }

  private function resolveConfiguredUrl(): string
  {
    $rawUrl = trim((string)($this->config['url'] ?? ''));
    if ($rawUrl === '') {
      return '';
    }

    if (preg_match('/^https?:\/\//i', $rawUrl) === 1) {
      return $rawUrl;
    }

    if (str_starts_with($rawUrl, '/')) {
      $host = trim((string)($_SERVER['HTTP_HOST'] ?? ''));
      if ($host === '') {
        return $rawUrl;
      }
      $scheme = $this->guessScheme();
      $scriptName = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
      $baseDir = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');
      if ($baseDir === '.' || $baseDir === '/') {
        $baseDir = '';
      }
      $normalizedPath = '/' . ltrim($rawUrl, '/');
      if ($baseDir !== '' && str_starts_with($normalizedPath, $baseDir . '/')) {
        return $scheme . '://' . $host . $normalizedPath;
      }
      return $scheme . '://' . $host . $baseDir . $normalizedPath;
    }

    $host = trim((string)($_SERVER['HTTP_HOST'] ?? ''));
    if ($host === '') {
      return $rawUrl;
    }
    $scheme = $this->guessScheme();
    $scriptName = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
    $baseDir = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');
    if ($baseDir === '.' || $baseDir === '/') {
      $baseDir = '';
    }
    return $scheme . '://' . $host . $baseDir . '/' . ltrim($rawUrl, '/');
  }

  private function guessScheme(): string
  {
    $https = strtolower(trim((string)($_SERVER['HTTPS'] ?? '')));
    if ($https !== '' && $https !== 'off' && $https !== '0') {
      return 'https';
    }
    $forwardedProto = strtolower(trim((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')));
    if ($forwardedProto === 'https') {
      return 'https';
    }
    return 'http';
  }

  /**
   * @param array<int,string> $headers
   * @return array<string,mixed>
   */
  private function requestJson(string $url, string $method, array $headers, ?string $body, int $timeout): array
  {
    if (function_exists('curl_init')) {
      $ch = curl_init();
      if ($ch === false) {
        return [
          'ok' => false,
          'message' => 'No fue posible inicializar cURL para consultar la API.',
        ];
      }

      curl_setopt($ch, CURLOPT_URL, $url);
      curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
      curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
      curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, min($timeout, 10));
      curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
      if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, (string)$body);
      }

      $responseBody = curl_exec($ch);
      $curlError = curl_error($ch);
      $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
      curl_close($ch);

      if (!is_string($responseBody)) {
        return [
          'ok' => false,
          'message' => $curlError !== '' ? $curlError : 'La API no devolvio contenido.',
        ];
      }

      return $this->parseHttpJsonResponse($responseBody, $status);
    }

    $context = stream_context_create([
      'http' => [
        'method' => $method,
        'header' => implode("\r\n", $headers) . "\r\n",
        'content' => $method === 'POST' ? (string)$body : '',
        'timeout' => $timeout,
        'ignore_errors' => true,
      ],
    ]);
    $responseBody = @file_get_contents($url, false, $context);
    if (!is_string($responseBody)) {
      return [
        'ok' => false,
        'message' => 'No fue posible leer la respuesta de la API.',
      ];
    }

    $status = 0;
    $httpHeaders = $http_response_header ?? [];
    if (is_array($httpHeaders) && isset($httpHeaders[0]) && is_string($httpHeaders[0])) {
      if (preg_match('/\s(\d{3})\s/', $httpHeaders[0], $match) === 1) {
        $status = (int)($match[1] ?? 0);
      }
    }

    return $this->parseHttpJsonResponse($responseBody, $status);
  }

  /**
   * @return array<string,mixed>
   */
  private function parseHttpJsonResponse(string $responseBody, int $statusCode): array
  {
    if ($statusCode < 200 || $statusCode >= 300) {
      return [
        'ok' => false,
        'message' => 'La API devolvio estado HTTP ' . $statusCode . '.',
      ];
    }

    $decoded = json_decode($responseBody, true);
    if (!is_array($decoded)) {
      return [
        'ok' => false,
        'message' => 'La API no devolvio un JSON valido.',
      ];
    }

    return [
      'ok' => true,
      'message' => 'OK',
      'data' => $decoded,
    ];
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

    $rate = $this->parseNumeric((string)($m[1] ?? '0'));
    if ($rate === null || $rate <= 0.000001) {
      return [
        'ok' => false,
        'message' => 'BanRep no devolvio un valor IBR valido.',
      ];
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
    $url = 'https://pages.stern.nyu.edu/~adamodar/New_Home_Page/datafile/crryprem.htm';
    $html = $this->httpGetText($url, 20);
    if ($html === null || trim($html) === '') {
      return [
        'ok' => false,
        'message' => 'No se pudo leer Damodaran ERP.',
      ];
    }

    $plain = trim(preg_replace('/\s+/', ' ', strip_tags($html)) ?? '');
    if (preg_match('/Enter the current risk premium for a mature equity market\s*([0-9\.,]+)%/i', $plain, $match) === 1) {
      $erpPct = $this->parseNumeric((string)($match[1] ?? '0'));
      if ($erpPct !== null && $erpPct > 0.0) {
        return [
          'ok' => true,
          'erp_pct' => $erpPct,
          'year' => (int)date('Y'),
        ];
      }
    }

    $fallbackUrl = 'https://pages.stern.nyu.edu/~adamodar/New_Home_Page/datafile/histimpl.html';
    $fallbackHtml = $this->httpGetText($fallbackUrl, 20);
    if ($fallbackHtml === null || trim($fallbackHtml) === '') {
      return [
        'ok' => false,
        'message' => 'No fue posible parsear la tabla ERP de Damodaran.',
      ];
    }

    if (!preg_match_all('/<tr>\\s*<td[^>]*>\\s*(\\d{4})\\s*<\\/td>.*?<td[^>]*>\\s*([0-9\\.,-]+)\\s*<\\/td>\\s*<\\/tr>/si', $fallbackHtml, $matches, PREG_SET_ORDER)) {
      return [
        'ok' => false,
        'message' => 'No fue posible parsear la tabla ERP de Damodaran.',
      ];
    }

    $bestYear = 0;
    $erpPct = 0.0;
    foreach ($matches as $row) {
      $year = (int)($row[1] ?? 0);
      $value = $this->parseNumeric((string)($row[2] ?? '0'));
      if ($value !== null && $year > $bestYear && $value > 0.0) {
        $bestYear = $year;
        $erpPct = $value;
      }
    }

    if ($bestYear <= 0 || $erpPct <= 0.0) {
      return [
        'ok' => false,
        'message' => 'Damodaran no devolvio ERP utilizable.',
      ];
    }

    return [
      'ok' => true,
      'erp_pct' => $erpPct,
      'year' => $bestYear,
    ];
  }

  /**
   * @return array{ok:bool,country_risk_premium_pct?:float,adj_default_spread_pct?:float,updated_label?:string,source_label?:string,message?:string}
   */
  private function fetchDamodaranCountryRiskPremium(string $countryName): array
  {
    $url = 'https://pages.stern.nyu.edu/~adamodar/New_Home_Page/datafile/crryprem.htm';
    $html = $this->httpGetText($url, 20);
    if ($html === null || trim($html) === '') {
      return [
        'ok' => false,
        'message' => 'No se pudo leer Damodaran CRP.',
      ];
    }

    $updatedLabel = 'Damodaran CRP vigente en pagina';
    $plain = trim(preg_replace('/\s+/', ' ', strip_tags($html)) ?? '');
    $pattern = '/\\b' . preg_quote($countryName, '/') . '\\b\\s+Central and South America\\s+[A-Za-z0-9\\+\\-]+\\s+(\\d+)\\s+([0-9\\.,]+)%\\s+([0-9\\.,]+)%/i';
    if (!preg_match($pattern, $plain, $match)) {
      return [
        'ok' => false,
        'message' => 'No fue posible encontrar CRP de ' . $countryName . ' en Damodaran.',
      ];
    }

    $defaultSpreadBps = $this->parseNumeric((string)($match[1] ?? '0'));
    $totalRiskPct = $this->parseNumeric((string)($match[2] ?? '0'));
    $countryRiskPct = $this->parseNumeric((string)($match[3] ?? '0'));
    if ($defaultSpreadBps === null || $countryRiskPct === null || $totalRiskPct === null) {
      return [
        'ok' => false,
        'message' => 'Damodaran CRP no devolvio valores numericos validos para ' . $countryName . '.',
      ];
    }

    return [
      'ok' => true,
      'country_risk_premium_pct' => round($countryRiskPct, 6),
      'adj_default_spread_pct' => round($defaultSpreadBps / 100.0, 6),
      'updated_label' => $updatedLabel,
      'source_label' => 'Damodaran CRP/Adj. Default Spread - ' . $countryName,
    ];
  }

  /**
   * @return array{ok:bool,spread_pct?:float,date_label?:string,source_label?:string,message?:string}
   */
  private function fetchFredCountrySpreadProxy(): array
  {
    $colombia = $this->fetchFredSeriesLatest('COLIRLTLT01STM');
    if ((bool)($colombia['ok'] ?? false) !== true) {
      return [
        'ok' => false,
        'message' => (string)($colombia['message'] ?? 'No fue posible leer la serie Colombia 10Y en FRED.'),
      ];
    }

    $usa = $this->fetchFredSeriesLatest('IRLTLT01USM156N');
    if ((bool)($usa['ok'] ?? false) !== true) {
      return [
        'ok' => false,
        'message' => (string)($usa['message'] ?? 'No fue posible leer la serie USA 10Y en FRED.'),
      ];
    }

    $colPct = (float)($colombia['value_pct'] ?? 0.0);
    $usPct = (float)($usa['value_pct'] ?? 0.0);
    $spreadPct = max(0.0, $colPct - $usPct);

    return [
      'ok' => true,
      'spread_pct' => round($spreadPct, 6),
      'date_label' => trim((string)($colombia['date_label'] ?? '')),
      'source_label' => 'FRED/OECD spread COL 10Y - US 10Y',
    ];
  }

  /**
   * @return array{ok:bool,value_pct?:float,date_label?:string,message?:string}
   */
  private function fetchFredSeriesLatest(string $seriesId): array
  {
    $url = 'https://fred.stlouisfed.org/graph/fredgraph.csv?id=' . rawurlencode($seriesId);
    $csv = $this->httpGetText($url, 20);
    if ($csv === null || trim($csv) === '') {
      return [
        'ok' => false,
        'message' => 'No se pudo leer FRED para ' . $seriesId . '.',
      ];
    }

    $lines = preg_split('/\R/', trim($csv)) ?: [];
    $bestDate = '';
    $bestValue = null;
    foreach ($lines as $index => $line) {
      if (!is_string($line) || trim($line) === '') {
        continue;
      }
      if ($index === 0 && str_contains(strtolower($line), 'date')) {
        continue;
      }
      $parts = str_getcsv($line);
      if (count($parts) < 2) {
        continue;
      }
      $date = trim((string)($parts[0] ?? ''));
      $value = $this->parseNumeric((string)($parts[1] ?? ''));
      if ($date === '' || $value === null) {
        continue;
      }
      $bestDate = $date;
      $bestValue = $value;
    }

    if ($bestDate === '' || $bestValue === null) {
      return [
        'ok' => false,
        'message' => 'FRED no devolvio observaciones validas para ' . $seriesId . '.',
      ];
    }

    return [
      'ok' => true,
      'value_pct' => (float)$bestValue,
      'date_label' => $bestDate,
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

  /**
   * @param array<string,mixed> $responseData
   * @return array<string,mixed>|null
   */
  private function extractValues(array $responseData): ?array
  {
    $rf = $this->findNumeric($responseData, [
      'rf_pct',
      'rf',
      'risk_free_rate',
      'riskfreerate',
      'tasa_libre_riesgo',
    ]);
    $rm = $this->findNumeric($responseData, [
      'rm_pct',
      'rm',
      'market_return',
      'marketreturn',
      'retorno_mercado',
    ]);
    $erp = $this->findNumeric($responseData, [
      'erp_pct',
      'erp',
      'equity_risk_premium',
      'equityriskpremium',
      'market_risk_premium',
      'marketriskpremium',
      'prima_mercado',
      'prima_riesgo_mercado',
    ]);
    $betaU = $this->findNumeric($responseData, [
      'beta_u',
      'betau',
      'beta_unlevered',
      'unlevered_beta',
      'beta_desapalancado',
    ]);
    $impuesto = $this->findNumeric($responseData, [
      'impuesto_pct',
      'impuesto',
      'tax_rate',
      'taxrate',
      'tasa_impuesto',
      'corporate_tax_rate',
    ]);
    $embi = $this->findNumeric($responseData, [
      'embi_pct',
      'embi',
      'country_risk_embi',
      'countryrisk_embi',
    ]);
    $cds = $this->findNumeric($responseData, [
      'cds_pct',
      'cds',
      'country_risk_cds',
      'countryrisk_cds',
    ]);

    if ($rm === null && $rf !== null && $erp !== null) {
      $rm = $this->normalizePercent($rf) + $this->normalizePercent($erp);
    }

    if ($rf === null || $rm === null || $betaU === null || $impuesto === null) {
      return null;
    }

    $rfPct = $this->normalizePercent($rf);
    $rmPct = $this->normalizePercent($rm);
    $impuestoPct = $this->normalizePercent($impuesto);
    if ($impuestoPct < 0.0) {
      $impuestoPct = 0.0;
    }
    if ($impuestoPct > 100.0) {
      $impuestoPct = 100.0;
    }

    $now = (new \DateTimeImmutable('now', new \DateTimeZone('America/Bogota')))->format('Y-m-d H:i:s');
    $genericSource = $this->findString($responseData, ['source', 'fuente', 'origin', 'origen']) ?? 'API externa WACC';
    $embiSource = $this->findString($responseData, ['embi_fuente', 'embi_source', 'country_risk_embi_source']) ?? $genericSource;
    $cdsSource = $this->findString($responseData, ['cds_fuente', 'cds_source', 'country_risk_cds_source']) ?? $genericSource;
    $genericUpdatedAt = $this->findString($responseData, ['updated_at', 'fecha_actualizacion', 'last_update', 'last_updated_at']) ?? '';
    $embiUpdatedAt = $this->findString($responseData, ['embi_updated_at', 'embi_fecha', 'embi_date']) ?? $genericUpdatedAt;
    $cdsUpdatedAt = $this->findString($responseData, ['cds_updated_at', 'cds_fecha', 'cds_date']) ?? $genericUpdatedAt;

    return [
      'rf_pct' => round($rfPct, 6),
      'rm_pct' => round($rmPct, 6),
      'beta_u' => round($betaU, 6),
      'impuesto_pct' => round($impuestoPct, 6),
      'embi_pct' => $embi !== null ? round($this->normalizePercent($embi), 6) : 0.0,
      'cds_pct' => $cds !== null ? round($this->normalizePercent($cds), 6) : 0.0,
      'embi_fuente' => $embi !== null ? $embiSource : '',
      'cds_fuente' => $cds !== null ? $cdsSource : '',
      'embi_updated_at' => $embi !== null ? ($embiUpdatedAt !== '' ? $embiUpdatedAt : $now) : '',
      'cds_updated_at' => $cds !== null ? ($cdsUpdatedAt !== '' ? $cdsUpdatedAt : $now) : '',
    ];
  }

  private function normalizePercent(float $value): float
  {
    $abs = abs($value);
    if ($abs <= 1.0) {
      return $value * 100.0;
    }
    return $value;
  }

  /**
   * @param mixed $node
   * @param array<int,string> $aliases
   */
  private function findNumeric(mixed $node, array $aliases): ?float
  {
    $aliasMap = [];
    foreach ($aliases as $alias) {
      $aliasMap[$this->normalizeKey($alias)] = true;
    }

    return $this->findNumericRecursive($node, $aliasMap);
  }

  /**
   * @param mixed $node
   * @param array<int,string> $aliases
   */
  private function findString(mixed $node, array $aliases): ?string
  {
    $aliasMap = [];
    foreach ($aliases as $alias) {
      $aliasMap[$this->normalizeKey($alias)] = true;
    }

    return $this->findStringRecursive($node, $aliasMap);
  }

  /**
   * @param mixed $node
   * @param array<string,bool> $aliasMap
   */
  private function findNumericRecursive(mixed $node, array $aliasMap): ?float
  {
    if (!is_array($node)) {
      return null;
    }

    foreach ($node as $key => $value) {
      if (is_string($key)) {
        $normalizedKey = $this->normalizeKey($key);
        if (isset($aliasMap[$normalizedKey])) {
          $parsed = $this->parseNumeric($value);
          if ($parsed !== null) {
            return $parsed;
          }
        }
      }
    }

    foreach ($node as $value) {
      if (is_array($value)) {
        $found = $this->findNumericRecursive($value, $aliasMap);
        if ($found !== null) {
          return $found;
        }
      }
    }

    return null;
  }

  /**
   * @param mixed $node
   * @param array<string,bool> $aliasMap
   */
  private function findStringRecursive(mixed $node, array $aliasMap): ?string
  {
    if (!is_array($node)) {
      return null;
    }

    foreach ($node as $key => $value) {
      if (!is_string($key)) {
        continue;
      }
      $normalizedKey = $this->normalizeKey($key);
      if (!isset($aliasMap[$normalizedKey])) {
        continue;
      }
      if (is_scalar($value)) {
        $candidate = trim((string)$value);
        if ($candidate !== '') {
          return $candidate;
        }
      }
    }

    foreach ($node as $value) {
      if (!is_array($value)) {
        continue;
      }
      $found = $this->findStringRecursive($value, $aliasMap);
      if ($found !== null) {
        return $found;
      }
    }

    return null;
  }

  private function normalizeKey(string $value): string
  {
    $lower = strtolower(trim($value));
    $normalized = preg_replace('/[^a-z0-9]/', '', $lower);
    return $normalized ?? '';
  }

  private function parseNumeric(mixed $raw): ?float
  {
    if (is_int($raw) || is_float($raw)) {
      return (float)$raw;
    }
    if (!is_string($raw)) {
      return null;
    }

    $value = trim($raw);
    if ($value === '') {
      return null;
    }

    $negativeByParens = false;
    if (preg_match('/^\((.*)\)$/', $value, $match) === 1) {
      $negativeByParens = true;
      $value = (string)($match[1] ?? '');
    }

    $value = str_replace(["\xC2\xA0", ' ', '%'], '', $value);
    $value = preg_replace('/[^0-9,\.\-]/', '', $value) ?? '';
    if ($value === '' || $value === '-' || $value === '.' || $value === ',') {
      return null;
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
      return null;
    }

    $number = (float)$value;
    return $negativeByParens ? -abs($number) : $number;
  }
}
