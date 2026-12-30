const names162=['Facebook','Instagram','YouTube','TikTok','LinkedIn','Club PPH','Consolidado y comparación']
let channel162=6,seq162=0
const cache162=new Map(),zone162=by('info162')
const buttons162=names162.map((n,i)=>button(by('tabs162'),'1.6.2.'+(i+1)+' '+n,()=>{
 if(!allow())return
 channel162=i;open='';show162();draw()
}))
function quota162(n,m,span=12){
 if(!n)return null
 return Math.round(n*m/span)-Math.round(n*(m-1)/span)
}
function metrics162(a,g={},m=1,acc=false){
 const ratio=i=>a?.[0]>0&&a[i]!=null?100*a[i]/a[0]:null
 const goal=k=>acc?(g[k]?Math.round(g[k]*m/12):null):quota162(g[k],m)
 return [['Contactos únicos',null,goal('contacts')],['Búsquedas',a?.[0]],['Captaciones exclusivas',a?.[1],goal('listings')],['Mixtas aparte',a?.[2]],['Búsquedas con visita',a?.[3]],['Con negocio',a?.[4]],['Conversión',ratio(4),g.conversion,'%'],['Primer medio identificado',ratio(5),g.quality,'%']]
}
function cell162(row,[,value,target,unit]){
 const c=add(row,'td',fmt(value,unit)+(target?' / '+fmt(target,unit):''))
 if(target||value==null){
  const ratio=value==null?null:value/target
  add(c,'span',ratio==null?'Sin dato':ratio>=1?'Cumple':ratio>=light162?'En riesgo':'Intervenir','flag16 '+(ratio==null?'':ratio>=1?'ok16':ratio>=light162?'warn16':'bad16'))
 }
}
async function show162(){
 const seq=++seq162,m=+month.value,i=channel162,name=names162[i],all=i===6
 buttons162.forEach((b,j)=>b.setAttribute('aria-pressed',String(i===j)))
 for(const [key,hide] of [['kpi454',i===5],['kpi-club',i!==5&&!all]])if(by(key))by(key).hidden=hide
 zone162.replaceChildren()
 add(zone162,'strong',name+' · '+(line==='venta'?'Ventas':'Arriendos')+' · '+month.selectedOptions[0].text)
 if(i===5){
  add(zone162,'p','Mercadeo · Active aliados con autorización y compruebe los referidos. La fila inferior mide aliados que refieren. El plan de actualización mide fichas revisadas por separado.')
  if(by('kpi-club'))by('kpi-club').open=true
  return
 }
 if(!all){
  const [aim,rent,sale,freq]=guide162[name]
  add(zone162,'p',aim+'. '+(line==='venta'?sale:rent)+' · '+(i===4?'Piloto empresarial del primer trimestre':freq)+'.')
 }
 if(by('kpi454'))button(zone162,'Revisar metas por red · '+year,()=>{by('kpi454').open=true;by('kpi454').scrollIntoView({block:'center'})})
 const status=add(zone162,'p','Consultando el mes y el acumulado…')
 const wrap=add(zone162,'div','','scroll')
 wrap.style.overflowX='auto'
 const paint=(single,total)=>{
  wrap.replaceChildren()
  const table=add(wrap,'table'),head=add(add(table,'thead'),'tr'),body=add(table,'tbody')
  for(const label of ['Red','Indicador','Mes · real / meta','Acumulado · real / meta','Meta anual o piloto'])add(head,'th',label)
  for(const n of all?names162.slice(0,5):[name]){
   const goals=plan162?.values[n]||{},one=metrics162(single?.[n],goals,m),cum=metrics162(total?.[n],goals,m,true)
   const annual=metrics162(null,goals,12,true)
   function append(a,b,t){
    const row=add(body,'tr')
    add(row,'td',n);add(row,'td',a[0]);cell162(row,a);cell162(row,b);add(row,'td',fmt(t,a[3]))
   }
   if(n==='LinkedIn'&&plan162){
    const g=plan162.business
    append(['Publicaciones',null,m<=3?g.posts:null],['',null,g.posts==null?null:g.posts*Math.min(3,m)],g.posts==null?null:g.posts*3)
    for(const [label,t] of [['Conversaciones calificadas',g.talks],['Reuniones realizadas',g.meetings]])append([label,null,m<=3?quota162(t,m,3):null],['',null,t==null?null:Math.round(t*Math.min(3,m)/3)],t)
   }
   one.forEach((a,j)=>{if((!all||[0,1,2,5,6,7].includes(j))&&!(j===0&&n==='LinkedIn'))append(a,cum[j],annual[j][2]||null)})
  }
 }
 paint()
 add(zone162,'p',all?'Compare las cinco redes y revise abajo el total de contactos y los aliados del Club PPH. No sume aliados con contactos.':'Mercadeo digital · Si hay búsquedas sin visitas, verifique la oferta, el enlace y la respuesta de Comercial. La fila inferior resume todas las redes.')
 if(m>cut){status.textContent='Mes sin cerrar. Se muestran metas sin calificar la ejecución.';return}
 const get=k=>{
  const key=m+'-'+k
  if(!cache162.has(key))cache162.set(key,request({social454:1,baseYear:year,sampleYear:year,period162:m,single162:k}).then(r=>r.rows).catch(e=>{cache162.delete(key);throw e}))
  return cache162.get(key)
 }
 const [a,b]=await Promise.allSettled([get(m===1?0:1),get(0)])
 if(seq!==seq162)return
 paint(a.value,b.value)
 status.textContent=a.value&&b.value?'Fuente 4.5.4 · El guion indica dato o meta sin confirmar. LinkedIn se evalúa de enero a marzo.':'Consulta parcial. Use Actualizar ejecución para reintentar.'
}
