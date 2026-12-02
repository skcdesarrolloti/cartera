<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\Sync4142Repository;
use RuntimeException;

/** Prepara un solo corte completo; nunca completa vacios ni ajusta patrimonio. */
final class MonthlyBalanceReplacementService
{
  public function prepare(array $parsed, int $year, int $month, int $areaId, array $before): array
  {
    if ($areaId <= 0 || $year < 2000 || $year > 2100 || $month < 1 || $month > 12) {
      throw new RuntimeException('Selecciona una gestion, anio y mes validos.');
    }
    if (!empty($parsed['meta']['invalid_numeric_cells'])) {
      throw new RuntimeException('El archivo contiene importes invalidos. No se prepara un reemplazo.');
    }
    if (count((array)($parsed['records'] ?? [])) > 20000) {
      throw new RuntimeException('El archivo supera 20.000 cuentas por anio. Divide el archivo antes de reemplazar.');
    }
    foreach ((array)($parsed['meta']['issues'] ?? []) as $issue) {
      if (str_contains((string)($issue['reason'] ?? ''), 'repetido')) {
        throw new RuntimeException('Hay cuentas repetidas en el archivo. Corrigelas antes de reemplazar un corte.');
      }
    }
    foreach ((array)($parsed['meta']['areas_in_file'] ?? []) as $area) {
      if ((string)$area !== (string)$areaId) {
        throw new RuntimeException('La gestion indicada en el archivo no coincide con el destino.');
      }
    }
    $cutoff = $parsed['meta']['source_format']['cutoff'] ?? null;
    if (is_array($cutoff) && ((int)$cutoff['year'] !== $year || (int)$cutoff['month'] !== $month)) {
      throw new RuntimeException('La fecha final del balance de prueba no coincide con el corte seleccionado.');
    }
    $values = [];
    $names = [];
    foreach ((array)($parsed['records'] ?? []) as $record) {
      $code = (string)$record['cuenta_aux'];
      if ((int)$record['anio'] !== $year || !in_array(substr($code, 0, 1), ['1','2','3'], true)
        || empty($record['meses_presentes'][$month]) || !isset($record['meses'][$month])) {
        continue;
      }
      if (!is_finite((float)$record['meses'][$month])) {
        throw new RuntimeException('Se encontro un saldo no valido.');
      }
      $values[$code] = round((float)$record['meses'][$month], 2);
      $names[$code] = (string)$record['nombre'];
    }
    if ($values === [] || count($values) > 20000) {
      throw new RuntimeException('No hay un corte de balance valido o supera 20.000 cuentas.');
    }
    $service = new BalanceChartService();
    $leaves = $service->leafValues($values);
    $classes = array_unique(array_map(static fn($code): string => substr((string)$code, 0, 1), array_keys($leaves)));
    if (array_diff(['1','2','3'], $classes) !== []) {
      throw new RuntimeException('El corte debe incluir activo, pasivo y patrimonio, incluso si un saldo es cero.');
    }
    $metrics = $service->metrics($leaves);
    $difference = round($metrics['activo_total'] - $metrics['pasivo_total'] - $metrics['patrimonio'], 2);
    if (abs($difference) > 0.01) {
      throw new RuntimeException('El corte no cuadra. Diferencia: ' . number_format($difference, 2, ',', '.') . '. No se ajusta el patrimonio.');
    }
    foreach (['1'=>'activo_total','2'=>'pasivo_total','3'=>'patrimonio'] as $root => $metric) {
      if (array_key_exists($root, $values) && abs($values[$root] - $metrics[$metric]) > 0.01) {
        throw new RuntimeException('El total de la clase ' . $root . ' no coincide con sus cuentas de detalle.');
      }
    }
    $removed = [];
    foreach ($before as $row) {
      if (abs((float)$row['presupuesto']) > 0.000001) {
        throw new RuntimeException('El corte contiene presupuestos. Este reemplazo no los borra; requiere revision antes de continuar.');
      }
      if (!array_key_exists((string)$row['cuenta_aux'], $leaves)) {
        $removed[] = ['code'=>(string)$row['cuenta_aux'], 'name'=>(string)$row['nombre'], 'value'=>(float)$row['resultado']];
      }
    }
    return ['area_id'=>$areaId, 'year'=>$year, 'month'=>$month, 'values'=>$leaves, 'names'=>$names,
      'metrics'=>$metrics, 'difference'=>$difference, 'previous_count'=>count($before),
      'removed'=>$removed, 'before_hash'=>Sync4142Repository::balanceMonthFingerprint($before)];
  }
}
