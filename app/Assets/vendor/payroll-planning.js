(() => {
  'use strict';
  const data = JSON.parse(document.getElementById('payroll-data').textContent);
  const plan = data.plan, readOnly = data.readOnly;
  plan.budget ||= {accounts:{},confirmed:false};
  let dirty = data.preview, submitting = false, editingId = null, active = data.tab;
  const $ = id => document.getElementById(id);
  const el = (tag, text, cls) => { const n = document.createElement(tag); if (text !== undefined) n.textContent = text; if (cls) n.className = cls; return n; };
  const change = () => { dirty = true; $('editing-status').textContent = 'Cambios sin guardar. Pulsa Calcular y revisar para verlos en la proyección, o Guardar borrador para conservarlos.'; $('export-payroll').disabled = true; if($('feed-payroll-button'))$('feed-payroll-button').disabled=true; };
  const numeric = v => v === '' ? null : Number(v);
  function field(parent, label, value, callback, opts = {}) {
    const box = el('div', undefined, opts.cls || 'col-md-4'), lab = el('label', label, 'form-label');
    const input = el('input', undefined, 'form-control'); input.setAttribute('aria-label',label); input.type = opts.text ? 'text' : 'number'; input.value = value ?? ''; input.disabled = readOnly;
    if (!opts.text) { input.min = 0; input.step = 'any'; if (opts.max !== undefined) input.max = opts.max; }
    else input.maxLength = opts.max || 160;
    input.addEventListener('input', () => { callback(opts.text ? input.value : numeric(input.value)); change(); });
    lab.appendChild(input); box.appendChild(lab); parent.appendChild(box); return input;
  }
  function select(parent, label, value, options, callback) {
    const box = el('div', undefined, 'col-md-4'), lab = el('label', label, 'form-label'), input = el('select', undefined, 'form-select'); input.setAttribute('aria-label',label); input.disabled = readOnly;
    Object.entries(options).forEach(([v,t]) => { const o = el('option',t); o.value = v; o.selected = v === value; input.appendChild(o); });
    input.addEventListener('change', () => { callback(input.value); change(); }); lab.appendChild(input); box.appendChild(lab); parent.appendChild(box);
  }
  function show(tab) {
    active = tab; document.querySelectorAll('[data-tab]').forEach(b => { const on=b.dataset.tab===tab; b.className='btn '+(on?'btn-primary':'btn-outline-primary'); b.setAttribute('aria-current',on?'page':'false'); });
    document.querySelectorAll('.payroll-section').forEach(s => { s.hidden = s.id !== 'section-'+tab; });
  }
  function people() {
    const list=$('people-list'), sel=$('person-months'), selected=sel.value; list.replaceChildren();sel.replaceChildren();
    if(!plan.people.length){const tr=el('tr'),td=el('td','Aún no has registrado funcionarios.');td.colSpan=7;tr.appendChild(td);list.appendChild(tr);}
    plan.people.forEach(p => {
      const tr=el('tr'); const allocation = Object.values(p.allocation).some(v=>v===null) ? 'Pendiente' : `Servicio ${p.allocation.servicio} %, administración ${p.allocation.administracion} %, comercial ${p.allocation.comercial} %`;
      [p.name,p.role,p.type==='laboral'?'Laboral':'Honorarios',p.salary===null?'Pendiente':Number(p.salary).toLocaleString('es-CO'),`${p.first}–${p.last}`,allocation].forEach(t=>tr.appendChild(el('td',t)));
      const td=el('td'); const b=el('button',readOnly?'Ver ficha':'Editar','btn btn-sm btn-outline-primary');b.type='button';b.addEventListener('click',()=>edit(p));td.appendChild(b);tr.appendChild(td);list.appendChild(tr);
      const o=el('option',p.name+' · '+p.role);o.value=p.id;sel.appendChild(o);
    });
    if(plan.people.some(p=>p.id===selected))sel.value=selected;months();
  }
  function edit(p) {
    editingId=p.id;const box=$('person-editor');box.hidden=false;box.replaceChildren();box.appendChild(el('h3','Ficha del funcionario','h6'));const row=el('div',undefined,'row g-3');box.appendChild(row);
    field(row,'Nombre',p.name,v=>p.name=v,{text:true});field(row,'Cargo',p.role,v=>p.role=v,{text:true});
    select(row,'Vinculación',p.type,{laboral:'Contrato laboral',servicios:'Prestación de servicios / honorarios'},v=>{p.type=v;edit(p);months();});
    field(row,p.type==='laboral'?'Salario mensual presupuestado':'Honorario mensual presupuestado',p.salary,v=>p.salary=v);
    field(row,'Mes inicial (1–12)',p.first,v=>p.first=v,{max:12});field(row,'Mes final (1–12)',p.last,v=>p.last=v,{max:12});
    if(p.type==='laboral'){
      field(row,'Auxilio mensual autorizado',p.transport,v=>p.transport=v);
      box.appendChild(el('p','Las comisiones se calcularán en Nuevos negocios. Esta ayuda calcula únicamente la nómina fija y sus cargas.','help'));
    }
    box.appendChild(el('h4','Distribución del costo por función','h6 mt-4'));box.appendChild(el('p','Los tres porcentajes deben sumar 100 %. Puedes dejarlos vacíos para conservar la distribución pendiente.','help'));
    const alloc=el('div',undefined,'row g-3');box.appendChild(alloc);[['servicio','Costo del servicio %'],['administracion','Administración %'],['comercial','Comercial %']].forEach(([k,l])=>field(alloc,l,p.allocation[k],v=>p.allocation[k]=v,{max:100}));
    if(p.type==='laboral'){
      const details=el('details',undefined,'mt-3');details.appendChild(el('summary','Tasas individuales (vacío = parámetro general)'));const rates=el('div',undefined,'row g-3 mt-1');details.appendChild(rates);Object.entries(data.rates).forEach(([k,l])=>field(rates,l+' %',p.overrides[k],v=>p.overrides[k]=v,{max:100}));box.appendChild(details);
    }
    const note=el('div',undefined,'row g-3 mt-2');field(note,'Observaciones / soporte',p.notes,v=>p.notes=v,{text:true,max:2000});box.appendChild(note);
    const close=el('button','Terminar edición de ficha','btn btn-outline-primary mt-3');close.type='button';close.addEventListener('click',()=>{box.hidden=true;editingId=null;people();});box.appendChild(close);
    if(!readOnly){const remove=el('button','Retirar de este borrador','btn btn-outline-danger mt-3 ms-2');remove.type='button';remove.addEventListener('click',()=>{if(!confirm('¿Retirar a esta persona del borrador? Las versiones guardadas se conservan.'))return;plan.people=plan.people.filter(x=>x.id!==p.id);box.hidden=true;editingId=null;change();people();});box.appendChild(remove);}
  }
  function months() {
    const host=$('month-editor');host.replaceChildren();const p=plan.people.find(x=>x.id===$('person-months').value);if(!p){host.appendChild(el('p','Registra primero un funcionario en el paso 1.'));return;}
    const fields=p.type==='servicios'?['dias','honorario','deduccion']:['dias','salarial','no_salarial','anticipo','deduccion','ibc','base_prestaciones','base_vacaciones'];
    const scroll=el('div',undefined,'scroll'),table=el('table',undefined,'table table-sm table-bordered'),thead=el('thead'),tr=el('tr');tr.appendChild(el('th','Mes'));fields.forEach(k=>tr.appendChild(el('th',data.fields[k])));thead.appendChild(tr);table.appendChild(thead);const body=el('tbody');
    for(let m=1;m<=12;m++){const row=el('tr');row.appendChild(el('th',String(m)));fields.forEach(k=>{const td=el('td'),i=el('input',undefined,'form-control form-control-sm monthly-input');i.type='number';i.min=0;i.step='any';if(k==='dias')i.max=30;i.value=p.months[m][k]??'';i.disabled=readOnly||m<p.first||m>p.last;i.setAttribute('aria-label',data.fields[k]+' mes '+m);i.addEventListener('input',()=>{p.months[m][k]=numeric(i.value);change();});td.appendChild(i);row.appendChild(td);});body.appendChild(row);}table.appendChild(body);scroll.appendChild(table);host.appendChild(scroll);
    host.appendChild(el('p',p.type==='servicios'?'Honorario vacío usa la base mensual × días / 30. No se liquidan aportes patronales ni prestaciones laborales.':'Las bases vacías usan la fórmula explicada en el paso 3. Un valor escrito reemplaza esa base. Otros salariales y no salariales son importes del mes, no valores diarios.','help mt-2'));
  }
  $('person-months').addEventListener('change',months);
  document.querySelectorAll('[data-tab]').forEach(b=>b.addEventListener('click',()=>{people();show(b.dataset.tab);}));
  if(!readOnly){
    $('add-person').addEventListener('click',()=>{const p={id:'f_'+crypto.randomUUID().replaceAll('-',''),name:'',role:'',type:'laboral',first:1,last:12,salary:null,transport:0,commission_mode:'ninguna',commission_rate:0,commission_basis:'',notes:'',allocation:{servicio:null,administracion:null,comercial:null},overrides:Object.fromEntries(Object.keys(data.rates).map(k=>[k,null])),months:{}};
      for(let m=1;m<=12;m++)p.months[m]=Object.fromEntries(Object.keys(data.fields).map(k=>[k,k==='dias'?30:['salarial','no_salarial','anticipo','deduccion'].includes(k)?0:null]));plan.people.push(p);change();people();edit(p);});
    $('parameter-source').addEventListener('input',e=>{plan.parameters.source=e.target.value;plan.parameters.confirmed=false;$('parameter-confirmed').checked=false;change();});
    $('parameter-confirmed').addEventListener('change',e=>{plan.parameters.confirmed=e.target.checked;change();});
    $('payroll-form').addEventListener('submit',e=>{
      const badInput=[...document.querySelectorAll('.payroll-section input:not([disabled])')].find(i=>!i.closest('#payroll-feed-form')&&!i.checkValidity());
      if(badInput){e.preventDefault();const section=badInput.closest('.payroll-section');if(section)show(section.id.replace('section-',''));badInput.reportValidity();return;}
      const save=e.submitter?.value==='save'; const invalid=plan.people.find(p=>!p.name.trim()||!p.role.trim()||p.first<1||p.last>12||p.first>p.last||!Number.isInteger(p.first)||!Number.isInteger(p.last));
      if(invalid){e.preventDefault();alert('Completa nombre, cargo y meses de vinculación.');show('funcionarios');edit(invalid);return;}
      const allocation=plan.people.find(p=>{const a=Object.values(p.allocation),v=a.filter(x=>x!==null);return v.length&& (v.length!==3||v.some(x=>x<0||x>100)||Math.abs(v.reduce((s,x)=>s+x,0)-100)>.0001);});
      if(allocation){e.preventDefault();alert('La distribución debe sumar 100 % o quedar toda vacía.');show('funcionarios');edit(allocation);return;}
      if(plan.parameters.confirmed&&(!plan.parameters.source.trim()||Object.values(plan.parameters.rates).some(v=>v===null))){e.preventDefault();alert('Completa tasas y soporte antes de confirmar los parámetros.');show('parametros');return;}
      if(save&&$('save-reason').value.trim().length<8){e.preventDefault();alert('Escribe un motivo del guardado de al menos 8 caracteres.');$('save-reason').focus();return;}
      $('payroll-payload').value=JSON.stringify(plan);$('payroll-target-tab').value='proyeccion';submitting=true;
    });
  }
  Object.entries(data.rates).forEach(([k,l])=>field($('parameters-editor'),l+' %',plan.parameters.rates[k],v=>{plan.parameters.rates[k]=v;plan.parameters.confirmed=false;$('parameter-confirmed').checked=false;},{max:100}));
  if($('budget-mapping')){
    for(const [k,def] of Object.entries(data.components)){
      const box=el('div',undefined,'col-md-6'),label=el('label',def[0],'form-label'),sel=el('select',undefined,'form-select');sel.setAttribute('aria-label','Cuenta destino '+def[0]);sel.disabled=readOnly;
      const pending=el('option','Sin cuenta: pendiente si tiene importe');pending.value='';sel.appendChild(pending);
      for(const [code,r] of Object.entries(data.catalog)){if(['51051805','51950505'].includes(code))continue;const opt=el('option',code+' · '+r.name);opt.value=code;sel.appendChild(opt);}
      sel.value=plan.budget.accounts[k]||'';sel.addEventListener('change',()=>{plan.budget.accounts[k]=sel.value;plan.budget.confirmed=false;$('budget-mapping-confirmed').checked=false;change();});label.appendChild(sel);box.appendChild(label);$('budget-mapping').appendChild(box);
    }
    $('budget-mapping-confirmed').addEventListener('change',e=>{plan.budget.confirmed=e.target.checked;change();});
  }
  $('payroll-feed-form')?.addEventListener('submit',e=>{if(dirty){e.preventDefault();alert('Guarda y recarga la última versión de nómina antes de incorporarla al presupuesto.');return;}submitting=true;});
  $('export-payroll').addEventListener('click',()=>{
    const keys=['month','name','role','type','basico','salarial','auxilio','no_salarial','devengado','descuentos','neto','aportes','provisiones','costo'];
    const csvCell=v=>{let s=v===null?'Pendiente':String(v??'');if(typeof v==='number')s=String(v).replace('.',',');else if(/^[=+@\-\t\r]/.test(s))s="'"+s;return '"'+s.replaceAll('"','""')+'"';};
    const rows=[['Mes','Nombre','Cargo','Vinculación','Básico / honorario','Otros salariales','Auxilio','No salariales','Devengado','Descuentos','Neto','Aportes empresa','Provisiones','Costo total','Pendientes'],...data.calculation.lines.map(r=>[...keys.map(k=>r[k]),r.issues.join('. ')])];
    const blob=new Blob(['\uFEFF'+rows.map(row=>row.map(csvCell).join(';')).join('\r\n')],{type:'text/csv;charset=utf-8;'});const url=URL.createObjectURL(blob),a=el('a');a.href=url;a.download='Nomina_proyectada_'+data.year+'.csv';a.click();setTimeout(()=>URL.revokeObjectURL(url),1000);
  });
  window.addEventListener('beforeunload',e=>{if(dirty&&!submitting&&!readOnly){e.preventDefault();e.returnValue='';}});
  people();show(active);if(dirty)$('editing-status').textContent='Cálculo actualizado. Los cambios todavía no están guardados.';
})();
