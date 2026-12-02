<?php

declare(strict_types=1);

namespace App\Repositories;

final class AreaRepository
{
  public function __construct(private \mysqli $db) {}

  public function allReadOnly(): array
  {
    $result = $this->db->query('SELECT id, nombre FROM areas WHERE activo = 1 ORDER BY nombre ASC');
    if (!$result) {
      throw new \RuntimeException('No se pudieron consultar las gestiones existentes.');
    }
    return $result->fetch_all(MYSQLI_ASSOC);
  }

  public function ensureTable(): void
  {
    $this->db->query(
      "CREATE TABLE IF NOT EXISTS areas (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                nombre VARCHAR(160) NOT NULL,
                activo TINYINT(1) NOT NULL DEFAULT 1,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY uq_areas_nombre (nombre)
            ) ENGINE=InnoDB"
    );
    $this->ensureActiveColumnExists();
  }

  /**
   * @return array<int, array{id:int, nombre:string}>
   */
  public function all(): array
  {
    $this->ensureActiveColumnExists();
    $result = $this->db->query('SELECT id, nombre FROM areas WHERE activo = 1 ORDER BY nombre ASC');
    if (!$result) {
      return [];
    }

    /** @var array<int, array{id:int, nombre:string}> $rows */
    $rows = $result->fetch_all(MYSQLI_ASSOC);
    return $rows;
  }

  /**
   * @return array<int, array{id:int, nombre:string, activo:int}>
   */
  public function allWithStatus(): array
  {
    $this->ensureActiveColumnExists();
    $result = $this->db->query('SELECT id, nombre, activo FROM areas ORDER BY nombre ASC');
    if (!$result) {
      return [];
    }

    /** @var array<int, array{id:int, nombre:string, activo:int}> $rows */
    $rows = $result->fetch_all(MYSQLI_ASSOC);
    return $rows;
  }

  /**
   * @return array{id:int, nombre:string, activo:int}|null
   */
  public function find(int $id): ?array
  {
    $this->ensureActiveColumnExists();
    $stmt = $this->db->prepare('SELECT id, nombre, activo FROM areas WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!is_array($row)) {
      return null;
    }

    return [
      'id' => (int)$row['id'],
      'nombre' => (string)$row['nombre'],
      'activo' => (int)($row['activo'] ?? 1),
    ];
  }

  public function create(string $nombre): int
  {
    $this->ensureActiveColumnExists();
    $stmt = $this->db->prepare('INSERT INTO areas (nombre, activo) VALUES (?, 1)');
    $stmt->bind_param('s', $nombre);
    $stmt->execute();
    $newId = (int)$stmt->insert_id;
    $stmt->close();

    return $newId;
  }

  public function update(int $id, string $nombre): bool
  {
    $stmt = $this->db->prepare('UPDATE areas SET nombre = ? WHERE id = ?');
    $stmt->bind_param('si', $nombre, $id);
    $stmt->execute();
    $affected = $stmt->affected_rows;
    $stmt->close();

    return $affected >= 0;
  }

  public function delete(int $id): bool
  {
    $stmt = $this->db->prepare('DELETE FROM areas WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $affected = $stmt->affected_rows;
    $stmt->close();

    return $affected > 0;
  }

  public function updateActive(int $id, bool $active): bool
  {
    $this->ensureActiveColumnExists();
    $value = $active ? 1 : 0;
    $stmt = $this->db->prepare('UPDATE areas SET activo = ? WHERE id = ?');
    $stmt->bind_param('ii', $value, $id);
    $stmt->execute();
    $affected = $stmt->affected_rows;
    $stmt->close();

    return $affected >= 0;
  }

  /**
   * @return array<string,int>
   */
  public function dependencyBreakdown(int $areaId): array
  {
    $references = $this->loadReferencesToAreas();
    $counts = [];

    foreach ($references as $ref) {
      $table = $ref['table'];
      $column = $ref['column'];
      if (!$this->isSafeIdentifier($table) || !$this->isSafeIdentifier($column)) {
        continue;
      }

      $sql = sprintf('SELECT COUNT(*) AS total FROM `%s` WHERE `%s` = ?', $table, $column);
      $stmt = $this->db->prepare($sql);
      if (!$stmt) {
        continue;
      }

      $stmt->bind_param('i', $areaId);
      $stmt->execute();
      $row = $stmt->get_result()->fetch_assoc();
      $stmt->close();

      $total = (int)($row['total'] ?? 0);
      if ($total > 0) {
        $counts[$table] = $total;
      }
    }

    ksort($counts);
    return $counts;
  }

  /**
   * @return array<int, array{table:string, column:string}>
   */
  private function loadReferencesToAreas(): array
  {
    $sql = "SELECT TABLE_NAME, COLUMN_NAME
                FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE
                WHERE REFERENCED_TABLE_SCHEMA = DATABASE()
                  AND REFERENCED_TABLE_NAME = 'areas'
                  AND REFERENCED_COLUMN_NAME = 'id'";

    $result = $this->db->query($sql);
    if (!$result) {
      return [];
    }

    $refs = [];
    while ($row = $result->fetch_assoc()) {
      $table = (string)($row['TABLE_NAME'] ?? '');
      $column = (string)($row['COLUMN_NAME'] ?? '');
      if ($table === '' || $column === '') {
        continue;
      }
      $refs[] = ['table' => $table, 'column' => $column];
    }

    return $refs;
  }

  private function isSafeIdentifier(string $identifier): bool
  {
    return preg_match('/^[A-Za-z0-9_]+$/', $identifier) === 1;
  }

  private function ensureActiveColumnExists(): void
  {
    $stmt = $this->db->prepare(
      "SELECT COUNT(*) AS total
             FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = 'areas'
               AND COLUMN_NAME = 'activo'
             LIMIT 1"
    );
    if ($stmt === false) {
      return;
    }
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    $exists = (int)($row['total'] ?? 0) > 0;
    if ($exists) {
      return;
    }
    $this->db->query('ALTER TABLE areas ADD COLUMN activo TINYINT(1) NOT NULL DEFAULT 1 AFTER nombre');
  }
}
