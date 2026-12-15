(() => {
  const grid = document.querySelector('[data-media-grid]');
  if (!grid) return;

  const cards = [...grid.querySelectorAll('[data-media-card]')];
  const search = document.querySelector('[data-media-search]');
  const year = document.querySelector('[data-media-year]');
  const type = document.querySelector('[data-media-type]');
  const count = document.querySelector('[data-media-count]');
  const empty = document.querySelector('[data-media-empty]');

  const update = () => {
    const term = (search?.value || '').trim().toLocaleLowerCase();
    const selectedYear = year?.value || '';
    const selectedType = type?.value || '';
    let visible = 0;

    cards.forEach((card) => {
      const matches = (!term || (card.dataset.search || '').includes(term))
        && (!selectedYear || card.dataset.year === selectedYear)
        && (!selectedType || card.dataset.type === selectedType);
      card.hidden = !matches;
      if (matches) visible += 1;
    });

    if (count) count.textContent = `${visible} ${document.documentElement.lang === 'en' ? 'items' : 'liputan'}`;
    if (empty) empty.hidden = visible !== 0;
  };

  [search, year, type].forEach((control) => control?.addEventListener('input', update));
  [year, type].forEach((control) => control?.addEventListener('change', update));
})();
