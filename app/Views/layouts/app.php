<?php
use App\Core\Format;
use App\Core\Response;

$pageTitle = isset($title) ? $title . ' | XeonFinancePHP' : 'XeonFinancePHP';
$activeNav = $activeNav ?? '';
$useCharts = !empty($useCharts);
$useThree = !empty($useThree);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= Format::e($pageTitle) ?></title>
    <link rel="icon" type="image/png" href="<?= Response::asset('images/logo-xeon.png') ?>?v=2">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= Response::asset('css/tokens.css') ?>">
    <link rel="stylesheet" href="<?= Response::asset('css/base.css') ?>">
    <link rel="stylesheet" href="<?= Response::asset('css/layout.css') ?>">
    <link rel="stylesheet" href="<?= Response::asset('css/components.css') ?>">
    <link rel="stylesheet" href="<?= Response::asset('css/print.css') ?>">
</head>
<body>
<a href="#main-content" class="skip-link">Lewati ke konten utama</a>

<div class="app-shell">
    <?php require __DIR__ . '/../partials/sidebar.php'; ?>

    <div class="main-wrap">
        <header class="mobile-header">
            <a class="brand-mark" href="<?= Response::url('/') ?>">
                <img class="brand-logo-img" src="<?= Response::asset('images/logo-xeon.png') ?>?v=2" alt="Logo XeonFinance" width="34" height="34" style="width:34px;height:34px;">
                <span>XeonFinance</span>
            </a>
            <div style="display: flex; align-items: center; gap: 8px;">
                <a class="btn btn-secondary btn-sm" href="<?= Response::url('/goals') ?>">Target</a>
                <a class="btn btn-primary btn-sm" href="<?= Response::url('/transactions/create') ?>">
                    <?= icon('plus', 16) ?>
                    <span>Catat</span>
                </a>
                <a class="btn btn-ghost btn-sm" href="<?= Response::url('/profile') ?>" aria-label="Profil dan pengaturan">
                    <?= icon('user', 18) ?>
                </a>
            </div>
        </header>

        <main id="main-content" class="main-content">
            <?php require __DIR__ . '/../partials/flash.php'; ?>
            <?= $content ?>
        </main>
    </div>
</div>

<?php require __DIR__ . '/../partials/bottom-nav.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/gsap.min.js" defer></script>
<?php if ($useCharts): ?>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js" defer></script>
<?php endif; ?>
<?php if ($useThree): ?>
    <script src="https://cdn.jsdelivr.net/npm/three@0.160.0/build/three.min.js" defer></script>
    <script src="<?= Response::asset('js/scene3d.js') ?>" defer></script>
<?php endif; ?>
<script src="<?= Response::asset('js/currency-input.js') ?>" defer></script>
<script src="<?= Response::asset('js/modals.js') ?>" defer></script>
<script src="<?= Response::asset('js/app.js') ?>" defer></script>
<script src="<?= Response::asset('js/motion.js') ?>" defer></script>
<?php if (!empty($extraScripts) && is_array($extraScripts)): ?>
    <?php foreach ($extraScripts as $script): ?>
        <script src="<?= Response::asset($script) ?>" defer></script>
    <?php endforeach; ?>
<?php endif; ?>
</body>
</html>
