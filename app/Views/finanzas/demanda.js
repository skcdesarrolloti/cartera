(() => {
  const form = document.querySelector('main form');
  const jump = document.querySelector('#question');
  const progress = document.querySelector('#progress');
  const loading = () => { progress.hidden = false; };

  function reveal() {
    const target = document.getElementById(location.hash.slice(1));
    if (!target) return;
    const panel = target.closest('details');
    if (panel) panel.open = true;
    target.scrollIntoView({block:'start'});
  }
  window.addEventListener('hashchange', reveal);
  window.addEventListener('pageshow', () => {
    progress.hidden = true;
    form.querySelector('button').disabled = false;
    reveal();
  });
  form.addEventListener('submit', () => {
    form.querySelector('button').disabled = true;
    loading();
  });
  function navigate(url) {
    const dest = new URL(url, location.href);
    const values = new FormData(form);
    for (const name of ['year','advisor','month']) dest.searchParams.set(name,values.get(name));
    if (dest.search !== location.search) loading();
    if (dest.href === location.href) reveal();
    else location.assign(dest.href);
  }
  jump?.addEventListener('change', () => {
    if (jump.value) navigate(jump.value);
    jump.selectedIndex = 0;
  });
  document.querySelector('main nav').addEventListener('click', e => {
    const link = e.target.closest('a');
    if (!link || link.hash || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) return;
    e.preventDefault();
    navigate(link.href);
  });

  if (document.getElementById('meta')) {
    let edited = false;
    document.querySelectorAll('main form').forEach(el => el.addEventListener('input', () => { edited = true; }));
    window.setInterval(() => {
      if (!document.hidden && !edited && progress.hidden && !document.querySelector('#findCase')?.value &&
          !document.activeElement?.matches('input, select, button')) location.reload();
    }, 15 * 60 * 1000);
  }
  const find = document.querySelector('#findCase');
  if (!find) return;
  const normalize = s => s.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,'');
  const groups = [...document.querySelectorAll('.cases')].map(el => ({
    el, rows:[...el.querySelectorAll('tr')].slice(1).map(row => [row,normalize(row.textContent)])
  }));
  find.addEventListener('input', () => {
    let count = 0;
    const term = normalize(find.value.trim());
    for (const {el,rows} of groups) {
      let found = 0;
      for (const [row,text] of rows) {
        row.hidden = !text.includes(term);
        if (!row.hidden) found++;
      }
      el.hidden = !!term && !found;
      if (el.matches('details')) el.open = !!term && found > 0;
      count += found;
    }
    document.querySelector('#matches').textContent = term ? count + (count === 1 ? ' coincidencia' : ' coincidencias') : '';
  });
})();
