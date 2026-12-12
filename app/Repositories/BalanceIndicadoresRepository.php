<?php

declare(strict_types=1);

namespace App\Repositories;

use mysqli;

final class BalanceIndicadoresRepository
{
  private array $simiAppliedCuts=[];
  private array $confirmedMonthlyCutoffs=[];

  private function confirmedMonthlyCutoff(int $area,int $year):int
  {
    $key=$area.':'.$year;
    if (!array_key_exists($key,$this->confirmedMonthlyCutoffs)) {
      $this->confirmedMonthlyCutoffs[$key]=0;
      $exists=$this->db->query("SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='finanzas_balance_cargas_historial'");
      if ($exists->num_rows) {
        $s=$this->db->prepare('SELECT MAX(mes) corte FROM finanzas_balance_cargas_historial WHERE area_id=? AND anio=?');
        $s->bind_param('ii',$area,$year);$s->execute();
        $this->confirmedMonthlyCutoffs[$key]=(int)($s->get_result()->fetch_assoc()['corte']??0);$s->close();
      }
    }
    return $this->confirmedMonthlyCutoffs[$key];
  }

  private function simiAppliedCut(int $area,int $year,int $month):?array
  {
    $key=$area.':'.$year;
    if(!array_key_exists($key,$this->simiAppliedCuts)){
      $cuts=[];foreach((new SimiApplicationRepository($this->db))->history($area,$year)as$history){$plan=json_decode($history['plan_json'],true,512,JSON_THROW_ON_ERROR);foreach($plan['cuts']as$period=>$cut)if(!isset($cuts[$period]))$cuts[$period]=$cut;}
      $this->simiAppliedCuts[$key]=$cuts;
    }
    return $this->simiAppliedCuts[$key][sprintf('%04d-%02d',$year,$month)]??null;
  }
  private ?string $schemaMode = null;
  private ?AccountMatrixReadRepository $matrixReader=null;

  public function __construct(private mysqli $db) {}

  /** Fuente real para nuevas gráficas; no cambia las fotografías de los informes existentes. */
  public function cashFlowTrendSnapshots(int $area,int $from,int $to,string $profile):array
  {
    $cuts=(new CashFlowTrendSourceRepository($this->db))->read($area,$from,$to,$profile);
    $notes=[];foreach($cuts as$y=>$months)foreach($months as$m=>$_)$notes[$y][$m]='Saldo mensual real registrado.';
    // El archivo anual histórico es global: solo se usa en la gestión financiera del aplicativo.
    $areas=$this->db->query('SELECT id,nombre FROM areas ORDER BY id')->fetch_all(MYSQLI_ASSOC);
    if($area===\App\Services\FinancialAreaScopeService::forcedAreaId($areas)){
      $matrix=new \App\Services\BalanceMatrixService();$alias=new \App\Services\CashFlowAccountAliasService();$rules=$this->matrixRules($area,$profile);
      for($y=$from;$y<=$to;$y++)if(!$this->hasMeaningfulValues($cuts[$y][12]??[])){
        $annual=array_filter($this->valuesByYear($y),static fn($c)=>in_array(substr((string)$c,0,1),['1','2','3'],true),ARRAY_FILTER_USE_KEY);
        if($this->hasMeaningfulValues($annual)){
          $cuts[$y][12]=$matrix->detailValues($alias->normalizeSnapshot($annual),$rules,$profile);
          $notes[$y][12]='Cierre anual registrado, usado como diciembre; confirmar contra el cierre aprobado.';
        }
      }
    }
    $cuts['_source_notes']=$notes;return $cuts;
  }

  public function matrixRules(int $area,string $profile=''): array
  {
    $this->matrixReader??=new AccountMatrixReadRepository($this->db);return $this->matrixReader->rules($area,$profile);
  }

  /** Cierres reales de patrimonio por mes; sin presupuesto ni cierre anual de reemplazo. */
  public function equityMonthlyCuts(int $areaId, int $year, string $profile): array
  {
    $stmt=$this->db->prepare("SELECT m.mes,c.cuenta_aux,MAX(c.nombre) nombre,SUM(m.resultado) valor
      FROM cuentas_proyeccion_mensual m JOIN cuentas_catalogo c ON c.id=m.catalogo_id
      WHERE c.area_id=? AND c.activo=1 AND m.anio=? AND c.cuenta_aux LIKE '3%' AND m.resultado IS NOT NULL
      GROUP BY m.mes,c.cuenta_aux ORDER BY m.mes,c.cuenta_aux");
    if (!$stmt) return [];
    $stmt->bind_param('ii',$areaId,$year);
    if (!$stmt->execute()) { $stmt->close();return []; }
    $rows=$stmt->get_result()->fetch_all(MYSQLI_ASSOC);$stmt->close();
    $flags=$this->profileFlagMapByArea($areaId,$profile);$cuts=[];
    foreach($rows as $row){$code=(string)$row['cuenta_aux'];
      $month=(int)$row['mes'];$cuts[$month]['values'][$code]=(float)$row['valor'];$cuts[$month]['names'][$code]=(string)$row['nombre'];}
    foreach($cuts as &$cut){$cut['values']=(new \App\Services\BalanceMatrixService())->detailValues($cut['values'],$this->matrixRules($areaId,$profile),$profile);$cut['names']=array_intersect_key($cut['names'],$cut['values']);}unset($cut);
    return $cuts;
  }

  /** Metadatos de reemplazos confirmados; no escribe ni infiere cargas sin historial. */
  public function monthlyReplacementHistory(int $areaId, int $year): array
  {
    if ($areaId <= 0 || $year <= 0 || !$this->hasColumn('finanzas_balance_cargas_historial', 'mes')) return [];
    $stmt = $this->db->prepare("SELECT h.mes, h.archivo, h.created_at
      FROM finanzas_balance_cargas_historial h
      JOIN (SELECT MAX(id) id FROM finanzas_balance_cargas_historial
        WHERE area_id=? AND anio=? GROUP BY mes) latest ON latest.id=h.id");
    if (!$stmt) return [];
    $stmt->bind_param('ii', $areaId, $year);
    if (!$stmt->execute()) { $stmt->close(); return []; }
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return array_column($rows, null, 'mes');
  }

  public function ensureSchema(): void
  {
    $this->db->query("CREATE TABLE IF NOT EXISTS finanzas_balance_detalle (
      id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
      periodo_anio SMALLINT NOT NULL,
      cuenta_codigo VARCHAR(30) NOT NULL,
      nombre VARCHAR(255) NOT NULL DEFAULT '',
      valor DECIMAL(18,2) NOT NULL DEFAULT 0.00,
      fuente VARCHAR(60) NOT NULL DEFAULT 'subida_otros_indicadores',
      created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
      updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      UNIQUE KEY uq_balance_anio_codigo (periodo_anio, cuenta_codigo)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    if ($this->resolveSchemaMode() === 'mvc' && !$this->hasColumn('finanzas_balance_detalle', 'nombre')) {
      $this->db->query("ALTER TABLE finanzas_balance_detalle ADD COLUMN nombre VARCHAR(255) NOT NULL DEFAULT '' AFTER cuenta_codigo");
    }
  }

  public function upsert(int $year, string $code, float $value, string $source, string $name = ''): void
  {
    $mode = $this->resolveSchemaMode();
    $cleanName = trim($name);
    if ($mode === 'legacy') {
      // En esquema legacy la llave unica incluye concepto/fila, lo que puede
      // duplicar una misma cuenta al reimportar. Forzamos 1 registro por anio+cuenta.
      $delete = $this->db->prepare(
        "DELETE FROM finanzas_balance_detalle
         WHERE periodo_anio = ? AND cuenta_codigo = ?"
      );
      $delete->bind_param('is', $year, $code);
      $delete->execute();
      $delete->close();

      $sheet = 'mvc';
      $rowNumber = 0;
      $concept = $cleanName !== '' ? $cleanName : $code;
      $stmt = $this->db->prepare(
        "INSERT INTO finanzas_balance_detalle (periodo_anio, hoja, fila_excel, cuenta_codigo, concepto, valor, fuente_archivo)
         VALUES (?, ?, ?, ?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE concepto = IF(VALUES(concepto) <> '', VALUES(concepto), concepto), valor = VALUES(valor), fuente_archivo = VALUES(fuente_archivo)"
      );
      $stmt->bind_param('isissds', $year, $sheet, $rowNumber, $code, $concept, $value, $source);
      $stmt->execute();
      $stmt->close();
      return;
    }

    $stmt = $this->db->prepare(
      "INSERT INTO finanzas_balance_detalle (periodo_anio, cuenta_codigo, nombre, valor, fuente)
       VALUES (?, ?, ?, ?, ?)
       ON DUPLICATE KEY UPDATE nombre = IF(VALUES(nombre) <> '', VALUES(nombre), nombre), valor = VALUES(valor), fuente = VALUES(fuente)"
    );
    $stmt->bind_param('issds', $year, $code, $cleanName, $value, $source);
    $stmt->execute();
    $stmt->close();
  }

  public function years(): array
  {
    $result = $this->db->query('SELECT DISTINCT periodo_anio FROM finanzas_balance_detalle ORDER BY periodo_anio DESC');
    if ($result === false) {
      return [];
    }
    $rows = $result->fetch_all(MYSQLI_ASSOC);
    $years = [];
    foreach ($rows as $row) {
      $year = (int)($row['periodo_anio'] ?? 0);
      if ($year > 0) {
        $years[] = $year;
      }
    }
    return $years;
  }

  public function lastUpdateByYear(int $year): string
  {
    if ($year <= 0) {
      return '';
    }
    if (!$this->hasColumn('finanzas_balance_detalle', 'updated_at')) {
      // Esquema legacy sin columna de auditoria temporal.
      return '';
    }
    $stmt = $this->db->prepare(
      "SELECT MAX(updated_at) AS updated_at
       FROM finanzas_balance_detalle
       WHERE periodo_anio = ?"
    );
    if ($stmt === false) {
      return '';
    }
    $stmt->bind_param('i', $year);
    if (!$stmt->execute()) {
      $stmt->close();
      return '';
    }
    $result = $stmt->get_result();
    if (!$result instanceof \mysqli_result) {
      $stmt->close();
      return '';
    }
    $row = $result->fetch_assoc();
    $stmt->close();
    if (!is_array($row)) {
      return '';
    }
    return trim((string)($row['updated_at'] ?? ''));
  }

  public function deleteByYears(array $years): int
  {
    $normalized = [];
    foreach ($years as $year) {
      $value = (int)$year;
      if ($value > 0) {
        $normalized[$value] = true;
      }
    }
    $ids = array_keys($normalized);
    if ($ids === []) {
      return 0;
    }
    sort($ids, SORT_NUMERIC);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $types = str_repeat('i', count($ids));
    $stmt = $this->db->prepare("DELETE FROM finanzas_balance_detalle WHERE periodo_anio IN ($placeholders)");
    if ($stmt === false) {
      return 0;
    }
    $stmt->bind_param($types, ...$ids);
    if (!$stmt->execute()) {
      $stmt->close();
      return 0;
    }
    $deleted = (int)$stmt->affected_rows;
    $stmt->close();
    return $deleted;
  }

  public function availableMajorsByYears(int $year, int $compareYear, int $areaId = 0): array
  {
    $codesMap = [];
    foreach ($this->valuesByYearWithAreaFallback($year, $areaId) as $code => $_) {
      $codesMap[(string)$code] = true;
    }
    foreach ($this->valuesByYearWithAreaFallback($compareYear, $areaId) as $code => $_) {
      $codesMap[(string)$code] = true;
    }
    $majors = [];
    foreach (array_keys($codesMap) as $code) {
      $major = substr((string)$code, 0, 4);
      if ($major !== '') {
        $majors[$major] = true;
      }
    }
    $rows = [];
    foreach (array_keys($majors) as $major) {
      $rows[] = ['cuenta_mayor' => $major];
    }
    usort($rows, static function (array $a, array $b): int {
      return strcmp((string)($a['cuenta_mayor'] ?? ''), (string)($b['cuenta_mayor'] ?? ''));
    });
    return $rows;
  }

  public function comparativeByYear(int $year, int $compareYear, int $limit = 500, int $areaId = 0, array $filters = []): array
  {
    $year = max(0, $year);
    $compareYear = max(0, $compareYear);
    $limit = max(10, min(5000, $limit));
    $normalizedFilters = $this->normalizeFilters($filters);
    if ($year <= 0 || $compareYear <= 0) {
      return [
        'summary' => [
          'year' => $year,
          'compare_year' => $compareYear,
          'total_year' => 0.0,
          'total_compare_year' => 0.0,
          'variacion_absoluta' => 0.0,
          'variacion_relativa_pct' => null,
          'cuentas' => 0,
          'mayores' => 0,
        ],
        'major_rows' => [],
        'account_rows' => [],
      ];
    }

    $yearMonthOverride = (int)($normalizedFilters['source_month_override_year'] ?? 0);
    $compareMonthOverride = (int)($normalizedFilters['source_month_override_compare_year'] ?? 0);
    $yearData = $this->resolveYearValuesWithSource($year, $areaId, false, $yearMonthOverride);
    $compareData = $this->resolveYearValuesWithSource($compareYear, $areaId, true, $compareMonthOverride);
    $rowsYear = (array)($yearData['values'] ?? []);
    $rowsCompare = (array)($compareData['values'] ?? []);
    if (!empty($filters['cash_flow_account_aliases'])) {
      // Solo flujo: normalizar cada corte antes de eliminar cuentas padre.
      $aliases = new \App\Services\CashFlowAccountAliasService();
      $rowsYear = $aliases->normalizeSnapshot($rowsYear);
      $rowsCompare = $aliases->normalizeSnapshot($rowsCompare);
    }
    $matrixRules=$this->matrixRules($areaId,(string)($normalizedFilters['income_profile']??''));
    $matrixReader=new \App\Services\BalanceMatrixService();
    $profile=(string)($normalizedFilters['income_profile']??'');
    $rowsYear=$matrixReader->detailValues($rowsYear,$matrixRules,$profile);
    $rowsCompare=$matrixReader->detailValues($rowsCompare,$matrixRules,$profile);
    $codesMap = [];
    foreach ($rowsYear as $code => $_) {
      $codesMap[$code] = true;
    }
    foreach ($rowsCompare as $code => $_) {
      $codesMap[$code] = true;
    }
    $codes = array_keys($codesMap);
    sort($codes, SORT_STRING);
    $effectiveCodes = $codes;
    $incomeProfile = (string)($normalizedFilters['income_profile'] ?? '');
    if ($incomeProfile !== '' && $areaId > 0) {
      $profileMap = $this->profileFlagMapByArea($areaId, $incomeProfile);
      if ($profileMap !== []) {
        $effectiveCodes = array_values(array_filter(
          $effectiveCodes,
          fn(string $code): bool => $this->codeAppliesProfile($code, $profileMap)
        ));
      }
    }
    $nameMaps = $this->accountNameMaps($areaId);
    $majorNameMap = $nameMaps['major'];
    $auxNameMap = $nameMaps['aux'];
    $uploadedNameMap = $this->uploadedNameMap();

    $nameByCode = $uploadedNameMap;
    foreach ($auxNameMap as $code => $name) {
      $cleanCode = preg_replace('/\D+/', '', (string)$code) ?? '';
      $cleanName = trim((string)$name);
      if ($cleanCode === '' || $cleanName === '' || isset($nameByCode[$cleanCode])) {
        continue;
      }
      $nameByCode[$cleanCode] = $cleanName;
    }
    foreach ($majorNameMap as $code => $name) {
      $cleanCode = preg_replace('/\D+/', '', (string)$code) ?? '';
      $cleanName = trim((string)$name);
      if ($cleanCode === '' || $cleanName === '' || isset($nameByCode[$cleanCode])) {
        continue;
      }
      $nameByCode[$cleanCode] = $cleanName;
    }

    $majorMap = [];
    $accountRows = [];
    $totalYear = 0.0;
    $totalCompareYear = 0.0;
    foreach ($effectiveCodes as $rawCode) {
      $code = (string)$rawCode;
      $major = substr($code, 0, 4);
      if ($major === '') {
        $major = $code;
      }
      if ($normalizedFilters['cuenta_mayor'] !== '' && strpos($major, $normalizedFilters['cuenta_mayor']) !== 0) {
        continue;
      }
      $accountName = (string)($uploadedNameMap[$code] ?? ($auxNameMap[$code] ?? ''));
      $majorName = (string)($majorNameMap[$major] ?? ($uploadedNameMap[$major] ?? ''));
      $nameForFilter = strtolower(trim($accountName !== '' ? $accountName : $majorName));
      if ($normalizedFilters['cuenta_nombre'] !== '' && strpos($nameForFilter, $normalizedFilters['cuenta_nombre']) === false) {
        continue;
      }
      $valueYear = (float)($rowsYear[$code] ?? 0.0);
      $valueCompare = (float)($rowsCompare[$code] ?? 0.0);
      $variation = $valueYear - $valueCompare;
      $variationPct = $valueCompare != 0.0 ? ($variation / $valueCompare) * 100.0 : null;
      if (!isset($majorMap[$major])) {
        $majorMap[$major] = [
          'cuenta_mayor' => $major,
          'nombre' => $majorName,
          'total_year' => 0.0,
          'total_compare_year' => 0.0,
          'variacion_absoluta' => 0.0,
          'variacion_relativa_pct' => null,
        ];
      }
      if ($majorMap[$major]['nombre'] === '' && $accountName !== '') {
        $majorMap[$major]['nombre'] = $accountName;
      }
      $majorMap[$major]['total_year'] += $valueYear;
      $majorMap[$major]['total_compare_year'] += $valueCompare;
      $majorMap[$major]['variacion_absoluta'] += $variation;

      $totalYear += $valueYear;
      $totalCompareYear += $valueCompare;
      $accountRows[] = [
        'cuenta_mayor' => $major,
        'cuenta_aux' => $code,
        'balance_class'=>$matrixReader->bucket((string)$code,$matrixRules[$code]??[]),
        'classification_origin'=>$matrixReader->bucketOrigin((string)$code,$matrixRules[$code]??[]),
        'nombre' => $accountName !== '' ? $accountName : $majorName,
        'total_year' => $valueYear,
        'total_compare_year' => $valueCompare,
        'variacion_absoluta' => $variation,
        'variacion_relativa_pct' => $variationPct,
      ];
    }

    $majorRows = array_values($majorMap);
    foreach ($majorRows as &$row) {
      $base = (float)($row['total_compare_year'] ?? 0.0);
      $var = (float)($row['variacion_absoluta'] ?? 0.0);
      $row['variacion_relativa_pct'] = $base != 0.0 ? ($var / $base) * 100.0 : null;
    }
    unset($row);
    usort($majorRows, static function (array $a, array $b): int {
      return strcmp((string)($a['cuenta_mayor'] ?? ''), (string)($b['cuenta_mayor'] ?? ''));
    });

    usort($accountRows, static function (array $a, array $b): int {
      $majorCmp = strcmp((string)($a['cuenta_mayor'] ?? ''), (string)($b['cuenta_mayor'] ?? ''));
      if ($majorCmp !== 0) {
        return $majorCmp;
      }
      return strcmp((string)($a['cuenta_aux'] ?? ''), (string)($b['cuenta_aux'] ?? ''));
    });
    if (count($accountRows) > $limit) {
      $accountRows = array_slice($accountRows, 0, $limit);
    }

    $totalVariation = $totalYear - $totalCompareYear;
    $presentations = $this->buildPresentations($majorRows, $year, $compareYear, $totalYear, $totalCompareYear, $nameByCode);
    $structuredRows = $this->buildStructuredRows($majorRows, $nameByCode);
    return [
      'summary' => [
        'year' => $year,
        'compare_year' => $compareYear,
        'total_year' => $totalYear,
        'total_compare_year' => $totalCompareYear,
        'source_year' => (string)($yearData['source'] ?? 'sin_datos'),
        'source_compare_year' => (string)($compareData['source'] ?? 'sin_datos'),
        'source_month_year' => (int)($yearData['month'] ?? 0),
        'source_month_compare_year' => (int)($compareData['month'] ?? 0),
        'variacion_absoluta' => $totalVariation,
        'variacion_relativa_pct' => $totalCompareYear != 0.0 ? ($totalVariation / $totalCompareYear) * 100.0 : null,
        'cuentas' => count($accountRows),
        'mayores' => count($majorRows),
      ],
      'major_rows' => $majorRows,
      'account_rows' => $accountRows,
      'presentations' => $presentations,
      'structured_rows' => $structuredRows,
    ];
  }

  private function buildPresentations(
    array $majorRows,
    int $year,
    int $compareYear,
    float $totalYear,
    float $totalCompareYear,
    array $nameByCode = []
  ): array
  {
    $defaultRootLabels = [
      '1' => 'Activo',
      '2' => 'Pasivo',
      '3' => 'Patrimonio',
      '4' => 'Ingresos',
      '5' => 'Gastos',
      '6' => 'Costos',
      '7' => 'Costos de produccion',
      '8' => 'Cuentas de orden deudoras',
      '9' => 'Cuentas de orden acreedoras',
    ];

    $categories = [];
    foreach ($majorRows as $row) {
      $major = (string)($row['cuenta_mayor'] ?? '');
      $prefix = substr($major, 0, 1);
      if ($prefix === '') {
        continue;
      }
      if (!isset($categories[$prefix])) {
        $label = trim((string)($nameByCode[$prefix] ?? ''));
        if ($label === '') {
          $label = (string)($defaultRootLabels[$prefix] ?? ('Grupo ' . $prefix));
        }
        $categories[$prefix] = [
          'label' => $label,
          'total_year' => 0.0,
          'total_compare_year' => 0.0,
        ];
      }
      $categories[$prefix]['total_year'] += (float)($row['total_year'] ?? 0.0);
      $categories[$prefix]['total_compare_year'] += (float)($row['total_compare_year'] ?? 0.0);
    }
    if ($categories === []) {
      return [
        'horizontal' => [
          'year' => $year,
          'compare_year' => $compareYear,
          'rows' => [],
        ],
        'vertical' => [
          'year' => $year,
          'compare_year' => $compareYear,
          'rows' => [],
          'summary' => [
            'year' => $year,
            'compare_year' => $compareYear,
            'total_year' => $totalYear,
            'total_compare_year' => $totalCompareYear,
            'participacion_year_pct' => $totalYear != 0.0 ? 100.0 : null,
            'participacion_compare_year_pct' => $totalCompareYear != 0.0 ? 100.0 : null,
          ],
        ],
      ];
    }
    ksort($categories, SORT_STRING);

    $horizontalRows = [];
    $verticalRows = [];
    foreach ($categories as $prefix => $category) {
      $valueYear = (float)($category['total_year'] ?? 0.0);
      $valueCompare = (float)($category['total_compare_year'] ?? 0.0);
      $variation = $valueYear - $valueCompare;
      $variationPct = $valueCompare != 0.0 ? ($variation / $valueCompare) * 100.0 : null;
      $shareYear = $totalYear != 0.0 ? ($valueYear / $totalYear) * 100.0 : null;
      $shareCompare = $totalCompareYear != 0.0 ? ($valueCompare / $totalCompareYear) * 100.0 : null;
      $shareDelta = ($shareYear !== null && $shareCompare !== null) ? $shareYear - $shareCompare : null;
      $horizontalRows[] = [
        'grupo' => $prefix,
        'nombre' => (string)($category['label'] ?? ''),
        'total_year' => $valueYear,
        'total_compare_year' => $valueCompare,
        'variacion_absoluta' => $variation,
        'variacion_relativa_pct' => $variationPct,
      ];
      $verticalRows[] = [
        'grupo' => $prefix,
        'nombre' => (string)($category['label'] ?? ''),
        'participacion_year_pct' => $shareYear,
        'participacion_compare_year_pct' => $shareCompare,
        'delta_participacion_pp' => $shareDelta,
      ];
    }

    $totalShareYear = $totalYear != 0.0 ? 100.0 : null;
    $totalShareCompare = $totalCompareYear != 0.0 ? 100.0 : null;
    $verticalSummary = [
      'year' => $year,
      'compare_year' => $compareYear,
      'total_year' => $totalYear,
      'total_compare_year' => $totalCompareYear,
      'participacion_year_pct' => $totalShareYear,
      'participacion_compare_year_pct' => $totalShareCompare,
    ];

    return [
      'horizontal' => [
        'year' => $year,
        'compare_year' => $compareYear,
        'rows' => $horizontalRows,
      ],
      'vertical' => [
        'year' => $year,
        'compare_year' => $compareYear,
        'rows' => $verticalRows,
        'summary' => $verticalSummary,
      ],
    ];
  }

  private function buildStructuredRows(array $majorRows, array $nameByCode = []): array
  {
    $defaultRootLabels = [
      '1' => 'Activo',
      '2' => 'Pasivo',
      '3' => 'Patrimonio',
      '4' => 'Ingresos',
      '5' => 'Gastos',
      '6' => 'Costos',
      '7' => 'Costos de produccion',
      '8' => 'Cuentas de orden deudoras',
      '9' => 'Cuentas de orden acreedoras',
    ];

    $rootMap = [];
    $majorByRoot = [];
    foreach ($majorRows as $row) {
      $major = trim((string)($row['cuenta_mayor'] ?? ''));
      if ($major === '') {
        continue;
      }
      $root = substr($major, 0, 1);
      if ($root === '') {
        continue;
      }
      if (!isset($rootMap[$root])) {
        $label = trim((string)($nameByCode[$root] ?? ''));
        if ($label === '') {
          $label = (string)($defaultRootLabels[$root] ?? ('Grupo ' . $root));
        }
        $rootMap[$root] = [
          'codigo' => $root,
          'nombre' => $label,
          'total_year' => 0.0,
          'total_compare_year' => 0.0,
          'variacion_absoluta' => 0.0,
          'variacion_relativa_pct' => null,
        ];
      }
      $yearValue = (float)($row['total_year'] ?? 0.0);
      $compareValue = (float)($row['total_compare_year'] ?? 0.0);
      $variation = $yearValue - $compareValue;
      $rootMap[$root]['total_year'] += $yearValue;
      $rootMap[$root]['total_compare_year'] += $compareValue;
      $rootMap[$root]['variacion_absoluta'] += $variation;
      $majorByRoot[$root][] = $row;
    }

    if ($rootMap === []) {
      return [];
    }

    foreach ($rootMap as $root => $data) {
      $base = (float)($data['total_compare_year'] ?? 0.0);
      $var = (float)($data['variacion_absoluta'] ?? 0.0);
      $rootMap[$root]['variacion_relativa_pct'] = $base != 0.0 ? ($var / $base) * 100.0 : null;
    }
    ksort($rootMap, SORT_STRING);

    $rows = [];
    foreach ($rootMap as $root => $rootData) {
      $rows[] = [
        'nivel' => 1,
        'codigo' => (string)$rootData['codigo'],
        'nombre' => (string)$rootData['nombre'],
        'total_year' => (float)$rootData['total_year'],
        'total_compare_year' => (float)$rootData['total_compare_year'],
        'variacion_absoluta' => (float)$rootData['variacion_absoluta'],
        'variacion_relativa_pct' => $rootData['variacion_relativa_pct'],
      ];

      $majors = $majorByRoot[$root] ?? [];
      usort($majors, static function (array $a, array $b): int {
        return strcmp((string)($a['cuenta_mayor'] ?? ''), (string)($b['cuenta_mayor'] ?? ''));
      });
      foreach ($majors as $majorRow) {
        $majorCode = trim((string)($majorRow['cuenta_mayor'] ?? ''));
        $majorName = trim((string)($majorRow['nombre'] ?? ''));
        if ($majorName === '') {
          $majorName = trim((string)($nameByCode[$majorCode] ?? ''));
        }
        if ($majorName === '') {
          $majorName = 'Cuenta ' . $majorCode;
        }
        $rows[] = [
          'nivel' => 2,
          'codigo' => $majorCode,
          'nombre' => $majorName,
          'total_year' => (float)($majorRow['total_year'] ?? 0.0),
          'total_compare_year' => (float)($majorRow['total_compare_year'] ?? 0.0),
          'variacion_absoluta' => (float)($majorRow['variacion_absoluta'] ?? 0.0),
          'variacion_relativa_pct' => $majorRow['variacion_relativa_pct'] ?? null,
        ];
      }
    }

    return $rows;
  }

  private function accountNameMaps(int $areaId): array
  {
    $major = [];
    $aux = [];
    $sql = "SELECT cuenta_mayor, cuenta_aux, nombre
            FROM cuentas_catalogo
            WHERE activo = 1";
    $stmt = null;
    if ($areaId > 0) {
      $sql .= " AND area_id = ?";
      $stmt = $this->db->prepare($sql);
      if ($stmt === false) {
        return ['major' => [], 'aux' => []];
      }
      $stmt->bind_param('i', $areaId);
      if (!$stmt->execute()) {
        $stmt->close();
        return ['major' => [], 'aux' => []];
      }
      $result = $stmt->get_result();
      if (!$result instanceof \mysqli_result) {
        $stmt->close();
        return ['major' => [], 'aux' => []];
      }
      $rows = $result->fetch_all(MYSQLI_ASSOC);
      $stmt->close();
    } else {
      $result = $this->db->query($sql);
      if (!$result instanceof \mysqli_result) {
        return ['major' => [], 'aux' => []];
      }
      $rows = $result->fetch_all(MYSQLI_ASSOC);
    }

    foreach ($rows as $row) {
      $majorCode = substr((preg_replace('/\D+/', '', (string)($row['cuenta_mayor'] ?? '')) ?? ''), 0, 4);
      $auxCode = preg_replace('/\D+/', '', (string)($row['cuenta_aux'] ?? '')) ?? '';
      $name = trim((string)($row['nombre'] ?? ''));
      if ($name === '') {
        continue;
      }
      if ($majorCode !== '' && (!isset($major[$majorCode]) || $major[$majorCode] === '')) {
        $major[$majorCode] = $name;
      }
      if ($auxCode !== '' && (!isset($aux[$auxCode]) || $aux[$auxCode] === '')) {
        $aux[$auxCode] = $name;
      }
    }
    return ['major' => $major, 'aux' => $aux];
  }

  private function normalizeFilters(array $filters): array
  {
    $cuentaMayor = preg_replace('/\D+/', '', (string)($filters['cuenta_mayor'] ?? '')) ?? '';
    $cuentaNombre = trim((string)($filters['cuenta_nombre'] ?? ''));
    $incomeProfile = strtolower(trim((string)($filters['income_profile'] ?? '')));
    if ($incomeProfile !== 'niif' && $incomeProfile !== 'gerencial') {
      $incomeProfile = '';
    }
    $monthOverrideYear = (int)($filters['source_month_override_year'] ?? 0);
    $monthOverrideCompareYear = (int)($filters['source_month_override_compare_year'] ?? 0);
    if ($monthOverrideYear < 1 || $monthOverrideYear > 12) {
      $monthOverrideYear = 0;
    }
    if ($monthOverrideCompareYear < 1 || $monthOverrideCompareYear > 12) {
      $monthOverrideCompareYear = 0;
    }
    return [
      'cuenta_mayor' => substr($cuentaMayor, 0, 4),
      'cuenta_nombre' => strtolower(substr($cuentaNombre, 0, 120)),
      'income_profile' => $incomeProfile,
      'source_month_override_year' => $monthOverrideYear,
      'source_month_override_compare_year' => $monthOverrideCompareYear,
    ];
  }

  /**
   * @return array<string,float>
   */
  public function monthlySnapshotValues(int $areaId, int $year, int $month, bool $allowAnnualFallback = true, string $incomeProfile = ''): array
  {
    $values = $this->valuesFromMonthlyByAreaYearMonth($areaId, $year, $month);
    if ($this->hasMeaningfulValues($values)) {
      return (new \App\Services\BalanceMatrixService())->detailValues($values,$this->matrixRules($areaId,$incomeProfile),$incomeProfile);
    }

    // Regla operativa: para cierres de diciembre, si el mensual viene en cero
    // pero existe balance anual cargado, usar ese cierre anual como base.
    if ($allowAnnualFallback && $month === 12) {
      $annualValues = $this->valuesByYear($year);
      if ($this->hasMeaningfulValues($annualValues)) {
        return (new \App\Services\BalanceMatrixService())->detailValues($annualValues,$this->matrixRules($areaId,$incomeProfile),$incomeProfile);
      }
    }

    return (new \App\Services\BalanceMatrixService())->detailValues($values,$this->matrixRules($areaId,$incomeProfile),$incomeProfile);
  }

  public function snapshotMonthForYear(int $areaId, int $year, bool $preferDecember = true): int
  {
    return $this->resolveSnapshotMonthFromMonthly($areaId, $year, $preferDecember);
  }

  /** Company-level monthly ledger only. No global annual or consolidated fallback. */
  public function mercantileBalance(int $area,int $year):array
  {
    for($month=12;$month>=1;$month--){
      $values=$this->valuesFromMonthlyByAreaYearMonth($area,$year,$month,true);
      if(!$values||!$this->hasMeaningfulValues($values))continue;
      $rules=$this->matrixRules($area,'');$values=(new \App\Services\BalanceMatrixService())->detailValues($values,$rules,'');
      $values=array_filter($values,static fn($code)=>in_array(substr((string)$code,0,1),['1','2','3'],true),ARRAY_FILTER_USE_KEY);
      if(!$values)continue;$totals=['1'=>0.,'2'=>0.,'3'=>0.];$present=[];
      foreach($values as$code=>$v){$class=substr((string)$code,0,1);$totals[$class]+=(float)$v;$present[$class]=true;}
      if(!isset($present['1']))continue;
      $id=hash('sha256',json_encode([$area,$year,$month,$values],JSON_THROW_ON_ERROR|JSON_PRESERVE_ZERO_FRACTION));
      return ['area'=>$area,'year'=>$year,'month'=>$month,'assets'=>round($totals['1'],2),'liabilities'=>isset($present['2'])?round($totals['2'],2):null,'equity'=>isset($present['3'])?round($totals['3'],2):null,'difference'=>isset($present['2'],$present['3'])?round($totals['1']-$totals['2']-$totals['3'],2):null,'id'=>$id,'unit'=>'COP','reference'=>'Gestión Financiera · cuentas_proyeccion_mensual · corte '.sprintf('%04d-%02d',$year,$month).' · saldos netos de detalle sin duplicar agrupadoras','state'=>'Corte disponible; cierre y aprobación contable por confirmar'];
    }
    return ['area'=>$area,'year'=>$year,'month'=>null,'assets'=>null,'liabilities'=>null,'equity'=>null,'difference'=>null,'id'=>'missing-'.$area.'-'.$year,'unit'=>'COP','reference'=>'No hay balance mensual confirmado de la empresa para '.$year,'state'=>'Sin datos'];
  }

  /** Fotografia de un solo corte para graficas, sin mezclar jerarquias de otros anios. */
  public function chartSnapshot(int $areaId, int $year, int $month, string $incomeProfile = '', bool $actualOnly = false): array
  {
    $values = $this->valuesFromMonthlyByAreaYearMonth($areaId, $year, $month, $actualOnly);
    $source = 'mensual';
    if ($month === 12 && !$this->hasMeaningfulValues($values)) {
      $annual = $this->valuesByYear($year);
      if ($this->hasMeaningfulValues($annual)) {
        $values = $annual;
        $source = 'anual';
      }
    }
    if ($values === []) {
      return ['values' => [], 'year' => $year, 'month' => $month, 'source' => 'sin_datos'];
    }
    $rules=$this->matrixRules($areaId,$incomeProfile);$matrix=new \App\Services\BalanceMatrixService();
    $filtered=$matrix->detailValues($values,$rules,$incomeProfile);
    $filtered=array_filter($filtered,static fn($code)=>in_array(substr((string)$code,0,1),['1','2','3'],true),ARRAY_FILTER_USE_KEY);
    return ['values' => $filtered, 'classes'=>$matrix->classes($filtered,$rules),'matrix_rules'=>$rules,'year' => $year, 'month' => $month, 'source' => $source];
  }

  /** Comparativo de las mismas fotografias usadas por la grafica, sin recortar cuentas. */
  public function comparativeSnapshots(array $current, array $previous, int $areaId): array
  {
    $names = $this->accountNameMaps($areaId);
    $uploadedNames = $this->uploadedNameMap();
    $rows = [];
    $majors = [];
    $values = (array)($current['values'] ?? []);
    $previousValues = (array)($previous['values'] ?? []);
    $codes = array_unique([...array_keys($values), ...array_keys($previousValues)]);
    sort($codes, SORT_STRING);
    foreach ($codes as $rawCode) {
      $code = (string)$rawCode;
      $major = substr($code, 0, 4);
      $actual = (float)($values[$code] ?? 0.0);
      $compare = (float)($previousValues[$code] ?? 0.0);
      $name = (string)($uploadedNames[$code] ?? $names['aux'][$code] ?? $names['major'][$major] ?? ('Cuenta ' . $code));
      $rows[] = ['cuenta_mayor' => $major, 'cuenta_aux' => $code, 'nombre' => $name,
        'balance_class'=>$current['classes'][$code]??$previous['classes'][$code]??(new \App\Services\BalanceMatrixService())->bucket($code),
        'present_year' => array_key_exists($code, $values), 'present_compare_year' => array_key_exists($code, $previousValues),
        'total_year' => $actual, 'total_compare_year' => $compare,
        'variacion_absoluta' => $actual - $compare,
        'variacion_relativa_pct' => abs($compare) > 0.000001 ? (($actual - $compare) / abs($compare)) * 100.0 : null];
      if (!isset($majors[$major])) {
        $majors[$major] = ['cuenta_mayor' => $major, 'nombre' => (string)($names['major'][$major] ?? $uploadedNames[$major] ?? $name),
          'total_year' => 0.0, 'total_compare_year' => 0.0];
      }
      $majors[$major]['total_year'] += $actual;
      $majors[$major]['total_compare_year'] += $compare;
    }
    foreach ($majors as &$majorRow) {
      $majorRow['variacion_absoluta'] = $majorRow['total_year'] - $majorRow['total_compare_year'];
      $base = abs($majorRow['total_compare_year']);
      $majorRow['variacion_relativa_pct'] = $base > 0.000001 ? $majorRow['variacion_absoluta'] / $base * 100.0 : null;
    }
    unset($majorRow);
    $majorRows = array_values($majors);
    $service = new \App\Services\BalanceChartService();
    $actualTotal = $service->metrics($values)['activo_total'];
    $compareTotal = $service->metrics($previousValues)['activo_total'];
    $year = (int)$current['year'];
    $compareYear = (int)$previous['year'];
    $source = static fn(array $snapshot): string => ($snapshot['source'] ?? '') === 'mensual' ? 'mensual_fallback' : (string)($snapshot['source'] ?? 'sin_datos');
    return [
      'summary' => ['year' => $year, 'compare_year' => $compareYear, 'total_year' => $actualTotal,
        'total_compare_year' => $compareTotal, 'variacion_absoluta' => $actualTotal - $compareTotal,
        'variacion_relativa_pct' => abs($compareTotal) > 0.000001 ? ($actualTotal - $compareTotal) / abs($compareTotal) * 100.0 : null,
        'source_year' => $source($current), 'source_compare_year' => $source($previous),
        'source_month_year' => (int)$current['month'], 'source_month_compare_year' => (int)$previous['month'],
        'cuentas' => count($rows), 'mayores' => count($majorRows)],
      'account_rows' => $rows, 'major_rows' => $majorRows,
      'presentations' => $this->buildPresentations($majorRows, $year, $compareYear, $actualTotal, $compareTotal, $uploadedNames),
      'structured_rows' => $this->buildStructuredRows($majorRows, $uploadedNames),
    ];
  }

  /**
   * Si no hay balance anual cargado en finanzas_balance_detalle para el anio,
   * construye valores desde la base mensual por area (clases 1/2/3).
   *
   * @return array<string,float>
   */
  private function valuesByYearWithAreaFallback(int $year, int $areaId): array
  {
    return (array)($this->resolveYearValuesWithSource($year, $areaId, false)['values'] ?? []);
  }

  /**
   * @param array<string,float> $values
   */
  private function hasMeaningfulValues(array $values): bool
  {
    foreach ($values as $value) {
      if (abs((float)$value) > 0.000001) {
        return true;
      }
    }
    return false;
  }

  /**
   * @return array{values: array<string,float>, source: string, month: int}
   */
  private function resolveYearValuesWithSource(int $year, int $areaId, bool $preferDecember, int $monthOverride = 0): array
  {
    $annualValues = $this->valuesByYear($year);
    if ($this->hasMeaningfulValues($annualValues)) {
      return ['values' => $annualValues, 'source' => 'anual', 'month' => 12];
    }
    if ($areaId > 0) {
      $month = ($monthOverride >= 1 && $monthOverride <= 12)
        ? $monthOverride
        : $this->resolveSnapshotMonthFromMonthly($areaId, $year, $preferDecember);
      $monthlyValues = $month > 0 ? $this->valuesFromMonthlyByAreaYearMonth($areaId, $year, $month) : [];
      if ($this->hasMeaningfulValues($monthlyValues)) {
        return ['values' => $monthlyValues, 'source' => 'mensual_fallback', 'month' => $month];
      }
      if ($monthOverride >= 1 && $monthOverride <= 12) {
        // Si el usuario eligio un mes explicito, respetamos ese corte
        // y NO saltamos a otro mes aunque el valor sea cero.
        return ['values' => $monthlyValues, 'source' => 'mensual_fallback', 'month' => $month];
      }
    }
    return ['values' => $annualValues, 'source' => 'sin_datos', 'month' => 0];
  }

  /**
   * @return array<string,float>
   */
  private function valuesFromMonthlyByAreaYearMonth(int $areaId, int $year, int $month, bool $actualOnly = false): array
  {
    if ($areaId <= 0 || $year <= 0 || $month < 1 || $month > 12) {
      return [];
    }

    // El ESF real no debe reemplazar un resultado cero con un presupuesto.
    $simiCut=$this->simiAppliedCut($areaId,$year,$month);
    $valueExpression = ($actualOnly||$simiCut!==null) ? 'm.resultado' : 'CASE WHEN ABS(m.resultado) > 0.000001 THEN m.resultado ELSE m.presupuesto END';
    $sql = "SELECT c.cuenta_aux AS cuenta_codigo,
                   SUM($valueExpression) AS valor
            FROM cuentas_proyeccion_mensual m
            INNER JOIN cuentas_catalogo c ON c.id = m.catalogo_id
            WHERE c.area_id = ?
              AND c.activo = 1
              AND m.anio = ?
              AND m.mes = ?
              AND (c.cuenta_aux LIKE '1%' OR c.cuenta_aux LIKE '2%' OR c.cuenta_aux LIKE '3%')
            GROUP BY c.cuenta_aux";
    $stmt = $this->db->prepare($sql);
    if ($stmt === false) {
      return [];
    }
    $stmt->bind_param('iii', $areaId, $year, $month);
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

    $values = [];
    foreach ($rows as $row) {
      $code = preg_replace('/\D+/', '', (string)($row['cuenta_codigo'] ?? '')) ?? '';
      if ($code === '' || $code === '0') {
        continue;
      }
      $values[$code] = (float)($row['valor'] ?? 0.0);
    }
    $values=$simiCut!==null?array_intersect_key($values,$simiCut['balance']):$values;
    if ($actualOnly && \App\Services\BalanceSnapshotAvailability::pending($values,$month,$this->confirmedMonthlyCutoff($areaId,$year),$simiCut!==null)) return [];
    return $values;
  }

  private function resolveSnapshotMonthFromMonthly(int $areaId, int $year, bool $preferDecember): int
  {
    if ($areaId <= 0 || $year <= 0) {
      return 0;
    }
    $sql = "SELECT m.mes,
                   SUM(ABS(CASE WHEN ABS(m.resultado) > 0.000001 THEN m.resultado ELSE m.presupuesto END)) AS total_abs
            FROM cuentas_proyeccion_mensual m
            INNER JOIN cuentas_catalogo c ON c.id = m.catalogo_id
            WHERE c.area_id = ?
              AND c.activo = 1
              AND m.anio = ?
              AND (c.cuenta_aux LIKE '1%' OR c.cuenta_aux LIKE '2%' OR c.cuenta_aux LIKE '3%')
            GROUP BY m.mes";
    $stmt = $this->db->prepare($sql);
    if ($stmt === false) {
      return 0;
    }
    $stmt->bind_param('ii', $areaId, $year);
    if (!$stmt->execute()) {
      $stmt->close();
      return 0;
    }
    $result = $stmt->get_result();
    if (!$result instanceof \mysqli_result) {
      $stmt->close();
      return 0;
    }
    $rows = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    if ($rows === []) {
      return 0;
    }
    $activeMonths = [];
    foreach ($rows as $row) {
      $mes = (int)($row['mes'] ?? 0);
      $abs = (float)($row['total_abs'] ?? 0.0);
      if ($mes >= 1 && $mes <= 12 && $abs > 0.000001) {
        $activeMonths[$mes] = true;
      }
    }
    if ($activeMonths === []) {
      return 0;
    }
    if ($preferDecember && isset($activeMonths[12])) {
      return 12;
    }
    $months = array_keys($activeMonths);
    rsort($months, SORT_NUMERIC);
    return (int)$months[0];
  }

  /**
   * @return array<string, int>
   */
  private function profileFlagMapByArea(int $areaId, string $incomeProfile): array
  {
    if ($areaId <= 0) {
      return [];
    }
    if (!in_array($incomeProfile, ['niif', 'gerencial'], true)) {
      return [];
    }
    if (!$this->hasColumn('finanzas_cuenta_perfil_config', 'cuenta_aux')) {
      return [];
    }
    $column = $incomeProfile === 'niif' ? 'aplica_niif' : 'aplica_gerencial';
    if (!$this->hasColumn('finanzas_cuenta_perfil_config', $column)) {
      return [];
    }

    $sql = "SELECT cuenta_aux, $column AS perfil_flag
            FROM finanzas_cuenta_perfil_config
            WHERE area_id = ?";
    $stmt = $this->db->prepare($sql);
    if ($stmt === false) {
      return [];
    }
    $stmt->bind_param('i', $areaId);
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

    $map = [];
    foreach ($rows as $row) {
      $code = preg_replace('/\D+/', '', (string)($row['cuenta_aux'] ?? '')) ?? '';
      if ($code === '') {
        continue;
      }
      $flag = (int)($row['perfil_flag'] ?? 2);
      $map[$code] = in_array($flag, [0, 1, 2], true) ? $flag : 2;
    }
    return $map;
  }

  /**
   * Si no existe parametrizacion para la cuenta, se considera aplicable.
   * Solo se excluye cuando el flag esta en 0.
   *
   * @param array<string, int> $profileMap
   */
  private function codeAppliesProfile(string $code, array $profileMap): bool
  {
    $clean = preg_replace('/\D+/', '', $code) ?? '';
    if ($clean === '') {
      return true;
    }
    if (!array_key_exists($clean, $profileMap)) {
      return true;
    }
    return (int)$profileMap[$clean] !== 0;
  }

  private function uploadedNameMap(): array
  {
    $mode = $this->resolveSchemaMode();
    if ($mode === 'legacy') {
      $sql = "SELECT cuenta_codigo, MAX(TRIM(concepto)) AS nombre
              FROM finanzas_balance_detalle
              WHERE cuenta_codigo <> '' AND cuenta_codigo <> '0' AND TRIM(concepto) <> ''
              GROUP BY cuenta_codigo";
    } else {
      if (!$this->hasColumn('finanzas_balance_detalle', 'nombre')) {
        return [];
      }
      $sql = "SELECT cuenta_codigo, MAX(TRIM(nombre)) AS nombre
              FROM finanzas_balance_detalle
              WHERE cuenta_codigo <> '' AND cuenta_codigo <> '0' AND TRIM(nombre) <> ''
              GROUP BY cuenta_codigo";
    }
    $result = $this->db->query($sql);
    if (!$result instanceof \mysqli_result) {
      return [];
    }
    $rows = $result->fetch_all(MYSQLI_ASSOC);
    $map = [];
    foreach ($rows as $row) {
      $code = preg_replace('/\D+/', '', (string)($row['cuenta_codigo'] ?? '')) ?? '';
      $name = trim((string)($row['nombre'] ?? ''));
      if ($code === '' || $code === '0' || $name === '') {
        continue;
      }
      if (!isset($map[$code]) || $map[$code] === '') {
        $map[$code] = $name;
      }
    }
    return $map;
  }

  private function valuesByYear(int $year): array
  {
    if ($year <= 0) {
      return [];
    }
    $mode = $this->resolveSchemaMode();
    if ($mode === 'legacy') {
      // Evita inflar saldos por duplicados historicos en esquema legacy.
      $stmt = $this->db->prepare(
        "SELECT b.cuenta_codigo, b.valor
         FROM finanzas_balance_detalle b
         INNER JOIN (
           SELECT cuenta_codigo, MAX(id) AS max_id
           FROM finanzas_balance_detalle
           WHERE periodo_anio = ? AND cuenta_codigo <> '' AND cuenta_codigo <> '0'
           GROUP BY cuenta_codigo
         ) x ON x.max_id = b.id"
      );
    } else {
      $stmt = $this->db->prepare(
        "SELECT cuenta_codigo, SUM(valor) AS valor
         FROM finanzas_balance_detalle
         WHERE periodo_anio = ? AND cuenta_codigo <> '' AND cuenta_codigo <> '0'
         GROUP BY cuenta_codigo"
      );
    }
    if ($stmt === false) {
      return [];
    }
    $stmt->bind_param('i', $year);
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
      $code = preg_replace('/\D+/', '', (string)($row['cuenta_codigo'] ?? '')) ?? '';
      if ($code === '' || $code === '0') {
        continue;
      }
      $out[$code] = (float)($row['valor'] ?? 0.0);
    }
    return $out;
  }

  private function filterLeafCodes(array $codes): array
  {
    if ($codes === []) {
      return [];
    }
    $normalized = [];
    foreach ($codes as $code) {
      $clean = preg_replace('/\D+/', '', (string)$code) ?? '';
      if ($clean !== '' && $clean !== '0') {
        $normalized[$clean] = true;
      }
    }
    $list = array_values(array_map(
      static fn($key): string => (string)$key,
      array_keys($normalized)
    ));
    sort($list, SORT_STRING);
    if ($list === []) {
      return [];
    }

    $leaf = [];
    $total = count($list);
    for ($i = 0; $i < $total; $i++) {
      $code = (string)$list[$i];
      $isParent = false;
      for ($j = $i + 1; $j < $total; $j++) {
        $candidate = (string)$list[$j];
        if (strlen($candidate) <= strlen($code)) {
          continue;
        }
        if (str_starts_with($candidate, $code)) {
          $isParent = true;
          break;
        }
      }
      if (!$isParent) {
        $leaf[] = $code;
      }
    }
    return $leaf;
  }

  private function resolveSchemaMode(): string
  {
    if (is_string($this->schemaMode)) {
      return $this->schemaMode;
    }

    $hasLegacy = $this->hasColumn('finanzas_balance_detalle', 'hoja')
      && $this->hasColumn('finanzas_balance_detalle', 'fila_excel')
      && $this->hasColumn('finanzas_balance_detalle', 'concepto')
      && $this->hasColumn('finanzas_balance_detalle', 'fuente_archivo');
    if ($hasLegacy) {
      $this->schemaMode = 'legacy';
      return $this->schemaMode;
    }

    $this->schemaMode = 'mvc';
    return $this->schemaMode;
  }

  private function hasColumn(string $table, string $column): bool
  {
    $safeTable = preg_replace('/[^a-zA-Z0-9_]/', '', $table) ?? '';
    if ($safeTable === '') {
      return false;
    }
    $safeColumn = $this->db->real_escape_string($column);
    $result = $this->db->query("SHOW COLUMNS FROM `$safeTable` LIKE '$safeColumn'");
    return $result instanceof \mysqli_result && $result->num_rows > 0;
  }
}
