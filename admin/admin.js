/* Admin panel JS */

/* Confirm delete actions */
document.querySelectorAll('[data-confirm]').forEach(el => {
  el.addEventListener('click', e => {
    if (!confirm(el.dataset.confirm)) e.preventDefault();
  });
});

/* Auto-slugify name -> slug */
document.querySelectorAll('[data-slug-from]').forEach(slugInput => {
  const sourceName = slugInput.dataset.slugFrom;
  const sourceInput = document.querySelector(`[name="${sourceName}"]`);
  if (!sourceInput) return;
  let manuallyEdited = slugInput.value.trim() !== '';
  slugInput.addEventListener('input', () => { manuallyEdited = true; });
  sourceInput.addEventListener('input', () => {
    if (manuallyEdited) return;
    slugInput.value = sourceInput.value
      .toLowerCase()
      .replace(/[^a-z0-9]+/g, '-')
      .replace(/^-+|-+$/g, '');
  });
});
