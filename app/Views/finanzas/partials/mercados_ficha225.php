<div id="home225"></div>
<section id="lookup225">
<h3>Consulta por código · <?= $h($label) ?> · <?= $h($range) ?> <?= $year ?></h3>
<form style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
<label for="code225">Código del inmueble</label>
<input type="search" id="code225" inputmode="numeric" maxlength="14" placeholder="Código web" required style="max-width:100%;padding:10px;border:1px solid #91afc7;border-radius:6px">
<button type="submit" class="btn">Consultar código</button>
<button type="reset" class="btn">Limpiar</button>
</form>
<p><small>Elige un código del listado o consulta cualquier ficha identificada en la operación y el período, incluso con menos de dos búsquedas.</small></p>
<style>
#dialog225{width:min(720px,94vw);max-height:85vh;padding:0;border:0;border-radius:12px;color:#183957;overscroll-behavior:contain}
#dialog225::backdrop{background:#102f4966}
#dialog225 .head225{position:sticky;top:0;background:white;display:flex;align-items:center;justify-content:space-between;gap:8px;padding:12px 16px;border-bottom:1px solid #d4e1ea}
#dialog225 #result225{padding:14px}
#card225 strong{display:block;margin-top:8px}
#card225 strong:first-child{margin-top:0}
</style>
<dialog id="dialog225" aria-labelledby="title225">
<div class="head225"><strong id="title225">Consulta del inmueble</strong>
<button type="button" id="close225" autofocus>Cerrar ficha</button></div>
</dialog>
<div id="result225">
<div id="card225" role="status" hidden style="padding:14px;background:#edf6f7;border-radius:8px"></div>
<p id="go225" hidden><a href="#oferta-ficha">3.4 Ver diagnóstico, vitrina y comparables de esta ficha</a></p>
</div>
<button type="button" class="btn" id="copy225" hidden>Copiar resumen para el informe</button>
<span role="status" id="msg225"></span>
</section>
<script>
(()=>{
 const root=document.getElementById('trend-listings'),form=root.querySelector('#lookup225 form'),input=root.querySelector('#code225')
 const card=root.querySelector('#card225'),copy=root.querySelector('#copy225'),msg=root.querySelector('#msg225')
 const units=<?= json_encode((object)$behavior['lookup'],JSON_HEX_TAG|JSON_INVALID_UTF8_SUBSTITUTE) ?>;
 const money=n=>'$'+Math.round(n).toLocaleString('es-CO')
 const pct=(a,b)=>(100*a/b).toLocaleString('es-CO',{maximumFractionDigits:1})+' %'
 const add=(tag,text)=>{const e=document.createElement(tag);e.textContent=text;card.append(e)}
 const go=document.getElementById('go225')
 function clear(){go.hidden=true;card.replaceChildren();card.hidden=true;copy.hidden=true;msg.textContent=''}
 function show(code){
   clear()
   card.hidden=false
   if(!/^#?[0-9]{1,12}$/.test(code)||!Number(code.replace('#',''))){add('p','Escribe el código numérico de la ficha.');return}
   code=code.replace('#','')
   if(!Object.hasOwn(units,code)){add('p','Código #'+code+' sin ficha única en esta consulta. Verifica la operación, el período y el código. No se puede determinar cuántas búsquedas tuvo.');return}
   input.value=code
   const [zone,type,n,total,count,only,known,source,top,price,area,stratum,rooms,furniture,history225,reasons]=units[code]
   add('strong','#'+code+' · '+(type||'Tipo pendiente')+' · '+(zone||'Barrio pendiente')+' · '+<?= json_encode($label.' · '.$range.' '.$year,JSON_HEX_TAG) ?>)
   const info=[price>0?'<?= $sales?'Precio de venta':'Canon mensual' ?> '+money(price):'',area>0?area+' m²':'',stratum?'Estrato '+stratum:'',rooms?rooms+' hab.':'',furniture==='Sin confirmar'?'':furniture]
   const supply=location.hash==='#oferta-ficha'
   if(supply&&info.some(Boolean))add('p','Ficha de referencia · '+info.filter(Boolean).join(' · '))
   add('p',!n?'Sin búsquedas vinculadas a este código en la base consultada. Pueden existir consultas sin identificar.':n+' '+(n===1?'búsqueda distinta':'búsquedas distintas')+' · Búsquedas en las que fue la única ficha consultada registrada: '+only+'.'+(total?' Reunió el '+pct(n,total)+' de las '+total+' búsquedas con ficha en el barrio ('+count+(count===1?' inmueble consultado).':' inmuebles consultados).'):''))
   if(n)add('p',known?'Primer medio identificado en '+known+' de '+n+'. '+(source.includes(' / ')?'Empate entre '+source+' ('+top+' por medio).':source+' encabeza el grupo con '+top+'.'):'Primer medio sin confirmar.')
   const sale=<?= $sales?'true':'false' ?>;
   const date=d=>d.split('-').reverse().join('/')
   const h=history225||{}
   if(supply){
   add('strong','Resultado del inmueble en el período')
   if(h.end){
     add('p',(sale?'Venta':'Arriendo')+' registrado el '+date(h.end)+'. '+(h.start?'Publicado desde el '+date(h.start)+' · '+h.days+' días en vitrina en ese ciclo.':'Inicio de publicación sin confirmar.'))
   }
   if(h.delivery)add('p','Entrega contractual registrada el '+date(h.delivery)+'.')
   if(!h.end)add('p',h.delivery?'Días en vitrina pendientes de confirmar.':'Sin cierre comprobado de esta operación en el período.')
   if(h.available)add('p','Figura disponible al corte.'+(h.age!=null?' Días en vitrina del ciclo abierto al corte: '+h.age+'.':''))
   if(h.before)add('p','De las búsquedas con fecha, '+h.before+' comenzaron antes de ese ciclo y '+h.inside+' durante el ciclo. El total del período incluye las anteriores.')
   if(h.first)add('p','Primera tarea con consulta del período · '+date(h.first)+(h.delay!=null?' · '+h.delay+' días hasta el cierre de vitrina.':'.')+(h.after?' Hay '+h.after+' búsquedas con primera consulta posterior a ese cierre.':''))
   }
   if(n&&Object.keys(reasons).length){
     add('strong','¿Cómo terminaron las búsquedas?')
     add('p',Object.entries(reasons).map(([label,value])=>label+' ('+value+')').join(' · '))
     add('small','Estado de las búsquedas según los tickets consultados. Pueden incluir otras fichas o actualizarse después del período. Un negocio en la búsqueda no identifica por sí solo el inmueble contratado. El silencio del cliente no explica el motivo.')
   }
   const hints=[]
   if(n>=2&&top>n/2)hints.push('La visibilidad en '+source+' podría explicar parte del interés. Este medio concentra más de la mitad de las búsquedas.')
   if(n>=2&&only>n/2)hints.push('La mayoría consultó solo esta referencia según los registros. Puede haber interés específico en la ficha.')
   if(n>=2&&only<n/2)hints.push('La mayoría también consultó otros inmuebles. Es posible que estuviera comparando alternativas.')
   if(n>=2&&count===1)hints.push('Es la única ficha consultada del barrio. No hay otras referencias consultadas allí para contrastar el interés.')
   if(supply&&zone&&type&&total&&area>0&&price>0&&stratum>0&&furniture!=='Sin confirmar'){
     const rates=Object.entries(units).filter(([id,r])=>id!==code&&r[0]===zone&&r[1]===type&&r[11]===stratum&&r[13]===furniture&&r[9]>0&&r[10]>=area*.8&&r[10]<=area*1.2).map(([,r])=>r[9]/r[10]).sort((a,b)=>a-b)
     if(rates.length>=3){
       const mid=Math.floor(rates.length/2),median=(rates[mid]+rates[Math.floor((rates.length-1)/2)])/2
       add('p','Valor por m² · '+money(price/area)+' frente a una mediana de '+money(median)+' en '+rates.length+' fichas del mismo barrio, tipo, estrato y amoblamiento, con área similar (±20 %).')
       if(n>=2&&price/area<median)hints.push('El menor valor por m² de referencia pudo favorecer el interés. El precio publicado al momento de la consulta puede haber sido distinto.')
     }
   }
   add('strong','Posible explicación')
   add('p',hints.join(' ')||'Los datos disponibles no permiten identificar una razón predominante.')
   add('small','Las búsquedas no equivalen a personas, visitas ni cierres. La motivación del cliente requiere confirmación.')
   go.hidden=supply;copy.hidden=!supply
 }
 const dialog=root.querySelector('#dialog225'),result=root.querySelector('#result225')
 const close=root.querySelector('#close225'),title=root.querySelector('#title225')
 let origin=null
 function dismiss(restore=true){
   if(!dialog.open)return
   dialog.close()
   dialog.after(result)
   if(restore){
     clear()
     input.value=''
     origin?.focus({preventScroll:true})
   }
   origin=null
 }
 function consult(code,trigger){
   show(code)
   if(location.hash==='#oferta-ficha')return
   origin=trigger
   title.textContent=go.hidden?'Consulta del inmueble':'Inmueble #'+input.value
   dialog.append(result)
   dialog.showModal()
   dialog.scrollTop=0
 }
 close.onclick=()=>dismiss()
 dialog.oncancel=e=>{e.preventDefault();dismiss()}
 go.querySelector('a').addEventListener('click',e=>{
   if(!e.ctrlKey&&!e.metaKey&&!e.shiftKey&&!e.altKey)dismiss(false)
 })
 function switchView(){
   dismiss(false)
   const supply=location.hash==='#oferta-ficha',box=document.getElementById('lookup225')
   const target=document.getElementById(supply?'offerLookup':'home225')
   if(!target||box.parentElement===target)return
   target.append(box)
   const requested=new URLSearchParams(location.search).get('code34')
   if(supply&&!input.value&&/^\d{1,12}$/.test(requested||''))input.value=requested
   if(input.value)show(input.value)
 }
 document.addEventListener('DOMContentLoaded',switchView)
 window.addEventListener('hashchange',switchView)
 form.onsubmit=e=>{e.preventDefault();consult(input.value.trim(),input)}
 form.onreset=clear
 input.oninput=clear
 root.addEventListener('click',e=>{
   const button=e.target.closest('[data-code225]')
   if(button)consult(button.dataset.code225,button)
 })
 copy.onclick=async()=>{
   try{await navigator.clipboard.writeText(card.innerText);msg.textContent=' Resumen copiado.'}
   catch{msg.textContent=' Selecciona el texto y cópialo manualmente.'}
 }
})()
</script>
