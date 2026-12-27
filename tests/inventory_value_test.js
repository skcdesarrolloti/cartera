const fs=require('fs'),vm=require('vm'),assert=require('node:assert/strict')
const ctx={window:{}}
for(const name of ['muestra','vigencia','valor']){
 const code=fs.readFileSync(__dirname+'/../app/Views/finanzas/partials/inventario_'+name+'.js','utf8')
 vm.runInNewContext(code.split('const valueForms314=')[0],ctx)
}
const u={use:'Vivienda',furnished:'Sin amoblar',area:10,canon:200,price:2000,rent:true,sale:true}
const ok={state:'al_dia',ok:true,stock:'disponible',mode:'mixta'}
const units=[{...u,ref:'a'},{...u,ref:'b',areaReview:true,canon:100},{...u,ref:'c',area:20},{...u,ref:'d',furnished:'Amoblado'},{...u,ref:'e',use:'Comercio'}]
const live={a:ok,b:ok,c:{...ok,leased:true},d:ok,e:ok}
const calc=line=>ctx.progress314(units,live,line,['Vivienda','Sin amoblar'])
assert.deepEqual([...calc('arriendo').values],[150,150,20,null])
assert.deepEqual([...calc('venta').values].slice(0,3),[2000,2000,150])
assert.equal(calc('venta').valid,2)
live.a={...ok,ok:false}
assert.equal(calc('arriendo').valid,0)
assert.equal(calc('arriendo').n,1)
