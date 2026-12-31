const assert=require('node:assert/strict'),fs=require('node:fs'),vm=require('node:vm');
const calc=vm.runInNewContext(fs.readFileSync(__dirname+'/../app/Views/finanzas/partials/matriz223.js','utf8')+';matrix223');
const hist=[{manga:{channels:{Aviso:{n:30}}}},{manga:{channels:{Referido:{n:13,firstWon:2}}},crespo:{channels:{'Finca Raíz':{n:27,firstWon:3}}}}];
for(const [sale,n,r,target,rdy] of [[false,351,281,[97,78,80,24,23,21,14,14],[78,63,64,19,18,17,11,11]],[true,32,26,[8,4,3,3,5,4,2,3],[7,3,3,2,4,3,2,2]]]){
 for(const base of [hist,[null,{}]]){
   const rows=[{zone:'Manga',extra:6,ready:3},{zone:'Crespo',extra:r-6,ready:9},{zone:'Manga',extra:2,ready:2},{zone:'Otra',extra:n-r-2,ready:0}];
   const model=calc({rows,pending:0},base,sale);
   const sum=(j,stage)=>model.results.filter(p=>!stage||p.ready>=3).reduce((s,p)=>s+p.cells[j],0);
   assert.equal(model.total,n);
   assert.deepEqual(target.map((_,j)=>sum(j,false)),target);
   assert.deepEqual(target.map((_,j)=>sum(j,true)),rdy);
   for(const p of model.results){
     assert.equal(p.cells.reduce((a,b)=>a+b,0),p.extra);
     assert(p.cells.every(v=>Number.isInteger(v)&&v>=0));
   }
 }
}
for(let n=0;n<100;n++){
 const r=Math.round(.8*n);
 const model=calc({rows:[{zone:'Manga',extra:r,ready:5},{zone:'Otro',extra:n-r,ready:0}],pending:0},hist,n%2===0);
 assert.equal(model.total,n);
 model.targets.forEach((x,j)=>assert.equal(model.results.reduce((s,p)=>s+p.cells[j],0),x));
}
console.log('OK márgenes por barrio, medio y etapa, dos líneas, cambios de brecha y perfiles sin historia');
