<?php
declare(strict_types=1);
namespace App\Services;

/** Supuestos de negocio para interpretar la serie, sin imponer tarifas ni contratos. */
final class IncomeForecastAcademy
{
    public static function account(string $code,string $name):array
    {
        $key=match($code){
            '41301003','41559513'=>'administration',
            '41550505'=>'rent','41550506'=>'sales',
            '41559501'=>'management_commission','41559502'=>'brokerage','41559503'=>'sales_commission',
            '41559504'=>'titles','41559506'=>'valuation','41559507'=>'additional','41559511'=>'cleaning',
            '42100501'=>'breach','42100502','42101001'=>'interest','42100503'=>'returns',
            '42106001'=>'sanctions','42359505'=>'assembly','42505001'=>'recoveries',
            '42553501'=>'disability','42950501'=>'miscellaneous','42958101'=>'rounding',default=>'other',
        };
        $lessons=[
            'administration'=>['Servicios de administración efectivamente contratados.','Contratos vigentes, unidades administradas, tarifa y meses de prestación.','Unidades activas × tarifa mensual × meses efectivos; separa reajustes, altas y retiros.','Distingue el honorario propio de recursos recibidos para terceros y de comisiones contabilizadas en otra cuenta.'],
            'rent'=>['Cánones que corresponden a la empresa como ingreso propio.','Contrato, inmueble, canon, aniversario de reajuste, ocupación y períodos de vacancia.','Canon mensual por inmueble × meses ocupados; aplica el reajuste desde su fecha contractual.','No incluyas el canon del propietario como ingreso propio si la empresa actúa como intermediaria; evita duplicar administración y comisiones.'],
            'sales'=>['Venta de edificaciones reconocida como ingreso propio.','Inventario, promesas y contratos, precio, calendario y criterio de reconocimiento aprobado.','Unidades cuya venta se prevé reconocer en el mes × precio reconocido.','No confundir anticipo o recaudo con reconocimiento del ingreso; una venta extraordinaria no es automáticamente recurrente.'],
            'management_commission'=>['Comisión propia por administración de inmuebles.','Contratos, base comisionable, tarifa pactada y meses de vigencia.','Base comisionable del mes × comisión pactada / 100; suma contratos sin duplicarlos.','Si la base es la facturación 13802001, documenta qué parte es comisionable. No sumes toda la facturación como ingreso de comisión.'],
            'brokerage'=>['Comisión por negocios de arrendamiento sin administración posterior.','Negocio, inmueble o cliente, honorario pactado, fundamento y mes previsto.','Suma de la comisión propia de cada negocio previsto o concretado, una sola vez, en su mes. Alternativa: escenario anual conservador sustentado en históricos.','No es comisión de venta ni comisión recurrente de administración. Actualiza el mismo negocio al concretarlo; excluye cancelados y evita duplicarlo como nuevo ingreso.'],
            'sales_commission'=>['Comisiones propias por venta de inmuebles de terceros.','Contratos de intermediación, valor de venta, comisión y fecha de causación.','Ventas previstas × valor medio de venta × comisión / 100.','El precio total del inmueble de un tercero no es la comisión de la empresa. La meta exige volumen de cierres y cartera de oportunidades.'],
            'titles'=>['Estudios de títulos y documentos prestados.','Solicitudes, alcance, tarifa por estudio y capacidad de atención.','Estudios del mes × tarifa por estudio, separando clases de servicio.','Distingue honorario propio, IVA según corresponda y gastos pagados por cuenta del cliente.'],
            'valuation'=>['Servicios de avalúo facturables.','Órdenes, tipo de avalúo, tarifa, perito y fecha de entrega.','Avalúos del mes por categoría × tarifa de cada categoría.','No uses el valor comercial del inmueble como importe del ingreso; revisa capacidad y costo de subcontratación por separado.'],
            'additional'=>['Servicios adicionales identificados por contrato.','Catálogo del servicio, clientes, alcance, tarifa y período.','Cantidad de servicios o clientes × tarifa aplicable por mes.','Una fila conceptual por servicio; excluye actividades ya presupuestadas en administración, aseo u otra cuenta.'],
            'cleaning'=>['Servicios de aseo prestados a clientes.','Contratos, jornadas o unidades, tarifa y meses de prestación.','Jornadas, unidades o contratos activos × tarifa del mes.','La facturación propia es ingreso; salarios, insumos y contratistas son costos que se presupuestan por separado.'],
            'breach'=>['Importes por incumplimiento cuya procedencia se pueda sustentar.','Contrato, cláusula, caso, evaluación jurídica y criterio contable.','Casos sustentados × importe reconocible por caso, en el mes previsto.','No asegures ingresos por sanciones futuras ni uses tendencias como sustituto de un derecho exigible. Explica la incertidumbre.'],
            'interest'=>['Intereses reconocibles conforme a cada obligación.','Capital, tasa efectiva o nominal, periodicidad, plazo y condición de cobro.','Capital sujeto a intereses × tasa del período, ajustando días y amortizaciones según contrato.','Convierte correctamente tasas efectivas: tasa mensual = (1 + tasa efectiva anual)^(1/12) − 1. No apliques una tasa anual completa cada mes ni inventes una tasa legal.'],
            'returns'=>['Rendimientos de inversiones y depósitos de la empresa.','Producto, saldo proyectado, tasa y calendario de liquidación.','Saldo invertido × tasa del período; contempla entradas, retiros y vencimientos.','La tasa puede variar. No confundas recuperación del capital invertido con rendimiento ni presupuestes recursos de terceros como propios.'],
            'sanctions'=>['Sanciones por cheques devueltos sustentadas en casos y condiciones aplicables.','Cheque, devolución, obligación, soporte y evaluación de procedencia.','Casos con sustento × importe aplicable por caso, sin asumir ocurrencias.','No es un ingreso ordinario garantizado; una serie con muchos ceros requiere análisis por casos, no crecimiento automático.'],
            'assembly'=>['Honorarios por asistencia o apoyo a asambleas.','Convocatorias, contratos, entidades, tarifa y calendario.','Asambleas previstas por mes × honorario por evento.','Concentra el presupuesto en meses de eventos; no distribuyas en doce meses un servicio puntual sin justificarlo.'],
            'recoveries'=>['Recuperaciones de gastos u otros valores identificables.','Origen, tercero, saldo recuperable, soporte y calendario.','Valor recuperable sustentado por caso en el mes previsto de reconocimiento.','No presupuestes el cobro de una cuenta por cobrar ya reconocida como un ingreso nuevo. Distingue recuperación contable de recaudo.'],
            'disability'=>['Recuperaciones reconocibles por incapacidades.','Casos, entidades responsables, solicitud y valor susceptible de reconocimiento.','Días reconocibles × base diaria × proporción aplicable según el caso validado.','No supongas incapacidades futuras para completar la meta. Evita duplicar un menor gasto de nómina y un ingreso por el mismo reconocimiento.'],
            'miscellaneous'=>['Otros aprovechamientos expresamente identificados.','Origen, contraparte, motivo, soporte e importe.','Suma de conceptos identificados en sus meses previstos.','No uses esta cuenta como bolsa para completar la meta ni como ajuste del balance. Explica ingresos no recurrentes.'],
            'rounding'=>['Diferencias pequeñas de redondeo de operaciones reales.','Regla de redondeo y volumen histórico de operaciones.','Referencia histórica de diferencias de redondeo, revisada por mes.','No es una palanca de crecimiento comercial ni una cuenta para cuadrar diferencias; puede presupuestarse cero explícitamente.'],
            'other'=>['Ingreso propio correspondiente a '.$name.'.','Contrato o soporte, actividad, clientes, tarifa, volumen y calendario.','Volumen facturable × tarifa del período, conciliado con el histórico de esta cuenta.','Valida recurrencia, reconocimiento y ausencia de duplicación antes de adoptar un pronóstico.'],
        ];
        return array_combine(['scope','support','formula','control'],$lessons[$key]);
    }
}
