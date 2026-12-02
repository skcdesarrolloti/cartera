<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\CuentasCatalogoAdminRepository;
use InvalidArgumentException;

final class CuentasCatalogoAdminService
{
  public function __construct(private CuentasCatalogoAdminRepository $repository)
  {
  }

  public function listByArea(int $areaId): array
  {
    return $this->repository->rowsByArea($areaId);
  }

  public function saveSingle(
    int $areaId,
    string $cuentaAux,
    string $nombre,
    ?string $cuentaMayor = null,
    string $tipoCuenta = 'ingresos'
  ): void
  {
    $cleanAux = preg_replace('/\D+/', '', $cuentaAux) ?? '';
    if ($areaId <= 0 || $cleanAux === '') {
      throw new InvalidArgumentException('Debes indicar area y cuenta auxiliar validas.');
    }
    $major = preg_replace('/\D+/', '', (string)$cuentaMayor) ?? '';
    $major = $major !== '' ? substr($major, 0, 4) : substr($cleanAux, 0, 4);
    if ($major === '') {
      throw new InvalidArgumentException('No fue posible determinar cuenta mayor.');
    }
    $this->validateMajorByType($major, $tipoCuenta);
    $cleanName = trim((string)(preg_replace('/\s+/u', ' ', $nombre) ?? $nombre));
    $this->repository->upsert($areaId, $major, $cleanAux, $cleanName, 0, 1);
  }

  public function importCsv(int $areaId, string $csvPath): array
  {
    if ($areaId <= 0) {
      throw new InvalidArgumentException('Debes seleccionar un area valida.');
    }
    if (!is_file($csvPath)) {
      throw new InvalidArgumentException('No se encontro el archivo CSV para procesar.');
    }

    $handle = fopen($csvPath, 'rb');
    if ($handle === false) {
      throw new InvalidArgumentException('No fue posible abrir el CSV.');
    }

    $processed = 0;
    $imported = 0;
    while (($row = fgetcsv($handle, 0, ';')) !== false) {
      if (!is_array($row) || count($row) < 1) {
        continue;
      }
      $first = trim((string)($row[0] ?? ''));
      if ($first === '' || str_starts_with(strtoupper($first), 'CUENTA_AUX')) {
        continue;
      }
      $processed++;
      $cuentaAux = preg_replace('/\D+/', '', (string)($row[0] ?? '')) ?? '';
      $nombre = trim((string)($row[1] ?? ''));
      $cuentaMayor = preg_replace('/\D+/', '', (string)($row[2] ?? '')) ?? '';
      $ordenVis = (int)($row[3] ?? 0);
      $activo = ((int)($row[4] ?? 1)) === 0 ? 0 : 1;
      if ($cuentaAux === '') {
        continue;
      }
      $cuentaMayor = $cuentaMayor !== '' ? substr($cuentaMayor, 0, 4) : substr($cuentaAux, 0, 4);
      $this->repository->upsert($areaId, $cuentaMayor, $cuentaAux, $nombre, $ordenVis, $activo);
      $imported++;
    }
    fclose($handle);

    return [
      'processed' => $processed,
      'imported' => $imported,
    ];
  }

  public function toggle(int $id, bool $active): void
  {
    $this->repository->toggleActive($id, $active ? 1 : 0);
  }

  private function validateMajorByType(string $major, string $tipoCuenta): void
  {
    $normalizedType = strtolower(trim($tipoCuenta));
    if ($normalizedType === 'balance') {
      if (!str_starts_with($major, '1') && !str_starts_with($major, '2') && !str_starts_with($major, '3')) {
        throw new InvalidArgumentException('Para balance la cuenta mayor debe iniciar en 1, 2 o 3.');
      }
      return;
    }
    if ($normalizedType === 'gastos') {
      if (!str_starts_with($major, '5')) {
        throw new InvalidArgumentException('Para gastos la cuenta mayor debe iniciar en 5.');
      }
      return;
    }
    if (!str_starts_with($major, '41') && !str_starts_with($major, '42')) {
      throw new InvalidArgumentException('Para ingresos la cuenta mayor debe iniciar en 41 o 42.');
    }
  }
}
