<?php

declare(strict_types=1);

namespace App\Services;

/** Guía del motor presupuestal ordinario; las tasas efectivas pertenecen a cada versión. */
final class PayrollComponentAcademy
{
    public const REVIEWED = '2026-12-03';

    public static function all(array $plan = []): array
    {
        $cst = 'https://cancilleria.gov.co/normograma/compilacion/docs/codigo_sustantivo_trabajo.htm';
        $sps = 'https://www.vue.gov.co/tramites-y-consultas/orientacion-empleadores-liquidacion-aportes-al-sps';
        $et = 'https://normograma.dian.gov.co/dian/compilacion/docs/estatuto_tributario.htm';
        $dian = 'https://normograma.dian.gov.co/dian/compilacion/docs/oficio_dian_7196_2025.htm';
        $ley50 = 'https://jurinfo.jep.gov.co/Normograma/Compilacion/docs/ley_0050_1990.htm';
        $aux = 'https://jurinfo.jep.gov.co/Normograma/Compilacion/docs/ley_0001_1963.htm';
        $row = static fn(string $base, string $formula, string $conditions, string $timing, array $sources): array => compact('base', 'formula', 'conditions', 'timing', 'sources');
        $exemption = 'La exoneración se configura por funcionario tras verificar al empleador (ET 114-1). Solo salud patronal, SENA e ICBF pueden quedar en cero por esta condición. Se compara la remuneración salarial del mes con menos de 10 SMMLV; no se incluye el pago genuinamente no salarial (DIAN 7196/2025). Si la condición está pendiente, el aporte queda pendiente. Las comisiones futuras obligan a revisar el umbral.';
        $contributionTiming = 'Se presupuesta en el mes de trabajo. El pago por PILA tiene su propio vencimiento; esta tabla no genera la planilla ni traslada el gasto al mes del pago.';
        $guides = [
            'salario' => $row('Asignación mensual ordinaria y días presupuestados de vínculo, con máximo de 30 días.',
                'Asignación = salario del año anterior × (1 + aumento / 100), o salario directo. Si la base coincide con el salario mínimo anterior, se usa el incremento del mínimo en lugar del individual; los demás conservan su porcentaje. No confundir incremento del mínimo con IPC. El auxilio tiene otra base y otro incremento. En modo bases + incrementos los parámetros se redondean al peso. Salario del mes = asignación × días / 30. El aumento se aplica una sola vez al copiar meses.',
                'El porcentaje de aumento es individual; la ley no fija un mismo aumento para todos los salarios superiores al mínimo. Verifica contrato y SMMLV del año. Un salario inferior al mínimo genera revisión de jornada y modalidad. Sin asignación o aumento definido no se inventa un importe.',
                'Gasto del mes; pagar por quincenas no duplica el salario mensual.', ['CST, arts. 127, 132, 134 y 148' => $cst]),
            'extras' => $row('Importe salarial adicional manual del mes más el sobresueldo de arriendos aplicado por funcionario.',
                'Sobresueldo de arriendos = cánones de nuevas ocupaciones asignados al consultor en el mes × porcentaje anual del consultor / 100. Se agrega una sola vez al adicional manual y al salario causado; integra IBC y base de parafiscales y prestaciones del escenario. El porcentaje se diligencia en Reparto de ocupaciones por asesor y se vincula con el funcionario de nómina.',
                'Aquí se pueden presupuestar sobresueldos y retroactivos salariales del mes. No se calculan horas extras automáticamente. El nombre del pago no elimina su naturaleza salarial. Si incluye horas extras o trabajo en descanso obligatorio, ajusta la base de vacaciones para excluirlos. Los retroactivos de períodos anteriores requieren revisar sus aportes por período.',
                'Registrar solo el adicional previsto en este mes; al copiar, las novedades se limpian por defecto.', ['CST, arts. 127 y 192' => $cst]),
            'transporte' => $row('Auxilio mensual del año y días con derecho al auxilio.',
                'Automático: auxilio × días / 30 si asignación + adicionales salariales no supera 2 SMMLV. Opciones: no aplica o valor manual del mes.',
                'Verifica desplazamiento y condiciones de trabajo; el modo automático supone días con derecho. No se suma al IBC ni a parafiscales o vacaciones; sí a la base de prima y cesantías. Conectividad solo cuando proceda por la modalidad y norma aplicable, sin duplicar transporte. No extrapolar el valor de 2026 a 2027.',
                'Presupuesto mensual proporcional. Vacaciones, ausencias o transporte suministrado por el empleador requieren revisar el derecho antes de usar automático.', ['Ley 1/1963, art. 7' => $aux, 'Decreto de auxilio de 2026, referencia histórica' => 'https://cancilleria.gov.co/normograma/compilacion/docs/decreto_1470_2025.htm']),
            'no_salarial' => $row('Pagos del mes que cumplen las condiciones para no constituir salario.',
                'Se suman al devengado y al costo. Exceso para IBC = máximo(0, no salarial − 40 % × (salarial + no salarial)). IBC incluye ese exceso.',
                'No basta denominar un pago como no salarial: documenta su naturaleza y, cuando corresponda, el acuerdo. El 40 % limita la exclusión del IBC; no convierte automáticamente el exceso en salario para prestaciones. No registres aquí dotación, provisiones o auxilio legal de transporte, que tienen componentes separados.',
                'Importe del mes; por defecto no se replica como novedad al copiar.', ['CST, art. 128' => $cst, 'UGPP, orientación del IBC' => $sps]),
            'comisiones' => $row('Remuneración variable que se conectará con el presupuesto de ingresos.',
                'Vacío = comisión pendiente; cero = sin comisión; un importe informado se suma al salarial y recalcula IBC, aportes, auxilio, prestaciones, descuentos y costo del mes.',
                'Las comisiones retributivas son salariales. El cálculo incluye el valor conocido en los umbrales de transporte, dotación y exoneración. Si están pendientes, los costos visibles son parciales y el costo completo queda pendiente. Las bases manuales deben revisarse para incluirlas. Para liquidación definitiva de salario variable se requieren los promedios legales.',
                'Corresponden al mes presupuestado. Las comisiones de ventas aplicadas en el módulo comercial suministran este importe por funcionario y mes y sustituyen la entrada manual. Los abonos por arriendos se presentan aparte en sobresueldos / otros pagos salariales. Al copiar sin novedades, una comisión positiva vuelve a pendiente para no repetir las ventas del origen.', ['CST, arts. 127, 192 y 253' => $cst]),
            'salud_empresa' => $row('IBC de seguridad social calculado o ajustado para el funcionario.', 'IBC × tasa patronal / 100; referencia general 8,5 %. Cero si procede exoneración.', $exemption, $contributionTiming, ['Aportes SPS' => $sps, 'ET, art. 114-1' => $et, 'DIAN, concepto 7196/2025' => $dian]),
            'pension_empresa' => $row('IBC de seguridad social.', 'IBC × tasa patronal / 100; referencia general 12 %.',
                'No se elimina por la exoneración de salud/SENA/ICBF. La condición individual Pensionado de vejez / jubilación produce aporte patronal cero. Se registra en el detalle del funcionario o en el cuadro anual de descuentos, con soporte. La pensión de sobrevivientes no recibe automáticamente este tratamiento.', $contributionTiming, ['Aportes SPS' => $sps,'PILA, Resolución 467/2025'=>'https://www.minsalud.gov.co/sites/rid/Lists/BibliotecaDigital/RIDE/DE/DIJ/resolucion-0467-de-2025.pdf']),
            'arl' => $row('IBC y tarifa de riesgo individual validada con la ARL.', 'IBC × tarifa individual / 100. Referencias de clases I a V: 0,522; 1,044; 2,436; 4,350; 6,960 %.',
                'Es costo del empleador. Referencia presupuestal para consultores y asesores: clase I, tarifa inicial 0,522 %, actividad inmobiliaria 6820-01 (promoción, comercialización, alquiler y administración). Esta referencia NO es definitiva: el titular informa visitas externas y uso de motocicletas, incluso no autorizadas. SST debe documentar exposición vial, tareas y desplazamientos y solicitar a la ARL validar la clasificación registrada. El uso de moto no convierte automáticamente el cargo en una clase superior; pagar una tarifa mayor por decisión interna no sustituye su clasificación. Tampoco se debe asumir que una prohibición del vehículo excluye por sí sola el origen laboral de un accidente: se analiza la relación con el trabajo. Para Auxiliar de Mantenimiento se usa clase V, 6,960 %, como escenario conservador de reparaciones locativas y acabados (4330: pintura, puertas y ventanas). No son clasificaciones certificadas: SST y ARL deben validar funciones, actividad y centro de trabajo. Procedimiento cuando la empresa ya paga una tarifa mayor: 1) Obtener la PILA reciente y el certificado o consulta de afiliación con clase, tarifa y centro de trabajo de cada funcionario. 2) Comparar lo cotizado con lo registrado por la ARL. Si coinciden, no concluir que la tasa mayor es incorrecta ni reducirla por esta referencia genérica. 3) Entregar a SST/ARL las funciones, visitas, rutas, frecuencia y uso real de moto, incluso si existe prohibición interna. 4) Solicitar respuesta escrita sobre la clasificación y tramitar la novedad correspondiente si procede. 5) Actualizar el presupuesto con la tarifa validada y guardar su soporte. El 0,522 % del modelo es una hipótesis, no una instrucción para cambiar la PILA ni desconocer una clase mayor registrada. Una tarifa vacía deja el costo pendiente.', $contributionTiming, ['Clases y tarifas de referencia SPS' => $sps,'Tabla de actividades, Decreto 768/2022'=>'https://www.suin-juriscol.gov.co/archivo/DECRETO_768_DE_2022.pdf','Centros de trabajo, Decreto 1072 art. 2.2.4.3.9'=>'https://www.cancilleria.gov.co/sites/default/files/Normograma/docs/decreto_1072_2015_pr008.htm','Accidente de trabajo, Ley 1562 art. 3'=>'https://normograma.mintic.gov.co/mintic/compilacion/docs/ley_1562_2012.htm','Tarifas iniciales y centros de trabajo, ARL SURA'=>'https://www.arlsura.com/index.php/component/content/article?id=1426']),
            'caja' => $row('Salario causado + adicionales salariales del mes; sin auxilio de transporte.', 'Base salarial × tasa / 100; referencia 4 %.',
                'La exoneración del ET 114-1 no cubre caja de compensación. El motor cubre nómina ordinaria; vacaciones disfrutadas y otras novedades requieren revisar su base parafiscal.', $contributionTiming, ['Aportes SPS' => $sps, 'ET, art. 114-1' => $et]),
            'sena' => $row('Base salarial del mes.', 'Base salarial × tasa / 100; referencia 2 %, salvo exoneración.', $exemption, $contributionTiming, ['Aportes SPS' => $sps, 'ET, art. 114-1' => $et, 'DIAN, concepto 7196/2025' => $dian]),
            'icbf' => $row('Base salarial del mes.', 'Base salarial × tasa / 100; referencia 3 %, salvo exoneración.', $exemption, $contributionTiming, ['Aportes SPS' => $sps, 'ET, art. 114-1' => $et, 'DIAN, concepto 7196/2025' => $dian]),
            'prima' => $row('Salario causado + adicionales salariales + auxilio con derecho; puede ajustarse con la base manual mensual.',
                'Provisión del mes = base mensual causada × (100 / 12) %. Referencia de liquidación: base mensual de liquidación × días del semestre / 360.',
                'La provisión distribuye el costo; no se paga como salario cada mes. Para salario variable se debe revisar el promedio correspondiente. La base manual es el importe causado del mes, ya proporcional a días: el motor no vuelve a prorratearlo.',
                'Costo presupuestado cada mes. Pago: primera mitad máximo el 30 de junio; segunda, dentro de los primeros 20 días de diciembre; proporcional al tiempo trabajado.', ['CST, art. 306' => $cst, 'Auxilio en prestaciones, Ley 1/1963 art. 7' => $aux]),
            'cesantias' => $row('La misma base presupuestal de prima; revisar base legal de liquidación y promedios cuando cambia el salario.',
                'Provisión del mes = base mensual causada × (100 / 12) %. Liquidación: base de liquidación × días del año / 360.',
                'CST 253 regula el salario base y sus promedios; el presupuesto de un mes no sustituye esa liquidación. Se presupuestan por causación y no como un pago adicional mensual al trabajador.',
                'En régimen anualizado, liquidar a 31 de diciembre y consignar antes del 15 de febrero siguiente; al retiro, revisar el saldo por pagar.', ['CST, arts. 249 y 253' => $cst, 'Ley 50/1990, art. 99' => $ley50]),
            'intereses' => $row('Base mensual causada de prestaciones para la provisión presupuestal.',
                'Presupuesto: base × 1 % mensual. Liquidación legal de referencia: cesantías liquidadas × 12 % × días del período / 360.',
                'El 1 % es una reserva presupuestal que aproxima el año completo con base estable. No es la fórmula definitiva de un retiro o una fracción de año: allí se debe aplicar el tiempo y el saldo legal; la reserva puede diferir del valor a pagar.',
                'Reserva presupuestal mensual. En el esquema anual los intereses se pagan en enero siguiente y se revisan al retiro. La opción de pago mensual requiere acuerdo escrito; esta reserva no activa por sí sola un pago al trabajador.', ['Ley 50/1990, art. 99.2' => $ley50, 'MinCIT, Ley 52/1975 y Decreto 116/1976' => 'https://www.mincit.gov.co/ministerio/normograma-sig/procesos-de-apoyo/gestion-documental/subsistemas/subsistema-de-seguridad-y-salud-en-el-trabajo/concepto-juridico/concepto-juridico-no-154784-de-2016.aspx']),
            'vacaciones' => $row('Base salarial ordinaria causada del mes, sin auxilio de transporte; base manual cuando corresponda.',
                'Reserva del mes = base × (100 / 24) % ≈ 4,1667 %. Compensación proporcional de referencia: base mensual × días de servicio / 720.',
                'Derecho general: 15 días hábiles por año. Excluir horas extras y trabajo en descanso obligatorio; salario variable exige promedio del año anterior. El motor no calcula disfrute, reemplazos, saldos históricos ni compensación definitiva. Revisar el calendario de vacaciones para no sumar dos veces remuneración ya presupuestada al construir caja.',
                'Provisión mensual del costo; el disfrute y su pago se programan aparte.', ['CST, arts. 186 y 192' => $cst]),
            'dotacion' => $row('Método recomendado: cotizar por entrega el vestido de labor y el calzado adecuados al cargo, incluyendo los costos de compra no recuperables. Separar referencias hombre y mujer cuando sus precios difieran y conservar valores individuales. Costo configurable por referencia hombre, mujer o valor individual; la ley no fija precios distintos por sexo.',
                'Método anual de empresa: salario mínimo del año anterior × (1 + incremento del analista / 100) × 30 %. Ese importe es el presupuesto ANUAL por funcionario; se reparte en abril, agosto y diciembre. Ejemplo para 2027: $1.750.905 × 1,10 × 0,30 = $577.798,65 al año; cada entrega = $192.599,55. Los centavos se concilian entre las tres entregas. El 10 % es una hipótesis del analista; el 30 % es política de presupuesto, no una tarifa legal ni el salario mínimo oficial de 2027. La fórmula se configura y guarda desde 51055105 · Dotaciones. Mientras esté activa prevalece sobre los precios manuales, que se conservan para el modo manual. Se verifica el derecho en cada mes; una entrega sin derecho no se redistribuye. Otros meses: cero. No aumenta IBC, prestaciones ni neto en dinero.',
                'Regla legal: vínculo en la fecha de corte, remuneración mensual hasta 2 SMMLV y más de tres meses de servicio. La evaluación usa asignación + adicionales salariales conocidos; revisar comisiones pendientes. Fechas de ingreso, SMMLV o precio faltantes dejan pendiente lo que corresponda. La política empresa permite un beneficio voluntario. Suministro en especie: no sustituir por dinero; no confundir con elementos de protección personal.',
                'Presupuesto fijo: abril (30/04), agosto (31/08), diciembre (20/12). La entrega efectiva no mueve estos meses ni acredita por sí sola cumplimiento oportuno. El administrador debe organizar compra y suministro para esos cortes.', ['CST, arts. 230, 232 y 234' => $cst, 'MinJusticia, dotación' => 'https://www.minjusticia.gov.co/programas-co/LegalApp/Paginas/Que-es-la-dotacion-y-qu%C3%A9-hacer-si-no-se-la-reconocen-o-pagan.aspx']),
            'capacitacion' => $row('Salario básico causado del mes: asignación proyectada × días / 30. Excluye comisiones, recargos, auxilio de transporte y otros pagos.',
                'Capacitación = salario básico causado × 1 / 100. Es automática: sin un importe manual ni una tarifa individual. Si falta salario, queda pendiente; sin actividad, es cero.',
                'El 1 % es la política presupuestal adoptada por la empresa, no una tarifa legal obligatoria. Aumenta el costo empresarial, sin aumentar neto, IBC ni bases de prima, cesantías, intereses o vacaciones. Los cursos se anotan en la agenda informativa, sin agregar otro valor al rubro.',
                'Reserva de cada mes, proporcional a sus días. Al copiar se recalcula con el salario del destino. La agenda se guarda con la nómina consultada y se conserva al copiar.', ['Naturaleza de los pagos, CST arts. 127 y 128' => $cst]),
            'salud_trabajador' => $row('IBC; no incluye auxilio legal de transporte ni provisiones o dotación.', 'IBC × tasa del trabajador / 100; referencia general 4 %. Una escala activa aplica únicamente el escenario y su vigencia documentada.',
                'Es descuento del trabajador; no se vuelve a sumar al costo empresarial. La exoneración patronal no elimina este descuento. La escala futura está desactivada por defecto; un proyecto de ley no se trata como tarifa vigente.', $contributionTiming, ['Aportes SPS' => $sps]),
            'pension_trabajador' => $row('IBC según el régimen y condición del cotizante.', 'IBC × tasa del trabajador / 100; referencia general 4 %.',
                'Se descuenta del devengado y se recauda para el sistema; no es gasto empresarial adicional. Pensionado de vejez / jubilación registrado: descuento de pensión cero, igual que el aporte patronal y la solidaridad salarial. Salud mantiene su cálculo. El soporte es resolución o certificado pensional; las deducciones de la mesada pensional se revisan aparte.', $contributionTiming, ['Aportes SPS' => $sps,'PILA, Resolución 467/2025'=>'https://www.minsalud.gov.co/sites/rid/Lists/BibliotecaDigital/RIDE/DE/DIJ/resolucion-0467-de-2025.pdf']),
            'solidaridad' => $row('IBC / SMMLV para ubicar la escala, o tarifa individual documentada.', 'IBC × tarifa de solidaridad / 100. Escala de referencia Ley 100/797: desde 4 SMMLV, con incrementos de subsistencia desde 16 SMMLV.',
                'Descuento adicional del trabajador, registrado en pasivo y separado de la 5105. Antes de abril de 2027 se usa la escala anterior. Desde abril: transición mantiene esa escala; sin transición usa Ley 2381 art. 20 (1,5 %, 1,8 %, 2,5 %, 2,8 % o 3 % por tramos del IBC). IBC inferior a 4 mínimos produce cero en ambas escalas. Desde 4 mínimos, régimen pendiente deja el descuento pendiente; una hipótesis presupuestal queda identificada y debe confirmarse antes de la liquidación real. La tarifa manual prevalece. Se recalcula sobre el IBC de cada mes; no se congela el cero si suben las comisiones.', $contributionTiming, ['Vigencia de reforma, Corte C-264/2026' => 'https://www.corteconstitucional.gov.co/relatoria/2026/C-264-26.htm','Tarifas y transición, Ley 2381 de 2024'=>'https://normativa.colpensiones.gov.co/colpens/compilacion/docs/ley_2381_2024.htm']),
            'retencion' => $row('Valor del mes informado por el responsable tributario.', 'Se descuenta el importe diligenciado; esta tabla no depura renta ni calcula UVT o procedimientos de retención.',
                'La retención requiere procedimiento, bases, deducciones y condiciones tributarias personales. Un cero informado no certifica que no exista obligación. Se registra en pasivo, separada del gasto de nómina.', 'Descuento del mes y giro tributario según calendario aplicable.', ['ET, arts. 383, 385, 386 y 388' => $et]),
            'deducciones' => $row('Importe del mes autorizado o exigible: préstamos, libranzas u otros conceptos revisados.', 'Se resta del devengado, junto con los otros descuentos, para obtener el neto en dinero.',
                'Verifica autorización, orden judicial, límites y protección del salario aplicables a cada descuento. Esta tabla no valida cuotas, embargos o límites de libranza. Si descuentos superan el devengado genera advertencia; un neto positivo no prueba por sí solo la legalidad del descuento.',
                'Novedad mensual; se limpia al copiar salvo que se elija conservar novedades. No aumenta el costo de empresa.', ['CST, arts. 149 a 156' => $cst]),
        ];
        if(isset($plan['uniform_headcount'])) {
            $guides['dotacion']['base']='Número de empleados proyectados en abril, agosto y diciembre. El presupuesto se fija globalmente para 51055105; no se diligencian importes por funcionario.';
            $guides['dotacion']['formula']='Por entrega: empleados del mes × salario mínimo del año anterior × (1 + incremento del analista / 100) × 30 % anual ÷ 3. El total anual es la suma de las tres entregas, con planta distinta si se prevén contrataciones. Se concilian los centavos de la referencia unitaria. El importe global se incluye una sola vez en el costo de la empresa y no se distribuye en el costo individual.';
            $guides['dotacion']['conditions']='El número presupuestado es una estimación del analista y no certifica beneficiarios ni suministros. Las condiciones legales de salario, antigüedad y vínculo se verifican al ejecutar la dotación, sin bloquear el guardado del presupuesto por falta de fechas individuales. Los valores individuales anteriores se conservan como referencia y no se vuelven a sumar.';
        }
        $rates = $plan['parameters']['rates'] ?? array_map(static fn(array $row): float => (float)$row[1], MonthlyPayrollService::RATES);
        $percent = static fn(?float $value): string => $value === null ? 'Pendiente de definir' : rtrim(rtrim(number_format($value, 6, ',', ''), '0'), ',') . ' %';
        $specialRates = [
            'salario'=>'100 % de la asignación en mes completo; proporcional a días',
            'extras'=>'Sin porcentaje fijo: novedad salarial prevista',
            'transporte'=>'Sin porcentaje sobre salario: auxilio legal del año, proporcional a días con derecho',
            'no_salarial'=>'Sin porcentaje fijo; límite de exclusión del IBC del 40 % de la remuneración',
            'comisiones'=>'Sin porcentaje único: importe mensual previsto a partir del presupuesto de ingresos',
            'arl'=>'Tarifa individual: referencias de 0,522 %, 1,044 %, 2,436 %, 4,350 % o 6,960 % según riesgo confirmado',
            'dotacion'=>'30 % anual del mínimo base incrementado, dividido en tres, si se activa; alternativamente costo manual por entrega',
            'capacitacion'=>$percent(MonthlyPayrollService::TRAINING_RATE) . ' · política presupuestal de empresa',
            'solidaridad'=>'Según IBC y régimen: escala anterior o Ley 2381 desde abril 2027; tarifa individual manual prevalece',
            'retencion'=>'Sin porcentaje único: retención tributaria depurada según el procedimiento aplicable',
            'deducciones'=>'Sin porcentaje único: importe autorizado y límites legales de cada concepto',
        ];
        foreach ($guides as $key => &$guide) {
            $rate = $specialRates[$key] ?? $percent(isset($rates[$key]) ? (float)$rates[$key] : null);
            if (in_array($key, ['salud_empresa','sena','icbf'], true)) $rate .= '; cero si procede exoneración, pendiente si no está definida';
            if ($key === 'salud_trabajador') $rate .= ' general; una escala simulada puede cambiarla dentro de su vigencia';
            if ($key === 'capacitacion' && $plan !== [] && (int)($plan['schema'] ?? 1) < 5) {
                $rate = 'Versión histórica: importe registrado manualmente';
                $guide['base'] = 'Valor de capacitación informado en esta versión anterior. La regla actual del 1 % se aplica al presupuesto vigente; no reescribe este historial.';
                $guide['formula'] = 'Se conserva el importe manual histórico de cada funcionario.';
            }
            $guide['base'] = 'Tasa o criterio: ' . $rate . '. Base: ' . $guide['base'];
            $guide['legal'] = PayrollLegalAcademy::forComponent($key);
        }
        unset($guide);
        return $guides;
    }
}
