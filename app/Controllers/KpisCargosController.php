<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Infrastructure\Database;
use App\Repositories\AreaRepository;
use App\Repositories\IndicadoresFinancierosRepository;
use App\Services\IndicadoresFinancierosService;
use App\Services\RequestContextService;

final class KpisCargosController
{
  public function __construct(private Request $request) {}

  public function handle(): void
  {
    $db = Database::connection();
    $areaRepository = new AreaRepository($db);
    $areas = $areaRepository->all();
    $selectedAreaId = RequestContextService::resolveAreaId($this->request, $areas);

    $service = new IndicadoresFinancierosService(new IndicadoresFinancierosRepository($db));
    $availableYears = $selectedAreaId > 0 ? $service->availableYears($selectedAreaId) : [];
     $selectedYear = RequestContextService::resolveYear($this->request, $availableYears);
     $availableYears = RequestContextService::buildYearOptions($availableYears, $selectedYear);

    $report = $service->buildKpiCargosReport($selectedAreaId, $selectedYear);
    $title = 'KPIs por cargo';
    $viewPath = dirname(__DIR__) . '/Views/finanzas/kpis_cargos/index.php';
    require $viewPath;
  }
}


