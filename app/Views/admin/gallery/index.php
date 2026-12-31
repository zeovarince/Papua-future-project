<?php

declare(strict_types=1);

$photos = is_array($photos ?? null) ? $photos : [];
?>

<section class="gallery-admin-intro" aria-label="Panduan galeri">
    <span class="gallery-admin-intro-icon" aria-hidden="true"><?= icon('camera', '', 20) ?></span>
    <div class="gallery-admin-intro-copy">
        <strong>Kelola dokumentasi Tentang Kami</strong>
        <p>Tambahkan foto, atur crop dan caption, lalu tentukan urutannya di website.</p>
    </div>
    <span class="gallery-admin-size-note">JPEG, PNG, WebP · Maks. 8 MB</span>
</section>

<section class="card gallery-admin-upload" id="tambah-foto" aria-labelledby="galleryUploadTitle">
    <div class="gallery-admin-section-head">
        <div>
            <span class="gallery-admin-kicker">KONTEN WEBSITE</span>
            <h2 id="galleryUploadTitle">Tambah foto</h2>
            <p>Atur crop sebelum foto disimpan. Caption wajib diisi.</p>
        </div>
        <span class="gallery-admin-step" aria-hidden="true">01</span>
    </div>

    <form id="galleryUploadForm" action="<?= url('/admin/galeri') ?>" method="post" enctype="multipart/form-data" class="gallery-admin-upload-form">
        <?= csrf_field() ?>
        <div class="gallery-admin-upload-grid">
            <div class="gallery-admin-file-panel">
                <label class="form-label" for="galleryPhoto">Foto dokumentasi *</label>
                <input class="form-control gallery-admin-file-input" id="galleryPhoto" name="photo" type="file" accept="image/jpeg,image/png,image/webp" required>
                <p class="gallery-admin-file-hint">Sisi terpanjang 1.200–1.600 px disarankan. Crop akan menghasilkan foto WebP yang ringan.</p>
                <div class="gallery-admin-crop-actions">
                    <button class="btn btn-soft btn-sm" type="button" id="galleryCropOpen" disabled>
                        <?= icon('crop', '', 15) ?>
                        <span>Atur crop</span>
                    </button>
                    <span id="galleryCropStatus" class="gallery-admin-crop-status" aria-live="polite">Pilih foto untuk mulai crop.</span>
                </div>
                <div class="gallery-admin-cropped-preview" id="galleryCroppedPreview" hidden>
                    <img id="galleryCroppedPreviewImage" alt="Pratinjau foto setelah crop">
                    <span id="galleryCroppedDimensions"></span>
                </div>
            </div>

            <div class="gallery-admin-fields-panel">
                <div class="form-group">
                    <label class="form-label" for="galleryCaption">Caption *</label>
                    <input class="form-control" id="galleryCaption" name="caption" type="text" maxlength="160" value="" placeholder="Contoh: Kegiatan belajar di kampung" required>
                    <small class="field-hint">Maksimal 160 karakter.</small>
                </div>
                <div class="form-group">
                    <label class="form-label" for="galleryCaptionEn">Caption (English)</label>
                    <input class="form-control" id="galleryCaptionEn" name="caption_en" type="text" maxlength="160" value="" placeholder="Optional English caption">
                    <small class="field-hint">Opsional. Jika dikosongkan, tampilan bahasa Inggris memakai caption Indonesia.</small>
                </div>
                <div class="form-group gallery-admin-order-field">
                    <label class="form-label" for="galleryOrder">Urutan tampil</label>
                    <input class="form-control" id="galleryOrder" name="sort_order" type="number" min="1" max="10000" value="<?= count($photos) + 1 ?>">
                </div>
                <button class="btn btn-primary gallery-admin-add-button" type="submit">
                    <?= icon('plus', 'btn-icon', 16) ?>
                    <span>Simpan foto ke galeri</span>
                </button>
            </div>
        </div>
    </form>
</section>

<section class="gallery-admin-list-section" aria-labelledby="galleryListTitle">
    <div class="gallery-admin-list-heading">
        <div>
            <span class="gallery-admin-kicker">GALERI PUBLIK</span>
            <h2 id="galleryListTitle">Foto di website <span class="gallery-admin-count"><?= count($photos) ?></span></h2>
            <p>Perbarui caption, posisi, atau visibilitas setiap foto.</p>
        </div>
    </div>

    <?php if ($photos === []): ?>
        <div class="card gallery-admin-empty">
            <div class="empty-state-icon"><?= icon('camera', 'empty-icon-svg', 30) ?></div>
            <h3 class="empty-state-title">Belum ada foto</h3>
            <p class="empty-state-desc">Tambahkan foto dokumentasi untuk mengisi kolase Tentang Kami.</p>
        </div>
    <?php else: ?>
        <div class="gallery-admin-grid">
            <?php foreach ($photos as $photo): ?>
                <?php
                    $photoId = (int) $photo['id'];
                    $source = (string) $photo['image_source'];
                    $photoUrl = preg_match('~^https?://~i', $source) === 1
                        ? $source
                        : url('/uploads/' . ltrim($source, '/'));
                    $isPublished = (int) ($photo['is_published'] ?? 0) === 1;
                ?>
                <article class="card gallery-admin-card">
                    <div class="gallery-admin-preview">
                        <img src="<?= e($photoUrl) ?>" alt="<?= e($photo['caption'] ?: 'Foto dokumentasi Tentang Kami') ?>" loading="lazy">
                        <span class="gallery-admin-status <?= $isPublished ? 'is-visible' : 'is-hidden' ?>"><?= $isPublished ? 'Tampil' : 'Disembunyikan' ?></span>
                    </div>
                    <form id="gallery-update-<?= $photoId ?>" action="<?= url('/admin/galeri/' . $photoId) ?>" method="post" class="gallery-admin-card-form">
                        <?= csrf_field() ?>
                        <label class="form-label" for="caption-<?= $photoId ?>">Caption *</label>
                        <input class="form-control" id="caption-<?= $photoId ?>" name="caption" type="text" maxlength="160" value="<?= e($photo['caption']) ?>" required>
                        <label class="form-label" for="caption-en-<?= $photoId ?>" style="margin-top: 8px;">Caption (English)</label>
                        <input class="form-control" id="caption-en-<?= $photoId ?>" name="caption_en" type="text" maxlength="160" value="<?= e($photo['caption_en'] ?? '') ?>" placeholder="Optional English caption">
                        <div class="gallery-admin-card-controls">
                            <label class="gallery-admin-sort-label" for="order-<?= $photoId ?>">
                                <span>Urutan</span>
                                <input class="form-control" id="order-<?= $photoId ?>" name="sort_order" type="number" min="1" max="10000" value="<?= (int) $photo['sort_order'] ?>" required>
                            </label>
                            <label class="checkbox-field gallery-admin-publish">
                                <input type="checkbox" name="is_published" value="1" <?= $isPublished ? 'checked' : '' ?> form="gallery-update-<?= $photoId ?>">
                                <span>Tampilkan di website</span>
                            </label>
                        </div>
                    </form>
                    <div class="gallery-admin-actions">
                        <button class="btn btn-soft btn-sm" type="submit" form="gallery-update-<?= $photoId ?>">
                            <?= icon('check', '', 15) ?>
                            <span>Simpan perubahan</span>
                        </button>
                        <form action="<?= url('/admin/galeri/' . $photoId . '/hapus') ?>" method="post" data-confirm="Hapus foto ini dari kolase Tentang Kami?" class="gallery-admin-delete-form">
                            <?= csrf_field() ?>
                            <button class="btn btn-soft-danger btn-sm" type="submit" aria-label="Hapus foto: <?= e($photo['caption']) ?>">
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

<dialog class="gallery-crop-dialog" id="galleryCropDialog" aria-labelledby="galleryCropTitle">
    <div class="gallery-crop-head">
        <div>
            <span class="gallery-admin-kicker">SEBELUM DIUNGGAH</span>
            <h2 id="galleryCropTitle">Atur crop foto</h2>
            <p>Geser foto di dalam bingkai dan sesuaikan zoom.</p>
        </div>
        <button class="gallery-crop-close" type="button" id="galleryCropClose" aria-label="Tutup editor crop">&times;</button>
    </div>
    <div class="gallery-crop-body">
        <div class="gallery-crop-stage-wrap">
            <div class="gallery-crop-viewport" id="galleryCropViewport">
                <div class="gallery-crop-image-window">
                    <img id="galleryCropImage" alt="Foto yang sedang diatur crop">
                </div>
                <div class="gallery-crop-frame" aria-hidden="true">
                    <i class="gallery-crop-handle handle-nw"></i>
                    <i class="gallery-crop-handle handle-n"></i>
                    <i class="gallery-crop-handle handle-ne"></i>
                    <i class="gallery-crop-handle handle-e"></i>
                    <i class="gallery-crop-handle handle-se"></i>
                    <i class="gallery-crop-handle handle-s"></i>
                    <i class="gallery-crop-handle handle-sw"></i>
                    <i class="gallery-crop-handle handle-w"></i>
                </div>
            </div>
            <small>Seret foto untuk mengatur bagian yang terlihat.</small>
        </div>
        <div class="gallery-crop-controls">
            <label class="form-label" for="galleryCropRatio">Rasio foto</label>
            <select class="form-control" id="galleryCropRatio">
                <option value="original">Asli</option>
                <option value="4/3" selected>Landscape · 4:3</option>
                <option value="3/4">Portrait · 3:4</option>
                <option value="1/1">Kotak · 1:1</option>
                <option value="16/9">Lebar · 16:9</option>
            </select>
            <label class="form-label gallery-crop-zoom-label" for="galleryCropZoom">Zoom <span id="galleryCropZoomValue">100%</span></label>
            <input id="galleryCropZoom" type="range" min="1" max="3" step="0.01" value="1">
            <p class="gallery-crop-help">Foto asli tidak diubah sampai kamu memilih “Gunakan crop”.</p>
        </div>
    </div>
    <div class="gallery-crop-footer">
        <button class="btn btn-outline" type="button" id="galleryCropCancel">Batal</button>
        <button class="btn btn-primary" type="button" id="galleryCropApply">
            <?= icon('crop', '', 16) ?>
            <span>Gunakan crop</span>
        </button>
    </div>
</dialog>
