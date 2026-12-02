<section class="card shadow-sm mb-3" id="ds-guide" aria-labelledby="ds-guide-title">
  <div class="card-body">
    <h2 class="h5" id="ds-guide-title">Empieza aquí: de la utilidad al pago posible</h2>
    <p><strong>La utilidad y la caja responden preguntas distintas.</strong> Primero determina qué utilidad puede proponerse para reparto; después comprueba en qué meses puede pagarse sin comprometer la operación. Este ejercicio enseña el cálculo con cifras ficticias; no trae saldos del aplicativo.</p>
    <ol class="small mb-3">
      <li>Pulsa <strong>Cargar ejemplo ficticio</strong> arriba. Se completan los campos y aparecen los resultados.</li>
      <li>Abre <strong>Ejemplo explicado</strong> y sigue el origen de los importes. Las cuatro políticas usan el mismo presupuesto.</li>
      <li>En <strong>La operación con tus supuestos</strong>, elige un mes para ver caja de apertura, entradas, salidas y dividendos de cada alternativa.</li>
      <li>Cambia un dato y observa la comparación, la explicación y la gráfica. Una alternativa con mayor reparto puede dejar menos margen de caja.</li>
    </ol>
    <details class="border rounded p-3 mb-2" id="ds-guide-sources">
      <summary class="fw-semibold">De dónde sale cada dato · documentos y ejemplo</summary>
      <div class="table-responsive mt-3"><table class="table table-sm small align-middle"><thead><tr><th>Dato que ingresas</th><th>De dónde obtenerlo y qué revisar</th><th>En este ejemplo ficticio</th></tr></thead><tbody>
<?php foreach ([
 ['Año del ejercicio','Año del presupuesto de caja que vas a simular. No convierte las utilidades proyectadas en utilidades ya aprobadas.','El año mostrado al cargar el ejemplo.'],
 ['Caja inicial propia y libre','Conciliación bancaria y detalle de caja al inicio de enero. Excluye recursos de terceros y efectivo restringido; no es el total de activos ni la utilidad.','120 millones propios disponibles al inicio.'],
 ['Utilidad distribuible','Conciliación de utilidades acumuladas y del ejercicio con estados financieros, pérdidas, reservas, restricciones y revisión societaria. Es un supuesto verificado por quien analiza, no una cifra calculada a partir de caja.','120 millones de utilidad de partida − 10 de pérdidas por compensar − 10 de reservas/restricciones = 100 millones. Descomposición ilustrativa, no regla universal de reservas.'],
 ['Caja mínima','Presupuesto de pagos, vencimientos y margen de seguridad acordado por la empresa. No existe un porcentaje universal del simulador.','30 millones para conservar en cada cierre.'],
 ['Flujo operativo neto mensual','Presupuesto de cobros y pagos operativos, con impuestos e intereses pagados. Si partes del PYG, concilia partidas sin caja y cobros/pagos pendientes; no copies la utilidad como si fuera efectivo.','Cobros propios de 25 millones − pagos operativos de 12 − impuestos de 2 − intereses de 1 = 10 millones cada mes. No descontar otra vez estos conceptos.'],
 ['CAPEX pagado','Plan de inversiones y calendario de pagos de activos de largo plazo. Usa el desembolso de cada mes; la depreciación no es el pago del activo.','90 millones en marzo y 60 en agosto; los demás meses, cero.'],
 ['Desembolsos de financiación','Créditos confirmados y calendario de desembolso. Revisa destino y restricciones: un préstamo no es utilidad y su inclusión no autoriza financiar dividendos.','40 millones en marzo y 30 en agosto, vinculados al plan de inversiones.'],
 ['Abono a capital de deuda','Tabla de amortización: solo principal. Los intereses ya están incluidos en el flujo operativo del ejercicio.','2 millones cada mes; 24 millones en el año.'],
 ['Calendario y mes de pago','Propuesta de fechas de pago revisada con los requisitos de aprobación y exigibilidad. El mismo calendario se aplica a las cuatro políticas.','12 cuotas de enero a diciembre. El ejercicio no autoriza anticipos sobre utilidades futuras.'],
 ['Importe estable','Importe anual que se desea evaluar para dar previsibilidad al socio. Debe contrastarse con utilidades y caja; no se recorta automáticamente.','80 millones al año.'],
 ['Base y extra de la mixta','Propuesta de importe base y porcentaje sobre la utilidad que queda después de esa base. Son decisiones a comparar, no tasas impuestas por el aplicativo.','Base de 30 millones y extra del 30 % sobre la utilidad restante.'],
 ['Porcentaje de utilidades','Proporción que se propone repartir de la utilidad distribuible del supuesto.','50 % de 100 millones.'],
 ['Retención ilustrativa opcional','Supuesto fiscal revisado según el socio y el origen de las utilidades. El campo no determina tarifas legales ni el impuesto definitivo. Puedes dejarlo vacío.','Vacía al cargar. Si pruebas un 10 % ficticio sobre un reparto de 50 millones: retención 5 y neto al socio 45; la salida total de caja sigue siendo 50.'],
] as $source): ?><tr><?php foreach ($source as $i=>$value): ?><<?php echo $i===0?'th scope="row"':'td'; ?>><?php echo $h($value); ?></<?php echo $i===0?'th':'td'; ?>><?php endforeach; ?></tr><?php endforeach; ?>
      </tbody></table></div>
      <p class="small mb-0">Cada mes debe tener un importe o un cero explícito. Una celda vacía queda pendiente. Los saldos de cierre de un balance no se suman como si fueran movimientos de caja.</p>
    </details>
    <details class="border rounded p-3 mb-2" id="ds-guide-example">
      <summary class="fw-semibold">Ejemplo explicado · cifras ficticias en millones de pesos</summary>
      <p class="small mt-3">Estos son los números del botón de ejemplo, antes de editarlos. La explicación en vivo de abajo utiliza los valores actuales del formulario.</p>
      <h3 class="h6">Paso 1. Armar la caja sin repartir</h3>
      <p class="small">Caja final = 120 iniciales + 120 de operación (10 × 12) − 150 de inversiones (90 + 60) + 70 de préstamos (40 + 30) − 24 de capital de deuda (2 × 12) = <strong>136 millones</strong>. La utilidad distribuible es 100 millones: no se suma a la caja porque la generación de efectivo ya está reflejada en los flujos.</p>
      <h3 class="h6">Paso 2. Calcular las cuatro propuestas</h3>
      <div class="table-responsive"><table class="table table-sm small"><thead><tr><th>Política</th><th>Operación en millones</th><th>Reparto anual</th><th>Utilidad sin repartir</th><th>Caja final</th></tr></thead><tbody>
        <tr><th>Estable</th><td>Importe anual propuesto = 80</td><td>80</td><td>100 − 80 = 20</td><td>136 − 80 = 56</td></tr>
        <tr><th>Mixta</th><td>30 + 30 % × máximo(100 − 30, 0) = 30 + 21</td><td>51</td><td>100 − 51 = 49</td><td>136 − 51 = 85</td></tr>
        <tr><th>Porcentaje</th><td>100 × 50 %</td><td>50</td><td>100 − 50 = 50</td><td>136 − 50 = 86</td></tr>
        <tr><th>Residual</th><td>Menor entre utilidad de 100 y techo de caja de 106</td><td>100</td><td>100 − 100 = 0</td><td>136 − 100 = 36</td></tr>
      </tbody></table></div>
      <p class="small">La referencia <strong>sin reparto</strong> termina con 136 millones y conserva los 100 de utilidad. No es una quinta política recomendada. El techo de 106 corresponde al mayor dividendo que permite este calendario manteniendo al menos 30 millones en <em>todos</em> los cierres; no siempre equivale a caja de diciembre menos mínimo.</p>
      <h3 class="h6">Paso 3. Revisar un mes con inversión</h3>
      <p class="small">Con la mixta, la cuota es 51 / 12 = 4,25 millones. Enero cierra en 120 + 10 − 2 − 4,25 = <strong>123,75</strong>; febrero en <strong>127,50</strong>. Marzo: 127,50 + 10 − 90 + 40 − 2 − 4,25 = <strong>81,25 millones</strong>. La apertura de marzo es el cierre de febrero de esa misma política.</p>
      <h3 class="h6">Paso 4. Probar por qué importa el calendario</h3>
      <p class="small mb-0">Después de cargar el ejemplo, cambia el calendario a <strong>Un pago en el mes elegido</strong> y elige <strong>enero</strong>. El techo baja a <strong>64 millones</strong>: marzo limita el pago, pues sin reparto tendría 94 y debe conservar 30. La estable de 80 deja marzo en 14, con faltante de 16; la residual se recalcula en 64. En pago único de diciembre el techo vuelve a 106. Ningún resultado selecciona una política por ti.</p>
    </details>
    <details class="border rounded p-3">
      <summary class="fw-semibold">Cómo interpretar el resultado y evitar contar dos veces</summary>
      <ul class="small mt-3 mb-2">
        <li><strong>Dividendo bruto:</strong> salida total propuesta; si hay retención, una parte va al socio y otra a la autoridad tributaria, sin añadir una segunda salida por el mismo impuesto retenido.</li>
        <li><strong>Utilidad sin distribuir:</strong> utilidad del supuesto menos dividendo. No es el saldo de la cuenta bancaria. Si resulta negativa, la propuesta excede la utilidad del supuesto.</li>
        <li><strong>Menor caja mensual y faltante:</strong> permiten detectar un problema temprano aunque diciembre termine positivo. Un cierre igual al mínimo tiene margen cero.</li>
        <li>La mixta y la estable se muestran tal como se proponen, aunque excedan límites. La residual usa el techo de caja del calendario y la utilidad como topes. Si ni siquiera sin repartir se conserva el mínimo, el techo es cero y el problema del presupuesto sigue visible.</li>
        <li>No vuelvas a restar impuestos, intereses o capital de trabajo si ya están en el flujo operativo; no incluyas depreciación como pago ni sumes la utilidad de nuevo.</li>
      </ul>
      <p class="small text-muted mb-0">Base conceptual: IAS 7, distinción entre resultado y flujos de operación, inversión y financiación; Aswath Damodaran, NYU, decisiones de reinversión y distribución. Las reglas de cálculo de estable, mixta y techo mensual son convenciones explícitas de este simulador. Las reglas societarias y tributarias se consultan en la academia de esta misma página.</p>
    </details>
  </div>
</section>
