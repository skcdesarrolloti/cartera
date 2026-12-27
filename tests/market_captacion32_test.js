const assert=require('node:assert/strict')
const src=require('node:fs').readFileSync(__dirname+'/../app/Views/finanzas/partials/captacion32.js','utf8')
const {profile32,aggregate32,recovery323,replacement324,explore324,enrich32}=Function(src.split('const q32=')[0]+';return {profile32,aggregate32,recovery323,replacement324,explore324,enrich32}')()
const r=(goal,ready,renew,gap,rank)=>({dataset:{goal,ready,renew,gap,rank,hits:5}})
const rows=[r(3,2,0,1,2),r(1,0,2,0,0),r(1,0,0,1,0),r(1,7,1,0,0)]
assert.deepEqual(aggregate32(rows),{hits:20,goal:6,covered:3,restore:1,first:1,check:1})
assert.equal(profile32(r(1,'',0,0,0)).check,1)
assert.equal(profile32(r(1,1,2,0,0)).restore,0)

const candidates=rows.map(row=>({...row.dataset,...profile32(row)}))
const split=recovery323(candidates,aggregate32(rows))
assert.deepEqual([split.n,split.need.length,split.extra.length,split.reserve],[3,1,1,2])

const p=r(3,1,1,1,1)
p.dataset.key324='x'
const out=(key,returned=false)=>['Centro','Casa','2026-01','3','precio',key,returned]
const test=replacement324([out('x'),out('x'),out('x',true),out('y')],[p])
assert.deepEqual([test.total,test.matched,test.returned,test.rows.length],[1,1,1,2])
assert.equal(replacement324([out('y')],[p]).matched,0)

const sale=(key,m2,days)=>['Manga','Apartamento','2026-03','5','rango',key,false,'#1','2026-03-05',days,100,m2*100,'Vivienda','Sin amoblar']
const cohort=[sale('y',55000,20),sale('x',50000,60),sale('x',49000,40),sale('x',51000,70)]
const unique=explore324(cohort,[p],false)
assert.equal(unique.length,1)
assert.equal(unique[0].decision,'Evaluar piloto')
assert.equal(explore324(cohort.slice(0,3),[p],false)[0].decision,'Poca muestra')
const filled=enrich32([p],cohort)[0]
assert.equal(filled.replace+filled.expand,filled.first)
assert.equal(filled.rate,50000)
