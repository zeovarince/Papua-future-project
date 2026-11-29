<section class="hero-bg pfp-page-hero about-page-hero h-[95vh] relative flex flex-col justify-center items-center text-center px-4 pt-20" data-page-hero data-page-hero-interval="3500" aria-roledescription="carousel" aria-label="Banner Tentang Kami">
<?php
$pageHeroSlides = [
    asset('img/about/hero-panel-muda.jpeg'),
    asset('img/about/hero-cheer-painting.jpeg'),
    asset('img/about/hero-astra-talks.jpeg'),
];
require APP_ROOT . '/app/Views/partials/public/hero-slider.php';
?>
<div class="max-w-4xl relative z-10">
<p class="text-white/70 font-semibold text-sm tracking-widest uppercase mb-4">
        Papua Future Project
      </p>
<h1 data-inline-style="about-12">
        Tentang Kami
      </h1>
<p data-inline-style="about-13">
        Bersama kami, setiap anak Papua punya hak dan kesempatan untuk meraih masa depan yang lebih baik.
      </p>
<?php require APP_ROOT . '/app/Views/partials/public/hero-slider-indicators.php'; ?>
</div>
<div class="wave-divider">
<svg data-name="Layer 1" preserveaspectratio="none" viewbox="0 0 1200 120" xmlns="http://www.w3.org/2000/svg">
<path class="shape-fill" d="M321.39,56.44c58-10.79,114.16-30.13,172-41.86,82.39-16.72,168.19-17.73,250.45-.39C823.78,31,906.67,72,985.66,92.83c70.05,18.48,146.53,26.09,214.34,3V120H0V95.8C59.71,118.08,130.83,123.1,192.27,110.15,237.49,100.35,280.9,82.6,321.39,56.44Z"></path>
</svg>
</div>
</section>
