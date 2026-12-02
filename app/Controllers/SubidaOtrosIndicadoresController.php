<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Infrastructure\Database;
use App\Repositories\BalanceIndicadoresRepository;
use App\Services\BalanceIndicadoresService;
use App\Services\CsvResponseService;
use App\Services\UploadValidationService;
use Throwable;

final class SubidaOtrosIndicadoresController
{
  /**
   * @return array<int, string>
   */
  private function otrosIndicadoresBase(): array
  {
    return [
      'Saldos de Cartera',
      'Ingresos por Incumplimiento de Contrato',
      'Facturacion Arrendatarios',
      'Facturacion Nuevos Negocios',
      'Recaudos Primera Fecha',
      'Recaudos Segunda Fecha',
      'Recaudos Tercera Fecha',
      'Recaudos Cuarta Fecha',
      'Recaudos Totales',
      'Prestamos a Propietarios',
    ];
  }

  public function __construct(private Request $request) {}

  public function handle(): void
  {
    $downloadTemplate = strtolower(trim((string)$this->request->query('download_template', '')));
    if ($downloadTemplate === '1') {
      $downloadTemplate = 'balance';
    }
    if ($downloadTemplate === 'balance') {
      $year = (int)date('Y');
      CsvResponseService::download(
        'plantilla_balance_comparativo.csv',
        ['Cuenta', 'Aux1', 'Aux2', 'Aux3', 'Aux4', 'Aux5', 'Nombre', (string)$year, (string)($year - 1), (string)($year - 2), (string)($year - 3)],
        [
          ['1', '0', '0', '0', '0', '0', 'ACTIVO', '2161084879', '1801671596', '147732687', '1061833843'],
          ['1105', '0', '0', '0', '0', '0', 'CAJA', '422099,4', '222505,4', '17875,4', '75012,4'],
          ['110505', '0', '0', '0', '0', '0', 'CAJAS GENERAL', '422099,4', '222505,4', '17875,4', '75012,4'],
          ['11050501', '0', '0', '0', '0', '0', 'CAJAS GENERAL', '422099,4', '222505,4', '17875,4', '75012,4'],
        ]
      );
      return;
    }
    if ($downloadTemplate === 'otros_mensual') {
      $year = max(2000, (int)$this->request->query('anio', (int)date('Y')));
      $month = max(1, min(12, (int)$this->request->query('mes', 1)));
      $headers = ['area_id', 'area', 'funcionario_id', 'funcionario', 'anio', 'mes', 'indicador', 'unidad', 'peso', 'presupuesto', 'resultado', 'observaciones'];
      $rows = [];
      foreach ($this->otrosIndicadoresBase() as $indicadorNombre) {
        $rows[] = ['1', 'Gestión Financiera', '0', '', (string)$year, (string)$month, $indicadorNombre, 'Valor', '0', '0', '0', ''];
      }
      CsvResponseService::download(
        'plantilla_otros_indicadores_' . $year . '_mes_' . str_pad((string)$month, 2, '0', STR_PAD_LEFT) . '.csv',
        $headers,
        $rows
      );
      return;
    }
    if ($downloadTemplate === 'otros_anual') {
      $year = max(2000, (int)$this->request->query('anio', (int)date('Y')));
      $headers = ['area_id', 'area', 'funcionario_id', 'funcionario', 'anio', 'mes', 'indicador', 'unidad', 'peso', 'presupuesto', 'resultado', 'observaciones'];
      $rows = [];
      for ($month = 1; $month <= 12; $month++) {
        foreach ($this->otrosIndicadoresBase() as $indicadorNombre) {
          $rows[] = ['1', 'Gestión Financiera', '0', '', (string)$year, (string)$month, $indicadorNombre, 'Valor', '0', '0', '0', ''];
        }
      }
      CsvResponseService::download(
        'plantilla_otros_indicadores_' . $year . '_anual.csv',
        $headers,
        $rows
      );
      return;
    }

    $errors = [];
    $messages = [];
    $replaceYearsMode = true;

    $db = Database::connection();
    $service = new BalanceIndicadoresService(new BalanceIndicadoresRepository($db));
    $availableYears = $service->availableYears();

    if ($this->request->method() === 'POST') {
      try {
        $action = strtolower(trim((string)$this->request->post('action', 'upload')));
        if ($action === 'delete_years') {
          $rawYears = $this->request->post('years_to_delete', []);
          $yearValues = is_array($rawYears) ? $rawYears : [];
          $yearsToDelete = array_values(array_unique(array_map(static fn($value): int => (int)$value, $yearValues)));
          $yearsToDelete = array_values(array_filter($yearsToDelete, static fn(int $value): bool => $value > 0));
          if ($yearsToDelete === []) {
            $errors[] = 'Selecciona al menos un anio para borrar.';
          } else {
            $deletedRows = $service->deleteYears($yearsToDelete);
            $messages[] = 'Borrado completado. Filas eliminadas: ' . $deletedRows . '.';
          }
        } else {
          $files = $this->request->allFiles();
          $file = $files['csv_file'] ?? null;
          $tmpPath = UploadValidationService::requireUploadedFile(is_array($file) ? $file : null, ['csv', 'xlsx', 'xls']);
          $fileName = is_array($file) ? (string)($file['name'] ?? '') : '';
          $extension = strtolower((string)pathinfo($fileName, PATHINFO_EXTENSION));
          $replaceYearsMode = (int)$this->request->post('replace_years', 1) === 1;
          $result = $service->importFile($tmpPath, $extension !== '' ? $extension : 'csv', 'subida_otros_indicadores', $replaceYearsMode);
          $messages[] = 'Importacion completada. Filas procesadas: ' . (int)$result['processed'] . '. Filas importadas: ' . (int)$result['imported'] . '.';
          if ((bool)($result['replace_mode'] ?? false)) {
            $years = (array)($result['replaced_years'] ?? []);
            $yearsLabel = $years !== [] ? implode(', ', array_map(static fn($value): string => (string)(int)$value, $years)) : 'ninguno';
            $messages[] = 'Modo reemplazo por anio aplicado. Anios reemplazados: ' . $yearsLabel . '. Filas eliminadas previas: ' . (int)($result['deleted_rows'] ?? 0) . '.';
          }
        }
        $availableYears = $service->availableYears();
      } catch (Throwable $e) {
        $errors[] = $e->getMessage();
      }
    }

    $title = 'Subir estados financieros (balance comparativo)';
    $viewPath = dirname(__DIR__) . '/Views/finanzas/subidas/otros_indicadores.php';
    require $viewPath;
  }
}
