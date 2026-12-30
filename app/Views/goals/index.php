<?php
use App\Core\Csrf;
use App\Core\Format;
use App\Core\Response;
?>
<div class="page-header">
    <div>
        <h1>Target & Utang</h1>
        <p class="text-secondary" style="margin: 0;">Sisihkan dana untuk tujuan spesifik tanpa kehilangan jejak saldo rekening.</p>
    </div>
    <div class="tabs" role="tablist">
        <a class="tab-link is-active" href="<?= Response::url('/goals') ?>">Target Tabungan</a>
        <a class="tab-link" href="<?= Response::url('/debts') ?>">Utang & Piutang</a>
    </div>
</div>

<div class="grid-asymmetric">
    <section class="stack-md">
        <div class="card">
            <div class="metric-label">Total Dana Tersimpan di Target Tabungan</div>
            <div class="metric-value tabular"><?= Format::rupiah($totalSaved) ?></div>
            <div class="metric-sub">Sudah termasuk dalam perhitungan Total Kekayaan di Ringkasan.</div>
        </div>

        <?php if (empty($goals)): ?>
            <div class="empty-state">
                <h3>Belum ada target tabungan</h3>
                <p>Buat target seperti Dana Darurat, Laptop Baru, atau Liburan lalu setor dana secara bertahap dari rekening aktif Anda.</p>
            </div>
        <?php else: ?>
            <div class="stack-sm">
                <?php foreach ($goals as $g): ?>
                    <?php
                    $target = (int) $g['target_amount'];
                    $current = (int) $g['current_amount'];
                    $pct = $target > 0 ? min(100, round(($current / $target) * 100, 1)) : 0;
                    ?>
                    <article class="card">
                        <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 10px; margin-bottom: 10px;">
                            <div>
                                <h3 style="margin: 0 0 4px;"><?= Format::e($g['name']) ?></h3>
                                <div class="text-muted">
                                    Terkumpul <strong class="tabular"><?= Format::rupiah($current) ?></strong> dari <span class="tabular"><?= Format::rupiah($target) ?></span>
                                    <?php if (!empty($g['target_date'])): ?>
                                        &middot; Tenggat <?= Format::dateId($g['target_date']) ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <span class="badge <?= $g['status'] === 'completed' ? 'badge-income' : 'badge-warning' ?>">
                                <?= $g['status'] === 'completed' ? 'Tercapai' : ($pct . '%') ?>
                            </span>
                        </div>

                        <div class="progress-track" style="margin-bottom: 12px;">
                            <div class="progress-fill <?= $g['status'] === 'completed' ? '' : 'progress-fill--brand' ?>" style="width: <?= $pct ?>%;"></div>
                        </div>

                        <div style="display: flex; flex-wrap: wrap; gap: 8px;">
                            <?php if (!empty($accounts)): ?>
                                <button type="button"
                                        class="btn btn-primary btn-sm"
                                        data-modal-open="modal-goal-deposit"
                                        data-modal-action="<?= Response::url('/goals/' . $g['id'] . '/contribute') ?>"
                                        data-fill-name="<?= Format::e($g['name']) ?>">
                                    Setor Dana
                                </button>
                                <?php if ($current > 0): ?>
                                    <button type="button"
                                            class="btn btn-secondary btn-sm"
                                            data-modal-open="modal-goal-withdraw"
                                            data-modal-action="<?= Response::url('/goals/' . $g['id'] . '/withdraw') ?>"
                                            data-fill-name="<?= Format::e($g['name']) ?>"
                                            data-fill-available="<?= Format::rupiah($current) ?>">
                                        Tarik / Cairkan
                                    </button>
                                <?php endif; ?>
                            <?php endif; ?>

                            <?php if ($current === 0): ?>
                                <form method="post" action="<?= Response::url('/goals/' . $g['id'] . '/delete') ?>" data-confirm="Hapus target tabungan ini?">
                                    <?= Csrf::field() ?>
                                    <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <aside class="card">
        <div class="card-header">
            <h2>Buat Target Baru</h2>
        </div>
        <form method="post" action="<?= Response::url('/goals') ?>" class="stack-md">
            <?= Csrf::field() ?>
            <div class="field">
                <label for="g-name">Nama Target</label>
                <input id="g-name" class="input" type="text" name="name" required maxlength="100" placeholder="Contoh: Dana Darurat, Laptop Kerja">
            </div>
            <div class="field">
                <label for="g-target">Nominal Target</label>
                <div class="input-prefix-wrap">
                    <span class="input-prefix">Rp</span>
                    <input id="g-target" class="input tabular" type="text" inputmode="numeric" name="target_amount" data-currency-input required placeholder="5.000.000">
                </div>
            </div>
            <div class="field">
                <label for="g-date">Tanggal Tenggat (Opsional)</label>
                <input id="g-date" class="input" type="date" name="target_date">
            </div>
            <button type="submit" class="btn btn-primary btn-block">Simpan Target</button>
        </form>
    </aside>
</div>

<!-- Modal Setor Target -->
<div id="modal-goal-deposit" class="modal-backdrop" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="modal-dep-title">
    <div class="modal-dialog">
        <div class="modal-header">
            <div>
                <h2 id="modal-dep-title" style="margin: 0;">Setor ke Target</h2>
                <p class="text-muted" style="margin: 2px 0 0;" data-modal-field="name"></p>
            </div>
            <button type="button" class="btn btn-ghost btn-sm" data-modal-close aria-label="Tutup dialog"><?= icon('close', 18) ?></button>
        </div>
        <form method="post" action="" class="stack-md">
            <?= Csrf::field() ?>
            <div class="field">
                <label for="gd-acc">Ambil dari Rekening</label>
                <select id="gd-acc" class="select" name="account_id" required>
                    <?php foreach ($accounts as $acc): ?>
                        <option value="<?= (int) $acc['id'] ?>"><?= Format::e($acc['name']) ?> (<?= Format::rupiah((int) $acc['current_balance']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="gd-amount">Nominal Setoran</label>
                <div class="input-prefix-wrap">
                    <span class="input-prefix">Rp</span>
                    <input id="gd-amount" class="input tabular" type="text" inputmode="numeric" name="amount" data-currency-input required>
                </div>
            </div>
            <div class="field">
                <label for="gd-date">Tanggal</label>
                <input id="gd-date" class="input" type="date" name="transaction_date" required value="<?= date('Y-m-d') ?>">
            </div>
            <div class="field">
                <label for="gd-note">Catatan (Opsional)</label>
                <input id="gd-note" class="input" type="text" name="note" maxlength="255">
            </div>
            <div style="display: flex; justify-content: flex-end; gap: 10px;">
                <button type="button" class="btn btn-secondary" data-modal-close>Batal</button>
                <button type="submit" class="btn btn-primary">Setor Sekarang</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Tarik Target -->
<div id="modal-goal-withdraw" class="modal-backdrop" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="modal-wd-title">
    <div class="modal-dialog">
        <div class="modal-header">
            <div>
                <h2 id="modal-wd-title" style="margin: 0;">Cairkan Dana Target</h2>
                <p class="text-muted" style="margin: 2px 0 0;">
                    <span data-modal-field="name"></span> (Tersedia: <strong class="tabular" data-modal-field="available"></strong>)
                </p>
            </div>
            <button type="button" class="btn btn-ghost btn-sm" data-modal-close aria-label="Tutup dialog"><?= icon('close', 18) ?></button>
        </div>
        <form method="post" action="" class="stack-md">
            <?= Csrf::field() ?>
            <div class="field">
                <label for="gw-acc">Pindahkan ke Rekening</label>
                <select id="gw-acc" class="select" name="account_id" required>
                    <?php foreach ($accounts as $acc): ?>
                        <option value="<?= (int) $acc['id'] ?>"><?= Format::e($acc['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="gw-amount">Nominal Pencairan</label>
                <div class="input-prefix-wrap">
                    <span class="input-prefix">Rp</span>
                    <input id="gw-amount" class="input tabular" type="text" inputmode="numeric" name="amount" data-currency-input required>
                </div>
            </div>
            <div class="field">
                <label for="gw-date">Tanggal</label>
                <input id="gw-date" class="input" type="date" name="transaction_date" required value="<?= date('Y-m-d') ?>">
            </div>
            <div class="field">
                <label for="gw-note">Catatan (Opsional)</label>
                <input id="gw-note" class="input" type="text" name="note" maxlength="255">
            </div>
            <div style="display: flex; justify-content: flex-end; gap: 10px;">
                <button type="button" class="btn btn-secondary" data-modal-close>Batal</button>
                <button type="submit" class="btn btn-dark">Cairkan ke Rekening</button>
            </div>
        </form>
    </div>
</div>
