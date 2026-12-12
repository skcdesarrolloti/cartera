<?php declare(strict_types=1); ?>
<div class="mb-3">
  <h3 class="h5">Modelo de trámites y licencias</h3>
  <p>1. Agrega los conceptos. 2. Define entidad, destino, soporte y cálculo. 3. Selecciona los meses. 4. Guarda la cuenta. Los datos pendientes se conservan y mantienen el presupuesto incompleto.</p>
  <?php if(!$analysisReadOnly): ?><button type="button" id="add-permit-model" class="btn btn-outline-primary">Agregar conceptos de trámites y licencias</button><span id="permit-model-status" class="small ms-2" role="status"></span><?php endif; ?>
</div>
<details class="border rounded p-3 mb-3" id="permit-academy"><summary><strong>Academia · variables, fórmulas y alcance</strong></summary>
  <div class="mt-3">
    <p>Este auxiliar estima el gasto de la cuenta 51401505. El monto y los meses deben corresponder a obligaciones que asuma la empresa. Una tarifa estimada sirve para presupuestar; no sustituye una liquidación oficial.</p>
    <dl>
      <dt>Publicaciones en periódicos</dt><dd>Cantidad total de avisos del año × precio por aviso. Si cada publicación cuesta distinto, crea conceptos separados. Registra periódico, trámite y cotización; no incluye suscripciones de prensa.</dd>
      <dt>Expensas de curaduría</dt><dd>Usa la liquidación o cotización total del curador, con método Valor anual a distribuir. Su fórmula general es E = (Cf + Cv × i × j) × m: Cf es cargo fijo, Cv cargo variable, i corresponde a uso/estrato, j al área y m al factor municipal. Conserva el desglose y tratamiento de IVA del soporte; no sumes de nuevo un cargo ya incluido. No se infieren esos factores desde un valor de referencia.</dd>
      <dt>Impuestos de licencia</dt><dd>Base gravable del tributo × tarifa aplicable. La base puede diferir de las expensas. Con liquidación total, elige Valor anual a distribuir. Las expensas y los tributos asociados son conceptos independientes.</dd>
      <dt>Estampillas Pro Cultura</dt><dd>Verifica hecho generador, sujeto obligado, base, tarifa y exenciones en la norma y liquidación territorial. Con tarifa porcentual: base × tarifa / 100; con tarifa por mil: base × tarifa / 1.000. No asumir 51 como porcentaje, tarifa ni importe.</dd>
      <dt>RAA · Registro Abierto de Avaluadores</dt><dd>Avaluadores cuyo costo asume la empresa × tarifa anual de su entidad reconocida de autorregulación (ERA). Identifica entidad, titular y año; inscripción, mantenimiento y certificados pueden tener costos distintos. No dar por obligatorio que la empresa pague obligaciones personales.</dd>
      <dt>Incremento, participación y meses</dt><dd>Importe anual calculado × (1 + incremento / 100) × participación / 100. Participación 100 % significa asumir todo el gasto. El total anual se reparte únicamente entre los meses seleccionados, ajustando centavos en el último. La periodicidad es informativa. Si hay importes distintos por mes, crea conceptos separados.</dd>
      <dt>Destino del costo y duplicidad</dt><dd>Gasto de esta cuenta se incluye en el P&amp;G. Inversión / construcción y A cargo de un tercero se conservan documentados y aportan $0 a esta cuenta; documenta dónde se presupuestan. La clasificación contable corresponde a Contabilidad. Si una licencia ya está incluida en el presupuesto de construcción, no repitas ese importe como gasto operativo.</dd>
      <dt>Estado y datos faltantes</dt><dd>Pendiente o destino Por definir conserva el total como pendiente. Estimado permite presupuestar con supuestos explícitos. Cotizado / liquidado exige entidad y referencia del soporte. No aplica registra $0 con explicación. Guardar no aprueba ni paga el trámite.</dd>
    </dl>
    <p><strong>Ejemplo ilustrativo:</strong> dos avisos de $150.000 = $300.000 al año. En marzo y septiembre: $150.000 en cada mes. Una base de $10.000.000 con tarifa 5 ‰ produce $50.000; con 5 % produce $500.000. No son tarifas oficiales ni valores asignados a SKC.</p>
    <p class="small mb-0">Fuentes: <a href="https://cancilleria.gov.co/sites/default/files/Normograma/docs/decreto_1077_2015_pr035.htm" target="_blank" rel="noopener">Decreto 1077 de 2015 · expensas de curadores, arts. 2.2.6.6.8.1 y 2.2.6.6.8.3</a> · <a href="https://ana.org.co/tarifas-a-n-a/" target="_blank" rel="noopener">Tarifas de referencia A.N.A. · verificar la ERA del avaluador</a>. Las tarifas territoriales deben documentarse para la vigencia y obligación concretas.</p>
  </div>
</details>
