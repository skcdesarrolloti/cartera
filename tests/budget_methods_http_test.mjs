// Verificacion exclusiva de rutas locales y metodos presupuestales.
import assert from 'node:assert/strict';
const base=process.env.CARTERA_TEST_HTTP_BASE;if(base!=='http://127.0.0.1:8789')throw Error('Solo instancia local temporal');
const path='/public/finanzas/presupuesto-gestion/variables/costos-gastos?presupuesto_anio=2035&cuenta=51100505';let cookie='',checks=0;
const check=(c,m)=>{assert.ok(c,m);checks++;};
async function req(url=path,options={}){const response=await fetch(base+url,{redirect:'manual',...options,headers:{...(cookie?{Cookie:cookie}:{}),...options.headers}});const session=response.headers.get('set-cookie');if(session)cookie=session.split(';')[0];return {response,body:await response.text()};}
const parse=html=>JSON.parse(html.match(/id="account-analysis-data">([\s\S]*?)<\/script>/)[1]);const hidden=(html,key)=>html.match(new RegExp(`name="${key}" value="([^"]*)"`))[1];
let page=await req();check(page.response.status===200&&page.body.includes('Resumen de cuentas'),'Pestanas del modulo');
check(page.body.includes('id="board-fees-academy"')&&page.body.includes('id="board-minutes-model"')&&page.body.includes('Descargar modelo'),'Cuenta de junta incluye fundamento y modelo completo');
check(page.body.includes('artículo 187')&&page.body.includes('artículo 189')&&page.body.includes('artículo 23')&&page.body.includes('Observaciones y asuntos pendientes'),'Academia explica articulos y modelo incluye observaciones');
check(Object.keys(parse(page.body).methodAcademy).length===7&&page.body.includes('id="budget-methods-academy"'),'Siete metodos con academia en la captura y datos del selector');
const payrollAccount=await req('/public/finanzas/presupuesto-gestion/variables/costos-gastos?presupuesto_anio=2027&cuenta=51050605');
check(!payrollAccount.body.includes('id="board-fees-academy"'),'No muestra fundamento de junta en sueldos');
check(!page.body.includes('<table class="table table-sm budget-matrix">')&&page.body.includes('account-analysis-form'),'Captura sin resumen largo');
const summary=await req(path+'&vista=resumen');check(summary.body.includes('<table class="table table-sm budget-matrix">')&&!summary.body.includes('id="account-analysis-form"'),'Resumen en vista separada');
const csrf=hidden(page.body,'csrf'),expected=hidden(page.body,'expected');
const plan={foundation:'Servicios anuales con contrato de referencia',observations:'Observacion de cuenta',rows:[{name:'Hosting demo',description:'Servicio contratado para todo el anio',variable:'Serv_Host',method:'annual',prior_amount:383000,increase_pct:0,participation_pct:100,observations:'Observacion del concepto',payment_frequency:'annual',months:[1,2,3,4,5,6,7,8,9,10,11,12]}]};
const post=(payload=plan,extra={})=>new URLSearchParams({action:'calculate_account_analysis',area_id:'1',presupuesto_anio:'2035',cuenta:'51100505',csrf,expected,payload:JSON.stringify(payload),...extra});
let r=await req(path,{method:'POST',headers:{Accept:'application/json'},body:post()});let calc=JSON.parse(r.body);check(r.response.status===200&&calc.annual===383000,'Calculo anual en ruta real');check(calc.months['12']===31916.74,'Redondeo reconcilia distribucion');
check(hidden((await req()).body,'expected')===expected,'Recalculo no guarda versiones');
const draft=structuredClone(plan);draft.foundation='';draft.rows[0].name='';draft.rows[0].method='quantity_annual';draft.rows[0].quantity=null;draft.rows[0].unit_price=25000;
r=await req(path,{method:'POST',headers:{Accept:'application/json'},body:post(draft)});check(r.response.status===200&&JSON.parse(r.body).annual===null,'Borrador incompleto mantiene resultado pendiente');
draft.rows[0].quantity=0;r=await req(path,{method:'POST',headers:{Accept:'application/json'},body:post(draft)});check(JSON.parse(r.body).annual===0,'Cantidad cero valida se conserva');
r=await req(path,{method:'POST',headers:{Accept:'application/json'},body:post(plan,{csrf:'wrong'})});check(r.response.status===422&&JSON.parse(r.body).error,'CSRF en recalculo');
r=await req(path,{method:'POST',body:post(plan,{action:'save_account_analysis'})});check(r.response.status===303,'Guarda metodo anual completo');
page=await req();const saved=parse(page.body);check(saved.plan.rows[0].method==='annual'&&saved.plan.rows[0].variable==='Serv_Host'&&saved.plan.rows[0].observations==='Observacion del concepto','Lectura conserva metodo variable y observaciones');check(saved.total.value===383000&&saved.calculation.annual===383000,'Matriz y detalle comparten resultado guardado');
console.log(`OK: ${checks} comprobaciones HTTP de metodos y pestanas.`);
