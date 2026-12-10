import assert from 'node:assert/strict';
const base=process.env.CARTERA_TEST_HTTP_BASE;if(base!=='http://127.0.0.1:8789')throw Error('Solo instancia local aislada');
let cookie='',n=0;const check=(ok,msg)=>{assert.ok(ok,msg);n++;};
async function req(path,opts={}){const r=await fetch(base+path,{redirect:'manual',...opts,headers:{...(cookie?{Cookie:cookie}:{}),...opts.headers}});const c=r.headers.get('set-cookie');if(c)cookie=c.split(';')[0];return {r,body:await r.text()};}
const path=code=>'/public/finanzas/presupuesto-gestion/variables/ingresos/facturacion?base_year=2066&cuenta='+code;
const data=s=>JSON.parse(s.match(/id="billing-data">([\s\S]*?)<\/script>/)[1]);const hidden=(s,k)=>s.match(new RegExp(`name="${k}" value="([^"]*)"`))[1];
let sum=0;const saved={};
for(const [code,growth,reference]of [['41559501',15,1255800],['41559502',20,295800]]){
 let page=await req(path(code));check(page.r.status===200,'Abre cuenta '+code);let plan=data(page.body).plan;
 check(plan.account_code===code&&data(page.body).incomeAccount,'Identidad independiente');
 check(plan.records['2066-01'].value===(code==='41559501'?104100:24100),'Consulta resultado real de su propia cuenta, sin presupuesto de fuente: '+JSON.stringify(plan.records['2066-01']));
 check(page.body.includes('billing-academy-goals')&&page.body.includes('Control de esta cuenta')&&page.body.includes('id="billing-observations"'),'Academia y observaciones disponibles');
 plan.budget_adjustments={};plan.growth_pct=growth;plan.selected='analyst';plan.allocation_mode='seasonal';plan.close_mode='manual';plan.observations='Contratos de prueba '+code+' <texto> & seguimiento';
 const post=(action,override={})=>new URLSearchParams({area_id:'1',action,csrf:hidden(page.body,'csrf'),expected:hidden(page.body,'expected'),payload:JSON.stringify(plan),return_tab:'forecasts',return_step:'review',...override});
 let calc=await req(path(code),{method:'POST',headers:{Accept:'application/json'},body:post('calculate')});check(calc.r.status===200,'Calcula sin guardar');const result=JSON.parse(calc.body);const total=Math.round(reference*(1+growth/100)*100)/100;check(result.selected.annual===total,'Meta sobre su año base');
 let r=await req(path(code),{method:'POST',body:post('adopt')});check(r.r.status===303&&r.r.headers.get('location').includes('cuenta='+code),'Guarda sin perder ámbito');page=await req(r.r.headers.get('location'));let stored=data(page.body);
 check(stored.plan.observations===plan.observations&&stored.plan.growth_pct===growth,'Conserva observaciones y meta tras guardar');
 check(JSON.stringify(stored.calculation.selected.budget_months)===JSON.stringify(result.selected.budget_months),'Doce meses idénticos tras guardar');
 check(Math.abs(Object.values(stored.calculation.selected.budget_months).reduce((a,b)=>a+b,0)-total)<.001,'Meses coinciden con total');
 const refresh=await req(path(code));check(data(refresh.body).plan.observations===plan.observations&&data(refresh.body).calculation.selected.annual===total,'Recarga normal conserva valores');
 saved[code]={id:hidden(page.body,'expected'),total};sum+=total;
 plan.growth_pct=29;r=await req(path(code),{method:'POST',body:post('save')});check(r.r.status===303,'Borrador posterior independiente');
 const wrong={...plan,account_code:code==='41559501'?'41559502':'41559501'};r=await req(path(code),{method:'POST',headers:{Accept:'application/json'},body:post('calculate',{payload:JSON.stringify(wrong)})});check(r.r.status===422,'Rechaza propuesta de otra cuenta');
 r=await req(path(code),{method:'POST',body:post('save')});check(r.r.status===422,'Conflicto no sobrescribe cuenta');
 const history=await req(path(code)+'&version='+saved[code].id);check(data(history.body).readOnly&&data(history.body).plan.growth_pct===growth,'Versión histórica aislada y conservada');
}
const summary=await req('/public/finanzas/presupuesto-gestion/variables/ingresos?presupuesto_anio=2067&vista=resumen');check(summary.r.status===200,'Resumen accesible');
for(const [code,entry]of Object.entries(saved)){check(summary.body.includes('Pronóstico guardado · v'+entry.id),'Resumen usa presupuesto seleccionado de '+code);check(summary.body.includes(new Intl.NumberFormat('es-CO',{minimumFractionDigits:2}).format(entry.total)),'Total guardado visible '+code);}
check(summary.body.includes(new Intl.NumberFormat('es-CO',{minimumFractionDigits:2}).format(sum)),'Sumatoria anual de ingresos correcta, sin borradores ni duplicación');
for(const invalid of ['4','41','51050605','1380','99999999'])check((await req(path(invalid))).r.status===404,'No permite padre, gasto ni cuenta ajena '+invalid);
const billing=await req('/public/finanzas/presupuesto-gestion/variables/ingresos/facturacion?base_year=2066');check(data(billing.body).plan.records['2066-01'].value===null&&!data(billing.body).plan.account_code,'Facturación original no recibe datos ni versiones de ingresos');
// Diciembre manual sobre meses reales compensados: no cambia los resultados cargados.
const decemberPath=path('41559501').replace('2066','2070');let decemberPage=await req(decemberPath);let dp=data(decemberPage.body).plan;dp.budget_adjustments={};
check(decemberPage.body.includes('Ingresar diciembre estimado de 2070'),'Acceso visible a diciembre manual');
for(let month=1;month<=11;month++){const key=`2070-${String(month).padStart(2,'0')}`;dp.records[key]={value:month===2?-110250:month===3?110250:0,kind:'real',notes:'Resultados sintéticos compensados de prueba aislada'};}
const originals=JSON.stringify(Object.entries(dp.records).filter(([date])=>date.startsWith('2070-')&&!date.endsWith('-12')));
dp.records['2070-12']={value:500000,kind:'estimate',notes:'Estimación manual de diciembre de esta cuenta'};dp.observations='Diciembre provisional y revisión comercial';dp.close_mode='manual';dp.selected='analyst';dp.growth_pct=15;dp.allocation_mode='model';
const decemberPost=action=>new URLSearchParams({area_id:'1',action,csrf:hidden(decemberPage.body,'csrf'),expected:hidden(decemberPage.body,'expected'),payload:JSON.stringify(dp),return_tab:'history'});
let decSaved=await req(decemberPath,{method:'POST',body:decemberPost('save')});check(decSaved.r.status===303,'Guarda estimado manual');let decReload=await req(decSaved.r.headers.get('location'));let dc=data(decReload.body);
check(dc.plan.records['2070-12'].value===500000&&dc.plan.records['2070-12'].kind==='estimate'&&dc.plan.records['2070-12'].notes===dp.records['2070-12'].notes,'Conserva valor, condición estimada y observación de diciembre');
check(JSON.stringify(Object.entries(dc.plan.records).filter(([date])=>date.startsWith('2070-')&&!date.endsWith('-12')))===originals,'Conserva los once reales incluyendo ajuste negativo y compensación');
check(dc.calculation.base_total===500000&&dc.calculation.selected.annual===575000,'Cierre manual alimenta la proyección del año siguiente');
const adjustedPlan=dc.plan;adjustedPlan.budget_adjustments={'2070-03':{value:100000,reason:'Normalización de prueba aislada, conserva el real contable'}};
const adjustPost=new URLSearchParams({area_id:'1',action:'adopt',csrf:hidden(decReload.body,'csrf'),expected:hidden(decReload.body,'expected'),payload:JSON.stringify(adjustedPlan),return_tab:'forecasts',return_step:'base'});
const adjustedSave=await req(decemberPath,{method:'POST',body:adjustPost});check(adjustedSave.r.status===303,'Guarda y adopta con ajuste separado');const adjustedReload=await req(adjustedSave.r.headers.get('location'));const ar=data(adjustedReload.body);
check(ar.plan.records['2070-03'].value===110250&&ar.plan.budget_adjustments['2070-03'].value===100000,'Recarga conserva original y referencia separada');
check(ar.calculation.base_total===489750&&ar.calculation.selected.annual===563212.5,'Guarda cálculo sobre base normalizada');
const adjustedSummary=await req('/public/finanzas/presupuesto-gestion/variables/ingresos?presupuesto_anio=2071&vista=resumen');check(adjustedSummary.body.includes('563.212,50'),'Resumen anual usa presupuesto normalizado guardado');
const billAccess=await req('/public/finanzas/presupuesto-gestion/variables/ingresos/facturacion?base_year=2066');check(billAccess.body.includes('id="income-account"')&&billAccess.body.includes('41559501 ·'),'Selector de cuentas disponible también desde Facturación');
console.log(`OK: ${n} comprobaciones HTTP de cuentas de ingresos, guardado, conflictos, observaciones y resumen anual.`);
