<?php

declare(strict_types=1);

/**
 * Configuracion API para actualizar automaticamente:
 * - Rf (%)
 * - Rm (%)
 * - Beta_u
 * - Impuesto (%)
 * - EMBI (%), CDS (%) opcionales
 *
 * Respuesta JSON esperada (ejemplo):
 * {
 *   "rf_pct": 9.35,
 *   "rm_pct": 14.10,
 *   "beta_u": 0.142,
 *   "impuesto_pct": 35,
 *   "embi_pct": 2.10,
 *   "cds_pct": 1.85
 * }
 *
 * Tambien soporta llaves equivalentes:
 * rf, rm, erp_pct, risk_free_rate, market_return, tax_rate, etc.
 */
return [
  // API interna por defecto.
  // Si deseas usar una API externa, reemplaza esta URL.
  'url' => '/api/wacc/supuestos',

  // Token Bearer opcional.
  'token' => '',

  // GET o POST.
  'method' => 'GET',

  // Tiempo maximo de espera.
  'timeout' => 15,

  // Si es true, sincroniza en cada carga (GET) de la pantalla.
  'auto_sync' => true,

  // Si es true, cuando llegue EMBI/CDS por API se recalcula prima pais automaticamente.
  'country_risk_auto_apply' => false,

  // Opciones: promedio | max | embi | cds
  'country_risk_method' => 'promedio',

  // Headers adicionales opcionales.
  'headers' => [
    // 'X-Api-Key: tu-clave',
  ],
];
