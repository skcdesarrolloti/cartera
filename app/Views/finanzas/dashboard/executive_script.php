<script>
(() => {
  const node = document.getElementById('dashboard-data');
  if (!node || typeof Chart === 'undefined') return;
  const data = JSON.parse(node.textContent);
  const money = new Intl.NumberFormat('es-CO', {maximumFractionDigits: 2});
  const format = (value, unit) => value === null ? 'Sin información' : (unit === 'COP' ? '$' : '') + money.format(value) + (unit === '%' ? ' %' : unit === 'veces' ? ' veces' : '');
  const charts = {};
  const config = (labels, sets, unit) => ({
    type: 'line', data: {labels, datasets: sets.map((s, i) => ({...s, borderColor: ['#1261d8', '#e67b21'][i], backgroundColor: ['#1261d8', '#e67b21'][i], borderWidth: 2, pointRadius: 3, tension: 0, spanGaps: false, fill: false}))},
    options: {responsive: true, maintainAspectRatio: false, animation: false,
      plugins: {legend: {position: 'bottom'}, tooltip: {callbacks: {label: ctx => ctx.dataset.label + ': ' + format(ctx.parsed.y, unit)}}},
      scales: {x: {ticks: {autoSkip: true, maxTicksLimit: 12, maxRotation: 0}}, y: {title: {display: true, text: unit === 'COP' ? 'Pesos colombianos' : unit === '%' ? 'Porcentaje' : 'Veces'}}}}
  });
  function render(group) {
    const select = document.getElementById('chart-' + group);
    const metric = data.series[select.value];
    if (charts[group]) charts[group].destroy();
    charts[group] = new Chart(document.getElementById('canvas-' + group), config(data.labels, [
      {label: metric.name + ' ' + data.year, data: metric.current},
      {label: metric.name + ' ' + data.previous, data: metric.previous, borderDash: [5, 4]}
    ], metric.unit));
    const holder = document.getElementById('table-' + group);
    holder.replaceChildren();
    const table = document.createElement('table'); table.className = 'table table-sm small';
    const head = table.createTHead().insertRow();
    ['Mes', String(data.year), String(data.previous)].forEach(text => {const cell = document.createElement('th'); cell.textContent = text; head.append(cell);});
    const body = table.createTBody();
    data.labels.forEach((label, i) => {const row = body.insertRow(); [label, format(metric.current[i], metric.unit), format(metric.previous[i], metric.unit)].forEach(text => {row.insertCell().textContent = text;});});
    holder.append(table);
  }
  document.querySelectorAll('[data-chart-group]').forEach(select => {select.addEventListener('change', () => render(select.dataset.chartGroup)); render(select.dataset.chartGroup);});
  const wacc = document.getElementById('canvas-wacc');
  if (wacc) new Chart(wacc, config(data.history.labels, [
    {label: 'WACC registrado', data: data.history.wacc},
    {label: 'Ke CAPM registrado', data: data.history.capm}
  ], '%'));
})();
</script>
