<?php
use App\Core\Csrf;
use App\Core\Format;
use App\Core\Response;
?>
<div class="page-header">
    <div>
        <h1>Anggaran Bulanan</h1>
        <p class="text-secondary" style="margin: 0;">Periode <?= Format::e(Format::monthId($month)) ?></p>
    </div>
    <form method="get" action="<?= Response::url('/budgets') ?>" style="display: flex; gap: 8px; align-items: center;">
        <label for="budget-month" class="sr-only">Pilih Bulan</label>
        <input id="budget-month" class="input" type="month" name="month" value="<?= Format::e($month) ?>" style="width: auto;">
        <button type="submit" class="btn btn-secondary">Tampilkan</button>
    </form>
</div>

<div class="grid-asymmetric">
    <section class="stack-md">
        <?php if (empty($budgets)): ?>
            <div class="empty-state">
                <h3>Belum ada anggaran di <?= Format::e(Format::monthId($month)) ?></h3>
                <p>Tetapkan batas pengeluaran per kategori agar Anda mendapat peringatan sebelum belanja bulanan melebihi rencana.</p>
            </div>
        <?php else: ?>
            <div class="card">
                <div style="display: flex; justify-content: space-between; flex-wrap: wrap; gap: 12px;">
                    <div>
                        <div class="metric-label">Total Terpakai</div>
                        <div class="metric-value tabular"><?= Format::rupiah($totalSpent) ?></div>
                    </div>
                    <div style="text-align: right;">
                        <div class="metric-label">Total Batas Anggaran</div>
                        <div class="metric-value tabular"><?= Format::rupiah($totalLimit) ?></div>
                    </div>
                </div>
            </div>

            <div class="stack-sm">
                <?php foreach ($budgets as $b): ?>
                    <?php
                    $barWidth = min(100, max(0, (float) $b['percent']));
                    $fillClass = $b['status'] === 'exceeded'
                        ? 'progress-fill--exceeded'
                        : ($b['status'] === 'warning' ? 'progress-fill--warning' : '');
                    $badgeClass = $b['status'] === 'exceeded'
                        ? 'badge-expense'
                        : ($b['status'] === 'warning' ? 'badge-warning' : 'badge-income');
                    $statusText = $b['status'] === 'exceeded'
                        ? 'Melebihi batas'
                        : ($b['status'] === 'warning' ? 'Mendekati batas' : 'Aman');
                    ?>
                    <article class="card">
                        <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 10px; margin-bottom: 10px;">
                            <div>
                                <h3 style="margin: 0 0 4px;"><?= Format::e($b['category_name']) ?></h3>
                                <div class="text-muted tabular">
                                    Terpakai <strong><?= Format::rupiah((int) $b['spent_amount']) ?></strong> dari <?= Format::rupiah((int) $b['limit_amount']) ?>
                                </div>
                            </div>
                            <div style="display: flex; align-items: center; gap: 8px;">
                                <span class="badge <?= Format::e($badgeClass) ?>"><?= Format::e($statusText) ?> (<?= Format::e((string) $b['percent']) ?>%)</span>
                                <form method="post" action="<?= Response::url('/budgets/' . $b['id'] . '/delete') ?>" data-confirm="Hapus anggaran kategori ini?">
                                    <?= Csrf::field() ?>
                                    <input type="hidden" name="month" value="<?= Format::e($month) ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                                </form>
                            </div>
                        </div>

                        <div class="progress-track" aria-label="Progres anggaran <?= Format::e($b['category_name']) ?>">
                            <div class="progress-fill <?= Format::e($fillClass) ?>" style="width: <?= $barWidth ?>%;"></div>
                        </div>

                        <div class="text-muted tabular" style="margin-top: 8px;">
                            <?php if ((int) $b['remaining_amount'] >= 0): ?>
                                Sisa anggaran: <strong><?= Format::rupiah((int) $b['remaining_amount']) ?></strong>
                            <?php else: ?>
                                <span class="text-expense">Melampaui batas sebesar <strong><?= Format::rupiah(abs((int) $b['remaining_amount'])) ?></strong></span>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <aside class="card">
        <div class="card-header">
            <h2>Atur Anggaran Kategori</h2>
        </div>
        <form method="post" action="<?= Response::url('/budgets') ?>" class="stack-md">
            <?= Csrf::field() ?>
            <input type="hidden" name="month" value="<?= Format::e($month) ?>">

            <div class="field">
                <label for="b-cat">Kategori Pengeluaran</label>
                <select id="b-cat" class="select" name="category_id" required>
                    <?php foreach ($expenseCategories as $cat): ?>
                        <option value="<?= (int) $cat['id'] ?>"><?= Format::e($cat['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="field">
                <label for="b-limit">Batas Maksimal Bulan Ini</label>
                <div class="input-prefix-wrap">
                    <span class="input-prefix">Rp</span>
                    <input id="b-limit" class="input tabular" type="text" inputmode="numeric" name="limit_amount" data-currency-input required placeholder="500.000">
                </div>
                <span class="field-hint">Jika kategori sudah punya anggaran di bulan ini, batasnya akan diperbarui.</span>
            </div>

            <button type="submit" class="btn btn-primary btn-block">Simpan Anggaran</button>
        </form>
    </aside>
</div>
