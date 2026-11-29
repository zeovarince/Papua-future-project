<?php
declare(strict_types=1);

$pageHeroSlideCount = is_array($pageHeroSlides ?? null) ? count($pageHeroSlides) : 0;
?>
<?php if ($pageHeroSlideCount > 1): ?>
<div class="pfp-page-hero-indicators" role="group" aria-label="Pilih gambar banner">
    <?php for ($index = 0; $index < $pageHeroSlideCount; $index++): ?>
        <button
            type="button"
            data-page-hero-slide-to="<?= $index ?>"
            class="<?= $index === 0 ? 'is-active' : '' ?>"
            aria-label="Tampilkan gambar <?= $index + 1 ?> dari <?= $pageHeroSlideCount ?>"
            aria-pressed="<?= $index === 0 ? 'true' : 'false' ?>"
        ></button>
    <?php endfor; ?>
</div>
<?php endif; ?>
