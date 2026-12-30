;(()=>{
 const root=document.getElementById('relacionamiento'),all=s=>[...root.querySelectorAll(s)]
 const red=document.getElementById('redSKC'),owner=document.getElementById('owner-report')
 const form=document.getElementById('advisor-year'),field=document.createElement('input')
 field.type='hidden';field.name='rel';form.append(field)
 const params=new URL(location.href).searchParams
 const context=['zone32','type32','level32','price32'].map(k=>(params.get(k)||'').trim().slice(0,160))
 if(context.every(Boolean)){
   const note=document.getElementById('need5')
   note.textContent='Perfil solicitado en 3.2.6 · '+context.join(' · ')+'. Verifique la ubicación y el presupuesto. Los filtros describen la necesidad, no acreditan contactos disponibles.'
   for(const k of ['zone32','type32','level32','price32']){
     const input=document.createElement('input');input.type='hidden';input.name=k;input.value=params.get(k);form.append(input)
   }
 }
 const groups={1:[0],2:[1,2],3:[5,6],4:[3],9:[4],12:[0]}
 function show(n){
   if(!Number.isInteger(n)||n<1||n>12)n=1
   field.value=n
   const group=1+4*Math.floor((n-1)/4)
   for(const el of all('[data-group5]'))el.setAttribute('aria-pressed',String(+el.dataset.group5===group))
   for(const el of all('[data-rel5]')){
     const id=+el.dataset.rel5
     el.hidden=id<group||id>=group+4
     el.setAttribute('aria-pressed',String(n===id))
   }
   for(const el of all('[data-info5]'))el.hidden=+el.dataset.info5!==n||(el.id==='need5'&&!el.textContent)
   const panels=groups[n]||[]
   red.hidden=!panels.length
   if(panels.length){
     const tabs=all('[data-red-tab]')
     tabs.forEach((b,i)=>b.hidden=!panels.includes(i))
     red.querySelector('nav').hidden=panels.length===1
     tabs[panels[0]].click()
     red.querySelector('[data-panel] .box').hidden=n===12
   }
   document.getElementById('benefit-plan').hidden=n!==5
   owner.hidden=n!==8
   if(n===9)document.getElementById('area59')?.dispatchEvent(new Event('coverage-open'))
   if(n===8)owner.dispatchEvent(new Event('owner-open'))
   const u=new URL(location.href)
   u.searchParams.set('rel',n);u.searchParams.set('focus','relaciones');u.searchParams.delete('portalTab');u.hash='relacionamiento'
   history.replaceState(history.state,'',u)
   for(const a of all('[data-line5]')){
     const target=new URL(a.href);target.searchParams.set('rel',n);if(n===9&&document.querySelector('#area59 select')?.value)target.searchParams.set('zone14',document.querySelector('#area59 select').value);a.href=target
   }
 }
 for(const b of all('[data-group5],[data-rel5],[data-next5]'))b.onclick=()=>show(Number(b.dataset.group5||b.dataset.rel5||b.dataset.next5))
 show(Number(params.get('rel')))
})()
