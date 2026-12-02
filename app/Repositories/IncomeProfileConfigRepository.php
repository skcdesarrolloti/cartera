<?php

declare(strict_types=1);

namespace App\Repositories;

use mysqli;

final class IncomeProfileConfigRepository
{
  public function __construct(private mysqli $db) {}

  public function ensureSchema(): void
  {
    $this->db->query(
      "CREATE TABLE IF NOT EXISTS finanzas_perfil_informe_config (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        area_id INT UNSIGNED NOT NULL,
        perfil_default VARCHAR(20) NOT NULL DEFAULT 'gerencial',
        bloqueo_estricto TINYINT(1) NOT NULL DEFAULT 0,
        updated_by VARCHAR(80) NOT NULL DEFAULT 'sistema',
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uq_finanzas_perfil_informe_config_area (area_id)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );
  }

  /**
   * @return array{
   *   exists: bool,
   *   area_id: int,
   *   default_profile: string,
   *   is_locked: bool,
   *   updated_by: string,
   *   updated_at: string
   * }
   */
  public function getByArea(int $areaId, string $fallbackProfile = 'gerencial', bool $readOnly = false): array
  {
    if (!$readOnly) $this->ensureSchema();
    else {
      $exists=$this->db->query("SELECT 1 FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='finanzas_perfil_informe_config'");
      if (!$exists || !$exists->num_rows) return ['exists'=>false,'area_id'=>$areaId,'default_profile'=>$this->normalizeProfile($fallbackProfile,'niif'),'is_locked'=>false,'updated_by'=>'sistema','updated_at'=>''];
    }
    $fallback = $this->normalizeProfile($fallbackProfile, 'gerencial');
    if ($areaId <= 0) {
      return [
        'exists' => false,
        'area_id' => 0,
        'default_profile' => $fallback,
        'is_locked' => false,
        'updated_by' => 'sistema',
        'updated_at' => '',
      ];
    }

    $stmt = $this->db->prepare(
      "SELECT area_id, perfil_default, bloqueo_estricto, updated_by, updated_at
       FROM finanzas_perfil_informe_config
       WHERE area_id = ?
       LIMIT 1"
    );
    if ($stmt === false) {
      return [
        'exists' => false,
        'area_id' => $areaId,
        'default_profile' => $fallback,
        'is_locked' => false,
        'updated_by' => 'sistema',
        'updated_at' => '',
      ];
    }
    $stmt->bind_param('i', $areaId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!is_array($row)) {
      return [
        'exists' => false,
        'area_id' => $areaId,
        'default_profile' => $fallback,
        'is_locked' => false,
        'updated_by' => 'sistema',
        'updated_at' => '',
      ];
    }

    return [
      'exists' => true,
      'area_id' => (int)($row['area_id'] ?? $areaId),
      'default_profile' => $this->normalizeProfile((string)($row['perfil_default'] ?? $fallback), $fallback),
      'is_locked' => (int)($row['bloqueo_estricto'] ?? 0) === 1,
      'updated_by' => trim((string)($row['updated_by'] ?? 'sistema')),
      'updated_at' => trim((string)($row['updated_at'] ?? '')),
    ];
  }

  public function save(int $areaId, string $defaultProfile, bool $isLocked, string $updatedBy = 'usuario'): bool
  {
    $this->ensureSchema();
    if ($areaId <= 0) {
      return false;
    }

    $profile = $this->normalizeProfile($defaultProfile, 'gerencial');
    $lockedFlag = $isLocked ? 1 : 0;
    $safeUpdatedBy = substr(trim($updatedBy), 0, 80);
    if ($safeUpdatedBy === '') {
      $safeUpdatedBy = 'usuario';
    }

    $stmt = $this->db->prepare(
      "INSERT INTO finanzas_perfil_informe_config (area_id, perfil_default, bloqueo_estricto, updated_by)
       VALUES (?, ?, ?, ?)
       ON DUPLICATE KEY UPDATE
         perfil_default = VALUES(perfil_default),
         bloqueo_estricto = VALUES(bloqueo_estricto),
         updated_by = VALUES(updated_by),
         updated_at = CURRENT_TIMESTAMP"
    );
    if ($stmt === false) {
      return false;
    }
    $stmt->bind_param('isis', $areaId, $profile, $lockedFlag, $safeUpdatedBy);
    $ok = $stmt->execute();
    $stmt->close();
    return $ok;
  }

  private function normalizeProfile(string $profile, string $fallback = 'gerencial'): string
  {
    $normalized = strtolower(trim($profile));
    if ($normalized === 'niif') {
      return 'niif';
    }
    if ($normalized === 'gerencial') {
      return 'gerencial';
    }
    return strtolower(trim($fallback)) === 'niif' ? 'niif' : 'gerencial';
  }
}
