<?php

declare(strict_types=1);

namespace App\Repositories;

use mysqli;

final class CuentasCatalogoAdminRepository
{
  public function __construct(private mysqli $db)
  {
  }

  public function ensureSchema(): void
  {
    $this->db->query("CREATE TABLE IF NOT EXISTS cuentas_catalogo (
      id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
      area_id INT UNSIGNED NOT NULL,
      cuenta_mayor VARCHAR(4) NOT NULL,
      cuenta_aux VARCHAR(20) NOT NULL,
      nombre VARCHAR(180) NULL,
      orden_vis INT NOT NULL DEFAULT 0,
      activo TINYINT(1) NOT NULL DEFAULT 1,
      created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
      UNIQUE KEY uq_area_aux (area_id, cuenta_aux),
      KEY idx_area_mayor (area_id, cuenta_mayor, activo)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
  }

  public function rowsByArea(int $areaId): array
  {
    if ($areaId <= 0) {
      return [];
    }
    $stmt = $this->db->prepare(
      "SELECT id, area_id, cuenta_mayor, cuenta_aux, nombre, orden_vis, activo
       FROM cuentas_catalogo
       WHERE area_id = ?
       ORDER BY cuenta_mayor ASC, cuenta_aux ASC, id ASC"
    );
    $stmt->bind_param('i', $areaId);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $rows;
  }

  public function upsert(
    int $areaId,
    string $cuentaMayor,
    string $cuentaAux,
    string $nombre,
    int $ordenVis,
    int $activo
  ): void {
    $stmt = $this->db->prepare(
      "INSERT INTO cuentas_catalogo (area_id, cuenta_mayor, cuenta_aux, nombre, orden_vis, activo)
       VALUES (?, ?, ?, ?, ?, ?)
       ON DUPLICATE KEY UPDATE
         cuenta_mayor = VALUES(cuenta_mayor),
         nombre = VALUES(nombre),
         orden_vis = VALUES(orden_vis),
         activo = VALUES(activo)"
    );
    $stmt->bind_param('isssii', $areaId, $cuentaMayor, $cuentaAux, $nombre, $ordenVis, $activo);
    $stmt->execute();
    $stmt->close();
  }

  public function toggleActive(int $id, int $active): void
  {
    if ($id <= 0) {
      return;
    }
    $stmt = $this->db->prepare('UPDATE cuentas_catalogo SET activo=? WHERE id=? LIMIT 1');
    $stmt->bind_param('ii', $active, $id);
    $stmt->execute();
    $stmt->close();
  }
}
