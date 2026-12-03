<?php

declare(strict_types=1);

namespace App\Services;

final class PayrollUniformService
{
    public const DELIVERIES = [4 => '04-30', 8 => '08-31', 12 => '12-20'];

    public static function upgrade(array $plan): array
    {
        $plan['accounts']['dotacion'] ??= '';
        $plan['accounts']['capacitacion'] ??= '';
        $plan['parameters']['uniform'] ??= ['hombre' => null, 'mujer' => null];
        $plan['training_courses'] ??= '';
        $plan['parameters']['previous_minimum'] ??= null;
        $plan['parameters']['ipc_pct'] ??= null;
        foreach ($plan['people'] as &$person) if (is_array($person)) {
            $person += ['employment_start' => '', 'employment_end' => '', 'uniform_type' => 'pendiente', 'uniform_policy' => 'legal', 'uniform_override' => null, 'training' => 0., 'uniform_budget_enabled' => false, 'uniform_budget_amount' => null];
            if (($person['commission_pending'] ?? false) === true) $person['commission_amount'] = null;
            elseif (!array_key_exists('commission_amount', $person)) $person['commission_amount'] = 0.;
        }
        unset($person);
        return $plan;
    }

    private static function cost(mixed $value): ?float
    {
        if ($value === null || $value === '') return null;
        if (!is_scalar($value) || !is_numeric($value) || !is_finite((float)$value) || (float)$value < 0 || (float)$value > 1e9) throw new \InvalidArgumentException('El costo de dotación debe estar entre 0 y 1.000.000.000.');
        return round((float)$value, 2);
    }

    public static function parameters(mixed $raw): array
    {
        if ($raw === null) $raw = [];
        if (!is_array($raw)) throw new \InvalidArgumentException('Costos de dotación inválidos.');
        return ['hombre' => self::cost($raw['hombre'] ?? null), 'mujer' => self::cost($raw['mujer'] ?? null)];
    }

    public static function person(array $raw): array
    {
        $out = [];
        foreach (['employment_start', 'employment_end'] as $key) {
            $date = $raw[$key] ?? '';
            if (!is_string($date)) throw new \InvalidArgumentException('Fecha de vinculación inválida.');
            if ($date !== '') {
                $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
                if (!$parsed || $parsed->format('Y-m-d') !== $date || $date < '1900-01-01' || $date > '2199-12-31') throw new \InvalidArgumentException('Revisa la fecha de ingreso o retiro del funcionario.');
            }
            $out[$key] = $date;
        }
        if ($out['employment_end'] !== '' && $out['employment_start'] !== '' && $out['employment_end'] < $out['employment_start']) throw new \InvalidArgumentException('El retiro no puede ser anterior al ingreso.');
        $out['uniform_type'] = $raw['uniform_type'] ?? 'pendiente';
        $out['uniform_policy'] = $raw['uniform_policy'] ?? 'legal';
        if (!in_array($out['uniform_type'], ['pendiente', 'hombre', 'mujer', 'personalizada'], true) || !in_array($out['uniform_policy'], ['legal', 'empresa'], true)) throw new \InvalidArgumentException('Referencia o política de dotación inválida.');
        $out['uniform_override'] = self::cost($raw['uniform_override'] ?? null);
        $out['uniform_budget_enabled'] = ($raw['uniform_budget_enabled'] ?? false) === true;
        $out['uniform_budget_amount'] = self::cost($raw['uniform_budget_amount'] ?? null);
        return $out;
    }

    public static function calculate(array $person, array $parameters, ?float $salary, int $year, int $month): array
    {
        if ($person['days'] === 0.) return ['amount' => 0., 'status' => 'Funcionario sin actividad este mes'];
        // Calendario de presupuesto fijo, independiente de la fecha efectiva de suministro.
        if (!isset(self::DELIVERIES[$month])) return ['amount' => 0., 'status' => 'Sin dotación presupuestada este mes; cortes en abril, agosto y diciembre'];
        $cutoff = new \DateTimeImmutable($year . '-' . self::DELIVERIES[$month]);
        $date = $cutoff->format('Y-m-d');
        if (($person['employment_start'] !== '' && $person['employment_start'] > $date) || ($person['employment_end'] !== '' && $person['employment_end'] < $date)) return ['amount' => 0., 'status' => 'Sin vínculo en la fecha de entrega'];
        if ($person['uniform_policy'] === 'legal') {
            if ($salary === null || $parameters['minimum'] === null) return ['amount' => null, 'status' => 'Falta salario o SMMLV para revisar dotación'];
            if ($salary + $person['extras'] > 2 * $parameters['minimum']) return ['amount' => 0., 'status' => 'Supera 2 SMMLV en la base salarial fija'];
            if ($person['employment_start'] === '') return ['amount' => null, 'status' => 'Falta fecha de ingreso para revisar antigüedad'];
            if ($person['employment_start'] >= $cutoff->modify('-3 months')->format('Y-m-d')) return ['amount' => 0., 'status' => 'No cumple más de tres meses en la fecha de entrega'];
        }
        $cost = ($person['uniform_budget_enabled'] ?? false) ? ($person['uniform_budget_amount'] ?? null) : ($person['uniform_override'] ?? ($parameters['uniform'][$person['uniform_type']] ?? null));
        return ['amount' => $cost, 'status' => $cost === null ? 'Falta costo por entrega de la referencia de dotación' : 'Dotación presupuestada · corte ' . $date . ' · entrega efectiva por gestionar' . ($person['uniform_policy'] === 'empresa' ? ' · beneficio de empresa' : '')];
    }
}
