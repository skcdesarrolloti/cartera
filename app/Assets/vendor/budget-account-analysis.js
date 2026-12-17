(() => {
  'use strict';
  const data=JSON.parse(document.getElementById('account-analysis-data').textContent),plan=data.plan;
  if(!Array.isArray(plan.rows))plan.rows=[];
  const form=document.getElementById('account-analysis-form'),foundation=document.getElementById('account-foundation'),observations=document.getElementById('account-observations'),noBudget=document.getElementById('account-no-budget');
  let dirty=false,saving=false,timer,request,generation=0,calculation=data.calculation;
  let removedConcept=null,fieldHelpSequence=0;
  const money=v=>v===null||v===undefined?'Pendiente':new Intl.NumberFormat('es-CO',{maximumFractionDigits:2}).format(v);
  const el=(tag,text)=>{const n=document.createElement(tag);if(text!==undefined)n.textContent=text;return n;};
  const names=['Ene','Feb','Mar','Abr','May','Jun','Jul','Ago','Sep','Oct','Nov','Dic'];
  const moneyKeys=new Set(['prior_amount','unit_price','base_amount','asset_cost','accumulated_depreciation','residual_value','uvb','minimum','uvt','work_budget','minimum_budget','final_cost','advance_paid','base','other_fee']);
  const readMoney=text=>{const s=text.trim().replace(/[$\s]/g,'');if(!s)return null;if(!/^(?:\d{1,3}(?:\.\d{3})+(?:,\d{1,2})?|\d+(?:,\d{1,2})?|\d+\.\d{1,2})$/.test(s))return NaN;return Number(s.includes(',')||/\.\d{3}(?:\.|$)/.test(s)?s.replace(/\./g,'').replace(',','.'):s);};
  foundation.value=plan.foundation||'';observations.value=plan.observations||'';if(noBudget)noBudget.checked=plan.no_budget===true;
  document.getElementById('use-account-foundation-guide')?.addEventListener('click',()=>{
    const status=document.getElementById('account-foundation-guide-status');
    if(foundation.value.trim()){status.textContent='El fundamento ya tiene contenido. El modelo no lo reemplazó.';return;}
    foundation.value=document.getElementById('account-foundation-guide').textContent.trim();
    status.textContent='Modelo copiado. Completa los campos entre corchetes y guarda el análisis.';
    foundation.focus();changed();
  });
  function snapshot(){return {...plan,foundation:foundation.value,observations:observations.value,no_budget:noBudget?.checked===true,rows:data.payroll||noBudget?.checked?[]:plan.rows};}
  function payload(){document.getElementById('account-analysis-payload').value=JSON.stringify(snapshot());}
  function showCalculation(){
    const cells=document.getElementById('account-analysis-months');cells.replaceChildren();
    const payrollMoney=c=>c?.value!==null&&c?.value!==undefined?money(c.value):(c?.status==='sin_fuente'?'Pendiente':money(c?.known??0)+' + pendiente');
    if(data.payroll){Object.values(data.months).forEach(c=>cells.append(el('td',payrollMoney(c))));cells.append(el('th',payrollMoney(data.total)));}
    else{const values=calculation?Object.values(calculation.months):Array(12).fill(null);const fees=data.investmentCommissions;if(fees)values.forEach((v,i)=>{values[i]=v==null||fees[i+1]==null?null:Math.round((v+fees[i+1])*100)/100;});values.forEach(v=>cells.append(el('td',money(v))));cells.append(el('th',money(values.some(v=>v==null)?null:Math.round(values.reduce((a,b)=>a+b,0)*100)/100)));}
    for(const [i,row]of plan.rows.entries()){
      const line=calculation?.lines[i];
      const monthly=document.getElementById(`account-monthly-${i}`),annual=document.getElementById(`account-annual-${i}`),summary=document.getElementById(`account-line-value-${i}`),title=document.getElementById(`account-line-name-${i}`),warning=document.getElementById(`account-line-warning-${i}`);
      if(monthly)monthly.textContent=money(line?.monthly);if(annual)annual.textContent=money(line?.annual);
      if(title)title.textContent=row.name||`Concepto ${i+1}`;
      if(summary)summary.textContent=`Total año: ${money(line?.annual)}`;
      const permitStatus=document.getElementById(`permit-status-${i}`);
      if(permitStatus){const p=row.permit,excluded=p.status==='not_applicable'||['investment','third_party'].includes(p.destination),pending=p.status==='pending'||p.destination==='pending'||line?.annual==null;permitStatus.className=`badge ${excluded?'bg-secondary':pending?'bg-warning text-dark':p.status==='estimated'?'bg-info text-dark':'bg-success'} ms-2`;permitStatus.textContent=excluded?'Fuera del gasto de esta cuenta':pending?'Faltan datos':p.status==='estimated'?'Estimación presupuestal':'Cotizado / liquidado';}
      if(warning)warning.textContent=line?.annual===null?(row.base_source==='income_budget'?'Base de ingresos pendiente o cálculo incompleto.':'Completa los datos requeridos del cálculo.'):'';
      const explanation=document.getElementById(`account-line-explanation-${i}`);
      if(explanation){
        if(row.permit){
          const p=row.permit,excluded=p.status==='not_applicable'||['investment','third_party'].includes(p.destination);
          if(line?.permit_calculation){const c=line.permit_calculation;explanation.textContent=c.steps.join(' ')+' '+(c.pending.length?'Faltan bases del cálculo; revisa los campos del modelo. ':'')+`Referencia calculada $ ${money(line.reference_annual)}; aporte a esta cuenta $ ${money(line.annual)}. ${excluded?'Se excluye del gasto por el destino seleccionado.':''}`;continue;}
          const formula=row.method.startsWith('quantity')?`${money(row.quantity)} × $ ${money(row.unit_price)}`:row.method.startsWith('percentage')?`base ${row.base_source==='income_budget'?'de ingresos guardados':`$ ${money(row.base_amount)}`} × ${money(row.rate_pct)} / ${p.rate_unit==='permille'?'1.000':'100'}`:`referencia $ ${money(row.prior_amount)}`;
          explanation.textContent=`Cálculo: ${formula}; incremento ${money(row.increase_pct)} %; participación ${money(row.participation_pct)} %. Referencia calculada: $ ${money(line?.reference_annual)}. ${excluded?'Este concepto aporta $0 al gasto de esta cuenta. Revisa el destino y las observaciones.':`Aporte anual a 51401505: $ ${money(line?.annual)}. Meses: ${row.months.map(m=>names[m-1]).join(', ')||'por definir'}. Los métodos anuales distribuyen el total; los mensuales repiten el cálculo en cada mes seleccionado.`}`;
          continue;
        }
        const frequency=({monthly:'mensual',quarterly:'trimestral',semiannual:'semestral',annual:'anual',other:'otra, descrita en observaciones'})[row.payment_frequency];
        const schedule=`Periodicidad de pago: ${frequency} (informativa). Meses del presupuesto: ${row.months.map(m=>names[m-1]).join(', ')||'ninguno'}. La periodicidad no multiplica el importe ni cambia los meses seleccionados.`;
        if(row.method==='annual_payment'){
          explanation.textContent=`Pago anual: referencia $ ${money(row.prior_amount)} × (1 + ${money(row.increase_pct)} / 100) × ${money(row.participation_pct)} / 100 = $ ${money(line?.annual)}. Todo el importe queda en ${names[Number(row.payment_month)-1]||'el mes por seleccionar'}; los otros once meses quedan en cero. No se divide entre doce. Si son varias pólizas con vencimientos distintos, crea una fila por póliza.`;
        }else if(row.method==='annual'&&line?.annual!==null&&line?.annual!==undefined){
          const increase=Number(row.prior_amount)*Number(row.increase_pct)/100,count=row.months.length;
          explanation.textContent=`Referencia anual: $ ${money(row.prior_amount)}. Incremento ${money(row.increase_pct)} %: $ ${money(increase)}. Total con incremento: $ ${money(Number(row.prior_amount)+increase)}. Participación ${money(row.participation_pct)} %: total presupuestado $ ${money(line.annual)}. Distribuido entre ${count} meses seleccionados: $ ${money(line.monthly)} por mes activo. La periodicidad de pago ${({monthly:'mensual',quarterly:'trimestral',semiannual:'semestral',annual:'anual',other:'indicada'})[row.payment_frequency]} es informativa y no multiplica ni cambia los meses. Seleccionar doce meses distribuye el gasto entre doce; seleccionar marzo, junio, septiembre y diciembre lo distribuye entre cuatro.`;
        }else if(line?.annual!==null&&line?.annual!==undefined){
          const annual=['quantity_annual','percentage_annual'].includes(row.method);
          explanation.textContent=`${schedule} Total del año: $ ${money(line.annual)}. ${annual?`El total anual se distribuye entre ${row.months.length} meses; promedio $ ${money(line.monthly)} por mes activo. El último mes ajusta los centavos.`:row.method==='depreciation'?'Las cuotas respetan inicio, saldo y vida restante. Los meses excluidos no se redistribuyen en los demás.':'Cada mes seleccionado calcula su propia cuota, con el incremento desde el mes indicado. Quitar meses reduce el total; no redistribuye esas cuotas.'}`;
        }else explanation.textContent=schedule;
      }
    }
    showMercantile();payload();
  }
  function showMercantile(){
    const box=document.getElementById('mercantile-result');if(!box)return;box.replaceChildren();const c=plan.mercantile_budget;if(!c){box.textContent='El calculador se activa al pulsar Usar calculador mercantil. El presupuesto anterior se conserva hasta guardar.';return;}
    const b=c.balance||{},base=document.getElementById('mercantile-base');base.replaceChildren(el('strong',`Activos: $ ${money(b.assets)} · corte ${b.year??'—'}-${String(b.month??'—').padStart(2,'0')} · ${b.month===12?'cierre por confirmar':'PRELIMINAR'}`),el('p','Origen: balance mensual disponible en Gestión Financiera. Este valor lo trae el sistema; no lo digites ni lo reemplaces por ingresos o patrimonio.'),el('p',`Pasivo $ ${money(b.liabilities)} · patrimonio $ ${money(b.equity)} · diferencia A − P − E: $ ${money(b.difference)}.`));
    const trace=el('details');trace.append(el('summary','Consultar identificación del balance utilizado'),el('p',b.reference||'Sin balance confirmado'),el('p',b.id||'Pendiente'));base.append(trace);
    const missing=[];if(b.assets==null)missing.push('Balance: solicita a Contabilidad cargar el balance de la sociedad en Gestión Financiera.');if(c.uvb==null||c.minimum==null)missing.push('Parámetros: incorpora los valores oficiales de la vigencia o pulsa «Usar parámetros 2026 como estimación».');for(const e of c.establishments)if(e.jurisdiction==='pending')missing.push(`${e.name}: confirma en el certificado o recibo de renovación qué Cámara lleva su matrícula y la de la sociedad.`);
    box.append(el('h4',`Total anual calculado: $ ${money(calculation?.annual)}`));
    if(missing.length){box.append(el('strong','Para completar el cálculo falta:'));const list=el('ul');for(const m of missing)list.append(el('li',m));box.append(list);}
    box.append(el('p',calculation?.provisional===false?'Parámetros y confirmaciones declarados para la vigencia. Contrasta con la liquidación oficial.':'Resultado presupuestal provisional: los parámetros estimados y el corte sin cierre aprobado no se convierten en datos oficiales al guardar. Puedes conservar una estimación documentada.'));
    const t=el('table');t.className='table table-sm';for(const line of calculation?.lines||[]){const tr=el('tr');tr.append(el('th',line.name),el('td',`$ ${money(line.annual)}`));t.append(tr);}box.append(t);
    const d=calculation?.mercantile_details;if(d?.raw)box.append(el('p',`Sociedad: ${money(c.uvb)} × [${d.fixed} + ${d.variable} × (${money(Number(d.assets))} − ${money(Number(d.lower_cop))}) / 1.000.000]. Sin aproximar (con tope): $ ${money(Number(d.raw))}; derecho aproximado: $ ${money(d.fee)}.`));
    box.append(el('p',`Caja: mes ${c.payment_month}, $ ${money(calculation?.cash_total)}. No se suma de nuevo al gasto. ${c.payment_month>3?'Pago después de marzo: revisar vencimiento y posibles consecuencias.':''}`));
  }
  function renderMercantile(){
    const wrap=document.getElementById('mercantile-fields');if(!wrap)return;wrap.replaceChildren();const c=plan.mercantile_budget;if(!c){showMercantile();return;}
    document.getElementById('account-analysis-detail').hidden=true;document.getElementById('add-account-line').hidden=true;noBudget.closest('label').hidden=true;
    const help={uvb:'UVB = Unidad de Valor Básico, en pesos por unidad. Se obtiene de la resolución anual de MinHacienda y la tabla de Cámara. No es la UVT de la DIAN. El botón de referencia carga $12.110 de 2026, rotulados como estimación para 2027, sin reajuste.',minimum:'SMMLV = salario mínimo mensual legal de la vigencia. Se consulta en el decreto nacional. Aquí solo determina la regla de redondeo del cobro; no es la nómina ni el salario de un empleado. La referencia 2026 es $1.750.905.',forms:'Número de formularios RUES que se prevé que cobre Cámara. Confirma la cantidad en la liquidación o usa el recibo anterior como referencia documentada. No es el número de empleados, inmuebles ni certificados.',certificates:'Certificados de existencia y representación legal que la sociedad necesita comprar. Coloca 0 si no solicitarán ninguno; registra la cantidad prevista si sí los necesitan. No los agregues otra vez si ya están presupuestados en otra cuenta.',registration_certificates:'Certificados de matrícula mercantil que se comprarán, por ejemplo para el establecimiento. No es el número de la matrícula ni el número de renovaciones. Si no se solicitarán, la cantidad es 0.'};
    for(const [key,label]of Object.entries({uvb:'UVB de la vigencia · COP',minimum:'SMMLV de la vigencia · COP',forms:'Cantidad de formularios RUES',certificates:'Cantidad de certificados de existencia',registration_certificates:'Cantidad de certificados de matrícula'}))wrap.append(inputField(c,key,label,'number',{integer:true,min:key==='uvb'||key==='minimum'?1:0,max:key==='uvb'?1000000:key==='minimum'?100000000:100,help:help[key]}));
    wrap.append(inputField(c,'parameter_status','Estado de parámetros y tabla','text',{choices:[['estimated','Estimados / pendientes de verificar'],['verified','Verificados para esta vigencia']],help:'Para una proyección de 2027 con valores de referencia de 2026, deja Estimados. Marca Verificados solo después de contrastar los parámetros y la tabla oficiales aplicables a 2027.'}),inputField(c,'parameter_reference','Fuente, vigencia y soporte de parámetros','textarea',{help:'Identifica documento, año y fecha de consulta. Ejemplo: «Presupuesto 2027 con UVB y salario de 2026, sin reajuste; pendiente tabla oficial 2027». El botón de referencia lo diligencia por ti.'}),inputField(c,'payment_month','Mes de pago','text',{choices:names.map((n,i)=>[String(i+1),n]),help:'Mes en que Tesorería prevé pagar la renovación. Marzo es la referencia del calendario ordinario de renovación; confirma la fecha prevista. Este dato ubica la salida de caja.'}),inputField(c,'allocation','Distribución gerencial del gasto','text',{choices:[['payment','Todo en el mes de pago'],['monthly','Distribuir el gasto en doce meses']],help:'Todo en el mes de pago concentra el presupuesto en ese mes. Doce meses reparte el mismo total anual para gestión. La salida de caja conserva el mes de pago; no se suma nuevamente al gasto.'}));
    // Selects serialize strings; the server normalizes numeric fields.
    const confirm=el('label'),cb=el('input');cb.type='checkbox';cb.checked=c.accounting_confirmed===true;cb.disabled=data.readOnly;cb.addEventListener('change',()=>{c.accounting_confirmed=cb.checked;changed();});confirm.append(cb,document.createTextNode(' Contabilidad confirmó cierre individual aprobado y activos ordinarios reportables en RUES'));const closingHelp=el('small',`Marca solo con confirmación de Contabilidad sobre el cierre del 31 de diciembre de ${Number(c.year)-1}, conciliado y aprobado. Tener noviembre cargado no equivale a cierre aprobado. Si falta esa confirmación, déjala desmarcada y trabaja como estimación.`);closingHelp.className='d-block text-secondary';confirm.append(closingHelp);wrap.append(confirm);
    c.establishments.forEach((e,i)=>{const block=el('div');block.className='border rounded p-3';block.append(inputField(e,'name','Nombre del establecimiento','text',{help:'Copia el nombre que aparece en su certificado de matrícula. SuCasa Inmobiliaria ya está propuesta porque informaste que es un establecimiento de la empresa.'}),inputField(e,'registration','Matrícula del establecimiento','text',{help:'Copia el número de matrícula mercantil de SuCasa del certificado o del recibo de renovación anterior. No es el NIT de la sociedad ni la matrícula inmobiliaria de un predio. Sirve para identificar y evitar duplicados; no determina el importe por sí solo.'}),inputField(e,'jurisdiction','Jurisdicción respecto al domicilio de la sociedad','text',{choices:[['pending','Por confirmar'],['same','Misma jurisdicción de Cámara'],['different','Diferente jurisdicción de Cámara']],help:'Revisa qué Cámara lleva la matrícula de la sociedad y cuál la de SuCasa. Si ambas están registradas en Cámara de Comercio de Cartagena, elige Misma jurisdicción. Si SuCasa pertenece a otra jurisdicción de Cámara, elige Diferente. Si no tienes el certificado o recibo, conserva Por confirmar: el sistema no adivina la tarifa.'}));if(!data.readOnly){const remove=el('button','Quitar establecimiento de la propuesta');remove.type='button';remove.className='btn btn-sm btn-outline-danger mt-2';remove.addEventListener('click',()=>{c.establishments.splice(i,1);renderMercantile();changed();});block.append(remove);}wrap.append(block);});
    if(!data.readOnly){const add=el('button','Agregar otro establecimiento matriculado');add.type='button';add.className='btn btn-sm btn-outline-primary';add.addEventListener('click',()=>{if(c.establishments.length>=50)return;c.establishments.push({name:'',registration:'',jurisdiction:'pending'});renderMercantile();changed();});wrap.append(add);}
    showMercantile();
  }
  async function recalculate(version){
    request?.abort();request=new AbortController();payload();const body=new URLSearchParams(new FormData(form));body.set('action','calculate_account_analysis');
    try{
      const response=await fetch(form.getAttribute('action')||window.location.href,{method:'POST',headers:{Accept:'application/json'},body,signal:request.signal});
      if(response.redirected||!(response.headers.get('content-type')||'').includes('application/json'))throw Error('No se pudo consultar el cálculo. Conserva la propuesta y revisa la sesión.');
      const result=await response.json();if(!response.ok)throw Error(result.error||'No se pudo calcular.');if(version!==generation)return;
      calculation=result;showCalculation();document.getElementById('account-analysis-status').textContent='Cálculo actualizado. Cambios sin guardar.';
    }catch(error){if(error.name!=='AbortError'&&version===generation)document.getElementById('account-analysis-status').textContent=error.message;}
  }
  function changed(){
    const confirmed=document.getElementById('account-saved-confirmation');if(confirmed)confirmed.hidden=true;
    dirty=true;generation++;calculation=null;showCalculation();clearTimeout(timer);
    document.getElementById('account-analysis-status').textContent='Actualizando cálculo… Cambios sin guardar.';
    const current=generation;timer=setTimeout(()=>recalculate(current),650);
  }
  function inputField(row,key,label,type='number',options={}){
    const currency=type==='number'&&moneyKeys.has(key)&&!options.choices;
    const wrap=el('label',label),node=el(options.choices?'select':type==='textarea'?'textarea':'input');wrap.className='form-label';node.className=options.choices?'form-select':'form-control';
    node.setAttribute('aria-label',label);node.disabled=data.readOnly||noBudget?.checked===true;
    if(options.choices){for(const [value,text]of options.choices){const option=el('option',text);option.value=value;node.append(option);}}
    else if(type==='textarea'){node.rows=2;node.maxLength=4000;}
    else {node.type=currency?'text':type;if(currency){node.inputMode='decimal';node.maxLength=35;}else if(type==='number'){node.min=String(options.min??0);node.max=String(options.max??1e10);node.step=options.integer?'1':'any';}else node.maxLength=options.maxLength??200;}
    node.required=options.required??false;node.value=currency&&row[key]!==null&&row[key]!==undefined?money(row[key]):row[key]??'';
    node.addEventListener(options.choices?'change':'input',()=>{
      const value=currency?readMoney(node.value):null,previousMethod=row.method;
      if(currency)node.setCustomValidity(value!==null&&(!Number.isFinite(value)||value<0||value>1e10)?'Escribe un valor en COP válido, por ejemplo 300.000.000 o 300.000.000,50. Máximo 10.000.000.000.':'');
      row[key]=currency?(Number.isFinite(value)?value:null):type==='number'&&!options.choices?(node.value===''?null:Number(node.value)):node.value;
      if(key==='method'&&row.method==='annual_payment'&&previousMethod!=='annual_payment'){
        if(previousMethod==='quantity_annual')row.prior_amount=row.quantity!=null&&row.unit_price!=null?Math.round(Number(row.quantity)*Number(row.unit_price)*100)/100:null;
        else if(previousMethod!=='annual')row.prior_amount=null;
        let month=Number(row.payment_month);if(!Number.isInteger(month)||month<1||month>12)month=row.months?.length===1?row.months[0]:null;
        row.payment_month=month;row.months=month==null?[]:[Number(month)];row.payment_frequency='annual';
      }
      if(key==='payment_month'&&row.method==='annual_payment'){const m=Number(node.value);row.payment_month=node.value===''?null:m;row.months=Number.isInteger(m)&&m>=1&&m<=12?[m]:[];}
      if(options.rerender)render(options.index);changed();
    });
    if(currency)node.addEventListener('blur',()=>{if(node.validity.valid&&row[key]!==null)node.value=money(row[key]);});
    wrap.append(node);if(currency){const hint=el('small','COP · separador de miles y hasta dos decimales');hint.className='text-secondary d-block';wrap.append(hint);}if(options.help){const hint=el('small',options.help);hint.className='d-block text-secondary mt-1';hint.id=`account-field-help-${++fieldHelpSequence}`;node.setAttribute('aria-describedby',hint.id);node.title=options.help;wrap.append(hint);}return wrap;
  }
  function permitCalculatorFields(row,index){
    const box=el('div');box.className='border rounded p-3 my-3';const p=row.permit,c=p?.calculator;
    if(!c||c.model==='manual'){
      if(!data.readOnly&&data.permitCalculatorDefaults?.[p.key]){const b=el('button','Calcular desde las bases y tarifas del concepto');b.type='button';b.className='btn btn-outline-primary';b.addEventListener('click',()=>{p.calculator=JSON.parse(JSON.stringify(data.permitCalculatorDefaults[p.key]));row.method='annual';row.increase_pct=0;render(index);changed();});box.append(b);}return box;
    }
    box.append(el('h4','Bases y origen del cobro'));const fields=el('div');fields.className='account-fields';
    const hints={
      uvt:'Valor en pesos de una UVT del año de referencia, según resolución DIAN. Referencia incorporada: $52.374 en 2026. No es la UVB de Cámara de Comercio. Cf = 10,01 UVT y Cv = 20,02 UVT.',
      reference_year:'Año al que corresponde la UVT o tarifa del soporte consultado. No cambies solamente el año para presentar una referencia antigua como tarifa oficial nueva.',
      projection_pct:c.model==='raa'?'Aumento presupuestal que estima el analista sobre la tarifa de referencia. Ejemplo: 7 significa multiplicar la tarifa por 1,07. No convierte la proyección en una tarifa oficial.':'Aumento presupuestal sobre la UVT de referencia. Ejemplo: 7 significa UVT de referencia × 1,07 antes de calcular los cargos. Si ingresas directamente una UVT ya actualizada, no aumentes de nuevo el mismo valor.',
      m:'Factor municipal de la fórmula de expensas. La referencia normativa de Cartagena es 0,90; no es un porcentaje ni un valor de factura. Verifica la fuente oficial si cambia el municipio o la regla.',
      vat_pct:'Tarifa de IVA que aparece en la cotización o liquidación. Ingresa precio neto y este IVA por separado. Escribe 0 solo si el soporte indica que no aplica; no vuelvas a agregar IVA a un precio que ya lo contiene.',
      nonrecoverable_vat_pct:'Contabilidad indica qué parte del IVA constituye costo: 0 si todo es recuperable; 100 si todo es costo; un porcentaje intermedio si corresponde. Costo presupuestado = valor neto + IVA × este porcentaje / 100. No es la tarifa del IVA.',
      predominant:'El arquitecto y el cuadro de áreas identifican el uso predominante de la licencia. El cargo fijo usa el factor i de este uso una sola vez; los cargos variables se calculan por cada uso.',
      work_budget:'Presupuesto técnico de la obra sin terreno, sustentado por cantidades y precios. No copies automáticamente el total de financiación ni el total de inversión: Contabilidad confirma qué costos forman la base de delineación.',
      minimum_budget:'Obtén de Hacienda la tabla mínima aplicable por m², destino y estrato. Multiplica cada área por su costo mínimo y suma. El modelo compara ese total con el presupuesto de obra y toma el mayor para el anticipo. Si no hay mínimo aplicable, documenta la revisión antes de registrar 0.',
      final_cost:'Costo final de obra sin terreno, obtenido del cierre técnico y contable. Si la obra no ha terminado, déjalo vacío: el modelo usa la base presupuestada como estimación, no como cierre real.',
      advance_paid:'Valor de anticipos de delineación efectivamente pagados, según recibos de Hacienda y Tesorería. Se descuenta para calcular el saldo. No es el porcentaje ni otro gasto para sumar al impuesto total. Para saldo, registra 0 solo si no se ha pagado anticipo.',
      advance_rate:'Porcentaje sobre la mayor base entre presupuesto y mínimo fiscal. La referencia de los arts. 84–87 del Estatuto de Cartagena es 1,3 %. Verifica la norma y la liquidación aplicables a la vigencia y al proyecto.',
      final_rate:'Porcentaje sobre el costo final, o su estimación mientras no haya cierre. La referencia de Cartagena es 1,5 %. El impuesto total no se vuelve a sumar al anticipo: el saldo descuenta lo ya pagado.',
      charge:'Selecciona qué vas a presupuestar: impuesto total del proyecto, solo pago del anticipo o saldo pendiente al cierre. No crees otro renglón con el mismo impuesto total más el anticipo, porque duplicaría el cobro.',
      minimum_checked:'Marca después de consultar a Hacienda o revisar el soporte de la base mínima por área, destino y estrato. Tener un presupuesto de construcción no acredita por sí solo esta revisión.',
      land_excluded:'Confirma que el valor del lote no está incluido en las bases de obra que ingresaste. La base de delineación se refiere a la obra, no al precio del terreno.',
      base_mode:'Con expensas vinculadas, el sistema toma la base del concepto Curaduría de este mismo modelo; confirma que sea el mismo proyecto. El soporte territorial debe indicar si usa valor neto o con IVA. Si no está claro, conserva Por confirmar. La opción manual usa la base documentada en el campo siguiente.',
      base:'Solo se usa si elegiste Base de la liquidación territorial documentada. Copia la base gravable del soporte, no el valor de la estampilla. Con expensas vinculadas, déjalo vacío: el sistema obtiene la base automáticamente.',
      rate:'Porcentaje aplicable a la base de expensas o trámite según el soporte territorial. La referencia de Cartagena para licencias / nomenclatura es 1 %. Escribe 1, no 0,01 ni el importe en pesos. Verifica vigencia, exenciones e IVA en la liquidación.',
      included:'Marca únicamente si el mismo cobro de Pro Cultura ya está incluido en otro concepto presupuestado. El modelo aporta cero para no repetirlo. Identifica en observaciones dónde está incluido.',
      era:'Consulta el certificado RAA del avaluador: allí se identifica su Entidad Reconocida de Autorregulación (ERA). Selecciona A.N.A. solo si esa es su entidad. No es la Cámara de Comercio ni una afiliación a la Lonja.',
      service:'Elige el servicio que se contratará: mantenimiento, inscripción, reactivación o certificado. Cada uno tiene una tarifa distinta. Si necesitas varios servicios, crea conceptos separados y evita repetir un mantenimiento ya incluido.',
      quantity:c.model==='raa'?'Número de titulares o servicios que pagará la empresa, según el servicio elegido. Ejemplo: 2 avaluadores con una renovación cada uno = cantidad 2. Identifica a quién corresponde en proyecto / titular u observaciones.':'Usa la misma unidad que cotizó el periódico: número de palabras, cm-columna o aviso completo. Si la cotización dice precio por aviso, registra 1 por aviso; no confundas este dato con el número de ediciones.',
      other_fee:'Se usa solo para Otra ERA. Copia la tarifa unitaria del servicio según su cotización o tabla y documenta la fuente. Si seleccionaste A.N.A., el modelo toma la tarifa incorporada y este campo no interviene.',
      unit_price:'Precio neto por la unidad cotizada por el periódico: palabra, cm-columna o aviso completo. Copia el precio del soporte e identifica la unidad en Concepto y soporte. Total neto = unidades × precio unitario × ediciones.',
      editions:'Número de veces que se publicará el aviso, según lo exigido por el trámite y la cotización. Ejemplo: un aviso repetido en dos fechas = 2 ediciones; no multipliques otra vez si el precio ya cubre el paquete completo.',
    };
    const add=(key,label,options={})=>fields.append(inputField(c,key,label,options.choices?'text':'number',{help:hints[key],...options,index}));
    const flag=(key,label)=>{const wrap=el('label'),check=el('input');check.type='checkbox';check.disabled=data.readOnly||noBudget.checked;check.checked=c[key]===true;check.addEventListener('change',()=>{c[key]=check.checked;changed();});wrap.append(check,document.createTextNode(' '+label));if(hints[key]){const help=el('small',hints[key]);help.className='d-block text-secondary mt-1';help.id=`account-field-help-${++fieldHelpSequence}`;check.setAttribute('aria-describedby',help.id);check.title=hints[key];wrap.append(help);}fields.append(wrap);};
    if(c.model==='curator'){
      box.append(el('p','Construcción nueva ordinaria: define el área cubierta de cada uso de una misma unidad estructural, según los planos. El sistema determina i y j; el cargo fijo se cobra una vez según el uso predominante. Para VIS, urbanismo u otras modalidades solicita liquidación específica; no uses este modelo ordinario.'));
      add('uvt','UVT del año de referencia · COP');add('reference_year','Año de referencia de la UVT',{integer:true,min:2000,max:2199});add('projection_pct','Incremento presupuestal de UVT · %',{min:-100,max:300});add('m','Factor municipal m · Cartagena 0,90',{min:.001,max:2});add('vat_pct','IVA de expensas · %',{max:100});add('nonrecoverable_vat_pct','Porcentaje del IVA que es costo no recuperable',{max:100});
      c.segments.forEach((s,i)=>{const group=el('div');group.className='border rounded p-2';group.append(el('strong',`Uso ${i+1}`),inputField(s,'use',`Uso ${i+1} · destino`,'text',{choices:[['housing','Vivienda'],['commercial','Comercio / servicios'],['industrial','Industrial'],['institutional','Institucional']],rerender:true,index,help:'Destino del área según planos y solicitud de licencia. Vivienda usa el estrato para obtener i; comercio, industria e institucional usan su categoría de área. Se calcula el cargo variable de cada uso por separado.'}),inputField(s,'area',`Uso ${i+1} · área cubierta de planos (m²)`,'number',{min:.01,max:1e7,help:'Área cubierta de este uso en el cuadro de áreas aprobado por el arquitecto, para una misma unidad estructural. No es el área del lote ni la suma automática de terrazas, vacíos y cubiertas superpuestas. El modelo obtiene j a partir de Q.'}));if(s.use==='housing')group.append(inputField(s,'stratum',`Uso ${i+1} · estrato según predial / certificado`,'number',{min:1,max:6,integer:true,help:'Estrato del inmueble residencial según predial o certificado de estratificación. No es la calidad de acabados. Factores i: estratos 1–2 = 0,5; 3 = 1; 4 = 1,5; 5 = 2; 6 = 2,5.'}));if(!data.readOnly&&c.segments.length>1){const remove=el('button','Quitar uso');remove.type='button';remove.className='btn btn-sm btn-outline-danger';remove.addEventListener('click',()=>{c.segments.splice(i,1);c.predominant=0;render(index);changed();});group.append(remove);}fields.append(group);});
      add('predominant','Uso predominante para el cargo fijo',{choices:c.segments.map((s,i)=>[String(i),`Uso ${i+1} · ${s.use==='housing'?'vivienda':s.use==='commercial'?'comercio / servicios':s.use==='industrial'?'industrial':'institucional'}`])});
      if(!data.readOnly){const addUse=el('button','Agregar otro uso de la misma unidad estructural');addUse.type='button';addUse.className='btn btn-outline-primary';addUse.addEventListener('click',()=>{if(c.segments.length>=20)return;c.segments.push({use:'commercial',stratum:null,area:null});render(index);changed();});fields.append(addUse);}
      box.append(el('p','Fuente: Decreto 1890 de 2021 / SNR. Cf = 10,01 UVT; Cv = 20,02 UVT; m = 0,90 en Cartagena. Referencia 2026: UVT $52.374. Si se usa para 2027 es una estimación hasta verificar la UVT y las tarifas. El IVA recuperable no debe cargarse como gasto: Contabilidad determina el porcentaje no recuperable (0 a 100).'));
    }else if(c.model==='delineation'){
      add('work_budget','Presupuesto de obra sin terreno · COP');add('minimum_budget','Mínimo fiscal: áreas × costos oficiales por m² · COP');add('final_cost','Costo final de obra · COP (vacío: usa estimación)');add('advance_paid','Anticipo efectivamente pagado · COP');add('advance_rate','Tarifa anticipo · % (referencia 1,3)',{max:100});add('final_rate','Tarifa impuesto final · % (referencia 1,5)',{max:100});add('charge','Concepto a presupuestar de esta obligación',{choices:[['total','Impuesto total del proyecto, sin sumar anticipo otra vez'],['advance','Solo pago del anticipo previsto'],['balance','Solo saldo pendiente al cierre']]});flag('land_excluded','Confirmo que la base excluye el terreno');flag('minimum_checked','Revisé la tabla mínima de Hacienda por área, destino y estrato; documenté el soporte');
      box.append(el('p','Base: presupuesto técnico de obra y mínimos fiscales del Distrito. No equivale automáticamente al costo total de inversión. Si Hacienda no ha publicado mínimo aplicable, registra 0 solo tras verificarlo y explica la fuente. Arts. 84–87 del Estatuto de Cartagena: 1,3 % anticipo, 1,5 % final; la diferencia descuenta lo ya pagado. Revisa régimen especial y recargo de andamios si aplica.'));
    }else if(c.model==='culture'){
      add('base_mode','Origen de la base Pro Cultura',{choices:[['pending','Confirmar base en la liquidación'],['curator_net','Expensas calculadas en esta cuenta, sin IVA'],['curator_gross','Expensas calculadas en esta cuenta, con IVA'],['manual','Base de la liquidación territorial documentada']]});add('base','Base documentada si no se vincula a expensas · COP');add('rate','Tarifa Pro Cultura · % (referencia 1)',{max:100});flag('included','El cobro ya está incluido en otro concepto: no sumarlo de nuevo');
      box.append(el('p','Cartagena: arts. 208(f), 209 y 210(f). Para solicitudes de licencia / nomenclatura, la base son las expensas o el cobro del trámite y la tarifa publicada es 1 %. Selecciona expresamente si la base incluye IVA, según el soporte. La vinculación toma el concepto Curaduría de este modelo; verifica que corresponda al mismo proyecto.'));
    }else if(c.model==='raa'){
      add('era','ERA del avaluador',{rerender:true,choices:[['pending','Por confirmar'],['ana','A.N.A. · tarifas publicadas 2026'],['other','Otra ERA · tarifa según soporte']]});add('service','Servicio a presupuestar',{choices:[['renewal','Mantenimiento anual · $1.046.260 en 2026'],['registration','Inscripción inicial · $1.241.450 en 2026'],['reactivation','Reactivación · $246.000 en 2026'],['third_certificate','Certificado para terceros · $21.000 en 2026'],['inactive_certificate','Certificado de inactivo · $123.000 en 2026'],['active_certificate','Certificado de activo A.N.A. · $0 en 2026']]});add('quantity','Número de titulares o servicios a cargo de la empresa',{integer:true});add('other_fee','Tarifa de otra ERA · COP');add('projection_pct','Incremento presupuestal sobre tarifa de referencia · %',{min:-100,max:300});if(c.era==='ana')c.reference_year=2026;else add('reference_year','Año de referencia de tarifa',{min:2000,max:2199,integer:true});box.append(el('p','Origen: tabla A.N.A. vigente desde febrero de 2026. Se usa solo si el titular está inscrito por esa ERA. Para 2027 la proyección es presupuestal; confirma la nueva tabla. Registra el titular y la entidad en soporte / observaciones.'));
    }else if(c.model==='press'){
      add('quantity','Unidades por aviso: palabras, cm-columna o aviso completo');add('unit_price','Tarifa comercial por unidad según cotización · COP');add('editions','Número de ediciones / publicaciones',{integer:true});add('vat_pct','IVA según la cotización · % (0 si no aplica)',{max:100});add('nonrecoverable_vat_pct','Porcentaje del IVA que es costo no recuperable',{max:100});box.append(el('p','Origen del precio: cotización del periódico, identificando fecha, formato y unidad en el soporte. El trámite puede exigir el aviso; no existe una tarifa legal única para todos los periódicos. No vuelvas a sumar IVA si el precio ingresado ya lo incluye: registra precio neto y su IVA por separado.'));
    }
    box.append(fields);
    if(!data.readOnly){const manual=el('button','Usar importe de una liquidación / cotización documentada');manual.type='button';manual.className='btn btn-sm btn-outline-secondary mt-3';manual.addEventListener('click',()=>{p.calculator={model:'manual'};row.method='annual';row.prior_amount=null;render(index);changed();});box.append(manual);}
    return box;
  }
  function removeConcept(index){
    const row=plan.rows[index],last=plan.rows.length===1,feedback=document.getElementById('account-concept-feedback');
    feedback.replaceChildren();feedback.hidden=false;
    feedback.append(el('p',last?`¿Eliminar «${row.name||'Concepto'}»? Es el único concepto: al guardar, esta cuenta quedará en $0 para los doce meses. El historial anterior se conserva.`:`¿Eliminar «${row.name||'Concepto'}» del presupuesto? El cambio se aplicará al pulsar Guardar cuenta y el historial anterior se conserva.`));
    const confirm=el('button',last?'Eliminar y dejar cuenta en $0':'Confirmar eliminación'),cancel=el('button','Cancelar');
    confirm.type=cancel.type='button';confirm.className='btn btn-sm btn-danger me-2';cancel.className='btn btn-sm btn-outline-secondary';
    cancel.addEventListener('click',()=>{feedback.hidden=true;});
    confirm.addEventListener('click',()=>{
      removedConcept={row:plan.rows.splice(index,1)[0],index,noBudgetBefore:noBudget.checked};
      if(last)noBudget.checked=true;
      render();changed();feedback.replaceChildren(el('span','Concepto eliminado de la propuesta. Pulsa Guardar cuenta para aplicar el cambio. '));
      const undo=el('button','Deshacer eliminación');undo.type='button';undo.className='btn btn-sm btn-outline-primary';
      undo.addEventListener('click',()=>{if(!removedConcept)return;const removed=removedConcept;removedConcept=null;plan.rows.splice(Math.min(removed.index,plan.rows.length),0,removed.row);noBudget.checked=removed.noBudgetBefore;render(removed.index);changed();feedback.hidden=true;});feedback.append(undo);
    });
    feedback.append(confirm,cancel);feedback.scrollIntoView({block:'nearest'});
  }
  function render(openIndex){
    if(data.payroll)return;
    const body=document.getElementById('account-analysis-lines');const opened=openIndex??[...body.querySelectorAll('details.account-line')].findIndex(n=>n.open);body.replaceChildren();
    document.getElementById('account-analysis-detail').hidden=noBudget.checked;
    if(plan.mercantile_budget){renderMercantile();return;}
    plan.rows.forEach((row,i)=>{
      row.method??='monthly';row.months??=Array.from({length:12},(_,i)=>i+1);row.increase_pct??=0;row.participation_pct??=100;row.adjust_from??=1;row.base_source??='manual';row.base_account??='all';row.payment_frequency??='monthly';
      const card=el('details');card.className='account-line';card.open=i===opened;
      const header=el('summary');const title=el('span',row.name||`Concepto ${i+1}`);title.id=`account-line-name-${i}`;const value=el('span','');value.id=`account-line-value-${i}`;value.className='account-result ms-3';header.append(title,value);card.append(header);
      if(row.permit){const badge=el('span');badge.id=`permit-status-${i}`;header.append(badge);}
      if(!data.readOnly){
        const actions=el('span');actions.className='d-inline-flex gap-2 ms-3';
        const edit=el('button','Editar concepto'),remove=el('button','Eliminar concepto');edit.type=remove.type='button';edit.className='btn btn-sm btn-outline-primary';remove.className='btn btn-sm btn-outline-danger';
        edit.disabled=remove.disabled=noBudget.checked;
        edit.addEventListener('click',event=>{event.preventDefault();event.stopPropagation();card.open=true;card.querySelector('input,textarea,select')?.focus();});
        remove.addEventListener('click',event=>{event.preventDefault();event.stopPropagation();removeConcept(i);});
        actions.append(edit,remove);header.append(actions);
      }
      card.addEventListener('toggle',()=>{if(card.open)for(const other of body.children)if(other!==card)other.open=false;});
      card.append(el('p',data.readOnly?'Versión histórica: los campos son de solo consulta.':'Modifica los campos y pulsa Guardar cuenta para actualizar el presupuesto. Los cambios conservan las versiones anteriores.'));
      const fields=el('div');fields.className='account-fields mt-3';
      const derived=row.permit?.calculator&&row.permit.calculator.model!=='manual';if(derived)row.method='annual';
      fields.append(inputField(row,'name',row.permit?'Nombre del trámite / servicio':'Nombre / accionista / tercero','text',{required:true,help:row.permit?'Identifica el cobro concreto, por ejemplo expensas de licencia, publicación de aviso o mantenimiento RAA. Usa una fila por obligación; no repitas el mismo cobro en otros conceptos.':undefined}),inputField(row,'variable','Nombre de variable (opcional)','text',{maxLength:100,help:row.permit?'Es una etiqueta para reconocer el supuesto o servicio, por ejemplo «licencia proyecto Manga». No es un número ni una base necesaria para calcular; puedes dejarla vacía.':undefined}),inputField(row,'description','Concepto y soporte','textarea',{required:true,help:row.permit?'Describe qué cubre el trámite, su unidad y el soporte: cotización, liquidación, planos o norma. Especifica qué incluye el importe para evitar repetir IVA, estampillas u otros cargos.':undefined}));
      if(!derived)fields.append(inputField(row,'method','Método de cálculo','text',{choices:Object.entries(data.methods),rerender:true,index:i}));
      const permitOptional=row.permit&&(row.permit.status==='pending'||row.permit.status==='not_applicable'||row.permit.destination!=='expense');
      if(row.permit){
        const p=row.permit;
        fields.append(inputField(p,'authority','Entidad / periódico / ERA','text',{help:'Nombre de quien cobra o expide el soporte: curaduría, Hacienda, periódico o ERA. Tómalo de la cotización o liquidación; no lo deduzcas del nombre de la cuenta.'}),inputField(p,'project','Trámite, proyecto o titular','text',{help:'Indica a qué proyecto, licencia o titular corresponde el cobro. En RAA identifica al avaluador; en curaduría, el proyecto de los planos. Debe coincidir con la base y el soporte usados.'}),inputField(p,'reference','Referencia, fecha y fuente de tarifa','textarea',{help:'Anota número y fecha de cotización / liquidación, página o enlace de la tarifa, año y documento de áreas o costos. Si usas una tarifa anterior para proyectar, di qué año es y qué incremento aplicaste.'}),inputField(p,'status','Estado del soporte','text',{choices:[['pending','Pendiente · faltan datos'],['estimated','Estimado'],['quoted','Cotizado / liquidado'],['not_applicable','No aplica este año']],rerender:true,index:i,help:'Pendiente mantiene el total incompleto, aunque hayas digitado algunos números. Usa Estimado para supuestos documentados; Cotizado / liquidado cuando tengas entidad y referencia del soporte. No aplica registra cero y requiere explicación.'}),inputField(p,'destination','Destino del costo','text',{choices:[['pending','Por definir'],['expense','Gasto de la cuenta 51401505'],['investment','Inversión / construcción · fuera de esta cuenta'],['third_party','A cargo de un tercero · fuera de esta cuenta']],rerender:true,index:i,help:'Contabilidad indica quién asume el costo y dónde se presupuesta. Solo Gasto de la cuenta 51401505 suma aquí. Inversión / construcción y A cargo de un tercero se documentan sin repetir gasto; Por definir mantiene el total pendiente.'}));
      }
      const method=row.method;
      if(!derived&&['monthly','annual','annual_payment'].includes(method))fields.append(inputField(row,'prior_amount',method==='monthly'?'Valor mensual de referencia':'Valor anual de referencia','number',{required:!permitOptional,help:method==='annual_payment'?'Ingresa el valor del año completo de la póliza, SOAT, factura o cotización. El sistema lo lleva al mes de pago elegido; no es una cuota mensual.':undefined}));
      if(method==='annual_payment')fields.append(inputField(row,'payment_month','Mes de pago / renovación','text',{choices:[['','Selecciona el mes del pago anual'],...names.map((name,i)=>[String(i+1),`${i+1} - ${name}`])],required:!permitOptional,help:'Elige el mes en que pagarás el importe completo. Ejemplo: si el SOAT vence y se paga en abril, elige 4 - Abr. Los otros once meses tendrán cero para este concepto.'}));
      if(method.startsWith('quantity'))fields.append(inputField(row,'quantity',method==='quantity_annual'?'Cantidad total del año':'Cantidad por mes','number',{required:!permitOptional}),inputField(row,'unit_price','Precio por unidad','number',{required:!permitOptional}));
      if(method.startsWith('percentage')){
        if(row.permit)fields.append(inputField(row.permit,'rate_unit','Unidad de la tarifa','text',{choices:[['percent','Porcentaje (%)'],['permille','Por mil (‰)']],rerender:true,index:i}));
        fields.append(inputField(row,'base_source','Origen de la base','text',{choices:[['manual','Base definida en este concepto'],['income_budget','Presupuesto de ingresos guardado']],rerender:true,index:i}),inputField(row,'rate_pct',row.permit?'Tarifa sobre la base':'Porcentaje sobre la base','number',{max:row.permit?.rate_unit==='permille'?1000:100,required:!permitOptional}));
        if(row.base_source==='income_budget')fields.append(inputField(row,'base_account','Cuenta de ingresos base','text',{choices:[['all','Todos los ingresos'],...data.incomeAccounts.map(a=>[a.code,`${a.code} - ${a.name}`])]}));
        else fields.append(inputField(row,'base_amount',method==='percentage_annual'?'Base anual':'Base de cada mes','number',{required:!permitOptional}));
      }
      if(method==='depreciation'){
        row.accumulated_depreciation??=0;row.residual_value??=0;row.asset_start_month??=1;
        fields.append(inputField(row,'asset_cost','Costo del activo sin terrenos','number',{required:true}),inputField(row,'accumulated_depreciation','Depreciación acumulada al inicio','number',{required:true}),inputField(row,'residual_value','Valor residual','number',{required:true}),inputField(row,'remaining_months','Vida restante (meses)','number',{min:1,max:1200,integer:true,required:true}),inputField(row,'asset_start_month','Primer mes a depreciar en el año','number',{min:1,max:12,integer:true,required:true}));
        const help=el('p','Saldo a depreciar = costo − depreciación acumulada − residual. Se distribuye por la vida restante, por meses completos, hasta agotar el saldo.');help.className='small text-secondary';fields.append(help);
      }else{
        if(!derived)fields.append(inputField(row,'increase_pct','Incremento %','number',{min:-100,max:300,required:true}));
        if(['monthly','quantity_monthly','percentage_monthly'].includes(method))fields.append(inputField(row,'adjust_from','Aplicar incremento desde el mes','text',{choices:names.map((n,m)=>[String(m+1),`${m+1} - ${n}`])}));
      }
      fields.append(inputField(row,'participation_pct','Participación % (100 si es todo el costo)','number',{max:100,required:true,help:row.permit?'Porción del costo que asume la empresa, según acuerdo o soporte. 100 significa el costo completo; 50 significa la mitad. No es la tarifa del tributo, el porcentaje de IVA ni un incremento.':undefined}));
      if(method!=='annual_payment')fields.append(inputField(row,'payment_frequency','Periodicidad de pago (informativa)','text',{choices:[['monthly','Mensual'],['quarterly','Trimestral'],['semiannual','Semestral'],['annual','Anual'],['other','Otra: describir en observaciones']]}));
      card.append(fields);
      if(row.permit)card.append(permitCalculatorFields(row,i));
      const lesson=data.methodAcademy?.[method];
      if(lesson&&!row.permit){
        const academy=el('details');academy.className='border rounded p-3 mt-3';academy.append(el('summary','Academia de este método · definición, fórmula y ejemplo'));
        const dl=el('dl');dl.className='small mt-3 mb-0';
        for(const [key,label]of Object.entries({definition:'Definición',use:'Cuándo usarlo',formula:'Fórmula',fields:'Qué significan los campos',example:'Ejemplo',scope:'Alcance y límites'}))dl.append(el('dt',label),el('dd',lesson[key]));
        academy.append(dl);card.append(academy);
      }
      const months=el('div');months.className='d-flex gap-3 flex-wrap my-3';months.append(el('strong',method==='annual_payment'?'Pago único: todo el valor anual se carga al mes de pago seleccionado.':['annual','quantity_annual','percentage_annual'].includes(method)?'Distribuir el total en:':'Meses presupuestados:'));
      if(method!=='annual_payment')names.forEach((name,index)=>{const label=el('label'),check=el('input');check.type='checkbox';check.disabled=data.readOnly||noBudget.checked;check.checked=row.months.includes(index+1);check.addEventListener('change',()=>{row.months=check.checked?[...row.months,index+1].sort((a,b)=>a-b):row.months.filter(m=>m!==index+1);changed();});label.append(check,document.createTextNode(' '+name));months.append(label);});card.append(months);
      if(row.permit){const help=el('p','Meses: usa el calendario previsto del trámite o pago. Con método anual, seleccionar solo abril lleva todo el importe a abril; seleccionar varios meses reparte el mismo total entre ellos. Elegir un mes no significa una licencia adicional.');help.className='small text-secondary';card.append(help);}
      card.append(inputField(row,'observations','Observaciones del concepto','textarea',{help:row.permit?'Explica supuestos, ajustes, exclusiones, responsable de confirmar y qué falta cotizar. Si el cobro está incluido en construcción o en otro concepto, identifica dónde para no duplicarlo. No necesitas sustituir las observaciones ya digitadas.':undefined}));
      if(row.permit){const help=el('a','Consultar academia de trámites y licencias');help.href='#permit-academy';help.addEventListener('click',()=>{document.getElementById('permit-academy').open=true;});card.append(help);}
      const results=el('div');results.className='d-flex gap-4 flex-wrap mt-3';const monthly=el('strong'),annual=el('strong');monthly.id=`account-monthly-${i}`;annual.id=`account-annual-${i}`;const m=el('span','Promedio por mes activo: '),a=el('span','Total año: ');m.append(monthly);a.append(annual);results.append(m,a);card.append(results);
      const explanation=el('p');explanation.id=`account-line-explanation-${i}`;explanation.className='small mt-3 mb-0';card.append(explanation);
      const warning=el('p','');warning.id=`account-line-warning-${i}`;warning.className='small text-warning mt-2';card.append(warning);
      body.append(card);
    });
  }
  document.getElementById('add-account-line')?.addEventListener('click',()=>{if(plan.rows.length>=100)return;noBudget.checked=false;removedConcept=null;document.getElementById('account-concept-feedback').hidden=true;const row={name:'',description:'',observations:'',method:'monthly',prior_amount:null,increase_pct:0,months:Array.from({length:12},(_,i)=>i+1)};if(data.account==='51401505')row.permit={key:'',authority:'',project:'',reference:'',status:'pending',destination:'pending',rate_unit:'percent'};plan.rows.push(row);render(plan.rows.length-1);changed();});
  document.getElementById('add-permit-model')?.addEventListener('click',()=>{
    const keys=new Set(plan.rows.map(r=>r.permit?.key).filter(Boolean)),missing=data.permitTemplates.filter(r=>!keys.has(r.permit.key));
    const status=document.getElementById('permit-model-status');
    if(plan.rows.length+missing.length>100){status.textContent='El modelo superaría el máximo de 100 conceptos.';return;}
    if(!missing.length){status.textContent='Los conceptos del modelo ya están agregados. Puedes editarlos.';return;}
    noBudget.checked=false;const start=plan.rows.length;plan.rows.push(...JSON.parse(JSON.stringify(missing)));
    if(!foundation.value.trim())foundation.value='Trámites y licencias de la empresa por obligación, entidad, vigencia y soporte. Se calcula cada concepto por valor anual, cantidad por tarifa o base por tarifa; solo el destino Gasto de esta cuenta se incorpora al P&G. Inversiones y costos de terceros se documentan sin duplicarlos.';
    status.textContent=`${missing.length} conceptos agregados sin importes asumidos. Completa los datos y guarda la cuenta.`;render(start);changed();
  });
  document.getElementById('activate-mercantile')?.addEventListener('click',()=>{if(plan.mercantile_budget)return;plan.mercantile_budget=JSON.parse(JSON.stringify(data.mercantileDefaults));plan.rows=[];noBudget.checked=false;if(!foundation.value.trim())foundation.value='Renovación mercantil de sociedad y establecimientos por activos ordinarios, tabla Decreto 045 de 2024 y parámetros de la vigencia. Corte identificado de Gestión Financiera; estimación hasta validar cierre y tarifas.';render();changed();});
  document.getElementById('mercantile-reference-2026')?.addEventListener('click',()=>{if(!plan.mercantile_budget)document.getElementById('activate-mercantile').click();const c=plan.mercantile_budget;c.uvb=12110;c.minimum=1750905;c.parameter_status='estimated';c.parameter_reference='Referencia oficial 2026, sin reajuste; ESTIMACIÓN para '+c.year+'. Tabla: Decreto 045 de 2024 / Cámara de Comercio de Cartagena 2026.';renderMercantile();changed();});
  document.getElementById('refresh-mercantile-balance')?.addEventListener('click',async()=>{try{const response=await fetch(window.location.href,{cache:'no-store'});if(!response.ok)throw Error('No se pudo consultar el balance.');const doc=new DOMParser().parseFromString(await response.text(),'text/html'),fresh=JSON.parse(doc.getElementById('account-analysis-data').textContent);if(!fresh.mercantileDefaults)throw Error('La sesión cambió; actualiza la cuenta.');if(!plan.mercantile_budget)document.getElementById('activate-mercantile').click();plan.mercantile_budget.balance=fresh.mercantileDefaults.balance;plan.mercantile_budget.accounting_confirmed=false;renderMercantile();changed();}catch(e){document.getElementById('account-analysis-status').textContent=e.message;}});
  foundation.addEventListener('input',changed);observations.addEventListener('input',changed);noBudget?.addEventListener('change',()=>{render();changed();});
  form.addEventListener('submit',event=>{
    if(saving||data.readOnly){event.preventDefault();return;}
    const invalid=form.querySelector(':invalid');if(invalid){const card=invalid.closest('details');if(card)card.open=true;event.preventDefault();invalid.reportValidity();return;}
    payload();dirty=false;saving=true;generation++;request?.abort();clearTimeout(timer);
    document.querySelectorAll('[data-save-account]').forEach(button=>{button.disabled=true;button.textContent='Guardando cuenta…';});
    document.getElementById('account-analysis-status').textContent='Guardando en el servidor…';
  });
  window.addEventListener('pageshow',()=>{saving=false;document.querySelectorAll('[data-save-account]').forEach(button=>{button.disabled=false;button.textContent='Guardar cuenta';});});
  window.addEventListener('beforeunload',event=>{if(dirty){event.preventDefault();event.returnValue='';}});
  document.getElementById('copy-board-minutes')?.addEventListener('click',async()=>{
    const model=document.getElementById('board-minutes-model'),status=document.getElementById('board-model-status');
    try{await navigator.clipboard.writeText(model.value);status.textContent='Modelo copiado. Completa los campos antes de someterlo a aprobación.';}
    catch{model.focus();model.select();status.textContent='Texto seleccionado. Usa Ctrl+C o descarga el modelo.';}
  });
  render(plan.rows.length===1?0:undefined);showCalculation();
})();
