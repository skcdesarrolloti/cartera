// Extensiones de la tabla de caracterización. La auditoría conserva sus filtros propios.
{
 const [line,year,from,to]=<?= $jsonPivot([$line,$year,$m?:1,$m?:$cut]) ?>;
 const names={arriendo:'Arriendos',venta:'Ventas'};
 const other=line==='venta'?'arriendo':'venta';
 const status=el('status'),r2=el('row2'),c2=el('col2');
 const dims=[...row.options].map(o=>o.value);
 for(const axis of [r2,c2]){
   axis.add(new Option('Ninguna',''));
   for(const o of row.options)axis.add(new Option(o.text,o.value));
 }
 extra=()=>[r2.value,c2.value].filter(Boolean);
 group=(d,k)=>{
   const second=k===row.value?r2.value:c2.value;
   return [k,second].filter(Boolean).map(key=>d[key][0]==='—'?'Sin dato':d[key][0]).join(' / ');
 };
 const prepare=(items,op,y,pending)=>items.map(item=>{
   const d={...item,business:[names[op],'computed'],period:[String(y),'computed'],classification:[levels[item.level],'computed']};
   for(const k of Object.keys(pending||{}))if(d[k]?.[1]==='missing')d[k]=['Pendiente API','missing'];
   if(!d.districts.length)d.districts=['__none'];
   if(d.budget[1]!=='missing')d.budget=[(op==='venta'?'Compra · ':'Canon mensual · ')+d.budget[0],d.budget[1]];
   for(const k of dims)if(!d[k])d[k]=['—','missing'];
   return d;
 });
 const initial=prepare(data,line,year,<?= $jsonPivot($search["quality21"]["pending"]??[]) ?>);
 data=initial;
 const areas=[...zone.options].filter(o=>o.value).map(o=>[o.value,o.text]);
 const multi=[zone,...filters], boxes=new Map();
 const tokens=(d,k)=>k==='type'?d[k][0].split(' o '):d[k][0].split(' / ');
 const chosen=new Map();
 selectedValues=f=>chosen.get(f)||[f.value].filter(Boolean);
 matches=(d,f)=>tokens(d,f.dataset.filter).some(v=>chosen.get(f).includes(v));
 function sync(f){
   const box=boxes.get(f),values=[...box.querySelectorAll('input:checked')].map(o=>o.value);
   chosen.set(f,values);
   for(const o of f.options)o.selected=values.includes(o.value);
   box.querySelector('summary').textContent=box.dataset.title+' · '+(values.length||'Todos');
 }
 for(const f of multi){
   const label=f.parentNode;
   const box=document.createElement('details');
   box.style.cssText='flex:1 1 185px;min-width:155px;padding:6px;background:#f2f7fa;border-radius:6px';
   box.dataset.title=label.firstChild.textContent.trim();
   box.append(document.createElement('summary'),document.createElement('div'));
   box.lastChild.style.cssText='max-height:190px;overflow:auto;padding-top:8px';
   boxes.set(f,box);
   label.after(box);label.hidden=true;f.multiple=true;
   box.addEventListener('change',()=>sync(f));
 }
 function choices(more=[],reset=false){
   for(const f of multi){
     const values=reset?[]:chosen.get(f)||[];
     const list=f===zone?[...new Map([...areas,...more])]:[...new Set(data.flatMap(d=>tokens(d,f.dataset.filter)))].map(v=>[v,v==='—'?'Sin dato':v]);
     const body=boxes.get(f).lastChild;
     f.replaceChildren();body.replaceChildren();
     for(const [v,name] of list.sort((a,b)=>compare(a[1],b[1]))){
       f.add(new Option(name,v));
       const lab=document.createElement('label'),input=document.createElement('input');
       lab.style.cssText='display:block;padding:3px;cursor:pointer';
       input.type='checkbox';input.style.width='auto';input.value=v;input.checked=values.includes(v);
       lab.append(input,' '+name);body.append(lab);
     }
     sync(f);
   }
 }
 choices();
 el('quick').onchange=()=>{
   if(el('quick').value){
     [row.value,col.value]=el('quick').value.split(',');
     r2.value=c2.value='';
   }
 };
 const storeKey='skc.21.axes.v1.'+line;
 const controls=[row,col,r2,c2,mode,level,source];
 el('save').onclick=()=>{
   try{
     localStorage.setItem(storeKey,JSON.stringify({axes:controls.map(f=>f.value),values:multi.map(f=>chosen.get(f))}));
     status.textContent='Consulta guardada para '+names[line]+'. Las comparaciones se cargan aparte.';
   }catch{status.textContent='Este navegador no permite guardar la consulta.'}
 };
 el('restore').onclick=()=>{
   try{
     const saved=JSON.parse(localStorage.getItem(storeKey));
     if(!saved){status.textContent='Aún no hay una consulta guardada para esta línea.';return}
     if(multi.some((f,i)=>saved.values[i].some(v=>![...f.options].some(o=>o.value===v)))){
       status.textContent='El período o la línea no contiene todos los valores guardados. Conservamos los filtros actuales.';return;
     }
     controls.forEach((f,i)=>f.value=saved.axes[i]);
     multi.forEach((f,i)=>{
       for(const o of boxes.get(f).querySelectorAll('input'))o.checked=saved.values[i].includes(o.value);
       sync(f);
     });
     update();status.textContent='Consulta recuperada.';
   }catch{status.textContent='No se pudo recuperar la consulta.'}
 };
 let generation=0;
 const busy=v=>{el('other').disabled=el('compare').disabled=el('year').disabled=v};
 resetExtra=()=>{
   ++generation;busy(false);data=initial;choices([],true);
   for(const box of boxes.values())box.open=false;
   status.textContent='';el('year').value=year-1;
 };
 async function compareWith(op,y){
   if(data.length>initial.length&&multi.some(f=>chosen.get(f).length)){
     status.textContent='Pulsa Restablecer antes de cambiar de comparación para evitar que se pierdan filtros.';
     return;
   }
   const seq=++generation;
   busy(true);
   const title=names[op]+' '+y;
   status.textContent='Consultando '+title+'…';
   const url=new URL(location.pathname,location.origin);
   url.search=new URLSearchParams({view:'markets',focus:'demand',summary21:1,pivot21:1,year,month:0,line:op,historyYear:y,from21:from,to21:to,consulta:Date.now()});
   try{
     for(let step=0;step<19;step++){
       const res=await (window.marketFetch || fetch)(url,{cache:'no-store'});
       if(!res.ok)break;
       const body=await res.json();
       if(seq!==generation)return;
       if(body.step)continue;
       if(!body.crosses?.length||body.crosses.reduce((n,d)=>n+d.count,0)!==body.summary.counts[0])break;

       data=initial.concat(prepare(body.crosses,op,y,body.quality?.pending));choices(body.districts);
       status.textContent='Comparación de '+names[line]+' '+year+' con '+title+ ' · '+<?= $jsonPivot($range) ?>+'. Revisa los filtros activos.'+(body.summary.coverage?'':' Cobertura de anuncios parcial.');
       render();return;
     }
   }catch{}
   finally{if(seq===generation)busy(false)}
   if(seq===generation)status.textContent='Sin base verificable para '+title+'. Se conserva la consulta anterior.';
 }
 el('compare').onclick=()=>{if(el('year').reportValidity()&&el('year').value)compareWith(line,+el('year').value)};
 el('other').onclick=()=>compareWith(other,year);
}
