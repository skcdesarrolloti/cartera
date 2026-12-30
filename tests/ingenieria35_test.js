const assert=require('node:assert/strict')
const src=require('fs').readFileSync(__dirname+'/../app/Views/finanzas/partials/mercados_automatizaciones.php','utf8')
const set=name=>src.split('const '+name+'=new Set')[1].split(')')[0].match(/[0-9]{2}/g)
const ids=src.match(/^\d\d(?=\|)/gm)
const plan=JSON.parse(src.split('const roadmap=')[1].split('\nconst engineering=')[0])
const active=[...set('mixed'),...set('delivered')]
assert.equal(ids.length,35)
assert.equal(new Set([...active,...plan.map(p=>p[0])]).size,35)
assert.deepEqual(plan.map(p=>p[0]).sort(),ids.filter(i=>!active.includes(i)).sort())
assert.equal(plan.length,14)
const done=new Set()
for(const [id,phase,needs,delivery,test] of plan){
 assert.ok(needs.every(n=>done.has(n)),id)
 assert.ok(delivery.length>45&&test.length>45,id)
 assert.equal(set('high').includes(id),phase<=3)
 done.add(id)
}
assert.deepEqual([1,2,3,4].map(f=>plan.filter(x=>x[1]===f).length),[3,3,4,4])
console.log('OK 35 procesos distintos, 14 de Ingeniería y dependencias en orden')
