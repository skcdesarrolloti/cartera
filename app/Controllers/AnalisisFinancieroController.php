<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Infrastructure\Database;
use App\Repositories\AreaRepository;
use App\Repositories\IndicadoresFinancierosRepository;
use App\Services\IndicadoresFinancierosService;
use App\Services\RequestContextService;
use Throwable;

final class AnalisisFinancieroController
{
  public function __construct(private Request $request) {}

  public function handle(): void
  {
    $db = Database::connection();
    $areas = (new AreaRepository($db))->all();
    $selectedAreaId = RequestContextService::resolveAreaId($this->request, $areas);

    $service = new IndicadoresFinancierosService(new IndicadoresFinancierosRepository($db));
    $availableYears = $selectedAreaId > 0 ? $service->availableYears($selectedAreaId) : [];
     $selectedYear = RequestContextService::resolveYear($this->request, $availableYears);
     $availableYears = RequestContextService::buildYearOptions($availableYears, $selectedYear);
    $selectedQuarter = RequestContextService::resolvePositiveInt(
      $this->request,
      'trimestre',
      4,
      1,
      4
    );
    $selectedCompareYear = RequestContextService::resolvePositiveInt(
      $this->request,
      'anio_comparar',
      max(1900, $selectedYear - 1),
      1900,
      3000
    );
    // Regla global solicitada: el anio comparativo siempre es anio - 1.
    $selectedCompareYear = max(1900, $selectedYear - 1);

    $kpi = ['summary' => []];
    $kpiCompare = ['summary' => []];
    $cutoffMonth = $selectedQuarter * 3;
    $errorMessage = '';
    try {
      $kpi = $service->buildKpiCargosReport($selectedAreaId, $selectedYear, [], $cutoffMonth);
      $kpiCompare = $service->buildKpiCargosReport($selectedAreaId, $selectedCompareYear, [], $cutoffMonth);
    } catch (Throwable $e) {
      $errorMessage = $e->getMessage();
    }

    $title = 'Analisis financiero';
    $viewPath = dirname(__DIR__) . '/Views/finanzas/analisis_financiero/index.php';
    require $viewPath;
  }
}


