<?php
$channels454=[
'Instagram'=>['Captar propietarios con ejemplos del sector','Recorridos con canon y gastos','Comparables, precio por m² y evolución con fechas','1 reel y 2 historias por semana'],
'Facebook'=>['Recuperar consultas y captaciones de barrio','Disponibilidad y solicitudes de 3.2','Vivienda, comercio y referidos','2 publicaciones por semana'],
'YouTube'=>['Convertir vistas en consultas y visitas','Recorridos y costos de mudanza','Alternativas e ingreso neto del vendedor','1 recorrido semanal y 1 guía mensual'],
'TikTok'=>['Validar contactos antes de asignar captaciones','Primer arriendo y gastos de entrada','Qué cambia entre barrios con el mismo presupuesto','1 video semanal'],
'LinkedIn'=>['Conseguir reuniones con empresas e inversionistas','Oficinas, locales, bodegas y vivienda para traslados','Inmuebles comerciales y alternativas de inversión','2 publicaciones al mes']
];
?>
<details open><summary><strong>1. ¿Qué vamos a publicar y para qué?</strong></summary>
<p>El formato es la manera de presentar la idea. El objetivo es el resultado que esperamos. Una vista indica exposición. Un contacto requiere una solicitud identificable. Una captación exige una ficha nueva. Comercial confirma el cierre.</p>
<div style="overflow-x:auto"><table style="width:100%;white-space:normal"><thead><tr><th>Red</th><th>Objetivo</th><th>Arriendos</th><th>Ventas</th><th>Frecuencia por operación</th></tr></thead><tbody>
<?php foreach($channels454 as $channel454=>$cells454): ?><tr><?php foreach([$channel454,...$cells454] as $cell454): ?><td style="white-space:normal;text-align:left;vertical-align:top;padding:8px"><?= htmlspecialchars($cell454) ?></td><?php endforeach ?></tr><?php endforeach ?>
</tbody></table></div>
<p>LinkedIn inicia como prueba orgánica de enero a marzo de 2027. Se alternan las operaciones, cuatro publicaciones al mes en total. Las metas de las otras cuatro redes se conservan. Revisar las reuniones obtenidas antes de asignar cuota o pauta.</p>
</details>
<details><summary><strong>2. ¿Qué gana el cliente al contactarnos?</strong></summary>
<div style="overflow-x:auto"><table style="width:100%;white-space:normal"><thead><tr><th>Público</th><th>Pregunta del cliente</th><th>Beneficio propuesto</th></tr></thead><tbody>
<?php foreach([
['Propietario que desea arrendar','¿Cuánto podría recibir mensualmente por mi inmueble?','Rango de canon, administración y gastos por separado.'],
['Propietario que desea vender','¿Cuánto podría valer mi inmueble?','Rango orientativo con comparables fechados, sin certificación.'],
['Arrendatario','¿Cuánto me cuesta realmente mudarme?','Comparación de dos opciones con transporte y gastos iniciales.'],
['Comprador','¿Qué puedo comprar con mi presupuesto?','Selección de inmuebles disponibles con diferencias de área y ubicación.'],
['Inversionista','¿Qué alternativas de inversión puedo comparar?','Precios por m² por rango de área, gastos y escenarios de vacancia.'],
['Vendedor','¿Cuánto dinero me quedaría después de vender?','Simulación del ingreso neto con gastos y supuestos visibles.'],
['Aliados y referidos','¿Cómo puedo ayudar a encontrar un inmueble?','Necesidades vigentes para compartir con el propietario.'],
['Empresas y directivos','¿Qué ubicación se ajusta a nuestra operación?','Dos alternativas con accesos, costos y requisitos de adecuación.']
] as $benefit454): ?><tr><?php foreach($benefit454 as $cell454): ?><td style="white-space:normal;text-align:left;vertical-align:top;padding:8px"><?= htmlspecialchars($cell454) ?></td><?php endforeach ?></tr><?php endforeach ?>
</tbody></table></div>
<p>Confirmar permisos en 5.1.3 y vigencia del beneficio en 5.2.1 antes de ofrecerlo. El propietario puede solicitar primero la orientación de precio y luego la simulación de ingreso neto.</p>
</details>
