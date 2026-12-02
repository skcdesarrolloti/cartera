<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Infrastructure\Database;
use App\Repositories\AreaRepository;
use App\Repositories\CuentaPerfilConfigRepository;
use App\Services\CsvResponseService;
use App\Services\CuentaPerfilConfigService;
use App\Services\RequestContextService;
use App\Services\FinancialAreaScopeService;
use App\Services\UploadValidationService;
use Throwable;

final class CuentaPerfilConfigController
{
  public function __construct(private Request $request) {}

  public function handle(): void
  {
    $messages = [];
    $errors = [];

    $db = Database::connection();
    $areas = FinancialAreaScopeService::onlyFinancialArea((new AreaRepository($db))->allReadOnly());
    $selectedAreaId = FinancialAreaScopeService::forcedAreaId($areas);
    // La matriz de cuentas es universal por area (no por anio).
    // Se conserva anio solo para navegacion hacia otros modulos.
    $selectedYear = max(1900, (int)$this->request->input('anio', (int)date('Y')));
    // Solo contexto de navegación: no interviene en la matriz universal por gestión.
    $selectedMonth=(int)$this->request->input('mes',date('n'));
    $selectedMonth=$selectedMonth===0?12:max(1,min(12,$selectedMonth));
    $selectedIncomeProfile=$this->request->input('income_profile','niif')==='gerencial'?'gerencial':'niif';
    $selectedNavAreaId=max(1,(int)$this->request->input('recaudos_area_id',$selectedAreaId));

    $service = new CuentaPerfilConfigService(new CuentaPerfilConfigRepository($db));

    // Descarga de consulta independiente del formulario de edición y sin ensureSchema.
    if ($this->request->method() === 'GET' && (string)$this->request->query('download_detail','') === '1') {
      try {
        $data=(new \App\Repositories\AccountMatrixAuditRepository($db))->read($selectedAreaId,$selectedYear,$selectedMonth);
        $sheets=(new \App\Services\AccountMatrixAuditService())->build($data);
        \App\Services\AuditXlsxResponseService::download(sprintf('Detalle_NIIF_Gerencial_%04d_%02d.xlsx',$selectedYear,$selectedMonth),$sheets);
      } catch (Throwable $e) {
        http_response_code(503);
        header('Content-Type: text/plain; charset=UTF-8');
        echo 'No fue posible generar el detalle de consulta. No se guardó ningún cambio. '.$e->getMessage();
      }
      return;
    }

    $downloadTemplate = (int)$this->request->query('download_template', 0) === 1;
    if ($downloadTemplate) {
      $headers = ['cuenta_aux', 'nombre', 'niif', 'gerencial', 'clasificacion_flujo', 'clasificacion_indicador', 'revisada','categoria_niif','categoria_gerencial','tipo_cuenta'];
      $rows = [
        ['41550505', 'Ingresos operacionales core', '1', '1', 'OPE', 'ING_OP', '0','ING_OP','ING_OP','DETALLE'],
        ['15120101', 'Equipo de computo', '1', '1', 'INV', 'ANC', '0','ANC','ANC','DETALLE'],
        ['53050500', 'Gasto financiero', '1', '1', 'FIN', 'FIN', '0','FIN','FIN','DETALLE'],
      ];
      CsvResponseService::download(
        'plantilla_matriz_cuentas_niif_gerencial_area_' . $selectedAreaId . '.csv',
        $headers,
        $rows,
        10000
      );
      return;
    }

    if ($this->request->method() === 'POST') {
      $action = trim((string)$this->request->post('action', ''));
      try {
        FinancialAreaScopeService::assertDestination($this->request->post('area_id', $selectedAreaId), $selectedAreaId);
        if ($action === 'sync_missing') {
          $added = $service->syncMissingFromCatalog($selectedAreaId);
          $messages[] = 'Cuentas detectadas y agregadas a la matriz: ' . $added . '.';
        } elseif ($action === 'import_file') {
          $files = $this->request->allFiles();
          $file = $files['config_file'] ?? null;
          $tmpPath = UploadValidationService::requireUploadedFile(is_array($file) ? $file : null, ['csv', 'xlsx', 'xls']);
          $fileName = is_array($file) ? (string)($file['name'] ?? '') : '';
          $extension = strtolower((string)pathinfo($fileName, PATHINFO_EXTENSION));
          $result = $service->importFile($selectedAreaId, $tmpPath, $extension !== '' ? $extension : 'csv', 'usuario');
          $messages[] = 'Importacion completada. Filas procesadas: ' . (int)($result['processed'] ?? 0) . '. Filas guardadas: ' . (int)($result['imported'] ?? 0) . '.';
        } elseif ($action === 'save_bulk') {
          $rowAux = $this->request->post('row_cuenta_aux', []);
          $rowName = $this->request->post('row_nombre', []);
          $rowNiif = $this->request->post('row_niif', []);
          $rowGer = $this->request->post('row_gerencial', []);
          $rowFlujo = $this->request->post('row_clasificacion_flujo', []);
          $rowIndicador = $this->request->post('row_clasificacion_indicador', []);
          $rowTipo=$this->request->post('row_tipo_cuenta',[]);
          $rowCategoriaNiif=$this->request->post('row_categoria_niif',[]);
          $rowCategoriaGerencial=$this->request->post('row_categoria_gerencial',[]);
          $rowRev = $this->request->post('row_revisada', []);

          $rows = [];
          if (is_array($rowAux)) {
            foreach ($rowAux as $index => $aux) {
              $rows[] = [
                'cuenta_aux' => (string)$aux,
                'nombre' => is_array($rowName) ? (string)($rowName[$index] ?? '') : '',
                'niif' => is_array($rowNiif) ? ($rowNiif[$index] ?? 2) : 2,
                'gerencial' => is_array($rowGer) ? ($rowGer[$index] ?? 2) : 2,
                'clasificacion_flujo' => is_array($rowFlujo) ? (string)($rowFlujo[$index] ?? '') : '',
                'clasificacion_indicador' => is_array($rowIndicador) ? (string)($rowIndicador[$index] ?? '') : '',
                'tipo_cuenta'=>is_array($rowTipo)?(string)($rowTipo[$index]??''):'',
                'categoria_niif'=>is_array($rowCategoriaNiif)?(string)($rowCategoriaNiif[$index]??''):'',
                'categoria_gerencial'=>is_array($rowCategoriaGerencial)?(string)($rowCategoriaGerencial[$index]??''):'',
                'revisada' => is_array($rowRev) ? ($rowRev[$index] ?? 0) : 0,
              ];
            }
          }

          $result = $service->saveBulk($selectedAreaId, $rows, 'usuario');
          $messages[] = 'Matriz guardada. Filas procesadas: ' . (int)($result['processed'] ?? 0) . '. Filas actualizadas: ' . (int)($result['imported'] ?? 0) . '.';
        }
      } catch (Throwable $e) {
        $errors[] = $e->getMessage();
      }

      header('Location: /public/finanzas/config/cuentas-perfil?' . http_build_query([
        'area_id' => $selectedAreaId,
        'anio' => $selectedYear,
        'mes' => $selectedMonth,
        'income_profile' => $selectedIncomeProfile,
        'recaudos_area_id' => $selectedNavAreaId,
      ]));
      exit;
    }

    $rows = $selectedAreaId > 0 ? $service->listByArea($selectedAreaId) : [];
    $snapshot=(new \App\Repositories\BalanceIndicadoresRepository($db))->chartSnapshot($selectedAreaId,$selectedYear,$selectedMonth,'',true);
    $periodSources=(new \App\Repositories\IndicatorPeriodSourceRepository($db))->read($selectedAreaId,$selectedYear,$selectedYear,'',true);
    $values=[];foreach($periodSources[$selectedYear][$selectedMonth]??[]as$code=>$account)$values[$code]=$account['value'];
    foreach($snapshot['values']??[]as$code=>$value)if(!array_key_exists($code,$values))$values[$code]=$value;
    $rows=$service->decorateDetails($rows,$values);
    $stats = $service->buildStats($rows);

    $title = 'Matriz de Cuentas NIIF/Gerencial';
    $viewPath = dirname(__DIR__) . '/Views/finanzas/configuracion/cuenta_perfil.php';
    require $viewPath;
  }
}
