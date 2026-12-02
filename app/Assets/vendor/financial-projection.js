(function(){
 'use strict';
 const el=id=>document.getElementById(id),node=el('projection-data');if(!node)return;
 const data=JSON.parse(node.textContent),rows=data.rows,copy=v=>JSON.parse(JSON.stringify(v));
 const fmt=v=>v===null||v===undefined||!Number.isFinite(Number(v))?'Pendiente':new Intl.NumberFormat('es-CO',{maximumFractionDigits:2}).format(Number(v));
 const key=`financial-projection:${data.area}:${data.target}:${data.component}`,base=Object.fromEntries(Object.entries(copy(data.plan||{})));
 let plan=copy(base),dirty=false;
 if(!data.preview)try{const saved=JSON.parse(sessionStorage.getItem(key)||'null');if(saved&&saved.expected===data.expected){plan=saved.plan;dirty=true;if(el('projection-reason'))el('projection-reason').value=saved.reason||'';}}catch(e){}
 const status=text=>{if(el('projection-status'))el('projection-status').textContent=text;};
 const store=()=>{dirty=true;try{sessionStorage.setItem(key,JSON.stringify({expected:data.expected,plan,reason:el('projection-reason')?.value||''}));}catch(e){status('El navegador no pudo conservar el borrador local. Guarda una versión antes de cambiar de pestaña.');return;}status('Cambios locales sin guardar. Revisa la propuesta mensual y guarda una nueva versión.');};
 if(dirty)status('Borrador local recuperado. Aún no está guardado en el aplicativo.');
 const ensure=code=>plan[code]||(plan[code]={name:rows[code].name,months:{}});
 const get=(code,m)=>{const c=plan[code]?.months?.[m];return c&&c.certain&&c.value!==null&&c.value!==undefined?Number(c.value):null;};
 const groups=data.component==='balance'?{'1':'Activos','2':'Pasivos','3':'Patrimonio'}:{'4':'Ingresos','expense':'Costos y gastos'};
 const group=code=>data.component==='balance'?code[0]:(code[0]==='4'?'4':'expense');
 function totals(value){const result={};for(const g of Object.keys(groups))result[g]={value:0,missing:0,count:0};for(const [code,r]of Object.entries(rows)){if(!r.included)continue;const t=result[group(code)];if(!t)continue;const v=value(code);t.count++;if(v===null||v===undefined)t.missing++;else t.value+=v;}return result;}
 const totalText=t=>!t||!t.count?'Sin cuentas':t.missing===t.count?`Pendiente · 0/${t.count} cuentas`:`${fmt(t.value)}${t.missing?` · parcial: ${t.count-t.missing}/${t.count} cuentas`:''}`;
 function modelTotals(){const foot=el('projection-model-totals');if(!foot)return;foot.replaceChildren();for(const [g,label]of Object.entries(groups)){const tr=document.createElement('tr'),td=document.createElement('th');td.colSpan=8;td.textContent=label+' · propuesta anual / diciembre';tr.append(td);for(const model of ['rate','naive','mean','trend','growth']){const t=totals(c=>rows[c].projection.models[model]?.value??null)[g],cell=document.createElement('th');cell.className='amount';cell.textContent=totalText(t);tr.append(cell);}tr.append(document.createElement('td'));foot.append(tr);}}
 modelTotals();
 function applyModel(code,key){if(plan[code]?.helper)return false;if(key==='recommended')key=rows[code].recommendation?.code;if(!key)return false;const model=rows[code].projection.models[key];if(!model?.months||rows[code].historical)return false;const row=ensure(code);row.months={};for(const [m,value]of Object.entries(model.months))row.months[m]={value:value===null?null:Math.round(value*100)/100,source:key==='rate'?'mixto':'modelo',certain:value!==null};row.method=model.label;row.adjustment=key==='rate'?String(data.rate):'0';row.assumption=model.note;return true;}
 document.querySelectorAll('.choose-model').forEach(button=>button.addEventListener('click',()=>{
  if(data.preview)return;const code=button.dataset.account,model=rows[code].projection.models[button.dataset.model];if(!applyModel(code,button.dataset.model))return;
  store();render();status(`Propuesta aplicada solo a ${code} · ${model.label}. No se guardó. Revisa sus meses en «Propuesta mensual».`);
 }));
 el('bulk-apply')?.addEventListener('click',()=>{if(data.preview)return;const filter=el('projection-search').value.toLocaleLowerCase('es'),key=el('bulk-model').value,replace=el('bulk-replace').checked;let applied=0,kept=0,missing=0;
  for(const [code,r]of Object.entries(rows)){if(!(code+' '+r.name).toLocaleLowerCase('es').includes(filter)||!r.included)continue;if(!replace&&Object.values(plan[code]?.months||{}).some(c=>c.value!==null&&c.value!==undefined)){kept++;continue;}if(applyModel(code,key))applied++;else missing++;}
  if(applied){store();render();}status(`Propuesta local: ${applied} cuentas preparadas; ${kept} conservadas; ${missing} sin historia suficiente. No se guardó ni se adoptó el presupuesto.`);
 });
 el('projection-search')?.addEventListener('input',e=>{const text=e.target.value.toLocaleLowerCase('es');document.querySelectorAll('[data-search]').forEach(tr=>tr.hidden=!tr.dataset.search.includes(text));});
 function render(){
  const body=el('projection-proposal');if(!body)return;body.replaceChildren();const search=el('proposal-search')?.value.toLocaleLowerCase('es')||'';
  for(const [code,r]of Object.entries(rows)){
   if(!(code+' '+r.name).toLocaleLowerCase('es').includes(search))continue;
   const tr=document.createElement('tr');if(data.component==='flujo')tr.className=code.startsWith('third')?'third':code.startsWith('invest')?'inv':code.startsWith('finance')?'fin':'op';
   const name=document.createElement('td');name.className='account';const title=document.createElement('strong');title.textContent=`${data.component==='flujo'?'':code+' · '}${r.name}`;name.append(title);
   const origin=document.createElement('div');origin.className='small muted';origin.textContent=(plan[code]?.method||'Asignación del analista / datos cargados')+(r.historical?' · cuenta histórica conservada, fuera del catálogo actual':r.included?'':' · excluida del perfil consultado');if(plan[code]?.helper?.kind==='nomina')origin.textContent+=' · Nómina versión '+plan[code].helper.version+'; editar en Aplicativos de ayuda';name.append(origin);
   const note=document.createElement('textarea');note.className='form-control form-control-sm mt-1';note.placeholder='Supuesto, soporte y responsable';note.setAttribute('aria-label','Supuesto de '+code);note.maxLength=1000;note.value=plan[code]?.assumption||'';note.readOnly=!!data.preview||!!r.historical||!!plan[code]?.helper;note.addEventListener('input',()=>{ensure(code).assumption=note.value;store();});name.append(note);tr.append(name);
   let count=0,total=0;
   for(let m=1;m<=12;m++){
    const td=document.createElement('td');if(data.component==='flujo'&&code==='opening'&&m>1){td.textContent='Encadenado';tr.append(td);continue;}
    const cell=plan[code]?.months?.[m],input=document.createElement('input');input.type='number';input.step='.01';input.className='form-control form-control-sm budget-cell';input.value=cell?.value??'';input.readOnly=!!data.preview||!!r.historical||!!plan[code]?.helper;
    if(data.component==='flujo')input.min='0';input.setAttribute('aria-label',`${code}, mes ${m}, propuesta COP`);
    if(cell&&!cell.certain){input.classList.add('border-warning');input.title='Importe legado sin confirmar. Escribe el importe, incluido 0 cuando corresponda.';}
    const update=(redraw)=>{if(data.preview||r.historical||plan[code]?.helper)return;const v=input.value.trim()===''?null:Number(input.value);if(v!==null&&(!Number.isFinite(v)||(data.component==='flujo'&&v<0))){input.setCustomValidity('Escribe un importe válido.');if(redraw)input.reportValidity();return;}input.setCustomValidity('');const p=ensure(code);p.months[m]={value:v===null?null:Math.round(v*100)/100,source:'manual',certain:v!==null};p.method='Revisión del analista';store();const values=Array.from({length:12},(_,i)=>get(code,i+1)),count=values.filter(v=>v!==null).length,total=values.reduce((sum,v)=>sum+(v??0),0),cell=tr.children[tr.children.length-1];cell.textContent=data.component==='balance'?fmt(get(code,12)):(data.component==='flujo'&&code==='opening'?fmt(get(code,1)):`${count?fmt(total):'Pendiente'} · ${count}/12`);proposalTotals();cashSummary();};input.addEventListener('input',()=>update(false));input.addEventListener('change',()=>update(false));
    td.append(input);tr.append(td);const value=get(code,m);if(value!==null){total+=value;count++;}
   }
   const annual=document.createElement('td');annual.className='amount';annual.textContent=data.component==='balance'?fmt(get(code,12)):(data.component==='flujo'&&code==='opening'?fmt(get(code,1)):`${count?fmt(total):'Pendiente'} · ${count}/12`);tr.append(annual);body.append(tr);
  }
  proposalTotals();cashSummary();
 }
 function proposalTotals(){const foot=el('projection-proposal-totals');if(!foot||data.component==='flujo')return;foot.replaceChildren();
  for(const [g,label]of Object.entries(groups)){const tr=document.createElement('tr'),name=document.createElement('th');name.textContent=label;tr.append(name);for(let m=1;m<=12;m++){const td=document.createElement('th');td.className='amount';td.textContent=totalText(totals(c=>get(c,m))[g]);tr.append(td);}const td=document.createElement('th');td.className='amount';td.textContent=totalText(totals(c=>{if(data.component==='balance')return get(c,12);const values=Array.from({length:12},(_,i)=>get(c,i+1));return values.some(v=>v===null)?null:values.reduce((a,b)=>a+b,0);})[g]);tr.append(td);foot.append(tr);}
  const tr=document.createElement('tr'),label=document.createElement('th');label.textContent=data.component==='balance'?'Activo − Pasivo − Patrimonio · sin ajustes':'Ingresos − costos y gastos';tr.append(label);
  for(let m=1;m<=13;m++){const t=totals(c=>{if(m<=12)return get(c,m);if(data.component==='balance')return get(c,12);const values=Array.from({length:12},(_,i)=>get(c,i+1));return values.some(v=>v===null)?null:values.reduce((a,b)=>a+b,0);});const complete=Object.values(t).every(v=>v.count>0&&v.missing===0);const value=!complete?null:data.component==='balance'?t['1'].value-t['2'].value-t['3'].value:t['4'].value-t.expense.value;const td=document.createElement('th');td.className='amount';td.textContent=fmt(value);tr.append(td);}foot.append(tr);
 }
 function cashSummary(){const body=el('cash-projection-summary');if(!body)return;body.replaceChildren();let closing=null;
  const net=(m,codes)=>{let sum=0;for(const [code,sign]of Object.entries(codes)){const v=get(code,m);if(v===null)return null;sum+=v*sign;}return sum;};
  for(let m=1;m<=12;m++){const opening=m===1?get('opening',1):closing,operation=net(m,{receipts:1,payments:-1}),investment=net(m,{invest_in:1,invest_out:-1}),financing=net(m,{finance_in:1,finance_out:-1}),third=net(m,{third_in:1,third_out:-1});closing=[opening,operation,investment,financing].some(v=>v===null)?null:Math.round((opening+operation+investment+financing)*100)/100;const tr=document.createElement('tr');for(const value of [m,opening,operation,investment,financing,closing,third]){const td=document.createElement('td');td.textContent=fmt(value);if(value!==m)td.className='amount';tr.append(td);}if(closing!==null&&closing<0)tr.className='table-danger';body.append(tr);}
 }
 el('proposal-search')?.addEventListener('input',render);render();
 el('projection-reason')?.addEventListener('input',store);
 el('projection-discard')?.addEventListener('click',()=>{plan=copy(base);dirty=false;try{sessionStorage.removeItem(key);}catch(e){}if(el('projection-reason'))el('projection-reason').value='';status('Cambios locales descartados. Se conserva la última base guardada.');render();});
 el('projection-save')?.addEventListener('submit',e=>{if(data.preview){e.preventDefault();return;}if(!Object.keys(plan).length){e.preventDefault();status('No hay asignaciones para guardar. Elige un modelo o captura importes.');return;}el('projection-payload').value=JSON.stringify(plan);});
})();
