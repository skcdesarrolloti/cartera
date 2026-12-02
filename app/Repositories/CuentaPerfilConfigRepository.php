<?php



declare(strict_types=1);



namespace App\Repositories;



use mysqli;



final class CuentaPerfilConfigRepository

{

  public function __construct(private mysqli $db) {}



  public function ensureSchema(): void

  {

    $this->db->query(

      "CREATE TABLE IF NOT EXISTS finanzas_cuenta_perfil_config (

        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,

        area_id INT UNSIGNED NOT NULL,

        cuenta_aux VARCHAR(20) NOT NULL,

        nombre VARCHAR(180) NULL,

        aplica_niif TINYINT NOT NULL DEFAULT 2,

        aplica_gerencial TINYINT NOT NULL DEFAULT 2,

        clasificacion_flujo VARCHAR(20) NOT NULL DEFAULT '',

        clasificacion_indicador VARCHAR(30) NOT NULL DEFAULT '',

        revisada TINYINT NOT NULL DEFAULT 0,

        reviewed_by VARCHAR(80) NOT NULL DEFAULT '',

        reviewed_at TIMESTAMP NULL DEFAULT NULL,

        updated_by VARCHAR(80) NOT NULL DEFAULT 'sistema',

        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

        UNIQUE KEY uq_finanzas_cuenta_perfil_area_aux (area_id, cuenta_aux),

        KEY idx_finanzas_cuenta_perfil_area (area_id)

      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"

    );

    // Nullable: heredan la categoría anterior sin actualizar los registros existentes.

    $this->ensureColumn('tipo_cuenta', "ALTER TABLE finanzas_cuenta_perfil_config ADD COLUMN tipo_cuenta VARCHAR(20) NULL DEFAULT NULL");
    $this->ensureColumn('categoria_niif', "ALTER TABLE finanzas_cuenta_perfil_config ADD COLUMN categoria_niif VARCHAR(30) NULL DEFAULT NULL");

    $this->ensureColumn('categoria_gerencial', "ALTER TABLE finanzas_cuenta_perfil_config ADD COLUMN categoria_gerencial VARCHAR(30) NULL DEFAULT NULL");

    $this->ensureColumn('revisada', "ALTER TABLE finanzas_cuenta_perfil_config ADD COLUMN revisada TINYINT NOT NULL DEFAULT 0 AFTER aplica_gerencial");

    $this->ensureColumn('clasificacion_flujo', "ALTER TABLE finanzas_cuenta_perfil_config ADD COLUMN clasificacion_flujo VARCHAR(20) NOT NULL DEFAULT '' AFTER aplica_gerencial");

    $this->ensureColumn('clasificacion_indicador', "ALTER TABLE finanzas_cuenta_perfil_config ADD COLUMN clasificacion_indicador VARCHAR(30) NOT NULL DEFAULT '' AFTER clasificacion_flujo");

    $this->ensureColumn('reviewed_by', "ALTER TABLE finanzas_cuenta_perfil_config ADD COLUMN reviewed_by VARCHAR(80) NOT NULL DEFAULT '' AFTER revisada");

    $this->ensureColumn('reviewed_at', "ALTER TABLE finanzas_cuenta_perfil_config ADD COLUMN reviewed_at TIMESTAMP NULL DEFAULT NULL AFTER reviewed_by");

  }



  public function syncMissingFromCatalog(int $areaId): int

  {

    $this->ensureSchema();

    if ($areaId <= 0) {

      return 0;

    }



    $sql = "INSERT INTO finanzas_cuenta_perfil_config

              (area_id, cuenta_aux, nombre, aplica_niif, aplica_gerencial, updated_by)

            SELECT c.area_id, c.cuenta_aux, c.nombre, 2, 2, 'sistema'

            FROM cuentas_catalogo c

            LEFT JOIN finanzas_cuenta_perfil_config p

              ON p.area_id = c.area_id

             AND BINARY p.cuenta_aux = BINARY c.cuenta_aux

            WHERE c.area_id = ?

              AND c.activo = 1

              AND p.id IS NULL";

    $stmt = $this->db->prepare($sql);

    if ($stmt === false) {

      return 0;

    }

    $stmt->bind_param('i', $areaId);

    $stmt->execute();

    $affected = (int)$stmt->affected_rows;

    $stmt->close();

    return $affected;

  }



  public function listMatrixByArea(int $areaId): array

  {

    $this->ensureSchema();

    if ($areaId <= 0) {

      return [];

    }



    $sql = "SELECT

              c.id AS catalogo_id,

              c.cuenta_mayor,

              c.cuenta_aux,

              c.nombre AS nombre_catalogo,

              p.id AS perfil_id,

              p.nombre AS nombre_perfil,

              p.aplica_niif,

              p.aplica_gerencial,

              p.clasificacion_flujo,

              p.clasificacion_indicador, p.tipo_cuenta, p.categoria_niif, p.categoria_gerencial,

              p.revisada,

              p.reviewed_by,

              p.reviewed_at,

              p.updated_by,

              p.updated_at

            FROM cuentas_catalogo c

            LEFT JOIN finanzas_cuenta_perfil_config p

              ON p.area_id = c.area_id

             AND BINARY p.cuenta_aux = BINARY c.cuenta_aux

            WHERE c.area_id = ?

              AND c.activo = 1

            ORDER BY c.cuenta_mayor ASC, c.cuenta_aux ASC, c.id ASC";

    $stmt = $this->db->prepare($sql);

    if ($stmt === false) {

      return [];

    }

    $stmt->bind_param('i', $areaId);

    $stmt->execute();

    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    $stmt->close();



    $out = [];

    foreach ($rows as $row) {

      $aux = substr(preg_replace('/\D+/', '', (string)($row['cuenta_aux'] ?? '')) ?? '', 0, 20);

      if ($aux === '') {

        continue;

      }

      $niif = $this->normalizeFlag((int)($row['aplica_niif'] ?? 2));

      $gerencial = $this->normalizeFlag((int)($row['aplica_gerencial'] ?? 2));

      $nombreCatalogo = trim((string)($row['nombre_catalogo'] ?? ''));

      $nombrePerfil = trim((string)($row['nombre_perfil'] ?? ''));

      $nombre = $nombrePerfil !== '' ? $nombrePerfil : $nombreCatalogo;

      $flujo = $this->normalizeFlowClass((string)($row['clasificacion_flujo'] ?? ''));

      $indicador = $this->normalizeIndicatorClass((string)($row['clasificacion_indicador'] ?? ''));

      if ($flujo === '') {

        $flujo = $this->defaultFlowClass($aux);

      }

      if ($indicador === '') {

        $indicador = $this->defaultIndicatorClass($aux);

      }

      $pending = ((int)($row['perfil_id'] ?? 0) <= 0) || $niif === 2 || $gerencial === 2;



      $out[] = [

        'catalogo_id' => (int)($row['catalogo_id'] ?? 0),

        'cuenta_mayor' => substr(preg_replace('/\D+/', '', (string)($row['cuenta_mayor'] ?? '')) ?? '', 0, 4),

        'cuenta_aux' => $aux,

        'nombre' => $nombre,

        'nombre_catalogo' => $nombreCatalogo,

        'aplica_niif' => $niif,

        'aplica_gerencial' => $gerencial,

        'clasificacion_flujo' => $flujo,

        'clasificacion_indicador' => $indicador,

        'tipo_cuenta'=>(string)($row['tipo_cuenta']??''),
        'categoria_niif'=>$this->normalizeIndicatorClass((string)($row['categoria_niif']??'')) ?: $indicador,

        'categoria_gerencial'=>$this->normalizeIndicatorClass((string)($row['categoria_gerencial']??'')) ?: $indicador,

        'revisada' => ((int)($row['revisada'] ?? 0)) === 1,

        'reviewed_by' => trim((string)($row['reviewed_by'] ?? '')),

        'reviewed_at' => trim((string)($row['reviewed_at'] ?? '')),

        'pendiente' => $pending,

        'updated_by' => trim((string)($row['updated_by'] ?? '')),

        'updated_at' => trim((string)($row['updated_at'] ?? '')),

      ];

    }



    return $out;

  }



  public function upsertMapping(

    int $areaId,

    string $cuentaAux,

    string $nombre,

    int $aplicaNiif,

    int $aplicaGerencial,

    string $clasificacionFlujo = '',

    string $clasificacionIndicador = '',

    bool $revisada = false,

    string $updatedBy = 'usuario',

    ?string $categoriaNiif = null, ?string $categoriaGerencial = null, ?string $tipoCuenta = null

  ): bool {

    $this->ensureSchema();

    if ($areaId <= 0) {

      return false;

    }



    $aux = substr(preg_replace('/\D+/', '', $cuentaAux) ?? '', 0, 20);

    if ($aux === '') {

      return false;

    }

    $name = substr(trim($nombre), 0, 180);

    $niif = $this->normalizeFlag($aplicaNiif);

    $gerencial = $this->normalizeFlag($aplicaGerencial);

    $flujo = $this->normalizeFlowClass($clasificacionFlujo);

    $indicador = $this->normalizeIndicatorClass($clasificacionIndicador);

    if ($flujo === '') {

      $flujo = $this->defaultFlowClass($aux);

    }

    if ($indicador === '') {

      $indicador = $this->defaultIndicatorClass($aux);

    }

    $reviewed = $revisada ? 1 : 0;

    $safeUpdatedBy = substr(trim($updatedBy), 0, 80);

    if ($safeUpdatedBy === '') {

      $safeUpdatedBy = 'usuario';

    }



    $stmt = $this->db->prepare(

      "INSERT INTO finanzas_cuenta_perfil_config

        (area_id, cuenta_aux, nombre, aplica_niif, aplica_gerencial, clasificacion_flujo, clasificacion_indicador, categoria_niif, categoria_gerencial, tipo_cuenta, revisada, reviewed_by, reviewed_at, updated_by)

       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, IF(? = 1, CURRENT_TIMESTAMP, NULL), ?)

       ON DUPLICATE KEY UPDATE

         nombre = IF(VALUES(nombre) <> '', VALUES(nombre), nombre),

         aplica_niif = VALUES(aplica_niif),

         aplica_gerencial = VALUES(aplica_gerencial),

         clasificacion_flujo = VALUES(clasificacion_flujo),

         clasificacion_indicador = VALUES(clasificacion_indicador),

         categoria_niif = COALESCE(VALUES(categoria_niif), categoria_niif),

         categoria_gerencial = COALESCE(VALUES(categoria_gerencial), categoria_gerencial),

         tipo_cuenta = COALESCE(VALUES(tipo_cuenta), tipo_cuenta),
         revisada = VALUES(revisada),

         reviewed_by = IF(VALUES(revisada) = 1, VALUES(updated_by), ''),

         reviewed_at = IF(VALUES(revisada) = 1, CURRENT_TIMESTAMP, NULL),

         updated_by = VALUES(updated_by),

         updated_at = CURRENT_TIMESTAMP"

    );

    if ($stmt === false) {

      return false;

    }

    $categoriaNiif=$categoriaNiif===null?null:($this->normalizeIndicatorClass($categoriaNiif) ?: $indicador);

    $categoriaGerencial=$categoriaGerencial===null?null:($this->normalizeIndicatorClass($categoriaGerencial) ?: $indicador);

    if($tipoCuenta!==null&&!in_array($tipoCuenta,['DETALLE','PADRE',''],true))throw new \InvalidArgumentException('Tipo de cuenta inválido.');
    $tipoCuenta=$tipoCuenta===''?null:$tipoCuenta;
    $reviewedBy = $reviewed === 1 ? $safeUpdatedBy : '';

    $stmt->bind_param('issiisssssisis', $areaId, $aux, $name, $niif, $gerencial, $flujo, $indicador, $categoriaNiif, $categoriaGerencial, $tipoCuenta, $reviewed, $reviewedBy, $reviewed, $safeUpdatedBy);

    $ok = $stmt->execute();

    $stmt->close();

    return $ok;

  }



  public function pendingCountByArea(int $areaId): int

  {

    $this->ensureSchema();

    if ($areaId <= 0) {

      return 0;

    }



    $sql = "SELECT COUNT(*) AS total

            FROM cuentas_catalogo c

            LEFT JOIN finanzas_cuenta_perfil_config p

              ON p.area_id = c.area_id

             AND BINARY p.cuenta_aux = BINARY c.cuenta_aux

            WHERE c.area_id = ?

              AND c.activo = 1

              AND (

                p.id IS NULL

                OR p.aplica_niif = 2

                OR p.aplica_gerencial = 2

              )";

    $stmt = $this->db->prepare($sql);

    if ($stmt === false) {

      return 0;

    }

    $stmt->bind_param('i', $areaId);

    $stmt->execute();

    $row = $stmt->get_result()->fetch_assoc();

    $stmt->close();

    return (int)($row['total'] ?? 0);

  }



  private function normalizeFlag(int $value): int

  {

    if ($value === 0 || $value === 1 || $value === 2) {

      return $value;

    }

    return 2;

  }



  private function normalizeFlowClass(string $value): string

  {

    $v = strtolower(trim($value));

    $map = [

      'ope' => 'OPE',

      'operacion' => 'OPE',

      'operación' => 'OPE',

      'inv' => 'INV',

      'inversion' => 'INV',

      'inversión' => 'INV',

      'fin' => 'FIN',

      'financiacion' => 'FIN',

      'financiación' => 'FIN',

      'na' => 'NA',

      '' => '',

    ];

    return $map[$v] ?? '';

  }



  private function normalizeIndicatorClass(string $value): string

  {

    $v = strtoupper(trim($value));

    $allowed = ['AC', 'ANC', 'PC', 'PNC', 'PAT', 'FIN', 'ING_OP', 'ING_NO_OP', 'GASTO_OP', 'GASTO_NO_OP', 'NA'];

    return in_array($v, $allowed, true) ? $v : '';

  }



  private function defaultFlowClass(string $aux): string

  {

    $p1 = substr($aux, 0, 1);

    $p2 = substr($aux, 0, 2);

    if (in_array($p2, ['15', '16', '17', '18', '19'], true)) return 'INV';

    if (in_array($p2, ['25', '26', '27', '28', '29'], true) || $p1 === '3') return 'FIN';

    return 'OPE';

  }



  private function defaultIndicatorClass(string $aux): string

  {

    $p1 = substr($aux, 0, 1);

    $p2 = substr($aux, 0, 2);

    if (in_array($p2, ['11', '12', '13', '14'], true)) return 'AC';

    if (in_array($p2, ['15', '16', '17', '18', '19'], true)) return 'ANC';

    if (in_array($p2, ['21', '22', '23', '24', '25', '28'], true)) return 'PC';

    if (in_array($p2, ['25', '26', '27', '28', '29'], true)) return 'PNC';

    if ($p1 === '3') return 'PAT';

    if ($p2 === '41') return 'ING_OP';

    if ($p2 === '42') return 'ING_NO_OP';

    if ($p2 === '53') return 'GASTO_NO_OP';

    if ($p1 === '5' || $p1 === '6') return 'GASTO_OP';

    return 'NA';

  }



  private function ensureColumn(string $columnName, string $ddl): void

  {

    $safe = $this->db->real_escape_string($columnName);

    $result = $this->db->query("SHOW COLUMNS FROM finanzas_cuenta_perfil_config LIKE '{$safe}'");

    if ($result instanceof \mysqli_result && $result->num_rows > 0) {

      $result->close();

      return;

    }

    if ($result instanceof \mysqli_result) {

      $result->close();

    }

    $this->db->query($ddl);

  }

}

