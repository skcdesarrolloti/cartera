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
        $out = ['hombre' => self::cost($raw['hombre'] ?? null), 'mujer' => self::cost($raw['mujer'] ?? null)];
        if (isset($raw['annual'])) $out['annual'] = self::annual($raw['annual']);
        return $out;
    }

    public static function annual(mixed $raw): array
    {
        if (!is_array($raw)) throw new \InvalidArgumentException('Referencia anual de dotación inválida.');
        $base = self::cost($raw['base_minimum'] ?? null);
        $increase = $raw['increase_pct'] ?? null; $year = $raw['reference_year'] ?? null;
        if ($base === null || $base <= 0 || !is_numeric($increase) || !is_finite((float)$increase) || (float)$increase < 0 || (float)$increase > 300 || !is_numeric($year) || (int)$year != $year || (int)$year < 1900 || (int)$year > 2198) throw new \InvalidArgumentException('Completa salario mínimo base, año de referencia e incremento entre 0 y 300 %.');
        $observations = $raw['observations'] ?? '';
        if (!is_string($observations) || mb_strlen($observations) > 2000) throw new \InvalidArgumentException('Observaciones de dotación demasiado largas.');
        return ['enabled'=>($raw['enabled']??false)===true, 'reference_year'=>(int)$year, 'base_minimum'=>$base, 'increase_pct'=>(float)$increase, 'round_minimum'=>($raw['round_minimum']??false)===true, 'share_pct'=>30., 'observations'=>trim($observations)];
    }

    /** Un importe ANUAL por funcionario, repartido en tres con conciliación de centavos. */
    public static function distribution(array $annual): array
    {
        $annual = self::annual($annual);
        $minimum=$annual['base_minimum']*(1+$annual['increase_pct']/100);
        if($annual['round_minimum'])$minimum=round($minimum,0);
        $total = (int)round($minimum * .30 * 100);
        $base = intdiv($total, 3); $remainder = $total % 3; $months = [];
        foreach ([4,8,12] as $i=>$month) $months[$month] = ($base + ($i < $remainder ? 1 : 0))/100;
        return ['annual'=>$total/100, 'months'=>$months];
    }

    public static function deliveryCost(array $person, array $parameters, int $month): ?float
    {
        $annual = $parameters['uniform']['annual'] ?? null;
        if (($annual['enabled'] ?? false) === true) return self::distribution($annual)['months'][$month] ?? 0.;
        return ($person['uniform_budget_enabled'] ?? false) ? ($person['uniform_budget_amount'] ?? null) : ($person['uniform_override'] ?? ($parameters['uniform'][$person['uniform_type']] ?? null));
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
        $annual = $parameters['uniform']['annual'] ?? null;
        if (($annual['enabled'] ?? false) === true && $annual['reference_year'] !== $year - 1) return ['amount'=>null, 'status'=>'Actualiza el año y salario mínimo de referencia de la dotación anual'];
        $cost = self::deliveryCost($person, $parameters, $month);
        return ['amount' => $cost, 'status' => $cost === null ? 'Falta costo por entrega de la referencia de dotación' : 'Dotación presupuestada · corte ' . $date . ' · entrega efectiva por gestionar' . ($person['uniform_policy'] === 'empresa' ? ' · beneficio de empresa' : '')];
    }
}
