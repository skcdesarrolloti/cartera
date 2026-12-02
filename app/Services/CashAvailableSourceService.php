<?php
declare(strict_types=1);
namespace App\Services;

/** Reutiliza la trazabilidad del corte. No clasifica propiedad ni escribe datos. */
final class CashAvailableSourceService
{
    public function build(array $report): array
    {
        $number = static fn($v): ?float => is_numeric($v) && is_finite((float)$v) ? (float)$v : null;
        $audit = array_column((array)($report['variaciones_auditoria'] ?? []), null, 'codigo');
        $cash = $number($report['summary']['efectivo_final'] ?? null);
        $rows = (array)($audit['VAR_EFECTIVO']['rows'] ?? []);
        $sum = 0.0;
        $complete = $rows !== [];
        foreach ($rows as $row) {
            $value = $number($row['saldo_actual'] ?? null);
            if ($value === null) $complete = false;
            else $sum += $value;
        }
        $difference = $cash !== null && $complete ? round($cash - $sum, 2) : null;
        $references = [];
        foreach (['VAR_CXC', 'VAR_CXP'] as $group) {
            foreach ((array)($audit[$group]['rows'] ?? []) as $row) {
                $code = (string)($row['cuenta_aux'] ?? '');
                if (in_array($code, ['13802001', '28150501', '28150504'], true)) {
                    $references[$code] = ['code'=>$code, 'name'=>(string)($row['nombre'] ?? ''),
                        'value'=>$number($row['saldo_actual'] ?? null)];
                }
            }
        }
        return ['cash'=>$cash, 'rows'=>$rows, 'detail_sum'=>$complete ? round($sum, 2) : null,
            'detail_difference'=>$difference, 'can_review'=>$cash !== null && $cash >= 0 && $difference !== null && abs($difference) <= 0.01,
            'references'=>$references,
            'gap'=>$number($report['summary']['conciliacion_indirecta'] ?? null)];
    }
}
