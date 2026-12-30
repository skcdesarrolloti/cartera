<?php
if($r->query('externas322')!=='todo'){
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(\App\Services\ExternalSales322::load((int)$r->query('externas322')),JSON_INVALID_UTF8_SUBSTITUTE);
    return;
}
?>
<!doctype html><html lang="es"><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>3.2.2 · Ventas de terceros</title>
<style>
*{box-sizing:border-box}body{margin:0 auto;max-width:1480px;padding:3vw;font:15px/1.5 system-ui;color:#153756;background:#eff5fa}
main,header{background:white;padding:clamp(15px,2vw,32px);border-radius:14px;margin-bottom:16px;border:1px solid #d4e3ed}
h1,h2{margin:.4em 0;line-height:1.2}h1{font-size:26px}h2{font-size:19px}a,b{color:#006966}
nav,section{display:flex;gap:10px;flex-wrap:wrap;align-items:end}
label{font-weight:600}select,input,button{font:inherit;padding:8px;border-radius:7px;border:1px solid #bfd1df;background:white;color:inherit;max-width:100%;display:block}
button{cursor:pointer}button[aria-pressed=true]{background:#006966;color:white}
table{width:100%;border-spacing:0;white-space:nowrap;font-size:14px}th,td{padding:10px;border-bottom:1px solid #dae4ec;text-align:right}td:first-child,th:first-child{text-align:left;position:sticky;left:0;background:white}th,th:first-child{position:sticky;top:0;background:#e1eef7;z-index:1}th:first-child{z-index:2}
article{overflow:auto;max-height:58vh}summary{cursor:pointer;color:#006966;font-weight:600}
#total{background:#ebf7f5;border-left:4px solid #008078;padding:12px}#status{color:#805500}
</style>
<header><a href="?view=markets&amp;line=arriendo&amp;year=2027&amp;month=0&amp;advisor=0&amp;periodo=0&amp;tab32=2&amp;operation=venta&amp;sub32=method#objetivo-oferta">← Volver al 3.2.2 · Balance de demanda y oferta</a>
<h1>Ventas de terceros · Gestión previa al retiro</h1>
<p>2024 y 2025 completos · Enero a noviembre de 2026. La fecha corresponde al registro del retiro. El vendedor identifica quién cerró según Comercial. La causa de pérdida para SKC requiere evidencia adicional.</p>
<details><summary>¿Cómo interpretar los datos y las excepciones?</summary>
<p>El precio es el de la ficha en pesos, no el precio pactado. Los días corresponden al último tramo de publicación con fin coincidente con el retiro. No representan necesariamente el tiempo hasta la firma. Las medianas omiten datos faltantes.</p>
<p>Gestión del ciclo dentro del año del retiro, solo si su fin coincide con el registro y la API califica el dato como completo. El guion indica que falta verificación. Los interesados se cuentan por ficha, no como personas únicas de toda la empresa. Los toques y las ofertas no tienen cobertura suficiente para evaluar seguimiento. Una cotización no demuestra una visita.</p>
<p>Consultor del caso identifica al empleado registrado en el reporte de retiro. No acredita quién atendió las consultas. Promoción indica portales observados en el ciclo recuperable, sin garantizar exposición durante toda la publicación. El detalle por código incluye cifras observadas, incluso parciales, desde el inicio disponible del mismo ciclo. Los grupos originales se mantienen según el año del retiro. «Ciclo ampliado» clasifica por la actividad observada desde la fecha recuperable, con prioridad a visita, cotización e interés. Puede incluir datos parciales y hasta tres años previos. Cero observado no acredita falta de gestión.</p>
<p>Para evaluar Ventas seleccione «Solo venta». Las mixtas pueden incluir gestión de arriendo. En revisión quedan las fichas de arriendo, las incompletas y siete motivos contradictorios observados el 27/12/2026 en Comercial. El código 11062 se completó manualmente con barrio y precio del panel. Revise las excepciones antes de usar las cifras como metas.</p>
</details></header>
<main><p id="status">Conciliando registros…</p><div id="panel" hidden>
<section id="filters"></section><p id="total"></p><nav id="tabs"></nav><h2 id="title"></h2>
<article><table><thead></thead><tbody></tbody></table></article>
<p id="note"></p>
<small>Fuentes · Reportes Gerenciales, negocios cerrados y cobertura de oferta. Verificación de excepciones en Dashboard Comercial, Ventas por revisar.</small></div></main>
<script>
const el=id=>document.getElementById(id),money=n=>n==null?'—':'$'+n.toLocaleString('es-CO'),show=n=>n==null?'—':n.toLocaleString('es-CO')
const names=['Año','Barrio','Tipo','Precio','Gestión anual','Código','Modalidad','Vendedor','Consultor del caso','Promoción','Selección','Ciclo ampliado'],ranges=['Menos de $150 M','$150 a <250 M','$250 a <400 M','$400 a <600 M','$600 a <1.000 M','$1.000 a <1.500 M','$1.500 M o más']
const band=r=>r[7]>0?ranges[[150,250,400,600,1000,1500,Infinity].findIndex(n=>r[7]<n*1e6)]:'Sin precio'
const mode=r=>r[3].startsWith('Revisar')?'Revisar motivo':r[6]==='venta'?'Solo venta':r[6]==='mixta'?'Mixta':'Revisar ficha'
const seller=r=>r[2]==='propietario'?'Propietario':r[2]==='otra'?'Otra inmobiliaria':'Sin identificar'
const stage=r=>r[18]>0?'Visita registrada':r[16]>0&&r[18]===0?'Cotización sin visita registrada':r[12]>0&&r[16]===0&&r[18]===0?'Interés sin cotización ni visita':r[12]===0&&r[16]===0&&r[18]===0?'Sin actividad en los tres campos':'Datos parciales'
const promo322=r=>r[24]==null?'Sin dato de portales':r[24].length?r[24].length+' portal(es) observados':'Sin portal observado'
const subset322=r=>mode(r)==='Solo venta'&&['Sin actividad en los tres campos','Cotización sin visita registrada'].includes(stage(r))?'Sin actividad o cotizados sin visita':'Resto del inventario externo'
const extended322=r=>r[31]>0?'Con visita':r[31]===0&&r[29]>0?'Cotización sin visita':r[31]===0&&r[29]===0&&r[27]>0?'Solo interés':r[31]===0&&r[29]===0&&r[27]===0?'Sin actividad observada':'Sin verificar'
const keys=[r=>r[1].slice(0,4),r=>r[4]||'Sin barrio',r=>r[5]||'Sin tipo',band,stage,r=>String(r[0]),mode,seller,r=>r[22],promo322,subset322,extended322]
const med=(a,k)=>{let b=a.map(r=>r[k]).filter(x=>x!=null&&(k!==7||x>0)).sort((x,y)=>x-y),m=b.length>>1;return b.length?(+b[m]+ +b[(b.length-1)>>1])/2:null}
const setRow=(parent,values,tag='td')=>{const tr=parent.insertRow();for(const v of values){let td=document.createElement(tag);td.textContent=v??'—';tr.append(td)}}
let data=[],tab=0,filters=[]
function draw(){
 const a=data.filter(r=>filters.every(([node,key])=>!node.value||(key===5?keys[key](r).includes(node.value):node.value===keys[key](r))))
 const count=(a,k)=>a.filter(r=>r[k]!=null).length
 el('total').textContent=new Set(a.map(r=>r[0])).size+' códigos · '+a.filter(r=>r[2]==='propietario').length+' del propietario · '+a.filter(r=>r[2]==='otra').length+' de otra inmobiliaria · Precio mediano '+money(med(a,7))+' ('+count(a,7)+' fichas) · Mediana de vitrina '+show(med(a,8))+' días ('+count(a,8)+' fichas)'
 const head=document.querySelector('thead'),body=document.querySelector('tbody')
 head.replaceChildren();body.replaceChildren()
 el('title').textContent=tab===5?'Detalle por inmueble':'Resultados por '+names[tab].toLowerCase()
 el('tabs').querySelectorAll('button').forEach((b,i)=>b.setAttribute('aria-pressed',String(tab===i)))
 if(tab===5){
 setRow(head,['Código','Fecha','Consultor del caso','Barrio','Tipo','Grupo','Vendedor','Precio ficha','Días','Interesados','Cotizaciones','Visitas','Desde','Hasta','Registro','Portales observados','Desde ciclo ampliado','Interesados observados','Cotizaciones observadas','Visitas observadas'], 'th')
 for(const r of a)setRow(body,[r[0],r[1],r[22],r[4],r[5],mode(r),seller(r),money(r[7]),r[8],r[12],r[16],r[18],r[10]||'—',r[11]||'—',r[3],r[24]?.join(', ')??'—',r[25],r[27],r[29],r[31]])
 }else if(tab===11){
 setRow(head,['Ciclo ampliado','Fichas','Sin actividad anual','Cotizadas sin visita anual','Precio mediano','Días medianos','Más de 180 días'],'th')
 const groups=new Map()
 for(const r of a){const name=extended322(r);if(!groups.has(name))groups.set(name,[]);groups.get(name).push(r)}
 for(const [name,b] of groups)setRow(body,[name,b.length,b.filter(r=>stage(r).startsWith('Sin actividad')).length,b.filter(r=>stage(r).startsWith('Cotización')).length,money(med(b,7)),show(med(b,8)),b.filter(r=>r[8]>180).length])
 }else{
 setRow(head,[names[tab],'Fichas','Sin actividad','Cotizados sin visita','Propietario','Otra inmobiliaria','Precio mediano','Días medianos','Más de 180 días','Interesados','Cotizaciones','Visitas'],'th')
 const g=new Map()
 for(const r of a){const v=keys[tab](r);if(!g.has(v))g.set(v,[]);g.get(v).push(r)}
 const metric=(b,k)=>count(b,k)?b.reduce((s,r)=>s+Number(r[k]),0)+' ('+count(b,k)+')':'—'
 for(const [v,b] of [...g].sort(([x,c],[y,d])=>tab===0?y.localeCompare(x):tab===3?ranges.indexOf(x)-ranges.indexOf(y):d.length-c.length))setRow(body,[v,b.length,b.filter(r=>stage(r).startsWith('Sin actividad')).length,b.filter(r=>stage(r).startsWith('Cotización')).length,b.filter(r=>r[2]==='propietario').length,b.filter(r=>r[2]==='otra').length,money(med(b,7)),show(med(b,8)),b.filter(r=>r[8]>180).length,...[12,16,18].map(k=>metric(b,k))])
 }
 el('note').textContent=tab===11?'Actividad observada en la ventana ampliada. El desglose anual conserva las dos cohortes originales. Consulte las fechas en Código.':tab===5?'El guion indica falta de evidencia suficiente.':'Los paréntesis indican cuántas fichas se pudieron medir en cada actividad. Las filas de Gestión son excluyentes.'
}
function init(){
 for(const k of [10,0,6,7,8,1,2,3,4,9,11,5]){
 const label=document.createElement('label');label.textContent=names[k]
 const n=document.createElement(k===5?'input':'select')
 if(k!==5){n.add(new Option('Todos',''));for(const x of [...new Set(data.map(keys[k]))].sort((x,y)=>k===3?ranges.indexOf(x)-ranges.indexOf(y):x.localeCompare(y)))n.add(new Option(x,x))}
 else {n.placeholder='Buscar código';n.size=12}
 label.append(n);el('filters').append(label);filters.push([n,k]);n.oninput=draw
 }
 const reset=document.createElement('button');reset.textContent='Limpiar filtros';reset.onclick=()=>{filters.forEach(([n])=>n.value='');draw()};el('filters').append(reset)
 names.forEach((x,i)=>{if([6,7,10].includes(i))return;const b=document.createElement('button');b.textContent=x;b.onclick=()=>{tab=i;draw()};el('tabs').append(b)})
 if(location.hash==='#revision223'){filters[0][0].value='Sin actividad o cotizados sin visita';tab=11}
 el('panel').hidden=false;draw()
}
async function load(){
 const missing=[]
 for(const y of [2026,2025,2024]){
 el('status').textContent='Conciliando '+y+'…'
 try{
 const u=new URL(location.href);u.searchParams.set('externas322',y)
 const res=await (window.marketFetch || fetch)(u,{cache:'no-store'}),d=await res.json()
 if(!d.valid||d.total==null||d.out.length!==Number(d.total))throw Error()
 for(const r of d.out){for(const i of [7,8,12,16,18,27,29,31])if(r[i]!=null)r[i]=Number(r[i]);data.push(r)}
 }catch{missing.push(y)}
 }
 el('status').textContent=missing.length?'Cobertura parcial. Sin conciliar '+missing.join(', ')+'.':''
 if(data.length)init()
}
load()
</script></html>
