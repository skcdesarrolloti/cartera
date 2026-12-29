const assert = require('node:assert/strict')
const fs = require('node:fs')
const script = fs.readFileSync(__dirname+'/../app/Views/finanzas/partials/captacion332.js','utf8')
const {rows332, decision332} = new Function(script+';return {rows332,decision332}')()
const group=(n,r,s)=>({totals:[n,null,r,s],items:{Ruta:[n,null,r,s]},staff:null})
const groups={
  2027:{mixed:group(10,3,2),sale:group(5,null,1)},
  2028:{mixed:group(8,2,1),sale:group(6,null,2),rent:group(3,1,null)}
}
const mixed=rows332(groups,2028,'mixed','items')
assert.equal(mixed.base.b.rate,3/8)
assert.equal(mixed.rows[0].delta,-2)
assert.equal(decision332(mixed.rows[0],5,.05)[1],'Recuperar')
const sale=rows332(groups,2028,'sale','items').rows[0]
assert.equal(sale.b.rate,2/6)
assert.equal(sale.share,1)
assert.equal(decision332(sale,5,.05)[1],'Fortalecer')
assert.equal(decision332(sale,10,.05)[1],'Desarrollar')
const missing=rows332(groups,2028,'rent','items').rows[0]
assert.equal(missing.a.n,null)
assert.equal(decision332(missing,5,.05)[1],'Pendiente')
assert.equal(rows332(groups,2028,'rent','staff').base.b.n,null)
groups[2028].mixed=group(1,null,0)
assert.equal(rows332(groups,2028,'mixed','items').base.b.closed,null)
groups[2028].sale=group(0,null,0)
assert.equal(rows332(groups,2028,'sale','items').base.b.rate,null)
console.log('OK 3.3.2 · períodos, atribución, umbrales, faltantes y mixtos')
