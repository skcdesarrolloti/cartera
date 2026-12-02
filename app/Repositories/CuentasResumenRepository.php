<?php

declare(strict_types=1);

namespace App\Repositories;

use mysqli;

final class CuentasResumenRepository
{
  private ?bool $hasResultClassification = null;
  private array $resultClassificationsByArea = [];
  private ?bool $hasResultadoAbsences = null;
  private array $monthlyTotalsCache = [];
  private array $accountRulesCache=[];
  private bool $profileSchemaChecked = false;

  /** Compatibilidad: solo existe después de confirmar la primera carga anual PYG. */
  private function resultadoAbsenceJoin(): string
  {
    if ($this->hasResultadoAbsences === null) {
      $r=$this->db->query("SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='finanzas_resultado_ausencias'");
      $this->hasResultadoAbsences = $r !== false && $r->num_rows > 0;
    }
    return $this->hasResultadoAbsences
      ? ' LEFT JOIN finanzas_resultado_ausencias ra ON ra.catalogo_id=m.catalogo_id AND ra.anio=m.anio AND ra.mes=m.mes AND m.updated_at<=ra.created_at '
      : '';
  }

  public const BUILD_TAG = 'CRR-20260407-1';

  public function __construct(private mysqli $db)
  {
  }

  public function availableYears(int $areaId, array $prefixes): array
  {
    if ($areaId <= 0 || $prefixes === []) {
      return [];
    }

    [$conditionSql, $types, $values] = $this->prefixCondition($prefixes);
    $sql = "SELECT DISTINCT m.anio
            FROM cuentas_proyeccion_mensual m
            INNER JOIN cuentas_catalogo c ON c.id = m.catalogo_id
            WHERE c.area_id = ? AND ($conditionSql)
            ORDER BY m.anio DESC";
    $stmt = $this->db->prepare($sql);
    $bindTypes = 'i' . $types;
    $bindValues = [$areaId, ...$values];
    $stmt->bind_param($bindTypes, ...$bindValues);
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

  public function totalsByMajor(int $areaId, int $year, array $prefixes, string $incomeProfile = ''): array
  {
    if ($areaId <= 0 || $year <= 0 || $prefixes === []) {
      return [];
    }

    $this->ensureCuentaPerfilSchema();
    [$conditionSql, $types, $values] = $this->prefixCondition($prefixes, $incomeProfile, $areaId);
    $profileConditionSql = $this->profileConditionSql($incomeProfile);
    $sql = "SELECT c.cuenta_mayor, MAX(c.nombre) AS nombre,
                   SUM(m.presupuesto) AS presupuesto,
                   SUM(m.resultado) AS resultado
             FROM cuentas_proyeccion_mensual m
             INNER JOIN cuentas_catalogo c ON c.id = m.catalogo_id
             LEFT JOIN finanzas_cuenta_perfil_config cp ON cp.area_id = c.area_id AND BINARY cp.cuenta_aux = BINARY c.cuenta_aux
            WHERE c.area_id = ? AND c.activo = 1 AND m.anio = ? AND ($conditionSql) $profileConditionSql
            GROUP BY c.cuenta_mayor
            ORDER BY c.cuenta_mayor ASC";

    $stmt = $this->db->prepare($sql);
    $bindTypes = 'ii' . $types;
    $bindValues = [$areaId, $year, ...$values];
    $stmt->bind_param($bindTypes, ...$bindValues);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $result = [];
    foreach ($rows as $row) {
      $presupuesto = (float)($row['presupuesto'] ?? 0);
      $resultado = (float)($row['resultado'] ?? 0);
      $result[] = [
        'cuenta_mayor' => (string)($row['cuenta_mayor'] ?? ''),
        'nombre' => trim((string)($row['nombre'] ?? '')),
        'presupuesto' => $presupuesto,
        'resultado' => $resultado,
        'desviacion' => $resultado - $presupuesto,
      ];
    }
    return $result;
  }

  public function totalsByAux(
    int $areaId,
    int $year,
    array $prefixes,
    int $limit = 400,
    int $cutoffMonth = 0,
    bool $leafOnly = false,
    string $incomeProfile = ''
  ): array
  {
    if ($areaId <= 0 || $year <= 0 || $prefixes === []) {
      return [];
    }
    $this->ensureCuentaPerfilSchema();
    $limit = max(1, min(2000, $limit));
    $cutoffMonth = max(0, min(12, $cutoffMonth));

    [$conditionSql, $types, $values] = $this->prefixCondition($prefixes, $incomeProfile, $areaId);
    $profileConditionSql = $this->profileConditionSql($incomeProfile);
    $monthFilterSql = '';
    $monthTypes = '';
    $monthValues = [];
    if ($cutoffMonth > 0) {
      $monthFilterSql = ' AND m.mes <= ?';
      $monthTypes = 'i';
      $monthValues[] = $cutoffMonth;
    }

    $leafFilterSql = '';
    if ($leafOnly) {
      $leafFilterSql = " AND NOT EXISTS (
        SELECT 1
        FROM cuentas_catalogo c2
        INNER JOIN cuentas_proyeccion_mensual m2 ON m2.catalogo_id = c2.id AND m2.anio = m.anio
        WHERE c2.area_id = c.area_id
          AND c2.activo = 1
          AND c2.cuenta_aux LIKE CONCAT(c.cuenta_aux, '%')
          AND CHAR_LENGTH(c2.cuenta_aux) > CHAR_LENGTH(c.cuenta_aux)"
        . ($cutoffMonth > 0 ? " AND m2.mes <= " . (int)$cutoffMonth : "")
        . "
      )";
    }

    $sql = "SELECT c.cuenta_mayor, c.cuenta_aux, c.nombre,
                   SUM(m.presupuesto) AS presupuesto,
                   SUM(m.resultado) AS resultado
             FROM cuentas_proyeccion_mensual m
             INNER JOIN cuentas_catalogo c ON c.id = m.catalogo_id
             LEFT JOIN finanzas_cuenta_perfil_config cp ON cp.area_id = c.area_id AND BINARY cp.cuenta_aux = BINARY c.cuenta_aux
            WHERE c.area_id = ? AND c.activo = 1 AND m.anio = ? $monthFilterSql AND ($conditionSql) $profileConditionSql $leafFilterSql
            GROUP BY c.cuenta_mayor, c.cuenta_aux, c.nombre
            ORDER BY c.cuenta_aux ASC
            LIMIT $limit";

    $stmt = $this->db->prepare($sql);
    $bindTypes = 'ii' . $monthTypes . $types;
    $bindValues = [$areaId, $year, ...$monthValues, ...$values];
    $stmt->bind_param($bindTypes, ...$bindValues);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $result = [];
    foreach ($rows as $row) {
      $presupuesto = (float)($row['presupuesto'] ?? 0);
      $resultado = (float)($row['resultado'] ?? 0);
      $result[] = [
        'cuenta_mayor' => (string)($row['cuenta_mayor'] ?? ''),
        'cuenta_aux' => (string)($row['cuenta_aux'] ?? ''),
        'nombre' => trim((string)($row['nombre'] ?? '')),
        'presupuesto' => $presupuesto,
        'resultado' => $resultado,
        'desviacion' => $resultado - $presupuesto,
      ];
    }
    return $result;
  }

  public function monthlyTotals(int $areaId, int $year, array $prefixes, bool $leafOnly = false, string $incomeProfile = ''): array
  {
    // Solo esta instancia/petición: no conservar saldos entre consultas del usuario.
    $key = json_encode([$areaId, $year, $prefixes, $leafOnly, $incomeProfile], JSON_THROW_ON_ERROR);
    return $this->monthlyTotalsCache[$key] ??= $this->readMonthlyTotals($areaId, $year, $prefixes, $leafOnly, $incomeProfile);
  }

  private function readMonthlyTotals(int $areaId, int $year, array $prefixes, bool $leafOnly, string $incomeProfile): array
  {
    if ($areaId <= 0 || $year <= 0 || $prefixes === []) {
      return [];
    }

    $this->ensureCuentaPerfilSchema();
    [$conditionSql, $types, $values] = $this->prefixCondition($prefixes, $incomeProfile, $areaId);
    $profileConditionSql = $this->profileConditionSql($incomeProfile);
    $leafFilterSql = '';
    if ($leafOnly) {
      $leafFilterSql = " AND NOT EXISTS (
        SELECT 1
        FROM cuentas_catalogo c2
        INNER JOIN cuentas_proyeccion_mensual m2 ON m2.catalogo_id = c2.id AND m2.anio = m.anio AND m2.mes = m.mes
        WHERE c2.area_id = c.area_id
          AND c2.activo = 1
          AND c2.cuenta_aux LIKE CONCAT(c.cuenta_aux, '%')
          AND CHAR_LENGTH(c2.cuenta_aux) > CHAR_LENGTH(c.cuenta_aux)
         
      )";
    }
    $absenceJoin = $this->resultadoAbsenceJoin();
    $resultPresence = $absenceJoin !== '' ? 'MAX(CASE WHEN ra.catalogo_id IS NULL THEN 1 ELSE 0 END)' : '1';
    $sql = "SELECT m.mes, SUM(m.presupuesto) AS presupuesto, SUM(m.resultado) AS resultado, $resultPresence AS has_result_data
            FROM cuentas_proyeccion_mensual m
            INNER JOIN cuentas_catalogo c ON c.id = m.catalogo_id
            $absenceJoin
            LEFT JOIN finanzas_cuenta_perfil_config cp ON cp.area_id = c.area_id AND BINARY cp.cuenta_aux = BINARY c.cuenta_aux
            WHERE c.area_id = ? AND c.activo = 1 AND m.anio = ? AND ($conditionSql) $profileConditionSql $leafFilterSql
            GROUP BY m.mes
            ORDER BY m.mes ASC";

    $stmt = $this->db->prepare($sql);
    $bindTypes = 'ii' . $types;
    $bindValues = [$areaId, $year, ...$values];
    $stmt->bind_param($bindTypes, ...$bindValues);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $totals = [];
    for ($mes = 1; $mes <= 12; $mes++) {
      $totals[$mes] = ['presupuesto' => 0.0, 'resultado' => 0.0, 'has_data' => false];
    }

    foreach ($rows as $row) {
      $mes = (int)($row['mes'] ?? 0);
      if ($mes < 1 || $mes > 12) {
        continue;
      }
      $totals[$mes] = [
        'presupuesto' => (float)($row['presupuesto'] ?? 0),
        'resultado' => (float)($row['resultado'] ?? 0),
        'has_data' => (bool)($row['has_result_data'] ?? true),
      ];
    }

    return $totals;
  }

  /**
   * @return array<int, array<int, array<string, mixed>>>
   */
  public function monthlyByAux(
    int $areaId,
    int $year,
    array $prefixes,
    int $limitPerMonth = 250,
    bool $leafOnly = false,
    string $incomeProfile = '',
    string $valueField = 'resultado'
  ): array {
    $monthly = [];
    for ($mes = 1; $mes <= 12; $mes++) {
      $monthly[$mes] = [];
    }
    if ($areaId <= 0 || $year <= 0 || $prefixes === []) {
      return $monthly;
    }

    $this->ensureCuentaPerfilSchema();
    $limitPerMonth = max(10, min(1000, $limitPerMonth));
    [$conditionSql, $types, $values] = $this->prefixCondition($prefixes, $incomeProfile, $areaId);
    $profileConditionSql = $this->profileConditionSql($incomeProfile);

    $leafFilterSql = '';
    if ($leafOnly) {
      $leafFilterSql = " AND NOT EXISTS (
        SELECT 1
        FROM cuentas_catalogo c2
        INNER JOIN cuentas_proyeccion_mensual m2 ON m2.catalogo_id = c2.id AND m2.anio = m.anio AND m2.mes = m.mes
        WHERE c2.area_id = c.area_id
          AND c2.activo = 1
          AND c2.cuenta_aux LIKE CONCAT(c.cuenta_aux, '%')
          AND CHAR_LENGTH(c2.cuenta_aux) > CHAR_LENGTH(c.cuenta_aux)
         
      )";
    }

    $valueMode = in_array($valueField, ['presupuesto', 'resultado', 'resultado_fallback'], true)
      ? $valueField
      : 'resultado';
    $orderExpr = $valueMode === 'presupuesto'
      ? 'm.presupuesto'
      : ($valueMode === 'resultado_fallback'
        ? "(CASE WHEN ABS(m.resultado) > 0.000001 THEN m.resultado ELSE m.presupuesto END)"
        : 'm.resultado');
    $absenceJoin = $this->resultadoAbsenceJoin();
    $resultAbsent = $absenceJoin !== '' ? 'MIN(CASE WHEN ra.catalogo_id IS NULL THEN 0 ELSE 1 END)' : '0';
    $sql = "SELECT m.mes, c.cuenta_mayor, c.cuenta_aux, c.nombre, $resultAbsent AS resultado_ausente,
                    MAX(m.presupuesto) AS presupuesto,
                    MAX(m.resultado) AS resultado
            FROM cuentas_proyeccion_mensual m
            INNER JOIN cuentas_catalogo c ON c.id = m.catalogo_id
            $absenceJoin
            LEFT JOIN finanzas_cuenta_perfil_config cp ON cp.area_id = c.area_id AND BINARY cp.cuenta_aux = BINARY c.cuenta_aux
            WHERE c.area_id = ? AND c.activo = 1 AND m.anio = ? AND ($conditionSql) $profileConditionSql $leafFilterSql
            GROUP BY m.mes, c.cuenta_mayor, c.cuenta_aux, c.nombre
            ORDER BY m.mes ASC, ABS(MAX($orderExpr)) DESC, c.cuenta_aux ASC";
    $stmt = $this->db->prepare($sql);
    $bindTypes = 'ii' . $types;
    $bindValues = [$areaId, $year, ...$values];
    $stmt->bind_param($bindTypes, ...$bindValues);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $counts = [];
    for ($mes = 1; $mes <= 12; $mes++) {
      $counts[$mes] = 0;
    }

    foreach ($rows as $row) {
      if ($valueMode === 'resultado' && !empty($row['resultado_ausente'])) continue;
      $mes = (int)($row['mes'] ?? 0);
      if ($mes < 1 || $mes > 12) {
        continue;
      }
      if ($counts[$mes] >= $limitPerMonth) {
        continue;
      }
      $presupuesto = (float)($row['presupuesto'] ?? 0.0);
      $resultado = (float)($row['resultado'] ?? 0.0);
      $valor = $valueMode === 'presupuesto'
        ? $presupuesto
        : ($valueMode === 'resultado_fallback'
          ? (abs($resultado) > 0.000001 ? $resultado : $presupuesto)
          : $resultado);
      $monthly[$mes][] = [
        'cuenta_mayor' => (string)($row['cuenta_mayor'] ?? ''),
        'cuenta_aux' => (string)($row['cuenta_aux'] ?? ''),
        'nombre' => trim((string)($row['nombre'] ?? '')),
        'presupuesto' => $presupuesto,
        'resultado' => $resultado,
        'valor' => $valor,
        'desviacion' => $resultado - $presupuesto,
      ];
      $counts[$mes]++;
    }

    return $monthly;
  }

  public function preferredMonthlyField(int $areaId, int $year, array $prefixes): string
  {
    if ($areaId <= 0 || $year <= 0 || $prefixes === []) {
      return 'resultado';
    }
    [$conditionSql, $types, $values] = $this->prefixCondition($prefixes);
    if ($conditionSql === '') {
      return 'resultado';
    }
    $sql = "SELECT
              SUM(ABS(m.resultado)) AS total_resultado,
              SUM(ABS(m.presupuesto)) AS total_presupuesto
            FROM cuentas_proyeccion_mensual m
            INNER JOIN cuentas_catalogo c ON c.id = m.catalogo_id
            WHERE c.area_id = ? AND c.activo = 1 AND m.anio = ? AND ($conditionSql)";
    $stmt = $this->db->prepare($sql);
    if ($stmt === false) {
      return 'resultado';
    }
    $bindTypes = 'ii' . $types;
    $bindValues = [$areaId, $year, ...$values];
    $stmt->bind_param($bindTypes, ...$bindValues);
    if (!$stmt->execute()) {
      $stmt->close();
      return 'resultado';
    }
    $row = $stmt->get_result()->fetch_assoc() ?: [];
    $stmt->close();
    $totalResultado = (float)($row['total_resultado'] ?? 0.0);
    $totalPresupuesto = (float)($row['total_presupuesto'] ?? 0.0);
    return $totalPresupuesto > $totalResultado ? 'presupuesto' : 'resultado';
  }

  private function prefixCondition(array $prefixes, string $incomeProfile = '', int $areaId = 0): array
  {
    $normalized = [];
    foreach ($prefixes as $prefix) {
      $clean = preg_replace('/\D+/', '', (string)$prefix) ?? '';
      if ($clean !== '') {
        $normalized[$clean] = true;
      }
    }
    $prefixValues = array_map('strval', array_keys($normalized));
    $values = $prefixValues;
    $parts = [];
    foreach ($prefixValues as $value) $parts[] = "c.cuenta_aux LIKE CONCAT(?, '%')";
    $condition = implode(' OR ', $parts);
    $resultPrefixes = array_filter($prefixValues, static fn($prefix): bool => in_array(substr($prefix, 0, 1), ['4','5','6','7'], true));
    if ($condition !== '' && $resultPrefixes !== [] && $areaId > 0 && in_array(strtolower(trim($incomeProfile)), ['niif','gerencial'], true)) {
      $included = []; $excluded = [];
      foreach ($this->resultClassifications($areaId,$incomeProfile) as $code => $effective) {
        $code = (string)$code;
        $matches = static function (string $candidate) use ($prefixValues): bool {
          foreach ($prefixValues as $prefix) if (str_starts_with($candidate, $prefix)) return true;
          return false;
        };
        $before = $matches($code); $after = $matches($effective);
        if ($before && !$after) $excluded[] = $code;
        if (!$before && $after) $included[] = $code;
      }
      if ($excluded !== []) {
        $condition = '(' . $condition . ') AND c.cuenta_aux NOT IN (' . implode(',', array_fill(0, count($excluded), '?')) . ')';
        array_push($values, ...$excluded);
      }
      if ($included !== []) {
        $condition = '(' . $condition . ') OR c.cuenta_aux IN (' . implode(',', array_fill(0, count($included), '?')) . ')';
        array_push($values, ...$included);
      }
    }
    if($condition!==''&&$areaId>0&&in_array($incomeProfile,['niif','gerencial'],true)){
      $key=$areaId.':'.$incomeProfile;$rules=$this->accountRulesCache[$key]??=(new AccountMatrixReadRepository($this->db))->rules($areaId,$incomeProfile);$blocked=[];$matrix=new \App\Services\BalanceMatrixService();
      foreach($rules as$code=>$rule)if((($rule['tipo_cuenta']??'')==='PADRE'||$matrix->accountKind((string)$code,array_keys($rules),$rules)==='HEREDADO'))$blocked[]=(string)$code;
      if($blocked!==[]){$condition='('.$condition.') AND c.cuenta_aux NOT IN ('.implode(',',array_fill(0,count($blocked),'?')).')';array_push($values,...$blocked);}
    }
    return [$condition, str_repeat('s', count($values)), $values];
  }

  /** Solo lee la matriz; cache por gestion durante esta solicitud. Mantiene filtros indexables. */
  private function resultClassifications(int $areaId,string $profile='niif'): array
  {
    $key=$areaId.':'.$profile;
    if(isset($this->resultClassificationsByArea[$key]))return $this->resultClassificationsByArea[$key];
    $rules=$this->accountRulesCache[$key]??=(new AccountMatrixReadRepository($this->db))->rules($areaId,$profile);
    $service=new \App\Services\ResultadoClassificationService();$mapping=[];
    foreach($rules as$code=>$rule){$code=(string)$code;$effective=$service->effectiveCode($code,(string)($rule['clasificacion_indicador']??''));if($effective!==$code)$mapping[$code]=$effective;}
    return $this->resultClassificationsByArea[$key]=$mapping;
  }

  private function hasResultClassification(): bool
  {
    if ($this->hasResultClassification === null) {
      $result = $this->db->query("SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'finanzas_cuenta_perfil_config' AND COLUMN_NAME = 'clasificacion_indicador' LIMIT 1");
      $this->hasResultClassification = $result !== false && $result->num_rows > 0;
    }
    return $this->hasResultClassification;
  }

  private function profileConditionSql(string $incomeProfile): string
  {
    $profile = strtolower(trim($incomeProfile));
    if ($profile !== 'niif' && $profile !== 'gerencial') {
      return '';
    }
    $this->ensureCuentaPerfilSchema();
    $column = $profile === 'niif' ? 'aplica_niif' : 'aplica_gerencial';
    return " AND (cp.id IS NULL OR cp.$column IN (1, 2))";
  }

  private function ensureCuentaPerfilSchema(): void
  {
    if ($this->profileSchemaChecked) return;
    $this->profileSchemaChecked = true;
    $this->db->query(
      "CREATE TABLE IF NOT EXISTS finanzas_cuenta_perfil_config (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        area_id INT UNSIGNED NOT NULL,
        cuenta_aux VARCHAR(20) NOT NULL,
        nombre VARCHAR(180) NULL,
        aplica_niif TINYINT NOT NULL DEFAULT 2,
        aplica_gerencial TINYINT NOT NULL DEFAULT 2,
        updated_by VARCHAR(80) NOT NULL DEFAULT 'sistema',
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uq_finanzas_cuenta_perfil_area_aux (area_id, cuenta_aux),
        KEY idx_finanzas_cuenta_perfil_area (area_id)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );
  }
}
