(() => {
  const heroes = Array.from(document.querySelectorAll('[data-page-hero]'));
  if (heroes.length === 0) return;

  const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

  heroes.forEach((hero) => {
    const slides = Array.from(hero.querySelectorAll('[data-page-hero-slide]'));
    const controls = Array.from(hero.querySelectorAll('[data-page-hero-slide-to]'));
    if (slides.length < 2 || controls.length !== slides.length) return;

    const intervalMs = Number.parseInt(hero.dataset.pageHeroInterval || '', 10) || 3500;
    let activeIndex = slides.findIndex((slide) => slide.classList.contains('is-active'));
    if (activeIndex < 0) activeIndex = 0;
    let timer = null;
    let paused = false;

    const showSlide = (nextIndex) => {
      activeIndex = (nextIndex + slides.length) % slides.length;
      slides.forEach((slide, index) => slide.classList.toggle('is-active', index === activeIndex));
      controls.forEach((control, index) => {
        const active = index === activeIndex;
        control.classList.toggle('is-active', active);
        control.setAttribute('aria-pressed', String(active));
      });
    };

    const stopTimer = () => {
      if (timer !== null) window.clearInterval(timer);
      timer = null;
    };

    const startTimer = () => {
      stopTimer();
      if (paused || reducedMotion.matches || document.hidden) return;
      timer = window.setInterval(() => showSlide(activeIndex + 1), intervalMs);
    };

    controls.forEach((control) => {
      control.addEventListener('click', () => {
        const index = Number.parseInt(control.dataset.pageHeroSlideTo || '', 10);
        if (Number.isInteger(index)) showSlide(index);
        startTimer();
      });
    });

    hero.addEventListener('mouseenter', () => { paused = true; stopTimer(); });
    hero.addEventListener('mouseleave', () => { paused = false; startTimer(); });
    hero.addEventListener('focusin', () => { paused = true; stopTimer(); });
    hero.addEventListener('focusout', (event) => {
      if (!hero.contains(event.relatedTarget)) {
        paused = false;
        startTimer();
      }
    });
    document.addEventListener('visibilitychange', startTimer);
    reducedMotion.addEventListener?.('change', startTimer);

    showSlide(activeIndex);
    startTimer();
  });
})();
