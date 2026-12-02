(function () {
  'use strict';
  document.addEventListener('DOMContentLoaded', function () {
    const root = document.getElementById('dividendos-simulador');
    if (!root) return;
    const find = id => document.getElementById('ds-' + id);
    const form = find('form');
    const monthNames = ['Ene','Feb','Mar','Abr','May','Jun','Jul','Ago','Sep','Oct','Nov','Dic'];
    const currency = new Intl.NumberFormat('es-CO', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    const cop = value => value === null ? 'Sin supuesto tributario' : '$' + currency.format(value);
    let chart = null;
    let example = false;
    const fields = {year:'año del ejercicio', initial:'caja inicial', profit:'utilidad distribuible', minimum:'caja mínima',
      stable:'importe estable', 'mixed-base':'base mixta', 'mixed-extra':'porcentaje extra mixto', percentage:'porcentaje de utilidades'};
    const read = (id, label, optional = false) => {
      const element = find(id);
      if (element.value.trim() === '') {
        if (optional) return null;
        throw new Error('Completa ' + label + '. Una celda vacía no equivale a cero.');
      }
      const numeric = element.tagName === 'SELECT' ? Number(element.value) : element.valueAsNumber;
      if (!element.validity.valid || !Number.isFinite(numeric)) throw new Error('Revisa ' + label + ': valor fuera del rango o precisión permitida.');
      return numeric;
    };
    const cell = (row, text, numeric = false, header = false) => {
      const element = document.createElement(header ? 'th' : 'td');
      element.textContent = text;
      if (numeric) element.className = 'text-end';
      if (header) element.scope = 'row';
      row.appendChild(element);
      return element;
    };
    const rowInto = body => { const row = document.createElement('tr'); body.appendChild(row); return row; };
    const clearChart = () => { if (chart) { chart.destroy(); chart = null; } };
    const render = () => {
      find('month').disabled = find('schedule').value !== 'unico';
      find('origin').textContent = example ? 'Ejemplo ficticio editable. Ningún importe proviene de los datos de la empresa.' : 'Supuestos manuales de este ejercicio. No se guardan al salir o recargar la página.';
      try {
        const values = {};
        Object.keys(fields).forEach(id => { values[id] = read(id, fields[id]); });
        const months = Array.from({length: 12}, (_, i) => {
          const month = {};
          ['operating','capex','financing','principal'].forEach(key => {
            const element = find('m-' + (i + 1) + '-' + key);
            month[key] = read('m-' + (i + 1) + '-' + key, element.getAttribute('aria-label'));
          });
          return month;
        });
        const result = window.DividendosSimulador.simulate({initial:values.initial, profit:values.profit, minimum:values.minimum,
          stable:values.stable, mixedBase:values['mixed-base'], mixedExtra:values['mixed-extra'], percentage:values.percentage,
          withholding:read('withholding', 'retención ilustrativa', true), schedule:find('schedule').value,
          month:find('schedule').value === 'unico' ? read('month', 'mes de pago') : null, months});
        const sum = key => months.reduce((total, m) => total + Math.round(m[key] * 100), 0) / 100;
        find('live-basis').textContent = 'Caja sin reparto al final del año: ' + cop(values.initial)
          + ' inicial + ' + cop(sum('operating')) + ' operación − ' + cop(sum('capex'))
          + ' CAPEX + ' + cop(sum('financing')) + ' financiación − ' + cop(sum('principal'))
          + ' capital de deuda = ' + cop(result.reference[11])
          + '. La utilidad distribuible de ' + cop(values.profit) + ' se usa como límite del reparto; no se suma a la caja.';
        find('live-capacity').textContent = 'Techo de caja con ' + (find('schedule').value === 'cuotas' ? '12 cuotas' : 'pago único en ' + monthNames[Number(find('month').value)-1])
          + ': ' + cop(result.capacity) + '. Se comprueba que cada cierre conserve al menos ' + cop(values.minimum)
          + (result.baselineBreach === null ? '. No es una recomendación de repartir ese importe.' : '. El presupuesto sin reparto ya incumple el mínimo: capacidad cero no soluciona ese faltante.');
        const livePolicies = find('live-policies'); livePolicies.replaceChildren();
        const expressions = {
          sin_reparto:'Sin pago: ' + cop(0) + ' (referencia)',
          estable:'Importe anual propuesto = ' + cop(values.stable),
          mixta:cop(values['mixed-base']) + ' + ' + values['mixed-extra'] + ' % × máximo('
            + cop(values.profit) + ' − ' + cop(values['mixed-base']) + ', 0)',
          porcentaje:cop(values.profit) + ' × ' + values.percentage + ' %',
          residual:'Menor entre utilidad ' + cop(values.profit) + ' y techo de caja ' + cop(result.capacity)
        };
        result.scenarios.forEach(s => {
          const row=rowInto(livePolicies);cell(row,s.label,false,true);
          cell(row,expressions[s.id] + ' = ' + cop(s.total));
          cell(row,cop(values.profit) + ' − ' + cop(s.total) + ' = ' + cop(s.retained));
          cell(row,cop(result.reference[11]) + ' − ' + cop(s.total) + ' = ' + cop(s.final));
        });
        const selectedGuideMonth=Number(find('guide-month').value)-1;
        const liveMonth=find('live-month'); liveMonth.replaceChildren();
        result.scenarios.forEach(s => {
          const row=rowInto(liveMonth);cell(row,s.label + ' · ' + monthNames[selectedGuideMonth],false,true);
          const opening=selectedGuideMonth===0 ? values.initial : s.closing[selectedGuideMonth-1];
          [opening,months[selectedGuideMonth].operating,months[selectedGuideMonth].capex,
            months[selectedGuideMonth].financing,months[selectedGuideMonth].principal,
            s.payments[selectedGuideMonth],s.closing[selectedGuideMonth]].forEach(v=>cell(row,cop(v),true));
          const shortfall=Math.max(0,Math.round((values.minimum-s.closing[selectedGuideMonth])*100)/100);
          const reading=cell(row,shortfall>0 ? 'Faltan ' + cop(shortfall) + ' para el mínimo' : 'Conserva el mínimo de ' + cop(values.minimum));
          if(shortfall>0)reading.className='text-danger';
        });
        find('results').hidden = false;
        const eligible = result.scenarios.filter(s => s.id !== 'sin_reparto' && s.withinLimits).length;
        find('status').className = 'alert alert-light border';
        find('status').textContent = (example ? 'Ejemplo ficticio. ' : 'Supuestos manuales. ') + eligible + ' de 4 alternativas respetan los límites numéricos del ejercicio. Ninguna está aprobada ni recomendada por el sistema.';
        if (result.baselineBreach !== null) find('status').textContent += ' El presupuesto sin reparto ya queda bajo la caja mínima en ' + monthNames[result.baselineBreach - 1] + '; revisa primero su financiación y calendario.';
        if (result.netBorrowing > 0) find('status').textContent += ' Hay endeudamiento neto de ' + cop(result.netBorrowing) + ' en el plan: verifica destinación y restricciones antes de plantear pagos.';
        find('capacity').textContent = 'Techo de caja según todos los cierres mensuales y el calendario: ' + cop(result.capacity) + '. Este techo no certifica utilidades distribuibles ni reemplaza la revisión de contratos.';
        const comparison = find('comparison'); const tax = find('tax');
        comparison.replaceChildren(); tax.replaceChildren();
        result.scenarios.forEach(s => {
          const row = rowInto(comparison);
          row.dataset.policy = s.id;
          cell(row, s.label, false, true);
          [s.total,s.retained,s.final,s.minimum,s.shortfall].forEach(v => cell(row, cop(v), true));
          const messages = [];
          if (s.exceedsProfit) messages.push('Excede utilidades del supuesto');
          if (s.firstBreach !== null) messages.push('Bajo mínimo desde ' + monthNames[s.firstBreach - 1]);
          const statusCell = cell(row, messages.length ? messages.join('. ') : 'Dentro de los límites del ejercicio');
          if (messages.length) statusCell.className = 'text-danger';
          const tr = rowInto(tax); cell(tr, s.label, false, true);
          [s.total,s.withholding,s.net].forEach(v => cell(tr, cop(v), true));
        });
        const head = find('detail-head'); const detail = find('detail');
        head.replaceChildren(); detail.replaceChildren();
        const header = rowInto(head);
        ['Mes', ...result.scenarios.map(s => s.label), 'Caja mínima'].forEach(label => { const th = document.createElement('th'); th.textContent = label; header.appendChild(th); });
        monthNames.forEach((label, i) => {
          const row = rowInto(detail); cell(row, label + ' ' + values.year, false, true);
          result.scenarios.forEach(s => {
            const td = cell(row, cop(s.closing[i]), true);
            td.title = 'Dividendo bruto pagado este mes: ' + cop(s.payments[i]);
            const payment = document.createElement('div'); payment.className = 'small text-muted';
            payment.textContent = 'Pago: ' + cop(s.payments[i]); td.appendChild(payment);
            if (s.closing[i] < result.minimum) td.classList.add('text-danger');
          });
          cell(row, cop(result.minimum), true);
        });
        clearChart();
        if (typeof Chart === 'undefined') {
          find('cash-chart').hidden = true;
          find('chart-note').textContent = 'La gráfica no está disponible. Puedes revisar los mismos valores en el detalle mensual.';
        } else {
          find('cash-chart').hidden = false;
          find('chart-note').textContent = 'Todas las líneas usan los mismos supuestos. Puedes ocultar una serie desde su leyenda para facilitar la lectura.';
          const colors = ['#64748b','#2563eb','#ea580c','#0891b2','#9333ea'];
          chart = new Chart(find('cash-chart'), {type:'line', data:{labels:monthNames.map(m => m + ' ' + values.year), datasets:[
            ...result.scenarios.map((s,i) => ({label:s.label,data:s.closing,borderColor:colors[i],backgroundColor:colors[i],
              borderWidth:2,tension:0,pointRadius:3,spanGaps:false,borderDash:s.id === 'sin_reparto' ? [6,4] : []})),
            {label:'Caja mínima',data:Array(12).fill(result.minimum),borderColor:'#111827',borderWidth:2,borderDash:[3,4],pointRadius:0}
          ]},options:{responsive:true,maintainAspectRatio:false,animation:false,interaction:{mode:'index',intersect:false},
            plugins:{legend:{position:'bottom'},tooltip:{callbacks:{label:context=>context.dataset.label + ': ' + cop(context.parsed.y)}}},
            scales:{y:{title:{display:true,text:'Caja al cierre (COP)'},ticks:{callback:v=>new Intl.NumberFormat('es-CO',{notation:'compact',maximumFractionDigits:1}).format(v)}}}}});
        }
      } catch (error) {
        find('results').hidden = true;
        find('status').className = 'alert alert-light border';
        find('status').textContent = error.message;
        clearChart();
        ['comparison','tax','detail','detail-head'].forEach(id => find(id).replaceChildren());
      }
    };
    find('guide-month').addEventListener('change',render);
    form.addEventListener('submit', event => event.preventDefault());
    form.addEventListener('input', render);
    form.addEventListener('change', render);
    find('example').addEventListener('click', function () {
      const input=window.DividendosSimulador.createExample(Number(root.dataset.exampleYear));
      const demo={year:input.year,initial:input.initial,profit:input.profit,minimum:input.minimum,
        stable:input.stable,'mixed-base':input.mixedBase,'mixed-extra':input.mixedExtra,percentage:input.percentage};
      Object.keys(demo).forEach(id => { find(id).value = String(demo[id]); });
      find('schedule').value = input.schedule; find('month').value = ''; find('withholding').value = '';
      input.months.forEach((row,i)=>{
        ['operating','capex','financing','principal'].forEach(key=>{find('m-'+(i+1)+'-'+key).value=String(row[key]);});
      });
      find('guide-month').value='3';
      find('guide-example').open=true;
      find('live-guide').open=true;
      example = true; render();
    });
    find('clear').addEventListener('click', function () { form.reset(); example = false; render(); });
    render();
  });
})();
