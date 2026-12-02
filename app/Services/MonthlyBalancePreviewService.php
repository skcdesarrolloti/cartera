<?php

declare(strict_types=1);

namespace App\Services;

/** Analisis puro del archivo y una fotografia de lectura; nunca persiste datos. */
final class MonthlyBalancePreviewService
{
  public function build(array $parsed, array $existing, string $field): array
  {
    $field = $field === 'resultado' ? 'resultado' : 'presupuesto';
    $records = (array)($parsed['records'] ?? []);
    $warnings = [];
    $errors = [];
    $byPeriod = [];
    $classes = [];
    $years = [];
    if (!empty($parsed['meta']['invalid_numeric_cells'])) {
      $errors[] = 'Hay ' . (int)$parsed['meta']['invalid_numeric_cells'] . ' valores mensuales no validos. Los totales calculados no deben considerarse validados hasta corregirlos.';
    }
    if (count($records) > 20000) {
      throw new \RuntimeException('El archivo supera 20.000 cuentas por anio. Divide el archivo para revisarlo completo. No se guardo informacion.');
    }
    foreach ($records as $record) {
      $year = (int)$record['anio'];
      $code = (string)$record['cuenta_aux'];
      $years[$year] = true;
      $classes[substr($code, 0, 1)] = true;
      foreach ((array)($record['meses_presentes'] ?? []) as $month => $present) {
        if (!$present) {
          continue;
        }
        $key = sprintf('%04d-%02d', $year, $month);
        $byPeriod[$key]['year'] = $year;
        $byPeriod[$key]['month'] = (int)$month;
        $byPeriod[$key]['accounts'][$code] = [
          'value' => (float)$record['meses'][$month],
          'name' => (string)$record['nombre'],
        ];
      }
    }
    if ($records === []) {
      $errors[] = 'No hay cuentas reconocidas con los filtros seleccionados. Revisa las filas descartadas y el anio del archivo.';
    }
    $hasBalance = isset($classes[1]) || isset($classes[2]) || isset($classes[3]);
    $type = $hasBalance ? 'Balance mensual' : 'Ingresos y gastos / otras cuentas';
    if (!$hasBalance && $records !== []) {
      $warnings[] = 'El archivo no contiene clases 1, 2 o 3. No sirve para completar activo, pasivo y patrimonio del ESF.';
    }
    if (count((array)($parsed['meta']['sheets'] ?? [])) > 1) {
      $warnings[] = 'Se revisa una sola hoja. Para validar otro corte, elige su hoja y vuelve a adjuntar el archivo en esta pantalla.';
    }
    if (!empty($parsed['meta']['issues'])) {
      $warnings[] = 'Hay filas descartadas, anios inferidos o valores repetidos. Revisa el detalle de lectura.';
    }
    if (!empty($parsed['meta']['areas_in_file'])) {
      $warnings[] = 'El archivo menciona gestiones: ' . implode(', ', $parsed['meta']['areas_in_file']) . '. El cargador usa la gestion de destino de pantalla, no esas columnas. Verifica que coincidan.';
    }
    ksort($byPeriod, SORT_STRING);
    $missingValues = [];
    $missingValueCount = 0;
    $codesByYear = [];
    $parentCodes = [];
    foreach ($records as $record) {
      $codesByYear[(int)$record['anio']][] = (string)$record['cuenta_aux'];
    }
    foreach ($codesByYear as $year => $codes) {
      sort($codes, SORT_STRING);
      foreach ($codes as $index => $code) {
        $next = $codes[$index + 1] ?? '';
        if (strlen($next) > strlen($code) && str_starts_with($next, $code)) {
          $parentCodes[$year][$code] = true;
        }
      }
    }
    foreach ($records as $record) {
      $code = (string)$record['cuenta_aux'];
      $year = (int)$record['anio'];
      // El detalle se muestra sin repetir las cuentas padre del archivo.
      if (isset($parentCodes[$year][$code])) {
        continue;
      }
      foreach ($byPeriod as $period) {
        $month = $period['month'];
        if ($period['year'] !== $year || !empty($record['meses_presentes'][$month])) {
          continue;
        }
        $missingValueCount++;
        if (count($missingValues) < 200) {
          $missingValues[] = ['year' => $year, 'month' => $month, 'code' => $code,
            'name' => (string)$record['nombre'],
            'before' => $existing[$code . '|' . $year . '|' . $month][$field] ?? null];
        }
      }
    }
    if ($missingValueCount > 0) {
      $warnings[] = $missingValueCount . ' saldos de detalle sin informacion en los meses reconocidos. No equivalen a cero y no deben reemplazar lo guardado. El cuadre usa solo los datos presentes; revisa la integridad del corte.';
    }
    $monthly = [];
    $changes = [];
    $counts = ['new' => 0, 'same' => 0, 'different' => 0, 'inactive' => 0];
    $accepted = [];
    foreach ($byPeriod as $period) {
      $accounts = (array)$period['accounts'];
      $codes = array_map('strval', array_keys($accounts));
      sort($codes, SORT_STRING);
      $totals = [1 => 0.0, 2 => 0.0, 3 => 0.0];
      $presentClasses = [];
      $parents = 0;
      $leafCount = 0;
      foreach ($codes as $index => $code) {
        // La jerarquia se resuelve por mes: un hijo de febrero no elimina enero.
        $next = $codes[$index + 1] ?? '';
        if ($next !== '' && strlen($next) > strlen($code) && str_starts_with($next, $code)) {
          $parents++;
          continue;
        }
        $leafCount++;
        $value = round((float)$accounts[$code]['value'], 2);
        $class = (int)substr($code, 0, 1);
        if (array_key_exists($class, $totals)) {
          $totals[$class] += $value;
          $presentClasses[$class] = true;
        }
        $accepted[$period['year'] . '|' . $code] = true;
        $key = $code . '|' . $period['year'] . '|' . $period['month'];
        $before = $existing[$key] ?? null;
        $old = $before !== null ? (float)$before[$field] : null;
        $state = $old === null ? 'new' : (abs($old - $value) <= 0.009 ? 'same' : 'different');
        $counts[$state]++;
        if ($before !== null && (int)($before['activo'] ?? 1) === 0) {
          $counts['inactive']++;
        }
        if (count($changes) < 200) {
          $changes[] = ['year' => $period['year'], 'month' => $period['month'], 'code' => $code,
            'name' => $accounts[$code]['name'], 'before' => $old, 'file' => $value, 'state' => $state];
        }
      }
      $missing = array_values(array_diff([1, 2, 3], array_keys($presentClasses)));
      $difference = round($totals[1] - $totals[2] - $totals[3], 2);
      $status = !$hasBalance ? 'No aplica' : ($missing !== [] ? 'Incompleto' : (abs($difference) <= 0.01 ? 'Cuadra' : 'Descuadrado'));
      $rootMismatch = [];
      foreach ([1, 2, 3] as $root) {
        if (isset($accounts[$root]) && abs((float)$accounts[$root]['value'] - $totals[$root]) > 0.01) {
          $rootMismatch[] = (string)$root;
        }
      }
      if ($rootMismatch !== []) {
        $errors[] = $period['year'] . '/' . $period['month'] . ': el detalle no coincide con los totales de las clases ' . implode(', ', $rootMismatch) . '.';
      }
      if ($hasBalance && $status !== 'Cuadra') {
        $errors[] = $period['year'] . '/' . $period['month'] . ': balance ' . strtolower($status) . '.';
      }
      $monthly[] = ['year' => $period['year'], 'month' => $period['month'], 'assets' => round($totals[1], 2),
        'liabilities' => round($totals[2], 2), 'equity' => round($totals[3], 2),
        'difference' => $difference, 'status' => $status, 'missing_classes' => $missing,
        'accounts' => $leafCount, 'excluded_parents' => $parents];
    }
    if ($counts['different'] > 0) {
      $warnings[] = $counts['different'] . ' valores del archivo difieren de los guardados. Esta vista previa no los reemplaza.';
    }
    if ($records !== [] && $monthly === []) {
      $errors[] = 'No se reconocieron saldos mensuales. Los encabezados de acumulados no se consideran automaticamente saldos de balance.';
    }
    if ($counts['inactive'] > 0) {
      $warnings[] = 'Hay coincidencias con cuentas inactivas en el catalogo. Revisarlas antes de cualquier importacion.';
    }
    $missingMonths = [];
    foreach (array_keys($years) as $year) {
      $months = [];
      foreach ($monthly as $row) {
        if ($row['year'] === $year) {
          $months[] = $row['month'];
        }
      }
      $missingMonths[$year] = array_values(array_diff(range(1, 12), $months));
    }
    $years = array_keys($years);
    sort($years, SORT_NUMERIC);
    return ['meta' => (array)($parsed['meta'] ?? []), 'years' => $years, 'type' => $type,
      'field' => $field, 'monthly' => $monthly, 'missing_months' => $missingMonths,
      'counts' => $counts, 'changes' => $changes, 'accounts' => count($accepted),
      'missing_values' => $missingValues, 'missing_value_count' => $missingValueCount,
      'errors' => $errors, 'warnings' => $warnings, 'read_only' => true];
  }
}
