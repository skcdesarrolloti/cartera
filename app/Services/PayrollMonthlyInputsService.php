<?php
declare(strict_types=1);

namespace App\Services;

/** Edicion anual de dos variables; los snapshots mensuales siguen siendo la fuente unica. */
final class PayrollMonthlyInputsService
{
    public static function table(array $snapshots, int $originMonth): array
    {
        $people = []; $versions = [];
        foreach ($snapshots as $month => $snapshot) {
            $versions[$month] = (int)$snapshot['id'];
            foreach ($snapshot['plan']['people'] as $person) $people[$person['id']] ??= ['id' => $person['id'], 'name' => $person['name'], 'role' => $person['role'], 'months' => []];
        }
        $origin = $snapshots[$originMonth]['plan'] ?? ['people' => []];
        $originIds = array_column($origin['people'], null, 'id');
        foreach ($people as $id => &$row) {
            if (isset($originIds[$id])) { $row['name'] = $originIds[$id]['name']; $row['role'] = $originIds[$id]['role']; }
            for ($month = 1; $month <= 12; $month++) {
                $snapshot = $snapshots[$month] ?? null;
                $plan = $snapshot ? PayrollUniformService::upgrade($snapshot['plan']) : null;
                $person = $plan ? (array_column($plan['people'], null, 'id')[$id] ?? null) : null;
                $enabled = $snapshot ? $person !== null : isset($originIds[$id]);
                $uniform = null;
                if ($person) $uniform = PayrollUniformService::deliveryCost($person, $plan['parameters'], $month);
                $row['months'][$month] = ['enabled' => $enabled, 'exists' => $snapshot !== null, 'commission' => $person['commission_amount'] ?? null,
                    'uniform' => isset(PayrollUniformService::DELIVERIES[$month]) ? $uniform : null, 'uniform_auto'=>(($plan['parameters']['uniform']['annual']['enabled']??false)===true)];
            }
        }
        unset($row);
        return ['people' => array_values($people), 'versions' => $versions];
    }

    public static function prepare(array $snapshots, int $originMonth, int $originVersion, array $submitted, array $changes, array $expected, int $year, array $catalog): array
    {
        $origin = $snapshots[$originMonth] ?? null;
        if (!$origin || $originVersion <= 0 || (int)$origin['id'] !== $originVersion) throw new \InvalidArgumentException('Guarda primero la nómina del mes consultado y recarga su última versión.');
        $savedSource = MonthlyPayrollService::validate($origin['plan'], $catalog);
        $source = MonthlyPayrollService::validate($submitted, $catalog);
        if (!$source['people']) throw new \InvalidArgumentException('Agrega y guarda funcionarios antes de asignar valores por mes.');
        if (!$changes || count($changes) > 12) throw new \InvalidArgumentException('Diligencia al menos un valor mensual.');
        $targets = [];
        if (!hash_equals(PayrollCopyService::fingerprint($savedSource), PayrollCopyService::fingerprint($source))) $targets[$originMonth] = ['expected' => $originVersion, 'plan' => $source];
        foreach ($changes as $month => $rows) {
            if (!ctype_digit((string)$month) || (int)$month < 1 || (int)$month > 12 || !is_array($rows) || !$rows || count($rows) > 200) throw new \InvalidArgumentException('Mes o funcionarios del cuadro anual inválidos.');
            $month = (int)$month; $snapshot = $snapshots[$month] ?? null;
            $version = $expected[$month] ?? null;
            if (!is_int($version) || $version < 0 || $version !== (int)($snapshot['id'] ?? 0)) throw new \RuntimeException('El mes ' . $month . ' cambió. Recarga el cuadro anual antes de guardar.');
            $plan = $month === $originMonth ? $source : ($snapshot ? PayrollUniformService::upgrade($snapshot['plan']) : PayrollCopyService::forMonth($source, $year, $month, false));
            if (!$snapshot) foreach ($plan['people'] as &$person) {
                $person['commission_amount'] = null; $person['commission_pending'] = true;
                $person['uniform_budget_enabled'] = true; $person['uniform_budget_amount'] = null;
            }
            unset($person);
            $indexes = array_flip(array_column($plan['people'], 'id'));
            foreach ($rows as $id => $values) {
                if (!isset($indexes[$id]) || !is_array($values) || !$values || array_diff(array_keys($values), ['commission', 'uniform'])) throw new \InvalidArgumentException('Funcionario o concepto no disponible en el mes ' . $month . '. Copia primero su nómina a ese mes.');
                $person = &$plan['people'][$indexes[$id]];
                foreach ($values as $key => $value) {
                    if ($key === 'uniform' && !isset(PayrollUniformService::DELIVERIES[$month])) throw new \InvalidArgumentException('La dotación se presupuesta solamente en abril, agosto y diciembre.');
                    if ($key === 'uniform' && ($plan['parameters']['uniform']['annual']['enabled']??false)===true) throw new \InvalidArgumentException('Este mes usa la fórmula anual de dotación; cambia sus parámetros en la cuenta 51055105.');
                    if ($value !== null && (!is_int($value) && !is_float($value) || !is_finite((float)$value) || $value < 0 || $value > ($key === 'uniform' ? 1e9 : 1e10))) throw new \InvalidArgumentException('Valor mensual inválido: usa un importe no negativo o deja pendiente.');
                    $value = $value === null ? null : round((float)$value, 2);
                    if ($key === 'commission') { $person['commission_amount'] = $value; $person['commission_pending'] = $value === null; }
                    else { $person['uniform_budget_enabled'] = true; $person['uniform_budget_amount'] = $value; }
                }
                unset($person);
            }
            $plan = MonthlyPayrollService::validate($plan, $catalog);
            $plan['monthly_inputs_source'] = ['month' => $originMonth, 'version' => $originVersion, 'year' => $year];
            $targets[$month] = ['expected' => $version, 'plan' => $plan];
        }
        ksort($targets, SORT_NUMERIC);
        return $targets;
    }
}
