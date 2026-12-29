// Dos cohortes de publicaciones. Los totales de ejecución se mantienen fuera de la matriz.
function rows332(groups,year,line,dimension){
 const pair=[year-1,year].map(y=>groups[y]?.[line])
 const keys=new Set(pair.flatMap(g=>Object.keys(g?.[dimension]||{})))
 const indexes=line==='mixed'?[2,3]:[line==='rent'?2:3]
 function values(g,k){
   if(!g||g[dimension]==null)return {n:null,closed:null,rate:null}
   const count=i=>g.totals[i]==null?null:k===null?g.totals[i]:(g[dimension][k]?.[i]??0)
   const n=count(0),states=indexes.map(count)
   const closed=states.includes(null)?null:states.reduce((x,y)=>x+y,0)
   return {n,closed,rate:n&&closed!=null?closed/n:null,rent:count(2),sale:count(3)}
 }
 const total=pair.map(g=>values(g,null))
 function row(k){
   const [a,b]=pair.map(g=>values(g,k))
   const delta=a.n==null||b.n==null?null:b.n-a.n
   const label=dimension==='staff'?(pair[1]?.names?.[k]||pair[0]?.names?.[k]||'Sin asignar'):k
   return {id:k,label:k===null?'Total':label||'Sin procedencia',a,b,delta,
     share:total[1].n&&b.n!=null?b.n/total[1].n:null,change:a.n&&delta!=null?delta/a.n:null}
 }
 return {rows:Array.from(keys,row),base:row(null)}
}
function decision332(r,min,weight){
 if(r.delta==null)return ['','Pendiente','Conciliar ambos períodos.']
 if(r.a.n>=min&&r.delta<0)return ['low','Recuperar','Revisar pérdida de aportes y cambios de registro.']
 if(!r.b.n)return ['','Sin actividad','Verificar continuidad y nombre del canal.']
 if(r.b.n<min||r.share<weight||r.a.n===0)return ['warn','Desarrollar','Probar con perfiles del 3.2 y verificar cierres propios.']
 return ['good','Fortalecer','Validar calidad y capacidad antes de escalar.']
}
const params332={min:5,weight:5,group:'items',metric:'n',sort:'current',selected:new Set()}
function render332(){
 const block=root.querySelector('[data-base332]')
 if(!block||!['growth','quality','priority','pivot'].includes(view332))return
 const box=block.querySelector('[data-table332]'),year=Number(block.dataset.year332)
 const pivot=view332==='pivot',quality=view332==='quality',priority=view332==='priority'
 block.querySelector('[data-deals332]').hidden=!quality
 const p=params332,dim=pivot?p.group:'items',staff=dim==='staff'
 const {rows,base}=rows332(JSON.parse(block.dataset.base332),year,mode,dim)
 box.replaceChildren()
 function add(parent,tag,value){
   const e=document.createElement(tag)
   if(value!=null)e.textContent=value
   parent.append(e);return e
 }
 const pct=n=>n==null?'—':n.toLocaleString('es-CO',{style:'percent',maximumFractionDigits:1})
 const sign=n=>n==null?'—':(n>0?'+':'')+n
 const state=mode==='rent'?'Arrendados':mode==='sale'?'Vendidos':'Arrendados o vendidos'
 const guides={
   growth:['¿Qué fuentes ganaron o perdieron participación?','Verde indica aumento de fichas, rojo disminución y amarillo estabilidad. El gris indica falta de base comparable. Compare también su peso en la modalidad.'],
   quality:['¿Qué proporción figura hoy con resultado?','La señal compara el porcentaje actual de cada fuente con el de su modalidad. Verde indica que lo alcanza y rojo que queda por debajo. Amarillo indica muestra pequeña. Estos estados pueden incluir terceros. La calidad de los datos y la vigencia se revisan en 3.1.9 y 3.1.3.'],
   priority:['¿Dónde concentrar la revisión para '+(year+1)+'?','Rojo para recuperar fuentes que perdieron fichas desde una base suficiente. Amarillo para desarrollar fuentes nuevas, pequeñas o con poco peso. Verde para fortalecer las demás fuentes activas. El gris indica falta de actividad o de datos.'],
   pivot:['¿Cómo se distribuyen los resultados?','Elija una dimensión y un indicador. La selección vacía incluye todos los registros. Las fuentes y los consultores son dos lecturas del mismo inventario. El desglose de canales por consultor está en Evolución.']
 }
 const [question,guide]=guides[view332]
 add(box,'b',question);add(box,'p',guide)
 if(quality)add(box,'p','Referencia de la modalidad en '+year+' · '+pct(base.b.rate)+' con resultado. El contrato propio por fuente está pendiente de conciliación.')
 if(base.a.n==null||base.b.n==null)add(box,'p','Falta conciliar al menos un período. El guion señala que no hay una base verificable.').className='warn'
 const controls=add(box,'div');controls.className='origin-filters'
 function select(label,key,options){
   const el=add(add(controls,'label',label),'select')
   for(const [val,text] of Object.entries(options))el.add(new Option(text,val))
   el.value=p[key];el.onchange=()=>{p[key]=el.value;if(key==='group'){p.selected.clear()}render332()}
 }
 function number(label,key,max){
   const el=add(add(controls,'label',label+' '),'input')
   el.type='number';el.min=1;el.max=max;el.required=true;el.value=p[key];el.style.width='75px'
   el.onchange=()=>{if(!el.reportValidity()){el.value=p[key];return}p[key]=el.valueAsNumber;render332()}
 }
 if(priority||quality)number('Mínimo de fichas','min',100000)
 if(priority)number('Peso mínimo (%)','weight',100)
 if(priority||quality)add(box,'small','Umbrales exploratorios de esta sesión. No cambian las metas aprobadas.')
 if(pivot){
   select('Agrupar por','group',{items:'Fuente',staff:'Consultor'})
   select('Indicador','metric',{n:'Captaciones',closed:state+' hoy',rate:'% con resultado',...(mode==='mixed'?{rent:'Arrendados hoy',sale:'Vendidos hoy'}:{})})
   if(mode!=='mixed'&&['rent','sale'].includes(p.metric)){p.metric='closed';return render332()}
   select('Orden','sort',{current:'Mayor valor reciente',drop:'Mayor caída',name:'Alfabético'})
   const filter=add(box,'details')
   const summary=add(filter,'summary','Seleccionar '+(staff?'consultores':'fuentes')+' · '+(p.selected.size||'Todos'))
   const list=add(filter,'div');list.className='origin-filters'
   for(const r of rows){
     const label=add(list,'label'),input=add(label,'input');input.type='checkbox';input.checked=p.selected.has(r.id);label.append(' '+r.label)
     input.onchange=()=>{if(input.checked)p.selected.add(r.id);else p.selected.delete(r.id);summary.textContent='Selección · '+(p.selected.size||'Todos');draw()}
   }
   const reset=add(controls,'button','Limpiar selección');reset.type='button';reset.onclick=()=>{p.selected.clear();render332()}
 }
 const help=add(box,'p');help.hidden=true;help.className='intro331'
 const scroll=add(box,'div');scroll.className='scroll'
 const table=add(scroll,'table'),head=add(add(table,'thead'),'tr'),body=add(table,'tbody')
 const metric=pivot?p.metric:'n'
 const format=n=>metric==='rate'?pct(n):n??'—'
 const diff=r=>r.a[metric]==null||r.b[metric]==null?null:r.b[metric]-r.a[metric]
 const delta=r=>metric==='rate'&&diff(r)!=null?sign(Number((100*diff(r)).toFixed(1)))+' pp':sign(diff(r))
 const cols=[[staff?'Consultor':'Fuente',staff?'Responsable registrado en la publicación.':'Procedencia declarada al captar el inmueble.',r=>r.label]]
 const put=(...args)=>cols.push(args)
 const countHelp='Fichas nuevas por fecha de publicación en los meses seleccionados.'
 if(pivot){
   for(const [key,y] of [['a',year-1],['b',year]])put(y,'El porcentaje divide fichas con resultado entre captadas del grupo. Los estados son actuales.',r=>format(r[key][metric]))
   put('Cambio','Año reciente menos el anterior. Los porcentajes se restan en puntos porcentuales (pp).',delta)
 }else if(quality){
   for(const [key,y] of [['a',year-1],['b',year]]){
     put('Captadas '+y,countHelp,r=>r[key].n)
     put(state+' · '+y,'Estado actual de las fichas publicadas en ese período.',r=>r[key].closed)
     put('% '+y,'Fichas con resultado sobre captadas de la misma fuente y año.',r=>pct(r[key].rate))
   }
   put('Señal','Referencia del último año · '+pct(base.b.rate),r=>r.b.rate==null||base.b.rate==null?['','Sin base']:r.b.n<p.min?['warn','Muestra pequeña']:r.b.rate>=base.b.rate?['good','En referencia o más']:['low','Por debajo'])
 }else{
   put('Captadas '+(year-1),countHelp,r=>r.a.n)
   put('Captadas '+year,countHelp,r=>r.b.n)
   put('Cambio','Fichas ganadas o perdidas frente al año anterior.',delta)
   if(!priority){
     put('Variación','Cambio dividido entre las fichas del período anterior.',r=>pct(r.change))
     put('Peso '+(year-1),'Participación dentro de la misma modalidad en el año anterior.',r=>pct(base.a.n?r.a.n/base.a.n:null))
   }
   put('Peso '+year,'Participación dentro de la misma modalidad en el año reciente.',r=>pct(r.share))
   if(priority){
     put('Prioridad','Se aplica primero el criterio de recuperación y luego los de desarrollo.',r=>decision332(r,p.min,p.weight/100))
     put('Qué validar','Orientación para el analista. Las campañas se gestionan en Acciones de Mercadeo.',r=>decision332(r,p.min,p.weight/100)[2])
   }else put('Evolución','Cambio en cantidad de publicaciones. Una nueva fuente puede ser una reclasificación.',r=>r.delta==null?['','Pendiente']:!r.a.n?['','Sin base previa']:r.delta>0?['good','Aumentó']:r.delta<0?['low','Disminuyó']:['warn','Estable'])
 }
 for(const [name,text] of cols){
   const th=add(head,'th',name);th.scope='col'
   const btn=add(th,'button','?');btn.type='button';btn.dataset.help332='';btn.setAttribute('aria-label','Ayuda · '+name)
   btn.onclick=()=>{help.hidden=!help.hidden&&help.textContent===text;help.textContent=text}
 }
 function draw(){
   body.replaceChildren()
   const filtered=pivot&&p.selected.size>0
   const shown=rows.filter(r=>!filtered||p.selected.has(r.id))
   shown.sort((x,y)=>pivot&&p.sort==='name'?x.label.localeCompare(y.label,'es'):pivot&&p.sort==='drop'?(diff(x)??Infinity)-(diff(y)??Infinity):(y.b[metric]??-1)-(x.b[metric]??-1))
   if(!shown.length){add(add(body,'tr'),'td',base.b.n===0?'Sin fichas en este período.':'Desglose pendiente de conciliación.').colSpan=cols.length;return}
   function line(r,total){
     const tr=add(body,'tr');if(total)tr.className='origin-total'
     cols.forEach(([name,,get],i)=>{
       const v=total&&['Prioridad','Qué validar','Señal'].includes(name)?'':get(r)
       const cell=add(tr,i?'td':'th')
       if(Array.isArray(v))add(cell,'span',v[1]).className='signal332 '+v[0]
       else cell.textContent=v??'—'
     })
   }
   for(const r of shown)line(r,false)
   if(!filtered)line(base,true)
   else{
     const sum=key=>{
       const total=k=>shown.some(r=>r[key][k]==null)?null:shown.reduce((s,r)=>s+r[key][k],0)
       const n=total('n'),closed=total('closed')
       return {n,closed,rent:total('rent'),sale:total('sale'),rate:n&&closed!=null?closed/n:null}
     }
     line({label:'Selección',a:sum('a'),b:sum('b')},true)
   }
 }
 draw()
}