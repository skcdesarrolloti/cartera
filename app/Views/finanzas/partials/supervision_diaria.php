<section id="control-diario" hidden style="scroll-margin-top:210px">
<h2>Control diario · <?= $sales?'Ventas':'Arriendos' ?></h2>
<nav aria-label="Controles de Supervisión">
<a class="btn" href="#control-diario">Cómo trabajar</a>
<a class="btn" href="#preventive">1. Tickets en tránsito</a>
<a class="btn" href="#presupuestos-supervision">2. Contacto y presupuesto</a>
<a class="btn" href="#auditar17">3. Descartes y recuperación</a>
</nav>
<style>
#control-diario [hidden],#control-diario[hidden],body.daily-review main>section:not(#control-diario){display:none!important}
#control-diario nav a[aria-current]{background:#006f68;color:white}
#control-diario .daily-guide{display:grid;gap:12px;grid-template-columns:repeat(auto-fit,minmax(min(220px,100%),1fr));margin:16px 0}
#control-diario .daily-guide article{background:#eff7f8;padding:16px;border-radius:9px}
#control-diario .daily-guide p{margin:5px 0 12px}
#control-diario [data-daily]{scroll-margin-top:260px}
</style>
<div data-daily="control-diario">
<p>Elija una tarea según la situación del cliente. Si seleccionó todo el año, los controles operativos inician en el último mes disponible. Compruebe el período de cada consulta.</p>
<div class="daily-guide">
<article><h3>¿El negocio sigue abierto?</h3><p>Al iniciar la jornada, revise las alertas por hora en Comercial, incluidas las de meses anteriores. En la lista mensual filtre por «Revisar». Confirme la última conversación y acuerde el próximo paso.</p><a href="#preventive">Revisar tickets abiertos</a></article>
<article><h3>¿Falta saber qué necesita?</h3><p>Revise a diario los intentos, las conversaciones y los presupuestos confirmados. Pida al consultor completar el dato en Comercial. Si falta oferta, solicite apoyo a Mercadeo.</p><a href="#presupuestos-supervision">Ver solicitudes pendientes</a></article>
<article><h3>¿Se descartó la solicitud?</h3><p>Revise primero las solicitudes de visita y los descartes sin soporte. Verifique el motivo y la autorización. Si hay interés, asigne la recuperación y compruebe el resultado.</p><a href="#auditar17">Auditar descartes</a></article>
</div>
<h3>¿Cómo cerrar el seguimiento?</h3>
<p>Registre la gestión una sola vez en la tarea original. Si interviene la analista, acuerden quién contactará al cliente. En la reunión mensual revise qué avanzó y deje dos compromisos con fecha, uno del consultor y otro de la empresa.</p>
<a class="btn" href="<?= $sales?'#resumen':'#equipo' ?>">Elegir consultor en Equipo comercial</a>
</div>
<?php require __DIR__.'/seguimiento21.php'; ?>
</section>
