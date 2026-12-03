(() => {
  const cleanUrl = new URL(window.location.href);
  if (cleanUrl.searchParams.has('revision_nomina')) {
    cleanUrl.searchParams.delete('revision_nomina');
    window.history.replaceState(null, '', cleanUrl);
  }
  const nav = document.getElementById('payroll-workspace-nav');
  const tabs = [...nav.querySelectorAll('[data-workspace-tab]')];
  function activate(key) {
    if (!tabs.some(tab => tab.dataset.workspaceTab === key && !tab.disabled)) return;
    tabs.forEach(tab => {
      const active = tab.dataset.workspaceTab === key;
      tab.setAttribute('aria-selected', String(active));
      tab.tabIndex = active ? 0 : -1;
    });
    document.querySelectorAll('[data-workspace]').forEach(panel => {
      panel.hidden = !panel.dataset.workspace.split(' ').includes(key);
    });
  }
  tabs.forEach(tab => {
    tab.addEventListener('click', () => activate(tab.dataset.workspaceTab));
    tab.addEventListener('keydown', event => {
      if (!['ArrowLeft','ArrowRight','Home','End'].includes(event.key)) return;
      event.preventDefault();
      const enabled = tabs.filter(item => !item.disabled), index = enabled.indexOf(tab);
      const next = event.key === 'Home' ? 0 : event.key === 'End' ? enabled.length - 1 : (index + (event.key === 'ArrowRight' ? 1 : -1) + enabled.length) % enabled.length;
      activate(enabled[next].dataset.workspaceTab); enabled[next].focus();
    });
  });
  // Abre el apartado antes de que el navegador enfoque un campo inválido oculto.
  document.addEventListener('invalid', event => {
    const field = event.target, workspace = field.closest('[data-workspace]');
    if (workspace) activate(workspace.dataset.workspace.split(' ')[0]);
    const inner = field.closest('.tab-panel');
    if (inner) document.querySelector(`[data-tab="${inner.id.replace('panel-', '')}"]`)?.click();
    for (let parent = field.parentElement; parent; parent = parent.parentElement) {
      if (parent.tagName === 'DETAILS') parent.open = true;
    }
  }, true);
  activate(nav.querySelector('[aria-selected="true"]').dataset.workspaceTab);
})();
