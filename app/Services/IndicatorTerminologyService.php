<?php
declare(strict_types=1);
namespace App\Services;

/** Glosario visible. No modifica nombres técnicos, fórmulas, metas ni cifras. */
final class IndicatorTerminologyService
{
  public static function describe(string $code,string $unit=''): array
  {
    $code=strtoupper(trim($code));
    $aliases=['C_NOPAT'=>'NOPAT','ROI_INV'=>'ROI','RETORNO_CAPITAL_INVERTIDO'=>'ROIC','RETORNO_PATRIMONIO'=>'ROE','ENDEUDAMIENTO_TOTAL'=>'INDICE_ENDEUDAMIENTO','CAPITAL_TRABAJO'=>'CAPITAL_TRABAJO_VALOR','C_CAPITAL_TRABAJO'=>'CAPITAL_TRABAJO_VALOR','MARGEN_UTILIDAD_NETA'=>'MARGEN_NETO','ROTACION_CARTERA_DIAS'=>'ROTACION_CARTERA'];
    $code=$aliases[$code]??$code;
    if($code==='ROTACION_CARTERA'&&in_array(strtolower($unit),['dias','días'],true))$code='DIAS_CARTERA';
    $terms=[
      'NOPAT'=>['Utilidad operativa neta después de impuestos','Net Operating Profit After Tax (NOPAT)','Mide el resultado operativo después del impuesto supuesto en la fórmula; no equivale a efectivo disponible.'],
      'EBIT'=>['Resultado antes de intereses e impuestos','Earnings Before Interest and Taxes (EBIT)','Mide el resultado operativo antes del costo financiero y del impuesto.'],
      'EBITDA'=>['Resultado antes de intereses, impuestos, depreciación y amortización','Earnings Before Interest, Taxes, Depreciation and Amortization (EBITDA)','Aproxima la generación operativa antes de esos cargos; no es el flujo de efectivo conciliado.'],
      'ROI'=>['Retorno sobre la inversión','Return on Investment (ROI)','Mide el resultado obtenido por cada peso de inversión promedio del período.'],
      'ROIC'=>['Retorno sobre el capital invertido','Return on Invested Capital (ROIC)','Mide el resultado operativo neto de impuestos por cada peso de capital invertido promedio.'],
      'ROE'=>['Retorno sobre el patrimonio','Return on Equity (ROE)','Mide la utilidad obtenida por cada peso de patrimonio promedio.'],
      'ROA'=>['Retorno sobre los activos','Return on Assets (ROA)','Mide la utilidad generada por cada peso de activos promedio.'],
      'ROCE'=>['Retorno sobre el capital empleado','Return on Capital Employed (ROCE)','Mide el resultado operativo frente al capital empleado promedio.'],
      'CAPITAL_TRABAJO_VALOR'=>['Capital de trabajo neto','Net Working Capital (NWC)','Mide el excedente de activos corrientes sobre pasivos corrientes; no es el saldo disponible en bancos.'],
      'RAZON_CORRIENTE'=>['Razón corriente','Current Ratio','Mide cuántos pesos de activo corriente respaldan cada peso de pasivo corriente.'],
      'PRUEBA_ACIDA'=>['Prueba ácida','Quick Ratio','Mide la cobertura de pasivos corrientes con activos corrientes excluyendo inventarios según la fórmula configurada.'],
      'ROTACION_INVENTARIOS'=>['Rotación de inventarios','Inventory Turnover Ratio','Relaciona el costo del período con el inventario promedio.'],
      'DIAS_INVENTARIO'=>['Días de inventario','Days Inventory Outstanding (DIO)','Estima los días que permanecen los recursos en inventarios antes de su venta.'],
      'CICLO_CAJA'=>['Ciclo de conversión de efectivo','Cash Conversion Cycle (CCC)','Combina días de cartera e inventario y descuenta días de proveedores.'],
      'FLUJO_CAJA_OPERATIVO'=>['Flujo de caja operativo — aproximación','Operating Cash Flow (OCF) — income-and-expense proxy','Aproxima generación operativa desde ingresos y gastos; requiere conciliación para identificar cobros y pagos reales.'],
      'APALANCAMIENTO'=>['Apalancamiento: pasivo total sobre patrimonio','Total Liabilities-to-Equity Ratio','Mide las obligaciones totales por cada peso de patrimonio; incluye pasivos con terceros, no solo créditos bancarios.'],
      'INDICE_ENDEUDAMIENTO'=>['Índice de endeudamiento total','Total Liabilities-to-Assets Ratio','Mide qué porcentaje de los activos está respaldado por obligaciones con terceros.'],
      'COBERTURA_INTERESES'=>['Cobertura de intereses con EBITDA','EBITDA-to-Interest Expense Ratio','Mide cuántas veces el EBITDA cubre los intereses; no incluye amortización del capital de los créditos.'],
      'PESO_GASTOS_FINANCIEROS_PCT'=>['Impacto de la carga financiera','Financial Expense-to-Revenue Ratio — including transaction tax','Mide cuánto de cada $100 de ingresos totales corresponde a intereses, gastos bancarios, comisiones y gravamen.'],
      'MARGEN_BRUTO'=>['Margen de utilidad bruta','Gross Profit Margin','Mide cuánto de cada $100 de ingresos queda como utilidad bruta según los costos configurados.'],
      'MARGEN_NETO'=>['Margen de utilidad neta','Net Profit Margin','Mide cuánto de cada $100 de ingresos queda como utilidad neta.'],
      'MARGEN_OPERACIONAL'=>['Margen de utilidad operacional','Operating Profit Margin','Mide cuánto de cada $100 de ingresos operativos queda como resultado operacional.'],
      'MARGEN_EBITDA'=>['Margen EBITDA','EBITDA Margin — Earnings Before Interest, Taxes, Depreciation and Amortization','Mide cuánto EBITDA genera cada $100 de ingresos de la base configurada.'],
      'ROTACION_ACTIVOS'=>['Rotación de activos','Asset Turnover Ratio','Mide los ingresos generados por cada peso de activos promedio.'],
      'ROTACION_CARTERA'=>['Rotación de cartera de arrendatarios','Receivables Turnover Ratio','Relaciona la facturación acumulada de arrendatarios con su cartera promedio de la 13802001.'],
      'DIAS_CARTERA'=>['Días de cartera de arrendatarios','Days Sales Outstanding (DSO)','Relaciona la cartera promedio de arrendatarios (13802001) con su facturación acumulada y los días calendario del período. No mide la antigüedad exacta de cada factura.'],
      'DIAS_PROVEEDORES'=>['Días de pago a proveedores','Days Payable Outstanding (DPO)','Estima el plazo de pago según cuentas por pagar y gastos configurados; debe contrastarse con los vencimientos pactados.'],
      'EFECTIVIDAD_RECAUDO_PCT'=>['Efectividad del recaudo sobre facturación','Collections-to-Billings Ratio','Mide el recaudo como porcentaje de la facturación de la fuente operativa.'],
      'COBERTURA_RECAUDO_CARTERA_PCT'=>['Cobertura del recaudo sobre cartera','Collections-to-Average-Receivables Ratio','Mide el recaudo acumulado frente a la cartera promedio administrada.'],
      'SALDO_CARTERA_SOBRE_FACTURACION_PCT'=>['Cartera promedio sobre facturación acumulada','Average Receivables-to-Billings Ratio','Mide el peso de la cartera promedio frente a la facturación acumulada de la fuente operativa.'],
    ];
    [$spanish,$english,$measures]=$terms[$code]??[$code,'English term pending documentation','Consulta la fórmula y la lectura académica de este indicador.'];
    return ['spanish'=>$spanish,'english'=>$english,'measures'=>$measures];
  }
}
