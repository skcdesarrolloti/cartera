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
const scoring=require('fs').readFileSync(__dirname+'/../app/Views/finanzas/partials/inventario_calidad316.js','utf8')
const score=Function(scoring.split('function drawQuality316')[0]+';return scoreQuality316')()
const yes=Array(5).fill('yes')
assert.deepEqual(score(yes),{points:100,pending:0,pass:true})
assert.deepEqual(score(yes.slice(0,4)),{points:85,pending:1,pass:false})
assert.equal(score([...yes.slice(0,4),'no']).pass,true)
for(let i=0;i<3;i++)assert.equal(score(yes.map((v,j)=>j===i?'no':v)).pass,false)
const monthly=Function(scoring.split('function drawQuality316')[0]+';return monthQuality316')()
assert.match(monthly(10,8,'venta'),/Cumple/)
assert.match(monthly(10,8,'arriendo'),/Falta 1/)
assert.match(monthly(0,0,'arriendo'),/Sin base/)
assert.match(monthly(9,10,'venta'),/no pueden/)
const showSilent=Function('line31','priority316','document','$','catalog','inventoryLine','strategy','lineNames31','situation316',src.slice(src.indexOf('function lead316('))+';return silent316')('all',0,{createElement:()=>({setAttribute(){}})},()=>({replaceChildren(){},append(){}}),[],()=>[],{}, {arriendo:'Arriendos',venta:'Ventas'},classify)
const tables316=[]
showSilent(['arriendo','venta','mixta'].map(mode=>({mode,active:true,vitrine:181,queries:0,quotes:0})),{},(cols,rows)=>tables316.push(rows),()=>{})
assert.deepEqual(tables316[0].at(-1),['Total',1,1,1,3])
