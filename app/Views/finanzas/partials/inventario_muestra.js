// Una única base para el inventario anunciado. No cambia importes ni contratos históricos.
function surface31(r){
 const lot=String(r.type).trim().toLowerCase()==='lote'
 const value=lot?r.land:r.area
 const review=!!r.areaReview||(!lot&&r.area>0&&+r.privateArea>+r.area)
 return {area:!review&&Number.isFinite(+value)&&value>0?+value:null,review314:review}
}
function classified31(r){
 const known=v=>!!v&&!['Sin confirmar','Sin dato','—'].includes(v)
 return known(r.use)&&(String(r.type).trim().toLowerCase()==='lote'||known(r.furnished))
}
function rate31(r,amount){
 const {area}=surface31(r)
 return area&&Number.isFinite(+amount)&&amount>0&&classified31(r)?amount/area:null
}
function sampleStats31(rows){
 const x=rows.map(r=>r.rate).filter(v=>Number.isFinite(v)&&v>0).sort((a,b)=>a-b)
 const n=x.length,mean=x.reduce((a,b)=>a+b,0)/n
 const q=p=>{const i=(n-1)*p,k=Math.floor(i);return x[k]+(i-k)*(x[Math.ceil(i)]-x[k])}
 const cv=n>1?100*Math.sqrt(x.reduce((s,v)=>s+(v-mean)**2,0)/n)/mean:null
 const lo=q(.25),hi=q(.75),margin=1.5*(hi-lo)
 const odd=v=>n>=4&&Number.isFinite(v)&&v>0&&(v<lo-margin||v>hi+margin)
 return {n,cv,odd,count:n>=4?x.filter(odd).length:null,median:n?q(.5):null}
}
window.sampleButton31=function(rows,title){
 const {n,cv,odd,count,median}=sampleStats31(rows)
 const b=document.createElement('button'),num=x=>x>0?x.toLocaleString('es-CO',{maximumFractionDigits:2}):'—'
 b.type='button';b.className='sampleBtn31'
 b.textContent=(cv==null?'CV —':cv.toLocaleString('es-CO',{maximumFractionDigits:1})+' %')+' · '+(count??'—')+' atíp.'
 b.title='Ver inmuebles y dispersión de '+title
 b.onclick=()=>{
  const d=document.getElementById('sample31'),filter=d.querySelector('input'),only=d.querySelector('button[data-only]')
  d.querySelector('h3').textContent=title
  d.querySelector('strong').textContent=n+' de '+rows.length+' con valor/m² · Mediana $ '+num(median)+' · '+b.textContent+(n<4?' · Muestra insuficiente para evaluar atípicos':'')
  filter.value='';only.disabled=!count
  let flagged=false
  function draw(){
   const body=d.querySelector('tbody');body.replaceChildren()
   only.textContent=flagged?'Ver todos':'Solo atípicos'
   for(const r of [...rows].sort((a,b)=>Number(odd(b.rate))-Number(odd(a.rate)))){
    if(flagged&&!odd(r.rate)||!String(r.code||'').includes(filter.value.trim().replace(/^#/,'')))continue
    const tr=body.insertRow()
    const reason=r.review314?'Área en revisión':odd(r.rate)?'Atípico · incluido':r.rate>0?'Incluido':!(r.area>0)?'Sin área válida':!(r.amount>0)?'Sin importe válido':'Uso o amoblamiento pendiente'
    for(const v of [r.code?'#'+r.code:'Sin código',r.zone,r.type,r.stratum||'—',num(r.area==null?null:+r.area),num(+r.amount),num(r.rate),reason,r.furnished||r.furniture||'—',num(+r.privateArea),r.admin==null?'—':Number(r.admin).toLocaleString('es-CO'),r.rooms??'—'])tr.insertCell().textContent=v
    if(odd(r.rate))tr.style.background='#ffedcb'
   }
   if(!body.rows.length)body.insertRow().insertCell().textContent='Sin coincidencias'
  }
  filter.oninput=draw;only.onclick=()=>{flagged=!flagged;draw()};draw();d.showModal()
 }
 return b
}
function priceSample31(list,key,title,strategy){
 return window.sampleButton31(list.map(r=>({...r,code:strategy.codesByRef?.[r.ref],amount:r[key],...surface31(r),rate:rate31(r,r[key])})),title)
}
