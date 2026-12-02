<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Infrastructure\Database;
use App\Repositories\AreaRepository;
use App\Repositories\ProyeccionesRepository;
use App\Services\ProyeccionesService;
use App\Services\RequestContextService;
use Throwable;

final class ProyeccionesController
{
  public function __construct(private Request $request) {}

  public function handle(): void
  {
    if($this->request->method()==='GET' && $this->request->query('download_template','')===''){
      $context=['anio'=>(int)$this->request->input('anio',date('Y')),'mes'=>max(1,min(12,(int)$this->request->input('mes',10))),'income_profile'=>$this->request->input('income_profile','gerencial')==='niif'?'niif':'gerencial','tab'=>'proyectar'];
      $base=rtrim(str_replace('\\','/',dirname((string)($_SERVER['SCRIPT_NAME']??'/public/index.php'))),'/');
      header('Location: '.$base.'/finanzas/presupuesto-metas?'.http_build_query($context),true,303);return;
    }
    $messages = [];
    $errors = [];

    $db = Database::connection();
    $areaRepository = new AreaRepository($db);
    $areas = $areaRepository->all();
    $selectedAreaId = RequestContextService::resolveAreaId($this->request, $areas);

    $service = new ProyeccionesService(new ProyeccionesRepository($db));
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
    $selectedProjectionYear = max(2000, min(2100, (int)$this->request->input('projection_year', $selectedYear + 1)));
    $selectedPrefix = RequestContextService::resolvePrefix($this->request, 'prefix', '', 4);
    $selectedDetailAccount = substr(preg_replace('/\D+/', '', (string)$this->request->input('cuenta_aux_detalle', '')) ?? '', 0, 20);

    $selectedForecastMethod = 'best_global';
    $selectedGrowthPct = 0.0;
    $selectedDecisionNotes = '';

    $savedDecision = $service->getGlobalIncomeDecision($selectedAreaId, $selectedYear, $selectedProjectionYear, $selectedPrefix);
    if (is_array($savedDecision)) {
      $selectedForecastMethod = (string)($savedDecision['metodo_pronostico'] ?? $selectedForecastMethod);
      $selectedGrowthPct = (float)($savedDecision['crecimiento_pct'] ?? $selectedGrowthPct);
      $selectedDecisionNotes = (string)($savedDecision['notas'] ?? '');
    }

    if ($this->request->input('forecast_method', null) !== null) {
      $selectedForecastMethod = RequestContextService::resolveInputEnum(
        $this->request,
        'forecast_method',
        ['best_global', 'naive_seasonal', 'mean_seasonal', 'trend_seasonal', 'growth_seasonal'],
        $selectedForecastMethod
      );
    }
    if ($this->request->input('ajuste_pct', null) !== null) {
      $selectedGrowthPct = (float)$this->request->input('ajuste_pct', $selectedGrowthPct);
      if (!is_finite($selectedGrowthPct)) {
        $selectedGrowthPct = 0.0;
      }
      $selectedGrowthPct = max(-90.0, min(300.0, $selectedGrowthPct));
    }

    if ($this->request->method() === 'POST') {
      $action = trim((string)$this->request->post('action', ''));
      try {
        if ($action === 'guardar_decision_global') {
          $selectedAreaId = max(0, (int)$this->request->post('area_id', $selectedAreaId));
          $selectedYear = max(0, (int)$this->request->post('anio', $selectedYear));
          $selectedQuarter = RequestContextService::resolvePositiveInt(
            $this->request,
            'trimestre',
            $selectedQuarter,
            1,
            4
          );
          $selectedProjectionYear = max(2000, min(2100, (int)$this->request->post('projection_year', $selectedProjectionYear)));
          $selectedPrefix = RequestContextService::resolvePrefix($this->request, 'prefix', $selectedPrefix, 4);
          $selectedDetailAccount = substr(preg_replace('/\D+/', '', (string)$this->request->post('cuenta_aux_detalle', $selectedDetailAccount)) ?? '', 0, 20);

          $selectedForecastMethod = RequestContextService::resolveInputEnum(
            $this->request,
            'forecast_method',
            ['best_global', 'naive_seasonal', 'mean_seasonal', 'trend_seasonal', 'growth_seasonal'],
            $selectedForecastMethod
          );
          $selectedGrowthPct = (float)$this->request->post('ajuste_pct', $selectedGrowthPct);
          if (!is_finite($selectedGrowthPct)) {
            $selectedGrowthPct = 0.0;
          }
          $selectedGrowthPct = max(-90.0, min(300.0, $selectedGrowthPct));
          $selectedDecisionNotes = substr(trim((string)$this->request->post('decision_notas', '')), 0, 500);

          $service->saveGlobalIncomeDecision(
            $selectedAreaId,
            $selectedYear,
            $selectedProjectionYear,
            $selectedPrefix,
            $selectedForecastMethod,
            $selectedGrowthPct,
            $selectedDecisionNotes
          );

          $messages[] = 'Decision global para proyeccion ' . $selectedProjectionYear . ' guardada correctamente.';

          $savedDecision = $service->getGlobalIncomeDecision($selectedAreaId, $selectedYear, $selectedProjectionYear, $selectedPrefix);
          if (is_array($savedDecision)) {
            $selectedForecastMethod = (string)($savedDecision['metodo_pronostico'] ?? $selectedForecastMethod);
            $selectedGrowthPct = (float)($savedDecision['crecimiento_pct'] ?? $selectedGrowthPct);
            $selectedDecisionNotes = (string)($savedDecision['notas'] ?? $selectedDecisionNotes);
          }
        }
      } catch (Throwable $e) {
        $errors[] = $e->getMessage();
      }

      $availableYears = $selectedAreaId > 0 ? $service->availableYears($selectedAreaId) : [];
      $availableYears = RequestContextService::buildYearOptions($availableYears, $selectedYear);
    }

    $report = $service->buildProjectionReport(
      $selectedAreaId,
      $selectedYear,
      $selectedProjectionYear,
      $selectedPrefix,
      $selectedForecastMethod,
      $selectedGrowthPct,
      $selectedDetailAccount,
      $selectedQuarter
    );

    $viewPath = dirname(__DIR__) . '/Views/finanzas/proyecciones/index.php';
    require $viewPath;
  }
}


