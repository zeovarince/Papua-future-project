(() => {
  const hero = document.querySelector('[data-home-hero]');
  if (!hero) return;

  const slides = Array.from(hero.querySelectorAll('[data-home-slide]'));
  const controls = Array.from(hero.querySelectorAll('[data-home-slide-to]'));
  if (slides.length < 2 || controls.length !== slides.length) return;

  const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
  const intervalMs = Number.parseInt(hero.dataset.homeInterval || '', 10) || 3500;
  const caption = hero.querySelector('[data-home-caption]');
  let activeIndex = 0;
  let timer = null;
  let paused = false;

  const showSlide = (nextIndex) => {
    const previousIndex = activeIndex;
    activeIndex = (nextIndex + slides.length) % slides.length;
    slides.forEach((slide, index) => slide.classList.toggle('is-active', index === activeIndex));
    if (caption && slides[activeIndex].dataset.caption) {
      caption.textContent = slides[activeIndex].dataset.caption;
    }
    controls.forEach((control, index) => {
      const active = index === activeIndex;
      control.classList.toggle('is-active', active);
      control.setAttribute('aria-pressed', String(active));
    });
    if (previousIndex !== activeIndex) {
      hero.dispatchEvent(new CustomEvent('pfp:home-slide-change', {
        detail: { previousIndex, index: activeIndex },
      }));
    }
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
      const index = Number.parseInt(control.dataset.homeSlideTo || '', 10);
      if (Number.isInteger(index)) showSlide(index);
      startTimer();
    });
  });

  hero.addEventListener('mouseenter', () => { paused = true; stopTimer(); });
  hero.addEventListener('mouseleave', () => { paused = false; startTimer(); });
  hero.addEventListener('focusin', () => { paused = true; stopTimer(); });
  hero.addEventListener('focusout', (event) => {
    if (!hero.contains(event.relatedTarget)) { paused = false; startTimer(); }
  });
  document.addEventListener('visibilitychange', startTimer);
  reducedMotion.addEventListener?.('change', startTimer);

  showSlide(0);
  startTimer();
})();

(() => {
  const section = document.querySelector('#wilayah');
  const provinceElement = section?.querySelector('[data-papua-province-map]');
  const leafletElement = section?.querySelector('[data-region-leaflet-map]');
  if (!provinceElement || !leafletElement) return;

  const provinceStatus = section.querySelector('[data-province-map-status]');
  const leafletStatus = section.querySelector('[data-leaflet-map-status]');
  const regionHero = section.querySelector('.region-hero-scroll');
  const regionIntroLabel = section.querySelector('[data-region-intro-label]');
  const regionPhoto = section.querySelector('[data-region-scroll-photo]');
  const regionHeroMap = section.querySelector('[data-region-parallax-map]');
  const regionLegend = section.querySelector('[data-region-province-legend]');
  const isEnglish = document.documentElement.lang === 'en';

  if (regionHero && regionIntroLabel && regionPhoto && regionHeroMap && regionLegend) {
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    let scrollFrame = null;
    const updateParallax = () => {
      scrollFrame = null;
      const sectionStart = window.scrollY + regionHero.getBoundingClientRect().top;
      const scrollRange = Math.max(1, regionHero.offsetHeight - window.innerHeight);
      const progress = Math.min(1, Math.max(0, (window.scrollY - sectionStart) / scrollRange));
      const introFade = Math.min(1, progress / 0.18);
      const photoEntrance = Math.min(1, progress / 0.28);
      const photoExit = Math.min(1, Math.max(0, (progress - 0.58) / 0.3));
      const mapProgress = Math.min(1, Math.max(0, (progress - 0.58) / 0.38));

      regionIntroLabel.style.opacity = String(1 - introFade);
      regionIntroLabel.style.visibility = progress >= 0.18 ? 'hidden' : 'visible';
      regionPhoto.style.opacity = String(1 - photoExit);
      regionHeroMap.style.opacity = String(mapProgress);
      regionLegend.style.opacity = String(mapProgress);

      if (!reducedMotion.matches) {
        regionPhoto.style.transform = `translate3d(0, ${(1 - photoEntrance) * 46 + 6 - photoExit * 20}svh, 0) scale(${0.86 + photoEntrance * 0.14 + photoExit * 0.06})`;
        regionHeroMap.style.transform = `translate3d(0, ${(1 - mapProgress) * 44}svh, 0) scale(${0.88 + mapProgress * 0.14})`;
      }
    };
    const scheduleParallax = () => {
      if (scrollFrame !== null) return;
      scrollFrame = window.requestAnimationFrame(updateParallax);
    };

    window.addEventListener('scroll', scheduleParallax, { passive: true });
    window.addEventListener('resize', scheduleParallax);
    updateParallax();
  }

  const provinceSources = [
    { name: isEnglish ? 'Southwest Papua' : 'Papua Barat Daya', file: 'Papua_Barat_Daya.json', color: '#38b6ff' },
    { name: isEnglish ? 'West Papua' : 'Papua Barat', file: 'Papua_Barat.json', color: '#3971c2' },
    { name: isEnglish ? 'Central Papua' : 'Papua Tengah', file: 'Papua_Tengah.json', color: '#20a790' },
    { name: isEnglish ? 'Highland Papua' : 'Papua Pegunungan', file: 'Papua_Pegunungan.json', color: '#f1a340' },
    { name: 'Papua', file: 'Papua.json', color: '#dd6380' },
    { name: isEnglish ? 'South Papua' : 'Papua Selatan', file: 'Papua_Selatan.json', color: '#7774d8' },
  ];
  const dataBase = 'https://raw.githubusercontent.com/mashadinoor/Indonesia-Geojson-2026/main/Provinsi/';
  const places = [
    { id: 'mansinam', name: isEnglish ? 'Mansinam Island' : 'Pulau Mansinam', coords: [-0.901826, 134.101677], main: true },
    { id: 'manokwari', name: isEnglish ? 'Manokwari City' : 'Manokwari Kota', coords: [-0.8614, 134.0625], main: false },
    { id: 'warmare', name: 'Warmare', coords: [-0.970213, 133.924601], main: false },
    { id: 'prafi', name: 'Prafi', coords: [-0.87735, 133.821473], main: false },
    { id: 'ransiki', name: 'Ransiki', coords: [-1.5, 134.167], main: false },
  ];

  let initialized = false;
  let leafletPromise;

  const setStatus = (element, message) => {
    if (element) element.textContent = message;
  };

  const loadLeaflet = () => {
    if (window.L) return Promise.resolve(window.L);
    if (leafletPromise) return leafletPromise;

    leafletPromise = new Promise((resolve, reject) => {
      if (!document.querySelector('[data-leaflet-css]')) {
        const stylesheet = document.createElement('link');
        stylesheet.rel = 'stylesheet';
        stylesheet.href = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css';
        stylesheet.integrity = 'sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=';
        stylesheet.crossOrigin = 'anonymous';
        stylesheet.dataset.leafletCss = 'true';
        document.head.append(stylesheet);
      }

      const script = document.createElement('script');
      script.src = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js';
      script.integrity = 'sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=';
      script.crossOrigin = 'anonymous';
      script.async = true;
      script.onload = () => window.L ? resolve(window.L) : reject(new Error('Leaflet gagal dimuat.'));
      script.onerror = () => reject(new Error('Leaflet gagal dimuat.'));
      document.head.append(script);
    });

    return leafletPromise;
  };

  const loadProvinceData = async () => {
    const results = await Promise.allSettled(provinceSources.map(async (province) => {
      const response = await fetch(`${dataBase}${province.file}`, { cache: 'force-cache' });
      if (!response.ok) throw new Error(isEnglish
        ? `${province.name} boundary data could not be loaded.`
        : `Data ${province.name} gagal dimuat.`);
      return { province, data: await response.json() };
    }));
    return results.filter((result) => result.status === 'fulfilled').map((result) => result.value);
  };

  const initializeProvinceMap = async (L) => {
    const map = L.map(provinceElement, {
      attributionControl: false,
      boxZoom: false,
      doubleClickZoom: false,
      dragging: false,
      keyboard: false,
      scrollWheelZoom: false,
      touchZoom: false,
      zoomControl: false,
      zoomSnap: 0.25,
    });
    const layers = [];
    const results = await loadProvinceData();

    results.forEach(({ province, data }) => {
      const layer = L.geoJSON(data, {
        interactive: false,
        style: {
          color: '#fff',
          fillColor: province.color,
          fillOpacity: 0.94,
          opacity: 1,
          weight: 1.7,
        },
      }).addTo(map);
      layers.push(layer);
    });

    if (layers.length === 0) {
      setStatus(provinceStatus, isEnglish
        ? 'Province boundaries could not be loaded.'
        : 'Peta wilayah provinsi belum dapat dimuat.');
      return;
    }

    const bounds = L.featureGroup(layers).getBounds();
    map.fitBounds(bounds, { padding: [12, 20], maxZoom: 7.25 });
    map.invalidateSize();
    if (results.length < provinceSources.length) {
      setStatus(provinceStatus, isEnglish
        ? `Map loaded partially (${results.length} of ${provinceSources.length} provinces).`
        : `Peta dimuat sebagian (${results.length} dari ${provinceSources.length} provinsi).`);
    } else {
      setStatus(provinceStatus, '');
    }
  };

  const initializeLocationMap = (L) => {
    const map = L.map(leafletElement, { scrollWheelZoom: false, zoomControl: true, zoomSnap: 0.5 });
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      maxZoom: 19,
      attribution: '&copy; OpenStreetMap contributors',
    }).addTo(map);

    const markersById = new Map();
    const markers = places.map((place) => {
      const size = place.main ? 20 : 16;
      const marker = L.marker(place.coords, {
        icon: L.divIcon({
          className: 'region-marker-icon',
          html: `<span class="region-marker${place.main ? ' is-main' : ''}"></span>`,
          iconSize: [size, size],
          iconAnchor: [size / 2, size / 2],
          popupAnchor: [0, -size / 2],
        }),
      }).addTo(map).bindPopup(place.name);
      markersById.set(place.id, marker);
      return marker;
    });

    map.fitBounds(L.featureGroup(markers).getBounds().pad(0.18), { maxZoom: 9 });
    map.whenReady(() => window.setTimeout(() => map.invalidateSize(), 0));

    section.querySelectorAll('[data-region-place]').forEach((button) => {
      button.addEventListener('click', () => {
        const id = button.dataset.regionPlace;
        const place = places.find((item) => item.id === id);
        const marker = markersById.get(id);
        if (!place || !marker) return;

        section.querySelectorAll('[data-region-place]').forEach((item) => item.classList.toggle('is-active', item === button));
        map.flyTo(place.coords, Math.max(map.getZoom(), 10), { duration: 0.55 });
        marker.openPopup();
      });
    });
    setStatus(leafletStatus, '');
  };

  const initialize = async () => {
    if (initialized) return;
    initialized = true;
    try {
      const L = await loadLeaflet();
      const provinceMap = initializeProvinceMap(L);
      initializeLocationMap(L);
      await provinceMap;
    } catch {
      setStatus(provinceStatus, isEnglish
        ? 'The province map is unavailable right now.'
        : 'Peta provinsi tidak tersedia saat ini.');
      setStatus(leafletStatus, isEnglish
        ? 'The interactive map is unavailable right now. Check your internet connection and reload the page.'
        : 'Peta interaktif tidak tersedia saat ini. Periksa koneksi internet lalu muat ulang halaman.');
    }
  };

  if ('IntersectionObserver' in window) {
    const observer = new IntersectionObserver((entries) => {
      if (entries.some((entry) => entry.isIntersecting)) {
        observer.disconnect();
        initialize();
      }
    }, { rootMargin: '240px 0px' });
    observer.observe(section);
  } else {
    initialize();
  }
})();
