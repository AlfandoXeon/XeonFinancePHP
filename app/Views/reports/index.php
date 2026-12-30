<?php
use App\Core\Format;
use App\Core\Response;
?>
<div class="page-header">
    <div>
        <h1>Laporan Keuangan</h1>
        <p class="text-secondary" style="margin: 0;">Periode <?= Format::e(Format::monthId($month)) ?></p>
    </div>
    <div class="page-header-actions">
        <form method="get" action="<?= Response::url('/reports') ?>" class="no-print" style="display: flex; gap: 8px; align-items: center;">
            <label for="rep-month" class="sr-only">Pilih Bulan</label>
            <input id="rep-month" class="input" type="month" name="month" value="<?= Format::e($month) ?>" style="width: auto;">
            <button type="submit" class="btn btn-secondary">Tampilkan</button>
        </form>
        <a class="btn btn-secondary no-print" href="<?= Response::url('/reports/export-csv?month=' . urlencode($month)) ?>">
            <?= icon('download', 18) ?>
            <span>Unduh CSV</span>
        </a>
        <button type="button" class="btn btn-primary no-print" onclick="window.print()">
            <?= icon('print', 18) ?>
            <span>Cetak / PDF</span>
        </button>
    </div>
</div>

<section class="cashflow-strip" style="margin-bottom: 22px;">
    <div class="metric-box" data-animate="card">
        <div class="metric-label">Total Pemasukan</div>
        <div class="metric-value tabular text-income" data-countup="<?= (int) $summary['month_income'] ?>"><?= Format::rupiah((int) $summary['month_income']) ?></div>
    </div>
    <div class="metric-box" data-animate="card">
        <div class="metric-label">Total Pengeluaran</div>
        <div class="metric-value tabular text-expense" data-countup="<?= (int) $summary['month_expense'] ?>"><?= Format::rupiah((int) $summary['month_expense']) ?></div>
    </div>
    <div class="metric-box" data-animate="card">
        <div class="metric-label">Arus Kas Bersih</div>
        <?php $net = (int) $summary['month_net']; ?>
        <div class="metric-value tabular <?= $net >= 0 ? 'text-income' : 'text-expense' ?>" data-countup="<?= $net ?>" data-countup-sign="1">
            <?= Format::rupiah($net, true) ?>
        </div>
    </div>
</section>

<div class="grid-asymmetric">
    <section class="card" data-animate="card">
        <div class="card-header">
            <div>
                <h2>Tren Pemasukan vs Pengeluaran (6 Bulan Terakhir)</h2>
                <p class="text-muted" style="margin: 2px 0 0;">Hanya menghitung pemasukan dan pengeluaran aktual, tanpa transfer internal.</p>
            </div>
        </div>
        <div class="chart-legend">
            <span><span class="legend-dot" style="background: #15803D;"></span>Pemasukan</span>
            <span><span class="legend-dot" style="background: #B91C1C;"></span>Pengeluaran</span>
            <span><span class="legend-dot" style="background: #141413;"></span>Selisih Bersih</span>
        </div>
        <div class="chart-wrap" data-six-month-chart data-series="<?= Format::e(json_encode($sixMonth, JSON_UNESCAPED_UNICODE)) ?>">
            <p class="text-muted">Memuat grafik arus kas...</p>
        </div>
    </section>

    <section class="card" data-animate="card">
        <div class="card-header">
            <h2>Pengeluaran per Kategori</h2>
        </div>

        <?php if (empty($byCategory)): ?>
            <div class="empty-state">
                <img class="empty-visual" src="<?= Response::asset('images/wallet-empty.png') ?>" alt="Ilustrasi dompet kartu XeonFinance" width="96" height="96" style="width:96px;height:96px;">
                <h3>Belum ada pengeluaran di bulan ini</h3>
                <p>Data distribusi kategori akan tampil otomatis setelah Anda mencatat pengeluaran pada <?= Format::e(Format::monthId($month)) ?>.</p>
            </div>
        <?php else: ?>
            <div data-category-doughnut data-compact="1" data-categories="<?= Format::e(json_encode($byCategory, JSON_UNESCAPED_UNICODE)) ?>" style="margin-bottom: 18px;"></div>

            <div class="stack-sm">
                <?php foreach ($byCategory as $row): ?>
                    <div>
                        <div style="display: flex; justify-content: space-between; font-size: 0.875rem; margin-bottom: 4px; gap: 8px;">
                            <span style="font-weight: 700;"><?= Format::e($row['category_name']) ?></span>
                            <span class="tabular">
                                <strong><?= Format::rupiah((int) $row['total']) ?></strong>
                                <span class="text-muted">(<?= Format::e((string) $row['percent']) ?>%)</span>
                            </span>
                        </div>
                        <div class="progress-track">
                            <div class="progress-fill progress-fill--brand" style="width: <?= min(100, (float) $row['percent']) ?>%;"></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>
