<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Infrastructure\Database;
use App\Repositories\AreaRepository;
use App\Repositories\MacroIndicadoresRepository;
use App\Services\MacroIndicadoresService;
use App\Services\RequestContextService;
use Throwable;

final class MacroAuditoriaFuentesController
{
  public function __construct(private Request $request) {}

  public function handle(): void
  {
    $db = Database::connection();
    $areas = (new AreaRepository($db))->all();
    $selectedAreaId = RequestContextService::resolveAreaId($this->request, $areas);

    $selectedMode = RequestContextService::resolveMode($this->request, 'resultado');
    $service = new MacroIndicadoresService(new MacroIndicadoresRepository($db));
    $availableYears = $selectedAreaId > 0 ? $service->availableYears($selectedAreaId) : [];
     $selectedYear = RequestContextService::resolveYear($this->request, $availableYears);
     $availableYears = RequestContextService::buildYearOptions($availableYears, $selectedYear);

    $report = ['summary' => [], 'components' => [], 'indicators' => []];
    $errorMessage = '';
    try {
      $report = $service->buildAuditReport($selectedAreaId, $selectedYear, $selectedMode);
    } catch (Throwable $e) {
      $errorMessage = $e->getMessage();
    }

    $title = 'Macro auditoria de fuentes';
    $viewPath = dirname(__DIR__) . '/Views/finanzas/macro/auditoria_fuentes.php';
    require $viewPath;
  }
}


