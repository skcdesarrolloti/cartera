<?php

declare(strict_types=1);

namespace App\Services;

/** Variables mensuales de presupuesto: nunca liquida PILA ni contabiliza movimientos. */
final class MonthlyPayrollService
{
    public const TRAINING_RATE = 1.;
    public const COMPONENTS = [
        'salario' => ['Salario básico', 'gasto', '51050605'],
        'extras' => ['Sobresueldos / otros pagos salariales', 'gasto', ''],
        'transporte' => ['Auxilio de transporte / conectividad', 'gasto', '51052701'],
        'no_salarial' => ['Otros pagos no salariales', 'gasto', ''],
        'comisiones' => ['Comisiones', 'gasto', '51051805'],
        'salud_empresa' => ['Salud empresa', 'gasto', '51056905'],
        'pension_empresa' => ['Pensión empresa', 'gasto', '51057005'],
        'arl' => ['Riesgos laborales', 'gasto', '51056805'],
        'caja' => ['Caja de compensación', 'gasto', '51057205'],
        'sena' => ['SENA', 'gasto', '51057805'],
        'icbf' => ['ICBF', 'gasto', '51057505'],
        'prima' => ['Provisión prima de servicios', 'gasto', '51053605'],
        'cesantias' => ['Provisión cesantías', 'gasto', '51053005'],
        'intereses' => ['Provisión intereses de cesantías', 'gasto', '51053305'],
        'vacaciones' => ['Provisión vacaciones', 'gasto', '51053905'],
        'dotacion' => ['Dotación · vestido y calzado', 'gasto', '51055105'],
        'capacitacion' => ['Capacitación', 'gasto', '51056305'],
        'salud_trabajador' => ['Descuento salud trabajador', 'descuento', ''],
        'pension_trabajador' => ['Descuento pensión trabajador', 'descuento', ''],
        'solidaridad' => ['Fondo de solidaridad y subsistencia', 'descuento', ''],
        'retencion' => ['Retención en la fuente · valor informado', 'descuento', ''],
        'deducciones' => ['Otras deducciones · valor informado', 'descuento', ''],
    ];

    public const RATES = [
        'salud_trabajador' => ['Salud trabajador', 4],
        'pension_trabajador' => ['Pensión trabajador', 4],
        'salud_empresa' => ['Salud empresa', 8.5],
        'pension_empresa' => ['Pensión empresa', 12],
        'caja' => ['Caja de compensación', 4],
        'sena' => ['SENA', 2], 'icbf' => ['ICBF', 3],
        'prima' => ['Provisión prima', 100 / 12],
        'cesantias' => ['Provisión cesantías', 100 / 12],
        'intereses' => ['Provisión presupuestal intereses de cesantías', 1],
        'vacaciones' => ['Provisión vacaciones', 100 / 24],
    ];

    public static function defaults(int $year, array $catalog): array
    {
        $accounts = [];
        foreach (self::COMPONENTS as $key => $definition) {
            $accounts[$key] = $definition[2] !== '' && isset($catalog[$definition[2]]) ? $definition[2] : '';
        }
        if(isset($catalog['51053301']))$accounts['intereses']='51053301';
        return ['schema' => 5, 'people' => [], 'accounts' => $accounts, 'training_courses' => '',
            'parameters' => ['minimum' => $year === 2026 ? 1750905 : null,
                'previous_minimum' => $year === 2027 ? 1750905 : null, 'ipc_pct' => null,
                'transport' => $year === 2026 ? 249095 : null,
                'rates' => array_map(static fn(array $rate): float => (float)$rate[1], self::RATES),
                'source' => $year === 2026 ? 'SMMLV: Decreto 0159 de 2026. Auxilio: Decreto 1470 de 2025. Revisar parámetros para el mes presupuestado.' : '',
                'uniform' => ['hombre' => null, 'mujer' => null],
                'health' => ['enabled' => false, 'from' => '', 'to' => '', 'mode' => 'marginal', 'source' => '',
                    'bands' => [['limit' => null, 'rate' => 4]]]],
        ];
    }

    private static function text(mixed $value, int $max, string $label): string
    {
        if (!is_scalar($value) && $value !== null) throw new \InvalidArgumentException($label . ' inválido.');
        $value = trim((string)$value);
        if (mb_strlen($value) > $max) throw new \InvalidArgumentException($label . ' demasiado largo.');
        return $value;
    }

    private static function number(mixed $value, float $max, string $label, bool $nullable = true): ?float
    {
        if ($value === '' || $value === null) {
            if ($nullable) return null;
            throw new \InvalidArgumentException('Falta ' . $label . '.');
        }
        if (!is_scalar($value) || !is_numeric($value) || !is_finite((float)$value) || (float)$value < 0 || (float)$value > $max) {
            throw new \InvalidArgumentException($label . ' debe estar entre 0 y ' . $max . '.');
        }
        return (float)$value;
    }

    public static function validate(array $raw, array $catalog): array
    {
        foreach (['parameters', 'people', 'accounts'] as $section) {
            if (!isset($raw[$section]) || !is_array($raw[$section])) throw new \InvalidArgumentException('Estructura de nómina inválida: ' . $section . '.');
        }
        if (count($raw['people']) > 200) throw new \InvalidArgumentException('Máximo 200 funcionarios por período.');
        $raw = PayrollUniformService::upgrade($raw);
        $p = $raw['parameters'];
        if (!is_array($p['rates'] ?? null) || !is_array($p['health'] ?? null)) throw new \InvalidArgumentException('Parámetros inválidos.');
        $parameters = ['minimum' => self::number($p['minimum'] ?? null, 1e9, 'salario mínimo'),
            'previous_minimum' => self::number($p['previous_minimum'] ?? null, 1e9, 'salario mínimo del año base'),
            'ipc_pct' => self::number($p['ipc_pct'] ?? null, 300, 'IPC de proyección'),
            'increase_mode' => self::text($p['increase_mode']??'direct',16,'Método de parámetros'),
            'previous_transport' => self::number($p['previous_transport']??null,1e9,'auxilio del año base'),
            'transport_increase_pct' => self::number($p['transport_increase_pct']??null,300,'incremento del auxilio'),
            'transport' => self::number($p['transport'] ?? null, 1e9, 'auxilio de transporte'),
            'source' => self::text($p['source'] ?? '', 2000, 'Soporte de parámetros'), 'rates' => [], 'uniform' => PayrollUniformService::parameters($p['uniform'] ?? null)];
        if ($parameters['minimum'] === 0.) throw new \InvalidArgumentException('El salario mínimo debe ser mayor a cero.');
        if ($parameters['previous_minimum'] === 0.) throw new \InvalidArgumentException('El salario mínimo del año base debe ser mayor a cero.');
        if ($parameters['ipc_pct'] !== null && $parameters['previous_minimum'] === null) throw new \InvalidArgumentException('Define el salario mínimo del año base para aplicar el IPC.');
        $parameters=self::annualParameters($parameters);
        foreach (self::RATES as $key => $definition) $parameters['rates'][$key] = self::number($p['rates'][$key] ?? null, 100, $definition[0]);
        $health = $p['health'];
        $health = ['enabled' => ($health['enabled'] ?? false) === true,
            'from' => self::text($health['from'] ?? '', 7, 'Vigencia inicial'), 'to' => self::text($health['to'] ?? '', 7, 'Vigencia final'),
            'mode' => self::text($health['mode'] ?? '', 16, 'Modalidad de escala'),
            'source' => self::text($health['source'] ?? '', 2000, 'Soporte de escala'), 'bands' => $health['bands'] ?? []];
        if (!in_array($health['mode'], ['marginal', 'total'], true) || !is_array($health['bands']) || count($health['bands']) < 1 || count($health['bands']) > 30) throw new \InvalidArgumentException('Escala de salud inválida.');
        foreach (['from', 'to'] as $key) if ($health[$key] !== '' && !preg_match('/^(19|20|21)\d{2}-(0[1-9]|1[0-2])$/D', $health[$key])) throw new \InvalidArgumentException('Vigencia de salud inválida.');
        if ($health['to'] !== '' && ($health['from'] === '' || $health['to'] < $health['from'])) throw new \InvalidArgumentException('La vigencia final debe ser posterior o igual a la inicial.');
        $bands = []; $previous = 0.; $unlimited = false;
        foreach ($health['bands'] as $row) {
            if (!is_array($row) || $unlimited) throw new \InvalidArgumentException('El tramo sin límite debe ser el último.');
            $limit = self::number($row['limit'] ?? null, 1000, 'límite en SMMLV');
            $rate = self::number($row['rate'] ?? null, 100, 'tarifa de salud');
            if ($limit !== null && $limit <= $previous) throw new \InvalidArgumentException('Los límites de salud deben ser crecientes.');
            if ($limit === null) $unlimited = true; else $previous = $limit;
            $bands[] = ['limit' => $limit, 'rate' => $rate];
        }
        if ($health['enabled'] && (!$unlimited || $health['from'] === '' || $health['source'] === '' || in_array(null, array_column($bands, 'rate'), true))) throw new \InvalidArgumentException('Para simular la escala, completa vigencia, soporte, tarifas y un último tramo sin límite.');
        $health['bands'] = $bands; $parameters['health'] = $health;
        $accounts = [];
        foreach (self::COMPONENTS as $key => $definition) {
            $code = self::text($raw['accounts'][$key] ?? '', 24, 'Cuenta de ' . $definition[0]);
            if ($code !== '' && (!isset($catalog[$code]) || !self::accountAllowed($code, $definition[1]))) throw new \InvalidArgumentException('Selecciona una cuenta de detalle existente para ' . $definition[0] . '.');
            $accounts[$key] = $code;
        }
        $people = []; $ids = [];
        foreach ($raw['people'] as $row) {
            if (!is_array($row)) throw new \InvalidArgumentException('Funcionario inválido.');
            $id = self::text($row['id'] ?? '', 64, 'Código interno');
            if (!preg_match('/^[a-zA-Z0-9_-]{1,64}$/D', $id) || isset($ids[$id])) throw new \InvalidArgumentException('Código interno vacío o duplicado.');
            $ids[$id] = true;
            $person = ['id' => $id, 'name' => self::text($row['name'] ?? '', 160, 'Nombre'), 'role' => self::text($row['role'] ?? '', 160, 'Cargo')];
            if ($person['name'] === '' || $person['role'] === '') throw new \InvalidArgumentException('Completa nombre y cargo de cada funcionario.');
            $person['salary_mode'] = self::text($row['salary_mode'] ?? 'directo', 16, 'Forma de calcular salario');
            $person['base_salary'] = self::number($row['base_salary'] ?? null, 1e10, 'salario del año base');
            $person['increase_pct'] = self::number($row['increase_pct'] ?? null, 300, 'aumento salarial individual');
            $person['increase_reason'] = self::text($row['increase_reason'] ?? 'empresa', 16, 'Criterio del aumento');
            if (!in_array($person['salary_mode'], ['directo', 'incremento'], true) || !in_array($person['increase_reason'], ['gobierno', 'empresa', 'mixto'], true)) throw new \InvalidArgumentException('Forma de salario o criterio de aumento inválido.');
            foreach (['salary' => [1e10, true], 'days' => [30, false], 'extras' => [1e10, false], 'non_salary' => [1e10, false],
                'transport_override' => [1e9, true], 'ibc_override' => [1e12, true], 'benefits_override' => [1e12, true], 'vacations_override' => [1e12, true],
                'commission_amount' => [1e10, true],
                'arl' => [100, true], 'solidarity_override' => [100, true], 'withholding' => [1e10, false], 'deductions' => [1e10, false]] as $key => [$max, $nullable]) {
                $person[$key] = self::number($row[$key] ?? ($nullable ? null : ($key === 'days' ? 30 : 0)), $max, $key . ' de ' . $person['name'], $nullable);
                if ($person[$key] !== null && !in_array($key, ['days', 'arl', 'solidarity_override'], true)) $person[$key] = round($person[$key], 2);
            }
            $person['exemption'] = self::text($row['exemption'] ?? 'pendiente', 16, 'Exoneración');
            $person['transport_mode'] = self::text($row['transport_mode'] ?? 'auto', 16, 'Auxilio');
            if (!in_array($person['exemption'], ['pendiente', 'si', 'no'], true) || !in_array($person['transport_mode'], ['auto', 'no', 'manual'], true)) throw new \InvalidArgumentException('Revisa exoneración y auxilio.');
            $person['commission_pending'] = $person['commission_amount'] === null;
            $person['pension_status']=self::text($row['pension_status']??'contributor',24,'Condición pensional');
            if(!in_array($person['pension_status'],['contributor','retired_old_age'],true))throw new \InvalidArgumentException('Condición pensional inválida.');
            $person['solidarity_regime']=self::text($row['solidarity_regime']??'pending',24,'Régimen de solidaridad');
            if(!array_key_exists($person['solidarity_regime'],PayrollSolidarityService::REGIMES))throw new \InvalidArgumentException('Régimen de solidaridad inválido.');
            $person['notes'] = self::text($row['notes'] ?? '', 2000, 'Observaciones');
            $person += PayrollUniformService::person($row);
            $people[] = $person;
        }
        return ['schema' => 5, 'parameters' => $parameters, 'accounts' => $accounts, 'people' => $people,
            'training_courses' => self::text($raw['training_courses'] ?? '', 10000, 'Agenda de cursos')];
    }

    /** Regla actual para presupuesto vigente; no reescribe snapshots del historial. */
    public static function forBudget(array $plan, array $catalog = [], ?int $year = null): array
    {
        $plan = PayrollUniformService::upgrade($plan);
        $plan['schema'] = 5;
        if ($year === 2027 && $plan['parameters']['previous_minimum'] === null) $plan['parameters']['previous_minimum'] = 1750905.;
        if (($plan['accounts']['capacitacion'] ?? '') === '' && isset($catalog['51056305'])) $plan['accounts']['capacitacion'] = '51056305';
        return $plan;
    }

    public static function usesIpc(array $person, array $parameters): bool
    {
        return ($person['salary_mode'] ?? 'directo') === 'incremento'
            && ($parameters['ipc_pct'] ?? null) !== null && ($parameters['previous_minimum'] ?? null) !== null
            && ($person['base_salary'] ?? null) !== null
            && abs((float)$person['base_salary'] - (float)$parameters['previous_minimum']) < .005;
    }

    public static function salary(array $person, array $parameters = []): ?float
    {
        if (($person['salary_mode'] ?? 'directo') !== 'incremento') return $person['salary'];
        $base = $person['base_salary'] ?? null; $increase = self::usesIpc($person, $parameters) ? $parameters['ipc_pct'] : ($person['increase_pct'] ?? null);
        return $base === null || $increase === null ? null : round($base * (1 + $increase / 100), self::usesIpc($person,$parameters)&&($parameters['increase_mode']??'direct')==='increase'?0:2);
    }

    public static function annualParameters(array $p):array
    {
        if(!in_array($p['increase_mode']??'direct',['direct','increase'],true))throw new \InvalidArgumentException('Método de parámetros inválido.');
        if(($p['increase_mode']??'direct')==='increase'){
            foreach(['previous_minimum','ipc_pct','previous_transport','transport_increase_pct'] as $k)if(($p[$k]??null)===null)throw new \InvalidArgumentException('Completa las bases y los dos incrementos independientes.');
            $p['minimum']=round($p['previous_minimum']*(1+$p['ipc_pct']/100),0);
            $p['transport']=round($p['previous_transport']*(1+$p['transport_increase_pct']/100),0);
        }
        return $p;
    }

    public static function accountAllowed(string $code, string $kind): bool
    {
        return ctype_digit($code) && in_array(substr($code, 0, 1), $kind === 'gasto' ? ['5', '6', '7'] : ['2'], true);
    }

    /** Los límites son superiores inclusivos. En modo marginal cada tramo grava solo su porción. */
    public static function healthCharge(float $ibc, float $minimum, array $health): ?float
    {
        if ($minimum <= 0) return null;
        $low = 0.; $amount = 0.;
        foreach ($health['bands'] as $band) {
            if ($band['rate'] === null) return null;
            $high = $band['limit'] === null ? INF : $band['limit'] * $minimum;
            if ($health['mode'] === 'total') {
                if ($ibc <= $high) return round($ibc * $band['rate'] / 100, 2);
            } else {
                $amount += max(0, min($ibc, $high) - $low) * $band['rate'] / 100;
                if ($ibc <= $high) return round($amount, 2);
            }
            $low = $high;
        }
        return null;
    }

    private static function sum(array $values): ?float
    {
        return in_array(null, $values, true) ? null : round(array_sum($values), 2);
    }

    public static function calculate(array $plan, int $year, int $month, array $catalog, ?array $uniformGroup = null, ?array $salesSnapshot = null, ?array $rentalSnapshot = null): array
    {
        if($salesSnapshot)$plan=SalesCommissionBudgetService::payroll($plan,$salesSnapshot,$month);
        $rentalAmounts=RentalAdvisorPayrollService::amounts($rentalSnapshot);
        $rentalIsCommission=$rentalSnapshot&&$rentalSnapshot['plan']['payroll_account']==='51051805';
        if($rentalSnapshot)$plan['accounts'][$rentalIsCommission?'comisiones':'extras']=$rentalSnapshot['plan']['payroll_account'];
        $plan = PayrollUniformService::upgrade($plan);
        $groupAmount=$uniformGroup===null?null:PayrollUniformBudgetService::calculateHeadcount($uniformGroup)['months'][$month];
        if($uniformGroup!==null)$plan['accounts']['dotacion']=PayrollUniformBudgetService::ACCOUNT;
        $p = self::annualParameters($plan['parameters']); $rates = $p['rates']; $minimum = $p['minimum'];
        $period = sprintf('%04d-%02d', $year, $month); $health = $p['health'];
        $simulation = $health['enabled'] && $period >= $health['from'] && ($health['to'] === '' || $period <= $health['to']);
        $lines = []; $componentValues = array_fill_keys(array_keys(self::COMPONENTS), []);
        foreach ($plan['people'] as $person) {
            $issues = []; $components = []; $days = PayrollCopyService::days($person, $year, $month, (float)$person['days']);
            $rental=null;$rentalManaged=array_key_exists($person['id'],$rentalAmounts);
            if($rentalManaged){
                $rental=$rentalAmounts[$person['id']][$month];
                if($rentalIsCommission){$person['commission_amount']=isset($person['sales_commission_source'])?self::sum([$person['commission_amount'],$rental]):$rental;$person['commission_pending']=$person['commission_amount']===null;}
                else $person['extras']=self::sum([$person['extras'],$rental]);
                $issues[]='Comisión de arriendos desde versión '.$rentalSnapshot['id'].': cánones nuevos del mes × tasa configurada; incorporada una sola vez.';
            }
            $salary = self::salary($person, $p);
            $apply = static fn(?float $base, ?float $rate): ?float => $base === null || $rate === null ? null : round($base * $rate / 100, 2);
            $basic = $salary === null ? null : round($salary * $days / 30, 2);
            $commission = $person['commission_amount'];
            $salarial = self::sum([$basic, $person['extras'], $commission ?? 0.]);
            $grossWithoutTransport = self::sum([$salarial, $person['non_salary']]);
            $transportSalary = self::sum([$salary, $person['extras'], $commission ?? 0.]);
            $transport = match ($person['transport_mode']) {
                'no' => 0., 'manual' => $person['transport_override'],
                default => $minimum === null || $transportSalary === null ? null : ($transportSalary <= 2 * $minimum ? ($p['transport'] === null ? null : round($p['transport'] * $days / 30, 2)) : 0.),
            };
            $gross = self::sum([$grossWithoutTransport, $transport]);
            // Ley 1393: el exceso de pagos no salariales sobre el 40% entra al IBC.
            $nonSalaryExcess = $grossWithoutTransport === null ? null : max(0, $person['non_salary'] - .4 * $grossWithoutTransport);
            $ibc = $person['ibc_override'];
            if ($ibc === null && $salarial !== null && $minimum !== null) $ibc = round(min(25 * $minimum * $days / 30, max($minimum * $days / 30, $salarial + $nonSalaryExcess)), 2);
            $benefits = $person['benefits_override'] ?? self::sum([$salarial, $transport]);
            $vacations = $person['vacations_override'] ?? $salarial;
            if(isset($person['sales_commission_source'])){
                $issues[]='Comisión de venta incorporada desde versión '.$person['sales_commission_source'].': sustituye la comisión manual de este funcionario.';
                if($commission!==0.)foreach(['ibc_override'=>'ibc','benefits_override'=>'benefits','vacations_override'=>'vacations']as$override=>$baseName)if($person[$override]!==null){$$baseName=null;$issues[]='Base manual pendiente de revisar para incorporar la comisión de venta: '.$override;}
            }
            if($rentalManaged&&$rental!==0.)foreach(['ibc_override'=>'ibc','benefits_override'=>'benefits','vacations_override'=>'vacations']as$override=>$baseName)if($person[$override]!==null){$$baseName=null;$issues[]='Revisa la base manual para incluir el sobresueldo de arriendos: '.$override;}
            // DIAN 7196/2025: el umbral del art. 114-1 compara pagos salariales,
            // sin pagos genuinamente no salariales ni el exceso incorporado solo al IBC.
            $eligible = $minimum === null || $salarial === null ? null : $salarial < 10 * $minimum;
            $exempt = $person['exemption'] === 'no' ? false : ($person['exemption'] === 'si' && $eligible !== null ? $eligible : null);
            if ($person['exemption'] === 'si' && $eligible === false) $issues[] = 'Supera o iguala 10 SMMLV: se presupuestan salud patronal, SENA e ICBF.';
            $components['salario'] = $basic; $components['extras'] = $person['extras'];
            $components['transporte'] = $transport; $components['no_salarial'] = $person['non_salary'];
            $components['comisiones'] = $commission;
            $components['capacitacion'] = (int)($plan['schema'] ?? 1) >= 5 ? $apply($basic, self::TRAINING_RATE) : (float)($person['training'] ?? 0.);
            if ($commission !== null && $commission > 0 && ($person['ibc_override'] !== null || $person['benefits_override'] !== null || $person['vacations_override'] !== null)) $issues[] = 'Hay bases manuales: revisa que incluyan las comisiones del mes.';
            foreach (['salud_empresa', 'pension_empresa', 'caja', 'sena', 'icbf'] as $key) {
                $hasExemption = in_array($key, ['salud_empresa', 'sena', 'icbf'], true);
                $base = $key === 'salud_empresa' || $key === 'pension_empresa' ? $ibc : $salarial;
                $components[$key] = $hasExemption && $exempt === null ? null : ($hasExemption && $exempt ? 0. : $apply($base, $rates[$key]));
            }
            $components['arl'] = $apply($ibc, $person['arl']);
            foreach (['prima', 'cesantias', 'intereses', 'vacaciones'] as $key) $components[$key] = $apply($key === 'vacaciones' ? $vacations : $benefits, $rates[$key]);
            $components['salud_trabajador'] = $simulation ? ($ibc === null || $minimum === null ? null : self::healthCharge($ibc, $minimum, $health)) : $apply($ibc, $rates['salud_trabajador']);
            $retired=($person['pension_status']??'contributor')==='retired_old_age';
            $components['pension_trabajador'] = $retired ? 0. : $apply($ibc, $rates['pension_trabajador']);
            if($retired)$components['pension_empresa']=0.;
            $solidarityRate = $person['solidarity_override'];
            $regime=$person['solidarity_regime']??'pending';
            if($retired)$solidarityRate=0.;
            elseif($solidarityRate===null)$solidarityRate=PayrollSolidarityService::rate($ibc,$minimum,$period,$regime);
            if($solidarityRate===null&&$period>='2027-04')$issues[]='Revisar régimen pensional y definir escala o tarifa individual de solidaridad para este período.';
            if(!$retired&&$regime==='provisional_reform'&&$period>='2027-04')$issues[]='Solidaridad: nueva escala como hipótesis presupuestal; régimen individual pendiente de confirmar.';
            if($retired)$issues[]='Pensionado de vejez/jubilación: sin pensión del trabajador, pensión patronal ni solidaridad sobre este salario. Salud y demás obligaciones conservan su cálculo. Soporte: resolución o certificado pensional.';
            $components['solidaridad'] = $apply($ibc, $solidarityRate);
            $components['retencion'] = $person['withholding']; $components['deducciones'] = $person['deductions'];
            $uniformSalary = $salary === null ? null : $salary + ($commission ?? 0.);
            $uniform = $uniformGroup!==null?['amount'=>0.,'status'=>'Dotación presupuestada globalmente por planta en 51055105']:PayrollUniformService::calculate(array_replace($person, ['days' => $days]), $p, $uniformSalary, $year, $month);
            $components['dotacion'] = $uniform['amount'];
            if ($days === 0.) {
                $components = array_fill_keys(array_keys(self::COMPONENTS), 0.);
                $gross = $ibc = $benefits = $vacations = 0.; $issues = [];
            }
            foreach ($components as $key => $value) {
                $componentValues[$key][] = $value;
                if ($value === null && $key !== 'comisiones') $issues[] = 'Falta definir ' . self::COMPONENTS[$key][0] . '.';
            }
            $costFixed = self::sum(array_filter($components, static fn($key) => self::COMPONENTS[$key][1] === 'gasto' && ($key !== 'comisiones' || $commission !== null), ARRAY_FILTER_USE_KEY));
            $employerContributions = self::sum(array_intersect_key($components, array_flip(['salud_empresa', 'pension_empresa', 'arl', 'caja', 'sena', 'icbf'])));
            $provisions = self::sum(array_intersect_key($components, array_flip(['prima', 'cesantias', 'intereses', 'vacaciones'])));
            $paymentsBase = self::sum([$gross, $employerContributions, $components['dotacion'], $components['capacitacion']]);
            $deductions = self::sum(array_filter($components, static fn($key) => self::COMPONENTS[$key][1] === 'descuento', ARRAY_FILTER_USE_KEY));
            $net = $gross === null || $deductions === null ? null : round($gross - $deductions, 2);
            if ($net !== null && $net < 0) $issues[] = 'Los descuentos superan el devengado.';
            if ($salary !== null && $minimum !== null && $salary < $minimum && $days > 0) $issues[] = 'Asignación inferior al SMMLV: revisar jornada y modalidad; esta base usa salario ordinario.';
            if (($person['salary_mode'] ?? 'directo') === 'incremento' && $salary === null && $days > 0) $issues[] = 'Falta salario del año base o porcentaje de aumento individual.';
            $commissionPending = $person['commission_pending'] && $days > 0;
            if ($commissionPending) $issues[] = 'Comisión pendiente de ingresos; se muestran solo salario y cargas de la base fija.';
            $appliedRates = $rates + ['arl' => $person['arl'], 'solidaridad' => $solidarityRate,
                'capacitacion' => (int)($plan['schema'] ?? 1) >= 5 ? self::TRAINING_RATE : null];
            if($retired){$appliedRates['pension_trabajador']=0.;$appliedRates['pension_empresa']=0.;}
            foreach (['salud_empresa', 'sena', 'icbf'] as $key) $appliedRates[$key] = $exempt === null ? null : ($exempt ? 0. : $rates[$key]);
            if ($simulation) $appliedRates['salud_trabajador'] = null; // La escala se explica con sus tramos, no como tarifa fija.
            $lines[] = ['id' => $person['id'], 'name' => $person['name'], 'role' => $person['role'], 'salary' => $salary, 'days' => $days, 'components' => $components, 'applied_rates' => $appliedRates,
                'increase_source' => self::usesIpc($person, $p) ? 'ipc' : (($person['salary_mode'] ?? 'directo') === 'incremento' ? 'individual' : 'directo'),
                'increase_applied' => self::usesIpc($person, $p) ? $p['ipc_pct'] : ($person['increase_pct'] ?? null),
                'ibc' => $ibc, 'benefits_base' => $benefits, 'vacations_base' => $vacations, 'gross_fixed' => $gross,
                'deductions' => $deductions, 'net_fixed' => $net, 'cost_fixed' => $costFixed,
                'employer_contributions' => $employerContributions, 'provisions' => $provisions, 'payments_base' => $paymentsBase, 'uniform_status' => $uniform['status'],
                'cost_total' => $commissionPending ? null : $costFixed, 'commission_pending' => $commissionPending, 'rental_payroll'=>$rentalManaged?$rental:0., 'issues' => array_values(array_unique($issues))];
        }
        $rows = []; $linked = []; $missing = 0;
        foreach (self::COMPONENTS as $key => [$label, $kind]) {
            $code = $plan['accounts'][$key]; $valid = $code !== '' && isset($catalog[$code]) && self::accountAllowed($code, $kind);
            $value = $key==='dotacion'&&$uniformGroup!==null?$groupAmount:self::sum($componentValues[$key]);
            $status = !$valid ? 'Falta asociar cuenta' : (!$lines ? 'Sin funcionarios' : ($value === null ? ($key === 'comisiones' ? 'Pendiente de ingresos' : 'Falta parámetro') : ($value === 0. ? 'Cero calculado' : 'Calculado')));
            if($key==='dotacion'&&$uniformGroup!==null)$status='Presupuesto global por planta';
            if (!$valid) $missing++;
            if ($valid) $linked[$code][] = $key;
            $rows[$key] = ['label' => $label, 'kind' => $kind, 'code' => $code, 'account_name' => $valid ? $catalog[$code]['name'] : '', 'amount' => $value, 'known' => $key==='dotacion'&&$uniformGroup!==null?($groupAmount??0.):round(array_sum(array_filter($componentValues[$key],static fn($v)=>$v!==null)),2), 'status' => $status];
        }
        $unlinked = [];
        foreach ($catalog as $code => $account) {
            $code = (string)$code;
            if (isset($linked[$code]) || !self::accountAllowed($code, 'gasto')) continue;
            if (preg_match('/^(5105|5205|7205)/', $code) || preg_match('/n[oó]mina|salario|sueldos|cesant[ií]as|prima de servicio|vacaciones|aportes.*(salud|pensi[oó]n)/iu', $account['name'])) $unlinked[] = ['code' => $code, 'name' => $account['name']];
        }
        return ['uniform_grouped'=>$uniformGroup!==null,'lines' => $lines, 'components' => $rows, 'unlinked_accounts' => $unlinked, 'missing_accounts' => $missing, 'simulation' => $simulation,
            'totals' => ['cost_fixed' => self::sum([self::sum(array_column($lines, 'cost_fixed')),$groupAmount??0.]), 'cost_total' => self::sum([self::sum(array_column($lines, 'cost_total')),$groupAmount??0.]),
                'net_fixed' => self::sum(array_column($lines, 'net_fixed')), 'people' => count($lines),
                'employer_contributions' => self::sum(array_column($lines, 'employer_contributions')), 'provisions' => self::sum(array_column($lines, 'provisions')),
                'payments_base' => self::sum([self::sum(array_column($lines, 'payments_base')),$groupAmount??0.]), 'uniform' => $uniformGroup!==null?$groupAmount:self::sum(array_column(array_column($lines, 'components'), 'dotacion')),
                'commission_pending' => count(array_filter($lines, static fn($line) => $line['commission_pending']))]];
    }
}
