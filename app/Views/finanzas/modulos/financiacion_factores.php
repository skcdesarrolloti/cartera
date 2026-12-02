<?php
$factorService=new \App\Services\FinancingFactorService();
$proposal=$factorService->reference($selectedYear,$selectedMonth,$b['debt'],$b['equity'],$inputs);
$precise=static fn($v,int $digits=4):string=>$v===null?'Sin información':number_format((float)$v,$digits,',','.');
$primaryLink=static fn(string $label,string $href):string=>'<a href="'.$h($href).'" target="_blank" rel="noopener noreferrer">'.$h($label).'</a>';
?>
<section class="card mb-3"><div class="card-body">
  <h3 class="h5">Del documento al cálculo: cada dato tiene una función</h3>
  <p class="mb-2">Primero se consultan los insumos publicados; después se calculan Rf, Rm, beta apalancada, prima país, Ke y WACC. Los valores calculados no son cotizaciones publicadas por un banco.</p>
  <p class="mb-0"><strong>Esta propuesta no se aplica al informe ni al historial.</strong> Los valores de «Informe actual» y los supuestos guardados se conservan. Las fechas de publicación del dato, de revisión de la fuente y de actualización del registro son diferentes.</p>
</div></section>
<?php if($proposal===null): ?>
<div class="alert alert-warning"><strong>Sin conjunto documental para <?php echo $h($cutLabel); ?>.</strong> La investigación disponible corresponde únicamente a octubre de 2026. No se repite en otro mes ni se convierte en un histórico. Para este corte deben obtenerse las series y documentos de su fecha.</div>
<?php else: $p=$proposal;$pc=$p['capital'];$raw=$p['raw']; ?>
<div class="alert alert-info"><strong>Propuesta documentada · octubre de 2026 · COP nominales.</strong> Actividad confirmada: administración de arriendos y servicios inmobiliarios. Última revisión de fuentes: <strong>25/11/2026</strong>. Consultar esta página no actualiza mercados. El spread y las primas usan la edición de julio disponible antes del corte; no son observaciones diarias de octubre.</div>
<div class="row g-3 mb-3">
  <?php foreach(['Rf construida'=>$p['rf'],'Rm construido'=>$p['rm'],'Prima de mercado: Rm − Rf'=>$p['market_premium']]as$label=>$v): ?>
  <div class="col-md-4"><div class="card h-100"><div class="card-body"><div class="source"><?php echo $h($label); ?></div><div class="metric"><?php echo $precise($v); ?> %</div></div></div></div>
  <?php endforeach; ?>
</div>

<details class="card p-3 mb-3" open><summary>1. Rf: qué buscamos, qué descontamos y por qué</summary><div class="mt-3">
  <p><strong>Decisión metodológica:</strong> referencia de largo plazo en pesos nominales, a 10 años, para evaluar la continuidad del negocio y sus inversiones. Octubre es el corte de medición, no el plazo de la tasa. Un proyecto a corto plazo o con otro riesgo requiere revisar la tasa y la duración de sus flujos.</p>
  <div class="table-responsive"><table class="table table-sm align-middle"><thead><tr><th>Insumo consultado</th><th>Valor anual</th><th>Fecha del dato</th><th>Fuente principal y ubicación</th></tr></thead><tbody>
    <tr><td>TES cero cupón · pesos · 10 años</td><td><?php echo $precise($raw['tes_pct']); ?> %</td><td>30/10/2026</td><td><?php echo $primaryLink('Consultar el dato en BanRep',$p['sources']['tes']); ?><div class="source">Vista tabla → fila 2026/10/30 → columna pesos, 10 años. Es rendimiento soberano; incorpora riesgo de incumplimiento.</div></td></tr>
    <tr><td>Spread de incumplimiento de Colombia</td><td><?php echo $precise($raw['default_spread_pct'],6); ?> puntos porcentuales</td><td>Edición 01/07/2026<br>Corrección 09/07/2026</td><td><?php echo $primaryLink('Consultar el insumo en NYU / Damodaran',$p['sources']['risk']); ?><div class="source">Hoja «ERPs by country» → Colombia → «Rating-based Default Spread», celda D41. Es una estimación por calificación; no el CDS observado al cierre de octubre.</div></td></tr>
  </tbody></table></div>
  <div class="rounded bg-light border p-3"><strong>Rf estimada = rendimiento soberano − spread de incumplimiento</strong><br>
    <?php echo $precise($raw['tes_pct'],6).' % − '.$precise($raw['default_spread_pct'],6).' % = '.$precise($p['rf'],6).' %'; ?>
  </div>
  <p class="mt-3 mb-2"><strong>Por qué resta:</strong> el TES remunera el paso del tiempo en pesos y el riesgo soberano. Se descuenta una estimación de ese riesgo para construir la base libre de incumplimiento del modelo. El resultado es una aproximación metodológica; no una Rf certificada ni una cotización publicada con ese nombre.</p>
  <p class="mb-2">La tasa soberana viene de octubre y el spread de una edición de julio. Esa diferencia de fechas se conserva visible. No se usa IBR overnight como sustituto de esta referencia de largo plazo. Antes de aplicarla deben mantenerse compatibles moneda, horizonte y convención anual de las tasas.</p>
  <details><summary>Academia: por qué usamos este método</summary><p class="mt-2">Para una moneda cuyo soberano tiene riesgo de incumplimiento, una aproximación consiste en restar un spread soberano al rendimiento público de largo plazo. Otra ruta usa una tasa libre de riesgo en otra moneda y expectativas de inflación coherentes. No mezclamos las dos rutas en el mismo cálculo.</p><p class="mb-0"><?php echo $primaryLink('Leer el respaldo metodológico de NYU · paso 2',$p['sources']['method']); ?>. Este enlace explica el método; el enlace de BanRep contiene el dato y el archivo de riesgo contiene el ajuste.</p></details>
</div></details>

<details class="card p-3 mb-3"><summary>2. Rm arriba, Rf debajo y después la prima Rm − Rf</summary><div class="mt-3">
  <p><strong>Rm es una estimación del retorno esperado del mercado.</strong> En esta ruta se construye a partir de Rf y una prima de mercado publicada. No usamos el crecimiento de los ingresos de la empresa ni la rentabilidad que obtuvo la bolsa en un solo mes.</p>
  <p>Prima de mercado maduro consultada: <strong><?php echo $precise($raw['mature_erp_pct']); ?> %</strong>. Fuente: <?php echo $primaryLink('NYU / Damodaran · edición de julio',$p['sources']['risk']); ?>, hoja «ERPs by country», celda E3. Fecha de edición: 01/07/2026; revisión de fuente: 25/11/2026. Esta propuesta mantiene la prima de esa edición; no presume una actualización diaria.</p>
  <div class="rounded border bg-light p-3 mb-3"><strong>Construcción:</strong> Rm = Rf + prima de mercado<br><?php echo $precise($p['rf'],6).' % + '.$precise($raw['mature_erp_pct'],6).' % = '.$precise($p['rm'],6).' %'; ?></div>
  <table class="table table-sm"><tbody>
    <tr><th>Rm · retorno esperado construido</th><td><?php echo $precise($p['rm'],6); ?> %</td></tr>
    <tr><th>Menos Rf · base estimada</th><td><?php echo $precise($p['rf'],6); ?> %</td></tr>
    <tr class="table-light"><th>Prima que entra al CAPM: Rm − Rf</th><td><strong><?php echo $precise($p['market_premium'],6); ?> %</strong></td></tr>
  </tbody></table>
  <p class="mb-0">La resta recupera la prima publicada porque así construimos Rm. No es una segunda validación independiente de la prima. La prima país se calcula aparte para evitar incluirla tanto en Rm como en otra suma.</p>
</div></details>

<details class="card p-3 mb-3"><summary>3. Beta: sector elegido, fecha y efecto de la deuda</summary><div class="mt-3">
  <p><strong>Sector:</strong> Real Estate (Operations &amp; Services), conjunto global. Es la referencia propuesta por la actividad de administración de arriendos confirmada por el usuario. No se usa el sector de construcción o un fondo propietario de inmuebles.</p>
  <p><strong>Beta U: <?php echo $precise($raw['beta_u']); ?></strong> · fecha del conjunto: <strong>enero de 2026</strong> · revisión: 25/11/2026. <?php echo $primaryLink('Consultar la fila del sector en NYU',$p['sources']['beta']); ?> → columna «Unlevered beta», muestra de 752 empresas. Es una estimación sectorial publicada, no la beta medida por regresión de esta empresa.</p>
  <p>La columna «Unlevered beta corrected for cash» muestra otra medida. Esta propuesta usa 0,48 sin introducir un ajuste adicional por caja; no mezcla columnas ni promedia betas distintas.</p>
  <div class="rounded border bg-light p-3"><strong>Beta L = Beta U × [1 + (1 − T) × D/E]</strong><br>
    <?php echo $precise($raw['beta_u']).' × [1 + (1 − '.$precise(isset($inputs['impuesto_pct'])?(float)$inputs['impuesto_pct']/100:null).') × '.$money($b['debt']).' / '.$money($b['equity']).'] = '.$precise($pc['beta_l'],6); ?>
  </div>
  <p class="mt-3 mb-0">El negocio aporta el riesgo sectorial de Beta U. Su financiación modifica el riesgo de los accionistas y produce Beta L. D y E se toman del Balance de <?php echo $h($cutLabel.' · '.strtoupper($selectedIncomeProfile)); ?>; T sigue siendo un supuesto por confirmar.</p>
</div></details>

<details class="card p-3 mb-3"><summary>4. Prima país: cómo se convierte el riesgo soberano en prima de acciones</summary><div class="mt-3">
  <p>Se usa la misma edición de riesgo de julio; no se promedia un diferencial de tasas Colombia–EE. UU. con una aproximación de CDS. <?php echo $primaryLink('Fuente principal: archivo de riesgo de NYU',$p['sources']['risk']); ?>.</p>
  <div class="table-responsive"><table class="table table-sm"><thead><tr><th>Insumo publicado</th><th>Valor</th><th>Ubicación y fecha</th></tr></thead><tbody>
    <tr><td>Spread de incumplimiento Colombia</td><td><?php echo $precise($raw['default_spread_pct'],6); ?> %</td><td>«ERPs by country» D41 · edición 01/07/2026, corrección 09/07/2026.</td></tr>
    <tr><td>Multiplicador de volatilidad relativa acciones / bonos</td><td><?php echo $precise($raw['relative_volatility'],6); ?> veces</td><td>«ERPs by country» E6 · supuesto metodológico de la edición de julio.</td></tr>
  </tbody></table></div>
  <div class="rounded border bg-light p-3"><strong>Prima país = spread soberano × volatilidad relativa</strong><br><?php echo $precise($raw['default_spread_pct'],6).' % × '.$precise($raw['relative_volatility'],6).' = '.$precise($p['country_premium'],6).' %'; ?></div>
  <p class="mt-3 mb-0">El resultado coincide con la prima país publicada en F41. El spread resta al construir Rf; la prima de acciones se suma una vez al Ke. Son funciones y medidas distintas. Se asume exposición al riesgo de Colombia; una operación con exposición internacional requeriría revisar esa ponderación.</p>
</div></details>

<details class="card p-3 mb-3"><summary>5. Kd: de qué documento sale y cómo se calcula</summary><div class="mt-3">
  <div class="alert alert-warning"><strong>Kd usado en el informe: <?php echo $precise($inputs['kd_manual_pct']??null,6); ?> %.</strong> Es un supuesto manual; no lo hemos acreditado con contratos del corte. Última actualización del registro: <?php echo $h($inputs['updated_at']??'sin fecha'); ?>. Esa fecha no acredita la tasa contractual de octubre.</div>
  <p><strong>Qué debe entregar el analista:</strong> relación de cada crédito con entidad, contrato, cuenta contable, saldo de capital al cierre, tasa y su modalidad, índice y margen si es variable, extracto de octubre, tabla de pagos y cargos. No se divide el gasto financiero de un mes por toda la deuda del año para obtener esta tasa.</p>
  <ol><li>Obtener el costo anual antes de impuestos de cada financiación. Si el contrato expresa tasa mensual efectiva i, convertir con <code>(1 + i)^12 − 1</code>. Una tasa nominal anual j pagadera m veces usa <code>(1 + j/m)^m − 1</code>; no se tratan como si ya fueran EA.</li><li>Con comisiones iniciales o cargos relevantes, calcular el costo por los flujos: desembolso neto recibido frente a los pagos contractuales. Para flujos mensuales regulares, anualizar la tasa interna mensual. Interés efectivo y costo total pueden diferir.</li><li>Combinar costos anuales comparables ponderándolos por saldos de deuda del mismo corte. Para decisiones de nueva financiación, revisar además las cotizaciones y condiciones que tendría hoy la empresa.</li></ol>
  <div class="rounded bg-light border p-3"><strong>Kd ponderado = Σ (saldo del crédito × costo anual) / Σ saldos</strong></div>
  <?php $loanExample=$factorService->weightedDebtCost([['balance'=>100000000,'rate'=>12],['balance'=>50000000,'rate'=>18]]); ?>
  <p class="mt-3"><strong>Ejemplo ficticio:</strong> crédito A de $100 millones al 12 % EA y crédito B de $50 millones al 18 % EA.<br><code>(100 × 12 % + 50 × 18 %) / 150 = <?php echo $precise($loanExample['rate'],2); ?> %</code>. El promedio simple daría 15 % y desconocería que el crédito A pesa más.</p>
  <p><strong>Inventario que existe en el aplicativo:</strong> <?php echo (int)$inventory['count']; ?> créditos activos informados para <?php echo $selectedYear; ?>. Su tasa ponderada anual de referencia es <?php echo $pct($inventory['kd']); ?>. El inventario no conserva un saldo certificado por mes; por eso no se aplica automáticamente como Kd de octubre. Un inventario vacío no significa deuda cero.</p>
  <p class="mb-0">Kd se expresa antes de impuestos. El efecto fiscal se aplica después en WACC, una sola vez. Conocer Kd ayuda a comparar bancos, refinanciaciones, plazos y cargos; una cuota menor no demuestra un crédito más barato.</p>
</div></details>

<details class="card p-3 mb-3"><summary>6. Ke y WACC: operación completa, fechas y decisiones que permite</summary><div class="mt-3">
  <div class="alert alert-warning"><strong>Resultado condicionado, no aprobado.</strong> Se conserva el Kd manual y el efecto fiscal del registro solo como hipótesis. Las primas de tamaño y específica conservan los valores guardados; no se inventan compensaciones adicionales.</div>
  <div class="table-responsive"><table class="table table-sm"><tbody>
    <tr><th>Rm construido</th><td><?php echo $precise($p['rm'],6); ?> %</td></tr>
    <tr><th>Rf construida</th><td><?php echo $precise($p['rf'],6); ?> %</td></tr>
    <tr><th>Rm − Rf</th><td><?php echo $precise($p['market_premium'],6); ?> %</td></tr>
    <tr><th>Beta L calculada</th><td><?php echo $precise($pc['beta_l'],6); ?></td></tr>
    <tr><th>Prima país calculada</th><td><?php echo $precise($p['country_premium'],6); ?> %</td></tr>
    <tr><th>Prima tamaño / específica · supuestos guardados</th><td><?php echo $pct($inputs['prima_tamano_pct']??null).' / '.$pct($inputs['prima_especifica_pct']??null); ?></td></tr>
    <tr><th>D / E · base contable del corte</th><td><?php echo $money($b['debt']).' / '.$money($b['equity']); ?></td></tr>
    <tr><th>Peso de deuda / patrimonio</th><td><?php echo $pct($pc['wd']!==null?$pc['wd']*100:null).' / '.$pct($pc['we']!==null?$pc['we']*100:null); ?></td></tr>
    <tr><th>Kd antes de impuestos · hipótesis manual pendiente</th><td><?php echo $precise($inputs['kd_manual_pct']??null,6); ?> %</td></tr>
    <tr><th>T · hipótesis fiscal pendiente</th><td><?php echo $pct($inputs['impuesto_pct']??null); ?></td></tr>
    <tr class="table-light"><th>Ke = Rf + Beta L × (Rm − Rf) + primas</th><td><strong><?php echo $pct($pc['ke']); ?></strong></td></tr>
    <tr class="table-light"><th>WACC = We × Ke + Wd × Kd × (1 − T)</th><td><strong><?php echo $pct($pc['wacc']); ?></strong></td></tr>
    <tr><th>Sin efecto fiscal sobre intereses · mismo Ke</th><td><?php echo $pct($pc['wacc_no_tax']); ?></td></tr>
  </tbody></table></div>
  <?php if($pc['valid']): ?>
  <div class="border rounded bg-light p-3 mb-3"><strong>Ke, reemplazando cada símbolo:</strong><br>
    <?php echo $precise($p['rf'],6).' + '.$precise($pc['beta_l'],6).' × ('.$precise($p['rm'],6).' − '.$precise($p['rf'],6).') + '.$precise($p['country_premium'],6).' + '.$precise($inputs['prima_tamano_pct'],6).' + '.$precise($inputs['prima_especifica_pct'],6).' = '.$precise($pc['ke'],6).' %'; ?>
    <hr><strong>WACC, con pesos expresados como fracción:</strong><br>
    <?php echo $precise($pc['we'],6).' × '.$precise($pc['ke'],6).' + '.$precise($pc['wd'],6).' × '.$precise($inputs['kd_manual_pct'],6).' × (1 − '.$precise((float)$inputs['impuesto_pct']/100,6).') = '.$precise($pc['wacc'],6).' %'; ?>
    <p class="source mt-2 mb-0">Los resultados se calculan con toda la precisión de los insumos; los números de esta explicación se muestran redondeados a seis decimales.</p>
  </div>
  <?php endif; ?>
  <p>El 35 % tiene respaldo como tarifa general en el artículo 240; su aplicación a la empresa y el beneficio sobre intereses dependen del régimen y de la deducibilidad, entre otros requisitos. <?php echo $primaryLink('Consultar la norma en DIAN · artículos 240 y 118-1',$p['sources']['tax']); ?>. No se certifica el escudo fiscal con solo escribir una tarifa.</p>
  <?php if(!$pc['valid']): ?><p class="text-danger"><?php echo $h($pc['reason']); ?> Los datos faltantes no se completan con cero.</p><?php endif; ?>
  <p><strong>Para utilizar esta referencia faltan:</strong></p><ul><?php foreach($p['pending']as$pending): ?><li><?php echo $h($pending); ?></li><?php endforeach; ?></ul>
  <p class="mb-0">Este escenario mezcla deliberadamente fuentes de frecuencia distinta, todas identificadas: TES del 30 de octubre; riesgo y prima de mercado de julio; beta sectorial de enero; Balance del corte y supuestos manuales vigentes. No es una serie histórica mensual de mercado. Fuentes revisadas el 25/11/2026.</p>
</div></details>
<?php endif; ?>

<?php require __DIR__.'/financiacion_decisiones.php'; ?>

<section class="card mt-3"><div class="card-body"><h3 class="h5">Para qué sirve al tomar decisiones</h3>
  <div class="row g-3"><div class="col-md-6"><h4 class="h6">Invertir y valorar</h4><p>WACC sirve como tasa de descuento de flujos libres para la empresa cuando moneda, riesgo y horizonte son coherentes. Permite calcular VPN de una inversión. Ke corresponde a flujos para los accionistas. Un proyecto de riesgo distinto requiere revisar su tasa.</p></div><div class="col-md-6"><h4 class="h6">Financiar y cuidar la caja</h4><p>Kd permite comparar el costo de alternativas de crédito; el calendario de pagos permite comprobar si caben en caja. WACC combina deuda y recursos propios: reducirlo asumiendo más deuda no demuestra que la empresa pueda pagar las cuotas.</p></div></div>
  <p class="mb-0"><strong>Utilidades y dividendos:</strong> WACC no es una tasa de reparto ni determina dinero disponible. Para dividendos se revisan utilidades distribuibles y caja propia después de operación, impuestos, deuda, inversiones y margen de seguridad. Una tasa anual tampoco se compara directamente con la rentabilidad de un solo mes.</p>
</div></section>
