import assert from 'node:assert/strict';
const base=process.env.CARTERA_TEST_HTTP_BASE;if(base!=='http://127.0.0.1:8789')throw Error('Solo instancia local aislada');
let cookie='',n=0;const check=(ok,msg)=>{assert.ok(ok,msg);n++;};
async function req(path,opts={}){const r=await fetch(base+path,{redirect:'manual',...opts,headers:{...(cookie?{Cookie:cookie}:{}),...opts.headers}});const c=r.headers.get('set-cookie');if(c)cookie=c.split(';')[0];return {r,body:await r.text()};}
const path=code=>'/public/finanzas/presupuesto-gestion/variables/ingresos/facturacion?base_year=2080'+(code?'&cuenta='+code:'');
const data=s=>JSON.parse(s.match(/id="billing-data">([\s\S]*?)<\/script>/)[1]);const hidden=(s,k)=>s.match(new RegExp(`name="${k}" value="([^"]*)"`))[1];
const post=(page,plan)=>new URLSearchParams({area_id:'1',action:'save',csrf:hidden(page.body,'csrf'),expected:hidden(page.body,'expected'),payload:JSON.stringify(plan),return_tab:'forecasts'});
let bill=await req(path());let bp=data(bill.body).plan;
for(const [i,pct]of [13.12,9.28,5.2,5.1,5.94,6.62].entries())bp.inflation[2076+i]={pct,kind:i===5?'assumption':'observed',notes:'Tasa sintética de prueba aislada, no referencia oficial'};
let r=await req(path(),{method:'POST',body:post(bill,bp)});check(r.r.status===303,'Guarda fuente común en Facturación');bill=await req(r.r.headers.get('location'));const billVersion=hidden(bill.body,'expected');const ids={};
for(const [code,growth]of [['41559501',15],['41559502',20]]){
 let page=await req(path(code));let d=data(page.body);check(JSON.stringify(d.plan.inflation)===JSON.stringify(bp.inflation),'Hereda todas las tasas, tipos y fuentes '+code);
 check(d.sharedInflation,'Cuenta usa fuente común');check((page.body.match(/id="billing-growth"/g)||[]).length===1&&page.body.indexOf('id="billing-growth"')<page.body.indexOf('id="billing-forecast-steps"'),'Un solo campo visible encima de los cuatro pasos');check(page.body.includes('Guardar meta del analista'),'Botón explícito para guardar meta');
 let p=d.plan;for(const [date,row]of Object.entries(p.records))if(date.startsWith('2080-')){row.value=100000;row.kind=date.endsWith('-12')?'estimate':'real';row.notes='Datos sintéticos de prueba aislada';}
 p.close_mode='manual';p.selected='analyst';p.growth_pct=growth;p.allocation_mode='model';p.budget_adjustments={'2080-11':{value:50000,reason:'Ajuste sintético que debe conservarse con la inflación'}};p.observations='Observación propia '+code;p.inflation[2081].pct=99;
 r=await req(path(code),{method:'POST',body:post(page,p)});check(r.r.status===303,'Guarda meta independiente '+code);page=await req(r.r.headers.get('location'));d=data(page.body);ids[code]=hidden(page.body,'expected');
 check(d.plan.inflation[2081].pct===6.62&&d.plan.growth_pct===growth,'Servidor conserva inflación común y crecimiento propio');check(d.plan.budget_adjustments['2080-11'].value===50000&&d.plan.records['2080-11'].value===100000&&d.plan.observations===p.observations,'Guardar meta conserva ajuste, real y observaciones');check(Math.abs(d.calculation.selected.real_growth_pct-((1+growth/100)/1.0662-1)*100)<1e-8,'Crecimiento real usa inflación común');
}
check(hidden((await req(path())).body,'expected')===billVersion,'Guardar otra cuenta no modifica Facturación');
bp.inflation[2081].pct=5.5;r=await req(path(),{method:'POST',body:post(bill,bp)});check(r.r.status===303,'Actualiza una sola referencia común');
for(const code of Object.keys(ids)){
 const current=data((await req(path(code))).body);check(current.plan.inflation[2081].pct===5.5,'Recarga normal refleja cambio común '+code);const old=data((await req(path(code)+'&version='+ids[code])).body);check(old.readOnly&&old.plan.inflation[2081].pct===6.62,'Versión histórica conserva su inflación guardada');
 const calculated=await req(path(code),{method:'POST',headers:{Accept:'application/json'},body:new URLSearchParams({...Object.fromEntries(post(await req(path(code)),current.plan)),action:'calculate'})});check(JSON.parse(calculated.body).shared_inflation[2081].pct===5.5,'API comunica la referencia vigente para actualizar la pantalla');
}
console.log(`OK: ${n} comprobaciones de inflación común, metas por cuenta, históricos y conservación de ajustes.`);
