(()=>{'use strict';
 function render(stats,selected,{table,kpis,money,count,pct,amount}){
  if(!stats)return;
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
  if(kpis)kpis([['Nuevos negocios',count(total.count),total.label],['Canon promedio',money(total.average_canon),'Solo contratos del período'],['Comisión mensual nominal incorporada',amount(total.commission),'No es toda la facturación recurrente del período'],['Derechos',amount(total.rights),'Una vez por contrato entregado'],['Ingreso de referencia de entregas',amount(total.reference_income),'Una comisión de un mes + derechos'],['Administración ponderada',pct(total.weighted_admin_pct),'Comisión / cánones × 100']]);
 }
window.BusinessDealsStatistics={render};
})();
