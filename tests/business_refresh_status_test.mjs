import assert from 'node:assert/strict';
import fs from 'node:fs';
import vm from 'node:vm';

const elements=new Map();
function element(id='') {
 const e={id,value:'',disabled:false,hidden:false,textContent:'',className:'',dataset:{},listeners:{},children:[],
  addEventListener(type,fn){this.listeners[type]=fn;},replaceChildren(...items){this.children=items;},append(...items){this.children.push(...items);}};
 elements.set(id,e);return e;
}
for(const id of ['pane-statistics','statistics-load','statistics-results','statistics-warning','statistics-status','statistics-month','statistics-summary','statistics-period','statistics-updated','mirror-employee'])element(id);
const root=elements.get('pane-statistics');root.hidden=true;root.dataset={year:'2026',endpoint:'/public/finanzas/presupuesto-gestion/variables/ingresos/negocios?area_id=1'};
const doc={getElementById:id=>elements.get(id),createElement:tag=>element(),addEventListener(){}};
let next,request;
const sandbox={document:doc,window:{BusinessDealsStatistics:{render(){}}},location:{origin:'https://financial.example'},URL,Date,Intl,Error,
 fetch:async(url,options)=>{request={url:String(url),options};return await next;}};
vm.runInNewContext(fs.readFileSync(new URL('../app/Assets/vendor/business-budget-statistics.js',import.meta.url),'utf8'),sandbox);
const response=(date,errors=[])=>({ok:true,json:async()=>({success:true,data:{queried_at:date,errors,statistics:{employees:[],warnings:[],period:{desde:'2026-01-01',hasta:'2026-12-12'}}}})});
const click=()=>elements.get('statistics-load').listeners.click();
next=Promise.resolve(response('2026-12-12T14:00:00+00:00'));await click();
assert.equal(elements.get('statistics-status').textContent,'Actualización Exitosa');
assert.equal(elements.get('statistics-updated').dataset.updatedAt,'2026-12-12T14:00:00+00:00');
assert.match(elements.get('statistics-updated').textContent,/2026-01-01 a 2026-12-12/);
assert.equal(request.options.cache,'no-store');assert.deepEqual(Object.keys(request.options.headers),['Accept']);
assert.equal(elements.get('statistics-load').textContent,'Actualizar');assert.equal(elements.get('statistics-load').disabled,false);
const previous=elements.get('statistics-updated').textContent;
next=Promise.resolve({ok:false,json:async()=>({success:false,message:'Sin conexión'})});await click();
assert.match(elements.get('statistics-status').className,/alert-danger/);assert.equal(elements.get('statistics-updated').textContent,previous);
assert.equal(elements.get('statistics-results').hidden,true);
next=Promise.resolve(response('2026-12-12T14:01:00+00:00',['Costos no disponibles']));await click();
assert.match(elements.get('statistics-status').textContent,/Actualización parcial/);assert.equal(elements.get('statistics-updated').textContent,previous);
next=Promise.resolve(response(null));await click();
assert.match(elements.get('statistics-status').textContent,/No se pudo actualizar/);assert.equal(elements.get('statistics-updated').textContent,previous);
let release;
next=new Promise(resolve=>{release=resolve;});const oldRequest=click();
next=Promise.resolve(response('2026-12-12T14:02:00+00:00'));await elements.get('statistics-month').listeners.change();
release(response('2026-12-12T13:00:00+00:00'));await oldRequest;
assert.equal(elements.get('statistics-updated').dataset.updatedAt,'2026-12-12T14:02:00+00:00');
console.log('OK: successful, failed, partial and stale refreshes preserve truthful messages and last-success timestamps.');
