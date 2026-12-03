<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Infrastructure\Database;
use App\Navigation\DashboardSidebarMenuBuilder;
use App\Repositories\AreaRepository;
use App\Repositories\FinancialProjectionRepository;
use App\Repositories\AccountMatrixReadRepository;
use App\Repositories\MonthlyPayrollRepository;
use App\Services\BudgetAccountMatrixService;
use App\Services\FinancialAreaScopeService;
use App\Services\RequestContextService;
use App\Support\BudgetWorkspace;

final class BudgetVariablesController
{
    public function __construct(private Request $request) {}

    public function handle(): void
    {
        // Mantiene el control de acceso existente y consulta solo el catalogo de areas.
        $db = Database::connection();
        $areas = (new AreaRepository($db))->allReadOnly();
        if ($this->request->method() !== 'GET') {
            http_response_code(409);
            header('Content-Type: text/plain; charset=utf-8');
            echo 'La planeación anterior está en pausa. Recarga Presupuesto y gestión para comenzar con las variables del presupuesto. No se guardaron cambios.';
            return;
        }

        $area = FinancialAreaScopeService::forcedAreaId($areas);
        $year = RequestContextService::resolveYear($this->request, []);
        $budgetYear = RequestContextService::resolvePositiveInt($this->request, 'presupuesto_anio', 2027, 1900, 2199);
        $month = RequestContextService::resolvePositiveInt($this->request, 'mes', (int)date('n'), 1, 12);
        $profile = RequestContextService::resolveIncomeProfile($this->request);
        $collectionArea = RequestContextService::resolvePositiveInt($this->request, 'recaudos_area_id', $area, 1, PHP_INT_MAX);
        $context = ['area_id' => $area, 'recaudos_area_id' => $collectionArea, 'anio' => $year, 'mes' => $month, 'income_profile' => $profile, 'presupuesto_anio' => $budgetYear];
        $category = basename($this->request->path());
        $selectedCategory = isset(BudgetWorkspace::CATEGORIES[$category]) ? $category : null;
        $title = $selectedCategory === null ? 'Variables del presupuesto' : BudgetWorkspace::CATEGORIES[$selectedCategory]['title'];
        $sidebarSections = (new DashboardSidebarMenuBuilder())->build($year, $month, $collectionArea, 0, '', 'informe_anio', '', '', '', $profile, $area, $budgetYear);
        $catalog = (new FinancialProjectionRepository($db))->catalog($area);
        $rules = (new AccountMatrixReadRepository($db))->rules($area);
        $matrix = (new BudgetAccountMatrixService())->build($catalog, $rules, (new MonthlyPayrollRepository($db))->latestByYear($area, $budgetYear), $budgetYear);
        header('Cache-Control: no-store');

        require dirname(__DIR__) . '/Views/finanzas/presupuesto_variables.php';
    }
}
