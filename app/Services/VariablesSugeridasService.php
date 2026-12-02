<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\CuentasResumenRepository;

final class VariablesSugeridasService
{
  public function __construct(private CuentasResumenRepository $repository)
  {
  }

  public function availableYears(int $areaId): array
  {
    return $this->repository->availableYears($areaId, ['41', '42', '51']);
  }

  public function buildSuggestions(int $areaId, int $year): array
  {
    $rows = $this->repository->totalsByAux($areaId, $year, ['41', '42', '51'], 1200);
    $suggestions = [];
    foreach ($rows as $row) {
      $presupuesto = (float)($row['presupuesto'] ?? 0.0);
      $resultado = (float)($row['resultado'] ?? 0.0);
      $desviacion = $resultado - $presupuesto;
      $base = abs($presupuesto) > 0.0 ? abs($presupuesto) : max(1.0, abs($resultado));
      $impactoPct = ($desviacion / $base) * 100.0;

      $accion = 'Monitorear';
      if (abs($impactoPct) >= 30.0) {
        $accion = $desviacion >= 0 ? 'Escalar y validar sostenibilidad' : 'Revisar driver y plan de recuperacion';
      } elseif (abs($impactoPct) >= 15.0) {
        $accion = $desviacion >= 0 ? 'Consolidar practica' : 'Ajustar variable operativa';
      }

      $suggestions[] = [
        'cuenta_mayor' => (string)($row['cuenta_mayor'] ?? ''),
        'cuenta_aux' => (string)($row['cuenta_aux'] ?? ''),
        'nombre' => trim((string)($row['nombre'] ?? '')),
        'presupuesto' => $presupuesto,
        'resultado' => $resultado,
        'desviacion' => $desviacion,
        'impacto_pct' => $impactoPct,
        'accion_sugerida' => $accion,
      ];
    }

    usort($suggestions, static function (array $a, array $b): int {
      $va = abs((float)$a['impacto_pct']);
      $vb = abs((float)$b['impacto_pct']);
      if ($va !== $vb) {
        return $vb <=> $va;
      }
      return strtoupper((string)$a['cuenta_aux']) <=> strtoupper((string)$b['cuenta_aux']);
    });

    $top = array_slice($suggestions, 0, 80);
    $summary = [
      'total_cuentas' => count($suggestions),
      'alto_impacto' => count(array_filter($suggestions, static fn(array $row): bool => abs((float)$row['impacto_pct']) >= 30.0)),
      'impacto_medio' => count(array_filter($suggestions, static fn(array $row): bool => abs((float)$row['impacto_pct']) >= 15.0 && abs((float)$row['impacto_pct']) < 30.0)),
      'sin_alerta' => count(array_filter($suggestions, static fn(array $row): bool => abs((float)$row['impacto_pct']) < 15.0)),
    ];

    return [
      'summary' => $summary,
      'rows' => $top,
    ];
  }
}
