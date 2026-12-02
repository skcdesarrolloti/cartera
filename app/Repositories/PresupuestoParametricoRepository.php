<?php

declare(strict_types=1);

namespace App\Repositories;

use mysqli;
use mysqli_result;
use RuntimeException;

final class PresupuestoParametricoRepository
{
  public function __construct(private mysqli $db) {}

  public function ensureSchema(): void
  {
    $this->db->query(
      "CREATE TABLE IF NOT EXISTS presupuesto_parametrico_maestros (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        area_id INT UNSIGNED NOT NULL,
        nombre VARCHAR(180) NOT NULL,
        periodo_anio SMALLINT NOT NULL,
        version SMALLINT UNSIGNED NOT NULL DEFAULT 1,
        estado ENUM('borrador','aprobado','cerrado','anulado') NOT NULL DEFAULT 'borrador',
        observaciones VARCHAR(500) DEFAULT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uq_presupuesto_param_area_anio_version (area_id, periodo_anio, version),
        KEY idx_presupuesto_param_area (area_id)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
    $this->throwOnError();

    $this->db->query(
      "CREATE TABLE IF NOT EXISTS presupuesto_parametrico_componentes (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        presupuesto_id BIGINT UNSIGNED NOT NULL,
        nombre_componente VARCHAR(180) NOT NULL,
        orden INT UNSIGNED NOT NULL DEFAULT 1,
        estado ENUM('activo','inactivo') NOT NULL DEFAULT 'activo',
        observaciones VARCHAR(500) DEFAULT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        KEY idx_presupuesto_param_comp_presupuesto (presupuesto_id),
        CONSTRAINT fk_presupuesto_param_comp_presupuesto
          FOREIGN KEY (presupuesto_id) REFERENCES presupuesto_parametrico_maestros(id)
          ON DELETE CASCADE ON UPDATE CASCADE
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
    $this->throwOnError();

    $this->db->query(
      "CREATE TABLE IF NOT EXISTS presupuesto_parametrico_variables (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        componente_id BIGINT UNSIGNED NOT NULL,
        catalogo_id INT UNSIGNED NULL,
        item INT UNSIGNED NOT NULL,
        nombre_variable VARCHAR(180) NOT NULL,
        unidad VARCHAR(60) NOT NULL,
        cantidad DECIMAL(16,4) NOT NULL DEFAULT 0.0000,
        base DECIMAL(16,4) NOT NULL DEFAULT 0.0000,
        tasa DECIMAL(16,6) NOT NULL DEFAULT 0.000000,
        orden INT UNSIGNED NOT NULL DEFAULT 1,
        estado ENUM('activo','inactivo') NOT NULL DEFAULT 'activo',
        observaciones VARCHAR(500) DEFAULT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        KEY idx_presupuesto_param_var_componente (componente_id),
        KEY idx_presupuesto_param_var_catalogo (catalogo_id),
        CONSTRAINT fk_presupuesto_param_var_componente
          FOREIGN KEY (componente_id) REFERENCES presupuesto_parametrico_componentes(id)
          ON DELETE CASCADE ON UPDATE CASCADE
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
    $this->throwOnError();
    $this->ensureVariableCatalogoColumnExists();
  }

  /**
   * @return array<int, array<string, mixed>>
   */
  public function listPresupuestosByArea(int $areaId): array
  {
    $stmt = $this->db->prepare(
      "SELECT id, area_id, nombre, periodo_anio, version, estado, observaciones, created_at
       FROM presupuesto_parametrico_maestros
       WHERE area_id = ?
       ORDER BY periodo_anio DESC, version DESC, id DESC"
    );
    if (!$stmt) {
      throw new RuntimeException('No fue posible preparar la consulta de presupuestos.');
    }
    $stmt->bind_param('i', $areaId);
    $stmt->execute();
    $rows = $this->fetchAllAssoc($stmt->get_result());
    $stmt->close();
    return $rows;
  }

  /**
   * @return array<string, mixed>|null
   */
  public function findPresupuesto(int $id): ?array
  {
    $stmt = $this->db->prepare(
      "SELECT id, area_id, nombre, periodo_anio, version, estado, observaciones, created_at
       FROM presupuesto_parametrico_maestros
       WHERE id = ?
       LIMIT 1"
    );
    if (!$stmt) {
      throw new RuntimeException('No fue posible consultar el presupuesto.');
    }
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result ? $result->fetch_assoc() : null;
    $stmt->close();
    return is_array($row) ? $row : null;
  }

  public function createPresupuesto(int $areaId, string $nombre, int $anio, int $version, string $observaciones): int
  {
    $stmt = $this->db->prepare(
      'INSERT INTO presupuesto_parametrico_maestros (area_id, nombre, periodo_anio, version, observaciones) VALUES (?, ?, ?, ?, ?)'
    );
    if (!$stmt) {
      throw new RuntimeException('No fue posible crear el presupuesto.');
    }
    $stmt->bind_param('isiis', $areaId, $nombre, $anio, $version, $observaciones);
    $ok = $stmt->execute();
    $insertId = (int)$stmt->insert_id;
    $stmt->close();
    if (!$ok || $insertId <= 0) {
      throw new RuntimeException('No fue posible crear el presupuesto.');
    }
    return $insertId;
  }

  public function deletePresupuesto(int $id): bool
  {
    $stmt = $this->db->prepare('DELETE FROM presupuesto_parametrico_maestros WHERE id = ?');
    if (!$stmt) {
      throw new RuntimeException('No fue posible eliminar el presupuesto.');
    }
    $stmt->bind_param('i', $id);
    $ok = $stmt->execute();
    $affected = $stmt->affected_rows;
    $stmt->close();
    return $ok && $affected > 0;
  }

  /**
   * @return array<int, array<string, mixed>>
   */
  public function listComponentes(int $presupuestoId): array
  {
    $stmt = $this->db->prepare(
      "SELECT id, presupuesto_id, nombre_componente, orden, estado, observaciones, created_at
       FROM presupuesto_parametrico_componentes
       WHERE presupuesto_id = ?
       ORDER BY orden ASC, id ASC"
    );
    if (!$stmt) {
      throw new RuntimeException('No fue posible listar componentes.');
    }
    $stmt->bind_param('i', $presupuestoId);
    $stmt->execute();
    $rows = $this->fetchAllAssoc($stmt->get_result());
    $stmt->close();
    return $rows;
  }

  public function createComponente(int $presupuestoId, string $nombre, int $orden, string $observaciones): int
  {
    $stmt = $this->db->prepare(
      'INSERT INTO presupuesto_parametrico_componentes (presupuesto_id, nombre_componente, orden, observaciones) VALUES (?, ?, ?, ?)'
    );
    if (!$stmt) {
      throw new RuntimeException('No fue posible crear el componente.');
    }
    $stmt->bind_param('isis', $presupuestoId, $nombre, $orden, $observaciones);
    $ok = $stmt->execute();
    $insertId = (int)$stmt->insert_id;
    $stmt->close();
    if (!$ok || $insertId <= 0) {
      throw new RuntimeException('No fue posible crear el componente.');
    }
    return $insertId;
  }

  public function updateComponente(int $id, string $nombre, int $orden, string $estado, string $observaciones): bool
  {
    $stmt = $this->db->prepare(
      'UPDATE presupuesto_parametrico_componentes SET nombre_componente = ?, orden = ?, estado = ?, observaciones = ? WHERE id = ?'
    );
    if (!$stmt) {
      throw new RuntimeException('No fue posible actualizar el componente.');
    }
    $stmt->bind_param('sissi', $nombre, $orden, $estado, $observaciones, $id);
    $ok = $stmt->execute();
    $stmt->close();
    return $ok;
  }

  public function deleteComponente(int $id): bool
  {
    $stmt = $this->db->prepare('DELETE FROM presupuesto_parametrico_componentes WHERE id = ?');
    if (!$stmt) {
      throw new RuntimeException('No fue posible eliminar el componente.');
    }
    $stmt->bind_param('i', $id);
    $ok = $stmt->execute();
    $affected = $stmt->affected_rows;
    $stmt->close();
    return $ok && $affected > 0;
  }

  /**
   * @return array<int, array<string, mixed>>
   */
  public function listVariablesByPresupuesto(int $presupuestoId): array
  {
    $stmt = $this->db->prepare(
      "SELECT
          v.id,
          v.componente_id,
          v.catalogo_id,
          v.item,
          v.nombre_variable,
          v.unidad,
          v.cantidad,
          v.base,
          v.tasa,
          v.orden,
          v.estado,
          v.observaciones,
          c.presupuesto_id,
          cc.cuenta_mayor,
          cc.cuenta_aux,
          cc.nombre AS catalogo_nombre
        FROM presupuesto_parametrico_variables v
        INNER JOIN presupuesto_parametrico_componentes c ON c.id = v.componente_id
        LEFT JOIN cuentas_catalogo cc ON cc.id = v.catalogo_id
        WHERE c.presupuesto_id = ?
        ORDER BY c.orden ASC, v.orden ASC, v.id ASC"
    );
    if (!$stmt) {
      throw new RuntimeException('No fue posible listar las variables.');
    }
    $stmt->bind_param('i', $presupuestoId);
    $stmt->execute();
    $rows = $this->fetchAllAssoc($stmt->get_result());
    $stmt->close();
    return $rows;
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
    $stmt = $this->db->prepare(
      'INSERT INTO presupuesto_parametrico_variables (componente_id, item, nombre_variable, unidad, cantidad, base, tasa, orden, catalogo_id, observaciones) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NULLIF(?, 0), ?)'
    );
    if (!$stmt) {
      throw new RuntimeException('No fue posible crear la variable.');
    }
    $stmt->bind_param('iissdddiis', $componenteId, $item, $nombreVariable, $unidad, $cantidad, $base, $tasa, $orden, $catalogoId, $observaciones);
    $ok = $stmt->execute();
    $insertId = (int)$stmt->insert_id;
    $stmt->close();
    if (!$ok || $insertId <= 0) {
      throw new RuntimeException('No fue posible crear la variable.');
    }
    return $insertId;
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
  ): bool {
    $stmt = $this->db->prepare(
      'UPDATE presupuesto_parametrico_variables SET item = ?, nombre_variable = ?, unidad = ?, cantidad = ?, base = ?, tasa = ?, orden = ?, estado = ?, catalogo_id = NULLIF(?, 0), observaciones = ? WHERE id = ?'
    );
    if (!$stmt) {
      throw new RuntimeException('No fue posible actualizar la variable.');
    }
    $stmt->bind_param('issdddisisi', $item, $nombreVariable, $unidad, $cantidad, $base, $tasa, $orden, $estado, $catalogoId, $observaciones, $id);
    $ok = $stmt->execute();
    $stmt->close();
    return $ok;
  }

  /**
   * @return array<int, array<string, mixed>>
   */
  public function listCatalogoByArea(int $areaId): array
  {
    if ($areaId <= 0) {
      return [];
    }
    $stmt = $this->db->prepare(
      "SELECT id, cuenta_mayor, cuenta_aux, nombre
       FROM cuentas_catalogo
       WHERE area_id = ? AND activo = 1
       ORDER BY cuenta_mayor ASC, cuenta_aux ASC, id ASC"
    );
    if (!$stmt) {
      return [];
    }
    $stmt->bind_param('i', $areaId);
    $stmt->execute();
    $rows = $this->fetchAllAssoc($stmt->get_result());
    $stmt->close();
    return $rows;
  }

  /**
   * @return array<int, array<string, mixed>>
   */
  public function listComparativoBaseRows(int $presupuestoId): array
  {
    if ($presupuestoId <= 0) {
      return [];
    }
    $stmt = $this->db->prepare(
      "SELECT
          c.id AS componente_id,
          c.nombre_componente,
          c.orden AS componente_orden,
          v.catalogo_id,
          cc.cuenta_mayor,
          cc.cuenta_aux,
          cc.nombre AS catalogo_nombre,
          SUM(v.cantidad * (v.base * v.tasa)) AS presupuesto_parametrico
       FROM presupuesto_parametrico_componentes c
       INNER JOIN presupuesto_parametrico_variables v ON v.componente_id = c.id
       LEFT JOIN cuentas_catalogo cc ON cc.id = v.catalogo_id
       WHERE c.presupuesto_id = ? AND v.catalogo_id IS NOT NULL
       GROUP BY c.id, c.nombre_componente, c.orden, v.catalogo_id, cc.cuenta_mayor, cc.cuenta_aux, cc.nombre
       ORDER BY c.orden ASC, c.id ASC, cc.cuenta_aux ASC, v.catalogo_id ASC"
    );
    if (!$stmt) {
      throw new RuntimeException('No fue posible construir el comparativo base.');
    }
    $stmt->bind_param('i', $presupuestoId);
    $stmt->execute();
    $rows = $this->fetchAllAssoc($stmt->get_result());
    $stmt->close();
    return $rows;
  }

  /**
   * @return array<int, array<string, float>>
   */
  public function projectionTotalsByCatalog(int $areaId, int $anio): array
  {
    if ($areaId <= 0 || $anio <= 0) {
      return [];
    }
    if (!$this->tableExists('cuentas_catalogo') || !$this->tableExists('cuentas_proyeccion_mensual')) {
      return [];
    }
    $stmt = $this->db->prepare(
      "SELECT
          m.catalogo_id,
          SUM(m.presupuesto) AS presupuesto_registrado,
          SUM(m.resultado) AS resultado_real
       FROM cuentas_proyeccion_mensual m
       INNER JOIN cuentas_catalogo c ON c.id = m.catalogo_id
       WHERE c.area_id = ? AND c.activo = 1 AND m.anio = ?
       GROUP BY m.catalogo_id"
    );
    if (!$stmt) {
      return [];
    }
    $stmt->bind_param('ii', $areaId, $anio);
    $stmt->execute();
    $rows = $this->fetchAllAssoc($stmt->get_result());
    $stmt->close();

    $map = [];
    foreach ($rows as $row) {
      $catalogoId = (int)($row['catalogo_id'] ?? 0);
      if ($catalogoId <= 0) {
        continue;
      }
      $map[$catalogoId] = [
        'presupuesto_registrado' => (float)($row['presupuesto_registrado'] ?? 0),
        'resultado_real' => (float)($row['resultado_real'] ?? 0),
      ];
    }
    return $map;
  }

  public function deleteVariable(int $id): bool
  {
    $stmt = $this->db->prepare('DELETE FROM presupuesto_parametrico_variables WHERE id = ?');
    if (!$stmt) {
      throw new RuntimeException('No fue posible eliminar la variable.');
    }
    $stmt->bind_param('i', $id);
    $ok = $stmt->execute();
    $affected = $stmt->affected_rows;
    $stmt->close();
    return $ok && $affected > 0;
  }

  private function throwOnError(): void
  {
    if ($this->db->errno !== 0) {
      throw new RuntimeException('Error de base de datos: ' . $this->db->error);
    }
  }

  private function ensureVariableCatalogoColumnExists(): void
  {
    $result = $this->db->query("SHOW COLUMNS FROM presupuesto_parametrico_variables LIKE 'catalogo_id'");
    if ($result instanceof mysqli_result && $result->num_rows > 0) {
      return;
    }
    $this->db->query(
      "ALTER TABLE presupuesto_parametrico_variables
       ADD COLUMN catalogo_id INT UNSIGNED NULL AFTER componente_id,
       ADD KEY idx_presupuesto_param_var_catalogo (catalogo_id)"
    );
    $this->throwOnError();
  }

  private function tableExists(string $tableName): bool
  {
    $safe = preg_replace('/[^a-zA-Z0-9_]/', '', $tableName) ?? '';
    if ($safe === '') {
      return false;
    }
    $result = $this->db->query("SHOW TABLES LIKE '" . $this->db->real_escape_string($safe) . "'");
    if (!$result instanceof mysqli_result) {
      return false;
    }
    return $result->num_rows > 0;
  }

  /**
   * @return array<int, array<string, mixed>>
   */
  private function fetchAllAssoc(?mysqli_result $result): array
  {
    if (!$result) {
      return [];
    }
    /** @var array<int, array<string, mixed>> $rows */
    $rows = $result->fetch_all(MYSQLI_ASSOC);
    return $rows;
  }
}
