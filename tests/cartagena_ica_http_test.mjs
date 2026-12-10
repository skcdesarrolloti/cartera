import assert from 'node:assert/strict';
const base=process.env.CARTERA_TEST_HTTP_BASE;if(base!=='http://127.0.0.1:8789')throw Error('Solo instancia aislada');
let cookie='',n=0;const check=(ok,m)=>{assert.ok(ok,m);n++;};
async function req(path,options={}){const r=await fetch(base+path,{redirect:'manual',...options,headers:{...(cookie?{Cookie:cookie}:{}),...options.headers}});const c=r.headers.get('set-cookie');if(c)cookie=c.split(';')[0];return {r,body:await r.text()};}
const json=(html,id)=>JSON.parse(html.match(new RegExp(`id="${id}">([\\s\\S]*?)<\\/script>`))[1]);
const hidden=(html,key)=>html.match(new RegExp(`name="${key}" value="([^"]*)"`))[1];
const income='/public/finanzas/presupuesto-gestion/variables/ingresos/facturacion?base_year=2115&cuenta=41559501';
let billing=await req(income),incomePlan=json(billing.body,'billing-data').plan;
for(const r of Object.values(incomePlan.records)){r.value=100000000;r.kind='real';r.notes='Dato sintético aislado para prueba ICA';}
incomePlan.no_budget=false;incomePlan.growth_pct=0;incomePlan.selected='analyst';incomePlan.close_mode='manual';incomePlan.allocation_mode='model';incomePlan.budget_adjustments={};
const postIncome=()=>new URLSearchParams({area_id:'1',csrf:hidden(billing.body,'csrf'),expected:hidden(billing.body,'expected'),action:'adopt',payload:JSON.stringify(incomePlan)});
let response=await req(income,{method:'POST',body:postIncome()});check(response.r.status===303,'Prepara ingreso presupuestado aislado');
const path='/public/finanzas/presupuesto-gestion/variables/costos-gastos/ica-cartagena?presupuesto_anio=2116';
let page=await req(path);check(page.r.status===200,'Abre calculador ICA');const plan=json(page.body,'ica-data').plan;
for(const [code,row]of Object.entries(plan.cartagena_ica.accounts)){if(code!=='41559501'){row.treatment='excluded';row.notes='Exclusión únicamente en escenario sintético de prueba';}else{row.treatment='taxable';row.activity='302';row.share_pct=100;row.deductions=Object.fromEntries(Array.from({length:12},(_,i)=>[i+1,0]));}}
plan.cartagena_ica.avisos=true;plan.observations='Observación de ICA guardada <texto> & revisión ñ';
plan.cartagena_ica.periods[1].withheld=10000;plan.cartagena_ica.periods[1].notes='Certificado sintético del mismo bimestre';
const old=hidden(page.body,'expected');const post=(action,override={})=>new URLSearchParams({area_id:'1',csrf:hidden(page.body,'csrf'),expected:hidden(page.body,'expected'),payload:JSON.stringify(plan),action,...override});
response=await req(path,{method:'POST',headers:{Accept:'application/json'},body:post('calculate')});check(response.r.status===200,'Calcula sin guardar');let calc=JSON.parse(response.body);
check(calc.annual===10248000,'Gasto anual propio correcto');check(calc.periods[1].rows[16]===1498000&&calc.periods[1].rows[25]===1488000,'Autorretención sin duplicar avisos, descuento en mismo período');
check(hidden((await req(path)).body,'expected')===old,'Recalcular no crea versión');
response=await req(path,{method:'POST',body:post('save')});check(response.r.status===303,'Guarda cuenta ICA');page=await req(response.r.headers.get('location'));let saved=json(page.body,'ica-data');
check(page.body.includes('Presupuesto guardado')&&saved.plan.observations===plan.observations,'Confirma observaciones guardadas');
check(saved.calculation.annual_return.known_rows[25]===10248000&&saved.calculation.annual_return.known_rows[27]===10000&&saved.calculation.annual_return.known_rows[28]===8978000,'Conciliación anual se guarda y evita doble descuento');
check(saved.calculation.annual===10248000&&Object.values(saved.calculation.months).reduce((a,v)=>a+v,0)===10248000,'Doce meses reconcilian anual al recargar');
check(JSON.stringify(saved.plan.cartagena_ica)===JSON.stringify(plan.cartagena_ica),'Configura tarifas, depuración y bimestres persistentes');
let summary=await req('/public/finanzas/presupuesto-gestion/variables/costos-gastos?presupuesto_anio=2116&vista=resumen');check(summary.body.includes('10.248.000,00'),'Gasto aparece en resumen anual');
response=await req(path,{method:'POST',headers:{Accept:'application/json'},body:post('save',{csrf:'incorrecto'})});check(response.r.status===422,'Rechaza CSRF inválido');
response=await req(path,{method:'POST',headers:{Accept:'application/json'},body:post('save',{area_id:'2'})});check(response.r.status===422,'No escribe en otra gestión');
response=await req(path,{method:'POST',headers:{Accept:'application/json'},body:post('save',{expected:old})});check(response.r.status===422&&response.body.includes('versión más reciente'),'Conflicto no sobrescribe');
const id=hidden(page.body,'expected');const historical=await req(path+'&ica_version='+id);check(json(historical.body,'ica-data').readOnly,'Historial de consulta');
response=await req(path+'&ica_version='+id,{method:'POST',headers:{Accept:'application/json'},body:post('save')});check(response.r.status===422,'Historial no editable');
billing=await req(income);incomePlan.growth_pct=10;response=await req(income,{method:'POST',body:postIncome()});check(response.r.status===303,'Actualiza ingreso guardado aislado');
const refreshed=await req(path),latest=json(refreshed.body,'ica-data');check(latest.calculation.annual===11272800&&hidden(refreshed.body,'expected')===id,'Cambio de ingresos recalcula ICA sin duplicar versión de impuesto');
check(latest.calculation.annual_return.known_rows[25]===11273000&&latest.calculation.annual_return.rounding_difference===200,'Cambio de ingresos actualiza conciliación anual y separa redondeo');
summary=await req('/public/finanzas/presupuesto-gestion/variables/costos-gastos?presupuesto_anio=2116&vista=resumen');check(summary.body.includes('11.272.800,00'),'Resumen anual sigue ingreso actualizado');
const direct=await req('/public/finanzas/presupuesto-gestion/variables/costos-gastos?presupuesto_anio=2116&cuenta=51150505');check(direct.r.status===302&&direct.r.headers.get('location').includes('ica-cartagena'),'Cuenta vinculada abre su calculador');
console.log(`OK: ${n} comprobaciones HTTP de cálculo, guardado real, recarga, resumen y seguridad ICA.`);
