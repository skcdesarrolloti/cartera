<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Infrastructure\Database;
use App\Repositories\AreaRepository;
use App\Repositories\CuentasResumenRepository;
use App\Services\CuentasResumenService;
use App\Services\RequestContextService;

final class ReporteIngresosAnioDetalleController
{
  public function __construct(private Request $request) {}

  public function handle(): void
  {
    $db = Database::connection();
    $areaRepository = new AreaRepository($db);
    $areas = $areaRepository->all();
    $selectedAreaId = RequestContextService::resolveAreaId($this->request, $areas);

    $prefixes = ['41', '42'];
    $service = new CuentasResumenService(new CuentasResumenRepository($db));
    $availableYears = $selectedAreaId > 0 ? $service->availableYears($selectedAreaId, $prefixes) : [];
     $selectedYear = RequestContextService::resolveYear($this->request, $availableYears);
     $availableYears = RequestContextService::buildYearOptions($availableYears, $selectedYear);

    $report = $service->buildReport($selectedAreaId, $selectedYear, $prefixes);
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
    $title = 'Reporte ingresos anual detalle';
    $viewPath = dirname(__DIR__) . '/Views/finanzas/cuentas_resumen/index.php';
    require $viewPath;
  }
}


