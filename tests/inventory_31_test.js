const assert=require('node:assert/strict')
const source=require('node:fs').readFileSync(__dirname+'/../app/Views/finanzas/partials/inventario_31.js','utf8')
const {inventoryLine,pivot31}=require('node:vm').runInNewContext(source.split('const lineNames31')[0]+';({inventoryLine,pivot31})')
const data=[
 {ref:1,mode:'arriendo',rent:true,sale:false,queries:0},
 {ref:2,mode:'venta',rent:false,sale:true,queries:3},
 {ref:3,mode:'mixta',rent:true,sale:true,queries:5},
 {ref:4,mode:'mixta',rent:false,sale:true,queries:1}
]
for(const [line,total] of [['arriendo',2],['venta',3],['all',4]]){
 const items=inventoryLine(data,line)
 assert.equal(items.length,total)
 const {rows,cols}=pivot31(items,x=>x.mode,x=>x.queries)
 assert.equal([...cols.values()].reduce((a,b)=>a+b),total)
 assert.equal(rows.get('mixta').get(line==='all'?5:null),line==='venta'?2:1)
 if(line!=='all')assert(items.every(r=>line==='venta'?!r.rent:!r.sale))
}
assert.equal(data[2].queries,5)
console.log('OK líneas, mixtos y tabla dinámica')
