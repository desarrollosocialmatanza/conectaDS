(() => {
  'use strict';
  const normalise = value => String(value || '').toLocaleLowerCase('es');
  const initTable = root => {
    const table = root.querySelector('table');
    if (!table) return;
    const body = table.tBodies[0];
    const rows = Array.from(body.rows);
    const search = root.querySelector('[data-cds-search]');
    const status = root.querySelector('[data-cds-status]');
    const size = root.querySelector('[data-cds-page-size]');
    const info = root.querySelector('[data-cds-page-info]');
    const prev = root.querySelector('[data-cds-prev]');
    const next = root.querySelector('[data-cds-next]');
    const empty = root.querySelector('[data-cds-empty]');
    let page = 1;
    let filtered = rows;
    const update = () => {
      const term = normalise(search?.value);
      const state = normalise(status?.value);
      filtered = rows.filter(row => {
        const matchesText = !term || normalise(row.textContent).includes(term);
        const rowState = normalise(row.dataset.status);
        const matchesState = !state || state === 'all' || rowState === state;
        return matchesText && matchesState;
      });
      const pageSize = Math.max(1, parseInt(size?.value || '20', 10));
      const totalPages = Math.max(1, Math.ceil(filtered.length / pageSize));
      page = Math.min(page, totalPages);
      rows.forEach(row => { row.hidden = true; });
      filtered.slice((page - 1) * pageSize, page * pageSize).forEach(row => { row.hidden = false; });
      if (info) info.textContent = filtered.length ? `Página ${page} de ${totalPages} · ${filtered.length} registros` : '0 registros';
      if (prev) prev.disabled = page <= 1;
      if (next) next.disabled = page >= totalPages;
      if (empty) empty.hidden = filtered.length > 0;
      table.hidden = filtered.length === 0;
    };
    [search, status, size].filter(Boolean).forEach(control => control.addEventListener(control === search ? 'input' : 'change', () => { page = 1; update(); }));
    prev?.addEventListener('click', () => { if (page > 1) { page--; update(); } });
    next?.addEventListener('click', () => { page++; update(); });
    update();
  };
  document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-cds-table]').forEach(initTable);
    const type = document.getElementById('announcement-target-type');
    const wrap = document.getElementById('announcement-group-wrap');
    if (type && wrap) {
      const sync = () => { wrap.hidden = type.value !== 'group'; };
      type.addEventListener('change', sync); sync();
    }
  });
})();
