<?php

declare(strict_types=1);
?>
<section class="join-hero hero-bg pfp-page-hero relative flex flex-col items-center justify-center text-center px-4" data-page-hero data-page-hero-interval="3500" aria-roledescription="carousel" aria-label="Banner Bergabung">
    <?php
    $pageHeroSlides = [
        asset('img/join/hero-festival-relawan.jpeg'),
        asset('img/join/hero-orientasi-relawan.jpeg'),
        asset('img/join/hero-kunjungan-museum.jpeg'),
    ];
    ?>
    <?php require APP_ROOT . '/app/Views/partials/public/hero-slider.php'; ?>
    <div class="join-hero-copy relative z-10">
        <p class="join-hero-eyebrow">Papua Future Project</p>
        <h1>Bergabung dan bergerak bersama anak Papua.</h1>
        <p>Pilih jalur Internship atau Relawan untuk melihat formulir pendaftarannya.</p>
        <?php require APP_ROOT . '/app/Views/partials/public/hero-slider-indicators.php'; ?>
    </div>
    <div class="wave-divider" aria-hidden="true">
        <svg preserveAspectRatio="none" viewBox="0 0 1200 120" xmlns="http://www.w3.org/2000/svg">
            <path class="shape-fill" d="M321.39,56.44c58-10.79,114.16-30.13,172-41.86,82.39-16.72,168.19-17.73,250.45-.39C823.78,31,906.67,72,985.66,92.83c70.05,18.48,146.53,26.09,214.34,3V120H0V95.8C59.71,118.08,130.83,123.1,192.27,110.15,237.49,100.35,280.9,82.6,321.39,56.44Z"/>
        </svg>
    </div>
</section>

<section class="pfp-section join-benefits-section" aria-labelledby="join-benefits-title">
    <div class="pfp-container">
        <div class="join-section-heading">
            <span class="pfp-tag">Kenapa bergabung dengan PFP?</span>
            <h2 class="pfp-title" id="join-benefits-title">Lebih dari sekadar mengajar.</h2>
            <div class="pfp-divider"></div>
        </div>

        <div class="benefit-grid">
            <article class="benefit-card card-a">
                <div class="benefit-icon ico-a" aria-hidden="true">
                    <svg fill="none" height="26" stroke="#38b6ff" stroke-width="2" viewBox="0 0 24 24" width="26"><path d="M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064M21 12a9 9 0 11-18 0 9 9 0 0118 0z" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </div>
                <h3>Pengalaman lapangan yang nyata</h3>
                <p>Kamu akan mengajar, bermain, dan belajar langsung bersama anak-anak di kampung yang belum banyak tersentuh. Pengalaman yang tidak akan kamu temukan di ruang kelas manapun.</p>
            </article>
            <article class="benefit-card card-b">
                <div class="benefit-icon ico-b" aria-hidden="true">
                    <svg fill="none" height="26" stroke="#3971c2" stroke-width="2" viewBox="0 0 24 24" width="26"><path d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </div>
                <h3>Jaringan relawan lintas Indonesia</h3>
                <p>Bergabung dengan 250+ relawan dari berbagai latar belakang dan kota. Komunitas PFP aktif saling mendukung bahkan setelah masa penugasan selesai.</p>
            </article>
            <article class="benefit-card card-c">
                <div class="benefit-icon ico-c" aria-hidden="true">
                    <svg fill="none" height="26" stroke="#10b981" stroke-width="2" viewBox="0 0 24 24" width="26"><path d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </div>
                <h3>Pembekalan sebelum turun ke lapangan</h3>
                <p>Semua relawan mendapatkan pelatihan dan orientasi dari tim PFP sebelum berangkat. Kamu tidak akan turun sendirian tanpa persiapan.</p>
            </article>
        </div>
    </div>
</section>

<section class="pfp-section pfp-section-alt join-process-section" aria-labelledby="join-process-title">
    <div class="pfp-container">
        <div class="join-section-heading">
            <span class="pfp-tag">Proses bergabung</span>
            <h2 class="pfp-title" id="join-process-title">Dari mendaftar sampai mulai berkontribusi, ada 3 langkah.</h2>
            <div class="pfp-divider"></div>
        </div>

        <div class="timeline-wrap">
            <article class="timeline-item">
                <div class="tl-badge step-1" aria-hidden="true">1</div>
                <div class="tl-content"><h3>Pilih jalur pendaftaran</h3><p>Pilih Internship atau Relawan. Formulir masing-masing akan terbuka di tab baru.</p></div>
            </article>
            <article class="timeline-item">
                <div class="tl-badge step-2" aria-hidden="true">2</div>
                <div class="tl-content"><h3>Seleksi &amp; wawancara singkat</h3><p>Tim PFP meninjau pendaftaran dan mengundang kandidat yang sesuai untuk wawancara.</p></div>
            </article>
            <article class="timeline-item">
                <div class="tl-badge step-3" aria-hidden="true">3</div>
                <div class="tl-content"><h3>Mulai berkontribusi bersama tim</h3><p>Saatnya menjalankan peranmu bersama komunitas dan anak-anak Papua Barat sesuai program dan batch yang kamu pilih.</p></div>
            </article>
        </div>
    </div>
</section>

<section class="pfp-section join-path-section" id="join-paths" aria-labelledby="join-path-title">
    <div class="pfp-container">
        <div class="join-section-heading">
            <span class="pfp-tag">Kesempatan bergabung</span>
            <h2 class="pfp-title" id="join-path-title">Pilih jalur dan batch.</h2>
            <div class="pfp-divider"></div>
            <p class="join-path-intro">Pilih batch yang sedang dibuka. Tombol daftar akan membuka formulir pendaftaran untuk batch tersebut.</p>
        </div>

        <?php if (!empty($flashError)): ?>
            <p class="join-form-alert" role="alert"><?= e($flashError) ?></p>
        <?php endif; ?>

        <?php $availableTypes = array_filter($types, static fn (array $item): bool => $item['batches'] !== []); ?>
        <?php if ($availableTypes !== []): ?>
        <div class="join-path-grid<?= count($availableTypes) === 1 ? ' is-single' : '' ?>">
            <?php foreach ($availableTypes as $item): ?>
                <?php
                    $description = $item['type'] === 'INTERN'
                        ? 'Belajar dan berkarya bersama tim PFP melalui penugasan sesuai bidang internship.'
                        : 'Berkontribusi dalam kegiatan bersama komunitas dan anak-anak di Papua Barat.';
                ?>
                <article class="join-path-card">
                    <div>
                        <p class="join-path-kicker"><?= e($item['label']) ?></p>
                        <h3><?= $item['type'] === 'INTERN' ? 'Internship' : 'Relawan' ?></h3>
                        <p><?= e($description) ?></p>
                        <?php if (!empty($item['batches'])): ?>
                            <div class="join-batch-list">
                                <?php foreach ($item['batches'] as $batch): ?>
                                    <div class="join-batch-row">
                                        <div>
                                            <h4><?= e($batch['name']) ?></h4>
                                            <?php if (!empty($batch['can_register'])): ?>
                                                <p class="join-path-status is-open">Pendaftaran dibuka</p>
                                            <?php else: ?>
                                                <p class="join-path-status is-closed">Pendaftaran ditutup</p>
                                            <?php endif; ?>
                                            <?php if (!empty($batch['registration_details'])): ?>
                                                <p class="join-path-status"><?= e($batch['registration_details']) ?></p>
                                            <?php endif; ?>
                                            <?php if (!empty($batch['deadline_at'])): ?>
                                                <p class="join-path-status">Deadline: <?= e(date('d-m-Y', strtotime((string) $batch['deadline_at']))) ?></p>
                                            <?php endif; ?>
                                        </div>
                                        <?php if (!empty($batch['can_register'])): ?>
                                            <a class="join-path-button" href="<?= url('/bergabung/' . $item['slug'] . '/' . (int) $batch['id']) ?>" target="_blank" rel="noopener noreferrer">Daftar</a>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
            <p class="join-no-open-batches">Belum ada pendaftaran yang sedang dibuka.</p>
        <?php endif; ?>
    </div>
</section>
