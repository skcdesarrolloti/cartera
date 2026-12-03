import assert from 'node:assert/strict';
const base=process.env.CARTERA_TEST_HTTP_BASE;if(base!=='http://127.0.0.1:8789')throw Error('Solo instancia local aislada');
const path='/public/finanzas/presupuesto-gestion/variables/ingresos/facturacion?base_year=2055';let cookie='',checks=0;
const check=(ok,m)=>{assert.ok(ok,m);checks++;};
async function req(url=path,options={}){const r=await fetch(base+url,{redirect:'manual',...options,headers:{...(cookie?{Cookie:cookie}:{}),...options.headers}});const s=r.headers.get('set-cookie');if(s)cookie=s.split(';')[0];return {r,body:await r.text()};}
const data=s=>JSON.parse(s.match(/id="billing-data">([\s\S]*?)<\/script>/)[1]);const hidden=(s,k)=>s.match(new RegExp(`name="${k}" value="([^"]*)"`))[1];
let page=await req();check(page.r.status===200&&page.body.includes('Facturación · 13802001'),'Ruta accesible e independiente del saldo contable');
let plan=data(page.body).plan;let i=0;for(const[date,row]of Object.entries(plan.records)){i++;row.value=date.endsWith('-12')&&date.startsWith('2055')?null:100000000+i*1000000;row.kind='real';row.notes='Fuente mensual de prueba aislada';}
plan.alpha=.3;plan.growth_pct=10;plan.close_method='trend';plan.selected='analyst';plan.foundation='Criterio de crecimiento del analista documentado en prueba';plan.observations='Comentario general de la proyeccion';
const post=(action,extra={})=>new URLSearchParams({action,area_id:'1',base_year:'2055',csrf:hidden(page.body,'csrf'),expected:hidden(page.body,'expected'),payload:JSON.stringify(plan),...extra});
let r=await req(path,{method:'POST',headers:{Accept:'application/json'},body:post('calculate')});check(r.r.status===200&&JSON.parse(r.body).december.value===148000000,'Calcula cierre sin convertirlo en dato real');
check(hidden((await req()).body,'expected')===hidden(page.body,'expected'),'Recalculo no guarda versiones');
r=await req(path,{method:'POST',body:post('save')});check(r.r.status===303,'Guarda historicos y supuestos');page=await req(r.r.headers.get('location'));let stored=data(page.body);const firstId=hidden(page.body,'expected');
check(page.body.includes('Históricos y supuestos guardados')&&stored.plan.records['2055-12'].value===null,'Confirmacion leida y diciembre sigue pendiente en historicos');
check(stored.plan.observations===plan.observations&&stored.plan.growth_pct===10,'Conserva observaciones y porcentaje');
r=await req(path,{method:'POST',body:post('adopt')});check(r.r.status===303,'Guarda seleccion del analista');page=await req(r.r.headers.get('location'));stored=data(page.body);const adoptedId=hidden(page.body,'expected');
check(page.body.includes('Presupuesto de facturación guardado')&&page.body.includes('id="billing-adopted"'),'Presupuesto seleccionado confirmado');
check(stored.calculation.selected.annual===1881000000&&Object.values(stored.calculation.selected.months).reduce((a,b)=>a+b,0)===1881000000,'Total del presupuesto y doce meses coinciden');
const reload=await req();check(hidden(reload.body,'expected')===adoptedId&&data(reload.body).plan.observations===plan.observations,'Actualizacion normal conserva version y observaciones');
r=await req(path,{method:'POST',body:post('save',{expected:firstId})});check(r.r.status===422&&r.body.includes('versión más reciente')&&!r.body.includes('id="billing-saved"'),'Conflicto no sobrescribe ni muestra falso guardado');
check(hidden((await req()).body,'expected')===adoptedId,'Conflicto no altera seleccion');
const historical=await req(path+'&version='+firstId);check(data(historical.body).readOnly&&historical.body.includes('Editar versión vigente'),'Historial original es solo lectura');
r=await req(path,{method:'POST',headers:{Accept:'application/json'},body:post('calculate',{csrf:'invalido'})});check(r.r.status===422,'CSRF invalido rechazado');
const upload=new FormData();for(const[k,v]of post('import_csv'))upload.set(k,v);upload.set('file',new Blob(['anio;mes;valor;tipo;observaciones\n2055;11;999000000;real;Cierre revisado\n'],{type:'text/csv'}),'historial.csv');
r=await req(path,{method:'POST',headers:{Accept:'application/json'},body:upload});check(r.r.status===422,'CSV no reemplaza meses existentes sin instruccion');upload.set('overwrite','1');r=await req(path,{method:'POST',headers:{Accept:'application/json'},body:upload});check(r.r.status===200&&JSON.parse(r.body).changes.length===1,'CSV propone reemplazo para revisar');check(hidden((await req()).body,'expected')===adoptedId,'Vista previa de CSV no guarda ni modifica presupuesto');
const fresh=await req('/public/finanzas/presupuesto-gestion/variables/ingresos/facturacion?base_year=2054');check(data(fresh.body).plan.records['2054-01'].value===null,'Anios aislados');
const nav=await req('/public/finanzas/presupuesto-gestion/variables/ingresos?presupuesto_anio=2056');check(nav.body.includes('Abrir históricos y pronósticos de facturación'),'Acceso desde presupuestos de ingresos');
plan.growth_pct=11;r=await req(path,{method:'POST',body:post('save')});check(r.r.status===303,'Permite seguir trabajando despues de adoptar');const work=await req(r.r.headers.get('location'));check(data(work.body).plan.growth_pct===11&&work.body.includes('versión '+adoptedId+'. Los cambios de trabajo'),'Un guardado de trabajo conserva presupuesto adoptado anterior');
console.log(`OK: ${checks} comprobaciones HTTP de pronosticos, importacion, seleccion, persistencia e historial.`);
