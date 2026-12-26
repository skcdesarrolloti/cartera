(()=>{
 const el=id=>document.getElementById('owner-'+id),root=el('report'),form=el('form'),today=root.dataset.day
 const endpoint=new URL(location.href)
 endpoint.hash=''
 endpoint.searchParams.set('view','markets')
 endpoint.searchParams.set('focus','promotion')
 endpoint.searchParams.set('section','reports')
 const store=new Map(), manual=new Map(), fields=form.elements
 let limit=10,loaded=false,blobUrl='',version=0
 const state=row=>row.due<=today?'Vencido':'Por vencer'
 function invalidate(){
   version++
   el('result').hidden=true
   el('page').removeAttribute('src')
   el('download').querySelectorAll('input').forEach(input=>input.remove())
   if(blobUrl)URL.revokeObjectURL(blobUrl)
   blobUrl=''
   el('error').textContent=''
 }
 function mode(){
   for(const [name,excluded] of [['canon','venta'],['venta','arriendo']]){
     const input=fields.namedItem(name)
     input.disabled=input.parentElement.hidden=fields.namedItem('mode').value===excluded
     input.required=!input.disabled
   }
 }
 function warning(row){
   if(row.advisorStatus==='inactive')return 'Consultor no vigente · '+row.advisor+' · Reasignar'
   if(!row.advisor||row.advisorStatus==='missing')return 'Sin consultor · Asignar'
   return ''
 }
 function edit(row={}){
   invalidate()
   form.reset()
   for(const [k,v] of Object.entries(row)){
     const f=fields.namedItem(k)
     if(f&&v!=null)f.value=v
   }
   if(row.llamadas!=null&&!row.historyDay)fields.namedItem('historyDay').value=today
   el('assignment').textContent=(warning(row)||'Consultor asignado · '+row.advisor)+(row.llamadas!=null?' | Llamadas o interesados · '+row.llamadas+(row.llamadas===1?' registro hasta ':' registros hasta ')+(row.historyDay||today):' | Historial pendiente')
   el('assignment').classList.toggle('assignment-alert',!!warning(row))
   mode()
   fields.namedItem('code').readOnly=!!row.code
   el('title').textContent=row.code?'Revisar #'+row.code+(row.snapshot?' · Dashboard '+row.snapshot:'')+(row.estimated?' · Confirma la fecha estimada':''):'Preparar por código'
   form.hidden=false
   el('list').hidden=true
   el('import').open=false
   form.scrollIntoView({block:'start'})
 }
 function draw(){
   const all=new Map([...manual,...store])
   el('list').hidden=!form.hidden||!all.size
   const filter=el('advisor').value
   const rows=[...all.values()].filter(r=>(filter==='!review'?warning(r):!filter||r.advisor===filter)&&(!el('mode').value||r.mode===el('mode').value)&&
     (!el('due').value||state(r)===el('due').value)&&(r.code+' '+(r.barrio||'')).toLowerCase().includes(el('find').value.toLowerCase().trim()))
     .sort((a,b)=>a.due.localeCompare(b.due))
   const late=rows.filter(x=>x.due<=today).length
   el('total').textContent=rows.length+' inmuebles · '+late+' vencidos · '+(rows.length-late)+' por vencer · Mayor retraso primero'
   const pending=rows.filter(warning).length
   if(pending)el('total').textContent+=' · Revisar asignación: '+pending
   el('rows').replaceChildren()
   for(const r of rows.slice(0,limit)){
     const card=document.createElement('div'),label=document.createElement('span'),btn=document.createElement('button')
     card.className='unit'
     const days=Math.round((Date.parse(today)-Date.parse(r.due))/86400000)
     const unit=Math.abs(days)===1?' día':' días'
     const tag=document.createElement('strong')
     tag.textContent=days===0?'Vence hoy':days>0?days+unit+' de retraso':'Vence en '+(-days)+unit
     tag.style.color=days>=0?'#a33813':'#006e63'
     label.textContent=['#'+r.code,r.tipo,r.barrio,r.mode,r.due+(r.estimated?' (estimada)':'')].filter(Boolean).join(' · ')
     btn.type='button'
     btn.textContent='Preparar PDF'
     btn.onclick=()=>edit(r)
     const detail=document.createElement('small')
     detail.style.display='block'
     detail.textContent=(warning(r)||'Consultor · '+r.advisor)+(r.llamadas!=null?' · '+r.llamadas+(r.llamadas===1?' registro de llamada':' registros de llamada'):' · Historial pendiente')
     if(warning(r))card.classList.add('assignment-alert')
     label.append(detail)
     card.append(tag,label,btn)
     el('rows').append(card)
   }
   el('more').hidden=rows.length<=limit
 }
 async function request(action){
   const data=new FormData()
   data.set('action',action)
   if(action==='batch')data.set('batch',el('batch').value)
   data.set('csrf',root.dataset.csrf)
   if(action==='pdf')for(const [k,v] of new FormData(form))data.set('report['+k+']',v)
   const response=await fetch(endpoint,{method:'POST',body:data,cache:'no-store'})
   const mime=response.headers.get('content-type')||''
   if(action==='pdf'&&response.ok&&mime.includes('application/pdf'))return response.blob()
   if(!mime.includes('application/json'))throw Error('Consulta interrumpida. Comprueba la sesión.')
   const result=await response.json()
   if(!response.ok)throw Error(result.error||'No se pudo completar la consulta.')
   return result
 }
 let syncing=false
 async function sync(){
   if(syncing)return
   loaded=true
   syncing=true
   el('status').textContent='Consultando la cobertura de hoy…'
   try{
     const data=await request('list')
     store.clear()
     for(const r of data.rows)store.set(r.code,r)
     const advisor=el('advisor'),selected=advisor.value
     advisor.replaceChildren(new Option('Todos los consultores',''),new Option('Revisar asignación','!review'))
     for(const name of [...new Set(data.rows.map(r=>r.advisor).filter(Boolean))].sort())advisor.add(new Option(name,name))
     advisor.value=selected
     if(advisor.selectedIndex<0)advisor.selectedIndex=0
     const history=data.rows.find(r=>r.historyDay)?.historyDay
     el('status').textContent=(history?'Historial al '+history+'. ':'')+(data.offline?'API no disponible. ':'')+(data.fallback?'Dashboard Comercial · corte '+data.day+' · '+data.fallback+' fichas provisionales. Plazos calculados al día de hoy. Confirma vigencia antes de compartir. ': '')+(!store.size?'Sin fichas identificadas. Usa el listado del Dashboard o prepara por código.':'')+(store.size>data.fallback?(store.size-data.fallback)+' fichas desde la API.':'')
   }catch(err){store.clear();el('status').textContent=err.message+' Puedes preparar por código.'}
   finally{syncing=false;draw()}
 }
 function select(id){
   const reports=id==='reports',club=id==='club'
   root.hidden=!reports
   document.getElementById('club-plan').hidden=!club
   document.getElementById('benefit-plan').hidden=id!=='benefits'
   document.getElementById('action-strategies').hidden=reports||club||id==='benefits'
   for(const key of ['reports','strategy','club','benefits'])document.getElementById('action-'+key).setAttribute('aria-pressed',String(key===id))
   const year=document.getElementById('advisor-year')
   if(year){
     let input=year.querySelector('input[name="actions"]')
     if(!input){input=document.createElement('input');input.type='hidden';input.name='actions';year.append(input)}
     input.value=id;input.disabled=id==='strategy'
   }
   if(reports&&!loaded)sync()
 }
 for(const id of ['reports','strategy','club','benefits'])document.getElementById('action-'+id).onclick=()=>{
   const url=new URL(location.href)
   if(id==='strategy')url.searchParams.delete('actions')
   else url.searchParams.set('actions',id)
   url.hash='acciones-mercadeo'
   history.replaceState(history.state,'',url)
   select(id)
 }
 function selectAction(){
   const id=new URL(location.href).searchParams.get('actions')
   select(location.hash==='#campaigns24'?'strategy':['club','reports','benefits'].includes(id)?id:'strategy')
 }
 document.addEventListener('DOMContentLoaded',selectAction)
 window.addEventListener('hashchange',()=>{if(['#acciones-mercadeo','#campaigns24'].includes(location.hash))selectAction()})
 if(el('save'))el('save').onclick=async()=>{
   const b=el('save');b.disabled=true
   try{
     const data=await request('batch')
     el('batch').value=''
     el('saved').textContent=' Guardadas '+data.count+' fichas.'
     invalidate();form.hidden=true;await sync()
   }catch(e){el('saved').textContent=e.message}finally{b.disabled=false}
 }
 el('new').onclick=()=>edit()
 el('close').onclick=()=>{invalidate();form.hidden=true;form.reset();draw();root.scrollIntoView()}
 el('more').onclick=()=>{limit+=10;draw()}
 for(const id of ['find','mode','due','advisor'])el(id).oninput=()=>{limit=10;draw()}
 const shift=n=>new Date(Date.parse(today)+n*86400000).toISOString().slice(0,10)
 el('add').onclick=()=>{
   const text=el('paste').value
   el('paste').value=''
   let n=0
   for(const match of text.matchAll(/#(\d{1,12})\s+[^#]{0,140}?\b(Arriendo\s*\/\s*Venta|Venta\s*\/\s*Arriendo|Mixt[ao]|Venta|Arriendo)\s+(?:Vencido|En alerta|Alerta)\s+(\d{1,5})\s*\/\s*(\d{1,4})\s*d[ií]as/gi)){
     const [,code,op,age,term]=match
     if(!Number(term))continue
     const mode=/^(venta|arriendo)$/i.test(op)?op.toLowerCase():'mixta'
     manual.set(code,{code,mode,last:shift(-age),due:shift(term-age),estimated:true})
     n++
   }
   el('status').textContent=n?'Filas leídas de hoy · '+n+'. Se agrupan por código. Confirma las fechas antes de generar.':'No se reconocieron filas. Copia desde el código hasta los días de vigencia.'
   el('import').open=!n
   if(n){invalidate();form.hidden=true}
   draw()
 }
 form.oninput=e=>{invalidate();if(e.target.name==='desde'||e.target.name==='last'){fields.namedItem('llamadas').value='';fields.namedItem('historyDay').value='';el('assignment').textContent=el('assignment').textContent.split(' | ')[0]+' | Revalidar historial para las nuevas fechas'}if(e.target.name!=='check')fields.namedItem('check').checked=false;mode()}
 form.onsubmit=async e=>{
   e.preventDefault()
   invalidate()
   const current=version,code=fields.namedItem('code').value
   el('error').textContent='Generando informe…'
   try{
     const pdf=await request('pdf')
     if(current!==version)return
     blobUrl=URL.createObjectURL(pdf)
     const download=el('download')
     download.action=endpoint.href
     const add=(name,value)=>{
       const f=document.createElement('input')
       f.type='hidden'
       f.name=name
       f.value=value
       download.append(f)
     }
     add('action','download')
     add('csrf',root.dataset.csrf)
     add('day',today)
     for(const [key,value] of new FormData(form))add('report['+key+']',value)
     el('caption').textContent='Vista previa · #'+code
     el('page').src=blobUrl
     el('error').textContent=''
     el('result').hidden=false
     el('result').scrollIntoView()
   }catch(err){if(current===version)el('error').textContent=err.message}
 }
})()
