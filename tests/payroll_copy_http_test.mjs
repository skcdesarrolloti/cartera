// Ejecutar exclusivamente contra el servidor local de pruebas con fixture MySQL.
import assert from 'node:assert/strict';

const base = process.env.CARTERA_TEST_HTTP_BASE;
if (base !== 'http://127.0.0.1:8789') throw Error('Configura CARTERA_TEST_HTTP_BASE=http://127.0.0.1:8789 para la instancia temporal.');
const path = '/public/finanzas/presupuesto-gestion/variables/costos-gastos/nomina';
let cookie = '';
let checks = 0;
async function request(url, options = {}) {
  const response = await fetch(base + url, { redirect: 'manual', ...options, headers: { ...(cookie ? { Cookie: cookie } : {}), ...options.headers } });
  const session = response.headers.get('set-cookie'); if (session) cookie = session.split(';')[0];
  return { response, body: await response.text() };
}
function check(condition, message) { assert.ok(condition, message); checks++; }
function data(html) { return JSON.parse(html.match(/id="monthly-payroll-data">([\s\S]*?)<\/script>/)[1]); }
function hidden(html, name) { const match = html.match(new RegExp(`name="${name}" value="([^"]*)"`)); assert.ok(match, `Campo ${name}`); return match[1]; }
let page = await request(path + '?anio=2027&mes=1');
check(page.response.status === 200, 'GET real de nómina');
check(page.body.includes('data-workspace-tab="copy"') && page.body.includes('Resumen anual →') && page.body.includes('vista=resumen'), 'Pestanas y salida directa al resumen anual del anio consultado');
check(/id="workspace-copy"[^>]*hidden/.test(page.body), 'Copia oculta al entrar a nomina');
const emptyPeriod = await request(path + '?anio=2099&mes=1');
check(emptyPeriod.response.status === 200 && emptyPeriod.body.includes('Enero 2099 no tiene funcionarios en la versión consultada.'), 'Mes vacío identificado fuera de la tabla desplazable');
check(/id="payroll-grid-wrap"\s+hidden/.test(emptyPeriod.body) && emptyPeriod.body.includes('Tabla de nómina · Enero 2099'), 'Mes vacío no presenta tabla con totales cero como nómina calculada');
check(/<details[^>]*id="payroll-worker-discounts"[^>]*>/.test(page.body) && !/<details[^>]*id="payroll-worker-discounts"[^>]*\bopen\b/.test(page.body), 'Descuentos informativos en acordeon inicialmente cerrado');
check(page.body.includes('id="worker-discounts-body"') && page.body.includes('id="worker-discounts-totals"') && page.body.includes('id="payroll-health-reform"') && page.body.includes('pendiente de norma definitiva'), 'Cuadro de descuentos y condicion futura de salud disponibles');
check(page.body.includes('data-rate-label="salud_empresa"') && page.body.includes('data-rate-label="caja,sena,icbf"') && page.body.includes('id="payroll-completion"'), 'Tabla muestra porcentajes y revisión de pendientes');
const source = data(page.body); const csrf = hidden(page.body, 'csrf'); const expected = hidden(page.body, 'expected');
check(source.plan.people.length === 2, 'Fixture de dos funcionarios');
function post(action, extras = {}, plan = source.plan) {
  const body = new URLSearchParams({ action, csrf, expected, anio: '2027', mes: '1', area_id: '1', payload: JSON.stringify(plan), ...extras });
  return body;
}
let result = await request(path + '?anio=2027&mes=1', { method: 'POST', headers: { Accept: 'application/json' }, body: post('calculate', { csrf: 'incorrecto' }) });
check(result.response.status === 422, 'Cálculo exige CSRF');
result = await request(path + '?anio=2027&mes=1', { method: 'POST', headers: { Accept: 'application/json' }, body: post('calculate') });
check(result.response.status === 200 && JSON.parse(result.body).totals.uniform === 0, 'Cálculo usa ruta real y no entrega dotación en enero');
const recalculated = JSON.parse(result.body);
check(Object.keys(recalculated.academy).length === 22 && recalculated.lines[0].applied_rates.arl === source.plan.people[0].arl, 'Recalculo devuelve academia y ARL individual vigentes');
const rateDraft = structuredClone(source.plan); rateDraft.parameters.rates.salud_empresa = 7.75;
const rateResponse = await request(path + '?anio=2027&mes=1', { method: 'POST', headers: { Accept: 'application/json' }, body: post('calculate', {}, rateDraft) });
check(rateResponse.response.status === 200 && JSON.parse(rateResponse.body).academy.salud_empresa.base.includes('7,75 %'), 'Academia actualiza porcentaje con el mismo cálculo sin guardar');
const ipcDraft = structuredClone(source.plan); ipcDraft.parameters.ipc_pct = 6; ipcDraft.parameters.previous_minimum = 1750905;
ipcDraft.people[0].salary_mode = 'incremento'; ipcDraft.people[0].base_salary = 1750905; ipcDraft.people[0].increase_pct = 10;
const ipcResponse = await request(path + '?anio=2027&mes=1', { method: 'POST', headers: { Accept: 'application/json' }, body: post('calculate', {}, ipcDraft) });
check(ipcResponse.response.status === 200 && JSON.parse(ipcResponse.body).lines[0].salary === 1855959.3 && JSON.parse(ipcResponse.body).lines[0].increase_source === 'ipc', 'Ruta real aplica IPC en lugar de aumento individual');
check(page.body.includes('id="parameter-ipc"') && page.body.includes('Salario mínimo de 2026'), 'Pantalla ofrece IPC y referencia dinamica del anio base');
const changed = structuredClone(source.plan); changed.people[0].increase_pct = 20;
let body = post('preview_copy', { copy_reason: 'Prueba HTTP de cambios no guardados' }, changed); body.append('copy_months[]', '4');
result = await request(path, { method: 'POST', body });
check(result.body.includes('Guárdalos antes de copiar') && !result.body.includes('id="copy-review"'), 'No copia cambios sin guardar');
body = post('preview_copy', { copy_reason: 'Prueba HTTP de copia de planta anual' });
for (const month of [2, 4, 8, 12]) body.append('copy_months[]', String(month));
result = await request(path, { method: 'POST', body });
check(result.body.includes('id="copy-review"'), 'Revisión de copia preparada');
check(result.body.includes('La copia todavía no se ha guardado.') && /id="workspace-tab-copy"[^>]*aria-selected="true"/.test(result.body), 'Revision pendiente abre copia y no informa guardado');
check(!/id="workspace-copy"[^>]*hidden/.test(result.body) && /id="workspace-people"[^>]*hidden/.test(result.body), 'Revision muestra solo apartado de copia');
check(result.body.includes('750.000,00'), 'Revisión recalcula vestido/calzado hombre y mujer en meses de entrega');
const token = hidden(result.body, 'copy_token');
const confirm = new URLSearchParams({ action: 'confirm_copy', csrf, copy_token: token, anio: '2027', mes: '1', area_id: '1' });
result = await request(path, { method: 'POST', body: confirm });
check(result.body.includes('Confirma crear una nueva revisión'), 'Meses existentes requieren reconocimiento explícito');
confirm.set('replace_existing', '1'); result = await request(path, { method: 'POST', body: confirm });
check(result.response.status === 303 && result.response.headers.get('location').includes('copied=1'), 'Confirmación guarda y redirige');
const completed = await request(result.response.headers.get('location'));
check(completed.body.includes('Copia confirmada y guardada en 4 meses.') && completed.body.includes('Revisar presupuesto anual →'), 'Guardado confirmado orienta al resumen anual');
const april = data((await request(path + '?anio=2027&mes=4')).body);
check(april.calculation.totals.uniform === 750000, 'Dotación persistida y calculada para abril');
check(april.plan.people[0].increase_pct === 10 && april.plan.people[1].arl === 2.436, 'Aumento y ARL persistidos por funcionario');
check(april.plan.copy_source.month === 1, 'Trazabilidad de origen persistida');
const oldAprilVersion = hidden((await request(path + '?anio=2027&mes=4')).body, 'expected');
result = await request(path, { method: 'POST', body: confirm });
check(result.body.includes('revisión de copia venció'), 'Token no permite repetir copia');
check(hidden((await request(path + '?anio=2027&mes=4')).body, 'expected') === oldAprilVersion, 'Reenvío no duplica versiones');
check(hidden((await request(path + '?anio=2027&mes=1')).body, 'expected') === expected, 'Mes origen permanece intacto');
const matrix = await request('/public/finanzas/presupuesto-gestion/variables/costos-gastos?presupuesto_anio=2027&vista=resumen');
check(matrix.response.status === 200 && matrix.body.includes('750.000,00'), 'Matriz anual se alimenta desde los destinos guardados');
const withCommission = structuredClone(source.plan);
withCommission.people[0].commission_pending = false;
withCommission.people[0].commission_amount = 500000;
withCommission.people[0].training = 20000;
result = await request(path + '?anio=2027&mes=1', { method: 'POST', headers: { Accept: 'application/json' }, body: post('calculate', {}, withCommission) });
const commissionCalculation = JSON.parse(result.body);
check(result.response.status === 200 && commissionCalculation.lines[0].components.comisiones === 500000, 'Controlador calcula comision informada');
const expectedHealth = Math.round((source.calculation.lines[0].ibc - (source.plan.people[0].commission_amount || 0) + 500000) * .085 * 100) / 100;
check(commissionCalculation.lines[0].components.salud_empresa === expectedHealth, 'Salud se actualiza por comision sin recargar el periodo');
const expectedTraining = Math.round(commissionCalculation.lines[0].components.salario * .01 * 100) / 100;
check(commissionCalculation.lines[0].components.capacitacion === expectedTraining && commissionCalculation.lines[0].cost_total !== null, 'Capacitacion automatica integra costo completo sin tomar importe manual');
const marchPage = await request(path + '?anio=2027&mes=3');
const marchSave = new URLSearchParams({ action: 'save', csrf, expected: hidden(marchPage.body, 'expected'), anio: '2027', mes: '3', area_id: '1', reason: 'Prueba local de tabla simplificada y comisiones', payload: JSON.stringify(withCommission) });
result = await request(path + '?anio=2027&mes=3', { method: 'POST', body: marchSave });
check(result.response.status === 303, 'Guardado real de comisiones y formacion en base temporal');
const savedMarch = data((await request(path + '?anio=2027&mes=3')).body);
check(savedMarch.plan.people[0].commission_amount === 500000 && savedMarch.calculation.lines[0].components.capacitacion === expectedTraining, 'Lectura posterior conserva comision y recalcula capacitacion al uno por ciento');
check(savedMarch.calculation.lines[0].components.salud_empresa === commissionCalculation.lines[0].components.salud_empresa, 'Recuperacion recalcula cargas de comisiones correctamente');
console.log(`OK: ${checks} comprobaciones HTTP del controlador, CSRF, copia, historial y matriz anual.`);
