import assert from 'node:assert/strict';
const base=process.env.CARTERA_TEST_HTTP_BASE;if(base!=='http://127.0.0.1:8789')throw Error('Isolated server only');let cookie='';
const route='/public/finanzas/presupuesto-gestion/variables/ingresos/negocios/asesores?base_year=2096';
async function req(path=route,body){const r=await fetch(base+path,{method:body?'POST':'GET',body,redirect:'manual',headers:cookie?{Cookie:cookie}:{}});if(r.headers.get('set-cookie'))cookie=r.headers.get('set-cookie').split(';')[0];return {status:r.status,body:await r.text(),location:r.headers.get('location')};}
const data=s=>JSON.parse(s.match(/id="advisor-allocation-data">([\s\S]*?)<\/script>/)[1]),hidden=(s,k)=>s.match(new RegExp(`name="${k}" value="([^"]*)"`))[1].replaceAll('&quot;','"').replaceAll('&amp;','&');
let page=await req(),p=data(page.body).plan;p.mode='balanced';p.payroll_account='51051805';
p.advisors=[['a','Asesora existente',false,'p1'],['b','Asesora segunda',false,'p2'],['n1','Nueva consultora 1',true,''],['n2','Nueva consultora 2',true,'']].map(([id,name,isNew,employee])=>({id,name,new:isNew,payroll_employee_id:employee,payroll_pct:isNew?8.1554:10,payroll_rate_mode:'annual',start:isNew?2:1,end:12,reference_count:5,reference_canon:2000000,effort_pct:100,notes:'Presupuesto sintético'}));
const body=()=>new URLSearchParams({area_id:1,csrf:hidden(page.body,'csrf'),expected:hidden(page.body,'expected'),target_hash:hidden(page.body,'target_hash'),action:'provisional_payroll',payload:JSON.stringify(p),provisional_reference:'p1',provisional_start:'2097-01-15',provisional_expected:hidden(page.body,'provisional_expected')});
const stale=body();let response=await req(route,body());assert.equal(response.status,303,response.body);page=await req();const saved=data(page.body);assert.equal(saved.plan.payroll_applied,true);assert.ok(saved.plan.advisors[2].payroll_employee_id.startsWith('rental-'));assert.equal(saved.result.rental_payroll.advisors.n1.rates[2],8.1554);
for(let m=1;m<=12;m++){
 const r=await req(`/public/finanzas/presupuesto-gestion/variables/costos-gastos/nomina?anio=2097&mes=${m}`),d=JSON.parse(r.body.match(/id="monthly-payroll-data">([\s\S]*?)<\/script>/)[1]);
 assert.equal(d.plan.people.length,4);assert.equal(d.rentalAccount,'51051805');assert.equal(d.calculation.components.comisiones.amount,saved.result.rental_payroll.months[m]);assert.equal(d.calculation.components.extras.amount,200000);
 const line=d.calculation.lines.find(v=>v.id===saved.plan.advisors[2].payroll_employee_id);assert.equal(line.days,m===1?16:30);assert.equal(line.components.comisiones,m===1?0:saved.result.rental_payroll.advisors.n1.months[m]);assert.ok(line.components.pension_empresa>0&&line.components.prima>0);
 if(m===2){assert.match(r.body,/Fuente autom\u00e1tica de arriendos/);assert.ok(!r.body.includes('Sin funcionario</span>'));
 const rename=structuredClone(d.plan);rename.people.find(v=>v.id===line.id).name='Nombre definitivo de prueba';const renamed=await req(`/public/finanzas/presupuesto-gestion/variables/costos-gastos/nomina?anio=2097&mes=2`,new URLSearchParams({area_id:1,csrf:hidden(r.body,'csrf'),expected:hidden(r.body,'expected'),action:'save',reason:'Nombre definitivo; mantener identidad y comisiones',payload:JSON.stringify(rename)}));assert.equal(renamed.status,303);}
}
response=await req(route,stale);assert.equal(response.status,422,'Stale request rejected without duplicate people');
console.log('OK: 12 payroll months and advisor source saved together; provisional identity, salary days, automatic commissions, benefits, rename and stale request verified.');
