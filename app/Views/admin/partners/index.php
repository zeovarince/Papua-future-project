<?php

declare(strict_types=1);

$partners = is_array($partners ?? null) ? $partners : [];
?>

<div class="partners-admin">
    <section class="partners-admin-intro" aria-label="Panduan logo mitra">
        <span class="partners-admin-intro-icon" aria-hidden="true"><?= icon('hand-heart', '', 20) ?></span>
        <div>
            <strong>Kelola logo mitra</strong>
            <p>Nama, logo, urutan, dan status tampil dikelola dari sini untuk Beranda dan Kontak.</p>
        </div>
        <span class="partners-admin-size-note">PNG, JPEG, WebP · Maks. 8 MB</span>
    </section>

    <section class="card partners-admin-create" id="tambah-mitra" aria-labelledby="partnerCreateTitle">
        <div class="partners-admin-section-head">
            <div>
                <span class="partners-admin-kicker">KONTEN WEBSITE</span>
                <h2 id="partnerCreateTitle">Tambah mitra</h2>
                <p>Logo bisa ditambahkan sekarang atau disimpan sebagai draf sampai file logonya tersedia.</p>
            </div>
            <span class="partners-admin-step" aria-hidden="true">01</span>
        </div>

        <form action="<?= url('/admin/mitra') ?>" method="post" enctype="multipart/form-data" class="partners-admin-create-form">
            <?= csrf_field() ?>
            <div class="partners-admin-create-fields">
                <label class="partners-admin-field">
                    <span>Nama mitra *</span>
                    <input class="form-control" name="name" type="text" maxlength="160" placeholder="Contoh: Nama lembaga" required>
                </label>
                <label class="partners-admin-field partners-admin-logo-field">
                    <span>File logo</span>
                    <span class="partners-admin-file-picker">
                        <input class="partners-admin-file-input" name="logo" type="file" accept="image/jpeg,image/png,image/webp" aria-label="Pilih file logo" data-partner-file>
                        <span class="partners-admin-file-choose" aria-hidden="true">Pilih file</span>
                        <span class="partners-admin-file-name" data-partner-file-name>Belum ada file dipilih</span>
                    </span>
                </label>
                <label class="partners-admin-field partners-admin-order-field">
                    <span>Urutan</span>
                    <input class="form-control" name="sort_order" type="number" min="1" max="10000" value="<?= count($partners) + 1 ?>">
                </label>
            </div>
            <label class="checkbox-field partners-admin-create-active">
                <input type="checkbox" name="is_active" value="1" checked>
                <span>Tampilkan jika logo diunggah</span>
            </label>
            <button class="btn btn-primary" type="submit">
                <?= icon('plus', 'btn-icon', 16) ?>
                <span>Simpan mitra</span>
            </button>
        </form>
    </section>

    <section class="partners-admin-list" id="daftar-mitra" aria-labelledby="partnersListTitle">
        <div class="partners-admin-list-heading">
            <div>
                <span class="partners-admin-kicker">BERANDA &amp; KONTAK</span>
                <h2 id="partnersListTitle">Daftar mitra <span class="partners-admin-count"><?= count($partners) ?></span></h2>
                <p>Perbarui nama, ganti logo, atur urutan, atau sembunyikan mitra.</p>
            </div>
        </div>

        <?php if ($partners === []): ?>
            <div class="card partners-admin-empty">
                <div class="empty-state-icon"><?= icon('camera', 'empty-icon-svg', 30) ?></div>
                <h3 class="empty-state-title">Belum ada mitra</h3>
                <p class="empty-state-desc">Tambahkan nama dan logo mitra untuk menampilkannya di website.</p>
            </div>
        <?php else: ?>
            <div class="partners-admin-grid">
                <?php foreach ($partners as $partner): ?>
                    <?php
                        $partnerId = (int) $partner['id'];
                        $source = trim((string) ($partner['logo_path'] ?? ''));
                        $hasLogo = $source !== '';
                        $logoUrl = $hasLogo && preg_match('~^partners/[1-9][0-9]*/[a-f0-9]{32}\.webp$~', $source) === 1
                            ? url('/uploads/' . $source)
                            : ($hasLogo ? asset($source) : '');
                        $isActive = (int) ($partner['is_active'] ?? 0) === 1;
                    ?>
                    <article class="card partners-admin-card">
                        <div class="partners-admin-preview <?= $hasLogo ? '' : 'is-pending' ?>">
                            <?php if ($hasLogo): ?>
                                <img src="<?= e($logoUrl) ?>" alt="Pratinjau logo <?= e($partner['name']) ?>" loading="lazy" decoding="async">
                            <?php else: ?>
                                <span><?= icon('camera', '', 23) ?></span>
                                <strong>Logo belum tersedia</strong>
                            <?php endif; ?>
                            <span class="partners-admin-status <?= $isActive && $hasLogo ? 'is-visible' : 'is-hidden' ?>">
                                <?= $isActive && $hasLogo ? 'Tampil' : 'Draf' ?>
                            </span>
                        </div>

                        <form id="partner-update-<?= $partnerId ?>" action="<?= url('/admin/mitra/' . $partnerId) ?>" method="post" enctype="multipart/form-data" class="partners-admin-card-form">
                            <?= csrf_field() ?>
                            <label class="partners-admin-field" for="partner-name-<?= $partnerId ?>">
                                <span>Nama mitra *</span>
                                <input class="form-control" id="partner-name-<?= $partnerId ?>" name="name" type="text" maxlength="160" value="<?= e($partner['name']) ?>" required>
                            </label>
                            <label class="partners-admin-field partners-admin-replace-field" for="partner-logo-<?= $partnerId ?>">
                                <span><?= $hasLogo ? 'Ganti logo' : 'Unggah logo' ?></span>
                                <span class="partners-admin-file-picker">
                                    <input class="partners-admin-file-input" id="partner-logo-<?= $partnerId ?>" name="logo" type="file" accept="image/jpeg,image/png,image/webp" aria-label="Pilih file logo <?= e($partner['name']) ?>" data-partner-file>
                                    <span class="partners-admin-file-choose" aria-hidden="true">Pilih file</span>
                                    <span class="partners-admin-file-name" data-partner-file-name>Belum ada file dipilih</span>
                                </span>
                            </label>
                            <div class="partners-admin-card-controls">
                                <label class="partners-admin-field partners-admin-order-field" for="partner-order-<?= $partnerId ?>">
                                    <span>Urutan</span>
                                    <input class="form-control" id="partner-order-<?= $partnerId ?>" name="sort_order" type="number" min="1" max="10000" value="<?= (int) $partner['sort_order'] ?>">
                                </label>
                                <label class="checkbox-field partners-admin-active-field">
                                    <input type="checkbox" name="is_active" value="1" <?= ($isActive || !$hasLogo) ? 'checked' : '' ?> form="partner-update-<?= $partnerId ?>">
                                    <span>Tampilkan</span>
                                </label>
                            </div>
                        </form>

                        <div class="partners-admin-actions">
                            <button class="btn btn-soft btn-sm" type="submit" form="partner-update-<?= $partnerId ?>">
                                <?= icon('check', '', 15) ?>
                                <span>Simpan</span>
                            </button>
                            <form action="<?= url('/admin/mitra/' . $partnerId . '/hapus') ?>" method="post" data-confirm="Hapus mitra <?= e($partner['name']) ?> dari daftar website?" class="partners-admin-delete-form">
                                <?= csrf_field() ?>
                                <button class="btn btn-soft-danger btn-sm" type="submit" aria-label="Hapus mitra <?= e($partner['name']) ?>">
                                    <?= icon('trash-2', '', 15) ?>
                                    <span>Hapus</span>
                                </button>
                            </form>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>
