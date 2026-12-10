(()=>{
 'use strict';
 const $=id=>document.getElementById(id),source='https://sucasainmobiliaria.com.co',path='/control-servicios-inmobiliarios/public/financial-mirror.php';
 const money=n=>Number.isFinite(n)?'$ '+new Intl.NumberFormat('es-CO',{maximumFractionDigits:2}).format(n):'Sin dato';
 const months=['Enero','Febrero','Marzo','Abril','Mayo','Junio','Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre'];
 let snapshot=null,active='entries',popup=null,channel='',requestYear=null,timeout;
 const state={entregado:'Entregado',por_recibir:'Por recibir',recibido:'Recibido (ya salió)'};
 function node(tag,text){const n=document.createElement(tag);n.textContent=String(text??'');return n;}
 function table(key,headers,rows){const head=$('mirror-head-'+key),body=$('mirror-body-'+key);head.replaceChildren();body.replaceChildren();const tr=document.createElement('tr');for(const title of headers){const th=node('th',title);th.scope='col';tr.append(th);}head.append(tr);for(const values of rows){const row=document.createElement('tr');for(const value of values)row.append(node('td',value));body.append(row);}if(!rows.length){const row=document.createElement('tr'),cell=node('td','No hay registros en el período consultado.');cell.colSpan=headers.length;row.append(cell);body.append(row);}}
 function kpis(values){const root=$('mirror-summary');root.replaceChildren();for(const [label,value,help]of values){const card=document.createElement('article');card.append(node('span',label),node('strong',value),node('small',help));root.append(card);}}
 function select(key){active=key;document.querySelectorAll('[data-mirror-tab]').forEach(n=>{const on=n.dataset.mirrorTab===key;n.setAttribute('aria-selected',String(on));n.classList.toggle('btn-primary',on);n.classList.toggle('btn-outline-primary',!on);});for(const id of ['entries','exits','balance','endings','academy'])$('mirror-'+id).hidden=id!==key;$('mirror-empty').hidden=!!snapshot||key==='academy';$('mirror-results').hidden=!snapshot||key==='academy';render();}
 function render(){
  if(!snapshot)return;const year=Number($('mirror-year').value),month=$('mirror-month').value,period=(month?months[Number(month)-1]+' ':'')+year;
  const data=BusinessMirrorModel.build(snapshot,year,month);
  const common=[['Ocupaciones',data.entries.length,'Entradas del período'],['Desocupaciones',data.exits.length,'Salidas efectivas del período'],['Saldo de contratos',data.net,'Entradas menos salidas'],['Saldo de cánones',money(data.netCanon),'Cánones mensuales de referencia; no total anual']];
  kpis(active==='endings'?[['Contratos por terminar',data.endings.length,period],['Cánones mensuales',money(data.endingCanon),'Suma conocida de los contratos por terminar'],['Probabilidad registrada',`${data.registered} / ${data.endings.length}`,'Los vacíos no equivalen a 0 %'],['Valor ponderado',data.registered?money(data.weighted):'Sin datos',data.registered<data.endings.length?'Parcial: faltan probabilidades o cánones':'Canon × probabilidad de renovación']]:common);
  $('mirror-warning').hidden=data.unknownDates===0;$('mirror-warning').textContent=`${data.unknownDates} contrato(s) sin fecha de entrega ni inicio no se incluyen en las ocupaciones. Corrige esas fechas en el origen.`;
  for(const key of ['entries','exits']){
   $('mirror-title-'+key).textContent=(key==='entries'?'Ocupaciones':'Desocupaciones')+' · '+period;
   $('mirror-help-'+key).textContent=key==='entries'?'Contratos entregados según fecha de entrega o inicio, igual que en Servicios Inmobiliarios.':'Contratos Recibidos según su fecha de recibo o fin. Los próximos a salir se consultan en Contratos por terminar.';
   const date=key==='entries'?'ingreso':'egreso';
   table(key,[key==='entries'?'Fecha de entrada':'Fecha de salida','Contrato','Inmueble','Funcionario','Tipo / destinación','Canon mensual','Cuota administración inmueble','Comisión admin. · %','Días de gracia','Estado actual','Auditoría SIMI'],data[key].slice().sort((a,b)=>String(b[date]).localeCompare(String(a[date]))).map(r=>[r[date],r.contrato,r.inmueble,data.employees[r.funcionario]||r.funcionario||'Sin funcionario',[r.tipo,r.destinacion].filter(Boolean).join(' / '),money(r.canon),money(r.admin),r.tasa_admin==null?'Sin dato':r.tasa_admin+' %',r.dias_gracia??'Sin dato',state[r.estado]||r.estado,r.estado_simi||'Sin auditar']));
  }
  $('mirror-title-balance').textContent='Saldo mensual · '+period;$('mirror-help-balance').textContent='Movimientos ocurridos en cada mes. El saldo de contratos no es el inventario total activo; el saldo de cánones no es facturación anual ni ingreso propio.';
  table('balance',['Mes','Ocupaciones','Desocupaciones','Saldo contratos','Canon de entradas','Canon de salidas','Saldo cánones mensuales'],data.months.map(r=>[months[r.month-1],r.entries,r.exits,r.net,money(r.entryCanon),money(r.exitCanon),money(r.netCanon)]));
  $('mirror-title-endings').textContent='Contratos por terminar · '+period;$('mirror-help-endings').textContent='Vencimientos del origen, con canon actualizado por carta cuando corresponde. No se descuentan como salidas efectivas. Una probabilidad vacía permanece sin registrar.';
  table('endings',['Vencimiento','Contrato','Inmueble','Estado','Canon mensual','Probabilidad renovación','Valor ponderado mensual'],data.endings.slice().sort((a,b)=>String(a.fin_contrato).localeCompare(String(b.fin_contrato))).map(r=>[r.fin_contrato,r.contrato,r.inmueble,r.estado_contrato,money(r.canon),r.probability==null?'Sin registrar':r.probability+' %',money(r.weighted_value)]));
 }
 document.querySelectorAll('[data-mirror-tab]').forEach(n=>n.addEventListener('click',()=>select(n.dataset.mirrorTab)));
 $('mirror-month').addEventListener('change',render);
 $('mirror-year').addEventListener('change',()=>{snapshot=null;channel='';clearTimeout(timeout);$('mirror-updated').textContent='';$('mirror-status').textContent='Año cambiado. Pulsa Actualizar espejo para consultar ese período.';select(active);});
 $('mirror-connect').addEventListener('click',()=>{
  if(!$('mirror-year').reportValidity())return;requestYear=Number($('mirror-year').value);channel=Array.from(crypto.getRandomValues(new Uint8Array(16)),n=>n.toString(16).padStart(2,'0')).join('');
  if(popup&&!popup.closed)popup.close();popup=window.open(source+path+'?'+new URLSearchParams({year:String(requestYear),channel}),'skc_financial_mirror','popup,width=650,height=480');
  clearTimeout(timeout);$('mirror-status').textContent=popup?'Consultando Servicios Inmobiliarios… Si solicita acceso, inicia sesión allí y vuelve a pulsar Actualizar espejo.':'Permite la ventana de conexión de este sitio y vuelve a pulsar Actualizar espejo.';
  timeout=setTimeout(()=>{$('mirror-status').textContent='La consulta no ha terminado. Revisa la ventana de conexión o vuelve a intentarlo. Los datos anteriores, si los hay, conservan su fecha de consulta.';},60000);
 });
 window.addEventListener('message',event=>{
  const message=event.data;if(event.origin!==source||event.source!==popup||!channel||message?.type!=='skc-financial-mirror'||message.channel!==channel)return;
  clearTimeout(timeout);channel='';if(!message.success){$('mirror-status').textContent=message.message||'No fue posible actualizar el espejo.';return;}
  try{BusinessMirrorModel.build(message.data,requestYear,'');if(Number($('mirror-year').value)!==requestYear)return;snapshot=message.data;select(active);const generated=new Date(snapshot.generated_at);$('mirror-updated').textContent='Consulta de origen: '+(Number.isNaN(generated.valueOf())?snapshot.generated_at:generated.toLocaleString('es-CO',{timeZone:'America/Bogota'}));$('mirror-status').textContent='Espejo actualizado. Datos consultados en Servicios Inmobiliarios; no se modificaron contratos ni presupuestos.';if(popup&&!popup.closed)popup.close();}catch(error){$('mirror-status').textContent=error.message;}
 });
 select('entries');
})();
