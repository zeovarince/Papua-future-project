(() => {
  const grid = document.querySelector('[data-media-grid]');
  if (!grid) return;

  const PAGE_SIZE = 6;
  const cards = [...grid.querySelectorAll('[data-media-card]')];
  const search = document.querySelector('[data-media-search]');
  const year = document.querySelector('[data-media-year]');
  const type = document.querySelector('[data-media-type]');
  const count = document.querySelector('[data-media-count]');
  const empty = document.querySelector('[data-media-empty]');
  const pagination = document.querySelector('[data-media-pagination]');
  const isEnglish = document.documentElement.lang === 'en';
  const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
  let currentPage = 1;
  let matchedCards = [];

  const visiblePageNumbers = (totalPages, activePage) => {
    if (totalPages <= 7) {
      return Array.from({ length: totalPages }, (_, index) => index + 1);
    }
    const pages = [1];
    const start = Math.max(2, activePage - 1);
    const end = Math.min(totalPages - 1, activePage + 1);
    if (start > 2) pages.push('ellipsis-start');
    for (let page = start; page <= end; page += 1) pages.push(page);
    if (end < totalPages - 1) pages.push('ellipsis-end');
    pages.push(totalPages);
    return pages;
  };

  const createPaginationButton = (label, page, options = {}) => {
    const button = document.createElement('button');
    button.type = 'button';
    button.className = `media-page-btn${options.active ? ' is-active' : ''}${options.nav ? ' is-nav' : ''}`;
    button.textContent = label;
    if (options.ariaLabel) button.setAttribute('aria-label', options.ariaLabel);
    if (options.active) button.setAttribute('aria-current', 'page');
    if (options.disabled) {
      button.disabled = true;
    } else {
      button.dataset.mediaPage = String(page);
    }
    return button;
  };

  const renderPagination = () => {
    if (!pagination) return;
    const totalPages = Math.max(1, Math.ceil(matchedCards.length / PAGE_SIZE));
    pagination.replaceChildren();
    pagination.hidden = totalPages <= 1;
    if (totalPages <= 1) return;

    const previousLabel = isEnglish ? 'Previous' : 'Sebelumnya';
    const nextLabel = isEnglish ? 'Next' : 'Berikutnya';
    pagination.append(createPaginationButton(`← ${previousLabel}`, currentPage - 1, {
      nav: true,
      disabled: currentPage === 1,
      ariaLabel: previousLabel,
    }));

    visiblePageNumbers(totalPages, currentPage).forEach((page) => {
      if (typeof page === 'string') {
        const ellipsis = document.createElement('span');
        ellipsis.className = 'media-page-ellipsis';
        ellipsis.textContent = '…';
        ellipsis.setAttribute('aria-hidden', 'true');
        pagination.append(ellipsis);
        return;
      }
      pagination.append(createPaginationButton(String(page), page, {
        active: page === currentPage,
        ariaLabel: `${isEnglish ? 'Page' : 'Halaman'} ${page}`,
      }));
    });

    pagination.append(createPaginationButton(`${nextLabel} →`, currentPage + 1, {
      nav: true,
      disabled: currentPage === totalPages,
      ariaLabel: nextLabel,
    }));
  };

  const renderPage = () => {
    const totalPages = Math.max(1, Math.ceil(matchedCards.length / PAGE_SIZE));
    currentPage = Math.min(Math.max(1, currentPage), totalPages);
    const start = (currentPage - 1) * PAGE_SIZE;
    const pageCards = new Set(matchedCards.slice(start, start + PAGE_SIZE));
    cards.forEach((card) => {
      card.hidden = !pageCards.has(card);
    });
    renderPagination();
  };

  const update = (resetPage = true) => {
    const term = (search?.value || '').trim().toLocaleLowerCase();
    const selectedYear = year?.value || '';
    const selectedType = type?.value || '';

    matchedCards = cards.filter((card) => (
      (!term || (card.dataset.search || '').includes(term))
      && (!selectedYear || card.dataset.year === selectedYear)
      && (!selectedType || card.dataset.type === selectedType)
    ));

    if (resetPage) currentPage = 1;
    renderPage();

    if (count) count.textContent = `${matchedCards.length} ${isEnglish ? 'items' : 'liputan'}`;
    if (empty) empty.hidden = matchedCards.length !== 0;
  };

  pagination?.addEventListener('click', (event) => {
    const button = event.target.closest('[data-media-page]');
    if (!button) return;
    const nextPage = Number.parseInt(button.dataset.mediaPage || '', 10);
    if (!Number.isInteger(nextPage) || nextPage === currentPage) return;
    currentPage = nextPage;
    renderPage();
    grid.scrollIntoView({
      behavior: reducedMotion.matches ? 'auto' : 'smooth',
      block: 'start',
    });
  });

  [search, year, type].forEach((control) => control?.addEventListener('input', () => update(true)));
  [year, type].forEach((control) => control?.addEventListener('change', () => update(true)));
  update(true);
})();
