<?php

declare(strict_types=1);

namespace App\Services;

/** Matrices del nuevo presupuesto: solo fuentes guardadas en variables, sin planes anteriores. */
final class BudgetAccountMatrixService
{
    private static function category(string $code, string $name): ?string
    {
        if (str_starts_with($code, '4')) return 'ingresos';
        if (!in_array(substr($code, 0, 1), ['5', '6', '7'], true)) return null;
        $normalized = strtolower((string)(iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $name) ?: $name));
        return str_starts_with($code, '5305') || preg_match('/financier|intereses.*(banc|credit|prestam)|gastos bancarios|gravamen.*financier/', $normalized) ? 'financieros' : 'costos-gastos';
    }

    private static function blank(): array
    {
        return ['value' => null, 'known' => 0., 'status' => 'sin_fuente', 'sources' => []];
    }

    private static function combine(array $cells): array
    {
        $known = 0.; $complete = $cells !== []; $hasSource = false; $sources = [];
        foreach ($cells as $cell) {
            $known += $cell['known']; $complete = $complete && $cell['value'] !== null;
            $hasSource = $hasSource || $cell['status'] !== 'sin_fuente';
            foreach ($cell['sources'] as $source) $sources[$source] = $source;
        }
        return ['value' => $complete ? round($known, 2) : null, 'known' => round($known, 2),
            'status' => $complete ? 'calculado' : ($hasSource ? 'parcial' : 'sin_fuente'), 'sources' => array_values($sources)];
    }

    public static function incomeBases(array $catalog, array $details, array $values): array
    {
        $bases=[];
        foreach ($details as $code=>$account) if (str_starts_with((string)$code,'4')) {
            for ($month=1;$month<=12;$month++) $bases[(string)$code][$month]=$values[$code][$month]['value']??null;
        }
        $detailBases=$bases;
        for ($month=1;$month<=12;$month++) {
            $parts=array_map(static fn($row)=>$row[$month],$detailBases);
            $bases['all'][$month]=$parts&&!in_array(null,$parts,true)?round(array_sum($parts),2):null;
        }
        return $bases;
    }

    public static function basesFromMatrix(array $matrix): array
    {
        $out=[];
        foreach ($matrix['groups']['ingresos']['rows'] as $row) if (!$row['parent']) $out[$row['code']]=array_map(static fn($cell)=>$cell['value'],$row['months']);
        $out['all']=array_map(static fn($cell)=>$cell['value'],$matrix['groups']['ingresos']['months']);
        return $out;
    }

    public function build(array $catalog, array $rules, array $snapshots, int $year, array $analyses = [], array $incomeForecasts = [], ?array $rentalSnapshot = null): array
    {
        $zeroes = array_fill_keys(array_keys($catalog), 0.);
        $details = array_intersect_key($catalog, (new BalanceMatrixService())->detailValues($zeroes, $rules));
        $currentDetails = $details;
        $values = []; $warnings = [];
        $salesSnapshot=$incomeForecasts[SalesCommissionBudgetService::ACCOUNT]??null;
        if(!isset($salesSnapshot['plan']['sales_commission_budget']))$salesSnapshot=null;
        $uniformGrouped=isset($analyses[PayrollUniformBudgetService::ACCOUNT]['plan']['uniform_headcount']);
        foreach ($snapshots as $month => $snapshot) {
            if ($month < 1 || $month > 12) continue;
            $plan = $snapshot['plan'];
            if($salesSnapshot)$plan=SalesCommissionBudgetService::payroll($plan,$salesSnapshot,(int)$month);
            // Se calcula contra el catalogo guardado y el actual: conserva trazabilidad de cuentas retiradas.
            $sourceCatalog = $details;
            foreach ($plan['accounts'] as $key => $code) if ($code !== '' && !isset($sourceCatalog[$code])) $sourceCatalog[$code] = ['name' => $catalog[$code]['name'] ?? ('Cuenta de nómina ' . $code . ' · revisar catálogo')];
            $calculation = MonthlyPayrollService::calculate(MonthlyPayrollService::forBudget($plan, $sourceCatalog, $year), $year, (int)$month, $sourceCatalog,null,null,$rentalSnapshot);
            foreach ($calculation['components'] as $key => $component) {
                if($key==='dotacion'&&$uniformGrouped)continue; // Una sola fuente: planta proyectada, sin importar el detalle individual anterior.
                if ($component['kind'] !== 'gasto' || $calculation['totals']['people'] === 0) continue;
                $code = (string)$component['code'];
                if ($code === '' || !MonthlyPayrollService::accountAllowed($code, 'gasto')) {
                    if ($component['amount'] === null || $component['amount'] != 0.) $warnings[] = 'Mes ' . $month . ': ' . $component['label'] . ' sin cuenta; falta asociarlo desde nómina.';
                    continue;
                }
                if (isset($catalog[$code]) && !isset($currentDetails[$code])) {
                    $warnings[] = 'Mes ' . $month . ': la cuenta ' . $code . ' es agrupadora; selecciona una cuenta de detalle en nómina.';
                    continue;
                }
                if (!isset($details[$code])) {
                    $details[$code] = $sourceCatalog[$code];
                    $warnings[] = 'Cuenta ' . $code . ' utilizada en nómina: revisar su vigencia o condición de detalle en el catálogo.';
                }
                $cell = $values[$code][$month] ?? self::blank();
                $first = $cell['status'] === 'sin_fuente';
                $cell['known'] = round($cell['known'] + ($component['known'] ?? $component['amount'] ?? 0.), 2);
                $complete = $component['amount'] !== null && ($first || $cell['value'] !== null);
                $cell['value'] = $complete ? $cell['known'] : null;
                $cell['status'] = $complete ? 'calculado' : 'parcial';
                $cell['sources'][] = 'Nómina · ' . $component['label'] . ' · versión ' . $snapshot['id'];
                if($salesSnapshot&&$key==='comisiones')$cell['sources'][]='Incluye comisiones de venta · versión '.$salesSnapshot['id'];
                if($rentalSnapshot&&$key===($rentalSnapshot['plan']['payroll_account']==='51051805'?'comisiones':'extras'))$cell['sources'][]='Incluye sobresueldos de arriendos · versión '.$rentalSnapshot['id'];
                if ($calculation['simulation']) $cell['sources'][] = 'Incluye escala de salud simulada';
                $values[$code][$month] = $cell;
            }
        }
        $payrollAccounts=BudgetAccountAnalysisService::payrollAccounts($snapshots);
        if($rentalSnapshot&&($rentalSnapshot['plan']['payroll_account']??'')!=='')$payrollAccounts[$rentalSnapshot['plan']['payroll_account']]=true;
        foreach($incomeForecasts as$code=>$snapshot){
            $code=(string)$code;if(!str_starts_with($code,'4')||!isset($currentDetails[$code]))continue;
            $selected=$snapshot['calculation']['selected'];
            foreach($selected['budget_months']as$month=>$amount)$values[$code][$month]=['value'=>$amount,'known'=>$amount??0.,'status'=>($snapshot['plan']['no_budget']??false)?'excluido':($amount===null?'parcial':'calculado'),'sources'=>[($snapshot['plan']['no_budget']??false)?'No se presupuesta · '.$snapshot['plan']['no_budget_reason']:'Presupuesto de ingresos · versión '.$snapshot['id']]];
        }
        $ordered=$analyses;
        uksort($ordered,static fn($a,$b)=>((int)!str_starts_with((string)$a,'4'))<=>((int)!str_starts_with((string)$b,'4')));
        foreach ($ordered as $code=>$snapshot) {
            $code=(string)$code; $plan=$snapshot['plan'];
            if(isset($incomeForecasts[$code]))continue; // Una sola fuente presupuestal por cuenta, sin duplicar el detalle anterior.
            if (($plan['source']??'')!=='detail') continue;
            if (!isset($currentDetails[$code])) { $warnings[]='Análisis de cuenta '.$code.': revisar catálogo; no se agrega a subtotales.'; continue; }
            if (isset($payrollAccounts[$code])&&!($code===PayrollUniformBudgetService::ACCOUNT&&isset($plan['uniform_headcount']))) { $warnings[]='Cuenta '.$code.': se usa nómina; el detalle manual anterior no se suma para evitar duplicación.'; continue; }
            $calculated=BudgetAccountAnalysisService::calculate($plan,self::incomeBases($catalog,$currentDetails,$values));
            foreach ($calculated['months'] as $month=>$amount) $values[$code][$month]=['value'=>$amount,'known'=>$calculated['known_months'][$month],'status'=>($plan['no_budget']??false)?'excluido':($amount===null?'parcial':'calculado'),'sources'=>['Análisis de cuenta · versión '.$snapshot['id']]];
        }
        $investment=$incomeForecasts[InvestmentBudgetService::ACCOUNT]??null;
        if(isset($investment['calculation']['fund_commissions'])&&isset($currentDetails['53051505'])){
            foreach($investment['calculation']['fund_commissions']as$m=>$fee){
                $cell=$values['53051505'][$m]??['value'=>0.,'known'=>0.,'status'=>'calculado','sources'=>[]];
                $cell['known']=round($cell['known']+($fee??0.),2);
                $cell['value']=$cell['value']===null||$fee===null?null:$cell['known'];$cell['status']=$cell['value']===null?'parcial':'calculado';
                $cell['sources'][]='Comisión fiducias · portafolio aprobado versión '.$investment['id'].' · ingreso aumentado por igual importe';
                $values['53051505'][$m]=$cell;
            }
        }
        if($salesSnapshot){
            $sales=SalesCommissionBudgetService::calculate($salesSnapshot['plan']['sales_commission_budget']);
            foreach($sales['totals']['external']as$m=>$amount)if(isset($currentDetails[SalesCommissionBudgetService::EXTERNAL_ACCOUNT]))$values[SalesCommissionBudgetService::EXTERNAL_ACCOUNT][$m]=['value'=>$amount,'known'=>$amount??0.,'status'=>$amount===null?'parcial':'calculado','sources'=>['Consultores externos · comisiones de venta · versión '.$salesSnapshot['id']]];
            $payrollIssues=SalesCommissionBudgetService::payrollIssues($salesSnapshot['plan']['sales_commission_budget'],$snapshots,$year);
            foreach($payrollIssues as$issue)$warnings[]='Comisiones de venta: '.$issue;
            // Una vinculación perdida después de aplicar no convierte la comisión en cero.
            foreach($sales['employees']as$id=>$amounts)foreach($amounts as$m=>$amount){$people=array_column($snapshots[$m]['plan']['people']??[],null,'id');if($amount!==0.&&!isset($people[$id])&&isset($currentDetails['51051805'])){$cell=$values['51051805'][$m]??self::blank();$cell['value']=null;$cell['status']='parcial';$cell['sources'][]='Falta funcionario vinculado a comisiones de venta';$values['51051805'][$m]=$cell;}}
        }
        if($rentalSnapshot){
            foreach(RentalAdvisorPayrollService::payrollIssues($rentalSnapshot['plan'],$rentalSnapshot['result'],$snapshots,$year) as $issue)$warnings[]='Sobresueldos de arriendos: '.$issue;
            $account=$rentalSnapshot['plan']['payroll_account'];
            foreach(RentalAdvisorPayrollService::amounts($rentalSnapshot) as $id=>$amounts)foreach($amounts as $m=>$amount){$people=array_column($snapshots[$m]['plan']['people']??[],null,'id');if($amount!==0.&&!isset($people[$id])&&isset($currentDetails[$account])){$cell=$values[$account][$m]??self::blank();$cell['value']=null;$cell['status']='parcial';$cell['sources'][]='Falta funcionario vinculado a sobresueldos de arriendos';$values[$account][$m]=$cell;}}
        }
        $groups = [];
        foreach (['ingresos', 'costos-gastos', 'financieros'] as $category) {
            $leaves = [];
            foreach ($details as $code => $account) {
                $code = (string)$code;
                if (self::category($code, $account['name']) !== $category) continue;
                $months = [];
                for ($month = 1; $month <= 12; $month++) $months[$month] = $values[$code][$month] ?? self::blank();
                $total=self::combine($months);if(($months[1]['status']??'')==='excluido')$total['status']='excluido';
                $leaves[$code] = ['code' => $code, 'name' => $account['name'], 'parent' => false, 'months' => $months, 'total' => $total];
            }
            $rows = $leaves;
            foreach ($catalog as $code => $account) {
                $code = (string)$code;
                if (isset($details[$code])) continue;
                $children = array_filter($leaves, static fn($leaf) => $leaf['code'] !== $code && str_starts_with($leaf['code'], $code));
                if (!$children) continue;
                $months = [];
                for ($month = 1; $month <= 12; $month++) $months[$month] = self::combine(array_map(static fn($leaf) => $leaf['months'][$month], $children));
                $rows[$code] = ['code' => $code, 'name' => $account['name'], 'parent' => true, 'months' => $months, 'total' => self::combine($months)];
            }
            uksort($rows, static fn($a, $b) => strcmp((string)$a, (string)$b));
            $months = [];
            for ($month = 1; $month <= 12; $month++) $months[$month] = self::combine(array_map(static fn($leaf) => $leaf['months'][$month], $leaves));
            $groups[$category] = ['rows' => array_values($rows), 'months' => $months, 'total' => self::combine($months), 'count' => count($leaves)];
        }
        return ['groups' => $groups, 'warnings' => array_values(array_unique($warnings)), 'saved_months' => array_keys($snapshots)];
    }
}
