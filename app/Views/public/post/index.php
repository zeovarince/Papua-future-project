<?php

declare(strict_types=1);

$categoryLabels = [
    'ACTIVITY' => 'Kegiatan Lapangan',
    'UPDATE' => 'Update Program',
    'MEDIA' => 'Liputan Media',
    'AWARD' => 'Penghargaan',
];
$badgeClasses = [
    'ACTIVITY' => 'badge-lapangan',
    'UPDATE' => 'badge-program',
    'MEDIA' => 'badge-media',
    'AWARD' => 'badge-award',
];
$dateLabel = static fn (array $post): string => !empty($post['published_at'])
    ? date('d M Y', strtotime((string) $post['published_at']))
    : '';
?>
<section class="hero-bg pfp-page-hero news-archive-hero-section h-[95vh] relative flex items-center justify-center text-center px-4 pt-20" data-page-hero data-page-hero-interval="3500" aria-roledescription="carousel" aria-label="Banner Berita dan Aktivitas">
    <?php
    $pageHeroSlides = [
        asset('img/news/hero-together-at-reading-center.jpeg'),
        asset('img/news/hero-school-visit.jpeg'),
        asset('img/news/hero-community-gathering.jpeg'),
    ];
    ?>
    <?php require APP_ROOT . '/app/Views/partials/public/hero-slider.php'; ?>
    <div class="max-w-3xl relative z-10 news-archive-hero">
        <p>Papua Future Project</p>
        <h1>Berita &amp; Aktivitas</h1>
        <p>Cerita terbaru dari lapangan, liputan media, dan pencapaian yang kami raih bersama.</p>
        <?php require APP_ROOT . '/app/Views/partials/public/hero-slider-indicators.php'; ?>
    </div>
    <div class="wave-divider" aria-hidden="true"><svg preserveAspectRatio="none" viewBox="0 0 1200 120" xmlns="http://www.w3.org/2000/svg"><path class="shape-fill" d="M321.39 56.44c58-10.79 114.16-30.13 172-41.86 82.39-16.72 168.19-17.73 250.45-.39C823.78 31 906.67 72 985.66 92.83c70.05 18.48 146.53 26.09 214.34 3V120H0V95.8C59.71 118.08 130.83 123.1 192.27 110.15 237.49 100.35 280.9 82.6 321.39 56.44Z"/></svg></div>
</section>

<?php if ($featured !== null): ?>
    <section class="pfp-section news-featured-section">
        <div class="pfp-container">
            <span class="pfp-tag">Terbaru</span>
            <h2 class="pfp-title">Berita &amp; aktivitas Papua Future Project.</h2>
            <div class="pfp-divider"></div>
            <a class="featured-card dynamic-featured-card<?= empty($featured['cover_image']) ? ' is-text-only' : '' ?>" href="<?= url('/berita/' . rawurlencode($featured['slug'])) ?>">
                <?php if (!empty($featured['cover_image'])): ?>
                    <div class="featured-photo dynamic-featured-photo">
                        <img src="<?= e(url('/uploads/' . ltrim((string) $featured['cover_image'], '/'))) ?>" alt="Dokumentasi <?= e($featured['title']) ?>" loading="lazy">
                        <span class="badge <?= e($badgeClasses[$featured['category']] ?? 'badge-lapangan') ?>"><?= e($categoryLabels[$featured['category']] ?? 'Berita') ?></span>
                    </div>
                <?php endif; ?>
                <div class="featured-body">
                    <span class="badge <?= e($badgeClasses[$featured['category']] ?? 'badge-lapangan') ?>"><?= e($categoryLabels[$featured['category']] ?? 'Berita') ?></span>
                    <h2 class="feat-title"><?= e($featured['title']) ?></h2>
                    <?php if (trim((string) ($featured['excerpt'] ?? '')) !== ''): ?><p class="feat-excerpt"><?= e($featured['excerpt']) ?></p><?php endif; ?>
                    <div class="feat-meta"><time class="feat-meta-item" datetime="<?= e(date('Y-m-d', strtotime((string) $featured['published_at']))) ?>"><?= e($dateLabel($featured)) ?></time></div>
                    <span class="feat-link">Baca selengkapnya</span>
                </div>
            </a>
        </div>
    </section>
<?php endif; ?>

<section class="pfp-section pfp-section-alt news-list-section">
    <div class="pfp-container">
        <span class="pfp-tag">Semua berita &amp; aktivitas</span>
        <h2 class="pfp-title">Perjalanan kami dari lapangan ke lapangan.</h2>
        <div class="pfp-divider"></div>
        <div class="news-grid">
            <?php foreach ($posts as $post): ?>
                <article class="news-card<?= empty($post['cover_image']) ? ' is-text-card' : '' ?>">
                    <a class="news-card-link" href="<?= url('/berita/' . rawurlencode($post['slug'])) ?>">
                        <?php if (!empty($post['cover_image'])): ?>
                            <div class="news-img news-img-placeholder dynamic-news-photo">
                                <img src="<?= e(url('/uploads/' . ltrim((string) $post['cover_image'], '/'))) ?>" alt="Dokumentasi <?= e($post['title']) ?>" loading="lazy">
                                <span class="badge <?= e($badgeClasses[$post['category']] ?? 'badge-lapangan') ?>"><?= e($categoryLabels[$post['category']] ?? 'Berita') ?></span>
                            </div>
                        <?php endif; ?>
                        <div class="news-body">
                            <?php if (empty($post['cover_image'])): ?>
                                <span class="badge <?= e($badgeClasses[$post['category']] ?? 'badge-lapangan') ?>"><?= e($categoryLabels[$post['category']] ?? 'Berita') ?></span>
                            <?php endif; ?>
                            <time class="news-meta" datetime="<?= e(date('Y-m-d', strtotime((string) $post['published_at']))) ?>"><?= e($dateLabel($post)) ?></time>
                            <h3><?= e($post['title']) ?></h3>
                            <?php if (trim((string) ($post['excerpt'] ?? '')) !== ''): ?><p><?= e($post['excerpt']) ?></p><?php endif; ?>
                            <span class="news-link">Baca selengkapnya</span>
                        </div>
                    </a>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php if ($awards !== []): ?>
<section class="pfp-section news-recognition-section">
    <div class="pfp-container">
        <span class="pfp-tag">Penghargaan dan liputan</span>
        <h2 class="pfp-title">Catatan apresiasi dan cerita di media.</h2>
        <div class="pfp-divider"></div>
        <div class="recognition-awards-grid">
            <?php foreach ($awards as $award): ?>
                <?php
                    $awardText = mb_strtolower((string) ($award['meta_label'] ?? '') . ' ' . (string) $award['title']);
                    $awardLogo = !empty($award['cover_image'])
                        ? url('/uploads/' . ltrim($award['cover_image'], '/'))
                        : (str_contains($awardText, 'unicef')
                            ? asset('img/partners/UNICEF_Logo.png')
                            : (str_contains($awardText, 'kemenkes')
                                ? asset('img/partners/kemenkes.png')
                                : (str_contains($awardText, 'astra') || str_contains($awardText, 'satu indonesia')
                                    ? asset('img/partners/id-astra-2.png')
                                    : null)));
                ?>
                <article class="award-item">
                    <?php if ($awardLogo !== null): ?><div class="award-logo">
                            <img src="<?= e($awardLogo) ?>" alt="Logo <?= e($award['meta_label'] ?: $award['title']) ?>" loading="lazy">
                    </div><?php endif; ?>
                    <div class="recognition-copy">
                        <h4><?= e($award['meta_label'] ?: $award['title']) ?></h4>
                        <?php if (trim((string) ($award['excerpt'] ?? '')) !== ''): ?><p><?= e($award['excerpt']) ?></p><?php endif; ?>
                        <a class="media-link" href="<?= url('/berita/' . rawurlencode($award['slug'])) ?>">Lihat detail</a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<?php if ($media !== []): ?>
<section class="pfp-section pfp-section-alt media-archive-section" aria-labelledby="mediaArchiveTitle">
    <div class="pfp-container">
        <div class="media-archive-heading">
            <div>
                <span class="pfp-tag">Suara tentang PFP</span>
                <h2 class="pfp-title" id="mediaArchiveTitle">Papua Future Project di berbagai media.</h2>
                <p class="media-archive-intro">Kumpulan artikel, profil, dan video yang mengangkat perjalanan serta kolaborasi kami.</p>
            </div>
            <span class="media-archive-total" data-media-count aria-live="polite"><?= count($media) ?> liputan</span>
        </div>
        <div class="pfp-divider"></div>

        <div class="media-archive-tools" role="search" aria-label="Cari liputan media">
            <label class="media-search-field">
                <span class="media-search-icon" aria-hidden="true">⌕</span>
                <input type="search" data-media-search placeholder="Cari judul atau nama media…" aria-label="Cari judul atau nama media">
            </label>
            <label class="media-filter-field">
                <span>Tahun</span>
                <select data-media-year aria-label="Filter tahun liputan">
                    <option value="">Semua tahun</option>
                    <?php
                    $mediaYears = array_values(array_unique(array_map(
                        static fn (array $item): string => date('Y', strtotime((string) $item['published_at'])),
                        array_filter($media, static fn (array $item): bool => !in_array(($item['meta_label'] ?? ''), ['MEDIA_ARCHIVE', 'MEDIA_REFERENCE'], true))
                    )));
                    rsort($mediaYears, SORT_NUMERIC);
                    foreach ($mediaYears as $year): ?>
                        <option value="<?= e($year) ?>"><?= e($year) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="media-filter-field">
                <span>Jenis</span>
                <select data-media-type aria-label="Filter jenis liputan">
                    <option value="">Semua jenis</option>
                    <option value="video">Video</option>
                    <option value="article">Artikel &amp; profil</option>
                    <option value="reference">Referensi media</option>
                    <option value="context">Bacaan terkait</option>
                    <option value="archive">Arsip media</option>
                </select>
            </label>
        </div>

        <div class="media-archive-grid" data-media-grid>
            <?php foreach ($media as $item): ?>
                <?php
                    $mediaUrl = trim((string) ($item['source_url'] ?? ''));
                    $isVideo = preg_match('~(?:youtube\.com|youtu\.be|video\.tribunnews\.com)~i', $mediaUrl) === 1;
                    $isMediaArchive = ($item['meta_label'] ?? '') === 'MEDIA_ARCHIVE';
                    $isMediaContext = ($item['meta_label'] ?? '') === 'MEDIA_CONTEXT';
                    $isMediaReference = ($item['meta_label'] ?? '') === 'MEDIA_REFERENCE';
                    $mediaYear = ($isMediaArchive || $isMediaReference) ? '' : date('Y', strtotime((string) $item['published_at']));
                    $mediaSource = trim((string) ($item['source_name'] ?? 'Liputan media'));
                    $mediaType = $isMediaArchive ? 'archive' : ($isMediaContext ? 'context' : ($isMediaReference ? 'reference' : ($isVideo ? 'video' : 'article')));
                ?>
                <article class="media-archive-card" data-media-card data-year="<?= e($mediaYear) ?>" data-type="<?= e($mediaType) ?>" data-search="<?= e(mb_strtolower($item['title'] . ' ' . $mediaSource . ' ' . (string) ($item['excerpt'] ?? ''), 'UTF-8')) ?>">
                    <div class="media-card-topline">
                        <span class="media-outlet"><?= e($mediaSource) ?></span>
                        <span class="media-kind"><?= $isMediaArchive ? 'Arsip media' : ($isMediaContext ? 'Bacaan terkait' : ($isMediaReference ? 'Referensi media' : ($isVideo ? 'Video' : 'Artikel'))) ?></span>
                    </div>
                    <?php if ($isMediaArchive): ?><span class="media-card-date">Arsip</span><?php elseif ($isMediaReference): ?><span class="media-card-date">Tanggal tidak tersedia</span><?php else: ?><time class="media-card-date" datetime="<?= e($mediaYear) ?>"><?= e($mediaYear) ?></time><?php endif; ?>
                    <h3><?= e($item['title']) ?></h3>
                    <?php if (trim((string) ($item['excerpt'] ?? '')) !== ''): ?><p><?= e($item['excerpt']) ?></p><?php endif; ?>
                    <a class="media-card-link" href="<?= e($mediaUrl !== '' ? $mediaUrl : url('/berita/' . rawurlencode($item['slug']))) ?>" target="_blank" rel="noopener noreferrer">
                        <?= $isMediaArchive ? 'Jelajahi arsip' : ($isMediaContext ? 'Baca konteks' : ($isVideo ? 'Tonton liputan' : 'Baca liputan asli')) ?> <span aria-hidden="true">↗</span>
                    </a>
                </article>
            <?php endforeach; ?>
        </div>
        <nav class="media-pagination" data-media-pagination aria-label="Navigasi halaman liputan" hidden></nav>
        <p class="media-archive-empty" data-media-empty hidden>Tidak ada liputan yang cocok. Coba kata kunci atau filter tahun lain.</p>
    </div>
</section>
<?php endif; ?>
