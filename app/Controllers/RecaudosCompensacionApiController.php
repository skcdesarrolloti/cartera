<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Infrastructure\Database;
use App\Repositories\OtrosIndicadoresMensualesRepository;
use Throwable;

final class RecaudosCompensacionApiController
{
  public function __construct(private Request $request) {}

  public function handle(): void
  {
    if ($this->request->method() !== 'GET') {
      $this->jsonResponse(405, [
        'success' => false,
        'message' => 'Metodo no permitido. Usa GET.',
      ]);
      return;
    }

    $areaId = max(1, (int)$this->request->input('area_id', 1));
    $year = (int)$this->request->input('anio', (int)$this->request->input('year', (int)date('Y')));
    $mesNum = (int)$this->request->input('mes_num', (int)$this->request->input('mes', (int)date('n')));

    if ($year < 2000 || $mesNum < 1 || $mesNum > 12) {
      $this->jsonResponse(400, [
        'success' => false,
        'message' => 'Parametros invalidos: area_id, anio/year y mes_num/mes (1-12).',
      ]);
      return;
    }

    try {
      $repo = new OtrosIndicadoresMensualesRepository(Database::connection());
      $rows = $repo->monthlyRowsByYears($areaId, [$year]);
      $rowsMes = array_values(array_filter($rows, static fn(array $row): bool => (int)($row['mes'] ?? 0) === $mesNum));

      $result = $this->buildPayload($areaId, $year, $mesNum, $rowsMes);
      $this->jsonResponse(200, $result);
    } catch (Throwable $e) {
      $this->jsonResponse(500, [
        'success' => false,
        'message' => 'Error consultando indicadores de recaudos.',
        'detail' => $e->getMessage(),
      ]);
    }
  }

  private function buildPayload(int $areaId, int $year, int $mesNum, array $rows): array
  {
    $tokensFactTotal = $this->normalizeTokens([
      'VALOR FACTURADO EN EL MES',
      'FACTURADO EN EL MES',
      'FACTURACION TOTAL',
      'FACTURADO',
      'FACTURACION',
    ]);
    $tokensFactArr = $this->normalizeTokens(['FACTURACION ARRENDATARIOS', 'FACTURACION ARRENDATARIO']);
    $tokensFactNew = $this->normalizeTokens(['FACTURACION NUEVOS NEGOCIOS', 'FACTURACION NEGOCIOS NUEVOS']);
    $tokensRecaudoTotal = $this->normalizeTokens(['RECAUDOS TOTALES', 'RECAUDO TOTAL']);
    $tokensSaldo = $this->normalizeTokens(['SALDOS DE CARTERA', 'SALDO DE CARTERA', 'SALDO CARTERA']);
    $tokensPrimera = $this->normalizeTokens(['RECAUDOS PRIMERA FECHA', 'RECAUDO PRIMERA FECHA']);
    $tokensIncumplimiento = $this->normalizeTokens([
      'INCUMPLIMIENTO DE CONTRATOS',
      'INCUMPLIMIENTO DE CONTRATO',
      'INCUMPLIMIENTO CONTRATOS',
      'INCUMPLIMIENTO CONTRATO',
    ]);

    $tokensRatioEfectividad = $this->normalizeTokens(['EFECTIVIDAD DEL RECAUDO TOTAL', 'EFECTIVIDAD RECAUDO TOTAL']);
    $tokensRatioSaldoFact = $this->normalizeTokens([
      'SALDO DE CARTERA FACTURACION',
      'SALDO DE CARTERA/FACTURACION',
      'SALDO CARTERA FACTURACION',
      'SALDO CARTERA/FACTURACION',
    ]);
    $tokensRatioPrimera = $this->normalizeTokens([
      'EFECTIVIDAD DEL RECAUDO PRIMERA FECHA',
      'EFECTIVIDAD RECAUDO PRIMERA FECHA',
    ]);

    $fact = [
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
    $recaudo = ['presupuesto' => 0.0, 'resultado' => 0.0];
    $saldo = ['presupuesto' => 0.0, 'resultado' => 0.0];
    $primera = ['presupuesto' => 0.0, 'resultado' => 0.0];
    $incumplimiento = ['presupuesto' => 0.0, 'resultado' => 0.0];

    $ratioDirectoEfectividad = null;
    $ratioDirectoSaldoFact = null;
    $ratioDirectoPrimera = null;

    foreach ($rows as $row) {
      $indicatorRaw = trim((string)($row['indicador'] ?? ''));
      if ($indicatorRaw === '') continue;
      $indicator = $this->normalizeText($indicatorRaw);
      if ($indicator === '') continue;

      $presupuesto = is_numeric($row['presupuesto'] ?? null) ? (float)$row['presupuesto'] : 0.0;
      $resultado = is_numeric($row['resultado'] ?? null) ? (float)$row['resultado'] : 0.0;

      if ($this->matchesAny($indicator, $tokensFactTotal)) {
        $fact['total_presupuesto'] += $presupuesto;
        $fact['total_resultado'] += $resultado;
        $fact['total_found'] = true;
      } elseif ($this->matchesAny($indicator, $tokensFactArr)) {
        $fact['arr_presupuesto'] += $presupuesto;
        $fact['arr_resultado'] += $resultado;
        $fact['arr_found'] = true;
        $fact['components_presupuesto'] += $presupuesto;
        $fact['components_resultado'] += $resultado;
      } elseif ($this->matchesAny($indicator, $tokensFactNew)) {
        $fact['new_presupuesto'] += $presupuesto;
        $fact['new_resultado'] += $resultado;
        $fact['new_found'] = true;
        $fact['components_presupuesto'] += $presupuesto;
        $fact['components_resultado'] += $resultado;
      }

      if ($this->matchesAny($indicator, $tokensRecaudoTotal)) {
        $recaudo['presupuesto'] += $presupuesto;
        $recaudo['resultado'] += $resultado;
      }
      if ($this->matchesAny($indicator, $tokensSaldo)) {
        $saldo['presupuesto'] += $presupuesto;
        $saldo['resultado'] += $resultado;
      }
      if ($this->matchesAny($indicator, $tokensPrimera)) {
        $primera['presupuesto'] += $presupuesto;
        $primera['resultado'] += $resultado;
      }
      if ($this->matchesAny($indicator, $tokensIncumplimiento)) {
        $incumplimiento['presupuesto'] += $presupuesto;
        $incumplimiento['resultado'] += $resultado;
      }
      if ($this->matchesAny($indicator, $tokensRatioEfectividad)) {
        $ratioDirectoEfectividad = $resultado;
      }
      if ($this->matchesAny($indicator, $tokensRatioSaldoFact)) {
        $ratioDirectoSaldoFact = $resultado;
      }
      if ($this->matchesAny($indicator, $tokensRatioPrimera)) {
        $ratioDirectoPrimera = $resultado;
      }
    }

    if ($fact['total_found']) {
      $factPresupuesto = $fact['total_presupuesto'];
      $factResultado = $fact['total_resultado'];
    } elseif ($fact['arr_found']) {
      $factPresupuesto = $fact['arr_presupuesto'];
      $factResultado = $fact['arr_resultado'];
    } elseif ($fact['new_found']) {
      $factPresupuesto = $fact['new_presupuesto'];
      $factResultado = $fact['new_resultado'];
    } else {
      $factPresupuesto = $fact['components_presupuesto'];
      $factResultado = $fact['components_resultado'];
    }

    $ratio = static fn(float $num, float $den): float => abs($den) > 0.000001 ? (($num / $den) * 100.0) : 0.0;

    $efectividadRecaudo = $ratio((float)$recaudo['resultado'], (float)$factResultado);
    $saldoFacturacion = $ratio((float)$saldo['resultado'], (float)$factResultado);
    $efectividadPrimera = $ratio((float)$primera['resultado'], (float)$primera['presupuesto']);

    if (($efectividadRecaudo === 0.0 || !is_finite($efectividadRecaudo)) && is_numeric($ratioDirectoEfectividad)) {
      $efectividadRecaudo = (float)$ratioDirectoEfectividad;
    }
    if (($saldoFacturacion === 0.0 || !is_finite($saldoFacturacion)) && is_numeric($ratioDirectoSaldoFact)) {
      $saldoFacturacion = (float)$ratioDirectoSaldoFact;
    }
    if (($efectividadPrimera === 0.0 || !is_finite($efectividadPrimera)) && is_numeric($ratioDirectoPrimera)) {
      $efectividadPrimera = (float)$ratioDirectoPrimera;
    }

    $coverage = 0;
    if (abs((float)$factPresupuesto) > 0.000001 || abs((float)$factResultado) > 0.000001) $coverage++;
    if (abs((float)$recaudo['presupuesto']) > 0.000001 || abs((float)$recaudo['resultado']) > 0.000001) $coverage++;
    if (abs((float)$saldo['presupuesto']) > 0.000001 || abs((float)$saldo['resultado']) > 0.000001) $coverage++;
    if (abs((float)$primera['presupuesto']) > 0.000001 || abs((float)$primera['resultado']) > 0.000001 || is_numeric($ratioDirectoPrimera)) $coverage++;
    if (abs((float)$incumplimiento['presupuesto']) > 0.000001 || abs((float)$incumplimiento['resultado']) > 0.000001) $coverage++;

    return [
      'success' => true,
      'source' => 'cartera_recaudos_api',
      'area_id' => $areaId,
      'anio' => $year,
      'mes_num' => $mesNum,
      'rows_found' => count($rows),
      'coverage_score' => $coverage,
      'indicadores' => [
        'facturacion_total' => [
          'presupuesto' => round((float)$factPresupuesto, 2),
          'resultado' => round((float)$factResultado, 2),
        ],
        'recaudo_total' => [
          'presupuesto' => round((float)$recaudo['presupuesto'], 2),
          'resultado' => round((float)$recaudo['resultado'], 2),
        ],
        'saldo_cartera_fin_mes' => [
          'presupuesto' => round((float)$saldo['presupuesto'], 2),
          'resultado' => round((float)$saldo['resultado'], 2),
        ],
        'recaudo_primera_fecha' => [
          'presupuesto' => round((float)$primera['presupuesto'], 2),
          'resultado' => round((float)$primera['resultado'], 2),
        ],
        'incumplimiento_contratos' => [
          'presupuesto' => round((float)$incumplimiento['presupuesto'], 2),
          'resultado' => round((float)$incumplimiento['resultado'], 2),
        ],
      ],
      'ratios' => [
        'efectividad_recaudo_total_pct' => round((float)$efectividadRecaudo, 4),
        'saldo_cartera_facturacion_pct' => round((float)$saldoFacturacion, 4),
        'efectividad_recaudo_primera_fecha_pct' => round((float)$efectividadPrimera, 4),
      ],
    ];
  }

  private function normalizeText(string $value): string
  {
    $txt = trim($value);
    if ($txt === '') return '';
    if (function_exists('iconv')) {
      $ascii = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $txt);
      if (is_string($ascii) && $ascii !== '') {
        $txt = $ascii;
      }
    }
    $txt = strtoupper($txt);
    $txt = preg_replace('/[^A-Z0-9 ]+/', ' ', $txt) ?? '';
    $txt = preg_replace('/\s+/', ' ', $txt) ?? '';
    return trim($txt);
  }

  private function normalizeTokens(array $tokens): array
  {
    $out = [];
    foreach ($tokens as $token) {
      $norm = $this->normalizeText((string)$token);
      if ($norm !== '') $out[] = $norm;
    }
    return $out;
  }

  private function matchesAny(string $haystack, array $tokens): bool
  {
    if ($haystack === '' || $tokens === []) return false;
    foreach ($tokens as $token) {
      if ($token !== '' && str_contains($haystack, (string)$token)) {
        return true;
      }
    }
    return false;
  }

  private function jsonResponse(int $status, array $payload): void
  {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
  }
}

