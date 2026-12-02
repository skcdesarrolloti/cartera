<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Infrastructure\Database;
use App\Repositories\AreaRepository;
use App\Repositories\BalanceIndicadoresRepository;
use App\Repositories\CuentasResumenRepository;
use App\Services\CuentasResumenService;
use App\Services\RequestContextService;

final class CuentasBalanceController
{
  public function __construct(private Request $request) {}

  public function handle(): void
  {
    $db = Database::connection();
    $areaRepository = new AreaRepository($db);
    $areas = $areaRepository->all();
    $selectedAreaId = RequestContextService::resolveAreaId($this->request, $areas);

    $prefixes = ['1', '2', '3'];
    $service = new CuentasResumenService(new CuentasResumenRepository($db));
    $availableYearsOperativo = $selectedAreaId > 0 ? $service->availableYears($selectedAreaId, $prefixes) : [];
    $balanceRepository = new BalanceIndicadoresRepository($db);
    $balanceRepository->ensureSchema();
    $availableYearsBalance = $balanceRepository->years();
    $availableYears = $availableYearsBalance !== [] ? $availableYearsBalance : $availableYearsOperativo;
     $selectedYear = RequestContextService::resolveYear($this->request, $availableYears);
     $availableYears = RequestContextService::buildYearOptions($availableYears, $selectedYear);
    // Regla global solicitada: el anio comparativo siempre es anio - 1.
    $selectedCompareYear = max(1900, $selectedYear - 1);

    $report = $balanceRepository->comparativeByYear($selectedYear, $selectedCompareYear, 500, $selectedAreaId);
    $report['monthly'] = [];
    $report['aux_rows'] = (array)($report['account_rows'] ?? []);
    $tableLimit = RequestContextService::resolvePositiveInt($this->request, 'limit', 50, 10, 500);
    $tablePage = RequestContextService::resolvePositiveInt($this->request, 'page', 1, 1, 100000);
    $allAuxRows = (array)($report['aux_rows'] ?? []);
    $tableTotal = count($allAuxRows);
    $tablePages = max(1, (int)ceil($tableTotal / $tableLimit));
    if ($tablePage > $tablePages) {
      $tablePage = $tablePages;
    }
    $tableOffset = ($tablePage - 1) * $tableLimit;
    $tableRows = array_slice($allAuxRows, $tableOffset, $tableLimit);
    $availableCompareYears = $availableYears;
    $isBalanceComparative = true;
    $title = 'Cuentas balance (1xxx/2xxx/3xxx)';
    $viewPath = dirname(__DIR__) . '/Views/finanzas/cuentas_resumen/index.php';
    require $viewPath;
  }
}


