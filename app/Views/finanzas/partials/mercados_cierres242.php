<?php
$today242=new DateTimeImmutable('now',new DateTimeZone('America/Bogota'));
$future242=$year*100+($m?:1)>(int)$today242->format('Ym');
$last242=$today242->modify('first day of this month')->modify('-1 month');
$ref242=(int)$last242->format('Y')-(int)($m>(int)$last242->format('n'));
?>
<style>
#demostrado24 [hidden]{display:none!important}
#demostrado24 [aria-pressed=true]{background:#006d66;color:white;outline:none}
#demostrado24 .intro242{padding:16px;background:#eef6fa;border-radius:10px;max-width:98ch}
#demostrado24 .intro242 p:last-child{margin-bottom:0}
#demostrado24 .selectors242{display:flex;flex-wrap:wrap;gap:12px;align-items:end;margin:12px 0}
#demostrado24 .selectors242 select{display:block;max-width:190px}
#demostrado24 .ask242{border-radius:50%;padding:2px 6px;background:white}
#demostrado24 [popover]{max-width:min(400px,85vw);border:1px solid #bcd1df;border-radius:10px;color:#163a5d}
#demostrado24 caption{text-align:left;padding:10px 0;font-weight:bold}
#demostrado24 [data-count]{background:#e5f6f1;border-left:4px solid #00766b;padding:12px}
</style>
<h2 class="market-period"><span class="market-heading-only">2.4.2 Potencial comercial demostrado</span><?= $h($m?$range:($year===(int)$today242->format('Y')?'Al '.$today242->format('d/m'):'Todo el año')) ?> <?= $year ?></h2>
<nav aria-label="Análisis de negocios concretados">
<?php foreach(['intro'=>'2.4.2.1 Generalidades','mix'=>'2.4.2.2 Negocios y participación','zones'=>'2.4.2.3 Barrios y segmentos','rates'=>'2.4.2.4 Valor y rotación','pivot'=>'2.4.2.5 Tabla dinámica','quality'=>'2.4.2.6 Cobertura y fuentes'] as $id242=>$title242): ?>
<button type="button" data-view242="<?= $id242 ?>" aria-pressed="<?= $id242==='intro'?'true':'false' ?>"><?= $title242 ?></button>
<?php endforeach ?>
</nav>
<div data-intro242 class="intro242">
<b>¿En qué segmentos ha logrado SKC concretar negocios?</b>
<p><b>Definición.</b> El potencial demostrado se apoya en <?= $sales?'ventas propias con soporte confirmado':'contratos de arriendo entregados' ?>. El 2.4.1 ayuda a explorar mercados con pocas señales. Aquí se estudia dónde ya hubo un resultado comercial.</p>
<p><b>Objetivo.</b> Reconocer qué combinación de barrio, tipo, área y destinación aporta volumen, valor por m² y agilidad de colocación. En vivienda revise cada estrato. En comercio compare por separado locales, oficinas y bodegas.</p>
<p><b>Alcance.</b> Cada negocio se cuenta por su fecha de ejecución y una sola vez. Un inmueble puede generar distintos contratos a lo largo del tiempo. <?= $sales?'Se apartan las ventas de terceros y las propias sin confirmar. El valor vendido no es la comisión de SKC.':'El canon es mensual, sin administración. La suma de cánones corresponde al valor mensual contratado en las entregas del período.' ?></p>
<p><b>Cómo usarlo.</b> Identifique dónde se repiten los cierres y compare su valor y días en vitrina con segmentos similares. Por ejemplo, tres cierres a buen precio con poca exposición merecen revisión junto con el inventario actual. Una sola operación tiene poco respaldo para proyectar una meta.</p>
<p><b>Para Mercadeo.</b> Contraste el resultado con la demanda y los inmuebles disponibles. Las iniciativas se registran en Acciones de Mercadeo. El histórico por sí solo no determina cuántos inmuebles captar.</p>
</div>
<p id="closed242" data-report-market="negocios" aria-live="polite"><?= $future242?'Período futuro. Todavía no hay resultados ejecutados.':'Consultando los cierres de Reportes Gerenciales…' ?></p>
<?php if($future242): ?><a class="btn" data-past242 href="?<?= $h(http_build_query(['view'=>'markets','focus'=>'demand','line'=>$line,'year'=>$ref242,'month'=>$m])) ?>#demostrado24">Consultar <?= $m?$h($range):'el histórico de' ?> <?= $ref242 ?></a><?php endif ?>
<div id="work242" hidden>
<p data-context></p>
<div class="selectors242" data-filters></div>
<div class="selectors242" data-axes></div>
<p data-count></p>
<div class="scroll"><table><caption></caption><thead></thead><tbody></tbody></table></div>
<p data-foot></p>
</div>
<script>
<?php require __DIR__.'/closed242.js'; ?>
</script>
