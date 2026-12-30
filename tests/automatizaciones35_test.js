const assert=require('node:assert/strict')
const source=name=>require('fs').readFileSync(__dirname+'/../app/Views/finanzas/partials/'+name+'.js','utf8')
const {demandQueue35,comparable35,groupTerritory14,activity14,applyExits14,scenario14,projection14,mixRows317}=Function(['automatizaciones35','territorio14','captaciones14'].map(source).join('\n')+source('inventario_metas317').slice(source('inventario_metas317').indexOf('function mixRows317'))+source('inventario_composicion').split('const mixEl31')[0]+';return {demandQueue35,comparable35,groupTerritory14,activity14,applyExits14,scenario14,projection14,mixRows317}')()
const norm=s=>s.toLowerCase(),aliases=new Map()
const queue=demandQueue35([{zones:['Manga','manga'],types:['Casa'],count:2,high:10},{zones:['Manga','Crespo'],types:['Casa'],count:1}],{rows:[['Manga','Casa']]},norm)
assert.equal(queue.length,2)
assert.equal(queue[0][4],1)
assert.equal(queue[1][4],'—')
assert.equal(queue.reduce((n,r)=>n+r[2],0),3)
const r=[0,'Venta','A','Manga','Casa',0,500,50]
const sample=comparable35([r,r,[...r.slice(0,6),0,60],[1,...r.slice(1)]],()=>1,()=>'<80',()=>[0,0,0,0,0,10,0],norm)
assert.equal(sample.repeat,1);assert.equal(sample.invalid,1);assert.equal(sample.rows[0][3],2)
const base={counts:{venta:{Manga:[0,0]}},end:'2026-12-30'}
const {at}=groupTerritory14({base,cut:{rows:[r]},ln:'venta',elapsed:0,firms:['A'],aliases,unresolved:new Set(),norm})
activity14(at,{rows:[{zones:['Manga','manga'],count:2}]},null,null,'venta')
const snap={at,initial:base}
applyExits14(snap,{Manga:{months:[2],ambas:1}},base.end)
const v=at('Manga')
assert.equal(v.requests,2)
assert.equal(scenario14({...v,...projection14(v.base,v.counts,{small:30,close:10})},0,true).monthly[0],3)
const pool=[{type:'Casa',use:'Vivienda',stratum:5},{type:'Casa',use:'Comercio'}]
const rows=mixRows317(pool,{values:{type:[90,10],stratum:[100]}},true,{type:['Casa','Otro'],stratum:['5']})
assert.deepEqual(rows[0].gap,[-10,'far']);assert.equal(rows[2].base,1)
console.log('OK automatizaciones territoriales, señales, segmentos y metas')
