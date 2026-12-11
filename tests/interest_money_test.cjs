const assert=require('node:assert/strict');
const money=require('../app/Assets/vendor/interest-money.js');
for(const [text,value]of [['53.757.000,00',53757000],['721.267,52',721267.52],['721267.52',721267.52],['1.000.000',1000000],['1000000',1000000],['1000,50',1000.5],['1,234.56',1234.56],['$ 1.000,00',1000],['0,00',0],['',null],['  ',null]])assert.equal(money.parse(text),value,text);
for(const value of [0,12.5,721267.52,53757000,10000000000000])assert.equal(money.parse(money.format(value)),value,'Format roundtrip '+value);
for(const text of ['abc','1..000','-1','1,2,3','1e6','123,4567','10000000000001'])assert.ok(Number.isNaN(money.parse(text)),text);
assert.equal(money.raw('53.757.000,00'),'53757000');assert.equal(money.raw('721.267,52'),'721267.52');assert.equal(money.raw(''),'');assert.equal(money.format(721267.52),'721.267,52');assert.equal(money.format(null),'');
console.log('OK: COP parsing, formatting, blanks, bounds and decimal roundtrips');
