const assert=require('node:assert/strict')
const src=require('node:fs').readFileSync('app/Views/finanzas/partials/competencia41.js','utf8')
const [median,signal]=Function(src.slice(src.indexOf(' function medianDays42'),src.indexOf(' function rentCell42'))+';return [medianDays42,rentSignal42]')()
const v={total:4,verified:1,gap:1,n:10}
assert.equal(median([1,null,7]),null)
assert.equal(median([19,0,2,4]),3)
for(const [delta,margin,want] of [[{},500,'l3'],[{n:2},10,'blue42'],[{n:0},10,'l0'],[{verified:0},50,'l0'],[{gap:0},20,'l2'],[{},0,'l2'],[{},-10,'l1'],[{},null,'l0']]){
  assert.equal(signal({...v,...delta},4,5,12,14,true,margin)[0],want)
}
assert.equal(signal(v,4,3,12,14,true,20)[0],'l2')
assert.equal(signal(v,4,5,20,14,true,20)[0],'l2')
assert.equal(signal(v,4,5,12,14,false,20)[0],'l0')
console.log('OK 4.2')
