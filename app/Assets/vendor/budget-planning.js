(function(){
'use strict';
const el=id=>document.getElementById(id),node=el('budget-data');if(!node)return;
const data=JSON.parse(node.textContent),fmt=v=>v===null||!Number.isFinite(Number(v))?'Sin dato':new Intl.NumberFormat('es-CO',{maximumFractionDigits:2}).format(Number(v));
const chart=(id,labels,datasets,unit='COP')=>{
 if(!el(id)||!window.Chart)return;
 return new Chart(el(id),{
  type:'line',data:{labels,datasets},
  options:{responsive:true,maintainAspectRatio:false,spanGaps:false,
   scales:{y:{ticks:{callback:v=>fmt(v)}}},
   plugins:{tooltip:{callbacks:{label:c=>c.dataset.label+': '+(unit==='COP'?'$':'')+fmt(c.parsed.y)+(unit==='COP'?'':' '+unit)}}}
  }
 });
};
if(el('execution-data')){
 const rows=JSON.parse(el('execution-data').textContent);chart('execution-chart',rows.map(r=>r.month),[['actualIncome','Ingresos reales','#187867'],['budgetIncome','Ingresos presupuestados','#49a992'],['actualExpense','Costos y gastos reales','#ba5528'],['budgetExpense','Costos y gastos presupuestados','#e7a35b']].map(([key,label,color])=>({label,data:rows.map(r=>r[key]),borderColor:color,borderDash:key.startsWith('budget')?[6,4]:[],tension:.1})));
 el('execution-search').addEventListener('input',e=>{const text=e.target.value.toLowerCase();el('execution-rows').querySelectorAll('tr').forEach(r=>r.hidden=!r.textContent.toLowerCase().includes(text));});
 let indicatorChart=null;
 const showIndicator=()=>{const code=el('execution-indicator').value,metric=data.actualIndicators[code],budget=data.budgetIndicators[code],versions=data.goals.filter(v=>v.plan.code===code),targets=[],upper=[];
  for(let m=1;m<=data.month;m++){const cut=`${data.year}-${String(m).padStart(2,'0')}`,version=IndicatorGoals.versionAt(versions,cut),target=version?IndicatorGoals.targetAt(version.plan,cut):null;targets.push(target?.value??target?.lower??data.targets[code]?.meta??null);upper.push(target?.upper??null);}
  indicatorChart?.destroy();indicatorChart=chart('execution-indicator-chart',rows.map(r=>r.month),[
   {label:'Real · '+metric.unit,data:Array.from({length:data.month},(_,m)=>metric.series[m+1]),borderColor:'#1769cf'},
   {label:'Según presupuesto · '+metric.unit,data:Array.from({length:data.month},(_,m)=>budget?.series[m+1]??null),borderColor:'#16816d'},
   {label:'Meta / mínimo · '+metric.unit,data:targets,borderColor:'#c27610',borderDash:[6,4]},
   {label:'Máximo de mantenimiento · '+metric.unit,data:upper,borderColor:'#956dc4',borderDash:[6,4]}
  ],metric.unit);
 };el('execution-indicator')?.addEventListener('change',showIndicator);if(el('execution-indicator'))showIndicator();
 document.querySelectorAll('.goal-report').forEach(td=>{const versions=data.goals.filter(v=>v.plan.code===td.dataset.code),version=window.IndicatorGoals.versionAt(versions,`${data.year}-${String(data.month).padStart(2,'0')}`);if(!version){td.textContent='Sin plan progresivo vigente';return;}const target=IndicatorGoals.targetAt(version.plan,`${data.year}-${String(data.month).padStart(2,'0')}`);td.textContent=IndicatorGoals.evaluate(JSON.parse(td.dataset.value),target,version.plan)+' · versión '+version.id;});return;
}
if(!el('budget-save')&&!data.preview)return; // Goal editor has its own preserved storage and controls.
const clone=v=>JSON.parse(JSON.stringify(v)),key=`budget-draft:${data.area}:${data.target}`,base={};
for(const [code,row] of Object.entries(data.catalog))if(Object.keys(row.months).length)base[code]={name:row.name,months:clone(row.months),method:row.method,adjustment:row.adjustment,assumption:row.assumption||''};
let proposal=clone(base),dirty=false;
try{const saved=JSON.parse(sessionStorage.getItem(key)||'null');if(!data.preview&&saved&&saved.expected===data.expected){proposal=saved.proposal;dirty=true;}}catch(e){/* Browser storage is optional; the editor remains usable. */}
const store=()=>{dirty=true;try{sessionStorage.setItem(key,JSON.stringify({expected:data.expected,proposal}));}catch(e){}el('draft-status').textContent='Cambios locales sin guardar en el aplicativo.';};
if(dirty)el('draft-status').textContent='Propuesta local recuperada · aún sin guardar en el aplicativo.';
const ensure=code=>proposal[code]||(proposal[code]={name:data.catalog[code].name,months:{}});
const changed=code=>JSON.stringify(proposal[code]?.months||{})!==JSON.stringify(base[code]?.months||{});
function render(){
 if(!el('budget-rows'))return;const scope=el('matrix-month')?.value||'all';document.querySelectorAll('[data-budget-month]').forEach(th=>th.hidden=scope!=='all'&&th.dataset.budgetMonth!==scope);const body=el('budget-rows');body.replaceChildren();const text=el('account-search').value.toLowerCase(),kind=el('account-type').value;let visible=0,assigned=0,total=0;
 for(const [code,row] of Object.entries(data.catalog).sort(([a],[b])=>a.localeCompare(b,'es'))){
  if(!(code+' '+row.name).toLowerCase().includes(text)||kind==='income'&&!row.income||kind==='expense'&&row.income||kind==='changed'&&!changed(code))continue;
  visible++;const tr=document.createElement('tr'),name=document.createElement('td');name.style.minWidth='260px';name.textContent=code+' · '+row.name;
  const status=document.createElement('div');status.className='small text-muted';status.textContent=row.included?'Incluida en '+data.profile.toUpperCase():'Excluida del perfil consultado';name.append(status);
  const zero=document.createElement('button');zero.type='button';zero.className='btn btn-sm btn-link';zero.textContent='Confirmar ceros pendientes de esta cuenta';zero.addEventListener('click',()=>{const p=ensure(code);for(let m=1;m<=12;m++)if(!p.months[m]||p.months[m].value===null||!p.months[m].certain)p.months[m]={value:0,source:'manual',certain:true};store();render();});if(!data.preview&&!row.helper)name.append(zero);tr.append(name);
  const cat=document.createElement('td');cat.textContent=row.category;tr.append(cat);let sum=0,count=0;
  for(let m=1;m<=12;m++){const cell=proposal[code]?.months?.[m],td=document.createElement('td'),input=document.createElement('input');input.type='number';input.step='.01';input.className='form-control form-control-sm budget-cell';input.setAttribute('aria-label',`${code}, mes ${m}, COP`);input.value=cell?.value??'';input.readOnly=!!data.preview||!!row.helper;
   if(cell&&!cell.certain){input.placeholder='0 sin confirmar';input.classList.add('border-warning');input.title='Cero legado: no permite confirmar una asignación. Escribe 0 para confirmarlo.';}
   input.addEventListener('change',()=>{if(row.helper)return;const val=input.value.trim()===''?null:Number(input.value);if(val!==null&&!Number.isFinite(val))return;const p=ensure(code);p.months[m]={value:val,source:'manual',certain:val!==null};store();render();});td.append(input);td.hidden=scope!=='all'&&String(m)!==scope;tr.append(td);
   if(cell?.value!==null&&cell?.value!==undefined&&cell.certain){sum+=Number(cell.value);count++;}}
  const annual=document.createElement('td');annual.className='amount';annual.textContent=fmt(sum)+(count<12?` (${count}/12)`:'');tr.append(annual);const source=document.createElement('td');source.textContent=([...new Set(Object.values(proposal[code]?.months||{}).map(c=>c.source))].join(', ')||'Sin asignar')+(proposal[code]?.method?' · '+proposal[code].method:'');tr.append(source);body.append(tr);total+=sum;assigned+=count;
 }
 el('matrix-summary').textContent=`${visible} cuentas visibles · ${assigned} celdas con importe confirmado. Los totales anuales parciales indican su cobertura; no se suman ingresos con gastos.`;
}
el('matrix-month')?.addEventListener('change',render);el('account-search')?.addEventListener('input',render);el('account-type')?.addEventListener('change',render);render();
document.querySelectorAll('.apply-model').forEach(button=>button.addEventListener('click',()=>{if(data.catalog[data.selected]?.helper)return;const model=data.forecasts[button.dataset.model],adjustment=Number(el('adjustment').value);if(!model.months||!Number.isFinite(adjustment)||adjustment< -100||adjustment>300)return;const row=ensure(data.selected);row.method=model.label;row.adjustment=String(adjustment);for(const [m,value]of Object.entries(model.months))row.months[m]={value:Math.round(value*(1+adjustment/100)*100)/100,source:adjustment===0?'modelo':'mixto',certain:true};store();el('draft-status').textContent=`Modelo aplicado solo a ${data.selected}. Revisa sus doce meses en la matriz antes de adoptar.`;}));
if(el('forecast-chart'))chart('forecast-chart',['Ene','Feb','Mar','Abr','May','Jun','Jul','Ago','Sep','Oct','Nov','Dic'],Object.entries(data.forecasts).filter(([,f])=>f.months).map(([key,f],i)=>({label:f.label,data:Array.from({length:12},(_,m)=>f.months[m+1]),borderColor:['#1769cf','#16816d','#c27610','#8a4ba8'][i],tension:.1})));
el('builder-apply')?.addEventListener('click',()=>{if(data.catalog[el('builder-account').value]?.helper){el('draft-status').textContent='Esta cuenta se calcula en Funcionarios y nómina.';return;}const qty=Number(el('builder-qty').value),base=Number(el('builder-base').value),factor=Number(el('builder-factor').value),v=qty*base*factor;if(!Number.isFinite(v))return;const row=ensure(el('builder-account').value);row.months[el('builder-month').value]={value:Math.round(v*100)/100,source:'manual',certain:true};row.method=`Cantidad ${qty} × valor ${base} × factor ${factor}`;store();render();});
el('discard').hidden=!!data.preview;el('builder-apply')&&(el('builder-apply').disabled=!!data.preview);
el('discard').addEventListener('click',()=>{proposal=clone(base);dirty=false;try{sessionStorage.removeItem(key);}catch(e){}el('draft-status').textContent='Se descartó la propuesta local. Se muestra la última base guardada.';render();});
el('budget-save')?.addEventListener('submit',e=>{const state=e.submitter?.value;if(state==='adoptado')for(const [code,row]of Object.entries(proposal))for(let m=1;m<=12;m++)if(row.months[m]?.value===null||row.months[m]?.value===undefined||!row.months[m]?.certain){e.preventDefault();el('draft-status').textContent=`No se adoptó: falta confirmar ${code}, mes ${m}. Completa la matriz o guarda un borrador.`;return;}el('budget-payload').value=JSON.stringify(proposal);});
})();
