<?php
$visionText = trim((string) ($about['vision'] ?? ''));
$missionItems = array_values(array_filter(
    array_map('trim', preg_split('/\R/', trim((string) ($about['mission'] ?? ''))) ?: []),
    static fn (string $mission): bool => $mission !== ''
));
?>
<?php if ($visionText !== '' || $missionItems !== []): ?>
<section class="pfp-section pfp-section-alt" id="visimisi" aria-labelledby="visimisi-heading">
<div class="pfp-container">
    <div class="about-section-heading">
        <span class="pfp-tag">Arah &amp; Tujuan</span>
        <h2 class="pfp-title" id="visimisi-heading">Yang kami perjuangkan setiap harinya.</h2>
        <div class="pfp-divider"></div>
    </div>
    <div class="visimisi-grid<?= $visionText === '' || $missionItems === [] ? ' visimisi-grid-single' : '' ?>">
        <?php if ($visionText !== ''): ?>
        <article class="visi-card">
            <div class="visimisi-icon vision-icon" aria-hidden="true">
                <svg viewBox="0 0 48 48" fill="none"><path d="M4.5 24s6.5-13 19.5-13 19.5 13 19.5 13-6.5 13-19.5 13S4.5 24 4.5 24Z" stroke="currentColor" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/><circle cx="24" cy="24" r="6.5" stroke="currentColor" stroke-width="4"/></svg>
            </div>
            <p class="vision-label">Visi</p>
            <h3><?= e($visionText) ?></h3>
            <p>Kami percaya bahwa investasi terbaik adalah investasi pada generasi muda Papua.</p>
        </article>
        <?php endif; ?>
        <?php if ($missionItems !== []): ?>
        <article class="misi-card">
            <div class="visimisi-icon mission-icon" aria-hidden="true">
                <svg viewBox="0 0 48 48" fill="none"><path d="m24 4 5.4 3.2 6.2-.1 2.8 5.5 5.4 3-1.1 6.1 1.1 6.1-5.4 3-2.8 5.5-6.2-.1L24 39.5l-5.4-3.2-6.2.1-2.8-5.5-5.4-3 1.1-6.1-1.1-6.1 5.4-3 2.8-5.5 6.2.1L24 4Z" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"/><path d="m17.5 23.7 4.4 4.4 9-9" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </div>
            <p class="mission-label">Misi</p>
            <h3>Misi Kami</h3>
            <?php foreach ($missionItems as $mission): ?>
                <div class="misi-item">
                    <div class="misi-check" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none"><path d="m6 12.5 4 4 8-8" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </div>
                    <p><?= e($mission) ?></p>
                </div>
            <?php endforeach; ?>
        </article>
        <?php endif; ?>
    </div>
</div>
</section>
<?php endif; ?>
