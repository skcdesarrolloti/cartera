<?php
declare(strict_types=1);
namespace App\Services;

/** Read-only comparison: real monthly execution and saved detail budgets. */
final class BudgetYearComparisonService
{
    public static function compare(array $rows, array $source, int $previousYear, float $notice, float $critical): array
    {
        $actualMonths = $budgetMonths = $months = [];
        $common = []; $pairedActual = []; $pairedBudget = []; $pairedAccounts = []; $pairedMonths = [];
        for ($m = 1; $m <= 12; $m++) {
            $actualParts = $budgetParts = [];
            foreach ($rows as $row) {
                $v = $source[$previousYear][$m][$row['code']]['value'] ?? null;
                $actualParts[] = is_numeric($v) && is_finite((float)$v) ? (float)$v : null;
                $budgetParts[] = $row['months'][$m]['value'];
                if ($v !== null && is_numeric($v) && is_finite((float)$v) && $row['months'][$m]['value'] !== null) {
                    $pairedActual[] = (float)$v;
                    $pairedBudget[] = $row['months'][$m]['value'];
                    $pairedAccounts[$row['code']] = true;
                    $pairedMonths[$m] = $m;
                }
            }
            $actualMonths[$m] = self::sum($actualParts);
            $budgetMonths[$m] = self::sum($budgetParts);
            $months[$m] = self::change($actualMonths[$m], $budgetMonths[$m]);
            if ($actualMonths[$m]['value'] !== null && $budgetMonths[$m]['value'] !== null) $common[] = $m;
        }
        $actual = self::sum(array_column($actualMonths, 'value'));
        // Preserve partial known sums while keeping complete annual totals unknown.
        $actual['known'] = round(array_sum(array_column($actualMonths, 'known')), 2);
        $actual['has_data'] = (bool)array_filter($actualMonths, static fn($c) => $c['present'] > 0);
        $actual['observed_months'] = count(array_filter($actualMonths, static fn($c) => $c['present'] > 0));
        $actual['count'] = count(array_filter($actualMonths, static fn($c) => $c['value'] !== null));
        $budget = self::sum(array_column($budgetMonths, 'value'));
        $budget['known'] = round(array_sum(array_column(array_column($rows, 'total'), 'known')), 2);
        $budget['has_data'] = (bool)array_filter($rows, static fn($r) => $r['total']['status'] !== 'sin_fuente');
        $budget['observed_months'] = 0;
        for ($m=1;$m<=12;$m++) if(array_filter($rows,static fn($r)=>$r['months'][$m]['status']!=='sin_fuente'))$budget['observed_months']++;
        $budget['count'] = count(array_filter($budgetMonths, static fn($c) => $c['value'] !== null));
        $expectedCells = 12 * count($rows);
        $actual['complete_cells'] = array_sum(array_column($actualMonths, 'present'));
        $budget['complete_cells'] = array_sum(array_column($budgetMonths, 'present'));
        foreach (['actual','budget'] as $kind) {
            ${$kind}['expected_cells'] = $expectedCells;
            ${$kind}['progress_pct'] = $expectedCells ? 100 * ${$kind}['complete_cells'] / $expectedCells : 0.;
        }
        $annual = self::change($actual, $budget);
        $same = self::change(self::sum(array_map(static fn($m) => $actualMonths[$m]['value'], $common)), self::sum(array_map(static fn($m) => $budgetMonths[$m]['value'], $common)));
        $available = ['actual'=>self::sum($pairedActual), 'budget'=>self::sum($pairedBudget),
            'cells'=>count($pairedActual), 'expected'=>12*count($rows), 'accounts'=>count($pairedAccounts), 'months'=>array_values($pairedMonths)];
        $available['change'] = self::change($available['actual'], $available['budget']);
        $level = 'gris'; $message = 'Faltan bases anuales completas';
        $income = $rows !== [] && str_starts_with((string)$rows[0]['code'], '4');
        if ($annual['pct'] !== null) {
            $pct = $annual['pct'];
            if ($income && $pct < 0) { $level = 'rojo'; $message = 'Ingresos en decrecimiento: revisar el plan comercial'; }
            elseif (abs($pct) >= $critical) { $level = 'rojo'; $message = 'Variación extraordinaria: justificar alcance y soportes'; }
            elseif (abs($pct) >= $notice) { $level = 'amarillo'; $message = $pct < 0 ? 'Reducción importante: validar continuidad y cobertura' : ($income ? 'Crecimiento exigente: respaldar con negocios y capacidad' : 'Aumento importante: revisar contratos, precios y cantidades'); }
            else { $level = 'verde'; $message = 'Dentro de la banda de revisión'; }
        } elseif ($actual['value'] !== null && $actual['value'] <= 0) {
            $message = $actual['value'] == 0 ? 'Base anterior cero: revisar valor absoluto, sin porcentaje' : 'Base anterior negativa: revisar reversos, sin porcentaje';
        }
        if ($actual['value'] === null || $budget['value'] === null) {
            $level = $actual['has_data'] || $budget['has_data'] ? 'amarillo' : 'rojo';
            $message = $available['cells'] ? 'Comparación provisional: faltan datos para cerrar el año' : 'Faltan datos: sin pares completos para calcular la variación';
        }
        if ($rows && !array_filter($rows, static fn($r) => $r['total']['status'] !== 'excluido')) { $level = 'gris'; $message = 'Decisión guardada de no presupuestar'; }
        return compact('actual', 'budget', 'annual', 'same', 'common', 'available', 'months', 'level', 'message');
    }

    private static function sum(array $values): array
    {
        $complete = $values !== [] && !in_array(null, $values, true);
        $known = round(array_sum(array_filter($values, static fn($v) => $v !== null)), 2);
        return ['value' => $complete ? $known : null, 'known' => $known, 'present' => count(array_filter($values, static fn($v) => $v !== null))];
    }

    private static function change(array $actual, array $budget): array
    {
        $delta = $actual['value'] !== null && $budget['value'] !== null ? round($budget['value'] - $actual['value'], 2) : null;
        return ['delta' => $delta, 'pct' => $delta !== null && $actual['value'] > 0 ? 100 * $delta / $actual['value'] : null];
    }

    public static function pending(array $row): array
    {
        $months = []; $sources = [];
        foreach ($row['months'] as $m => $cell) if ($cell['value'] === null) {
            $months[] = $m;
            foreach ($cell['sources'] ?? [] as $s) $sources[$s] = $s;
        }
        $action = match (true) {
            in_array($row['code'], ['41559502','41559506'], true) => 'Registrar negocios u órdenes de servicio con honorario y mes, o definir una referencia anual conservadora y su distribución; guardar el presupuesto. Los históricos por sí solos no son una decisión presupuestal.',
            $row['code'] === '51150505' => 'Completar y guardar los ingresos propios que alimentan la base gravada; revisar el cálculo automático de ICA y aplicar el presupuesto. No completar la base pendiente con ceros.',
            $row['code'] === '51159505' => 'Confirmar qué concepto se registra en este auxiliar llamado Sobregiros dentro de impuestos y si ya está incluido en gastos financieros; evitar presupuestarlo dos veces.',
            $row['total']['status'] === 'sin_fuente' => 'Definir método, base y distribución en los doce meses; guardar la cuenta. Si no aplica, guardar la decisión de no presupuestar.',
            $row['code'] === InterestBudgetService::ACCOUNT => 'Completar los componentes de créditos, propietarios y nuevo préstamo —o su decisión de no incluir— y aplicar la cuenta al P&G.',
            (bool)array_filter($sources, static fn($s) => str_contains($s, 'Nómina')) => 'Completar las entradas que impiden calcular este componente en la nómina de los meses indicados y guardar.',
            default => 'Completar valores o bases vinculadas y la distribución de los meses indicados; guardar o aplicar el presupuesto.',
        };
        return ['months' => $months, 'sources' => array_values($sources), 'action' => $action];
    }
}
