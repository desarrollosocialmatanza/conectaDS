document.addEventListener('DOMContentLoaded', () => {
  const search = document.getElementById('cds-workspace-search');

  if (search) {
    document.addEventListener('keydown', (event) => {
      if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'k') {
        event.preventDefault();
        search.focus();
        search.select();
      }

      if (event.key === 'Escape' && document.activeElement === search) {
        search.blur();
      }
    });
  }

  document.querySelectorAll('[data-cds-count]').forEach((element) => {
    const value = Number.parseInt(element.textContent || '0', 10);
    element.setAttribute('aria-label', `${Number.isNaN(value) ? 0 : value} elementos`);
  });
});
