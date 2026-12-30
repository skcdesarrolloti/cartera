<h3>Beneficios por actor</h3>
<p>Catálogo compartido de Mercadeo para todos los años y ambas líneas. Cada beneficio tiene su propia vigencia. Guardar no activa campañas ni envía mensajes.</p>
<?php if(!isset($benefitRows)): ?>
<p class="note">No se pudo cargar el catálogo. Vuelve a consultar antes de editar.</p>
<?php else: ?>
<style>
#benefit-plan .bf-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,245px),1fr));gap:12px;margin:14px 0}
#benefit-plan label{display:block;font-weight:600}
#benefit-plan :is(input:not([type=checkbox]),textarea,select){display:block;width:100%;box-sizing:border-box;padding:10px;border:1px solid #aac5d8;border-radius:7px;margin-top:5px;font:inherit;font-weight:400;background:white;color:#183958}
#benefit-plan fieldset{border:1px solid #cadce9;border-radius:9px;margin:14px 0;min-width:0}
#benefit-plan input[type=checkbox]{width:auto;vertical-align:middle;accent-color:#00736d}
#benefit-plan .bf-grid label:has(input[type=checkbox]){font-weight:400}
#benefit-plan button{margin:4px 5px 4px 0;white-space:normal}
</style>
<div id="bf-list"></div>
<h4>Crear desde un ejemplo o empezar en blanco</h4>
<div id="bf-examples"><button type="button">Nuevo beneficio</button></div>
<form id="bf-form" method="post">
<input type="hidden" name="csrf" value="<?= $h($csrf??'') ?>"><input type="hidden" name="saveBenefit" value="1">
<input type="hidden" name="benefit[id]"><input type="hidden" name="benefit[version]" value="0">
<div class="bf-grid">
<label>Nombre *<input name="benefit[name]" required maxlength="100"></label>
<label>Tipo de negocio<select name="benefit[line]"><option>Ambos</option><option>Arriendo</option><option>Venta</option></select></label>
<label>Tipo de inmueble<input name="benefit[property]" maxlength="120" placeholder="Ej. apartamentos y casas"></label>
<label>Estado interno<select name="benefit[state]"><option>Borrador</option><option>En revisión</option><option>Archivado</option></select></label>
</div>
<fieldset><legend>¿A quién le sirve? * · Elige uno o varios perfiles</legend>
<div class="bf-grid">
<?php foreach(require dirname(__DIR__,3).'/Services/market_actors.php' as [$bfActor]): ?>
<label><input type="checkbox" name="benefit[actors][]" value="<?= $h($bfActor) ?>"> <?= $h($bfActor) ?></label>
<?php endforeach ?>
</div></fieldset>
<div class="bf-grid">
<label>¿Qué recibe la persona? *<textarea name="benefit[value]" maxlength="900" rows="4" required></textarea></label>
<label>Condiciones, cobertura y límites<textarea name="benefit[conditions]" maxlength="900" rows="4"></textarea></label>
</div>
<div class="bf-grid">
<?php foreach(['delivery'=>['Formato y canal de entrega',160],'deadline'=>['Plazo de entrega',100],'owner'=>['Responsable',120]] as $bfKey=>[$bfTitle,$bfSize]): ?>
<label><?= $bfTitle ?><input name="benefit[<?= $bfKey ?>]" maxlength="<?= $bfSize ?>"></label>
<?php endforeach ?>
<label>Costo unitario para SKC (COP)<input type="number" min="0" max="9999999999" name="benefit[cost]"></label>
<label>Cupos disponibles<input type="number" min="1" max="9999999" name="benefit[quota]"></label>
<label>Vigente desde<input type="date" name="benefit[start]"></label>
<label>Hasta<input type="date" name="benefit[end]"></label>
</div>
<p>* Obligatorio. Deja en blanco lo que falta definir. El beneficio es independiente del permiso publicitario. Evita registrar datos personales de clientes.</p>
<button type="submit">Guardar beneficio</button> <strong role="status"></strong>
</form>
<script>
(()=>{
 const form=document.getElementById('bf-form'), status=form.querySelector('[role=status]'), save=form.querySelector('button'), examples=document.getElementById('bf-examples')
 let rows=<?= json_encode($benefitRows,JSON_HEX_TAG|JSON_THROW_ON_ERROR) ?>;
 const templates=[
 {name:'¿Cuánto podría valer mi inmueble?',actors:['Propietarios activos','Nuevos propietarios','Futuros propietarios'],value:'Ficha con un rango orientativo de canon o precio de venta, fecha de referencia y ejemplos comparables. No es un avalúo certificado.',conditions:'Comparar por barrio, tipo, área, estrato y amoblamiento. Separar administración y distinguir precios publicados de negocios cerrados. Si faltan comparables, explicar la limitación sin estimar un valor.',delivery:'Ficha PDF'},
 {name:'¿Cuánto me cuesta mudarme?',actors:['Arrendatarios activos','Nuevos arrendatarios','Exarrendatarios'],line:'Arriendo',value:'Comparación de dos opciones de vivienda según canon, administración y transporte. Mostrar por separado los gastos de mudanza y cuánto quedaría libre del presupuesto mensual.',conditions:'Usar gastos estimados por la persona y precios con fecha de consulta.',delivery:'Hoja de cálculo'},
 {name:'Seguimiento de mi aporte',actors:['Captadores externos','Porteros'],value:'Confirmación de recepción con un responsable y un número de seguimiento. Informar si el inmueble se aceptó, quedó pendiente o se descartó y explicar el motivo permitido.',conditions:'Solo para aportes verificados. Proteger los datos del propietario. Usar un solo seguimiento si el aliado pertenece al Club PPH.',delivery:'Canal autorizado',deadline:'Acuse en un día hábil (propuesta)',owner:'Captación'},
 {name:'Inmuebles que buscamos en su sector',actors:['Captadores externos','Porteros'],value:'Boletín breve por barrio con tipo, área y presupuesto de los inmuebles que necesitamos. Incluir una invitación que el aliado pueda entregar al propietario.',conditions:'Usar necesidades vigentes del 3.2. Sin datos de clientes ni direcciones. El propietario decide si se comunica.',delivery:'Boletín por canal autorizado',deadline:'Quincenal (propuesta)',owner:'Mercadeo'},
 {name:'Reconocimiento por captación efectiva',actors:['Captadores externos'],value:'Propuesta de incentivo por un inmueble solicitado, validado y publicado. Comunicar las condiciones y el plazo de reconocimiento antes de recibir el aporte.',conditions:'Requiere aprobación de Gerencia, presupuesto, vigencia y reglas de atribución. Verificar el programa aplicable. Un solo reconocimiento por aporte, sin acumular con Club PPH.',owner:'Gerencia comercial'},
 {name:'Guía de vivienda para mi familia',actors:['Porteros'],value:'Lista de requisitos y alternativas de vivienda por barrio según el presupuesto familiar.',conditions:'Sin obligación de referir a terceros. Confirmar disponibilidad antes de sugerir inmuebles.',delivery:'Guía digital'}
 ]
 let dirty=false
 form.oninput=()=>{dirty=true;status.textContent=''}
 function load(row={},id=''){
   if(save.disabled||dirty&&!confirm('¿Descartar los cambios sin guardar?'))return
   form.reset()
   for(const field of form.elements){
     if(field.type==='checkbox')field.checked=!!row.actors?.includes(field.value)
     else if(field.name?.startsWith('benefit['))field.value=({version:0,...row,id})[field.name.slice(8,-1)]??field.value
   }
   dirty=false;status.textContent=id?'Editando beneficio guardado':row.name?'Ejemplo sin guardar':''
   form.elements['benefit[name]'].focus()
 }
 function add(parent,label,handler){
   const b=document.createElement('button');b.type='button';b.textContent=label;b.onclick=handler;parent.append(b)
 }
 examples.querySelector('button').onclick=()=>load()
 for(const t of templates)add(examples,t.name,()=>load(t))
 function draw(){
   const list=document.getElementById('bf-list');list.textContent=Object.keys(rows).length?'Beneficios guardados · ':'Aún no hay beneficios guardados.'
   for(const [id,row] of Object.entries(rows))add(list,row.name+' · '+row.state+' · Editar',()=>load(row,id))
 }
 draw()
 form.onsubmit=async e=>{
   e.preventDefault()
   if(!form.querySelector('input:checked')){status.textContent='Selecciona al menos un perfil.';return}
   const body=new FormData(form)
   form.inert=true;save.disabled=true;status.textContent='Guardando…'
   try{
     const res=await (window.marketFetch || fetch)('?view=markets&focus=demand',{method:'POST',body})
     const data=await res.json()
     if(!res.ok||!data.rows){status.textContent=data.error||'No se guardó. Revisa la sesión.';return}
     rows=data.rows;draw();form.reset();form.elements['benefit[id]'].value='';form.elements['benefit[version]'].value='0';dirty=false;status.textContent='Beneficio guardado. Puedes editarlo en la lista superior.'
   }catch{status.textContent='No se pudo confirmar el guardado. Comprueba la lista al recargar.'}
   finally{form.inert=false;save.disabled=false}
 }
})()
</script>
<?php endif ?>
