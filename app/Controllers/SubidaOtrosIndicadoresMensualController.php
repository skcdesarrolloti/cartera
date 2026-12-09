<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Infrastructure\Database;
use App\Repositories\AreaRepository;
use App\Repositories\OtrosIndicadoresMensualesRepository;
use App\Services\OtrosIndicadoresMensualesService;
use App\Services\RequestContextService;
use App\Services\FinancialAreaScopeService;
use App\Services\UploadValidationService;
use Throwable;

final class SubidaOtrosIndicadoresMensualController
{
  public function __construct(private Request $request) {}

  private function downloadExcelTemplate(int $selectedYear, int $selectedMonth, string $downloadTemplate,int $selectedAreaId): void
  {
    $templatePath = dirname(__DIR__, 2) . '/public/templates/plantilla_otros_indicadores_2026.xlsx';
    if (!is_file($templatePath)) {
      http_response_code(404);
      header('Content-Type: text/plain; charset=UTF-8');
      echo 'No se encontro la plantilla Excel.';
      return;
    }

    $isMonthly = in_array($downloadTemplate, ['mensual', 'mensual_excel'], true);
    $suffix = $isMonthly
      ? ('mes_' . str_pad((string)$selectedMonth, 2, '0', STR_PAD_LEFT))
      : 'anual';
    $temporary=$isMonthly?\App\Services\FinancialMonthlyTemplateService::build($templatePath,$selectedYear,$selectedMonth,$selectedAreaId):null;
    if($temporary!==null)$templatePath=$temporary;
    $downloadName = $isMonthly?'plantilla_gestion_financiera_' . $selectedYear . '_' . $suffix . '.xlsx':'plantilla_gestion_financiera_historicos.xlsx';

    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $downloadName . '"');
    header('Content-Length: ' . (string)filesize($templatePath));
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    try{readfile($templatePath);}finally{if($temporary!==null)@unlink($temporary);}
  }

  public function handle(): void
  {
    $db = Database::connection();
    $areas = FinancialAreaScopeService::onlyFinancialArea((new AreaRepository($db))->allReadOnly());
    $selectedAreaId = FinancialAreaScopeService::forcedAreaId($areas);
    $selectedYear = max(2000, (int)$this->request->query('anio', (int)date('Y')));
    $selectedMonth = max(1, min(12, (int)$this->request->query('mes', 1)));

    $downloadTemplate = strtolower(trim((string)$this->request->query('download_template', '')));
    if (in_array($downloadTemplate, ['mensual', 'anual', 'mensual_excel', 'anual_excel', 'excel'], true)) {
      $this->downloadExcelTemplate($selectedYear, $selectedMonth, $downloadTemplate,$selectedAreaId);
      return;
    }

    $errors = [];
    $messages = [];
    $replaceYearsMode = false;

    $service = new OtrosIndicadoresMensualesService(new OtrosIndicadoresMensualesRepository($db));
    if ($this->request->method() === 'POST') {
      try {
        FinancialAreaScopeService::assertDestination($this->request->post('area_id', $selectedAreaId), $selectedAreaId);
        $files = $this->request->allFiles();
        $file = $files['archivo'] ?? null;
        $tmpPath = UploadValidationService::requireUploadedFile(is_array($file) ? $file : null, ['xlsx', 'xls']);
        $fileName = is_array($file) ? (string)($file['name'] ?? '') : '';
        $extension = strtolower((string)pathinfo($fileName, PATHINFO_EXTENSION));
        $replaceYearsMode = (int)$this->request->post('replace_years', 0) === 1;
        $result = $service->importFile($selectedAreaId, $tmpPath, $extension !== '' ? $extension : 'xlsx', $replaceYearsMode);
        $messages[] = 'Importacion completada. Filas procesadas: ' . (int)$result['processed'] . '. Filas importadas: ' . (int)$result['imported'] . '.';
        if ($replaceYearsMode) {
          $years = (array)($result['years'] ?? []);
          $messages[] = 'Modo reemplazo aplicado por anio. Anios: ' . implode(', ', array_map(static fn($value): string => (string)(int)$value, $years)) . '. Filas eliminadas: ' . (int)($result['deleted_rows'] ?? 0) . '.';
        }
      } catch (Throwable $e) {
        $errors[] = $e->getMessage();
      }
    }

    $availableYears = $service->availableYears($selectedAreaId);
    $title = 'Subir otros indicadores mensual';
    $viewPath = dirname(__DIR__) . '/Views/finanzas/subidas/otros_indicadores_mensual.php';
    require $viewPath;
  }
}
