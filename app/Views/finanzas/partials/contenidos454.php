<?php
$contents454=[
'arriendo'=>[
    'Instagram'=>[
        '1 reel semanal y 2 historias por semana',
        'Arrendatarios que comparan barrios y propietarios con vivienda disponible.',
        'Muestre el recorrido, el área y el valor mensual con canon y administración separados. Use las historias para responder preguntas y alternar necesidades del 3.2.',
        'Comparación de dos opciones con transporte y mudanza. Para el propietario, rango orientativo de canon.',
        '«Escriba MUDANZA con su barrio y presupuesto» o «Pida su referencia de canon».'],
    'Facebook'=>[
        '2 publicaciones por semana',
        'Familias, comerciantes y propietarios del sector.',
        'Publique una ficha con disponibilidad confirmada y una comparación de dos alternativas. Cada dos semanas sustituya la comparación por una solicitud real de captación.',
        'Lista de requisitos y opciones ajustadas al presupuesto. Para locales, ficha de área, acceso y uso por verificar.',
        '«Solicite la lista para visitar» o «¿Tiene un inmueble con estas características?»'],
    'YouTube'=>[
        '1 recorrido semanal y 1 guía al mes',
        'Personas que planean mudarse y propietarios que preparan su inmueble.',
        'Grabe el acceso y la distribución. Explique qué incluye el canon. Dedique la guía a los costos de ingreso o a cómo preparar el inmueble para las visitas.',
        'Ficha del costo mensual y gastos iniciales, o lista de preparación para publicar.',
        '«Abra la ficha de la descripción y solicite una visita».'],
    'TikTok'=>[
        '1 video corto semanal',
        'Personas que buscan su primer arriendo.',
        'Responda una pregunta por video. Ejemplo: ¿qué pago además del canon? Muestre los componentes con un caso vigente y sin datos de clientes.',
        'Guía breve para calcular el presupuesto del primer mes.',
        '«Pida la guía PRIMER MES por mensaje privado».'],
],
'venta'=>[
    'Instagram'=>[
        '1 reel semanal y 2 historias por semana',
        'Compradores de vivienda y propietarios que consideran vender.',
        'Compare dos viviendas del mismo sector y rango de área. Muestre precio, metros, estado y parqueadero. Alterne recorridos de estratos 5 y 6 con perfiles priorizados en 3.2.',
        'Ficha de comparables para el comprador y rango orientativo de venta para el propietario.',
        '«Pida la comparación» o «Solicite una orientación de precio para su inmueble».'],
    'Facebook'=>[
        '2 publicaciones por semana',
        'Familias, dueños de locales y aliados del barrio.',
        'Publique una ficha de vivienda o comercio y una guía para comprar. Cada dos semanas sustituya la guía por un perfil de venta requerido, con barrio, área y rango de precio.',
        'Lista de documentos para iniciar la venta y revisión de características frente a la demanda vigente.',
        '«Comparta esta invitación con el propietario para que él nos contacte».'],
    'YouTube'=>[
        '1 recorrido semanal y 1 guía al mes',
        'Compradores que evalúan alternativas, inversionistas y vendedores.',
        'Explique cómo comparar precio por m², administración y estado. En la guía alterne vivienda y comercio. Identifique por separado precios publicados y cierres comprobados.',
        'Ficha comparativa o estimación del ingreso neto del vendedor usando el simulador de Comercial.',
        '«Solicite la ficha del inmueble» o «Pida su simulación de ingreso neto».'],
    'TikTok'=>[
        '1 video corto semanal',
        'Compradores primerizos y personas que exploran sectores.',
        'Muestre qué cambia con el mismo presupuesto en dos barrios. Destaque una diferencia verificable, como área útil o parqueadero.',
        'Lista de preguntas para comparar dos inmuebles durante la visita.',
        '«Pida la lista VISITA por mensaje privado».'],
]];
?>
<div id="content454">
<h3>4.5.4 · Plan de contenidos 2027</h3>
<p><strong>Construimos confianza, protegemos su patrimonio.</strong> Cada pieza debe resolver una duda concreta y ofrecer un único paso siguiente. Elija una sola invitación según el público.</p>
<nav class="owner-tabs" aria-label="Operación del plan de contenidos">
<?php foreach(['arriendo'=>'Arriendos','venta'=>'Ventas'] as $mode454=>$caption454): ?>
<button type="button" data-content454="<?= $mode454 ?>" aria-pressed="<?= $mode454===$line?'true':'false' ?>"><?= $caption454 ?></button>
<?php endforeach ?>
</nav>
<?php foreach($contents454 as $mode454=>$items454): ?>
<div data-plan454="<?= $mode454 ?>" <?= $mode454===$line?'':'hidden' ?>>
<p><b><?= $mode454==='venta'?'Ventas · Priorizar a propietarios y compradores en Instagram.':'Arriendos · Probar Facebook para solicitudes e Instagram para recorridos.' ?></b> Frecuencia propuesta por operación. TikTok empieza como prueba de contactos sin cuota de captación en el piloto inicial.</p>
<?php foreach($items454 as $network454=>[$frequency454,$who454,$what454,$value454,$cta454]): ?>
<details style="padding:12px 0;border-bottom:1px solid #dae5ed">
<summary style="cursor:pointer"><strong><?= $h($network454) ?></strong> · <?= $h($frequency454) ?></summary>
<p><b>Para quién.</b> <?= $h($who454) ?></p>
<p><b>Qué publicar.</b> <?= $h($what454) ?></p>
<p><b>Beneficio propuesto.</b> <?= $h($value454) ?></p>
<p><b>Invitación.</b> <?= $h($cta454) ?></p>
</details>
<?php endforeach ?>
</div>
<?php endforeach ?>
<details><summary>Prueba de cuatro semanas · Qué adaptar de la competencia</summary>
<p><b>Arriendos · TikTok.</b> Adaptar la ficha de Vélez Palomino y la pregunta de Brisas del Mar. Versión A abre con el recorrido habitual. Versión B abre con Guardián preguntando «¿Cuánto pagaría al mes por vivir aquí?». Muestre canon, administración y total, con el mismo inmueble y duración en ambas versiones. Cierre en ambas con «Pida el desglose y agende una visita».</p>
<p><b>Ventas · YouTube.</b> Adaptar los títulos de Ortega y la comparación de Habitar Caribe. Contraste el título habitual con «¿Qué compra con este presupuesto en este barrio?». Use cifras verificadas y el mismo recorrido. Invite en ambos a solicitar la ficha de comparables. Conserve el código en la descripción.</p>
<p><b>Propietarios.</b> Como Araújo &amp; Segovia, separe arriendo y venta. En las piezas semanales pruebe una pregunta sobre el costo de vacancia o el ingreso neto y ofrezca solo el beneficio vigente en 5.5. Mida inmuebles recibidos y publicados por separado.</p>
<p>En lugar de añadir publicaciones, use los espacios de enero. Forme dos pares de fichas similares por operación. Alterne A y B cada semana, con horario y pauta equivalentes. Si ambas versiones usan la misma ficha, confirme que sigue disponible. Identifique cada versión por separado. A los 7 días registre vistas y solicitudes válidas. A los 30 revise visitas realizadas, captaciones y cierres. Siga los negocios posteriores en Comercial.</p>
<p>Compare solicitudes únicas atribuibles × 1.000 ÷ vistas con la misma antigüedad y red. Si faltan vistas, referencias o contactos depurados, deje el indicador pendiente. Un aumento de vistas sin solicitudes exige revisar la oferta y la invitación. Repita la prueba antes de escalar si la muestra es pequeña o los resultados se contradicen.</p>
</details>
<h4>Cómo producir la semana sin repetir trabajo</h4>
<p><b>Lunes.</b> Oferta selecciona una ficha cotizable por línea según 3.2 y 4.7. Confirma precio, disponibilidad, permisos de imagen y una necesidad de captación. Si la ficha pierde vigencia, sustituya el recorrido por una guía.</p>
<p><b>Martes y miércoles.</b> Mercadeo prepara dos recorridos en total, uno por operación. De cada grabación salen el video de YouTube, el reel, el corto y la ficha de Facebook. Adapte el inicio a la pregunta de cada público.</p>
<p><b>Jueves.</b> Prepare una pieza semanal para propietarios alternando arriendo y venta. Úsela en las historias y en la segunda publicación de Facebook de esa línea. En la otra línea publique la comparación o guía prevista. Las historias complementan estas piezas.</p>
<p><b>Viernes.</b> Comercial registra la respuesta en Llamadas y revisa visitas y captaciones. Mercadeo comprueba el primer medio y concilia los registros pendientes. Una publicación sin respuestas verificables requiere revisar primero el enlace y el registro.</p>
<details><summary>Beneficios, trazabilidad y revisión trimestral</summary>
<p>Antes de prometer una entrega, confirme en 5.3 los permisos de contacto y en 5.5 la vigencia, el responsable y las condiciones del beneficio. Las nuevas guías requieren aprobación. El rango de valor es orientativo y sin certificación. Si faltan comparables, explique la limitación y omita el rango.</p>
<p>Asigne una referencia de campaña y una de pieza por red, operación y versión. Use Generador UTM y conserve la referencia en WhatsApp y Llamadas. Evite datos personales en enlaces y comentarios. Hasta que Comercial confirme el vínculo, deje la atribución por pieza pendiente.</p>
<p>En enero pruebe durante cuatro semanas dos invitaciones alternadas para un mismo tipo de inmueble, con una sola por publicación. Compare respuestas a igual antigüedad. En marzo, junio, septiembre y diciembre revise contactos únicos cuando estén disponibles, captaciones, conversión y calidad en 4.5.4. Si faltan datos, repare el registro. Si hay consultas sin visita, revise ficha y seguimiento. Si hay captaciones o cierres trazables, repita el formato antes de aumentar la pauta.</p>
</details>
</div>
