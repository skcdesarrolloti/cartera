<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\PresupuestoParametricoRepository;
use InvalidArgumentException;

final class PresupuestoParametricoService
{
  public function __construct(private PresupuestoParametricoRepository $repository) {}

  /**
   * @return array<int, array<string, mixed>>
   */
  public function listByArea(int $areaId): array
  {
    if ($areaId <= 0) {
      return [];
    }
    return $this->repository->listPresupuestosByArea($areaId);
  }

  /**
   * @return array<string, mixed>|null
   */
  public function getPresupuesto(int $id): ?array
  {
    if ($id <= 0) {
      return null;
    }
    return $this->repository->findPresupuesto($id);
  }

  public function createPresupuesto(int $areaId, string $nombre, int $anio, int $version, string $observaciones): int
  {
    if ($areaId <= 0) {
      throw new InvalidArgumentException('Debes seleccionar un area valida.');
    }
    $nombre = trim($nombre);
    if ($nombre === '') {
      throw new InvalidArgumentException('El nombre del presupuesto es obligatorio.');
    }
    if ($anio < 2000 || $anio > 2100) {
      throw new InvalidArgumentException('El anio del presupuesto no es valido.');
    }
    if ($version <= 0) {
      throw new InvalidArgumentException('La version debe ser mayor a cero.');
    }
    return $this->repository->createPresupuesto($areaId, $nombre, $anio, $version, trim($observaciones));
  }

  public function deletePresupuesto(int $presupuestoId): void
  {
    if ($presupuestoId <= 0) {
      throw new InvalidArgumentException('El presupuesto seleccionado no es valido.');
    }
    if (!$this->repository->deletePresupuesto($presupuestoId)) {
      throw new InvalidArgumentException('No fue posible eliminar el presupuesto.');
    }
  }

  public function createComponente(int $presupuestoId, string $nombre, int $orden, string $observaciones): int
  {
    if ($presupuestoId <= 0) {
      throw new InvalidArgumentException('El presupuesto seleccionado no es valido.');
    }
    $nombre = trim($nombre);
    if ($nombre === '') {
      throw new InvalidArgumentException('El nombre del componente es obligatorio.');
    }
    if ($orden <= 0) {
      $orden = 1;
    }
    return $this->repository->createComponente($presupuestoId, $nombre, $orden, trim($observaciones));
  }

  public function updateComponente(int $id, string $nombre, int $orden, string $estado, string $observaciones): void
  {
    if ($id <= 0) {
      throw new InvalidArgumentException('El componente seleccionado no es valido.');
    }
    $nombre = trim($nombre);
    if ($nombre === '') {
      throw new InvalidArgumentException('El nombre del componente es obligatorio.');
    }
    if ($orden <= 0) {
      $orden = 1;
    }
    $estado = $estado === 'inactivo' ? 'inactivo' : 'activo';
    $this->repository->updateComponente($id, $nombre, $orden, $estado, trim($observaciones));
  }

  public function deleteComponente(int $id): void
  {
    if ($id <= 0) {
      throw new InvalidArgumentException('El componente seleccionado no es valido.');
    }
    if (!$this->repository->deleteComponente($id)) {
      throw new InvalidArgumentException('No fue posible eliminar el componente.');
    }
  }

  public function createVariable(
    int $componenteId,
    int $item,
    string $nombreVariable,
    string $unidad,
    float $cantidad,
    float $base,
    float $tasa,
    int $orden,
    int $catalogoId,
    string $observaciones
  ): int {
    $item = max(1, $item);
    $orden = max(1, $orden);
    $nombreVariable = trim($nombreVariable);
    if ($nombreVariable === '') {
      throw new InvalidArgumentException('El nombre de la variable es obligatorio.');
    }
    $unidad = trim($unidad);
    if ($unidad === '') {
      throw new InvalidArgumentException('La unidad es obligatoria.');
    }
    if ($cantidad < 0 || $base < 0 || $tasa < 0) {
      throw new InvalidArgumentException('Cantidad, base y tasa deben ser mayores o iguales a cero.');
    }
    $catalogoId = max(0, $catalogoId);
    return $this->repository->createVariable(
      $componenteId,
      $item,
      $nombreVariable,
      $unidad,
      $cantidad,
      $base,
      $tasa,
      $orden,
      $catalogoId,
      trim($observaciones)
    );
  }

  public function updateVariable(
    int $id,
    int $item,
    string $nombreVariable,
    string $unidad,
    float $cantidad,
    float $base,
    float $tasa,
    int $orden,
    string $estado,
    int $catalogoId,
    string $observaciones
  ): void {
    if ($id <= 0) {
      throw new InvalidArgumentException('La variable seleccionada no es valida.');
    }
    $item = max(1, $item);
    $orden = max(1, $orden);
    $nombreVariable = trim($nombreVariable);
    if ($nombreVariable === '') {
      throw new InvalidArgumentException('El nombre de la variable es obligatorio.');
    }
    $unidad = trim($unidad);
    if ($unidad === '') {
      throw new InvalidArgumentException('La unidad es obligatoria.');
    }
    if ($cantidad < 0 || $base < 0 || $tasa < 0) {
      throw new InvalidArgumentException('Cantidad, base y tasa deben ser mayores o iguales a cero.');
    }
    $estado = $estado === 'inactivo' ? 'inactivo' : 'activo';
    $catalogoId = max(0, $catalogoId);
    $this->repository->updateVariable(
      $id,
      $item,
      $nombreVariable,
      $unidad,
      $cantidad,
      $base,
      $tasa,
      $orden,
      $estado,
      $catalogoId,
      trim($observaciones)
    );
  }

  /**
   * @return array<int, array<string, mixed>>
   */
  public function listCatalogoByArea(int $areaId): array
  {
    return $this->repository->listCatalogoByArea($areaId);
  }

  public function deleteVariable(int $id): void
  {
    if ($id <= 0) {
      throw new InvalidArgumentException('La variable seleccionada no es valida.');
    }
    if (!$this->repository->deleteVariable($id)) {
      throw new InvalidArgumentException('No fue posible eliminar la variable.');
    }
  }

  /**
   * @return array<string, mixed>
   */
  public function buildComparativo(int $presupuestoId, int $componenteId = 0): array
  {
    if ($presupuestoId <= 0) {
      return [
        'rows' => [],
        'summary' => [
          'presupuesto_parametrico' => 0.0,
          'presupuesto_registrado' => 0.0,
          'resultado_real' => 0.0,
          'desviacion_vs_parametrico' => 0.0,
          'desviacion_vs_registrado' => 0.0,
          'cumplimiento_pct' => null,
        ],
      ];
    }

    $presupuesto = $this->repository->findPresupuesto($presupuestoId);
    $areaId = (int)($presupuesto['area_id'] ?? 0);
    $anio = (int)($presupuesto['periodo_anio'] ?? 0);

    $baseRows = $this->repository->listComparativoBaseRows($presupuestoId);
    $projectionByCatalog = $this->repository->projectionTotalsByCatalog($areaId, $anio);

    $rows = [];
    $summaryParametrico = 0.0;
    $catalogoIds = [];
    foreach ($baseRows as $row) {
      $currentComponenteId = (int)($row['componente_id'] ?? 0);
      if ($componenteId > 0 && $currentComponenteId !== $componenteId) {
        continue;
      }
      $catalogoId = (int)($row['catalogo_id'] ?? 0);
      $parametrico = (float)($row['presupuesto_parametrico'] ?? 0);
      $proyeccion = $projectionByCatalog[$catalogoId] ?? ['presupuesto_registrado' => 0.0, 'resultado_real' => 0.0];
      $presupuestoRegistrado = (float)($proyeccion['presupuesto_registrado'] ?? 0.0);
      $resultadoReal = (float)($proyeccion['resultado_real'] ?? 0.0);
      $rows[] = [
        'componente_id' => $currentComponenteId,
        'componente_nombre' => (string)($row['nombre_componente'] ?? ''),
        'componente_orden' => (int)($row['componente_orden'] ?? 0),
        'catalogo_id' => $catalogoId,
        'cuenta_mayor' => (string)($row['cuenta_mayor'] ?? ''),
        'cuenta_aux' => (string)($row['cuenta_aux'] ?? ''),
        'cuenta_nombre' => (string)($row['catalogo_nombre'] ?? ''),
        'presupuesto_parametrico' => $parametrico,
        'presupuesto_registrado' => $presupuestoRegistrado,
        'resultado_real' => $resultadoReal,
        'desviacion_vs_parametrico' => $resultadoReal - $parametrico,
        'desviacion_vs_registrado' => $resultadoReal - $presupuestoRegistrado,
      ];
      $summaryParametrico += $parametrico;
      if ($catalogoId > 0) {
        $catalogoIds[$catalogoId] = true;
      }
    }

    $summaryRegistrado = 0.0;
    $summaryResultado = 0.0;
    foreach (array_keys($catalogoIds) as $catalogoId) {
      $projection = $projectionByCatalog[(int)$catalogoId] ?? ['presupuesto_registrado' => 0.0, 'resultado_real' => 0.0];
      $summaryRegistrado += (float)($projection['presupuesto_registrado'] ?? 0.0);
      $summaryResultado += (float)($projection['resultado_real'] ?? 0.0);
    }

    return [
      'rows' => $rows,
      'summary' => [
        'presupuesto_parametrico' => $summaryParametrico,
        'presupuesto_registrado' => $summaryRegistrado,
        'resultado_real' => $summaryResultado,
        'desviacion_vs_parametrico' => $summaryResultado - $summaryParametrico,
        'desviacion_vs_registrado' => $summaryResultado - $summaryRegistrado,
        'cumplimiento_pct' => $summaryParametrico != 0.0 ? ($summaryResultado / $summaryParametrico) * 100.0 : null,
      ],
    ];
  }

  /**
   * @return array<string, mixed>
   */
  public function buildDetalle(int $presupuestoId): array
  {
    $componentes = $this->repository->listComponentes($presupuestoId);
    $variables = $this->repository->listVariablesByPresupuesto($presupuestoId);
    $variablesByComponent = [];
    foreach ($variables as $variable) {
      $componenteId = (int)($variable['componente_id'] ?? 0);
      $cantidad = (float)($variable['cantidad'] ?? 0);
      $base = (float)($variable['base'] ?? 0);
      $tasa = (float)($variable['tasa'] ?? 0);
      $valorUnitario = $base * $tasa;
      $totalLinea = $cantidad * $valorUnitario;
      $variable['valor_unitario'] = $valorUnitario;
      $variable['total_linea'] = $totalLinea;
      $variablesByComponent[$componenteId][] = $variable;
    }

    $subtotalByComponent = [];
    $totalGeneral = 0.0;
    foreach ($componentes as $componente) {
      $componentId = (int)($componente['id'] ?? 0);
      $subtotal = 0.0;
      foreach (($variablesByComponent[$componentId] ?? []) as $variable) {
        $subtotal += (float)($variable['total_linea'] ?? 0);
      }
      $subtotalByComponent[$componentId] = $subtotal;
      $totalGeneral += $subtotal;
    }

    return [
      'componentes' => $componentes,
      'variables_by_component' => $variablesByComponent,
      'subtotal_by_component' => $subtotalByComponent,
      'total_presupuesto' => $totalGeneral,
    ];
  }
}
