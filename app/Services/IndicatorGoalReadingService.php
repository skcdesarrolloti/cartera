<?php
declare(strict_types=1);
namespace App\Services;

/** Orientación de lectura, no asigna ni guarda objetivos. El plan vigente prevalece. */
final class IndicatorGoalReadingService
{
  public static function describe(string $code,string $unit=''): array
  {
    $code=strtoupper($code);
    $rows=[
      'PESO_GASTOS_FINANCIEROS_PCT'=>['max','Menor es mejor: gastos financieros y gravamen / ingresos totales.','Controlar intereses, comisiones y costos bancarios, y revisar transacciones que generan gravamen. Fortalecer ingresos propios sostenibles; no basta con aumentar ingresos extraordinarios para reducir el porcentaje.'],
      'APALANCAMIENTO'=>['max','Menor es mejor: controlar o reducir pasivo / patrimonio.','Reducir obligaciones mediante pagos sostenibles o fortalecer patrimonio con utilidades retenidas o aportes reales. No aumentar deuda ni reducir patrimonio para llegar al límite.'],
      'INDICE_ENDEUDAMIENTO'=>['max','Menor es mejor: controlar pasivo / activo.','Reducir pasivos o fortalecer activos propios con financiación sostenible. Aumentar activos comprados con nueva deuda no asegura una mejora.'],
      'ENDEUDAMIENTO_TOTAL'=>['max','Menor es mejor: controlar pasivo / activo.','Reducir pasivos y evaluar cómo se financian los activos. Revisar la fórmula y la naturaleza de las obligaciones.'],
      'COBERTURA_INTERESES'=>['min','Mayor es mejor: EBITDA / intereses.','Mejorar EBITDA operativo y/o reducir el costo de intereses mediante deuda y tasas sostenibles. No basta con endeudarse para disponer de caja.'],
      'RAZON_CORRIENTE'=>['min','Mayor es mejor hasta cubrir las necesidades; una cifra alta exige revisar calidad.','Fortalecer activos corrientes realizables o reducir pasivos corrientes. Cobrar cartera cambia su composición hacia efectivo; no aumenta por sí solo el activo corriente total. Separar recursos de terceros.'],
      'DIAS_CARTERA'=>['max','Menor es mejor: reducir días de recuperación.','Reducir la cartera de arrendatarios mediante recaudos y controlar vencimientos. Comparar solo con la facturación de esos contratos. Un aumento de facturación puede bajar la razón sin recuperar deudas antiguas. Los seguros se evalúan en caja.'],
      'ROTACION_CARTERA_DIAS'=>['min','Mayor rotación es mejor cuando la unidad es veces.','Relacionar facturación de arrendatarios con la cartera promedio de esos contratos. Confirmar unidad: días y veces tienen direcciones opuestas.'],
      'ROTACION_CARTERA'=>['min','Mayor rotación es mejor cuando la unidad es veces.','Mejorar recaudo de arrendatarios; verificar mora, antigüedad y correspondencia con la facturación usada.'],
      'DIAS_PROVEEDORES'=>['review','No hay una dirección universal: depende de plazos acordados.','Pagar dentro de los vencimientos negociados. Aumentar días por mora perjudica al proveedor; reducirlos agotando caja también puede ser inadecuado. El analista debe definir mínimo, máximo o banda en el módulo existente.'],
      'ROTACION_ACTIVOS'=>['min','Mayor es mejor: ingresos / activos promedio.','Mejorar ingresos sostenibles y uso de activos; no vender activos necesarios solo para subir el cociente.'],
      'EFECTIVIDAD_RECAUDO_PCT'=>['min','Mayor es mejor: recaudo / facturación.','Recaudar oportunamente y revisar la facturación del mismo universo; no reducir facturación artificialmente para cumplir.'],
      'COBERTURA_RECAUDO_CARTERA_PCT'=>['min','Mayor es mejor: recaudo / cartera promedio.','Mejorar recuperación y calidad de cartera. Esta fuente operativa está separada de la cartera propia contable.'],
      'SALDO_CARTERA_SOBRE_FACTURACION_PCT'=>['max','Menor es mejor: cartera promedio / facturación acumulada.','Reducir saldos vencidos y mantener facturación sustentada. Distinguir crecimiento comercial de recaudo efectivo.'],
    ];
    foreach(['CAPITAL_TRABAJO','CAPITAL_TRABAJO_VALOR','C_CAPITAL_TRABAJO']as$c)$rows[$c]=['min','Mínimo de respaldo: activo corriente − pasivo corriente.','Fortalecer liquidez propia y administrar vencimientos. Aumentar activos con igual deuda corriente no mejora esta diferencia.'];
    foreach(['MARGEN_BRUTO','MARGEN_NETO','MARGEN_UTILIDAD_NETA','MARGEN_OPERACIONAL','MARGEN_EBITDA']as$c)$rows[$c]=['min','Mayor margen es mejor: resultado / ingresos del mismo período.','Mejorar precios, mezcla y eficiencia para que el resultado crezca más que los ingresos. Reducir ingresos para subir el porcentaje puede destruir valor.'];
    foreach(['ROE','RETORNO_PATRIMONIO','ROA','ROI','ROI_INV','ROIC','ROCE','RETORNO_CAPITAL_INVERTIDO']as$c)$rows[$c]=['min','Mayor retorno es mejor con capital positivo y riesgo controlado.','Mejorar el resultado generado por el capital o activo promedio. No reducir patrimonio, aumentar deuda ni descapitalizar para aparentar una mejora. Comparar el mismo intervalo; un retorno parcial no equivale a uno anual.'];
    foreach(['NOPAT','C_NOPAT','FLUJO_CAJA_OPERATIVO']as$c)$rows[$c]=['min','Mayor generación propia es mejor, con soporte y sostenibilidad.','Mejorar operación, márgenes y recuperación de recursos; revisar los componentes de la fórmula. Más deuda o dinero de terceros no es generación operativa propia.'];
    [$type,$meaning,$actions]=$rows[$code]??['review','Requiere definir el criterio con el analista.','Consultar la fórmula y sus fuentes antes de asignar una dirección; no se inventa un rango.'];
    if(in_array($code,['ROTACION_CARTERA','ROTACION_CARTERA_DIAS'],true)&&in_array(strtolower($unit),['dias','días'],true))[$type,$meaning,$actions]=$rows['DIAS_CARTERA'];
    return ['type'=>$type,'meaning'=>$meaning,'actions'=>$actions,'warning'=>'Cumplir el límite no obliga a igualarlo. Las acciones son operativas; nunca ajustes contables para alcanzar un indicador.'];
  }
}
