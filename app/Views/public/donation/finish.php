<?php

declare(strict_types=1);

$donationStatus = (string) ($donation['status'] ?? 'unknown');
$isPaid = $donationStatus === 'paid';
$isPending = $donationStatus === 'pending';
?>
<section class="donation-page donation-finish-page">
    <div class="donation-container donation-finish-container">
        <div class="donation-finish-card">
            <div class="donation-finish-icon <?= $isPaid ? 'is-paid' : '' ?>" aria-hidden="true">
                <?php if ($isPaid): ?>
                    <svg viewBox="0 0 48 48" fill="none"><path d="m12 24 8 8 17-18" stroke="currentColor" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/></svg>
                <?php else: ?>
                    <svg viewBox="0 0 48 48" fill="none"><circle cx="24" cy="24" r="17" stroke="currentColor" stroke-width="3"/><path d="M24 15v10l7 4" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
                <?php endif; ?>
            </div>
            <?php if ($isPaid): ?>
                <p class="donation-eyebrow">Pembayaran terverifikasi</p>
                <h1>Terima kasih atas dukunganmu.</h1>
                <p>Donasi sebesar <strong>Rp<?= number_format((int) $donation['amount'], 0, ',', '.') ?></strong> telah terkonfirmasi. Dukunganmu berarti bagi perjalanan PFP bersama anak-anak dan komunitas Papua Barat.</p>
            <?php elseif ($isPending): ?>
                <p class="donation-eyebrow">Menunggu konfirmasi</p>
                <h1>Selesaikan pembayaranmu.</h1>
                <p>Midtrans belum mengirimkan konfirmasi pembayaran. Jika kamu memilih transfer bank atau QRIS, selesaikan pembayaran sebelum batas waktu yang ditampilkan di halaman checkout.</p>
                <p class="donation-finish-reference">Nomor transaksi <?= e((string) $donation['order_id']) ?></p>
            <?php elseif ($donationStatus === 'failed'): ?>
                <p class="donation-eyebrow">Pembayaran belum berhasil</p>
                <h1>Transaksimu belum selesai.</h1>
                <p>Kamu dapat mencoba kembali atau menghubungi tim PFP jika membutuhkan bantuan.</p>
            <?php elseif ($donationStatus === 'refunded'): ?>
                <p class="donation-eyebrow">Status transaksi</p>
                <h1>Transaksi ini telah dikembalikan.</h1>
                <p>Untuk informasi lebih lanjut, silakan hubungi tim PFP melalui halaman Kontak.</p>
            <?php else: ?>
                <p class="donation-eyebrow">Status donasi</p>
                <h1>Transaksi donasi tidak ditemukan.</h1>
                <p>Jika kamu baru saja melakukan pembayaran, periksa kembali tautan konfirmasi atau hubungi tim PFP.</p>
            <?php endif; ?>
            <div class="donation-finish-actions">
                <a class="donation-submit donation-finish-primary" href="<?= url('/donasi') ?>">Kembali ke donasi</a>
                <a class="donation-finish-secondary" href="<?= url('/kontak') ?>">Hubungi PFP</a>
            </div>
        </div>
    </div>
</section>
