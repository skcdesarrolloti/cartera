<?php
$dcPath=dirname(__DIR__,3).'/Data/';
$dcRows=json_decode(file_get_contents($dcPath.'descartes-2026-12-30.json'),true,512,JSON_THROW_ON_ERROR);
$dcPP=json_decode(file_get_contents($dcPath.'proppit-2026-12-30.json'),true,512,JSON_THROW_ON_ERROR);
foreach($dcRows as $dcLine=>$unusedDC)$dcRows[$dcLine][]=$dcPP[$dcLine];
?>
 const archive=<?= json_encode($dcRows,JSON_HEX_TAG|JSON_THROW_ON_ERROR) ?>;
 const person=get('person'),live=get('live'),cut=get('cut'),partial=get('partial'),grid=get('grid');
 const green=get('goal=green'),amber=get('goal=amber'),rate=get('goal=rate');
 const labels='Ene Feb Mar Abr May Jun Jul Ago Sep Oct Nov Dic'.split(' ');
 let months=[],partialIndex=-1,serial=0;
 const observed=()=>month.value.slice(0,4);
 const validBands=()=>green.validity.valid&&amber.validity.valid&&green.valueAsNumber>amber.valueAsNumber;
 const percent=n=>n.toFixed(1).replace('.',',')+' %';
 function resetMatrix(online=false){
  serial++;
  months=[];grid.replaceChildren();person.replaceChildren(new Option('Todos',''));
  get('caption').textContent='';get('consistency').textContent='Sin evaluar';
  const stored=observed()==='2026'&&!online;
  cut.hidden=stored||observed()!=='2026';live.disabled=online||!month.validity.valid;
  partialIndex=stored?11:observed()===month.max.slice(0,4)?Number(month.max.slice(5))-1:-1;
  partial.disabled=partialIndex<0;
  get('origin').textContent=stored?'Llamadas · corte al 30/12/2026 · diciembre parcial.'+(portal.value==='0'?' Finca Raíz pendiente de conciliación. El detalle supera al contador en '+(op.value==='venta'?'1 descarte.':'2 descartes.'):''):'Seleccione «Consultar año en línea» para cargar el detalle mensual.';
  if(!stored)return;
  months=labels.map(()=>({calls:0,discard:0,people:[]}));
  for(const [name,rows] of archive[op.value][portal.value])for(const [m,calls,discard] of rows){
   const group=months[m-1];
   group.calls+=calls;group.discard+=discard;group.people.push({name,calls,discard});
  }
 }
 function renderMatrix(){
  grid.replaceChildren();get('consistency').textContent='Sin evaluar';
  if(!current)return;
  const caption=get('caption');
  if(!validBands()||!rate.validity.valid){caption.textContent='Revise el límite de descarte y los umbrales. El verde debe superar al amarillo.';return}
  caption.textContent=[op.selectedOptions[0].text,portal.selectedOptions[0].text,observed(),'Meta '+year.value+' · máximo '+rate.value+' % de descartes','Constancia desde '+green.value+' % en verde y '+amber.value+' % en amarillo'].join(' · ');
  if(!months.length)return;
  const names=new Set(months.flatMap(m=>m?.people?.map(p=>p.name)||[]));
  const previous=person.value;
  person.replaceChildren(new Option('Todos',''));
  for(const name of [...names].sort((a,b)=>a.localeCompare(b,'es')))person.add(new Option(name,name));
  if(names.has(previous))person.value=previous;
  const table=document.createElement('table');
  const head=table.createTHead().insertRow(),body=table.createTBody();
  function heading(row,text,scope){
   const th=document.createElement('th');th.scope=scope;th.textContent=text;row.append(th);
  }
  const end=Number(month.value.slice(5))-1;
  const indices=labels.map((_,i)=>i).filter(i=>i<=end&&(partial.checked||i!==partialIndex));
  const gap=(d,n)=>{
   const delta=100*d/n-rate.valueAsNumber;
   return '\n'+(Math.abs(delta)<1e-8?'En límite':(delta>0?'Exceso ':'Margen ')+Math.abs(delta).toFixed(2).replace('.',',')+' pp');
  };
  for(const title of ['Responsable','Constancia','Acum. a '+(labels[indices.filter(i=>i!==partialIndex).at(-1)]||'corte'),...indices.map(i=>labels[i]+(i===partialIndex?'*':''))])heading(head,title,'col');
  const detail=(d,n)=>n?d+'/'+n+'\n'+percent(100*d/n):'—';
  for(const name of [null,...person.value?[person.value]:names]){
   const row=body.insertRow();heading(row,name??'Total portal','row');
   const score=row.insertCell(),sum=row.insertCell();
   let eligible=0,passed=0,n=0,d=0,known=0;
   for(const i of indices){
    const m=months[i],cell=row.insertCell();
    cell.textContent='S/D';
    if(!Number.isFinite(m?.discard))continue;
    if(name!==null&&m.calls&&!m.people?.length)continue;
    const value=name===null?m:m.people?.find(p=>p.name===name)??{calls:0,discard:0};
    if(!Number.isFinite(value.discard))continue;
    if(i!==partialIndex){known++;n+=value.calls;d+=value.discard;}
    cell.textContent=detail(value.discard,value.calls);
    if(i===partialIndex){cell.textContent+=' · parcial';continue;}
    if(value.calls<10)continue;
    cell.textContent+=gap(value.discard,value.calls);
    eligible++;
    const ok=value.discard*10000<=value.calls*Math.round(rate.valueAsNumber*100);
    if(ok)passed++;
    cell.dataset.tone=ok?'g':'r';cell.textContent=(ok?'✓ ':'↑ ')+cell.textContent;
   }
   const complete=known===indices.filter(i=>i!==partialIndex).length;
   sum.textContent=known?detail(d,n)+(!complete?'\nParcial · '+known+' meses':''):'S/D';
   if(complete&&n>=10&&Number.isFinite(rate.valueAsNumber)){
    const pass=d*10000<=n*Math.round(rate.valueAsNumber*100);
    sum.dataset.tone=pass?'g':'r';
    sum.textContent+=(pass?'\nCumple':'\nRevisar')+gap(d,n);
   }
   score.textContent='Sin base';
   if(eligible){
    const result=100*passed/eligible;
    const tone=result>=green.valueAsNumber?'g':result>=amber.valueAsNumber?'a':'r';
    score.dataset.tone=tone;
    score.textContent=percent(result)+'\n'+passed+'/'+eligible+' · '+({g:'Cumple',a:'Alerta',r:'Revisar'})[tone];
   }
   if(name===null)get('consistency').textContent='Portal '+observed()+' · '+score.textContent.replace('\n',' · ');
  }
  grid.append(table);
 }
 person.onchange=partial.onchange=renderMatrix;
 cut.onclick=()=>{resetMatrix();renderMatrix()};
 live.onclick=async()=>{
  resetMatrix(true);
  const id=serial,count=partialIndex<0?12:partialIndex+1;
  const out=get('origin');
  const bar=document.createElement('progress');bar.max=count;bar.setAttribute('aria-label','Meses consultados')
  for(let i=1;i<=count;i++){
   out.textContent='Consultando Reportes · '+i+' de '+count;
   bar.value=i-1;out.append(' ',bar);
   let value=null;
   try{
    const r=await (window.marketFetch || fetch)(url('month',i),{cache:'no-store',signal:AbortSignal.timeout(30000)});
    if(r.ok)value=await r.json();
   }catch{}
   if(id!==serial)return;
   months.push(value);
  }
  const valid=months.filter(m=>Number.isFinite(m?.discard));
  out.textContent='Reportes · '+valid.length+' de '+count+' meses con total conciliado. '+valid.filter(m=>m.calls&&!m.people?.length).length+' meses con solicitudes sin desglose conciliado.';
  live.disabled=false;renderMatrix();
 };
