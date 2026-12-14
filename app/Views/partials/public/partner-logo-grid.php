<?php

declare(strict_types=1);

$partners = is_array($partners ?? null) ? $partners : [];
$partnerLogoLayout = ($partnerLogoLayout ?? 'grid') === 'slider' ? 'slider' : 'grid';

$partnerLogoUrl = static function (array $partner): string {
    $source = trim((string) ($partner['logo_path'] ?? ''));
    if ($source === '') {
        return '';
    }

    return preg_match('~^partners/[1-9][0-9]*/[a-f0-9]{32}\.webp$~', $source) === 1
        ? url('/uploads/' . $source)
        : asset($source);
};
?>
<?php if ($partners !== [] && $partnerLogoLayout === 'slider'): ?>
<div class="partners-marquee" role="region" aria-label="Mitra Papua Future Project">
    <div class="partners-marquee-track">
        <?php foreach ([false, true] as $isDuplicate): ?>
            <div class="partners-marquee-group" role="list"<?= $isDuplicate ? ' aria-hidden="true" inert' : '' ?>>
                <?php foreach ($partners as $partner): ?>
                    <?php $logoUrl = $partnerLogoUrl($partner); ?>
                    <div class="partner-card" role="listitem">
                        <img src="<?= e($logoUrl) ?>" alt="" width="180" height="72" loading="lazy" decoding="async">
                        <span><?= e($partner['name']) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    </div>
</div>
<?php elseif ($partners !== []): ?>
<ul class="partner-logo-grid" aria-label="Mitra Papua Future Project">
    <?php foreach ($partners as $partner): ?>
        <?php $logoUrl = $partnerLogoUrl($partner); ?>
        <li class="partner-logo-card">
            <img src="<?= e($logoUrl) ?>" alt="" loading="lazy" decoding="async">
            <span><?= e($partner['name']) ?></span>
        </li>
    <?php endforeach; ?>
</ul>
<?php endif; ?>
