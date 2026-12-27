<?php declare(strict_types=1); ?>
<section class="pfp-section" id="program">
<div class="pfp-container">
<span class="pfp-tag">Yang kami lakukan</span>
<h2 class="pfp-title">Program yang dirancang bersama, bukan untuk kampung.</h2>
<div class="pfp-divider"></div>
<p class="pfp-body">Setiap program lahir dari kebutuhan nyata yang kami dengar langsung dari warga dan anak-anak di kampung.</p>
<div class="prog-grid">
<?php foreach ($programs as $program): $hasCover = !empty($program['cover_image']); ?><article class="prog-card<?= $hasCover ? '' : ' is-text-card' ?>">
<?php if ($hasCover): ?><div class="prog-img program-photo"><img src="<?=e(url('/uploads/'.ltrim((string) $program['cover_image'],'/')))?>" alt="Dokumentasi <?=e($program['title'])?>" loading="lazy"><span class="prog-badge"><?=e($program['category_label'])?></span></div><?php endif; ?>
<div class="prog-body"><?php if (!$hasCover): ?><span class="prog-badge prog-badge-inline"><?=e($program['category_label'])?></span><?php endif; ?><h3><?=e($program['title'])?></h3><?php if (trim((string) ($program['summary'] ?? '')) !== ''): ?><p><?=e($program['summary'])?></p><?php endif; ?><a class="prog-link" href="<?=url('/program/'.rawurlencode($program['slug']))?>">Lihat program <span aria-hidden="true">→</span></a></div>
</article><?php endforeach; ?>
</div></div></section>
