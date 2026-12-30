<?php
use App\Core\Csrf;
use App\Core\Format;
use App\Core\Response;

$activeNav = $activeNav ?? '';
$sections = [
    [
        'title' => 'Utama',
        'items' => [
            ['key' => 'dashboard', 'label' => 'Ringkasan', 'href' => '/', 'icon' => 'home'],
            ['key' => 'accounts', 'label' => 'Rekening', 'href' => '/accounts', 'icon' => 'wallet'],
            ['key' => 'transactions', 'label' => 'Transaksi', 'href' => '/transactions', 'icon' => 'list'],
        ],
    ],
    [
        'title' => 'Perencanaan',
        'items' => [
            ['key' => 'budgets', 'label' => 'Anggaran Bulanan', 'href' => '/budgets', 'icon' => 'pie'],
            ['key' => 'planning', 'label' => 'Target & Utang', 'href' => '/goals', 'icon' => 'target'],
        ],
    ],
    [
        'title' => 'Analisis',
        'items' => [
            ['key' => 'reports', 'label' => 'Laporan & Grafik', 'href' => '/reports', 'icon' => 'chart'],
        ],
    ],
];
$initial = strtoupper(mb_substr((string) ($currentUser['name'] ?? 'U'), 0, 1, 'UTF-8'));
?>
<aside class="sidebar" aria-label="Navigasi utama">
    <div>
        <a class="brand-mark" href="<?= Response::url('/') ?>">
            <img class="brand-logo-img" src="<?= Response::asset('images/logo-xeon.png') ?>?v=2" alt="Logo XeonFinance" width="38" height="38">
            <span>
                XeonFinance
                <span class="brand-sub">Keuangan Pribadi</span>
            </span>
        </a>

        <div class="sidebar-cta-wrap">
            <a class="btn btn-primary btn-block" href="<?= Response::url('/transactions/create') ?>">
                <?= icon('plus', 18) ?>
                <span>Catat Transaksi</span>
            </a>
        </div>

        <nav>
            <?php foreach ($sections as $section): ?>
                <div class="sidebar-section">
                    <div class="sidebar-section-label"><?= Format::e($section['title']) ?></div>
                    <div class="sidebar-nav">
                        <?php foreach ($section['items'] as $item): ?>
                            <a class="nav-item <?= $activeNav === $item['key'] ? 'is-active' : '' ?>"
                               href="<?= Response::url($item['href']) ?>"
                               <?= $activeNav === $item['key'] ? 'aria-current="page"' : '' ?>>
                                <?= icon($item['icon'], 19) ?>
                                <span><?= Format::e($item['label']) ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </nav>
    </div>

    <div class="sidebar-footer">
        <a class="user-chip <?= $activeNav === 'profile' ? 'is-active' : '' ?>" href="<?= Response::url('/profile') ?>">
            <span class="user-avatar" aria-hidden="true"><?= Format::e($initial) ?></span>
            <span class="user-meta">
                <div class="user-name"><?= Format::e((string) ($currentUser['name'] ?? '')) ?></div>
                <div class="user-email"><?= Format::e((string) ($currentUser['email'] ?? '')) ?></div>
            </span>
        </a>
        <form method="post" action="<?= Response::url('/logout') ?>">
            <?= Csrf::field() ?>
            <button type="submit" class="btn btn-ghost btn-sm btn-block" style="justify-content: flex-start;">
                <?= icon('logout', 16) ?>
                <span>Keluar dari Akun</span>
            </button>
        </form>
    </div>
</aside>
