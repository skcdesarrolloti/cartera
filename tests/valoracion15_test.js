const assert=require('node:assert/strict')
const source=require('node:fs').readFileSync(__dirname+'/../app/Views/finanzas/partials/valoracion15.js','utf8')
const row={unit:'%',weight:25,target:85,base:''}
const qty={unit:'',weight:10,target:8,actual:9}
const rows={1:[row,qty],2:[row,{...qty,actual:6}],3:[row,qty]}
const score=new Function('rows','cut',source.split('function total(')[0]+';data.photos={1:[[1,2]],2:[[8,8]]};return score')(rows,2)
assert.equal(score(2,true)[0].actual,90)
assert.equal(score(2,true)[0].points,25)
assert.equal(score(2,true)[1].actual,15)
assert.equal(score(2,true)[1].target,16)
assert.equal(score(2,false)[1].points,7.5)
assert.equal(score(3,true)[1].points,null)
rows[1][1]={...qty,actual:null}
assert.equal(score(2,true)[1].points,null)
console.log('OK cortes ponderados, acumulados y meses incompletos')
