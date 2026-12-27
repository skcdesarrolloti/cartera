const assert=require('node:assert/strict')
const src=require('node:fs').readFileSync(__dirname+'/../app/Views/finanzas/partials/captacion32.js','utf8')
const {profile32,aggregate32}=Function(src.split('const q32=')[0]+';return {profile32,aggregate32}')()
const r=(goal,ready,renew,gap,rank)=>({dataset:{goal,ready,renew,gap,rank,hits:5}})
const rows=[r(3,2,0,1,2),r(1,0,2,0,0),r(1,0,0,1,0),r(1,7,1,0,0)]
assert.deepEqual(aggregate32(rows),{hits:20,goal:6,covered:3,restore:1,first:1,check:1})
assert.equal(profile32(r(1,'',0,0,0)).check,1)
assert.equal(profile32(r(1,1,2,0,0)).restore,0)
