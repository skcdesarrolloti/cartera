<?php
$legalPath = dirname(__DIR__,3) . '/Data/academia_patrimonio_normas.json';
$legalTexts = is_file($legalPath) ? json_decode((string)file_get_contents($legalPath),true,512,JSON_THROW_ON_ERROR) : [];
$legalArticles = [
  '48'=>['Participaciones y dividendos','Regula el tratamiento fiscal en las condiciones del artículo. No significa que todo dividendo esté libre de impuestos para cualquier socio.'],
  '49'=>['Cálculo fiscal de utilidades distribuibles','Define el cálculo fiscal de utilidades con tratamiento especial. Este cálculo no demuestra que exista caja disponible ni autoriza por sí solo un reparto.'],
  '242'=>['Dividendos de personas naturales residentes','Distingue la tributación y la retención para personas naturales residentes y sucesiones ilíquidas. La retención no equivale necesariamente al impuesto definitivo.'],
  '242-1'=>['Dividendos entre sociedades nacionales','Revisa la retención y sus excepciones cuando el beneficiario es una sociedad nacional. No traslades automáticamente las reglas de personas naturales.'],
  '245'=>['Dividendos de beneficiarios del exterior','Debe identificarse el beneficiario, el origen de las utilidades y el tratamiento o convenio aplicable.'],
  '254-1'=>['Descuento tributario por dividendos','Es un descuento sujeto a condiciones para personas naturales residentes y sucesiones ilíquidas; no constituye una exención general del dividendo.'],
];
?>
<section class="card shadow-sm mb-3" data-academia-dividendos>
  <div class="card-body">
    <h3 class="h6">Academia tributaria · resumen y texto de los artículos</h3>
    <p class="small text-muted">Haz clic en el título de cada artículo para abrirlo o cerrarlo. Dentro encontrarás su resumen y otro desplegable con el texto legal. Consulta verificada el 24 de noviembre de 2026.</p>
    <div class="d-flex flex-wrap gap-2 mb-3" role="group" aria-label="Controles de la academia">
      <button type="button" class="btn btn-outline-primary btn-sm" data-academia-accion="articulos">Abrir artículos</button>
      <button type="button" class="btn btn-outline-secondary btn-sm" data-academia-accion="textos">Abrir textos legales</button>
      <button type="button" class="btn btn-outline-secondary btn-sm" data-academia-accion="cerrar">Cerrar todo</button>
    </div>
    <?php foreach ($legalArticles as $article=>$info): ?>
      <details class="border rounded mb-2" data-academia-articulo <?php echo (string)$article==='48'?'open':''; ?>>
        <summary class="fw-semibold p-3">Artículo <?php echo $h((string)$article); ?> del ET · <?php echo $h($info[0]); ?> <span class="small text-muted">(clic para abrir/cerrar)</span></summary>
        <div class="px-3 pb-3">
          <p class="small"><strong>En palabras sencillas:</strong> <?php echo $h($info[1]); ?></p>
          <details class="border rounded bg-light" data-academia-texto>
            <summary class="p-3 fw-semibold text-primary">Ver texto literal completo del artículo <?php echo $h((string)$article); ?> · abrir/cerrar</summary>
            <div class="p-3 pt-0 small" data-texto-legal>
              <?php foreach ((array)($legalTexts[$article]['blocks'] ?? []) as $block): ?>
                <?php if ($block['type']==='table'): ?><div class="table-responsive"><table class="table table-sm table-bordered"><tbody>
                  <?php foreach ($block['rows'] as $tableRow): ?><tr><?php foreach ($tableRow as $cell): ?><td><?php echo $h((string)$cell); ?></td><?php endforeach; ?></tr><?php endforeach; ?>
                </tbody></table></div>
                <?php else: ?><p><?php echo $h((string)$block['text']); ?></p><?php endif; ?>
              <?php endforeach; ?>
              <?php if (empty($legalTexts[$article]['blocks'])): ?><p>No está disponible el texto legal en esta instalación. Debe incluirse el archivo de textos de la entrega.</p><?php endif; ?>
              <p class="text-muted mb-0">Fuente: articulado compilado por la DIAN, Estatuto Tributario, artículo <?php echo $h((string)$article); ?>. <?php if (!empty($legalTexts[$article]['additional_source'])): ?>Contrastado también con <?php echo $h($legalTexts[$article]['additional_source']); ?>. <?php endif; ?>Se omiten las notas editoriales y la legislación anterior del portal; se conservan el texto normativo, los parágrafos y las tablas del artículo consultado.</p>
            </div>
          </details>
        </div>
      </details>
    <?php endforeach; ?>
    <details class="border rounded mb-2" data-academia-articulo>
      <summary class="fw-semibold p-3">DIAN · Concepto 017653, interno 1845 de 2026 · regla concreta</summary>
      <div class="px-3 pb-3 small">
        <p><strong>Qué resuelve:</strong> cuotas de dividendos para una persona natural residente, sobre utilidades desde 2017, en el caso planteado de distribución en 2023.</p>
        <p><strong>Regla:</strong> determinar en qué año se paga o se vuelve exigible cada cuota. Acumular los dividendos relevantes de ese año; dividirlos en cuotas no crea un umbral separado por cuota. El acuerdo de reparto no hace exigibles inmediatamente cuotas cuyo plazo todavía no vence.</p>
        <p><strong>Retención del caso:</strong> 0 % hasta 1.090 UVT y 15 % sobre el exceso. Tras superar el umbral, las siguientes cuotas exigibles del mismo año quedan sujetas a la retención correspondiente.</p>
        <p><strong>Ejemplo ilustrativo:</strong> dos cuotas exigibles del mismo año, de 600 UVT cada una, suman 1.200 UVT; el exceso es 110 UVT y la retención es 16,5 UVT.</p>
        <p>No es una tarifa definitiva para todos los socios. Las utilidades gravadas tienen un tratamiento previo adicional.</p>
        <details class="border rounded p-2" data-academia-texto><summary class="fw-semibold">Leer la frase textual clave</summary><blockquote class="mt-2 mb-1">«se debe determinar en qué periodo gravable se hace exigible cada una de ellas»</blockquote></details>
        <p class="text-muted mt-2 mb-0">Fuente: DIAN, Concepto 017653 / interno 1845, 30 de septiembre de 2026, numerales 8 a 13. Consulta: 24 de noviembre de 2026.</p>
      </div>
    </details>
    <details class="border rounded p-3 mb-2" data-academia-articulo><summary class="fw-semibold">Artículo 38 de la Ley 1258 de 2008 — particularidades de la SAS</summary><p class="small mt-2 mb-0">Las reglas de los artículos 155 y 454 del Código de Comercio no se aplican a las SAS salvo disposición estatutaria en contrario. Deben revisarse estatutos, estados financieros, pérdidas, reservas y aprobación del órgano competente antes de proponer el reparto.</p></details>
    <details class="border rounded p-3 mb-2" data-academia-articulo><summary class="fw-semibold">Contabilidad — dividendos, patrimonio y utilidad</summary><p class="small mt-2 mb-0">Los dividendos ordinarios son distribuciones a propietarios y no gastos operativos. Su reconocimiento puede reducir patrimonio y crear una obligación antes del pago. La capitalización conserva recursos y cambia su composición; no implica por sí sola ahorro fiscal. Referencia conceptual: material educativo IFRS, módulos 6 y 22.</p></details>
    <details class="border rounded p-3" data-academia-articulo><summary class="fw-semibold">Flujo disponible y comparación neutral de políticas</summary><p class="small mt-2 mb-0">El flujo para los socios se estudia después de impuestos, reinversión y necesidades de deuda. Una política residual busca preservar esos recursos; una estable busca previsibilidad; un porcentaje comparte el resultado; una mixta combina una base y un extra. Ninguna se recomienda automáticamente: se comparan con las mismas inversiones, financiación, calendario, caja mínima y utilidades disponibles. Referencia conceptual: Aswath Damodaran, NYU, flujo libre para el accionista.</p></details>
  </div>
</section>
<script>
(function(){
  const block=document.currentScript.previousElementSibling;
  block.addEventListener('click',function(event){
    const button=event.target.closest('[data-academia-accion]');
    if(!button)return;
    const action=button.dataset.academiaAccion;
    block.querySelectorAll('details').forEach(function(item){
      if(action==='cerrar')item.open=false;
      else if(action==='textos' || item.hasAttribute('data-academia-articulo'))item.open=true;
    });
  });
})();
</script>
