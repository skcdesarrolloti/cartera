<details id="close44">
<summary>Cierre mensual de las 16 firmas · preparar, revisar y publicar</summary>
<p data-due role="status">Abra para consultar el cierre.</p>
<p>Mercadeo prepara el archivo y otra persona de Gerencia lo aprueba. Hasta entonces las pantallas conservan el corte anterior. Financiera no descarga anuncios de las firmas: use exportaciones o fuentes autorizadas.</p>
<form data-prepare hidden class="bar41">
<label>Fecha del corte<input type="date" name="day" required></label>
<label>Anuncios (CSV)<input type="file" name="ads" accept=".csv,text/csv" required></label>
<label>Control de fuentes (CSV)<input type="file" name="sources" accept=".csv,text/csv"></label>
<label><input type="checkbox" name="only" value="1"> Reemplazar solo las firmas de este archivo</label>
<button type="submit">Preparar corte</button>
</form>
<p><small>Anuncios: <code>firma;operacion;codigo;barrio;tipo;url;precio;area</code>. Control: <code>firma;operacion;fecha;esperados;paginas;paginas_total;alcance;evidencia;motivo</code>, con alcance completo, muestra, sin_acceso o sin_entrega. UTF-8, separado por punto y coma.</small></p>
<div data-list></div>
<div data-detail class="scroll" tabindex="0" role="region" aria-label="Los 32 controles del corte"></div>
</details>
<script>
(()=>{
 const root=document.getElementById('close44'),q=s=>root.querySelector(s),list=q('[data-list]'),detail=q('[data-detail]'),due=q('[data-due]'),form=q('[data-prepare]');
 const url='?view=markets&competitionClose=1',ask=(...a)=>(window.marketFetch||fetch)(...a);
 let state=null,busy=false;
 const make=(tag,text='',parent)=>{const e=document.createElement(tag);e.textContent=text;parent?.append(e);return e};
 const light={green:'🟢 Comparable',amber:'🟡 Parcial',red:'🔴 Sin dato'},names={preparado:'Por aprobar',aprobado:'Publicado',devuelto:'Devuelto',revertido:'Revertido'};
 function table(heads,rows,parent){
  const t=make('table','',parent),h=make('tr','',make('thead','',t)),b=make('tbody','',t);
  heads.forEach(x=>make('th',x,h));
  for(const cells of rows){const tr=make('tr','',b);for(const c of cells){const td=make('td','',tr);c instanceof Node?td.append(c):td.textContent=c??'—'}}
 }
 function open(r){
  detail.replaceChildren();
  make('h3','Corte del '+r.fecha.split('-').reverse().join('/')+' · versión '+r.version,detail);
  table(['Firma','Operación','Estado','Recibidos','Válidos','Rechazados','Duplicados','Páginas','Consulta','Motivo o evidencia'],Object.entries(r.controles).map(([k,c])=>{
   const [i,op]=k.split('|');
   return [state.sources[i][0],op,light[c.state],c.received,c.valid,c.rejectedTotal,c.duplicates,c.pages,c.date,[c.why,c.evidence].filter(Boolean).join(' · ')];
  }),detail);
  const bad=Object.entries(r.controles).flatMap(([k,c])=>c.rejected.map(x=>[state.sources[k.split('|')[0]][0],k.split('|')[1],x[0],x[1]]));
  if(bad.length){make('h3','Filas rechazadas',detail);table(['Firma','Operación','Fila','Motivo'],bad,detail)}
 }
 function show(){
  due.textContent=state.due;form.hidden=!state.token;list.replaceChildren();
  if(!state.rows.length){make('p','Todavía no hay cierres preparados aquí. El corte de diciembre de 2026 viene con la aplicación.',list);return}
  table(['Mes','Versión','Estado','Comparables','Parciales','Sin dato','Gestión'],state.rows.map(r=>{
   const n={green:0,amber:0,red:0};Object.values(r.controles).forEach(c=>n[c.state]++);
   const act=make('span'),b=make('button','Ver controles',act);b.type='button';b.onclick=()=>open(r);
   const add=(label,action)=>{const x=make('button',label,act);x.type='button';x.onclick=()=>decide(r,action,n)};
   if(state.manager&&state.token){
    if(r.estado==='preparado'){if(Number(r.actor)!==state.actor)add('Aprobar','aprobar');add('Devolver','devolver')}
    if(r.estado==='aprobado')add('Revertir','revertir');
   }
   return [r.mes,r.version,names[r.estado]+(Number(r.parcial)?' · parcial':'')+(r.motivo?' · '+r.motivo:''),n.green,n.amber,n.red,act];
  }),list);
 }
 async function send(body){
  if(busy)return;busy=true;
  for(const x of root.querySelectorAll('button'))x.disabled=true;
  due.textContent=body?'Guardando…':'Consultando…';
  try{
   const r=await ask(url,body?{method:'POST',body}:{cache:'no-store'}),d=await r.json().catch(()=>({}));
   if(!r.ok)throw Error(d.message||'No se pudo consultar el cierre.');
   state=d;show();if(body){detail.replaceChildren();form.reset()}
  }catch(e){if(state)show();due.textContent=e.message}
  finally{busy=false;for(const x of root.querySelectorAll('button'))x.disabled=false}
 }
 function decide(r,action,n){
  const partial=action==='aprobar'&&n.green<32;
  if(action==='aprobar'&&!partial&&!confirm('¿Publicar el corte de '+r.mes+'? Reemplaza al que se ve hoy de ese mes.'))return;
  const why=action==='aprobar'&&!partial?'':prompt(partial?'Corte parcial: '+(32-n.green)+' controles sin comparar. Escriba por qué lo publica así.':action==='revertir'?'El corte deja de verse y vuelve el anterior. Escriba el motivo.':'¿Qué debe corregir Mercadeo?');
  if(why===null)return;
  const body=new FormData();
  for(const [k,v] of Object.entries({csrf:state.token,action,id:r.id,why,partial:partial?1:0}))body.set(k,v);
  send(body);
 }
 form.onsubmit=e=>{e.preventDefault();const body=new FormData(form);body.set('csrf',state.token);body.set('action','preparar');send(body)};
 root.addEventListener('toggle',()=>{if(root.open&&!state)send()});
})();
</script>
