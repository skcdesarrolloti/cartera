const assert=require('node:assert/strict')
const script=require('node:fs').readFileSync(__dirname+'/../app/Views/finanzas/partials/captacion333.js','utf8')
const {costRow333,pilot333}=new Function(script.split('const econ333=')[0]+';return {costRow333,pilot333}')()
const p={fixed:3000000,ops:200000,burden:40,sign:5000,target:95,rate:2,base:2000000,replaced:0,
 rentn:20,rentpay:20000,rentconversion:25,rentprofit:1000000,rentdue:20,rentinstalled:20,renttimely:19,
 salen:0,salepay:0,saleconversion:0,saleprofit:0,saledue:0,saleinstalled:0,saletimely:0}
const r=pilot333(p)
assert.equal(r.net,820000)
assert.equal(r.minRent,20)
assert.equal(r.rent.required,19)
assert.equal(pilot333({...p,replaced:100}).net,1020000)
const s=pilot333({...p,salen:1,saleconversion:100,saleprofit:3200000})
assert.equal(s.sale.commission,0)
assert.equal(s.minRent,4)
assert.equal(costRow333(1,{}).total,null)
assert.equal(costRow333(0,{other:0,transport:0,bonus:0}).unit,null)
assert.equal(costRow333(2,{other:10,transport:20,bonus:30,l2:1,l3:2,l4:3}).total,66)
console.log('333 OK')
