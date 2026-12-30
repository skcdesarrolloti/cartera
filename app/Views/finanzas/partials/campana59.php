<h4>2. Preparar los criterios para Difusión de campañas</h4>
<p>Elija un tipo de aliado de la red comercial. La cobertura anterior suma registros de ambas líneas. Cambiar el actor ajusta la propuesta de campaña, no convierte esos registros en destinatarios.</p>
<div class="gridRed">
<label>Actor que podría recomendar<select data-who><option value="">Seleccione un actor</option>
<?php foreach($redActors as $i=>$a): ?><option value="<?= $i+1 ?>" data-source="<?= $h($a[1]) ?>" data-proof="<?= $h($a[3]) ?>"><?= $h($a[0]) ?></option><?php endforeach ?>
</select></label>
<label>Zona del aliado, si es diferente<input data-influence maxlength="100" placeholder="Mismo barrio objetivo" style="display:block;width:100%;box-sizing:border-box"></label>
<label>Canal a validar<select data-medium><option>WhatsApp</option><option>Correo</option><option>Llamada</option><option>SMS</option></select></label>
</div>
<p data-profile aria-live="polite"></p>
<div class="flow"><button class="primary" type="button" data-build>Revisar y guardar criterios en 5.1.4</button>
<button type="button" data-copy>Copiar criterios para Comercial</button>
<button type="button" data-next5="3">Verificar permisos</button><button type="button" data-next5="5">Consultar beneficios</button></div>
<span role="status" data-msg></span>
<h4>3. Seleccionar en Comercial y comprobar el resultado</h4>
<p>En el Dashboard Comercial use la base existente y compruebe el vínculo territorial, el canal habilitado, la autorización vigente y las bajas. Quite duplicados y revise el total antes de difundir. Copiar criterios no crea una campaña ni envía mensajes.</p>
<p>Conserve el código de campaña en Comercial. Vincule al aliado con la presentación, la oportunidad, la ficha y el negocio. Cuente cada captación cotizable una sola vez por operación en 1.4.3. Los resultados históricos de abajo abarcan el período completo y no demuestran por sí solos el efecto de una campaña.</p>
<script>
;(()=>{
 const root=document.getElementById('area59'),q=s=>root.querySelector(s)
 const zone=q('select'),who=q('[data-who]'),area=q('[data-influence]'),channel=q('[data-medium]'),note=q('[data-profile]'),msg=q('[data-msg]')
 const topic=document.getElementById('redSKC').dataset.topic
 function prepare(){
  msg.textContent=''
  const id=+who.value,option=who.selectedOptions[0],origin=area.value.trim()||zone.value
  const excluded=[6,10,14].includes(id)
  q('[data-build]').disabled=q('[data-copy]').disabled=!id||excluded
  if(!id){note.textContent='Ejemplo · Para captar en '+zone.value+', elija Propietarios activos y valide que tengan un inmueble en ese barrio.';return}
  if(excluded){note.textContent='No usar la condición de codeudor para esta campaña. Compruebe si existe otra relación y permiso independiente.';return}
  const benefit=[7,11,15].includes(id)?'Informe de oferta y demanda del barrio':[3,16,17,18].includes(id)?'Seguimiento de la presentación y agradecimiento':[1,5,9,13].includes(id)?'Guía de mudanza o alternativas según presupuesto':topic==='Venta'?'Comparables por m² y neto estimado de venta':'Canon y neto mensual estimados'
  note.textContent=['Solicitar referidos · '+topic,'Inmueble en '+zone.value,option.text+' en '+origin,'Fuente sugerida · '+option.dataset.source,'Verificar · '+option.dataset.proof,'Canal por autorizar · '+channel.value,'Beneficio por validar · '+benefit,'Invitar al aliado a compartir la propuesta para que el propietario contacte a SuCasa.'].join(' | ')
 }
 who.onchange=channel.onchange=area.oninput=prepare
 zone.addEventListener('change',()=>{area.value='';prepare()})
 q('[data-build]').onclick=()=>{
  const segment=document.querySelector('#redSKC [data-segment]')
  for(const c of segment.querySelectorAll('[name=actorRed]'))c.checked=c.value===who.value
  const fields=segment.querySelectorAll('[data-fields] select'),z=area.value.trim()||zone.value
  for(const f of fields)f.selectedIndex=0
  fields[0].value='Solicitar referidos'
  if(![...fields[1].options].some(o=>o.value===z))fields[1].add(new Option(z,z))
  fields[1].value=z
  if(![...fields[2].options].some(o=>o.value===zone.value))fields[2].add(new Option(zone.value,zone.value))
  fields[2].value=zone.value
  fields[fields.length-1].value=channel.value
  segment.querySelector('details').open=true
  document.querySelector('[data-rel5="4"]').click()
  fields[1].dispatchEvent(new Event('input',{bubbles:true}))
  segment.scrollIntoView({block:'center'})
 }
 q('[data-copy]').onclick=async()=>{
  try{await navigator.clipboard.writeText(note.textContent);msg.textContent='Criterios copiados. Compruebe los destinatarios en Comercial.'}
  catch{msg.textContent='Seleccione y copie el texto de la propuesta.'}
 }
 prepare()
})()
</script>
