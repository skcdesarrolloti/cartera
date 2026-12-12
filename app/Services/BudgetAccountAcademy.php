<?php
declare(strict_types=1);
namespace App\Services;

/** Explica las decisiones presupuestales; no modifica importes ni acredita aprobaciones. */
final class BudgetAccountAcademy
{
    public const REVIEWED = '2026-12-03';

    public static function accountingRules(): array
    {
        $url='https://cancilleria.gov.co/sites/default/files/Normograma/docs/ley_0043_1990.htm';
        return [
            ['title'=>'Ley 43 de 1990 · artículo 2','text'=>'Describe actividades contables como organización, revisión y control de contabilidades, certificaciones, dictámenes y asesorías conexas. El contrato debe precisar cuáles incluye: el nombre asesoría contable no determina todos los entregables.','url'=>$url],
            ['title'=>'Ley 43 de 1990 · artículo 46','text'=>'Los honorarios atienden capacidad técnica y científica, importancia y circunstancias del servicio, mediante acuerdo previo por escrito entre contador y usuario. No fija un porcentaje único obligatorio ni un aumento anual automático; conserva el acuerdo y documenta el ajuste proyectado.','url'=>$url],
            ['title'=>'Ley 43 de 1990 · artículo 37','text'=>'Establece principios como integridad, objetividad, independencia, responsabilidad, confidencialidad y competencia profesional. Delimita responsabilidades y preserva la independencia; contratar asesoría contable no incluye automáticamente revisoría fiscal.','url'=>$url],
        ];
    }

    public static function isBoard(string $code,string $name): bool
    {
        return $code==='51100505'||preg_match('/JUNTA\s+DIRECTIVA/iu',$name)===1;
    }

    public static function isLegalAdvice(string $code,string $name): bool
    {
        return $code==='51102505'||preg_match('/ASESOR[IÍ]A\s+JUR[IÍ]DICA/iu',$name)===1;
    }

    public static function legalAdviceRules(): array
    {
        return [
            ['title'=>'Código Civil · artículos 1602 y 1603','text'=>'El contrato celebrado legalmente obliga a sus partes y debe ejecutarse de buena fe. El presupuesto debe corresponder al objeto, vigencia, honorarios y condiciones acordadas; una proyección no sustituye el acuerdo.','url'=>'https://www.cancilleria.gov.co/sites/default/files/Normograma/docs/codigo_civil_pr049.htm'],
            ['title'=>'Ley 1123 de 2007 · artículo 28, numeral 8 · Código Disciplinario del Abogado','text'=>'El abogado debe fijar honorarios equitativos, justificados y proporcionales al servicio, acordar claramente objeto, costos, contraprestación y forma de pago, y expedir recibos al recibir dineros. No establece un porcentaje único para toda asesoría.','url'=>'https://www.cancilleria.gov.co/sites/default/files/Normograma/docs/ley_1123_2007.htm'],
            ['title'=>'Estatuto Tributario · artículos 107 y 771-2','text'=>'La deducción del gasto requiere revisar causalidad, necesidad, proporcionalidad y los soportes exigibles de la operación. El recibo profesional o el presupuesto no reemplaza por sí solo la factura o documento soporte que corresponda.','url'=>'https://normograma.dian.gov.co/dian/compilacion/docs/estatuto_tributario.htm'],
        ];
    }

    public static function methods(): array
    {
        return [
            'monthly'=>[
                'definition'=>'Un valor que se repite cada mes, con un incremento desde el mes elegido.',
                'use'=>'Honorarios mensuales, arriendos o servicios con una tarifa mensual fija.',
                'formula'=>'Antes del ajuste: valor mensual de referencia × participación / 100. Desde el mes del ajuste: referencia × (1 + incremento / 100) × participación / 100. El año suma los meses seleccionados.',
                'fields'=>'Referencia: importe de un mes, no del año. Incremento: variación de esa referencia. Mes de ajuste: primer mes que usa la nueva tarifa. Participación: parte del gasto que asume la empresa.',
                'example'=>'Referencia de $1.000.000, aumento del 10 % desde julio, participación del 100 % y doce meses: enero–junio $1.000.000 por mes; julio–diciembre $1.100.000; total $12.600.000.',
                'scope'=>'Un cambio de tarifa por renglón. Para otros valores o varios cambios, usa renglones con meses separados, evitando superponer el mismo concepto.',
            ],
            'annual'=>[
                'definition'=>'Un único importe para todo el año, distribuido entre los meses que selecciones.',
                'use'=>'Pólizas, matrículas, afiliaciones o suscripciones con un precio anual conocido.',
                'formula'=>'Total anual = referencia anual × (1 + incremento / 100) × participación / 100. Se divide entre los meses seleccionados; el último recibe el ajuste de centavos.',
                'fields'=>'Referencia: valor del año completo. Incremento: ajuste de ese importe anual. Meses: dónde distribuir el total; elegir doce meses no multiplica el importe por doce.',
                'example'=>'Una suscripción de $1.200.000 al año, sin aumento: doce meses de $100.000. Si seleccionas solo marzo, el $1.200.000 completo queda en marzo.',
                'scope'=>'La distribución es una decisión del presupuesto; no acredita un pago ni define por sí sola su tratamiento contable o tributario.',
            ],
            'annual_payment'=>[
                'definition'=>'El importe de todo el año se presupuesta completo en un único mes elegido.',
                'use'=>'SOAT, pólizas, renovaciones, afiliaciones y otros pagos anuales con mes de pago conocido. Está disponible en todos los selectores del editor de cuentas.',
                'formula'=>'Importe del mes elegido = valor anual de referencia × (1 + incremento / 100) × participación / 100, redondeado a centavos. Los otros once meses quedan en cero. No se divide entre doce.',
                'fields'=>'Valor anual: total de la póliza, factura o cotización, no su cuota mensual. Mes de pago: fecha prevista de renovación o pago; por ejemplo abril si el SOAT vence en abril. Incremento: proyección sobre el valor anual. Participación: parte del costo que asume la empresa.',
                'example'=>'SOAT de referencia $1.000.000, incremento 7 %, participación 100 % y pago en abril: abril $1.070.000, los otros once meses $0; total anual $1.070.000. Es un ejemplo de presupuesto, no una tarifa oficial de SOAT.',
                'scope'=>'Una fila por póliza, vehículo u obligación cuando tengan importes o vencimientos diferentes. Este método programa el presupuesto solicitado en el mes de pago; no crea un pago ni un asiento contable. Contabilidad define la causación y el tratamiento de pagos anticipados.',
            ],
            'quantity_monthly'=>[
                'definition'=>'Una cantidad recurrente de unidades, multiplicada por la tarifa de una unidad, cada mes.',
                'use'=>'Líneas telefónicas, licencias por usuario o sesiones presupuestadas por mes.',
                'formula'=>'Base mensual = cantidad por mes × precio unitario. Sobre esa base se aplican incremento desde el mes indicado y participación; el año suma los meses seleccionados.',
                'fields'=>'Cantidad: unidades de cada mes, no acumulado anual. Precio: tarifa de una unidad. Las unidades y el precio se mantienen iguales en el renglón.',
                'example'=>'15 líneas × $70.000 al mes, sin aumento y al 100 %: $1.050.000 mensual y $12.600.000 en doce meses.',
                'scope'=>'Si cambia la cantidad entre meses, crea otro renglón para esos meses. Para junta, usa un renglón por miembro si quieres identificar su remuneración individual.',
            ],
            'quantity_annual'=>[
                'definition'=>'Una cantidad total del año por el precio de una unidad; ese total se distribuye entre los meses seleccionados.',
                'use'=>'Certificados, compras puntuales u honorarios por un número de sesiones previstas para todo el año.',
                'formula'=>'Total anual = cantidad anual × precio unitario × (1 + incremento / 100) × participación / 100. Después se distribuye, sin multiplicar otra vez por doce.',
                'fields'=>'Cantidad: todas las unidades del año de ese renglón. Precio: valor de una unidad. Meses: distribución del total, por partes iguales salvo centavos.',
                'example'=>'30 certificados × $25.000 = $750.000 anuales. En doce meses son $62.500 por mes. Una persona de junta con cuatro sesiones de $250.000 representa $1.000.000 anual.',
                'scope'=>'Si la distribución real de sesiones es desigual, separa renglones por mes o por grupos de meses con igual cantidad; seleccionar meses no indica cuántas sesiones hay en cada uno.',
            ],
            'percentage_monthly'=>[
                'definition'=>'Un porcentaje aplicado a una base de cada mes. La base puede ser fija o venir del presupuesto de ingresos guardado.',
                'use'=>'Comisiones, gravámenes u otros conceptos definidos expresamente sobre ingresos mensuales.',
                'formula'=>'Importe mensual = base del mes × porcentaje / 100 × factor de incremento del mes × participación / 100.',
                'fields'=>'Base manual: el mismo importe mensual en los meses seleccionados. Base vinculada: la cuenta de ingresos elegida o todos los ingresos del mismo año. Incremento: ajusta el resultado; no cambia la tasa base.',
                'example'=>'Base de ingresos de $10.000.000 cada mes × 1 %, sin aumento y al 100 %: $100.000 mensual y $1.200.000 anual. El 1 % es un ejemplo, no una tarifa legal.',
                'scope'=>'Los ingresos vinculados se actualizan al guardar cambios en su presupuesto. Si faltan bases, el importe queda pendiente. El sistema no presupone que una tarifa tributaria aplica a la empresa.',
            ],
            'percentage_annual'=>[
                'definition'=>'Un porcentaje sobre una base del año completo; el resultado anual se distribuye entre los meses seleccionados.',
                'use'=>'Obligaciones o estimaciones definidas sobre una magnitud anual.',
                'formula'=>'Total anual = base anual × porcentaje / 100 × (1 + incremento / 100) × participación / 100. Luego se distribuye entre los meses elegidos.',
                'fields'=>'Base manual: importe del año. Base vinculada: suma de los doce meses de la cuenta de ingresos elegida o de todos los ingresos del año.',
                'example'=>'Base anual de $120.000.000 × 1 %, sin aumento y al 100 %: $1.200.000 anuales; doce meses de $100.000. Es una simulación, no una tarifa legal.',
                'scope'=>'Una base vinculada requiere los doce meses completos, incluso si distribuyes el costo en un solo mes. No se calcula una obligación anual definitiva usando ingresos incompletos.',
            ],
            'depreciation'=>[
                'definition'=>'Distribución del saldo depreciable de un activo durante los meses que le quedan de vida útil.',
                'use'=>'Activos depreciables con costo, depreciación acumulada, residual y vida restante definidos.',
                'formula'=>'Saldo propio = (costo − depreciación acumulada − residual) × participación / 100. Cuota = saldo propio / vida restante en meses. Se limita al saldo disponible y se ajustan los centavos finales.',
                'fields'=>'Costo: base del activo sin terrenos. Acumulada y residual: importes totales antes de aplicar participación. Vida restante: meses pendientes desde el inicio de depreciación indicado. Primer mes: comienzo de este escenario en el año.',
                'example'=>'Costo de $135.000.000, acumulada y residual de $0, vida restante de 120 meses, inicio en enero y participación del 100 %: $1.125.000 mensual y $13.500.000 en el año.',
                'scope'=>'Se usan meses completos. No define vidas útiles legales ni calcula depreciación fiscal o por días. No deprecia antes del inicio ni después de agotar vida o saldo. Si excluyes meses, revisa esa interrupción: no se redistribuyen automáticamente sus cuotas.',
            ],
        ];
    }

    public static function boardRules(): array
    {
        return [
            ['title'=>'Código de Comercio · artículo 187, numeral 4','text'=>'La junta de socios o asamblea elige cuando corresponde y fija las asignaciones de las personas elegidas. Es la regla general para aprobar honorarios; revisa la competencia prevista en los estatutos.','url'=>'https://normograma.sena.edu.co/compilacion/docs/codigo_comercio_pr005.htm'],
            ['title'=>'Código de Comercio · artículo 189','text'=>'La decisión se documenta en un acta aprobada, con convocatoria, asistentes y votos. La firman presidente y secretario. El soporte no es solamente una cifra en Excel.','url'=>'https://normograma.sena.edu.co/compilacion/docs/codigo_comercio_pr005.htm'],
            ['title'=>'Ley 1258 de 2008 · artículos 17, 25 y 45 · sociedades por acciones simplificadas (SAS)','text'=>'En una SAS, la junta directiva existe si está prevista estatutariamente. La organización parte de sus estatutos; lo no regulado sigue la remisión legal. Ser accionista no convierte por sí solo a una persona en miembro de junta.','url'=>'https://jurinfo.jep.gov.co/Normograma/compilacion/docs/ley_1258_2008.htm'],
            ['title'=>'Superintendencia de Sociedades · Oficio 220-174057 de 2014','text'=>'La orientación no establece una tarifa legal única: el órgano competente determina cuantía y condiciones de asistencia y pago. Si la remuneración está fijada en los estatutos, modificarla exige atender la reforma estatutaria. Es doctrina de orientación, no una ley nueva.','url'=>'https://www.supersociedades.gov.co/documents/107391/159040/OFICIO%2B220-174057.pdf/ca28d5a7-b81e-1c31-bc7e-2139b3d447c4'],
            ['title'=>'Ley 222 de 1995 · artículo 23, numeral 7 · conflicto de intereses','text'=>'El administrador debe informar el conflicto y abstenerse salvo autorización expresa de la asamblea o junta de socios, sin perjudicar a la sociedad. En esa autorización se excluye su voto si es socio. Documenta el análisis cuando se decide su propia remuneración.','url'=>'https://jurinfo.jep.gov.co/Normograma/compilacion/docs/ley_0222_1995.htm'],
            ['title'=>'Estatuto Tributario · artículos 107 y 771-2','text'=>'Para deducir el gasto se revisan causalidad, necesidad, proporcionalidad y los soportes exigibles de la operación. El acta no reemplaza la factura o el soporte tributario aplicable al beneficiario. Presupuestar no certifica deducibilidad.','url'=>'https://normograma.dian.gov.co/dian/compilacion/docs/estatuto_tributario.htm'],
            ['title'=>'Ley 222 de 1995 · artículo 21 · modalidad de la reunión','text'=>'Para las decisiones no presenciales o por escrito de los artículos 19 y 20 hay reglas especiales de elaboración, asiento y firma del acta. El modelo de abajo es para asamblea presencial; adapta esas formalidades si cambias de modalidad.','url'=>'https://jurinfo.jep.gov.co/Normograma/compilacion/docs/ley_0222_1995.htm'],
        ];
    }

    public static function boardTemplate(int $year): string
    {
        return str_replace('[AÑO PRESUPUESTADO]',(string)$year,<<<'MODEL'
MODELO DE ACTA · ASAMBLEA PRESENCIAL DE ACCIONISTAS
BORRADOR PARA DILIGENCIAR Y APROBAR · NO CONSTITUYE APROBACIÓN NI ORDEN DE PAGO

Sociedad: [razón social]    NIT: [número]
Acta número: [número]      Lugar y fecha: [ciudad, dirección, día, mes y año]
Reunión: [ordinaria / extraordinaria]    Hora de inicio: [hora]

1. CONVOCATORIA, ASISTENTES Y QUÓRUM
Convocó [persona/cargo], por [medio], el [fecha], conforme al artículo [número] de los estatutos y al régimen aplicable.
Asistentes y representaciones: [nombre del accionista, apoderado si aplica, acciones y votos representados; anexar poderes].
Capital con derecho a voto: [total]. Representado: [número y porcentaje].
Se verificó el quórum para deliberar y la mayoría para decidir según [norma y artículo estatutario].

2. PRESIDENTE, SECRETARIO Y ORDEN DEL DÍA
Se designaron [nombre] como presidente y [nombre] como secretario.
Votación de las designaciones y del orden del día: [a favor, en contra, abstenciones].
Punto a decidir: remuneración de miembros de junta directiva para [AÑO PRESUPUESTADO].

3. ANTECEDENTES Y COMPETENCIA
La junta está prevista en el artículo [número] de los estatutos.
Sus miembros fueron designados por [órgano, acta, fecha y vigencia].
La competencia para fijar los honorarios se sustenta en [artículo estatutario y norma aplicable].
Se revisaron [situación financiera, dedicación, sesiones previstas y comparación de costos].
Si el valor está fijado en los estatutos: [identificar la reforma requerida y su trámite; esta acta no la sustituye automáticamente].

4. CONFLICTOS DE INTERÉS
Declaraciones presentadas: [personas, interés y alcance; o fundamento de que no se identificaron conflictos].
Medidas y, cuando proceda, autorización del máximo órgano social: [información revelada, personas excluidas de la decisión, votos habilitados, votación y justificación de que no se perjudica a la sociedad].

5. PROPUESTA Y DECISIÓN SOBRE HONORARIOS
La asamblea [aprueba / niega / modifica] la siguiente propuesta:
Beneficiarios: [nombre, identificación, principal/suplente, vigencia y soporte de designación].
Esquema elegido: [mensual fijo / por sesión / otro descrito expresamente].
Importe BRUTO por persona: $[valor] COP [por mes / por sesión].
Condición para causarlo: [ejercicio durante el mes / asistencia acreditada / otra condición aprobada].
Sesiones previstas: [cantidad, calendario y alcance presencial o virtual aprobado].
Regla de suplentes: [cuándo participan y cuándo generan remuneración].
Vigencia de la decisión: desde [fecha] hasta [fecha].
Calendario de pago: [mensual / trimestral / otro], sujeto a soportes y retenciones aplicables.
Tope aprobado y regla para sesiones adicionales o cambios: [valor / procedimiento / órgano competente].
Votación del punto: [votos habilitados, a favor, en contra y abstenciones, con exclusiones aplicables].
Si la propuesta no se aprueba, dejar constancia y no registrar este borrador como autorización de pago.

6. ANEXO PRESUPUESTAL Y CONTROL
Una fila por miembro: [nombre | tarifa | unidades/meses | incremento aprobado | meses | total bruto anual | observaciones].
Total bruto mensual, si aplica: $[valor]. Total bruto previsto para [AÑO PRESUPUESTADO]: $[valor].
Cuenta contable: [código y nombre confirmados; referencia del aplicativo: 51100505 · JUNTA DIRECTIVA].
Método usado y fundamento: [mensual / cantidad anual por sesiones / otro].
La periodicidad de pago no vuelve a multiplicar el honorario presupuestado.
Responsable del control y soportes: [nombre/cargo; actas de sesiones, asistencia si aplica, soporte tributario y comprobantes].
Observaciones y asuntos pendientes: [campo libre].

7. APROBACIÓN DEL ACTA Y CIERRE
El acta fue aprobada por [asamblea / personas designadas], con el resultado [detalle], el [fecha].
Hora de cierre: [hora]. Se incorporará al libro correspondiente con sus anexos.

Presidente: [nombre, identificación y firma]
Secretario: [nombre, identificación y firma]
Anexos: [convocatoria, asistentes, poderes, nombramientos, análisis, decisión sobre conflictos y cuadro presupuestal].

NOTA DE ADAPTACIÓN
Este modelo no crea una junta ni reemplaza estatutos, nombramientos o reformas. Para accionista único, junta de socios u otra modalidad de reunión, ajusta órgano, formalidades y firmas aplicables. El presupuesto estima el gasto; el pago exige la decisión y los soportes que correspondan.
MODEL);
    }
}
