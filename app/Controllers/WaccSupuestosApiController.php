<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Infrastructure\Database;
use App\Repositories\WaccCapmRepository;
use App\Services\WaccSupuestosApiService;

final class WaccSupuestosApiController
{
  public function __construct(private Request $request) {}

  public function handle(): void
  {
    $areaId = max(0, (int)$this->request->input('area_id', 0));
    $anio = max(2000, min(3000, (int)$this->request->input('anio', (int)date('Y'))));
    $mes = max(1, min(12, (int)$this->request->input('mes', (int)date('n'))));

    if (!$this->isAuthorized()) {
      $this->jsonResponse(401, [
        'ok' => false,
        'message' => 'No autorizado para consultar la API de supuestos WACC.',
      ]);
      return;
    }

    $repository = new WaccCapmRepository(Database::connection());
    $service = new WaccSupuestosApiService();
    $source = $service->resolveInternalValues($areaId, $anio, $mes);
    $supuestos = $repository->getSupuestos($areaId, $anio);
    if (!is_array($source)) {
      if (is_array($supuestos)) {
        $source = [
          'area_id' => $areaId,
          'anio' => $anio,
          'mes' => $mes,
          'rf_pct' => (float)($supuestos['rf_pct'] ?? 9.14),
          'rm_pct' => (float)($supuestos['rm_pct'] ?? 14.00),
          'beta_u' => (float)($supuestos['beta_u'] ?? 0.135),
          'impuesto_pct' => (float)($supuestos['impuesto_pct'] ?? 35.00),
          'fuente' => 'fallback_supuestos',
          'updated_at' => '',
        ];
      } else {
        $source = [
          'area_id' => $areaId,
          'anio' => $anio,
          'mes' => $mes,
          'rf_pct' => 9.14,
          'rm_pct' => 14.00,
          'beta_u' => 0.135,
          'impuesto_pct' => 35.00,
          'fuente' => 'fallback_default',
          'updated_at' => '',
        ];
      }
    }

    $payload = [
      'ok' => true,
      'source' => 'wacc_interna',
      'area_id' => $areaId,
      'anio' => $anio,
      'mes' => $mes,
      'resolved_area_id' => (int)($source['area_id'] ?? 0),
      'resolved_anio' => (int)($source['anio'] ?? 0),
      'resolved_mes' => (int)($source['mes'] ?? 0),
      'cut_label' => (string)($source['cut_label'] ?? ''),
      'historical_cut_applied' => (bool)($source['historical_cut_applied'] ?? false),
      'updated_at' => (string)($source['updated_at'] ?? ''),
      'fuente' => (string)($source['fuente'] ?? 'manual'),
      'rf_pct' => (float)($source['rf_pct'] ?? 0.0),
      'rm_pct' => (float)($source['rm_pct'] ?? 0.0),
      'beta_u' => (float)($source['beta_u'] ?? 0.0),
      'impuesto_pct' => (float)($source['impuesto_pct'] ?? 0.0),
      'embi_pct' => (float)($source['embi_pct'] ?? 0.0),
      'cds_pct' => (float)($source['cds_pct'] ?? 0.0),
      'embi_fuente' => (string)($source['embi_fuente'] ?? ''),
      'cds_fuente' => (string)($source['cds_fuente'] ?? ''),
      'embi_updated_at' => (string)($source['embi_updated_at'] ?? ''),
      'cds_updated_at' => (string)($source['cds_updated_at'] ?? ''),
      'prima_pais_pct' => (float)($supuestos['prima_pais_pct'] ?? 0.0),
      'prima_tamano_pct' => (float)($supuestos['prima_tamano_pct'] ?? 0.0),
      'prima_especifica_pct' => (float)($supuestos['prima_especifica_pct'] ?? 0.0),
      'data' => [
        'rf_pct' => (float)($source['rf_pct'] ?? 0.0),
        'rm_pct' => (float)($source['rm_pct'] ?? 0.0),
        'beta_u' => (float)($source['beta_u'] ?? 0.0),
        'impuesto_pct' => (float)($source['impuesto_pct'] ?? 0.0),
        'embi_pct' => (float)($source['embi_pct'] ?? 0.0),
        'cds_pct' => (float)($source['cds_pct'] ?? 0.0),
        'embi_fuente' => (string)($source['embi_fuente'] ?? ''),
        'cds_fuente' => (string)($source['cds_fuente'] ?? ''),
        'embi_updated_at' => (string)($source['embi_updated_at'] ?? ''),
        'cds_updated_at' => (string)($source['cds_updated_at'] ?? ''),
        'fuente' => (string)($source['fuente'] ?? 'manual'),
        'cut_label' => (string)($source['cut_label'] ?? ''),
        'historical_cut_applied' => (bool)($source['historical_cut_applied'] ?? false),
        'prima_pais_pct' => (float)($supuestos['prima_pais_pct'] ?? 0.0),
        'prima_tamano_pct' => (float)($supuestos['prima_tamano_pct'] ?? 0.0),
        'prima_especifica_pct' => (float)($supuestos['prima_especifica_pct'] ?? 0.0),
      ],
    ];

    $this->jsonResponse(200, $payload);
  }

  private function isAuthorized(): bool
  {
    $expectedToken = $this->configuredToken();
    if ($expectedToken === '') {
      return true;
    }

    $candidate = trim((string)$this->request->input('token', ''));
    if ($candidate !== '' && hash_equals($expectedToken, $candidate)) {
      return true;
    }

    $authHeader = trim((string)$this->request->server('HTTP_AUTHORIZATION', ''));
    if ($authHeader === '') {
      $authHeader = trim((string)$this->request->server('REDIRECT_HTTP_AUTHORIZATION', ''));
    }
    if ($authHeader !== '' && preg_match('/^Bearer\s+(.+)$/i', $authHeader, $match) === 1) {
      $bearer = trim((string)($match[1] ?? ''));
      if ($bearer !== '' && hash_equals($expectedToken, $bearer)) {
        return true;
      }
    }

    return false;
  }

  private function configuredToken(): string
  {
    $envToken = getenv('WACC_SUPUESTOS_API_TOKEN');
    if ($envToken !== false) {
      return trim((string)$envToken);
    }

    $configPath = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'wacc_api.php';
    if (is_file($configPath)) {
      $config = require $configPath;
      if (is_array($config)) {
        return trim((string)($config['token'] ?? ''));
      }
    }
    return '';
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
}
