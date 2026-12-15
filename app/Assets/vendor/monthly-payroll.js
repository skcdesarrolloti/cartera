(() => {
  'use strict';
  const data = JSON.parse(document.getElementById('monthly-payroll-data').textContent);
  const plan = data.plan;
  const form = document.getElementById('monthly-payroll-form');
  const readOnly = data.readOnly;
  const uniformAutomatic = data.uniformGrouped || plan.parameters.uniform?.annual?.enabled === true;
  const status = document.getElementById('calculation-status');
  const money = value => value === null || value === undefined ? 'Pendiente' : new Intl.NumberFormat('es-CO', { style: 'currency', currency: 'COP', maximumFractionDigits: 2 }).format(value);
  let calculation = data.calculation;
  let dirty = false, monthlyDirty = false, generation = 0, timer, request;
  const get = path => path.split('.').reduce((value, key) => value?.[key], plan);
  const set = (path, value) => {
    const keys = path.split('.'); let target = plan;
    for (const key of keys.slice(0, -1)) target = target[key];
    target[keys.at(-1)] = value;
  };
  const el = (tag, text, className) => {
    const node = document.createElement(tag);
    if (text !== undefined) node.textContent = text;
    if (className) node.className = className;
    return node;
  };
  function input(path, label, type = 'number', max) {
    const node = el('input'); node.type = type; node.className = 'form-control'; node.dataset.path = path;
    node.setAttribute('aria-label', label); node.disabled = readOnly || (uniformAutomatic && /\.(uniform_override|uniform_budget_amount|uniform_type)$/.test(path));
    if (type === 'number') { node.min = '0'; node.step = 'any'; if (max !== undefined) node.max = String(max); }
    else node.maxLength = 160;
    node.value = get(path) ?? '';
    return node;
  }
  function select(path, label, options) {
    const node = el('select'); node.className = 'form-select'; node.dataset.path = path; node.disabled = readOnly || (uniformAutomatic && /\.(uniform_override|uniform_budget_amount|uniform_type)$/.test(path));
    node.setAttribute('aria-label', label);
    for (const [value, text] of options) { const option = el('option', text); option.value = value; option.selected = String(get(path) ?? '') === String(value); node.append(option); }
    return node;
  }
  function field(label, node) {
    const wrap = el('label', label, 'field'); wrap.append(node); return wrap;
  }
  const gridResults = ['salary', 'transporte', 'salud_empresa', 'pension_empresa', 'arl', 'cesantias', 'intereses', 'prima', 'vacaciones', 'parafiscales', 'capacitacion', 'dotacion', 'cost'];
  const gridMoney = value => value === null || value === undefined ? 'Pendiente' : new Intl.NumberFormat('es-CO', { maximumFractionDigits: 0 }).format(value);
  const percent = value => value === null || value === undefined ? 'Pendiente' : `${new Intl.NumberFormat('es-CO', { maximumFractionDigits: 4 }).format(value)} %`;
  function renderRates() {
    document.querySelectorAll('[data-rate-label]').forEach(node => {
      const keys = node.dataset.rateLabel.split(',');
      node.textContent = keys.map(key => percent(plan.parameters.rates[key])).join(' + ');
    });
  }
  function resultNode(person, key) {
    const node = el('div', 'Por calcular'); node.id = `grid-${person.id}-${key}`; return node;
  }
  function renderPeople() {
    document.getElementById('payroll-grid-wrap').hidden = !plan.people.length;
    document.getElementById('payroll-empty-state').hidden = !!plan.people.length;
    const body = document.getElementById('payroll-people'); body.replaceChildren();
    plan.people.forEach((person, index) => {
      const prefix = `people.${index}`; const row = el('tr');
      const append = (node, css = '') => { const cell = el('td', undefined, css); cell.append(node); row.append(cell); return cell; };
      const output = key => append(resultNode(person, key), 'grid-result');
      append(el('span', index + 1), 'grid-number');
      const nameCell = append(input(`${prefix}.name`, 'Nombre del funcionario', 'text'), 'grid-name');
      append(input(`${prefix}.role`, 'Cargo', 'text'), 'grid-role');
      const increaseMode = (person.salary_mode ?? 'directo') === 'incremento';
      const baseCell = append(input(`${prefix}.${increaseMode ? 'base_salary' : 'salary'}`, increaseMode ? `Salario base ${data.year - 1}` : 'Asignación salarial mensual'), 'grid-input');
      if (!increaseMode) baseCell.append(el('small', `Asignación directa ${data.year}`, 'help'));
      const increase = input(`${prefix}.increase_pct`, 'Aumento individual en porcentaje', 'number', 300); increase.disabled = readOnly || !increaseMode;
      const increaseCell = append(increase, 'grid-percent'); const increaseSource = el('small', '', 'help'); increaseSource.id = `increase-source-${person.id}`; increaseCell.append(increaseSource); output('salary');
      const commission = input(`${prefix}.commission_amount`, 'Comisión del mes, vacío significa pendiente'); commission.placeholder = 'Pendiente';
      if (Object.hasOwn(data.salesCommissions || {}, person.id)) {commission.value=data.salesCommissions[person.id]??'';commission.disabled=true;commission.title='Calculada en Comisiones de venta por asesor; sustituye el valor manual.';}
      if(data.rentalAccount==='51051805'&&Object.hasOwn(data.rentalAmounts||{},person.id)){const r=data.rentalAmounts[person.id],v=Object.hasOwn(data.salesCommissions||{},person.id)?data.salesCommissions[person.id]:0;commission.value=r===null||v===null?'':Math.round((r+v)*100)/100;commission.disabled=true;commission.title='Comisión automática desde el reparto de arriendos; no volver a digitarla.';}
      append(commission, 'grid-input'); output('transporte'); output('salud_empresa'); output('pension_empresa');
      const arl = input(`${prefix}.arl`, 'Tarifa ARL individual en porcentaje', 'number', 100); arl.setAttribute('list', 'payroll-arl-rates');
      const arlCell = append(arl, 'grid-input'); arlCell.append(resultNode(person, 'arl'));
      for (const key of ['cesantias', 'intereses', 'prima', 'vacaciones', 'parafiscales']) output(key);
      output('capacitacion'); output('dotacion'); output('cost');
      const actions = el('div');
      const more = el('button', 'Datos', 'btn btn-sm btn-outline-primary'); more.type = 'button';
      more.setAttribute('aria-expanded', 'false'); more.setAttribute('aria-controls', `person-details-${index}`);
      const detailRow = el('tr', undefined, 'person-details'); detailRow.id = `person-details-${index}`; detailRow.hidden = true;
      more.addEventListener('click', () => { detailRow.hidden = !detailRow.hidden; more.setAttribute('aria-expanded', String(!detailRow.hidden)); }); nameCell.append(more); more.classList.add('mt-2');
      const review = el('div', undefined, 'grid-note mt-2'); review.id = `grid-${person.id}-review`; actions.append(review);
      append(actions, 'grid-actions'); body.append(row);
      const detailCell = el('td'); detailCell.colSpan = 20; const grid = el('div', undefined, 'rate-grid p-3');
      const options = [
        ['salary_mode', 'Salario', [['incremento', `Base ${data.year - 1} + aumento`], ['directo', `Asignación directa ${data.year}`]]],
        ['increase_reason', 'Motivo del aumento', [['gobierno', 'Gobierno'], ['empresa', 'Mérito / empresa'], ['mixto', 'Mixto']]],
        ['exemption', 'Exoneración salud / SENA / ICBF', [['pendiente', 'Por definir'], ['si', 'Exonerado, requisitos revisados'], ['no', 'Sin exoneración']]],
        ['transport_mode', 'Auxilio de transporte', [['auto', 'Automático'], ['no', 'No aplica'], ['manual', 'Valor manual del mes']]],
        ['pension_status', 'Condición pensional del funcionario', [['contributor','Cotizante a pensión'],['retired_old_age','Pensionado de vejez / jubilación · sin cotización a pensión']]],
        ['solidarity_regime', 'Escala de solidaridad desde abril 2027 · no aplica a pensionado de vejez', [['pending','Por confirmar'],['legacy','Transición · escala anterior'],['reform','Sin transición · Ley 2381'],['provisional_reform','Hipótesis nueva escala · por confirmar']]],
        ['uniform_type', 'Referencia de dotación', [['pendiente', 'Por definir'], ['hombre', 'Hombre'], ['mujer', 'Mujer'], ['personalizada', 'Costo individual']]],
        ['uniform_policy', 'Derecho a dotación', [['legal', 'Regla legal'], ['empresa', 'Beneficio de empresa']]],
      ];
      for (const [key, label, choices] of options) grid.append(field(label, select(`${prefix}.${key}`, label, choices)));
      grid.append(field('Días del mes', input(`${prefix}.days`, 'Días del mes', 'number', 30)), field('Fecha de ingreso', input(`${prefix}.employment_start`, 'Fecha de ingreso', 'date')),
        field('Fecha de retiro, si aplica', input(`${prefix}.employment_end`, 'Fecha de retiro', 'date')), field(person.uniform_budget_enabled ? 'Dotación presupuestada de este mes' : 'Dotación: COP por entrega individual', input(`${prefix}.${person.uniform_budget_enabled ? 'uniform_budget_amount' : 'uniform_override'}`, 'Costo individual por entrega de dotación')));
      const fields = [['extras', 'Otros pagos salariales'], ['non_salary', 'Otros pagos no salariales'], ['transport_override', 'Auxilio manual del mes'], ['ibc_override', 'IBC manual, vacío = automático'], ['benefits_override', 'Base mensual de prestaciones, vacío = automática'], ['vacations_override', 'Base mensual de vacaciones, vacío = automática'], ['solidarity_override', 'Solidaridad %, vacío = escala'], ['withholding', 'Retención del mes'], ['deductions', 'Otras deducciones del mes']];
      for (const [key, label] of fields) grid.append(field(label, input(`${prefix}.${key}`, label, 'number', key === 'solidarity_override' ? 100 : undefined)));
      if(Object.hasOwn(data.rentalAmounts||{},person.id))grid.append(el('p','Abono automático de arriendos: '+money(data.rentalAmounts[person.id])+(data.rentalAccount==='51051805'?'. Incluido en Comisiones; no digitarlo otra vez.':'. Se suma al adicional manual una sola vez.'),'help'));
      const notes = el('textarea'); notes.className = 'form-control'; notes.dataset.path = `${prefix}.notes`; notes.value = person.notes ?? ''; notes.maxLength = 2000; notes.disabled = readOnly;
      grid.append(field('Observaciones', notes));
      if (!readOnly) {
        const remove = el('button', 'Quitar funcionario del mes', 'btn btn-sm btn-link text-danger'); remove.type = 'button';
        remove.addEventListener('click', () => { plan.people.splice(index, 1); renderPeople(); changed(); }); grid.append(remove);
      }
      detailCell.append(grid); detailRow.append(detailCell); body.append(detailRow);
    });
    if (!plan.people.length) { const row = el('tr'); const cell = el('td', 'Agrega un funcionario y diligencia su fila. Los costos se calcularán aquí mismo.', 'py-4 muted'); cell.colSpan = 20; row.append(cell); body.append(row); }
  }
  function renderGrid() {
    const sum = values => values.some(value => value === null || value === undefined) ? null : values.reduce((total, value) => total + value, 0);
    for (const line of calculation.lines) {
      const index = plan.people.findIndex(person => person.id === line.id);
      const increaseInput = document.querySelector(`[data-path="people.${index}.increase_pct"]`);
      if (increaseInput) {
        const person = plan.people[index];
        increaseInput.disabled = readOnly || (person.salary_mode ?? 'directo') !== 'incremento' || line.increase_source === 'ipc';
        increaseInput.value = (line.increase_source === 'ipc' ? line.increase_applied : person.increase_pct) ?? '';
        document.getElementById(`increase-source-${line.id}`).textContent = line.increase_source === 'ipc' ? 'Incremento mínimo automático' : line.increase_source === 'directo' ? 'Asignación directa' : 'Aumento individual';
      }
      const values = { ...line.components, salary: line.salary, parafiscales: sum(['caja', 'sena', 'icbf'].map(key => line.components[key])), cost: line.cost_fixed };
      for (const key of gridResults) {
        const node = document.getElementById(`grid-${line.id}-${key}`); if (!node) continue;
        node.textContent = key==='dotacion'&&calculation.uniform_grouped?'Global':gridMoney(values[key]); node.classList.toggle('grid-pending', values[key] === null);
        if (key === 'cost' && line.commission_pending) node.append(el('div', 'Parcial · falta comisión', 'grid-note'));
      }
      const review = document.getElementById(`grid-${line.id}-review`);
      if (review) {
        const person = plan.people.find(person => person.id === line.id);
        const fields = [];
        if (line.days > 0) {
          if (line.salary === null) fields.push('Salario / aumento');
          if (person?.arl === null) fields.push('Tarifa ARL');
          if (person?.exemption === 'pendiente') fields.push('Exoneración salud / SENA / ICBF');
          if (line.components.solidaridad === null) fields.push('Solidaridad');
          if (line.components.dotacion === null) fields.push('Datos / precio de dotación');
          if (line.commission_pending) fields.push('Comisión por presupuestar');
        }
        review.textContent = fields.length ? `Completar: ${fields.join(' · ')}` : line.cost_fixed === null ? 'Revisar parámetros del año y bases' : 'Calculado';
        review.title = [...line.issues, line.uniform_status].join(' ');
      }
    }
    const footer = document.getElementById('payroll-grid-totals'); footer.replaceChildren(); const row = el('tr');
    const title = el('th', 'TOTAL DEL MES'); title.colSpan = 5; title.scope = 'row'; row.append(title);
    const componentTotal = key => calculation.components[key].amount;
    const totals = [componentTotal('salario'), componentTotal('comisiones'), componentTotal('transporte'), componentTotal('salud_empresa'), componentTotal('pension_empresa'), componentTotal('arl'), componentTotal('cesantias'), componentTotal('intereses'), componentTotal('prima'), componentTotal('vacaciones'), sum(['caja', 'sena', 'icbf'].map(componentTotal)), componentTotal('capacitacion'), componentTotal('dotacion'), calculation.totals.cost_fixed];
    totals.forEach(value => row.append(el('td', gridMoney(value))));
    row.append(el('td', calculation.totals.commission_pending ? 'Parcial: faltan comisiones' : '')); footer.append(row);
  }
  function pendingGrid() {
    document.querySelectorAll('#payroll-people [id^="grid-"]').forEach(node => { node.textContent = 'Por calcular'; });
    document.getElementById('payroll-grid-totals').replaceChildren();
  }
  function componentCell(key, label) {
    const cell = el('td', label); const guide = data.academy?.[key];
    if (!guide) return cell;
    const criterion = guide.base.split('. Base: ')[0].replace(/^Tasa o criterio: /, '');
    cell.append(el('div', criterion, 'help mt-1'));
    const details = el('details', undefined, 'help mt-2'); details.style.minWidth = '240px'; details.style.maxWidth = '480px';
    details.append(el('summary', 'Base, fórmula y norma'));
    const content = el('div', undefined, 'mt-3');
    for (const [field, title] of [['base', 'Base'], ['formula', 'Cálculo'], ['conditions', 'Condiciones y revisión'], ['timing', 'Presupuesto y pago']]) {
      const paragraph = el('p'); paragraph.append(el('strong', `${title}: `), document.createTextNode(guide[field])); content.append(paragraph);
    }
    if (guide.legal) {
      content.append(el('h4', 'Qué dicen las normas citadas', 'h6 mt-4'));
      content.append(el('p', 'Resumen en lenguaje claro de las normas consultadas. La base y la fórmula anteriores explican su aplicación en este presupuesto.', 'help'));
      for (const rule of guide.legal.rules) {
        const box = el('div', undefined, 'border rounded p-3 mb-2'); box.append(el('strong', rule.title), el('p', rule.summary, 'mt-2 mb-0')); content.append(box);
      }
      const example = el('p'); example.append(el('strong', 'Ejemplo práctico: '), document.createTextNode(guide.legal.example)); content.append(example);
      content.append(el('p', 'Los importes de los ejemplos son ilustrativos; no fijan el salario mínimo ni los parámetros oficiales de un año.', 'help'));
      const evidence = el('p'); evidence.append(el('strong', 'Soportes para revisar: '), document.createTextNode(guide.legal.evidence)); content.append(evidence);
    }
    const sources = el('details', undefined, 'mt-3'); sources.append(el('summary', 'Fuentes originales · consulta opcional'));
    const links = new Map(Object.entries(guide.sources));
    for (const rule of guide.legal?.rules || []) links.set(rule.title, rule.source);
    for (const [title, url] of links) {
      const link = el('a', title, 'd-block mb-1'); link.href = url; link.target = '_blank'; link.rel = 'noopener noreferrer'; sources.append(link);
    }
    content.append(sources); details.append(content); cell.append(details); return cell;
  }
  function renderMappings() {
    const body = document.getElementById('payroll-accounts'); body.replaceChildren();
    for (const [key, [label, kind]] of Object.entries(data.components)) {
      const row = el('tr'); row.append(componentCell(key, label), el('td', kind === 'gasto' ? 'Costo empresa' : 'Descuento trabajador', 'help'));
      const options = [['', 'Seleccionar cuenta existente…']];
      for (const [code, account] of Object.entries(data.catalog)) if ((kind === 'gasto' ? ['5', '6', '7'] : ['2']).includes(code[0])) options.push([code, `${code} · ${account.name}`]);
      if(key==='extras'&&data.rentalAccount&&data.rentalAccount!=='51051805')plan.accounts[key]=data.rentalAccount;
      const existing = plan.accounts[key];
      if (existing && !options.some(([code]) => code === existing)) options.push([existing, `${existing} · revisar: cuenta no disponible`]);
      const cell = el('td'); const mapping=select(`accounts.${key}`, `Cuenta de ${label}`, options);if(key==='extras'&&data.rentalAccount&&data.rentalAccount!=='51051805'){mapping.disabled=true;mapping.title='Cuenta anual configurada en Sobresueldos de arriendos.';}cell.append(mapping); row.append(cell);
      const amount = el('td', undefined, 'num'); amount.id = `amount-${key}`;
      const state = el('td', undefined, 'status-pill'); state.id = `state-${key}`; row.append(amount, state); body.append(row);
    }
  }
  function renderBands() {
    const body = document.getElementById('health-bands'); body.replaceChildren();
    plan.parameters.health.bands.forEach((band, index) => {
      const row = el('tr');
      for (const [key, label] of [['limit', 'Límite superior en SMMLV'], ['rate', 'Tarifa de salud del tramo']]) {
        const cell = el('td'); cell.append(input(`parameters.health.bands.${index}.${key}`, label, 'number', key === 'rate' ? 100 : 1000)); row.append(cell);
      }
      const cell = el('td');
      if (!readOnly) { const remove = el('button', 'Quitar', 'btn btn-sm btn-outline-secondary'); remove.type = 'button'; remove.addEventListener('click', () => { plan.parameters.health.bands.splice(index, 1); renderBands(); changed(); }); cell.append(remove); }
      row.append(cell); body.append(row);
    });
  }
  function renderDetail() {
    const box = document.getElementById('person-components'); box.replaceChildren();
    const line = calculation.lines.find(person => person.id === document.getElementById('detail-person').value);
    if (!line) return;
    box.append(el('p', `IBC: ${money(line.ibc)} · Base prestaciones: ${money(line.benefits_base)} · Base vacaciones: ${money(line.vacations_base)}`, 'help'));
    box.append(el('p', `Dotación: ${line.uniform_status}`, 'help'));
    const table = el('table', undefined, 'table'); const head = el('thead'); const headRow = el('tr');
    ['Componente', 'Tarifa del funcionario', 'Cuenta contable', 'Valor · COP'].forEach(label => headRow.append(el('th', label))); head.append(headRow); table.append(head); const body = el('tbody');
    for (const [key, amount] of Object.entries(line.components)) { const component = calculation.components[key]; const row = el('tr');
      const rate = Object.hasOwn(line.applied_rates || {}, key) ? percent(line.applied_rates[key]) : 'Sin porcentaje fijo';
      row.append(componentCell(key, component.label), el('td', key === 'salud_trabajador' && calculation.simulation ? 'Escala simulada por tramos' : rate), el('td', component.code ? `${component.code} · ${component.account_name || 'Revisar cuenta'}` : 'Falta asociar cuenta'), el('td', money(amount), 'num')); body.append(row); }
    table.append(body); const wrap = el('div', undefined, 'scroll-table'); wrap.append(table); box.append(wrap);
  }
  function renderCompletion() {
    const box = document.getElementById('payroll-completion'); box.replaceChildren();
    const pending = [];
    if (!plan.people.length) pending.push('Agregar los funcionarios y sus cargos.');
    if (plan.parameters.minimum === null || plan.parameters.transport === null) pending.push(`Definir salario mínimo y auxilio de transporte de ${data.year}.`);
    const commissions = calculation.lines.filter(line => line.commission_pending);
    if (commissions.length) pending.push(`Comisiones pendientes: ${commissions.map(line => line.name).join(', ')}. Asigna el presupuesto mensual o 0 si no aplica.`);
    const costs = calculation.lines.filter(line => line.cost_fixed === null);
    if (costs.length) pending.push(`Costo incompleto: ${costs.map(line => line.name).join(', ')}. Revisa salario, aumento, ARL, exoneración y dotación en Datos y en el detalle.`);
    const net = calculation.lines.filter(line => line.net_fixed === null || line.net_fixed < 0);
    if (net.length) pending.push(`Neto por revisar: ${net.map(line => line.name).join(', ')}. Revisa descuentos y tarifa de solidaridad en el detalle.`);
    const issues = calculation.lines.filter(line => line.issues.length && !costs.includes(line) && !commissions.includes(line) && !net.includes(line));
    if (issues.length) pending.push(`Advertencias por revisar: ${issues.map(line => line.name).join(', ')}. Consulta el detalle de cálculos.`);
    const accounts = Object.values(calculation.components).filter(component => component.status === 'Falta asociar cuenta' && (component.amount === null || component.amount !== 0));
    if (plan.people.length && accounts.length) pending.push(`Relacionar cuentas de componentes con valores o pendientes: ${accounts.map(component => component.label).join(', ')}.`);
    box.append(el('strong', pending.length ? 'Pendientes para completar este mes' : 'Sin pendientes detectados en el presupuesto del mes'));
    if (pending.length) { const list = el('ul', undefined, 'mt-2 mb-0'); pending.forEach(message => list.append(el('li', message))); box.append(list); }
    box.append(el('p', 'Revisa también el cuadro anual: cada mes tiene sus propias comisiones y entregas de dotación. Guardar una versión conserva la propuesta; no certifica liquidación laboral ni genera PILA.', 'help mt-2 mb-0'));
  }
  function renderWorkerDiscounts() {
    const body = document.getElementById('worker-discounts-body'); body.replaceChildren();
    const total = document.getElementById('worker-discounts-totals'); total.replaceChildren();
    const keys = ['salud_trabajador', 'pension_trabajador', 'solidaridad', 'retencion', 'deducciones'];
    const health = document.getElementById('worker-discounts-health');
    health.textContent = calculation.simulation
      ? 'Salud: escenario simulado por rangos activo en este mes. No acredita que la reforma esté aprobada; revisa los tramos, la vigencia y el soporte en Tasas y dotación.'
      : `Salud: tarifa general configurada de ${percent(plan.parameters.rates.salud_trabajador)} sobre el IBC. La posible reforma está preparada en Tasas y dotación; no se aplica una escala propuesta fuera de su escenario y vigencia.`;
    for (const line of calculation.lines) {
      const row = el('tr'); const name = el('td', line.name); name.append(el('div', line.role, 'help')); row.append(name, el('td', money(line.gross_fixed), 'num'));
      for (const key of keys) {
        const cell = el('td', money(line.components[key]), 'num');
        if (['salud_trabajador', 'pension_trabajador', 'solidaridad'].includes(key)) cell.append(el('div', key === 'salud_trabajador' && calculation.simulation ? 'Escala simulada' : percent(line.applied_rates?.[key]), 'help'));
        row.append(cell);
      }
      row.append(el('td', money(line.deductions), 'num'), el('td', money(line.net_fixed), 'num'));
      row.append(el('td', line.commission_pending ? 'Parcial · falta comisión' : line.net_fixed === null ? 'Pendiente · revisar datos' : line.net_fixed < 0 ? 'Revisar descuentos' : 'Calculado', 'help')); body.append(row);
    }
    if (!calculation.lines.length) { const row = el('tr'); const cell = el('td', 'Agrega funcionarios para consultar sus descuentos.'); cell.colSpan = 10; row.append(cell); body.append(row); return; }
    const sum = values => values.some(value => value === null || value === undefined) ? null : values.reduce((a, b) => a + b, 0);
    const row = el('tr'); const label = el('th', 'TOTAL DEL MES'); label.scope = 'row'; row.append(label, el('td', money(sum(calculation.lines.map(line => line.gross_fixed))), 'num'));
    for (const key of keys) row.append(el('td', money(calculation.components[key].amount), 'num'));
    row.append(el('td', money(sum(calculation.lines.map(line => line.deductions))), 'num'), el('td', money(calculation.totals.net_fixed), 'num'), el('td', calculation.totals.commission_pending ? 'Parcial · faltan comisiones' : ''));
    total.append(row);
  }
  function pendingWorkerDiscounts() {
    const row = el('tr'); const cell = el('td', 'Actualizando descuentos con los nuevos datos…'); cell.colSpan = 10; row.append(cell);
    document.getElementById('worker-discounts-body').replaceChildren(row);
    document.getElementById('worker-discounts-totals').replaceChildren();
    document.getElementById('worker-discounts-health').textContent = 'Recalculando el escenario de salud…';
  }
  function renderCalculation() {
    renderWorkerDiscounts();
    renderRates();
    renderCompletion();
    renderGrid();
    document.getElementById('payroll-results').hidden = false;
    document.getElementById('simulation-label').hidden = !calculation.simulation;
    const summary = document.getElementById('payroll-summary'); summary.replaceChildren();
    for (const [label, value] of [['Costo calculado con provisiones', money(calculation.totals.cost_fixed)], ['Costo completo', money(calculation.totals.cost_total)], ['Neto en dinero calculado', money(calculation.totals.net_fixed)], ['Pagos base sin provisiones', money(calculation.totals.payments_base)], ['Aportes de la empresa', money(calculation.totals.employer_contributions)], ['Provisiones del mes', money(calculation.totals.provisions)], ['Dotación del mes', money(calculation.totals.uniform)], ['Componentes sin cuenta', calculation.missing_accounts]]) {
      const card = el('div', label, 'summary-card'); card.append(el('strong', value)); summary.append(card);
    }
    const body = document.getElementById('payroll-calculation'); body.replaceChildren();
    for (const line of calculation.lines) {
      const salaryResult = document.getElementById(`salary-result-${line.id}`); if (salaryResult) salaryResult.textContent = money(line.salary);
      const row = el('tr'); const person = el('td', line.name); person.append(el('div', line.role, 'help')); row.append(person);
      row.append(el('td', line.days, 'num'));
      for (const key of ['gross_fixed', 'deductions', 'net_fixed', 'employer_contributions', 'provisions']) row.append(el('td', money(line[key]), 'num'));
      row.append(el('td', money(line.components.dotacion), 'num'), el('td', money(line.cost_fixed), 'num'));
      row.append(el('td', [...line.issues, line.uniform_status].join(' '), 'help')); body.append(row);
    }
    for (const [key, component] of Object.entries(calculation.components)) {
      document.getElementById(`amount-${key}`).textContent = money(component.amount);
      const node = document.getElementById(`state-${key}`); node.textContent = component.status; node.className = component.status === 'Calculado' || component.status === 'Cero calculado' ? 'status-pill status-ok' : 'status-pill';
    }
    const unlinked = document.getElementById('unlinked-accounts'); unlinked.replaceChildren();
    if (!calculation.unlinked_accounts.length) unlinked.append(el('p', 'No se encontraron otras cuentas de personal pendientes de relacionar.', 'help'));
    else { const list = el('ul', undefined, 'help'); calculation.unlinked_accounts.forEach(account => list.append(el('li', `${account.code} · ${account.name}`))); unlinked.append(list); }
    const detailSelect = document.getElementById('detail-person'); const oldValue = detailSelect.value; detailSelect.replaceChildren();
    calculation.lines.forEach(line => { const option = el('option', `${line.name} · ${line.role}`); option.value = line.id; detailSelect.append(option); });
    if (calculation.lines.some(line => line.id === oldValue)) detailSelect.value = oldValue;
    renderDetail();
  }
  function payload() { document.getElementById('payroll-payload').value = JSON.stringify(plan); }
  async function recalculate(version) {
    if (request) request.abort(); request = new AbortController();
    payload(); const body = new URLSearchParams(new FormData(form)); body.set('action', 'calculate');
    try {
      // Los botones name="action" ocultan la propiedad form.action del DOM.
      const response = await fetch(form.getAttribute('action'), { method: 'POST', headers: { Accept: 'application/json' }, body, signal: request.signal });
      if (response.redirected) throw Error('La sesión puede haber vencido. Conserva tu propuesta y vuelve a iniciar sesión.');
      if (response.status === 401) throw Error('La sesión venció. Conserva tu propuesta y vuelve a iniciar sesión.');
      if (!(response.headers.get('content-type') || '').includes('application/json')) throw Error('No se pudo abrir el cálculo. Conserva la propuesta y vuelve a cargar la página.');
      const result = await response.json(); if (!response.ok) throw Error(result.error || result.message || 'No se pudo actualizar el cálculo.');
      if (version !== generation) return;
      calculation = result; data.academy = result.academy; renderMappings(); renderCalculation(); status.textContent = 'Cálculo actualizado · cambios pendientes de guardar.'; status.className = 'alert alert-info';
    } catch (error) {
      if (error.name === 'AbortError' || version !== generation) return;
      status.textContent = error.message; status.className = 'alert alert-warning';
    }
  }
  function changed() {
    pendingWorkerDiscounts();
    dirty = true; generation++; pendingGrid(); payload(); clearTimeout(timer);
    document.getElementById('payroll-completion').textContent = 'Revisando pendientes con los datos nuevos…';
    document.getElementById('payroll-results').hidden = true;
    plan.people.forEach(person => { const node = document.getElementById(`salary-result-${person.id}`); if (node) node.textContent = 'Por calcular'; });
    for (const key of Object.keys(data.components)) { document.getElementById(`amount-${key}`).textContent = 'Por recalcular'; document.getElementById(`state-${key}`).textContent = 'Por recalcular'; }
    document.getElementById('unlinked-accounts').replaceChildren(el('p', 'La revisión de cuentas se actualizará con el cálculo.', 'help'));
    status.textContent = 'Actualizando cálculo… La propuesta todavía no se ha guardado.'; status.className = 'alert alert-light border';
    const current = generation; timer = setTimeout(() => recalculate(current), 650);
  }
  function syncAnnualParameters(){
    const p=plan.parameters; const derived=(p.increase_mode??'direct')==='increase';
    for(const [target,base,pct] of [['minimum','previous_minimum','ipc_pct'],['transport','previous_transport','transport_increase_pct']]){
      if(derived)p[target]=p[base]==null||p[pct]==null?null:Math.round(p[base]*(1+p[pct]/100));
      const node=document.querySelector(`[data-path="parameters.${target}"]`);if(node){node.readOnly=derived;node.value=p[target]??'';}
    }
  }
  form.addEventListener('input', event => {
    const node = event.target; const path = node.dataset.path;
    if (!path || readOnly) return;
    set(path, node.type === 'checkbox' ? node.checked : (node.type === 'number' ? (node.value === '' ? null : Number(node.value)) : node.value));
    if(path.startsWith('parameters.')) syncAnnualParameters();
    if (path.endsWith('.commission_amount')) plan.people[Number(path.split('.')[1])].commission_pending = node.value === '';
    if (path.endsWith('.salary_mode')) renderPeople();
    changed();
  });
  form.addEventListener('keydown', event => {
    if (event.key !== 'Enter' || !event.target.matches('.payroll-grid input')) return;
    event.preventDefault();
    const fields = [...form.querySelectorAll('.payroll-grid input:not(:disabled)')].filter(node => node.getClientRects().length > 0);
    fields[fields.indexOf(event.target) + 1]?.focus();
  });
  form.addEventListener('submit', event => {
    if (readOnly) { event.preventDefault(); return; }
    if (monthlyDirty) { event.preventDefault(); document.getElementById('payroll-monthly-inputs-form').requestSubmit(); return; }
    const invalid = form.querySelector('input:invalid,textarea:invalid,select:invalid');
    if (invalid) { event.preventDefault(); const panel = invalid.closest('.tab-panel'); if (panel) { document.getElementById('payroll-settings').open = true; activateTab(panel.id.replace('panel-', '')); } invalid.closest('details')?.setAttribute('open', ''); invalid.reportValidity(); return; }
    if (event.submitter?.value === 'save' && document.getElementById('payroll-reason').value.trim().length < 8) {
      event.preventDefault(); status.textContent = 'Escribe un motivo de al menos 8 caracteres antes de guardar.'; document.getElementById('payroll-reason').focus(); return;
    }
    clearTimeout(timer); if (request) request.abort(); payload(); dirty = false;
  });
  function activateTab(key) {
    document.querySelectorAll('[data-tab]').forEach(button => { const active = button.dataset.tab === key; button.setAttribute('aria-selected', String(active)); button.tabIndex = active ? 0 : -1; });
    document.querySelectorAll('.tab-panel').forEach(panel => panel.hidden = panel.id !== `panel-${key}`);
  }
  document.querySelectorAll('[data-tab]').forEach(button => {
    button.addEventListener('click', () => activateTab(button.dataset.tab));
    button.addEventListener('keydown', event => { if (!['ArrowRight', 'ArrowLeft', 'Home', 'End'].includes(event.key)) return; event.preventDefault(); const tabs = [...document.querySelectorAll('[data-tab]')]; const i = tabs.indexOf(button); const next = event.key === 'Home' ? 0 : event.key === 'End' ? tabs.length - 1 : (i + (event.key === 'ArrowRight' ? 1 : -1) + tabs.length) % tabs.length; activateTab(tabs[next].dataset.tab); tabs[next].focus(); });
  });
  document.getElementById('detail-person').addEventListener('change', renderDetail);
  document.getElementById('add-person')?.addEventListener('click', () => {
    if (plan.people.length >= 200) { status.textContent = 'Máximo 200 funcionarios por período.'; return; }
    plan.people.push({ id: crypto.randomUUID(), name: '', role: '', salary: null, salary_mode: 'incremento', base_salary: null, increase_pct: null, increase_reason: 'empresa', days: 30, transport_mode: 'auto', exemption: 'pendiente', arl: null, commission_pending: true, commission_amount: null, extras: 0, non_salary: 0, transport_override: null, ibc_override: null, benefits_override: null, vacations_override: null, solidarity_override: null, withholding: 0, deductions: 0, employment_start: '', employment_end: '', uniform_type: 'pendiente', uniform_policy: 'legal', uniform_override: null, notes: '' });
    renderPeople(); changed(); document.querySelector('#payroll-people tr:nth-last-child(2) input')?.focus();
  });
  document.getElementById('apply-payroll-exemption')?.addEventListener('click', () => {
    plan.people.forEach(person => { person.exemption = 'si'; });
    renderPeople(); changed();
    document.getElementById('bulk-payroll-status').textContent = `Exoneración aplicada a ${plan.people.length} funcionarios; se revisa el umbral salarial individual. Guarda la nómina para conservarla.`;
  });
  document.getElementById('apply-missing-arl')?.addEventListener('click', () => {
    const node = document.getElementById('bulk-arl-reference');
    if (node.value === '' || !node.checkValidity()) { document.getElementById('bulk-payroll-status').textContent = 'Define primero la tarifa ARL confirmada, entre 0 y 100 %.'; return; }
    const rate = Number(node.value); if (!Number.isFinite(rate)) return;
    let count = 0; plan.people.forEach(person => { if (person.arl === null || person.arl === undefined) { person.arl = rate; count++; } });
    renderPeople(); changed();
    document.getElementById('bulk-payroll-status').textContent = `Se completaron ${count} tarifas ARL vacías. Las tarifas existentes se conservaron. Guarda la nómina.`;
  });
  document.getElementById('add-health-band')?.addEventListener('click', () => {
    if (plan.parameters.health.bands.length >= 30) return;
    const bands = plan.parameters.health.bands;
    const last = bands.at(-1); const preceding = bands.length > 1 ? Number(bands.at(-2).limit || 0) : 0;
    if (last?.limit === null) last.limit = preceding + 2;
    bands.push({ limit: null, rate: null }); renderBands(); changed();
  });
  document.getElementById('payroll-period').addEventListener('submit', event => { if ((dirty || monthlyDirty) && !confirm('Hay una propuesta sin guardar. ¿Cambiar de período y descartar estos cambios?')) event.preventDefault(); else { dirty = false; monthlyDirty = false; } });
  window.addEventListener('beforeunload', event => { if (dirty || monthlyDirty) { event.preventDefault(); event.returnValue = ''; } });
  window.addEventListener('pageshow', event => {
    if (event.persisted && !dirty && !monthlyDirty && !readOnly) window.location.reload();
  });
  document.getElementById('copy-payroll-form')?.addEventListener('input', () => {
    const review = document.getElementById('copy-review'); if (review) review.hidden = true;
  });
  document.getElementById('copy-payroll-form')?.addEventListener('submit', event => {
    if (dirty || monthlyDirty) { event.preventDefault(); status.textContent = 'Guarda primero los cambios de nómina y del cuadro mensual antes de copiar.'; status.className = 'alert alert-warning'; status.scrollIntoView({ block: 'center' }); return; }
    event.currentTarget.querySelector('input[name="payload"]').value = JSON.stringify(plan);
  });
  document.getElementById('confirm-payroll-copy')?.addEventListener('submit', event => {
    if (dirty || monthlyDirty) { event.preventDefault(); status.textContent = 'La nómina cambió después de revisar la copia. Guarda y revisa nuevamente.'; status.scrollIntoView({ block: 'center' }); }
  });
  const monthlyForm = document.getElementById('payroll-monthly-inputs-form');
  function monthlyChanges() {
    const changes = Object.create(null);
    monthlyForm?.querySelectorAll('[data-monthly-person]').forEach(node => {
      if (node.matches(':disabled')) return;
      const value = node.value === '' ? null : Number(node.value);
      const initial = node.dataset.initial === '' ? null : Number(node.dataset.initial);
      if (value === initial) return;
      const month = node.dataset.monthlyMonth, id = node.dataset.monthlyPerson;
      changes[month] ??= Object.create(null); changes[month][id] ??= Object.create(null); changes[month][id][node.dataset.monthlyField] = value;
    });
    return changes;
  }
  function monthlyTotals() {
    monthlyForm?.querySelectorAll('[data-monthly-row]').forEach(row => {
      const nodes = [...row.querySelectorAll('[data-monthly-person]')], automatic = [...row.querySelectorAll('[data-monthly-auto]')]; let total = automatic.reduce((sum,node) => sum + Number(node.dataset.monthlyAuto), 0), pending = 0;
      nodes.forEach(node => { if (node.value === '') pending++; else if (Number.isFinite(Number(node.value))) total += Number(node.value); });
      row.querySelector('[data-monthly-total]').textContent = nodes.length || automatic.length ? `${money(total)}${pending ? ` · ${pending} pendientes` : ''}` : '—';
    });
    monthlyDirty = Object.keys(monthlyChanges()).length > 0;
    const note = document.getElementById('monthly-inputs-status');
    if (note && monthlyDirty) note.textContent = 'Valores mensuales pendientes de guardar. El botón guarda los meses modificados y recalcula sus cargas.';
  }
  monthlyForm?.addEventListener('input', monthlyTotals);
  monthlyForm?.addEventListener('keydown', event => {
    if (event.key !== 'Enter' || !event.target.matches('[data-monthly-person]')) return;
    event.preventDefault(); const nodes = [...monthlyForm.querySelectorAll('[data-monthly-person]:not(:disabled)')]; nodes[nodes.indexOf(event.target) + 1]?.focus();
  });
  monthlyForm?.addEventListener('submit', event => {
    const changes = monthlyChanges();
    if (!Object.keys(changes).length) { event.preventDefault(); document.getElementById('monthly-inputs-status').textContent = 'No hay valores mensuales nuevos para guardar.'; return; }
    const invalid = form.querySelector('input:invalid,textarea:invalid,select:invalid');
    if (invalid) { event.preventDefault(); const panel = invalid.closest('.tab-panel'); if (panel) { document.getElementById('payroll-settings').open = true; activateTab(panel.id.replace('panel-', '')); } invalid.closest('details')?.setAttribute('open', ''); invalid.reportValidity(); return; }
    monthlyForm.querySelector('[name="payload"]').value = JSON.stringify(plan);
    monthlyForm.querySelector('[name="monthly_changes"]').value = JSON.stringify(changes);
    clearTimeout(timer); request?.abort(); dirty = false; monthlyDirty = false;
  });
  document.getElementById('reset-monthly-inputs')?.addEventListener('click', () => {
    monthlyForm.querySelectorAll('[data-monthly-person]').forEach(node => { node.value = node.dataset.initial; }); monthlyTotals();
    document.getElementById('monthly-inputs-status').textContent = 'Se restauraron los valores guardados. No se modificó ninguna nómina.';
  });
  monthlyTotals();
  renderPeople(); renderMappings(); renderBands();
  document.querySelectorAll('[data-path]').forEach(node => {
    if (node.type === 'checkbox') node.checked = get(node.dataset.path) === true;
    else node.value = get(node.dataset.path) ?? '';
  });
  syncAnnualParameters(); renderCalculation(); activateTab('accounts'); payload();
  if (data.rejected) {
    pendingWorkerDiscounts();
    dirty = true; pendingGrid(); document.getElementById('payroll-results').hidden = true;
    for (const key of Object.keys(data.components)) { document.getElementById(`amount-${key}`).textContent = 'Por recalcular'; document.getElementById(`state-${key}`).textContent = 'Por recalcular'; }
    document.getElementById('unlinked-accounts').replaceChildren(el('p', 'La revisión de cuentas se actualizará al corregir y recalcular.', 'help'));
    status.textContent = 'La propuesta enviada se conserva en pantalla. Corrige los datos señalados y recalcula antes de guardar.';
  }
})();
