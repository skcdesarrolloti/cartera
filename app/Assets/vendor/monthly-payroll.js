(() => {
  'use strict';
  const data = JSON.parse(document.getElementById('monthly-payroll-data').textContent);
  const plan = data.plan;
  const form = document.getElementById('monthly-payroll-form');
  const readOnly = data.readOnly;
  const status = document.getElementById('calculation-status');
  const money = value => value === null || value === undefined ? 'Pendiente' : new Intl.NumberFormat('es-CO', { style: 'currency', currency: 'COP', maximumFractionDigits: 2 }).format(value);
  let calculation = data.calculation;
  let dirty = false, generation = 0, timer, request;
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
    node.setAttribute('aria-label', label); node.disabled = readOnly;
    if (type === 'number') { node.min = '0'; node.step = 'any'; if (max !== undefined) node.max = String(max); }
    else node.maxLength = 160;
    node.value = get(path) ?? '';
    return node;
  }
  function select(path, label, options) {
    const node = el('select'); node.className = 'form-select'; node.dataset.path = path; node.disabled = readOnly;
    node.setAttribute('aria-label', label);
    for (const [value, text] of options) { const option = el('option', text); option.value = value; option.selected = String(get(path) ?? '') === String(value); node.append(option); }
    return node;
  }
  function field(label, node) {
    const wrap = el('label', label, 'field'); wrap.append(node); return wrap;
  }
  function renderPeople() {
    const body = document.getElementById('payroll-people'); body.replaceChildren();
    plan.people.forEach((person, index) => {
      const prefix = `people.${index}`; const row = el('tr');
      const salaryBox = el('div');
      salaryBox.append(select(`${prefix}.salary_mode`, 'Forma de calcular el salario', [['directo', 'Asignación directa'], ['incremento', `Salario ${data.year - 1} + aumento`]]));
      if ((person.salary_mode ?? 'directo') === 'incremento') {
        salaryBox.append(field(`Salario base ${data.year - 1} · COP`, input(`${prefix}.base_salary`, `Salario base ${data.year - 1}`)),
          field('Aumento individual · %', input(`${prefix}.increase_pct`, 'Porcentaje de aumento individual', 'number', 300)),
          select(`${prefix}.increase_reason`, 'Motivo del aumento individual', [['gobierno', 'Incremento del gobierno'], ['empresa', 'Empresa · calificación / mérito'], ['mixto', 'Gobierno + reconocimiento']]),
          el('div', `Asignación ${data.year}: `, 'help'));
        const result = el('strong', 'Por calcular'); result.id = `salary-result-${person.id}`; salaryBox.append(result);
      } else salaryBox.append(input(`${prefix}.salary`, 'Asignación salarial mensual'));
      const arlInput = input(`${prefix}.arl`, 'Tarifa ARL individual', 'number', 100); arlInput.setAttribute('list', 'payroll-arl-rates');
      const nameBox = el('div'); nameBox.append(input(`${prefix}.name`, 'Nombre del funcionario', 'text'), field('Referencia de dotación', select(`${prefix}.uniform_type`, 'Referencia de dotación', [['pendiente', 'Por definir'], ['hombre', 'Hombre'], ['mujer', 'Mujer'], ['personalizada', 'Costo individual']])));
      const values = [nameBox, input(`${prefix}.role`, 'Cargo', 'text'),
        salaryBox, input(`${prefix}.days`, 'Días del mes', 'number', 30),
        select(`${prefix}.transport_mode`, 'Auxilio', [['auto', 'Automático'], ['no', 'No aplica'], ['manual', 'Valor manual del mes']]),
        select(`${prefix}.exemption`, 'Exoneración patronal', [['pendiente', 'Por definir'], ['si', 'Exonerado · revisar requisitos'], ['no', 'Sin exoneración']]),
        arlInput];
      for (const node of values) { const cell = el('td'); cell.append(node); row.append(cell); }
      const commissionCell = el('td'); const commission = input(`${prefix}.commission_pending`, 'Tiene comisión pendiente de ingresos', 'checkbox');
      commission.className = 'form-check-input'; commission.checked = person.commission_pending; commissionCell.append(commission, el('span', ' Pendiente de ingresos', 'help')); row.append(commissionCell);
      const actions = el('td', undefined, 'screen-only'); const more = el('button', 'Dotación y datos', 'btn btn-sm btn-outline-secondary'); more.type = 'button';
      more.setAttribute('aria-expanded', 'false'); more.setAttribute('aria-controls', `person-details-${index}`);
      const detailRow = el('tr', undefined, 'person-details'); detailRow.id = `person-details-${index}`; detailRow.hidden = true;
      more.addEventListener('click', () => { detailRow.hidden = !detailRow.hidden; more.setAttribute('aria-expanded', String(!detailRow.hidden)); }); actions.append(more);
      if (!readOnly) {
        const remove = el('button', 'Quitar del mes', 'btn btn-sm btn-link text-danger mt-2'); remove.type = 'button';
        remove.addEventListener('click', () => { plan.people.splice(index, 1); renderPeople(); changed(); }); actions.append(remove);
      }
      row.append(actions); body.append(row);
      const detailCell = el('td'); detailCell.colSpan = 9; const grid = el('div', undefined, 'rate-grid');
      grid.append(field('Fecha de ingreso', input(`${prefix}.employment_start`, 'Fecha de ingreso', 'date')), field('Fecha de retiro · opcional', input(`${prefix}.employment_end`, 'Fecha de retiro', 'date')),
        field('Condición de dotación', select(`${prefix}.uniform_policy`, 'Condición de dotación', [['legal', 'Regla legal · salario y antigüedad'], ['empresa', 'Beneficio voluntario de la empresa']])), field('Costo individual por entrega · opcional', input(`${prefix}.uniform_override`, 'Costo individual de dotación')));
      const fields = [['extras', 'Otros pagos salariales · opcional'], ['non_salary', 'Otros no salariales · COP'], ['transport_override', 'Auxilio manual del mes · COP'], ['ibc_override', 'IBC manual · vacío = automático'], ['benefits_override', 'Base prima y cesantías · vacío = automática'], ['vacations_override', 'Base vacaciones · vacío = automática'], ['solidarity_override', 'Solidaridad · % manual, vacío = escala'], ['withholding', 'Retención en la fuente · COP'], ['deductions', 'Otras deducciones / préstamos · COP']];
      for (const [key, label] of fields) grid.append(field(label, input(`${prefix}.${key}`, label, 'number', key === 'solidarity_override' ? 100 : undefined)));
      const notes = el('textarea'); notes.className = 'form-control'; notes.dataset.path = `${prefix}.notes`; notes.value = person.notes ?? ''; notes.maxLength = 2000; notes.disabled = readOnly;
      detailCell.append(grid, field('Observaciones del funcionario', notes)); detailRow.append(detailCell); body.append(detailRow);
    });
    if (!plan.people.length) { const row = el('tr'); const cell = el('td', 'Agrega el primer funcionario para estructurar la nómina de este mes.', 'py-4 muted'); cell.colSpan = 9; row.append(cell); body.append(row); }
  }
  function componentCell(key, label) {
    const cell = el('td', label); const guide = data.academy?.[key];
    if (!guide) return cell;
    const details = el('details', undefined, 'help mt-2'); details.style.minWidth = '240px'; details.style.maxWidth = '480px';
    details.append(el('summary', 'Base, fórmula y norma'));
    const content = el('div', undefined, 'mt-3');
    for (const [field, title] of [['base', 'Base'], ['formula', 'Cálculo'], ['conditions', 'Condiciones y revisión'], ['timing', 'Presupuesto y pago']]) {
      const paragraph = el('p'); paragraph.append(el('strong', `${title}: `), document.createTextNode(guide[field])); content.append(paragraph);
    }
    const sources = el('div'); sources.append(el('strong', 'Fuentes oficiales: '));
    for (const [title, url] of Object.entries(guide.sources)) {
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
      const existing = plan.accounts[key];
      if (existing && !options.some(([code]) => code === existing)) options.push([existing, `${existing} · revisar: cuenta no disponible`]);
      const cell = el('td'); cell.append(select(`accounts.${key}`, `Cuenta de ${label}`, options)); row.append(cell);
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
    ['Componente', 'Cuenta contable', 'Valor · COP'].forEach(label => headRow.append(el('th', label))); head.append(headRow); table.append(head); const body = el('tbody');
    for (const [key, amount] of Object.entries(line.components)) { const component = calculation.components[key]; const row = el('tr'); row.append(componentCell(key, component.label), el('td', component.code ? `${component.code} · ${component.account_name || 'Revisar cuenta'}` : 'Falta asociar cuenta'), el('td', money(amount), 'num')); body.append(row); }
    table.append(body); const wrap = el('div', undefined, 'scroll-table'); wrap.append(table); box.append(wrap);
  }
  function renderCalculation() {
    document.getElementById('payroll-results').hidden = false;
    document.getElementById('simulation-label').hidden = !calculation.simulation;
    const summary = document.getElementById('payroll-summary'); summary.replaceChildren();
    for (const [label, value] of [['Costo base con provisiones', money(calculation.totals.cost_fixed)], ['Costo completo', money(calculation.totals.cost_total)], ['Neto en dinero · base fija', money(calculation.totals.net_fixed)], ['Pagos base sin provisiones', money(calculation.totals.payments_base)], ['Aportes de la empresa', money(calculation.totals.employer_contributions)], ['Provisiones del mes', money(calculation.totals.provisions)], ['Dotación del mes', money(calculation.totals.uniform)], ['Componentes sin cuenta', calculation.missing_accounts]]) {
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
      calculation = result; renderCalculation(); status.textContent = 'Cálculo actualizado · cambios pendientes de guardar.'; status.className = 'alert alert-info';
    } catch (error) {
      if (error.name === 'AbortError' || version !== generation) return;
      status.textContent = error.message; status.className = 'alert alert-warning';
    }
  }
  function changed() {
    dirty = true; generation++; payload(); clearTimeout(timer);
    document.getElementById('payroll-results').hidden = true;
    plan.people.forEach(person => { const node = document.getElementById(`salary-result-${person.id}`); if (node) node.textContent = 'Por calcular'; });
    for (const key of Object.keys(data.components)) { document.getElementById(`amount-${key}`).textContent = 'Por recalcular'; document.getElementById(`state-${key}`).textContent = 'Por recalcular'; }
    document.getElementById('unlinked-accounts').replaceChildren(el('p', 'La revisión de cuentas se actualizará con el cálculo.', 'help'));
    status.textContent = 'Actualizando cálculo… La propuesta todavía no se ha guardado.'; status.className = 'alert alert-light border';
    const current = generation; timer = setTimeout(() => recalculate(current), 650);
  }
  form.addEventListener('input', event => {
    const node = event.target; const path = node.dataset.path;
    if (!path || readOnly) return;
    set(path, node.type === 'checkbox' ? node.checked : (node.type === 'number' ? (node.value === '' ? null : Number(node.value)) : node.value));
    if (path.endsWith('.salary_mode')) renderPeople();
    changed();
  });
  form.addEventListener('submit', event => {
    if (readOnly) { event.preventDefault(); return; }
    const invalid = form.querySelector('input:invalid,textarea:invalid,select:invalid');
    if (invalid) { event.preventDefault(); const panel = invalid.closest('.tab-panel'); if (panel) activateTab(panel.id.replace('panel-', '')); invalid.reportValidity(); return; }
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
    plan.people.push({ id: crypto.randomUUID(), name: '', role: '', salary: null, salary_mode: data.year === 2027 ? 'incremento' : 'directo', base_salary: null, increase_pct: null, increase_reason: 'empresa', days: 30, transport_mode: 'auto', exemption: 'pendiente', arl: null, commission_pending: false, extras: 0, non_salary: 0, transport_override: null, ibc_override: null, benefits_override: null, vacations_override: null, solidarity_override: null, withholding: 0, deductions: 0, employment_start: '', employment_end: '', uniform_type: 'pendiente', uniform_policy: 'legal', uniform_override: null, notes: '' });
    renderPeople(); changed(); document.querySelector('#payroll-people tr:nth-last-child(2) input')?.focus();
  });
  document.getElementById('add-health-band')?.addEventListener('click', () => {
    if (plan.parameters.health.bands.length >= 30) return;
    const bands = plan.parameters.health.bands;
    const last = bands.at(-1); const preceding = bands.length > 1 ? Number(bands.at(-2).limit || 0) : 0;
    if (last?.limit === null) last.limit = preceding + 2;
    bands.push({ limit: null, rate: null }); renderBands(); changed();
  });
  document.getElementById('payroll-period').addEventListener('submit', event => { if (dirty && !confirm('Hay una propuesta sin guardar. ¿Cambiar de período y descartar estos cambios?')) event.preventDefault(); else dirty = false; });
  window.addEventListener('beforeunload', event => { if (dirty) { event.preventDefault(); event.returnValue = ''; } });
  document.getElementById('copy-payroll-form')?.addEventListener('input', () => {
    const review = document.getElementById('copy-review'); if (review) review.hidden = true;
  });
  document.getElementById('copy-payroll-form')?.addEventListener('submit', event => {
    if (dirty) { event.preventDefault(); status.textContent = 'Guarda primero los cambios del mes origen antes de copiar.'; status.className = 'alert alert-warning'; status.scrollIntoView({ block: 'center' }); return; }
    event.currentTarget.querySelector('input[name="payload"]').value = JSON.stringify(plan);
  });
  document.getElementById('confirm-payroll-copy')?.addEventListener('submit', event => {
    if (dirty) { event.preventDefault(); status.textContent = 'La nómina cambió después de revisar la copia. Guarda y revisa nuevamente.'; status.scrollIntoView({ block: 'center' }); }
  });
  renderPeople(); renderMappings(); renderBands();
  document.querySelectorAll('[data-path]').forEach(node => {
    if (node.type === 'checkbox') node.checked = get(node.dataset.path) === true;
    else node.value = get(node.dataset.path) ?? '';
  });
  renderCalculation(); activateTab('people'); payload();
  if (data.rejected) {
    dirty = true; document.getElementById('payroll-results').hidden = true;
    for (const key of Object.keys(data.components)) { document.getElementById(`amount-${key}`).textContent = 'Por recalcular'; document.getElementById(`state-${key}`).textContent = 'Por recalcular'; }
    document.getElementById('unlinked-accounts').replaceChildren(el('p', 'La revisión de cuentas se actualizará al corregir y recalcular.', 'help'));
    status.textContent = 'La propuesta enviada se conserva en pantalla. Corrige los datos señalados y recalcula antes de guardar.';
  }
})();
