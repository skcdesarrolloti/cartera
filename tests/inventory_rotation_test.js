const fs=require('fs'),assert=require('node:assert/strict')
const read=f=>fs.readFileSync(__dirname+'/../app/Views/finanzas/partials/inventario_'+f+'.js','utf8')
const stats=Function(read('comparables').split('const dims314')[0]+read('rotacion').split('let group315')[0]+';return stats315')()
const g={name:'A',live:[0,180,null].map(age=>({age})),exits:[10,null,30,200].map(duration=>({duration}))}
assert.deepEqual(stats(g,180,2,10,20),['A','2 / 3',90,90,1,50,40,'3 / 4',30,80,72])
assert.equal(stats(g,180,5,10,20)[10],null)
assert.equal(stats(g,180,5,10,20)[6],null)
const profile=Function(read('comparables').split('const dims314')[0]+read('rotacion').split('let group315')[0]+';return profile315')()
for(const [stratum,level] of [[5,'5'],['Comercial','Comercial'],['123456789','Por verificar']])assert.equal(profile({stratum}).level,level)
