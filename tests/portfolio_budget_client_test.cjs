const assert=require('node:assert/strict');
const {calculate}=require('../public/assets/js/portfolio-budget-model.js');
const settings={opening:null,scope_confirmed:false,months:Object.fromEntries(Array.from({length:12},(_,i)=>[i+1,{excluded_receipts:null,adjustments:null}]))};
const rows=Object.fromEntries(Array.from({length:12},(_,i)=>[i+1,{billing:100000000,total:98000000}]));
let r=calculate(settings,rows);assert.equal(r.closing,null);assert.equal(r.months[1].difference,2000000);assert.equal(r.months[1].movement,null);
settings.scope_confirmed=true;for(const v of Object.values(settings.months)){v.excluded_receipts=0;v.adjustments=0;}
r=calculate(settings,rows);assert.equal(r.months[1].movement,2000000);assert.equal(r.closing,null);
settings.opening=600000000;r=calculate(settings,rows);assert.equal(r.months[2].opening,602000000);assert.equal(r.closing,624000000);assert.equal(r.variation,24000000);assert.equal(r.average,613000000);
settings.months[1]={excluded_receipts:1000000,adjustments:-500000};r=calculate(settings,rows);assert.equal(r.months[1].closing,602500000);assert.equal(r.months[1].applied,97000000);
settings.months[3].adjustments=null;r=calculate(settings,rows);assert.equal(r.months[3].closing,null);assert.equal(r.months[4].opening,null);assert.equal(r.average,null);
settings.months[3].adjustments=0;settings.months[6].excluded_receipts=999000000;r=calculate(settings,rows);assert.equal(r.months[6].applied,null);assert.ok(r.months[6].warning);assert.equal(r.closing,null);
settings.months[6].excluded_receipts=0;settings.months[1].adjustments=-900000000;r=calculate(settings,rows);assert.equal(r.months[1].closing,null);assert.ok(r.months[1].warning);
settings.opening=0;settings.months[1].adjustments=0;r=calculate(settings,rows);assert.equal(r.months[1].opening,0);assert.equal(r.closing,25000000);
rows[5].billing=null;r=calculate(settings,rows);assert.equal(r.months[5].movement,null);assert.equal(r.closing,null);
console.log('OK: browser portfolio calculations and missing-data boundaries');
