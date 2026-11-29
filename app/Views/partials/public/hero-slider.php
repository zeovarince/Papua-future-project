<?php
declare(strict_types=1);

if (!isset($pageHeroSlides) || !is_array($pageHeroSlides)) {
    $pageHeroSlides = [
        'https://res.cloudinary.com/crvzukvh/image/upload/f_auto,q_auto/herosectionbanner2',
        'https://res.cloudinary.com/crvzukvh/image/upload/f_auto,q_auto/herobanner3',
        'https://res.cloudinary.com/crvzukvh/image/upload/f_auto,q_auto/Bersama_tong_cinta_lingkungan_dengan_mewariskan_Sasi_sebagai_sebuah_tradisi',
    ];
}
?>
<div class="pfp-page-hero-slides" aria-hidden="true">
    <?php foreach ($pageHeroSlides as $index => $imageUrl): ?>
        <img
            class="pfp-page-hero-slide<?= $index === 0 ? ' is-active' : '' ?>"
            data-page-hero-slide
            src="<?= e($imageUrl) ?>"
            alt=""
            <?= $index === 0 ? 'fetchpriority="high"' : 'loading="lazy"' ?>
        >
    <?php endforeach; ?>
</div>
<div class="pfp-page-hero-shade" aria-hidden="true"></div>
