<?php
/** Ayudas de presentación; no intervienen en los cálculos. */
$financeDefinitions=[
  'Ke'=>'Costo de los recursos propios: rentabilidad que exigirían los accionistas por el riesgo asumido.',
  'Rf'=>'Tasa libre de riesgo de referencia, en la moneda y plazo del análisis; su origen debe validarse.',
  'Rm'=>'Rentabilidad esperada del mercado de referencia; no es el ingreso ni la rentabilidad de la empresa.',
  'Kd'=>'Costo anual de financiarse con deuda, antes del efecto fiscal sobre los intereses.',
  'T'=>'Efecto fiscal supuesto en el modelo; no certifica la tarifa aplicable ni la deducibilidad de intereses.',
  'Beta U'=>'Sensibilidad al riesgo de mercado del negocio, sin incorporar el efecto de su endeudamiento.',
  'Beta L'=>'Sensibilidad al riesgo de mercado de los accionistas, incorporando el efecto del endeudamiento.',
  'D'=>'Deuda financiera identificada para el modelo. Aquí se toma el grupo 21, no todo el pasivo.',
  'E'=>'Patrimonio: recursos propios registrados en las cuentas de clase 3 del Balance.',
  'Wd'=>'Peso de la deuda en la financiación: D dividido entre D + E.',
  'We'=>'Peso del patrimonio en la financiación: E dividido entre D + E.',
  'WACC'=>'Costo promedio ponderado del capital: combina el costo de la deuda y el de los recursos propios.',
  'CAPM'=>'Modelo que estima la rentabilidad exigida a los recursos propios a partir del riesgo de mercado.',
  'Prima de mercado'=>'Diferencia Rm − Rf: rentabilidad adicional esperada del mercado sobre la tasa libre de riesgo.',
  'Primas'=>'Compensaciones adicionales por riesgos identificados; deben justificarse para no contar un riesgo dos veces.',
  'Prima país'=>'Compensación adicional supuesta por el riesgo del país.',
  'Prima tamaño'=>'Compensación adicional supuesta por riesgos asociados al tamaño de la empresa.',
  'Prima específica'=>'Compensación adicional por riesgos particulares de la empresa, sustentados por el analista.',
  'NOPAT'=>'Utilidad operativa después de impuestos y antes de los efectos de la financiación.',
  'Capital invertido'=>'Recursos destinados a la operación que se utilizan como base para medir la rentabilidad económica.',
  'ROIC'=>'Rentabilidad del capital invertido: NOPAT dividido entre capital invertido.',
  'EVA'=>'Valor económico agregado: NOPAT menos el cargo por utilizar capital, calculado con el WACC.',
  'VPN'=>'Valor presente neto: valor de los flujos futuros descontados menos la inversión inicial.',
  'TIR'=>'Tasa interna de retorno: tasa que hace el VPN igual a cero; puede no ser única.',
  'EA'=>'Tasa efectiva anual: expresa el efecto de la capitalización de intereses durante un año.',
  'IBR'=>'Indicador Bancario de Referencia: tasa interbancaria de corto plazo para pesos colombianos.',
  'COP'=>'Pesos colombianos, moneda en la que se expresan los importes del ejercicio.',
  'CAPEX'=>'Desembolsos de inversión en activos de largo plazo, distintos de los gastos corrientes.',
  'CFADS'=>'Caja disponible para atender deuda después de operación, impuestos, capital de trabajo e inversión según la base definida. Excluye dinero recibido en préstamos.',
  'DSCR'=>'Cobertura del servicio de deuda: CFADS dividido entre pagos de capital, intereses y cargos incluidos del mismo período.',
  'FCFF'=>'Flujo de caja libre para todos los financiadores de la empresa, antes del servicio de deuda; se descuenta con un WACC compatible.',
  'FCFE'=>'Flujo de caja disponible para los accionistas después de los efectos de financiación; se descuenta con un Ke compatible.',
];
$financeDefinition=static function(string $key)use($financeDefinitions,$h):string{
  return isset($financeDefinitions[$key])?'<div class="source fw-normal mt-1 finance-definition">'.$h($financeDefinitions[$key]).'</div>':'';
};
