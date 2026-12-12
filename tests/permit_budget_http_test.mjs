import assert from 'node:assert/strict';
const base=process.env.CARTERA_TEST_HTTP_BASE;
if(base!=='http://127.0.0.1:8789')throw Error('Solo instancia temporal local');
const path='/public/finanzas/presupuesto-gestion/variables/costos-gastos',url=path+'?presupuesto_anio=2039&cuenta=51401505';
let cookie='',n=0;const check=(ok,msg)=>{assert.ok(ok,msg);n++;};
async function request(url,opts={}){const r=await fetch(base+url,{...opts,redirect:'manual',headers:{...(cookie?{Cookie:cookie}:{}),...opts.headers}});const s=r.headers.get('set-cookie');if(s)cookie=s.split(';')[0];return {r,html:await r.text()};}
const hidden=(h,name)=>h.match(new RegExp(`name="${name}" value="([^"]*)"`))[1];
const data=h=>JSON.parse(h.match(/id="account-analysis-data">([\s\S]*?)<\/script>/)[1]);
let page=await request(url);check(page.r.status===200,'Cuenta disponible');
check(page.html.includes('id="add-permit-model"')&&page.html.includes('id="permit-academy"'),'Modelo y academia en cuenta');
let d=data(page.html);check(d.account==='51401505'&&d.permitTemplates.length===5,'Cinco conceptos sin valores inventados');
check(hidden(page.html,'expected')==='0','Vigencia de prueba vacía');
let plan={foundation:'Trámites de prueba con soporte sintético',observations:'Observación general persistida',rows:d.permitTemplates};
async function post(action,plan){const b=new URLSearchParams({presupuesto_anio:'2039',cuenta:'51401505',area_id:'1',income_profile:'niif',csrf:hidden(page.html,'csrf'),expected:hidden(page.html,'expected'),action,payload:JSON.stringify(plan)});return request(url,{method:'POST',body:b,headers:action==='calculate_account_analysis'?{Accept:'application/json'}:{}});}
let calc=await post('calculate_account_analysis',plan);check(calc.r.status===200&&JSON.parse(calc.html).annual===null,'Cálculo pendiente no es cero');
let saved=await post('save_account_analysis',plan);check(saved.r.status===303,'Guarda variables pendientes');
page=await request(saved.r.headers.get('location'));d=data(page.html);check(d.plan.rows.length===5&&d.plan.observations===plan.observations,'Recarga conserva cinco conceptos y observaciones');
plan=d.plan;plan.rows=[plan.rows[0]];Object.assign(plan.rows[0],{quantity:2,unit_price:150000,months:[3,9],observations:'Dos avisos sintéticos, marzo y septiembre'});Object.assign(plan.rows[0].permit,{status:'estimated',destination:'expense'});Object.assign(plan.rows[0].permit.calculator,{quantity:2,unit_price:150000,editions:1,vat_pct:0,nonrecoverable_vat_pct:0});
saved=await post('save_account_analysis',plan);check(saved.r.status===303,'Guarda cálculo diligenciado');
page=await request(saved.r.headers.get('location'));d=data(page.html);check(d.calculation.annual===300000&&d.calculation.months['3']===150000&&d.calculation.months['9']===150000,'Meses y total guardados coinciden');
check(d.plan.rows[0].observations===plan.rows[0].observations,'Observación de concepto persistida');
let summary=await request(path+'?presupuesto_anio=2039&vista=resumen');check(summary.r.status===200&&summary.html.includes('51401505')&&summary.html.includes('300.000'),'Resumen anual incluye presupuesto');
const old=await request(url+'&analisis_version=1');check(old.r.status===404,'No permite consultar versión de otra cuenta');
console.log(`OK: ${n} verificaciones HTTP de trámites y licencias.`);
