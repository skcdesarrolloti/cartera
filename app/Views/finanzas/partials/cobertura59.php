<details class="box" id="area59">
<summary>Red por barrio y zona de influencia · Piloto de captación</summary>
<p>Seleccione el barrio donde hace falta el inmueble. La ruta de avisos sirve para explorar otros sectores. Confirme el vínculo de cada aliado con el barrio objetivo antes de incluirlo.</p>
<label>Barrio objetivo<select aria-label="Barrio objetivo del piloto"></select></label>
<button type="button" data-read>Consultar cobertura</button>
<p role="status"></p><progress hidden aria-label="Consultando cobertura"></progress>
<div data-evidence></div>
<details><summary>Actores que conviene validar y beneficio propuesto</summary>
<p><b>Propietarios activos, nuevos, anteriores y futuros</b> · En arriendo, canon y neto mensual estimados. En venta, comparables por m² y neto estimado. Ofrecer una revisión de la promoción a quien retiró su ficha.</p>
<p><b>Arrendatarios, antiguos residentes e interesados</b> · Guía de mudanza o comparación de alternativas según presupuesto. Facilitar una invitación para que el propietario decida contactar a SuCasa.</p>
<p><b>Copropiedades y administradores</b> · Informe agregado de oferta y demanda del sector, sin datos personales. Confirmar la representación y el permiso de difusión.</p>
<p><b>Club PPH, voluntarios, asesores y captadores externos</b> · Canal de presentación con seguimiento y agradecimiento. Validar en 5.5 cualquier reconocimiento antes de ofrecerlo.</p>
<p><b>Codeudores</b> · Excluir del piloto salvo vínculo independiente y autorización específica. Para todos los grupos, validar finalidad, canal, vigencia y bajas en 5.3.</p>
<button type="button" data-next5="5">Revisar beneficios en 5.5</button>
</details>
<p>Mercadeo revisa el faltante territorial del 1.4 después de aplicar las captaciones válidas de todos los consultores y las recaptaciones. El aporte de una campaña forma parte del resultado del barrio. No se suma otra cuota.</p>
</details>
<script>
;(()=>{
 const root=document.getElementById('area59'),select=root.querySelector('select'),status=root.querySelector('[role=status]'),out=root.querySelector('[data-evidence]')
 const routes=<?= json_encode(json_decode(file_get_contents(dirname(__DIR__,3).'/Data/facade_routes.json'),true)['routes'],JSON_HEX_TAG|JSON_UNESCAPED_UNICODE) ?>;
 const key=s=>s.trim().toLowerCase().normalize('NFD').replace(/[\u0300-\u036f\s]/g,'')
 const params=new URLSearchParams(location.search),goal=(params.get('zone14')||'Manga').slice(0,100)
 const y=<?= (int)$year ?>,base=Math.min(y,<?= (int)(new DateTimeImmutable('today',new DateTimeZone('America/Bogota')))->format('Y') ?>)
 const names=new Map(Object.values(routes).flat().map(z=>[key(z),z]))
 if(!names.has(key(goal)))names.set(key(goal),goal)
 for(const z of [...names.values()].sort((a,b)=>a.localeCompare(b,'es')))select.add(new Option(z,z,false,key(z)===key(goal)))
 const append=(p,tag,text)=>{const node=document.createElement(tag);node.textContent=text;p.append(node);return node}
 let data,busy=false
 function show(){
   out.replaceChildren()
   if(!data)return
   const zone=select.value,route=Object.keys(routes).find(k=>+k>0&&routes[k].some(z=>key(zone)===key(z)))
   const zones=[zone,...(routes[route]||[]).filter(z=>key(zone)!==key(z))]
   const rows=zones.map(z=>{
     const units=Object.entries(data.area).filter(([n])=>key(n)===key(z)).map(([,r])=>r)
     const aff=(data.club||[]).filter(([n])=>key(n)===key(z))
     const sum=k=>units.reduce((a,r)=>a+r[k],0)
     return [z,units.length?sum('files'):null,units.length&&sum('contractFields')?sum('contracts'):null,aff.length?aff.reduce((a,r)=>a+r[1],0):null]
   })
   status.textContent='Base anual al '+data.end+' · '+(route?'Ruta '+route+' · '+zones.length+' barrios, incluido '+zone:'Sin ruta homologada')+' · Ambas líneas.'
   append(out,'b','Personas únicas y contactos autorizados · Pendientes de validación en Comercial y 5.3')
   const table=append(out,'table',''),head=table.createTHead().insertRow(),body=table.createTBody()
   for(const s of ['Sector','Fichas del período','Con contrato al corte','Afiliaciones PPH visibles'])append(head,'th',s)
   const push=(tr,r)=>r.forEach(n=>tr.insertCell().textContent=n??'S/D')
   push(body.insertRow(),rows[0])
   if(rows.length>1){
     const values=rows.slice(1)
     push(body.insertRow(),['Resto de la ruta',...[1,2,3].map(i=>values.some(r=>r[i]!=null)?values.reduce((a,r)=>a+(r[i]??0),0):null)])
     const more=append(out,'details','')
     append(more,'summary','Ver barrios de la ruta y preparar un segmento')
     const list=append(more,'table','')
     list.append(head.cloneNode(true))
     for(const r of values){
       const row=list.insertRow();push(row,r)
       const b=append(row.insertCell(),'button','Evaluar en 5.4');b.type='button'
       b.onclick=()=>segment(r[0])
     }
   }
   function segment(z){
     const s=document.querySelector('#redSKC [data-fields]')
     const fields=s.querySelectorAll('select')
     for(const f of fields)f.selectedIndex=0
     fields[0].value='Solicitar referidos'
     if(![...fields[1].options].some(o=>o.value===z))fields[1].add(new Option(z,z))
     fields[1].value=z
     document.querySelector('[data-rel5="4"]').click()
     fields[1].dispatchEvent(new Event('input',{bubbles:true}))
   }
   const b=append(out,'button','Evaluar '+zone+' en 5.4');b.type='button';b.onclick=()=>segment(zone)
   append(out,'p','Solo se suman registros visibles. S/D indica ausencia de desglose. Las afiliaciones agrupadas y las fichas sin barrio identificable quedan fuera. Una ficha con contrato puede tener varios titulares. La afiliación al Club no acredita permiso comercial.')
 }
 async function read(){
   if(busy)return
   busy=true;root.querySelector('progress').hidden=false;out.replaceChildren();data=null
   status.textContent='Consultando contratos y Club PPH…'
   try{
     for(let i=0;i<20;i++){
       const r=await (window.marketFetch||fetch)(location.pathname+'?view=markets&territory14=1&year='+(base+1)+'&month=0',{cache:'no-store'})
       if(!r.ok)break
       const d=await r.json()
       if(d.step)continue
       if(!d.area)break
       data=d;show();return
     }
     throw Error()
   }catch{status.textContent='Sin cobertura verificable. Vuelva a consultar.'}
   finally{busy=false;root.querySelector('progress').hidden=true}
 }
 root.ontoggle=()=>{if(root.open&&!data)read()}
 root.querySelector('[data-read]').onclick=read
 select.onchange=show
 if(params.get('zone14')&&params.get('rel')==='9')root.open=true
})()
</script>
