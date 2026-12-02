<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Infrastructure\Database;
use App\Repositories\AreaRepository;
use App\Repositories\IndicadoresFinancierosRepository;
use App\Repositories\MatrizMaestraPerfilRepository;
use App\Services\CsvResponseService;
use App\Services\ExcelResponseService;
use App\Services\IndicadoresFinancierosService;
use App\Services\MatrizMaestraPerfilService;
use App\Services\RequestContextService;
use App\Services\UploadValidationService;
use Throwable;

final class MatrizMaestraPerfilController
{
  public function __construct(private Request $request) {}

  public function handle(): void
  {
    $selectedAreaId = max(0, (int)$this->request->input('area_id', $this->request->query('area_id', 0)));
    $selectedYear = max(1900, (int)$this->request->input('anio', (int)date('Y')));
    // Los accesos antiguos de objetivos apuntan a la única pantalla de seguimiento.
    if($this->request->post('action','')==='accept_recommendation_row'||in_array($this->request->input('vista_tipo',''),['indd','reco','ctrl'],true)){
      header('Location: '.\App\Services\IndicatorConfigurationService::destination(['area_id'=>$selectedAreaId,'anio'=>$selectedYear,'mes'=>max(1,min(12,(int)$this->request->input('mes',date('n')))),'income_profile'=>$this->request->input('income_profile','niif')==='gerencial'?'gerencial':'niif'],true),true,303);return;
    }
    $legacyMode = (int)$this->request->query('legacy', 0) === 1 || (int)$this->request->post('legacy', 0) === 1;
    if (!$legacyMode) {
      header('Location: /public/finanzas/config/cuentas-perfil?' . http_build_query([
        'area_id' => $selectedAreaId,
        'anio' => $selectedYear,
        'origen' => 'matriz-maestra',
      ]));
      exit;
    }

    $messages = [];
    $errors = [];

    $db = Database::connection();
    $areas = (new AreaRepository($db))->all();
    $selectedAreaId = RequestContextService::resolveAreaId($this->request, $areas);
    $selectedYear = max(1900, (int)$this->request->input('anio', (int)date('Y')));

    $service = new MatrizMaestraPerfilService(new MatrizMaestraPerfilRepository($db));

    $downloadTemplate = (int)$this->request->query('download_template', 0) === 1;
    if ($downloadTemplate) {
      CsvResponseService::download(
        'plantilla_matriz_maestra_niif_gerencial_area_' . $selectedAreaId . '.csv',
        [
          'item_tipo',
          'item_subtipo',
          'item_codigo',
          'item_nombre',
          'aplica_niif',
          'aplica_gerencial',
          'niif_resultado_grupo',
          'gerencial_resultado_grupo',
          'niif_balance_clase',
          'gerencial_balance_clase',
          'participacion_formula',
          'revisado',
        ],
        [
          ['cuenta', 'resultado', '41550505', 'Ingresos operacionales', '1', '1', '41', '42', '', '', 'Flujo: Operacion | Resultado: Ingreso operacional', '0'],
          ['cuenta', 'balance', '13050501', 'Clientes nacionales', '1', '1', '', '', 'AC', 'AC', 'Indicador: Activo corriente (base liquidez)', '0'],
          ['indicador', 'indicador', 'MARGEN_EBITDA', 'Margen EBITDA', '1', '1', '', '', '', '', 'KPI de rentabilidad operativa', '0'],
        ],
        20000
      );
      return;
    }

    $downloadMaster = (int)$this->request->query('download_master', 0) === 1;
    if ($downloadMaster) {
      $rowsToExport = $selectedAreaId > 0 ? $service->listByArea($selectedAreaId) : [];
      CsvResponseService::download(
        'matriz_maestra_niif_gerencial_area_' . $selectedAreaId . '.csv',
        [
          'item_tipo',
          'item_subtipo',
          'item_codigo',
          'item_nombre',
          'aplica_niif',
          'aplica_gerencial',
          'niif_resultado_grupo',
          'gerencial_resultado_grupo',
          'niif_balance_clase',
          'gerencial_balance_clase',
          'participacion_formula',
          'revisado',
        ],
        $service->exportRows($rowsToExport),
        100000
      );
      return;
    }

    $downloadControlExcel = (int)$this->request->query('download_control_excel', 0) === 1;
    if ($downloadControlExcel && $selectedAreaId > 0) {
      try {
        $indicatorsService = new IndicadoresFinancierosService(new IndicadoresFinancierosRepository($db));

        $report = $indicatorsService->buildIndicatorsReport($selectedAreaId, $selectedYear, 'resultado', '', 'niif');
        $reportGer = $indicatorsService->buildIndicatorsReport($selectedAreaId, $selectedYear, 'resultado', '', 'gerencial');
        $reportRows = isset($report['rows']) && is_array($report['rows']) ? $report['rows'] : [];
        $reportRowsGer = isset($reportGer['rows']) && is_array($reportGer['rows']) ? $reportGer['rows'] : [];
        $calcRows = isset($report['calculation_rows']) && is_array($report['calculation_rows']) ? $report['calculation_rows'] : [];
        $auditRows = isset($report['audit_rows']) && is_array($report['audit_rows']) ? $report['audit_rows'] : [];
        $checklistNiif = isset($report['component_checklist']['rows']) && is_array($report['component_checklist']['rows']) ? $report['component_checklist']['rows'] : [];
        $checklistGer = isset($reportGer['component_checklist']['rows']) && is_array($reportGer['component_checklist']['rows']) ? $reportGer['component_checklist']['rows'] : [];

        $calcByCode = [];
        foreach ($calcRows as $calcRow) {
          if (!is_array($calcRow)) {
            continue;
          }
          $code = strtoupper(trim((string)($calcRow['codigo'] ?? '')));
          if ($code !== '') {
            $calcByCode[$code] = $calcRow;
          }
        }
        $auditByCode = [];
        foreach ($auditRows as $auditRow) {
          if (!is_array($auditRow)) {
            continue;
          }
          $code = strtoupper(trim((string)($auditRow['codigo'] ?? '')));
          if ($code !== '') {
            $auditByCode[$code] = $auditRow;
          }
        }

        $rowsGerByCode = [];
        foreach ($reportRowsGer as $rowGer) {
          if (!is_array($rowGer)) {
            continue;
          }
          $code = strtoupper(trim((string)($rowGer['codigo'] ?? '')));
          if ($code !== '') {
            $rowsGerByCode[$code] = $rowGer;
          }
        }
        $componentNiifByCode = [];
        foreach ($checklistNiif as $componentRow) {
          if (!is_array($componentRow)) {
            continue;
          }
          $componentCode = strtoupper(trim((string)($componentRow['codigo'] ?? '')));
          if ($componentCode === '') {
            continue;
          }
          $componentNiifByCode[$componentCode] = (array_key_exists('anual', $componentRow) && $componentRow['anual'] !== null && is_numeric((string)$componentRow['anual']))
            ? (float)$componentRow['anual']
            : null;
        }
        $componentGerByCode = [];
        foreach ($checklistGer as $componentRow) {
          if (!is_array($componentRow)) {
            continue;
          }
          $componentCode = strtoupper(trim((string)($componentRow['codigo'] ?? '')));
          if ($componentCode === '') {
            continue;
          }
          $componentGerByCode[$componentCode] = (array_key_exists('anual', $componentRow) && $componentRow['anual'] !== null && is_numeric((string)$componentRow['anual']))
            ? (float)$componentRow['anual']
            : null;
        }

        $rowsToExport = [];
        foreach ($reportRows as $row) {
          if (!is_array($row)) {
            continue;
          }
          $code = strtoupper(trim((string)($row['codigo'] ?? '')));
          if ($code === '') {
            continue;
          }
          $calc = isset($calcByCode[$code]) && is_array($calcByCode[$code]) ? $calcByCode[$code] : [];
          $audit = isset($auditByCode[$code]) && is_array($auditByCode[$code]) ? $auditByCode[$code] : [];
          $formula = trim((string)($row['formula'] ?? ''));
          $componentes = isset($calc['componentes']) && is_array($calc['componentes']) ? implode(', ', array_map('strval', $calc['componentes'])) : '';
          $resCount = (int)($calc['resultado_count'] ?? 0);
          $balCount = (int)($calc['balance_count'] ?? 0);
          $anual = array_key_exists('anual', $row) && $row['anual'] !== null && is_numeric((string)$row['anual'])
            ? number_format((float)$row['anual'], 4, '.', '')
            : 'N/A';
          $gerAnnual = (isset($rowsGerByCode[$code]) && array_key_exists('anual', $rowsGerByCode[$code]) && $rowsGerByCode[$code]['anual'] !== null && is_numeric((string)$rowsGerByCode[$code]['anual']))
            ? number_format((float)$rowsGerByCode[$code]['anual'], 4, '.', '')
            : 'N/A';
          $delta = ($anual !== 'N/A' && $gerAnnual !== 'N/A') ? number_format(((float)$gerAnnual - (float)$anual), 4, '.', '') : 'N/A';
          $estado = $anual !== 'N/A' ? 'Calculado' : 'Pendiente por datos/componentes';
          $meta = array_key_exists('meta', $row) && $row['meta'] !== null && is_numeric((string)$row['meta'])
            ? number_format((float)$row['meta'], 4, '.', '')
            : (array_key_exists('meta_recomendada', $row) && $row['meta_recomendada'] !== null && is_numeric((string)$row['meta_recomendada'])
              ? number_format((float)$row['meta_recomendada'], 4, '.', '')
              : 'N/A');
          $auditState = trim((string)($audit['estado'] ?? ''));
          $auditDetail = trim((string)($audit['detalle'] ?? ''));
          $componentValuesText = '';
          if (isset($calc['componentes']) && is_array($calc['componentes'])) {
            $parts = [];
            foreach ($calc['componentes'] as $componentCodeRaw) {
              $componentCode = strtoupper(trim((string)$componentCodeRaw));
              if ($componentCode === '') {
                continue;
              }
              $niifValue = array_key_exists($componentCode, $componentNiifByCode) ? $componentNiifByCode[$componentCode] : null;
              $gerValue = array_key_exists($componentCode, $componentGerByCode) ? $componentGerByCode[$componentCode] : null;
              $parts[] = $componentCode
                . ' [N=' . ($niifValue !== null ? number_format((float)$niifValue, 4, '.', '') : 'N/A')
                . ' | G=' . ($gerValue !== null ? number_format((float)$gerValue, 4, '.', '') : 'N/A')
                . ']';
            }
            $componentValuesText = implode(' ; ', $parts);
          }

          $rowsToExport[] = [
            $code,
            trim((string)($row['nombre'] ?? $code)),
            trim((string)($row['unidad'] ?? '')),
            $formula,
            $componentes,
            $componentValuesText,
            (string)$resCount,
            (string)$balCount,
            $anual,
            $gerAnnual,
            $delta,
            $meta,
            $estado,
            $auditState,
            $auditDetail,
          ];
        }

        ExcelResponseService::download(
          'control_indicadores_area_' . $selectedAreaId . '_anio_' . $selectedYear . '.xls',
          ['Codigo', 'Indicador', 'Unidad', 'Formula', 'Componentes', 'Valores Componentes (N vs G)', 'Ctas Resultado', 'Ctas Balance', 'Valor NIIF', 'Valor Gerencial', 'Diferencia G-N', 'Meta', 'Estado', 'Auditoria', 'Detalle Auditoria'],
          $rowsToExport,
          200000
        );
        return;
      } catch (Throwable $e) {
        $errors[] = 'No fue posible exportar control a Excel: ' . $e->getMessage();
      }
    }

    if ($this->request->method() === 'POST') {
      $action = trim((string)$this->request->post('action', ''));
      try {
        if ($action === 'sync_missing') {
          $sync = $service->syncMissing($selectedAreaId);
          $messages[] = 'Sincronizacion ejecutada. Cuentas agregadas: '
            . (int)($sync['cuentas_agregadas'] ?? 0)
            . '. Indicadores agregados: '
            . (int)($sync['indicadores_agregados'] ?? 0) . '.';
        } elseif ($action === 'import_file') {
          $files = $this->request->allFiles();
          $file = $files['config_file'] ?? null;
          $tmpPath = UploadValidationService::requireUploadedFile(is_array($file) ? $file : null, ['csv', 'xlsx', 'xls']);
          $fileName = is_array($file) ? (string)($file['name'] ?? '') : '';
          $extension = strtolower((string)pathinfo($fileName, PATHINFO_EXTENSION));
          $result = $service->importFile($selectedAreaId, $tmpPath, $extension !== '' ? $extension : 'csv', 'usuario');
          $messages[] = 'Importacion completada. Filas procesadas: '
            . (int)($result['processed'] ?? 0)
            . '. Filas guardadas: '
            . (int)($result['imported'] ?? 0) . '.';
        } elseif ($action === 'save_bulk') {
          $typeRows = $this->request->post('row_item_tipo', []);
          $codeRows = $this->request->post('row_item_codigo', []);
          $nameRows = $this->request->post('row_item_nombre', []);
          $niifRows = $this->request->post('row_aplica_niif', []);
          $gerRows = $this->request->post('row_aplica_gerencial', []);
          $niifResRows = $this->request->post('row_niif_resultado_grupo', []);
          $gerResRows = $this->request->post('row_gerencial_resultado_grupo', []);
          $niifBalRows = $this->request->post('row_niif_balance_clase', []);
          $gerBalRows = $this->request->post('row_gerencial_balance_clase', []);
          $partRows = $this->request->post('row_participacion_formula', []);
          $revRows = $this->request->post('row_revisado', []);

          $rows = [];
          if (is_array($codeRows)) {
            foreach ($codeRows as $index => $code) {
              $rows[] = [
                'item_tipo' => is_array($typeRows) ? (string)($typeRows[$index] ?? 'cuenta') : 'cuenta',
                'item_codigo' => (string)$code,
                'item_nombre' => is_array($nameRows) ? (string)($nameRows[$index] ?? '') : '',
                'aplica_niif' => is_array($niifRows) ? ($niifRows[$index] ?? 2) : 2,
                'aplica_gerencial' => is_array($gerRows) ? ($gerRows[$index] ?? 2) : 2,
                'niif_resultado_grupo' => is_array($niifResRows) ? (string)($niifResRows[$index] ?? '') : '',
                'gerencial_resultado_grupo' => is_array($gerResRows) ? (string)($gerResRows[$index] ?? '') : '',
                'niif_balance_clase' => is_array($niifBalRows) ? (string)($niifBalRows[$index] ?? '') : '',
                'gerencial_balance_clase' => is_array($gerBalRows) ? (string)($gerBalRows[$index] ?? '') : '',
                'participacion_formula' => is_array($partRows) ? (string)($partRows[$index] ?? '') : '',
                'revisado' => is_array($revRows) ? ($revRows[$index] ?? 0) : 0,
              ];
            }
          }

          $result = $service->saveBulk($selectedAreaId, $rows, 'usuario');
          $messages[] = 'Matriz guardada. Filas procesadas: '
            . (int)($result['processed'] ?? 0)
            . '. Filas actualizadas: '
            . (int)($result['imported'] ?? 0) . '.';
        } elseif ($action === 'accept_recommendation_row') {
          if ($selectedAreaId <= 0) {
            throw new \RuntimeException('Debe seleccionar un area valida.');
          }
          $targetCode = strtoupper(trim((string)$this->request->post('target_codigo', '')));
          $targetCode = preg_replace('/[^A-Z0-9_]/', '', $targetCode) ?? '';
          if ($targetCode === '') {
            throw new \RuntimeException('No se recibio el indicador a confirmar.');
          }
          $targetValue = $this->parseDecimal((string)$this->request->post('target_valor', ''));
          if ($targetValue === null) {
            throw new \RuntimeException('La meta debe ser numerica para aceptar la fila.');
          }
          $targetDueRaw = trim((string)$this->request->post('target_fecha_compromiso', ''));
          $targetDueDate = $this->parseDateYmd($targetDueRaw);
          if ($targetDueRaw !== '' && $targetDueDate === null) {
            throw new \RuntimeException('La fecha objetivo debe tener formato YYYY-MM-DD.');
          }
          $targetOwner = trim((string)$this->request->post('target_responsable', ''));
          $indicatorsService = new IndicadoresFinancierosService(new IndicadoresFinancierosRepository($db));

          $indicatorsService->saveIndicatorTarget(
            $selectedAreaId,
            $selectedYear,
            'resultado',
            $targetCode,
            (float)$targetValue,
            'Aceptada desde plan recomendado en Matriz Maestra.',
            'gerencial',
            'usuario',
            'Usuario Matriz',
            null,
            $targetOwner,
            $targetDueDate,
            0.0
          );
          $messages[] = 'Sugerencia aceptada para ' . $targetCode . '. Meta gerencial guardada.';
        }
      } catch (Throwable $e) {
        $errors[] = $e->getMessage();
      }

      header('Location: /public/finanzas/config/matriz-maestra?' . http_build_query([
        'area_id' => $selectedAreaId,
        'anio' => $selectedYear,
        'vista_tipo' => (string)$this->request->input('vista_tipo', 'balan'),
        'ind_foco' => (string)$this->request->input('ind_foco', 'todos'),
      ]));
      exit;
    }

    $rows = $selectedAreaId > 0 ? $service->listByArea($selectedAreaId) : [];
    $stats = $service->buildStats($rows);
    $selectedConfigView = strtolower(trim((string)$this->request->input('vista_tipo', 'balan')));
    if (!in_array($selectedConfigView, ['todo', 'balan', 'res', 'indd', 'reco', 'ctrl'], true)) {
      $selectedConfigView = 'balan';
    }
    $selectedIndicatorFocus = strtolower(trim((string)$this->request->input('ind_foco', 'todos')));
    if (!in_array($selectedIndicatorFocus, ['todos', 'rojo'], true)) {
      $selectedIndicatorFocus = 'todos';
    }
    if ($selectedConfigView !== 'indd') {
      $selectedIndicatorFocus = 'todos';
    }

    $indicatorSnapshot = [
      'rows' => [],
      'summary' => [],
      'analysis' => [],
      'calculation_rows' => [],
      'component_checklist' => ['rows' => []],
      'audit_rows' => [],
      'control_compare_rows' => [],
      'integral_insights' => ['summary' => [], 'rows' => []],
      'error' => '',
    ];
    $indicatorTrend = [
      'codes' => [],
      'selected_code' => '',
      'selected_name' => '',
      'years' => [],
      'actual_niif' => [],
      'actual_gerencial' => [],
      'target' => [],
      'ytd' => null,
      'months_loaded' => 0,
      'progress_pct' => null,
      'projection_close' => null,
      'operativa_values' => [],
      'operativa_source' => '',
      'error' => '',
    ];
    if (($selectedConfigView === 'indd' || $selectedConfigView === 'reco' || $selectedConfigView === 'ctrl') && $selectedAreaId > 0) {
      try {
        $indicatorsRepository = new IndicadoresFinancierosRepository($db);
        $indicatorsService = new IndicadoresFinancierosService($indicatorsRepository);

        $report = $indicatorsService->buildIndicatorsReport($selectedAreaId, $selectedYear, 'resultado', '', 'niif');
        $reportRows = isset($report['rows']) && is_array($report['rows']) ? $report['rows'] : [];
        $reportCalcRows = isset($report['calculation_rows']) && is_array($report['calculation_rows']) ? $report['calculation_rows'] : [];
        $reportChecklistRowsNiif = isset($report['component_checklist']['rows']) && is_array($report['component_checklist']['rows'])
          ? $report['component_checklist']['rows']
          : [];
        $indicatorSnapshot = [
          'rows' => $reportRows,
          'summary' => isset($report['summary']) && is_array($report['summary']) ? $report['summary'] : [],
          'analysis' => isset($report['analysis']) && is_array($report['analysis']) ? $report['analysis'] : [],
          'calculation_rows' => $reportCalcRows,
          'component_checklist' => isset($report['component_checklist']) && is_array($report['component_checklist']) ? $report['component_checklist'] : ['rows' => []],
          'audit_rows' => isset($report['audit_rows']) && is_array($report['audit_rows']) ? $report['audit_rows'] : [],
          'control_compare_rows' => [],
          'integral_insights' => ['summary' => [], 'rows' => []],
          'error' => '',
        ];

        $gerencialReportCurrent = $indicatorsService->buildIndicatorsReport($selectedAreaId, $selectedYear, 'resultado', '', 'gerencial');
        $gerencialRowsCurrent = isset($gerencialReportCurrent['rows']) && is_array($gerencialReportCurrent['rows']) ? $gerencialReportCurrent['rows'] : [];
        $reportChecklistRowsGerencial = isset($gerencialReportCurrent['component_checklist']['rows']) && is_array($gerencialReportCurrent['component_checklist']['rows'])
          ? $gerencialReportCurrent['component_checklist']['rows']
          : [];

        $rowsNiifByCode = [];
        foreach ($reportRows as $rowItem) {
          if (!is_array($rowItem)) {
            continue;
          }
          $code = strtoupper(trim((string)($rowItem['codigo'] ?? '')));
          if ($code !== '') {
            $rowsNiifByCode[$code] = $rowItem;
          }
        }
        $rowsGerencialByCode = [];
        foreach ($gerencialRowsCurrent as $rowItem) {
          if (!is_array($rowItem)) {
            continue;
          }
          $code = strtoupper(trim((string)($rowItem['codigo'] ?? '')));
          if ($code !== '') {
            $rowsGerencialByCode[$code] = $rowItem;
          }
        }

        $componentAnnualNiif = [];
        foreach ($reportChecklistRowsNiif as $componentItem) {
          if (!is_array($componentItem)) {
            continue;
          }
          $componentCode = strtoupper(trim((string)($componentItem['codigo'] ?? '')));
          if ($componentCode === '') {
            continue;
          }
          $componentAnnualNiif[$componentCode] = (array_key_exists('anual', $componentItem) && $componentItem['anual'] !== null && is_numeric((string)$componentItem['anual']))
            ? (float)$componentItem['anual']
            : null;
        }
        $componentAnnualGerencial = [];
        foreach ($reportChecklistRowsGerencial as $componentItem) {
          if (!is_array($componentItem)) {
            continue;
          }
          $componentCode = strtoupper(trim((string)($componentItem['codigo'] ?? '')));
          if ($componentCode === '') {
            continue;
          }
          $componentAnnualGerencial[$componentCode] = (array_key_exists('anual', $componentItem) && $componentItem['anual'] !== null && is_numeric((string)$componentItem['anual']))
            ? (float)$componentItem['anual']
            : null;
        }

        $controlCompareRows = [];
        foreach ($reportCalcRows as $calcRow) {
          if (!is_array($calcRow)) {
            continue;
          }
          $code = strtoupper(trim((string)($calcRow['codigo'] ?? '')));
          if ($code === '') {
            continue;
          }
          $niifRow = isset($rowsNiifByCode[$code]) && is_array($rowsNiifByCode[$code]) ? $rowsNiifByCode[$code] : [];
          $gerRow = isset($rowsGerencialByCode[$code]) && is_array($rowsGerencialByCode[$code]) ? $rowsGerencialByCode[$code] : [];
          $niifValue = (array_key_exists('anual', $niifRow) && $niifRow['anual'] !== null && is_numeric((string)$niifRow['anual']))
            ? (float)$niifRow['anual']
            : null;
          $gerValue = (array_key_exists('anual', $gerRow) && $gerRow['anual'] !== null && is_numeric((string)$gerRow['anual']))
            ? (float)$gerRow['anual']
            : null;
          $delta = ($niifValue !== null && $gerValue !== null) ? ($gerValue - $niifValue) : null;
          $componentCodes = isset($calcRow['componentes']) && is_array($calcRow['componentes']) ? $calcRow['componentes'] : [];
          $componentValues = [];
          foreach ($componentCodes as $componentCodeRaw) {
            $componentCode = strtoupper(trim((string)$componentCodeRaw));
            if ($componentCode === '') {
              continue;
            }
            $componentValues[] = [
              'codigo' => $componentCode,
              'niif' => array_key_exists($componentCode, $componentAnnualNiif) ? $componentAnnualNiif[$componentCode] : null,
              'gerencial' => array_key_exists($componentCode, $componentAnnualGerencial) ? $componentAnnualGerencial[$componentCode] : null,
            ];
          }
          $controlCompareRows[] = [
            'codigo' => $code,
            'nombre' => trim((string)($calcRow['nombre'] ?? $code)),
            'formula' => trim((string)($calcRow['formula'] ?? '')),
            'componentes' => $componentCodes,
            'component_values' => $componentValues,
            'resultado_count' => (int)($calcRow['resultado_count'] ?? 0),
            'balance_count' => (int)($calcRow['balance_count'] ?? 0),
            'niif' => $niifValue,
            'gerencial' => $gerValue,
            'delta' => $delta,
            'estado' => $niifValue !== null ? 'Calculado' : 'Pendiente por datos/componentes',
          ];
        }
        $indicatorSnapshot['control_compare_rows'] = $controlCompareRows;

        $yearsForIntegral = $indicatorsService->availableYears($selectedAreaId);
        if (!in_array($selectedYear, $yearsForIntegral, true)) {
          $yearsForIntegral[] = $selectedYear;
        }
        $yearsForIntegral = array_values(array_unique(array_map('intval', $yearsForIntegral)));
        sort($yearsForIntegral, SORT_NUMERIC);
        $annualByCodeByYear = [];
        foreach ($yearsForIntegral as $integralYear) {
          $yearReport = $indicatorsService->buildIndicatorsReport($selectedAreaId, (int)$integralYear, 'resultado', '', 'niif');
          $yearRows = isset($yearReport['rows']) && is_array($yearReport['rows']) ? $yearReport['rows'] : [];
          foreach ($yearRows as $yearRow) {
            if (!is_array($yearRow)) {
              continue;
            }
            $yearCode = strtoupper(trim((string)($yearRow['codigo'] ?? '')));
            if ($yearCode === '') {
              continue;
            }
            $yearAnnual = array_key_exists('anual', $yearRow) && $yearRow['anual'] !== null && is_numeric((string)$yearRow['anual'])
              ? (float)$yearRow['anual']
              : null;
            $annualByCodeByYear[$yearCode][$integralYear] = $yearAnnual;
          }
        }
        $isLowerBetter = static function (string $code, string $name): bool {
          $scope = strtoupper($code . ' ' . $name);
          return str_contains($scope, 'DIAS_')
            || str_contains($scope, 'ENDEUD')
            || str_contains($scope, 'APALANC')
            || str_contains($scope, 'SALDO_CARTERA_SOBRE_FACTURACION')
            || str_contains($scope, 'INDICE_ENDEUDAMIENTO')
            || str_contains($scope, 'ENDEUDAMIENTO_TOTAL');
        };
        $integralRows = [];
        $integralSummary = [
          'evaluados' => 0,
          'mejoraron' => 0,
          'deterioraron' => 0,
          'estables' => 0,
          'sin_historial' => 0,
        ];
        foreach ($reportRows as $baseRow) {
          if (!is_array($baseRow)) {
            continue;
          }
          $code = strtoupper(trim((string)($baseRow['codigo'] ?? '')));
          if ($code === '') {
            continue;
          }
          $name = trim((string)($baseRow['nombre'] ?? $code));
          $series = isset($annualByCodeByYear[$code]) && is_array($annualByCodeByYear[$code]) ? $annualByCodeByYear[$code] : [];
          ksort($series, SORT_NUMERIC);
          $firstYear = null;
          $firstValue = null;
          $lastYear = null;
          $lastValue = null;
          foreach ($series as $yearKey => $yearValue) {
            if ($yearValue === null || !is_numeric((string)$yearValue)) {
              continue;
            }
            if ($firstYear === null) {
              $firstYear = (int)$yearKey;
              $firstValue = (float)$yearValue;
            }
            $lastYear = (int)$yearKey;
            $lastValue = (float)$yearValue;
          }
          $status = 'sin_historial';
          if ($firstYear !== null && $lastYear !== null && $firstValue !== null && $lastValue !== null) {
            if ($firstYear === $lastYear) {
              $status = 'sin_historial';
            } else {
              $lowerBetter = $isLowerBetter($code, $name);
              if (abs($lastValue - $firstValue) <= 0.000001) {
                $status = 'estable';
              } elseif ($lowerBetter) {
                $status = $lastValue < $firstValue ? 'mejoro' : 'deterioro';
              } else {
                $status = $lastValue > $firstValue ? 'mejoro' : 'deterioro';
              }
            }
          }
          $integralSummary['evaluados']++;
          if ($status === 'mejoro') {
            $integralSummary['mejoraron']++;
          } elseif ($status === 'deterioro') {
            $integralSummary['deterioraron']++;
          } elseif ($status === 'estable') {
            $integralSummary['estables']++;
          } else {
            $integralSummary['sin_historial']++;
          }
          $integralRows[] = [
            'codigo' => $code,
            'nombre' => $name,
            'unidad' => strtolower(trim((string)($baseRow['unidad'] ?? ''))),
            'nivel' => strtolower(trim((string)($baseRow['_traffic_corporate_level'] ?? 'gris'))),
            'status' => $status,
            'first_year' => $firstYear,
            'first_value' => $firstValue,
            'last_year' => $lastYear,
            'last_value' => $lastValue,
          ];
        }
        usort($integralRows, static function (array $a, array $b): int {
          $weight = static function (string $level): int {
            return match ($level) {
              'rojo' => 4,
              'amarillo' => 3,
              'verde' => 2,
              default => 1,
            };
          };
          $aw = $weight((string)($a['nivel'] ?? 'gris'));
          $bw = $weight((string)($b['nivel'] ?? 'gris'));
          if ($aw !== $bw) {
            return $bw <=> $aw;
          }
          return strcmp((string)($a['codigo'] ?? ''), (string)($b['codigo'] ?? ''));
        });
        $indicatorSnapshot['integral_insights'] = [
          'summary' => $integralSummary,
          'rows' => $integralRows,
        ];

        $canonicalTrendCode = static function (string $rawCode): string {
          $code = strtoupper(trim($rawCode));
          if ($code === '') {
            return '';
          }
          $aliasMap = [
            // Endeudamiento: mostrar solo una version para evitar duplicado funcional.
            'ENDEUDAMIENTO_TOTAL' => 'INDICE_ENDEUDAMIENTO',
            // Margenes equivalentes en este modelo.
            'MARGEN_NETO' => 'MARGEN_UTILIDAD_NETA',
            'MARGEN_BRUTO' => 'MARGEN_OPERACIONAL',
            // Rotacion/dias: mantener version de dias.
            'ROTACION_CARTERA_DIAS' => 'DIAS_CARTERA',
            // Alias comunes de retorno capital empleado.
            'RETORNO_CAPITAL_EMPLEADO' => 'ROCE',
          ];
          return $aliasMap[$code] ?? $code;
        };

        $codes = [];
        $firstCode = '';
        $firstCriticalCode = '';
        foreach ($reportRows as $row) {
          if (!is_array($row)) {
            continue;
          }
          $rawCode = strtoupper(trim((string)($row['codigo'] ?? '')));
          $code = $canonicalTrendCode($rawCode);
          if ($code === '') {
            continue;
          }
          if (!isset($codes[$code])) {
            $codes[$code] = [
              'codigo' => $code,
              'nombre' => trim((string)($row['nombre'] ?? $rawCode)),
            ];
            if ($firstCode === '') {
              $firstCode = $code;
            }
          }
          $level = strtolower(trim((string)($row['_traffic_corporate_level'] ?? '')));
          if ($firstCriticalCode === '' && $level === 'rojo') {
            $firstCriticalCode = $code;
          }
        }
        foreach ($gerencialRowsCurrent as $row) {
          if (!is_array($row)) {
            continue;
          }
          $rawCode = strtoupper(trim((string)($row['codigo'] ?? '')));
          $code = $canonicalTrendCode($rawCode);
          if ($code === '' || isset($codes[$code])) {
            continue;
          }
          $codes[$code] = [
            'codigo' => $code,
            'nombre' => trim((string)($row['nombre'] ?? $rawCode)),
          ];
          if ($firstCode === '') {
            $firstCode = $code;
          }
        }
        $trendCodeRaw = strtoupper(trim((string)$this->request->input('trend_codigo', '')));
        $trendCode = preg_replace('/[^A-Z0-9_]/', '', $trendCodeRaw) ?? '';
        $trendCode = $canonicalTrendCode($trendCode);
        if ($trendCode === '' || !isset($codes[$trendCode])) {
          $trendCode = $firstCriticalCode !== '' ? $firstCriticalCode : $firstCode;
        }

        $years = $indicatorsService->availableYears($selectedAreaId);
        if (!in_array($selectedYear, $years, true)) {
          $years[] = $selectedYear;
        }
        $years = array_values(array_unique(array_map('intval', $years)));
        sort($years, SORT_NUMERIC);

        $trendActualNiif = [];
        $trendActualGerencial = [];
        $trendTarget = [];
        $trendUnit = '';
        $trendFormula = '';
        $trendTargetSource = '';
        $trendYtd = null;
        $trendMonthsLoaded = 0;
        $trendProgressPct = null;
        $trendProjectionClose = null;
        $trendComponentValues = [];
        $trendComponentCodes = [];
        $trendAccountValues = [];
        $trendOperativeValues = [];
        $trendOperativeSource = '';
        $sumByAccountRule = static function (\mysqli $dbConn, int $areaId, int $yearValue, string $sourceRaw, string $accountCodeRaw, string $matchModeRaw, string $incomeProfileRaw): ?float {
          $accountCode = substr(preg_replace('/\D+/', '', $accountCodeRaw) ?? '', 0, 12);
          if ($areaId <= 0 || $yearValue <= 0 || $accountCode === '') {
            return null;
          }
          $source = strtolower(trim($sourceRaw)) === 'balance' ? 'balance' : 'resultado';
          $matchMode = strtolower(trim($matchModeRaw)) === 'prefix' ? 'prefix' : 'exact';
          $profile = strtolower(trim($incomeProfileRaw)) === 'gerencial' ? 'gerencial' : 'niif';
          $profileColumn = $profile === 'gerencial' ? 'aplica_gerencial' : 'aplica_niif';
          if ($source === 'balance') {
            $accountCondition = $matchMode === 'prefix'
              ? "b.cuenta_codigo LIKE CONCAT(?, '%')"
              : "BINARY b.cuenta_codigo = BINARY ?";
            $stmt = $dbConn->prepare(
              "SELECT src.cuenta_codigo, src.valor
               FROM (
                 SELECT b.cuenta_codigo, b.valor
                 FROM finanzas_balance_detalle b
                 INNER JOIN (
                   SELECT cuenta_codigo, MAX(id) AS keep_id
                   FROM finanzas_balance_detalle
                   WHERE periodo_anio = ?
                   GROUP BY cuenta_codigo
                 ) latest ON latest.keep_id = b.id
                 WHERE b.periodo_anio = ? AND ($accountCondition)
               ) src"
            );
            if ($stmt === false) {
              return null;
            }
            $stmt->bind_param('iis', $yearValue, $yearValue, $accountCode);
            $stmt->execute();
            $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt->close();
            if ($rows === []) {
              return 0.0;
            }

            $codeTotals = [];
            foreach ($rows as $row) {
              $code = preg_replace('/\D+/', '', (string)($row['cuenta_codigo'] ?? '')) ?? '';
              if ($code === '') {
                continue;
              }
              $value = array_key_exists('valor', $row) && is_numeric((string)$row['valor'])
                ? (float)$row['valor']
                : 0.0;
              $codeTotals[$code] = ($codeTotals[$code] ?? 0.0) + $value;
            }
            if ($codeTotals === []) {
              return 0.0;
            }

            if ($matchMode === 'exact') {
              return (float)array_sum($codeTotals);
            }

            $allCodes = array_keys($codeTotals);
            $hasChild = static function (string $code, array $codes): bool {
              $prefixes = [$code];

              foreach ($codes as $candidate) {
                $candidateCode = (string)$candidate;
                if ($candidateCode === $code || $candidateCode === '') {
                  continue;
                }
                foreach ($prefixes as $prefix) {
                  if (strlen($candidateCode) > strlen($prefix) && str_starts_with($candidateCode, $prefix)) {
                    return true;
                  }
                }
              }
              return false;
            };

            $total = 0.0;
            foreach ($codeTotals as $code => $value) {
              if ($hasChild((string)$code, $allCodes)) {
                continue;
              }
              $total += (float)$value;
            }
            return $total;
          }

          $accountCondition = $matchMode === 'prefix'
            ? "c.cuenta_aux LIKE CONCAT(?, '%')"
            : "BINARY c.cuenta_aux = BINARY ?";
          $stmt = $dbConn->prepare(
            "SELECT SUM(m.resultado) AS total
             FROM cuentas_proyeccion_mensual m
             INNER JOIN cuentas_catalogo c ON c.id = m.catalogo_id
             LEFT JOIN finanzas_cuenta_perfil_config cp ON cp.area_id = c.area_id AND BINARY cp.cuenta_aux = BINARY c.cuenta_aux
             WHERE c.area_id = ? AND c.activo = 1 AND m.anio = ? AND ($accountCondition)
               AND (cp.id IS NULL OR cp.$profileColumn IN (1, 2))"
          );
          if ($stmt === false) {
            return null;
          }
          $stmt->bind_param('iis', $areaId, $yearValue, $accountCode);
          $stmt->execute();
          $row = $stmt->get_result()->fetch_assoc() ?: [];
          $stmt->close();
          if (!array_key_exists('total', $row) || $row['total'] === null || !is_numeric((string)$row['total'])) {
            return 0.0;
          }
          return (float)$row['total'];
        };
        if ($trendCode !== '') {
          $trendCalcRowSelected = [];
          foreach ($reportCalcRows as $calcRowTrend) {
            if (!is_array($calcRowTrend)) {
              continue;
            }
            $calcCodeTrend = strtoupper(trim((string)($calcRowTrend['codigo'] ?? '')));
            if ($calcCodeTrend !== $trendCode) {
              continue;
            }
            $trendCalcRowSelected = $calcRowTrend;
            $trendComponentCodes = isset($calcRowTrend['componentes']) && is_array($calcRowTrend['componentes'])
              ? $calcRowTrend['componentes']
              : [];
            break;
          }
          foreach ($trendComponentCodes as $trendComponentCodeRaw) {
            $trendComponentCode = strtoupper(trim((string)$trendComponentCodeRaw));
            if ($trendComponentCode === '') {
              continue;
            }
            $trendComponentValues[] = [
              'codigo' => $trendComponentCode,
              'niif' => array_key_exists($trendComponentCode, $componentAnnualNiif) ? $componentAnnualNiif[$trendComponentCode] : null,
              'gerencial' => array_key_exists($trendComponentCode, $componentAnnualGerencial) ? $componentAnnualGerencial[$trendComponentCode] : null,
            ];
          }
          $trendMappings = [];
          $balanceMappings = isset($trendCalcRowSelected['cuentas_balance']) && is_array($trendCalcRowSelected['cuentas_balance'])
            ? $trendCalcRowSelected['cuentas_balance']
            : [];
          foreach ($balanceMappings as $mappingItem) {
            if (!is_array($mappingItem)) {
              continue;
            }
            $mappingItem['fuente'] = 'balance';
            $trendMappings[] = $mappingItem;
          }
          $resultMappings = isset($trendCalcRowSelected['cuentas_resultado']) && is_array($trendCalcRowSelected['cuentas_resultado'])
            ? $trendCalcRowSelected['cuentas_resultado']
            : [];
          foreach ($resultMappings as $mappingItem) {
            if (!is_array($mappingItem)) {
              continue;
            }
            $mappingItem['fuente'] = 'resultado';
            $trendMappings[] = $mappingItem;
          }
          foreach ($trendMappings as $mappingItem) {
            $ruleAccount = substr(preg_replace('/\D+/', '', (string)($mappingItem['cuenta_codigo'] ?? '')) ?? '', 0, 12);
            if ($ruleAccount === '') {
              continue;
            }
            $ruleMode = strtolower(trim((string)($mappingItem['match_mode'] ?? 'exact'))) === 'prefix' ? 'prefix' : 'exact';
            $ruleSign = ((int)($mappingItem['signo'] ?? 1)) < 0 ? -1 : 1;
            $ruleSource = strtolower(trim((string)($mappingItem['fuente'] ?? 'resultado'))) === 'balance' ? 'balance' : 'resultado';
            $baseNiif = $sumByAccountRule($db, $selectedAreaId, $selectedYear, $ruleSource, $ruleAccount, $ruleMode, 'niif');
            $baseGer = $sumByAccountRule($db, $selectedAreaId, $selectedYear, $ruleSource, $ruleAccount, $ruleMode, 'gerencial');
            $componentsUsed = isset($mappingItem['componentes']) && is_array($mappingItem['componentes']) ? $mappingItem['componentes'] : [];
            $trendAccountValues[] = [
              'fuente' => $ruleSource,
              'cuenta_codigo' => $ruleAccount,
              'match_mode' => $ruleMode,
              'signo' => $ruleSign,
              'componentes' => $componentsUsed,
              'niif' => $baseNiif !== null ? ($baseNiif * $ruleSign) : null,
              'gerencial' => $baseGer !== null ? ($baseGer * $ruleSign) : null,
            ];
          }

          $operationalTokenMap = [
            'DIAS_CARTERA' => [
              ['componente' => 'SALDO_CARTERA_MM', 'tokens' => ['SALDOS DE CARTERA', 'SALDO CARTERA', 'SALDO DE CARTERA']],
              ['componente' => 'FACTURACION_MM', 'tokens' => ['FACTURACION ARRENDATARIOS', 'FACTURACION', 'VALOR FACTURADO']],
            ],
            'COBERTURA_RECAUDO_CARTERA_PCT' => [
              ['componente' => 'RECAUDOS_MM', 'tokens' => ['RECAUDOS TOTALES', 'RECAUDO']],
              ['componente' => 'SALDO_CARTERA_MM', 'tokens' => ['SALDOS DE CARTERA', 'SALDO CARTERA', 'SALDO DE CARTERA']],
            ],
            'SALDO_CARTERA_SOBRE_FACTURACION_PCT' => [
              ['componente' => 'SALDO_CARTERA_MM', 'tokens' => ['SALDOS DE CARTERA', 'SALDO CARTERA', 'SALDO DE CARTERA']],
              ['componente' => 'FACTURACION_MM', 'tokens' => ['FACTURACION ARRENDATARIOS', 'FACTURACION', 'VALOR FACTURADO']],
            ],
            'EFECTIVIDAD_RECAUDO_PCT' => [
              ['componente' => 'RECAUDOS_MM', 'tokens' => ['RECAUDOS TOTALES', 'RECAUDO']],
              ['componente' => 'FACTURACION_MM', 'tokens' => ['FACTURACION ARRENDATARIOS', 'FACTURACION', 'VALOR FACTURADO']],
            ],
          ];
          if (array_key_exists($trendCode, $operationalTokenMap)) {
            $collectionBaseRows = $indicatorsRepository->monthlyCollectionBase($selectedAreaId, $selectedYear);
            $componentFieldMap = [
              'SALDO_CARTERA_MM' => 'saldo_cartera_resultado',
              'FACTURACION_MM' => 'facturacion_resultado',
              'RECAUDOS_MM' => 'recaudos_resultado',
            ];
            foreach ((array)$operationalTokenMap[$trendCode] as $tokenRule) {
              $componentCode = strtoupper(trim((string)($tokenRule['componente'] ?? 'OPERATIVA')));
              $tokens = isset($tokenRule['tokens']) && is_array($tokenRule['tokens']) ? $tokenRule['tokens'] : [];
              $series = [];
              for ($month = 1; $month <= 12; $month++) {
                $series[$month] = 0.0;
              }
              $fieldName = array_key_exists($componentCode, $componentFieldMap) ? (string)$componentFieldMap[$componentCode] : '';
              if ($fieldName !== '' && $collectionBaseRows !== []) {
                foreach ($collectionBaseRows as $baseRow) {
                  if (!is_array($baseRow)) {
                    continue;
                  }
                  $monthKey = (int)($baseRow['mes'] ?? 0);
                  if ($monthKey < 1 || $monthKey > 12) {
                    continue;
                  }
                  $series[$monthKey] = array_key_exists($fieldName, $baseRow) && is_numeric((string)$baseRow[$fieldName])
                    ? (float)$baseRow[$fieldName]
                    : 0.0;
                }
              }
              $lastMonth = 0;
              $lastValue = null;
              $ytd = 0.0;
              $monthsWithData = 0;
              for ($month = 1; $month <= 12; $month++) {
                $monthValue = array_key_exists($month, $series) ? (float)$series[$month] : 0.0;
                $ytd += $monthValue;
                if (abs($monthValue) > 0.000001) {
                  $monthsWithData++;
                  $lastMonth = $month;
                  $lastValue = $monthValue;
                }
              }
              $trendOperativeValues[] = [
                'componente' => $componentCode,
                'tokens' => $tokens,
                'mes_corte' => $lastMonth,
                'valor_mes_corte' => $lastValue,
                'valor_acumulado' => $ytd,
                'meses_con_dato' => $monthsWithData,
              ];
            }
            $trendOperativeSource = 'Validacion extraida desde Ingresos y Recaudos (finanzas_otros_indicadores_mensual), con la misma base mensual usada en el calculo del indicador.';
          }
        }
        if ($trendCode !== '' && $years !== []) {
          foreach ($years as $yearCursor) {
            $yearReportNiif = $indicatorsService->buildIndicatorsReport($selectedAreaId, (int)$yearCursor, 'resultado', $trendCode, 'niif');
            $yearRowsNiif = isset($yearReportNiif['rows']) && is_array($yearReportNiif['rows']) ? $yearReportNiif['rows'] : [];
            $yearReportGer = $indicatorsService->buildIndicatorsReport($selectedAreaId, (int)$yearCursor, 'resultado', $trendCode, 'gerencial');
            $yearRowsGer = isset($yearReportGer['rows']) && is_array($yearReportGer['rows']) ? $yearReportGer['rows'] : [];

            $actualValueNiif = null;
            $actualValueGer = null;
            $targetValue = null;
            foreach ($yearRowsNiif as $yearRow) {
              if (!is_array($yearRow)) {
                continue;
              }
              $rowCode = strtoupper(trim((string)($yearRow['codigo'] ?? '')));
              if ($rowCode !== $trendCode) {
                continue;
              }
              if (array_key_exists('anual', $yearRow) && $yearRow['anual'] !== null && is_numeric((string)$yearRow['anual'])) {
                $actualValueNiif = (float)$yearRow['anual'];
              }
              if (array_key_exists('meta', $yearRow) && $yearRow['meta'] !== null && is_numeric((string)$yearRow['meta'])) {
                $targetValue = (float)$yearRow['meta'];
                if ((int)$yearCursor === $selectedYear) {
                  $trendTargetSource = 'Meta configurada (Gerencial)';
                }
              } elseif (array_key_exists('meta_recomendada', $yearRow) && $yearRow['meta_recomendada'] !== null && is_numeric((string)$yearRow['meta_recomendada'])) {
                $targetValue = (float)$yearRow['meta_recomendada'];
                if ((int)$yearCursor === $selectedYear) {
                  $trendTargetSource = 'Meta sugerida (Gerencial)';
                }
              } elseif ((int)$yearCursor === $selectedYear) {
                $trendTargetSource = 'Sin meta definida';
              }
              if ((int)$yearCursor === $selectedYear) {
                $unitValue = strtolower(trim((string)($yearRow['unidad'] ?? '')));
                if ($unitValue !== '') {
                  $trendUnit = $unitValue;
                }
                $formulaValue = trim((string)($yearRow['formula'] ?? ''));
                if ($formulaValue !== '') {
                  $trendFormula = $formulaValue;
                }
              }
              break;
            }
            foreach ($yearRowsGer as $yearRowGer) {
              if (!is_array($yearRowGer)) {
                continue;
              }
              $rowCodeGer = strtoupper(trim((string)($yearRowGer['codigo'] ?? '')));
              if ($rowCodeGer !== $trendCode) {
                continue;
              }
              if (array_key_exists('anual', $yearRowGer) && $yearRowGer['anual'] !== null && is_numeric((string)$yearRowGer['anual'])) {
                $actualValueGer = (float)$yearRowGer['anual'];
              }
              break;
            }
            $trendActualNiif[] = $actualValueNiif;
            $trendActualGerencial[] = $actualValueGer;
            $trendTarget[] = $targetValue;

            if ((int)$yearCursor === $selectedYear) {
              $selectedMonthlySeries = isset($yearReportNiif['selected_monthly']) && is_array($yearReportNiif['selected_monthly'])
                ? (array)$yearReportNiif['selected_monthly']
                : [];
              $series = [];
              for ($month = 1; $month <= 12; $month++) {
                $value = array_key_exists($month, $selectedMonthlySeries) ? $selectedMonthlySeries[$month] : null;
                if ($value !== null && is_numeric((string)$value)) {
                  $series[$month] = (float)$value;
                }
              }
              $trendMonthsLoaded = count($series);
              $trendYtd = $actualValueNiif;
              if ($targetValue !== null && $actualValueNiif !== null && abs($targetValue) > 0.000001) {
                $trendProgressPct = ($actualValueNiif / $targetValue) * 100.0;
              }
              if ($trendMonthsLoaded >= 2) {
                $sumX = 0.0;
                $sumY = 0.0;
                $sumXY = 0.0;
                $sumXX = 0.0;
                foreach ($series as $month => $value) {
                  $x = (float)$month;
                  $y = (float)$value;
                  $sumX += $x;
                  $sumY += $y;
                  $sumXY += ($x * $y);
                  $sumXX += ($x * $x);
                }
                $n = (float)$trendMonthsLoaded;
                $den = ($n * $sumXX) - ($sumX * $sumX);
                $slope = abs($den) > 0.0000001 ? (($n * $sumXY) - ($sumX * $sumY)) / $den : 0.0;
                $intercept = ($sumY - ($slope * $sumX)) / max(1.0, $n);
                $trendProjectionClose = $intercept + ($slope * 12.0);
              } elseif ($trendMonthsLoaded === 1) {
                $single = reset($series);
                $trendProjectionClose = is_numeric((string)$single) ? (float)$single : null;
              }
            }
          }
        }

        $indicatorTrend = [
          'codes' => array_values($codes),
          'selected_code' => $trendCode,
          'selected_name' => $trendCode !== '' && isset($codes[$trendCode]) ? (string)($codes[$trendCode]['nombre'] ?? $trendCode) : '',
          'years' => $years,
          'actual_niif' => $trendActualNiif,
          'actual_gerencial' => $trendActualGerencial,
          'target' => $trendTarget,
          'unit' => $trendUnit,
          'formula' => $trendFormula,
          'target_source' => $trendTargetSource,
          'ytd' => $trendYtd,
          'months_loaded' => $trendMonthsLoaded,
          'progress_pct' => $trendProgressPct,
          'projection_close' => $trendProjectionClose,
          'component_values' => $trendComponentValues,
          'account_values' => $trendAccountValues,
          'operativa_values' => $trendOperativeValues,
          'operativa_source' => $trendOperativeSource,
          'error' => '',
        ];
      } catch (Throwable $e) {
        $indicatorSnapshot['error'] = 'No fue posible cargar indicadores NIIF: ' . $e->getMessage();
        $indicatorTrend['error'] = 'No fue posible construir la tendencia anual del indicador: ' . $e->getMessage();
      }
    }

    $title = 'Matriz Maestra NIIF/Gerencial';
    $viewPath = dirname(__DIR__) . '/Views/finanzas/configuracion/matriz_maestra_perfil.php';
    require $viewPath;
  }

  private function parseDecimal(string $raw): ?float
  {
    $value = trim($raw);
    if ($value === '') {
      return null;
    }
    $normalized = str_replace(["\xc2\xa0", ' '], '', $value);
    if (str_contains($normalized, ',') && str_contains($normalized, '.')) {
      $lastComma = strrpos($normalized, ',');
      $lastDot = strrpos($normalized, '.');
      if ($lastComma !== false && $lastDot !== false) {
        if ($lastComma > $lastDot) {
          $normalized = str_replace('.', '', $normalized);
          $normalized = str_replace(',', '.', $normalized);
        } else {
          $normalized = str_replace(',', '', $normalized);
        }
      }
    } elseif (str_contains($normalized, ',')) {
      $normalized = str_replace('.', '', $normalized);
      $normalized = str_replace(',', '.', $normalized);
    }
    if (!is_numeric($normalized)) {
      return null;
    }
    return (float)$normalized;
  }

  private function parseDateYmd(string $raw): ?string
  {
    $value = trim($raw);
    if ($value === '') {
      return null;
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
      return null;
    }
    [$year, $month, $day] = array_map('intval', explode('-', $value));
    if (!checkdate($month, $day, $year)) {
      return null;
    }
    return sprintf('%04d-%02d-%02d', $year, $month, $day);
  }
}
