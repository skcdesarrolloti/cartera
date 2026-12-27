const assert=require('node:assert/strict'),fs=require('node:fs')
const read=f=>fs.readFileSync(__dirname+'/../app/Views/finanzas/partials/inventario_'+f+'.js','utf8')
const {bridge31,publicRows31,rate31,state319,inventoryLine}=Function('strategy',
 read('31').split('const lineNames31')[0]+read('vigencia')+read('muestra').split('window.sampleButton31')[0]+read('calidad319').split('function clear319')[0]+
 ';return {bridge31,publicRows31,rate31,state319,inventoryLine}')({
 publicNow:{a:{mode:'mixta',leased:true,stock:'disponible',state:'al_dia',ok:true},b:{mode:'venta',stock:'incierto'}}
})
const units=[{ref:'a',mode:'mixta',rent:false,sale:true}]
assert.equal(bridge31(publicRows31('arriendo'),inventoryLine(units,'arriendo'),'arriendo')[0].reason,'Contrato vigente')
assert.equal(publicRows31('venta')[0].status,'on')
assert.deepEqual(bridge31(publicRows31('venta'),units,'venta').map(r=>r.ref),['b'])
assert.equal(publicRows31('all').length,2)
const apt={type:'Apartamento',area:50,privateArea:48,use:'Vivienda',furnished:'Amoblado',rent:true,sale:false,flags:[],absent:[]}
assert.equal(rate31(apt,1000),20)
for(const change of [{areaReview:true},{privateArea:55},{area:0},{furnished:'Sin confirmar'}])assert.equal(rate31({...apt,...change},1000),null)
const lot={...apt,type:'Lote',furnished:'Sin confirmar'}
assert.equal(rate31(lot,1000),null)
assert.equal(rate31({...lot,land:100},1000),10)
assert.equal(state319(lot,'Baños'),'No aplica')
assert.equal(state319(apt,'Precio de venta'),'No aplica')
assert.equal(state319({...apt,flags:['Canon']},'Canon'),'Sin dato')
assert.equal(state319({...apt,canon:0,flags:['Canon']},'Canon'),'Inválido')
assert.equal(state319({...apt,flags:['Área por verificar']},'Área por verificar'),'Por verificar')
assert.equal(state319({...apt,features:{parqueaderos:0}},'Parqueaderos'),'Con dato')
