const assert=require('node:assert/strict')
const src=require('fs').readFileSync(__dirname+'/../app/Views/finanzas/partials/inventario_productividad.js','utf8')
const [stats,goal]=Function(src.split('let part316')[0]+';return [stats316,goal316]')()
assert.deepEqual(stats([{v:0},{v:3},{v:null}],'v'),{n:2,total:3,yes:1})
assert.equal(goal({yes:1,n:5}),null)
assert.equal(goal({yes:99,n:100}),100)
assert.equal(goal({yes:20,n:100}),25)
const [classify,band,grid]=Function(src.split('let part316')[0]+';return [situation316,band316,matrix316]')()
const cases=[
 {queries:1,quotes:1,visits:null},
 {queries:0,quotes:0},
 {queries:0,quotes:1,visits:0},
 {queries:1,quotes:0},
 {queries:1,quotes:1,visits:0},
 {queries:0,quotes:1,visits:1},
 {closed:2,visits:3}
]
assert.deepEqual(cases.map(classify),[0,1,2,3,4,5,6])
assert.deepEqual([null,0,30,31,90,91,180,181].map(band),[4,0,0,1,1,2,2,3])
assert.deepEqual(grid(cases).at(-1),['Total',7,0,0,0,0,7,''])
const lead=Function(src.slice(src.indexOf('function lead316('))+';return lead316')()
assert.equal(lead({expired:true,high:true}),'Vigencia')
assert.equal(lead({ready:true,high:true}),'Precio')
assert.equal(lead({ready:true,badRate:true}),'Producto · datos')
assert.equal(lead({ready:true,physical:true,demand:true}),'Producto · condiciones')
assert.equal(lead({ready:true,demand:true}),'Promoción')
assert.equal(lead({ready:true,weak:true}),'Captación')
assert.equal(lead({ready:true}),'Por verificar')
