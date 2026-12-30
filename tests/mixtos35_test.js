const assert=require('node:assert/strict')
const source=require('fs').readFileSync(__dirname+'/../app/Views/finanzas/partials/mixtos35.js','utf8')
const {budget35,slots35,profiles35,mixed35}=Function(source+';return {budget35,slots35,profiles35,mixed35}')()
const months={1:{3:{plan:0,actual:1}},2:{3:{plan:4,actual:2}}}
const row=budget35(months,{3:'Pre'},false,2,2)
assert.deepEqual(row[1].slice(2,6),[4,3,-1,'75.0 %'])
assert.equal(row[3][2],null)
assert.equal(budget35(months,{},false,1,0)[0][3],null)
assert.equal(slots35([{contratados:20,consumidos:5}])[0][7],15)
assert.equal(slots35([{contratados:20}])[0][7],null)
assert.equal(profiles35({rows:[{op:'arriendo',ready:5,goal:2},{op:'venta'}]},'arriendo',()=>0)[0][5],2)
global.document={getElementById:()=>({textContent:JSON.stringify({months,labels:{},portals:['Portal'],slots:[{portal:'Portal'}]})})}
global.window={inventoryMixed35:()=>({rows:[{code:15,issues:['Tipo'],activity:{quotes:1,visits:0}}]})}
async function test(ln){
 const out={}
 const get=async p=>p.marketSync?{items:{Venta:{total:{casos:1},rows:[['Portal',1,1]]},Arriendo:{total:{casos:2},rows:[['Portal',2,0]]}}}:p.discardReview?{people:[{name:'A',calls:1,pending:1}]}:{sale:{X:[1,0,null,1]},rent:{X:[1,0,0,null]}}
 await mixed35({root:{dataset:{actual:2026,period:0,cut:2}},ln,publish:(id,n,h,r)=>out[id]={n,h,r},get})
 for(const id of '01 02 03 09 13 17 18 21 28 32'.split(' '))assert.ok(out[id]?.h,id)
 assert.equal(out['17'].r[0][4],ln==='venta'?1:0)
 assert.equal(out['02'].r[0][1],ln==='venta'?1:2)
 assert.match(out['28'].r[0].at(-1).text,/Acordar visita/)
}
Promise.all(['venta','arriendo'].map(test)).then(()=>console.log('OK mixtos, ambas líneas'))
