<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Infrastructure\Database;
use App\Repositories\AreaRepository;
use App\Repositories\CuentasResumenRepository;
use App\Services\CsvResponseService;
use App\Services\RequestContextService;
use App\Services\VariablesSugeridasService;
use Throwable;

final class VariablesSugeridasPdfController
{
  public function __construct(private Request $request) {}

  public function handle(): void
  {
    $db = Database::connection();
    $areas = (new AreaRepository($db))->all();
    $selectedAreaId = RequestContextService::resolveAreaId($this->request, $areas);

    $service = new VariablesSugeridasService(new CuentasResumenRepository($db));
    $availableYears = $selectedAreaId > 0 ? $service->availableYears($selectedAreaId) : [];
     $selectedYear = RequestContextService::resolveYear($this->request, $availableYears);
     $availableYears = RequestContextService::buildYearOptions($availableYears, $selectedYear);

    $report = ['summary' => [], 'rows' => []];
    $errorMessage = '';
    try {
      $report = $service->buildSuggestions($selectedAreaId, $selectedYear);
    } catch (Throwable $e) {
      $errorMessage = $e->getMessage();
    }

    $downloadFormat = RequestContextService::resolveInputEnum($this->request, 'format', ['csv'], '');
    if ($downloadFormat === 'csv') {
      $csvLimit = RequestContextService::resolvePositiveInt($this->request, 'limit', 20000, 100, 50000);
      $rows = (array)($report['rows'] ?? []);
      $fileName = 'variables_sugeridas_' . $selectedAreaId . '_' . $selectedYear . '.csv';
      $csvRows = [];
      foreach ($rows as $row) {
        $csvRows[] = [
          (string)($row['cuenta_mayor'] ?? ''),
          (string)($row['cuenta_aux'] ?? ''),
          (string)($row['nombre'] ?? ''),
          (string)round((float)($row['presupuesto'] ?? 0.0), 2),
          (string)round((float)($row['resultado'] ?? 0.0), 2),
          (string)round((float)($row['desviacion'] ?? 0.0), 2),
          (string)round((float)($row['impacto_pct'] ?? 0.0), 2),
          (string)($row['accion_sugerida'] ?? ''),
        ];
      }
      CsvResponseService::download(
        $fileName,
        ['cuenta_mayor', 'cuenta_aux', 'nombre', 'presupuesto', 'resultado', 'desviacion', 'impacto_pct', 'accion_sugerida'],
        $csvRows,
        $csvLimit
      );
      return;
    }

    $isPrintView = (int)$this->request->query('print', 0) === 1;
    $title = 'Variables sugeridas PDF';
    $viewPath = dirname(__DIR__) . '/Views/finanzas/variables_sugeridas/pdf.php';
    require $viewPath;
  }
}


