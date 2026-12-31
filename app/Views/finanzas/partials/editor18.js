let source18=null
const editor18=id('edit18'),form18=id('form18'),key18='return18:'+context18+':'+form18.action
function closeEditor18(focus){
 editor18.hidden=true
 if(source18){
  source18.setAttribute('aria-expanded','false')
  if(focus)source18.focus()
 }
 source18=null
}
id('back18').onclick=()=>closeEditor18(true)
function openEditor18(b){
 closeEditor18(false)
 const i=Number(b.dataset.open18),[origin,title,sign,n,unit,target,state,set,field]=values18[i]
 if(['weekly','alerts','lights'].includes(target)&&state!=='Regla'){
  show(target)
  const section=root.querySelector('[data-box18="'+target+'"]')
  section.scrollIntoView({block:'center'})
  return
 }
 source18=b;b.setAttribute('aria-expanded','true')
 editor18.hidden=false
 id('titleEdit18').textContent=title+' · '+context18
 id('guide18').textContent=guides18[i]
 const group=sets18[set],monthly=set.startsWith('program.'),social=set==='program.social'
 const description=n==null?'Por definir':sign+' '+Number(n).toLocaleString('es-CO')+' '+unit
 id('scope18').textContent=origin+' · '+description+' · '+(monthly?'Solo el mes seleccionado.':group?'Guardar aplica a toda la vigencia de esta operación.':'Referencia de consulta.')
 if(set==='social454'&&field.startsWith('LinkedIn.'))id('scope18').textContent=origin+' · '+description+' · Piloto del primer trimestre.'
 if(set==='goals313'&&field==='ready'&&context18==='Ventas · 2027')id('scope18').textContent+=' Guardar aquí sustituye los cuatro escalones trimestrales.'
 const box=id('items18');box.replaceChildren()
 id('saveEdit18').hidden=!group||!canEdit18
 if(group&&canEdit18){
  id('set18').value=set;id('versionEdit18').value=group.version
  if(social){
   id('saveEdit18').hidden=group.override==null
   id('saveEdit18').textContent='Quitar excepción mensual'
   const el=document.createElement('input');el.type='hidden';el.name='fields18[items]['+i+']';box.append(el)
   const nav=document.createElement('button');nav.type='button';nav.className='btn';nav.textContent='Configurar contactos por red aquí'
   nav.onclick=()=>{closeEditor18(false);groupFilter18('1.6.2 Redes','Contactos únicos')};box.append(nav)
  }else{
   id('saveEdit18').textContent='Guardar cambios'
   const selected=Object.keys(group.items).map(Number).filter(k=>{
    if(set==='lead243')return true
    const f=values18[k][8]
    if(set==='mix31'||set==='value314'||set==='social454')return field.split('.')[0]===f.split('.')[0]
    if(set==='pilot24'&&field.includes('_'))return field.split('_')[0]===f.split('_')[0]
    if(set.startsWith('discard.')&&['green','amber'].includes(field))return ['green','amber'].includes(f)
    return k===i||values18[k][3]==null&&!monthly&&set!=='pilot24'
   }).sort((a,b)=>a===i?-1:b===i?1:a-b)
   if(set==='social454')for(const k of Object.keys(group.items).map(Number))if(values18[k][3]==null&&!selected.includes(k))selected.push(k)
   for(const k of selected){
    const [,name,criterion,value,u,,, ,f]=values18[k]
    const label=document.createElement('label'),input=document.createElement('input')
    label.textContent=name+' · '+criterion+' '+u
    input.type='number';input.name='fields18[items]['+k+']';input.min='0';input.step=set==='lead243'?'0.01':'any'
    input.required=!monthly&&!(set==='pilot24'&&['cost','uplift'].includes(f))
    if(u==='%'||u==='% relativo'||u==='% sobre líder')input.max=100
    if(monthly){input.value=group.override??'';input.placeholder=value==null?'Sin meta':'Ref. '+value}
    else input.value=value??''
    label.append(input);box.append(label)
   }
   if(set==='mix31'||set==='lead243'){
    const total=document.createElement('p'),inputs=[...box.querySelectorAll('input')]
    function sum(){
     const n=inputs.reduce((a,x)=>a+Math.round(x.value*100),0)
     total.textContent='Composición del grupo · '+n/100+' % de 100 %'
     inputs[0].setCustomValidity(n===10000?'':'Ajuste la distribución hasta sumar 100 %.')
    }
    inputs.forEach(x=>x.oninput=sum);box.append(total);sum()
   }
  }
 }
 id('titleEdit18').focus({preventScroll:true});editor18.scrollIntoView({block:'start'})
}
function groupFilter18(topic,text){group.value=topic;sign.value='';q.value=text;filter()}
root.querySelectorAll('[data-open18]').forEach(b=>b.onclick=()=>openEditor18(b))
form18.onsubmit=()=>{
 try{sessionStorage.setItem(key18,JSON.stringify([category,q.value,group.value,sign.value,source18.dataset.open18,id('body18').closest('.scroll').scrollTop]))}catch{}
}
function restore18(){
 const params=new URLSearchParams(location.search)
 if(params.get('block18')!=='edit'||!params.has('status18'))return
 try{
  const stored=sessionStorage.getItem(key18);if(!stored)return
  sessionStorage.removeItem(key18)
  const [tab,term,topic,limit,index,scroll]=JSON.parse(stored)
  show(tab);q.value=term;group.value=topic;sign.value=limit;filter()
  const button=root.querySelector('[data-open18="'+Number(index)+'"]')
  if(button.closest('tr').hidden)show(button.closest('tr').dataset.category)
  id('body18').closest('.scroll').scrollTop=scroll
  if(params.get('status18')==='failed')openEditor18(button)
  else {button.focus();const done=document.createElement('small');done.setAttribute('role','status');done.textContent=' Guardado';button.after(done)}
 }catch{}
}
