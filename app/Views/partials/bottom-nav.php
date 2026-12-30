<?php
use App\Core\Format;
use App\Core\Response;

$activeNav = $activeNav ?? '';
$mobileItems = [
    ['key' => 'dashboard', 'label' => 'Ringkasan', 'href' => '/', 'icon' => 'home'],
    ['key' => 'accounts', 'label' => 'Rekening', 'href' => '/accounts', 'icon' => 'wallet'],
    ['key' => 'transactions', 'label' => 'Transaksi', 'href' => '/transactions', 'icon' => 'list'],
    ['key' => 'budgets', 'label' => 'Anggaran', 'href' => '/budgets', 'icon' => 'pie'],
    ['key' => 'reports', 'label' => 'Laporan', 'href' => '/reports', 'icon' => 'chart'],
];
?>
<nav class="bottom-nav" aria-label="Navigasi seluler">
    <?php foreach ($mobileItems as $item): ?>
        <a class="bottom-nav-item <?= $activeNav === $item['key'] ? 'is-active' : '' ?>"
           href="<?= Response::url($item['href']) ?>"
           <?= $activeNav === $item['key'] ? 'aria-current="page"' : '' ?>>
            <?= icon($item['icon'], 20) ?>
            <span><?= Format::e($item['label']) ?></span>
        </a>
    <?php endforeach; ?>
</nav>
