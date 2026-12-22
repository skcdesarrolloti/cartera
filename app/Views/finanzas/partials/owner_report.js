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
 function edit(row={}){
   invalidate()
   form.reset()
   for(const [k,v] of Object.entries(row)){
     const f=fields.namedItem(k)
     if(f&&v!=null)f.value=v
   }
   mode()
   fields.namedItem('code').readOnly=!!row.code
   el('title').textContent=row.code?'Revisar #'+row.code+(row.estimated?' · Confirma la fecha estimada':''):'Preparar por código'
   form.hidden=false
   el('list').hidden=true
   el('import').open=false
   form.scrollIntoView({block:'start'})
 }
 function draw(){
   const all=new Map([...manual,...store])
   el('list').hidden=!form.hidden||!all.size
   const rows=[...all.values()].filter(r=>(!el('mode').value||r.mode===el('mode').value)&&
     (!el('due').value||state(r)===el('due').value)&&(r.code+' '+(r.barrio||'')).toLowerCase().includes(el('find').value.toLowerCase().trim()))
     .sort((a,b)=>a.due.localeCompare(b.due))
   el('total').textContent=rows.length+' inmuebles'
   el('rows').replaceChildren()
   for(const r of rows.slice(0,limit)){
     const card=document.createElement('div'),label=document.createElement('span'),btn=document.createElement('button')
     card.className='unit'
     label.textContent=['#'+r.code,r.tipo,r.barrio,r.mode,state(r),r.due+(r.estimated?' (estimada)':'')].filter(Boolean).join(' · ')
     btn.type='button'
     btn.textContent='Preparar PDF'
     btn.onclick=()=>edit(r)
     card.append(label,btn)
     el('rows').append(card)
   }
   el('more').hidden=rows.length<=limit
 }
 async function request(action){
   const data=new FormData()
   data.set('action',action)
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
 async function sync(){
   if(el('sync').disabled)return
   loaded=true
   el('sync').disabled=true
   el('status').textContent='Consultando la cobertura de hoy…'
   try{
     const data=await request('list')
     store.clear()
     for(const r of data.rows)store.set(r.code,r)
     el('status').textContent=store.size+' fichas con plazo identificado · '+data.pending+' referencias pendientes de conciliación. '+(!store.size?'Usa el listado del Dashboard o prepara un informe por código.':'')
   }catch(err){store.clear();el('status').textContent=err.message+' Puedes preparar por código.'}
   finally{el('sync').disabled=false;draw()}
 }
 function select(show){
   root.hidden=!show
   document.getElementById('action-strategies').hidden=show
   document.getElementById('action-reports').setAttribute('aria-pressed',String(show))
   document.getElementById('action-strategy').setAttribute('aria-pressed',String(!show))
   if(show&&!loaded)sync()
 }
 for(const id of ['reports','strategy'])document.getElementById('action-'+id).onclick=()=>{
   const url=new URL(location.href)
   if(id==='reports')url.searchParams.set('actions','reports')
   else url.searchParams.delete('actions')
   history.replaceState(history.state,'',url)
   select(id==='reports')
 }
 document.addEventListener('DOMContentLoaded',()=>select(new URL(location.href).searchParams.get('actions')==='reports'))
 el('new').onclick=()=>edit()
 el('close').onclick=()=>{invalidate();form.hidden=true;form.reset();draw();root.scrollIntoView()}
 el('sync').onclick=sync
 el('more').onclick=()=>{limit+=10;draw()}
 for(const id of ['find','mode','due'])el(id).oninput=()=>{limit=10;draw()}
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
 form.oninput=e=>{invalidate();if(e.target.name!=='check')fields.namedItem('check').checked=false;mode()}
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
