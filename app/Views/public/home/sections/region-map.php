<section class="region-section" id="wilayah" aria-labelledby="region-title">
  <div class="region-hero-scroll">
    <div class="region-hero-stage">
      <div class="region-hero-heading">
        <p data-region-intro-label>Papua Future Project</p>
        <div class="region-title-stack">
          <h2 id="region-title">Wilayah</h2>
        </div>
      </div>

      <img
        class="region-landmark-image"
        src="<?= asset('img/wilayah/pulau-mansinam.png') ?>"
        alt="Gereja di Pulau Mansinam, Papua Barat"
        width="855"
        height="570"
        loading="lazy"
        decoding="async"
        data-region-scroll-photo
      >

      <div class="region-hero-map-shell" data-region-parallax-map>
        <div class="province-map" data-papua-province-map role="img" aria-label="Peta enam provinsi di Tanah Papua"></div>
        <p class="map-load-note" data-province-map-status aria-live="polite">Memuat peta wilayah Papua…</p>
      </div>

      <ul class="province-legend" aria-label="Provinsi di Tanah Papua" data-region-province-legend>
        <li><span class="province-swatch province-swatch-1"></span>Papua Barat Daya</li>
        <li><span class="province-swatch province-swatch-2"></span>Papua Barat</li>
        <li><span class="province-swatch province-swatch-3"></span>Papua Tengah</li>
        <li><span class="province-swatch province-swatch-4"></span>Papua Pegunungan</li>
        <li><span class="province-swatch province-swatch-5"></span>Papua</li>
        <li><span class="province-swatch province-swatch-6"></span>Papua Selatan</li>
      </ul>
      <div class="region-hero-fade" aria-hidden="true"></div>
    </div>
  </div>

  <div class="region-map-overlap">
    <div class="region-map-shell">
      <aside class="region-info" aria-label="Informasi wilayah jangkauan">
        <div class="region-info-content">
          <span class="region-info-kicker">Wilayah jangkauan · Papua Barat</span>
          <h3>Dimulai dari Pulau Mansinam, terus meluas.</h3>
          <p>Kami bergerak dari jantung Kabupaten Manokwari, Papua Barat. Satu kampung ke kampung berikutnya — bukan karena target, tapi karena ada anak-anak yang menunggu.</p>
          <div class="village-list" aria-label="Wilayah kegiatan">
            <button class="village-item" type="button" data-region-place="mansinam"><span class="village-pin" aria-hidden="true"></span>Pulau Mansinam</button>
            <button class="village-item" type="button" data-region-place="manokwari"><span class="village-pin" aria-hidden="true"></span>Manokwari Kota</button>
            <button class="village-item" type="button" data-region-place="warmare"><span class="village-pin" aria-hidden="true"></span>Warmare</button>
            <button class="village-item" type="button" data-region-place="prafi"><span class="village-pin" aria-hidden="true"></span>Prafi</button>
            <button class="village-item" type="button" data-region-place="ransiki"><span class="village-pin" aria-hidden="true"></span>Ransiki</button>
          </div>
          <p class="village-more">+ 8 kampung lainnya di Papua Barat</p>
        </div>
      </aside>

      <div class="region-leaflet-stage">
        <div class="leaflet-map" data-region-leaflet-map role="region" aria-label="Peta interaktif wilayah kegiatan di Papua Barat" tabindex="0"></div>
        <p class="map-load-note leaflet-map-status" data-leaflet-map-status aria-live="polite">Memuat peta interaktif…</p>
      </div>
    </div>
  </div>
</section>
