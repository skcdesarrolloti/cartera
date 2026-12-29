<style>
main table button.row-guide{display:inline-grid;place-items:center;margin:0 0 0 5px;vertical-align:middle;background:white;color:#125989;border:1px solid #4281a4;border-radius:50%;padding:0;width:21px;height:21px;min-width:21px;min-height:21px;font:bold 14px/1 system-ui;cursor:pointer}
main table button.row-guide::after{content:"?"}
main table button.row-guide:is(:hover,:focus-visible){background:#125989;color:white}
#row-reading{width:min(410px,82vw);margin:auto;color:#153956;border:1px solid #b7d5e2;border-radius:14px;padding:22px;line-height:1.5;overflow-wrap:anywhere}
#row-reading::backdrop{background:#1235}
@media print{main table button.row-guide{display:none}}
</style>
<dialog id="row-reading" aria-labelledby="reading-title"><strong id="reading-title"></strong><p></p><form method="dialog"><button>Cerrar</button></form></dialog>
<script>
(()=>{
 const box=document.getElementById('row-reading'),root=box.closest('main')
 const words={
 'actividad':'Evento asociado al inmueble durante el período. Una ficha puede registrar varios eventos.',
 'total observado':'Suma de eventos registrados en las fichas medibles. Una ficha puede aportar varios. No equivale a personas únicas.',
 'fichas medibles':'Fichas con un valor conocido para esta actividad, incluido el cero. Es la suma de las columnas con y sin actividad.',
 'con actividad':'Fichas con uno o más eventos de esta clase. Cada ficha cuenta una vez.',
 'sin actividad':'Fichas con cero eventos comprobados de esta clase. Los registros desconocidos quedan aparte.',
 'sin dato':'Fichas para las que falta evidencia. No se cuentan como cero ni entran en el promedio por ficha medible.',
 'por ficha medible':'Total observado dividido por fichas medibles, incluidas las de cero eventos. Mide intensidad.',
 '% con actividad':'Fichas con actividad ÷ fichas medibles × 100. Mide alcance. Por ejemplo, 8 de 20 equivalen al 40 %.',
 'consultas (tareas)':'Tareas asociadas a consultas por el inmueble. Un interesado puede generar varias tareas.',
 'cotizaciones':'Registros de oferta del inmueble a interesados. La cotización por sí sola no acredita visita ni cierre.',
 'visitas':'Visitas registradas y vinculadas a la ficha. Una consulta por sí sola no acredita una visita.',
 'contratos vinculados':'Contratos asociados a la referencia. Verifique su conciliación antes de contarlos como negocios.',
 'negocios conciliados':'Cierres con vínculo comprobado al inmueble. Los vínculos pendientes no representan pérdidas.',
 'fichas correctas al primer intento':'Mide cuántas fichas se presentaron correctamente desde el inicio. Nueve de diez equivalen al 90 %. Corregir después no cambia el primer intento.',
 'inconsistencias por campo':'Revise cada campo por separado. Si 2 de 20 fichas tienen un área errónea, la tasa de área es 10 %, aunque los demás campos estén correctos.',
 'reincidencia de errores':'Identifica errores que se repiten en otra ficha o ciclo. Reenviar una corrección del mismo caso no crea una reincidencia.',
 'tiempo de corrección':'Ordene los tiempos de las incidencias resueltas y tome el valor central. Con 3, 8 y 30 horas la mediana es 8 horas. Las pendientes se revisan aparte.',
 'calidad comercial compartida':'Ambas áreas comparten un resultado. Una ficha requiere cinco evaluaciones y 85 puntos. La meta mensual mide qué porcentaje de las nuevas captaciones pasa ese umbral.',
 'captación · verificación inicial':'Comprueba los tres criterios de Captación. Un no documentado cuenta como revisión y aporta cero puntos.',
 'mercadeo · verificación inicial':'Comprueba si se revisaron demanda o estrategia y material. Califica la evidencia disponible al ingreso.',
 'evaluación completa conjunta':'Intersección de las dos revisiones en las mismas fichas. Se incluyen las rechazadas con evaluación completa.',
 'meta mínima %':'Porcentaje mensual a alcanzar en la línea seleccionada. El mínimo de fichas se redondea hacia arriba.',
 'cv':'Coeficiente de variación. Desviación estándar dividida por promedio, en porcentaje. Mide dispersión, no probabilidad de acierto.',
 'mediana':'Valor central al ordenar los datos. Es menos sensible a extremos que el promedio.',
 'estrato':'Clasificación del inmueble. Mantenga separados los casos sin información y aquellos donde no aplica.',
 'brecha':'Distancia entre el valor observado y la meta. Revise si el objetivo es aumentar o disminuir el indicador.',
 'búsquedas únicas':'Una misma búsqueda se cuenta una vez en el corte aunque genere varias tareas.',
 'código':'Identificador de la ficha para contrastarla con el Dashboard Comercial.',
 'barrio':'Ubicación del grupo analizado. En demanda distinga el barrio solicitado del inmueble consultado.',
 'tipo':'Clase de inmueble, por ejemplo apartamento o local. Compare inmuebles de la misma clase.',
 'modalidad':'Operación habilitada. Un inmueble mixto puede participar en las dos líneas y debe contarse una vez en el total de inmuebles.'
 }
 const label=c=>(c?.textContent||'').replace(/\s+/g,' ').replace(/\s*\?$/,'').trim()
 function read(cell){
  const row=cell.parentElement,t=cell.closest('table'),name=label(cell),key=name.toLowerCase()
  const heads=Array.from(t.tHead?.rows||[]).at(-1)||t.rows[0]
  const header=row===heads||!!row.closest('thead')||cell.cellIndex>0
  const product=!!cell.closest('#stock-results316')
  let text=key==='sin dato'&&!product?'Falta información verificable para este campo. No equivale a cero.':words[key]
  if(!text&&/\bcv\b/.test(key))text=words.cv
  if(!text&&key.includes('m²'))text='Relación entre importe y área. Compare la misma operación, tipo, amoblamiento y rango de área.'
  if(!header){
   const cells=Array.from(row.cells).slice(1)
   const formula=cells.find(c=>/÷|× 100/.test(label(c)))
   if(!text&&formula)text=label(formula)
   const values=cells.filter(c=>label(c)&&!c.querySelector('input,select,button')&&label(heads.cells[c.cellIndex])).slice(0,7).map(c=>label(heads.cells[c.cellIndex])+' · '+label(c).slice(0,240))
   if(values.length)text=(text?text+' ':'')+values.join(' / ')
  }else if(!text){
   const examples=Array.from(t.tBodies[0]?.rows||[]).filter(r=>r!==row&&r!==heads&&label(r.cells[cell.cellIndex])).slice(0,2).map(r=>[label(r.cells[0]),label(r.cells[cell.cellIndex])].filter((v,i)=>!i||cell.cellIndex).join(' · ').slice(0,130))
   text='Esta columna muestra «'+name+'» para cada '+(cell.cellIndex?label(heads.cells[0]).toLowerCase():'grupo del informe')+'. '+(examples.length?'Ejemplo del corte seleccionado · '+examples.join(' / '):'Sin ejemplos en este corte.')
  }
  box.querySelector('strong').textContent=name
  box.querySelector('p').textContent=text||'Fila de agrupación. Las columnas corresponden al período y filtros seleccionados.'
  box.showModal()
 }
 root.addEventListener('click',e=>{
  const btn=e.target.closest('.row-guide')
  if(btn){e.preventDefault();e.stopPropagation();read(btn.parentElement)}
 },true)
 function mark(node){
  if(node.nodeType!==1||node.matches('.row-guide'))return
  const selector='th,td:first-child'
  const add=c=>{
   if(c.closest('.extra41'))return
   if(!label(c)||c.querySelector('.row-guide,[class*="help"],.deal-question,[popovertarget]')||[...c.querySelectorAll('button')].some(b=>b.textContent.trim()==='?'))return
   const b=document.createElement('button')
   b.type='button';b.className='row-guide';b.setAttribute('aria-label','Cómo leer '+label(c).slice(0,95));b.setAttribute('aria-haspopup','dialog')
   c.append(b)
  }
  if(node.matches(selector))add(node)
  node.querySelectorAll(selector).forEach(add)
 }
 mark(root)
 new MutationObserver(changes=>{
  for(const change of changes)for(const el of change.addedNodes){
   if(el.nodeType===1)mark(el)
   else if(el.nodeType===3&&change.target.matches('th,td:first-child'))mark(change.target)
  }
 }).observe(root,{childList:true,subtree:true})
})()
</script>
