      const periodDataElement = document.getElementById('period-indicator-data');
      if (periodDataElement && typeof Chart !== 'undefined') {
        const periods = JSON.parse(periodDataElement.textContent);
        const selector = document.getElementById('period-indicator-select');
        const esc = text => String(text ?? '').replace(/[&<>"']/g, character => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[character]));
        const number = value => value === null || value === undefined ? 'Sin base' : new Intl.NumberFormat('es-CO',{maximumFractionDigits:2}).format(value);
        const table = (head,rows) => '<table class="table table-sm"><thead><tr>'+head.map(text=>'<th>'+esc(text)+'</th>').join('')+'</tr></thead><tbody>'+rows.map(row=>'<tr>'+row.map(cell=>'<td>'+cell+'</td>').join('')+'</tr>').join('')+'</tbody></table>';
        const variables = cut => (cut?.variables || []).map(variable=>esc(variable.codigo)+' = '+number(variable.valor)+' <span class="text-muted">('+esc(variable.origen)+')</span>').join('<br>');
        let monthlyChart, yearlyChart;
        const render = () => {
          const entry = periods.indicators[selector.value]; if (!entry) return;
          const current = entry.current, previous = entry.previous;
          const format = value => current.validation_pending&&(value===null||value===undefined)?'Pendiente de validar':number(value)+(value===null||value===undefined?'':(' '+current.unit));
          const currentValues=periods.months.map((_,index)=>current.series[index+1]??null);
          const previousValues=periods.months.map((_,index)=>previous.series?.[index+1]??null);
          const terms=current.terminology;const terminology=terms?'<div class="small text-muted my-2"><div><strong>ES:</strong> '+esc(terms.spanish)+'</div><div><strong>EN:</strong> <span lang="en">'+esc(terms.english)+'</span></div><div>'+esc(terms.measures)+'</div></div>':'';
          document.getElementById('period-indicator-operation').innerHTML='<strong>'+esc(current.name)+': '+format(current.cut.value)+'</strong>'+terminology+'<br><code>'+esc(current.cut.formula)+'</code><br>'+variables(current.cut)+'<br>'+esc(current.cut.reason);
          const chartOptions={responsive:true,maintainAspectRatio:false,scales:{y:{title:{display:true,text:current.unit}}},plugins:{tooltip:{callbacks:{label:context=>context.dataset.label+': '+format(context.parsed.y)}}}};
          monthlyChart?.destroy();yearlyChart?.destroy();
          monthlyChart=new Chart(document.getElementById('period-indicator-monthly'),{type:'line',data:{labels:periods.months,datasets:[
            {label:String(periods.year),data:currentValues,borderColor:'#2563eb',backgroundColor:'#2563eb',spanGaps:false,tension:0},
            {label:String(periods.previous),data:previousValues,borderColor:'#ea580c',backgroundColor:'#ea580c',spanGaps:false,tension:0}
          ]},options:chartOptions});
          yearlyChart=new Chart(document.getElementById('period-indicator-yearly'),{type:'line',data:{labels:entry.history.map(point=>point.label),datasets:[{label:current.name,data:entry.history.map(point=>point.value),borderColor:'#2563eb',backgroundColor:'#2563eb',spanGaps:false,tension:0}]},options:chartOptions});
          window.IndicatorGoalTracking?.render(selector.value,monthlyChart,yearlyChart);
          document.getElementById('period-indicator-month-table').innerHTML=table(['Corte',String(periods.year),String(periods.previous),'Bases del año consultado'],periods.months.map((month,index)=>[esc(month),format(currentValues[index]),format(previousValues[index]),variables(current.cuts[index+1])]));
          document.getElementById('period-indicator-year-table').innerHTML=table(['Período','Valor','Disponibilidad y metodología'],entry.history.map(point=>[esc(point.label),format(point.value),esc(point.reason)]));
          document.getElementById('period-indicator-trace').innerHTML=(current.trace_keys||[]).map(key=>periods.trace_pool[key]).map(component=>{
            const accountRows=(component.months||[]).map(month=>{
              const accounts=month.accounts||[];
              const accountDetail=accounts.length?'<details><summary>Ver '+accounts.length+' cuentas</summary>'+table(['Cuenta','Nombre','Clasificación y origen','Saldo / resultado','Signo','Contribución'],accounts.map(account=>[esc(account.code),esc(account.name),esc(account.balance_class||'')+' '+esc(account.classification_origin||''),number(account.value),account.sign<0?'−1':'+1',number(account.contribution)]))+'</details>':'Sin auxiliares contables: consultar la fuente o parámetro indicado.';
              return [esc(periods.months[month.month-1]||month.month),number(month.value),accountDetail];
            });
            return '<details class="border rounded p-2 mb-2"><summary>'+esc(component.code)+' · '+number(component.value)+'</summary><p class="mt-2">'+esc(component.mode)+'</p>'+(component.sum===null||component.sum===undefined?'':'<p>Operación: '+number(component.sum)+' / '+number(component.divisor)+' = '+number(component.value)+'</p>')+table(['Mes','Valor que aporta el mes','Origen'],accountRows)+'</details>';
          }).join('') || 'La fórmula no tiene auxiliares disponibles; revisar su parametrización.';
        };
        selector.addEventListener('change',render);render();
      }
