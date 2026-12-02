<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Infrastructure\Database;
use App\Repositories\AreaRepository;
use App\Repositories\Sync4142Repository;
use App\Repositories\ResultadoYearImportRepository;
use App\Services\CsvResponseService;
use App\Services\FinancialAreaScopeService;
use App\Services\InputListParserService;
use App\Services\RequestContextService;
use App\Services\Sync4142ExcelService;
use App\Services\MonthlyBalanceReplacementService;
use App\Services\ResultadoYearReplacementService;
use App\Services\UploadValidationService;
use Throwable;

final class Sync4142ExcelController
{
  public function __construct(private Request $request) {}

  /**
   * @return array<int, string>
   */
  private function templateHeaders(): array
  {
    return [
      'anio',
      'cuenta_mayor',
      'cuenta_aux',
      'nombre',
      'perfil',
      'enero',
      'febrero',
      'marzo',
      'abril',
      'mayo',
      'junio',
      'julio',
      'agosto',
      'septiembre',
      'octubre',
      'noviembre',
      'diciembre',
    ];
  }

  /**
   * @return array<int, array<int, string>>
   */
  private function profileTemplateRows(string $profile, bool $isResultado): array
  {
    $profile = strtolower(trim($profile)) === 'niif' ? 'NIIF' : 'GERENCIAL';
    if ($profile === 'NIIF') {
      return $isResultado
        ? [
          ['2026', '4135', '41359500', 'Ingresos por administracion de inmuebles', 'NIIF', '980000', '990000', '1005000', '1010000', '1002000', '995000', '1008000', '1012000', '1009000', '1015000', '1020000', '1025000'],
          ['2026', '5105', '51050600', 'Honorarios profesionales', 'NIIF', '350000', '352000', '349000', '355000', '357000', '360000', '358000', '361000', '359000', '362000', '365000', '368000'],
          ['2026', '6135', '61359500', 'Costos de operacion del servicio', 'NIIF', '210000', '212000', '211000', '214000', '216000', '217000', '218000', '220000', '221000', '223000', '224000', '226000'],
        ]
        : [
          ['2026', '1105', '11050500', 'Caja general', 'NIIF', '1200000', '1180000', '1175000', '1190000', '1210000', '1235000', '1225000', '1240000', '1250000', '1260000', '1275000', '1290000'],
          ['2026', '1305', '13050500', 'Clientes nacionales', 'NIIF', '4800000', '4820000', '4850000', '4870000', '4900000', '4920000', '4950000', '4980000', '5000000', '5030000', '5060000', '5100000'],
          ['2026', '2205', '22050500', 'Proveedores nacionales', 'NIIF', '2650000', '2660000', '2675000', '2690000', '2705000', '2720000', '2735000', '2750000', '2760000', '2775000', '2790000', '2805000'],
        ];
    }

    return $isResultado
      ? [
        ['2026', '4135', '41359500', 'Ingreso operacional arrendamientos', 'GERENCIAL', '1005000', '1010000', '1018000', '1022000', '1019000', '1025000', '1030000', '1034000', '1038000', '1040000', '1045000', '1050000'],
        ['2026', '5105', '51050600', 'Gasto administrativo comercial', 'GERENCIAL', '360000', '362000', '365000', '367000', '366000', '369000', '371000', '373000', '374000', '376000', '378000', '380000'],
        ['2026', '6135', '61359500', 'Costo operativo directo', 'GERENCIAL', '220000', '221000', '223000', '224000', '226000', '227000', '229000', '231000', '232000', '234000', '236000', '238000'],
      ]
      : [
        ['2026', '1105', '11050500', 'Caja operativa', 'GERENCIAL', '1300000', '1295000', '1290000', '1305000', '1320000', '1330000', '1335000', '1345000', '1355000', '1360000', '1370000', '1380000'],
        ['2026', '1305', '13050500', 'Cartera operacional', 'GERENCIAL', '5000000', '5020000', '5050000', '5080000', '5100000', '5130000', '5160000', '5190000', '5220000', '5250000', '5280000', '5320000'],
        ['2026', '2205', '22050500', 'Obligaciones operativas', 'GERENCIAL', '2800000', '2810000', '2825000', '2840000', '2855000', '2870000', '2885000', '2900000', '2915000', '2930000', '2945000', '2960000'],
      ];
  }

  public function handle(): void
  {
    if ((string)$this->request->input('simi_pending','') === '1'
      || in_array((string)$this->request->post('action',''), ['simi_preview','simi_save_pending','simi_save_policy','simi_apply'], true)
      || ($this->request->method()==='GET' && (string)$this->request->query('legacy_upload','')!=='1'
          && (string)$this->request->query('download_template','')==='')) {
      (new SimiPendingBalanceController($this->request))->handle();
      return;
    }
    $errors = [];
    $messages = [];
    $result = null;
    $preview = null;
    $replacement = null;
    $replacementReceipt = null;
    $resultadoReplacement = null;
    $resultadoReceipt = null;
    $resultadoReplacementError = '';
    $replacementYear = (int)$this->request->post('replacement_year', 2026);
    $replacementMonth = (int)$this->request->post('replacement_month', 10);
    $selectedSheet = RequestContextService::resolveText($this->request, 'sheet_name', '', 150);

    $db = Database::connection();
    if (session_status() !== PHP_SESSION_ACTIVE && !session_start()) {
      throw new \RuntimeException('No se pudo iniciar la sesion para validar una carga.');
    }
    $_SESSION['balance_replace_csrf'] ??= bin2hex(random_bytes(32));
    $replacementCsrf = (string)$_SESSION['balance_replace_csrf'];
    $_SESSION['resultado_replace_csrf'] ??= bin2hex(random_bytes(32));
    $resultadoCsrf = (string)$_SESSION['resultado_replace_csrf'];
    $areaRepository = new AreaRepository($db);
    $areas = FinancialAreaScopeService::onlyFinancialArea($areaRepository->allReadOnly());
    $selectedAreaId = FinancialAreaScopeService::forcedAreaId($areas);

    $yearsRaw = RequestContextService::resolveText($this->request, 'years', '', 200);
    $prefixesRaw = RequestContextService::resolveText($this->request, 'prefixes', '1,2,3,4,5,6,7', 120);
    $targetField = RequestContextService::resolveTargetField($this->request, 'presupuesto');
    $downloadTemplate = strtolower(trim((string)$this->request->query('download_template', '')));
    if ($downloadTemplate === '1') {
      $downloadTemplate = 'base';
    }
    if (in_array($downloadTemplate, ['base', 'niif', 'gerencial'], true)) {
      $headers = $this->templateHeaders();
      $isResultadoTemplate = $targetField === 'resultado';
      if ($downloadTemplate === 'niif') {
        $rows = $this->profileTemplateRows('niif', $isResultadoTemplate);
        $fileName = $isResultadoTemplate
          ? 'plantilla_resultado_mensual_niif.csv'
          : 'plantilla_balance_mensual_niif.csv';
      } elseif ($downloadTemplate === 'gerencial') {
        $rows = $this->profileTemplateRows('gerencial', $isResultadoTemplate);
        $fileName = $isResultadoTemplate
          ? 'plantilla_resultado_mensual_gerencial.csv'
          : 'plantilla_balance_mensual_gerencial.csv';
      } else {
        $rows = $isResultadoTemplate
          ? [['2026', '5105', '51050100', 'Honorarios profesionales', 'BASE', '98000', '102000', '100000', '99500', '101500', '100500', '98500', '103000', '100200', '99700', '100100', '102300']]
          : [['2026', '5105', '51050100', 'Honorarios profesionales', 'BASE', '100000', '100000', '100000', '100000', '100000', '100000', '100000', '100000', '100000', '100000', '100000', '100000']];
        $fileName = $isResultadoTemplate
          ? 'plantilla_resultado_mensual_base.csv'
          : 'plantilla_presupuesto_mensual_base.csv';
      }
      CsvResponseService::download($fileName, $headers, $rows, 10000);
      return;
    }

    if ($this->request->method() === 'POST') {
      $action = trim((string)$this->request->post('action', 'preview_upload'));
      $service = new Sync4142ExcelService(new Sync4142Repository($db));
      try {
        $years = InputListParserService::parseInts($yearsRaw, 2000, 2100, 24);
        $prefixes = InputListParserService::parsePrefixes($prefixesRaw, 12);
        if ($prefixes === []) {
          $prefixes = ['1', '2', '3', '4', '5', '6', '7'];
        }

        if ($action === 'confirm_replace_resultado_year') {
          $pending = $_SESSION['resultado_replace_pending'] ?? null;
          if (!hash_equals($resultadoCsrf, (string)$this->request->post('resultado_csrf', ''))
            || !is_array($pending) || (int)$pending['expires'] < time()
            || !hash_equals((string)$pending['token'], (string)$this->request->post('resultado_token', ''))
            || (int)$pending['plan']['area_id'] !== $selectedAreaId
            || (string)$this->request->post('resultado_understood', '') !== '1') {
            throw new \RuntimeException('La confirmacion de PYG no es valida o vencio. Vuelve a validar el archivo.');
          }
          $resultadoReceipt = (new ResultadoYearImportRepository($db))->replace(
            $pending['parsed'], $selectedAreaId, (int)$pending['plan']['year'], $pending['before_hash'],
            $pending['token'], $pending['file_name'], $pending['source']
          );
          unset($_SESSION['resultado_replace_pending']);
          $messages[] = 'PYG reemplazado sin sumar los resultados anteriores. Se conservaron balance, presupuestos y parametrizacion.';
        } elseif (in_array($action, ['preview_replace_month', 'confirm_replace_month'], true)) {
          if (!hash_equals($replacementCsrf, (string)$this->request->post('replacement_csrf', ''))) {
            throw new \RuntimeException('La sesion de carga no es valida. Recarga la pantalla.');
          }
          $repository = new Sync4142Repository($db);
          if ($action === 'preview_replace_month') {
            // Una nueva revision invalida cualquier confirmacion anterior de esta sesion.
            unset($_SESSION['balance_replace_pending']);
            $files = $this->request->allFiles();
            $file = $files['xlsx_file'] ?? null;
            $path = UploadValidationService::requireUploadedFile(is_array($file) ? $file : null, ['xlsx','xls']);
            $fileName = basename(str_replace('\\', '/', (string)($file['name'] ?? 'balance.xlsx')));
            $extension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
            $fileName = mb_substr($fileName, 0, 180);
            $parsed = $service->inspectUploadedFile($path, [], ['1','2','3'], $extension, $selectedSheet);
            $before = $repository->balanceMonthRows($selectedAreaId, $replacementYear, $replacementMonth);
            $replacement = (new MonthlyBalanceReplacementService())->prepare($parsed, $replacementYear, $replacementMonth, $selectedAreaId, $before);
            $replacement['file_name'] = $fileName;
            $replacement['sheet_name'] = (string)($parsed['meta']['sheet_name'] ?? '');
            $replacement['file_hash'] = hash_file('sha256', $path);
            $replacement['request_key'] = bin2hex(random_bytes(32));
            $_SESSION['balance_replace_pending'] = ['parsed'=>$parsed, 'plan'=>$replacement, 'expires'=>time()+900];
            $messages[] = 'Corte completo validado. No se guardaron saldos. Revisa los importes y las cuentas que se retiraran antes de confirmar.';
          } else {
            $pending = $_SESSION['balance_replace_pending'] ?? null;
            if (!is_array($pending) || (int)$pending['expires'] < time()
              || !hash_equals((string)$pending['plan']['request_key'], (string)$this->request->post('replacement_token', ''))
              || (int)$pending['plan']['area_id'] !== $selectedAreaId
              || (string)$this->request->post('replacement_understood', '') !== '1') {
              throw new \RuntimeException('La confirmacion caduco o no corresponde a esta revision. Vuelve a validar.');
            }
            $plan = $pending['plan'];
            $replacementReceipt = $repository->replaceBalanceMonth($pending['parsed'], $selectedAreaId,
              (int)$plan['year'], (int)$plan['month'], (string)$plan['before_hash'], (string)$plan['request_key'], (string)$plan['file_name'], $plan);
            unset($_SESSION['balance_replace_pending']);
            $messages[] = 'Balance mensual reemplazado y comprobado contra el archivo. Respaldo #' . $replacementReceipt['load_id'] . '. No se ajusto el patrimonio ni se modificaron otros meses.';
          }
        } elseif ($action === 'clear_presupuesto_year') {
          $clearResult = $service->clearYearField($selectedAreaId, $years, $prefixes, 'presupuesto');
          $rowsAffected = (int)(($clearResult['persist'] ?? [])['rows_affected'] ?? 0);
          $yearsApplied = implode(', ', array_map('strval', (array)($clearResult['years'] ?? [])));
          $messages[] = 'Limpieza de presupuesto completada. Anios: ' . $yearsApplied . '. Filas afectadas: ' . $rowsAffected . '.';
        } elseif ($action === 'clear_resultado_year') {
          $clearResult = $service->clearYearField($selectedAreaId, $years, $prefixes, 'resultado');
          $rowsAffected = (int)(($clearResult['persist'] ?? [])['rows_affected'] ?? 0);
          $yearsApplied = implode(', ', array_map('strval', (array)($clearResult['years'] ?? [])));
          $messages[] = 'Limpieza de resultado completada. Anios: ' . $yearsApplied . '. Filas afectadas: ' . $rowsAffected . '.';
        } elseif ($action === 'manual_upsert') {
          $manualYear = max(2000, min(2100, (int)$this->request->post('manual_year', 0)));
          $manualMayor = (string)$this->request->post('manual_cuenta_mayor', '');
          $manualAux = (string)$this->request->post('manual_cuenta_aux', '');
          $manualNombre = (string)$this->request->post('manual_nombre', '');
          $manualField = RequestContextService::resolveTargetField($this->request, 'resultado');
          $manualOverwrite = (int)$this->request->post('manual_overwrite', 0) === 1;

          $manualMeses = [];
          for ($mes = 1; $mes <= 12; $mes++) {
            $raw = (string)$this->request->post('manual_mes_' . $mes, '0');
            $normalized = str_replace(['.', ' '], '', $raw);
            $normalized = str_replace(',', '.', $normalized);
            $manualMeses[$mes] = is_numeric($normalized) ? (float)$normalized : 0.0;
          }

          $repository = new Sync4142Repository($db);
          $repository->ensureSchema();
          $saved = $repository->upsertManualMonthly(
            $selectedAreaId,
            $manualYear,
            $manualMayor,
            $manualAux,
            $manualNombre,
            $manualMeses,
            $manualField,
            $manualOverwrite
          );
          $messages[] = 'Carga manual guardada. Cuenta ' . preg_replace('/\D+/', '', $manualAux) . ' - campo ' . $manualField . '. Meses actualizados: ' . (int)($saved['monthly_upserts'] ?? 0) . '.';
        } elseif ($action === 'accept_accum_diff') {
          $acceptYear = max(2000, min(2100, (int)$this->request->post('accept_anio', 0)));
          $acceptMonth = max(1, min(12, (int)$this->request->post('accept_mes', 0)));
          $acceptAux = (string)$this->request->post('accept_cuenta_aux', '');
          $acceptField = RequestContextService::resolveTargetField($this->request, 'resultado');
          $acceptArchivo = (float)$this->request->post('accept_acumulado_archivo', 0);
          $acceptCalculado = (float)$this->request->post('accept_acumulado_calculado', 0);
          $acceptDiff = (float)$this->request->post('accept_diferencia', 0);
          $acceptObs = RequestContextService::resolveText($this->request, 'accept_observacion', 'Aceptada manualmente', 255);

          $repository = new Sync4142Repository($db);
          $repository->ensureSchema();
          $accepted = $repository->acceptAccumulatedDifference(
            $selectedAreaId,
            $acceptYear,
            $acceptMonth,
            $acceptAux,
            $acceptField,
            $acceptArchivo,
            $acceptCalculado,
            $acceptDiff,
            $acceptObs
          );
          if (!$accepted) {
            throw new \RuntimeException('No se pudo registrar la aceptacion de la diferencia.');
          }
          $messages[] = 'Diferencia aceptada para cuenta ' . preg_replace('/\D+/', '', $acceptAux) . ' en ' . $acceptMonth . '/' . $acceptYear . '.';

          $payload = (string)$this->request->post('result_payload', '');
          if ($payload !== '') {
            $decoded = json_decode(base64_decode($payload, true) ?: '', true);
            if (is_array($decoded)) {
              $result = $decoded;
              $rows = (array)($result['accum_validation']['rows'] ?? []);
              foreach ($rows as $idx => $row) {
                if (!is_array($row)) {
                  continue;
                }
                if (
                  (int)($row['anio'] ?? 0) === $acceptYear
                  && (int)($row['mes'] ?? 0) === $acceptMonth
                  && preg_replace('/\D+/', '', (string)($row['cuenta_aux'] ?? '')) === preg_replace('/\D+/', '', $acceptAux)
                ) {
                  $rows[$idx]['status'] = 'accepted';
                  $rows[$idx]['accepted'] = true;
                }
              }
              $result['accum_validation']['rows'] = $rows;
            }
          }
        } elseif (in_array($action, ['preview_upload', 'sync_upload'], true)) {
          unset($_SESSION['resultado_replace_pending']);
          $files = $this->request->allFiles();
          $file = $files['xlsx_file'] ?? null;
          $tmpPath = UploadValidationService::requireUploadedFile(is_array($file) ? $file : null, ['xlsx', 'xls']);
          $fileName = is_array($file) ? (string)($file['name'] ?? '') : '';
          $extension = strtolower((string)pathinfo($fileName, PATHINFO_EXTENSION));
          $preview = $service->previewFromExcel($selectedAreaId, $tmpPath, $years, $prefixes, $targetField, $extension, $selectedSheet);
          $preview['file_name'] = basename(str_replace('\\', '/', $fileName));
          $preview['area_id'] = $selectedAreaId;
          $preview['area_name'] = (string)($areas[0]['nombre'] ?? 'Gestion Financiera');
          $requestedArea = (int)$this->request->post('area_id', $selectedAreaId);
          if ($requestedArea !== $selectedAreaId) {
            $preview['warnings'][] = 'Se solicito otra gestion, pero este modulo esta limitado a Gestion Financiera. No se trasladaron datos.';
          }
          $messages[] = 'Validacion previa terminada. No se guardaron ni modificaron datos.';
          if ($targetField === 'resultado' && $prefixes !== []
            && array_filter($prefixes, static fn($prefix): bool => !in_array(substr((string)$prefix,0,1), ['4','5','6','7'], true)) === []) {
            try {
              if (!hash_equals($resultadoCsrf, (string)$this->request->post('resultado_csrf',''))) throw new \RuntimeException('Recarga la pagina y vuelve a validar para habilitar la confirmacion.');
              if (count($years)!==1) throw new \RuntimeException('Escribe un unico año, por ejemplo 2026, y vuelve a validar para habilitar el reemplazo anual.');
              if (!empty($preview['errors'])) throw new \RuntimeException('Resuelve las observaciones de la validacion antes de guardar.');
              $parsed = $service->inspectUploadedFile($tmpPath, $years, ['4','5','6','7'], $extension, $selectedSheet);
              $resultadoReplacement = (new ResultadoYearReplacementService())->prepare($parsed,$selectedAreaId,(int)$years[0]);
              $repo = new ResultadoYearImportRepository($db);
              $before = $repo->rows($selectedAreaId,(int)$years[0]);
              $resultadoReplacement['previous_cells'] = count($before);
              $resultadoReplacement['file_name'] = $preview['file_name'];
              $pending = ['parsed'=>$parsed,'plan'=>$resultadoReplacement,'before_hash'=>ResultadoYearImportRepository::fingerprint($before),
                'token'=>bin2hex(random_bytes(32)),'expires'=>time()+1800,'file_name'=>$preview['file_name'],
                'source'=>['sha256'=>hash_file('sha256',$tmpPath),'sheet'=>(string)($parsed['meta']['sheet_name']??'')]];
              $_SESSION['resultado_replace_pending'] = $pending;
            } catch (Throwable $e) {
              $resultadoReplacement = null;
              $resultadoReplacementError = $e->getMessage();
            }
          }
        } else {
          throw new \RuntimeException('Accion de carga no reconocida. Usa la validacion previa.');
        }
      } catch (Throwable $e) {
        $errors[] = $e->getMessage();
      }
    }

    $resultadoPending = $_SESSION['resultado_replace_pending'] ?? null;
    if ($resultadoReplacement === null && is_array($resultadoPending) && (int)$resultadoPending['expires'] >= time()
      && (int)$resultadoPending['plan']['area_id'] === $selectedAreaId) {
      $resultadoReplacement = $resultadoPending['plan'];
    }

    $viewPath = dirname(__DIR__) . '/Views/finanzas/sync_4142_excel/index.php';
    require $viewPath;
  }
}
