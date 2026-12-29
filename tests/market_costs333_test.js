const assert=require('node:assert/strict')
const script=require('node:fs').readFileSync(__dirname+'/../app/Views/finanzas/partials/captacion333.js','utf8')
const {costRow333,pilot333,scale333,aux333,scenario333,allocate333}=new Function(script.split('const econ333=')[0]+';return {costRow333,pilot333,scale333,aux333,scenario333,allocate333}')()
const p={fixed:3000000,ops:200000,burden:52,pay:300000,saved:0,base:1600000,rate:2,extra:100,
 rentn:20,salen:4,rc:25,sc:0,fee:156500,keep:60,y1:11.27,y2:7.64,y3:0,lr:1,ls:6,saleprofit:0}
const r=pilot333(p)
assert.equal(r.fixed,3656000)
assert.equal(r.bonus,48640)
assert.equal(r.minRent,15)
assert.equal(r.flow.length,36)
assert.equal(r.flow[0].rents,0)
assert.equal(r.flow[0].net,-3656000)
assert.equal(r.flow[11].costs,3656000*12+11*5*48640)
assert.equal(Math.round(r.flow[11].rents),29101957)
assert.equal(Math.round(r.flow[23].rents),112325528)
assert.equal(Math.round(r.flow[35].rents),218864468)
assert.equal(pilot333({...p,extra:0}).bonus,0)
const sale=pilot333({...p,rentn:0,sc:25,saleprofit:5000000})
assert.equal(sale.flow[5].sales,0)
assert.equal(sale.flow[11].sales,30000000)
assert.equal(sale.flow[35].sales,150000000)
assert.equal(sale.flow[35].costs,36*r.fixed)
assert.equal(sale.minRent,0)
assert.equal(sale.minSale,3)
assert.equal(sale.recovery,23)
assert.equal(pilot333({...p,rc:0}).minRent,null)
assert.equal(pilot333({...p,rc:0}).recovery,undefined)
assert.equal(scale333([],95),null)
assert.equal(scale333([{desde:95,hasta:99.99,valor_unitario:2272.73}],95),2272.73)
assert.equal(costRow333(1,{}).total,null)
assert.equal(costRow333(0,{other:0,transport:0,bonus:0}).unit,null)
assert.equal(costRow333(2,{other:10,transport:20,bonus:30,l2:1,l3:2,l4:3}).total,66)
console.log('333 OK')

const aux={config:{umbral_avisos:90,factor_seguridad:2,factor_prestacional:1,valor_transporte_avisos:2500},
 avisos:[{desde:105,hasta:109.99,ajuste:1.01,valor_unitario:2525.25}]}
assert.deepEqual(aux333(aux,'avisos',97.8,337),{threshold:90,compliance:108.66,rate:2525.2525,total:851010.09})
assert.equal(aux333(null,'avisos',97.8,337),null)
assert.equal(aux333(aux,'avisos',null,337),null)

const cfg={config:{...aux.config,umbral_precaptaciones:100,valor_transporte_precaptaciones:400},
 avisos:[{desde:100,hasta:104.99,ajuste:1,valor_unitario:2500}],
 precaptaciones:[{desde:100,hasta:104.99,ajuste:0.92,valor_unitario:370.37}]}
const inputs={...p,volume:200,price:3000,part:100,pre:40,ar:90,pr:100,rentn:8,salen:0,extra:0}
const sim=k=>scenario333(k,inputs,cfg,300000)
assert.equal(sim('external').total,600000)
assert.equal(sim('aux').vendor,0)
assert.equal(sim('aux').pay,514814.82)
assert.deepEqual(sim('aux').breakEven,[28,15,12])
assert.equal(sim('mixed').vendor,300000)
assert.equal(sim('mixed').assigned,100)
assert.equal(sim('cap').total,4256000)
assert.equal(scenario333('mixed',{...inputs,part:201},cfg),null)
assert.equal(scenario333('aux',inputs,null),null)
assert.equal(scenario333('cap',inputs,cfg,null),null)
console.log('OK escenarios')

// El apoyo sustituye gastos, sin crear cierres ni volver a descontar retoques.
const tasks={...inputs,support_rent6_goal:20,support_rent6_count:12,support_rent6_price:10000,support_rent6_unit:2000,
 support_sale2_goal:5,support_sale2_unit:3000}
const supported=scenario333('aux',tasks,cfg,null)
assert.equal(supported.support.lines.rent.net,80000)
assert.equal(supported.support.lines.sale.net,-15000)
assert.equal(supported.support.net,65000)
assert.equal(supported.rent,sim('aux').rent)
assert.equal(supported.sale,sim('aux').sale)
for(const m of [12,24,36]){
 const base=sim('aux').flow[m-1], alt=supported.flow[m-1]
 assert.equal(Math.round(alt.net-base.net),65000*m)
 assert.equal(alt.rents,base.rents)
 assert.equal(alt.sales,base.sales)
}
assert.equal(scenario333('cap',tasks,cfg,300000).total,sim('cap').total)
assert.equal(scenario333('external',tasks,null,null).total,600000)
assert.equal(scenario333('mixed',tasks,cfg,null).vendor,300000)
for(const invalid of [{count:21},{goal:null},{unit:-1},{price:0},{count:1.5}]){
 const [k]=Object.keys(invalid)
 assert.equal(scenario333('aux',{...tasks,['support_rent6_'+k]:invalid[k]},cfg,null),null)
}
console.log('OK 3.3.3.6.5 funciones complementarias')

const accounts={'51955505':{amount:1000},'41559503':{amount:2400},'5105':{amount:null}}
const selection=new Map([['51955505',{rent:50,sale:35,mixed:15}],['41559503',{sale:100}]])
const calc=()=>allocate333(accounts,selection,{rent:5,sale:7,mixed:0})
assert.equal(calc().totals[0].unit,100)
assert.equal(calc().totals[0].net,null)
assert.equal(calc().totals[1].net,2050)
assert.equal(calc().totals[2].unit,null)
selection.set('51955505',{rent:50.01,sale:50})
assert.equal(calc().totals,null)
selection.delete('51955505')
assert.equal(calc().totals[1].net,null)
selection.set('5105',{rent:100})
assert.equal(calc().totals,null)
console.log('OK distribución P&G')
