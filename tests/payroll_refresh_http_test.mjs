// Solo servidor local temporal. Simula dos navegadores con sesiones separadas.
import assert from 'node:assert/strict';
const base=process.env.CARTERA_TEST_HTTP_BASE;
if(base!=='http://127.0.0.1:8789') throw Error('Solo instancia temporal local');
const path='/public/finanzas/presupuesto-gestion/variables/costos-gastos/nomina?anio=2027&mes=1';
let checks=0;
const check=(ok,message)=>{assert.ok(ok,message);checks++;};
const data=html=>JSON.parse(html.match(/id="monthly-payroll-data">([\s\S]*?)<\/script>/)[1]);
const hidden=(html,key)=>html.match(new RegExp(`name="${key}" value="([^"]*)"`))[1];
const rates=html=>data(html).plan.people.map(person=>[person.id,person.arl]);
function client(){let cookie='';return async (url=path,body)=>{const response=await fetch(base+url,{method:body?'POST':'GET',body,redirect:'manual',headers:cookie?{Cookie:cookie}:{}});const session=response.headers.get('set-cookie');if(session)cookie=session.split(';')[0];return {response,body:await response.text()};};}
const first=client(),second=client();
const a=await first(),b=await second(path+'&income_profile=gerencial');
const original=data(b.body).plan,expected=hidden(a.body,'expected'),csrfA=hidden(a.body,'csrf'),csrfB=hidden(b.body,'csrf');
check(JSON.stringify(rates(a.body))===JSON.stringify(rates(b.body)),'Dos sesiones y perfiles leen las mismas ARL');
const edited=structuredClone(original);edited.people[0].arl=original.people[0].arl===1.044?.522:1.044;
const post=(csrf,version,plan,extras={})=>new URLSearchParams({action:'save',area_id:'1',anio:'2027',mes:'1',csrf,expected:version,payload:JSON.stringify(plan),reason:'Prueba temporal de guardado entre sesiones',...extras});
let changed=false;
try{
  const saved=await second(path,post(csrfB,expected,edited));
  check(saved.response.status===303&&saved.response.headers.get('location').includes('saved='),'Segundo equipo guarda con redireccion a GET');changed=true;
  const refreshed=await first();
  check(data(refreshed.body).plan.people[0].arl===edited.people[0].arl&&hidden(refreshed.body,'expected')!==expected,'Actualizar URL normal del primer equipo recupera ultima ARL');
  check(refreshed.response.headers.get('cache-control').includes('no-store'),'Consulta no se sirve desde cache');
  const conflict=await first(path,post(csrfA,expected,original));
  const reviewUrl=conflict.response.headers.get('location');
  check(conflict.response.status===303&&reviewUrl.includes('revision_nomina='),'Formulario obsoleto pasa a GET en lugar de quedar como POST');
  const other=await second(reviewUrl);
  check(!data(other.body).rejected&&data(other.body).plan.people[0].arl===edited.people[0].arl,'Propuesta temporal no se filtra a otra sesion');
  const review=await first(reviewUrl);
  check(!data(review.body).rejected&&data(review.body).plan.people[0].arl===edited.people[0].arl&&review.body.includes('id="payroll-conflict-proposal"'),'Conflicto carga valores vigentes de inmediato y conserva propuesta aparte');
  check(review.body.includes('Se cargó la última nómina guardada por el equipo.')&&review.body.includes('Descargar propuesta completa para comparar'),'Aviso diferencia propuesta y guardado sin perder datos propuestos');
  const reload=await first(reviewUrl);
  check(!data(reload.body).rejected&&data(reload.body).plan.people[0].arl===edited.people[0].arl,'F5 del GET no reenvia propuesta y recupera guardado vigente');
  const current=await first();
  const previewBody=post(csrfA,hidden(current.body,'expected'),edited,{action:'preview_copy',copy_reason:'Prueba temporal de revision al copiar'});previewBody.append('copy_months[]','2');
  const preview=await first(path,previewBody),previewUrl=preview.response.headers.get('location');
  check(preview.response.status===303&&previewUrl.includes('revision_nomina='),'Revision de copia tambien pasa a GET');
  const proposed=await first(previewUrl);
  check(proposed.body.includes('id="copy-review"')&&proposed.body.includes('Prueba temporal de revision al copiar'),'GET conserva revision de copia y motivo');
  const refreshedPreview=await first(previewUrl);
  check(!refreshedPreview.body.includes('id="copy-review"')&&hidden(refreshedPreview.body,'expected')===hidden(current.body,'expected'),'F5 no confirma ni repite copia y consulta version actual');
  const pending=await first(path,previewBody),pendingUrl=pending.response.headers.get('location');
  const latestB=await second();const newer=await second(path,post(csrfB,hidden(latestB.body,'expected'),original));
  check(newer.response.status===303,'Segundo equipo puede guardar durante una revision pendiente');
  const afterRace=await first(pendingUrl);
  check(data(afterRace.body).plan.people[0].arl===original.people[0].arl&&afterRace.body.includes('id="payroll-conflict-proposal"')&&!afterRace.body.includes('id="copy-review"'),'Si otro equipo guarda durante redireccion se muestra ultima version y se retira copia obsoleta');
}finally{
  if(changed){const latest=await second();const restored=await second(path,post(csrfB,hidden(latest.body,'expected'),original));assert.equal(restored.response.status,303);}
}
console.log(`OK: ${checks} comprobaciones de recarga y ARL entre dos sesiones.`);
