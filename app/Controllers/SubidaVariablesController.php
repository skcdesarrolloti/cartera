<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Infrastructure\Database;
use App\Repositories\AreaRepository;
use App\Repositories\CuentasCatalogoAdminRepository;
use App\Services\CuentasCatalogoAdminService;
use App\Services\RequestContextService;
use App\Services\FinancialAreaScopeService;
use App\Services\UploadValidationService;
use Throwable;

final class SubidaVariablesController
{
  public function __construct(private Request $request) {}

  public function handle(): void
  {
    $errors = [];
    $messages = [];

    $db = Database::connection();
    $areas = FinancialAreaScopeService::onlyFinancialArea((new AreaRepository($db))->allReadOnly());
    $selectedAreaId = FinancialAreaScopeService::forcedAreaId($areas);

    $service = new CuentasCatalogoAdminService(new CuentasCatalogoAdminRepository($db));
    if ($this->request->method() === 'POST') {
      try {
        FinancialAreaScopeService::assertDestination($this->request->post('area_id', $selectedAreaId), $selectedAreaId);
        $files = $this->request->allFiles();
        $file = $files['csv_file'] ?? null;
        $tmpPath = UploadValidationService::requireUploadedFile(is_array($file) ? $file : null, ['csv']);
        $result = $service->importCsv($selectedAreaId, $tmpPath);
        $messages[] = 'Importacion completada. Filas procesadas: ' . (int)$result['processed'] . '. Filas importadas: ' . (int)$result['imported'] . '.';
      } catch (Throwable $e) {
        $errors[] = $e->getMessage();
      }
    }

    $rows = $selectedAreaId > 0 ? $service->listByArea($selectedAreaId) : [];
    $title = 'Subida de variables';
    $viewPath = dirname(__DIR__) . '/Views/finanzas/subidas/variables.php';
    require $viewPath;
  }
}
