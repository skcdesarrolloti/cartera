(function(root){
 'use strict';
 const dateMatch=(date,year,month)=>typeof date==='string'&&/^\d{4}-\d{2}-\d{2}$/.test(date)&&date.startsWith(`${year}-`)&&(!month||Number(date.slice(5,7))===Number(month));
 const sum=(rows,key)=>rows.reduce((a,r)=>a+(Number.isFinite(r[key])?r[key]:0),0);
 function build(snapshot,year,month){
  if(!snapshot||snapshot.schema!==1||snapshot.year!==year||!Array.isArray(snapshot.movements)||!Array.isArray(snapshot.endings)||snapshot.movements.length>50000||snapshot.endings.length>50000)throw Error('La respuesta del origen no corresponde al año consultado.');
  const unique=(rows,key)=>{const seen=new Set();return rows.filter(r=>{if(!r||typeof r!=='object'||r[key]==null)return false;const id=String(r[key]);if(seen.has(id))return false;seen.add(id);return true;});};
  const rows=unique(snapshot.movements,'id');
  const entries=rows.filter(r=>dateMatch(r.ingreso,year,month));
  const exits=rows.filter(r=>r.estado==='recibido'&&dateMatch(r.egreso,year,month));
  const endings=unique(snapshot.endings,'contract_pk').filter(r=>dateMatch(r.fin_contrato,year,month));
  const months=Array.from({length:12},(_,i)=>{const incoming=entries.filter(r=>Number(r.ingreso.slice(5,7))===i+1),outgoing=exits.filter(r=>Number(r.egreso.slice(5,7))===i+1);return {month:i+1,entries:incoming.length,exits:outgoing.length,net:incoming.length-outgoing.length,entryCanon:sum(incoming,'canon'),exitCanon:sum(outgoing,'canon'),netCanon:sum(incoming,'canon')-sum(outgoing,'canon')};}).filter(r=>!month||r.month===Number(month));
  const registered=endings.filter(r=>Number.isFinite(r.probability)&&Number.isFinite(r.canon));
  return {entries,exits,endings,months,entryCanon:sum(entries,'canon'),exitCanon:sum(exits,'canon'),net:entries.length-exits.length,netCanon:sum(entries,'canon')-sum(exits,'canon'),unknownDates:rows.filter(r=>!r.ingreso).length,registered:registered.length,endingCanon:sum(endings,'canon'),weighted:sum(registered,'weighted_value'),employees:snapshot.employees||{}};
 }
 const api={build};if(typeof module==='object'&&module.exports)module.exports=api;else root.BusinessMirrorModel=api;
})(typeof window==='object'?window:globalThis);
