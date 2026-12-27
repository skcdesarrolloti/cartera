const assert=require('node:assert/strict'),vm=require('node:vm'),fs=require('node:fs')
const ctx={window:{}}
for(const file of ['inventario_muestra','inventario_vigencia'])vm.runInNewContext(fs.readFileSync(__dirname+'/../app/Views/finanzas/partials/'+file+'.js','utf8'),ctx)
const sample=(...values)=>ctx.sampleStats31(values.map(rate=>({rate})))
assert.equal(sample(0,null,50).cv,null)
assert.equal(sample(10,30).cv,50)
assert.equal(sample(10,30).count,null)
assert.equal(sample(10,10,10,10,100,null).count,1)
assert.equal(sample(10,10,10,10,100).median,10)
const row={ok:true,state:'alerta',stock:'disponible',mode:'mixta',leased:true}
const outcome=(line,extra={})=>ctx.quote31({...row,...extra},line)[0]
assert.equal(outcome('arriendo'),'off')
assert.equal(outcome('venta'),'on')
assert.equal(outcome('all'),'on')
assert.equal(outcome('all',{mode:'arriendo'}),'off')
assert.equal(outcome('venta',{stock:'incierto'}),'check')
assert.equal(outcome('venta',{ok:false,state:'vencido'}),'off')
assert.equal(outcome('venta',{conflict:true}),'check')
