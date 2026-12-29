<?php
$pages333=['guide'=>'Generalidades','structure'=>'Estructura de costos','unit'=>'Costo por captación','productivity'=>'Productividad comercial','profit'=>'Rentabilidad por fuente','pilot'=>'Simulador financiero','pivot'=>'Tabla dinámica'];
?>
<nav class="nav331" data-tabs33="economics" aria-label="Productividad y rentabilidad" hidden>
<?php $i333=0;foreach($pages333 as $key333=>$label333): ?>
<button type="button" data-view331="econ-<?= $key333 ?>">3.3.3.<?= ++$i333 ?> <?= $label333 ?></button>
<?php endforeach ?>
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
<div data-econ333="guide" class="intro331">
<b>¿Qué aporta cada fuente después de cubrir sus costos?</b>
<p><b>Objetivo.</b> Decidir dónde invertir para conseguir los perfiles faltantes del 3.2. Compare los recursos usados para captar, promocionar, cerrar y atender el negocio con los honorarios que conserva SuCasa.</p>
<p><b>Alcance.</b> Las fichas incluyen intentos que no terminaron en negocio. Los mixtos van aparte. Para comparar canales use los mismos meses de publicación y el mismo plazo de seguimiento. Un comprador que llegó por un portal no cambia la fuente que aportó el inmueble.</p>
<p><b>Real</b> · Publicaciones conciliadas del 3.3.2 y saldos contables de empresa disponibles para Gerencia. <b>Estimado</b> · Cifras ingresadas y cálculos exploratorios. <b>Pendiente</b> · Falta un soporte o un vínculo verificable. Un guion indica que el indicador no tiene divisor.</p>
<p><b>Cómo usarlo.</b> En Estructura de costos elija la fuente y complete solo los datos conocidos. Las vistas comparten la misma simulación hasta recargar. Las cifras se expresan en COP. No se guardan asientos, pagos ni metas.</p>
<details><summary>¿Dónde se registra cada dato?</summary>Financiera conserva cuentas y nómina. Comercial registra captación, avisos, beneficiario y contrato. Los beneficios del Club PPH se gestionan en Relacionamiento. El costo de los premios debe conciliarse con sus soportes antes de incluirlo. Las campañas y el control operativo de fachada siguen en Mercado y publicidad.</details>
</div>
<div data-history333 hidden>
<nav class="nav331" aria-label="Modalidad de costos">
<?php foreach(['rent'=>'Arriendos','sale'=>'Ventas','mixed'=>'Mixtos'] as $op333=>$name333): ?>
<button type="button" data-mode331="<?= $op333 ?>"><?= $name333 ?></button>
<?php endforeach ?>
</nav>
<p data-status333></p>
<div data-econ333="structure" hidden>
<div class="intro331"><b>Control de empresa · 51955505 Taxis y buses</b>
<p>Esta cuenta reúne desplazamientos y el incentivo de primer arriendo según Gerencia. Separe los conceptos con sus comprobantes. Nunca sume el saldo completo al 2 % ni vuelva a cargar el pago en nómina. La clasificación laboral requiere revisión de Nómina.</p>
<div data-controls-view333></div>
<details><summary>¿Qué incluye cada nivel?</summary>
<p><b>1. Captación.</b> Prospección, personal asignado, premios del Club, transporte de captación e incentivo del primer arriendo. Incluya los intentos fallidos. El 2 % se calcula una sola vez sobre canon y administración sin IVA, únicamente cuando aplica. Verifique beneficiario, contrato anterior y pagos previos.</p>
<p><b>2. Promoción.</b> Instalación, retoques, pauta y portales para anunciar el inmueble. Clasifique campañas para conseguir propietarios en captación.</p>
<p><b>3. Cierre.</b> Visitas, estudio y comisiones de intermediación. En ventas separe participación interna y externa. Omita valores descontados previamente del ingreso.</p>
<p><b>4. Servicio posterior.</b> Costos directos de administrar o atender el contrato durante el horizonte analizado. Indique cero solo si confirmó que no aplica.</p>
<p>Distribuya gastos comunes según tiempo o recorridos documentados. Registre cada soporte una sola vez. La porción restante de taxis y buses puede cubrir otras actividades.</p>
</details></div>
<div class="grid333"><label>Fuente de captación<select data-source333></select></label></div>
<div data-fields333 class="grid333"></div>
<output data-check333></output>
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
<div class="intro331"><b>¿Justifica la actividad adicional recuperar el cargo de captador?</b>
<p>Cargo eliminado. El escenario parte sin contratación. Use el costo integral de Puestos presupuestados, sin las partidas variables simuladas aquí. El piloto es independiente de las fichas históricas. Las cifras se refieren a un mes de trabajo y a los negocios adicionales de esas captaciones en un plazo comparable.</p>
<label><input type="checkbox" data-enable333> Simular la vinculación del captador · Plan <?= max((int)$year,(int)date("Y")+1) ?></label></div>
<div data-scenario333 hidden>
<div class="grid333" data-fixed333></div>
<details><summary>¿Cómo se valida el incentivo y la colocación de avisos?</summary>
<p>Una ficha nueva, autorizada, completa y cotizable por inmueble y ciclo. Un aviso por instalación inicial verificada con código, fecha y evidencia. Excluya retoques y duplicados. El plazo es el de Comercial. Compare avisos instalados dentro de plazo con los exigibles del mes, incluyendo los pendientes.</p>
<p>El escenario supone un solo beneficiario del 2 % por el primer arriendo elegible. Si se traslada el mismo pago desde una consultora, descuéntelo del costo incremental indicando el porcentaje sustituido sin descontar las cargas nuevas. Ingrese la contribución incremental que deja cada negocio después de los demás costos y antes de los nuevos pagos simulados. Si sustituye un pago, el margen base debe incluir el gasto anterior. En venta use la contribución después de las comisiones propias de venta.</p>
<p>El porcentaje de cargas es una estimación de los costos laborales adicionales sobre incentivos, por validar con Nómina. Las tarifas de captación e instalación requieren aprobación. No confunda la ponderación de evaluación con pesos por aviso.</p></details>
<div class="grid333">
<?php foreach(['rent'=>'Arriendos','sale'=>'Ventas'] as $key333=>$label333): ?>
<div class="intro331"><b><?= $label333 ?></b><div data-pilot-line333="<?= $key333 ?>" class="grid333"></div></div>
<?php endforeach ?>
</div>
<output data-answer333 aria-live="polite" class="intro331"></output>
<details><summary>¿Cómo se determina el mínimo?</summary>
<p>Se conserva el volumen previsto de la otra línea y se busca cuántas captaciones en total de esta línea cubren el faltante con la conversión estimada. Los cierres se redondean hacia abajo. Se mantienen fijos los avisos asignados. El margen unitario debe excluir todos los costos simulados aquí. El modelo no atribuye ingresos a una instalación por sí sola.</p>
<p>La meta de puntualidad se redondea hacia arriba. Antes de contratar, contraste el tiempo disponible con las rutas y los cierres reales de un piloto de 90 días. Revise de nuevo las ventas a 180 y 365 días.</p></details>
</div>
</div>
</div>
