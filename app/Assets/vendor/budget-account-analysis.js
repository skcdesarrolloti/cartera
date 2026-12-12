(() => {
  'use strict';
  const data=JSON.parse(document.getElementById('account-analysis-data').textContent),plan=data.plan;
  if(!Array.isArray(plan.rows))plan.rows=[];
  const form=document.getElementById('account-analysis-form'),foundation=document.getElementById('account-foundation'),observations=document.getElementById('account-observations'),noBudget=document.getElementById('account-no-budget');
  let dirty=false,saving=false,timer,request,generation=0,calculation=data.calculation;
  let removedConcept=null;
  const money=v=>v===null||v===undefined?'Pendiente':new Intl.NumberFormat('es-CO',{maximumFractionDigits:2}).format(v);
  const el=(tag,text)=>{const n=document.createElement(tag);if(text!==undefined)n.textContent=text;return n;};
  const names=['Ene','Feb','Mar','Abr','May','Jun','Jul','Ago','Sep','Oct','Nov','Dic'];
  const moneyKeys=new Set(['prior_amount','unit_price','base_amount','asset_cost','accumulated_depreciation','residual_value']);
  const readMoney=text=>{const s=text.trim().replace(/[$\s]/g,'');if(!s)return null;if(!/^(?:\d{1,3}(?:\.\d{3})+(?:,\d{1,2})?|\d+(?:,\d{1,2})?|\d+\.\d{1,2})$/.test(s))return NaN;return Number(s.includes(',')||/\.\d{3}(?:\.|$)/.test(s)?s.replace(/\./g,'').replace(',','.'):s);};
  foundation.value=plan.foundation||'';observations.value=plan.observations||'';if(noBudget)noBudget.checked=plan.no_budget===true;
  document.getElementById('use-account-foundation-guide')?.addEventListener('click',()=>{
    const status=document.getElementById('account-foundation-guide-status');
    if(foundation.value.trim()){status.textContent='El fundamento ya tiene contenido. El modelo no lo reemplazó.';return;}
    foundation.value=document.getElementById('account-foundation-guide').textContent.trim();
    status.textContent='Modelo copiado. Completa los campos entre corchetes y guarda el análisis.';
    foundation.focus();changed();
  });
  function snapshot(){return {...plan,foundation:foundation.value,observations:observations.value,no_budget:noBudget?.checked===true,rows:data.payroll||noBudget?.checked?[]:plan.rows};}
  function payload(){document.getElementById('account-analysis-payload').value=JSON.stringify(snapshot());}
  function showCalculation(){
    const cells=document.getElementById('account-analysis-months');cells.replaceChildren();
    const values=data.payroll?Object.values(data.months).map(c=>c.value):calculation?Object.values(calculation.months):Array(12).fill(null);
    values.forEach(v=>cells.append(el('td',money(v))));cells.append(el('th',money(data.payroll?data.total.value:calculation?.annual)));
    for(const [i,row]of plan.rows.entries()){
      const line=calculation?.lines[i];
      const monthly=document.getElementById(`account-monthly-${i}`),annual=document.getElementById(`account-annual-${i}`),summary=document.getElementById(`account-line-value-${i}`),title=document.getElementById(`account-line-name-${i}`),warning=document.getElementById(`account-line-warning-${i}`);
      if(monthly)monthly.textContent=money(line?.monthly);if(annual)annual.textContent=money(line?.annual);
      if(title)title.textContent=row.name||`Concepto ${i+1}`;
      if(summary)summary.textContent=`Total año: ${money(line?.annual)}`;
      const permitStatus=document.getElementById(`permit-status-${i}`);
      if(permitStatus){const p=row.permit,excluded=p.status==='not_applicable'||['investment','third_party'].includes(p.destination),pending=p.status==='pending'||p.destination==='pending'||line?.annual==null;permitStatus.className=`badge ${excluded?'bg-secondary':pending?'bg-warning text-dark':p.status==='estimated'?'bg-info text-dark':'bg-success'} ms-2`;permitStatus.textContent=excluded?'Fuera del gasto de esta cuenta':pending?'Faltan datos':p.status==='estimated'?'Estimación presupuestal':'Cotizado / liquidado';}
      if(warning)warning.textContent=line?.annual===null?(row.base_source==='income_budget'?'Base de ingresos pendiente o cálculo incompleto.':'Completa los datos requeridos del cálculo.'):'';
      const explanation=document.getElementById(`account-line-explanation-${i}`);
      if(explanation){
        if(row.permit){
          const p=row.permit,excluded=p.status==='not_applicable'||['investment','third_party'].includes(p.destination);
          const formula=row.method.startsWith('quantity')?`${money(row.quantity)} × $ ${money(row.unit_price)}`:row.method.startsWith('percentage')?`base ${row.base_source==='income_budget'?'de ingresos guardados':`$ ${money(row.base_amount)}`} × ${money(row.rate_pct)} / ${p.rate_unit==='permille'?'1.000':'100'}`:`referencia $ ${money(row.prior_amount)}`;
          explanation.textContent=`Cálculo: ${formula}; incremento ${money(row.increase_pct)} %; participación ${money(row.participation_pct)} %. Referencia calculada: $ ${money(line?.reference_annual)}. ${excluded?'Este concepto aporta $0 al gasto de esta cuenta. Revisa el destino y las observaciones.':`Aporte anual a 51401505: $ ${money(line?.annual)}. Meses: ${row.months.map(m=>names[m-1]).join(', ')||'por definir'}. Los métodos anuales distribuyen el total; los mensuales repiten el cálculo en cada mes seleccionado.`}`;
          continue;
        }
        const frequency=({monthly:'mensual',quarterly:'trimestral',semiannual:'semestral',annual:'anual',other:'otra, descrita en observaciones'})[row.payment_frequency];
        const schedule=`Periodicidad de pago: ${frequency} (informativa). Meses del presupuesto: ${row.months.map(m=>names[m-1]).join(', ')||'ninguno'}. La periodicidad no multiplica el importe ni cambia los meses seleccionados.`;
        if(row.method==='annual'&&line?.annual!==null&&line?.annual!==undefined){
          const increase=Number(row.prior_amount)*Number(row.increase_pct)/100,count=row.months.length;
          explanation.textContent=`Referencia anual: $ ${money(row.prior_amount)}. Incremento ${money(row.increase_pct)} %: $ ${money(increase)}. Total con incremento: $ ${money(Number(row.prior_amount)+increase)}. Participación ${money(row.participation_pct)} %: total presupuestado $ ${money(line.annual)}. Distribuido entre ${count} meses seleccionados: $ ${money(line.monthly)} por mes activo. La periodicidad de pago ${({monthly:'mensual',quarterly:'trimestral',semiannual:'semestral',annual:'anual',other:'indicada'})[row.payment_frequency]} es informativa y no multiplica ni cambia los meses. Seleccionar doce meses distribuye el gasto entre doce; seleccionar marzo, junio, septiembre y diciembre lo distribuye entre cuatro.`;
        }else if(line?.annual!==null&&line?.annual!==undefined){
          const annual=['quantity_annual','percentage_annual'].includes(row.method);
          explanation.textContent=`${schedule} Total del año: $ ${money(line.annual)}. ${annual?`El total anual se distribuye entre ${row.months.length} meses; promedio $ ${money(line.monthly)} por mes activo. El último mes ajusta los centavos.`:row.method==='depreciation'?'Las cuotas respetan inicio, saldo y vida restante. Los meses excluidos no se redistribuyen en los demás.':'Cada mes seleccionado calcula su propia cuota, con el incremento desde el mes indicado. Quitar meses reduce el total; no redistribuye esas cuotas.'}`;
        }else explanation.textContent=schedule;
      }
    }
    payload();
  }
  async function recalculate(version){
    request?.abort();request=new AbortController();payload();const body=new URLSearchParams(new FormData(form));body.set('action','calculate_account_analysis');
    try{
      const response=await fetch(form.getAttribute('action')||window.location.href,{method:'POST',headers:{Accept:'application/json'},body,signal:request.signal});
      if(response.redirected||!(response.headers.get('content-type')||'').includes('application/json'))throw Error('No se pudo consultar el cálculo. Conserva la propuesta y revisa la sesión.');
      const result=await response.json();if(!response.ok)throw Error(result.error||'No se pudo calcular.');if(version!==generation)return;
      calculation=result;showCalculation();document.getElementById('account-analysis-status').textContent='Cálculo actualizado. Cambios sin guardar.';
    }catch(error){if(error.name!=='AbortError'&&version===generation)document.getElementById('account-analysis-status').textContent=error.message;}
  }
  function changed(){
    const confirmed=document.getElementById('account-saved-confirmation');if(confirmed)confirmed.hidden=true;
    dirty=true;generation++;calculation=null;showCalculation();clearTimeout(timer);
    document.getElementById('account-analysis-status').textContent='Actualizando cálculo… Cambios sin guardar.';
    const current=generation;timer=setTimeout(()=>recalculate(current),650);
  }
  function inputField(row,key,label,type='number',options={}){
    const currency=type==='number'&&moneyKeys.has(key)&&!options.choices;
    const wrap=el('label',label),node=el(options.choices?'select':type==='textarea'?'textarea':'input');wrap.className='form-label';node.className=options.choices?'form-select':'form-control';
    node.setAttribute('aria-label',label);node.disabled=data.readOnly||noBudget?.checked===true;
    if(options.choices){for(const [value,text]of options.choices){const option=el('option',text);option.value=value;node.append(option);}}
    else if(type==='textarea'){node.rows=2;node.maxLength=4000;}
    else {node.type=currency?'text':type;if(currency){node.inputMode='decimal';node.maxLength=35;}else if(type==='number'){node.min=String(options.min??0);node.max=String(options.max??1e10);node.step=options.integer?'1':'any';}else node.maxLength=options.maxLength??200;}
    node.required=options.required??false;node.value=currency&&row[key]!==null&&row[key]!==undefined?money(row[key]):row[key]??'';
    node.addEventListener(options.choices?'change':'input',()=>{const value=currency?readMoney(node.value):null;if(currency)node.setCustomValidity(value!==null&&(!Number.isFinite(value)||value<0||value>1e10)?'Escribe un valor en COP válido, por ejemplo 300.000.000 o 300.000.000,50. Máximo 10.000.000.000.':'');row[key]=currency?(Number.isFinite(value)?value:null):type==='number'&&!options.choices?(node.value===''?null:Number(node.value)):node.value;if(options.rerender)render(options.index);changed();});
    if(currency)node.addEventListener('blur',()=>{if(node.validity.valid&&row[key]!==null)node.value=money(row[key]);});
    wrap.append(node);if(currency){const hint=el('small','COP · separador de miles y hasta dos decimales');hint.className='text-secondary d-block';wrap.append(hint);}return wrap;
  }
  function removeConcept(index){
    const row=plan.rows[index],last=plan.rows.length===1,feedback=document.getElementById('account-concept-feedback');
    feedback.replaceChildren();feedback.hidden=false;
    feedback.append(el('p',last?`¿Eliminar «${row.name||'Concepto'}»? Es el único concepto: al guardar, esta cuenta quedará en $0 para los doce meses. El historial anterior se conserva.`:`¿Eliminar «${row.name||'Concepto'}» del presupuesto? El cambio se aplicará al pulsar Guardar cuenta y el historial anterior se conserva.`));
    const confirm=el('button',last?'Eliminar y dejar cuenta en $0':'Confirmar eliminación'),cancel=el('button','Cancelar');
    confirm.type=cancel.type='button';confirm.className='btn btn-sm btn-danger me-2';cancel.className='btn btn-sm btn-outline-secondary';
    cancel.addEventListener('click',()=>{feedback.hidden=true;});
    confirm.addEventListener('click',()=>{
      removedConcept={row:plan.rows.splice(index,1)[0],index,noBudgetBefore:noBudget.checked};
      if(last)noBudget.checked=true;
      render();changed();feedback.replaceChildren(el('span','Concepto eliminado de la propuesta. Pulsa Guardar cuenta para aplicar el cambio. '));
      const undo=el('button','Deshacer eliminación');undo.type='button';undo.className='btn btn-sm btn-outline-primary';
      undo.addEventListener('click',()=>{if(!removedConcept)return;const removed=removedConcept;removedConcept=null;plan.rows.splice(Math.min(removed.index,plan.rows.length),0,removed.row);noBudget.checked=removed.noBudgetBefore;render(removed.index);changed();feedback.hidden=true;});feedback.append(undo);
    });
    feedback.append(confirm,cancel);feedback.scrollIntoView({block:'nearest'});
  }
  function render(openIndex){
    if(data.payroll)return;
    const body=document.getElementById('account-analysis-lines');const opened=openIndex??[...body.querySelectorAll('details.account-line')].findIndex(n=>n.open);body.replaceChildren();
    document.getElementById('account-analysis-detail').hidden=noBudget.checked;
    plan.rows.forEach((row,i)=>{
      row.method??='monthly';row.months??=Array.from({length:12},(_,i)=>i+1);row.increase_pct??=0;row.participation_pct??=100;row.adjust_from??=1;row.base_source??='manual';row.base_account??='all';row.payment_frequency??='monthly';
      const card=el('details');card.className='account-line';card.open=i===opened;
      const header=el('summary');const title=el('span',row.name||`Concepto ${i+1}`);title.id=`account-line-name-${i}`;const value=el('span','');value.id=`account-line-value-${i}`;value.className='account-result ms-3';header.append(title,value);card.append(header);
      if(row.permit){const badge=el('span');badge.id=`permit-status-${i}`;header.append(badge);}
      if(!data.readOnly){
        const actions=el('span');actions.className='d-inline-flex gap-2 ms-3';
        const edit=el('button','Editar concepto'),remove=el('button','Eliminar concepto');edit.type=remove.type='button';edit.className='btn btn-sm btn-outline-primary';remove.className='btn btn-sm btn-outline-danger';
        edit.disabled=remove.disabled=noBudget.checked;
        edit.addEventListener('click',event=>{event.preventDefault();event.stopPropagation();card.open=true;card.querySelector('input,textarea,select')?.focus();});
        remove.addEventListener('click',event=>{event.preventDefault();event.stopPropagation();removeConcept(i);});
        actions.append(edit,remove);header.append(actions);
      }
      card.addEventListener('toggle',()=>{if(card.open)for(const other of body.children)if(other!==card)other.open=false;});
      card.append(el('p',data.readOnly?'Versión histórica: los campos son de solo consulta.':'Modifica los campos y pulsa Guardar cuenta para actualizar el presupuesto. Los cambios conservan las versiones anteriores.'));
      const fields=el('div');fields.className='account-fields mt-3';
      fields.append(inputField(row,'name','Nombre / accionista / tercero','text',{required:true}),inputField(row,'variable','Nombre de variable (opcional)','text',{maxLength:100}),inputField(row,'description','Concepto y soporte','textarea',{required:true}),inputField(row,'method','Método de cálculo','text',{choices:Object.entries(data.methods),rerender:true,index:i}));
      const permitOptional=row.permit&&(row.permit.status==='pending'||row.permit.status==='not_applicable'||row.permit.destination!=='expense');
      if(row.permit){
        const p=row.permit;
        fields.append(inputField(p,'authority','Entidad / periódico / ERA','text'),inputField(p,'project','Trámite, proyecto o titular','text'),inputField(p,'reference','Referencia, fecha y fuente de tarifa','textarea'),inputField(p,'status','Estado del soporte','text',{choices:[['pending','Pendiente · faltan datos'],['estimated','Estimado'],['quoted','Cotizado / liquidado'],['not_applicable','No aplica este año']],rerender:true,index:i}),inputField(p,'destination','Destino del costo','text',{choices:[['pending','Por definir'],['expense','Gasto de la cuenta 51401505'],['investment','Inversión / construcción · fuera de esta cuenta'],['third_party','A cargo de un tercero · fuera de esta cuenta']],rerender:true,index:i}));
      }
      const method=row.method;
      if(['monthly','annual'].includes(method))fields.append(inputField(row,'prior_amount',method==='annual'?'Valor anual de referencia':'Valor mensual de referencia','number',{required:!permitOptional}));
      if(method.startsWith('quantity'))fields.append(inputField(row,'quantity',method==='quantity_annual'?'Cantidad total del año':'Cantidad por mes','number',{required:!permitOptional}),inputField(row,'unit_price','Precio por unidad','number',{required:!permitOptional}));
      if(method.startsWith('percentage')){
        if(row.permit)fields.append(inputField(row.permit,'rate_unit','Unidad de la tarifa','text',{choices:[['percent','Porcentaje (%)'],['permille','Por mil (‰)']],rerender:true,index:i}));
        fields.append(inputField(row,'base_source','Origen de la base','text',{choices:[['manual','Base definida en este concepto'],['income_budget','Presupuesto de ingresos guardado']],rerender:true,index:i}),inputField(row,'rate_pct',row.permit?'Tarifa sobre la base':'Porcentaje sobre la base','number',{max:row.permit?.rate_unit==='permille'?1000:100,required:!permitOptional}));
        if(row.base_source==='income_budget')fields.append(inputField(row,'base_account','Cuenta de ingresos base','text',{choices:[['all','Todos los ingresos'],...data.incomeAccounts.map(a=>[a.code,`${a.code} - ${a.name}`])]}));
        else fields.append(inputField(row,'base_amount',method==='percentage_annual'?'Base anual':'Base de cada mes','number',{required:!permitOptional}));
      }
      if(method==='depreciation'){
        row.accumulated_depreciation??=0;row.residual_value??=0;row.asset_start_month??=1;
        fields.append(inputField(row,'asset_cost','Costo del activo sin terrenos','number',{required:true}),inputField(row,'accumulated_depreciation','Depreciación acumulada al inicio','number',{required:true}),inputField(row,'residual_value','Valor residual','number',{required:true}),inputField(row,'remaining_months','Vida restante (meses)','number',{min:1,max:1200,integer:true,required:true}),inputField(row,'asset_start_month','Primer mes a depreciar en el año','number',{min:1,max:12,integer:true,required:true}));
        const help=el('p','Saldo a depreciar = costo − depreciación acumulada − residual. Se distribuye por la vida restante, por meses completos, hasta agotar el saldo.');help.className='small text-secondary';fields.append(help);
      }else{
        fields.append(inputField(row,'increase_pct','Incremento %','number',{min:-100,max:300,required:true}));
        if(['monthly','quantity_monthly','percentage_monthly'].includes(method))fields.append(inputField(row,'adjust_from','Aplicar incremento desde el mes','text',{choices:names.map((n,m)=>[String(m+1),`${m+1} - ${n}`])}));
      }
      fields.append(inputField(row,'participation_pct','Participación % (100 si es todo el costo)','number',{max:100,required:true}),inputField(row,'payment_frequency','Periodicidad de pago (informativa)','text',{choices:[['monthly','Mensual'],['quarterly','Trimestral'],['semiannual','Semestral'],['annual','Anual'],['other','Otra: describir en observaciones']]}));
      card.append(fields);
      const lesson=data.methodAcademy?.[method];
      if(lesson&&!row.permit){
        const academy=el('details');academy.className='border rounded p-3 mt-3';academy.append(el('summary','Academia de este método · definición, fórmula y ejemplo'));
        const dl=el('dl');dl.className='small mt-3 mb-0';
        for(const [key,label]of Object.entries({definition:'Definición',use:'Cuándo usarlo',formula:'Fórmula',fields:'Qué significan los campos',example:'Ejemplo',scope:'Alcance y límites'}))dl.append(el('dt',label),el('dd',lesson[key]));
        academy.append(dl);card.append(academy);
      }
      const months=el('div');months.className='d-flex gap-3 flex-wrap my-3';months.append(el('strong',['annual','quantity_annual','percentage_annual'].includes(method)?'Distribuir el total en:':'Meses presupuestados:'));
      names.forEach((name,index)=>{const label=el('label'),check=el('input');check.type='checkbox';check.disabled=data.readOnly||noBudget.checked;check.checked=row.months.includes(index+1);check.addEventListener('change',()=>{row.months=check.checked?[...row.months,index+1].sort((a,b)=>a-b):row.months.filter(m=>m!==index+1);changed();});label.append(check,document.createTextNode(' '+name));months.append(label);});card.append(months);
      card.append(inputField(row,'observations','Observaciones del concepto','textarea'));
      if(row.permit){const help=el('a','Consultar academia de trámites y licencias');help.href='#permit-academy';help.addEventListener('click',()=>{document.getElementById('permit-academy').open=true;});card.append(help);}
      const results=el('div');results.className='d-flex gap-4 flex-wrap mt-3';const monthly=el('strong'),annual=el('strong');monthly.id=`account-monthly-${i}`;annual.id=`account-annual-${i}`;const m=el('span','Promedio por mes activo: '),a=el('span','Total año: ');m.append(monthly);a.append(annual);results.append(m,a);card.append(results);
      const explanation=el('p');explanation.id=`account-line-explanation-${i}`;explanation.className='small mt-3 mb-0';card.append(explanation);
      const warning=el('p','');warning.id=`account-line-warning-${i}`;warning.className='small text-warning mt-2';card.append(warning);
      body.append(card);
    });
  }
  document.getElementById('add-account-line')?.addEventListener('click',()=>{if(plan.rows.length>=100)return;noBudget.checked=false;removedConcept=null;document.getElementById('account-concept-feedback').hidden=true;const row={name:'',description:'',observations:'',method:'monthly',prior_amount:null,increase_pct:0,months:Array.from({length:12},(_,i)=>i+1)};if(data.account==='51401505')row.permit={key:'',authority:'',project:'',reference:'',status:'pending',destination:'pending',rate_unit:'percent'};plan.rows.push(row);render(plan.rows.length-1);changed();});
  document.getElementById('add-permit-model')?.addEventListener('click',()=>{
    const keys=new Set(plan.rows.map(r=>r.permit?.key).filter(Boolean)),missing=data.permitTemplates.filter(r=>!keys.has(r.permit.key));
    const status=document.getElementById('permit-model-status');
    if(plan.rows.length+missing.length>100){status.textContent='El modelo superaría el máximo de 100 conceptos.';return;}
    if(!missing.length){status.textContent='Los conceptos del modelo ya están agregados. Puedes editarlos.';return;}
    noBudget.checked=false;const start=plan.rows.length;plan.rows.push(...JSON.parse(JSON.stringify(missing)));
    if(!foundation.value.trim())foundation.value='Trámites y licencias de la empresa por obligación, entidad, vigencia y soporte. Se calcula cada concepto por valor anual, cantidad por tarifa o base por tarifa; solo el destino Gasto de esta cuenta se incorpora al P&G. Inversiones y costos de terceros se documentan sin duplicarlos.';
    status.textContent=`${missing.length} conceptos agregados sin importes asumidos. Completa los datos y guarda la cuenta.`;render(start);changed();
  });
  foundation.addEventListener('input',changed);observations.addEventListener('input',changed);noBudget?.addEventListener('change',()=>{render();changed();});
  form.addEventListener('submit',event=>{
    if(saving||data.readOnly){event.preventDefault();return;}
    const invalid=form.querySelector(':invalid');if(invalid){const card=invalid.closest('details');if(card)card.open=true;event.preventDefault();invalid.reportValidity();return;}
    payload();dirty=false;saving=true;generation++;request?.abort();clearTimeout(timer);
    document.querySelectorAll('[data-save-account]').forEach(button=>{button.disabled=true;button.textContent='Guardando cuenta…';});
    document.getElementById('account-analysis-status').textContent='Guardando en el servidor…';
  });
  window.addEventListener('pageshow',()=>{saving=false;document.querySelectorAll('[data-save-account]').forEach(button=>{button.disabled=false;button.textContent='Guardar cuenta';});});
  window.addEventListener('beforeunload',event=>{if(dirty){event.preventDefault();event.returnValue='';}});
  document.getElementById('copy-board-minutes')?.addEventListener('click',async()=>{
    const model=document.getElementById('board-minutes-model'),status=document.getElementById('board-model-status');
    try{await navigator.clipboard.writeText(model.value);status.textContent='Modelo copiado. Completa los campos antes de someterlo a aprobación.';}
    catch{model.focus();model.select();status.textContent='Texto seleccionado. Usa Ctrl+C o descarga el modelo.';}
  });
  render(plan.rows.length===1?0:undefined);showCalculation();
})();
