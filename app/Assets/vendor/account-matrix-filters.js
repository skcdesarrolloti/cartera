(function () {
  'use strict';
  function matchesCode(code, digits, mode) {
    if (!digits) return true;
    var value = String(code == null ? '' : code).trim();
    if (!/^\d+$/.test(value) || !/^[1-9]\d*$/.test(String(digits))) return false;
    return mode === 'minimum' ? value.length >= Number(digits) : value.length === Number(digits);
  }
  function matches(row, profile, status, digits, mode) {
    if (!matchesCode(row.code, digits, mode)) return false;
    if (status === 'todos') return true;
    if (!row.detail) return false;
    var flag = String(row[profile]);
    if (status === 'incluidos') return flag === '1';
    if (status === 'excluidos') return flag === '0';
    if (status === 'pendientes') return flag !== '1' && flag !== '0';
    if (flag === '0') return false;
    return (status === 'con_saldo' && row.balance === 'nonzero') ||
      (status === 'en_cero' && row.balance === 'zero') ||
      (status === 'sin_dato' && row.balance === 'missing');
  }
  if (typeof module !== 'undefined' && module.exports) module.exports = { matches: matches, matchesCode: matchesCode };
  if (typeof document === 'undefined') return;
  var profile = document.getElementById('matrix-filter-profile');
  var status = document.getElementById('matrix-filter-status');
  var digits = document.getElementById('matrix-filter-digits');
  var digitMode = document.getElementById('matrix-filter-digit-mode');
  var form = document.getElementById('matrix-edit-form');
  if (!profile || !status || !form) return;
  var rows = Array.from(form.querySelectorAll('[data-matrix-row]'));
  if (digits) {
    Array.from(new Set(rows.map(function (row) { return (row.dataset.accountCode || '').trim(); })
      .filter(function (code) { return /^\d+$/.test(code); }).map(function (code) { return code.length; })))
      .sort(function (a, b) { return a - b; }).forEach(function (length) {
        var option = document.createElement('option'); option.value = String(length);
        option.textContent = length + (length === 1 ? ' dígito' : ' dígitos'); digits.appendChild(option);
      });
  }
  function data(row) {
    return {
      detail: row.dataset.detail === '1', balance: row.dataset.balance, code: row.dataset.accountCode,
      niif: row.querySelector('select[name="row_niif[]"]').value,
      gerencial: row.querySelector('select[name="row_gerencial[]"]').value
    };
  }
  function render() {
    var shown = 0, details = 0;
    var length = digits ? digits.value : ''; var mode = digitMode ? digitMode.value : 'exact';
    if (digitMode) digitMode.disabled = !length;
    var models = rows.map(data);
    rows.forEach(function (row, i) {
      row.hidden = !matches(models[i], profile.value, status.value, length, mode);
      if (!row.hidden) { shown++; if (models[i].detail) details++; }
    });
    // Hidden fields remain enabled: filtering must never change the submitted matrix.
    form.querySelectorAll('[data-matrix-profile]').forEach(function (cell) {
      cell.hidden = cell.dataset.matrixProfile !== profile.value;
    });
    Array.from(status.options).forEach(function (option) {
      if (!option.dataset.label) option.dataset.label = option.textContent;
      var count = models.filter(function (row) { return matches(row, profile.value, option.value, length, mode); }).length;
      option.textContent = option.dataset.label + ' (' + count + ')';
    });
    document.getElementById('matrix-filter-context').textContent = 'Revisando ' + profile.value.toUpperCase() +
      ' · ' + shown + (shown === 1 ? ' cuenta visible: ' : ' cuentas visibles: ') + details + ' de detalle / por confirmar y ' + (shown - details) + ' padres de referencia.' + (length ? ' Códigos de ' + (mode === 'minimum' ? 'al menos ' : 'exactamente ') + length + (length === '1' ? ' dígito.' : ' dígitos.') : ' Todas las longitudes.');
    document.getElementById('matrix-filter-empty').hidden = shown !== 0;
  }
  profile.addEventListener('change', render);
  status.addEventListener('change', render);
  if (digits) digits.addEventListener('change', render);
  if (digitMode) digitMode.addEventListener('change', render);
  form.addEventListener('change', function (event) {
    if (event.target.matches('select[name="row_niif[]"], select[name="row_gerencial[]"]')) render();
  });
  render();
})();
