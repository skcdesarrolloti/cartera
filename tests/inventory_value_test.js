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
vm.runInNewContext(fs.readFileSync(__dirname+'/../app/Views/finanzas/partials/inventario_comparables.js','utf8').split('const dims314=')[0],ctx)
assert.equal(ctx.bin314(80),'80 a < 120')
assert.equal(ctx.bin314(120),'120 a < 200')
assert.equal(ctx.center314([null,0,6]),3)
const result=ctx.group314([{type:'Casa'},{type:'Casa',exit314:true},{type:'Local'}],'type',[])
assert.equal(result.length,2)
assert.equal(result[0].live.length,1)
assert.equal(result[0].exits.length,1)
