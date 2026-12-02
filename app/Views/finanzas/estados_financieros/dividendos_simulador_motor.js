/* Motor puro de escenarios. Importes en COP; calculos monetarios internos en centavos. */
(function (root, factory) {
  if (typeof module === 'object' && module.exports) module.exports = factory();
  else root.DividendosSimulador = factory();
})(typeof globalThis !== 'undefined' ? globalThis : this, function () {
  'use strict';
  const labels = {sin_reparto: 'Sin reparto (referencia)', estable: 'Dividendo estable', mixta: 'Mixta', porcentaje: 'Porcentaje de utilidades', residual: 'Residual'};
  const fail = message => { throw new Error(message); };
  const money = (v, label, negative = false) => {
    if (typeof v !== 'number' || !Number.isFinite(v) || (!negative && v < 0) || Math.abs(v) > 1e12) fail('Revisa ' + label + ': importe requerido, maximo 1 billon de COP por celda.');
    return Math.round(v * 100);
  };
  const percent = (v, label) => {
    if (typeof v !== 'number' || !Number.isFinite(v) || v < 0 || v > 100) fail('Revisa ' + label + ': debe estar entre 0 y 100.');
    return v;
  };
  function simulate(input) {
    const initial = money(input.initial, 'caja inicial');
    const profit = money(input.profit, 'utilidad distribuible del supuesto');
    const floor = money(input.minimum, 'caja minima');
    const rate = percent(input.percentage, 'porcentaje de utilidades');
    const stable = money(input.stable, 'dividendo estable');
    const mixedBase = money(input.mixedBase, 'base mixta');
    const extra = percent(input.mixedExtra, 'porcentaje extra de politica mixta');
    const withholding = input.withholding == null ? null : percent(input.withholding, 'retencion ilustrativa');
    if (!['cuotas', 'unico'].includes(input.schedule)) fail('Selecciona el calendario comun de pago.');
    if (input.schedule === 'unico' && (!Number.isInteger(input.month) || input.month < 1 || input.month > 12)) fail('Selecciona el mes de pago.');
    if (!Array.isArray(input.months) || input.months.length !== 12) fail('Completa los doce meses.');
    let cash = initial;
    const reference = [];
    let financing = 0;
    let principal = 0;
    input.months.forEach((row, index) => {
      const operating = money(row.operating, 'flujo operativo del mes ' + (index + 1), true);
      const capex = money(row.capex, 'CAPEX del mes ' + (index + 1));
      const debt = money(row.financing, 'financiacion del mes ' + (index + 1));
      const repayment = money(row.principal, 'abono a capital del mes ' + (index + 1));
      financing += debt; principal += repayment;
      cash += operating - capex + debt - repayment;
      if (!Number.isSafeInteger(cash)) fail('Los importes acumulados superan el rango permitido.');
      reference.push(cash);
    });
    const payments = total => {
      if (input.schedule === 'unico') return Array.from({length: 12}, (_, i) => i === input.month - 1 ? total : 0);
      const part = Math.floor(total / 12);
      return Array.from({length: 12}, (_, i) => i === 11 ? total - part * 11 : part);
    };
    const closing = total => {
      let cumulative = 0;
      return payments(total).map((payment, i) => { cumulative += payment; return reference[i] - cumulative; });
    };
    const baselineBreach = reference.findIndex(v => v < floor);
    // Mayor pago total compatible con la caja minima de TODOS los cierres y el calendario comun.
    let low = 0;
    let high = baselineBreach < 0 ? Math.max(0, reference[11] - floor) : 0;
    while (low < high) {
      const middle = low + Math.ceil((high - low) / 2);
      if (closing(middle).every(v => v >= floor)) low = middle;
      else high = middle - 1;
    }
    const capacity = low;
    const totals = {sin_reparto: 0, estable: stable,
      mixta: mixedBase + Math.round(Math.max(profit - mixedBase, 0) * extra / 100),
      porcentaje: Math.round(profit * rate / 100), residual: Math.min(profit, capacity)};
    const scenarios = Object.keys(labels).map(id => {
      const total = totals[id];
      const balances = closing(total);
      const firstBreach = balances.findIndex(v => v < floor);
      const minimum = Math.min(...balances);
      const tax = withholding == null ? null : Math.round(total * withholding / 100);
      return {id, label: labels[id], total: total / 100, retained: (profit - total) / 100,
        closing: balances.map(v => v / 100), payments: payments(total).map(v => v / 100),
        final: balances[11] / 100, minimum: minimum / 100, shortfall: Math.max(0, floor - minimum) / 100,
        firstBreach: firstBreach < 0 ? null : firstBreach + 1, exceedsProfit: total > profit,
        withinLimits: firstBreach < 0 && total <= profit,
        withholding: tax === null ? null : tax / 100, net: tax === null ? null : (total - tax) / 100};
    });
    return {scenarios, capacity: capacity / 100, reference: reference.map(v => v / 100),
      baselineBreach: baselineBreach < 0 ? null : baselineBreach + 1,
      minimum: floor / 100, netBorrowing: (financing - principal) / 100};
  }
  // Un solo ejemplo compartido por la interfaz y sus comprobaciones.
  function createExample(year) {
    return {year, initial:120000000, profit:100000000, minimum:30000000,
      stable:80000000, mixedBase:30000000, mixedExtra:30, percentage:50,
      withholding:null, schedule:'cuotas', month:null,
      months:Array.from({length:12}, (_,i) => ({operating:10000000,
        capex:i===2 ? 90000000 : i===7 ? 60000000 : 0,
        financing:i===2 ? 40000000 : i===7 ? 30000000 : 0, principal:2000000}))};
  }
  return {simulate, createExample};
});
