<!doctype html>
<html lang="es"><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Preparando el informe · Etapa <?= (int)$step ?> · SKC</title>
<style>body{background:#edf4f8;color:#123653;font:1rem system-ui;margin:0}main{max-width:32rem;margin:12vh auto;padding:2rem;background:white;border-radius:1rem}progress{width:100%;accent-color:#007e77}h1{font-size:1.35rem}</style>
<main role="status"><small>SKC · Inteligencia inmobiliaria</small>
<h1>Preparando el informe · Etapa <?= (int)$step ?></h1>
<progress aria-label="Consultando Reportes"></progress>
<?php if(isset($queries['detail']['year'])&&($queries['detail']['route']??'')==='reportes/tickets/conversion/detalle'): ?>
<p>Consultando solicitudes de <?= (int)$queries['detail']['year'] ?><?= isset($queries['prior22'])?' y '.(int)$queries['prior22']['year']:'' ?>.</p>
<?php elseif(isset($queries)&&in_array('ejecucion/mensual',array_column($queries,'route'),true)): ?>
<p>Verificando los negocios del período y del año anterior.</p>
<?php endif ?>
<p>Conservamos los filtros y los datos recibidos. La consulta continuará automáticamente.</p>
<noscript><a href="">Continuar consulta</a></noscript></main>
<script>setTimeout(()=>location.reload(),80)</script></html>
