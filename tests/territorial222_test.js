const assert=require('node:assert/strict');
const fs=require('node:fs'),vm=require('node:vm');
const dist=vm.runInNewContext(fs.readFileSync(__dirname+'/../app/Views/finanzas/partials/territorial222.js','utf8')+';distribute222');
const segments={a:{zone:'Manga',months:{'2026-01':11}},b:{zone:'Manga',months:{'2026-01':11}},
 c:{zone:'Crespo',months:{'2026-02':14}},d:{zone:'Bocagrande',months:{'2026-03':16}}};
const stock={a:{ready:12},b:{ready:2},c:{ready:9},d:{ready:17}};
for(const [n,limit,reserve] of [[351,8,70],[32,2,6],[0,8,0]]){
 const {rows,pending}=dist(segments,stock,'2027-01-01',90,n,limit);
 assert.equal(pending,0);
 assert.equal(rows.reduce((a,r)=>a+r.extra,0),n);
 assert.equal(rows.find(r=>r.ready===2).extra,reserve);
}
assert.equal(dist(segments,{},'2027-01-01',90,351,8).pending,281);
assert.equal(dist(segments,stock,'2027-01-01',30,351,8).rows.length,2);
assert.equal(dist(segments,stock,'2027-06-01',30,351,8).pending,351);
console.log('OK totales, reservas y ventanas del 2.2.2');
