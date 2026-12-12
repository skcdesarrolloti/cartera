(()=>{'use strict';
 function render(stats,selected,{table,kpis,money,count,pct,amount}){
  if(!stats)return;
  const total=selected?stats.employees.find(r=>r.key===selected):stats.total;
  if(!total)return;
  const definitions=stats.definitions||{};
  const origin=key=>({label:definitions[key]?.origin||'Calculado aquí',description:(definitions[key]?.source||'Detalle de ocupaciones de la API')+' · '+(definitions[key]?.formula||'Consultar academia')});
  const fieldKeys=['count','canon','average_canon','weighted_admin_pct','mean_admin_pct','weighted_rights_pct','commission','rights','reference_income','property_admin'];
  const notes=fieldKeys.map(key=>origin(key).description);
  const headers=['Negocios','Cánones mensuales incorporados','Canon promedio','Administración · % ponderado','Administración · % media simple','Derechos · % ponderado','Comisión mensual nominal','Derechos de nuevos contratos','Ingreso de referencia entregas','Cuota administración inmueble'];
  const values=r=>[count(r.count),amount(r.canon),money(r.average_canon),pct(r.weighted_admin_pct),pct(r.mean_admin_pct),pct(r.weighted_rights_pct),amount(r.commission),amount(r.rights),amount(r.reference_income),amount(r.property_admin)];
  const monthly=selected?stats.employee_monthly.filter(r=>r.key===selected):stats.monthly;
  table('stats-monthly',['Mes',...headers],monthly.map(r=>[r.month||r.label,...values(r)]),['Mes de ingreso de la ocupación en la API',...notes]);
  table('stats-employees',['Funcionario',...headers],stats.employees.filter(r=>!selected||r.key===selected).map(r=>[r.label,...values(r)]),['Funcionario identificado en el contrato de la API',...notes]);
  table('stats-employee-monthly',['Mes','Funcionario',...headers],stats.employee_monthly.filter(r=>!selected||r.key===selected).map(r=>[r.month,r.label,...values(r)]),['Mes de ingreso de la ocupación en la API','Funcionario identificado en el contrato de la API',...notes]);
  const names={commission:'Comisión de un mes',rights:'Derechos',reference_income:'Ingreso de referencia entregas'};
  table('stats-check',['Concepto','Suma de contratos','Reporte de entregas','Diferencia · contratos menos reporte'],Object.entries(stats.reconciliation).map(([k,r])=>[names[k],money(r.calculated),money(r.reported),money(r.delta)]));
  const examples={count:count(total.count)+' registros de ocupación de la selección.',average_canon:amount(total.canon)+' ÷ '+count(total.count)+' = '+money(total.average_canon),commission:'Suma por contratos = '+amount(total.commission),rights:'Suma por contratos = '+amount(total.rights),reference_income:amount(total.commission)+' + '+amount(total.rights)+' = '+amount(total.reference_income),weighted_admin_pct:amount(total.commission)+' ÷ '+amount(total.canon)+' × 100 = '+pct(total.weighted_admin_pct)};
  table('stats-formulas',['Resultado','Origen de los datos','Cómo se obtiene · selección actual'],['count','average_canon','commission','rights','reference_income','weighted_admin_pct'].map(key=>[definitions[key]?.label||key,definitions[key]?.source||'Detalle de la API',examples[key]+' '+(definitions[key]?.formula||'') ]));
  table('stats-trace',['Fecha · API','Contrato · API','Inmueble · API','Funcionario · API','Canon · API','Administración · % API','Derechos · % API','Comisión · calculada aquí','Derechos · calculados aquí','Ingreso de referencia · suma aquí'],(stats.trace||[]).filter(r=>!selected||r.employee_key===selected).map(r=>[r.date,r.contract,r.property,r.employee,money(r.canon),pct(r.admin_pct),pct(r.rights_pct),money(r.commission),money(r.rights),money(r.reference_income)]));
  if(kpis)kpis([['Nuevos negocios',count(total.count),total.label,origin('count')],['Canon promedio',money(total.average_canon),'Solo contratos del período',origin('average_canon')],['Comisión mensual nominal incorporada',amount(total.commission),'No es toda la facturación recurrente del período',origin('commission')],['Derechos',amount(total.rights),'Una vez por contrato entregado',origin('rights')],['Ingreso de referencia de entregas',amount(total.reference_income),'Una comisión de un mes + derechos',origin('reference_income')],['Administración ponderada',pct(total.weighted_admin_pct),'Comisión / cánones × 100',origin('weighted_admin_pct')]]);
 }
window.BusinessDealsStatistics={render};
})();
