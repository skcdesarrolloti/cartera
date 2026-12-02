<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Infrastructure\Database;
use App\Repositories\AreaRepository;
use App\Repositories\CuentasCatalogoAdminRepository;
use App\Services\CsvResponseService;
use App\Services\CuentasCatalogoAdminService;
use App\Services\RequestContextService;
use App\Services\UploadValidationService;
use Throwable;

final class CuentasCatalogoAdminController
{
  public function __construct(private Request $request) {}

  public function handle(): void
  {
    $errors = [];
    $messages = [];

    $db = Database::connection();
    $repository = new CuentasCatalogoAdminRepository($db);
    $repository->ensureSchema();
    $service = new CuentasCatalogoAdminService($repository);

    $areas = (new AreaRepository($db))->all();
    $selectedAreaId = RequestContextService::resolveAreaId($this->request, $areas);

    $downloadTemplate = (int)$this->request->query('download_template', 0) === 1;
    if ($downloadTemplate) {
      $rows = [
        ['cuenta_aux', 'nombre', 'cuenta_mayor', 'orden_vis', 'activo'],
        ['510501', 'Honorarios profesionales', '5105', '1', '1'],
        ['520501', 'Arrendamientos', '5205', '2', '1'],
      ];
      CsvResponseService::download(
        'plantilla_cuentas_catalogo_area_' . $selectedAreaId . '.csv',
        array_shift($rows),
        $rows,
        1000
      );
      return;
    }

    if ($this->request->method() === 'POST') {
      $action = trim((string)$this->request->post('action', ''));
      try {
        if ($action === 'save_single') {
          $service->saveSingle(
            $selectedAreaId,
            (string)$this->request->post('cuenta_aux', ''),
            (string)$this->request->post('nombre', ''),
            (string)$this->request->post('cuenta_mayor', ''),
            (string)$this->request->post('tipo_cuenta', 'ingresos')
          );
          $messages[] = 'Cuenta guardada correctamente.';
        } elseif ($action === 'toggle') {
          $service->toggle((int)$this->request->post('id', 0), (int)$this->request->post('active', 0) === 1);
          $messages[] = 'Estado actualizado.';
        } elseif ($action === 'import_csv') {
          $files = $this->request->allFiles();
          $file = $files['csv_file'] ?? null;
          $tmpPath = UploadValidationService::requireUploadedFile(is_array($file) ? $file : null, ['csv']);
          $result = $service->importCsv($selectedAreaId, $tmpPath);
          $messages[] = 'Importacion completada. Filas procesadas: ' . (int)$result['processed'] . '. Filas importadas: ' . (int)$result['imported'] . '.';
        }
      } catch (Throwable $e) {
        $errors[] = $e->getMessage();
      }
    }

    $rows = $selectedAreaId > 0 ? $service->listByArea($selectedAreaId) : [];
    $title = 'Cuentas catalogo admin';
    $viewPath = dirname(__DIR__) . '/Views/admin/cuentas_catalogo/index.php';
    require $viewPath;
  }
}
