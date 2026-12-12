(()=>{'use strict';
 let tooltip=null,activeHelp=null;
 function hideHelp(){if(tooltip)tooltip.hidden=true;if(activeHelp){activeHelp.removeAttribute('aria-describedby');activeHelp.setAttribute('aria-expanded','false');activeHelp=null;}}
 function help(container,label,note){
  const button=document.createElement('button');button.type='button';button.textContent='?';button.className='business-calculation-help btn btn-sm btn-outline-primary';button.setAttribute('aria-label','Ver cálculo de '+label);button.setAttribute('aria-description',note);button.setAttribute('aria-expanded','false');
  Object.assign(button.style,{marginLeft:'5px',padding:'0',width:'19px',height:'19px',lineHeight:'16px',fontSize:'12px',borderRadius:'50%',verticalAlign:'middle'});
  function show(){
   hideHelp();if(!tooltip){tooltip=document.createElement('div');tooltip.id='business-calculation-tooltip';tooltip.setAttribute('role','tooltip');Object.assign(tooltip.style,{position:'fixed',zIndex:'10000',maxWidth:'min(440px, calc(100vw - 20px))',padding:'12px',background:'#143454',color:'#fff',borderRadius:'7px',boxShadow:'0 4px 14px #0004',fontSize:'14px',lineHeight:'1.5',whiteSpace:'normal',pointerEvents:'none'});document.body.append(tooltip);}
   tooltip.textContent=note;tooltip.hidden=false;activeHelp=button;button.setAttribute('aria-describedby',tooltip.id);button.setAttribute('aria-expanded','true');const rect=button.getBoundingClientRect(),tip=tooltip.getBoundingClientRect();tooltip.style.left=Math.max(10,Math.min(rect.left,window.innerWidth-tip.width-10))+'px';tooltip.style.top=(rect.bottom+tip.height+10<=window.innerHeight?rect.bottom+7:Math.max(10,rect.top-tip.height-7))+'px';
  }
  button.addEventListener('mouseenter',show);button.addEventListener('focus',show);button.addEventListener('click',show);button.addEventListener('mouseleave',()=>{if(document.activeElement!==button)hideHelp();});button.addEventListener('blur',hideHelp);container.append(button);
 }
 document.addEventListener('keydown',event=>{if(event.key==='Escape')hideHelp();});document.addEventListener('pointerdown',event=>{if(activeHelp&&event.target!==activeHelp)hideHelp();});window.addEventListener('scroll',hideHelp,true);window.addEventListener('resize',hideHelp);
 function render(stats,selected,{table,kpis,money,count,pct,amount}){
  hideHelp();if(!stats)return;
  const total=selected?stats.employees.find(r=>r.key===selected):stats.total;
  if(!total)return;
  const definitions=stats.definitions||{};
  const origin=key=>({label:definitions[key]?.origin||'Calculado aquí',description:(definitions[key]?.source||'Detalle de ocupaciones de la API')+' · '+(definitions[key]?.formula||'Consultar academia')});
  const fieldKeys=['count','canon','average_canon','weighted_admin_pct','mean_admin_pct','weighted_rights_pct','commission','rights','reference_income','property_admin'];
  const notes=fieldKeys.map(key=>origin(key).description);
  const headers=['Negocios','Cánones mensuales incorporados','Canon promedio','Administración · % ponderado','Administración · % media simple','Derechos · % ponderado','Comisión mensual nominal','Derechos de nuevos contratos','Ingreso de referencia entregas','Cuota administración inmueble'];
  const values=r=>[count(r.count),amount(r.canon),money(r.average_canon),pct(r.weighted_admin_pct),pct(r.mean_admin_pct),pct(r.weighted_rights_pct),amount(r.commission),amount(r.rights),amount(r.reference_income),amount(r.property_admin)];
  const monthly=selected?stats.employee_monthly.filter(r=>r.key===selected):stats.monthly;
  const rowNotes=(r,offset)=>{const notes=[];notes[offset+3]='Ponderado de esta fila: '+amount(r.commission)+' de comisión mensual ÷ '+amount(r.canon)+' de cánones × 100 = '+pct(r.weighted_admin_pct)+'. Datos: canon y porcentaje de administración de cada contrato de la API. El canon mayor tiene mayor peso.';notes[offset+4]='Media simple de esta fila: suma de tarifas de administración '+pct(r.admin_pct_sum)+' ÷ '+count(r.count)+' contratos = '+pct(r.mean_admin_pct)+'. Datos: porcentaje de administración de cada contrato de la API. Todos los contratos pesan igual; el canon no interviene.';return notes;};

  table('stats-monthly',['Mes',...headers],monthly.map(r=>[r.month||r.label,...values(r)]),['Mes de ingreso de la ocupación en la API',...notes],monthly.map(r=>rowNotes(r,1)));
  table('stats-employees',['Funcionario',...headers],stats.employees.filter(r=>!selected||r.key===selected).map(r=>[r.label,...values(r)]),['Funcionario identificado en el contrato de la API',...notes],stats.employees.filter(r=>!selected||r.key===selected).map(r=>rowNotes(r,1)));
  table('stats-employee-monthly',['Mes','Funcionario',...headers],stats.employee_monthly.filter(r=>!selected||r.key===selected).map(r=>[r.month,r.label,...values(r)]),['Mes de ingreso de la ocupación en la API','Funcionario identificado en el contrato de la API',...notes],stats.employee_monthly.filter(r=>!selected||r.key===selected).map(r=>rowNotes(r,2)));
  const names={commission:'Comisión de un mes',rights:'Derechos',reference_income:'Ingreso de referencia entregas'};
  table('stats-check',['Concepto','Suma de contratos','Reporte de entregas','Diferencia · contratos menos reporte'],Object.entries(stats.reconciliation).map(([k,r])=>[names[k],money(r.calculated),money(r.reported),money(r.delta)]));
  const examples={count:count(total.count)+' registros de ocupación de la selección.',average_canon:amount(total.canon)+' ÷ '+count(total.count)+' = '+money(total.average_canon),commission:'Suma por contratos = '+amount(total.commission),rights:'Suma por contratos = '+amount(total.rights),reference_income:amount(total.commission)+' + '+amount(total.rights)+' = '+amount(total.reference_income),weighted_admin_pct:amount(total.commission)+' ÷ '+amount(total.canon)+' × 100 = '+pct(total.weighted_admin_pct)};
  table('stats-formulas',['Resultado','Origen de los datos','Cómo se obtiene · selección actual'],['count','average_canon','commission','rights','reference_income','weighted_admin_pct'].map(key=>[definitions[key]?.label||key,definitions[key]?.source||'Detalle de la API',examples[key]+' '+(definitions[key]?.formula||'') ]));
  table('stats-trace',['Fecha · API','Contrato · API','Inmueble · API','Funcionario · API','Canon · API','Administración · % API','Derechos · % API','Comisión · calculada aquí','Derechos · calculados aquí','Ingreso de referencia · suma aquí'],(stats.trace||[]).filter(r=>!selected||r.employee_key===selected).map(r=>[r.date,r.contract,r.property,r.employee,money(r.canon),pct(r.admin_pct),pct(r.rights_pct),money(r.commission),money(r.rights),money(r.reference_income)]));
  if(kpis)kpis([['Nuevos negocios',count(total.count),total.label,origin('count')],['Canon promedio',money(total.average_canon),'Solo contratos del período',origin('average_canon')],['Comisión mensual nominal incorporada',amount(total.commission),'No es toda la facturación recurrente del período',origin('commission')],['Derechos',amount(total.rights),'Una vez por contrato entregado',origin('rights')],['Ingreso de referencia de entregas',amount(total.reference_income),'Una comisión de un mes + derechos',origin('reference_income')],['Administración ponderada',pct(total.weighted_admin_pct),'Comisión / cánones × 100',origin('weighted_admin_pct')]]);
 }
window.BusinessDealsStatistics={render,help};
})();
