(()=>{'use strict';
 const el=id=>document.getElementById(id),money=v=>v==null?'Sin datos':Number(v).toLocaleString('es-CO',{maximumFractionDigits:2}),pct=v=>v==null?'Sin datos':Number(v).toLocaleString('es-CO',{maximumFractionDigits:4}),months=['Ene','Feb','Mar','Abr','May','Jun','Jul','Ago','Sep','Oct','Nov','Dic'];
 let data=null,charts=[];
 const cell=v=>{const n=document.createElement('td');n.textContent=v;return n;},row=(parent,values)=>{const r=document.createElement('tr');values.forEach(v=>r.append(cell(v)));parent.append(r);};
 function table(id,headers,rows){const host=el(id);host.replaceChildren();const t=document.createElement('table');t.className='table table-sm';const head=document.createElement('thead'),body=document.createElement('tbody');row(head,headers);rows.forEach(r=>row(body,r));t.append(head,body);host.append(t);}
 function chart(id,type,labels,datasets,percent=false){if(typeof Chart==='undefined')return;charts.push(new Chart(el(id),{type,data:{labels,datasets},options:{responsive:true,maintainAspectRatio:false,animation:false,spanGaps:false,interaction:{mode:'index',intersect:false},plugins:{tooltip:{callbacks:{label:c=>`${c.dataset.label}: ${money(c.raw)}${percent?' %':' COP'}`}}},scales:{y:{ticks:{callback:v=>percent?`${pct(v)} %`:`${money(v/1e6)} M`}}}}}));}
 function render(){if(!data||el('billing-diagnostics').hidden)return;charts.forEach(c=>c.destroy());charts=[];
  const series=data.series,years=Object.entries(data.years),out=data.outliers,colors=['#214f7b','#7c3aed','#008579','#a7417d','#2563eb'];
  const real=series.filter(s=>s.value!=null&&s.kind==='real').length,estimated=series.filter(s=>s.value!=null&&s.kind!=='real');
  el('billing-diagnostic-coverage').textContent=`${real} meses reales · ${estimated.length} estimados${estimated.length?' ('+estimated.map(s=>s.date).join(', ')+')':''} · ${series.length-real-estimated.length} sin datos.`;
  const marked=new Set(out.candidates.map(s=>s.date));
  chart('billing-trend-chart','line',series.map(s=>s.date),[
   {label:'Facturación real',data:series.map(s=>s.kind==='real'?s.value:null),borderColor:'#214f7b',pointRadius:series.map(s=>marked.has(s.date)?6:2),pointBackgroundColor:series.map(s=>marked.has(s.date)?'#b00020':'#214f7b'),borderWidth:2},
   {label:'Estimado (no real)',data:series.map((s,i)=>s.kind!=='real'?s.value:(series[i+1]?.kind!=='real'&&series[i+1]?.value!=null?s.value:null)),borderColor:'#d97706',backgroundColor:'#d97706',borderDash:[6,4],pointStyle:'triangle',pointRadius:series.map(s=>s.kind!=='real'?6:0),borderWidth:2},
   {label:'Promedio móvil de 12 reales',data:series.map(s=>s.moving_average_12),borderColor:'#7c3aed',pointRadius:0,borderWidth:2}]);
  const tbody=el('billing-trend-values');tbody.replaceChildren();series.forEach(s=>row(tbody,[s.date,money(s.value),s.value==null?'Sin datos':s.kind==='real'?'Real':'Estimado',money(s.moving_average_12==null?null:s.moving_average_12*12),money(s.moving_average_12)]));
  const share=el('billing-seasonal-measure').value==='share';
  chart('billing-seasonal-chart','line',months,years.map(([year,y],i)=>({label:year+(y.estimated_months?' · provisional':''),data:Object.values(share?y.shares_pct:y.values),borderColor:colors[i],backgroundColor:colors[i],borderWidth:2,pointStyle:Object.values(y.kinds).map(k=>k==='real'?'circle':'triangle'),pointRadius:Object.values(y.kinds).map(k=>k==='real'?3:7),segment:{borderDash:ctx=>y.kinds[ctx.p1DataIndex+1]!=='real'||y.kinds[ctx.p0DataIndex+1]!=='real'?[6,4]:undefined,borderColor:ctx=>y.kinds[ctx.p1DataIndex+1]!=='real'?'#d97706':colors[i]}})),share);
  table('billing-seasonal-values',['Mes',...years.map(([year,y])=>year+(y.estimated_months?' · provisional':''))],months.map((m,i)=>[m,...years.map(([,y])=>`${pct(y.shares_pct[i+1])}${y.shares_pct[i+1]!=null?' %':''}${y.kinds[i+1]!=='real'&&y.values[i+1]!=null?' · estimado':''}`)]));
  chart('billing-annual-chart','bar',years.map(([year,y])=>year+(y.estimated_months?' · provisional':y.total==null?' · incompleto':'')),[{label:'Total anual · COP',data:years.map(([,y])=>y.total),backgroundColor:years.map(([,y])=>y.estimated_months?'#d97706':'#214f7b')}]);
  table('billing-annual-values',['Año','Reales','Estimados','Total anual · COP'],years.map(([year,y])=>[year,y.real_months,y.estimated_months,money(y.total)+(y.estimated_months?' · provisional':'')]));
  el('billing-outlier-summary').textContent=out.status==='available'?`${out.candidates.length} variaciones para revisar entre ${out.pair_count} pares reales. Ninguna observación excluida.`:out.status==='insufficient_pairs'?'No hay 24 pares reales positivos para aplicar este diagnóstico.':'La dispersión es nula o demasiado pequeña para aplicar este diagnóstico; no se asignan puntuaciones.';
  el('billing-outlier-calculation').textContent=`Pares: ${out.pair_count}. Mediana de g: ${pct(out.median_log_growth)}. MAD: ${pct(out.mad)}. Umbral: |Z| > ${out.threshold}.`;
  const candidates=el('billing-outlier-values');candidates.replaceChildren();out.candidates.forEach(p=>row(candidates,[p.date,money(p.value),p.previous_date,money(p.previous),pct(p.growth_pct),pct(p.modified_z)]));if(!out.candidates.length)row(candidates,['Sin señales calculadas con este criterio.','','','','','']);
 }
 document.addEventListener('billing:diagnostic-data',e=>{data=e.detail;render();});document.addEventListener('billing:diagnostic-tab',()=>requestAnimationFrame(render));
 el('billing-seasonal-measure')?.addEventListener('change',render);
 el('billing-diagnostic-academy')?.addEventListener('click',()=>{el('billing-tab-academy').click();const lesson=el('billing-academy-diagnostics');lesson.open=true;lesson.scrollIntoView({behavior:'smooth',block:'start'});});
})();
