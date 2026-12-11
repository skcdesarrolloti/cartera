/* Display Colombian COP amounts; send plain decimal numbers to the server. */
((root)=>{'use strict';
const formatter=new Intl.NumberFormat('es-CO',{minimumFractionDigits:2,maximumFractionDigits:2});
function parse(value){
 let s=String(value??'').trim().replace(/\bCOP\b/gi,'').replace(/[$\s\u00a0]/g,'');if(s==='')return null;
 if(s.includes(',')&&s.includes('.')){
  if(s.lastIndexOf(',')>s.lastIndexOf('.')&&/^\d{1,3}(\.\d{3})*,\d{1,2}$/.test(s))s=s.replace(/\./g,'').replace(',','.');
  else if(s.lastIndexOf('.')>s.lastIndexOf(',')&&/^\d{1,3}(,\d{3})*\.\d{1,2}$/.test(s))s=s.replace(/,/g,'');
  else return NaN;
 }else if(s.includes(',')){if(!/^\d+,\d{1,2}$/.test(s))return NaN;s=s.replace(',','.');}
 else if(s.includes('.')){if(/^\d{1,3}(\.\d{3})+$/.test(s))s=s.replace(/\./g,'');else if(!/^\d+\.\d{1,2}$/.test(s))return NaN;}
 else if(!/^\d+$/.test(s))return NaN;
 const n=Number(s);return Number.isFinite(n)&&n>=0&&n<=1e13?n:NaN;
}
function format(n){return n===null||n===undefined?'':formatter.format(n);}
function raw(value){const n=parse(value);return n===null?'':Number.isFinite(n)?String(n):String(value);}
const api={parse,format,raw};if(typeof module!=='undefined'&&module.exports)module.exports=api;else root.InterestMoney=api;
})(globalThis);
