<details id="fa-review">
<summary>Visita obligatoria y recuperación por consultor</summary>
<p>Todo caso cotizado debe tener visita. Si falta el registro, comprobar la evidencia y corregir el historial. Una cita programada no prueba una visita. El consultor corresponde a la última tarea del período. Supervisión debe verificar la asignación actual de los casos de personal inactivo.</p>
<p>Las postergadas pueden estar en las otras columnas. Cada búsqueda suma una vez en «Únicas». Antes de retomar, validar permiso, vigencia, responsable y fecha. Si el cliente pidió no recibir mensajes, se excluye del contacto. Para instalar un aviso se requiere solicitud del propietario.</p>
<div class="filters"></div>
<div class="scroll"></div>
<details><summary>Detalle por búsqueda, barrio y tipo</summary>
<p>Los barrios y tipos pueden proceder del anuncio. Los totales de actividad cubren las tareas del período. La fecha de próxima gestión depende del registro comercial.</p>
<div class="scroll"></div></details>
</details>
<script>
(()=>{
 const root=document.getElementById('fa-review')
 const cases=<?= json_encode($fa['review'],JSON_HEX_TAG|JSON_HEX_AMP|JSON_INVALID_UTF8_SUBSTITUTE) ?>;
 const filters=root.querySelector('.filters'),boxes=root.querySelectorAll('.scroll')
 const choices={}
 function select(key,title,options){
   const s=document.createElement('select')
   s.setAttribute('aria-label',title)
   s.add(new Option(title,''))
   for(const [v,label] of options)s.add(new Option(label,v))
   choices[key]=s;filters.append(s);s.onchange=paint
 }
 select('group','Todos los grupos',[['none','Sin cotización ni visita'],['q','Cotización sin visita'],['later','Postergadas']])
 for(const [k,title] of Object.entries({name:'Todos los consultores',active:'Estado del consultor',area:'Todos los barrios',type:'Todos los tipos',action:'Todas las gestiones'})){
   select(k,title,[...new Set(cases.map(c=>c[k]))].sort().map(v=>[v,v]))
 }
 function table(box,heads,rows){
   const t=document.createElement('table'),h=t.createTHead().insertRow(),b=t.createTBody()
   for(const name of heads){const th=document.createElement('th');th.textContent=name;h.append(th)}
   for(const values of rows){const r=b.insertRow();for(const value of values)r.insertCell().textContent=value}
   box.replaceChildren(t)
 }
 function paint(){
   const list=cases.filter(c=>Object.entries(choices).every(([k,s])=>!s.value||(k==='group'?c[s.value]:c[k]===s.value)))
   const groups=new Map()
   for(const row of list){
     const key=row.staff+'|'+row.name
     if(!groups.has(key))groups.set(key,[])
     groups.get(key).push(row)
   }
   const counts=items=>[...['none','q','later'].map(k=>items.filter(r=>r[k]).length),items.length,items.filter(r=>r.won).length,items.filter(r=>r.action==='No contactar').length]
   const rows=[...groups.values()].sort((a,b)=>b.length-a.length).map(g=>[g[0].name,g[0].active,...counts(g)])
   table(boxes[0],['Consultor','Estado','Sin cotización ni visita','Cotización sin visita','Postergadas','Únicas','Con negocio','No contactar'],[...rows,['Total','',...counts(list)]])
   table(boxes[1],['Búsqueda','Consultor','Barrio','Tipo','Cotizaciones','Visitas','Resultado','Próxima gestión','Acción'],list.map(c=>[c.id,c.name,c.area,c.type,c.quotes,c.visits,c.result,c.date,c.action]))
 }
 root.addEventListener('toggle',()=>{if(root.open)paint()})
})()
</script>
