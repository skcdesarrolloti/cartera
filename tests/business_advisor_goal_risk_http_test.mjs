import assert from 'node:assert/strict';
const base=process.env.CARTERA_TEST_HTTP_BASE;if(base!=='http://127.0.0.1:8789')throw Error('Isolated instance only');let cookie='';
const route='/public/finanzas/presupuesto-gestion/variables/ingresos/negocios/asesores?base_year=2094';
async function request(path=route,options={}){const r=await fetch(base+path,{redirect:'manual',...options,headers:{...(cookie?{Cookie:cookie}:{}),...options.headers}});if(r.headers.get('set-cookie'))cookie=r.headers.get('set-cookie').split(';')[0];return {status:r.status,body:await r.text()};}
const parse=s=>JSON.parse(s.match(/id="advisor-allocation-data">([\s\S]*?)<\/script>/)[1]),hidden=(s,k)=>s.match(new RegExp(`name="${k}" value="([^"]*)"`))[1];
let page=await request();const initial=parse(page.body),p=initial.plan;
assert(page.body.includes('allocation-individual-analysis')&&page.body.includes('Preparación para enviar al dashboard'));
let result=await request(route+'&forecast_advisor=a');const forecast=JSON.parse(result.body).forecasts.a;
assert(forecast.analysis_version===1&&forecast.reference.risk_paths.length>=6);
const payload=action=>new URLSearchParams({area_id:1,csrf:hidden(page.body,'csrf'),expected:hidden(page.body,'expected'),target_hash:hidden(page.body,'target_hash'),action,payload:JSON.stringify(p)});
result=await request(route,{method:'POST',headers:{Accept:'application/json'},body:payload('calculate')});assert.equal(result.status,200);const calculated=JSON.parse(result.body).result;
assert(calculated.complete);assert(calculated.forecasts.a.assigned_sensitivity.available);
assert.equal(calculated.forecasts.new1.assigned_sensitivity.status,'hypothesis');
for(const a of p.advisors){assert.deepEqual(calculated.forecasts[a.id].assignment.months,calculated.advisors[a.id].months);assert.equal(calculated.forecasts[a.id].assignment.count,calculated.advisors[a.id].count);}
result=await request(route,{method:'POST',body:payload('save')});assert.equal(result.status,303);
page=await request();const saved=parse(page.body);assert.equal(saved.forecastsPending,false);
for(const a of p.advisors){const row=saved.plan.advisors.find(x=>x.id===a.id);for(const key of Object.keys(a))assert.deepEqual(row[key],a[key]);}assert.deepEqual(saved.result.advisors,calculated.advisors);assert.deepEqual(saved.result.forecasts.a.assigned_sensitivity,calculated.forecasts.a.assigned_sensitivity);
for(const a of p.advisors)assert.equal(saved.plan.advisors.find(x=>x.id===a.id).payroll_pct,a.payroll_pct??null);
const months=saved.result.months;for(let m=1;m<=12;m++){assert.equal(months[m].count_gap,0);assert.equal(months[m].canon_gap,0);}
const version=hidden(page.body,'expected');const old=await request(route+'&version='+version);assert.deepEqual(parse(old.body).result.forecasts.a.assigned_sensitivity,saved.result.forecasts.a.assigned_sensitivity);
console.log('OK: individual scenarios saved with assigned twelve-month goals, growth and pay parameters preserved; new consultants remain hypotheses.');
