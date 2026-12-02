<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Infrastructure\Database;
use App\Repositories\AccountAnalyticsRepository;
use App\Repositories\AreaRepository;
use App\Services\AccountAnalyticsService;
use App\Services\RequestContextService;

final class DriversCuentasController
{
  public function __construct(private Request $request) {}

  public function handle(): void
  {
    $db = Database::connection();
    $areaRepository = new AreaRepository($db);
    $areas = $areaRepository->all();
    $selectedAreaId = RequestContextService::resolveAreaId($this->request, $areas);

    $group = RequestContextService::resolveGrupo($this->request, '41');
    $service = new AccountAnalyticsService(new AccountAnalyticsRepository($db));
    $prefixes = $service->prefixesByGroup($group);
    $availableYears = $selectedAreaId > 0 ? $service->availableYears($selectedAreaId, $prefixes) : [];
     $selectedYear = RequestContextService::resolveYear($this->request, $availableYears);
     $availableYears = RequestContextService::buildYearOptions($availableYears, $selectedYear);

    $report = $service->buildDriversReport($selectedAreaId, $selectedYear, $group);
    $selectedGroup = $prefixes[0] ?? '41';
    $title = 'Drivers de cuentas (' . $selectedGroup . 'xx)';
    $viewPath = dirname(__DIR__) . '/Views/finanzas/drivers_cuentas/index.php';
    require $viewPath;
  }
}


