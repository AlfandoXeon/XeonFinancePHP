<?php
use App\Core\Format;
use App\Core\Response;

$monthLabel = Format::monthId($summary['month']);
$prevLabel = Format::monthId($summary['prev_month']);
?>
<div class="page-header">
    <div>
        <h1>Ringkasan Keuangan</h1>
        <p class="text-secondary" style="margin: 0;">Periode <?= Format::e($monthLabel) ?></p>
    </div>
    <div class="page-header-actions">
        <a class="btn btn-secondary" href="<?= Response::url('/transactions/create?type=transfer') ?>">
            <?= icon('arrows', 18) ?>
            <span>Transfer</span>
        </a>
        <a class="btn btn-primary" href="<?= Response::url('/transactions/create') ?>">
            <?= icon('plus', 18) ?>
            <span>Catat Transaksi</span>
        </a>
    </div>
</div>

<!-- Focal Area: Net Worth Hero with interactive Three.js 3D accent -->
<section class="hero-balance" data-animate="card" style="margin-bottom: 18px;">
    <canvas class="hero-3d-canvas" data-three-scene="hero" aria-hidden="true"></canvas>
    <div class="hero-balance-inner">
        <div class="hero-balance-label">Total Kekayaan Anda</div>
        <div class="hero-balance-amount tabular" data-countup="<?= (int) $summary['net_worth'] ?>">
            <?= Format::rupiah((int) $summary['net_worth']) ?>
        </div>
        <div class="hero-balance-breakdown tabular">
            <span>Rekening aktif: <strong><?= Format::rupiah((int) $summary['accounts_total']) ?></strong></span>
            <span>Target tabungan: <strong><?= Format::rupiah((int) $summary['goals_total']) ?></strong></span>
        </div>
    </div>
</section>

<!-- Monthly Cashflow Strip -->
<section class="cashflow-strip" style="margin-bottom: 22px;" aria-label="Arus kas bulan ini">
    <div class="metric-box" data-animate="card">
        <div class="metric-label">Pemasukan (<?= Format::e($monthLabel) ?>)</div>
        <div class="metric-value tabular text-income" data-countup="<?= (int) $summary['month_income'] ?>">
            <?= Format::rupiah((int) $summary['month_income']) ?>
        </div>
        <div class="metric-sub">
            <?php if ($summary['income_delta_pct'] !== null): ?>
                <?= $summary['income_delta_pct'] >= 0 ? '+' : '' ?><?= Format::e((string) $summary['income_delta_pct']) ?>% dibanding <?= Format::e($prevLabel) ?>
            <?php else: ?>
                Belum ada data pembanding di <?= Format::e($prevLabel) ?>
            <?php endif; ?>
        </div>
    </div>

    <div class="metric-box" data-animate="card">
        <div class="metric-label">Pengeluaran (<?= Format::e($monthLabel) ?>)</div>
        <div class="metric-value tabular text-expense" data-countup="<?= (int) $summary['month_expense'] ?>">
            <?= Format::rupiah((int) $summary['month_expense']) ?>
        </div>
        <div class="metric-sub">
            <?php if ($summary['expense_delta_pct'] !== null): ?>
                <?= $summary['expense_delta_pct'] >= 0 ? '+' : '' ?><?= Format::e((string) $summary['expense_delta_pct']) ?>% dibanding <?= Format::e($prevLabel) ?>
            <?php else: ?>
                Belum ada data pembanding di <?= Format::e($prevLabel) ?>
            <?php endif; ?>
        </div>
    </div>

    <div class="metric-box" data-animate="card">
        <div class="metric-label">Selisih Bersih Bulan Ini</div>
        <?php $net = (int) $summary['month_net']; ?>
        <div class="metric-value tabular <?= $net >= 0 ? 'text-income' : 'text-expense' ?>" data-countup="<?= $net ?>" data-countup-sign="1">
            <?= Format::rupiah($net, true) ?>
        </div>
        <div class="metric-sub">Tidak termasuk transfer & penyesuaian saldo</div>
    </div>
</section>

<!-- Accounts Strip -->
<section style="margin-bottom: 24px;">
    <div class="card-header">
        <h2>Rekening Aktif</h2>
        <a class="btn btn-ghost btn-sm" href="<?= Response::url('/accounts') ?>">Kelola Rekening</a>
    </div>
    <?php if (empty($accounts)): ?>
        <div class="empty-state" data-animate="card">
            <img class="empty-visual" src="<?= Response::asset('images/wallet-empty.png') ?>" alt="Ilustrasi dompet kartu XeonFinance" width="112" height="112">
            <h3>Belum ada rekening terdaftar</h3>
            <p>Tambahkan rekening bank, e-wallet, atau dompet tunai Anda agar saldo dapat dipantau dari sini.</p>
            <a class="btn btn-primary" href="<?= Response::url('/accounts/create') ?>">Tambah Rekening</a>
        </div>
    <?php else: ?>
        <div class="account-strip">
            <?php foreach (array_slice($accounts, 0, 4) as $acc): ?>
                <?php
                $accent = in_array($acc['accent_color'], ['yellow', 'charcoal', 'emerald', 'cobalt', 'terracotta'], true)
                    ? $acc['accent_color']
                    : 'yellow';
                ?>
                <div class="account-card account-card--<?= Format::e($accent) ?>" data-animate="card" style="min-height: 112px;">
                    <div>
                        <div style="font-weight: 800;"><?= Format::e($acc['name']) ?></div>
                        <div class="account-meta"><?= Format::e($accountTypes[$acc['type']] ?? $acc['type']) ?></div>
                    </div>
                    <div class="account-balance tabular"><?= Format::rupiah((int) $acc['current_balance']) ?></div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<!-- Asymmetric Workspace: Recent Transactions + Visual Chart / Budgets / Goals -->
<div class="grid-asymmetric">
    <section class="card" data-animate="card">
        <div class="card-header">
            <h2>Transaksi Terakhir</h2>
            <a class="btn btn-ghost btn-sm" href="<?= Response::url('/transactions') ?>">Lihat Semua</a>
        </div>

        <?php if (empty($recentTx)): ?>
            <div class="empty-state">
                <img class="empty-visual" src="<?= Response::asset('images/wallet-empty.png') ?>" alt="Ilustrasi dompet kartu XeonFinance" width="96" height="96" style="width:96px;height:96px;">
                <h3>Belum ada transaksi</h3>
                <p>Catat belanja harian atau pemasukan pertama Anda untuk melihat riwayat arus kas di sini.</p>
                <a class="btn btn-primary btn-sm" href="<?= Response::url('/transactions/create') ?>">Catat Sekarang</a>
            </div>
        <?php else: ?>
            <div class="stack-sm">
                <?php foreach ($recentTx as $tx): ?>
                    <?php
                    $amt = (int) $tx['amount'];
                    $cls = $tx['type'] === 'income' ? 'text-income' : ($tx['type'] === 'expense' ? 'text-expense' : 'text-transfer');
                    $formatted = $tx['type'] === 'income'
                        ? '+' . Format::rupiah($amt)
                        : ($tx['type'] === 'expense' ? '-' . Format::rupiah($amt) : Format::rupiah($amt, $tx['type'] === 'adjustment'));
                    ?>
                    <div style="display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 10px 0; border-bottom: 1px solid var(--border);">
                        <div style="min-width: 0;">
                            <div style="font-weight: 700; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                <?= Format::e($tx['note'] ?: ($tx['category_name'] ?: ucfirst($tx['type']))) ?>
                            </div>
                            <div class="text-muted">
                                <?= Format::dateId($tx['transaction_date']) ?> &middot; <?= Format::e($tx['account_name']) ?>
                                <?php if (!empty($tx['target_account_name'])): ?>
                                    ke <?= Format::e($tx['target_account_name']) ?>
                                <?php elseif (!empty($tx['category_name'])): ?>
                                    &middot; <?= Format::e($tx['category_name']) ?>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="tabular <?= Format::e($cls) ?>" style="font-weight: 800; white-space: nowrap;">
                            <?= Format::e($formatted) ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <div class="stack-md">
        <?php if (!empty($byCategory)): ?>
            <section class="card" data-animate="card">
                <div class="card-header">
                    <h2>Komposisi Pengeluaran</h2>
                    <a class="btn btn-ghost btn-sm" href="<?= Response::url('/reports') ?>">Detail</a>
                </div>
                <div data-category-doughnut data-compact="1" data-categories="<?= Format::e(json_encode($byCategory, JSON_UNESCAPED_UNICODE)) ?>"></div>
            </section>
        <?php endif; ?>

        <section class="card" data-animate="card">
            <div class="card-header">
                <h2>Status Anggaran</h2>
                <a class="btn btn-ghost btn-sm" href="<?= Response::url('/budgets') ?>">Atur</a>
            </div>
            <?php if (empty($topBudgets)): ?>
                <p class="text-muted" style="margin: 0;">Belum ada anggaran bulanan. Tetapkan batas pengeluaran agar lebih terkendali.</p>
            <?php else: ?>
                <div class="stack-sm">
                    <?php foreach ($topBudgets as $b): ?>
                        <?php
                        $w = min(100, max(0, (float) $b['percent']));
                        $fill = $b['status'] === 'exceeded' ? 'progress-fill--exceeded' : ($b['status'] === 'warning' ? 'progress-fill--warning' : '');
                        ?>
                        <div>
                            <div style="display: flex; justify-content: space-between; font-size: 0.85rem; margin-bottom: 4px;">
                                <span style="font-weight: 700;"><?= Format::e($b['category_name']) ?></span>
                                <span class="tabular text-muted"><?= Format::e((string) $b['percent']) ?>%</span>
                            </div>
                            <div class="progress-track">
                                <div class="progress-fill <?= Format::e($fill) ?>" style="width: <?= $w ?>%;"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <section class="card" data-animate="card">
            <div class="card-header">
                <h2>Target Tabungan</h2>
                <a class="btn btn-ghost btn-sm" href="<?= Response::url('/goals') ?>">Kelola</a>
            </div>
            <?php if (empty($goals)): ?>
                <p class="text-muted" style="margin: 0;">Belum ada target tabungan aktif.</p>
            <?php else: ?>
                <div class="stack-sm">
                    <?php foreach ($goals as $g): ?>
                        <?php
                        $pct = (int) $g['target_amount'] > 0 ? min(100, round(((int) $g['current_amount'] / (int) $g['target_amount']) * 100, 1)) : 0;
                        ?>
                        <div>
                            <div style="display: flex; justify-content: space-between; font-size: 0.85rem; margin-bottom: 4px;">
                                <span style="font-weight: 700;"><?= Format::e($g['name']) ?></span>
                                <span class="tabular text-muted"><?= Format::rupiah((int) $g['current_amount']) ?> / <?= Format::rupiah((int) $g['target_amount']) ?></span>
                            </div>
                            <div class="progress-track">
                                <div class="progress-fill progress-fill--brand" style="width: <?= $pct ?>%;"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>
</div>
