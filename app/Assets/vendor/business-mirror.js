(()=>{
 'use strict';
 const $=id=>document.getElementById(id),keys=['stats','entries','exits','balance','growth','costs','endings','academy'];
 const money=n=>Number.isFinite(n)?'$ '+new Intl.NumberFormat('es-CO',{maximumFractionDigits:2}).format(n):'Sin dato';
 const pct=n=>Number.isFinite(n)?new Intl.NumberFormat('es-CO',{maximumFractionDigits:2}).format(n)+' %':'Sin dato';
 const amount=c=>c?money(c.known)+(c.missing?' + pendiente ('+c.missing+')':''):'Sin dato';
 const count=n=>Number.isFinite(n)?new Intl.NumberFormat('es-CO').format(n):'Sin dato';
 let snapshot=null,active='stats',sequence=0;
 const states={entregado:'Entregado',por_recibir:'Por recibir',recibido:'Recibido'};
 function hasValues(value){return typeof value==='number'?value>0:Array.isArray(value)?value.length>0:value&&typeof value==='object'?Object.values(value).some(hasValues):false;}
 function node(tag,text){const n=document.createElement(tag);n.textContent=String(text??'Sin dato');return n;}
 function table(key,headers,rows){const head=$('mirror-head-'+key),body=$('mirror-body-'+key);head.replaceChildren();body.replaceChildren();const tr=node('tr','');for(const title of headers){const th=node('th',title);th.scope='col';tr.append(th);}head.append(tr);for(const values of rows){const row=node('tr','');for(const value of values)row.append(node('td',value));body.append(row);}if(!rows.length){const row=node('tr',''),cell=node('td','No hay registros en el período consultado.');cell.colSpan=headers.length;row.append(cell);body.append(row);}}
 function kpis(values){$('mirror-summary').replaceChildren(...values.map(([label,value,help])=>{const card=node('article','');card.append(node('span',label),node('strong',value),node('small',help));return card;}));}
 function select(key){active=key;document.querySelectorAll('[data-mirror-tab]').forEach(n=>{const on=n.dataset.mirrorTab===key;n.setAttribute('aria-selected',String(on));n.classList.toggle('btn-primary',on);n.classList.toggle('btn-outline-primary',!on);});for(const id of keys)$('mirror-'+id).hidden=id!==key;$('mirror-empty').hidden=!!snapshot||key==='academy';$('mirror-results').hidden=!snapshot||key==='academy';render();}
 function panel(key,title,help,headers,rows){$('mirror-title-'+key).textContent=title;$('mirror-help-'+key).textContent=help;table(key,headers,rows);}
 function render(){
  if(!snapshot)return;
  const reports=snapshot.reports,c=reports.contratos.data,s=c.resumen,period=c.periodo.desde+' a '+c.periodo.hasta;
  kpis([['Ocupaciones',count(s.ocupaciones?.cantidad),period],['Desocupaciones',count(s.desocupaciones?.cantidad),period],['Saldo de contratos',count(s.balance),'Entradas menos salidas'],['Saldo de cánones',money(s.canon_neto),'Referencia mensual; no ingreso anual']]);
  const warnings=[...(snapshot.errors||[]),...(snapshot.statistics?.warnings||[])];
  renderStatistics();
  if(active==='endings'){
   kpis([['Inventario al cierre',count(s.inventario_arrendado_al_cierre),c.periodo.hasta],['Por recibir hoy',count(s.por_desocupar_hoy),'Estado actual; no vencimientos futuros']]);
   panel('endings','Contratos por terminar','La API aún no entrega el listado completo de vencimientos ni las probabilidades de renovación. Consúltalos en Servicios Inmobiliarios; no se calculan a partir de los movimientos del período.',['Información'],[['Pendiente de incorporar el reporte contractual a la API.']]);
  }
  for(const [key,kind,title,date] of [['entries','ocupacion','Ocupaciones','ingreso'],['exits','desocupacion','Desocupaciones','egreso']]){
   const rows=c.detalle.filter(r=>r.movimiento===kind).slice().sort((a,b)=>String(b[date]).localeCompare(String(a[date])));
   panel(key,title+' · '+period,key==='entries'?'Fecha de entrega o inicio del contrato. El canon y la cuota de administración del inmueble se presentan separados.':'Salidas efectivas de contratos Recibidos en su fecha de recibo o fin.',
    ['Fecha','Contrato','Inmueble','Funcionario','Tipo / destinación','Canon mensual','Cuota administración inmueble','Comisión administración · %','Días de gracia','Estado','Auditoría SIMI'],
    rows.map(r=>[r[date],r.contrato,r.inmueble,r.nombre_funcionario||r.funcionario||'Sin funcionario',[r.tipo,r.destinacion].filter(Boolean).join(' / '),money(r.canon),money(r.admin),Number.isFinite(r.porcentaje_administracion)?r.porcentaje_administracion+' %':'Sin dato',r.dias_gracia,states[r.estado]||r.estado,r.estado_simi]));
  }
  panel('balance','Saldo mensual · '+period,'El inventario al cierre se consulta en el origen; no se deduce solo de las entradas y salidas del período. El saldo de cánones no es ingreso propio ni caja.',
   ['Mes','Ocupaciones','Desocupaciones','Saldo contratos','Canon entradas','Canon salidas','Saldo cánones','Inventario al cierre'],
   c.mensual.map(r=>[r.mes,count(r.ocupaciones?.cantidad),count(r.desocupaciones?.cantidad),count(r.balance),money(r.ocupaciones?.canon),money(r.desocupaciones?.canon),Number.isFinite(r.ocupaciones?.canon)&&Number.isFinite(r.desocupaciones?.canon)?money(r.ocupaciones.canon-r.desocupaciones.canon):'Sin dato',count(r.inventario_al_cierre)]));
  if(active==='balance')kpis([['Saldo de contratos',count(s.balance),period],['Inventario al cierre',count(s.inventario_arrendado_al_cierre),c.periodo.hasta],['Reposición',Number.isFinite(s.indice_reposicion_pct)?s.indice_reposicion_pct+' %':'No calculable','Ocupaciones / desocupaciones × 100'],['Saldo cánones',money(s.canon_neto),'Referencia mensual; no ingreso anual']]);
  const g=reports.crecimiento?.data;
  if(g){
   panel('growth','Aumentos registrados · '+period,'Cartas de aumento del período. La cartera que devuelve este reporte corresponde a hoy, con cobertura propia del origen.', ['Mes','Cartas canon','Aumento canon','Cartas administración','Aumento administración'],Object.entries(g.trend||{}).map(([month,r])=>[month,count(r.canon),money(r.canon_increase),count(r.admin),money(r.admin_increase)]));
   if(active==='growth'){
    kpis([['Aumento de cánones',money(g.types?.canon?.increase),'Suma registrada en cartas'],['Aumento administración',money(g.types?.admin?.increase),'Cuotas del inmueble; no comisión'],['Contratos cartera hoy',count(g.portfolio?.contracts),'No equivale al inventario histórico'],['Cánones cartera hoy',money(g.portfolio?.canon),'Referencia mensual actual']]);
    for(const [key,label] of [['canon','canon'],['admin','administración']])if(g.types?.[key]?.unknown>0)warnings.push(g.types[key].unknown+' carta(s) de '+label+' sin referencia anterior conocida.');
   }
  }else panel('growth','Aumentos','No fue posible consultar este reporte. Actualiza para intentarlo nuevamente.',['Estado'],[['Sin datos confirmados.']]);
  const cost=reports.costo_entrega_recibo?.data;
  if(cost){
   panel('costs','Entregas y recibos · '+period,'Ingreso de referencia: un mes de comisión más derechos por contrato entregado. No es el ingreso recurrente de todo el año. Los gastos siguen la fecha del reporte de entrega o recibo.', ['Mes','Ingresos de referencia','Gasto servicio','Gasto transporte','Gastos totales','Beneficio de referencia'],cost.mensual.map(r=>[r.mes,money(r.ingresos),money(r.gasto_servicio),money(r.gasto_transporte),money(r.gastos),money(r.beneficio_neto)]));
   if(active==='costs'){
    const t=cost.resumen;kpis([['Comisión de un mes',money(t.comision),'De contratos entregados en el período'],['Derechos',money(t.derechos),'De contratos entregados en el período'],['Gastos entrega / recibo',money(t.gastos),'Servicio y transporte registrados'],['Beneficio de referencia',money(t.beneficio_neto),'Ingreso de referencia menos gastos']]);
    if(Number.isFinite(t.gasto_servicio)&&Number.isFinite(t.gasto_transporte)&&t.gasto_servicio+t.gasto_transporte!==t.gastos)warnings.push('El total de gastos del origen difiere de servicio + transporte. Revisa el registro original; el espejo conserva los importes reportados.');
    if(hasValues(cost.sin_fecha))warnings.push('El origen informa registros sin fecha; consulta su detalle antes de conciliar.');
    if(hasValues(cost.gastos_excluidos))warnings.push('El origen informa gastos excluidos de este cálculo.');
   }
  }else panel('costs','Entregas y recibos','No fue posible consultar este reporte. Actualiza para intentarlo nuevamente.',['Estado'],[['Sin datos confirmados.']]);
  $('mirror-warning').hidden=!warnings.length;$('mirror-warning').textContent=warnings.join(' ');
 }
 function renderStatistics(){
  const stats=snapshot?.statistics;if(!stats)return;
  const selected=$('mirror-employee').value;
  const total=selected?stats.employees.find(r=>r.key===selected):stats.total;
  if(!total)return;
  const headers=['Negocios','Cánones mensuales incorporados','Canon promedio','Administración · % ponderado','Administración · % media simple','Derechos · % ponderado','Comisión mensual nominal','Derechos de nuevos contratos','Ingreso de referencia entregas','Cuota administración inmueble'];
  const values=r=>[count(r.count),amount(r.canon),money(r.average_canon),pct(r.weighted_admin_pct),pct(r.mean_admin_pct),pct(r.weighted_rights_pct),amount(r.commission),amount(r.rights),amount(r.reference_income),amount(r.property_admin)];
  const monthly=selected?stats.employee_monthly.filter(r=>r.key===selected):stats.monthly;
  table('stats-monthly',['Mes',...headers],monthly.map(r=>[r.month||r.label,...values(r)]));
  table('stats-employees',['Funcionario',...headers],stats.employees.filter(r=>!selected||r.key===selected).map(r=>[r.label,...values(r)]));
  table('stats-employee-monthly',['Mes','Funcionario',...headers],stats.employee_monthly.filter(r=>!selected||r.key===selected).map(r=>[r.month,r.label,...values(r)]));
  const names={commission:'Comisión de un mes',rights:'Derechos',reference_income:'Ingreso de referencia entregas'};
  table('stats-check',['Concepto','Suma de contratos','Reporte de entregas','Diferencia · contratos menos reporte'],Object.entries(stats.reconciliation).map(([k,r])=>[names[k],money(r.calculated),money(r.reported),money(r.delta)]));
  if(active==='stats')kpis([['Nuevos negocios',count(total.count),total.label],['Canon promedio',money(total.average_canon),'Solo contratos del período'],['Comisión mensual nominal incorporada',amount(total.commission),'No es toda la facturación recurrente del período'],['Derechos',amount(total.rights),'Una vez por contrato entregado'],['Ingreso de referencia de entregas',amount(total.reference_income),'Una comisión de un mes + derechos'],['Administración ponderada',pct(total.weighted_admin_pct),'Comisión / cánones × 100']]);
 }
 async function load(){
  if(!$('mirror-year').reportValidity()||$('mirror-connect').disabled)return;
  const id=++sequence;snapshot=null;select(active);$('mirror-updated').textContent='';$('mirror-status').textContent='Consultando Servicios Inmobiliarios…';$('mirror-connect').disabled=true;
  const url=new URL(location.href);url.searchParams.set('action','data');url.searchParams.set('anio',$('mirror-year').value);url.searchParams.set('mes',$('mirror-month').value);
  try{
   const response=await fetch(url,{cache:'no-store',headers:{Accept:'application/json'}});let result;try{result=await response.json();}catch{throw Error('No se recibió una respuesta válida. Comprueba tu sesión y vuelve a actualizar.');}
   if(id!==sequence)return;if(!response.ok||!result.success)throw Error(result.message||'No fue posible consultar el espejo.');
   snapshot=result.data;const previousEmployee=$('mirror-employee').value;const options=[node('option','Todos los funcionarios')];options[0].value='';for(const employee of snapshot.statistics?.employees||[]){const option=node('option',employee.label);option.value=employee.key;options.push(option);}$('mirror-employee').replaceChildren(...options);if(options.some(o=>o.value===previousEmployee))$('mirror-employee').value=previousEmployee;select(active);$('mirror-updated').textContent='Consultado en origen: '+new Date(snapshot.reports.contratos.generated_at).toLocaleString('es-CO',{timeZone:'America/Bogota'});$('mirror-status').textContent='Espejo actualizado · corte '+snapshot.reports.contratos.data.periodo.hasta+'.';
  }catch(error){if(id===sequence)$('mirror-status').textContent=error.message;}finally{if(id===sequence)$('mirror-connect').disabled=false;}
 }
 document.querySelectorAll('[data-mirror-tab]').forEach(n=>n.addEventListener('click',()=>select(n.dataset.mirrorTab)));
 for(const id of ['mirror-year','mirror-month'])$(id).addEventListener('change',()=>{sequence++;snapshot=null;select(active);$('mirror-updated').textContent='';$('mirror-status').textContent='Período cambiado. Pulsa Actualizar espejo.';$('mirror-connect').disabled=$('mirror-connect').dataset.configured!=='1';});
 $('mirror-employee').addEventListener('change',render);$('mirror-stats-academy').addEventListener('click',event=>{event.preventDefault();select('academy');});
 $('mirror-connect').addEventListener('click',load);select('stats');
})();
