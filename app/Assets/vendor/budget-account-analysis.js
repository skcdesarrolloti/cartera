(() => {
  'use strict';
  const data=JSON.parse(document.getElementById('account-analysis-data').textContent), plan=data.plan;
  const form=document.getElementById('account-analysis-form'); let dirty=false;
  const money=v=>v===null?'Pendiente':new Intl.NumberFormat('es-CO',{maximumFractionDigits:2}).format(v);
  const el=(tag,text)=>{const n=document.createElement(tag);if(text!==undefined)n.textContent=text;return n;};
  const foundation=document.getElementById('account-foundation'), observations=document.getElementById('account-observations');
  foundation.value=plan.foundation||''; observations.value=plan.observations||'';
  const noBudget=document.getElementById('account-no-budget'); if(noBudget)noBudget.checked=plan.no_budget===true;
  function snapshot(){return {...plan,foundation:foundation.value,observations:observations.value,no_budget:noBudget?.checked===true,rows:data.payroll||noBudget?.checked?[]:plan.rows};}
  function calculate(){
    const cells=document.getElementById('account-analysis-months');cells.replaceChildren();
    const values=Array(12).fill(0);let complete=true;
    if(!data.payroll){
      if(!noBudget.checked)for(const [i,row]of plan.rows.entries()){
        const valid=row.prior_amount!==null&&row.increase_pct!==null&&Number.isFinite(row.prior_amount)&&Number.isFinite(row.increase_pct);
        const amount=valid?Math.round(row.prior_amount*(1+row.increase_pct/100)*100)/100:null;
        complete=complete&&amount!==null&&row.months.length>0;
        document.getElementById(`account-monthly-${i}`).textContent=money(amount);
        document.getElementById(`account-annual-${i}`).textContent=money(amount===null?null:amount*row.months.length);
        for(const month of row.months) values[month-1]=values[month-1]===null||amount===null?null:Math.round((values[month-1]+amount)*100)/100;
      }
      document.getElementById('account-analysis-detail').hidden=noBudget.checked;
      if(!noBudget.checked&&!plan.rows.length)complete=false;
    }
    const display=data.payroll?Object.values(data.months).map(cell=>cell.value):values;
    display.forEach(v=>cells.append(el('td',money(v))));
    cells.append(el('th',money(data.payroll?data.total.value:complete?values.reduce((a,b)=>a+b,0):null)));
    document.getElementById('account-analysis-payload').value=JSON.stringify(snapshot());
  }
  function changed(){dirty=true;calculate();const status=document.getElementById('account-analysis-status');if(status)status.textContent='Cambios sin guardar.';}
  function render(){
    if(data.payroll)return;
    const body=document.getElementById('account-analysis-lines');body.replaceChildren();
    plan.rows.forEach((row,i)=>{
      const tr=el('tr');
      for(const [key,type,label,max]of [['name','text','Nombre / accionista / tercero',200],['description','text','Concepto y soporte',2000],['prior_amount','number','Valor mensual del año anterior'],['increase_pct','number','Incremento porcentual']]){
        const td=el('td'),input=el('input');input.type=type;input.className='form-control';input.required=true;input.value=row[key]??'';input.setAttribute('aria-label',label);input.disabled=data.readOnly||noBudget.checked;
        if(type==='number'){input.min=key==='increase_pct'?'-100':'0';input.max=key==='increase_pct'?'300':'1000000000000';input.step='any';}else input.maxLength=max;
        input.addEventListener('input',()=>{row[key]=type==='number'?(input.value===''?null:Number(input.value)):input.value;changed();});td.append(input);tr.append(td);
      }
      const monthly=el('td');monthly.id=`account-monthly-${i}`;tr.append(monthly);
      const monthCell=el('td'),details=el('details');details.append(el('summary','Seleccionar meses'));
      ['Ene','Feb','Mar','Abr','May','Jun','Jul','Ago','Sep','Oct','Nov','Dic'].forEach((name,index)=>{const label=el('label'),check=el('input');label.className='d-block';check.type='checkbox';check.disabled=data.readOnly;check.checked=row.months.includes(index+1);check.addEventListener('change',()=>{row.months=check.checked?[...row.months,index+1].sort((a,b)=>a-b):row.months.filter(m=>m!==index+1);changed();});label.append(check,document.createTextNode(' '+name));details.append(label);});monthCell.append(details);tr.append(monthCell);
      const annual=el('td');annual.id=`account-annual-${i}`;tr.append(annual);
      const action=el('td');if(!data.readOnly){const remove=el('button','Quitar');remove.type='button';remove.className='btn btn-sm btn-outline-danger';remove.addEventListener('click',()=>{plan.rows.splice(i,1);render();changed();});action.append(remove);}tr.append(action);body.append(tr);
    });
  }
  document.getElementById('add-account-line')?.addEventListener('click',()=>{if(plan.rows.length>=100)return;plan.rows.push({name:'',description:'',prior_amount:null,increase_pct:0,months:Array.from({length:12},(_,i)=>i+1)});render();changed();});
  foundation.addEventListener('input',changed);observations.addEventListener('input',changed);noBudget?.addEventListener('change',()=>{document.getElementById('account-analysis-lines').querySelectorAll('input').forEach(n=>n.disabled=noBudget.checked||data.readOnly);changed();});
  form.addEventListener('submit',()=>{document.getElementById('account-analysis-payload').value=JSON.stringify(snapshot());dirty=false;});
  window.addEventListener('beforeunload',event=>{if(dirty){event.preventDefault();event.returnValue='';}});
  render();calculate();
})();
