/* Metas de gestión: utiliza series homologadas del informe, nunca recalcula saldos. */
(function(root,factory){const api=factory();if(typeof module==='object'&&module.exports)module.exports=api;else{root.IndicatorGoals=api;const start=()=>api.mount(document);if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',start);else start();}})(typeof window!=='undefined'?window:globalThis,function(){
'use strict';
const finite=n=>typeof n==='number'&&Number.isFinite(n);
function unitInfo(unit){
  const key=String(unit||'').toLowerCase().trim();
  if(['%','pct','porcentaje'].includes(key))return {label:'%',margin:'pp',help:'Escribe 16 para 16 %. La distancia y el margen se expresan en puntos porcentuales (pp).'};
  if(['cop','pesos'].includes(key))return {label:'COP',margin:'COP',help:'Pesos colombianos; ingresa el importe completo, sin convertirlo a millones.'};
  if(['dias','días','dia','día'].includes(key))return {label:'días',margin:'días',help:'Tiempo medido en días; por ejemplo, 45 significa 45 días.'};
  if(['veces','x'].includes(key))return {label:'veces',margin:'veces',help:'Relación entre dos importes; por ejemplo, 1,5 veces. No es 1,5 %.'};
  if(['#','numero','número','unidades'].includes(key))return {label:'#',margin:'#',help:'Cantidad de unidades o eventos; no es un porcentaje.'};
  return {label:unit||'Sin unidad definida',margin:unit||'Sin unidad definida',help:'Unidad conservada del catálogo. Si falta, revisa la definición antes de fijar una meta.'};
}
const monthIndex=m=>Number(m.slice(0,4))*12+Number(m.slice(5))-1;
const monthAt=n=>`${Math.floor(n/12)}-${String(n%12+1).padStart(2,'0')}`;
const addMonth=(m,n)=>monthAt(monthIndex(m)+n);
const months=(a,b)=>Array.from({length:Math.max(0,monthIndex(b)-monthIndex(a)+1)},(_,i)=>addMonth(a,i));
function generate(p,end,cadence,final,lower,upper){
  if(!/^20\d\d-(0[1-9]|1[0-2])$/.test(end))throw Error('Elige el mes del objetivo final.');
  if(p.direction==='maintain'?(!finite(lower)||!finite(upper)||lower>upper):!finite(final))throw Error('Ingresa la meta final o los dos límites de la banda.');
  const duration=monthIndex(end)-monthIndex(p.base_month);if(duration<1||duration>36)throw Error('El horizonte debe ser de 1 a 36 meses desde el corte base.');
  if(![1,3].includes(cadence))throw Error('Frecuencia inválida.');
  const offsets=[];for(let i=cadence;i<duration;i+=cadence)offsets.push(i);offsets.push(duration);
  return offsets.filter(i=>addMonth(p.base_month,i)>=p.effective_month).map(i=>p.direction==='maintain'?{month:addMonth(p.base_month,i),lower,upper}:{month:addMonth(p.base_month,i),value:p.base_value+(final-p.base_value)*i/duration});
}
function validate(p,today){
  const valid=m=>typeof m==='string'&&/^20\d\d-(0[1-9]|1[0-2])$/.test(m);
  if(!valid(p.base_month)||!valid(p.effective_month)||p.base_month>today||p.effective_month<today||p.effective_month<=p.base_month)throw Error('La vigencia debe ser posterior al corte base y no anterior al mes actual.');
  if(!finite(p.base_value))throw Error('No hay valor real homologado en el corte base.');
  if(!['increase','decrease','maintain'].includes(p.direction))throw Error('Elige aumentar, disminuir o mantener.');
  if(!['linear','milestones'].includes(p.interpolation)||!finite(p.tolerance)||p.tolerance<0)throw Error('Revisa la ruta y el margen de alerta.');
  if(!p.owner.trim()||!p.action.trim())throw Error('Indica responsable y acciones concretas.');
  if(!p.milestones.length||p.milestones.length>36)throw Error('Genera al menos un hito.');
  let last=p.base_month,value=p.base_value;
  for(const h of p.milestones){
    if(!valid(h.month)||h.month<=last||h.month<p.effective_month||monthIndex(h.month)-monthIndex(p.base_month)>36)throw Error('Revisa fechas y orden de los hitos.');
    if(p.direction==='maintain'){if(!finite(h.lower)||!finite(h.upper)||h.lower>h.upper)throw Error('Revisa mínimo y máximo de la banda.');}
    else {if(!finite(h.value)||(p.direction==='increase'?h.value<value:h.value>value))throw Error('Los hitos deben seguir la dirección del objetivo.');value=h.value;}
    last=h.month;
  }return p;
}
function targetAt(p,month){
  if(!p||month<p.effective_month||month>p.milestones.at(-1).month)return null;
  const next=p.milestones.find(h=>h.month>=month);if(!next)return null;
  if(next.month===month)return p.direction==='maintain'?{lower:next.lower,upper:next.upper}:{value:next.value};
  if(p.interpolation==='milestones')return null;
  const before=p.milestones.filter(h=>h.month<month).at(-1);
  if(p.direction==='maintain'&&!before)return {lower:next.lower,upper:next.upper};
  const prev=before||{month:p.base_month,value:p.base_value};
  const ratio=(monthIndex(month)-monthIndex(prev.month))/(monthIndex(next.month)-monthIndex(prev.month));
  const lerp=k=>prev[k]+(next[k]-prev[k])*ratio;
  return p.direction==='maintain'?{lower:lerp('lower'),upper:lerp('upper')}:{value:lerp('value')};
}
function versionAt(versions,month){return versions.filter(v=>v.plan.effective_month<=month).at(-1)||null;}
function evaluate(value,target,p){
  if(!finite(value))return 'Sin dato real';if(!target)return 'Sin compromiso en este mes';
  const gap=p.direction==='maintain'?Math.max(target.lower-value,value-target.upper,0):p.direction==='increase'?Math.max(target.value-value,0):Math.max(value-target.value,0);
  return gap<=1e-10?'Cumple':gap<=p.tolerance+1e-10?'En alerta':'Fuera del objetivo';
}
function progress(actual,p){const last=p.milestones.at(-1);if(!finite(actual)||p.direction==='maintain'||last.value===p.base_value)return null;return (actual-p.base_value)/(last.value-p.base_value)*100;}
function reading(entry,versions,year,month){
 const key=year+'-'+String(month).padStart(2,'0'),plan=versionAt(versions.filter(v=>v.plan.code===entry.code),key)?.plan;
 const compatible=plan&&plan.unit===entry.unit&&plan.formula===entry.formula;
 const target=compatible?targetAt(plan,key):null,guide=entry.goal_reading||{};
 const type=target?(plan.direction==='maintain'?'range':plan.direction==='decrease'?'max':'min'):(guide.type||'review');
 const fmt=v=>finite(v)?new Intl.NumberFormat('es-CO',{maximumFractionDigits:4}).format(v):'Sin dato';
 const ref=target?.value??entry.reference;
 const label=!target&&!finite(entry.reference)?'Sin meta num\u00e9rica asignada; orientaci\u00f3n '+(type==='max'?'de m\u00e1ximo':type==='min'?'de m\u00ednimo':'por definir'):type==='range'?'Rango: '+fmt(target.lower)+' a '+fmt(target.upper):type==='max'?'M\u00e1ximo permitido: \u2264 '+fmt(ref):type==='min'?'M\u00ednimo requerido: \u2265 '+fmt(ref):'Criterio por definir con el analista';
 const source=target?'Plan vigente del perfil consultado.':'Lectura de la referencia existente; no se creó ni cambió una meta.';
 const previousKey=entry.stock_only?addMonth(key,-1):(year-1)+'-'+String(month).padStart(2,'0');
 const now=entry.value,old=entry.actuals?.[previousKey];let trend='Sin base comparable en '+previousKey+'. No se reemplazan meses faltantes.';
 if(finite(now)&&finite(old)){
  const delta=now-old,tolerance=1e-8*Math.max(1,Math.abs(now),Math.abs(old));let signal='Cambio observado; criterio por definir';
  if(type==='range'){const distance=v=>Math.max(target.lower-v,v-target.upper,0),diff=distance(now)-distance(old);signal=Math.abs(diff)<=tolerance?(distance(now)===0?'Se mantiene dentro del rango':'Distancia al rango estable'):diff<0?'Mejora: se acerca al rango':'Empeora: se aleja del rango';}
  else if(type==='min'||type==='max')signal=Math.abs(delta)<=tolerance?'Estable':((type==='max'?delta<0:delta>0)?'Mejora':'Empeora');
  trend=signal+' frente a '+previousKey+': '+fmt(old)+' → '+fmt(now)+' '+entry.unit+'; cambio '+(delta>0?'+':'')+fmt(delta)+(entry.unit==='%'?' puntos porcentuales':' '+entry.unit)+'.';
 }
 const caution=compatible&&((plan.direction==='increase'&&guide.type==='max')||(plan.direction==='decrease'&&guide.type==='min'))?' Atención: la dirección del plan guardado difiere de la orientación financiera; revísala en Configuración. No se modificó el plan.':'';
 return {type,label,trend,text:label+' '+entry.unit+'. '+source+' '+(guide.meaning||'')+' '+(guide.actions||'')+' '+(guide.warning||'')+caution,comparison:entry.stock_only?'Corte contra el mes anterior.':'Acumulados contra el mismo corte del año anterior; subir de un mes al siguiente no demuestra por sí solo mejora.'};
}
function mount(doc){
  const node=doc.getElementById('indicator-goals-data');if(!node)return;
  const data=JSON.parse(node.textContent),catalog=data.catalog,$=id=>doc.getElementById('goal-'+id),message=doc.getElementById('goals-message');
  if(data.selected_code&&catalog[data.selected_code])$('indicator').value=data.selected_code;
  if(!Object.keys(catalog).length){message.textContent='No hay indicadores configurados en este perfil. No se pueden definir metas sin un indicador y una línea base.';$('form').hidden=true;return;}
  const esc=s=>String(s??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  const fmt=n=>finite(n)?new Intl.NumberFormat('es-CO',{maximumFractionDigits:4}).format(n):'Sin dato';
  const withUnit=(n,unit)=>finite(n)?fmt(n)+' '+unit:fmt(n);
  const cutoff=`${data.year}-${String(data.month).padStart(2,'0')}`;
  let versions=[],loaded=false,loading=false,csrf='',today=new Intl.DateTimeFormat('en-CA',{timeZone:'America/Bogota',year:'numeric',month:'2-digit'}).format(new Date());
  // Intl locales may include a slash: normalize year-month explicitly.
  const parts=new Intl.DateTimeFormat('en',{timeZone:'America/Bogota',year:'numeric',month:'2-digit'}).formatToParts(new Date());today=parts.find(p=>p.type==='year').value+'-'+parts.find(p=>p.type==='month').value;
  let baseline=null,draft=null,chart=null,dirty=false,selectedCode=$('indicator').value;
  const entry=()=>catalog[$('indicator').value];
  const scoped=()=>versions.filter(v=>v.plan.code===$('indicator').value);
  const latest=()=>scoped().at(-1);
  const tell=(s,error=false)=>{message.textContent=s;message.className='alert '+(error?'alert-danger':'alert-secondary');};
  const num=id=>$(id).value.trim()===''?null:Number($(id).value);
  const bands=()=>{const yes=$('direction').value==='maintain';$('lower-field').hidden=$('upper-field').hidden=!yes;$('final-field').hidden=yes;};
  function basePlan(){const e=entry();return {code:e.code,name:e.name,unit:e.unit,basis:e.basis,formula:e.formula,base_month:cutoff,base_value:e.value};}
  function read(){return {...baseline,direction:$('direction').value,effective_month:$('effective').value,interpolation:$('interpolation').value,tolerance:num('tolerance'),owner:$('owner').value,action:$('action').value,reason:$('reason').value,milestones:Array.from($('milestones').querySelectorAll('tr')).map(tr=>{const inputs=tr.querySelectorAll('input'),v=i=>inputs[i].value.trim()===''?null:Number(inputs[i].value);return $('direction').value==='maintain'?{month:tr.dataset.month,lower:v(0),upper:v(1)}:{month:tr.dataset.month,value:v(0)};})};}
  function milestones(list){const unit=esc(unitInfo(entry().unit).label);$('milestones').innerHTML=list.map(h=>'<tr data-month="'+esc(h.month)+'"><th>'+esc(h.month)+'</th><td><div class="input-group"><input type="number" step="any" class="form-control" aria-label="Meta o mínimo '+esc(h.month)+'" value="'+esc(h.value??h.lower)+'"><span class="input-group-text">'+unit+'</span></div></td><td>'+(h.upper===undefined?'—':'<div class="input-group"><input type="number" step="any" class="form-control" aria-label="Máximo '+esc(h.month)+'" value="'+esc(h.upper)+'"><span class="input-group-text">'+unit+'</span></div>')+'</td></tr>').join('');}
  function showHistory(){
    const all=scoped();$('version').innerHTML='<option value="">Vigencias históricas del plan</option>'+all.map(v=>'<option value="'+v.id+'">Versión '+v.id+' · '+esc(v.plan.effective_month)+' · '+esc(v.plan.owner)+'</option>').join('');
    $('history').innerHTML=all.length?'<div class="table-responsive"><table class="table table-sm"><thead><tr><th>Versión / registro</th><th>Vigente desde</th><th>Responsable declarado</th><th>Acciones y motivo</th><th>Hitos comprometidos</th></tr></thead><tbody>'+all.map(v=>'<tr><td>'+v.id+'<br>'+esc(v.created_at)+'</td><td>'+esc(v.plan.effective_month)+'</td><td>'+esc(v.plan.owner)+'</td><td>'+esc(v.plan.action)+'<br>'+esc(v.plan.reason)+'</td><td>'+v.plan.milestones.map(h=>esc(h.month)+': '+(h.value===undefined?fmt(h.lower)+' – '+fmt(h.upper):fmt(h.value))).join('<br>')+'</td></tr>').join('')+'</tbody></table></div>':'<p>No hay planes guardados para este indicador y perfil. Las metas existentes de los indicadores se conservan.</p>';
  }
  function render(){
    const e=entry(),all=scoped(),chosen=all.find(v=>String(v.id)===$('version').value),unit=unitInfo(e.unit).label;
    const p=draft||chosen?.plan||latest()?.plan;
    const sourceMonths=Object.keys(e.actuals).filter(m=>m.slice(0,4)===String(data.year));
    const start=[p?.base_month||cutoff,all[0]?.plan.base_month||cutoff,sourceMonths[0]||cutoff].sort()[0],end=p? [p.milestones.at(-1).month,cutoff].sort().at(-1):cutoff;
    const labels=months(start,end),values=labels.map(m=>e.actuals[m]??null),targets=[],upper=[],statuses=[];
    for(let i=0;i<labels.length;i++){
      const m=labels[i],active=draft||chosen?.plan||versionAt(all,m)?.plan,t=targetAt(active,m);
      targets.push(t?.value??t?.lower??null);upper.push(t?.upper??null);
      statuses.push(evaluate(values[i],t,active));
    }
    $('chart-caption').textContent=(draft?'Borrador sin guardar. ':chosen?'Consulta de una versión conservada. ':'Compromisos según la vigencia de cada versión. ')+e.unit+' · '+e.basis+' Los meses sin dato no se convierten en cero; el futuro solo muestra la meta.';
    $('tracking').innerHTML=labels.map((m,i)=>'<tr><th>'+esc(m)+'</th><td>'+esc(withUnit(values[i],unit))+'</td><td>'+esc(withUnit(targets[i],unit))+(upper[i]===null?'':' – '+esc(withUnit(upper[i],unit)))+'</td><td>'+esc(statuses[i])+'</td></tr>').join('');
    const active=draft||chosen?.plan||versionAt(all,cutoff)?.plan,t=targetAt(active,cutoff),advance=active?progress(e.value,active):null;
    $('evaluation').textContent='Al corte '+cutoff+': '+evaluate(e.value,t,active)+(advance===null?'':'. Avance de la brecha entre línea base y objetivo final: '+fmt(advance)+' %.')+' El cumplimiento se evalúa contra la meta de ese mes.';
    if(typeof Chart==='undefined'){tell('No se pudo cargar la gráfica local. El detalle numérico sigue disponible.',true);return;}
    const datasets=[{label:'Resultado real · '+data.profile,data:values,borderColor:'#1367df',backgroundColor:'#1367df',spanGaps:false,tension:0},{label:p?.direction==='decrease'?'Límite máximo':p?.direction==='maintain'?'Mínimo de la banda':'Mínimo requerido',data:targets,borderColor:'#bd5b00',borderDash:[6,4],spanGaps:false,tension:0}];
    if(upper.some(finite))datasets.push({label:'Máximo de la banda',data:upper,borderColor:'#12805c',borderDash:[6,4],spanGaps:false,tension:0});
    if(chart)chart.destroy();chart=new Chart($('chart'),{type:'line',data:{labels,datasets},options:{responsive:true,maintainAspectRatio:false,interaction:{mode:'index',intersect:false},scales:{y:{title:{display:true,text:unit}}},plugins:{tooltip:{callbacks:{label:c=>c.dataset.label+': '+withUnit(c.parsed.y,unit)}}}}});
  }
  function select(){
    const e=entry(),last=latest(),newCycle=last&&cutoff>=last.plan.milestones.at(-1).month&&cutoff>last.plan.base_month;baseline=last&&!newCycle?{...last.plan}:basePlan();draft=null;dirty=false;
    if($('terminology')){const t=e.terminology;$('terminology').innerHTML=t?'<div><strong>ES:</strong> '+esc(t.spanish)+'</div><div><strong>EN:</strong> <span lang="en">'+esc(t.english)+'</span></div><div class="mt-1">'+esc(t.measures)+'</div>':'';}
    const units=unitInfo(e.unit),available=Object.entries(e.actuals).filter(([m,v])=>m<=cutoff&&finite(v)).sort().at(-1);
    $('current-value').textContent=withUnit(e.value,units.label);$('current-cut').textContent='Corte '+cutoff+(finite(e.value)?'':' · No se reemplaza por cero ni por otro mes.');
    $('reference-value').textContent=withUnit(e.reference,units.label);$('reference-source').textContent=(e.reference_source||'Referencia existente')+'. '+reading(e,versions,data.year,data.month).label;
    $('reference-gap').textContent=finite(e.reference)&&finite(e.value)?withUnit(e.reference-e.value,units.margin):'Sin base para comparar';
    $('unit').textContent=units.label;$('unit-help').textContent=units.help;
    $('ranges').textContent=e.health_ranges||'Sin rangos internos disponibles.';$('ranges-source').textContent=e.health_source||'Consulta la ficha del indicador.';
    $('guidance').textContent=e.partial_return?'Este retorno es parcial, no anualizado. Define hitos para el mismo corte; valida si los umbrales y la meta existente son anuales antes de usarlos.':(e.focus||'Define una dirección y una referencia sustentada.');
    $('guidance').textContent+=' '+reading(e,versions,data.year,data.month).text+' '+reading(e,versions,data.year,data.month).trend+' '+reading(e,versions,data.year,data.month).comparison;
    if(e.code==='RAZON_CORRIENTE')$('guidance').textContent+=' Contrasta esa orientación con tu meta existente y con la caja propia disponible; no se recomienda mantener un techo rígido sin revisar las causas.';
    $('source').textContent=e.basis+' Fórmula: '+e.formula+'.'+(!finite(e.value)&&available?' Último dato disponible: '+available[0]+', '+withUnit(available[1],units.label)+'. Selecciona ese corte si quieres usarlo como línea base; no se toma automáticamente.':'')+(last&&!newCycle?' El plan conserva su línea base '+last.plan.base_month+': '+withUnit(last.plan.base_value,units.label)+'.':newCycle?' El ciclo anterior terminó; el nuevo ciclo conserva su historial.':'');
    $('final-label').textContent='Meta final · '+units.label;$('lower-label').textContent='Mínimo de la banda · '+units.label;$('upper-label').textContent='Máximo de la banda · '+units.label;$('tolerance-label').textContent='Margen de alerta · '+units.margin;
    $('use-reference').disabled=!finite(e.reference);
    $('definition').textContent=e.definition||'Consulta la ficha del indicador en su rubro.';$('interpretation').textContent=e.interpretation;
    const first=[addMonth(baseline.base_month,1),today].sort().at(-1);
    $('effective').min=first;$('effective').value=first;
    $('direction').value=last?.plan.direction||'';$('interpolation').value=last?.plan.interpolation||'linear';$('tolerance').value=last?.plan.tolerance??0;
    $('owner').value=last?.plan.owner||'';$('action').value=last?.plan.action||'';$('reason').value='';
    $('end').value=last&&!newCycle?last.plan.milestones.at(-1).month:addMonth(first,5);
    const final=last?.plan.milestones.at(-1);$('final').value=final?.value??'';$('lower').value=final?.lower??'';$('upper').value=final?.upper??'';
    milestones(!newCycle?(last?.plan.milestones.filter(h=>h.month>=first)||[]):[]);bands();showHistory();render();$('save').disabled=!loaded||!finite(baseline.base_value);
  }
  async function load(){
    if(loading)return;loading=true;$('save').disabled=true;$('indicator').disabled=true;
    $('form').querySelectorAll('input,select,textarea,button').forEach(el=>{el.disabled=true;});
    try{const endpoint=new URL(data.endpoint,location.href);endpoint.searchParams.set('metas_api','1');endpoint.searchParams.set('income_profile',data.profile);endpoint.searchParams.set('area_id',data.area);
      const response=await fetch(endpoint,{credentials:'same-origin',cache:'no-store',headers:{'Accept':'application/json'}}),body=await response.json();if(!response.ok)throw Error(body.message||body.error||'No se pudo consultar el historial.');
      versions=body.versions;csrf=body.csrf;today=body.today;loaded=true;select();tell('Historial consultado. No se ha guardado ningún cambio. Las metas son comunes para NIIF y Gerencial; el selector cambia el perfil de las cifras analizadas.');
    }catch(e){loaded=false;tell(e.message,true);}finally{loading=false;$('indicator').disabled=false;$('form').querySelectorAll('input,select,textarea,button').forEach(el=>{el.disabled=false;});$('save').disabled=!loaded||!finite(baseline?.base_value);}
  }
  function preview(){const p=validate(read(),today);if(latest()&&!p.reason.trim())throw Error('Explica el motivo de la revisión.');draft=p;dirty=true;$('version').value='';render();tell('Borrador revisado sin guardar. La ruta es un objetivo de gestión; no modifica los resultados reales.');return p;}
  $('generate').addEventListener('click',()=>{try{const p={...baseline,direction:$('direction').value,effective_month:$('effective').value};if(!p.direction)throw Error('Elige una dirección.');milestones(generate(p,$('end').value,Number($('cadence').value),num('final'),num('lower'),num('upper')));draft=null;dirty=true;preview();}catch(e){tell(e.message,true);}});
  $('preview').addEventListener('click',()=>{try{preview();}catch(e){tell(e.message,true);}});
  $('use-reference').addEventListener('click',()=>{if(!finite(entry().reference))return;if($('direction').value==='maintain'){tell('Para mantener, define el mínimo y el máximo de la banda. La meta existente es una referencia, no determina ambos límites.');return;}$('final').value=entry().reference;dirty=true;draft=null;tell('Se copió la meta existente al destino del borrador. Elige la dirección y genera o revisa los hitos. No se guardó el plan.');});
  $('form').addEventListener('input',()=>{dirty=true;try{draft=validate(read(),today);render();}catch(e){draft=null;}});
  $('direction').addEventListener('change',()=>{const g=entry().goal_reading;if(($('direction').value==='increase'&&g?.type==='max')||($('direction').value==='decrease'&&g?.type==='min'))tell('Atención: la dirección elegida contradice la orientación financiera. Revisa la justificación antes de guardar.',true);bands();milestones([]);draft=null;render();});
  $('form').addEventListener('submit',async event=>{
    event.preventDefault();if(!loaded){tell('Consulta el historial antes de guardar.',true);return;}
    try{const plan=preview();$('save').disabled=true;
      const endpoint=new URL(data.endpoint,location.href);endpoint.searchParams.set('metas_api','1');endpoint.searchParams.set('income_profile',data.profile);endpoint.searchParams.set('area_id',data.area);
      const response=await fetch(endpoint,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','Accept':'application/json'},body:JSON.stringify({csrf,plan,expected:latest()?.id||0})}),body=await response.json();if(!response.ok)throw Error(body.message||body.error||'No se guardó el plan.');
      versions=body.versions;dirty=false;select();tell('Nueva versión guardada. Se conservaron las versiones anteriores. Las cifras contables y metas anteriores no cambiaron.');
    }catch(e){tell(e.message,true);}finally{$('save').disabled=!loaded;}
  });
  $('indicator').addEventListener('change',()=>{if(dirty&&!window.confirm('El borrador no está guardado. ¿Descartarlo y consultar otro indicador?')){$('indicator').value=selectedCode;return;}selectedCode=$('indicator').value;select();});$('version').addEventListener('change',()=>{draft=null;render();});
  $('reload').addEventListener('click',()=>{if(!dirty||window.confirm('El borrador no está guardado. ¿Descartarlo y recargar el historial?'))load();});
  window.addEventListener('beforeunload',e=>{if(dirty){e.preventDefault();e.returnValue='';}});
  select();
  if(data.editor)load();
}
return {generate,validate,targetAt,versionAt,evaluate,progress,addMonth,months,unitInfo,reading,mount};
});
