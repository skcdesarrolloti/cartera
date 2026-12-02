<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Infrastructure\Database;
use App\Repositories\AreaRepository;
use App\Repositories\BalanceIndicadoresRepository;
use App\Repositories\CuentaPerfilConfigRepository;
use App\Repositories\CuentasResumenRepository;
use App\Repositories\EstadosFinancierosNotasRepository;
use App\Repositories\IncomeProfileConfigRepository;
use App\Repositories\IndicadoresFinancierosRepository;
use App\Services\CuentasResumenService;
use App\Services\BalanceChartService;
use App\Services\CashFlowAccountAliasService;
use App\Services\CashFlowFormulaService;
use App\Services\CsvResponseService;
use App\Services\EstadosFinancierosNotasImportService;
use App\Services\FinancialAreaScopeService;
use App\Services\IncomeProfilePolicyService;
use App\Services\IndicadoresFinancierosService;
use App\Services\RequestContextService;
use App\Services\UploadValidationService;
use Throwable;

final class EstadosFinancierosController
{
  public function __construct(private Request $request) {}

  /** Bibliotecas públicas locales: ruta cerrada, sin consultar datos financieros. */
  private function serveVendorAsset(): bool
  {
    $asset = $this->request->query('recurso', null);
    if ($asset === null) return false;
    $assets = ['bootstrap-css'=>['bootstrap.min.css','text/css; charset=UTF-8'],
      'bootstrap-js'=>['bootstrap.bundle.min.js','application/javascript; charset=UTF-8'],
      'chart-js'=>['chart.umd.min.js','application/javascript; charset=UTF-8'],
      'indicator-goals-js'=>['indicator-goals.js','application/javascript; charset=UTF-8'],
      'indicator-goal-tracking-js'=>['indicator-goal-tracking.js','application/javascript; charset=UTF-8'],
      'chart-441-js'=>['chart-4.4.1.umd.min.js','application/javascript; charset=UTF-8'],
      'chart-444-js'=>['chart-4.4.4.umd.min.js','application/javascript; charset=UTF-8'],
      'sweetalert-js'=>['sweetalert2.all.min.js','application/javascript; charset=UTF-8'],
        'finance-simulator-js'=>['financing-simulator.js','application/javascript; charset=UTF-8'],
        'finance-decisions-js'=>['financing-decisions.js','application/javascript; charset=UTF-8']];
    if ($this->request->method() !== 'GET' || !is_string($asset) || !isset($assets[$asset])) {
      http_response_code(404); return true;
    }
    [$file,$type]=$assets[$asset];
    $path=dirname(__DIR__).'/Assets/vendor/'.$file;
    if (!is_file($path)) { http_response_code(404); return true; }
    $etag='"'.hash_file('sha256',$path).'"';
    header('Content-Type: '.$type);
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: public, max-age=31536000, immutable');
    header('ETag: '.$etag);
    if (trim((string)($_SERVER['HTTP_IF_NONE_MATCH']??''))===$etag) {
      http_response_code(304); return true;
    }
    header('Content-Length: '.filesize($path));
    readfile($path); return true;
  }

  public function handle(): void
  {
    if ($this->serveVendorAsset()) return;
    if ($this->request->query('metas_api') === '1') {
      (new IndicatorGoalController($this->request))->handle(); return;
    }
    if($this->request->query('indicadores_rubro','')==='metas-seguimiento'&&$this->request->query('configuracion_metas','')!=='1'){
      header('Location: '.\App\Services\IndicatorConfigurationService::destination(['area_id'=>(int)$this->request->input('area_id',1),'anio'=>(int)$this->request->input('anio',date('Y')),'mes'=>max(1,min(12,(int)$this->request->input('mes',date('n')))),'income_profile'=>$this->request->input('income_profile','niif')==='gerencial'?'gerencial':'niif'],true),true,303);return;
    }
    if($this->request->query('configuracion_metas','')==='1'){
      header('Location: '.\App\Services\IndicatorConfigurationService::destination(['area_id'=>(int)$this->request->input('area_id',1),'anio'=>(int)$this->request->input('anio',date('Y')),'mes'=>max(1,min(12,(int)$this->request->input('mes',10))),'income_profile'=>$this->request->input('income_profile','gerencial')==='niif'?'niif':'gerencial','codigo'=>(string)$this->request->input('codigo','')],true),true,303);return;
    }
    $messages = [];
    $errors = [];
    $allowNoteDelete = true;
    $allowAdvancedNotesActions = true;

    $db = Database::connection();
    $allAreas = (new AreaRepository($db))->allReadOnly();
    $areas = FinancialAreaScopeService::onlyFinancialArea($allAreas);
    $selectedAreaId = FinancialAreaScopeService::forcedAreaId($areas);
    $selectedAreaName = '';
    foreach ($areas as $areaRow) {
      if ((int)($areaRow['id'] ?? 0) === $selectedAreaId) {
        $selectedAreaName = trim((string)($areaRow['nombre'] ?? ''));
        break;
      }
    }

    $balanceRepository = new BalanceIndicadoresRepository($db);
    if($this->request->method()==='POST') $balanceRepository->ensureSchema();

    $cuentasRepository = new CuentasResumenRepository($db);
    $cuentasService = new CuentasResumenService($cuentasRepository);

    $notasRepository = new EstadosFinancierosNotasRepository($db);
    if($this->request->method()==='POST') $notasRepository->ensureSchema();
    $noteTypes = $notasRepository->noteTypes();

    $availableYearsBalance = $balanceRepository->years();
    $availableYearsResultado = $selectedAreaId > 0
      ? $cuentasService->availableYears($selectedAreaId, ['1', '2', '3', '41', '42', '5', '6'])
      : [];
    $availableYears = $this->mergeYears($availableYearsBalance, $availableYearsResultado);
     $selectedYear = RequestContextService::resolveYear($this->request, $availableYears);
     $availableYears = RequestContextService::buildYearOptions($availableYears, $selectedYear);

    $selectedCompareYear = RequestContextService::resolvePositiveInt(
      $this->request,
      'anio_comparar',
      max(1900, $selectedYear - 1),
      1900,
      3000
    );
    // Regla global solicitada: el anio comparativo siempre es anio - 1.
    $selectedCompareYear = max(1900, $selectedYear - 1);

    $moduleRaw = strtolower(trim((string)$this->request->query('modulo', 'balance')));
    $moduleAliases = [
      'b' => 'balance',
      'bal' => 'balance',
      'balance' => 'balance',
      'r' => 'resultado',
      'res' => 'resultado',
      'resultado' => 'resultado',
      'pyg' => 'resultado',
      'pyg' => 'resultado',
      'p&g' => 'resultado',
      'patrimonio' => 'patrimonio',
      'pat' => 'patrimonio',
      'f' => 'flujo_caja',
      'flujo' => 'flujo_caja',
      'flujo_caja' => 'flujo_caja',
      'dividendos' => 'dividendos',
      'n' => 'notas',
      'nota' => 'notas',
      'notas' => 'notas',
      'i' => 'indicadores',
      'ind' => 'indicadores',
      'indicadores' => 'indicadores',
    ];
    if (isset($moduleAliases[$moduleRaw])) {
      $selectedModule = $moduleAliases[$moduleRaw];
    } else {
      $selectedModule = RequestContextService::resolveInputEnum(
        $this->request,
        'modulo',
        ['balance', 'resultado', 'patrimonio', 'flujo_caja', 'dividendos', 'notas', 'indicadores'],
        'balance'
      );
    }
    // Los estados usan corte mensual; las notas se consultan por cierre trimestral.
    $selectedPeriodView = 'mensual';
    $selectedMonth = RequestContextService::resolvePositiveInt(
      $this->request,
      'mes',
      (int)date('n'),
      1,
      12
    );
    // El cierre trimestral de Notas no debe cambiar el mes al volver a otro informe.
    $selectedNavigationMonth=$selectedMonth;
    if ($selectedModule === 'notas') {
      $selectedNavigationMonth=max(1,min(12,(int)$this->request->input('mes_contexto',$selectedMonth)));
      $notesQuarterInput = (int)$this->request->input('notas_trimestre', 0);
      $selectedMonth = \App\Services\NotesQuarterReportService::cutoff($selectedMonth, $notesQuarterInput ?: null);
      $selectedPeriodView = 'trimestral';
    }
    // Fuera de Notas, se conserva la lectura mensual existente.
    $flowCompareMode = RequestContextService::resolveInputEnum(
      $this->request,
      'flujo_compare_mode',
      ['encadenado', 'yoy_mes', 'cierre_dic'],
      'encadenado'
    );
    $flowCriticalThresholdPct = (float)$this->request->query('flujo_umbral_pct', 5.0);
    if (!is_finite($flowCriticalThresholdPct)) {
      $flowCriticalThresholdPct = 5.0;
    }
    $flowCriticalThresholdPct = max(1.0, min(20.0, $flowCriticalThresholdPct));
    $selectedQuarter = max(1, min(4, (int)ceil($selectedMonth / 3)));
    $incomeProfilePolicyService = new IncomeProfilePolicyService(new IncomeProfileConfigRepository($db));
    $cuentaPerfilRepository = new CuentaPerfilConfigRepository($db);
    $pendingCuentaPerfilCount = 0;
    $pendingCuentaPerfilRows = [];
    $incomeProfilePolicy = $incomeProfilePolicyService->resolveProfile($this->request, $selectedAreaId, 'niif');
    if (in_array($selectedModule, ['notas','indicadores'], true)) {
      // Consulta local al informe: no actualiza el perfil corporativo ni su bloqueo.
      $incomeProfilePolicy['selected_profile'] = $incomeProfilePolicy['requested_profile']
        ?? $incomeProfilePolicy['default_profile'];
      $incomeProfilePolicy['is_locked'] = false;
      $incomeProfilePolicy['source'] = $selectedModule==='notas'?'notes_consultation':'indicators_consultation';
    }
    $selectedIncomeProfile = (string)($incomeProfilePolicy['selected_profile'] ?? 'niif');
    if ($selectedAreaId > 0 && $selectedModule !== 'dividendos') {
      $pendingCuentaPerfilCount = $cuentaPerfilRepository->pendingCountByArea($selectedAreaId);
      if ($pendingCuentaPerfilCount > 0) {
        $messages[] = 'Hay ' . $pendingCuentaPerfilCount . ' cuentas sin matriz NIIF/Gerencial. Revisa Config > Matriz Cuentas NIIF/Gerencial.';
        $matrixRows = $cuentaPerfilRepository->listMatrixByArea($selectedAreaId);
        foreach ($matrixRows as $matrixRow) {
          if (!empty($matrixRow['pendiente'])) {
            $pendingCuentaPerfilRows[] = $matrixRow;
          }
          if (count($pendingCuentaPerfilRows) >= 80) {
            break;
          }
        }
      }
    }
    $defaultCollectionAreaId = 4;
    $selectedCollectionAreaId = RequestContextService::resolvePositiveInt(
      $this->request,
      'recaudos_area_id',
      $defaultCollectionAreaId,
      1,
      1000000
    );
    $selectedCollectionAreaName = '';
    $areaIds = [];
    foreach ($allAreas as $areaRow) {
      $areaRowId = (int)($areaRow['id'] ?? 0);
      if ($areaRowId <= 0) {
        continue;
      }
      $areaIds[$areaRowId] = true;
      if ($areaRowId === $selectedCollectionAreaId) {
        $selectedCollectionAreaName = trim((string)($areaRow['nombre'] ?? ''));
      }
    }
    if (!isset($areaIds[$selectedCollectionAreaId])) {
      $selectedCollectionAreaId = $selectedAreaId;
      $selectedCollectionAreaName = $selectedAreaName;
    }
    if ((bool)($incomeProfilePolicy['is_locked'] ?? false)) {
      $requestedProfile = (string)($incomeProfilePolicy['requested_profile'] ?? '');
      if ($requestedProfile !== '' && $requestedProfile !== $selectedIncomeProfile) {
        $messages[] = 'Perfil de informe bloqueado por configuracion corporativa. Se mantiene '
          . ($selectedIncomeProfile === 'gerencial' ? 'Gerencial' : 'NIIF') . '.';
        }
      }
    $existingNotes = $notasRepository->listByPeriod($selectedAreaId, $selectedYear, $selectedQuarter);
    $notesPeriodSummaries = $notasRepository->listPeriodSummaries($selectedAreaId, 20);
    $defaultPrintSettings = [
      'empresa' => 'SOLUCIONES COMERCIALES Y CONSTRUCTIVAS S.A.S',
      'nit' => '900.623.242-4',
      'rep_legal' => '',
      'rep_doc' => '',
      'contador' => '',
      'contador_doc' => '',
      'contador_tp' => '',
      'ciudad' => 'Cartagena, Colombia',
    ];
    $savedPrintSettings = $notasRepository->getPrintSettings($selectedAreaId, $selectedYear, $selectedQuarter);
    $printSettings = array_merge($defaultPrintSettings, $savedPrintSettings);
    $printCompanyName = RequestContextService::resolveText(
      $this->request,
      'empresa',
      (string)($printSettings['empresa'] ?? ''),
      180
    );
    $printCompanyNit = RequestContextService::resolveText($this->request, 'nit', (string)($printSettings['nit'] ?? ''), 40);
    $printLegalRepName = RequestContextService::resolveText($this->request, 'rep_legal', (string)($printSettings['rep_legal'] ?? ''), 180);
    $printLegalRepDoc = RequestContextService::resolveText($this->request, 'rep_doc', (string)($printSettings['rep_doc'] ?? ''), 80);
    $printAccountantName = RequestContextService::resolveText($this->request, 'contador', (string)($printSettings['contador'] ?? ''), 180);
    $printAccountantDoc = RequestContextService::resolveText($this->request, 'contador_doc', (string)($printSettings['contador_doc'] ?? ''), 80);
    $printAccountantCard = RequestContextService::resolveText($this->request, 'contador_tp', (string)($printSettings['contador_tp'] ?? ''), 80);
    $printCity = RequestContextService::resolveText($this->request, 'ciudad', (string)($printSettings['ciudad'] ?? ''), 120);

    $downloadTemplate = trim((string)$this->request->query('download_template', ''));
    if ($downloadTemplate === 'notas_csv') {
      $this->downloadNotesTemplateCsv([], $selectedYear, $selectedQuarter, false);
      return;
    }
    if ($downloadTemplate === 'notas_actuales_csv') {
      $this->downloadNotesTemplateCsv($existingNotes, $selectedYear, $selectedQuarter, true);
      return;
    }

    $notesValidationContext = ['variables' => []];
    [$previousYear, $previousQuarter] = $this->previousQuarter($selectedYear, $selectedQuarter);
    $flowAuditControlsCatalog = $this->defaultFlowAuditControls();
    $flowAuditRows = [];
    $flowAuditSummary = [
      'total' => 0,
      'ok' => 0,
      'observacion' => 0,
      'pendiente' => 0,
      'no_aplica' => 0,
    ];
    $flowAuditHistory = [];

    if ($this->request->method() === 'POST') {
      $action = strtolower(trim((string)$this->request->post('action', '')));
      try {
        $blockedActions = [
          'delete_note',
          'copy_notes_previous_quarter',
          'renumber_notes_period',
          'apply_note_variables_base_all',
          'generate_notes_draft',
          'import_notes_file',
        ];
        if (!$allowAdvancedNotesActions && in_array($action, $blockedActions, true)) {
          throw new \RuntimeException(
            'Esta accion esta desactivada para proteger datos historicos. '
            . 'Puedes actualizar/validar notas existentes sin perder informacion.'
          );
        }
        if ($action === 'save_print_settings') {
          $printPayload = [
            'empresa' => RequestContextService::resolveText($this->request, 'empresa', (string)($printSettings['empresa'] ?? ''), 180),
            'nit' => RequestContextService::resolveText($this->request, 'nit', (string)($printSettings['nit'] ?? ''), 40),
            'rep_legal' => RequestContextService::resolveText($this->request, 'rep_legal', (string)($printSettings['rep_legal'] ?? ''), 180),
            'rep_doc' => RequestContextService::resolveText($this->request, 'rep_doc', (string)($printSettings['rep_doc'] ?? ''), 80),
            'contador' => RequestContextService::resolveText($this->request, 'contador', (string)($printSettings['contador'] ?? ''), 180),
            'contador_doc' => RequestContextService::resolveText($this->request, 'contador_doc', (string)($printSettings['contador_doc'] ?? ''), 80),
            'contador_tp' => RequestContextService::resolveText($this->request, 'contador_tp', (string)($printSettings['contador_tp'] ?? ''), 80),
            'ciudad' => RequestContextService::resolveText($this->request, 'ciudad', (string)($printSettings['ciudad'] ?? ''), 120),
          ];
          $saved = $notasRepository->savePrintSettings($selectedAreaId, $selectedYear, $selectedQuarter, $printPayload);
          if (!$saved) {
            throw new \RuntimeException('No se pudo guardar la presentacion formal del periodo.');
          }
          $printCompanyName = (string)$printPayload['empresa'];
          $printCompanyNit = (string)$printPayload['nit'];
          $printLegalRepName = (string)$printPayload['rep_legal'];
          $printLegalRepDoc = (string)$printPayload['rep_doc'];
          $printAccountantName = (string)$printPayload['contador'];
          $printAccountantDoc = (string)$printPayload['contador_doc'];
          $printAccountantCard = (string)$printPayload['contador_tp'];
          $printCity = (string)$printPayload['ciudad'];
          $messages[] = 'Presentacion formal guardada. Puedes editar y volver a guardar cuando cambien funcionarios.';
          $selectedModule = 'notas';
        } elseif ($action === 'save_flujo_auditoria') {
          $auditRowsPayload = $this->parseFlowAuditPostedRows(
            $this->request->post('flow_audit_control', []),
            $this->request->post('flow_audit_estado', []),
            $this->request->post('flow_audit_responsable', []),
            $this->request->post('flow_audit_observacion', [])
          );
          if ($auditRowsPayload === []) {
            throw new \RuntimeException('No se detectaron filas para guardar trazabilidad de auditoria.');
          }
          $saved = $notasRepository->saveFlowAuditByPeriod(
            $selectedAreaId,
            $selectedYear,
            $selectedQuarter,
            $auditRowsPayload
          );
          if (!$saved) {
            throw new \RuntimeException('No se pudo guardar la trazabilidad de auditoria del flujo.');
          }
          $messages[] = 'Trazabilidad de auditoria del flujo guardada para este periodo.';
          $selectedModule = 'flujo_caja';
        } elseif ($action === 'create_note') {
          $title = trim((string)$this->request->post('note_title', ''));
          $detail = trim((string)$this->request->post('note_detail', ''));
          $type = trim((string)$this->request->post('note_type', 'general'));
          $source = trim((string)$this->request->post('note_source', ''));
          $order = max(1, (int)$this->request->post('note_order', 100));
          if ($title === '' || $detail === '') {
            throw new \RuntimeException('La nota requiere titulo y detalle.');
          }
          $createdNoteId = $notasRepository->create(
            $selectedAreaId,
            $selectedYear,
            $selectedQuarter,
            $type,
            $title,
            $detail,
            $source,
            $order
          );
          $createdOverrides = $this->parsePostedOverrides(
            $this->request->post('note_override_token', []),
            $this->request->post('note_override_value', [])
          );
          if ($createdNoteId > 0) {
            $notasRepository->replaceOverrides($createdNoteId, $createdOverrides);
          }
          $messages[] = 'Nota creada correctamente.';
          $selectedModule = 'notas';
        } elseif ($action === 'update_note') {
          $noteId = max(0, (int)$this->request->post('note_id', 0));
          $title = trim((string)$this->request->post('note_title', ''));
          $detail = trim((string)$this->request->post('note_detail', ''));
          $type = trim((string)$this->request->post('note_type', 'general'));
          $source = trim((string)$this->request->post('note_source', ''));
          $order = max(1, (int)$this->request->post('note_order', 100));
          $lockedVars = $this->parseLockedVariables((string)$this->request->post('note_locked_vars', ''));
          if ($noteId <= 0 || $title === '' || $detail === '') {
            throw new \RuntimeException('No se pudo actualizar la nota: datos incompletos.');
          }
          if ($lockedVars !== []) {
            $detailUpper = strtoupper($detail);
            $missingVars = [];
            foreach ($lockedVars as $lockedVar) {
              if (!str_contains($detailUpper, strtoupper($lockedVar))) {
                $missingVars[] = $lockedVar;
              }
            }
            if ($missingVars !== []) {
              throw new \RuntimeException(
                'No puedes eliminar variables bloqueadas de la nota: ' . implode(', ', $missingVars)
              );
            }
          }
          $updated = $notasRepository->update(
            $noteId,
            $selectedAreaId,
            $selectedYear,
            $selectedQuarter,
            $type,
            $title,
            $detail,
            $source,
            $order
          );
          if (!$updated) {
            throw new \RuntimeException('No se encontro la nota para actualizar.');
          }
          $updatedOverrides = $this->parsePostedOverrides(
            $this->request->post('note_override_token', []),
            $this->request->post('note_override_value', [])
          );
          $notasRepository->replaceOverrides($noteId, $updatedOverrides);
          $messages[] = 'Nota actualizada correctamente.';
          $selectedModule = 'notas';
        } elseif ($action === 'delete_note') {
          $noteId = max(0, (int)$this->request->post('note_id', 0));
          if ($noteId <= 0) {
            throw new \RuntimeException('No se pudo eliminar la nota.');
          }
          $deleted = $notasRepository->softDelete($noteId, $selectedAreaId);
          if (!$deleted) {
            throw new \RuntimeException('No se encontro la nota para eliminar.');
          }
          $messages[] = 'Nota eliminada correctamente.';
          $selectedModule = 'notas';
        } elseif ($action === 'reactivate_notes_period') {
          $restored = $notasRepository->reactivateByPeriod($selectedAreaId, $selectedYear, $selectedQuarter);
          if ($restored <= 0) {
            throw new \RuntimeException('No habia notas inactivas para reactivar en este periodo.');
          }
          $messages[] = 'Se reactivaron ' . $restored . ' nota(s) del periodo.';
          $selectedModule = 'notas';
        } elseif ($action === 'reactivate_notes_year') {
          $restored = $notasRepository->reactivateByYear($selectedAreaId, $selectedYear);
          if ($restored <= 0) {
            throw new \RuntimeException('No habia notas inactivas para reactivar en el anio seleccionado.');
          }
          $messages[] = 'Se reactivaron ' . $restored . ' nota(s) del anio ' . $selectedYear . '.';
          $selectedModule = 'notas';
        } elseif ($action === 'apply_note_validation') {
          $noteId = max(0, (int)$this->request->post('note_id', 0));
          if ($noteId <= 0) {
            throw new \RuntimeException('No se pudo validar la nota: id invalido.');
          }
          $targetNote = null;
          foreach ($existingNotes as $existingNote) {
            if ((int)($existingNote['id'] ?? 0) === $noteId) {
              $targetNote = $existingNote;
              break;
            }
          }
          if (!is_array($targetNote)) {
            throw new \RuntimeException('No se encontro la nota para validar.');
          }
          $typeToSave = trim((string)$this->request->post('note_type', (string)($targetNote['tipo'] ?? 'general')));
          $titleToSave = trim((string)$this->request->post('note_title', (string)($targetNote['titulo'] ?? '')));
          $detailToValidate = trim((string)$this->request->post('note_detail', (string)($targetNote['detalle'] ?? '')));
          $sourceToSave = trim((string)$this->request->post('note_source', (string)($targetNote['origen'] ?? '')));
          $orderToSave = max(1, (int)$this->request->post('note_order', (int)($targetNote['orden_vis'] ?? 100)));
          if ($titleToSave === '' || $detailToValidate === '') {
            throw new \RuntimeException('No se pudo validar la nota: datos incompletos.');
          }
          $lockedVars = $this->parseLockedVariables((string)$this->request->post('note_locked_vars', ''));
          if ($lockedVars !== []) {
            $detailUpper = strtoupper($detailToValidate);
            $missingVars = [];
            foreach ($lockedVars as $lockedVar) {
              if (!str_contains($detailUpper, strtoupper($lockedVar))) {
                $missingVars[] = $lockedVar;
              }
            }
            if ($missingVars !== []) {
              throw new \RuntimeException(
                'No puedes eliminar variables bloqueadas de la nota: ' . implode(', ', $missingVars)
              );
            }
          }

          $notesValidationContext = $this->buildNotesValidationContext(
            $balanceRepository,
            $cuentasRepository,
            $selectedAreaId,
            $selectedYear,
            $selectedQuarter,
            $selectedCompareYear,
            $selectedIncomeProfile
          );
          $appliedOverrides = $this->parsePostedOverrides(
            $this->request->post('note_override_token', []),
            $this->request->post('note_override_value', [])
          );
          $notasRepository->replaceOverrides($noteId, $appliedOverrides);
          $validated = $this->validateNoteDetailText(
            $detailToValidate,
            (array)($notesValidationContext['variables'] ?? []),
            $appliedOverrides,
            $this->extractOfficialNoteNumberFromTitle($titleToSave)
          );

          // Importante: conservar el detalle con variables para que la nota siga siendo dinamica.
          // El texto validado se muestra en vista previa, pero no reemplaza la plantilla base.
          $updated = $notasRepository->update(
            $noteId,
            $selectedAreaId,
            $selectedYear,
            $selectedQuarter,
            $typeToSave,
            $titleToSave,
            $detailToValidate,
            $sourceToSave,
            $orderToSave
          );
          if (!$updated) {
            throw new \RuntimeException('No se pudo aplicar la validacion automatica en la nota.');
          }
          $resolvedCount = (int)($validated['resolved_count'] ?? 0);
          $unresolvedCount = (int)($validated['unresolved_count'] ?? 0);
          $messages[] = 'Validacion aplicada sin reemplazar plantilla. Variables resueltas: ' . $resolvedCount . '. Pendientes: ' . $unresolvedCount . '.';
          $selectedModule = 'notas';
        } elseif ($action === 'copy_notes_previous_quarter') {
          $copyResult = $this->copyNotesFromPreviousQuarter(
            $notasRepository,
            $selectedAreaId,
            $selectedYear,
            $selectedQuarter
          );
          $messages[] = 'Notas copiadas desde ' . (string)($copyResult['source_label'] ?? '')
            . '. Creadas: ' . (int)($copyResult['created'] ?? 0)
            . ', actualizadas: ' . (int)($copyResult['updated'] ?? 0)
            . ', omitidas: ' . (int)($copyResult['skipped'] ?? 0) . '.';
          $selectedModule = 'notas';
        } elseif ($action === 'renumber_notes_period') {
          $renumberResult = $this->renumberPeriodNotesConsecutively(
            $notasRepository,
            $selectedAreaId,
            $selectedYear,
            $selectedQuarter
          );
          $messages[] = 'Renumeracion completada. Actualizadas: '
            . (int)($renumberResult['updated'] ?? 0)
            . ', sin cambios: ' . (int)($renumberResult['unchanged'] ?? 0)
            . ', errores: ' . (int)($renumberResult['failed'] ?? 0)
            . '. Ultima nota consecutiva: '
            . (int)($renumberResult['last_number'] ?? 0) . '.';
          $selectedModule = 'notas';
        } elseif ($action === 'apply_note_variables_base_all') {
          $massResult = $this->applyBaseVariablesToPeriodNotes(
            $notasRepository,
            $selectedAreaId,
            $selectedYear,
            $selectedQuarter,
            $selectedCompareYear
          );
          $messages[] = 'Variables base aplicadas a notas del periodo. '
            . 'Actualizadas: ' . (int)($massResult['updated'] ?? 0)
            . ', sin cambios: ' . (int)($massResult['unchanged'] ?? 0)
            . ', errores: ' . (int)($massResult['failed'] ?? 0) . '.';
          $selectedModule = 'notas';
        } elseif ($action === 'generate_notes_draft') {
          $draftResult = $this->createAutomaticDraftNotes(
            $notasRepository,
            $db,
            $selectedAreaId,
            $selectedYear,
            $selectedQuarter,
            $selectedCompareYear,
            $selectedIncomeProfile,
            $existingNotes
          );
          $created = (int)($draftResult['created'] ?? 0);
          if ($created > 0) {
            $messages[] = 'Se generaron ' . $created . ' notas borrador desde balance, resultados e indicadores.';
          } else {
            $messages[] = 'No se generaron notas nuevas; ya existian borradores similares para el periodo.';
          }
          $selectedModule = 'notas';
        } elseif ($action === 'import_notes_file') {
          $files = $this->request->allFiles();
          $file = $files['notes_file'] ?? null;
          $tmpPath = UploadValidationService::requireUploadedFile(is_array($file) ? $file : null, ['csv', 'xlsx', 'xls']);
          $fileName = is_array($file) ? (string)($file['name'] ?? '') : '';
          $extension = strtolower((string)pathinfo($fileName, PATHINFO_EXTENSION));
          $replacePeriod = (int)$this->request->post('replace_notes_period', 0) === 1;
          $updateExisting = (int)$this->request->post('update_existing_notes', 1) === 1;

          $importService = new EstadosFinancierosNotasImportService($notasRepository);
          $result = $importService->importFile(
            $tmpPath,
            $extension !== '' ? $extension : 'csv',
            $selectedAreaId,
            $selectedYear,
            $selectedQuarter,
            [
              'replace_period' => $replacePeriod,
              'update_existing' => $updateExisting,
            ]
          );
          $messages[] = 'Importacion de notas completada. Detectadas: '
            . (int)($result['detected'] ?? 0)
            . ', creadas: ' . (int)($result['created'] ?? 0)
            . ', actualizadas: ' . (int)($result['updated'] ?? 0)
            . ', omitidas: ' . (int)($result['skipped'] ?? 0) . '.';
          $periodNotes = $notasRepository->listByPeriod($selectedAreaId, $selectedYear, $selectedQuarter);
          $messages[] = 'Total de notas activas en el periodo: ' . count($periodNotes) . '.';
          $selectedModule = 'notas';
        }
      } catch (Throwable $e) {
        $errors[] = $e->getMessage();
      }

      // PRG (Post/Redirect/Get): evita el cuadro "Confirmar reenvio del formulario"
      // al refrescar o volver atras despues de cualquier accion POST.
      $redirectQuery = [
        'area_id' => $selectedAreaId,
        'anio' => $selectedYear,
        'anio_comparar' => $selectedCompareYear,
        'mes' => $selectedMonth,
        'modulo' => $selectedModule,
        'income_profile' => $selectedIncomeProfile,
        'flujo_compare_mode' => $flowCompareMode,
        'flujo_umbral_pct' => $flowCriticalThresholdPct,
        'periodo_vista' => $selectedPeriodView,
      ];
      if ($messages !== []) {
        $redirectQuery['flash_ok'] = 1;
      }
      if ($errors !== []) {
        $redirectQuery['flash_error'] = 1;
      }
      header('Location: /public/finanzas/estados-financieros?' . http_build_query($redirectQuery));
      exit;
    }

    $notesRows = $notasRepository->listByPeriod($selectedAreaId, $selectedYear, $selectedQuarter);
    $notesFallbackMeta = [
      'active' => false,
      'requested_year' => $selectedYear,
      'requested_quarter' => $selectedQuarter,
      'source_year' => $selectedYear,
      'source_quarter' => $selectedQuarter,
    ];
    if ($selectedModule === 'notas' && $notesRows === [] && $notesPeriodSummaries !== []) {
      $pickPeriod = static function (array $summaries, callable $filter): ?array {
        foreach ($summaries as $summary) {
          if (!is_array($summary)) {
            continue;
          }
          $active = (int)($summary['active_count'] ?? 0);
          $year = (int)($summary['anio'] ?? 0);
          $quarter = (int)($summary['trimestre'] ?? 0);
          if ($active <= 0 || $year <= 0 || $quarter < 1 || $quarter > 4) {
            continue;
          }
          if ($filter($year, $quarter)) {
            return ['anio' => $year, 'trimestre' => $quarter];
          }
        }
        return null;
      };
      $candidate = $pickPeriod(
        $notesPeriodSummaries,
        static fn(int $y, int $q): bool => $q === $selectedQuarter && $y <= $selectedYear
      );
      if ($candidate === null) {
        $candidate = $pickPeriod(
          $notesPeriodSummaries,
          static fn(int $y, int $q): bool => $q === $selectedQuarter
        );
      }
      if ($candidate === null) {
        $candidate = $pickPeriod(
          $notesPeriodSummaries,
          static fn(int $y, int $q): bool => $y <= $selectedYear
        );
      }
      if ($candidate === null) {
        $candidate = $pickPeriod(
          $notesPeriodSummaries,
          static fn(int $y, int $q): bool => true
        );
      }
      if (is_array($candidate)) {
        $fallbackRows = $notasRepository->listByPeriod(
          $selectedAreaId,
          (int)$candidate['anio'],
          (int)$candidate['trimestre']
        );
        if ($fallbackRows !== []) {
          $notesRows = $fallbackRows;
          $notesFallbackMeta = [
            'active' => true,
            'requested_year' => $selectedYear,
            'requested_quarter' => $selectedQuarter,
            'source_year' => (int)$candidate['anio'],
            'source_quarter' => (int)$candidate['trimestre'],
          ];
          $messages[] = 'No hay notas activas para '
            . $selectedYear . ' mes ' . $selectedMonth
            . '. Se muestran notas de referencia de '
            . ((int)$candidate['anio']) . ' mes '
            . ((int)max(1, min(12, ((int)$candidate['trimestre']) * 3)))
            . ' (modo parametrico de continuidad).';
        }
      }
    }
    $notesSummary = $this->buildNotesSummary($notesRows, $noteTypes);
    $notesOverridesById = [];
    $notesValidationById = [];
    $notesValidationSummary = [
      'total' => 0,
      'ok' => 0,
      'partial' => 0,
      'pending' => 0,
      'without_tokens' => 0,
      'tokens' => 0,
      'resolved' => 0,
      'unresolved' => 0,
    ];
    $notesValidationVariablesCount = 0;
    $notesIndexSources = [];
    $notesIndexWarning = '';
    $notesQuarterReport = [];
    if ($selectedModule === 'notas') {
      try {
        $indexSourceRepository = new \App\Repositories\IndicatorPeriodSourceRepository($db);
        foreach (['niif', 'gerencial'] as $indexProfile) {
          $notesIndexSources[$indexProfile] = $indexSourceRepository->read($selectedAreaId, $selectedYear - 1, $selectedYear, $indexProfile);
          if ($selectedMonth === 12) {
            $indexHasBalance = false;
            foreach ($notesIndexSources[$indexProfile][$selectedYear][12] ?? [] as $indexAccount) {
              if (in_array(substr($indexAccount['code'], 0, 1), ['1', '2', '3'], true)) $indexHasBalance = true;
            }
            if (!$indexHasBalance) {
              $indexAnnual = $balanceRepository->chartSnapshot($selectedAreaId, $selectedYear, 12, $indexProfile, true);
              if (($indexAnnual['source'] ?? '') === 'anual') foreach ($indexAnnual['values'] ?? [] as $indexCode => $indexValue) {
                $notesIndexSources[$indexProfile][$selectedYear][12][(string)$indexCode] = (new \App\Services\BalanceMatrixService())->sourceAccount((string)$indexCode,(float)$indexValue,$indexAnnual['matrix_rules']??[],'Cuenta '.$indexCode.' · cierre anual');
              }
            }
          }
        }
      } catch (Throwable $e) {
        $notesIndexWarning = 'No se pudieron consultar todas las cuentas de ambos perfiles. No se interpreta la ausencia como saldo cero.';
      }
      try {
        $notesSources = $notesIndexSources[$selectedIncomeProfile] ?? [];
        $notesAnnualPrevious = $balanceRepository->chartSnapshot($selectedAreaId, $selectedYear - 1, 12, $selectedIncomeProfile, true);
        $notesHasPreviousBalance = false;
        foreach ($notesSources[$selectedYear - 1][12] ?? [] as $notesAccount) if (in_array(substr($notesAccount['code'], 0, 1), ['1','2','3'], true)) $notesHasPreviousBalance = true;
        if (!$notesHasPreviousBalance && ($notesAnnualPrevious['source'] ?? '') === 'anual') foreach ($notesAnnualPrevious['values'] ?? [] as $notesCode => $notesValue) {
          $notesSources[$selectedYear - 1][12][(string)$notesCode] = ['code'=>(string)$notesCode,'effective'=>(string)$notesCode,'name'=>'Cuenta '.$notesCode.' · cierre anual','value'=>(float)$notesValue];
        }
        $notesConfig = (new \App\Repositories\DashboardExecutiveRepository($db))->configuration($selectedAreaId, $selectedIncomeProfile, $notesSources, $selectedYear);
        $notesQuarterReport = (new \App\Services\NotesQuarterReportService())->build($notesSources, $notesConfig['config'], $notesConfig['rows'], $selectedYear, $selectedQuarter);
      } catch (Throwable $e) {
        $notesIndexWarning .= ' No fue posible completar el informe trimestral de seguimiento; revisar las fuentes antes de presentar.';
      }
      try {
        $noteIds = array_values(array_filter(array_map(
          static fn(array $row): int => (int)($row['id'] ?? 0),
          $notesRows
        ), static fn(int $id): bool => $id > 0));
        $notesOverridesById = $notasRepository->listOverridesByNoteIds($noteIds);
        if ((array)($notesValidationContext['variables'] ?? []) === []) {
          $notesValidationContext = $this->buildNotesValidationContext(
            $balanceRepository,
            $cuentasRepository,
            $selectedAreaId,
            $selectedYear,
            $selectedQuarter,
            $selectedCompareYear,
            $selectedIncomeProfile
          );
        }
        $notesVariables = (array)($notesValidationContext['variables'] ?? []);
        $notesValidationVariablesCount = count($notesVariables);
        foreach ($notesRows as $noteRow) {
          $noteId = (int)($noteRow['id'] ?? 0);
          if ($noteId <= 0) {
            continue;
          }
          $noteOverrides = (array)($notesOverridesById[$noteId] ?? []);
          $validation = $this->validateNoteDetailText(
            (string)($noteRow['detalle'] ?? ''),
            $notesVariables,
            $noteOverrides,
            $this->extractOfficialNoteNumberFromTitle((string)($noteRow['titulo'] ?? ''))
          );
          $notesValidationById[$noteId] = $validation;
          $notesValidationSummary['total']++;
          $tokenCount = (int)($validation['token_count'] ?? 0);
          $resolvedCount = (int)($validation['resolved_count'] ?? 0);
          $unresolvedCount = (int)($validation['unresolved_count'] ?? 0);
          $hasText = (bool)($validation['has_text'] ?? false);
          $notesValidationSummary['tokens'] += $tokenCount;
          $notesValidationSummary['resolved'] += $resolvedCount;
          $notesValidationSummary['unresolved'] += $unresolvedCount;
          if ($tokenCount <= 0) {
            $notesValidationSummary['without_tokens']++;
            if ($hasText) {
              $notesValidationSummary['ok']++;
            } else {
              $notesValidationSummary['pending']++;
            }
          } elseif ($unresolvedCount === 0) {
            $notesValidationSummary['ok']++;
          } elseif ($resolvedCount > 0) {
            $notesValidationSummary['partial']++;
          } else {
            $notesValidationSummary['pending']++;
          }
        }
      } catch (Throwable $e) {
        $errors[] = 'No se pudo ejecutar la validacion automatica de notas: ' . $e->getMessage();
      }
    }

    $flowAuditSavedRows = $notasRepository->listFlowAuditByPeriod($selectedAreaId, $selectedYear, $selectedQuarter);
    $flowAuditHistoryRows = $notasRepository->listFlowAuditHistory($selectedAreaId, $selectedYear, $selectedQuarter, 8);
    $flowAuditViewData = $this->buildFlowAuditViewData($flowAuditControlsCatalog, $flowAuditSavedRows, $flowAuditHistoryRows);
    $flowAuditRows = (array)($flowAuditViewData['rows'] ?? []);
    $flowAuditSummary = (array)($flowAuditViewData['summary'] ?? $flowAuditSummary);
    $flowAuditHistory = (array)($flowAuditViewData['history'] ?? []);

    $balanceReport = [];
    $balanceHistoryRows = [];
    $balanceMonthlyRows = [];
    $balanceChartYears = (new BalanceChartService())->rollingYears($selectedYear);
    $balanceChartSnapshots = [];
    $resultadoReport = [];
    $resultadoReportComparar = [];
    $patrimonioReport = [];
    $patrimonioHistoryRows = [];
    $patrimonioMonthlyRows = [];
    $flujoCajaReport = [];
    $indicadoresReport = [];
    $indicadoresCompareReport = [];
    $indicadoresAnalysis = [];
    $resultadoHistoryRows = [];

    try {
      if ($selectedModule === 'balance') {
        if ($selectedAreaId > 0) {
          foreach ($balanceChartYears as $chartYear) {
            for ($month = 1; $month <= 12; $month++) {
              // Los meses posteriores al corte del anio seleccionado quedan sin dato.
              if ($chartYear === $selectedYear && $month > $selectedMonth) {
                continue;
              }
              $balanceChartSnapshots[$chartYear][$month] = $balanceRepository->chartSnapshot(
                $selectedAreaId, $chartYear, $month, $selectedIncomeProfile, true
              );
            }
          }
          for ($month = 1; $month <= max(1, min(12, $selectedMonth)); $month++) {
            $balanceMonthlyRows[] = [
              'mes' => $month,
              'actual' => (array)($balanceChartSnapshots[$selectedYear][$month]['values'] ?? []),
              'comparar' => (array)($balanceChartSnapshots[$selectedCompareYear][$month]['values'] ?? []),
            ];
          }
        }
        $currentSnapshot = $balanceChartSnapshots[$selectedYear][$selectedMonth]
          ?? $balanceRepository->chartSnapshot($selectedAreaId, $selectedYear, $selectedMonth, $selectedIncomeProfile, true);
        $previousSnapshot = $balanceChartSnapshots[$selectedCompareYear][$selectedMonth]
          ?? $balanceRepository->chartSnapshot($selectedAreaId, $selectedCompareYear, $selectedMonth, $selectedIncomeProfile, true);
        if ($previousSnapshot['values'] === [] && $selectedMonth !== 12) {
          $previousSnapshot = $balanceChartSnapshots[$selectedCompareYear][12]
            ?? $balanceRepository->chartSnapshot($selectedAreaId, $selectedCompareYear, 12, $selectedIncomeProfile, true);
        }
        $balanceReport = $balanceRepository->comparativeSnapshots($currentSnapshot, $previousSnapshot, $selectedAreaId);
        $chartMetrics = new BalanceChartService();
        foreach ($availableYears as $historyYearRaw) {
          $historyYear = (int)$historyYearRaw;
          if ($historyYear < $selectedYear - 4 || $historyYear > $selectedYear) {
            continue;
          }
          $historyMonth = $historyYear === $selectedYear ? $selectedMonth : 12;
          $snapshot = $balanceChartSnapshots[$historyYear][$historyMonth]
            ?? $balanceRepository->chartSnapshot($selectedAreaId, $historyYear, $historyMonth, $selectedIncomeProfile, true);
          if ($snapshot['values'] === []) {
            continue;
          }
          $balanceHistoryRows[] = ['anio' => $historyYear, 'mes' => $historyMonth, 'fuente' => $snapshot['source']]
            + $chartMetrics->metrics($snapshot['values'],$snapshot['classes']??[]);
        }
      } elseif ($selectedModule === 'resultado') {
        $resultadoReport = $this->buildResultadoReport(
          $cuentasRepository,
          $selectedAreaId,
          $selectedYear,
          $selectedQuarter,
          $selectedIncomeProfile,
          $selectedMonth
        );
        $resultadoReportComparar = $this->buildResultadoReport(
          $cuentasRepository,
          $selectedAreaId,
          $selectedCompareYear,
          $selectedQuarter,
          $selectedIncomeProfile,
          $selectedMonth
        );
        $historyCutoffMonth = $selectedPeriodView === 'mensual'
          ? max(1, min(12, $selectedMonth))
          : max(1, min(12, $selectedQuarter * 3));
        foreach (range($selectedYear - 5, $selectedYear) as $historyYearRaw) {
          $historyYear = (int)$historyYearRaw;
          if ($historyYear <= 0) {
            continue;
          }
          $historyMonth = $historyYear === $selectedYear ? $historyCutoffMonth : 12;
          $historyReport = $this->buildResultadoReport(
            $cuentasRepository,
            $selectedAreaId,
            $historyYear,
            max(1, min(4, (int)ceil($historyMonth / 3))),
            $selectedIncomeProfile,
            $historyMonth,
            false
          );
          $historySummary = (array)($historyReport['summary'] ?? []);
          $uOp = (array)($historySummary['utilidad_operacional'] ?? []);
          $uAntes = (array)($historySummary['utilidad_antes_impuestos'] ?? []);
          $uNet = (array)($historySummary['utilidad_neta'] ?? []);
          $historyRows = (array)($historyReport['rows'] ?? []);
          $historyByCode = [];
          foreach ($historyRows as $historyRow) {
            if (!is_array($historyRow)) {
              continue;
            }
            $code = strtoupper(trim((string)($historyRow['codigo'] ?? '')));
            if ($code === '') {
              continue;
            }
            $historyByCode[$code] = $historyRow;
          }
          $hIngOp = (array)($historyByCode['ING_OP'] ?? []);
          $hIngNoOp = (array)($historyByCode['ING_NO_OP'] ?? []);
          $hIngTot = (array)($historyByCode['ING_TOTAL'] ?? []);
          $hEgresos = (array)($historyByCode['EGRESOS_OP'] ?? []);
          $hDep = (array)($historyByCode['DEP_ANUAL'] ?? []);
          $hInt = (array)($historyByCode['INTERESES_DEUDA'] ?? []);
          $hExtra = (array)($historyByCode['GANANCIA_EXTRA'] ?? []);
          $hImp = (array)($historyByCode['IMP_GANAN'] ?? []);
          $resultadoHistoryRows[] = [
            'anio' => $historyYear,
            'monthly_rows' => (array)($historyReport['monthly_rows'] ?? []),
            'ingresos_operacionales' => (float)($hIngOp['acum_resultado'] ?? 0.0),
            'ingresos_no_operacionales' => (float)($hIngNoOp['acum_resultado'] ?? 0.0),
            'ingresos_totales' => (float)($hIngTot['acum_resultado'] ?? 0.0),
            'margen_operativo' => (float)($uOp['acum_resultado'] ?? 0.0),
            'egresos_totales' => (float)($hEgresos['acum_resultado'] ?? 0.0),
            'depreciacion_anual' => (float)($hDep['acum_resultado'] ?? 0.0),
            'financiacion' => (float)($hInt['acum_resultado'] ?? 0.0),
            'ganancia_extraordinaria' => (float)($hExtra['acum_resultado'] ?? 0.0),
            'resultado_antes_impuestos' => (float)($uAntes['acum_resultado'] ?? 0.0),
            'impuesto_ganancias' => (float)($hImp['acum_resultado'] ?? 0.0),
            'utilidad_final' => (float)($uNet['acum_resultado'] ?? 0.0),
          ];
        }
      } elseif ($selectedModule === 'patrimonio') {
        $patrimonioReport = $this->buildPatrimonioChangesReport(
          $balanceRepository,
          $selectedAreaId,
          $selectedYear,
          $selectedYear - 1,
          $selectedIncomeProfile,
          $selectedMonth,
          includeAccountNames: true
        );
        $profitReport = $this->buildResultadoReport($cuentasRepository, $selectedAreaId, $selectedYear,
          $selectedQuarter, $selectedIncomeProfile, $selectedMonth, false);
        $profitAvailable = true;
        $profitByMonth = [];
        $profitAccumulated = 0.0;
        foreach ((array)($profitReport['monthly_rows'] ?? []) as $profitMonth) {
          if ((int)$profitMonth['mes'] > $selectedMonth) continue;
          if (!($profitMonth['available_metrics']['utilidad_final'] ?? false)) $profitAvailable = false;
          $profitAccumulated += (float)($profitMonth['resultado_total'] ?? 0.0);
          $profitByMonth[(int)$profitMonth['mes']] = $profitAvailable ? round($profitAccumulated, 2) : null;
        }
        $patrimonioReport = (new \App\Services\PatrimonioReportService())->reconcile($patrimonioReport,
          $profitAvailable && count($profitByMonth) === $selectedMonth ? (float)($profitReport['summary']['utilidad_neta']['acum_resultado'] ?? 0.0) : null);
        $patrimonioComponentCatalog = [];
        foreach ((array)($patrimonioReport['rows'] ?? []) as $componentRow) {
          if (!is_array($componentRow)) {
            continue;
          }
          $componentCode = trim((string)($componentRow['codigo'] ?? ''));
          if ($componentCode === '') {
            continue;
          }
          $patrimonioComponentCatalog[$componentCode] = trim((string)($componentRow['label'] ?? $componentCode));
        }
        $patrimonioMonthLabels = [1 => 'Ene', 2 => 'Feb', 3 => 'Mar', 4 => 'Abr', 5 => 'May', 6 => 'Jun', 7 => 'Jul', 8 => 'Ago', 9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Dic'];
        $patrimonioReplacementHistory = $balanceRepository->monthlyReplacementHistory($selectedAreaId, $selectedYear);
        for ($monthCursor = 1; $monthCursor <= 12; $monthCursor++) {
          $monthlyPatrimonio = $this->buildPatrimonioChangesReport(
            $balanceRepository,
            $selectedAreaId,
            $selectedYear,
            $selectedCompareYear,
            $selectedIncomeProfile,
            $monthCursor,
            $monthCursor
          );
          if ($monthCursor > $selectedMonth) {
            $monthlyPatrimonio = (new \App\Services\PatrimonioReportService())->build(
              ['values' => [], 'year' => $selectedYear, 'month' => $monthCursor, 'source' => 'sin_datos'],
              $this->patrimonioSnapshot($balanceRepository, $selectedAreaId, $selectedCompareYear, $monthCursor, $selectedIncomeProfile)
            );
          }
          $monthlyRows = (array)($monthlyPatrimonio['rows'] ?? []);
          $monthlyMap = [];
          foreach ($monthlyRows as $monthlyRow) {
            if (!is_array($monthlyRow)) {
              continue;
            }
            $componentCode = trim((string)($monthlyRow['codigo'] ?? ''));
            if ($componentCode === '') {
              continue;
            }
            if (!isset($patrimonioComponentCatalog[$componentCode])) {
              $patrimonioComponentCatalog[$componentCode] = trim((string)($monthlyRow['label'] ?? $componentCode));
            }
            $monthlyMap[$componentCode] = [
              'label' => trim((string)($monthlyRow['label'] ?? $componentCode)),
              'actual_saldo_final' => $monthlyRow['saldo_final'] ?? null,
              'comparar_saldo' => $monthlyRow['saldo_inicial'] ?? null,
              'variacion_abs' => $monthlyRow['variacion_abs'] ?? null,
            ];
          }
          $patrimonioMonthlyRows[] = [
            'replacement' => $patrimonioReplacementHistory[$monthCursor] ?? null,
            'resultado_acumulado' => $profitByMonth[$monthCursor] ?? null,
            'resultado_balance' => $monthlyPatrimonio['summary']['resultado_ejercicio'] ?? null,
            'balance_difference' => $monthlyPatrimonio['summary']['balance_difference'] ?? null,
            'mes' => $monthCursor,
            'label' => (string)($patrimonioMonthLabels[$monthCursor] ?? ('Mes ' . $monthCursor)),
            'componentes' => $monthlyMap,
          ];
        }
        foreach (range($selectedYear - 4, $selectedYear) as $historyYearRaw) {
          $historyYear = (int)$historyYearRaw;
          if ($historyYear <= 0) {
            continue;
          }
          $historyCompareYear = max(1900, $historyYear - 1);
          $historyPatrimonio = $this->buildPatrimonioChangesReport(
            $balanceRepository,
            $selectedAreaId,
            $historyYear,
            $historyCompareYear,
            $selectedIncomeProfile,
            $historyYear === $selectedYear ? $selectedMonth : 12
          );
          $historySummary = (array)($historyPatrimonio['summary'] ?? []);
          $historyRows = (array)($historyPatrimonio['rows'] ?? []);
          $historyComponents = [];
          foreach ($historyRows as $historyRow) {
            if (!is_array($historyRow)) {
              continue;
            }
            $componentCode = trim((string)($historyRow['codigo'] ?? ''));
            if ($componentCode === '') {
              continue;
            }
            if (!isset($patrimonioComponentCatalog[$componentCode])) {
              $patrimonioComponentCatalog[$componentCode] = trim((string)($historyRow['label'] ?? $componentCode));
            }
            $historyComponents[$componentCode] = [
              'label' => trim((string)($historyRow['label'] ?? $componentCode)),
              'saldo_final' => $historyRow['saldo_final'] ?? null,
              'saldo_inicial' => $historyRow['saldo_inicial'] ?? null,
              'variacion_abs' => $historyRow['variacion_abs'] ?? null,
            ];
          }
          $patrimonioHistoryRows[] = [
            'anio' => $historyYear,
            'mes' => $historyYear === $selectedYear ? $selectedMonth : 12,
            'saldo_inicial' => $historySummary['saldo_inicial'] ?? null,
            'aumentos' => $historySummary['aumentos'] ?? null,
            'disminuciones' => $historySummary['disminuciones'] ?? null,
            'saldo_final' => $historySummary['saldo_final'] ?? null,
            'variacion_abs' => $historySummary['variacion_abs'] ?? null,
            'componentes' => $historyComponents,
          ];
        }
      } elseif ($selectedModule === 'flujo_caja') {
        $flujoCajaReport = $this->buildCashFlowReport(
          $balanceRepository,
          $cuentasRepository,
          $selectedAreaId,
          $selectedYear,
          $selectedCompareYear,
          $selectedQuarter,
          $selectedIncomeProfile,
          $selectedMonth,
          $flowCriticalThresholdPct,
          $flowCompareMode
        );
      } elseif ($selectedModule === 'indicadores') {
        $balanceReport = $balanceRepository->comparativeByYear($selectedYear, $selectedCompareYear, 500, $selectedAreaId, [
          'income_profile' => $selectedIncomeProfile,
          'source_month_override_year' => $selectedMonth,
          'source_month_override_compare_year' => $selectedMonth,
        ]);
        if ($selectedAreaId > 0) {
          $endMonth = max(1, min(12, $selectedMonth));
          for ($month = 1; $month <= $endMonth; $month++) {
            $balanceMonthlyRows[] = [
              'mes' => $month,
              'actual' => $balanceRepository->monthlySnapshotValues($selectedAreaId, $selectedYear, $month, true, $selectedIncomeProfile),
              'comparar' => $balanceRepository->monthlySnapshotValues($selectedAreaId, $selectedCompareYear, $month, true, $selectedIncomeProfile),
            ];
          }
        }
        $resultadoReport = $this->buildResultadoReport(
          $cuentasRepository,
          $selectedAreaId,
          $selectedYear,
          $selectedQuarter,
          $selectedIncomeProfile,
          $selectedMonth
        );
        $resultadoReportComparar = $this->buildResultadoReport(
          $cuentasRepository,
          $selectedAreaId,
          $selectedCompareYear,
          $selectedQuarter,
          $selectedIncomeProfile,
          $selectedMonth
        );
        $indicadoresService = new IndicadoresFinancierosService(new IndicadoresFinancierosRepository($db));
        if ($selectedAreaId > 0) {

        }
        $indicadoresReport = $indicadoresService->buildIndicatorsReport(
          $selectedAreaId,
          $selectedYear,
          'resultado',
          '',
          $selectedIncomeProfile,
          $selectedCollectionAreaId
        );
        $indicadoresCompareReport = $indicadoresService->buildIndicatorsReport(
          $selectedAreaId,
          $selectedCompareYear,
          'resultado',
          '',
          $selectedIncomeProfile,
          $selectedCollectionAreaId
        );
        $roeService=new \App\Services\RoePeriodService();
        foreach (['current'=>$selectedYear,'compare'=>$selectedCompareYear] as $roeTarget=>$roeYear) {
          $roeProfit=$roeTarget==='current'?$resultadoReport:$resultadoReportComparar;
          $roeAccounts=[];
          foreach(['ING_OP'=>[['41'],1],'ING_NO_OP'=>[['42'],1],'EGRESOS_OP'=>[['51','52','6'],-1],'GASTOS_NO_OP'=>[['53'],-1],'IMP_GANAN'=>[['54'],-1]] as $bucket=>$definition){
            [$prefixes,$sign]=$definition;
            if($bucket==='IMP_GANAN' && ($roeProfit['summary']['impuesto_source']??'')==='59')$prefixes=['59'];
            $byMonth=$cuentasRepository->monthlyByAux($selectedAreaId,$roeYear,$prefixes,4000,true,$selectedIncomeProfile,'resultado');
            foreach($byMonth as $m=>$accountRows){if($m>$selectedMonth)continue;foreach($accountRows as$a){$key=$bucket.'|'.$a['cuenta_aux'];
              if(!isset($roeAccounts[$key]))$roeAccounts[$key]=['bucket'=>$bucket,'code'=>(string)$a['cuenta_aux'],'name'=>(string)$a['nombre'],'sign'=>$sign,'value'=>0.0];
              $roeAccounts[$key]['value']+=(float)$a['resultado'];}}
          }
          $roeCut=$roeService->build($roeYear,$selectedMonth,$balanceRepository->equityMonthlyCuts($selectedAreaId,$roeYear,$selectedIncomeProfile),(array)($roeProfit['monthly_rows']??[]),array_values($roeAccounts));
          if($roeTarget==='current')$indicadoresReport=$roeService->apply($indicadoresReport,$roeCut);
          else $indicadoresCompareReport=$roeService->apply($indicadoresCompareReport,$roeCut);
        }
        // Un solo lote real para cinco años: sin cargar reportes completos adicionales.
        $periodSources=(new \App\Repositories\IndicatorPeriodSourceRepository($db))->read($selectedAreaId,$selectedYear-4,$selectedYear,$selectedIncomeProfile);
        // Los cierres anuales existentes aportan solo diciembre, nunca otros meses.
        foreach(range($selectedYear-4,$selectedYear-1)as$annualYear){
          $hasMonthlyBalance=false;foreach($periodSources[$annualYear][12]??[]as$account)if(in_array(substr($account['code'],0,1),['1','2','3'],true))$hasMonthlyBalance=true;
          if($hasMonthlyBalance)continue;
          $annualCut=$balanceRepository->chartSnapshot($selectedAreaId,$annualYear,12,$selectedIncomeProfile,true);
          if(($annualCut['source']??'')!=='anual')continue;
          foreach($annualCut['values']??[]as$code=>$value)$periodSources[$annualYear][12][(string)$code]=(new \App\Services\BalanceMatrixService())->sourceAccount((string)$code,(float)$value,$annualCut['matrix_rules']??[],'Cuenta '.$code.' · cierre anual');
        }
        if($selectedCompareYear!==$selectedYear-1){
          $selectedCompareYear=$selectedYear-1;
        }
        $periodService=new \App\Services\IndicatorPeriodService();
        $periodConfig=(array)($indicadoresReport['period_config']??[]);
        $periodRows=(array)($indicadoresReport['rows']??[]);
        $periodCodes=array_fill_keys(array_column($periodRows,'codigo'),true);
        foreach(['ROI'=>'C_GANANCIA_NETA / C_INVERSION_TOTAL * 100','ROIC'=>'NOPAT / C_INVERSION_TOTAL * 100']as$code=>$formula){
          if(!isset($periodCodes[$code]))$periodRows[]=['codigo'=>$code,'nombre'=>$code,'categoria'=>'Rentabilidad','unidad'=>'%','formula'=>$formula];
        }
        $periodHistory=[];
        $periodCollections=[];$tenantFinancialBilling=[];$periodCollectionRepository=new IndicadoresFinancierosRepository($db);
        foreach(range($selectedYear-4,$selectedYear)as$historyYear){
          $historyMonth=$historyYear===$selectedYear?$selectedMonth:12;
          $periodCollections[$historyYear]=$periodCollectionRepository->monthlyCollectionBase($selectedCollectionAreaId,$historyYear);
          $tenantFinancialBilling[$historyYear]=$selectedCollectionAreaId===$selectedAreaId?$periodCollections[$historyYear]:$periodCollectionRepository->monthlyCollectionBase($selectedAreaId,$historyYear);
          $periodHistory[$historyYear]=$periodService->build($periodRows,$periodConfig,$periodSources,$historyYear,$historyMonth,$historyYear===$selectedYear,$tenantFinancialBilling[$historyYear]);
          $periodHistory[$historyYear]+=$periodService->collections($periodCollections[$historyYear],$historyYear,$historyMonth);
        }
        $currentPeriods=$periodHistory[$selectedYear];
        $previousPeriods=$periodService->build($periodRows,$periodConfig,$periodSources,$selectedYear-1,$selectedMonth,true,$tenantFinancialBilling[$selectedYear-1]);
        $previousPeriods+=$periodService->collections($periodCollections[$selectedYear-1],$selectedYear-1,$selectedMonth);
        $indicadoresReport=$periodService->apply($indicadoresReport,$currentPeriods);
        $indicadoresCompareReport=$periodService->apply($indicadoresCompareReport,$previousPeriods);
        $indicadoresReport['period_history']=$periodHistory;
        $indicadoresReport=$indicadoresService->refreshPeriodAnalysis($indicadoresReport,$selectedMonth,$selectedIncomeProfile);
        $indicadoresAnalysis = (array)($indicadoresReport['analysis'] ?? []);
      }
    } catch (Throwable $e) {
      $errors[] = $e->getMessage();
    }

    if (!headers_sent()) {
      header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
      header('Pragma: no-cache');
    }

    $buildStamp = 'EF-GLOBAL-20260408-2';
    $moduleTitles = [
      'balance' => 'Estado de situacion financiera',
      'resultado' => 'Estado de resultados comparativo',
      'patrimonio' => 'Estado de cambios en el patrimonio',
      'flujo_caja' => 'Estado de flujo de caja',
      'dividendos' => 'Distribución de utilidades — simulador',
      'notas' => 'Notas a los estados financieros',
      'indicadores' => 'Analisis de indicadores financieros',
    ];
    $title = (string)($moduleTitles[$selectedModule] ?? 'Estados financieros y notas');
    $viewPath = dirname(__DIR__) . '/Views/finanzas/estados_financieros/index.php';
    try {
      require $viewPath;
    } catch (Throwable $e) {
      if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=UTF-8');
      }
      // Mostrar detalle tecnico siempre en pantalla para facilitar soporte.
      $debug = true;
      $safeMessage = htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
      $safeFile = htmlspecialchars((string)$e->getFile(), ENT_QUOTES, 'UTF-8');
      $safeLine = (int)$e->getLine();
      echo '<!doctype html><html lang="es"><head><meta charset="utf-8"><title>Error EF</title>'
        . '<meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<style>body{font-family:Arial,sans-serif;padding:24px;background:#f8f9fa;color:#222}.card{max-width:960px;margin:0 auto;background:#fff;border:1px solid #ddd;border-radius:8px;padding:18px}.muted{color:#666}.code{font-family:Consolas,monospace;background:#f1f3f5;padding:2px 6px;border-radius:4px}</style>'
        . '</head><body><div class="card"><h1 style="margin-top:0">Error interno en Estados Financieros</h1>'
        . '<p class="muted">La vista no pudo renderizarse. Detalle tecnico visible en pantalla.</p>';
      if ($debug) {
        echo '<p><strong>Mensaje:</strong> <span class="code">' . $safeMessage . '</span></p>'
          . '<p><strong>Archivo:</strong> <span class="code">' . $safeFile . '</span></p>'
          . '<p><strong>Linea:</strong> <span class="code">' . $safeLine . '</span></p>';
      }
      echo '</div></body></html>';
    }
  }

  private function createAutomaticDraftNotes(
    EstadosFinancierosNotasRepository $notasRepository,
    \mysqli $db,
    int $areaId,
    int $year,
    int $quarter,
    int $compareYear,
    string $incomeProfile,
    array $existingNotes
  ): array {
    if ($areaId <= 0 || $year <= 0 || $quarter < 1 || $quarter > 4) {
      return ['created' => 0];
    }

    $created = 0;
    $existingKey = [];
    foreach ($existingNotes as $note) {
      $type = strtolower(trim((string)($note['tipo'] ?? 'general')));
      $title = strtolower(trim((string)($note['titulo'] ?? '')));
      if ($type !== '' && $title !== '') {
        $existingKey[$type . '|' . $title] = true;
      }
    }

    $ensureNote = function (string $type, string $title, string $detail, string $source, int $order) use (&$created, &$existingKey, $notasRepository, $areaId, $year, $quarter): void {
      $key = strtolower(trim($type)) . '|' . strtolower(trim($title));
      if (isset($existingKey[$key])) {
        return;
      }
      $noteId = $notasRepository->create($areaId, $year, $quarter, $type, $title, $detail, $source, $order);
      if ($noteId > 0) {
        $existingKey[$key] = true;
        $created++;
      }
    };

    $balanceRepository = new BalanceIndicadoresRepository($db);
    $balanceRepository->ensureSchema();
    $balanceReport = $balanceRepository->comparativeByYear($year, $compareYear, 500, $areaId, [
      'income_profile' => $incomeProfile,
    ]);
    $structuredRows = (array)($balanceReport['structured_rows'] ?? []);
    $rootRows = array_values(array_filter(
      $structuredRows,
      static fn(array $row): bool => (int)($row['nivel'] ?? 0) === 1
    ));
    usort($rootRows, static function (array $a, array $b): int {
      return abs((float)($b['variacion_absoluta'] ?? 0.0)) <=> abs((float)($a['variacion_absoluta'] ?? 0.0));
    });
    $rootRows = array_slice($rootRows, 0, 2);
    $order = 100;
    foreach ($rootRows as $row) {
      $name = trim((string)($row['nombre'] ?? 'Grupo'));
      $variation = (float)($row['variacion_absoluta'] ?? 0.0);
      if (abs($variation) < 0.01) {
        continue;
      }
      $yearValue = (float)($row['total_year'] ?? 0.0);
      $compareValue = (float)($row['total_compare_year'] ?? 0.0);
      $variationPct = $row['variacion_relativa_pct'] ?? null;
      $detail = 'Se detecta variacion relevante en ' . $name
        . ' [Variables: {{GRUPO_BALANCE}}, {{ANIO_ACTUAL}}, {{ANIO_COMPARAR}}, {{VALOR_ACTUAL}}, {{VALOR_COMPARAR}}, {{VARIACION_ABS}}, {{VARIACION_PCT}}]: '
        . number_format($yearValue, 2, ',', '.')
        . ' vs ' . number_format($compareValue, 2, ',', '.')
        . ' frente al anio ' . $compareYear
        . '. Cambio absoluto: ' . number_format($variation, 2, ',', '.')
        . ($variationPct !== null ? ' (' . number_format((float)$variationPct, 2, ',', '.') . '%).' : '.')
        . ' Validar reclasificaciones y movimientos no recurrentes.';
      $ensureNote('balance', 'Borrador automatico balance - ' . $name, $detail, 'Borrador auto (balance comparativo)', $order);
      $order += 10;
    }

    $resultadoReport = $this->buildResultadoReport(new CuentasResumenRepository($db), $areaId, $year, $quarter, $incomeProfile);
    $resultadoSummary = (array)($resultadoReport['summary'] ?? []);
    $utilidadOper = (array)($resultadoSummary['utilidad_operacional'] ?? []);
    $uoPres = (float)($utilidadOper['quarter_presupuesto'] ?? 0.0);
    $uoRes = (float)($utilidadOper['quarter_resultado'] ?? 0.0);
    $uoDesv = (float)($utilidadOper['quarter_desviacion'] ?? ($uoRes - $uoPres));
    if (abs($uoRes) > 0.01 || abs($uoPres) > 0.01) {
      $detail = 'Resultado operativo trimestral: presupuesto '
        . '[Variables: {{TRIMESTRE}}, {{ANIO_ACTUAL}}, {{UO_PRESUPUESTO}}, {{UO_RESULTADO}}, {{UO_DESVIACION}}] '
        . number_format($uoPres, 2, ',', '.')
        . ' vs resultado ' . number_format($uoRes, 2, ',', '.')
        . '. Desviacion: ' . number_format($uoDesv, 2, ',', '.')
        . '. Revisar principales cuentas 41/42/5/6 que explican la diferencia.';
      $ensureNote('resultado', 'Borrador automatico resultado - utilidad operacional', $detail, 'Borrador auto (estado de resultados)', 300);
    }

    $indicadoresService = new IndicadoresFinancierosService(new IndicadoresFinancierosRepository($db));
    $indicatorsReport = $indicadoresService->buildIndicatorsReport($areaId, $year, 'resultado', '', $incomeProfile);
    $analysis = (array)($indicatorsReport['analysis'] ?? []);
    $risks = isset($analysis['risks']) && is_array($analysis['risks']) ? $analysis['risks'] : [];
    $risks = array_slice($risks, 0, 2);
    $riskOrder = 400;
    foreach ($risks as $risk) {
      $riskName = trim((string)($risk['nombre'] ?? 'Indicador'));
      $riskRead = trim((string)($risk['lectura'] ?? ''));
      if ($riskName === '') {
        continue;
      }
      $detail = 'Indicador en riesgo detectado: ' . $riskName . '. '
        . '[Variables: {{INDICADOR_RIESGO}}, {{LECTURA_RIESGO}}] '
        . ($riskRead !== '' ? $riskRead . ' ' : '')
        . 'Definir plan de accion con responsable, fecha objetivo y meta de recuperacion.';
      $ensureNote('indicadores', 'Borrador automatico indicadores - ' . $riskName, $detail, 'Borrador auto (analisis de indicadores)', $riskOrder);
      $riskOrder += 10;
    }

    return ['created' => $created];
  }

  private function defaultQuarter(): int
  {
    $month = (int)date('n');
    return max(1, min(4, (int)ceil($month / 3)));
  }

  private function mergeYears(array $first, array $second): array
  {
    $map = [];
    foreach ([$first, $second] as $years) {
      foreach ($years as $year) {
        $value = (int)$year;
        if ($value > 0) {
          $map[$value] = true;
        }
      }
    }
    $result = array_keys($map);
    rsort($result, SORT_NUMERIC);
    return $result;
  }

  private function buildNotesSummary(array $notesRows, array $noteTypes): array
  {
    $summary = ['total' => count($notesRows)];
    foreach ($noteTypes as $type) {
      $summary[$type] = 0;
    }
    foreach ($notesRows as $row) {
      $type = strtolower(trim((string)($row['tipo'] ?? 'general')));
      if (!array_key_exists($type, $summary)) {
        $summary[$type] = 0;
      }
      $summary[$type]++;
    }
    return $summary;
  }

  private array $patrimonioSnapshotCache = [];

  private function patrimonioSnapshot(BalanceIndicadoresRepository $repository, int $areaId, int $year, int $month, string $profile): array
  {
    $key = implode(':', [$areaId, $year, $month, $profile]);
    return $this->patrimonioSnapshotCache[$key] ??= $repository->chartSnapshot($areaId, $year, $month, $profile, true);
  }

  private function buildPatrimonioChangesReport(
    BalanceIndicadoresRepository $balanceRepository,
    int $areaId,
    int $year,
    int $compareYear,
    string $incomeProfile = 'niif',
    ?int $cutoffMonth = null,
    int $openingMonth = 12,
    bool $includeAccountNames = false
  ): array {
    $month = max(1, min(12, $cutoffMonth ?? 12));
    $current = $this->patrimonioSnapshot($balanceRepository, $areaId, $year, $month, $incomeProfile);
    $opening = $this->patrimonioSnapshot($balanceRepository, $areaId, $compareYear, $openingMonth, $incomeProfile);
    $accountNames = [];
    if ($includeAccountNames) {
      $detail = $balanceRepository->comparativeSnapshots($current, $opening, $areaId);
      $accountNames = array_column((array)($detail['account_rows'] ?? []), 'nombre', 'cuenta_aux');
    }
    return (new \App\Services\PatrimonioReportService())->build(
      $current, $opening, $accountNames
    );
  }

  private function buildCashFlowReport(
    BalanceIndicadoresRepository $balanceRepository,
    CuentasResumenRepository $cuentasRepository,
    int $areaId,
    int $year,
    int $compareYear,
    int $quarter,
    string $incomeProfile = 'niif',
    ?int $selectedMonth = null,
    float $criticalThresholdPct = 5.0,
    string $compareMode = 'encadenado'
  ): array {
    $balanceReport = $balanceRepository->comparativeByYear($year, $compareYear, 5000, $areaId, [
      'income_profile' => $incomeProfile,
      'cash_flow_account_aliases' => true,
    ]);
    $accountRows = (array)($balanceReport['account_rows'] ?? []);
    $selectedSnapshotMonth = max(1, min(12, (int)($selectedMonth ?? 12)));
    $compareMode = in_array($compareMode, ['encadenado', 'yoy_mes', 'cierre_dic'], true) ? $compareMode : 'encadenado';
    $compareSnapshotMonth = $selectedSnapshotMonth > 1 ? ($selectedSnapshotMonth - 1) : 12;
    $compareSnapshotYear = $selectedSnapshotMonth > 1 ? $year : $compareYear;
    if ($compareMode === 'yoy_mes') {
      $compareSnapshotMonth = $selectedSnapshotMonth;
      $compareSnapshotYear = $compareYear;
    } elseif ($compareMode === 'cierre_dic') {
      $compareSnapshotMonth = 12;
      $compareSnapshotYear = $compareYear;
    }
    $monthNamesShort = [1 => 'Ene', 2 => 'Feb', 3 => 'Mar', 4 => 'Abr', 5 => 'May', 6 => 'Jun', 7 => 'Jul', 8 => 'Ago', 9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Dic'];

    $snapshotCurrent = $balanceRepository->monthlySnapshotValues($areaId, $year, $selectedSnapshotMonth, true, $incomeProfile);
    $snapshotCompare = $balanceRepository->monthlySnapshotValues($areaId, $compareSnapshotYear, $compareSnapshotMonth, true, $incomeProfile);
    $accountAliases = new CashFlowAccountAliasService();
    $snapshotCurrent = $accountAliases->normalizeSnapshot($snapshotCurrent);
    $snapshotCompare = $accountAliases->normalizeSnapshot($snapshotCompare);
    $snapshotHasMeaningfulValues = static function (array $snapshot): bool {
      foreach ($snapshot as $value) {
        if (abs((float)$value) > 0.000001) {
          return true;
        }
      }
      return false;
    };
    $snapshotCurrentHasBase = $snapshotHasMeaningfulValues((array)$snapshotCurrent);
    $snapshotCompareHasBase = $snapshotHasMeaningfulValues((array)$snapshotCompare);
    $sumCash11FromSnapshot = static function (array $snapshot): float {
      $total = 0.0;
      foreach ($snapshot as $code => $value) {
        $clean = preg_replace('/\D+/', '', (string)$code) ?? '';
        if ($clean !== '' && str_starts_with($clean, '11')) {
          $total += (float)$value;
        }
      }
      return $total;
    };
    $sumCash11FromRows = static function (array $rows, string $field): float {
      $total = 0.0;
      foreach ($rows as $row) {
        $code = preg_replace('/\D+/', '', (string)($row['cuenta_aux'] ?? '')) ?? '';
        if ($code !== '' && str_starts_with($code, '11')) {
          $total += (float)($row[$field] ?? 0.0);
        }
      }
      return $total;
    };
    $snapshotCashCurrent = $sumCash11FromSnapshot((array)$snapshotCurrent);
    $snapshotCashCompare = $sumCash11FromSnapshot((array)$snapshotCompare);
    if ($snapshotCurrent !== [] || $snapshotCompare !== []) {
      $namesByCode = [];
      $accountRowsByCode = [];
      foreach ($accountRows as $r) {
        $code = preg_replace('/\D+/', '', (string)($r['cuenta_aux'] ?? '')) ?? '';
        if ($code === '') {
          continue;
        }
        $namesByCode[$code] = trim((string)($r['nombre'] ?? ''));
        $accountRowsByCode[$code] = [
          'total_year' => (float)($r['total_year'] ?? 0.0),
          'total_compare_year' => (float)($r['total_compare_year'] ?? 0.0),
        ];
      }
      $codesMap = [];
      foreach ($accountRowsByCode as $code => $_) {
        $codesMap[$code] = true;
      }
      foreach ($snapshotCurrent as $code => $_) {
        $safe = preg_replace('/\D+/', '', (string)$code) ?? '';
        if ($safe !== '') {
          $codesMap[$safe] = true;
        }
      }
      foreach ($snapshotCompare as $code => $_) {
        $safe = preg_replace('/\D+/', '', (string)$code) ?? '';
        if ($safe !== '') {
          $codesMap[$safe] = true;
        }
      }
      $codes = array_keys($codesMap);
      sort($codes, SORT_STRING);
      $snapshotRows = [];
      foreach ($codes as $code) {
        $fallbackYear = (float)($accountRowsByCode[$code]['total_year'] ?? 0.0);
        $fallbackCompare = (float)($accountRowsByCode[$code]['total_compare_year'] ?? 0.0);
        $y = $snapshotCurrentHasBase ? (float)($snapshotCurrent[$code] ?? 0.0) : $fallbackYear;
        $c = $snapshotCompareHasBase ? (float)($snapshotCompare[$code] ?? 0.0) : $fallbackCompare;
        $name = trim((string)($namesByCode[$code] ?? ''));
        if ($name === '') {
          $name = 'Cuenta ' . $code . ' (sin nombre en catalogo)';
        }
        $snapshotRows[] = [
          'cuenta_aux' => $code,
          'nombre' => $name,
          'total_year' => $y,
          'total_compare_year' => $c,
          'variacion_absoluta' => $y - $c,
          'variacion_relativa_pct' => abs($c) > 0.000001 ? (($y - $c) / abs($c)) * 100.0 : null,
        ];
      }
      $accountRows = $snapshotRows;
      if (!$snapshotCurrentHasBase) {
        $snapshotCashCurrent = $sumCash11FromRows($accountRows, 'total_year');
      }
      if (!$snapshotCompareHasBase) {
        $snapshotCashCompare = $sumCash11FromRows($accountRows, 'total_compare_year');
      }
    }
    $resultadoReport = $this->buildResultadoReport(
      $cuentasRepository,
      $areaId,
      $year,
      $quarter,
      $incomeProfile,
      $selectedSnapshotMonth,
      false
    );
    $resultadoRows = (array)($resultadoReport['rows'] ?? []);

    $resultadoByCode = [];
    foreach ($resultadoRows as $row) {
      $code = strtoupper(trim((string)($row['codigo'] ?? '')));
      if ($code !== '') {
        $resultadoByCode[$code] = $row;
      }
    }
    $compareQuarter = max(1, min(4, (int)ceil($compareSnapshotMonth / 3)));
    $resultadoReportComparar = $this->buildResultadoReport(
      $cuentasRepository,
      $areaId,
      $compareSnapshotYear,
      $compareQuarter,
      $incomeProfile,
      $compareSnapshotMonth,
      false
    );
    $resultadoRowsComparar = (array)($resultadoReportComparar['rows'] ?? []);
    $resultadoByCodeComparar = [];
    foreach ($resultadoRowsComparar as $row) {
      $code = strtoupper(trim((string)($row['codigo'] ?? '')));
      if ($code !== '') {
        $resultadoByCodeComparar[$code] = $row;
      }
    }

    $sumByPrefixes = static function (array $rows, array $prefixes, string $field): float {
      $valueByCode = [];
      foreach ($rows as $row) {
        $aux = preg_replace('/\D+/', '', (string)($row['cuenta_aux'] ?? '')) ?? '';
        if ($aux === '') {
          continue;
        }
        $valueByCode[$aux] = (float)($row[$field] ?? 0.0);
      }
      $allCodes = array_keys($valueByCode);
      $isLeafCode = static function (string $code) use ($allCodes): bool {
        $codeStr = (string)$code;
        foreach ($allCodes as $otherCode) {
          $otherCodeStr = (string)$otherCode;
          if ($otherCodeStr !== $codeStr && strlen($otherCodeStr) > strlen($codeStr) && str_starts_with($otherCodeStr, $codeStr)) {
            return false;
          }
        }
        return true;
      };

      $total = 0.0;
      foreach ($prefixes as $prefix) {
        $cleanPrefix = preg_replace('/\D+/', '', (string)$prefix) ?? '';
        if ($cleanPrefix === '') {
          continue;
        }
        foreach ($valueByCode as $code => $value) {
          if (!$isLeafCode((string)$code)) {
            continue;
          }
          if (str_starts_with((string)$code, $cleanPrefix)) {
            $total += (float)$value;
          }
        }
      }
      return $total;
    };
    $readResultado = static function (array $rowsByCode, string $code, string $field): float {
      $row = (array)($rowsByCode[$code] ?? []);
      return (float)($row[$field] ?? 0.0);
    };
    $readResultadoFromCandidates = static function (array $rowsByCode, array $codes, string $field): float {
      foreach ($codes as $code) {
        $row = (array)($rowsByCode[(string)$code] ?? []);
        $value = (float)($row[$field] ?? 0.0);
        if (abs($value) > 0.000001) {
          return $value;
        }
      }
      return 0.0;
    };

    // Reglas canonicas unificadas para todo el flujo (calculo, auditoria e historicos).
    $flowPrefixRules = [
      'efectivo' => ['11'],
      'cxc' => ['13'],
      'inventarios' => ['14'],
      'cxp' => ['22', '23', '24', '25', '26', '28'],
      'anc' => ['15', '16', '17', '18', '19'],
      'anc_no_caja' => CashFlowFormulaService::INVESTMENT_NON_CASH_PREFIXES,
      'deuda' => ['21'],
      'oblig_prop' => ['2815'],
      'aportes' => ['31', '32'],
      'dividendos' => ['35'],
    ];
    $flowPrefixLabels = [
      'efectivo' => 'Prefijo 11',
      'cxc' => 'Prefijo 13 completo',
      'inventarios' => 'Prefijo 14',
      'cxp' => 'Prefijos 22/23/24/25/26/28 (incluye provisiones una sola vez)',
      'anc' => 'Prefijos 15/16/17/18/19',
      'anc_no_caja' => 'Prefijo 1592: depreciacion acumulada, excluida de inversion',
      'deuda' => 'Prefijo 21',
      'aportes' => 'Prefijos 31/32',
      'dividendos' => 'Prefijo 35',
    ];

    $efectivoActual = $sumByPrefixes($accountRows, $flowPrefixRules['efectivo'], 'total_year');
    $efectivoComparar = $sumByPrefixes($accountRows, $flowPrefixRules['efectivo'], 'total_compare_year');
    $variacionEfectivo = $efectivoActual - $efectivoComparar;

    $cuentasPorCobrarActual = $sumByPrefixes($accountRows, $flowPrefixRules['cxc'], 'total_year');
    $cuentasPorCobrarComparar = $sumByPrefixes($accountRows, $flowPrefixRules['cxc'], 'total_compare_year');
    $variacionCxC = $cuentasPorCobrarActual - $cuentasPorCobrarComparar;

    $inventariosActual = $sumByPrefixes($accountRows, $flowPrefixRules['inventarios'], 'total_year');
    $inventariosComparar = $sumByPrefixes($accountRows, $flowPrefixRules['inventarios'], 'total_compare_year');
    $variacionInventarios = $inventariosActual - $inventariosComparar;

    // El grupo 26 se incluye una sola vez en el ajuste operativo de CxP y provisiones.
    $cuentasPorPagarActual = $sumByPrefixes($accountRows, $flowPrefixRules['cxp'], 'total_year');
    $cuentasPorPagarComparar = $sumByPrefixes($accountRows, $flowPrefixRules['cxp'], 'total_compare_year');
    $variacionCxP = $cuentasPorPagarActual - $cuentasPorPagarComparar;

    // Regla unificada: inversion se mide por variacion prefijos 15-19.
    $activosNoCorrienteActual = $sumByPrefixes($accountRows, $flowPrefixRules['anc'], 'total_year');
    $activosNoCorrienteComparar = $sumByPrefixes($accountRows, $flowPrefixRules['anc'], 'total_compare_year');
    $variacionActivosNoCorriente = $activosNoCorrienteActual - $activosNoCorrienteComparar;
    $activosNoCajaActual = $sumByPrefixes($accountRows, $flowPrefixRules['anc_no_caja'], 'total_year');
    $activosNoCajaComparar = $sumByPrefixes($accountRows, $flowPrefixRules['anc_no_caja'], 'total_compare_year');
    $variacionActivosNoCaja = $activosNoCajaActual - $activosNoCajaComparar;

    // Regla unificada: deuda financiera se toma por prefijo 21.
    $deudaFinancieraActual = $sumByPrefixes($accountRows, $flowPrefixRules['deuda'], 'total_year');
    $deudaFinancieraComparar = $sumByPrefixes($accountRows, $flowPrefixRules['deuda'], 'total_compare_year');
    $variacionDeudaFinanciera = $deudaFinancieraActual - $deudaFinancieraComparar;
    $obligacionesPropietariosActual = $sumByPrefixes($accountRows, $flowPrefixRules['oblig_prop'], 'total_year');
    $obligacionesPropietariosComparar = $sumByPrefixes($accountRows, $flowPrefixRules['oblig_prop'], 'total_compare_year');
    $variacionObligacionesPropietarios = $obligacionesPropietariosActual - $obligacionesPropietariosComparar;

    $aportesCapitalActual = $sumByPrefixes($accountRows, $flowPrefixRules['aportes'], 'total_year');
    $aportesCapitalComparar = $sumByPrefixes($accountRows, $flowPrefixRules['aportes'], 'total_compare_year');
    $variacionAportesCapital = $aportesCapitalActual - $aportesCapitalComparar;

    $dividendosDeclaradosActual = $sumByPrefixes($accountRows, $flowPrefixRules['dividendos'], 'total_year');
    $dividendosDeclaradosComparar = $sumByPrefixes($accountRows, $flowPrefixRules['dividendos'], 'total_compare_year');
    $variacionDividendosDeclarados = $dividendosDeclaradosActual - $dividendosDeclaradosComparar;

    $allCodesInFlow = [];
    foreach ($accountRows as $row) {
      $code = preg_replace('/\D+/', '', (string)($row['cuenta_aux'] ?? '')) ?? '';
      if ($code !== '') {
        $allCodesInFlow[$code] = true;
      }
    }
    $isLeafCode = static function (string $code) use ($allCodesInFlow): bool {
      foreach ($allCodesInFlow as $otherCode => $_) {
        if ($otherCode !== $code && strlen((string)$otherCode) > strlen($code) && str_starts_with((string)$otherCode, $code)) {
          return false;
        }
      }
      return true;
    };
    $buildBreakdownByPrefixes = static function (array $rows, array $prefixes) use ($isLeafCode): array {
      $validPrefixes = [];
      foreach ($prefixes as $prefix) {
        $cleanPrefix = preg_replace('/\D+/', '', (string)$prefix) ?? '';
        if ($cleanPrefix !== '') {
          $validPrefixes[$cleanPrefix] = true;
        }
      }
      $out = [];
      foreach ($rows as $row) {
        $code = preg_replace('/\D+/', '', (string)($row['cuenta_aux'] ?? '')) ?? '';
        if ($code === '' || !$isLeafCode($code)) {
          continue;
        }
        $match = false;
        foreach ($validPrefixes as $prefix => $_) {
          if (str_starts_with($code, (string)$prefix)) {
            $match = true;
            break;
          }
        }
        if (!$match) {
          continue;
        }
        $actual = (float)($row['total_year'] ?? 0.0);
        $comparar = (float)($row['total_compare_year'] ?? 0.0);
        $out[] = [
          'cuenta_aux' => $code,
          'nombre' => trim((string)($row['nombre'] ?? '')),
          'saldo_actual' => $actual,
          'saldo_comparar' => $comparar,
          'variacion' => $actual - $comparar,
        ];
      }
      usort($out, static function (array $a, array $b): int {
        return strcmp((string)($a['cuenta_aux'] ?? ''), (string)($b['cuenta_aux'] ?? ''));
      });
      return $out;
    };
    $sumBreakdown = static function (array $rows, string $field): float {
      $total = 0.0;
      foreach ($rows as $row) {
        $total += (float)($row[$field] ?? 0.0);
      }
      return $total;
    };

    $cxcBreakdownRows = $buildBreakdownByPrefixes($accountRows, $flowPrefixRules['cxc']);
    $inventariosBreakdownRows = $buildBreakdownByPrefixes($accountRows, $flowPrefixRules['inventarios']);
    $activosNoCorrBreakdownRows = $buildBreakdownByPrefixes($accountRows, $flowPrefixRules['anc']);
    $activosNoCajaBreakdownRows = $buildBreakdownByPrefixes($accountRows, $flowPrefixRules['anc_no_caja']);
    $inversionBreakdownRows = array_values(array_filter($activosNoCorrBreakdownRows, static function (array $row) use ($flowPrefixRules): bool {
      foreach ($flowPrefixRules['anc_no_caja'] as $prefix) {
        if (str_starts_with((string)$row['cuenta_aux'], $prefix)) return false;
      }
      return true;
    }));
    $deudaFinBreakdownRows = $buildBreakdownByPrefixes($accountRows, $flowPrefixRules['deuda']);
    $aportesBreakdownRows = $buildBreakdownByPrefixes($accountRows, $flowPrefixRules['aportes']);
    $dividendosBreakdownRows = $buildBreakdownByPrefixes($accountRows, $flowPrefixRules['dividendos']);
    $efectivoBreakdownRows = $buildBreakdownByPrefixes($accountRows, $flowPrefixRules['efectivo']);
    $cxpBreakdownRows = $buildBreakdownByPrefixes($accountRows, $flowPrefixRules['cxp']);

    $variacionesAuditoria = [
      [
        'codigo' => 'VAR_EFECTIVO',
        'factor' => 'Variacion real de efectivo (11)',
        'criterio' => $flowPrefixLabels['efectivo'],
        'saldo_actual' => $efectivoActual,
        'saldo_comparar' => $efectivoComparar,
        'variacion' => $variacionEfectivo,
        'rows' => $efectivoBreakdownRows,
      ],
      [
        'codigo' => 'VAR_CXC',
        'factor' => 'Variacion CxC (13)',
        'criterio' => $flowPrefixLabels['cxc'],
        'saldo_actual' => $cuentasPorCobrarActual,
        'saldo_comparar' => $cuentasPorCobrarComparar,
        'variacion' => $variacionCxC,
        'rows' => $cxcBreakdownRows,
      ],
      [
        'codigo' => 'VAR_INVT',
        'factor' => 'Variacion inventarios (14)',
        'criterio' => $flowPrefixLabels['inventarios'],
        'saldo_actual' => $inventariosActual,
        'saldo_comparar' => $inventariosComparar,
        'variacion' => $variacionInventarios,
        'rows' => $inventariosBreakdownRows,
      ],
      [
        'codigo' => 'VAR_CXP',
        'factor' => 'Variacion CxP y provisiones (incluye grupo 26)',
        'criterio' => $flowPrefixLabels['cxp'],
        'saldo_actual' => $cuentasPorPagarActual,
        'saldo_comparar' => $cuentasPorPagarComparar,
        'variacion' => $variacionCxP,
        'rows' => $cxpBreakdownRows,
      ],
      [
        'codigo' => 'VAR_ANC',
        'factor' => 'Variacion activos no corrientes',
        'criterio' => $flowPrefixLabels['anc'],
        'saldo_actual' => $activosNoCorrienteActual,
        'saldo_comparar' => $activosNoCorrienteComparar,
        'variacion' => $variacionActivosNoCorriente,
        'rows' => $activosNoCorrBreakdownRows,
      ],
      [
        'codigo' => 'VAR_ANC_NO_CAJA',
        'factor' => 'Depreciacion acumulada excluida de inversion',
        'criterio' => $flowPrefixLabels['anc_no_caja'],
        'saldo_actual' => $activosNoCajaActual,
        'saldo_comparar' => $activosNoCajaComparar,
        'variacion' => $variacionActivosNoCaja,
        'rows' => $activosNoCajaBreakdownRows,
      ],
      [
        'codigo' => 'VAR_BASE_INVERSION',
        'factor' => 'Variacion base de inversion estimada (sin 1592)',
        'criterio' => 'Grupos 15-19 excepto 1592; flujo estimado = menos esta variacion. No acredita pagos ni cobros.',
        'saldo_actual' => $activosNoCorrienteActual - $activosNoCajaActual,
        'saldo_comparar' => $activosNoCorrienteComparar - $activosNoCajaComparar,
        'variacion' => $variacionActivosNoCorriente - $variacionActivosNoCaja,
        'rows' => $inversionBreakdownRows,
      ],
      [
        'codigo' => 'VAR_DEUDA',
        'factor' => 'Variacion deuda financiera',
        'criterio' => $flowPrefixLabels['deuda'],
        'saldo_actual' => $deudaFinancieraActual,
        'saldo_comparar' => $deudaFinancieraComparar,
        'variacion' => $variacionDeudaFinanciera,
        'rows' => $deudaFinBreakdownRows,
      ],
      [
        'codigo' => 'VAR_APORTES',
        'factor' => 'Variacion aportes capital',
        'criterio' => $flowPrefixLabels['aportes'],
        'saldo_actual' => $aportesCapitalActual,
        'saldo_comparar' => $aportesCapitalComparar,
        'variacion' => $variacionAportesCapital,
        'rows' => $aportesBreakdownRows,
      ],
      [
        'codigo' => 'VAR_DIV',
        'factor' => 'Variacion dividendos declarados',
        'criterio' => $flowPrefixLabels['dividendos'],
        'saldo_actual' => $dividendosDeclaradosActual,
        'saldo_comparar' => $dividendosDeclaradosComparar,
        'variacion' => $variacionDividendosDeclarados,
        'rows' => $dividendosBreakdownRows,
      ],
    ];

    $resultadoFlowField = $compareMode === 'cierre_dic' ? 'acum_resultado' : 'quarter_resultado';
    $monthlyRowByMonth = static function (array $report, int $month): array {
      $monthSafe = max(1, min(12, $month));
      foreach ((array)($report['monthly_rows'] ?? []) as $row) {
        if ((int)($row['mes'] ?? 0) === $monthSafe) {
          return (array)$row;
        }
      }
      return [];
    };
    $actualMonthlyRow = $monthlyRowByMonth($resultadoReport, $selectedSnapshotMonth);
    $compareMonthlyRow = $monthlyRowByMonth($resultadoReportComparar, $compareSnapshotMonth);
    $ingresosOperacionalesMes = (float)($actualMonthlyRow['resultado_ing_oper'] ?? 0.0);
    $ingresosOperacionalesAcumulados = $readResultado($resultadoByCode, 'ING_OP', 'acum_resultado');
    $ingresosOperacionales = $compareMode === 'cierre_dic'
      ? $ingresosOperacionalesAcumulados
      : $ingresosOperacionalesMes;
    $ingresosNoOperacionales = $compareMode === 'cierre_dic'
      ? $readResultado($resultadoByCode, 'ING_NO_OP', $resultadoFlowField)
      : (float)($actualMonthlyRow['resultado_ing_no_oper'] ?? 0.0);
    $egresosOperacionales = $compareMode === 'cierre_dic'
      ? $readResultado($resultadoByCode, 'EGRESOS_OP', $resultadoFlowField)
      : (float)($actualMonthlyRow['resultado_egresos_oper'] ?? 0.0);
    $gastosNoOperacionales = $compareMode === 'cierre_dic'
      ? $readResultado($resultadoByCode, 'GASTOS_NO_OP', $resultadoFlowField)
      : (float)($actualMonthlyRow['resultado_gastos_no_oper'] ?? 0.0);
    $depreciacionAnual = $compareMode === 'cierre_dic'
      ? $readResultado($resultadoByCode, 'DEP_ANUAL', $resultadoFlowField)
      : (float)($actualMonthlyRow['resultado_depreciacion'] ?? 0.0);
    $impuestoRenta = $compareMode === 'cierre_dic'
      ? $readResultado($resultadoByCode, 'IMP_GANAN', $resultadoFlowField)
      : (float)($actualMonthlyRow['resultado_impuesto'] ?? 0.0);
    $utilidadAntesImpuestosBase = $readResultadoFromCandidates($resultadoByCode, ['UTIL_ANTES_IMP', 'UTIL_OP', 'EPYG_UTIL_ANTES_IMP'], $resultadoFlowField);
    // Conservar el impuesto registrado, incluido cero. No inferir un pago al 35 %.
    $impuestoFallback35 = false;
    $utilidadNeta = $compareMode === 'cierre_dic'
      ? $readResultadoFromCandidates($resultadoByCode, ['UTIL_NETA', 'EPYG_UTIL_NETA', 'UTIL_ANTES_IMP', 'UTIL_OP'], $resultadoFlowField)
      : (float)($actualMonthlyRow['resultado_total'] ?? 0.0);
    $utilidadNetaComparar = $compareMode === 'cierre_dic'
      ? $readResultadoFromCandidates($resultadoByCodeComparar, ['UTIL_NETA', 'EPYG_UTIL_NETA', 'UTIL_ANTES_IMP', 'UTIL_OP'], $resultadoFlowField)
      : (float)($compareMonthlyRow['resultado_total'] ?? 0.0);
    $depreciacionAnualComparar = $compareMode === 'cierre_dic'
      ? $readResultado($resultadoByCodeComparar, 'DEP_ANUAL', $resultadoFlowField)
      : (float)($compareMonthlyRow['resultado_depreciacion'] ?? 0.0);

    // Metodo directo (aproximado): convierte devengo a caja con capital de trabajo.
    $cobrosClientes = ($ingresosOperacionales + $ingresosNoOperacionales) - $variacionCxC;
    $pagosOperacion = CashFlowFormulaService::estimatedOperatingPayments(
      $egresosOperacionales, $gastosNoOperacionales, $depreciacionAnual,
      $variacionInventarios, $variacionCxP
    );
    $pagosImpuesto = $impuestoRenta;
    $flujoOperacionDirecto = $cobrosClientes - $pagosOperacion - $pagosImpuesto;

    // Metodo indirecto: utilidad neta + no caja +/- capital de trabajo operativo.
    $flujoOperacionIndirecto = $utilidadNeta
      + $depreciacionAnual
      - $variacionCxC
      - $variacionInventarios
      + $variacionCxP;

    // Estimacion: invertir el cambio y excluir 1592; no equivale a pagos comprobados.
    $flujoInversion = CashFlowFormulaService::estimatedInvestment($variacionActivosNoCorriente, $variacionActivosNoCaja);
    $capexEstimado = max(0.0, -$flujoInversion);
    $desinversionEstimado = max(0.0, $flujoInversion);

    // Financiacion: deuda financiera + aportes de capital - dividendos decretados (aprox).
    $salidaDividendos = max(0.0, $variacionDividendosDeclarados);
    // Politica vigente del modulo: clase 28 se incorpora a CxP operativa (capital de trabajo).
    // Por eso no se trata como deuda de financiacion en este flujo.
    $flujoFinanciacion = $variacionDeudaFinanciera
      + $variacionAportesCapital
      - $salidaDividendos;

    $flujoNetoDirecto = $flujoOperacionDirecto + $flujoInversion + $flujoFinanciacion;
    $flujoNetoIndirecto = $flujoOperacionIndirecto + $flujoInversion + $flujoFinanciacion;

    $conciliacionDirecta = $variacionEfectivo - $flujoNetoDirecto;
    $conciliacionIndirecta = $variacionEfectivo - $flujoNetoIndirecto;
    $maxConciliacion = max(abs($conciliacionDirecta), abs($conciliacionIndirecta));
    $baseConciliacion = max(1.0, abs($variacionEfectivo));
    $conciliacionPct = ($maxConciliacion / $baseConciliacion) * 100.0;
    $conciliacionDirectaPct = (abs($conciliacionDirecta) / $baseConciliacion) * 100.0;
    $conciliacionIndirectaPct = (abs($conciliacionIndirecta) / $baseConciliacion) * 100.0;
    $flujoOperacionMasFinanciacion = $flujoOperacionIndirecto + $flujoFinanciacion;
    $inversionRequerida = max(0.0, abs(min(0.0, $flujoInversion)));
    $coberturaInversionPct = $inversionRequerida > 0.000001
      ? ($flujoOperacionMasFinanciacion / $inversionRequerida) * 100.0
      : null;
    $brechaInversion = max(0.0, $inversionRequerida - max(0.0, $flujoOperacionMasFinanciacion));
    $cajaLibrePostInversion = $flujoOperacionIndirecto + $flujoInversion;
    $necesidadFinanciamiento = max(0.0, -$cajaLibrePostInversion);

    $estadoConciliacion = 'REVISAR';
    $estadoConciliacionDetalle = 'Hay una diferencia pendiente. Revisar fuentes, capital de trabajo y partidas sin efectivo; no ajustar saldos ni patrimonio para forzar el resultado.';
    if ($maxConciliacion <= 0.01) {
      $estadoConciliacion = 'CUADRADO';
      $estadoConciliacionDetalle = 'La variacion de efectivo coincide con los flujos calculados.';
    } elseif ($conciliacionPct <= 10.0) {
      $estadoConciliacion = 'PARCIAL';
      $estadoConciliacionDetalle = 'La diferencia sigue pendiente de explicar, aunque su porcentaje sea menor. El flujo no esta conciliado.';
    }

    $rowsDirecto = [
      ['linea' => 'Cobros de clientes y otros ingresos', 'valor' => $cobrosClientes],
      ['linea' => 'Pagos operativos (costos y gastos sin depreciacion; estimados)', 'valor' => -$pagosOperacion],
      ['linea' => 'Pagos de impuesto de renta (referencia contable; pago sin verificar)', 'valor' => -$pagosImpuesto],
      ['linea' => 'Flujo neto de operacion (metodo directo)', 'valor' => $flujoOperacionDirecto, 'strong' => true],
      ['linea' => 'Uso estimado por aumento de activos (15-19 sin 1592)', 'valor' => -$capexEstimado],
      ['linea' => 'Recuperacion estimada por disminucion de activos (15-19 sin 1592)', 'valor' => $desinversionEstimado],
      ['linea' => 'Flujo neto de inversion', 'valor' => $flujoInversion, 'strong' => true],
      ['linea' => 'Variacion deuda financiera', 'valor' => $variacionDeudaFinanciera],
      ['linea' => 'Aportes de capital / socios', 'valor' => $variacionAportesCapital],
      ['linea' => 'Dividendos decretados (estimado salida)', 'valor' => -$salidaDividendos],
      ['linea' => 'Flujo neto de financiacion', 'valor' => $flujoFinanciacion, 'strong' => true],
      ['linea' => 'Flujo neto del periodo', 'valor' => $flujoNetoDirecto, 'strong' => true],
      ['linea' => 'Variacion real de efectivo (segun balance)', 'valor' => $variacionEfectivo],
      ['linea' => 'Diferencia de conciliacion', 'valor' => $conciliacionDirecta],
    ];

    $rowsIndirecto = [
      ['linea' => 'Utilidad neta del periodo', 'valor' => $utilidadNeta],
      ['linea' => 'Mas: depreciacion y partidas no caja', 'valor' => $depreciacionAnual],
      ['linea' => 'Menos/(mas) variacion cuentas por cobrar', 'valor' => -$variacionCxC],
      ['linea' => 'Menos/(mas) variacion inventarios', 'valor' => -$variacionInventarios],
      ['linea' => 'Mas/(menos) variacion cuentas por pagar (22/23/24/25/26/28)', 'valor' => $variacionCxP],
      ['linea' => 'Flujo neto de operacion (metodo indirecto)', 'valor' => $flujoOperacionIndirecto, 'strong' => true],
      ['linea' => 'Flujo neto de inversion', 'valor' => $flujoInversion, 'strong' => true],
      ['linea' => 'Flujo neto de financiacion', 'valor' => $flujoFinanciacion, 'strong' => true],
      ['linea' => 'Flujo neto del periodo', 'valor' => $flujoNetoIndirecto, 'strong' => true],
      ['linea' => 'Variacion real de efectivo (segun balance)', 'valor' => $variacionEfectivo],
      ['linea' => 'Diferencia de conciliacion', 'valor' => $conciliacionIndirecta],
    ];

    $sources = [
      ['fuente' => 'Balance (prefijos 11, 13, 14, 15-19, 21, 22/23/24/25/26/28, 31-35)', 'detalle' => 'Saldos de los cortes comparados. CxP y provisiones incluyen el grupo 26 una sola vez. Inversion estimada = -(variacion 15-19 - variacion 1592); se excluye depreciacion acumulada. Otros movimientos sin efectivo y pagos deben verificarse.'],
      ['fuente' => 'Estado de resultados (ING_OP, ING_NO_OP, EGRESOS_OP, DEP_ANUAL, IMP_GANAN, UTIL_NETA)', 'detalle' => 'Tabla cuentas_resumen agregada por corte mensual y acumulado.'],
      ['fuente' => 'Regla de conciliacion', 'detalle' => 'Flujo neto calculado vs variacion real de efectivo (clase 11).'],
    ];

    $flowFromInputs = static function (
      array $balanceRows,
      array $resultadoRowsInput,
      string $actualField,
      string $compareField
    ) use ($compareMode, $flowPrefixRules): array {
      $sumByPrefixesLocal = static function (array $rows, array $prefixes, string $field): float {
        $valueByCode = [];
        foreach ($rows as $row) {
          $aux = preg_replace('/\D+/', '', (string)($row['cuenta_aux'] ?? '')) ?? '';
          if ($aux === '') {
            continue;
          }
          $valueByCode[$aux] = (float)($row[$field] ?? 0.0);
        }
        $allCodes = array_keys($valueByCode);
        $isLeafCode = static function (string $code) use ($allCodes): bool {
          $codeStr = (string)$code;
          foreach ($allCodes as $otherCode) {
            $otherCodeStr = (string)$otherCode;
            if ($otherCodeStr !== $codeStr && strlen($otherCodeStr) > strlen($codeStr) && str_starts_with($otherCodeStr, $codeStr)) {
              return false;
            }
          }
          return true;
        };
        $total = 0.0;
        foreach ($prefixes as $prefix) {
          $cleanPrefix = preg_replace('/\D+/', '', (string)$prefix) ?? '';
          if ($cleanPrefix === '') {
            continue;
          }
          foreach ($valueByCode as $code => $value) {
            if (!$isLeafCode((string)$code)) {
              continue;
            }
            if (str_starts_with((string)$code, $cleanPrefix)) {
              $total += (float)$value;
            }
          }
        }
        return $total;
      };
      $rowsByCode = [];
      foreach ($resultadoRowsInput as $row) {
        $code = strtoupper(trim((string)($row['codigo'] ?? '')));
        if ($code !== '') {
          $rowsByCode[$code] = $row;
        }
      }
      $read = static function (array $rowsByCodeInner, string $code, string $field): float {
        $row = (array)($rowsByCodeInner[$code] ?? []);
        return (float)($row[$field] ?? 0.0);
      };
      $readCandidates = static function (array $rowsByCodeInner, array $codes, string $field): float {
        foreach ($codes as $code) {
          $row = (array)($rowsByCodeInner[(string)$code] ?? []);
          $value = (float)($row[$field] ?? 0.0);
          if (abs($value) > 0.000001) {
            return $value;
          }
        }
        return 0.0;
      };
      $efectivoActualL = $sumByPrefixesLocal($balanceRows, $flowPrefixRules['efectivo'], $actualField);
      $efectivoCompararL = $sumByPrefixesLocal($balanceRows, $flowPrefixRules['efectivo'], $compareField);
      $variacionEfectivoL = $efectivoActualL - $efectivoCompararL;
      $variacionCxCL = $sumByPrefixesLocal($balanceRows, $flowPrefixRules['cxc'], $actualField) - $sumByPrefixesLocal($balanceRows, $flowPrefixRules['cxc'], $compareField);
      $variacionInventariosL = $sumByPrefixesLocal($balanceRows, $flowPrefixRules['inventarios'], $actualField) - $sumByPrefixesLocal($balanceRows, $flowPrefixRules['inventarios'], $compareField);
      $cuentasPorPagarActualL = $sumByPrefixesLocal($balanceRows, $flowPrefixRules['cxp'], $actualField);
      $cuentasPorPagarCompararL = $sumByPrefixesLocal($balanceRows, $flowPrefixRules['cxp'], $compareField);
      $variacionCxPL = $cuentasPorPagarActualL - $cuentasPorPagarCompararL;

      $activosNoCorrActualL = $sumByPrefixesLocal($balanceRows, $flowPrefixRules['anc'], $actualField);
      $activosNoCorrCompararL = $sumByPrefixesLocal($balanceRows, $flowPrefixRules['anc'], $compareField);
      $variacionActivosNoCorrL = $activosNoCorrActualL - $activosNoCorrCompararL;
      $variacionActivosNoCajaL = $sumByPrefixesLocal($balanceRows, $flowPrefixRules['anc_no_caja'], $actualField)
        - $sumByPrefixesLocal($balanceRows, $flowPrefixRules['anc_no_caja'], $compareField);

      $deudaFinActualL = $sumByPrefixesLocal($balanceRows, $flowPrefixRules['deuda'], $actualField);
      $deudaFinCompararL = $sumByPrefixesLocal($balanceRows, $flowPrefixRules['deuda'], $compareField);
      $variacionDeudaFinL = $deudaFinActualL - $deudaFinCompararL;
      $variacionAportesCapitalL = $sumByPrefixesLocal($balanceRows, $flowPrefixRules['aportes'], $actualField) - $sumByPrefixesLocal($balanceRows, $flowPrefixRules['aportes'], $compareField);
      $variacionDividendosL = $sumByPrefixesLocal($balanceRows, $flowPrefixRules['dividendos'], $actualField) - $sumByPrefixesLocal($balanceRows, $flowPrefixRules['dividendos'], $compareField);

      $resultadoFieldLocal = $compareMode === 'cierre_dic' ? 'acum_resultado' : 'quarter_resultado';
      $ingOpL = $read($rowsByCode, 'ING_OP', $resultadoFieldLocal);
      $ingNoOpL = $read($rowsByCode, 'ING_NO_OP', $resultadoFieldLocal);
      $egOpL = $read($rowsByCode, 'EGRESOS_OP', $resultadoFieldLocal);
      $egNoOpL = $read($rowsByCode, 'GASTOS_NO_OP', $resultadoFieldLocal);
      $depL = $read($rowsByCode, 'DEP_ANUAL', $resultadoFieldLocal);
      $impL = $read($rowsByCode, 'IMP_GANAN', $resultadoFieldLocal);
      $utilNetaL = $readCandidates($rowsByCode, ['UTIL_NETA', 'EPYG_UTIL_NETA', 'UTIL_ANTES_IMP', 'UTIL_OP'], $resultadoFieldLocal);

      $cobrosClientesL = ($ingOpL + $ingNoOpL) - $variacionCxCL;
      $pagosOperacionL = CashFlowFormulaService::estimatedOperatingPayments(
        $egOpL, $egNoOpL, $depL, $variacionInventariosL, $variacionCxPL
      );
      $flujoOperacionDirectoL = $cobrosClientesL - $pagosOperacionL - $impL;
      $flujoOperacionIndirectoL = $utilNetaL + $depL - $variacionCxCL - $variacionInventariosL + $variacionCxPL;
      $flujoInversionL = CashFlowFormulaService::estimatedInvestment($variacionActivosNoCorrL, $variacionActivosNoCajaL);
      $salidaDividendosL = max(0.0, $variacionDividendosL);
      $flujoFinanciacionL = $variacionDeudaFinL + $variacionAportesCapitalL - $salidaDividendosL;
      $flujoNetoDirectoL = $flujoOperacionDirectoL + $flujoInversionL + $flujoFinanciacionL;
      $flujoNetoIndirectoL = $flujoOperacionIndirectoL + $flujoInversionL + $flujoFinanciacionL;
      $concDirectaL = $variacionEfectivoL - $flujoNetoDirectoL;
      $concIndirectaL = $variacionEfectivoL - $flujoNetoIndirectoL;
      $maxConcL = max(abs($concDirectaL), abs($concIndirectaL));
      $baseConcL = max(1.0, abs($variacionEfectivoL));
      $concPctL = ($maxConcL / $baseConcL) * 100.0;
      $concDirectaPctL = (abs($concDirectaL) / $baseConcL) * 100.0;
      $concIndirectaPctL = (abs($concIndirectaL) / $baseConcL) * 100.0;
      $flujoOperacionMasFinanciacionL = $flujoOperacionIndirectoL + $flujoFinanciacionL;
      $inversionRequeridaL = max(0.0, abs(min(0.0, $flujoInversionL)));
      $coberturaInversionPctL = $inversionRequeridaL > 0.000001
        ? ($flujoOperacionMasFinanciacionL / $inversionRequeridaL) * 100.0
        : null;
      $cajaLibrePostInversionL = $flujoOperacionIndirectoL + $flujoInversionL;
      $necesidadFinanciamientoL = max(0.0, -$cajaLibrePostInversionL);
      $estadoL = 'REVISAR';
      if ($maxConcL <= 0.01) {
        $estadoL = 'CUADRADO';
      } elseif ($concPctL <= 10.0) {
        $estadoL = 'PARCIAL';
      }

      return [
        'flujo_operacion_directo' => $flujoOperacionDirectoL,
        'flujo_operacion_indirecto' => $flujoOperacionIndirectoL,
        'flujo_inversion' => $flujoInversionL,
        'flujo_financiacion' => $flujoFinanciacionL,
        'variacion_efectivo' => $variacionEfectivoL,
        'conciliacion_directa' => $concDirectaL,
        'conciliacion_indirecta' => $concIndirectaL,
        'conciliacion_max_pct' => $concPctL,
        'conciliacion_directa_pct' => $concDirectaPctL,
        'conciliacion_indirecta_pct' => $concIndirectaPctL,
        'estado_conciliacion' => $estadoL,
        'variacion_cxc' => $variacionCxCL,
        'variacion_inventarios' => $variacionInventariosL,
        'variacion_cxp' => $variacionCxPL,
        'variacion_activos_no_corrientes' => $variacionActivosNoCorrL,
        'variacion_activos_no_caja' => $variacionActivosNoCajaL,
        'variacion_base_inversion' => $variacionActivosNoCorrL - $variacionActivosNoCajaL,
        'variacion_deuda_financiera' => $variacionDeudaFinL,
        'variacion_aportes_capital' => $variacionAportesCapitalL,
        'variacion_dividendos_declarados' => $variacionDividendosL,
        'caja_libre_post_inversion' => $cajaLibrePostInversionL,
        'necesidad_financiamiento' => $necesidadFinanciamientoL,
        'operacion_mas_financiacion' => $flujoOperacionMasFinanciacionL,
        'inversion_requerida' => $inversionRequeridaL,
        'cobertura_inversion_pct' => $coberturaInversionPctL,
      ];
    };

    $buildComparativeRowsFromMaps = static function (array $currentValues, array $compareValues) use ($accountAliases): array {
      $currentValues = $accountAliases->normalizeSnapshot($currentValues);
      $compareValues = $accountAliases->normalizeSnapshot($compareValues);
      $codesMap = [];
      foreach ($currentValues as $code => $_) {
        $safe = preg_replace('/\D+/', '', (string)$code) ?? '';
        if ($safe !== '') {
          $codesMap[$safe] = true;
        }
      }
      foreach ($compareValues as $code => $_) {
        $safe = preg_replace('/\D+/', '', (string)$code) ?? '';
        if ($safe !== '') {
          $codesMap[$safe] = true;
        }
      }
      $codes = array_keys($codesMap);
      sort($codes, SORT_STRING);
      $rows = [];
      foreach ($codes as $code) {
        $rows[] = [
          'cuenta_aux' => $code,
          'total_year' => (float)($currentValues[$code] ?? 0.0),
          'total_compare_year' => (float)($compareValues[$code] ?? 0.0),
        ];
      }
      return $rows;
    };

    $monthlyHistory = [];
    for ($m = 1; $m <= 12; $m++) {
      $q = max(1, min(4, (int)ceil($m / 3)));
      $currentMonthlyValues = $balanceRepository->monthlySnapshotValues($areaId, $year, $m, true, $incomeProfile);
      if ($compareMode === 'yoy_mes') {
        $compareMonthlyValues = $balanceRepository->monthlySnapshotValues($areaId, $compareYear, $m, true, $incomeProfile);
      } elseif ($compareMode === 'cierre_dic') {
        $compareMonthlyValues = $balanceRepository->monthlySnapshotValues($areaId, $compareYear, 12, true, $incomeProfile);
      } else {
        $prevMonth = $m - 1;
        if ($prevMonth >= 1) {
          $compareMonthlyValues = $balanceRepository->monthlySnapshotValues($areaId, $year, $prevMonth, true, $incomeProfile);
        } else {
          $compareMonthlyValues = $balanceRepository->monthlySnapshotValues($areaId, $compareYear, 12, true, $incomeProfile);
        }
      }
      $balanceMonthlyRows = $buildComparativeRowsFromMaps(
        (array)$currentMonthlyValues,
        (array)$compareMonthlyValues
      );
      $resultadoMonthly = $this->buildResultadoReport($cuentasRepository, $areaId, $year, $q, $incomeProfile, $m, false);
      $flowMonthly = $flowFromInputs(
        $balanceMonthlyRows,
        (array)($resultadoMonthly['rows'] ?? []),
        'total_year',
        'total_compare_year'
      );
      $monthlyHistory[] = array_merge(['mes' => $m], $flowMonthly);
    }

    $yearlyHistory = [];
    $trendProfitMonths = [];
    $yearStart = max(2020, $year - 6);
    for ($y = $yearStart; $y <= $year; $y++) {
      $prevY = max(1900, $y - 1);
      $balanceYearly = $balanceRepository->comparativeByYear($y, $prevY, 5000, $areaId, [
        'income_profile' => $incomeProfile,
        'cash_flow_account_aliases' => true,
      ]);
      $resultadoYearly = $this->buildResultadoReport($cuentasRepository, $areaId, $y, 4, $incomeProfile, 12, false);
      $trendProfitMonths[$y] = (array)($resultadoYearly['monthly_rows'] ?? []);
      $flowYearly = $flowFromInputs(
        (array)($balanceYearly['account_rows'] ?? []),
        (array)($resultadoYearly['rows'] ?? []),
        'total_year',
        'total_compare_year'
      );
      $yearlyHistory[] = array_merge(['anio' => $y], $flowYearly);
    }

    // Nuevas tendencias comparables: saldos reales, sin presupuestos ni ceros de reemplazo.
    // Se reutilizan los PYG consultados para el histórico; una sola lectura adicional de balances.
    $trendSnapshots = $balanceRepository->cashFlowTrendSnapshots($areaId, max(1900, $year - 5), $year, $incomeProfile);
    $trendAnalysis = (new \App\Services\CashFlowTrendService())->build($trendSnapshots, $trendProfitMonths, $year, $selectedSnapshotMonth);

    $collectImpactRows = static function (
      array $rows,
      array $prefixes,
      string $componente,
      string $regla,
      callable $impactFn
    ): array {
      $out = [];
      $allCodes = [];
      foreach ($rows as $row) {
        $codeRaw = preg_replace('/\D+/', '', (string)($row['cuenta_aux'] ?? '')) ?? '';
        if ($codeRaw !== '') {
          $allCodes[$codeRaw] = true;
        }
      }
      $allCodeList = array_keys($allCodes);
      $validPrefixes = [];
      foreach ($prefixes as $prefix) {
        $cleanPrefix = preg_replace('/\D+/', '', (string)$prefix) ?? '';
        if ($cleanPrefix !== '') {
          $validPrefixes[$cleanPrefix] = true;
        }
      }
      foreach ($rows as $row) {
        $code = preg_replace('/\D+/', '', (string)($row['cuenta_aux'] ?? '')) ?? '';
        if ($code === '') {
          continue;
        }
        $isParentCode = false;
        foreach ($allCodeList as $otherCode) {
          $otherCodeStr = (string)$otherCode;
          if ($otherCodeStr !== $code && strlen($otherCodeStr) > strlen($code) && str_starts_with($otherCodeStr, $code)) {
            $isParentCode = true;
            break;
          }
        }
        if ($isParentCode) {
          continue;
        }
        $match = false;
        foreach ($validPrefixes as $prefix => $_) {
          if (str_starts_with($code, (string)$prefix)) {
            $match = true;
            break;
          }
        }
        if (!$match) {
          continue;
        }
        $actual = (float)($row['total_year'] ?? 0.0);
        $comparar = (float)($row['total_compare_year'] ?? 0.0);
        $variacion = $actual - $comparar;
        $impacto = (float)$impactFn($variacion);
        $out[] = [
          'componente' => $componente,
          'cuenta' => $code,
          'nombre' => trim((string)($row['nombre'] ?? '')),
          'saldo_actual' => $actual,
          'saldo_comparar' => $comparar,
          'variacion' => $variacion,
          'impacto_caja' => $impacto,
          'regla' => $regla,
        ];
      }
      return $out;
    };

    $impactRows = [];
    $impactRows = array_merge($impactRows, $collectImpactRows(
      $accountRows,
      ['13'],
      'Operacion - Capital de trabajo (CxC)',
      'Impacto caja = - variacion de la cuenta.',
      static fn(float $v): float => -$v
    ));
    $impactRows = array_merge($impactRows, $collectImpactRows(
      $accountRows,
      $flowPrefixRules['cxp'],
      'Operacion - CxP y provisiones (incluye grupo 26)',
      'Impacto caja = + variacion de la cuenta.',
      static fn(float $v): float => $v
    ));
    $investmentImpactRows = $collectImpactRows(
      $accountRows,
      ['15', '16', '17', '18', '19'],
      'Inversion (activos no corrientes)',
      'Estimacion: -variacion, excluye 1592; pagos pendientes de verificar.',
      static fn(float $v): float => -$v
    );
    $investmentImpactRows = array_values(array_filter($investmentImpactRows, static function (array $row) use ($flowPrefixRules): bool {
      foreach ($flowPrefixRules['anc_no_caja'] as $prefix) {
        if (str_starts_with((string)$row['cuenta'], $prefix)) return false;
      }
      return true;
    }));
    $impactRows = array_merge($impactRows, $investmentImpactRows);
    $impactRows = array_merge($impactRows, $collectImpactRows(
      $accountRows,
      ['21'],
      'Financiacion (deuda)',
      'Impacto caja = + variacion de la cuenta.',
      static fn(float $v): float => $v
    ));
    $impactRows = array_merge($impactRows, $collectImpactRows(
      $accountRows,
      ['31', '32'],
      'Financiacion (aportes)',
      'Impacto caja = + variacion de la cuenta.',
      static fn(float $v): float => $v
    ));
    $impactRows = array_merge($impactRows, $collectImpactRows(
      $accountRows,
      ['35'],
      'Financiacion (dividendos)',
      'Impacto caja = - max(0, variacion de la cuenta).',
      static fn(float $v): float => -max(0.0, $v)
    ));
    usort($impactRows, static function (array $a, array $b): int {
      $ia = (float)($a['impacto_caja'] ?? 0.0);
      $ib = (float)($b['impacto_caja'] ?? 0.0);
      return $ia <=> $ib;
    });
    $impactoNegativoTotalTodasCuentas = 0.0;
    foreach ($impactRows as $rowImpact) {
      $impactoVal = (float)($rowImpact['impacto_caja'] ?? 0.0);
      if ($impactoVal < 0.0) {
        $impactoNegativoTotalTodasCuentas += $impactoVal;
      }
    }
    $topCuentasDrenaje = array_values(array_slice(array_filter(
      $impactRows,
      static fn(array $row): bool => ((float)($row['impacto_caja'] ?? 0.0)) < 0.0
    ), 0, 12));
    $impactoNegativoMostradoTop = 0.0;
    foreach ($topCuentasDrenaje as $rowImpactTop) {
      $impactoNegativoMostradoTop += (float)($rowImpactTop['impacto_caja'] ?? 0.0);
    }
    $baseIngresosUmbral = max(1.0, abs($ingresosOperacionales));
    $umbralCriticoPct = max(1.0, min(20.0, $criticalThresholdPct));
    $umbralCriticoValor = $baseIngresosUmbral * ($umbralCriticoPct / 100.0);
    $buildAccionCuenta = static function (array $row): string {
      $comp = strtoupper(trim((string)($row['componente'] ?? '')));
      if (str_contains($comp, 'CXC')) {
        return 'Activar plan de cobranza: priorizar vencidos, acuerdos de pago y freno a ventas sin recaudo.';
      }
      if (str_contains($comp, 'CXP')) {
        return 'Renegociar plazos con proveedores para sostener caja sin romper continuidad operativa.';
      }
      if (str_contains($comp, 'INVERSION')) {
        return 'Pausar CAPEX no esencial y liberar caja para operacion hasta normalizar liquidez.';
      }
      if (str_contains($comp, 'DEUDA')) {
        return 'Reperfilar deuda (plazo/tasa) y asegurar que nuevo cupo no aumente presion de caja mensual.';
      }
      if (str_contains($comp, 'DIVIDENDOS')) {
        return 'Revisar politica de distribucion y diferir salidas hasta recuperar caja libre positiva.';
      }
      if (str_contains($comp, 'APORTES')) {
        return 'Gestionar inyeccion de capital para cubrir brecha temporal de liquidez.';
      }
      return 'Revisar la cuenta en detalle y definir plan de contencion de caja inmediato.';
    };
    $cuentasCriticas = [];
    foreach (array_slice($topCuentasDrenaje, 0, 3) as $row) {
      $impactoAbs = abs((float)($row['impacto_caja'] ?? 0.0));
      $pesoPct = ($impactoAbs / $baseIngresosUmbral) * 100.0;
      $semaforo = $impactoAbs >= $umbralCriticoValor ? 'ROJO' : 'AMARILLO';
      $cuentasCriticas[] = array_merge($row, [
        'peso_ingresos_pct' => $pesoPct,
        'semaforo' => $semaforo,
        'accion_sugerida' => $buildAccionCuenta((array)$row),
      ]);
    }

    // Un desglose del PYG por familia, solo para el corte consultado (no por cada histórico).
    $pygTrace = [];
    foreach (['ING_OP'=>['41'], 'ING_NO_OP'=>['42'], 'EGRESOS_OP'=>['51','52','6'],
      'GASTOS_NO_OP'=>['53'], 'DEP_ANUAL'=>['5160'], 'IMP_GANAN'=>['54']] as $traceCode=>$prefixes) {
      $byMonth = $cuentasRepository->monthlyByAux($areaId,$year,$prefixes,1000,true,$incomeProfile,'resultado');
      $detail = [];
      foreach ($byMonth as $traceMonth=>$traceRows) {
        if ((int)$traceMonth > $selectedSnapshotMonth || ($compareMode !== 'cierre_dic' && (int)$traceMonth !== $selectedSnapshotMonth)) continue;
        foreach ($traceRows as $traceRow) {
          $aux = (string)$traceRow['cuenta_aux'];
          if (!isset($detail[$aux])) $detail[$aux] = ['cuenta_aux'=>$aux,'nombre'=>(string)$traceRow['nombre'],'resultado'=>0.0];
          $detail[$aux]['resultado'] += (float)$traceRow['resultado'];
        }
      }
      ksort($detail,SORT_STRING);
      $pygTrace[$traceCode] = ['total'=>(float)($resultadoByCode[$traceCode][$resultadoFlowField]??0.0),'rows'=>array_values($detail)];
    }

    $flujoDrivers = [
      [
        'factor' => 'Capital de trabajo: cuentas por cobrar (13)',
        'impacto_caja' => -$variacionCxC,
        'detalle' => 'Regla: impacto = - variacion CxC.',
      ],
      [
        'factor' => 'Capital de trabajo: cuentas por pagar (22/23/24/25/26/28)',
        'impacto_caja' => $variacionCxP,
        'detalle' => 'Regla: impacto = + variacion CxP.',
      ],
      [
        'factor' => 'Inversion neta en activos no corrientes (15-19)',
        'impacto_caja' => $flujoInversion,
        'detalle' => 'Regla: flujo de inversion del periodo.',
      ],
      [
        'factor' => 'Deuda financiera (21)',
        'impacto_caja' => $variacionDeudaFinanciera,
        'detalle' => 'Regla: variacion deuda financiera.',
      ],
      [
        'factor' => 'Aportes de capital (31/32)',
        'impacto_caja' => $variacionAportesCapital,
        'detalle' => 'Regla: variacion aportes de capital.',
      ],
      [
        'factor' => 'Dividendos declarados (35)',
        'impacto_caja' => -$salidaDividendos,
        'detalle' => 'Regla: salida de caja por dividendos decretados.',
      ],
    ];
    usort($flujoDrivers, static function (array $a, array $b): int {
      $ia = (float)($a['impacto_caja'] ?? 0.0);
      $ib = (float)($b['impacto_caja'] ?? 0.0);
      return $ia <=> $ib;
    });
    $topDrenajes = array_values(array_filter(
      array_slice($flujoDrivers, 0, 5),
      static fn(array $row): bool => ((float)($row['impacto_caja'] ?? 0.0)) < 0.0
    ));
    $driverPrincipal = $topDrenajes !== [] ? (array)$topDrenajes[0] : [];
    $alertaEjecutiva = $topDrenajes === []
      ? 'No se detectan drenajes principales en rojo para este corte; revisar conciliacion para validar calidad del dato.'
      : 'Principal drenaje de caja: ' . (string)($driverPrincipal['factor'] ?? 'factor no identificado')
        . ' (' . number_format((float)($driverPrincipal['impacto_caja'] ?? 0.0), 0, ',', '.') . ').';

    return [
      'summary' => [
        'year' => $year,
        'compare_year' => $compareYear,
        'quarter' => $quarter,
        'utilidad_neta_usada' => $utilidadNeta,
        'utilidad_neta_comparar_usada' => $utilidadNetaComparar,
        'depreciacion_usada' => $depreciacionAnual,
        'depreciacion_comparar_usada' => $depreciacionAnualComparar,
        'impuesto_usado' => $impuestoRenta,
        'impuesto_fallback_35' => $impuestoFallback35,
        'pago_impuesto_verificado' => false,
        'directo_pagos_sin_depreciacion' => true,
        'directo_gastos_no_operacionales' => $gastosNoOperacionales,
        'control_balance_actual' => $sumByPrefixes($accountRows, ['1'], 'total_year') - $sumByPrefixes($accountRows, ['2'], 'total_year') - $sumByPrefixes($accountRows, ['3'], 'total_year'),
        'control_balance_comparar' => $sumByPrefixes($accountRows, ['1'], 'total_compare_year') - $sumByPrefixes($accountRows, ['2'], 'total_compare_year') - $sumByPrefixes($accountRows, ['3'], 'total_compare_year'),
        'diferencia_patrimonio_resultado' => $sumByPrefixes($accountRows, ['3'], 'total_year') - $sumByPrefixes($accountRows, ['3'], 'total_compare_year') - $utilidadNeta,
        'diferencia_depreciacion_fuentes' => -$variacionActivosNoCaja - $depreciacionAnual,
        'impuesto_base_fallback' => $utilidadAntesImpuestosBase,
        'efectivo_inicial' => $efectivoComparar,
        'efectivo_final' => $efectivoActual,
        'variacion_efectivo' => $variacionEfectivo,
        'flujo_operacion_directo' => $flujoOperacionDirecto,
        'flujo_operacion_indirecto' => $flujoOperacionIndirecto,
        'flujo_inversion' => $flujoInversion,
        'flujo_financiacion' => $flujoFinanciacion,
        'flujo_neto_directo' => $flujoNetoDirecto,
        'flujo_neto_indirecto' => $flujoNetoIndirecto,
        'conciliacion_directa' => $conciliacionDirecta,
        'conciliacion_indirecta' => $conciliacionIndirecta,
        'conciliacion_max_pct' => $conciliacionPct,
        'conciliacion_directa_pct' => $conciliacionDirectaPct,
        'conciliacion_indirecta_pct' => $conciliacionIndirectaPct,
        'estado_conciliacion' => $estadoConciliacion,
        'estado_conciliacion_detalle' => $estadoConciliacionDetalle,
        'cobertura_inversion_pct' => $coberturaInversionPct,
        'brecha_inversion' => $brechaInversion,
        'caja_libre_post_inversion' => $cajaLibrePostInversion,
        'necesidad_financiamiento' => $necesidadFinanciamiento,
        'operacion_mas_financiacion' => $flujoOperacionMasFinanciacion,
        'inversion_requerida' => $inversionRequerida,
        'directo_cuadra' => abs($conciliacionDirecta) <= 0.01,
        'indirecto_cuadra' => abs($conciliacionIndirecta) <= 0.01,
        'alerta_ejecutiva' => $alertaEjecutiva,
        'periodo_actual_label' => (string)(($monthNamesShort[$selectedSnapshotMonth] ?? 'Mes') . ' ' . $year),
        'periodo_comparar_label' => (string)(($monthNamesShort[$compareSnapshotMonth] ?? 'Mes') . ' ' . $compareSnapshotYear),
        'periodo_actual_cash11' => $snapshotCashCurrent,
        'periodo_comparar_cash11' => $snapshotCashCompare,
        'periodo_comparar_cash11_has_base' => abs($snapshotCashCompare) > 0.000001,
        'compare_mode' => $compareMode,
        'compare_mode_label' => $compareMode === 'yoy_mes'
          ? 'Mes a mes (mismo mes ano anterior)'
          : ($compareMode === 'cierre_dic' ? 'Acumulado anual (cierre Dic vs Dic)' : 'Mes a mes (encadenado mensual)'),
        'ingresos_operacionales_base' => $ingresosOperacionales,
        'ingresos_operacionales_base_mes' => $ingresosOperacionalesMes,
        'ingresos_operacionales_base_acumulado' => $ingresosOperacionalesAcumulados,
        'ingresos_operacionales_codigo_fuente' => 'ING_OP',
        'ingresos_operacionales_cuenta_fuente' => 'Clase 41 - ingresos operacionales (estado de resultados)',
        'umbral_critico_valor' => $umbralCriticoValor,
        'umbral_critico_base_label' => $compareMode === 'cierre_dic'
          ? ('Ingresos operacionales acumulados a ' . (string)($monthNamesShort[$selectedSnapshotMonth] ?? 'Mes') . ' ' . $year)
          : ('Ingresos operacionales del mes ' . (string)($monthNamesShort[$selectedSnapshotMonth] ?? 'Mes') . ' ' . $year),
      ],
      'pyg_trace' => $pygTrace,
      'directo_rows' => $rowsDirecto,
      'indirecto_rows' => $rowsIndirecto,
      'sources' => $sources,
      'metrics' => [
        'efectivo_saldo_actual' => $efectivoActual,
        'efectivo_saldo_comparar' => $efectivoComparar,
        'variacion_cxc' => $variacionCxC,
        'cxc_saldo_actual' => $cuentasPorCobrarActual,
        'cxc_saldo_comparar' => $cuentasPorCobrarComparar,
        'variacion_inventarios' => $variacionInventarios,
        'inventarios_saldo_actual' => $inventariosActual,
        'inventarios_saldo_comparar' => $inventariosComparar,
        'variacion_cxp' => $variacionCxP,
        'cxp_saldo_actual' => $cuentasPorPagarActual,
        'cxp_saldo_comparar' => $cuentasPorPagarComparar,
        'variacion_activos_no_corrientes' => $variacionActivosNoCorriente,
        'variacion_activos_no_caja' => $variacionActivosNoCaja,
        'variacion_base_inversion' => $variacionActivosNoCorriente - $variacionActivosNoCaja,
        'anc_saldo_actual' => $activosNoCorrienteActual,
        'anc_saldo_comparar' => $activosNoCorrienteComparar,
        'variacion_deuda_financiera' => $variacionDeudaFinanciera,
        'deuda_saldo_actual' => $deudaFinancieraActual,
        'deuda_saldo_comparar' => $deudaFinancieraComparar,
        'variacion_obligaciones_propietarios' => $variacionObligacionesPropietarios,
        'oblig_prop_saldo_actual' => $obligacionesPropietariosActual,
        'oblig_prop_saldo_comparar' => $obligacionesPropietariosComparar,
        'variacion_aportes_capital' => $variacionAportesCapital,
        'aportes_saldo_actual' => $aportesCapitalActual,
        'aportes_saldo_comparar' => $aportesCapitalComparar,
        'variacion_dividendos_declarados' => $variacionDividendosDeclarados,
        'dividendos_saldo_actual' => $dividendosDeclaradosActual,
        'dividendos_saldo_comparar' => $dividendosDeclaradosComparar,
      ],
      'top_drenajes' => $topDrenajes,
      'top_cuentas_drenaje' => $topCuentasDrenaje,
      'top_cuentas_impacto_negativo_mostrado' => $impactoNegativoMostradoTop,
      'top_cuentas_impacto_negativo_total' => $impactoNegativoTotalTodasCuentas,
      'cuentas_criticas' => $cuentasCriticas,
      'umbral_critico_pct' => $umbralCriticoPct,
      'monthly_history' => $monthlyHistory,
      'yearly_history' => $yearlyHistory,
      'trend_analysis' => $trendAnalysis,
      'selected_month' => $selectedMonth,
      'cxc_breakdown' => [
        'rows' => $cxcBreakdownRows,
        'saldo_actual' => $cuentasPorCobrarActual,
        'saldo_comparar' => $cuentasPorCobrarComparar,
        'variacion' => $variacionCxC,
      ],
      'variaciones_auditoria' => $variacionesAuditoria,
    ];
  }

  private function buildResultadoReport(
    CuentasResumenRepository $repository,
    int $areaId,
    int $year,
    int $quarter,
    string $incomeProfile = 'niif',
    ?int $cutoffMonth = null,
    bool $includeDetails = true
  ): array
  {
    $incomeProfile = strtolower(trim($incomeProfile)) === 'gerencial' ? 'gerencial' : 'niif';
    $monthly41 = $repository->monthlyTotals($areaId, $year, ['41'], true, $incomeProfile);
    $monthly42 = $repository->monthlyTotals($areaId, $year, ['42'], true, $incomeProfile);
    // Gastos operacionales: priorizar clases 51/52 para evitar mezclar 53/54.
    $monthly5 = $repository->monthlyTotals($areaId, $year, ['51', '52'], true, $incomeProfile);
    $monthly6Leaf = $repository->monthlyTotals($areaId, $year, ['6'], true, $incomeProfile);
    $monthly6All = $repository->monthlyTotals($areaId, $year, ['6'], false, $incomeProfile);
    $monthly6 = $monthly6Leaf;
    $monthly53 = $repository->monthlyTotals($areaId, $year, ['53'], true, $incomeProfile);
    $monthly5160 = $repository->monthlyTotals($areaId, $year, ['5160'], true, $incomeProfile);
    $monthly5305 = $repository->monthlyTotals($areaId, $year, ['5305'], true, $incomeProfile);
    $monthly4295 = $repository->monthlyTotals($areaId, $year, ['4295'], true, $incomeProfile);
    $monthly54Leaf = $repository->monthlyTotals($areaId, $year, ['54'], true, $incomeProfile);
    $monthly54All = $repository->monthlyTotals($areaId, $year, ['54'], false, $incomeProfile);
    $monthly54 = $monthly54Leaf;

    [$monthStart, $monthEnd] = $this->quarterRange($quarter);
    if ($cutoffMonth !== null) {
      $monthEnd = max(1, min(12, $cutoffMonth));
      // En modo mensual, el corte "quarter_*" se interpreta como el mes exacto
      // para evitar arrastres trimestrales en flujo y conciliaciones.
      $monthStart = $monthEnd;
      $quarter = max(1, min(4, (int)ceil($monthEnd / 3)));
    }
    $monthLabels = [
      1 => 'Ene',
      2 => 'Feb',
      3 => 'Mar',
      4 => 'Abr',
      5 => 'May',
      6 => 'Jun',
      7 => 'Jul',
      8 => 'Ago',
      9 => 'Sep',
      10 => 'Oct',
      11 => 'Nov',
      12 => 'Dic',
    ];

    $sumRange = static function (array $monthly, int $start, int $end, string $field): float {
      $total = 0.0;
      for ($month = $start; $month <= $end; $month++) {
        $row = (array)($monthly[$month] ?? ['presupuesto' => 0.0, 'resultado' => 0.0]);
        $total += (float)($row[$field] ?? 0.0);
      }
      return $total;
    };

    $buildBucket = static function (array $monthly) use ($sumRange, $monthEnd): array {
      // Politica mensual unificada: la columna quarter_* representa el mes de corte exacto.
      $pQuarter = $sumRange($monthly, $monthEnd, $monthEnd, 'presupuesto');
      $rQuarter = $sumRange($monthly, $monthEnd, $monthEnd, 'resultado');
      $pAccum = $sumRange($monthly, 1, $monthEnd, 'presupuesto');
      $rAccum = $sumRange($monthly, 1, $monthEnd, 'resultado');
      $pYear = $sumRange($monthly, 1, 12, 'presupuesto');
      $rYear = $sumRange($monthly, 1, 12, 'resultado');
      return [
        'quarter_presupuesto' => $pQuarter,
        'quarter_resultado' => $rQuarter,
        'quarter_desviacion' => $rQuarter - $pQuarter,
        'acum_presupuesto' => $pAccum,
        'acum_resultado' => $rAccum,
        'acum_desviacion' => $rAccum - $pAccum,
        'year_presupuesto' => $pYear,
        'year_resultado' => $rYear,
        'year_desviacion' => $rYear - $pYear,
      ];
    };

    $sumBuckets = static function (array $left, array $right): array {
      return [
        'quarter_presupuesto' => (float)($left['quarter_presupuesto'] ?? 0.0) + (float)($right['quarter_presupuesto'] ?? 0.0),
        'quarter_resultado' => (float)($left['quarter_resultado'] ?? 0.0) + (float)($right['quarter_resultado'] ?? 0.0),
        'quarter_desviacion' => (float)($left['quarter_desviacion'] ?? 0.0) + (float)($right['quarter_desviacion'] ?? 0.0),
        'acum_presupuesto' => (float)($left['acum_presupuesto'] ?? 0.0) + (float)($right['acum_presupuesto'] ?? 0.0),
        'acum_resultado' => (float)($left['acum_resultado'] ?? 0.0) + (float)($right['acum_resultado'] ?? 0.0),
        'acum_desviacion' => (float)($left['acum_desviacion'] ?? 0.0) + (float)($right['acum_desviacion'] ?? 0.0),
        'year_presupuesto' => (float)($left['year_presupuesto'] ?? 0.0) + (float)($right['year_presupuesto'] ?? 0.0),
        'year_resultado' => (float)($left['year_resultado'] ?? 0.0) + (float)($right['year_resultado'] ?? 0.0),
        'year_desviacion' => (float)($left['year_desviacion'] ?? 0.0) + (float)($right['year_desviacion'] ?? 0.0),
      ];
    };
    $withVariationPct = static function (array $bucket): array {
      $calcPct = static function (float $desviacion, float $presupuesto): ?float {
        return abs($presupuesto) > 0.000001 ? (($desviacion / abs($presupuesto)) * 100.0) : null;
      };
      $bucket['quarter_variacion_pct'] = $calcPct((float)($bucket['quarter_desviacion'] ?? 0.0), (float)($bucket['quarter_presupuesto'] ?? 0.0));
      $bucket['acum_variacion_pct'] = $calcPct((float)($bucket['acum_desviacion'] ?? 0.0), (float)($bucket['acum_presupuesto'] ?? 0.0));
      $bucket['year_variacion_pct'] = $calcPct((float)($bucket['year_desviacion'] ?? 0.0), (float)($bucket['year_presupuesto'] ?? 0.0));
      return $bucket;
    };

    $hasMovement = static function (array $bucket): bool {
      $amount = abs((float)($bucket['year_presupuesto'] ?? 0.0))
        + abs((float)($bucket['year_resultado'] ?? 0.0))
        + abs((float)($bucket['acum_presupuesto'] ?? 0.0))
        + abs((float)($bucket['acum_resultado'] ?? 0.0));
      return $amount > 0.009;
    };
    $hasResultadoMovement = static function (array $bucket): bool {
      $amount = abs((float)($bucket['year_resultado'] ?? 0.0))
        + abs((float)($bucket['acum_resultado'] ?? 0.0))
        + abs((float)($bucket['quarter_resultado'] ?? 0.0));
      return $amount > 0.009;
    };
    $hasPresupuestoMovement = static function (array $bucket): bool {
      $amount = abs((float)($bucket['year_presupuesto'] ?? 0.0))
        + abs((float)($bucket['acum_presupuesto'] ?? 0.0))
        + abs((float)($bucket['quarter_presupuesto'] ?? 0.0));
      return $amount > 0.009;
    };

    $costos6Leaf = $withVariationPct($buildBucket($monthly6Leaf));
    $costos6All = $withVariationPct($buildBucket($monthly6All));
    $costos6Source = 'leaf';
    // Las hojas reclasificadas fuera de clase 6 no deben reaparecer desde sus padres.
    // monthlyTotals(leafOnly=true) ya conserva un padre si sus hijos no tienen movimiento.

    $impuesto54Leaf = $withVariationPct($buildBucket($monthly54Leaf));
    $impuesto54All = $withVariationPct($buildBucket($monthly54All));
    $impuesto54Source = 'leaf';
    // Igual criterio para impuestos: no recuperar subtotales excluidos por la matriz.

    $ingresosOper = $withVariationPct($buildBucket($monthly41));
    $ingresosNoOper = $withVariationPct($buildBucket($monthly42));
    $costosOper = $withVariationPct($buildBucket($monthly6));
    $gastosOper = $withVariationPct($buildBucket($monthly5));
    $gastosNoOper = $withVariationPct($buildBucket($monthly53));
    $depreciacionAnual = $withVariationPct($buildBucket($monthly5160));
    $interesesDeuda = $withVariationPct($buildBucket($monthly5305));
    $gananciaExtraordinaria = $withVariationPct($buildBucket($monthly4295));
    $emptyBucket = $withVariationPct($buildBucket([]));

    $costosLabel = '6';
    $gastosLabel = '51/52';
    $fallbackCostosFrom5 = false;
    if (!$hasMovement($costosOper) && $hasMovement($gastosOper)) {
      $costosOper = $gastosOper;
      $gastosOper = $emptyBucket;
      $costosLabel = '51/52 (fallback)';
      $gastosLabel = 'sin uso';
      $fallbackCostosFrom5 = true;
    }

    $totales = $withVariationPct($sumBuckets($ingresosOper, $ingresosNoOper));
    $egresosOper = $withVariationPct($sumBuckets($costosOper, $gastosOper));
    $monthlyImpuesto = $monthly54;
    $impuestoGanancias = $withVariationPct($buildBucket($monthly54));
    $impuestoSource = $impuesto54Source === 'all' ? '54_all' : '54';
    if (!$hasMovement($impuestoGanancias)) {
      // Fallback: en algunas parametrizaciones el impuesto de renta queda en clase 59.
      $monthly59 = $repository->monthlyTotals($areaId, $year, ['59'], true, $incomeProfile);
      $impuestoDesde59 = $withVariationPct($buildBucket($monthly59));
      if ($hasMovement($impuestoDesde59)) {
        $impuestoGanancias = $impuestoDesde59;
        $monthlyImpuesto = $monthly59;
        $impuestoSource = '59';
      }
    }
    $fallbackImpuestoDesdePresupuesto = false;

    $utilidadOperacional = [
      'quarter_presupuesto' => $ingresosOper['quarter_presupuesto'] - $egresosOper['quarter_presupuesto'],
      'quarter_resultado' => $ingresosOper['quarter_resultado'] - $egresosOper['quarter_resultado'],
      'acum_presupuesto' => $ingresosOper['acum_presupuesto'] - $egresosOper['acum_presupuesto'],
      'acum_resultado' => $ingresosOper['acum_resultado'] - $egresosOper['acum_resultado'],
      'year_presupuesto' => $ingresosOper['year_presupuesto'] - $egresosOper['year_presupuesto'],
      'year_resultado' => $ingresosOper['year_resultado'] - $egresosOper['year_resultado'],
    ];
    $utilidadOperacional['quarter_desviacion'] = $utilidadOperacional['quarter_resultado'] - $utilidadOperacional['quarter_presupuesto'];
    $utilidadOperacional['acum_desviacion'] = $utilidadOperacional['acum_resultado'] - $utilidadOperacional['acum_presupuesto'];
    $utilidadOperacional['year_desviacion'] = $utilidadOperacional['year_resultado'] - $utilidadOperacional['year_presupuesto'];
    $utilidadOperacional = $withVariationPct($utilidadOperacional);

    $utilidadAntesImpuestos = [
      'quarter_presupuesto' => $utilidadOperacional['quarter_presupuesto'] + $ingresosNoOper['quarter_presupuesto'] - $gastosNoOper['quarter_presupuesto'],
      'quarter_resultado' => $utilidadOperacional['quarter_resultado'] + $ingresosNoOper['quarter_resultado'] - $gastosNoOper['quarter_resultado'],
      'acum_presupuesto' => $utilidadOperacional['acum_presupuesto'] + $ingresosNoOper['acum_presupuesto'] - $gastosNoOper['acum_presupuesto'],
      'acum_resultado' => $utilidadOperacional['acum_resultado'] + $ingresosNoOper['acum_resultado'] - $gastosNoOper['acum_resultado'],
      'year_presupuesto' => $utilidadOperacional['year_presupuesto'] + $ingresosNoOper['year_presupuesto'] - $gastosNoOper['year_presupuesto'],
      'year_resultado' => $utilidadOperacional['year_resultado'] + $ingresosNoOper['year_resultado'] - $gastosNoOper['year_resultado'],
    ];
    $utilidadAntesImpuestos['quarter_desviacion'] = $utilidadAntesImpuestos['quarter_resultado'] - $utilidadAntesImpuestos['quarter_presupuesto'];
    $utilidadAntesImpuestos['acum_desviacion'] = $utilidadAntesImpuestos['acum_resultado'] - $utilidadAntesImpuestos['acum_presupuesto'];
    $utilidadAntesImpuestos['year_desviacion'] = $utilidadAntesImpuestos['year_resultado'] - $utilidadAntesImpuestos['year_presupuesto'];
    $utilidadAntesImpuestos = $withVariationPct($utilidadAntesImpuestos);

    $utilidadNeta = [
      'quarter_presupuesto' => $utilidadAntesImpuestos['quarter_presupuesto'] - $impuestoGanancias['quarter_presupuesto'],
      'quarter_resultado' => $utilidadAntesImpuestos['quarter_resultado'] - $impuestoGanancias['quarter_resultado'],
      'acum_presupuesto' => $utilidadAntesImpuestos['acum_presupuesto'] - $impuestoGanancias['acum_presupuesto'],
      'acum_resultado' => $utilidadAntesImpuestos['acum_resultado'] - $impuestoGanancias['acum_resultado'],
      'year_presupuesto' => $utilidadAntesImpuestos['year_presupuesto'] - $impuestoGanancias['year_presupuesto'],
      'year_resultado' => $utilidadAntesImpuestos['year_resultado'] - $impuestoGanancias['year_resultado'],
    ];
    $utilidadNeta['quarter_desviacion'] = $utilidadNeta['quarter_resultado'] - $utilidadNeta['quarter_presupuesto'];
    $utilidadNeta['acum_desviacion'] = $utilidadNeta['acum_resultado'] - $utilidadNeta['acum_presupuesto'];
    $utilidadNeta['year_desviacion'] = $utilidadNeta['year_resultado'] - $utilidadNeta['year_presupuesto'];
    $utilidadNeta = $withVariationPct($utilidadNeta);

    $rows = [
      array_merge(['codigo' => 'ING_OP', 'nombre' => 'Ingresos operacionales (segun perfil)'], $ingresosOper),
      array_merge(['codigo' => 'ING_NO_OP', 'nombre' => 'Ingresos no operacionales (segun perfil)'], $ingresosNoOper),
      array_merge(['codigo' => 'GASTOS_NO_OP', 'nombre' => 'Gastos no operacionales (segun perfil)'], $gastosNoOper),
      array_merge(['codigo' => 'ING_TOTAL', 'nombre' => 'Ingresos totales'], $totales),
      array_merge(['codigo' => 'EGRESOS_OP', 'nombre' => 'Egresos operacionales (costos + gastos)'], $egresosOper),
      array_merge(['codigo' => 'DEP_ANUAL', 'nombre' => 'Depreciacion'], $depreciacionAnual),
      array_merge(['codigo' => 'INTERESES_DEUDA', 'nombre' => 'Intereses de deuda'], $interesesDeuda),
      array_merge(['codigo' => 'GANANCIA_EXTRA', 'nombre' => 'Ganancia (perdida) extraordinaria'], $gananciaExtraordinaria),
      array_merge(['codigo' => 'UTIL_OP', 'nombre' => 'Utilidad operacional'], $utilidadOperacional),
      array_merge(['codigo' => 'UTIL_ANTES_IMP', 'nombre' => 'Resultado antes de impuestos (aprox)'], $utilidadAntesImpuestos),
      array_merge(['codigo' => 'IMP_GANAN', 'nombre' => 'Impuesto a las ganancias'], $impuestoGanancias),
      array_merge(['codigo' => 'UTIL_NETA', 'nombre' => 'Utilidad neta (aprox)'], $utilidadNeta),
    ];

    $monthlyRows = [];
    for ($month = 1; $month <= 12; $month++) {
      $r41 = (float)(((array)($monthly41[$month] ?? []))['resultado'] ?? 0.0);
      $r42 = (float)(((array)($monthly42[$month] ?? []))['resultado'] ?? 0.0);
      $r6 = (float)(((array)($monthly6[$month] ?? []))['resultado'] ?? 0.0);
      $r5 = (float)(((array)($monthly5[$month] ?? []))['resultado'] ?? 0.0);
      $p41 = (float)(((array)($monthly41[$month] ?? []))['presupuesto'] ?? 0.0);
      $p42 = (float)(((array)($monthly42[$month] ?? []))['presupuesto'] ?? 0.0);
      $p6 = (float)(((array)($monthly6[$month] ?? []))['presupuesto'] ?? 0.0);
      $p5 = (float)(((array)($monthly5[$month] ?? []))['presupuesto'] ?? 0.0);

      $rCostos = $fallbackCostosFrom5 ? $r5 : $r6;
      $pCostos = $fallbackCostosFrom5 ? $p5 : $p6;
      $rGastos = $fallbackCostosFrom5 ? 0.0 : $r5;
      $pGastos = $fallbackCostosFrom5 ? 0.0 : $p5;

      $rIngresosTotales = $r41 + $r42;
      $pIngresosTotales = $p41 + $p42;
      $rEgresos = $rCostos + $rGastos;
      $pEgresos = $pCostos + $pGastos;
      $rGastosNoOper = (float)(((array)($monthly53[$month] ?? []))['resultado'] ?? 0.0);
      $pGastosNoOper = (float)(((array)($monthly53[$month] ?? []))['presupuesto'] ?? 0.0);
      $rDepreciacion = (float)(((array)($monthly5160[$month] ?? []))['resultado'] ?? 0.0);
      $pDepreciacion = (float)(((array)($monthly5160[$month] ?? []))['presupuesto'] ?? 0.0);
      $rIntereses = (float)(((array)($monthly5305[$month] ?? []))['resultado'] ?? 0.0);
      $pIntereses = (float)(((array)($monthly5305[$month] ?? []))['presupuesto'] ?? 0.0);
      $rExtraordinaria = (float)(((array)($monthly4295[$month] ?? []))['resultado'] ?? 0.0);
      $pExtraordinaria = (float)(((array)($monthly4295[$month] ?? []))['presupuesto'] ?? 0.0);
      $rImpuesto = (float)(((array)($monthlyImpuesto[$month] ?? []))['resultado'] ?? 0.0);
      $pImpuesto = (float)(((array)($monthlyImpuesto[$month] ?? []))['presupuesto'] ?? 0.0);
      $rAntesImpuestos = ($r41 - $rEgresos) + $r42 - $rGastosNoOper;
      $pAntesImpuestos = ($p41 - $pEgresos) + $p42 - $pGastosNoOper;
      $rNeto = $rAntesImpuestos - $rImpuesto;
      $pNeto = $pAntesImpuestos - $pImpuesto;

      $present = static fn(array $source): bool => !empty($source[$month]['has_data']);
      $opPresent = $present($monthly41);
      $otherPresent = $present($monthly42);
      $expensePresent = $present($monthly5) || $present($monthly6);
      $nonOpPresent = $present($monthly53);
      $operatingPresent = $opPresent || $expensePresent;
      $beforeTaxPresent = $operatingPresent || $otherPresent || $nonOpPresent;
      $availableMetrics = [
        'ingresos_operacionales'=>$opPresent, 'ingresos_no_operacionales'=>$otherPresent,
        'ingresos_totales'=>$opPresent || $otherPresent, 'margen_operativo'=>$operatingPresent,
        'egresos_totales'=>$expensePresent || $nonOpPresent,
        'egresos_operacionales'=>$expensePresent, 'gastos_no_operacionales'=>$nonOpPresent,
        'depreciacion_anual'=>$present($monthly5160), 'financiacion'=>$present($monthly5305),
        'ganancia_extraordinaria'=>$present($monthly4295),
        'resultado_antes_impuestos'=>$beforeTaxPresent, 'impuesto_ganancias'=>$present($monthlyImpuesto),
        'utilidad_final'=>$beforeTaxPresent || $present($monthlyImpuesto),
      ];
      $monthlyRows[] = [
        'available_metrics' => $availableMetrics,
        'mes' => $month,
        'label' => (string)($monthLabels[$month] ?? ('Mes ' . $month)),
        'presupuesto_ing_oper' => $p41,
        'presupuesto_ing_no_oper' => $p42,
        'presupuesto_costos' => $pCostos,
        'presupuesto_gastos' => $pGastos,
        'presupuesto_ingresos_total' => $pIngresosTotales,
        'presupuesto_egresos_oper' => $pEgresos,
        'presupuesto_total' => $pIngresosTotales - $pEgresos,
        'resultado_ing_oper' => $r41,
        'resultado_ing_no_oper' => $r42,
        'resultado_costos' => $rCostos,
        'resultado_gastos' => $rGastos,
        'resultado_depreciacion' => $rDepreciacion,
        'resultado_intereses' => $rIntereses,
        'resultado_extraordinaria' => $rExtraordinaria,
        'resultado_gastos_no_oper' => $rGastosNoOper,
        'resultado_impuesto' => $rImpuesto,
        'presupuesto_impuesto' => $pImpuesto,
        'resultado_ingresos_total' => $rIngresosTotales,
        'resultado_egresos_oper' => $rEgresos,
        'resultado_operativo' => $r41 - $rEgresos,
        'resultado_antes_impuestos' => $rAntesImpuestos,
        'resultado_total' => $rNeto,
        'presupuesto_antes_impuestos' => $pAntesImpuestos,
        'presupuesto_total' => $pNeto,
        'presupuesto_depreciacion' => $pDepreciacion,
        'presupuesto_intereses' => $pIntereses,
        'presupuesto_extraordinaria' => $pExtraordinaria,
        'desviacion_total' => $rNeto - $pNeto,
        'desviacion_pct' => abs($pNeto) > 0.000001
          ? (($rNeto - $pNeto) / abs($pNeto)) * 100.0
          : null,
        'in_selected_quarter' => $month >= $monthStart && $month <= $monthEnd,
      ];
    }

    $detailRowsByPrefixes = function (array $prefixes) use ($repository, $areaId, $year, $monthEnd, $incomeProfile, $includeDetails): array {
      if (!$includeDetails) return [];
      $rows = $repository->totalsByAux($areaId, $year, $prefixes, 4000, $monthEnd, true, $incomeProfile);
      $out = [];
      foreach ($rows as $row) {
        $code = preg_replace('/\D+/', '', (string)($row['cuenta_aux'] ?? ($row['cuenta_mayor'] ?? ''))) ?? '';
        $name = trim((string)($row['nombre'] ?? ''));
        $pres = (float)($row['presupuesto'] ?? 0.0);
        $res = (float)($row['resultado'] ?? 0.0);
        if ($code === '' || ($name === '' && abs($pres) <= 0.009 && abs($res) <= 0.009)) {
          continue;
        }
        if (abs($pres) <= 0.009 && abs($res) <= 0.009) {
          continue;
        }
        $out[] = [
          'codigo' => $code,
          'nombre' => $name !== '' ? $name : ('Cuenta ' . $code),
          'presupuesto' => $pres,
          'resultado' => $res,
        ];
      }
      usort($out, static function (array $a, array $b): int {
        return strcmp((string)($a['codigo'] ?? ''), (string)($b['codigo'] ?? ''));
      });
      return $out;
    };
    $majorRowsByPrefixes = function (array $prefixes) use ($repository, $areaId, $year, $monthEnd, $incomeProfile, $includeDetails): array {
      if (!$includeDetails) return [];
      $leafRows = $repository->totalsByAux($areaId, $year, $prefixes, 5000, $monthEnd, true, $incomeProfile);
      $allRows = $repository->totalsByAux($areaId, $year, $prefixes, 5000, $monthEnd, false, $incomeProfile);

      $majorNames = [];
      foreach ($allRows as $row) {
        $code = preg_replace('/\D+/', '', (string)($row['cuenta_aux'] ?? ($row['cuenta_mayor'] ?? ''))) ?? '';
        $name = trim((string)($row['nombre'] ?? ''));
        if ($code !== '' && strlen($code) === 4 && $name !== '' && !isset($majorNames[$code])) {
          $majorNames[$code] = $name;
        }
      }

      $bucket = [];
      foreach ($leafRows as $row) {
        $code = preg_replace('/\D+/', '', (string)($row['cuenta_aux'] ?? ($row['cuenta_mayor'] ?? ''))) ?? '';
        if ($code === '') {
          continue;
        }
        $major = substr($code, 0, 4);
        if ($major === '') {
          continue;
        }
        if (!isset($bucket[$major])) {
          $bucket[$major] = [
            'codigo' => $major,
            'nombre' => (string)($majorNames[$major] ?? ('Cuenta mayor ' . $major)),
            'presupuesto' => 0.0,
            'resultado' => 0.0,
          ];
        }
        $bucket[$major]['presupuesto'] += (float)($row['presupuesto'] ?? 0.0);
        $bucket[$major]['resultado'] += (float)($row['resultado'] ?? 0.0);
      }

      $out = [];
      foreach ($bucket as $major => $row) {
        $pres = (float)($row['presupuesto'] ?? 0.0);
        $res = (float)($row['resultado'] ?? 0.0);
        if (abs($pres) <= 0.009 && abs($res) <= 0.009) {
          continue;
        }
        $out[] = $row;
      }
      usort($out, static function (array $a, array $b): int {
        return strcmp((string)($a['codigo'] ?? ''), (string)($b['codigo'] ?? ''));
      });
      return $out;
    };
    $sumDetailField = static function (array $rows, string $field): float {
      $sum = 0.0;
      foreach ($rows as $row) {
        $sum += (float)($row[$field] ?? 0.0);
      }
      return $sum;
    };
    $startsWithAny = static function (string $value, array $prefixes): bool {
      foreach ($prefixes as $prefix) {
        $clean = preg_replace('/\D+/', '', (string)$prefix) ?? '';
        if ($clean !== '' && str_starts_with($value, $clean)) {
          return true;
        }
      }
      return false;
    };

    $detailIngOper = $detailRowsByPrefixes(['41']);
    $detailIngNoOper = $detailRowsByPrefixes(['42']);
    $detailGasOper = $incomeProfile === 'niif'
      ? $majorRowsByPrefixes(['51', '52', '6'])
      : array_merge(
        $detailRowsByPrefixes(['51', '52']),
        $detailRowsByPrefixes(['6'])
      );
    usort($detailGasOper, static function (array $a, array $b): int {
      return strcmp((string)($a['codigo'] ?? ''), (string)($b['codigo'] ?? ''));
    });
    $detailGasNoOper = $detailRowsByPrefixes(['53']);

    $coreIncomeCodes = ['41550505', '41559501'];
    $detailIngOperCore = [];
    $detailIngOperOtros = [];
    foreach ($detailIngOper as $row) {
      $code = (string)($row['codigo'] ?? '');
      if ($startsWithAny($code, $coreIncomeCodes)) {
        $detailIngOperCore[] = $row;
      } else {
        $detailIngOperOtros[] = $row;
      }
    }

    $isFinancialIncomeRow = function (array $row): bool {
      $code = (string)($row['codigo'] ?? '');
      $name = $this->toAsciiUpper((string)($row['nombre'] ?? ''));
      if (str_starts_with($code, '4210') || str_starts_with($code, '4215')) {
        return true;
      }
      return str_contains($name, 'INTERES')
        || str_contains($name, 'FINANCI')
        || str_contains($name, 'RENDIM');
    };
    $isFinancialExpenseRow = function (array $row): bool {
      $code = (string)($row['codigo'] ?? '');
      $name = $this->toAsciiUpper((string)($row['nombre'] ?? ''));
      if (str_starts_with($code, '5305')) {
        return true;
      }
      return str_contains($name, 'INTERES')
        || str_contains($name, 'FINANCI');
    };

    $detailIngFin = [];
    $detailIngNoFin = [];
    foreach ($detailIngNoOper as $row) {
      if ($isFinancialIncomeRow($row)) {
        $detailIngFin[] = $row;
      } else {
        $detailIngNoFin[] = $row;
      }
    }
    $detailGasFin = [];
    $detailGasNoFin = [];
    foreach ($detailGasNoOper as $row) {
      if ($isFinancialExpenseRow($row)) {
        $detailGasFin[] = $row;
      } else {
        $detailGasNoFin[] = $row;
      }
    }

    $presentationLines = [];
    $addPresentationLine = static function (
      array &$lines,
      string $type,
      string $key,
      string $label,
      ?float $resultado = null,
      ?float $presupuesto = null,
      string $note = '',
      bool $strong = false
    ): void {
      $lines[] = [
        'type' => $type,
        'key' => $key,
        'label' => $label,
        'resultado' => $resultado,
        'presupuesto' => $presupuesto,
        'note' => $note,
        'strong' => $strong,
      ];
    };

    $addPresentationLine($presentationLines, 'section', 'SEC_ING_OP', 'INGRESOS DE ACTIVIDADES ORDINARIAS', null, null, '#16', true);
    foreach ($detailIngOper as $row) {
      $addPresentationLine(
        $presentationLines,
        'detail',
        'ING_OP_' . (string)($row['codigo'] ?? ''),
        (string)($row['nombre'] ?? 'Ingreso operacional'),
        (float)($row['resultado'] ?? 0.0),
        (float)($row['presupuesto'] ?? 0.0),
        '#16'
      );
    }
    if ($incomeProfile === 'gerencial') {
      $addPresentationLine(
        $presentationLines,
        'subtotal',
        'ING_OP_CORE',
        'Ingresos operativos core (gerencial)',
        $sumDetailField($detailIngOperCore, 'resultado'),
        $sumDetailField($detailIngOperCore, 'presupuesto'),
        '#16',
        true
      );
      $addPresentationLine(
        $presentationLines,
        'subtotal',
        'ING_OP_OTROS',
        'Otros ingresos operacionales',
        $sumDetailField($detailIngOperOtros, 'resultado'),
        $sumDetailField($detailIngOperOtros, 'presupuesto'),
        '#16'
      );
    }
    $addPresentationLine(
      $presentationLines,
      'subtotal',
      'ING_NETOS',
      'INGRESOS NETOS',
      (float)($ingresosOper['acum_resultado'] ?? 0.0),
      (float)($ingresosOper['acum_presupuesto'] ?? 0.0),
      '#16',
      true
    );
    $addPresentationLine(
      $presentationLines,
      'metric',
      'UTIL_BRUTA',
      'UTILIDAD BRUTA',
      (float)($ingresosOper['acum_resultado'] ?? 0.0),
      (float)($ingresosOper['acum_presupuesto'] ?? 0.0),
      '#16',
      true
    );

    $addPresentationLine($presentationLines, 'section', 'SEC_GAS_OP', 'MENOS GASTOS OPERACIONALES', null, null, '#17', true);
    foreach ($detailGasOper as $row) {
      $addPresentationLine(
        $presentationLines,
        'detail',
        'GAS_OP_' . (string)($row['codigo'] ?? ''),
        (string)($row['nombre'] ?? 'Gasto operacional'),
        (float)($row['resultado'] ?? 0.0),
        (float)($row['presupuesto'] ?? 0.0),
        '#17'
      );
    }
    $addPresentationLine(
      $presentationLines,
      'subtotal',
      'TOTAL_GAS_OP',
      'TOTAL GASTOS OPERACIONALES',
      (float)($egresosOper['acum_resultado'] ?? 0.0),
      (float)($egresosOper['acum_presupuesto'] ?? 0.0),
      '#17',
      true
    );
    $addPresentationLine(
      $presentationLines,
      'metric',
      'UTIL_OP',
      'UTILIDAD (PERDIDA) OPERACIONAL',
      (float)($utilidadOperacional['acum_resultado'] ?? 0.0),
      (float)($utilidadOperacional['acum_presupuesto'] ?? 0.0),
      '#16, #17',
      true
    );

    $addPresentationLine($presentationLines, 'section', 'SEC_ING_NO_OP', 'MAS INGRESOS NO OPERACIONALES', null, null, '#18', true);
    foreach ($detailIngNoOper as $row) {
      $addPresentationLine(
        $presentationLines,
        'detail',
        'ING_NO_OP_' . (string)($row['codigo'] ?? ''),
        (string)($row['nombre'] ?? 'Ingreso no operacional'),
        (float)($row['resultado'] ?? 0.0),
        (float)($row['presupuesto'] ?? 0.0),
        '#18'
      );
    }
    $addPresentationLine(
      $presentationLines,
      'subtotal',
      'ING_FIN',
      'De los ingresos no operacionales: ingresos financieros',
      $sumDetailField($detailIngFin, 'resultado'),
      $sumDetailField($detailIngFin, 'presupuesto'),
      '#18'
    );
    $addPresentationLine(
      $presentationLines,
      'subtotal',
      'TOTAL_ING_NO_OP',
      'TOTAL INGRESOS NO OPERACIONALES',
      (float)($ingresosNoOper['acum_resultado'] ?? 0.0),
      (float)($ingresosNoOper['acum_presupuesto'] ?? 0.0),
      '#18',
      true
    );

    $addPresentationLine($presentationLines, 'section', 'SEC_GAS_NO_OP', 'MENOS GASTOS NO OPERACIONALES', null, null, '#19', true);
    foreach ($detailGasNoOper as $row) {
      $addPresentationLine(
        $presentationLines,
        'detail',
        'GAS_NO_OP_' . (string)($row['codigo'] ?? ''),
        (string)($row['nombre'] ?? 'Gasto no operacional'),
        (float)($row['resultado'] ?? 0.0),
        (float)($row['presupuesto'] ?? 0.0),
        '#19'
      );
    }
    $addPresentationLine(
      $presentationLines,
      'subtotal',
      'GAS_FIN',
      'De los gastos no operacionales: gastos financieros',
      $sumDetailField($detailGasFin, 'resultado'),
      $sumDetailField($detailGasFin, 'presupuesto'),
      '#19'
    );
    $addPresentationLine(
      $presentationLines,
      'subtotal',
      'TOTAL_GAS_NO_OP',
      'TOTAL GASTOS NO OPERACIONALES',
      (float)($gastosNoOper['acum_resultado'] ?? 0.0),
      (float)($gastosNoOper['acum_presupuesto'] ?? 0.0),
      '#19',
      true
    );

    $addPresentationLine(
      $presentationLines,
      'metric',
      'UTIL_ANTES_IMP',
      'UTILIDAD (PERDIDA) ANTES DE IMPUESTOS',
      (float)($utilidadAntesImpuestos['acum_resultado'] ?? 0.0),
      (float)($utilidadAntesImpuestos['acum_presupuesto'] ?? 0.0),
      '#20',
      true
    );
    $addPresentationLine(
      $presentationLines,
      'metric',
      'IMP_GANAN',
      'Impuesto de Renta',
      (float)($impuestoGanancias['acum_resultado'] ?? 0.0),
      (float)($impuestoGanancias['acum_presupuesto'] ?? 0.0),
      '#19'
    );
    $addPresentationLine(
      $presentationLines,
      'metric',
      'UTIL_NETA',
      'UTILIDAD (PERDIDA) DEL EJERCICIO',
      (float)($utilidadNeta['acum_resultado'] ?? 0.0),
      (float)($utilidadNeta['acum_presupuesto'] ?? 0.0),
      '#20',
      true
    );

    $ebitBase = (float)($utilidadOperacional['acum_resultado'] ?? 0.0);
    $depAmortBase = (float)($depreciacionAnual['acum_resultado'] ?? 0.0);
    $ebitdaBase = $ebitBase + $depAmortBase;

    $indicatorSources = [
      [
        'codigo' => 'EPYG_ING_OP',
        'nombre' => 'Ingresos operacionales',
        'valor' => (float)($ingresosOper['acum_resultado'] ?? 0.0),
        'origen' => $incomeProfile === 'gerencial'
          ? 'Cuenta 41 (desglosada core + otras lineas)'
          : 'Cuenta 41 (NIIF)',
      ],
      [
        'codigo' => 'EPYG_ING_OP_CORE',
        'nombre' => 'Ingresos operacionales core (gerencial)',
        'valor' => $sumDetailField($detailIngOperCore, 'resultado'),
        'origen' => 'Cuentas 41550505 y 41559501',
      ],
      [
        'codigo' => 'EPYG_ING_NO_OP',
        'nombre' => 'Ingresos no operacionales',
        'valor' => (float)($ingresosNoOper['acum_resultado'] ?? 0.0),
        'origen' => 'Cuenta 42',
      ],
      [
        'codigo' => 'EPYG_ING_FIN',
        'nombre' => 'Ingresos financieros',
        'valor' => $sumDetailField($detailIngFin, 'resultado'),
        'origen' => 'Subconjunto financiero de cuenta 42',
      ],
      [
        'codigo' => 'EPYG_GAS_OP',
        'nombre' => 'Gastos operacionales',
        'valor' => (float)($egresosOper['acum_resultado'] ?? 0.0),
        'origen' => 'Cuentas 6 + 51/52',
      ],
      [
        'codigo' => 'EPYG_GAS_NO_OP',
        'nombre' => 'Gastos no operacionales',
        'valor' => (float)($gastosNoOper['acum_resultado'] ?? 0.0),
        'origen' => 'Cuenta 53',
      ],
      [
        'codigo' => 'EPYG_GAS_FIN',
        'nombre' => 'Gastos financieros',
        'valor' => $sumDetailField($detailGasFin, 'resultado'),
        'origen' => 'Subconjunto financiero de cuenta 53 (incluye 5305)',
      ],
      [
        'codigo' => 'EPYG_UTIL_OP',
        'nombre' => 'Utilidad operacional',
        'valor' => (float)($utilidadOperacional['acum_resultado'] ?? 0.0),
        'origen' => 'Ingresos operacionales - gastos operacionales',
      ],
      [
        'codigo' => 'EPYG_EBIT',
        'nombre' => 'EBIT',
        'valor' => $ebitBase,
        'origen' => 'EBIT = utilidad operacional',
      ],
      [
        'codigo' => 'EPYG_DEP_AMORT',
        'nombre' => 'Depreciacion y amortizacion',
        'valor' => $depAmortBase,
        'origen' => 'Cuenta 5160',
      ],
      [
        'codigo' => 'EPYG_EBITDA',
        'nombre' => 'EBITDA',
        'valor' => $ebitdaBase,
        'origen' => 'EBITDA = EBIT + depreciacion/amortizacion (5160)',
      ],
      [
        'codigo' => 'EPYG_UTIL_ANTES_IMP',
        'nombre' => 'Utilidad antes de impuestos',
        'valor' => (float)($utilidadAntesImpuestos['acum_resultado'] ?? 0.0),
        'origen' => 'Utilidad operacional + ingresos no operacionales - gastos no operacionales',
      ],
      [
        'codigo' => 'EPYG_IMP_RENTA',
        'nombre' => 'Impuesto de renta',
        'valor' => (float)($impuestoGanancias['acum_resultado'] ?? 0.0),
        'origen' => 'Cuenta 54 / fallback 59 / presupuesto',
      ],
      [
        'codigo' => 'EPYG_UTIL_NETA',
        'nombre' => 'Utilidad neta',
        'valor' => (float)($utilidadNeta['acum_resultado'] ?? 0.0),
        'origen' => 'Utilidad antes de impuestos - impuesto',
      ],
    ];
    $indicatorSources = array_map(
      static function (array $source): array {
        $code = strtoupper(trim((string)($source['codigo'] ?? $source['code'] ?? '')));
        $concept = trim((string)($source['nombre'] ?? $source['concepto'] ?? $source['concept'] ?? ''));
        $origin = trim((string)($source['origen'] ?? $source['source'] ?? ''));
        $baseValue = null;
        if (array_key_exists('valor', $source) && $source['valor'] !== null && is_numeric($source['valor'])) {
          $baseValue = (float)$source['valor'];
        } elseif (array_key_exists('valor_base', $source) && $source['valor_base'] !== null && is_numeric($source['valor_base'])) {
          $baseValue = (float)$source['valor_base'];
        } elseif (array_key_exists('base_value', $source) && $source['base_value'] !== null && is_numeric($source['base_value'])) {
          $baseValue = (float)$source['base_value'];
        }

        $source['codigo'] = $code;
        $source['code'] = $code;
        $source['nombre'] = $concept;
        $source['concepto'] = $concept;
        $source['concept'] = $concept;
        $source['valor'] = $baseValue;
        $source['valor_base'] = $baseValue;
        $source['base_value'] = $baseValue;
        $source['origen'] = $origin;
        $source['source'] = $origin;
        return $source;
      },
      $indicatorSources
    );
    $incomeProfileLabel = $incomeProfile === 'gerencial'
      ? 'Gerencial (detalle operativo core + transaccional)'
      : 'NIIF (operativo 41 y no operativo 42)';

    return [
      'summary' => [
        'build_tag' => 'EF-RESULTADO-20260407-3',
        'income_profile' => $incomeProfile,
        'income_profile_label' => $incomeProfileLabel,
        'quarter' => $quarter,
        'quarter_label' => 'T' . $quarter . ' (' . $monthLabels[$monthStart] . '-' . $monthLabels[$monthEnd] . ')',
        'cutoff_month' => $monthEnd,
        'costos_label' => $costosLabel,
        'gastos_label' => $gastosLabel,
        'fallback_costos_desde_gastos' => $fallbackCostosFrom5,
        'costos_operacionales' => $costosOper,
        'gastos_operacionales' => $gastosOper,
        'egresos_operacionales' => $egresosOper,
        'gastos_no_operacionales' => $gastosNoOper,
        'depreciacion_anual' => $depreciacionAnual,
        'intereses_deuda' => $interesesDeuda,
        'ganancia_extraordinaria' => $gananciaExtraordinaria,
        'utilidad_operacional' => $utilidadOperacional,
        'utilidad_antes_impuestos' => $utilidadAntesImpuestos,
        'impuesto_ganancias' => $impuestoGanancias,
        'fallback_impuesto_desde_presupuesto' => $fallbackImpuestoDesdePresupuesto,
        'impuesto_source' => $impuestoSource,
        'repo_build' => CuentasResumenRepository::BUILD_TAG,
        'debug_costos_6_source' => $costos6Source,
        'debug_costos_6_leaf_acum' => (float)($costos6Leaf['acum_resultado'] ?? 0.0),
        'debug_costos_6_all_acum' => (float)($costos6All['acum_resultado'] ?? 0.0),
        'debug_costos_6_used_acum' => (float)($costosOper['acum_resultado'] ?? 0.0),
        'debug_gastos_no_op_acum' => (float)($gastosNoOper['acum_resultado'] ?? 0.0),
        'debug_impuesto_acum' => (float)($impuestoGanancias['acum_resultado'] ?? 0.0),
        'debug_impuesto_54_acum' => (float)(($withVariationPct($buildBucket($monthly54)))['acum_resultado'] ?? 0.0),
        'debug_impuesto_54_leaf_acum' => (float)($impuesto54Leaf['acum_resultado'] ?? 0.0),
        'debug_impuesto_54_all_acum' => (float)($impuesto54All['acum_resultado'] ?? 0.0),
        'utilidad_neta' => $utilidadNeta,
      ],
      'rows' => $rows,
      'presentation_lines' => $presentationLines,
      'indicator_sources' => $indicatorSources,
      'monthly_rows' => $monthlyRows,
      'month_start' => $monthStart,
      'month_end' => $monthEnd,
    ];
  }

  private function quarterRange(int $quarter): array
  {
    $safeQuarter = max(1, min(4, $quarter));
    $start = (($safeQuarter - 1) * 3) + 1;
    $end = $start + 2;
    return [$start, $end];
  }

  private function downloadNotesTemplateCsv(array $notesRows, int $year, int $quarter, bool $withExisting): void
  {
    $headers = ['tipo', 'titulo', 'detalle', 'origen', 'orden'];
    $rows = [];

    foreach ($notesRows as $note) {
      $title = trim((string)($note['titulo'] ?? ''));
      $detail = trim((string)($note['detalle'] ?? ''));
      if ($title === '' || $detail === '') {
        continue;
      }
      $rows[] = [
        strtolower(trim((string)($note['tipo'] ?? 'general'))),
        $title,
        $detail,
        trim((string)($note['origen'] ?? '')),
        (int)($note['orden_vis'] ?? 100),
      ];
    }

    if ($rows === []) {
      $rows = [
        [
          'balance',
          'Nota de activo corriente',
          'El saldo de activo corriente en {{ANIO_ACTUAL}} fue {{VALOR_ACTUAL}} frente a {{VALOR_COMPARAR}} en {{ANIO_COMPARAR}}.',
          'Plantilla base',
          100,
        ],
        [
          'resultado',
          'Nota de ingresos operacionales',
          'Los ingresos operacionales del periodo fueron {{INGRESOS_OPERACIONALES}} y su variacion fue {{VARIACION_PCT}}%.',
          'Plantilla base',
          110,
        ],
        [
          'indicadores',
          'Nota de indicador clave',
          'El indicador {{INDICADOR_CLAVE}} cerro en {{LECTURA_INDICADOR}} para el trimestre {{TRIMESTRE}}.',
          'Plantilla base',
          120,
        ],
      ];
    }

    $fileName = $withExisting
      ? ('notas_periodo_' . $year . '_T' . $quarter . '_copiar_pegar.csv')
      : 'plantilla_notas_estados_financieros.csv';

    CsvResponseService::download($fileName, $headers, $rows, 10000);
  }

  private function buildNotesValidationContext(
    BalanceIndicadoresRepository $balanceRepository,
    CuentasResumenRepository $cuentasRepository,
    int $areaId,
    int $year,
    int $quarter,
    int $compareYear,
    string $incomeProfile = 'niif'
  ): array {
    if ($areaId <= 0 || $year <= 0) {
      return ['variables' => []];
    }

    $balanceReport = $balanceRepository->comparativeByYear($year, $compareYear, 500, $areaId, [
      'income_profile' => $incomeProfile,
      'source_month_override_year' => $quarter * 3,
      'source_month_override_compare_year' => $quarter * 3,
    ]);
    $resultadoReport = $this->buildResultadoReport($cuentasRepository, $areaId, $year, $quarter, $incomeProfile);
    $resultadoReportComparar = $this->buildResultadoReport($cuentasRepository, $areaId, $compareYear, $quarter, $incomeProfile);

    $resultadoReport = \App\Services\NotesQuarterReportService::annualNoteReport($resultadoReport, $quarter);
    $resultadoReportComparar = \App\Services\NotesQuarterReportService::annualNoteReport($resultadoReportComparar, $quarter);

    $balanceSummary = (array)($balanceReport['summary'] ?? []);
    $resultadoSummary = (array)($resultadoReport['summary'] ?? []);
    $resultadoRows = (array)($resultadoReport['rows'] ?? []);
    $resultadoByCode = [];
    foreach ($resultadoRows as $row) {
      $code = strtoupper(trim((string)($row['codigo'] ?? '')));
      if ($code !== '') {
        $resultadoByCode[$code] = $row;
      }
    }
    $resultadoRowsComparar = (array)($resultadoReportComparar['rows'] ?? []);
    $resultadoByCodeComparar = [];
    foreach ($resultadoRowsComparar as $row) {
      $code = strtoupper(trim((string)($row['codigo'] ?? '')));
      if ($code !== '') {
        $resultadoByCodeComparar[$code] = $row;
      }
    }

    $monthNames = [
      1 => 'Ene',
      2 => 'Feb',
      3 => 'Mar',
      4 => 'Abr',
      5 => 'May',
      6 => 'Jun',
      7 => 'Jul',
      8 => 'Ago',
      9 => 'Sep',
      10 => 'Oct',
      11 => 'Nov',
      12 => 'Dic',
    ];
    [$monthStart, $monthEnd] = $this->quarterRange($quarter);
    $quarterLabel = 'T' . $quarter . ' (' . (string)($monthNames[$monthStart] ?? '') . '-' . (string)($monthNames[$monthEnd] ?? '') . ')';
    if ($quarter === 4) $quarterLabel = 'Ejercicio anual (Ene-Dic)';

    $variables = [
      '{{ANIO_ACTUAL}}' => (string)$year,
      '{{ANIO_COMPARAR}}' => (string)$compareYear,
      '{{TRIMESTRE}}' => 'T' . $quarter,
      '{{PERIODO_TRIMESTRE}}' => $quarterLabel,
      '{{VALOR_ACTUAL}}' => $this->formatNoteNumber((float)($balanceSummary['total_year'] ?? 0.0)),
      '{{VALOR_COMPARAR}}' => $this->formatNoteNumber((float)($balanceSummary['total_compare_year'] ?? 0.0)),
      '{{VARIACION_ABS}}' => $this->formatNoteNumber((float)($balanceSummary['variacion_absoluta'] ?? 0.0)),
      '{{VARIACION_PCT}}' => $this->formatNotePercent(isset($balanceSummary['variacion_relativa_pct']) ? (float)$balanceSummary['variacion_relativa_pct'] : null),
      '{{GRUPO_BALANCE}}' => 'Balance general',
      '{{BALANCE_TOTAL_ACTUAL}}' => $this->formatNoteNumber((float)($balanceSummary['total_year'] ?? 0.0)),
      '{{BALANCE_TOTAL_COMPARAR}}' => $this->formatNoteNumber((float)($balanceSummary['total_compare_year'] ?? 0.0)),
      '{{BALANCE_VAR_ABS}}' => $this->formatNoteNumber((float)($balanceSummary['variacion_absoluta'] ?? 0.0)),
      '{{BALANCE_VAR_PCT}}' => $this->formatNotePercent(isset($balanceSummary['variacion_relativa_pct']) ? (float)$balanceSummary['variacion_relativa_pct'] : null),
    ];

    $utilidadOper = (array)($resultadoSummary['utilidad_operacional'] ?? []);
    $variables['{{UO_PRESUPUESTO}}'] = $this->formatNoteNumber((float)($utilidadOper['quarter_presupuesto'] ?? 0.0));
    $variables['{{UO_RESULTADO}}'] = $this->formatNoteNumber((float)($utilidadOper['quarter_resultado'] ?? 0.0));
    $variables['{{UO_DESVIACION}}'] = $this->formatNoteNumber((float)($utilidadOper['quarter_desviacion'] ?? 0.0));
    $variables['{{UO_VARIACION_PCT}}'] = $this->formatNotePercent(isset($utilidadOper['quarter_variacion_pct']) ? (float)$utilidadOper['quarter_variacion_pct'] : null);

    $appendRowVariables = function (string $code, string $prefix) use (&$variables, $resultadoByCode): void {
      $row = (array)($resultadoByCode[$code] ?? []);
      if ($row === []) {
        return;
      }
      $variables['{{' . $prefix . '}}'] = $this->formatNoteNumber((float)($row['quarter_resultado'] ?? 0.0));
      $variables['{{' . $prefix . '_PRESUPUESTO}}'] = $this->formatNoteNumber((float)($row['quarter_presupuesto'] ?? 0.0));
      $variables['{{' . $prefix . '_DESVIACION}}'] = $this->formatNoteNumber((float)($row['quarter_desviacion'] ?? 0.0));
      $variables['{{' . $prefix . '_VAR_PCT}}'] = $this->formatNotePercent(isset($row['quarter_variacion_pct']) ? (float)$row['quarter_variacion_pct'] : null);
      $variables['{{' . $prefix . '_ACUM}}'] = $this->formatNoteNumber((float)($row['acum_resultado'] ?? 0.0));
      $variables['{{' . $prefix . '_ACUM_PRESUPUESTO}}'] = $this->formatNoteNumber((float)($row['acum_presupuesto'] ?? 0.0));
    };
    $appendRowVariables('ING_OP', 'INGRESOS_OPERACIONALES');
    $appendRowVariables('ING_NO_OP', 'INGRESOS_NO_OPERACIONALES');
    $appendRowVariables('ING_TOTAL', 'INGRESOS_TOTALES');
    $appendRowVariables('EGRESOS_OP', 'EGRESOS_OPERACIONALES');
    $appendRowVariables('UTIL_OP', 'UTILIDAD_OPERACIONAL');
    $appendRowVariables('UTIL_ANTES_IMP', 'RESULTADO_ANTES_IMPUESTOS');
    $appendRowVariables('IMP_GANAN', 'IMPUESTO_GANANCIAS');
    $appendRowVariables('UTIL_NETA', 'UTILIDAD_NETA');

    // Alias de compatibilidad para evitar errores de digitacion en notas.
    $aliasFromBase = static function (string $base, string $alias) use (&$variables): void {
      $suffixes = ['', '_PRESUPUESTO', '_DESVIACION', '_VAR_PCT', '_ACUM', '_ACUM_PRESUPUESTO'];
      foreach ($suffixes as $suffix) {
        $source = '{{' . $base . $suffix . '}}';
        $target = '{{' . $alias . $suffix . '}}';
        if (isset($variables[$source]) && !isset($variables[$target])) {
          $variables[$target] = (string)$variables[$source];
        }
      }
    };
    $aliasFromBase('EGRESOS_OPERACIONALES', 'GASTOS_OPERACIONALES');
    $aliasFromBase('EGRESOS_OPERACIONALES', 'COSTOS_OPERACIONALES');

    $quarterResult = static function (array $rowsByCode, string $code): float {
      $row = (array)($rowsByCode[$code] ?? []);
      return (float)($row['quarter_resultado'] ?? 0.0);
    };
    $compareDiff = static function (float $actual, float $comparar): array {
      $abs = $actual - $comparar;
      $pct = abs($comparar) > 0.000001 ? (($abs / abs($comparar)) * 100.0) : null;
      return [$abs, $pct];
    };

    $impActual = $quarterResult($resultadoByCode, 'IMP_GANAN');
    $impComparar = $quarterResult($resultadoByCodeComparar, 'IMP_GANAN');
    [$impAbsComparar, $impPctComparar] = $compareDiff($impActual, $impComparar);
    $variables['{{IMPUESTO_GANANCIAS_COMPARAR}}'] = $this->formatNoteNumber($impComparar);
    $variables['{{N19_TOTAL_ACTUAL}}'] = $this->formatNoteNumber($impActual);
    $variables['{{N19_TOTAL_COMPARAR}}'] = $this->formatNoteNumber($impComparar);
    $variables['{{N19_TOTAL_VAR_ABS}}'] = $this->formatNoteNumber($impAbsComparar);
    $variables['{{N19_TOTAL_VAR_PCT}}'] = $this->formatNotePercent($impPctComparar);

    $netaActual = $quarterResult($resultadoByCode, 'UTIL_NETA');
    $netaComparar = $quarterResult($resultadoByCodeComparar, 'UTIL_NETA');
    [$netaAbsComparar, $netaPctComparar] = $compareDiff($netaActual, $netaComparar);
    $variables['{{UTILIDAD_NETA_COMPARAR}}'] = $this->formatNoteNumber($netaComparar);
    $variables['{{N20_TOTAL_ACTUAL}}'] = $this->formatNoteNumber($netaActual);
    $variables['{{N20_TOTAL_COMPARAR}}'] = $this->formatNoteNumber($netaComparar);
    $variables['{{N20_TOTAL_VAR_ABS}}'] = $this->formatNoteNumber($netaAbsComparar);
    $variables['{{N20_TOTAL_VAR_PCT}}'] = $this->formatNotePercent($netaPctComparar);
    $variables['{{N20_IMPUESTO_ACTUAL}}'] = $this->formatNoteNumber($impActual);

    $balanceRows = $this->balanceRowsForNoteVariables($balanceReport);
    $this->appendBalanceDerivedVariables($variables, $balanceRows);
    $this->appendNoteCategoryVariables($variables, $balanceRows);
    $this->appendNoteCategoryAliasVariables($variables);

    return [
      'variables' => $variables,
      'balance' => $balanceReport,
      'resultado' => $resultadoReport,
    ];
  }

  private function validateNoteDetailText(
    string $detail,
    array $variables,
    array $overrides = [],
    string $noteNumberHint = ''
  ): array
  {
    $noteNumberHint = strtoupper(trim($noteNumberHint));
    if (preg_match('/^0*([0-9]+)$/', $noteNumberHint, $m) === 1) {
      $noteNumberHint = (string)($m[1] ?? '');
    } elseif (preg_match('/^[0-9]+/', $noteNumberHint) !== 1) {
      $noteNumberHint = '';
    }
    $tokens = [];
    preg_match_all('/\{\{[A-Z0-9_]+\}\}/i', strtoupper($detail), $matches);
    foreach ((array)($matches[0] ?? []) as $tokenRaw) {
      $token = strtoupper(trim((string)$tokenRaw));
      if ($token !== '') {
        $tokens[$token] = $token;
      }
    }
    $tokenList = array_values($tokens);
    sort($tokenList, SORT_STRING);

    $resolved = [];
    $unresolved = [];
    $resolvedValues = [];
    $normalizedOverrides = [];
    foreach ($overrides as $tokenKey => $overrideValue) {
      $token = strtoupper(trim((string)$tokenKey));
      if (preg_match('/^\{\{[A-Z0-9_]+\}\}$/', $token) !== 1) {
        continue;
      }
      $value = trim((string)$overrideValue);
      if ($value === '') {
        continue;
      }
      $normalizedOverrides[$token] = $value;
    }

    $readTokenValue = static function (string $token, array $overridesMap, array $variablesMap): string {
      if (array_key_exists($token, $overridesMap) && trim((string)$overridesMap[$token]) !== '') {
        return trim((string)$overridesMap[$token]);
      }
      if (array_key_exists($token, $variablesMap) && trim((string)$variablesMap[$token]) !== '') {
        return trim((string)$variablesMap[$token]);
      }
      return '';
    };
    $parseNumber = static function (string $raw): ?float {
      $value = trim($raw);
      if ($value === '') {
        return null;
      }
      $value = str_replace(['$', '%', ' '], '', $value);
      // Formato latino 1.234.567,89
      if (str_contains($value, ',') && str_contains($value, '.')) {
        $value = str_replace('.', '', $value);
        $value = str_replace(',', '.', $value);
      } elseif (str_contains($value, ',')) {
        $value = str_replace('.', '', $value);
        $value = str_replace(',', '.', $value);
      }
      if (!is_numeric($value)) {
        return null;
      }
      return (float)$value;
    };
    $yearActual = trim((string)($variables['{{ANIO_ACTUAL}}'] ?? ''));
    $yearCompare = trim((string)($variables['{{ANIO_COMPARAR}}'] ?? ''));
    $aliasCandidates = static function (string $token) use ($yearActual, $yearCompare): array {
      $map = [
        '{{N19_TOTAL_ACTUAL}}' => ['{{IMPUESTO_GANANCIAS}}'],
        '{{N19_TOTAL_COMPARAR}}' => ['{{IMPUESTO_GANANCIAS_COMPARAR}}'],
        '{{N19_TOTAL_VAR_ABS}}' => ['{{IMPUESTO_GANANCIAS_DESVIACION}}'],
        '{{N19_TOTAL_VAR_PCT}}' => ['{{IMPUESTO_GANANCIAS_VAR_PCT}}'],
        '{{N20_TOTAL_ACTUAL}}' => ['{{UTILIDAD_NETA}}'],
        '{{N20_TOTAL_COMPARAR}}' => ['{{UTILIDAD_NETA_COMPARAR}}'],
        '{{N20_TOTAL_VAR_ABS}}' => ['{{UTILIDAD_NETA_DESVIACION}}'],
        '{{N20_TOTAL_VAR_PCT}}' => ['{{UTILIDAD_NETA_VAR_PCT}}'],
        '{{N20_IMPUESTO_ACTUAL}}' => ['{{IMPUESTO_GANANCIAS}}'],
      ];
      $aliases = $map[$token] ?? [];
      if (preg_match('/^\{\{N([0-9]+)\}\}$/', $token, $m) === 1) {
        $noteNo = trim((string)($m[1] ?? ''));
        if ($noteNo !== '') {
          $aliases[] = '{{N' . $noteNo . '_TOTAL_ACTUAL}}';
          $aliases[] = '{{N' . $noteNo . '_TOTAL}}';
        }
      }
      if (preg_match('/^\{\{([A-Z0-9_]+)_(20[0-9]{2})\}\}$/', $token, $m) === 1) {
        $base = trim((string)($m[1] ?? ''));
        $yearToken = trim((string)($m[2] ?? ''));
        if ($base !== '') {
          $aliases[] = '{{' . $base . '}}';
          if ($yearActual !== '' && $yearToken === $yearActual) {
            $aliases[] = '{{' . $base . '_ACTUAL}}';
          }
          if ($yearCompare !== '' && $yearToken === $yearCompare) {
            $aliases[] = '{{' . $base . '_COMPARAR}}';
          }
        }
      }
      if (preg_match('/^\{\{N[0-9]+_([A-Z0-9_]+)\}\}$/', $token, $m) === 1) {
        $aliases[] = '{{' . (string)($m[1] ?? '') . '}}';
      }
      if (preg_match('/^\{\{N[0-9]+_([A-Z0-9_]+)_(ACTUAL|COMPARAR|VAR_ABS|VAR_PCT)\}\}$/', $token, $m) === 1) {
        $aliases[] = '{{' . (string)($m[1] ?? '') . '_' . (string)($m[2] ?? '') . '}}';
      }
      if (preg_match('/^\{\{N[0-9]+_([0-9]{2,})(?:_(ACTUAL|COMPARAR|VAR_ABS|VAR_PCT))?\}\}$/', $token, $m) === 1) {
        $code = (string)($m[1] ?? '');
        $suffixPart = isset($m[2]) && trim((string)$m[2]) !== '' ? '_' . trim((string)$m[2]) : '';
        $aliases[] = '{{COD_' . $code . $suffixPart . '}}';
        $aliases[] = '{{CTA_' . $code . $suffixPart . '}}';
        $aliases[] = '{{CUENTA_' . $code . $suffixPart . '}}';
        $codeNoZero = ltrim($code, '0');
        if ($codeNoZero !== '' && $codeNoZero !== $code) {
          $aliases[] = '{{COD_' . $codeNoZero . $suffixPart . '}}';
          $aliases[] = '{{CTA_' . $codeNoZero . $suffixPart . '}}';
          $aliases[] = '{{CUENTA_' . $codeNoZero . $suffixPart . '}}';
        }
        if (strlen($codeNoZero) > 4) {
          $code4 = substr($codeNoZero, 0, 4);
          $aliases[] = '{{COD_' . $code4 . $suffixPart . '}}';
          $aliases[] = '{{CTA_' . $code4 . $suffixPart . '}}';
          $aliases[] = '{{CUENTA_' . $code4 . $suffixPart . '}}';
        }
      }
      if (preg_match('/^\{\{N[0-9]+_(COD|CTA|CUENTA|CODIGO)_([0-9]{2,})(?:_(ACTUAL|COMPARAR|VAR_ABS|VAR_PCT))?\}\}$/', $token, $m) === 1) {
        $code = (string)($m[2] ?? '');
        $suffixPart = isset($m[3]) && trim((string)$m[3]) !== '' ? '_' . trim((string)$m[3]) : '';
        $aliases[] = '{{' . $code . $suffixPart . '}}';
        $aliases[] = '{{COD_' . $code . $suffixPart . '}}';
        $aliases[] = '{{CTA_' . $code . $suffixPart . '}}';
        $aliases[] = '{{CUENTA_' . $code . $suffixPart . '}}';
        $codeNoZero = ltrim($code, '0');
        if ($codeNoZero !== '' && $codeNoZero !== $code) {
          $aliases[] = '{{' . $codeNoZero . $suffixPart . '}}';
          $aliases[] = '{{COD_' . $codeNoZero . $suffixPart . '}}';
          $aliases[] = '{{CTA_' . $codeNoZero . $suffixPart . '}}';
          $aliases[] = '{{CUENTA_' . $codeNoZero . $suffixPart . '}}';
        }
        if (strlen($codeNoZero) > 4) {
          $code4 = substr($codeNoZero, 0, 4);
          $aliases[] = '{{' . $code4 . $suffixPart . '}}';
          $aliases[] = '{{COD_' . $code4 . $suffixPart . '}}';
          $aliases[] = '{{CTA_' . $code4 . $suffixPart . '}}';
          $aliases[] = '{{CUENTA_' . $code4 . $suffixPart . '}}';
        }
      }
      if (preg_match('/^\{\{N([0-9]+)_([A-Z0-9_]+)\}\}$/', $token, $m) === 1) {
        $noteNo = trim((string)($m[1] ?? ''));
        $tail = trim((string)($m[2] ?? ''));
        if ($noteNo !== '') {
          if (preg_match('/(?:^|_)(ACTUAL|COMPARAR|VAR_ABS|VAR_PCT|VARIACION_ABS|VARIACION_PCT|VARIACION_PORC|VAR_ABSOLUTA|VAR_PORCENTUAL|VAR_PORC)$/', $tail, $sm) === 1) {
            $rawSuffix = strtoupper(trim((string)($sm[1] ?? '')));
            $suffixMap = [
              'ACTUAL' => 'ACTUAL',
              'COMPARAR' => 'COMPARAR',
              'VAR_ABS' => 'VAR_ABS',
              'VARIACION_ABS' => 'VAR_ABS',
              'VAR_ABSOLUTA' => 'VAR_ABS',
              'VAR_PCT' => 'VAR_PCT',
              'VARIACION_PCT' => 'VAR_PCT',
              'VARIACION_PORC' => 'VAR_PCT',
              'VAR_PORCENTUAL' => 'VAR_PCT',
              'VAR_PORC' => 'VAR_PCT',
            ];
            $normalizedSuffix = (string)($suffixMap[$rawSuffix] ?? $rawSuffix);
            $suffixPart = '_' . $normalizedSuffix;
            $aliases[] = '{{N' . $noteNo . '_TOTAL' . $suffixPart . '}}';
            $aliases[] = '{{TOTAL' . $suffixPart . '}}';
          } elseif ($tail === 'TOTAL' || $tail === 'VALOR') {
            $aliases[] = '{{N' . $noteNo . '_TOTAL_ACTUAL}}';
            $aliases[] = '{{N' . $noteNo . '_TOTAL}}';
          } else {
            $aliases[] = '{{N' . $noteNo . '_TOTAL_ACTUAL}}';
            $aliases[] = '{{N' . $noteNo . '_TOTAL}}';
          }
        }
        if ($tail !== '') {
          if (preg_match('/([0-9]{3,})/', $tail, $cm) === 1) {
            $code = trim((string)($cm[1] ?? ''));
            $suffixPart = '';
            if (preg_match('/_(ACTUAL|COMPARAR|VAR_ABS|VAR_PCT)$/', $tail, $sm) === 1) {
              $suffixPart = '_' . trim((string)($sm[1] ?? ''));
            }
            $codeVariants = [];
            $codeVariants[$code] = $code;
            $noZero = ltrim($code, '0');
            if ($noZero !== '') {
              $codeVariants[$noZero] = $noZero;
              if (strlen($noZero) > 4) {
                $codeVariants[substr($noZero, 0, 4)] = substr($noZero, 0, 4);
                $codeVariants[substr($noZero, -4)] = substr($noZero, -4);
              }
            }
            foreach ($codeVariants as $codeVar) {
              $aliases[] = '{{COD_' . $codeVar . $suffixPart . '}}';
              $aliases[] = '{{CTA_' . $codeVar . $suffixPart . '}}';
              $aliases[] = '{{CUENTA_' . $codeVar . $suffixPart . '}}';
              $aliases[] = '{{' . $codeVar . $suffixPart . '}}';
            }
          }
        }
      }
      $unique = [];
      foreach ($aliases as $aliasToken) {
        $safe = strtoupper(trim((string)$aliasToken));
        if (preg_match('/^\{\{[A-Z0-9_]+\}\}$/', $safe) !== 1) {
          continue;
        }
        $unique[$safe] = $safe;
      }
      return array_values($unique);
    };
    $resolveDerived = function (string $token) use ($readTokenValue, $normalizedOverrides, $variables, $parseNumber): string {
      if (preg_match('/^\{\{([A-Z0-9_]+)_VAR_ABS\}\}$/', $token, $m) === 1) {
        $prefix = (string)($m[1] ?? '');
        $actualRaw = $readTokenValue('{{' . $prefix . '_ACTUAL}}', $normalizedOverrides, $variables);
        $compararRaw = $readTokenValue('{{' . $prefix . '_COMPARAR}}', $normalizedOverrides, $variables);
        $actual = $parseNumber($actualRaw);
        $comparar = $parseNumber($compararRaw);
        if ($actual !== null && $comparar !== null) {
          return $this->formatNoteNumber($actual - $comparar);
        }
      }
      if (preg_match('/^\{\{([A-Z0-9_]+)_VAR_PCT\}\}$/', $token, $m) === 1) {
        $prefix = (string)($m[1] ?? '');
        $actualRaw = $readTokenValue('{{' . $prefix . '_ACTUAL}}', $normalizedOverrides, $variables);
        $compararRaw = $readTokenValue('{{' . $prefix . '_COMPARAR}}', $normalizedOverrides, $variables);
        $actual = $parseNumber($actualRaw);
        $comparar = $parseNumber($compararRaw);
        if ($actual !== null && $comparar !== null) {
          $pct = abs($comparar) > 0.000001 ? ((($actual - $comparar) / abs($comparar)) * 100.0) : null;
          return $this->formatNotePercent($pct);
        }
      }
      return '';
    };
    $yearActualToken = trim((string)($variables['{{ANIO_ACTUAL}}'] ?? ''));
    $yearCompareToken = trim((string)($variables['{{ANIO_COMPARAR}}'] ?? ''));
    $resolveNoteTotalFallback = static function (string $token) use (
      $readTokenValue,
      $normalizedOverrides,
      $variables,
      $noteNumberHint,
      $yearActualToken,
      $yearCompareToken
    ): string {
      $normalized = strtoupper(trim($token));
      if (!preg_match('/^\{\{[A-Z0-9_]+\}\}$/', $normalized)) {
        return '';
      }

      $inner = trim($normalized, '{}');
      $innerIsNoteToken = preg_match('/^(?:N|NOTA_?)0*[0-9]+(?:_.*)?$/', $inner) === 1;

      $noteNo = $noteNumberHint;
      if (preg_match('/^(?:N|NOTA_?)0*([0-9]+)/', $inner, $m) === 1) {
        $noteNo = trim((string)($m[1] ?? ''));
      }
      if (preg_match('/^0*([0-9]+)$/', $noteNo, $m) === 1) {
        $noteNo = (string)($m[1] ?? '');
      }
      // Si el token no trae numero de nota, reutilizamos la nota actual (titulo).
      if ($noteNo === '' && !$innerIsNoteToken) {
        return '';
      }
      if ($noteNo === '') {
        return '';
      }

      $tokenTail = '';
      if (preg_match('/^(?:N|NOTA_?)0*[0-9]+_(.+)$/', $inner, $m) === 1) {
        $tokenTail = strtoupper(trim((string)($m[1] ?? '')));
      } elseif (!$innerIsNoteToken) {
        $tokenTail = strtoupper(trim($inner));
      }

      $suffix = 'ACTUAL';
      if (
        ($yearCompareToken !== '' && str_contains($normalized, '_' . $yearCompareToken))
        || str_contains($normalized, 'COMPAR')
        || str_contains($normalized, 'ANTERIOR')
      ) {
        $suffix = 'COMPARAR';
      } elseif (
        $yearActualToken !== '' && str_contains($normalized, '_' . $yearActualToken)
      ) {
        $suffix = 'ACTUAL';
      } elseif (
        (str_contains($normalized, 'VAR') || str_contains($normalized, 'DESV'))
        && (str_contains($normalized, 'PCT') || str_contains($normalized, 'PORC') || str_contains($normalized, 'PERCENT'))
      ) {
        $suffix = 'VAR_PCT';
      } elseif (str_contains($normalized, 'VAR') || str_contains($normalized, 'DESV')) {
        $suffix = 'VAR_ABS';
      }

      $candidates = [
        '{{N' . $noteNo . '_TOTAL_' . $suffix . '}}',
        '{{N' . $noteNo . '_' . $suffix . '}}',
        '{{N' . $noteNo . '_TOTAL}}',
      ];
      foreach ($candidates as $candidate) {
        $value = $readTokenValue($candidate, $normalizedOverrides, $variables);
        if ($value !== '') {
          return $value;
        }
      }

      $humanizeTail = static function (string $tail): string {
        $label = strtoupper(trim($tail));
        if ($label === '') {
          return '';
        }
        $label = preg_replace('/(?:^|_)(CUENTA|CONCEPTO|RUBRO|DETALLE|NOMBRE|DESCRIPCION|DESCRIP|ITEM)(?:_|$)/', ' ', $label) ?? $label;
        $label = preg_replace('/(?:^|_)(CODIGO|COD|CTA)(?:_|$)/', ' ', $label) ?? $label;
        $label = preg_replace('/_(ACTUAL|COMPARAR|VAR_ABS|VAR_PCT|VARIACION_ABS|VARIACION_PCT|VARIACION|TOTAL|ANIO_[0-9]{4}|20[0-9]{2})$/', '', $label) ?? $label;
        $label = preg_replace('/_[0-9]{2,}/', ' ', $label) ?? $label;
        $label = trim((string)(preg_replace('/[_\s]+/', ' ', $label) ?? $label));
        if ($label === '') {
          return '';
        }
        return ucwords(strtolower($label));
      };

      $isLikelyText = $tokenTail !== ''
        && preg_match('/(?:CUENTA|CONCEPTO|RUBRO|DETALLE|NOMBRE|DESCRIP|ITEM)/', $tokenTail) === 1;
      if ($isLikelyText) {
        $label = $humanizeTail($tokenTail);
        if ($label !== '') {
          return $label;
        }
      }

      $isLikelyNumeric = $tokenTail === ''
        || preg_match('/(?:ACTUAL|COMPARAR|VAR|DESV|PCT|PORC|20[0-9]{2}|^[0-9_]+$)/', $tokenTail) === 1;

      if (!$isLikelyNumeric) {
        $label = $humanizeTail($tokenTail);
        if ($label !== '') {
          return $label;
        }
      }

      // Si no hay dato puntual, devolvemos un valor neutro para no dejar variables pendientes.
      return $suffix === 'VAR_PCT' ? '0,00%' : '0,00';
    };

    $resolvedText = $detail;
    foreach ($tokenList as $token) {
      $value = $readTokenValue($token, $normalizedOverrides, $variables);
      if ($value === '') {
        foreach ($aliasCandidates($token) as $aliasToken) {
          $value = $readTokenValue((string)$aliasToken, $normalizedOverrides, $variables);
          if ($value !== '') {
            break;
          }
        }
      }
      if ($value === '') {
        $value = $resolveDerived($token);
      }
      if ($value === '') {
        $value = $resolveNoteTotalFallback($token);
      }
      if ($value !== '') {
        $resolved[] = $token;
        $resolvedValues[$token] = $value;
        $resolvedText = str_ireplace($token, $value, $resolvedText);
      } else {
        $unresolved[] = $token;
      }
    }
    $resolvedText = preg_replace('/\s*\[Variables:\s*[^\]]*\]\s*/iu', ' ', $resolvedText) ?? $resolvedText;
    $resolvedText = preg_replace('/\s{2,}/', ' ', $resolvedText) ?? $resolvedText;
    $resolvedText = trim($resolvedText);

    return [
      'text' => $resolvedText,
      'has_text' => trim($detail) !== '',
      'token_count' => count($tokenList),
      'resolved_count' => count($resolved),
      'unresolved_count' => count($unresolved),
      'resolved_tokens' => $resolved,
      'unresolved_tokens' => $unresolved,
      'resolved_values' => $resolvedValues,
    ];
  }

  private function formatNoteNumber(float $value): string
  {
    return number_format($value, 2, ',', '.');
  }

  private function formatNotePercent(?float $value): string
  {
    if ($value === null) {
      return 'N/A';
    }
    return number_format($value, 2, ',', '.') . '%';
  }

  private function parsePostedOverrides(mixed $tokensInput, mixed $valuesInput): array
  {
    $tokens = is_array($tokensInput) ? $tokensInput : (is_string($tokensInput) ? [$tokensInput] : []);
    $values = is_array($valuesInput) ? $valuesInput : (is_string($valuesInput) ? [$valuesInput] : []);
    $out = [];
    $total = max(count($tokens), count($values));
    for ($index = 0; $index < $total; $index++) {
      $token = strtoupper(trim((string)($tokens[$index] ?? '')));
      if (preg_match('/^\{\{[A-Z0-9_]+\}\}$/', $token) !== 1) {
        continue;
      }
      $value = substr(trim((string)($values[$index] ?? '')), 0, 255);
      if ($value === '') {
        continue;
      }
      $out[$token] = $value;
    }
    return $out;
  }

  private function previousQuarter(int $year, int $quarter): array
  {
    $safeYear = max(1900, $year);
    $safeQuarter = max(1, min(4, $quarter));
    if ($safeQuarter > 1) {
      return [$safeYear, $safeQuarter - 1];
    }
    return [max(1900, $safeYear - 1), 4];
  }

  private function copyNotesFromPreviousQuarter(
    EstadosFinancierosNotasRepository $notasRepository,
    int $areaId,
    int $targetYear,
    int $targetQuarter
  ): array {
    if ($areaId <= 0 || $targetYear <= 0 || $targetQuarter < 1 || $targetQuarter > 4) {
      throw new \RuntimeException('Parametros invalidos para copiar notas.');
    }
    [$sourceYear, $sourceQuarter] = $this->previousQuarter($targetYear, $targetQuarter);
    $sourceRows = $notasRepository->listByPeriod($areaId, $sourceYear, $sourceQuarter);
    if ($sourceRows === []) {
      throw new \RuntimeException('No hay notas en el corte anterior para copiar.');
    }
    $targetRows = $notasRepository->listByPeriod($areaId, $targetYear, $targetQuarter);
    $targetByKey = [];
    foreach ($targetRows as $targetRow) {
      $key = strtolower(trim((string)($targetRow['tipo'] ?? 'general'))) . '|'
        . strtolower(trim((string)($targetRow['titulo'] ?? '')));
      if ($key !== '|') {
        $targetByKey[$key] = $targetRow;
      }
    }

    $sourceIds = array_values(array_filter(array_map(
      static fn(array $row): int => (int)($row['id'] ?? 0),
      $sourceRows
    ), static fn(int $id): bool => $id > 0));
    $sourceOverridesById = $notasRepository->listOverridesByNoteIds($sourceIds);

    $created = 0;
    $updated = 0;
    $skipped = 0;
    foreach ($sourceRows as $sourceRow) {
      $sourceId = (int)($sourceRow['id'] ?? 0);
      $type = (string)($sourceRow['tipo'] ?? 'general');
      $title = (string)($sourceRow['titulo'] ?? '');
      $detail = (string)($sourceRow['detalle'] ?? '');
      $origin = (string)($sourceRow['origen'] ?? '');
      $order = (int)($sourceRow['orden_vis'] ?? 100);
      $key = strtolower(trim($type)) . '|' . strtolower(trim($title));
      $overrides = (array)($sourceOverridesById[$sourceId] ?? []);

      if (isset($targetByKey[$key])) {
        $targetId = (int)($targetByKey[$key]['id'] ?? 0);
        if ($targetId <= 0) {
          $skipped++;
          continue;
        }
        $ok = $notasRepository->update($targetId, $areaId, $targetYear, $targetQuarter, $type, $title, $detail, $origin, $order);
        if ($ok) {
          $notasRepository->replaceOverrides($targetId, $overrides);
          $updated++;
        } else {
          $skipped++;
        }
        continue;
      }

      $newId = $notasRepository->create($areaId, $targetYear, $targetQuarter, $type, $title, $detail, $origin, $order);
      if ($newId > 0) {
        $notasRepository->replaceOverrides($newId, $overrides);
        $created++;
      } else {
        $skipped++;
      }
    }

    return [
      'created' => $created,
      'updated' => $updated,
      'skipped' => $skipped,
      'source_year' => $sourceYear,
      'source_quarter' => $sourceQuarter,
      'source_label' => 'anio ' . $sourceYear . ', mes corte ' . (int)max(1, min(12, $sourceQuarter * 3)),
    ];
  }

  private function applyBaseVariablesToPeriodNotes(
    EstadosFinancierosNotasRepository $notasRepository,
    int $areaId,
    int $year,
    int $quarter,
    int $compareYear
  ): array {
    if ($areaId <= 0 || $year <= 0 || $quarter < 1 || $quarter > 4) {
      throw new \RuntimeException('Parametros invalidos para aplicar variables base.');
    }
    $rows = $notasRepository->listByPeriod($areaId, $year, $quarter);
    if ($rows === []) {
      throw new \RuntimeException('No hay notas para aplicar variables en este periodo.');
    }

    $updated = 0;
    $unchanged = 0;
    $failed = 0;
    foreach ($rows as $row) {
      $noteId = (int)($row['id'] ?? 0);
      if ($noteId <= 0) {
        $failed++;
        continue;
      }
      $type = (string)($row['tipo'] ?? 'general');
      $title = (string)($row['titulo'] ?? '');
      $detail = (string)($row['detalle'] ?? '');
      $source = (string)($row['origen'] ?? '');
      $order = (int)($row['orden_vis'] ?? 100);

      $normalized = $this->injectBaseVariablesIntoDetail($detail, $type, $title, $year, $compareYear, $quarter);
      $newDetail = trim((string)($normalized['detail'] ?? $detail));
      if ($newDetail === '' || $newDetail === trim($detail)) {
        $unchanged++;
        continue;
      }

      $ok = $notasRepository->update(
        $noteId,
        $areaId,
        $year,
        $quarter,
        $type,
        $title,
        $newDetail,
        $source,
        $order
      );
      if ($ok) {
        $updated++;
      } else {
        $failed++;
      }
    }

    return [
      'updated' => $updated,
      'unchanged' => $unchanged,
      'failed' => $failed,
    ];
  }

  private function renumberPeriodNotesConsecutively(
    EstadosFinancierosNotasRepository $notasRepository,
    int $areaId,
    int $year,
    int $quarter
  ): array {
    if ($areaId <= 0 || $year <= 0 || $quarter < 1 || $quarter > 4) {
      throw new \RuntimeException('Parametros invalidos para renumerar notas.');
    }
    $rows = $notasRepository->listByPeriod($areaId, $year, $quarter);
    if ($rows === []) {
      throw new \RuntimeException('No hay notas para renumerar en este periodo.');
    }

    $updated = 0;
    $unchanged = 0;
    $failed = 0;
    $sequence = 1;
    $order = 100;

    foreach ($rows as $row) {
      $noteId = (int)($row['id'] ?? 0);
      if ($noteId <= 0) {
        $failed++;
        continue;
      }
      $type = (string)($row['tipo'] ?? 'general');
      $title = (string)($row['titulo'] ?? '');
      $detail = (string)($row['detalle'] ?? '');
      $source = (string)($row['origen'] ?? '');
      $currentOrder = (int)($row['orden_vis'] ?? 100);

      $isSpecialIntro = $this->isSpecialIntroNoteTitle($title);
      $newTitle = $this->buildConsecutiveNoteTitle($title, $sequence, $isSpecialIntro);
      if (!$isSpecialIntro) {
        $sequence++;
      }

      $targetOrder = max(1, $order);
      $order += 10;

      if (trim($newTitle) === trim($title) && $targetOrder === $currentOrder) {
        $unchanged++;
        continue;
      }

      $ok = $notasRepository->update(
        $noteId,
        $areaId,
        $year,
        $quarter,
        $type,
        $newTitle,
        $detail,
        $source,
        $targetOrder
      );
      if ($ok) {
        $updated++;
      } else {
        $failed++;
      }
    }

    return [
      'updated' => $updated,
      'unchanged' => $unchanged,
      'failed' => $failed,
      'last_number' => max(0, $sequence - 1),
    ];
  }

  private function isSpecialIntroNoteTitle(string $title): bool
  {
    $normalized = strtoupper(trim((string)preg_replace('/\s+/', ' ', $title)));
    if ($normalized === '') {
      return false;
    }
    if (str_starts_with($normalized, 'NOTA S')) {
      return true;
    }
    if (str_starts_with($normalized, 'NOTAS -') || str_starts_with($normalized, 'NOTAS:')) {
      return true;
    }
    if (str_starts_with($normalized, 'NOTAS A ')) {
      return true;
    }
    return false;
  }

  private function buildConsecutiveNoteTitle(string $title, int $sequence, bool $isSpecialIntro): string
  {
    $cleanTitle = trim((string)preg_replace('/\s+/', ' ', $title));
    if ($cleanTitle === '') {
      $cleanTitle = 'Nota';
    }

    $body = (string)(preg_replace('/^\s*NOTA\s*[0-9A-Z\.]+\s*[-:\.]?\s*/iu', '', $cleanTitle) ?? $cleanTitle);
    $body = trim((string)preg_replace('/^\s*NOTAS?\s*[-:\.]?\s*/iu', '', $body));
    $body = trim($body, " \t\n\r\0\x0B-:.");
    if ($body === '') {
      $body = $cleanTitle;
    }

    if ($isSpecialIntro) {
      return 'NOTA S - ' . $body;
    }
    return 'NOTA ' . max(1, $sequence) . ' - ' . $body;
  }

  private function injectBaseVariablesIntoDetail(
    string $detail,
    string $type,
    string $title,
    int $year,
    int $compareYear,
    int $quarter
  ): array {
    $original = trim($detail);
    if ($original === '') {
      return ['detail' => $detail, 'changed' => false];
    }

    $updated = $original;
    $currentYearPattern = '/\b' . preg_quote((string)$year, '/') . '\b/u';
    $compareYearPattern = '/\b' . preg_quote((string)$compareYear, '/') . '\b/u';
    $updated = (string)(preg_replace($currentYearPattern, '{{ANIO_ACTUAL}}', $updated) ?? $updated);
    $updated = (string)(preg_replace($compareYearPattern, '{{ANIO_COMPARAR}}', $updated) ?? $updated);

    $quarterPatternA = '/\bT\s*' . preg_quote((string)$quarter, '/') . '\b/ui';
    $quarterPatternB = '/\bTRIMESTRE\s*' . preg_quote((string)$quarter, '/') . '\b/ui';
    $updated = (string)(preg_replace($quarterPatternA, '{{TRIMESTRE}}', $updated) ?? $updated);
    $updated = (string)(preg_replace($quarterPatternB, '{{TRIMESTRE}}', $updated) ?? $updated);

    $tokens = $this->extractNoteTokens($updated);
    if ($tokens === []) {
      $template = $this->inferDefaultTemplateByNote($type, $title, $updated);
      if ($template !== '') {
        $updated = rtrim($updated);
        if (!str_ends_with($updated, '.')) {
          $updated .= '.';
        }
        $updated .= ' ' . $template;
      }
    }

    $changed = trim($updated) !== trim($original);
    return ['detail' => $updated, 'changed' => $changed];
  }

  private function inferDefaultTemplateByNote(string $type, string $title, string $detail): string
  {
    $haystack = strtoupper(trim($type . ' ' . $title . ' ' . $detail));
    $baseLine = 'Corte {{PERIODO_TRIMESTRE}} de {{ANIO_ACTUAL}} vs {{ANIO_COMPARAR}}.';

    if (str_contains($haystack, 'INGRESO') && str_contains($haystack, 'NO OPERACION')) {
      return $baseLine . ' Ingresos no operacionales: {{INGRESOS_NO_OPERACIONALES}} (Ppto {{INGRESOS_NO_OPERACIONALES_PRESUPUESTO}}, Desv {{INGRESOS_NO_OPERACIONALES_DESVIACION}}, Var {{INGRESOS_NO_OPERACIONALES_VAR_PCT}}).';
    }
    if (str_contains($haystack, 'INGRESO') && str_contains($haystack, 'OPERACION')) {
      return $baseLine . ' Ingresos operacionales: {{INGRESOS_OPERACIONALES}} (Ppto {{INGRESOS_OPERACIONALES_PRESUPUESTO}}, Desv {{INGRESOS_OPERACIONALES_DESVIACION}}, Var {{INGRESOS_OPERACIONALES_VAR_PCT}}).';
    }
    if (str_contains($haystack, 'EGRESO') || str_contains($haystack, 'GASTO')) {
      return $baseLine . ' Egresos operacionales: {{EGRESOS_OPERACIONALES}} (Ppto {{EGRESOS_OPERACIONALES_PRESUPUESTO}}, Desv {{EGRESOS_OPERACIONALES_DESVIACION}}, Var {{EGRESOS_OPERACIONALES_VAR_PCT}}).';
    }
    if (str_contains($haystack, 'UTILIDAD OPERACION')) {
      return $baseLine . ' Utilidad operacional: {{UTILIDAD_OPERACIONAL}} (Ppto {{UTILIDAD_OPERACIONAL_PRESUPUESTO}}, Desv {{UTILIDAD_OPERACIONAL_DESVIACION}}, Var {{UTILIDAD_OPERACIONAL_VAR_PCT}}).';
    }
    if (str_contains($haystack, 'RESULTADO ANTES') || str_contains($haystack, 'IMPUEST')) {
      return $baseLine . ' Resultado antes de impuestos: {{RESULTADO_ANTES_IMPUESTOS}} (Ppto {{RESULTADO_ANTES_IMPUESTOS_PRESUPUESTO}}, Desv {{RESULTADO_ANTES_IMPUESTOS_DESVIACION}}, Var {{RESULTADO_ANTES_IMPUESTOS_VAR_PCT}}).';
    }
    if (str_contains($haystack, 'ACTIVO') || str_contains($haystack, 'PASIVO') || str_contains($haystack, 'PATRIMONIO') || str_contains($haystack, 'BALANCE')) {
      return $baseLine . ' Valor actual {{BALANCE_TOTAL_ACTUAL}}, comparativo {{BALANCE_TOTAL_COMPARAR}} y variacion {{BALANCE_VAR_ABS}} ({{BALANCE_VAR_PCT}}).';
    }

    $normalizedType = strtolower(trim($type));
    if ($normalizedType === 'resultado') {
      return $baseLine . ' Valor actual {{INGRESOS_TOTALES}}, comparativo {{INGRESOS_TOTALES_ACUM_PRESUPUESTO}} y variacion {{INGRESOS_TOTALES_VAR_PCT}}.';
    }
    if ($normalizedType === 'balance') {
      return $baseLine . ' Valor actual {{VALOR_ACTUAL}}, comparativo {{VALOR_COMPARAR}} y variacion {{VARIACION_ABS}} ({{VARIACION_PCT}}).';
    }
    return $baseLine;
  }

  private function extractNoteTokens(string $text): array
  {
    $tokens = [];
    preg_match_all('/\{\{[A-Z0-9_]+\}\}/i', strtoupper($text), $matches);
    foreach ((array)($matches[0] ?? []) as $tokenRaw) {
      $token = strtoupper(trim((string)$tokenRaw));
      if ($token !== '') {
        $tokens[$token] = $token;
      }
    }
    return array_values($tokens);
  }

  private function parseLockedVariables(string $raw): array
  {
    $tokens = [];
    $parts = explode('|', trim($raw));
    foreach ($parts as $part) {
      $token = trim((string)$part);
      if ($token === '') {
        continue;
      }
      if (preg_match('/^\{\{[A-Z0-9_]+\}\}$/i', $token) !== 1) {
        continue;
      }
      $tokens[strtoupper($token)] = strtoupper($token);
    }
    return array_values($tokens);
  }

  private function extractOfficialNoteNumberFromTitle(string $title): string
  {
    if (preg_match('/\bNOTA\s*(S|[0-9]+(?:\.[0-9]+)?[A-Z]?)/iu', strtoupper($title), $matches) === 1) {
      return strtoupper(trim((string)($matches[1] ?? '')));
    }
    return '';
  }

  private function appendBalanceDerivedVariables(array &$variables, array $balanceRows): void
  {
    foreach ($balanceRows as $row) {
      if (!is_array($row)) {
        continue;
      }
      $name = trim((string)($row['nombre'] ?? ''));
      if ($name === '') {
        continue;
      }
      $metrics = $this->extractBalanceMetrics($row);
      $aliases = $this->balanceRowAliases($name);
      foreach ($aliases as $alias) {
        $this->appendMetricsForPrefix($variables, $alias, $metrics);
      }
      $code = $this->normalizeVariableFragment((string)($row['codigo'] ?? ''));
      if ($code !== '') {
        $this->appendMetricsForPrefix($variables, 'COD_' . $code, $metrics);
      }
    }
  }

  private function balanceRowsForNoteVariables(array $balanceReport): array
  {
    $rows = [];
    $seen = [];

    foreach ((array)($balanceReport['structured_rows'] ?? []) as $row) {
      if (!is_array($row)) {
        continue;
      }
      $code = trim((string)($row['codigo'] ?? ''));
      $name = trim((string)($row['nombre'] ?? ''));
      if ($code === '' || $name === '') {
        continue;
      }
      $level = max(1, (int)($row['nivel'] ?? 1));
      $key = 'S|' . $level . '|' . $code . '|' . strtoupper($name);
      if (isset($seen[$key])) {
        continue;
      }
      $seen[$key] = true;
      $rows[] = [
        'nivel' => $level,
        'codigo' => $code,
        'nombre' => $name,
        'total_year' => (float)($row['total_year'] ?? 0.0),
        'total_compare_year' => (float)($row['total_compare_year'] ?? 0.0),
        'variacion_absoluta' => array_key_exists('variacion_absoluta', $row)
          ? (float)$row['variacion_absoluta']
          : ((float)($row['total_year'] ?? 0.0) - (float)($row['total_compare_year'] ?? 0.0)),
        'variacion_relativa_pct' => array_key_exists('variacion_relativa_pct', $row) && $row['variacion_relativa_pct'] !== null
          ? (float)$row['variacion_relativa_pct']
          : null,
      ];
    }

    foreach ((array)($balanceReport['account_rows'] ?? []) as $row) {
      if (!is_array($row)) {
        continue;
      }
      $code = preg_replace('/\D+/', '', (string)($row['cuenta_aux'] ?? ($row['codigo'] ?? ''))) ?? '';
      $code = trim($code);
      $name = trim((string)($row['nombre'] ?? ''));
      if ($code === '' || $name === '') {
        continue;
      }
      $yearValue = (float)($row['total_year'] ?? 0.0);
      $compareValue = (float)($row['total_compare_year'] ?? 0.0);
      $variation = array_key_exists('variacion_absoluta', $row)
        ? (float)$row['variacion_absoluta']
        : ($yearValue - $compareValue);
      $variationPct = array_key_exists('variacion_relativa_pct', $row) && $row['variacion_relativa_pct'] !== null
        ? (float)$row['variacion_relativa_pct']
        : (abs($compareValue) > 0.000001 ? (($variation / abs($compareValue)) * 100.0) : null);
      $key = 'A|3|' . $code . '|' . strtoupper($name);
      if (isset($seen[$key])) {
        continue;
      }
      $seen[$key] = true;
      $rows[] = [
        'nivel' => 3,
        'codigo' => $code,
        'nombre' => $name,
        'total_year' => $yearValue,
        'total_compare_year' => $compareValue,
        'variacion_absoluta' => $variation,
        'variacion_relativa_pct' => $variationPct,
      ];
    }

    return $rows;
  }

  private function appendNoteCategoryVariables(array &$variables, array $balanceRows): void
  {
    $definitions = [
      8 => [
        'keywords' => ['EFECTIVO', 'CAJA', 'BANCO', 'INVERSION', 'EQUIVALENTE'],
        'prefixes' => ['11'],
      ],
      9 => [
        'keywords' => ['COBRAR', 'CARTERA', 'ARRENDAT', 'ANTICIP', 'TERCER'],
        'prefixes' => ['13', '14'],
      ],
      10 => [
        'keywords' => ['PROPIEDAD', 'PLANTA', 'EQUIPO', 'TERRENO', 'CONSTRUCCION', 'EDIFIC', 'DEPRECIACION'],
        'prefixes' => ['15'],
      ],
      11 => [
        'keywords' => ['PASIVO_FINANCI', 'OBLIGACION_FINANCI', 'PRESTAMO', 'LEASING', 'CREDITO'],
        'prefixes' => ['21', '22', '23'],
      ],
      12 => [
        'keywords' => ['PASIVO_NO_FINANCI', 'PROVEEDOR', 'CUENTAS_PAGAR', 'RETENCION', 'IMPUESTO'],
        'prefixes' => ['26', '27', '28', '29'],
      ],
      13 => [
        'keywords' => ['IMPUEST', 'GRAVAMEN', 'TASA', 'RETENCION'],
        'prefixes' => ['24'],
      ],
      14 => [
        'keywords' => ['BENEFICIO', 'EMPLEAD', 'NOMINA', 'CESANTIA', 'VACACION', 'PRIMA'],
        'prefixes' => ['25'],
      ],
      15 => [
        'keywords' => ['PATRIMONIO', 'CAPITAL', 'RESERVA', 'UTILIDAD'],
        'prefixes' => ['31', '32', '33', '34', '35', '36', '37', '38'],
      ],
    ];

    foreach ($definitions as $noteNumber => $definition) {
      $keywords = is_array($definition) ? (array)($definition['keywords'] ?? []) : [];
      $prefixes = is_array($definition) ? (array)($definition['prefixes'] ?? []) : [];
      $matchedPrefixMajor = [];
      $matchedPrefixLeaf = [];
      $matchedPrefixAny = [];
      $matchedKeywordMajor = [];
      $matchedKeywordLeaf = [];
      $matchedKeywordAny = [];
      foreach ($balanceRows as $row) {
        if (!is_array($row)) {
          continue;
        }
        $name = trim((string)($row['nombre'] ?? ''));
        if ($name === '') {
          continue;
        }
        $metricsFilter = $this->extractBalanceMetrics((array)$row);
        $actualFilter = (float)($metricsFilter['actual'] ?? 0.0);
        $compararFilter = (float)($metricsFilter['comparar'] ?? 0.0);
        if (abs($actualFilter) <= 0.009 && abs($compararFilter) <= 0.009) {
          continue;
        }
        $aliases = $this->balanceRowAliases($name);
        $haystack = ' ' . implode(' ', $aliases) . ' ';
        $code = preg_replace('/\D+/', '', (string)($row['codigo'] ?? '')) ?? '';
        $level = (int)($row['nivel'] ?? 0);
        $matchesKeyword = false;
        foreach ($keywords as $keyword) {
          if (str_contains($haystack, (string)$keyword)) {
            $matchesKeyword = true;
            break;
          }
        }
        $matchesPrefix = false;
        foreach ($prefixes as $prefix) {
          $cleanPrefix = preg_replace('/\D+/', '', (string)$prefix) ?? '';
          if ($cleanPrefix === '' || $code === '' || $level < 2) {
            continue;
          }
          if (str_starts_with($code, $cleanPrefix)) {
            $matchesPrefix = true;
            break;
          }
        }
        if (!$matchesKeyword && !$matchesPrefix) {
          continue;
        }
        if ($matchesPrefix) {
          $matchedPrefixAny[] = $row;
          if ($level === 2) {
            $matchedPrefixMajor[] = $row;
          } elseif ($level >= 3) {
            $matchedPrefixLeaf[] = $row;
          }
        }
        if ($matchesKeyword) {
          $matchedKeywordAny[] = $row;
          if ($level === 2) {
            $matchedKeywordMajor[] = $row;
          } elseif ($level >= 3) {
            $matchedKeywordLeaf[] = $row;
          }
        }
      }

      // Regla: primero prefijos contables (mas preciso), luego palabras clave.
      // Para detalle de notas priorizamos auxiliares (3+) y solo caemos a mayor cuando no existan.
      if ($matchedPrefixLeaf !== []) {
        $rowsToUse = $matchedPrefixLeaf;
      } elseif ($matchedPrefixMajor !== []) {
        $rowsToUse = $matchedPrefixMajor;
      } elseif ($matchedPrefixAny !== []) {
        $rowsToUse = $matchedPrefixAny;
      } elseif ($matchedKeywordLeaf !== []) {
        $rowsToUse = $matchedKeywordLeaf;
      } elseif ($matchedKeywordMajor !== []) {
        $rowsToUse = $matchedKeywordMajor;
      } else {
        $rowsToUse = $matchedKeywordAny;
      }
      if ($rowsToUse === []) {
        continue;
      }

      $totalActual = 0.0;
      $totalCompare = 0.0;
      foreach ($rowsToUse as $row) {
        $metrics = $this->extractBalanceMetrics((array)$row);
        $totalActual += (float)($metrics['actual'] ?? 0.0);
        $totalCompare += (float)($metrics['comparar'] ?? 0.0);
        $name = trim((string)($row['nombre'] ?? ''));
        foreach ($this->balanceRowAliases($name) as $alias) {
          $this->appendMetricsForPrefix($variables, 'N' . $noteNumber . '_' . $alias, $metrics);
        }
        $code = $this->normalizeVariableFragment((string)($row['codigo'] ?? ''));
        if ($code !== '') {
          $this->appendMetricsForPrefix($variables, 'N' . $noteNumber . '_' . $code, $metrics);
          $this->appendMetricsForPrefix($variables, 'N' . $noteNumber . '_COD_' . $code, $metrics);
          $this->appendMetricsForPrefix($variables, 'N' . $noteNumber . '_CTA_' . $code, $metrics);
          $this->appendMetricsForPrefix($variables, 'N' . $noteNumber . '_CUENTA_' . $code, $metrics);
        }
      }
      $totalAbs = $totalActual - $totalCompare;
      $totalPct = abs($totalCompare) > 0.000001 ? (($totalAbs / abs($totalCompare)) * 100.0) : null;
      $this->appendMetricsForPrefix($variables, 'N' . $noteNumber . '_TOTAL', [
        'actual' => $totalActual,
        'comparar' => $totalCompare,
        'var_abs' => $totalAbs,
        'var_pct' => $totalPct,
      ]);
    }
  }

  private function appendNoteCategoryAliasVariables(array &$variables): void
  {
    $groups = [
      'N8_TOTAL' => ['EFECTIVO', 'EFECTIVO_Y_EQUIVALENTES', 'EFECTIVO_EQUIVALENTES', 'DISPONIBLE', 'CAJA_BANCOS'],
      'N9_TOTAL' => ['CUENTAS_POR_COBRAR', 'CARTERA', 'DEUDORES', 'DEUDORES_VARIOS'],
      'N12_TOTAL' => [
        'PASIVOS_NO_FINANCIEROS',
        'PASIVO_NO_FINANCIERO',
        'OBLIGACIONES_NO_FINANCIERAS',
        'CUENTAS_POR_PAGAR',
        'PROVEEDORES',
        'ANTICIPOS_CLIENTES',
        'RETENCIONES_E_IMPUESTOS'
      ],
      'N15_TOTAL' => [
        'PATRIMONIO',
        'PATRIMONIO_TOTAL',
        'PATRIMONIO_NETO',
        'CAPITAL_Y_RESERVAS',
        'CAPITAL_SOCIAL',
        'RESERVAS',
        'RESULTADOS_ACUMULADOS',
        'RESULTADO_DEL_EJERCICIO',
        'UTILIDADES_ACUMULADAS'
      ],
    ];
    $suffixes = ['', '_ACTUAL', '_COMPARAR', '_VAR_ABS', '_VAR_PCT'];

    foreach ($groups as $sourcePrefix => $aliases) {
      foreach ($suffixes as $suffix) {
        $sourceToken = '{{' . $sourcePrefix . $suffix . '}}';
        if (!isset($variables[$sourceToken]) || trim((string)$variables[$sourceToken]) === '') {
          continue;
        }
        $sourceValue = (string)$variables[$sourceToken];
        foreach ($aliases as $aliasPrefix) {
          $targetToken = '{{' . $aliasPrefix . $suffix . '}}';
          if (!isset($variables[$targetToken]) || trim((string)$variables[$targetToken]) === '') {
            $variables[$targetToken] = $sourceValue;
          }
        }
      }
    }
  }

  private function defaultFlowAuditControls(): array
  {
    return [
      [
        'codigo' => 'CONCILIACION_FLUJO',
        'control' => 'Conciliacion metodo directo vs indirecto',
        'tooltip' => 'Valida que la variacion de efectivo concilie con ambos metodos del flujo.',
      ],
      [
        'codigo' => 'CAPITAL_TRABAJO',
        'control' => 'Capital de trabajo (13/14/22/23/24/25/26/28)',
        'tooltip' => 'Revisa cartera, inventarios y cuentas por pagar por su impacto directo en caja.',
      ],
      [
        'codigo' => 'NO_CAJA_CLASIFICACION',
        'control' => 'Partidas no caja y reclasificaciones',
        'tooltip' => 'Depreciacion, provisiones y reclasificaciones no deben distorsionar el flujo operativo.',
      ],
      [
        'codigo' => 'INVERSION_FINANCIACION',
        'control' => 'Cobertura de inversion con operacion + financiacion',
        'tooltip' => 'Confirma si la caja operativa y la financiacion cubren la inversion del periodo.',
      ],
      [
        'codigo' => 'CAPACIDAD_DEUDA',
        'control' => 'Capacidad de deuda y sostenibilidad de caja',
        'tooltip' => 'Evalua si la caja libre y la necesidad de financiacion son sostenibles.',
      ],
    ];
  }

  private function parseFlowAuditPostedRows(
    mixed $controlInput,
    mixed $stateInput,
    mixed $responsableInput,
    mixed $observacionInput
  ): array {
    $controls = is_array($controlInput) ? $controlInput : [];
    $states = is_array($stateInput) ? $stateInput : [];
    $responsables = is_array($responsableInput) ? $responsableInput : [];
    $observaciones = is_array($observacionInput) ? $observacionInput : [];
    $allowedStates = array_fill_keys(['pendiente', 'ok', 'observacion', 'no_aplica'], true);

    $rows = [];
    foreach ($controls as $index => $controlRaw) {
      $code = strtoupper(trim((string)(preg_replace('/[^A-Z0-9_]+/i', '_', (string)$controlRaw) ?? '')));
      $code = trim((string)(preg_replace('/_+/', '_', $code) ?? $code), '_');
      if ($code === '') {
        continue;
      }
      $state = strtolower(trim((string)($states[$index] ?? 'pendiente')));
      if (!isset($allowedStates[$state])) {
        $state = 'pendiente';
      }
      $responsable = substr(trim((string)($responsables[$index] ?? '')), 0, 180);
      $observacion = substr(trim((string)($observaciones[$index] ?? '')), 0, 5000);
      $rows[$code] = [
        'control_codigo' => $code,
        'estado' => $state,
        'responsable' => $responsable,
        'observacion' => $observacion,
      ];
    }

    return array_values($rows);
  }

  private function buildFlowAuditViewData(array $catalog, array $savedRows, array $historyRows): array
  {
    $allowedStates = array_fill_keys(['pendiente', 'ok', 'observacion', 'no_aplica'], true);
    $catalogByCode = [];
    foreach ($catalog as $item) {
      if (!is_array($item)) {
        continue;
      }
      $code = strtoupper(trim((string)($item['codigo'] ?? '')));
      if ($code === '') {
        continue;
      }
      $catalogByCode[$code] = [
        'codigo' => $code,
        'control' => trim((string)($item['control'] ?? 'Control')),
        'tooltip' => trim((string)($item['tooltip'] ?? '')),
      ];
    }

    $savedByCode = [];
    foreach ($savedRows as $row) {
      if (!is_array($row)) {
        continue;
      }
      $code = strtoupper(trim((string)($row['control_codigo'] ?? '')));
      if ($code === '') {
        continue;
      }
      $state = strtolower(trim((string)($row['estado'] ?? 'pendiente')));
      if (!isset($allowedStates[$state])) {
        $state = 'pendiente';
      }
      $savedByCode[$code] = [
        'estado' => $state,
        'responsable' => trim((string)($row['responsable'] ?? '')),
        'observacion' => trim((string)($row['observacion'] ?? '')),
        'updated_at' => trim((string)($row['updated_at'] ?? '')),
      ];
    }

    $rows = [];
    $summary = [
      'total' => 0,
      'ok' => 0,
      'observacion' => 0,
      'pendiente' => 0,
      'no_aplica' => 0,
    ];
    foreach ($catalogByCode as $code => $item) {
      $saved = (array)($savedByCode[$code] ?? []);
      $state = strtolower(trim((string)($saved['estado'] ?? 'pendiente')));
      if (!isset($allowedStates[$state])) {
        $state = 'pendiente';
      }
      $rows[] = [
        'codigo' => $code,
        'control' => (string)($item['control'] ?? 'Control'),
        'tooltip' => (string)($item['tooltip'] ?? ''),
        'estado' => $state,
        'responsable' => trim((string)($saved['responsable'] ?? '')),
        'observacion' => trim((string)($saved['observacion'] ?? '')),
        'updated_at' => trim((string)($saved['updated_at'] ?? '')),
      ];
      $summary['total']++;
      if (!isset($summary[$state])) {
        $summary[$state] = 0;
      }
      $summary[$state]++;
    }

    $history = [];
    foreach ($historyRows as $historyRow) {
      if (!is_array($historyRow)) {
        continue;
      }
      $rawItems = isset($historyRow['items']) && is_array($historyRow['items'])
        ? $historyRow['items']
        : [];
      $itemRows = [];
      $itemSummary = [
        'ok' => 0,
        'observacion' => 0,
        'pendiente' => 0,
        'no_aplica' => 0,
      ];
      foreach ($rawItems as $rawItem) {
        if (!is_array($rawItem)) {
          continue;
        }
        $code = strtoupper(trim((string)($rawItem['control_codigo'] ?? $rawItem['codigo'] ?? '')));
        if ($code === '') {
          continue;
        }
        $state = strtolower(trim((string)($rawItem['estado'] ?? 'pendiente')));
        if (!isset($allowedStates[$state])) {
          $state = 'pendiente';
        }
        if (!isset($itemSummary[$state])) {
          $itemSummary[$state] = 0;
        }
        $itemSummary[$state]++;
        $catalogItem = (array)($catalogByCode[$code] ?? []);
        $itemRows[] = [
          'codigo' => $code,
          'control' => (string)($catalogItem['control'] ?? $code),
          'estado' => $state,
          'responsable' => trim((string)($rawItem['responsable'] ?? '')),
          'observacion' => trim((string)($rawItem['observacion'] ?? '')),
        ];
      }
      $history[] = [
        'id' => (int)($historyRow['id'] ?? 0),
        'created_at' => trim((string)($historyRow['created_at'] ?? '')),
        'summary' => $itemSummary,
        'items' => $itemRows,
      ];
    }

    return [
      'rows' => $rows,
      'summary' => $summary,
      'history' => $history,
    ];
  }

  private function appendMetricsForPrefix(array &$variables, string $prefix, array $metrics): void
  {
    $safePrefix = $this->normalizeVariableFragment($prefix);
    if ($safePrefix === '') {
      return;
    }
    $map = [
      '{{' . $safePrefix . '}}' => $this->formatNoteNumber((float)($metrics['actual'] ?? 0.0)),
      '{{' . $safePrefix . '_VALOR}}' => $this->formatNoteNumber((float)($metrics['actual'] ?? 0.0)),
      '{{' . $safePrefix . '_ACTUAL}}' => $this->formatNoteNumber((float)($metrics['actual'] ?? 0.0)),
      '{{' . $safePrefix . '_COMPARAR}}' => $this->formatNoteNumber((float)($metrics['comparar'] ?? 0.0)),
      '{{' . $safePrefix . '_VAR_ABS}}' => $this->formatNoteNumber((float)($metrics['var_abs'] ?? 0.0)),
      '{{' . $safePrefix . '_VAR_PCT}}' => $this->formatNotePercent(isset($metrics['var_pct']) ? (float)$metrics['var_pct'] : null),
    ];
    foreach ($map as $token => $value) {
      if (!isset($variables[$token]) || trim((string)$variables[$token]) === '') {
        $variables[$token] = $value;
      }
    }
  }

  private function extractBalanceMetrics(array $row): array
  {
    $actual = (float)($row['total_year'] ?? 0.0);
    $comparar = (float)($row['total_compare_year'] ?? 0.0);
    $varAbs = array_key_exists('variacion_absoluta', $row)
      ? (float)$row['variacion_absoluta']
      : ($actual - $comparar);
    $varPct = null;
    if (array_key_exists('variacion_relativa_pct', $row) && $row['variacion_relativa_pct'] !== null) {
      $varPct = (float)$row['variacion_relativa_pct'];
    } elseif (abs($comparar) > 0.000001) {
      $varPct = (($actual - $comparar) / abs($comparar)) * 100.0;
    }
    return [
      'actual' => $actual,
      'comparar' => $comparar,
      'var_abs' => $varAbs,
      'var_pct' => $varPct,
    ];
  }

  private function balanceRowAliases(string $name): array
  {
    $aliases = [];
    $base = $this->normalizeVariableFragment($name);
    if ($base !== '') {
      $aliases[$base] = $base;
    }

    $upper = $this->toAsciiUpper($name);
    $upperWithoutStopwords = (string)(preg_replace('/\b(Y|DE|DEL|LA|LAS|LOS|EL|EN|POR|PARA|A|AL|E)\b/u', ' ', $upper) ?? $upper);
    $compact = $this->normalizeVariableFragment($upperWithoutStopwords);
    if ($compact !== '') {
      $aliases[$compact] = $compact;
    }

    $words = array_values(array_filter(explode('_', $compact), static fn(string $word): bool => $word !== ''));
    if (count($words) >= 2) {
      $aliases[implode('_', $words)] = implode('_', $words);
      if (count($words) > 3) {
        $aliases[implode('_', array_slice($words, 0, 3))] = implode('_', array_slice($words, 0, 3));
      }
    }

    return array_values($aliases);
  }

  private function normalizeVariableFragment(string $value): string
  {
    $upper = $this->toAsciiUpper($value);
    $normalized = (string)(preg_replace('/[^A-Z0-9]+/', '_', $upper) ?? '');
    $normalized = trim($normalized, '_');
    $normalized = (string)(preg_replace('/_+/', '_', $normalized) ?? $normalized);
    return $normalized;
  }

  private function toAsciiUpper(string $value): string
  {
    $ascii = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);
    if (!is_string($ascii) || $ascii === '') {
      $ascii = $value;
    }
    return strtoupper($ascii);
  }
}

