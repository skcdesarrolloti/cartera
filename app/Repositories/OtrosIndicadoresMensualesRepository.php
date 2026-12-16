<?php

declare(strict_types=1);

namespace App\Repositories;

use mysqli;

final class OtrosIndicadoresMensualesRepository
{
  private bool $schemaReady = false;
  public function __construct(private mysqli $db) {}

  public function ensureSchema(): void
  {
    if ($this->schemaReady) return;
    $ok = $this->db->query(
      "CREATE TABLE IF NOT EXISTS finanzas_otros_indicadores_mensual (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        area_id INT UNSIGNED NOT NULL,
        funcionario_id INT UNSIGNED NULL,
        periodo_anio SMALLINT NOT NULL,
        periodo_mes TINYINT NOT NULL,
        indicador VARCHAR(180) NOT NULL,
        unidad VARCHAR(40) NULL,
        peso DECIMAL(10,4) NOT NULL DEFAULT 0.0000,
        presupuesto DECIMAL(18,2) NOT NULL DEFAULT 0.00,
        resultado DECIMAL(18,2) NOT NULL DEFAULT 0.00,
        observaciones VARCHAR(255) NULL,
        fuente VARCHAR(60) NOT NULL DEFAULT 'subida_otros_indicadores_mensual',
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uq_area_func_periodo_ind (area_id, funcionario_id, periodo_anio, periodo_mes, indicador),
        KEY idx_area_periodo (area_id, periodo_anio, periodo_mes)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );
    if (!$ok) throw new \RuntimeException('No se pudo preparar la tabla de indicadores.');
    $this->schemaReady = true;
  }

  public function upsert(
    int $areaId,
    int $funcionarioId,
    int $anio,
    int $mes,
    string $indicador,
    string $unidad,
    float $peso,
    float $presupuesto,
    float $resultado,
    string $observaciones,
    string $fuente
  ): void {
    $this->ensureSchema();

    $stmt = $this->db->prepare(
      "INSERT INTO finanzas_otros_indicadores_mensual
      (area_id, funcionario_id, periodo_anio, periodo_mes, indicador, unidad, peso, presupuesto, resultado, observaciones, fuente)
      VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
      ON DUPLICATE KEY UPDATE
      unidad = VALUES(unidad),
      peso = VALUES(peso),
      presupuesto = VALUES(presupuesto),
      resultado = VALUES(resultado),
      observaciones = VALUES(observaciones),
      fuente = VALUES(fuente),
      updated_at = CURRENT_TIMESTAMP"
    );
    $stmt->bind_param(
      'iiiissdddss',
      $areaId,
      $funcionarioId,
      $anio,
      $mes,
      $indicador,
      $unidad,
      $peso,
      $presupuesto,
      $resultado,
      $observaciones,
      $fuente
    );
    if (!$stmt->execute()) throw new \RuntimeException('No se pudo guardar el indicador. La importación se revirtió.');
    $stmt->close();
  }

  /** Whole-file validation and write are serialized and atomic, including replace-year imports. */
  public function importValidatedRows(int $areaId,array $rows,array $years,bool $replace):array
  {
    if($areaId<1||!$rows||!$years)throw new \InvalidArgumentException('No hay datos válidos para importar.');
    foreach($rows as$r)if((int)$r['area_id']!==$areaId)throw new \InvalidArgumentException('La carga contiene otra área.');
    $this->ensureSchema(); // DDL must run before the transaction, never inside upsert().
    $name='otros-indicadores-import-'.$areaId;$s=$this->db->prepare('SELECT GET_LOCK(?,5) ok');$s->bind_param('s',$name);$s->execute();$ok=(int)$s->get_result()->fetch_assoc()['ok'];$s->close();if($ok!==1)throw new \RuntimeException('Otro analista está cargando indicadores. Intenta nuevamente.');
    $started=false;
    try{
      if(!$this->db->begin_transaction())throw new \RuntimeException('No se pudo iniciar la importación segura.');$started=true;
      $years=array_values(array_unique(array_map('intval',$years)));$marks=implode(',',array_fill(0,count($years),'?'));$types='i'.str_repeat('i',count($years));$params=[$areaId,...$years];
      $s=$this->db->prepare("SELECT id,area_id,funcionario_id,periodo_anio,periodo_mes,indicador,presupuesto,resultado FROM finanzas_otros_indicadores_mensual WHERE area_id=? AND periodo_anio IN ($marks) ORDER BY id FOR UPDATE");$s->bind_param($types,...$params);$s->execute();$existing=$s->get_result()->fetch_all(MYSQLI_ASSOC);$s->close();
      \App\Services\CollectionUploadReconciliationService::assertBalanced($rows,$existing,$replace);
      $deleted=$replace?$this->deleteByAreaYears($areaId,$years):0;
      foreach($rows as$r)$this->upsert((int)$r['area_id'],(int)$r['funcionario_id'],(int)$r['anio'],(int)$r['mes'],(string)$r['indicador'],(string)$r['unidad'],(float)$r['peso'],(float)$r['presupuesto'],(float)$r['resultado'],(string)$r['observaciones'],'subida_otros_indicadores_mensual');
      if(!$this->db->commit())throw new \RuntimeException('No se pudo confirmar la importación.');$started=false;return ['imported'=>count($rows),'deleted_rows'=>$deleted];
    }catch(\Throwable $e){if($started)$this->db->rollback();throw $e;}
    finally{$s=$this->db->prepare('SELECT RELEASE_LOCK(?)');$s->bind_param('s',$name);$s->execute();$s->close();}
  }

  /**
   * @param array<int,int> $years
   */
  public function deleteByAreaYears(int $areaId, array $years): int
  {
    $years = array_values(array_unique(array_filter(array_map('intval', $years), static fn(int $value): bool => $value > 0)));
    if ($areaId <= 0 || $years === []) {
      return 0;
    }

    $placeholders = implode(',', array_fill(0, count($years), '?'));
    $types = 'i' . str_repeat('i', count($years));
    $sql = "DELETE FROM finanzas_otros_indicadores_mensual WHERE area_id = ? AND periodo_anio IN ($placeholders)";
    $stmt = $this->db->prepare($sql);
    $params = [$areaId, ...$years];
    $stmt->bind_param($types, ...$params);
    if (!$stmt->execute()) throw new \RuntimeException('No se pudo reemplazar el año. La importación se revirtió.');
    $affected = (int)$stmt->affected_rows;
    $stmt->close();
    return $affected;
  }

  /**
   * @return array<int,int>
   */
  public function availableYears(int $areaId): array
  {
    $this->ensureSchema();
    if ($areaId <= 0) {
      return [];
    }

    $stmt = $this->db->prepare(
      "SELECT DISTINCT periodo_anio
       FROM finanzas_otros_indicadores_mensual
       WHERE area_id = ?
       ORDER BY periodo_anio DESC"
    );
    $stmt->bind_param('i', $areaId);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    return array_map(static fn(array $row): int => (int)($row['periodo_anio'] ?? 0), $rows);
  }

  /**
   * @param array<int,int> $years
   * @return array<int, array{indicador:string, anio:int, mes:int, presupuesto:float, resultado:float}>
   */
  public function monthlyRowsByYears(int $areaId, array $years): array
  {
    $this->ensureSchema();
    $years = array_values(array_unique(array_filter(array_map('intval', $years), static fn(int $value): bool => $value > 0)));
    if ($areaId <= 0 || $years === []) {
      return [];
    }

    $placeholders = implode(',', array_fill(0, count($years), '?'));
    $types = 'i' . str_repeat('i', count($years));
    $sql = "SELECT t.indicador, t.periodo_anio, t.periodo_mes,
                   SUM(t.presupuesto) AS presupuesto,
                   SUM(t.resultado) AS resultado
            FROM finanzas_otros_indicadores_mensual t
            INNER JOIN (
              SELECT MAX(id) AS keep_id
              FROM finanzas_otros_indicadores_mensual
              WHERE area_id = ? AND periodo_anio IN ($placeholders)
              GROUP BY area_id, COALESCE(funcionario_id, 0), periodo_anio, periodo_mes, indicador
            ) latest ON latest.keep_id = t.id
            GROUP BY t.indicador, t.periodo_anio, t.periodo_mes
            ORDER BY t.indicador ASC, t.periodo_anio ASC, t.periodo_mes ASC";
    $stmt = $this->db->prepare($sql);
    if ($stmt === false) {
      return [];
    }

    $params = [$areaId, ...$years];
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $out = [];
    foreach ($rows as $row) {
      $out[] = [
        'indicador' => trim((string)($row['indicador'] ?? '')),
        'anio' => (int)($row['periodo_anio'] ?? 0),
        'mes' => (int)($row['periodo_mes'] ?? 0),
        'presupuesto' => (float)($row['presupuesto'] ?? 0.0),
        'resultado' => (float)($row['resultado'] ?? 0.0),
      ];
    }
    return $out;
  }
}
