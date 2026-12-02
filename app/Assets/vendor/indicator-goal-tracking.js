/* Consulta del avance: no contiene formularios, peticiones POST ni guardado. */
(function(root,factory){if(typeof module==='object'&&module.exports)module.exports=factory(require('./indicator-goals.js'));else{const api=factory(root.IndicatorGoals);root.IndicatorGoalTracking=api.mount(document);}})(typeof window!=='undefined'?window:globalThis,function(goals){
'use strict';const finite=Number.isFinite;
function tracking(entry,versions,year,month){
 const scoped=versions.filter(v=>v.plan.code===entry.code),points=[];
 for(let m=1;m<=12;m++){const key=year+'-'+String(m).padStart(2,'0'),p=goals.versionAt(scoped,key)?.plan;
  const compatible=p&&p.unit===entry.unit&&p.formula===entry.formula;const target=compatible?goals.targetAt(p,key):null;const value=m<=month?(entry.actuals[key]??null):null;
  points.push({month:key,value,target,lower:target?.value??target?.lower??null,upper:target?.upper??null,status:p&&!compatible?'Definición distinta: revisar en Configuración':goals.evaluate(value,target,p)});
 }
 let referenceStatus='Sin compromiso mensual';if(entry.partial_return)referenceStatus='Retorno parcial: revisar si la referencia es anual';else if(finite(entry.reference)&&finite(entry.value)&&['higher_is_better','lower_is_better'].includes(entry.direction)){const meets=entry.direction==='higher_is_better'?entry.value>=entry.reference:entry.value<=entry.reference;referenceStatus=meets?'Alcanza la referencia existente al corte':'Aún no alcanza la referencia existente al corte';}
 return {points,versions:scoped,current:points[month-1],referenceStatus};
}
function annual(entry,versions,year,month){
 const end=year+'-12',scoped=versions.filter(v=>v.plan.code===entry.code),plan=goals.versionAt(scoped,end)?.plan;
 const compatible=plan&&plan.unit===entry.unit&&plan.formula===entry.formula;
 const committed=compatible?goals.targetAt(plan,end):null;
 const type=committed?(plan.direction==='maintain'?'range':plan.direction==='decrease'?'max':'min'):(entry.goal_reading?.type||'review');
 const referenceAllowed=!plan&&finite(entry.reference)&&['min','max'].includes(type);
 const target=committed||(referenceAllowed?{value:entry.reference}:null);
 const source=committed?'Plan guardado para diciembre':plan?'Sin objetivo compatible para diciembre':referenceAllowed?'Referencia para cierre, sin plan anual guardado: '+(entry.reference_source||'Referencia existente'):'Sin objetivo definido';
 const distance=v=>!finite(v)||!target?null:type==='range'?Math.max(target.lower-v,v-target.upper,0):type==='max'?Math.max(v-target.value,0):type==='min'?Math.max(target.value-v,0):null;
 const key=year+'-'+String(month).padStart(2,'0'),before=goals.addMonth(key,-1),gap=distance(entry.value),previousGap=distance(entry.actuals?.[before]);
 let approach='Sin base mensual para comparar la brecha';
 const partial=(!!entry.partial_return||(!entry.stock_only&&String(entry.unit).toLowerCase()==='cop'))&&month<12;
 if(partial)approach=entry.partial_return?'Retorno parcial: necesita hitos comparables; no se califica el ritmo contra una meta anual':'Acumulado parcial: requiere hitos del mismo corte; crecer por acumular meses no demuestra mejor ritmo';
 else if(finite(gap)&&finite(previousGap))approach=Math.abs(gap-previousGap)<1e-8?'Brecha estable':gap<previousGap?'Se acerca al objetivo':'Se aleja del objetivo';
 return {type,target,source,gap,approach,priorDecember:entry.actuals?.[(year-1)+'-12']??null,current:entry.value,committed:!!committed,partial};
}
function summary(entry,versions,year,month){
 const finite=Number.isFinite,key=year+'-'+String(month).padStart(2,'0');
 const p=goals.versionAt(versions.filter(v=>v.plan.code===entry.code),key)?.plan;
 const compatible=p&&p.unit===entry.unit&&p.formula===entry.formula;
 let target=compatible?goals.targetAt(p,key):null;
 const type=target?(p.direction==='maintain'?'range':p.direction==='decrease'?'max':'min'):(entry.goal_reading?.type||'review');
 const partial=!target&&month<12&&(entry.partial_return||(!entry.stock_only&&String(entry.unit).toLowerCase()==='cop'));
 if(!p&&finite(entry.reference))target={value:entry.reference};
 const tolerance=compatible&&target?(finite(p.tolerance)&&p.tolerance>=0?p.tolerance:null):target&&finite(entry.reference_tolerance_pct)&&entry.reference_tolerance_pct>=0?Math.abs(target.value)*entry.reference_tolerance_pct/100:null;
 const fmt=v=>finite(v)?new Intl.NumberFormat('es-CO',{maximumFractionDigits:4}).format(v):'Sin dato';
 const unit=entry.unit==='%'?'pp':entry.unit;
 const source=p?'Plan del perfil consultado':entry.reference_source||'Referencia existente';
 const targetLabel=!target?'Sin meta comparable':type==='review'?'Referencia '+fmt(target.value)+' (sentido por confirmar)':type==='range'?'Rango '+fmt(target.lower)+' a '+fmt(target.upper):type==='max'?'Máximo '+fmt(target.value):'Mínimo '+fmt(target.value);
 const distance=v=>!target||!finite(v)||type==='review'?null:type==='range'?Math.max(target.lower-v,v-target.upper,0):type==='max'?Math.max(v-target.value,0):Math.max(target.value-v,0);
 const gap=distance(entry.value),meets=gap!==null?gap<=1e-10:null;
 const buffer=meets?(type==='range'?Math.min(entry.value-target.lower,target.upper-entry.value):type==='max'?target.value-entry.value:entry.value-target.value):null;
 const prev=entry.stock_only?goals.addMonth(key,-1):(year-1)+'-'+String(month).padStart(2,'0'),old=entry.actuals?.[prev];
 let movement='unknown',trend='Sin base comparable en '+prev+'. No se inventa tendencia.';
 if(finite(old)&&finite(entry.value)&&['min','max','range'].includes(type)){
  const change=entry.value-old,eps=1e-8*Math.max(1,Math.abs(entry.value),Math.abs(old));
  const signed=type==='range'&&target?distance(old)-distance(entry.value):type==='max'?-change:change;
  movement=Math.abs(signed)<=eps?'stable':signed>0?'improving':'worsening';
  trend=(movement==='improving'?'Mejora':movement==='worsening'?'Empeora':'Estable')+' frente a '+prev+': '+fmt(old)+' → '+fmt(entry.value)+' '+entry.unit+'. Cambio '+(change>0?'+':'')+fmt(change)+' '+unit+'.';
 }
 let headline='Sin meta comparable',tone='secondary',state=partial?'Corte parcial: requiere hito comparable, no una meta anual sin adaptar.':p&&!target?'El plan no tiene hito compatible en este corte.':'Define o revisa la meta en Configuración.';
 if(!finite(entry.value)){state='Falta el resultado real del corte; no se sustituye por cero.';headline='Sin dato real';}
 else if(meets!==null){
  state=meets?(finite(tolerance)&&tolerance>0?(buffer>tolerance?'Cumple con holgura':'Cumple con margen reducido'):'Cumple'):finite(tolerance)?(gap<=tolerance?'Cerca de la meta · en alerta':'Fuera del margen de alerta'):'Fuera del objetivo';
  headline=meets?(movement==='worsening'?'Cumple, pero empeora':movement==='improving'?'Cumple y mejora':'Cumple'):(movement==='improving'?'No cumple, pero mejora':movement==='worsening'?'No cumple y empeora':state);
  tone=meets?(movement==='worsening'?'warning':'success'):movement==='improving'?'warning':finite(tolerance)&&gap>tolerance?'danger':movement==='worsening'?'danger':'warning';
 }
 if(partial&&target&&finite(entry.value)){headline=meets?'Referencia anual alcanzada al corte':'Avance hacia la meta anual';tone='info';state='Meta anual visible. El avance es provisional: falta un hito mensual comparable y el cierre definitivo.';}
 if(target&&type==='review'&&finite(entry.value)){headline='Meta existente: confirmar criterio';tone='warning';state='La referencia numérica existe. Define mínimo, máximo o rango según los plazos y la fórmula; no se inventa una dirección.';}
 const referencePercent=target&&['min','max'].includes(type)&&finite(entry.value)&&target.value>0&&entry.value>=0?(type==='max'?(entry.value>0?target.value/entry.value*100:null):entry.value/target.value*100):null;
 const conflict=!!(target&&compatible&&((p.direction==='increase'&&entry.goal_reading?.type==='max')||(p.direction==='decrease'&&entry.goal_reading?.type==='min')));
 if(conflict){headline='Revisar la direcci\u00f3n del plan';tone='warning';state='El plan guardado contradice la orientaci\u00f3n financiera. Se conserva sin cambios.';trend='Lectura respecto al plan guardado, no confirmaci\u00f3n de mejora financiera: '+trend;}
 const distanceText=gap===null?'Sin base para calcular distancia.':meets?'Margen favorable: '+fmt(buffer)+' '+unit+'. No hace falta igualar el límite.':'Faltan '+fmt(gap)+' '+unit+' para cumplir.';
 const toleranceText=finite(tolerance)?'Margen de alerta guardado: '+fmt(tolerance)+' '+unit+'.':'Sin tolerancia guardada: se informa la distancia exacta, sin calificar cerca o lejos.';
 const action=(entry.goal_reading?.actions||'Revisa la fórmula y sus fuentes antes de decidir.')+(meets&&movement==='worsening'?' Aunque cumple, investiga el deterioro para no consumir el margen.':!meets&&movement==='improving'?' Mantén y verifica las acciones: todavía falta cerrar la brecha.':'');
 if(entry.validation_pending)return {headline:'Facturación por conciliar',tone:'secondary',state:entry.validation_reason||'Confirmar que Facturación Arrendatarios corresponda a los contratos y conceptos de la 13802001.',type,targetLabel,source,gap:null,buffer:null,tolerance,meets:null,movement:'unknown',trend:'Serie de referencia: no se califica mejora o deterioro hasta conciliar la facturación.',distanceText:'No se calcula distancia ni cumplimiento con una base pendiente.',toleranceText:'La meta guardada se conserva.',action:'Conciliar por contrato la facturación operativa con la cartera de arrendatarios. No usar ingresos propios como sustituto. Los seguros se analizan aparte en caja.',referencePercent:null,partial:false};
 return {headline,tone,state,type,targetLabel,source,gap,buffer,tolerance,meets,movement,trend,distanceText,toleranceText,action,referencePercent,partial};
}
function mount(doc){
 const node=doc.getElementById('indicator-goals-tracking-data');if(!node)return {render(){}};
 const data=JSON.parse(node.textContent),status=doc.getElementById('indicator-goal-status'),table=doc.getElementById('indicator-goal-tracking-table'),history=doc.getElementById('indicator-goal-tracking-history'),link=doc.getElementById('indicator-goal-config-link');let promise,selected='',activeChart;
 const esc=s=>String(s??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));const fmt=v=>finite(v)?new Intl.NumberFormat('es-CO',{maximumFractionDigits:4}).format(v):'Sin dato';
 async function render(code,chart,yearlyChart){
  selected=code;activeChart=chart;const entry=data.catalog[code];if(!entry){status.textContent='No hay seguimiento homologado para este indicador.';return;}
  const targetUrl=new URL(link.href);targetUrl.searchParams.set('codigo',code);link.href=targetUrl.href;status.textContent='Resultado: '+fmt(entry.value)+' '+entry.unit+'. Consultando objetivo guardado…';
  try{
   if(!promise){const endpoint=new URL(data.endpoint,location.href);endpoint.searchParams.set('metas_api','1');endpoint.searchParams.set('area_id',data.area);endpoint.searchParams.set('income_profile',data.profile);promise=fetch(endpoint,{credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json'}}).then(async response=>{const body=await response.json();if(!response.ok)throw Error(body.error||'No se pudo consultar el objetivo.');return body.versions||[];});}
   const versions=await promise;if(code!==selected||chart!==activeChart)return;const result=tracking(entry,versions,data.year,data.month);const point=result.current;
   const target=point.target;const goal=target?(target.value===undefined?fmt(target.lower)+' – '+fmt(target.upper):fmt(target.value)):(finite(entry.reference)?fmt(entry.reference)+' (referencia existente)':'Sin objetivo definido');
   status.textContent='Resultado al corte: '+fmt(entry.value)+' '+entry.unit+' · Objetivo: '+goal+' '+entry.unit+' · '+(point.status.startsWith('Definición distinta')?point.status:(target?point.status:result.referenceStatus))+'.'+(!target?' La referencia existente se conserva; no se inventa una ruta mensual. Ajusta el objetivo en Configuración.':'');
   const diagnosis=summary(entry,versions,data.year,data.month),cards=doc.getElementById('indicator-how-going-cards');
   if(cards){
    const card=(title,body)=>'<div class="col-md-6 col-xl-3"><div class="border rounded p-3 h-100"><div class="fw-semibold mb-2">'+esc(title)+'</div>'+body+'</div></div>';
    cards.innerHTML='<div class="alert alert-'+diagnosis.tone+' fw-semibold">'+esc(diagnosis.headline)+'</div><div class="row g-3">'+
     card('Situación actual','<strong>'+esc(diagnosis.state)+'</strong><div>Real: '+fmt(entry.value)+' '+esc(entry.unit)+'</div><div>'+esc(diagnosis.targetLabel)+' '+esc(entry.unit)+'</div><small>'+esc(diagnosis.source)+'</small>')+
     card('Distancia y margen','<div>'+esc(diagnosis.distanceText)+'</div>'+ (diagnosis.referencePercent===null?'':'<div>'+fmt(diagnosis.referencePercent)+' % '+(diagnosis.partial?'de avance aritmético frente a la referencia anual':'de índice orientado frente a la meta')+'</div>')+'<small>'+esc(diagnosis.toleranceText)+'</small>')+
     card('Tendencia','<div>'+esc(diagnosis.trend)+'</div><small>'+esc(entry.stock_only?'Cortes mensuales consecutivos.':'Mismo acumulado del año anterior; no confundir con el cierre de diciembre.')+'</small>')+
     card('Acción recomendada','<div>'+esc(diagnosis.action)+'</div>')+'</div>';
   }
   const explanation=goals.reading(entry,versions,data.year,data.month);status.textContent+=' '+explanation.text+' '+explanation.trend+' '+explanation.comparison;
   const yearly=annual(entry,versions,data.year,data.month);
   const annualStatus=doc.getElementById('indicator-annual-goal-status'),groupTable=doc.getElementById('indicator-group-goal-table');
   const targetText=a=>!a.target?'Sin objetivo de cierre':a.type==='range'?fmt(a.target.lower)+' a '+fmt(a.target.upper):((a.type==='max'?'Máximo ≤ ':'Mínimo ≥ ')+fmt(a.target.value));
   const gapText=(a,e)=>a.gap===null?'Sin base':a.partial?'Solo distancia aritmética: '+fmt(a.gap)+' '+e.unit:fmt(a.gap)+' '+(e.unit==='%'?'pp':e.unit)+(a.gap===0?' (dentro del objetivo)':' por cerrar');
   if(annualStatus)annualStatus.textContent='Diciembre '+(data.year-1)+': '+fmt(yearly.priorDecember)+' '+entry.unit+' | Corte '+data.year+'-'+String(data.month).padStart(2,'0')+': '+fmt(entry.value)+' '+entry.unit+' | Objetivo diciembre '+data.year+': '+targetText(yearly)+' '+entry.unit+'. '+yearly.source+'. Brecha: '+gapText(yearly,entry)+'. '+yearly.approach+'. La brecha usa el mismo objetivo de cierre para ambos meses; no es una predicción de cumplimiento ni una comparación de rendimientos anuales.';
   if(groupTable)groupTable.innerHTML='<table class="table table-sm"><thead><tr><th>Indicador</th><th>Dic '+(data.year-1)+'</th><th>Corte actual</th><th>Objetivo Dic '+data.year+'</th><th>Brecha al cierre</th><th>Acercamiento</th></tr></thead><tbody>'+Object.values(data.catalog).filter(e=>e.category===entry.category).map(e=>{const a=annual(e,versions,data.year,data.month);return '<tr><td>'+esc(e.name)+'<br>'+esc(e.unit)+'</td><td>'+fmt(a.priorDecember)+'</td><td>'+fmt(e.value)+'</td><td>'+esc(targetText(a))+'<br><small>'+esc(a.source)+'</small></td><td>'+esc(gapText(a,e))+'</td><td>'+esc(a.approach)+'</td></tr>';}).join('')+'</tbody></table>';
   if(yearlyChart&&yearly.target){
    const labels=yearlyChart.data.labels,n=labels.length;labels.push('Objetivo Dic '+data.year);
    yearlyChart.data.datasets.forEach(d=>d.data.push(null));
    yearlyChart.data.datasets.push({label:(yearly.committed?'Objetivo guardado':'Referencia o propuesta')+' Dic '+data.year+' | '+targetText(yearly),data:Array(n).fill(null).concat(yearly.target.value??yearly.target.lower),borderColor:'#168047',backgroundColor:'#168047',pointRadius:7,pointStyle:'triangle',showLine:false});
    if(yearly.type==='range')yearlyChart.data.datasets.push({label:'Máximo del rango',data:Array(n).fill(null).concat(yearly.target.upper),borderColor:'#bd5b00',backgroundColor:'#bd5b00',pointRadius:7,showLine:false});
    yearlyChart.update('none');
   }
   const rows=result.points.slice(0,data.month);table.innerHTML='<table class="table table-sm"><thead><tr><th>Mes</th><th>Real</th><th>Meta del mes</th><th>Avance</th></tr></thead><tbody>'+rows.map(p=>'<tr><td>'+esc(p.month)+'</td><td>'+fmt(p.value)+'</td><td>'+(p.target?fmt(p.lower)+(p.upper===null?'':' – '+fmt(p.upper)):'Sin compromiso mensual')+'</td><td>'+esc(p.status)+'</td></tr>').join('')+'</tbody></table>';
   history.textContent=result.versions.length?'Versiones conservadas: '+result.versions.map(v=>'#'+v.id+' desde '+v.plan.effective_month+' · '+v.plan.owner).join('; '):'Sin versiones de plan para este indicador y perfil. '+(entry.reference_source||'Las metas anteriores se conservan.');
   if(chart){chart.data.datasets=chart.data.datasets.filter(d=>!d.goalTracking);if(result.points.some(p=>finite(p.lower)))chart.data.datasets.push({goalTracking:true,label:(explanation.type==='max'?'Límite máximo':explanation.type==='range'?'Mínimo de la banda':'Mínimo requerido')+' · '+data.profile,data:result.points.map(p=>p.lower),borderColor:'#bd5b00',borderDash:[6,4],spanGaps:false,tension:0});if(result.points.some(p=>finite(p.upper)))chart.data.datasets.push({goalTracking:true,label:'Máximo del objetivo',data:result.points.map(p=>p.upper),borderColor:'#168047',borderDash:[3,3],spanGaps:false,tension:0});if(!result.points.some(p=>p.target)&&yearly.target&&yearly.type!=='range')chart.data.datasets.push({goalTracking:true,label:(yearly.committed?'Objetivo guardado':'Referencia anual, no hito mensual')+' Dic '+data.year+' | '+targetText(yearly),data:result.points.map(()=>yearly.target.value),borderColor:'#168047',borderDash:[4,4],pointRadius:0,spanGaps:false});chart.update('none');}
  }catch(e){if(code===selected){const cards=doc.getElementById('indicator-how-going-cards');if(cards)cards.textContent='No se pudo consultar la meta: '+e.message+'. No se emite un diagnóstico de cumplimiento.';const annualStatus=doc.getElementById('indicator-annual-goal-status');if(annualStatus)annualStatus.textContent='No se pudo consultar el plan de cierre: '+e.message+'. No se supone una meta aprobada.';}if(code===selected)status.textContent='Resultado: '+fmt(entry.value)+' '+entry.unit+'. '+e.message+' No se modificaron los objetivos.';promise=null;}
 }
 return {render};
}
return {tracking,annual,summary,mount};
});
