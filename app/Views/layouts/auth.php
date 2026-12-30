<?php
use App\Core\Format;
use App\Core\Response;

$pageTitle = isset($title) ? $title . ' | XeonFinancePHP' : 'XeonFinancePHP';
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
</head>
<body>
<div class="auth-shell">
    <section class="auth-aside">
        <canvas class="auth-3d-canvas" data-three-scene="auth" aria-hidden="true"></canvas>
        <div class="auth-aside-inner">
            <a class="brand-mark" href="<?= Response::url('/login') ?>" style="color: var(--ink-on-dark);">
                <img class="brand-logo-img" src="<?= Response::asset('images/logo-xeon.png') ?>?v=2" alt="Logo XeonFinance" width="38" height="38">
                <span>
                    XeonFinance
                    <span class="brand-sub" style="color: var(--ink-on-dark-muted);">Keuangan Pribadi</span>
                </span>
            </a>

            <div class="stack-md">
                <div class="auth-visual-frame">
                    <img src="<?= Response::asset('images/auth-visual.png') ?>" alt="Ilustrasi kartu rekening modern XeonFinance">
                </div>
                <h1 style="font-size: clamp(1.5rem, 2.6vw, 2.05rem); color: var(--ink-on-dark); margin: 0;">
                    Semua rekening dan belanja harian dalam satu catatan yang rapi.
                </h1>
                <p style="color: var(--ink-on-dark-muted); max-width: 440px; margin: 0; font-size: 0.9375rem;">
                    Catat saldo bank, e-wallet, dan uang tunai secara manual. Pantau arus kas bulanan, anggaran kategori, target tabungan, serta utang-piutang dari ruang akun pribadi Anda sendiri.
                </p>
            </div>

            <div class="auth-aside-accent">
                <div style="font-weight: 800; font-size: 0.92rem; margin-bottom: 3px;">Kendali penuh di tangan Anda</div>
                <div style="font-size: 0.85rem;">Saldo diperbarui otomatis setiap kali Anda mencatat pemasukan, pengeluaran, atau transfer antar rekening.</div>
            </div>
        </div>
    </section>

    <main class="auth-main">
        <div class="auth-card">
            <?php require __DIR__ . '/../partials/flash.php'; ?>
            <?= $content ?>
        </div>
    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/gsap.min.js" defer></script>
<script src="https://cdn.jsdelivr.net/npm/three@0.160.0/build/three.min.js" defer></script>
<script src="<?= Response::asset('js/scene3d.js') ?>" defer></script>
<script src="<?= Response::asset('js/motion.js') ?>" defer></script>
</body>
</html>
