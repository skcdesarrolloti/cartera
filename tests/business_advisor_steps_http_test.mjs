import assert from 'node:assert/strict';
const base=process.env.CARTERA_TEST_HTTP_BASE;if(base!=='http://127.0.0.1:8789')throw Error('Solo instancia aislada');let cookie='',checks=0;
const check=(v,m)=>{assert.ok(v,m);checks++;};
const route='/public/finanzas/presupuesto-gestion/variables/ingresos/negocios/asesores?base_year=2094';
async function req(opts={}){const r=await fetch(base+route,{redirect:'manual',...opts,headers:{...(cookie?{Cookie:cookie}:{}),...opts.headers}});if(r.headers.get('set-cookie'))cookie=r.headers.get('set-cookie').split(';')[0];return {status:r.status,body:await r.text()};}
const data=s=>JSON.parse(s.match(/id="advisor-allocation-data">([\s\S]*?)<\/script>/)[1]),hidden=(s,k)=>s.match(new RegExp(`name="${k}" value="([^"]*)"`))[1];
let page=await req(),p=data(page.body).plan;
for(let i=1;i<=4;i++)check(page.body.includes(`data-advisor-tab="${i}"`),'Paso visible en HTML '+i);
p.advisors.forEach((a,i)=>{a.commercial_growth_pct=[15,20,12,25,30][i];a.payroll_pct=[8,9,10,11,12][i];a.notes='Observación conservada '+a.id;});
p.mode='balanced';
const body=action=>new URLSearchParams({area_id:'1',csrf:hidden(page.body,'csrf'),expected:hidden(page.body,'expected'),target_hash:hidden(page.body,'target_hash'),action,payload:JSON.stringify(p)});
let r=await req({method:'POST',headers:{Accept:'application/json'},body:body('calculate')});check(r.status===200,'Calcula propuesta');const calculated=JSON.parse(r.body).result;check(calculated.complete,'Propuesta concilia con empresa');
for(const action of ['draft','save']){r=await req({method:'POST',body:body(action)});check(r.status===303,'Guarda '+action);page=await req();const loaded=data(page.body);for(const a of p.advisors){const saved=loaded.plan.advisors.find(x=>x.id===a.id);check(saved.commercial_growth_pct===a.commercial_growth_pct,'Conserva crecimiento '+a.id);check(saved.payroll_pct===a.payroll_pct,'Conserva % pago '+a.id);check(saved.notes===a.notes,'Conserva observaciones '+a.id);assert.deepEqual(loaded.result.advisors[a.id].months,calculated.advisors[a.id].months);checks++;}check(loaded.result.count===calculated.count&&loaded.result.canon===calculated.canon,'Conserva totales');}
console.log(`OK: ${checks} comprobaciones de cuatro pasos, metas mensuales, crecimiento y porcentaje de nómina independiente.`);
