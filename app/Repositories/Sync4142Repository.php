<?php

declare(strict_types=1);

namespace App\Repositories;

use mysqli;

final class Sync4142Repository
{
  public function __construct(private mysqli $db) {}

  public function connection(): mysqli
  {
    return $this->db;
  }

  public function balanceMonthRows(int $areaId, int $year, int $month, bool $lock = false): array
  {
    $sql = "SELECT m.*, c.cuenta_aux, c.nombre, c.activo, c.area_id
      FROM cuentas_proyeccion_mensual m JOIN cuentas_catalogo c ON c.id=m.catalogo_id
      WHERE c.area_id=? AND m.anio=? AND m.mes=? AND LEFT(c.cuenta_aux,1) IN ('1','2','3')
      ORDER BY m.id" . ($lock ? ' FOR UPDATE' : '');
    $stmt = $this->db->prepare($sql);
    if (!$stmt) throw new \RuntimeException('No se pudo consultar el corte.');
    $stmt->bind_param('iii', $areaId, $year, $month);
    if (!$stmt->execute()) throw new \RuntimeException('No se pudo leer el corte.');
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $rows;
  }

  public static function balanceMonthFingerprint(array $rows): string
  {
    return hash('sha256', json_encode($rows, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION));
  }

  /** Reemplaza un unico corte de balance dentro de una transaccion con respaldo. */
  public function replaceBalanceMonth(array $parsed, int $areaId, int $year, int $month, string $expectedHash, string $requestKey, string $fileName, array $source = []): array
  {
    if ($areaId <= 0 || $year < 2000 || $year > 2100 || $month < 1 || $month > 12 || !preg_match('/^[a-f0-9]{64}$/', $requestKey)) {
      throw new \RuntimeException('Solicitud de reemplazo no valida.');
    }
    // La preparacion vuelve a ejecutarse con el corte bloqueado. Nunca se confia en importes del formulario.
    $schema = "CREATE TABLE IF NOT EXISTS finanzas_balance_cargas_historial (
      id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
      request_key CHAR(64) NOT NULL UNIQUE, area_id INT NOT NULL, anio SMALLINT NOT NULL, mes TINYINT NOT NULL,
      archivo VARCHAR(190) NOT NULL, antes_json LONGTEXT NOT NULL, despues_json LONGTEXT NOT NULL,
      created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    if (!$this->db->query($schema)) throw new \RuntimeException('No se pudo preparar el historial de respaldo. No se reemplazo el corte.');
    $engines = $this->db->query("SELECT TABLE_NAME, ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE()
      AND TABLE_NAME IN ('cuentas_catalogo','cuentas_proyeccion_mensual','finanzas_balance_cargas_historial')");
    if (!$engines || $engines->num_rows !== 3) throw new \RuntimeException('No se pudo comprobar el soporte transaccional.');
    foreach ($engines->fetch_all(MYSQLI_ASSOC) as $table) {
      if (strtoupper((string)$table['ENGINE']) !== 'INNODB') throw new \RuntimeException('El reemplazo requiere tablas InnoDB para poder revertirse. No se reemplazo el corte.');
    }
    if (!$this->db->begin_transaction()) throw new \RuntimeException('No se pudo iniciar el reemplazo.');
    try {
      $before = $this->balanceMonthRows($areaId, $year, $month, true);
      if (!hash_equals($expectedHash, self::balanceMonthFingerprint($before))) {
        throw new \RuntimeException('El corte cambio desde la validacion. Vuelve a validar el archivo antes de guardar.');
      }
      $plan = (new \App\Services\MonthlyBalanceReplacementService())->prepare($parsed, $year, $month, $areaId, $before);
      $plan['source'] = ['sha256'=>(string)($source['file_hash'] ?? ''), 'sheet'=>(string)($source['sheet_name'] ?? '')];
      $beforeJson = json_encode($before, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
      $afterJson = json_encode($plan, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
      $backup = $this->db->prepare('INSERT INTO finanzas_balance_cargas_historial (request_key,area_id,anio,mes,archivo,antes_json,despues_json) VALUES (?,?,?,?,?,?,?)');
      if (!$backup) throw new \RuntimeException('No se pudo preparar el respaldo.');
      $backup->bind_param('siiisss', $requestKey, $areaId, $year, $month, $fileName, $beforeJson, $afterJson);
      if (!$backup->execute()) throw new \RuntimeException('No se pudo guardar el respaldo o la carga ya fue aplicada.');
      $loadId = (int)$backup->insert_id;
      $backup->close();
      $delete = $this->db->prepare("DELETE m FROM cuentas_proyeccion_mensual m JOIN cuentas_catalogo c ON c.id=m.catalogo_id
        WHERE c.area_id=? AND m.anio=? AND m.mes=? AND LEFT(c.cuenta_aux,1) IN ('1','2','3')");
      if (!$delete) throw new \RuntimeException('No se pudo preparar el reemplazo del corte.');
      $delete->bind_param('iii', $areaId, $year, $month);
      if (!$delete->execute()) throw new \RuntimeException('No se pudo reemplazar el corte.');
      $delete->close();
      $catalog = $this->db->prepare("INSERT INTO cuentas_catalogo (area_id,cuenta_mayor,cuenta_aux,nombre,orden_vis,activo) VALUES (?,?,?,?,0,1)
        ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id)");
      $insert = $this->db->prepare('INSERT INTO cuentas_proyeccion_mensual (catalogo_id,anio,mes,presupuesto,resultado,observaciones) VALUES (?,?,?,0,?,?)');
      $active = $this->db->prepare('SELECT activo FROM cuentas_catalogo WHERE id=?');
      if (!$catalog || !$insert || !$active) throw new \RuntimeException('No se pudo preparar la carga de saldos.');
      $observation = 'Reemplazo completo de balance mensual. Respaldo #' . $loadId;
      foreach ($plan['values'] as $rawCode => $value) {
        $code = (string)$rawCode;
        $major = substr($code, 0, 4);
        $name = (string)($plan['names'][$code] ?? 'Cuenta ' . $code);
        $catalog->bind_param('isss', $areaId, $major, $code, $name);
        if (!$catalog->execute()) throw new \RuntimeException('No se pudo resolver la cuenta ' . $code . '.');
        $catalogId = (int)$catalog->insert_id;
        $active->bind_param('i', $catalogId);
        if (!$active->execute() || (int)($active->get_result()->fetch_assoc()['activo'] ?? 0) !== 1) {
          throw new \RuntimeException('La cuenta ' . $code . ' esta inactiva o no se pudo comprobar. No se modifico el catalogo existente.');
        }
        $insert->bind_param('iiids', $catalogId, $year, $month, $value, $observation);
        if (!$insert->execute()) throw new \RuntimeException('No se pudo guardar la cuenta ' . $code . '.');
      }
      $catalog->close(); $insert->close(); $active->close();
      $after = $this->balanceMonthRows($areaId, $year, $month);
      $saved = [];
      foreach ($after as $row) $saved[(string)$row['cuenta_aux']] = round((float)$row['resultado'], 2);
      $expected = $plan['values']; ksort($expected); ksort($saved);
      if ($saved !== $expected || count($after) !== count($expected)) throw new \RuntimeException('La lectura posterior no coincide con el archivo. Se revierte la carga.');
      if (!$this->db->commit()) throw new \RuntimeException('No se pudo confirmar la carga.');
      return ['load_id'=>$loadId, 'year'=>$year, 'month'=>$month, 'accounts'=>count($saved), 'removed'=>count($plan['removed']), 'metrics'=>$plan['metrics']];
    } catch (\Throwable $error) {
      $this->db->rollback();
      throw $error;
    }
  }

  /** Consulta de vista previa: incluye cuentas inactivas y no ejecuta ensureSchema(). */
  public function monthlySnapshotForPreview(int $areaId, array $years): array
  {
    $years = array_values(array_unique(array_filter(array_map('intval', $years), static fn(int $year): bool => $year >= 2000 && $year <= 2100)));
    if ($areaId <= 0 || $years === []) {
      return [];
    }
    $placeholders = implode(',', array_fill(0, count($years), '?'));
    $stmt = $this->db->prepare("SELECT c.cuenta_aux, c.activo, m.anio, m.mes, m.presupuesto, m.resultado
      FROM cuentas_proyeccion_mensual m INNER JOIN cuentas_catalogo c ON c.id = m.catalogo_id
      WHERE c.area_id = ? AND m.anio IN ($placeholders)");
    if ($stmt === false) {
      throw new \RuntimeException('No se pudo consultar la informacion existente. No se guardo ningun dato.');
    }
    $params = [$areaId, ...$years];
    $stmt->bind_param('i' . str_repeat('i', count($years)), ...$params);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    $snapshot = [];
    foreach ($rows as $row) {
      $snapshot[$row['cuenta_aux'] . '|' . $row['anio'] . '|' . $row['mes']] = $row;
    }
    return $snapshot;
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

    $this->db->query("CREATE TABLE IF NOT EXISTS cuentas_proyeccion_mensual (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        catalogo_id INT UNSIGNED NOT NULL,
        anio SMALLINT NOT NULL,
        mes TINYINT NOT NULL,
        presupuesto DECIMAL(16,2) NOT NULL DEFAULT 0.00,
        resultado DECIMAL(16,2) NOT NULL DEFAULT 0.00,
        observaciones VARCHAR(255) NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uq_catalogo_periodo (catalogo_id, anio, mes),
        KEY idx_anio_mes (anio, mes)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $this->db->query("CREATE TABLE IF NOT EXISTS cuentas_acumulado_aceptado (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        area_id INT UNSIGNED NOT NULL,
        anio SMALLINT NOT NULL,
        mes TINYINT NOT NULL,
        cuenta_aux VARCHAR(20) NOT NULL,
        campo VARCHAR(20) NOT NULL,
        acumulado_archivo DECIMAL(16,2) NOT NULL DEFAULT 0.00,
        acumulado_calculado DECIMAL(16,2) NOT NULL DEFAULT 0.00,
        diferencia DECIMAL(16,2) NOT NULL DEFAULT 0.00,
        observacion VARCHAR(255) NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uq_area_periodo_cuenta_campo (area_id, anio, mes, cuenta_aux, campo)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
  }

  /** Plan puro: solo meses con saldo explicito; el cero tambien es un saldo. */
  public static function monthlyValuesForImport(array $record): array
  {
    $months = (array)($record['meses'] ?? []);
    $values = [];
    for ($month = 1; $month <= 12; $month++) {
      if (!isset($months[$month]) || (array_key_exists('meses_presentes', $record) && empty($record['meses_presentes'][$month]))) {
        continue;
      }
      if (!is_numeric($months[$month]) || !is_finite((float)$months[$month])) {
        throw new \InvalidArgumentException('Saldo mensual no valido; no se convierte en cero.');
      }
      $values[$month] = round((float)$months[$month], 2);
    }
    return $values;
  }

  public function upsertRecords(int $areaId, array $records, string $targetField, bool $overwrite = false): array
  {
    $upsertCatalog = $this->db->prepare(
      "INSERT INTO cuentas_catalogo (area_id, cuenta_mayor, cuenta_aux, nombre, orden_vis, activo)
       VALUES (?, ?, ?, ?, 0, 1)
       ON DUPLICATE KEY UPDATE
         id = LAST_INSERT_ID(id),
         cuenta_mayor = VALUES(cuenta_mayor),
         nombre = VALUES(nombre),
         activo = 1"
    );

    $sqlMonthlyPresupuesto = $overwrite
      ? "INSERT INTO cuentas_proyeccion_mensual (catalogo_id, anio, mes, presupuesto, resultado, observaciones)
         VALUES (?, ?, ?, ?, 0, ?)
         ON DUPLICATE KEY UPDATE
           presupuesto = VALUES(presupuesto),
           observaciones = VALUES(observaciones)"
      : "INSERT INTO cuentas_proyeccion_mensual (catalogo_id, anio, mes, presupuesto, resultado, observaciones)
         VALUES (?, ?, ?, ?, 0, ?)
         ON DUPLICATE KEY UPDATE
           presupuesto = IF(presupuesto = 0, VALUES(presupuesto), presupuesto),
           observaciones = VALUES(observaciones)";

    $sqlMonthlyResultado = $overwrite
      ? "INSERT INTO cuentas_proyeccion_mensual (catalogo_id, anio, mes, presupuesto, resultado, observaciones)
         VALUES (?, ?, ?, 0, ?, ?)
         ON DUPLICATE KEY UPDATE
           resultado = VALUES(resultado),
           observaciones = VALUES(observaciones)"
      : "INSERT INTO cuentas_proyeccion_mensual (catalogo_id, anio, mes, presupuesto, resultado, observaciones)
         VALUES (?, ?, ?, 0, ?, ?)
         ON DUPLICATE KEY UPDATE
           resultado = IF(resultado = 0, VALUES(resultado), resultado),
           observaciones = VALUES(observaciones)";

    $upsertMonthlyPresupuesto = $this->db->prepare($sqlMonthlyPresupuesto);
    $upsertMonthlyResultado = $this->db->prepare($sqlMonthlyResultado);

    $catalogUpserts = 0;
    $monthlyUpserts = 0;
    $majorsByYear = [];

    foreach ($records as $record) {
      $anio = (int)($record['anio'] ?? 0);
      $cuentaAux = (string)($record['cuenta_aux'] ?? '');
      $cuentaMayor = (string)($record['cuenta_mayor'] ?? '');
      $nombre = trim((string)($record['nombre'] ?? ''));
      $meses = self::monthlyValuesForImport($record);
      if ($anio <= 0 || $cuentaAux === '' || $cuentaMayor === '') {
        continue;
      }

      $upsertCatalog->bind_param('isss', $areaId, $cuentaMayor, $cuentaAux, $nombre);
      $upsertCatalog->execute();
      $catalogoId = (int)$upsertCatalog->insert_id;
      if ($catalogoId <= 0) {
        continue;
      }

      $catalogUpserts++;
      $majorsByYear[$anio][$cuentaMayor] = true;
      $obs = $overwrite ? 'Sincronizado desde Excel (sobrescribe)' : 'Sincronizado desde Excel';

      foreach ($meses as $mes => $valor) {
        if ($targetField === 'resultado') {
          $upsertMonthlyResultado->bind_param('iiids', $catalogoId, $anio, $mes, $valor, $obs);
          $upsertMonthlyResultado->execute();
        } else {
          $upsertMonthlyPresupuesto->bind_param('iiids', $catalogoId, $anio, $mes, $valor, $obs);
          $upsertMonthlyPresupuesto->execute();
        }
        $monthlyUpserts++;
      }
    }

    $upsertCatalog->close();
    $upsertMonthlyPresupuesto->close();
    $upsertMonthlyResultado->close();

    return [
      'catalog_upserts' => $catalogUpserts,
      'monthly_upserts' => $monthlyUpserts,
      'majors_by_year' => $majorsByYear,
    ];
  }

  public function upsertManualMonthly(
    int $areaId,
    int $anio,
    string $cuentaMayor,
    string $cuentaAux,
    string $nombre,
    array $meses,
    string $targetField,
    bool $overwrite
  ): array {
    if ($areaId <= 0 || $anio <= 0) {
      return ['catalog_upserts' => 0, 'monthly_upserts' => 0];
    }

    $cuentaMayor = substr(preg_replace('/\D+/', '', $cuentaMayor) ?? '', 0, 4);
    $cuentaAux = substr(preg_replace('/\D+/', '', $cuentaAux) ?? '', 0, 20);
    $nombre = trim($nombre);
    if ($cuentaMayor === '' || $cuentaAux === '') {
      return ['catalog_upserts' => 0, 'monthly_upserts' => 0];
    }
    $maxLenByMajor = $this->majorAuxMaxLengths($areaId, [$cuentaMayor]);
    $targetLen = (int)($maxLenByMajor[$cuentaMayor] ?? 0);
    if ($targetLen > 0 && strlen($cuentaAux) > strlen($cuentaMayor) && str_starts_with($cuentaAux, $cuentaMayor) && strlen($cuentaAux) < $targetLen) {
      $suffix = substr($cuentaAux, strlen($cuentaMayor));
      $suffixTarget = max(1, $targetLen - strlen($cuentaMayor));
      $cuentaAux = $cuentaMayor . str_pad($suffix, $suffixTarget, '0', STR_PAD_RIGHT);
    }
    if ($nombre === '') {
      $nombre = 'Cuenta ' . $cuentaAux;
    }
    $targetField = $targetField === 'resultado' ? 'resultado' : 'presupuesto';

    $upsertCatalog = $this->db->prepare(
      "INSERT INTO cuentas_catalogo (area_id, cuenta_mayor, cuenta_aux, nombre, orden_vis, activo)
       VALUES (?, ?, ?, ?, 0, 1)
       ON DUPLICATE KEY UPDATE
         id = LAST_INSERT_ID(id),
         cuenta_mayor = VALUES(cuenta_mayor),
         nombre = VALUES(nombre),
         activo = 1"
    );
    $upsertCatalog->bind_param('isss', $areaId, $cuentaMayor, $cuentaAux, $nombre);
    $upsertCatalog->execute();
    $catalogoId = (int)$upsertCatalog->insert_id;
    $upsertCatalog->close();
    if ($catalogoId <= 0) {
      return ['catalog_upserts' => 0, 'monthly_upserts' => 0];
    }

    $sqlPresupuesto = $overwrite
      ? "INSERT INTO cuentas_proyeccion_mensual (catalogo_id, anio, mes, presupuesto, resultado, observaciones)
         VALUES (?, ?, ?, ?, 0, ?)
         ON DUPLICATE KEY UPDATE
           presupuesto = VALUES(presupuesto),
           observaciones = VALUES(observaciones)"
      : "INSERT INTO cuentas_proyeccion_mensual (catalogo_id, anio, mes, presupuesto, resultado, observaciones)
         VALUES (?, ?, ?, ?, 0, ?)
         ON DUPLICATE KEY UPDATE
           presupuesto = IF(presupuesto = 0, VALUES(presupuesto), presupuesto),
           observaciones = VALUES(observaciones)";

    $sqlResultado = $overwrite
      ? "INSERT INTO cuentas_proyeccion_mensual (catalogo_id, anio, mes, presupuesto, resultado, observaciones)
         VALUES (?, ?, ?, 0, ?, ?)
         ON DUPLICATE KEY UPDATE
           resultado = VALUES(resultado),
           observaciones = VALUES(observaciones)"
      : "INSERT INTO cuentas_proyeccion_mensual (catalogo_id, anio, mes, presupuesto, resultado, observaciones)
         VALUES (?, ?, ?, 0, ?, ?)
         ON DUPLICATE KEY UPDATE
           resultado = IF(resultado = 0, VALUES(resultado), resultado),
           observaciones = VALUES(observaciones)";

    $stmt = $this->db->prepare($targetField === 'resultado' ? $sqlResultado : $sqlPresupuesto);
    $obs = $overwrite ? 'Ajuste manual (sobrescribe)' : 'Ajuste manual (solo ceros)';
    $monthlyUpserts = 0;
    for ($mes = 1; $mes <= 12; $mes++) {
      $valor = round((float)($meses[$mes] ?? 0.0), 2);
      $stmt->bind_param('iiids', $catalogoId, $anio, $mes, $valor, $obs);
      $stmt->execute();
      $monthlyUpserts++;
    }
    $stmt->close();

    return ['catalog_upserts' => 1, 'monthly_upserts' => $monthlyUpserts];
  }

  public function majorsByYear(int $areaId, array $years, array $prefixes): array
  {
    if ($areaId <= 0) {
      return [];
    }

    $years = array_values(array_unique(array_filter(array_map('intval', $years), static fn(int $y): bool => $y > 0)));
    if ($years === []) {
      return [];
    }

    $prefixes = array_values(array_unique(array_filter(array_map(static fn(string $p): string => substr(preg_replace('/\D+/', '', $p) ?? '', 0, 4), $prefixes), static fn(string $p): bool => $p !== '')));

    $yearPlaceholders = implode(',', array_fill(0, count($years), '?'));
    $sql = "SELECT DISTINCT m.anio, c.cuenta_mayor
            FROM cuentas_proyeccion_mensual m
            INNER JOIN cuentas_catalogo c ON c.id = m.catalogo_id
            WHERE c.area_id = ? AND c.activo = 1 AND m.anio IN ($yearPlaceholders)";
    if ($prefixes !== []) {
      $prefixSql = implode(' OR ', array_fill(0, count($prefixes), "c.cuenta_aux LIKE CONCAT(?, '%')"));
      $sql .= " AND ($prefixSql)";
    }

    $stmt = $this->db->prepare($sql);
    $types = 'i' . str_repeat('i', count($years)) . str_repeat('s', count($prefixes));
    $params = [$areaId, ...$years, ...$prefixes];
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $majorsByYear = [];
    foreach ($rows as $row) {
      $anio = (int)($row['anio'] ?? 0);
      $mayor = substr((string)($row['cuenta_mayor'] ?? ''), 0, 4);
      if ($anio <= 0 || $mayor === '') {
        continue;
      }
      $majorsByYear[$anio][$mayor] = true;
    }

    return $majorsByYear;
  }

  public function clearYearField(int $areaId, array $years, array $prefixes, string $targetField): array
  {
    if ($areaId <= 0) {
      return ['rows_affected' => 0, 'target_field' => 'presupuesto'];
    }

    $years = array_values(array_unique(array_filter(array_map('intval', $years), static fn(int $y): bool => $y > 0)));
    if ($years === []) {
      return ['rows_affected' => 0, 'target_field' => 'presupuesto'];
    }

    $targetField = $targetField === 'resultado' ? 'resultado' : 'presupuesto';
    $prefixes = array_values(array_unique(array_filter(array_map(static fn(string $p): string => substr(preg_replace('/\D+/', '', $p) ?? '', 0, 4), $prefixes), static fn(string $p): bool => $p !== '')));

    $yearPlaceholders = implode(',', array_fill(0, count($years), '?'));
    $sql = "UPDATE cuentas_proyeccion_mensual m
            INNER JOIN cuentas_catalogo c ON c.id = m.catalogo_id
            SET m.$targetField = 0, m.observaciones = ?
            WHERE c.area_id = ? AND c.activo = 1 AND m.anio IN ($yearPlaceholders)";
    if ($prefixes !== []) {
      $prefixSql = implode(' OR ', array_fill(0, count($prefixes), "c.cuenta_aux LIKE CONCAT(?, '%')"));
      $sql .= " AND ($prefixSql)";
    }

    $stmt = $this->db->prepare($sql);
    $types = 'si' . str_repeat('i', count($years)) . str_repeat('s', count($prefixes));
    $observacion = 'Limpieza manual desde Sync 4142 Excel';
    $params = [$observacion, $areaId, ...$years, ...$prefixes];
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $rowsAffected = (int)$stmt->affected_rows;
    $stmt->close();

    return [
      'rows_affected' => $rowsAffected,
      'target_field' => $targetField,
    ];
  }

  public function projectionSnapshot(int $areaId, array $years): array
  {
    if ($areaId <= 0) {
      return [];
    }

    $years = array_values(array_unique(array_filter(array_map('intval', $years), static fn(int $y): bool => $y > 0)));
    if ($years === []) {
      return [];
    }

    $placeholders = implode(',', array_fill(0, count($years), '?'));
    $sql = "SELECT c.cuenta_aux, m.anio, SUM(m.presupuesto) AS presupuesto, SUM(m.resultado) AS resultado
            FROM cuentas_proyeccion_mensual m
            INNER JOIN cuentas_catalogo c ON c.id = m.catalogo_id
            WHERE c.area_id=? AND c.activo=1 AND m.anio IN ($placeholders)
            GROUP BY c.cuenta_aux, m.anio";

    $stmt = $this->db->prepare($sql);
    $types = 'i' . str_repeat('i', count($years));
    $params = [$areaId, ...$years];
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $snapshot = [];
    foreach ($rows as $row) {
      $aux = (string)($row['cuenta_aux'] ?? '');
      $anio = (int)($row['anio'] ?? 0);
      if ($aux === '' || $anio <= 0) {
        continue;
      }
      $snapshot[$aux . '|' . $anio] = [
        'presupuesto' => (float)($row['presupuesto'] ?? 0),
        'resultado' => (float)($row['resultado'] ?? 0),
      ];
    }

    return $snapshot;
  }

  public function projectionMonthlySnapshot(int $areaId, array $years): array
  {
    if ($areaId <= 0) {
      return [];
    }

    $years = array_values(array_unique(array_filter(array_map('intval', $years), static fn(int $y): bool => $y > 0)));
    if ($years === []) {
      return [];
    }

    $placeholders = implode(',', array_fill(0, count($years), '?'));
    $sql = "SELECT c.cuenta_aux, m.anio, m.mes, SUM(m.presupuesto) AS presupuesto, SUM(m.resultado) AS resultado
            FROM cuentas_proyeccion_mensual m
            INNER JOIN cuentas_catalogo c ON c.id = m.catalogo_id
            WHERE c.area_id=? AND c.activo=1 AND m.anio IN ($placeholders)
            GROUP BY c.cuenta_aux, m.anio, m.mes";

    $stmt = $this->db->prepare($sql);
    $types = 'i' . str_repeat('i', count($years));
    $params = [$areaId, ...$years];
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $snapshot = [];
    foreach ($rows as $row) {
      $aux = (string)($row['cuenta_aux'] ?? '');
      $anio = (int)($row['anio'] ?? 0);
      $mes = (int)($row['mes'] ?? 0);
      if ($aux === '' || $anio <= 0 || $mes < 1 || $mes > 12) {
        continue;
      }
      $snapshot[$aux . '|' . $anio . '|' . $mes] = [
        'presupuesto' => (float)($row['presupuesto'] ?? 0),
        'resultado' => (float)($row['resultado'] ?? 0),
      ];
    }

    return $snapshot;
  }

  /**
   * @param array<int,string> $majors
   * @return array<string,int>
   */
  public function majorAuxMaxLengths(int $areaId, array $majors): array
  {
    $areaId = max(0, $areaId);
    if ($areaId <= 0 || $majors === []) {
      return [];
    }
    $cleanMajors = [];
    foreach ($majors as $major) {
      $digits = substr(preg_replace('/\D+/', '', (string)$major) ?? '', 0, 4);
      if ($digits !== '' && strlen($digits) === 4) {
        $cleanMajors[$digits] = true;
      }
    }
    $majorList = array_keys($cleanMajors);
    if ($majorList === []) {
      return [];
    }

    $placeholders = implode(',', array_fill(0, count($majorList), '?'));
    $types = str_repeat('s', count($majorList));
    $sql = "SELECT cuenta_mayor, MAX(CHAR_LENGTH(cuenta_aux)) AS max_len
            FROM cuentas_catalogo
            WHERE area_id = ?
              AND cuenta_mayor IN ($placeholders)
              AND cuenta_aux <> ''
            GROUP BY cuenta_mayor";
    $stmt = $this->db->prepare($sql);
    if ($stmt === false) {
      return [];
    }
    $bindTypes = 'i' . $types;
    $bindValues = array_merge([$areaId], $majorList);
    $stmt->bind_param($bindTypes, ...$bindValues);
    if (!$stmt->execute()) {
      $stmt->close();
      return [];
    }
    $result = $stmt->get_result();
    if (!$result instanceof \mysqli_result) {
      $stmt->close();
      return [];
    }
    $rows = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $out = [];
    foreach ($rows as $row) {
      $major = substr(preg_replace('/\D+/', '', (string)($row['cuenta_mayor'] ?? '')) ?? '', 0, 4);
      $len = (int)($row['max_len'] ?? 0);
      if ($major !== '' && $len > 0) {
        $out[$major] = $len;
      }
    }
    return $out;
  }

  /**
   * @param array<int,int> $years
   * @param array<int,string> $accounts
   * @return array<string,float> key: cuenta_aux|anio|mes
   */
  public function monthlyFieldSnapshotByAccounts(int $areaId, array $years, array $accounts, string $field): array
  {
    if ($areaId <= 0) {
      return [];
    }
    $field = $field === 'resultado' ? 'resultado' : 'presupuesto';
    $years = array_values(array_unique(array_filter(array_map('intval', $years), static fn(int $y): bool => $y > 0)));
    $accounts = array_values(array_unique(array_filter(array_map(
      static fn(string $a): string => substr(preg_replace('/\D+/', '', $a) ?? '', 0, 20),
      $accounts
    ), static fn(string $a): bool => $a !== '')));
    if ($years === [] || $accounts === []) {
      return [];
    }

    $yearPlaceholders = implode(',', array_fill(0, count($years), '?'));
    $accountPlaceholders = implode(',', array_fill(0, count($accounts), '?'));
    $sql = "SELECT c.cuenta_aux, m.anio, m.mes, m.$field AS valor
            FROM cuentas_proyeccion_mensual m
            INNER JOIN cuentas_catalogo c ON c.id = m.catalogo_id
            WHERE c.area_id = ? AND c.activo = 1
              AND m.anio IN ($yearPlaceholders)
              AND c.cuenta_aux IN ($accountPlaceholders)";
    $stmt = $this->db->prepare($sql);
    $types = 'i' . str_repeat('i', count($years)) . str_repeat('s', count($accounts));
    $params = [$areaId, ...$years, ...$accounts];
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $snapshot = [];
    foreach ($rows as $row) {
      $aux = (string)($row['cuenta_aux'] ?? '');
      $anio = (int)($row['anio'] ?? 0);
      $mes = (int)($row['mes'] ?? 0);
      if ($aux === '' || $anio <= 0 || $mes < 1 || $mes > 12) {
        continue;
      }
      $snapshot[$aux . '|' . $anio . '|' . $mes] = (float)($row['valor'] ?? 0.0);
    }
    return $snapshot;
  }

  public function availableYears(int $areaId): array
  {
    if ($areaId <= 0) {
      return [];
    }
    $stmt = $this->db->prepare(
      "SELECT DISTINCT m.anio
       FROM cuentas_proyeccion_mensual m
       INNER JOIN cuentas_catalogo c ON c.id = m.catalogo_id
       WHERE c.area_id = ? AND c.activo = 1
       ORDER BY m.anio DESC"
    );
    $stmt->bind_param('i', $areaId);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $years = [];
    foreach ($rows as $row) {
      $year = (int)($row['anio'] ?? 0);
      if ($year > 0) {
        $years[] = $year;
      }
    }
    return $years;
  }

  public function acceptAccumulatedDifference(
    int $areaId,
    int $anio,
    int $mes,
    string $cuentaAux,
    string $field,
    float $acumuladoArchivo,
    float $acumuladoCalculado,
    float $diferencia,
    string $observacion = ''
  ): bool {
    if ($areaId <= 0 || $anio <= 0 || $mes < 1 || $mes > 12) {
      return false;
    }
    $cuentaAux = substr(preg_replace('/\D+/', '', $cuentaAux) ?? '', 0, 20);
    if ($cuentaAux === '') {
      return false;
    }
    $field = $field === 'resultado' ? 'resultado' : 'presupuesto';
    $obs = substr(trim($observacion), 0, 255);
    if ($obs === '') {
      $obs = 'Aceptada manualmente en conciliacion';
    }
    $acumuladoArchivo = round($acumuladoArchivo, 2);
    $acumuladoCalculado = round($acumuladoCalculado, 2);
    $diferencia = round($diferencia, 2);

    $sql = "INSERT INTO cuentas_acumulado_aceptado
      (area_id, anio, mes, cuenta_aux, campo, acumulado_archivo, acumulado_calculado, diferencia, observacion)
      VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
      ON DUPLICATE KEY UPDATE
        acumulado_archivo = VALUES(acumulado_archivo),
        acumulado_calculado = VALUES(acumulado_calculado),
        diferencia = VALUES(diferencia),
        observacion = VALUES(observacion)";
    $stmt = $this->db->prepare($sql);
    $stmt->bind_param(
      'iiissddds',
      $areaId,
      $anio,
      $mes,
      $cuentaAux,
      $field,
      $acumuladoArchivo,
      $acumuladoCalculado,
      $diferencia,
      $obs
    );
    $ok = $stmt->execute();
    $stmt->close();
    return (bool)$ok;
  }

  /**
   * @param array<int,int> $years
   * @param array<int,string> $accounts
   * @return array<string,bool> key: anio|mes|cuenta_aux|campo
   */
  public function acceptedAccumulatedDifferences(int $areaId, array $years, array $accounts, string $field): array
  {
    if ($areaId <= 0) {
      return [];
    }
    $field = $field === 'resultado' ? 'resultado' : 'presupuesto';
    $years = array_values(array_unique(array_filter(array_map('intval', $years), static fn(int $y): bool => $y > 0)));
    $accounts = array_values(array_unique(array_filter(array_map(
      static fn(string $a): string => substr(preg_replace('/\D+/', '', $a) ?? '', 0, 20),
      $accounts
    ), static fn(string $a): bool => $a !== '')));
    if ($years === [] || $accounts === []) {
      return [];
    }

    $yearPlaceholders = implode(',', array_fill(0, count($years), '?'));
    $accPlaceholders = implode(',', array_fill(0, count($accounts), '?'));
    $sql = "SELECT anio, mes, cuenta_aux, campo
            FROM cuentas_acumulado_aceptado
            WHERE area_id = ? AND campo = ?
              AND anio IN ($yearPlaceholders)
              AND cuenta_aux IN ($accPlaceholders)";
    $stmt = $this->db->prepare($sql);
    $types = 'is' . str_repeat('i', count($years)) . str_repeat('s', count($accounts));
    $params = [$areaId, $field, ...$years, ...$accounts];
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $out = [];
    foreach ($rows as $row) {
      $anio = (int)($row['anio'] ?? 0);
      $mes = (int)($row['mes'] ?? 0);
      $aux = (string)($row['cuenta_aux'] ?? '');
      $campo = (string)($row['campo'] ?? '');
      if ($anio <= 0 || $mes < 1 || $mes > 12 || $aux === '' || $campo === '') {
        continue;
      }
      $out[$anio . '|' . $mes . '|' . $aux . '|' . $campo] = true;
    }
    return $out;
  }
}
