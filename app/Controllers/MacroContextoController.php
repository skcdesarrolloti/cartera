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

final class MacroContextoController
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

    $report = ['summary' => ['categorias' => []], 'top_rows' => [], 'rows' => []];
    $errorMessage = '';
    try {
      $report = $service->buildContextReport($selectedAreaId, $selectedYear, $selectedMode);
    } catch (Throwable $e) {
      $errorMessage = $e->getMessage();
    }
    $tablePage = RequestContextService::resolvePositiveInt($this->request, 'page', 1, 1, 100000);
    $tableLimit = RequestContextService::resolvePositiveInt($this->request, 'limit', 100, 25, 500);
    $allRows = (array)($report['rows'] ?? []);
    $tableTotal = count($allRows);
    $tablePages = max(1, (int)ceil($tableTotal / $tableLimit));
    if ($tablePage > $tablePages) {
      $tablePage = $tablePages;
    }
    $tableOffset = ($tablePage - 1) * $tableLimit;
    $tableRows = array_slice($allRows, $tableOffset, $tableLimit);

    $title = 'Macro contexto';
    $viewPath = dirname(__DIR__) . '/Views/finanzas/macro/contexto.php';
    require $viewPath;
  }
}


