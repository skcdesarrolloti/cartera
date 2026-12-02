<?php

declare(strict_types=1);

namespace App\Repositories;

use mysqli;
use Throwable;

final class WaccCapmRepository
{
  public function __construct(private mysqli $db) {}

  public function ensureSchema(): void
  {
    $this->db->query(
      "CREATE TABLE IF NOT EXISTS finanzas_wacc_supuestos (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        area_id INT UNSIGNED NOT NULL,
        anio SMALLINT NOT NULL,
        rf_pct DECIMAL(10,6) NOT NULL DEFAULT 9.140000,
        rm_pct DECIMAL(10,6) NOT NULL DEFAULT 14.000000,
        beta_u DECIMAL(12,6) NOT NULL DEFAULT 0.135000,
        beta_fuente_nombre VARCHAR(180) NOT NULL DEFAULT 'Damodaran - Betas by Sector | Sector base: Real Estate (Operations & Services)',
        beta_fuente_url VARCHAR(500) NOT NULL DEFAULT 'https://pages.stern.nyu.edu/~adamodar/New_Home_Page/datafile/Betas.html',
        beta_fuente_fecha DATE NULL,
        impuesto_pct DECIMAL(10,6) NOT NULL DEFAULT 35.000000,
        deuda_valor DECIMAL(18,2) NOT NULL DEFAULT 0.00,
        patrimonio_valor DECIMAL(18,2) NOT NULL DEFAULT 0.00,
        kd_manual_pct DECIMAL(10,6) NOT NULL DEFAULT 14.135123,
        vu_valor DECIMAL(18,2) NOT NULL DEFAULT 0.00,
        usar_balance_estados TINYINT(1) NOT NULL DEFAULT 1,
        usar_saldo_creditos TINYINT(1) NOT NULL DEFAULT 1,
        notas VARCHAR(500) NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uq_wacc_supuestos_area_anio (area_id, anio),
        KEY idx_wacc_supuestos_area (area_id),
        KEY idx_wacc_supuestos_anio (anio)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );
    $this->ensureSupuestosColumns();

    $this->db->query(
      "CREATE TABLE IF NOT EXISTS finanzas_wacc_creditos (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        area_id INT UNSIGNED NOT NULL,
        anio SMALLINT NOT NULL,
        codigo_credito VARCHAR(40) NOT NULL,
        entidad VARCHAR(120) NOT NULL DEFAULT '',
        producto VARCHAR(120) NOT NULL DEFAULT '',
        fecha_inicio DATE NULL,
        fecha_fin DATE NULL,
        saldo_inicial DECIMAL(18,2) NOT NULL DEFAULT 0.00,
        saldo_actual DECIMAL(18,2) NOT NULL DEFAULT 0.00,
        cuota_mensual DECIMAL(18,2) NOT NULL DEFAULT 0.00,
        tasa_efectiva_anual_pct DECIMAL(10,6) NOT NULL DEFAULT 0.000000,
        fuente_documento VARCHAR(120) NOT NULL DEFAULT '',
        observaciones VARCHAR(255) NOT NULL DEFAULT '',
        activo TINYINT(1) NOT NULL DEFAULT 1,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        KEY idx_wacc_creditos_area_anio (area_id, anio),
        KEY idx_wacc_creditos_codigo (codigo_credito),
        KEY idx_wacc_creditos_activo (activo)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );

    $this->db->query(
      "CREATE TABLE IF NOT EXISTS finanzas_wacc_fuente_api (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        area_id INT UNSIGNED NOT NULL DEFAULT 0,
        anio SMALLINT NOT NULL,
        rf_pct DECIMAL(10,6) NOT NULL DEFAULT 9.140000,
        rm_pct DECIMAL(10,6) NOT NULL DEFAULT 14.000000,
        beta_u DECIMAL(12,6) NOT NULL DEFAULT 0.135000,
        impuesto_pct DECIMAL(10,6) NOT NULL DEFAULT 35.000000,
        embi_pct DECIMAL(10,6) NOT NULL DEFAULT 0.000000,
        cds_pct DECIMAL(10,6) NOT NULL DEFAULT 0.000000,
        embi_fuente VARCHAR(160) NOT NULL DEFAULT '',
        cds_fuente VARCHAR(160) NOT NULL DEFAULT '',
        embi_updated_at DATETIME NULL,
        cds_updated_at DATETIME NULL,
        fuente VARCHAR(120) NOT NULL DEFAULT 'manual',
        activo TINYINT(1) NOT NULL DEFAULT 1,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uq_wacc_fuente_api_area_anio (area_id, anio),
        KEY idx_wacc_fuente_api_lookup (area_id, anio, activo)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );
    $this->ensureApiSourceColumns();

    $this->db->query(
      "CREATE TABLE IF NOT EXISTS finanzas_wacc_metricas_mensual (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        area_id INT UNSIGNED NOT NULL,
        anio SMALLINT NOT NULL,
        mes TINYINT UNSIGNED NOT NULL,
        rf_pct DECIMAL(10,6) NULL,
        rm_pct DECIMAL(10,6) NULL,
        market_premium_pct DECIMAL(10,6) NULL,
        beta_u DECIMAL(12,6) NULL,
        beta_l DECIMAL(12,6) NULL,
        beta_aplicado DECIMAL(12,6) NULL,
        ke_primas_pct DECIMAL(10,6) NULL,
        ke_capm_pct DECIMAL(10,6) NULL,
        kd_pre_tax_pct DECIMAL(10,6) NULL,
        tir_pct DECIMAL(10,6) NULL,
        wacc_pct DECIMAL(10,6) NULL,
        impacto_escudo_wacc_pp DECIMAL(10,6) NULL,
        wd_pct DECIMAL(10,6) NULL,
        we_pct DECIMAL(10,6) NULL,
        de_ratio DECIMAL(12,6) NULL,
        deuda_valor_cop DECIMAL(18,2) NULL,
        patrimonio_valor_cop DECIMAL(18,2) NULL,
        saldo_creditos_cop DECIMAL(18,2) NULL,
        roa_pct DECIMAL(10,6) NULL,
        spread_roa_wacc_pp DECIMAL(10,6) NULL,
        spread_tir_wacc_pp DECIMAL(10,6) NULL,
        eva_cop DECIMAL(18,2) NULL,
        ahorro_fiscal_cop DECIMAL(18,2) NULL,
        risk_count INT NOT NULL DEFAULT 0,
        decision_estado VARCHAR(40) NOT NULL DEFAULT 'sin_dato',
        fuente VARCHAR(160) NOT NULL DEFAULT 'automatico_modulo_wacc',
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uq_wacc_metricas_mensual (area_id, anio, mes),
        KEY idx_wacc_metricas_mensual_area (area_id, anio, mes)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );
    $this->ensureMetricasMensualColumns();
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
      "SELECT DISTINCT y.anio
       FROM (
         SELECT anio FROM finanzas_wacc_supuestos WHERE area_id = ?
         UNION
         SELECT anio FROM finanzas_wacc_creditos WHERE area_id = ?
       ) y
       ORDER BY y.anio DESC"
    );
    if ($stmt === false) {
      return [];
    }
    $stmt->bind_param('ii', $areaId, $areaId);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    return array_values(array_map(static fn(array $row): int => (int)($row['anio'] ?? 0), $rows));
  }

  /**
   * @return array<string,mixed>|null
   */
  public function getSupuestos(int $areaId, int $anio): ?array
  {
    $this->ensureSchema();
    if ($areaId <= 0 || $anio <= 0) {
      return null;
    }

    $row = null;
    try {
      $stmt = $this->db->prepare(
        "SELECT area_id, anio, rf_pct, rm_pct, beta_u, beta_fuente_nombre, beta_fuente_url, beta_fuente_fecha,
                prima_pais_pct, prima_tamano_pct, prima_especifica_pct,
                beta_tipo_negocio, beta_tipo_activo, impuesto_pct, deuda_valor, patrimonio_valor,
                kd_manual_pct, vu_valor, inversion_inicial, flujos_proyecto_text, nopat_anual, capital_invertido,
                sens_rf_pp, sens_mrp_pp, sens_beta, sens_kd_pp, sens_deuda_pp,
                meta_spread_2026_pp, meta_spread_2027_pp, meta_spread_2028_pp,
                meta_wacc_delta_2026_pp, meta_wacc_delta_2027_pp, meta_wacc_delta_2028_pp,
                meta_kd_delta_2026_pp, meta_kd_delta_2027_pp, meta_kd_delta_2028_pp,
                meta_eva_2026_cop, meta_eva_2027_cop, meta_eva_2028_cop,
                meta_deuda_min_pct, meta_deuda_max_pct,
                usar_balance_estados, usar_saldo_creditos, notas, updated_at
         FROM finanzas_wacc_supuestos
         WHERE area_id = ? AND anio = ?
         LIMIT 1"
      );
      if ($stmt !== false) {
        $stmt->bind_param('ii', $areaId, $anio);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
      }
    } catch (Throwable $e) {
      $row = null;
    }

    if (!is_array($row)) {
      try {
        $stmt = $this->db->prepare(
          "SELECT area_id, anio, rf_pct, rm_pct, beta_u,
                  prima_pais_pct, prima_tamano_pct, prima_especifica_pct,
                  beta_tipo_negocio, beta_tipo_activo, impuesto_pct, deuda_valor, patrimonio_valor,
                  kd_manual_pct, vu_valor, inversion_inicial, flujos_proyecto_text, nopat_anual, capital_invertido,
                  sens_rf_pp, sens_mrp_pp, sens_beta, sens_kd_pp, sens_deuda_pp,
                  meta_spread_2026_pp, meta_spread_2027_pp, meta_spread_2028_pp,
                  meta_wacc_delta_2026_pp, meta_wacc_delta_2027_pp, meta_wacc_delta_2028_pp,
                  meta_kd_delta_2026_pp, meta_kd_delta_2027_pp, meta_kd_delta_2028_pp,
                  meta_eva_2026_cop, meta_eva_2027_cop, meta_eva_2028_cop,
                  meta_deuda_min_pct, meta_deuda_max_pct,
                  usar_balance_estados, usar_saldo_creditos, notas, updated_at
           FROM finanzas_wacc_supuestos
           WHERE area_id = ? AND anio = ?
           LIMIT 1"
        );
        if ($stmt === false) {
          return null;
        }
        $stmt->bind_param('ii', $areaId, $anio);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
      } catch (Throwable $e) {
        return null;
      }
    }
    if (!is_array($row)) {
      return null;
    }

    return [
      'area_id' => (int)($row['area_id'] ?? 0),
      'anio' => (int)($row['anio'] ?? 0),
      'rf_pct' => (float)($row['rf_pct'] ?? 0.0),
      'rm_pct' => (float)($row['rm_pct'] ?? 0.0),
      'beta_u' => (float)($row['beta_u'] ?? 0.0),
      'beta_fuente_nombre' => trim((string)($row['beta_fuente_nombre'] ?? 'Damodaran - Betas by Sector | Sector base: Real Estate (Operations & Services)')),
      'beta_fuente_url' => trim((string)($row['beta_fuente_url'] ?? 'https://pages.stern.nyu.edu/~adamodar/New_Home_Page/datafile/Betas.html')),
      'beta_fuente_fecha' => trim((string)($row['beta_fuente_fecha'] ?? '')),
      'prima_pais_pct' => (float)($row['prima_pais_pct'] ?? 0.0),
      'prima_tamano_pct' => (float)($row['prima_tamano_pct'] ?? 0.0),
      'prima_especifica_pct' => (float)($row['prima_especifica_pct'] ?? 0.0),
      'beta_tipo_negocio' => (float)($row['beta_tipo_negocio'] ?? 0.0),
      'beta_tipo_activo' => (float)($row['beta_tipo_activo'] ?? 0.0),
      'impuesto_pct' => (float)($row['impuesto_pct'] ?? 0.0),
      'deuda_valor' => (float)($row['deuda_valor'] ?? 0.0),
      'patrimonio_valor' => (float)($row['patrimonio_valor'] ?? 0.0),
      'kd_manual_pct' => (float)($row['kd_manual_pct'] ?? 0.0),
      'vu_valor' => (float)($row['vu_valor'] ?? 0.0),
      'inversion_inicial' => (float)($row['inversion_inicial'] ?? 0.0),
      'flujos_proyecto_text' => trim((string)($row['flujos_proyecto_text'] ?? '')),
      'nopat_anual' => (float)($row['nopat_anual'] ?? 0.0),
      'capital_invertido' => (float)($row['capital_invertido'] ?? 0.0),
      'sens_rf_pp' => (float)($row['sens_rf_pp'] ?? 1.0),
      'sens_mrp_pp' => (float)($row['sens_mrp_pp'] ?? 1.0),
      'sens_beta' => (float)($row['sens_beta'] ?? 0.1),
      'sens_kd_pp' => (float)($row['sens_kd_pp'] ?? 1.0),
      'sens_deuda_pp' => (float)($row['sens_deuda_pp'] ?? 5.0),
      'meta_spread_2026_pp' => (float)($row['meta_spread_2026_pp'] ?? 0.0),
      'meta_spread_2027_pp' => (float)($row['meta_spread_2027_pp'] ?? 1.0),
      'meta_spread_2028_pp' => (float)($row['meta_spread_2028_pp'] ?? 2.0),
      'meta_wacc_delta_2026_pp' => (float)($row['meta_wacc_delta_2026_pp'] ?? 0.30),
      'meta_wacc_delta_2027_pp' => (float)($row['meta_wacc_delta_2027_pp'] ?? 0.70),
      'meta_wacc_delta_2028_pp' => (float)($row['meta_wacc_delta_2028_pp'] ?? 1.00),
      'meta_kd_delta_2026_pp' => (float)($row['meta_kd_delta_2026_pp'] ?? 0.30),
      'meta_kd_delta_2027_pp' => (float)($row['meta_kd_delta_2027_pp'] ?? 0.70),
      'meta_kd_delta_2028_pp' => (float)($row['meta_kd_delta_2028_pp'] ?? 1.00),
      'meta_eva_2026_cop' => (float)($row['meta_eva_2026_cop'] ?? 0.0),
      'meta_eva_2027_cop' => (float)($row['meta_eva_2027_cop'] ?? 0.0),
      'meta_eva_2028_cop' => (float)($row['meta_eva_2028_cop'] ?? 0.0),
      'meta_deuda_min_pct' => (float)($row['meta_deuda_min_pct'] ?? 30.0),
      'meta_deuda_max_pct' => (float)($row['meta_deuda_max_pct'] ?? 45.0),
      'usar_balance_estados' => (int)($row['usar_balance_estados'] ?? 1),
      'usar_saldo_creditos' => (int)($row['usar_saldo_creditos'] ?? 0),
      'notas' => trim((string)($row['notas'] ?? '')),
      'updated_at' => trim((string)($row['updated_at'] ?? '')),
    ];
  }

  /**
   * @param array<string,mixed> $data
   */
  public function saveSupuestos(int $areaId, int $anio, array $data): void
  {
    $this->ensureSchema();
    if ($areaId <= 0 || $anio <= 0) {
      return;
    }

    $rfPct = (float)($data['rf_pct'] ?? 0.0);
    $rmPct = (float)($data['rm_pct'] ?? 0.0);
    $betaU = (float)($data['beta_u'] ?? 0.0);
    $primaPaisPct = (float)($data['prima_pais_pct'] ?? 0.0);
    $primaTamanoPct = (float)($data['prima_tamano_pct'] ?? 0.0);
    $primaEspecificaPct = (float)($data['prima_especifica_pct'] ?? 0.0);
    $betaTipoNegocio = (float)($data['beta_tipo_negocio'] ?? 0.0);
    $betaTipoActivo = (float)($data['beta_tipo_activo'] ?? 0.0);
    $betaFuenteNombre = trim((string)($data['beta_fuente_nombre'] ?? 'Damodaran - Betas by Sector | Sector base: Real Estate (Operations & Services)'));
    $betaFuenteUrl = trim((string)($data['beta_fuente_url'] ?? 'https://pages.stern.nyu.edu/~adamodar/New_Home_Page/datafile/Betas.html'));
    $betaFuenteFecha = trim((string)($data['beta_fuente_fecha'] ?? ''));
    if ($betaFuenteNombre === '') {
      $betaFuenteNombre = 'Damodaran - Betas by Sector | Sector base: Real Estate (Operations & Services)';
    }
    if ($betaFuenteUrl === '') {
      $betaFuenteUrl = 'https://pages.stern.nyu.edu/~adamodar/New_Home_Page/datafile/Betas.html';
    }
    $impuestoPct = (float)($data['impuesto_pct'] ?? 0.0);
    $deudaValor = (float)($data['deuda_valor'] ?? 0.0);
    $patrimonioValor = (float)($data['patrimonio_valor'] ?? 0.0);
    $kdManualPct = (float)($data['kd_manual_pct'] ?? 0.0);
    $vuValor = (float)($data['vu_valor'] ?? 0.0);
    $inversionInicial = (float)($data['inversion_inicial'] ?? 0.0);
    $flujosProyectoText = trim((string)($data['flujos_proyecto_text'] ?? ''));
    $nopatAnual = (float)($data['nopat_anual'] ?? 0.0);
    $capitalInvertido = (float)($data['capital_invertido'] ?? 0.0);
    $sensRfPp = (float)($data['sens_rf_pp'] ?? 1.0);
    $sensMrpPp = (float)($data['sens_mrp_pp'] ?? 1.0);
    $sensBeta = (float)($data['sens_beta'] ?? 0.1);
    $sensKdPp = (float)($data['sens_kd_pp'] ?? 1.0);
    $sensDeudaPp = (float)($data['sens_deuda_pp'] ?? 5.0);
    $metaSpread2026Pp = (float)($data['meta_spread_2026_pp'] ?? 0.0);
    $metaSpread2027Pp = (float)($data['meta_spread_2027_pp'] ?? 1.0);
    $metaSpread2028Pp = (float)($data['meta_spread_2028_pp'] ?? 2.0);
    $metaWaccDelta2026Pp = (float)($data['meta_wacc_delta_2026_pp'] ?? 0.30);
    $metaWaccDelta2027Pp = (float)($data['meta_wacc_delta_2027_pp'] ?? 0.70);
    $metaWaccDelta2028Pp = (float)($data['meta_wacc_delta_2028_pp'] ?? 1.00);
    $metaKdDelta2026Pp = (float)($data['meta_kd_delta_2026_pp'] ?? 0.30);
    $metaKdDelta2027Pp = (float)($data['meta_kd_delta_2027_pp'] ?? 0.70);
    $metaKdDelta2028Pp = (float)($data['meta_kd_delta_2028_pp'] ?? 1.00);
    $metaEva2026Cop = (float)($data['meta_eva_2026_cop'] ?? 0.0);
    $metaEva2027Cop = (float)($data['meta_eva_2027_cop'] ?? 0.0);
    $metaEva2028Cop = (float)($data['meta_eva_2028_cop'] ?? 0.0);
    $metaDeudaMinPct = (float)($data['meta_deuda_min_pct'] ?? 30.0);
    $metaDeudaMaxPct = (float)($data['meta_deuda_max_pct'] ?? 45.0);
    $usarBalanceEstados = (int)($data['usar_balance_estados'] ?? 1) === 1 ? 1 : 0;
    $usarSaldoCreditos = (int)($data['usar_saldo_creditos'] ?? 0) === 1 ? 1 : 0;
    $notas = trim((string)($data['notas'] ?? ''));

    $stmt = $this->db->prepare(
      "INSERT INTO finanzas_wacc_supuestos
       (area_id, anio, rf_pct, rm_pct, beta_u, prima_pais_pct, prima_tamano_pct, prima_especifica_pct,
        beta_tipo_negocio, beta_tipo_activo, impuesto_pct, deuda_valor, patrimonio_valor,
        kd_manual_pct, vu_valor, inversion_inicial, flujos_proyecto_text, nopat_anual, capital_invertido,
        sens_rf_pp, sens_mrp_pp, sens_beta, sens_kd_pp, sens_deuda_pp,
        meta_spread_2026_pp, meta_spread_2027_pp, meta_spread_2028_pp,
        meta_wacc_delta_2026_pp, meta_wacc_delta_2027_pp, meta_wacc_delta_2028_pp,
        meta_kd_delta_2026_pp, meta_kd_delta_2027_pp, meta_kd_delta_2028_pp,
        meta_eva_2026_cop, meta_eva_2027_cop, meta_eva_2028_cop,
        meta_deuda_min_pct, meta_deuda_max_pct,
        usar_balance_estados, usar_saldo_creditos, notas)
       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
       ON DUPLICATE KEY UPDATE
         rf_pct = VALUES(rf_pct),
         rm_pct = VALUES(rm_pct),
         beta_u = VALUES(beta_u),
         prima_pais_pct = VALUES(prima_pais_pct),
         prima_tamano_pct = VALUES(prima_tamano_pct),
         prima_especifica_pct = VALUES(prima_especifica_pct),
         beta_tipo_negocio = VALUES(beta_tipo_negocio),
         beta_tipo_activo = VALUES(beta_tipo_activo),
         impuesto_pct = VALUES(impuesto_pct),
         deuda_valor = VALUES(deuda_valor),
         patrimonio_valor = VALUES(patrimonio_valor),
         kd_manual_pct = VALUES(kd_manual_pct),
         vu_valor = VALUES(vu_valor),
         inversion_inicial = VALUES(inversion_inicial),
         flujos_proyecto_text = VALUES(flujos_proyecto_text),
         nopat_anual = VALUES(nopat_anual),
         capital_invertido = VALUES(capital_invertido),
         sens_rf_pp = VALUES(sens_rf_pp),
         sens_mrp_pp = VALUES(sens_mrp_pp),
         sens_beta = VALUES(sens_beta),
         sens_kd_pp = VALUES(sens_kd_pp),
         sens_deuda_pp = VALUES(sens_deuda_pp),
         meta_spread_2026_pp = VALUES(meta_spread_2026_pp),
         meta_spread_2027_pp = VALUES(meta_spread_2027_pp),
         meta_spread_2028_pp = VALUES(meta_spread_2028_pp),
         meta_wacc_delta_2026_pp = VALUES(meta_wacc_delta_2026_pp),
         meta_wacc_delta_2027_pp = VALUES(meta_wacc_delta_2027_pp),
         meta_wacc_delta_2028_pp = VALUES(meta_wacc_delta_2028_pp),
         meta_kd_delta_2026_pp = VALUES(meta_kd_delta_2026_pp),
         meta_kd_delta_2027_pp = VALUES(meta_kd_delta_2027_pp),
         meta_kd_delta_2028_pp = VALUES(meta_kd_delta_2028_pp),
         meta_eva_2026_cop = VALUES(meta_eva_2026_cop),
         meta_eva_2027_cop = VALUES(meta_eva_2027_cop),
         meta_eva_2028_cop = VALUES(meta_eva_2028_cop),
         meta_deuda_min_pct = VALUES(meta_deuda_min_pct),
         meta_deuda_max_pct = VALUES(meta_deuda_max_pct),
         usar_balance_estados = VALUES(usar_balance_estados),
         usar_saldo_creditos = VALUES(usar_saldo_creditos),
         notas = VALUES(notas),
         updated_at = CURRENT_TIMESTAMP"
    );
    if ($stmt === false) {
      return;
    }
    $stmt->bind_param(
      'iiddddddddddddddsdddddddddddddddddddddiis',
      $areaId,
      $anio,
      $rfPct,
      $rmPct,
      $betaU,
      $primaPaisPct,
      $primaTamanoPct,
      $primaEspecificaPct,
      $betaTipoNegocio,
      $betaTipoActivo,
      $impuestoPct,
      $deudaValor,
      $patrimonioValor,
      $kdManualPct,
      $vuValor,
      $inversionInicial,
      $flujosProyectoText,
      $nopatAnual,
      $capitalInvertido,
      $sensRfPp,
      $sensMrpPp,
      $sensBeta,
      $sensKdPp,
      $sensDeudaPp,
      $metaSpread2026Pp,
      $metaSpread2027Pp,
      $metaSpread2028Pp,
      $metaWaccDelta2026Pp,
      $metaWaccDelta2027Pp,
      $metaWaccDelta2028Pp,
      $metaKdDelta2026Pp,
      $metaKdDelta2027Pp,
      $metaKdDelta2028Pp,
      $metaEva2026Cop,
      $metaEva2027Cop,
      $metaEva2028Cop,
      $metaDeudaMinPct,
      $metaDeudaMaxPct,
      $usarBalanceEstados,
      $usarSaldoCreditos,
      $notas
    );
    $stmt->execute();
    $stmt->close();

    try {
      $stmtBetaSource = $this->db->prepare(
        "INSERT INTO finanzas_wacc_supuestos
         (area_id, anio, beta_fuente_nombre, beta_fuente_url, beta_fuente_fecha)
         VALUES (?, ?, ?, ?, NULLIF(?, ''))
         ON DUPLICATE KEY UPDATE
           beta_fuente_nombre = VALUES(beta_fuente_nombre),
           beta_fuente_url = VALUES(beta_fuente_url),
           beta_fuente_fecha = VALUES(beta_fuente_fecha),
           updated_at = CURRENT_TIMESTAMP"
      );
      if ($stmtBetaSource === false) {
        return;
      }
      $stmtBetaSource->bind_param(
        'iisss',
        $areaId,
        $anio,
        $betaFuenteNombre,
        $betaFuenteUrl,
        $betaFuenteFecha
      );
      $stmtBetaSource->execute();
      $stmtBetaSource->close();
    } catch (Throwable $e) {
      // Compatibilidad: si este servidor aun no tiene columnas de fuente beta,
      // el guardado principal de supuestos no debe fallar.
    }
  }

  /**
   * @return array<int,array<string,mixed>>
   */
  public function listCreditos(int $areaId, int $anio): array
  {
    $this->ensureSchema();
    if ($areaId <= 0 || $anio <= 0) {
      return [];
    }

    $stmt = $this->db->prepare(
      "SELECT id, area_id, anio, codigo_credito, entidad, producto, fecha_inicio, fecha_fin,
              saldo_inicial, saldo_actual, cuota_mensual, tasa_efectiva_anual_pct,
              fuente_documento, observaciones, updated_at
       FROM finanzas_wacc_creditos
       WHERE area_id = ? AND anio = ? AND activo = 1
       ORDER BY codigo_credito ASC, id ASC"
    );
    if ($stmt === false) {
      return [];
    }
    $stmt->bind_param('ii', $areaId, $anio);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $out = [];
    foreach ($rows as $row) {
      $out[] = [
        'id' => (int)($row['id'] ?? 0),
        'area_id' => (int)($row['area_id'] ?? 0),
        'anio' => (int)($row['anio'] ?? 0),
        'codigo_credito' => trim((string)($row['codigo_credito'] ?? '')),
        'entidad' => trim((string)($row['entidad'] ?? '')),
        'producto' => trim((string)($row['producto'] ?? '')),
        'fecha_inicio' => trim((string)($row['fecha_inicio'] ?? '')),
        'fecha_fin' => trim((string)($row['fecha_fin'] ?? '')),
        'saldo_inicial' => (float)($row['saldo_inicial'] ?? 0.0),
        'saldo_actual' => (float)($row['saldo_actual'] ?? 0.0),
        'cuota_mensual' => (float)($row['cuota_mensual'] ?? 0.0),
        'tasa_efectiva_anual_pct' => (float)($row['tasa_efectiva_anual_pct'] ?? 0.0),
        'fuente_documento' => trim((string)($row['fuente_documento'] ?? '')),
        'observaciones' => trim((string)($row['observaciones'] ?? '')),
        'updated_at' => trim((string)($row['updated_at'] ?? '')),
      ];
    }

    return $out;
  }

  /**
   * @param array<string,mixed> $data
   */
  public function addCredito(int $areaId, int $anio, array $data): int
  {
    $this->ensureSchema();
    if ($areaId <= 0 || $anio <= 0) {
      return 0;
    }

    $codigo = strtoupper(trim((string)($data['codigo_credito'] ?? '')));
    $entidad = trim((string)($data['entidad'] ?? ''));
    $producto = trim((string)($data['producto'] ?? ''));
    $fechaInicio = trim((string)($data['fecha_inicio'] ?? ''));
    $fechaFin = trim((string)($data['fecha_fin'] ?? ''));
    $saldoInicial = (float)($data['saldo_inicial'] ?? 0.0);
    $saldoActual = (float)($data['saldo_actual'] ?? 0.0);
    $cuotaMensual = (float)($data['cuota_mensual'] ?? 0.0);
    $tasaEfectivaAnualPct = (float)($data['tasa_efectiva_anual_pct'] ?? 0.0);
    $fuenteDocumento = trim((string)($data['fuente_documento'] ?? ''));
    $observaciones = trim((string)($data['observaciones'] ?? ''));

    if ($codigo === '') {
      return 0;
    }

    $stmt = $this->db->prepare(
      "INSERT INTO finanzas_wacc_creditos
       (area_id, anio, codigo_credito, entidad, producto, fecha_inicio, fecha_fin,
        saldo_inicial, saldo_actual, cuota_mensual, tasa_efectiva_anual_pct,
        fuente_documento, observaciones, activo)
       VALUES (?, ?, ?, ?, ?, NULLIF(?, ''), NULLIF(?, ''), ?, ?, ?, ?, ?, ?, 1)"
    );
    if ($stmt === false) {
      return 0;
    }
    $stmt->bind_param(
      'iisssssddddss',
      $areaId,
      $anio,
      $codigo,
      $entidad,
      $producto,
      $fechaInicio,
      $fechaFin,
      $saldoInicial,
      $saldoActual,
      $cuotaMensual,
      $tasaEfectivaAnualPct,
      $fuenteDocumento,
      $observaciones
    );
    $stmt->execute();
    $newId = (int)$stmt->insert_id;
    $stmt->close();
    return $newId;
  }

  public function deleteCredito(int $areaId, int $anio, int $id): bool
  {
    $this->ensureSchema();
    if ($areaId <= 0 || $anio <= 0 || $id <= 0) {
      return false;
    }

    $stmt = $this->db->prepare(
      "UPDATE finanzas_wacc_creditos
       SET activo = 0, updated_at = CURRENT_TIMESTAMP
       WHERE id = ? AND area_id = ? AND anio = ?"
    );
    if ($stmt === false) {
      return false;
    }
    $stmt->bind_param('iii', $id, $areaId, $anio);
    $stmt->execute();
    $affected = (int)$stmt->affected_rows;
    $stmt->close();

    return $affected > 0;
  }

  public function latestCreditYear(int $areaId, int $maxYear): ?int
  {
    $this->ensureSchema();
    if ($areaId <= 0 || $maxYear <= 0) {
      return null;
    }

    $stmt = $this->db->prepare(
      "SELECT MAX(anio) AS anio
       FROM finanzas_wacc_creditos
       WHERE area_id = ? AND anio <= ? AND activo = 1"
    );
    if ($stmt === false) {
      return null;
    }
    $stmt->bind_param('ii', $areaId, $maxYear);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!is_array($row)) {
      return null;
    }
    $year = (int)($row['anio'] ?? 0);
    return $year > 0 ? $year : null;
  }

  public function copyCreditosFromYear(int $areaId, int $fromYear, int $toYear): int
  {
    $this->ensureSchema();
    if ($areaId <= 0 || $fromYear <= 0 || $toYear <= 0 || $fromYear === $toYear) {
      return 0;
    }

    $rows = $this->listCreditos($areaId, $fromYear);
    if ($rows === []) {
      return 0;
    }

    $existingRows = $this->listCreditos($areaId, $toYear);
    $existingCodes = [];
    foreach ($existingRows as $row) {
      $code = strtoupper(trim((string)($row['codigo_credito'] ?? '')));
      if ($code !== '') {
        $existingCodes[$code] = true;
      }
    }

    $created = 0;
    foreach ($rows as $row) {
      $code = strtoupper(trim((string)($row['codigo_credito'] ?? '')));
      if ($code === '' || isset($existingCodes[$code])) {
        continue;
      }
      $newId = $this->addCredito($areaId, $toYear, [
        'codigo_credito' => $code,
        'entidad' => (string)($row['entidad'] ?? ''),
        'producto' => (string)($row['producto'] ?? ''),
        'fecha_inicio' => (string)($row['fecha_inicio'] ?? ''),
        'fecha_fin' => (string)($row['fecha_fin'] ?? ''),
        'saldo_inicial' => (float)($row['saldo_inicial'] ?? 0.0),
        'saldo_actual' => (float)($row['saldo_actual'] ?? 0.0),
        'cuota_mensual' => (float)($row['cuota_mensual'] ?? 0.0),
        'tasa_efectiva_anual_pct' => (float)($row['tasa_efectiva_anual_pct'] ?? 0.0),
        'fuente_documento' => (string)($row['fuente_documento'] ?? ''),
        'observaciones' => trim((string)($row['observaciones'] ?? '')) . ' (copiado desde ' . $fromYear . ')',
      ]);
      if ($newId > 0) {
        $created++;
        $existingCodes[$code] = true;
      }
    }

    return $created;
  }

  /**
   * @return array<int,array<string,mixed>>
   */
  public function resumenOtrosIndicadores(int $areaId, int $anio, int $limit = 8): array
  {
    $this->ensureSchema();
    if ($areaId <= 0 || $anio <= 0 || !$this->tableExists('finanzas_otros_indicadores_mensual')) {
      return [];
    }
    $safeLimit = max(1, min(30, $limit));

    $stmt = $this->db->prepare(
      "SELECT indicador,
              SUM(presupuesto) AS presupuesto_anual,
              SUM(resultado) AS resultado_anual
       FROM finanzas_otros_indicadores_mensual
       WHERE area_id = ? AND periodo_anio = ?
       GROUP BY indicador
       ORDER BY ABS(SUM(resultado)) DESC, indicador ASC
       LIMIT $safeLimit"
    );
    if ($stmt === false) {
      return [];
    }
    $stmt->bind_param('ii', $areaId, $anio);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $out = [];
    foreach ($rows as $row) {
      $presupuesto = (float)($row['presupuesto_anual'] ?? 0.0);
      $resultado = (float)($row['resultado_anual'] ?? 0.0);
      $cumplimiento = null;
      if (abs($presupuesto) > 0.000001) {
        $cumplimiento = ($resultado / $presupuesto) * 100.0;
      }
      $out[] = [
        'indicador' => trim((string)($row['indicador'] ?? '')),
        'presupuesto_anual' => $presupuesto,
        'resultado_anual' => $resultado,
        'cumplimiento_pct' => $cumplimiento,
      ];
    }

    return $out;
  }

  public function latestOtrosIndicadoresYear(int $areaId, int $maxYear): ?int
  {
    $this->ensureSchema();
    if ($areaId <= 0 || $maxYear <= 0 || !$this->tableExists('finanzas_otros_indicadores_mensual')) {
      return null;
    }

    $stmt = $this->db->prepare(
      "SELECT MAX(periodo_anio) AS anio
       FROM finanzas_otros_indicadores_mensual
       WHERE area_id = ? AND periodo_anio <= ?"
    );
    if ($stmt === false) {
      return null;
    }
    $stmt->bind_param('ii', $areaId, $maxYear);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!is_array($row)) {
      return null;
    }
    $year = (int)($row['anio'] ?? 0);
    return $year > 0 ? $year : null;
  }

  /**
   * @param array<string,mixed> $data
   */
  public function saveApiSource(int $areaId, int $anio, array $data): void
  {
    $this->ensureSchema();
    if ($anio <= 0) {
      return;
    }

    $normalizedAreaId = $areaId > 0 ? $areaId : 0;
    $rfPct = (float)($data['rf_pct'] ?? 0.0);
    $rmPct = (float)($data['rm_pct'] ?? 0.0);
    $betaU = (float)($data['beta_u'] ?? 0.0);
    $impuestoPct = (float)($data['impuesto_pct'] ?? 0.0);
    $embiPct = (float)($data['embi_pct'] ?? 0.0);
    $cdsPct = (float)($data['cds_pct'] ?? 0.0);
    $embiFuente = trim((string)($data['embi_fuente'] ?? ''));
    $cdsFuente = trim((string)($data['cds_fuente'] ?? ''));
    $embiUpdatedAt = trim((string)($data['embi_updated_at'] ?? ''));
    $cdsUpdatedAt = trim((string)($data['cds_updated_at'] ?? ''));
    $fuente = trim((string)($data['fuente'] ?? 'manual'));
    if ($fuente === '') {
      $fuente = 'manual';
    }

    $stmt = $this->db->prepare(
      "INSERT INTO finanzas_wacc_fuente_api
       (area_id, anio, rf_pct, rm_pct, beta_u, impuesto_pct, embi_pct, cds_pct, embi_fuente, cds_fuente, embi_updated_at, cds_updated_at, fuente, activo)
       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)
       ON DUPLICATE KEY UPDATE
         rf_pct = VALUES(rf_pct),
         rm_pct = VALUES(rm_pct),
         beta_u = VALUES(beta_u),
         impuesto_pct = VALUES(impuesto_pct),
         embi_pct = VALUES(embi_pct),
         cds_pct = VALUES(cds_pct),
         embi_fuente = VALUES(embi_fuente),
         cds_fuente = VALUES(cds_fuente),
         embi_updated_at = VALUES(embi_updated_at),
         cds_updated_at = VALUES(cds_updated_at),
         fuente = VALUES(fuente),
         activo = 1,
         updated_at = CURRENT_TIMESTAMP"
    );
    if ($stmt === false) {
      return;
    }
    $stmt->bind_param(
      'iiddddddsssss',
      $normalizedAreaId,
      $anio,
      $rfPct,
      $rmPct,
      $betaU,
      $impuestoPct,
      $embiPct,
      $cdsPct,
      $embiFuente,
      $cdsFuente,
      $embiUpdatedAt,
      $cdsUpdatedAt,
      $fuente
    );
    $stmt->execute();
    $stmt->close();
  }

  /**
   * @return array<string,mixed>|null
   */
  public function getApiSource(int $areaId, int $anio): ?array
  {
    $this->ensureSchema();
    if ($anio <= 0) {
      return null;
    }

    $exactAreaYear = $this->fetchApiSourceExact($areaId, $anio);
    if ($exactAreaYear !== null) {
      return $exactAreaYear;
    }

    $exactGlobalYear = $this->fetchApiSourceExact(0, $anio);
    if ($exactGlobalYear !== null) {
      return $exactGlobalYear;
    }

    $latestArea = $this->fetchApiSourceLatestAtOrBefore($areaId, $anio);
    if ($latestArea !== null) {
      return $latestArea;
    }

    return $this->fetchApiSourceLatestAtOrBefore(0, $anio);
  }

  /**
   * @param array<string,mixed> $data
   */
  public function upsertMetricasMensual(int $areaId, int $anio, int $mes, array $data): void
  {
    $this->ensureSchema();
    if ($areaId <= 0 || $anio <= 0 || $mes < 1 || $mes > 12) {
      return;
    }

    $rfPct = isset($data['rf_pct']) ? (float)$data['rf_pct'] : null;
    $rmPct = isset($data['rm_pct']) ? (float)$data['rm_pct'] : null;
    $marketPremiumPct = isset($data['market_premium_pct']) ? (float)$data['market_premium_pct'] : null;
    $betaU = isset($data['beta_u']) ? (float)$data['beta_u'] : null;
    $betaL = isset($data['beta_l']) ? (float)$data['beta_l'] : null;
    $betaAplicado = isset($data['beta_aplicado']) ? (float)$data['beta_aplicado'] : null;
    $kePrimasPct = isset($data['ke_primas_pct']) ? (float)$data['ke_primas_pct'] : null;
    $keCapmPct = isset($data['ke_capm_pct']) ? (float)$data['ke_capm_pct'] : null;
    $kdPreTaxPct = isset($data['kd_pre_tax_pct']) ? (float)$data['kd_pre_tax_pct'] : null;
    $tirPct = isset($data['tir_pct']) ? (float)$data['tir_pct'] : null;
    $waccPct = isset($data['wacc_pct']) ? (float)$data['wacc_pct'] : null;
    $impactoEscudoWaccPp = isset($data['impacto_escudo_wacc_pp']) ? (float)$data['impacto_escudo_wacc_pp'] : null;
    $wdPct = isset($data['wd_pct']) ? (float)$data['wd_pct'] : null;
    $wePct = isset($data['we_pct']) ? (float)$data['we_pct'] : null;
    $deRatio = isset($data['de_ratio']) ? (float)$data['de_ratio'] : null;
    $deudaValorCop = isset($data['deuda_valor_cop']) ? (float)$data['deuda_valor_cop'] : null;
    $patrimonioValorCop = isset($data['patrimonio_valor_cop']) ? (float)$data['patrimonio_valor_cop'] : null;
    $saldoCreditosCop = isset($data['saldo_creditos_cop']) ? (float)$data['saldo_creditos_cop'] : null;
    $roaPct = isset($data['roa_pct']) ? (float)$data['roa_pct'] : null;
    $spreadRoaWaccPp = isset($data['spread_roa_wacc_pp']) ? (float)$data['spread_roa_wacc_pp'] : null;
    $spreadTirWaccPp = isset($data['spread_tir_wacc_pp']) ? (float)$data['spread_tir_wacc_pp'] : null;
    $evaCop = isset($data['eva_cop']) ? (float)$data['eva_cop'] : null;
    $ahorroFiscalCop = isset($data['ahorro_fiscal_cop']) ? (float)$data['ahorro_fiscal_cop'] : null;
    $riskCount = max(0, (int)($data['risk_count'] ?? 0));
    $decisionEstado = trim((string)($data['decision_estado'] ?? 'sin_dato'));
    if ($decisionEstado === '') {
      $decisionEstado = 'sin_dato';
    }
    $fuente = trim((string)($data['fuente'] ?? 'automatico_modulo_wacc'));
    if ($fuente === '') {
      $fuente = 'automatico_modulo_wacc';
    }

    $stmt = $this->db->prepare(
      "INSERT INTO finanzas_wacc_metricas_mensual
       (area_id, anio, mes, rf_pct, rm_pct, market_premium_pct, beta_u, beta_l, beta_aplicado,
        ke_primas_pct, ke_capm_pct, kd_pre_tax_pct, tir_pct, wacc_pct, impacto_escudo_wacc_pp,
        wd_pct, we_pct, de_ratio, deuda_valor_cop, patrimonio_valor_cop, saldo_creditos_cop,
        roa_pct, spread_roa_wacc_pp, spread_tir_wacc_pp, eva_cop, ahorro_fiscal_cop,
        risk_count, decision_estado, fuente)
       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
       ON DUPLICATE KEY UPDATE
        rf_pct = VALUES(rf_pct),
        rm_pct = VALUES(rm_pct),
        market_premium_pct = VALUES(market_premium_pct),
        beta_u = VALUES(beta_u),
        beta_l = VALUES(beta_l),
        beta_aplicado = VALUES(beta_aplicado),
        ke_primas_pct = VALUES(ke_primas_pct),
        ke_capm_pct = VALUES(ke_capm_pct),
        kd_pre_tax_pct = VALUES(kd_pre_tax_pct),
        tir_pct = VALUES(tir_pct),
        wacc_pct = VALUES(wacc_pct),
        impacto_escudo_wacc_pp = VALUES(impacto_escudo_wacc_pp),
        wd_pct = VALUES(wd_pct),
        we_pct = VALUES(we_pct),
        de_ratio = VALUES(de_ratio),
        deuda_valor_cop = VALUES(deuda_valor_cop),
        patrimonio_valor_cop = VALUES(patrimonio_valor_cop),
        saldo_creditos_cop = VALUES(saldo_creditos_cop),
        roa_pct = VALUES(roa_pct),
        spread_roa_wacc_pp = VALUES(spread_roa_wacc_pp),
        spread_tir_wacc_pp = VALUES(spread_tir_wacc_pp),
        eva_cop = VALUES(eva_cop),
        ahorro_fiscal_cop = VALUES(ahorro_fiscal_cop),
        risk_count = VALUES(risk_count),
        decision_estado = VALUES(decision_estado),
        fuente = VALUES(fuente),
        updated_at = CURRENT_TIMESTAMP"
    );
    if ($stmt === false) {
      return;
    }
    $stmt->bind_param(
      'iiidddddddddddddddddddddddiss',
      $areaId,
      $anio,
      $mes,
      $rfPct,
      $rmPct,
      $marketPremiumPct,
      $betaU,
      $betaL,
      $betaAplicado,
      $kePrimasPct,
      $keCapmPct,
      $kdPreTaxPct,
      $tirPct,
      $waccPct,
      $impactoEscudoWaccPp,
      $wdPct,
      $wePct,
      $deRatio,
      $deudaValorCop,
      $patrimonioValorCop,
      $saldoCreditosCop,
      $roaPct,
      $spreadRoaWaccPp,
      $spreadTirWaccPp,
      $evaCop,
      $ahorroFiscalCop,
      $riskCount,
      $decisionEstado,
      $fuente
    );
    $stmt->execute();
    $stmt->close();
  }

  /**
   * @return array<int,array<string,mixed>>
   */
  public function listMetricasMensual(int $areaId, int $anio, int $limit = 24): array
  {
    $this->ensureSchema();
    if ($areaId <= 0 || $anio <= 0) {
      return [];
    }
    $safeLimit = max(3, min(60, $limit));
    $stmt = $this->db->prepare(
      "SELECT area_id, anio, mes, rf_pct, rm_pct, market_premium_pct, beta_u, beta_l, beta_aplicado,
              ke_primas_pct, ke_capm_pct, kd_pre_tax_pct, tir_pct, wacc_pct, impacto_escudo_wacc_pp,
              wd_pct, we_pct, de_ratio, deuda_valor_cop, patrimonio_valor_cop, saldo_creditos_cop,
              roa_pct, spread_roa_wacc_pp, spread_tir_wacc_pp, eva_cop, ahorro_fiscal_cop,
              risk_count, decision_estado, fuente, updated_at
       FROM finanzas_wacc_metricas_mensual
       WHERE area_id = ? AND anio = ?
       ORDER BY mes DESC
       LIMIT {$safeLimit}"
    );
    if ($stmt === false) {
      return [];
    }
    $stmt->bind_param('ii', $areaId, $anio);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $out = [];
    foreach ($rows as $row) {
      $out[] = [
        'area_id' => (int)($row['area_id'] ?? 0),
        'anio' => (int)($row['anio'] ?? 0),
        'mes' => (int)($row['mes'] ?? 0),
        'rf_pct' => isset($row['rf_pct']) ? (float)$row['rf_pct'] : null,
        'rm_pct' => isset($row['rm_pct']) ? (float)$row['rm_pct'] : null,
        'market_premium_pct' => isset($row['market_premium_pct']) ? (float)$row['market_premium_pct'] : null,
        'beta_u' => isset($row['beta_u']) ? (float)$row['beta_u'] : null,
        'beta_l' => isset($row['beta_l']) ? (float)$row['beta_l'] : null,
        'beta_aplicado' => isset($row['beta_aplicado']) ? (float)$row['beta_aplicado'] : null,
        'ke_primas_pct' => isset($row['ke_primas_pct']) ? (float)$row['ke_primas_pct'] : null,
        'ke_capm_pct' => isset($row['ke_capm_pct']) ? (float)$row['ke_capm_pct'] : null,
        'kd_pre_tax_pct' => isset($row['kd_pre_tax_pct']) ? (float)$row['kd_pre_tax_pct'] : null,
        'tir_pct' => isset($row['tir_pct']) ? (float)$row['tir_pct'] : null,
        'wacc_pct' => isset($row['wacc_pct']) ? (float)$row['wacc_pct'] : null,
        'impacto_escudo_wacc_pp' => isset($row['impacto_escudo_wacc_pp']) ? (float)$row['impacto_escudo_wacc_pp'] : null,
        'wd_pct' => isset($row['wd_pct']) ? (float)$row['wd_pct'] : null,
        'we_pct' => isset($row['we_pct']) ? (float)$row['we_pct'] : null,
        'de_ratio' => isset($row['de_ratio']) ? (float)$row['de_ratio'] : null,
        'deuda_valor_cop' => isset($row['deuda_valor_cop']) ? (float)$row['deuda_valor_cop'] : null,
        'patrimonio_valor_cop' => isset($row['patrimonio_valor_cop']) ? (float)$row['patrimonio_valor_cop'] : null,
        'saldo_creditos_cop' => isset($row['saldo_creditos_cop']) ? (float)$row['saldo_creditos_cop'] : null,
        'roa_pct' => isset($row['roa_pct']) ? (float)$row['roa_pct'] : null,
        'spread_roa_wacc_pp' => isset($row['spread_roa_wacc_pp']) ? (float)$row['spread_roa_wacc_pp'] : null,
        'spread_tir_wacc_pp' => isset($row['spread_tir_wacc_pp']) ? (float)$row['spread_tir_wacc_pp'] : null,
        'eva_cop' => isset($row['eva_cop']) ? (float)$row['eva_cop'] : null,
        'ahorro_fiscal_cop' => isset($row['ahorro_fiscal_cop']) ? (float)$row['ahorro_fiscal_cop'] : null,
        'risk_count' => (int)($row['risk_count'] ?? 0),
        'decision_estado' => trim((string)($row['decision_estado'] ?? 'sin_dato')),
        'fuente' => trim((string)($row['fuente'] ?? 'automatico_modulo_wacc')),
        'updated_at' => trim((string)($row['updated_at'] ?? '')),
      ];
    }

    return array_reverse($out);
  }

  /**
   * @return array<string,mixed>|null
   */
  private function fetchApiSourceExact(int $areaId, int $anio): ?array
  {
    $normalizedAreaId = $areaId > 0 ? $areaId : 0;
    $stmt = $this->db->prepare(
      "SELECT area_id, anio, rf_pct, rm_pct, beta_u, impuesto_pct, embi_pct, cds_pct, embi_fuente, cds_fuente, embi_updated_at, cds_updated_at, fuente, updated_at
       FROM finanzas_wacc_fuente_api
       WHERE area_id = ? AND anio = ? AND activo = 1
       LIMIT 1"
    );
    if ($stmt === false) {
      return null;
    }
    $stmt->bind_param('ii', $normalizedAreaId, $anio);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!is_array($row)) {
      return null;
    }
    return $this->normalizeApiSourceRow($row);
  }

  /**
   * @return array<string,mixed>|null
   */
  private function fetchApiSourceLatestAtOrBefore(int $areaId, int $anio): ?array
  {
    $normalizedAreaId = $areaId > 0 ? $areaId : 0;
    $stmt = $this->db->prepare(
      "SELECT area_id, anio, rf_pct, rm_pct, beta_u, impuesto_pct, embi_pct, cds_pct, embi_fuente, cds_fuente, embi_updated_at, cds_updated_at, fuente, updated_at
       FROM finanzas_wacc_fuente_api
       WHERE area_id = ? AND anio <= ? AND activo = 1
       ORDER BY anio DESC, updated_at DESC
       LIMIT 1"
    );
    if ($stmt === false) {
      return null;
    }
    $stmt->bind_param('ii', $normalizedAreaId, $anio);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!is_array($row)) {
      return null;
    }
    return $this->normalizeApiSourceRow($row);
  }

  /**
   * @param array<string,mixed> $row
   * @return array<string,mixed>
   */
  private function normalizeApiSourceRow(array $row): array
  {
    return [
      'area_id' => (int)($row['area_id'] ?? 0),
      'anio' => (int)($row['anio'] ?? 0),
      'rf_pct' => (float)($row['rf_pct'] ?? 0.0),
      'rm_pct' => (float)($row['rm_pct'] ?? 0.0),
      'beta_u' => (float)($row['beta_u'] ?? 0.0),
      'impuesto_pct' => (float)($row['impuesto_pct'] ?? 0.0),
      'embi_pct' => (float)($row['embi_pct'] ?? 0.0),
      'cds_pct' => (float)($row['cds_pct'] ?? 0.0),
      'embi_fuente' => trim((string)($row['embi_fuente'] ?? '')),
      'cds_fuente' => trim((string)($row['cds_fuente'] ?? '')),
      'embi_updated_at' => trim((string)($row['embi_updated_at'] ?? '')),
      'cds_updated_at' => trim((string)($row['cds_updated_at'] ?? '')),
      'fuente' => trim((string)($row['fuente'] ?? 'manual')),
      'updated_at' => trim((string)($row['updated_at'] ?? '')),
    ];
  }

  private function ensureApiSourceColumns(): void
  {
    $columns = [
      'embi_pct' => "DECIMAL(10,6) NOT NULL DEFAULT 0.000000 AFTER impuesto_pct",
      'cds_pct' => "DECIMAL(10,6) NOT NULL DEFAULT 0.000000 AFTER embi_pct",
      'embi_fuente' => "VARCHAR(160) NOT NULL DEFAULT '' AFTER cds_pct",
      'cds_fuente' => "VARCHAR(160) NOT NULL DEFAULT '' AFTER embi_fuente",
      'embi_updated_at' => "DATETIME NULL AFTER cds_fuente",
      'cds_updated_at' => "DATETIME NULL AFTER embi_updated_at",
    ];

    foreach ($columns as $name => $ddl) {
      try {
        if ($this->tableHasColumn('finanzas_wacc_fuente_api', $name)) {
          continue;
        }
        $this->db->query("ALTER TABLE finanzas_wacc_fuente_api ADD COLUMN {$name} {$ddl}");
      } catch (Throwable $e) {
        // Ignorar para no romper lectura de modulo.
      }
    }
  }

  private function tableExists(string $tableName): bool
  {
    $escaped = $this->db->real_escape_string($tableName);
    $result = $this->db->query("SHOW TABLES LIKE '{$escaped}'");
    return $result instanceof \mysqli_result && $result->num_rows > 0;
  }

  private function ensureSupuestosColumns(): void
  {
    $columns = [
      'prima_pais_pct' => "DECIMAL(10,6) NOT NULL DEFAULT 0.000000 AFTER beta_u",
      'prima_tamano_pct' => "DECIMAL(10,6) NOT NULL DEFAULT 0.000000 AFTER prima_pais_pct",
      'prima_especifica_pct' => "DECIMAL(10,6) NOT NULL DEFAULT 0.000000 AFTER prima_tamano_pct",
      'beta_tipo_negocio' => "DECIMAL(12,6) NOT NULL DEFAULT 0.000000 AFTER prima_especifica_pct",
      'beta_tipo_activo' => "DECIMAL(12,6) NOT NULL DEFAULT 0.000000 AFTER beta_tipo_negocio",
      'beta_fuente_nombre' => "VARCHAR(180) NOT NULL DEFAULT 'Damodaran - Betas by Sector | Sector base: Real Estate (Operations & Services)' AFTER beta_tipo_activo",
      'beta_fuente_url' => "VARCHAR(500) NOT NULL DEFAULT 'https://pages.stern.nyu.edu/~adamodar/New_Home_Page/datafile/Betas.html' AFTER beta_fuente_nombre",
      'beta_fuente_fecha' => "DATE NULL AFTER beta_fuente_url",
      'inversion_inicial' => "DECIMAL(18,2) NOT NULL DEFAULT 0.00 AFTER vu_valor",
      'flujos_proyecto_text' => "TEXT NULL AFTER inversion_inicial",
      'nopat_anual' => "DECIMAL(18,2) NOT NULL DEFAULT 0.00 AFTER flujos_proyecto_text",
      'capital_invertido' => "DECIMAL(18,2) NOT NULL DEFAULT 0.00 AFTER nopat_anual",
      'sens_rf_pp' => "DECIMAL(10,6) NOT NULL DEFAULT 1.000000 AFTER capital_invertido",
      'sens_mrp_pp' => "DECIMAL(10,6) NOT NULL DEFAULT 1.000000 AFTER sens_rf_pp",
      'sens_beta' => "DECIMAL(12,6) NOT NULL DEFAULT 0.100000 AFTER sens_mrp_pp",
      'sens_kd_pp' => "DECIMAL(10,6) NOT NULL DEFAULT 1.000000 AFTER sens_beta",
      'sens_deuda_pp' => "DECIMAL(10,6) NOT NULL DEFAULT 5.000000 AFTER sens_kd_pp",
      'meta_spread_2026_pp' => "DECIMAL(10,6) NOT NULL DEFAULT 0.000000 AFTER sens_deuda_pp",
      'meta_spread_2027_pp' => "DECIMAL(10,6) NOT NULL DEFAULT 1.000000 AFTER meta_spread_2026_pp",
      'meta_spread_2028_pp' => "DECIMAL(10,6) NOT NULL DEFAULT 2.000000 AFTER meta_spread_2027_pp",
      'meta_wacc_delta_2026_pp' => "DECIMAL(10,6) NOT NULL DEFAULT 0.300000 AFTER meta_spread_2028_pp",
      'meta_wacc_delta_2027_pp' => "DECIMAL(10,6) NOT NULL DEFAULT 0.700000 AFTER meta_wacc_delta_2026_pp",
      'meta_wacc_delta_2028_pp' => "DECIMAL(10,6) NOT NULL DEFAULT 1.000000 AFTER meta_wacc_delta_2027_pp",
      'meta_kd_delta_2026_pp' => "DECIMAL(10,6) NOT NULL DEFAULT 0.300000 AFTER meta_wacc_delta_2028_pp",
      'meta_kd_delta_2027_pp' => "DECIMAL(10,6) NOT NULL DEFAULT 0.700000 AFTER meta_kd_delta_2026_pp",
      'meta_kd_delta_2028_pp' => "DECIMAL(10,6) NOT NULL DEFAULT 1.000000 AFTER meta_kd_delta_2027_pp",
      'meta_eva_2026_cop' => "DECIMAL(18,2) NOT NULL DEFAULT 0.00 AFTER meta_kd_delta_2028_pp",
      'meta_eva_2027_cop' => "DECIMAL(18,2) NOT NULL DEFAULT 0.00 AFTER meta_eva_2026_cop",
      'meta_eva_2028_cop' => "DECIMAL(18,2) NOT NULL DEFAULT 0.00 AFTER meta_eva_2027_cop",
      'meta_deuda_min_pct' => "DECIMAL(10,6) NOT NULL DEFAULT 30.000000 AFTER meta_eva_2028_cop",
      'meta_deuda_max_pct' => "DECIMAL(10,6) NOT NULL DEFAULT 45.000000 AFTER meta_deuda_min_pct",
      'usar_balance_estados' => "TINYINT(1) NOT NULL DEFAULT 1 AFTER meta_deuda_max_pct",
    ];

    foreach ($columns as $name => $ddl) {
      try {
        if ($this->tableHasColumn('finanzas_wacc_supuestos', $name)) {
          continue;
        }
        $this->db->query("ALTER TABLE finanzas_wacc_supuestos ADD COLUMN {$name} {$ddl}");
      } catch (Throwable $e) {
        // Si no hay permisos de ALTER o hay diferencias de esquema,
        // no detenemos el modulo.
      }
    }
  }

  private function ensureMetricasMensualColumns(): void
  {
    $columns = [
      'market_premium_pct' => "DECIMAL(10,6) NULL AFTER rm_pct",
      'ke_primas_pct' => "DECIMAL(10,6) NULL AFTER beta_aplicado",
      'tir_pct' => "DECIMAL(10,6) NULL AFTER kd_pre_tax_pct",
      'impacto_escudo_wacc_pp' => "DECIMAL(10,6) NULL AFTER wacc_pct",
      'deuda_valor_cop' => "DECIMAL(18,2) NULL AFTER de_ratio",
      'patrimonio_valor_cop' => "DECIMAL(18,2) NULL AFTER deuda_valor_cop",
      'saldo_creditos_cop' => "DECIMAL(18,2) NULL AFTER patrimonio_valor_cop",
      'ahorro_fiscal_cop' => "DECIMAL(18,2) NULL AFTER eva_cop",
    ];

    foreach ($columns as $name => $ddl) {
      try {
        if ($this->tableHasColumn('finanzas_wacc_metricas_mensual', $name)) {
          continue;
        }
        $this->db->query("ALTER TABLE finanzas_wacc_metricas_mensual ADD COLUMN {$name} {$ddl}");
      } catch (Throwable $e) {
        // No detenemos el modulo si falla alter.
      }
    }
  }

  private function tableHasColumn(string $tableName, string $columnName): bool
  {
    $tableEsc = $this->db->real_escape_string($tableName);
    $columnEsc = $this->db->real_escape_string($columnName);
    $result = $this->db->query("SHOW COLUMNS FROM {$tableEsc} LIKE '{$columnEsc}'");
    return $result instanceof \mysqli_result && $result->num_rows > 0;
  }
}
