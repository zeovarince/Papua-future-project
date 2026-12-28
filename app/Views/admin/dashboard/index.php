<?php

declare(strict_types=1);

$postCategoryLabels = [
    'ACTIVITY' => 'Kegiatan Lapangan',
    'UPDATE' => 'Update Program',
    'MEDIA' => 'Liputan Media',
    'AWARD' => 'Penghargaan',
];
$formatPostDate = static function (?string $value): string {
    $timestamp = $value ? strtotime($value) : false;
    if ($timestamp === false) {
        return '-';
    }
    $months = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    return date('j', $timestamp) . ' ' . $months[(int) date('n', $timestamp)] . ' ' . date('Y', $timestamp);
};
$quickLinks = [
    [
        'label' => 'Tambah Berita',
        'description' => 'Tulis artikel atau kegiatan baru.',
        'url' => url('/admin/berita/tambah'),
        'icon' => 'newspaper',
    ],
    [
        'label' => 'Tambah Program',
        'description' => 'Buat program kerja dan dokumentasi.',
        'url' => url('/admin/program/tambah'),
        'icon' => 'book-open',
    ],
    [
        'label' => 'Edit Tentang Kami',
        'description' => 'Perbarui cerita, visi, dan misi.',
        'url' => url('/admin/tentang'),
        'icon' => 'info',
    ],
    [
        'label' => 'Kelola Galeri',
        'description' => 'Atur foto dokumentasi organisasi.',
        'url' => url('/admin/galeri'),
        'icon' => 'camera',
    ],
    [
        'label' => 'Lihat Pesan Masuk',
        'description' => 'Baca pesan dari halaman Kontak.',
        'url' => url('/admin/pesan'),
        'icon' => 'mail',
    ],
];
?>

<section class="metric-grid" aria-label="Ringkasan website">
    <?php foreach ($metrics as $metric): ?>
        <a href="<?= e($metric['url']) ?>" class="card metric-card card-clickable">
            <div class="metric-card-top">
                <span class="metric-card-label"><?= e($metric['label']) ?></span>
                <span class="metric-card-icon metric-card-icon--<?= e($metric['tone'] ?? 'blue') ?>" aria-hidden="true">
                    <?= icon($metric['icon'] ?? 'layout-dashboard', '', 18) ?>
                </span>
            </div>
            <div class="metric-card-bottom">
                <div>
                    <div class="metric-card-number"><?= (int) $metric['value'] ?></div>
                    <div class="metric-card-note"><?= e($metric['note']) ?></div>
                </div>
            </div>
        </a>
    <?php endforeach; ?>
</section>

<div class="grid-12 dashboard-grid">
    <div class="col-8">
        <article class="card">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Berita Terbaru</h2>
                    <p class="card-subtitle">Artikel dan liputan yang terakhir terbit.</p>
                </div>
                <a href="<?= url('/admin/berita') ?>" class="card-view-all">Kelola berita</a>
            </div>
            <?php if (($latestPosts ?? []) === []): ?>
                <div class="empty-state empty-state-compact">
                    <span class="empty-state-icon" aria-hidden="true"><?= icon('newspaper', '', 22) ?></span>
                    <p class="empty-state-title">Belum ada berita</p>
                    <p class="empty-state-desc">Tambahkan artikel atau kegiatan pertama untuk dipublikasikan.</p>
                    <a href="<?= url('/admin/berita/tambah') ?>" class="btn btn-primary btn-sm">Tambah Berita</a>
                </div>
            <?php else: ?>
                <ul class="dashboard-news-list">
                    <?php foreach ($latestPosts as $post): ?>
                        <?php
                            $postIsPublished = (int) $post['is_published'] === 1
                                && ($post['published_at'] === null || strtotime((string) $post['published_at']) <= time());
                            $editUrl = url('/admin/berita/' . (int) $post['id'] . '/ubah');
                        ?>
                        <li class="dashboard-news-item">
                            <div class="dashboard-news-main">
                                <a href="<?= e($editUrl) ?>" class="dashboard-news-title"><?= e($post['title']) ?></a>
                                <div class="dashboard-news-meta">
                                    <span class="dashboard-category-chip"><?= e($postCategoryLabels[$post['category']] ?? (string) $post['category']) ?></span>
                                    <span><?= e($formatPostDate($post['published_at'])) ?></span>
                                </div>
                            </div>
                            <div class="dashboard-news-side">
                                <?php $status = $postIsPublished ? 'published' : 'draft'; require APP_ROOT . '/app/Views/partials/admin/status-pill.php'; ?>
                                <a href="<?= e($editUrl) ?>" class="dashboard-icon-link" aria-label="Ubah berita <?= e($post['title']) ?>" title="Ubah berita">
                                    <?= icon('edit', '', 16) ?>
                                </a>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </article>

        <article class="card">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Pesan Terbaru</h2>
                    <p class="card-subtitle">Pesan dari pengunjung halaman Kontak.</p>
                </div>
                <a href="<?= url('/admin/pesan') ?>" class="card-view-all">Lihat semua</a>
            </div>
            <?php if ($latestMessages === []): ?>
                <div class="empty-state empty-state-compact">
                    <span class="empty-state-icon" aria-hidden="true"><?= icon('inbox', '', 22) ?></span>
                    <p class="empty-state-title">Belum ada pesan masuk</p>
                    <p class="empty-state-desc">Pesan dari formulir halaman Kontak akan muncul di sini.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr><th>Pengirim</th><th>Status</th><th style="text-align: right;">Aksi</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($latestMessages as $message): ?>
                                <tr>
                                    <td>
                                        <strong><?= e($message['full_name']) ?></strong>
                                        <small style="display:block;color:var(--admin-text-muted)"><?= e($message['email']) ?></small>
                                    </td>
                                    <td>
                                        <?php $status = (int) $message['is_read'] === 1 ? 'read' : 'unread'; require APP_ROOT . '/app/Views/partials/admin/status-pill.php'; ?>
                                    </td>
                                    <td style="text-align: right;"><a href="<?= url('/admin/pesan/' . (int) $message['id']) ?>" class="btn btn-soft btn-xs">Lihat</a></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </article>
    </div>

    <div class="col-4">
        <article class="card">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Akses Cepat</h2>
                    <p class="card-subtitle">Pintasan pengelolaan konten.</p>
                </div>
            </div>
            <div class="dashboard-quick-list">
                <?php foreach ($quickLinks as $link): ?>
                    <a href="<?= e($link['url']) ?>" class="dashboard-quick-link">
                        <span class="dashboard-quick-icon" aria-hidden="true"><?= icon($link['icon'], '', 17) ?></span>
                        <span class="dashboard-quick-text">
                            <strong><?= e($link['label']) ?></strong>
                            <small><?= e($link['description']) ?></small>
                        </span>
                        <span class="dashboard-quick-arrow" aria-hidden="true"><?= icon('chevron-right', '', 16) ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </article>

        <article class="card">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Ringkasan Konten</h2>
                    <p class="card-subtitle">Data pendukung yang tampil di website.</p>
                </div>
            </div>
            <ul class="dashboard-summary-list">
                <?php foreach ($contentSummary as $summary): ?>
                    <li>
                        <a href="<?= e($summary['url']) ?>" class="dashboard-summary-item">
                            <span class="dashboard-summary-icon" aria-hidden="true"><?= icon($summary['icon'], '', 16) ?></span>
                            <span class="dashboard-summary-text">
                                <strong><?= e($summary['label']) ?></strong>
                                <small><?= e($summary['note']) ?></small>
                            </span>
                            <span class="dashboard-summary-value"><?= (int) $summary['value'] ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </article>
    </div>
</div>
