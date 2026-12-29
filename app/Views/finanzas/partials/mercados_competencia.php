<style>
.advisor-menu #open-competition{background:transparent;border:none;color:#496179;padding:9px 2px;font-family:inherit;font-size:14px;font-weight:600;cursor:pointer}
.advisor-menu #open-competition:hover{color:#00776d}
#competition-scope{width:min(900px,88vw);box-sizing:border-box;max-height:82vh;border:1px solid #c7dfec;border-radius:14px;color:#153d5b;padding:24px;line-height:1.5;white-space:normal}
#competition-scope::backdrop{background:#102f4966}
#competition-scope li{margin:8px 0}
#competition-scope table{width:100%;border-collapse:collapse;font-size:.93rem;white-space:normal}
#competition-scope :is(td,th){padding:8px;text-align:left;white-space:normal;border-bottom:1px solid #dae5ed}
#competition-scope summary{cursor:pointer;font-weight:bold;padding:12px 0}
#competition-scope th{background:#eef6fa}
</style>
<dialog id="competition-scope" aria-labelledby="competition-title">
<h2 id="competition-title">4. Competencia</h2>
<h3>4.1 Inmobiliarias de referencia en Cartagena</h3>
<p>Buscamos dónde hay oferta para los perfiles que le faltan a SuCasa. Elegimos diez firmas por su presencia pública en vivienda, comercio o captación local. La selección inicial no mide cuota de mercado.</p>
<p data-need4 hidden style="background:#eef8f7;padding:12px"></p>
<p><small>Revisión del 29/12/2026 · Muestra manual de publicaciones y servicios. Los precios son de oferta. Verifique vigencia y condiciones en la fuente.</small></p>
<?php
$firms4=[
 ['Araújo &amp; Segovia','Consignación en arriendo','Comparar estudio de mercado, garantías y condiciones para propietarios.'],
 ['Arenas','Parque Heredia · #91253 · $1.200.000','Validar la equivalencia con Ternera y la administración de $218.000.','arriendo','Parque Heredia','Apartamento',1200000,''],
 ['Asesorar','Blas de Lezo · #10386668 · $1.200.000','Estrato 3, 70 m² y dos alcobas. Confirmar disponibilidad y administración.','arriendo','Blas de Lezo','Apartamento',1200000,'3'],
 ['ACR','Comercio e industria','Contrastar oficinas, bodegas y lotes por uso y acceso.'],
 ['Inverfin','Centro · #168-4257','Confirmar la modalidad. El encabezado indica arriendo y la descripción menciona venta.'],
 ['Inversiones Carazo','Torices · #10635339 · $1.900.000','Comparar vivienda de estrato 3, 52 m² y tres alcobas.','arriendo','Torices','Apartamento',1900000,'3'],
 ['Domus','Zona Norte','Revisar venta en Serena del Mar y Laguna Club por proyecto.'],
 ['IBR','Castillogrande · #2908 · $600.000.000','Contrastar 118 m², tres habitaciones y estrato por confirmar.','venta','Castillogrande','Apartamento',600000000,''],
 ['Nicanor Carazo Realtors','Manga · #10236669 · $11.500.000','Comparar oficinas de 160 m² y confirmar los gastos incluidos.','arriendo','Manga','Oficina',11500000,'5'],
 ['Cartagena Inmuebles','Crespo · 63 m² · $550.000.000','Verificar uso permitido y condiciones para rentas cortas.','venta','Crespo','Apartamento',550000000,'']
];
$urls4=["https://www.araujoysegovia.com/consignar/arriendo/cartagena/","https://arenasinmobiliaria.co/inmuebles/apartamento-en-arriendo-en-ternera-91253/","https://www.metrocuadrado.com/inmueble/arriendo-apartamento-cartagena-de-indias-blas-de-lezo-2-habitaciones-1-banos/3967-M7156356","https://acrinmobiliaria.com/","https://inmobiliariainverfin.com/alquileres/?simi_codigo=168-4257","https://invcarazo.com/apartamento-arriendo-torices-cartagena-de-indias/10635339","https://domusinmobiliaria.co/","https://www.ibrinmobiliaria.com/propiedades/apartamento-en-venta-en-castillogrande-1658","https://nicanorcarazorealtor.com/oficina-alquiler-zona-turistica-manga-cartagena-de-indias/10236669","https://cartagenainmuebles.com.co/inmuebles/142-apartamento-para-venta-en-crespo-cartagena-1-alcoba/"];
?>
<table><thead><tr><th>Fuente</th><th>Referencia</th><th>Qué revisar</th></tr></thead>
<tbody>
<?php foreach($firms4 as $idx4=>$firm4): ?>
<tr <?php if(isset($firm4[3])): ?>data-op4="<?= $firm4[3] ?>" data-zone4="<?= $firm4[4] ?>" data-type4="<?= $firm4[5] ?>" data-price4="<?= $firm4[6] ?>" data-level4="<?= $firm4[7] ?>"<?php endif ?>>
<td><a target="_blank" rel="noopener noreferrer" href="<?= $urls4[$idx4] ?>"><?= $firm4[0] ?></a></td>
<td><?= isset($firm4[3])?($firm4[3]==='venta'?'Venta':'Arriendo').' · '.$firm4[5].' · ':'' ?><?= $firm4[1] ?></td><td><?= $firm4[2] ?></td></tr>
<?php endforeach ?>
<tr hidden data-extra4 data-op4="arriendo" data-zone4="Mamonal" data-type4="Oficina" data-price4="3872000" data-level4="4">
<td><a target="_blank" rel="noopener noreferrer" href="https://asesorarinmobiliaria.com/inmueble/oficina-en-arriendo-en-mamonal-cartagena_9511156/">Asesorar</a></td><td>Arriendo · Oficina · Mamonal · #9511156 · $3.872.000</td><td>Separar administración de $289.000 y verificar área útil y uso.</td></tr>
</tbody></table>
<details><summary>Cómo ampliar la comparación y usar el 3.2</summary>
<ul>
<li><strong>4.1 Selección.</strong> Presencia local, cobertura y coincidencia con nuestros mercados prioritarios.</li>
<li><strong>4.2 Inventario.</strong> Oferta única por barrio, tipo, área, estrato y destinación.</li>
<li><strong>4.3 Precios.</strong> Mediana por m² entre comparables, separando amoblamiento y administración.</li>
<li><strong>4.4 Rotación visible.</strong> Días observados, cambios de precio, retiros y republicaciones.</li>
<li><strong>4.5 Promoción.</strong> Portales, posicionamiento web, fotos, videos y claridad de los anuncios.</li>
<li><strong>4.6 Captación y servicio.</strong> Beneficios, tarifas publicadas, garantías e informes al propietario.</li>
<li><strong>4.7 Cruce con 3.2.</strong> Comparar el perfil requerido con anuncios únicos y vigentes. Distinguir coincidencias completas, parciales y datos por confirmar.</li>
<li><strong>4.8 Captación dirigida.</strong> Revisar disponibilidad, exclusividad y colaboración entre inmobiliarias. Usar 5.4 para preparar presentaciones voluntarias. Comprobar las brechas frente a SKC.</li>
</ul>
<p>Usaremos fuentes públicas o autorizadas con fecha de consulta. Un anuncio retirado no demuestra un cierre. Las acciones y sus indicadores seguirán en sus módulos actuales.</p>
</details>
<button type="button" class="btn" id="close-competition">Volver</button>
</dialog>
<script>
(()=>{
 const scope=document.getElementById('competition-scope')
 document.getElementById('open-competition').onclick=()=>{scope.querySelector('[data-need4]').hidden=true
   for(const row of scope.querySelectorAll('tbody tr'))row.hidden=row.hasAttribute('data-extra4')
   scope.showModal();scope.scrollTop=0}
 document.getElementById('close-competition').onclick=()=>scope.close()
})()
</script>
