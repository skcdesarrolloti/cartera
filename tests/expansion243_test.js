const assert=require('node:assert/strict')
const src=require('node:fs').readFileSync(__dirname+'/../app/Views/finanzas/partials/expansion243.js','utf8')
new Function(src)
const [rank,order,estimate]=new Function(src.split('const root243=')[0]+';return [segments243,rank243,estimate243]')()
const weights={demand:30,profit:25,speed:20,gap:15,leader:10}
const median=a=>a.length?a[0]:null
const zones=['A','B','C','D','E','F','G'].map(name=>({name,key:name}))
const signal=(zone,n,month='2026-12')=>({month,n,zones:[zone],type:['Casa','Casa'],source:'note',single:true})
const signals=[signal('A',9),signal('B',7),signal('C',5),signal('D',4),signal('E',1),signal('F',5),signal('G',50,'2026-11')]
const unit=(zone,available=true)=>({zone,type:'Casa',available})
const score=(s,u)=>{const groups=rank(zones,s,u,'2026-12',1,3,v=>v.toLowerCase())
 order(groups,weights,new Map(),new Map(),new Map(),false,median)
 return groups
}
const a=score(signals,[unit('G'),unit('G'),unit('F'),unit('F',false)])
assert.deepEqual(a.top.map(r=>r.name),['A','B','C','D','E'])
assert.equal(a.top[0].n,9)
assert.equal(a.pending[0].name,'F')
assert.equal(score(signals,[]).top.length,5)
assert.equal(score([],[]).top.length,0)
assert.equal(score([signal('A',1)],[]).top.length,1)
console.log('OK corte mensual, tipos repetidos, prioridades, cobertura y vacantes')

assert.equal(a.top[0].coverage,45)
const sale={qty:2,fee:100,cost:20,spend:10}
assert.equal(estimate(sale,true).margin,150)
assert.equal(estimate({...sale,cost:''},true),null)
assert.equal(estimate({...sale,rate:10,months:10,canon:100},false).margin,150)
assert.equal(estimate({...sale,rate:10,months:13,canon:100},false),null)
const scenarios=new Map([['d|casa',sale],['a|casa',{...sale,spend:200}]])
const deals=new Map([['d|casa',Array(3).fill([0,0,0,0,0,12])]])
const list=order(a,weights,deals,new Map([['d|casa',{peak:5}]]),scenarios,true,median)
assert.equal(a.top[0].name,'D')
assert.equal(a.top[0].coverage,100)
assert.deepEqual(list.slice(0,5),a.top)
assert.ok(!a.top.some(r=>r.name==='A'))
order(a,{demand:100},deals,new Map(),scenarios,true,median)
assert.equal(a.top[0].name,'B')
