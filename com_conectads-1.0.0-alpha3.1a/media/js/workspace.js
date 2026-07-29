document.addEventListener('DOMContentLoaded', () => {
  const search = document.getElementById('cds-workspace-search');
  if (!search) return;
  document.addEventListener('keydown', (event) => {
    if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'k') {
      event.preventDefault();
      search.focus();
    }
  });
});
