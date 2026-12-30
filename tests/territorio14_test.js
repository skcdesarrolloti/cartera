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
