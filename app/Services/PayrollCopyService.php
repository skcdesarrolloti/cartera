<?php

declare(strict_types=1);

namespace App\Services;

final class PayrollCopyService
{
    public static function months(mixed $raw, int $source): array
    {
        if (!is_array($raw) || !$raw || count($raw) > 11) throw new \InvalidArgumentException('Selecciona entre uno y once meses destino.');
        $months = [];
        foreach ($raw as $month) {
            if (!is_scalar($month) || filter_var($month, FILTER_VALIDATE_INT) === false || (int)$month < 1 || (int)$month > 12 || (int)$month === $source) throw new \InvalidArgumentException('Mes destino inválido: no se puede copiar sobre el mes origen.');
            $months[(int)$month] = (int)$month;
        }
        sort($months, SORT_NUMERIC);
        return array_values($months);
    }

    /** Convencion presupuestal 30/360; los dias introducidos siguen siendo el limite. */
    public static function days(array $person, int $year, int $month, float $requested): float
    {
        $first = new \DateTimeImmutable(sprintf('%04d-%02d-01', $year, $month)); $last = $first->modify('last day of this month');
        $start = $person['employment_start'] ?? ''; $end = $person['employment_end'] ?? '';
        if (($start !== '' && $start > $last->format('Y-m-d')) || ($end !== '' && $end < $first->format('Y-m-d'))) return 0.;
        $initial = $start !== '' && $start > $first->format('Y-m-d') ? min(30, (int)substr($start, 8, 2)) : 1;
        $final = $end !== '' && $end < $last->format('Y-m-d') ? min(30, (int)substr($end, 8, 2)) : 30;
        return min($requested, (float)max(0, $final - $initial + 1));
    }

    public static function forMonth(array $source, int $year, int $month, bool $includeNovelties): array
    {
        $copy = PayrollUniformService::upgrade($source);
        foreach ($copy['people'] as &$person) {
            if (!$includeNovelties) {
                foreach (['extras', 'non_salary', 'withholding', 'deductions'] as $key) $person[$key] = 0.;
                // Una comision presupuestada pertenece a su mes; no repetir ventas de origen.
                if ($person['commission_amount'] !== null && $person['commission_amount'] > 0) {
                    $person['commission_amount'] = null; $person['commission_pending'] = true;
                }
                if ($person['uniform_budget_enabled']) $person['uniform_budget_amount'] = null;
                foreach (['ibc_override', 'benefits_override', 'vacations_override', 'transport_override'] as $key) $person[$key] = null;
                if ($person['transport_mode'] === 'manual') $person['transport_mode'] = 'auto';
                $person['days'] = 30.;
            }
            $person['days'] = self::days($person, $year, $month, (float)$person['days']);
        }
        unset($person);
        return $copy;
    }

    public static function fingerprint(array $plan): string
    {
        return hash('sha256', json_encode($plan, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION));
    }
}
