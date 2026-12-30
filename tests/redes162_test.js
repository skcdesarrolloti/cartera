const assert=require('node:assert/strict')
const fs=require('node:fs'),read=f=>fs.readFileSync(__dirname+'/../app/Views/finanzas/partials/'+f+'.js','utf8')
const s=read('redes162')
new Function(read('programas16')+s)
const [quota,metrics]=new Function(s.slice(s.indexOf('function quota162'),s.indexOf('function cell162'))+'return [quota162,metrics162]')()
for(const n of [1,2,4,6,8,12,18,34]){
 let t=0
 for(let m=1;m<=12;m++)t+=quota(n,m)
 assert.equal(t,n)
}
const a=metrics([10,1,0,5,2,9],{contacts:12,quality:95},4,true)
assert.equal(a[0][1],null)
assert.equal(a[0][2],4)
assert.equal(a[6][1],20)
assert.equal(a[7][1],90)
assert.equal(metrics([0,0,0,0,0,0])[6][1],null)
console.log('OK metas de redes, acumulado y denominadores')
