<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Infrastructure\Database;
use App\Repositories\AreaRepository;
use App\Repositories\Sync4142Repository;
use App\Services\FinancialAreaScopeService;
use App\Services\RequestContextService;
use Throwable;

final class SubidasOperacionController
{
  public function __construct(private Request $request) {}

  public function handle(): void
  {
    $db = Database::connection();
    $areas = FinancialAreaScopeService::onlyFinancialArea((new AreaRepository($db))->all());
    $selectedAreaId = FinancialAreaScopeService::forcedAreaId($areas);
    $selectedFormat = RequestContextService::resolveInputEnum($this->request, 'formato', ['todos', 'xlsx', 'csv'], 'todos');
    $selectedScope = RequestContextService::resolveInputEnum($this->request, 'scope', ['todos', 'area', 'global'], 'todos');

    $availableYears = [];
    $errorMessage = '';
    try {
      $syncRepository = new Sync4142Repository($db);
      $syncRepository->ensureSchema();
      $availableYears = $syncRepository->availableYears($selectedAreaId);
      $availableYears = RequestContextService::buildYearOptions($availableYears, (int)date('Y'));
    } catch (Throwable $e) {
      $errorMessage = $e->getMessage();
    }

    $uploadModules = $this->buildUploadModules($selectedAreaId, $selectedFormat, $selectedScope);
    $moduleStats = $this->buildModuleStats($uploadModules);
    $title = 'Subidas de operacion';
    $viewPath = dirname(__DIR__) . '/Views/finanzas/subidas/operacion.php';
    require $viewPath;
  }

  private function buildUploadModules(int $selectedAreaId, string $selectedFormat, string $selectedScope): array
  {
    $safeAreaId = max(1, $selectedAreaId);
    $basePath = $this->resolveBasePath();
    $modules = [
      [
        'key' => 'subida_variables',
        'title' => 'Subida variables',
        'description' => 'Carga masiva de catalogo de cuentas y variables por area.',
        'href' => $this->toUrl($basePath, 'finanzas/subidas/variables') . '?area_id=' . $safeAreaId,
        'format' => 'csv',
        'scope' => 'area',
        'status' => 'Activo',
      ],
      [
        'key' => 'subida_otros_indicadores',
        'title' => 'Subir balance comparativo (anual)',
        'description' => 'Carga estructura de balance (Cuenta, Aux1..Aux5, Nombre y anios) o archivo anio/cuenta/valor.',
        'href' => $this->toUrl($basePath, 'finanzas/subidas/otros-indicadores') . '?area_id=' . $safeAreaId,
        'format' => 'mixto',
        'scope' => 'global',
        'status' => 'Activo',
      ],
      [
        'key' => 'subida_balance_mensual',
        'title' => 'Subir balance mensual',
        'description' => 'Carga mensual por cuenta (enero-diciembre) para almacenar historico y validar a futuro.',
        'href' => $this->toUrl($basePath, 'finanzas/sync/4142-excel') . '?area_id=' . $safeAreaId,
        'format' => 'xlsx',
        'scope' => 'area',
        'status' => 'Activo',
      ],
    ];

    $filtered = [];
    foreach ($modules as $module) {
      $moduleFormat = (string)($module['format'] ?? '');
      $moduleScope = (string)($module['scope'] ?? '');
      $acceptFormat = $moduleFormat === $selectedFormat
        || $selectedFormat === 'todos'
        || ($moduleFormat === 'mixto' && ($selectedFormat === 'xlsx' || $selectedFormat === 'csv'));
      if (!$acceptFormat) {
        continue;
      }
      if ($selectedScope !== 'todos' && $moduleScope !== $selectedScope) {
        continue;
      }
      $module['format_label'] = $moduleFormat === 'mixto' ? 'XLSX / CSV' : strtoupper($moduleFormat);
      $module['scope_label'] = $moduleScope === 'global' ? 'Global' : 'Area';
      $filtered[] = $module;
    }

    return $filtered;
  }

  private function buildModuleStats(array $uploadModules): array
  {
    $stats = ['xlsx' => 0, 'csv' => 0];
    foreach ($uploadModules as $module) {
      $format = strtolower((string)($module['format'] ?? ''));
      if ($format === 'xlsx' || $format === 'csv') {
        $stats[$format]++;
      } elseif ($format === 'mixto') {
        $stats['xlsx']++;
        $stats['csv']++;
      }
    }
    return $stats;
  }

  private function resolveBasePath(): string
  {
    $scriptName = (string)($_SERVER['SCRIPT_NAME'] ?? '/index.php');
    $basePath = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');
    return $basePath === '.' ? '' : $basePath;
  }

  private function toUrl(string $basePath, string $path): string
  {
    return ($basePath !== '' ? $basePath : '') . '/' . ltrim($path, '/');
  }
}
