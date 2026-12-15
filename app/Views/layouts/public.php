<!DOCTYPE html>
<html lang="<?= e($language ?? 'id') ?>">
<head>
    <?php require APP_ROOT . '/app/Views/partials/public/head.php'; ?>
</head>
<body data-page="<?= e($page ?? '') ?>">
    <?php require APP_ROOT . '/app/Views/partials/public/header.php'; ?>
    <main>
        <?= $content ?>
    </main>
    <?php require APP_ROOT . '/app/Views/partials/public/footer.php'; ?>
    <?php require APP_ROOT . '/app/Views/partials/public/assistant.php'; ?>
    <script src="<?= asset('js/main.js') ?>" defer></script>
    <script src="<?= asset('js/assistant.js') ?>" defer></script>
    <script src="<?= asset('js/pages/hero-slider.js') ?>" defer></script>
    <?php if (!empty($script)): ?>
        <script src="<?= asset($script) ?>" defer></script>
    <?php endif; ?>
    <script type="module" src="<?= asset('js/motion/index.js') ?>"></script>
    <form class="site-language-switch" action="<?= url('/language') ?>" method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="return_to" value="<?= e($_SERVER['REQUEST_URI'] ?? '/') ?>">
        <button type="submit" name="language" value="<?= ($language ?? 'id') === 'en' ? 'id' : 'en' ?>" aria-label="<?= ($language ?? 'id') === 'en' ? 'Switch to Indonesian' : 'Translate this site to English' ?>">
            <span aria-hidden="true"><?= ($language ?? 'id') === 'en' ? 'ID' : 'EN' ?></span>
            <?= ($language ?? 'id') === 'en' ? 'Bahasa Indonesia' : 'English' ?>
        </button>
    </form>
</body>
</html>
