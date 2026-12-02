<h2 class="h4">Academia · de la deuda a una decisión de inversión</h2>
<p>Abre el tema que necesitas. Todos los ejemplos son ficticios; no son tasas actuales ni una política recomendada para la empresa.</p>
<?php
$articles=[
 '1. Pasivo total, deuda financiera y recursos de terceros'=>[
 'El pasivo total reúne distintas obligaciones. Para analizar el costo de financiación debemos identificar préstamos y otras fuentes con naturaleza financiera; no incluir automáticamente impuestos, proveedores ni fondos recibidos para terceros.',
 'Ejemplo: pasivo total $1.000 millones, de los cuales $100 millones corresponden a préstamos bancarios. Usar $1.000 millones como deuda con intereses distorsionaría el peso de la deuda, la beta y el WACC.',
 'En este informe el grupo 21 es la base identificada, no una certificación de que toda la financiación esté allí. El analista debe revisar arrendamientos, obligaciones con socios y otras cuentas según su naturaleza. El perfil NIIF/Gerencial filtra las cuentas según su parametrización.'
 ],
 '2. Cómo conciliar un préstamo y entender una cuota'=>[
 'Partimos del saldo de capital inicial; sumamos desembolsos y restamos abonos a capital. Los intereses pagados no reducen el principal. Si existen capitalizaciones, diferencias de cambio o reclasificaciones, se explican aparte con soportes.',
 'Ejemplo: saldo inicial $100 millones + desembolso $20 millones − abono a capital $5 millones = saldo final $115 millones. Una cuota de $7 millones podría contener $5 millones de capital y $2 millones de intereses: al saldo solo le restas $5 millones.',
 'Cruza contrato, extracto, auxiliar contable y comprobantes del mismo corte. Una cuota informada no significa que se haya pagado. Este inventario anual aún no lleva un libro de pagos ni acredita mora; nunca debe presentar una conciliación como terminada por restar dos saldos de fechas distintas.'
 ],
 '3. Tasas: EA, mensual, nominal y costo total'=>[
 'Una tasa efectiva anual se convierte a efectiva mensual con: i mensual = (1 + EA)^(1/12) − 1. No se divide simplemente entre 12. La tasa nominal requiere conocer su periodicidad y modalidad.',
 'Ejemplo: 12% EA equivale aproximadamente a 0,9489% efectivo mensual. Para cuotas fijas: cuota = capital × i / [1 − (1 + i)^(-n)]. Con tasa cero, la cuota es capital/n.',
 'La simulación supone cuotas vencidas, tasa fija y meses iguales; no representa días reales de un contrato variable. Seguros, comisiones y otros cargos elevan la salida de caja. Una tasa ponderada por saldos no incluye automáticamente todos esos costos.'
 ],
 '4. CAPM: qué rentabilidad exigirían los accionistas'=>[
 'Ke estima el costo de oportunidad de los recursos propios para un riesgo dado. CAPM básico: Ke = Rf + Beta L × (Rm − Rf). Si agregamos primas país, tamaño o específicas, se debe explicar el modelo ampliado y justificar que no se cuente dos veces el mismo riesgo.',
 'Rf es una referencia libre de riesgo en la moneda y horizonte del análisis; Rm es el retorno esperado del mercado, no el resultado de la empresa. Beta mide sensibilidad al mercado, no un porcentaje de crecimiento. El IBR es una referencia interbancaria de corto plazo y no se convierte automáticamente en Rf para una inversión de largo plazo.',
 'Ejemplo: Rf 10%, Rm 16%, Beta L 1 y primas adicionales 2 puntos: Ke = 10% + 1 × (16% − 10%) + 2% = 18%. Es una referencia de rentabilidad exigida; no obliga a distribuir 18% ni representa efectivo disponible.'
 ],
 '5. Beta sectorial y efecto de la deuda'=>[
 'Se selecciona una Beta U compatible con el negocio y una fuente documentada. Luego se ajusta por el apalancamiento: Beta L = Beta U × [1 + (1 − T) × D/E]. La fórmula es una aproximación con supuestos; no debe promediarse sin justificación con una beta de activos o con su propia beta sin deuda.',
 'Ejemplo: Beta U 0,80, deuda $40 millones, patrimonio $60 millones y efecto fiscal supuesto 35%: Beta L = 0,80 × [1 + 0,65 × 40/60] = 1,1467.',
 'Una empresa con más deuda puede aumentar el riesgo de sus accionistas. No es correcto concluir que más referencias de beta siempre producen una mejor estimación: importan el sector, el apalancamiento, la fecha y la consistencia de las referencias.'
 ],
 '6. WACC: costo conjunto de financiación'=>[
 'WACC = We × Ke + Wd × Kd × (1 − T), donde We = E/(D+E) y Wd = D/(D+E). Ke y Kd deben estar en la misma moneda y periodicidad. Para valoración se justifican pesos de mercado u objetivo; usar patrimonio contable, como esta referencia, exige reconocer la aproximación.',
 'Ejemplo independiente: recursos propios 60%, deuda 40%, Ke 18%, Kd 14% y efecto fiscal supuesto 35%: WACC = 0,60 × 18% + 0,40 × 14% × 0,65 = 14,44% anual.',
 'El factor fiscal supone un beneficio utilizable sobre intereses. No certifica tarifa, deducibilidad ni ahorro efectivo. Sin efecto fiscal de los intereses, el mismo ejemplo da 16,40%, manteniendo Ke fijo para aislar ese efecto. El modelo muestra ambas referencias sin recomendar tomar deuda.'
 ],
 '7. VPN y TIR: evaluar una inversión con sus flujos'=>[
 'El VPN descuenta los flujos futuros y resta la inversión inicial: VPN = −I0 + suma[FCt/(1+tasa)^t]. Un VPN positivo indica valor estimado bajo esos flujos y esa tasa; no garantiza el resultado.',
 'Ejemplo: invertir $100 millones hoy y recibir $120 millones al final de un año. Con tasa 14,44%, VPN ≈ $4,86 millones y TIR = 20%. Este ejemplo tiene un único flujo posterior; el riesgo y la tasa deben corresponder al proyecto.',
 'Para flujos antes de pagos de deuda, destinados al conjunto de financiadores, se usa una tasa WACC coherente. Para flujos exclusivos de los accionistas se usa Ke. La TIR puede tener múltiples soluciones cuando hay varios cambios de signo; en ese caso la simulación conserva el VPN y no da una TIR concluyente.'
 ],
 '8. ROIC y EVA: medir creación de valor con bases coherentes'=>[
 'ROIC = NOPAT/capital invertido. NOPAT representa resultado operativo después del efecto de impuestos correspondiente, no utilidad neta después de financiación. EVA = NOPAT − WACC × capital invertido.',
 'Ejemplo anual: NOPAT $20 millones, capital invertido $100 millones y WACC 14,44%. ROIC = 20%; EVA = $20 millones − $14,44 millones = $5,56 millones.',
 'Hay que conciliar el capital operativo y usar resultados del mismo período. No se resta automáticamente el ROA acumulado de unos meses de una tasa WACC anual. Aquí NOPAT y capital invertido son supuestos informados; no certifican el desempeño de la compañía. Sin base válida se muestra sin información.'
 ],
 '9. Modigliani–Miller: qué enseña y qué no demuestra'=>[
 'El modelo explica cómo la estructura de financiación afecta riesgo y valor bajo condiciones simplificadas. En una versión con impuestos y deuda permanente: valor apalancado = valor sin deuda + T × D.',
 'Ejemplo: valor sin deuda $100 millones, deuda $40 millones y T supuesto 35%. El beneficio fiscal teórico de esa formulación es $14 millones. No es un ingreso contable ni $14 millones disponibles en el banco.',
 'La formulación simplificada no captura por sí sola falta de caja, restricciones del contrato, cambios de tasa, límites fiscales o costos de insolvencia. No es una recomendación de endeudarse al máximo ni una valoración certificada.'
 ],
 '10. Liquidez, inversiones y dividendos: el orden de la decisión'=>[
 'Primero verifica la caja propia disponible, excluyendo recursos de terceros. Proyecta cobros, gastos, impuestos, cuotas de capital e intereses y CAPEX; conserva una reserva de liquidez. Después evalúa la rentabilidad de las inversiones y el reparto que podría pagarse.',
 'Ejemplo: una inversión puede tener VPN positivo y aun así dejar un mes sin caja para una cuota. Si solo hay $15 millones libres y vencen pagos por $20 millones, un WACC bajo no resuelve la falta de $5 millones.',
 'El monto de dividendos requiere utilidad distribuible y capacidad de pago por fechas, además de las aprobaciones y restricciones que correspondan. WACC y CAPM ayudan a evaluar el costo de retener o invertir recursos; no calculan por sí solos el efectivo repartible.'
 ],
 '11. Comprar otra empresa: precio, flujos y riesgo del destino'=>[
 'Antes de calcular VPN define qué compras: una operación completa o una participación accionaria. El precio y los flujos deben tener el mismo alcance. Los flujos libres para la empresa se valoran con WACC; los disponibles para el accionista, con Ke compatible.',
 'Ejemplo: una participación del 20% no da derecho a cobrar toda la caja de la compañía. Debes proyectar dividendos o cobros accesibles, necesidades de aportes, impuestos y venta de la participación según sus restricciones. No tomar el 20% de la utilidad como si fuera un cobro asegurado.',
 'El riesgo del nuevo sector y su estructura financiera pueden diferir de la administradora de arriendos. Revisa beta sectorial, país, moneda, deuda objetivo, precio, capital de trabajo e inversiones necesarias. El laboratorio exige una tasa específica cuando se declara otro riesgo; no considera adecuado el WACC propio por defecto.'
 ],
 '12. Capacidad de pago: generación, cuotas y reserva'=>[
 'CFADS es la caja disponible para atender deuda, bajo la base definida, después de operación, impuestos, capital de trabajo e inversiones consideradas. DSCR = CFADS / servicio de deuda del mismo período. Aquí incluimos capital, intereses y cargos informados. No usamos EBITDA o utilidad como sustituto automático de caja.',
 'Ejemplo mensual: CFADS $6 millones y pagos de deuda $4 millones dan cobertura 1,50 veces. Si quien analiza exige 1,30, el pago total compatible con esa meta sería 6/1,30 = $4,615 millones; después de los $4 millones existentes queda una cuota adicional orientativa de $0,615 millones. La meta no es una regla legal ni un cupo bancario aprobado.',
 'Una caja inicial puede cubrir temporalmente un déficit, pero no demuestra generación sostenible. Se revisan todos los meses, la reserva al inicio y al cierre y los compromisos después del horizonte. Los recursos de terceros y los desembolsos de nuevos préstamos no cuentan como generación de caja para el cociente.'
 ],
 '13. Escenarios: comprobar cuánto puede salir mal'=>[
 'Un caso base es una hipótesis, no una certeza. Contrasta menores cobros, más gastos, retrasos del proyecto, mayor inversión, tasas variables, impuestos y vencimientos. Mantén consistentes los flujos anuales del proyecto y la caja mensual de la empresa que lo financiaría.',
 'El laboratorio prueba, como ejemplo didáctico, CFADS positivo 20% menor y tasa del crédito nuevo 3 puntos porcentuales mayor. Si un mes ya tenía CFADS negativo, aumenta ese déficit 20%. No cambia la tasa de contratos existentes ni guarda esos supuestos.',
 'Que un proyecto tenga VPN positivo no prueba que pueda pagarse en sus fechas. Se evalúan por separado valor esperado, liquidez, cobertura, garantías y restricciones de contratos. Tampoco se decide un dividendo por tener un WACC bajo: la utilidad distribuible y la caja propia deben sostener el pago.'
 ]
];
foreach($articles as$heading=>$paragraphs): ?>
<details class="card p-3 mb-3"><summary><?php echo $h($heading); ?></summary><div class="mt-3"><?php foreach($paragraphs as$i=>$paragraph): ?><p class="<?php echo $i===count($paragraphs)-1?'mb-0':''; ?>"><?php echo $h($paragraph); ?></p><?php endforeach; ?></div></details>
<?php endforeach; ?>
<p class="source">Referencias conceptuales: Aswath Damodaran, NYU Stern — costo de capital, valoración y EVA; Banco de la República — definición de IBR. Los ejemplos usan supuestos didácticos y no son asesoría tributaria ni una tarifa aplicable a todos los casos.</p>
