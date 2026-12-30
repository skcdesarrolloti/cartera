const assert=require('node:assert/strict')
const fs=require('node:fs')
const source=f=>fs.readFileSync(__dirname+'/../app/Views/finanzas/partials/'+f,'utf8')
const read=Function('return '+source('mercados_actualizar.php').split(' function show(root,k,result)')[0].split(' function readControl16').map((x,i)=>i?'function readControl16'+x:'').join(''))()
const base={total:5,cumplen:5,no_cumplen:0,por_comprobar:0,estado:'conciliado'}
const data={items:{cierres:{arriendo:{cierres:base,postergaciones:{...base,cumplen:3,no_cumplen:2}},venta:{perdidas:{perdidas:20,sin_causa_sustentada:1,estado:'conciliado'}}}}}
assert.match(read(data,'arriendo',0),/Cumple/)
assert.match(read(data,'arriendo',1),/Revisar/)
assert.match(read(data,'venta',2),/Cumple/)
assert.match(read(data,'venta',1),/pendiente/)
assert.match(read({...data,future:true},'venta',2),/futuro/)
base.estado='pendiente'
assert.match(read(data,'arriendo',0),/Provisional/)
base.cumplen=7
assert.match(read(data,'arriendo',0),/conciliar/)
Object.assign(base,{total:0,cumplen:0})
assert.match(read(data,'arriendo',0),/Sin casos/)
const unit=Function(source('resumen35.js')+';return unitOne35')()
assert.ok(unit({source:'4.5 · 1.3'}))
assert.ok(!unit({source:'3.1.3'}))
const panels=source('mercados_objetivos.php')
for(const [,id] of panels.matchAll(/data-sub16 href="#(.*?)"/g))assert.ok(panels.includes('data-panel16 id="'+id+'"'))
console.log('OK controles y navegación')
