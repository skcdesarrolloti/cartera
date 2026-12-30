const assert=require('node:assert/strict')
const code=require('node:fs').readFileSync(__dirname+'/../app/Views/finanzas/partials/territorio14.js','utf8')
const project=Function(code+';return projection14')(),cfg={small:30,medium:20,large:15,close:30}
for(const [counts,base,target] of [[[10,10,10],5,13],[[11,10,10],0,14],[[100,1],10,115],[[0,0],7,7],[[1,0],8,8]]){
 const p=project(base,counts,cfg)
 assert.equal(p.target,target)
 assert.equal(p.months.length,12)
 assert.equal(p.months[11],target)
 assert.ok(p.months.every((v,i)=>v>=(i?p.months[i-1]:base)&&v<=target))
}
console.log('OK proyección de penetración por barrio')
const {scenario14,allocate14}=Function(require('node:fs').readFileSync(__dirname+'/../app/Views/finanzas/partials/captaciones14.js','utf8')+';return {scenario14,allocate14}')()
const plans=[scenario14({gap:8,exits:[2,1]},0,false),scenario14({gap:11,exits:[1]},1,false)]
assert.equal(plans[0].total,11)
assert.equal(plans[1].total,1)
allocate14(plans,50)
assert.equal(plans.flatMap(p=>p.ref).reduce((a,b)=>a+b),6)
for(const p of plans)assert.ok(p.ref.every((r,i)=>r>=0&&r<=p.monthly[i]))
assert.equal(scenario14({gap:5,deals:3,requests:5},3,true).total,5)
assert.equal(scenario14({gap:5,deals:3,requests:4},3,true).total,0)
assert.equal(scenario14({gap:5,deals:3,requests:5},3,false).total,0)
