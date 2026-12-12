import assert from 'node:assert/strict';
const base=process.env.CARTERA_TEST_HTTP_BASE;
if(base!=='http://127.0.0.1:8789')throw Error('Solo instancia local aislada');
let cookie='',checks=0;
const check=(ok,label)=>{assert.ok(ok,label);checks++;};
async function req(path,opts={}){const r=await fetch(base+path,{redirect:'manual',...opts,headers:{...(cookie?{Cookie:cookie}:{}),...opts.headers}});if(r.headers.get('set-cookie'))cookie=r.headers.get('set-cookie').split(';')[0];return {r,body:await r.text()};}
const read=s=>JSON.parse(s.match(/id="billing-data">([\s\S]*?)<\/script>/)[1]);
const hidden=(s,k)=>s.match(new RegExp(`name="${k}" value="([^"]*)"`))[1];
const money=v=>new Intl.NumberFormat('es-CO',{minimumFractionDigits:2,maximumFractionDigits:2}).format(v);
for(const code of ['41559501','41559503']){
 const path='/public/finanzas/presupuesto-gestion/variables/ingresos/facturacion?base_year=2087&cuenta='+code;
 let page=await req(path);check(page.r.status===200,'Abre cuenta '+code);
 let plan=read(page.body).plan;
 for(const [date,row]of Object.entries(plan.records)){row.value=1000000;row.kind='real';row.notes='Fixture aislada de cambio de meta';}
 plan.budget_adjustments={};plan.no_budget=false;plan.growth_pct=25;plan.selected='analyst';plan.close_mode='manual';plan.allocation_mode='seasonal';
 const source=JSON.stringify(plan.records);
 async function save(action){const response=await req(path,{method:'POST',body:new URLSearchParams({csrf:hidden(page.body,'csrf'),expected:hidden(page.body,'expected'),area_id:'1',action,payload:JSON.stringify(plan),return_tab:'forecasts',return_step:'review'})});check(response.r.status===303,'Guarda '+action+' '+code);page=await req(response.r.headers.get('location'));return read(page.body);}
 let data=await save('adopt');check(data.calculation.selected.annual===15000000,'Adopta 25%');
 plan.growth_pct=15;plan.selected='trend';
 data=await save('save_target');
 check(data.plan.selected==='analyst'&&data.plan.growth_pct===15,'Guardar meta selecciona explícitamente al analista');
 check(data.calculation.selected.annual===13800000,'Total aplicado al 15%');
 check(Math.abs(Object.values(data.calculation.selected.budget_months).reduce((a,b)=>a+b,0)-13800000)<.01,'Doce meses cuadran');
 check(JSON.stringify(data.plan.records)===source,'No modifica históricos');
 let reloaded=await req(path);check(read(reloaded.body).calculation.selected.annual===13800000,'Recarga conserva 15%');
 for(const view of ['resumen','comparacion','resultado']){const output=await req('/public/finanzas/presupuesto-gestion/variables/ingresos?presupuesto_anio=2088&vista='+view);check(output.r.status===200&&!output.body.includes('Fatal error'),'Salida disponible '+view);if(view!=='resultado')check(output.body.includes(money(13800000)),'Salida usa total vigente '+view);}
 plan=data.plan;plan.growth_pct=35;await save('save');
 const summary=await req('/public/finanzas/presupuesto-gestion/variables/ingresos?presupuesto_anio=2088&vista=resumen');check(summary.body.includes(money(13800000)),'Borrador explícito no reemplaza presupuesto');
}
console.log(`OK: ${checks} comprobaciones de cambio 25% a 15%, guardado, recarga y salidas anuales.`);
