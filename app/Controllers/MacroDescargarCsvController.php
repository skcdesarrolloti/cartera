<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Infrastructure\Database;
use App\Repositories\AreaRepository;
use App\Repositories\MacroIndicadoresRepository;
use App\Services\CsvResponseService;
use App\Services\MacroIndicadoresService;
use App\Services\RequestContextService;
use Throwable;

final class MacroDescargarCsvController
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

    $report = ['rows' => []];
    $errorMessage = '';
    try {
      $report = $service->buildContextReport($selectedAreaId, $selectedYear, $selectedMode);
    } catch (Throwable $e) {
      $errorMessage = $e->getMessage();
    }

    $download = (int)$this->request->query('download', 0) === 1;
    if ($download) {
      $csvLimit = RequestContextService::resolvePositiveInt($this->request, 'limit', 20000, 100, 50000);
      $rows = (array)($report['rows'] ?? []);
      $fileName = 'macro_indicadores_' . $selectedAreaId . '_' . $selectedYear . '_' . $selectedMode . '.csv';
      $csvRows = [];
      foreach ($rows as $row) {
        $csvRows[] = [
          (string)($row['codigo'] ?? ''),
          (string)($row['nombre'] ?? ''),
          (string)($row['categoria'] ?? ''),
          $row['valor_anual'] !== null ? (string)round((float)$row['valor_anual'], 2) : '',
          (string)($row['error'] ?? ''),
          (string)($row['formula'] ?? ''),
        ];
      }
      CsvResponseService::download($fileName, ['codigo', 'nombre', 'categoria', 'valor_anual', 'error', 'formula'], $csvRows, $csvLimit);
      return;
    }

    $title = 'Descarga CSV macro';
    $viewPath = dirname(__DIR__) . '/Views/finanzas/macro/descargar_csv.php';
    require $viewPath;
  }
}


