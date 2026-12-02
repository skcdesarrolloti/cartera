<?php

declare(strict_types=1);

require dirname(__DIR__) . '/autoload.php';

use App\Infrastructure\Database;
use App\Repositories\IndicadoresFinancierosRepository;
use App\Services\IndicadoresFinancierosService;

$opts = getopt('', ['area::', 'anio::', 'modo::', 'perfil::', 'out::']);

$areaId = isset($opts['area']) ? max(1, (int)$opts['area']) : 1;
$anio = isset($opts['anio']) ? max(2000, (int)$opts['anio']) : (int)date('Y');
$modo = isset($opts['modo']) && strtolower((string)$opts['modo']) === 'presupuesto' ? 'presupuesto' : 'resultado';
$perfil = isset($opts['perfil']) && strtolower((string)$opts['perfil']) === 'gerencial' ? 'gerencial' : 'niif';
$defaultOut = dirname(__DIR__, 2) . '/tmp/auditoria_indicadores_area_' . $areaId . '_anio_' . $anio . '.md';
$outPath = isset($opts['out']) && trim((string)$opts['out']) !== '' ? (string)$opts['out'] : $defaultOut;

if (!is_dir(dirname($outPath))) {
  @mkdir(dirname($outPath), 0775, true);
}

$db = Database::connection();
$repository = new IndicadoresFinancierosRepository($db);
$service = new IndicadoresFinancierosService($repository);

$schemaOk = $repository->hasIndicatorSchema();
$report = $service->buildIndicatorsReport($areaId, $anio, $modo, '', $perfil);

$rows = isset($report['rows']) && is_array($report['rows']) ? $report['rows'] : [];
$summary = isset($report['summary']) && is_array($report['summary']) ? $report['summary'] : [];
$calculationRows = isset($report['calculation_rows']) && is_array($report['calculation_rows']) ? $report['calculation_rows'] : [];
$componentChecklist = isset($report['component_checklist']['rows']) && is_array($report['component_checklist']['rows'])
  ? $report['component_checklist']['rows']
  : [];
$auditRows = isset($report['audit_rows']) && is_array($report['audit_rows']) ? $report['audit_rows'] : [];

$calcByCode = [];
foreach ($calculationRows as $calcRow) {
  if (!is_array($calcRow)) {
    continue;
  }
  $code = strtoupper(trim((string)($calcRow['codigo'] ?? '')));
  if ($code !== '') {
    $calcByCode[$code] = $calcRow;
  }
}

usort($rows, static function (array $a, array $b): int {
  $ac = strtoupper(trim((string)($a['codigo'] ?? '')));
  $bc = strtoupper(trim((string)($b['codigo'] ?? '')));
  return $ac <=> $bc;
});

$fmt = static function ($value, int $decimals = 2): string {
  if ($value === null || $value === '') {
    return 'N/A';
  }
  if (!is_numeric((string)$value)) {
    return (string)$value;
  }
  return number_format((float)$value, $decimals, ',', '.');
};

$lines = [];
$lines[] = '# Auditoria de Indicadores';
$lines[] = '';
$lines[] = '- Fecha: ' . date('Y-m-d H:i:s');
$lines[] = '- Area: ' . $areaId;
$lines[] = '- Anio: ' . $anio;
$lines[] = '- Modo: ' . $modo;
$lines[] = '- Perfil ingresos: ' . $perfil;
$lines[] = '- Esquema completo indicadores: ' . ($schemaOk ? 'SI' : 'NO');
$lines[] = '- Indicadores encontrados: ' . (int)($summary['indicadores'] ?? count($rows));
$lines[] = '- Con valor: ' . (int)($summary['con_valor'] ?? 0) . ' | Sin valor: ' . (int)($summary['sin_valor'] ?? 0);
$lines[] = '';

if (!$schemaOk) {
  $lines[] = '## Alerta de entorno';
  $lines[] = 'No existe el esquema de tablas de indicadores en esta base local.';
  $lines[] = 'La auditoria aqui puede salir vacia o parcial.';
  $lines[] = '';
}

$lines[] = '## Recorrido Indicador por Indicador';
$lines[] = '';

foreach ($rows as $row) {
  $code = strtoupper(trim((string)($row['codigo'] ?? '')));
  $name = trim((string)($row['nombre'] ?? $code));
  $unit = strtolower(trim((string)($row['unidad'] ?? '')));
  $formula = trim((string)($row['formula'] ?? ''));
  $annual = (array_key_exists('anual', $row) && $row['anual'] !== null && is_numeric((string)$row['anual'])) ? (float)$row['anual'] : null;
  $meta = (array_key_exists('meta', $row) && $row['meta'] !== null && is_numeric((string)$row['meta'])) ? (float)$row['meta'] : null;
  $metaRec = (array_key_exists('meta_recomendada', $row) && $row['meta_recomendada'] !== null && is_numeric((string)$row['meta_recomendada'])) ? (float)$row['meta_recomendada'] : null;
  $err = trim((string)($row['error'] ?? ''));
  $metaSource = $meta !== null ? 'Configurada' : ($metaRec !== null ? 'Sugerida' : 'Sin meta');

  $lines[] = '### ' . $code . ' - ' . $name;
  $lines[] = '- Unidad: ' . ($unit !== '' ? $unit : 'N/A');
  $lines[] = '- Formula: `' . ($formula !== '' ? $formula : 'N/A') . '`';
  $lines[] = '- Valor anual: ' . $fmt($annual) . ($unit === '%' ? '%' : '');
  $lines[] = '- Meta activa: ' . ($meta !== null ? $fmt($meta) : ($metaRec !== null ? $fmt($metaRec) : 'N/A')) . ($unit === '%' ? '%' : '') . ' (' . $metaSource . ')';

  if ($code !== '' && isset($calcByCode[$code]) && is_array($calcByCode[$code])) {
    $calc = $calcByCode[$code];
    $components = isset($calc['componentes']) && is_array($calc['componentes']) ? $calc['componentes'] : [];
    $resultAccounts = isset($calc['cuentas_resultado']) && is_array($calc['cuentas_resultado']) ? $calc['cuentas_resultado'] : [];
    $balanceAccounts = isset($calc['cuentas_balance']) && is_array($calc['cuentas_balance']) ? $calc['cuentas_balance'] : [];
    $componentList = $components !== [] ? implode(', ', array_map('strval', $components)) : 'N/A';
    $lines[] = '- Componentes usados: ' . $componentList;

    $resumeAccounts = static function (array $accounts): string {
      if ($accounts === []) {
        return 'N/A';
      }
      $items = [];
      foreach ($accounts as $account) {
        if (!is_array($account)) {
          continue;
        }
        $acc = (string)($account['cuenta_codigo'] ?? '');
        $mode = (string)($account['match_mode'] ?? '');
        $sign = ((int)($account['signo'] ?? 1)) < 0 ? '-' : '+';
        if ($acc === '') {
          continue;
        }
        $items[] = $acc . '[' . $mode . ',' . $sign . ']';
      }
      if ($items === []) {
        return 'N/A';
      }
      return implode('; ', array_slice($items, 0, 15));
    };

    $lines[] = '- Cuentas resultado: ' . $resumeAccounts($resultAccounts);
    $lines[] = '- Cuentas balance: ' . $resumeAccounts($balanceAccounts);
  } else {
    $lines[] = '- Componentes usados: N/A';
    $lines[] = '- Cuentas resultado: N/A';
    $lines[] = '- Cuentas balance: N/A';
  }

  $flags = [];
  if ($err !== '') {
    $flags[] = 'Error de calculo: ' . $err;
  }
  if ($annual === null) {
    $flags[] = 'Sin valor anual';
  }
  if ($meta === null && $metaRec === null) {
    $flags[] = 'Sin meta (ni configurada ni sugerida)';
  }
  if ($unit === '%' && $annual !== null && abs($annual) <= 1.2) {
    $flags[] = 'Valor porcentual bajo (validar si el negocio espera escala mayor)';
  }
  if ($flags === []) {
    $lines[] = '- Hallazgo: sin alertas tecnicas basicas';
  } else {
    $lines[] = '- Hallazgos:';
    foreach ($flags as $flag) {
      $lines[] = '  - ' . $flag;
    }
  }
  $lines[] = '';
}

$lines[] = '## Checklist de Componentes';
$lines[] = '';
if ($componentChecklist === []) {
  $lines[] = '- Sin registros de checklist de componentes.';
} else {
  foreach ($componentChecklist as $componentRow) {
    if (!is_array($componentRow)) {
      continue;
    }
    $status = strtolower(trim((string)($componentRow['estado'] ?? '')));
    if ($status === 'ok') {
      continue;
    }
    $lines[] = '- ' . (string)($componentRow['codigo'] ?? 'N/A')
      . ' | estado=' . ($status !== '' ? $status : 'N/A')
      . ' | criterio=' . trim((string)($componentRow['criterio'] ?? ''));
  }
}
$lines[] = '';

$lines[] = '## Semaforo de Riesgo (Auditoria)';
$lines[] = '';
if ($auditRows === []) {
  $lines[] = '- Sin registros de auditoria.';
} else {
  foreach ($auditRows as $audit) {
    if (!is_array($audit)) {
      continue;
    }
    $code = strtoupper(trim((string)($audit['codigo'] ?? '')));
    $status = strtolower(trim((string)($audit['estado'] ?? '')));
    if ($status === 'verde' || $status === 'ok' || $status === '') {
      continue;
    }
    $lines[] = '- ' . $code . ' | ' . $status . ' | ' . trim((string)($audit['detalle'] ?? ''));
  }
}
$lines[] = '';

$content = implode(PHP_EOL, $lines) . PHP_EOL;
file_put_contents($outPath, $content);

echo 'Reporte generado: ' . $outPath . PHP_EOL;
