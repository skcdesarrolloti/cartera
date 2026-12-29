<style>
.advisor-menu #open-competition{background:transparent;border:none;color:#496179;padding:9px 2px;font-family:inherit;font-size:14px;font-weight:600;cursor:pointer}
.advisor-menu #open-competition:hover{color:#00776d}
#competition-scope{width:min(570px,88vw);box-sizing:border-box;max-height:82vh;border:1px solid #c7dfec;border-radius:14px;color:#153d5b;padding:24px;line-height:1.5;white-space:normal}
#competition-scope::backdrop{background:#102f4966}
#competition-scope li{margin:8px 0}
</style>
<dialog id="competition-scope" aria-labelledby="competition-title">
<h2 id="competition-title">4. Competencia</h2>
<p><strong>En planeación · después de Oferta.</strong> Compararemos diez inmobiliarias de Cartagena con SKC, separando arriendos y ventas. Buscamos identificar dónde podemos ofrecer un mejor servicio a propietarios y clientes.</p>
<p data-need4 hidden style="background:#eef8f7;padding:12px"></p>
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
<button type="button" class="btn" id="close-competition">Volver</button>
</dialog>
<script>
(()=>{
 const scope=document.getElementById('competition-scope')
 document.getElementById('open-competition').onclick=()=>{scope.querySelector('[data-need4]').hidden=true;scope.showModal()}
 document.getElementById('close-competition').onclick=()=>scope.close()
})()
</script>
