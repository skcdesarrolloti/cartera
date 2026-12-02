<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Infrastructure\Database;
use App\Repositories\AreaRepository;
use App\Repositories\PresupuestoParametricoRepository;
use App\Services\CsvResponseService;
use App\Services\PresupuestoParametricoService;
use App\Services\RequestContextService;
use Throwable;

final class PresupuestoParametricoController
{
  public function __construct(private Request $request) {}

  public function handle(): void
  {
    if($this->request->method()==='GET' && $this->request->query('download_template','')===''){
      $context=['anio'=>(int)$this->request->input('anio',date('Y')),'mes'=>max(1,min(12,(int)$this->request->input('mes',10))),'income_profile'=>$this->request->input('income_profile','gerencial')==='niif'?'niif':'gerencial','tab'=>'matriz'];
      $base=rtrim(str_replace('\\','/',dirname((string)($_SERVER['SCRIPT_NAME']??'/public/index.php'))),'/');
      header('Location: '.$base.'/finanzas/presupuesto-metas?'.http_build_query($context),true,303);return;
    }
    $messages = [];
    $errors = [];

    $db = Database::connection();
    $repository = new PresupuestoParametricoRepository($db);
    $repository->ensureSchema();
    $service = new PresupuestoParametricoService($repository);

    $areas = (new AreaRepository($db))->all();
    $selectedAreaId = RequestContextService::resolveAreaId($this->request, $areas);
    $selectedPresupuestoId = max(0, (int)$this->request->input('presupuesto_id', 0));
    $selectedComponenteId = max(0, (int)$this->request->input('componente_id', 0));
    $downloadTemplate = trim((string)$this->request->query('download_template', ''));

    if ($downloadTemplate === 'variables_csv') {
      $headers = ['componente_id', 'item', 'nombre_variable', 'unidad', 'cantidad', 'base', 'tasa', 'orden', 'catalogo_id', 'observaciones'];
      $rows = [
        ['1', '1', 'Horas tecnico', 'hora', '12', '25000', '1.1', '1', '0', ''],
        ['2', '1', 'Cemento', 'bolsa', '20', '32000', '1.05', '1', '0', ''],
      ];
      CsvResponseService::download('plantilla_presupuesto_variables.csv', $headers, $rows, 10000);
      return;
    }
    if ($downloadTemplate === 'componentes_csv') {
      $headers = ['presupuesto_id', 'nombre_componente', 'orden', 'observaciones'];
      $rows = [
        ['1', 'Mano de obra', '1', ''],
        ['1', 'Materiales', '2', ''],
      ];
      CsvResponseService::download('plantilla_presupuesto_componentes.csv', $headers, $rows, 10000);
      return;
    }

    if ($this->request->method() === 'POST') {
      $action = trim((string)$this->request->post('action', ''));
      try {
        if ($action === 'crear_presupuesto') {
          $selectedAreaId = max(0, (int)$this->request->post('area_id', $selectedAreaId));
          $selectedPresupuestoId = $service->createPresupuesto(
            $selectedAreaId,
            (string)$this->request->post('nombre', ''),
            (int)$this->request->post('periodo_anio', (int)date('Y')),
            (int)$this->request->post('version', 1),
            (string)$this->request->post('observaciones', '')
          );
          $messages[] = 'Presupuesto creado correctamente.';
        } elseif ($action === 'eliminar_presupuesto') {
          $service->deletePresupuesto((int)$this->request->post('presupuesto_id', 0));
          $selectedPresupuestoId = 0;
          $messages[] = 'Presupuesto eliminado correctamente.';
        } elseif ($action === 'crear_componente') {
          $selectedPresupuestoId = (int)$this->request->post('presupuesto_id', $selectedPresupuestoId);
          $service->createComponente(
            $selectedPresupuestoId,
            (string)$this->request->post('nombre_componente', ''),
            (int)$this->request->post('orden', 1),
            (string)$this->request->post('observaciones', '')
          );
          $messages[] = 'Componente creado correctamente.';
        } elseif ($action === 'actualizar_componente') {
          $selectedPresupuestoId = (int)$this->request->post('presupuesto_id', $selectedPresupuestoId);
          $service->updateComponente(
            (int)$this->request->post('componente_id', 0),
            (string)$this->request->post('nombre_componente', ''),
            (int)$this->request->post('orden', 1),
            (string)$this->request->post('estado', 'activo'),
            (string)$this->request->post('observaciones', '')
          );
          $messages[] = 'Componente actualizado correctamente.';
        } elseif ($action === 'eliminar_componente') {
          $selectedPresupuestoId = (int)$this->request->post('presupuesto_id', $selectedPresupuestoId);
          $service->deleteComponente((int)$this->request->post('componente_id', 0));
          $messages[] = 'Componente eliminado correctamente.';
        } elseif ($action === 'crear_variable') {
          $selectedPresupuestoId = (int)$this->request->post('presupuesto_id', $selectedPresupuestoId);
          $service->createVariable(
            (int)$this->request->post('componente_id', 0),
            (int)$this->request->post('item', 1),
            (string)$this->request->post('nombre_variable', ''),
            (string)$this->request->post('unidad', ''),
            (float)$this->request->post('cantidad', 0),
            (float)$this->request->post('base', 0),
            (float)$this->request->post('tasa', 0),
            (int)$this->request->post('orden', 1),
            (int)$this->request->post('catalogo_id', 0),
            (string)$this->request->post('observaciones', '')
          );
          $messages[] = 'Variable agregada correctamente.';
        } elseif ($action === 'actualizar_variable') {
          $selectedPresupuestoId = (int)$this->request->post('presupuesto_id', $selectedPresupuestoId);
          $service->updateVariable(
            (int)$this->request->post('variable_id', 0),
            (int)$this->request->post('item', 1),
            (string)$this->request->post('nombre_variable', ''),
            (string)$this->request->post('unidad', ''),
            (float)$this->request->post('cantidad', 0),
            (float)$this->request->post('base', 0),
            (float)$this->request->post('tasa', 0),
            (int)$this->request->post('orden', 1),
            (string)$this->request->post('estado', 'activo'),
            (int)$this->request->post('catalogo_id', 0),
            (string)$this->request->post('observaciones', '')
          );
          $messages[] = 'Variable actualizada correctamente.';
        } elseif ($action === 'eliminar_variable') {
          $selectedPresupuestoId = (int)$this->request->post('presupuesto_id', $selectedPresupuestoId);
          $service->deleteVariable((int)$this->request->post('variable_id', 0));
          $messages[] = 'Variable eliminada correctamente.';
        } else {
          $errors[] = 'Accion no valida.';
        }
      } catch (Throwable $e) {
        $errors[] = $e->getMessage();
      }
    }

    $presupuestos = $selectedAreaId > 0 ? $service->listByArea($selectedAreaId) : [];
    if ($selectedPresupuestoId <= 0 && $presupuestos !== []) {
      $selectedPresupuestoId = (int)($presupuestos[0]['id'] ?? 0);
    }
    $selectedPresupuesto = $selectedPresupuestoId > 0 ? $service->getPresupuesto($selectedPresupuestoId) : null;
    $catalogoCuentas = $selectedAreaId > 0 ? $service->listCatalogoByArea($selectedAreaId) : [];
    $detalle = $selectedPresupuestoId > 0
      ? $service->buildDetalle($selectedPresupuestoId)
      : ['componentes' => [], 'variables_by_component' => [], 'subtotal_by_component' => [], 'total_presupuesto' => 0.0];
    $componentes = (array)($detalle['componentes'] ?? []);
    if ($selectedComponenteId > 0) {
      $validComponente = false;
      foreach ($componentes as $componente) {
        if ((int)($componente['id'] ?? 0) === $selectedComponenteId) {
          $validComponente = true;
          break;
        }
      }
      if (!$validComponente) {
        $selectedComponenteId = 0;
      }
    }
    $comparativo = $selectedPresupuestoId > 0
      ? $service->buildComparativo($selectedPresupuestoId, $selectedComponenteId)
      : ['rows' => [], 'summary' => ['presupuesto_parametrico' => 0.0, 'presupuesto_registrado' => 0.0, 'resultado_real' => 0.0, 'desviacion_vs_parametrico' => 0.0, 'desviacion_vs_registrado' => 0.0, 'cumplimiento_pct' => null]];

    $downloadCsv = (int)$this->request->query('download', 0) === 1;
    if ($downloadCsv && $selectedPresupuestoId > 0) {
      $presupuestoAnio = (int)($selectedPresupuesto['periodo_anio'] ?? 0);
      $rows = (array)($comparativo['rows'] ?? []);
      $csvRows = [];
      foreach ($rows as $row) {
        $csvRows[] = [
          (string)($row['componente_id'] ?? ''),
          (string)($row['componente_nombre'] ?? ''),
          (string)($row['catalogo_id'] ?? ''),
          (string)($row['cuenta_mayor'] ?? ''),
          (string)($row['cuenta_aux'] ?? ''),
          (string)($row['cuenta_nombre'] ?? ''),
          (string)round((float)($row['presupuesto_parametrico'] ?? 0.0), 2),
          (string)round((float)($row['presupuesto_registrado'] ?? 0.0), 2),
          (string)round((float)($row['resultado_real'] ?? 0.0), 2),
          (string)round((float)($row['desviacion_vs_parametrico'] ?? 0.0), 2),
          (string)round((float)($row['desviacion_vs_registrado'] ?? 0.0), 2),
        ];
      }
      $fileName = 'comparativo_presupuesto_resultado_' . $selectedAreaId . '_' . $presupuestoAnio . ($selectedComponenteId > 0 ? '_comp_' . $selectedComponenteId : '');
      CsvResponseService::download(
        $fileName,
        ['componente_id', 'componente', 'catalogo_id', 'cuenta_mayor', 'cuenta_aux', 'cuenta_nombre', 'presupuesto_parametrico', 'presupuesto_registrado', 'resultado_real', 'desviacion_vs_parametrico', 'desviacion_vs_registrado'],
        $csvRows,
        50000
      );
      return;
    }

    $title = 'Presupuesto parametrico';
    require dirname(__DIR__) . '/Views/finanzas/presupuesto_parametrico/index.php';
  }
}
