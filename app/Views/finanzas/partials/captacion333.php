<?php
$pages333=['guide'=>'Generalidades','structure'=>'Estructura de costos','unit'=>'Costo por captación','productivity'=>'Productividad comercial','profit'=>'Rentabilidad por fuente','pilot'=>'Simulador financiero','pivot'=>'Tabla dinámica'];
?>
<nav class="nav331" data-tabs33="economics" aria-label="Productividad y rentabilidad" hidden>
<button type="button" data-view331="econ-guide">Resumen y P&amp;G</button>
<button type="button" data-view331="econ-structure">Por fuente</button>
<button type="button" data-view331="econ-pilot">Simulador</button>
</nav>
<div data-page331="economics" class="origin-board" hidden>
<style>
#origenes .grid333{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(220px,100%),1fr));gap:12px;margin:12px 0}
#origenes .grid333 label{display:flex;flex-direction:column;justify-content:end;gap:5px;font-weight:600}
#origenes .grid333 :is(input,select){width:100%;min-width:0;box-sizing:border-box;padding:9px;border:1px solid #b4cdda;border-radius:7px;font:inherit;background:white;color:#173959}
#origenes [data-page331=economics] :is(details,summary){margin:12px 0}
#origenes [data-page331=economics] td{vertical-align:top}
#origenes [data-page331=economics] output{display:block;margin:12px 0}
#origenes [data-page331=economics] button:focus-visible{outline:3px solid #bf8100}
</style>
<style>
#origenes [data-pyg333] input{padding:8px;border:1px solid #afc9dc;border-radius:6px;max-width:100%}
#origenes [data-pyg333] input[type=number]{width:82px}
#origenes [data-pyg333] button{color:#144863;background:#eef5fa;border:1px solid #c7dae7;padding:8px 12px;border-radius:7px;cursor:pointer}
#origenes [data-pyg333] .grid333{align-items:end}
#origenes [data-pyg333] .grid333 label:nth-child(2){grid-column:span 2}
#origenes [data-pyg333] button:disabled{opacity:.55;cursor:default}
#origenes [data-pyg333] th{white-space:nowrap}
#origenes [data-pyg333] [aria-invalid=true]{border:2px solid #ad3024}
@media(max-width:760px){#origenes [data-pyg333] .grid333 label:nth-child(2){grid-column:auto}}
</style>
<div data-econ333="guide">
<h3>3.3.3.1 · Resumen de costos e ingresos</h3>
<p data-period333></p>
<div data-pyg333></div>
<details class="intro331"><summary>¿Cómo se interpreta el resultado?</summary>
<p>Elija cuentas de detalle del P&amp;G del período cerrado. Distribuya solo la parte que corresponde a captación. Los porcentajes de arriendo, venta y mixtos suman como máximo 100 % por cuenta. El resto queda fuera. Un campo vacío no asigna saldo.</p>
<p>El saldo contable es real. La distribución es una estimación. El costo por ficha divide los gastos elegidos entre las nuevas publicaciones de la modalidad, incluidas las que no cerraron. Ingresos menos gastos es el resultado parcial de la selección, no la utilidad de los contratos captados en ese período.</p>
<p>En 51955505, separe los desplazamientos y el 2 % según sus soportes. No incluya el mismo incentivo en otra cuenta. Los datos manuales por fuente y el simulador son análisis independientes. Cambiar la selección no modifica el P&amp;G. Al recargar se restablece la consulta.</p>
</details>
</div>
<div data-history333 hidden>
<nav class="nav331" aria-label="Modalidad de costos">
<?php foreach(['rent'=>'Arriendos','sale'=>'Ventas','mixed'=>'Mixtos'] as $op333=>$name333): ?>
<button type="button" data-mode331="<?= $op333 ?>"><?= $name333 ?></button>
<?php endforeach ?>
</nav>
<div class="grid333"><label>Detalle por fuente<select data-detail333>
<?php foreach(array_values($pages333) as $idx333=>$text333): if(in_array($idx333,[0,5],true))continue; ?>
<option value="<?= array_keys($pages333)[$idx333] ?>">3.3.3.<?= $idx333+1 ?> <?= $text333 ?></option>
<?php endforeach ?>
</select></label></div>
<p data-status333></p>
<div data-econ333="structure" hidden>
<div class="intro331">Distribución manual por fuente en COP. Ingrese solo importes atribuibles a esa fuente. Se conserva al cambiar de vista hasta recargar. No se suma al resumen del P&amp;G.
<details><summary>¿Qué incluye cada nivel?</summary>
<p><b>1. Captación.</b> Prospección, personal asignado, premios del Club, transporte de captación e incentivo del primer arriendo. Incluya los intentos fallidos. El 2 % se calcula una sola vez sobre canon y administración sin IVA, únicamente cuando aplica. Verifique beneficiario, contrato anterior y pagos previos.</p>
<p><b>2. Promoción.</b> Instalación, retoques, pauta y portales para anunciar el inmueble. Clasifique campañas para conseguir propietarios en captación.</p>
<p><b>3. Cierre.</b> Visitas, estudio y comisiones de intermediación. En ventas separe participación interna y externa. Omita valores descontados previamente del ingreso.</p>
<p><b>4. Servicio posterior.</b> Costos directos de administrar o atender el contrato durante el horizonte analizado. Indique cero solo si confirmó que no aplica.</p>
<p>Distribuya gastos comunes según tiempo o recorridos documentados. Registre cada soporte una sola vez. La porción restante de taxis y buses puede cubrir otras actividades.</p>
</details></div>
<div class="grid333"><label>Fuente de captación<select data-source333></select></label></div>
<div data-fields333 class="grid333"></div>
<details><summary>Conciliar transporte y 2 % · 51955505</summary><output data-check333></output></details>
</div>
<div data-econ333="pivot" hidden>
<div class="grid333">
<label>Filas<select data-dim333><option value="source">Fuente</option><option value="stage">Nivel de costo</option></select></label>
<label>Indicador<select data-metric333></select></label>
<label>Orden<select data-order333><option value="desc">Mayor a menor</option><option value="asc">Menor a mayor</option><option value="name">Alfabético</option></select></label>
</div>
<details><summary>Seleccionar varias fuentes</summary><div data-select333 class="origin-filters"></div><small>Sin selección se incluyen todas las fuentes de esta modalidad.</small></details>
</div>
<div data-report333></div>
</div>
<div data-econ333="pilot" hidden>
<style>
#origenes [data-sim6] input{max-width:100%}
#origenes [data-sim6] summary{cursor:pointer;font-weight:600}
#origenes [data-sim6] .signal6{padding:9px 12px;border-radius:6px;border-left:4px solid;margin:10px 0}
#origenes .ok6{color:#075844;background:#e1f6ee}
#origenes .wait6{color:#794b00;background:#fff3d3}
#origenes .loss6{color:#922636;background:#ffecef}
#origenes [data-sim6] label:has(input:invalid){color:#922636}
#origenes [data-sim6] .grid333[hidden]{display:none}
</style>
<div data-sim6 data-year6="<?= max((int)$year,(int)date('Y')+1) ?>">
<h3>3.3.3.6 · Simulador financiero de captación y fachada</h3>
<p>Escenario de planeación en COP. Cambie los supuestos para comparar los negocios adicionales con el costo de un solo cargo. Los cambios duran hasta recargar la página. No afectan la nómina ni Compensaciones.</p>
<div class="grid333"><label>Escenario a evaluar<select data-case6>
<option value="external">1. Proveedor externo · situación actual</option>
<option value="aux" selected>2. Auxiliar de planta · reemplazo completo</option>
<option value="cap">3. Captador de planta · conservar proveedor</option>
<option value="mixed">4. Combinado · reparto de retoques</option>
</select></label></div>
<div data-fields6="vendor" class="grid333"></div>
<div data-fields6="split" class="grid333" hidden></div>
<div data-summary6 class="intro331"></div>
<details><summary>Comparar las cuatro alternativas</summary><p>Saldos acumulados frente al proveedor actual. El captador requiere ingresar la compensación en Productividad. Ajuste las metas de cada alternativa antes de compararlas. Los saldos incluyen los costos y ahorros de las funciones complementarias.</p><div data-compare6></div></details>
<details><summary>¿Qué comparten los escenarios?</summary><p>La comparación mantiene el mismo volumen, tarifa externa, horizonte, margen por contrato y costo fijo del puesto. Cada alternativa conserva sus propias metas de negocio y operación. La modalidad combinada incluye un auxiliar y un proveedor parcial. Cada retoque tiene un único responsable. Los ejemplos no representan pagos realizados ni metas aprobadas.</p></details>
<nav class="nav331" data-nav6 aria-label="Análisis del captador">
<?php foreach(['Valor económico del contrato','Productividad del captador','Punto de equilibrio','Recuperación de la inversión','Valor económico de las funciones complementarias'] as $i6=>$txt6): ?>
<button type="button" data-step6="<?= $i6 ?>" aria-pressed="<?= $i6===0?'true':'false' ?>">3.3.3.6.<?= $i6+1 ?> <?= $txt6 ?></button>
<?php endforeach ?>
</nav>
<section data-stage6="0">
<details open><summary>¿Cuánto aporta un negocio adicional?</summary>
<p>En arriendos, estime los honorarios mensuales sin IVA sobre canon y administración. El margen es el porcentaje que queda tras atender el contrato, antes del cargo simulado. En ventas, indique el aporte único después de comisiones y costos directos.</p>
<p>Referencia de enero a noviembre de 2026 · 153 arriendos. Mediana de honorarios $156.500 y base mediana $1.600.000. Son medianas independientes. Los 11,27 meses del primer año se estimaron con 222 contratos y los 18,91 acumulados a dos años con 101. El tercer año comienza sin ingresos adicionales por falta de evidencia. Ajuste los meses si tiene soporte.</p></details>
<h4>Arriendos · ingreso recurrente</h4><div class="grid333" data-fields6="rent"></div>
<h4>Ventas · una sola vez</h4><div class="grid333" data-fields6="sale"></div>
<div data-result6></div>
</section>
<section data-stage6="1" hidden>
<details open><summary>¿Qué se reconoce al empleado?</summary>
<p>Seleccione un único perfil de referencia. El cumplimiento ponderado sirve para evaluar la gestión. El auxiliar usa las escalas de Comercial. Para comparar con Promoción o Actualización y Captación, ingrese el pago mensual de Compensaciones. La ponderación es orientativa. Comercial determina las tasas y los umbrales de pago. El nuevo cargo aún requiere aprobación. Los $3.000 por aviso son del proveedor externo y quedan fuera del salario y de los incentivos del empleado.</p>
<p>Cuente fichas nuevas cotizables, sin repetir las mixtas. Use solo cierres adicionales. Los avisos puntuales son los instalados en el plazo de Comercial. Registre el cumplimiento de la empresa por separado para el perfil auxiliar.</p></details>
<div class="grid333" data-fields6="activity"></div>
<div class="grid333" data-capprofiles6><label>Perfil de referencia<select data-profile6><option value="cap">Actualización y Captación</option><option value="promo">Promoción</option></select></label></div>
<div data-weights6><p>Porcentaje de cumplimiento de cada variable · pesos consultados en diciembre de 2026. Los supuestos parten del 100 % salvo avisos nuevos, que se calcula con las instalaciones en plazo. Al cambiar la evaluación, actualice también el importe de Compensaciones.</p><div class="grid333" data-fields6="weights"></div><div class="grid333" data-fields6="pay"></div></div>
<div data-aux6 hidden><div class="grid333" data-fields6="aux"></div><small>Auxiliar de Servicios Inmobiliarios · la escala vigente se consulta en Comercial. Solo se simulan como avisos remunerados los retoques asumidos por el auxiliar. Ingrese el resultado global de la empresa y las unidades reconocidas a la persona. Se divide el resultado global por el umbral de cada actividad para elegir la tarifa. Las precaptaciones son oportunidades registradas antes de captar. El perfil contractual evalúa revisiones y casos al día. Evite sumar otra vez el transporte incluido en la escala.</small><button type="button" data-retry6 hidden>Reintentar consulta</button></div>
<div data-result6></div>
</section>
<section data-stage6="2" hidden>
<details open><summary>¿Cuántas captaciones cubren el cargo?</summary>
<p>Conserve la otra línea y varíe las captaciones mensuales hasta cubrir los costos con el aporte del primer año de cada contrato. Cada mínimo es una alternativa. Este cálculo supone la misma compensación mensual y no considera el retraso de cobro. Para ver cuándo se recupera el dinero, vaya a la cuarta pestaña.</p>
<p>El 2 % es opcional y aplica solo a primeros arriendos elegibles. Si ya lo paga SuCasa y se traslada sin costo adicional, deje en cero la proporción incremental. Excluya de operación los conceptos ya incluidos en el fijo. El ahorro se calcula con los retoques reasignados por la tarifa del proveedor.</p></details>
<div class="grid333" data-fields6="cost"></div><div data-result6></div>
</section>
<section data-stage6="3" hidden>
<details open><summary>¿Cómo se acumulan ingresos y gastos?</summary>
<p>Se capta cada mes. Los cierres empiezan tras la demora indicada en cada línea. Cada generación de arriendos aporta sus meses efectivos repartidos uniformemente en cada año. Cada venta aporta una sola vez. El cargo se paga desde el inicio. Se mantienen constantes los precios y las metas. El resultado es una proyección sin descuento financiero.</p></details>
<div class="grid333" data-fields6="calendar"></div><div data-result6></div>
</section>
<section data-stage6="4" hidden>
<h4>¿Qué costo puede evitar el auxiliar?</h4>
<p data-support-note hidden>Para evaluar el apoyo del auxiliar elija Auxiliar de planta o Combinado. El captador conserva sus propias metas.</p>
<div data-support-panel>
<p>Las seis funciones son de apoyo. Se parte de cero y se cuenta únicamente el gasto que dejaría de pagarse por una tarea concreta. La gestión contractual se evalúa aparte como propuesta.</p>
<details><summary>Cómo valorar el apoyo sin duplicar resultados</summary>
<p>Por mes, multiplique las gestiones que sustituyen un servicio pagado por su tarifa comprobable. Reste el costo adicional de ejecutar todas las gestiones previstas. Use una factura o cotización comparable. El tiempo liberado por sí solo no reduce el gasto.</p>
<p>Registre cada diligencia una sola vez. Si sirve para ambas líneas, elija la principal. Excluya el salario, los desplazamientos ya presupuestados, los retoques del proveedor y el incentivo de primer arriendo. Registre los negocios propios una sola vez en Productividad. Esta pestaña no añade cierres.</p>
<p>Ejemplo hipotético de gestión contractual. De 20 entregas al mes, 12 reemplazan envíos de $10.000. Si cada una de las 20 entregas cuesta $2.000 adicionales, el ahorro mensual sería $80.000.</p>
</details>
<div class="nav331" aria-label="Línea de las funciones complementarias">
<button type="button" data-support-mode="rent" aria-pressed="true">Arriendos</button>
<button type="button" data-support-mode="sale" aria-pressed="false">Ventas</button>
</div>
<div data-support-editor></div>
<p>Los valores se conservan al cambiar de línea y escenario durante la simulación. Recargar la página restablece los ejemplos. No se modifican las tareas de Comercial ni la nómina.</p>
<div data-support-totals aria-live="polite"></div>
<div data-result6></div>
</div>
</section>
<small>Verde · objetivo cubierto. Amarillo · pendiente o por validar. Rojo · déficit o incumplimiento. Las estimaciones de costos y márgenes deben conciliarse con Financiera.</small>
</div></div></div>
