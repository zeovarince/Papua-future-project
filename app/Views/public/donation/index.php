<?php

declare(strict_types=1);
?>
<section class="hero-bg pfp-page-hero donation-page-hero relative flex flex-col items-center justify-center text-center px-4" data-page-hero data-page-hero-interval="3500" aria-roledescription="carousel" aria-label="Banner Donasi">
        <?php
        $pageHeroSlides = [
            asset('img/contact/hero-teaching-at-community.jpeg'),
            asset('img/program/hero-reading-together.jpeg'),
            asset('img/contact/hero-children-smiling.jpeg'),
        ];
        require APP_ROOT . '/app/Views/partials/public/hero-slider.php';
        ?>
        <div class="donation-hero-copy relative z-10">
            <p class="donation-hero-eyebrow">Dukung gerak PFP</p>
            <h1>Bersama, buka lebih banyak kesempatan untuk anak-anak Papua.</h1>
            <p>Donasimu membantu Papua Future Project menjalankan upaya pendidikan dan kesehatan bersama anak-anak serta komunitas di Papua Barat.</p>
            <?php require APP_ROOT . '/app/Views/partials/public/hero-slider-indicators.php'; ?>
        </div>
        <div class="wave-divider" aria-hidden="true"><svg preserveAspectRatio="none" viewBox="0 0 1200 120" xmlns="http://www.w3.org/2000/svg"><path class="shape-fill" d="M321.39 56.44c58-10.79 114.16-30.13 172-41.86 82.39-16.72 168.19-17.73 250.45-.39C823.78 31 906.67 72 985.66 92.83c70.05 18.48 146.53 26.09 214.34 3V120H0V95.8C59.71 118.08 130.83 123.1 192.27 110.15 237.49 100.35 280.9 82.6 321.39 56.44Z"/></svg></div>
    </section>

<section class="donation-page">
    <div class="donation-container">
        <div class="donation-grid">
            <?php if (!$gatewayConfigured): ?>
            <section class="donation-card donation-manual-card" aria-labelledby="donation-manual-title">
                <div class="donation-card-heading">
                    <div>
                        <p class="donation-eyebrow">Donasi sementara</p>
                        <h2 id="donation-manual-title">Transfer langsung ke rekening PFP</h2>
                    </div>
                    <span class="donation-secure-mark" aria-hidden="true"><img src="<?= asset('img/favicon.png') ?>" alt=""></span>
                </div>
                <p class="donation-manual-intro">Gunakan detail rekening berikut untuk menyalurkan dukunganmu.</p>
                <dl class="donation-bank-details">
                    <div>
                        <dt>Nama pemilik rekening</dt>
                        <dd>Lembaga Masa Depan Papua</dd>
                    </div>
                    <div>
                        <dt>Nomor rekening</dt>
                        <dd class="donation-account-number">3000201263426</dd>
                    </div>
                </dl>
                <div class="donation-bank-warning" role="note">
                    <strong>Konfirmasi nama bank sebelum transfer.</strong>
                    <span>Nama bank belum dikonfirmasi. Hubungi tim PFP melalui halaman Kontak agar transfer dikirim ke bank yang benar.</span>
                </div>
                <a class="donation-submit donation-manual-contact" href="<?= url('/kontak') ?>">Konfirmasi rekening ke tim PFP <span aria-hidden="true">→</span></a>
            </section>
            <?php else: ?>
            <form class="donation-card donation-form" data-donation-form action="<?= url('/api/donasi/checkout') ?>" method="post" novalidate>
                <?= csrf_field() ?>
                <fieldset class="donation-form-fields">
                <div class="donation-card-heading">
                    <div>
                        <p class="donation-eyebrow">Donasi untuk PFP</p>
                        <h2>Pilih nominal donasi</h2>
                    </div>
                    <span class="donation-secure-mark" aria-hidden="true"><img src="<?= asset('img/favicon.png') ?>" alt=""></span>
                </div>

                <div class="donation-amounts" role="group" aria-label="Pilih nominal donasi">
                    <button type="button" class="donation-amount is-selected" data-donation-preset="50000" aria-pressed="true">Rp50.000</button>
                    <button type="button" class="donation-amount" data-donation-preset="100000" aria-pressed="false">Rp100.000</button>
                    <button type="button" class="donation-amount" data-donation-preset="250000" aria-pressed="false">Rp250.000</button>
                    <button type="button" class="donation-amount" data-donation-preset="500000" aria-pressed="false">Rp500.000</button>
                </div>
                <input type="hidden" name="amount" value="50000" data-donation-amount>

                <label class="donation-label" for="donation-custom-amount">Atau masukkan nominal sendiri</label>
                <div class="donation-currency-input">
                    <span>Rp</span>
                    <input id="donation-custom-amount" data-donation-custom type="number" inputmode="numeric" min="10000" max="100000000" step="1000" placeholder="Minimal 10.000" aria-describedby="donation-amount-help">
                </div>
                <p class="donation-field-help" id="donation-amount-help">Minimal Rp10.000. Transaksi diproses dalam Rupiah.</p>

                <div class="donation-optional-fields">
                    <label class="donation-label" for="donation-name">Nama <span>(opsional)</span></label>
                    <input class="donation-text-input" id="donation-name" name="name" type="text" maxlength="100" autocomplete="name" placeholder="Nama yang ingin dicantumkan">
                    <label class="donation-label" for="donation-email">Email <span>(opsional)</span></label>
                    <input class="donation-text-input" id="donation-email" name="email" type="email" maxlength="254" autocomplete="email" placeholder="nama@email.com">
                    <p class="donation-field-help">Jika diisi, data ini diteruskan ke penyedia pembayaran untuk membantu proses transaksi.</p>
                </div>

                <button class="donation-submit" type="submit" data-donation-submit>
                    <span>Lanjut ke pembayaran</span>
                    <span aria-hidden="true">→</span>
                </button>
                <p class="donation-form-status" data-donation-status role="status" aria-live="polite"></p>
                <p class="donation-provider-note">Pembayaran dilakukan di halaman aman Midtrans. Metode yang tersedia mengikuti aktivasi akun PFP, termasuk kartu internasional jika telah diaktifkan oleh penyedia.</p>
                </fieldset>
            </form>
            <?php endif; ?>

            <aside class="donation-info-card">
                <div class="donation-info-icon" aria-hidden="true">
                    <svg viewBox="0 0 48 48" fill="none"><path d="M24 41S6 31 6 18.5C6 11.6 14.2 7.1 20.1 12.4L24 16l3.9-3.6C33.8 7.1 42 11.6 42 18.5 42 31 24 41 24 41Z" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/><path d="M15 25h6l3-6 4 12 3-6h3" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </div>
                <p class="donation-eyebrow">Dampak bersama</p>
                <h2>Dukunganmu ikut menguatkan langkah PFP.</h2>
                <p>PFP bekerja bersama anak-anak dan komunitas di Papua Barat untuk memperluas kesempatan belajar dan mendukung kesehatan anak.</p>
                <a class="donation-text-link" href="<?= url('/program') ?>">Kenali program PFP <span aria-hidden="true">↗</span></a>

                <div class="donation-info-divider"></div>
                <h3>Untuk donatur dari luar Indonesia</h3>
                <p>Nominal donasi tetap ditagihkan dalam Rupiah. Jika pembayaran dengan kartu internasional tersedia pada halaman checkout, bank penerbit kartu dapat mengubahnya ke mata uang kartu dan menerapkan biaya sesuai kebijakan mereka.</p>
                <a class="donation-contact-link" href="<?= url('/kontak') ?>">Ada pertanyaan? Hubungi tim PFP</a>
            </aside>
        </div>

        <p class="donation-disclaimer"><?= $gatewayConfigured ? 'Pastikan nama penerima dan nominal pada halaman checkout sudah sesuai sebelum menyelesaikan pembayaran.' : 'Sebelum mengirim donasi, pastikan nama bank serta nama penerima rekening sudah sesuai.' ?></p>
    </div>
</section>
