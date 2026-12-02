<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\MacroIndicadoresRepository;

final class MacroIndicadoresService
{
  public function __construct(private MacroIndicadoresRepository $repository)
  {
  }

  public function availableYears(int $areaId): array
  {
    return $this->repository->availableYears($areaId);
  }

  public function buildContextReport(int $areaId, int $year, string $mode): array
  {
    $dataset = $this->repository->indicatorDataset($areaId, $year, $mode);
    $indicators = (array)($dataset['indicators'] ?? []);
    $yearData = (array)(($dataset['years'] ?? [])[$year] ?? []);
    $annual = (array)($yearData['indicator_annual'] ?? []);
    $errors = (array)($yearData['indicator_errors'] ?? []);

    $rows = [];
    foreach ($indicators as $code => $indicator) {
      if ((int)($indicator['activo'] ?? 1) !== 1) {
        continue;
      }
      $value = $annual[$code] ?? null;
      $rows[] = [
        'codigo' => (string)$code,
        'nombre' => trim((string)($indicator['nombre'] ?? $code)),
        'categoria' => trim((string)($indicator['categoria'] ?? 'General')),
        'formula' => trim((string)($indicator['formula_text'] ?? '')),
        'valor_anual' => $value,
        'error' => trim((string)(($errors[$code]['annual'] ?? '') ?: '')),
      ];
    }

    usort($rows, static function (array $a, array $b): int {
      $va = $a['valor_anual'] === null ? -INF : abs((float)$a['valor_anual']);
      $vb = $b['valor_anual'] === null ? -INF : abs((float)$b['valor_anual']);
      if ($va !== $vb) {
        return $vb <=> $va;
      }
      return strtoupper((string)$a['codigo']) <=> strtoupper((string)$b['codigo']);
    });

    $summaryByCategory = [];
    $withValue = 0;
    foreach ($rows as $row) {
      $category = (string)$row['categoria'];
      $summaryByCategory[$category] = ($summaryByCategory[$category] ?? 0) + 1;
      if ($row['valor_anual'] !== null) {
        $withValue++;
      }
    }
    arsort($summaryByCategory);

    return [
      'rows' => $rows,
      'top_rows' => array_slice($rows, 0, 12),
      'summary' => [
        'total_indicadores' => count($rows),
        'con_valor' => $withValue,
        'sin_valor' => count($rows) - $withValue,
        'categorias' => $summaryByCategory,
      ],
      'dataset' => $dataset,
    ];
  }

  public function buildAuditReport(int $areaId, int $year, string $mode): array
  {
    $report = $this->buildContextReport($areaId, $year, $mode);
    $dataset = (array)($report['dataset'] ?? []);
    $components = (array)($dataset['components'] ?? []);
    $mappings = (array)($dataset['mappings'] ?? []);
    $indicators = (array)($dataset['indicators'] ?? []);

    $enginePath = dirname(__DIR__, 2) . '/public/includes/finanzas_indicadores_engine.php';
    require_once $enginePath;

    $componentCodes = [];
    foreach ($components as $code => $component) {
      if ((int)($component['activo'] ?? 1) === 1) {
        $componentCodes[strtoupper((string)$code)] = true;
      }
    }

    $componentAudit = [];
    foreach ($components as $code => $component) {
      if ((int)($component['activo'] ?? 1) !== 1) {
        continue;
      }
      $componentMappings = (array)($mappings[(int)($component['id'] ?? 0)] ?? []);
      $resultadoRules = 0;
      $balanceRules = 0;
      foreach ($componentMappings as $mapping) {
        if (((string)($mapping['fuente'] ?? 'resultado')) === 'balance') {
          $balanceRules++;
        } else {
          $resultadoRules++;
        }
      }
      $formula = trim((string)($component['formula_text'] ?? ''));
      $refs = $formula !== '' ? fi_extract_formula_identifiers($formula) : [];
      $missing = [];
      foreach ($refs as $ref) {
        $refKey = strtoupper((string)$ref);
        if (!isset($componentCodes[$refKey])) {
          $missing[] = (string)$ref;
        }
      }
      $componentAudit[] = [
        'codigo' => (string)$code,
        'nombre' => trim((string)($component['nombre'] ?? $code)),
        'origen' => (string)($component['origen_tipo'] ?? 'cuentas'),
        'seccion' => (string)($component['seccion'] ?? 'resultado'),
        'reglas_resultado' => $resultadoRules,
        'reglas_balance' => $balanceRules,
        'refs_formula' => $refs,
        'refs_faltantes' => $missing,
      ];
    }

    $indicatorAudit = [];
    foreach ($indicators as $code => $indicator) {
      if ((int)($indicator['activo'] ?? 1) !== 1) {
        continue;
      }
      $formula = trim((string)($indicator['formula_text'] ?? ''));
      $refs = $formula !== '' ? fi_extract_formula_identifiers($formula) : [];
      $missing = [];
      foreach ($refs as $ref) {
        $refKey = strtoupper((string)$ref);
        if (!isset($componentCodes[$refKey])) {
          $missing[] = (string)$ref;
        }
      }
      $indicatorAudit[] = [
        'codigo' => (string)$code,
        'nombre' => trim((string)($indicator['nombre'] ?? $code)),
        'categoria' => trim((string)($indicator['categoria'] ?? 'General')),
        'refs_formula' => $refs,
        'refs_faltantes' => $missing,
      ];
    }

    return [
      'context' => $report,
      'components' => $componentAudit,
      'indicators' => $indicatorAudit,
      'summary' => [
        'componentes_activos' => count($componentAudit),
        'indicadores_activos' => count($indicatorAudit),
        'componentes_con_refs_faltantes' => count(array_filter($componentAudit, static fn(array $row): bool => $row['refs_faltantes'] !== [])),
        'indicadores_con_refs_faltantes' => count(array_filter($indicatorAudit, static fn(array $row): bool => $row['refs_faltantes'] !== [])),
      ],
    ];
  }
}
