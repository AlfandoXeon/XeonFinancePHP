<?php
use App\Core\Csrf;
use App\Core\Format;
use App\Core\Response;
?>
<div class="page-header">
    <div>
        <h1>Target & Utang</h1>
        <p class="text-secondary" style="margin: 0;">Catat kewajiban pembayaran dan piutang yang masih berjalan beserta riwayat cicilannya.</p>
    </div>
    <div class="tabs" role="tablist">
        <a class="tab-link" href="<?= Response::url('/goals') ?>">Target Tabungan</a>
        <a class="tab-link is-active" href="<?= Response::url('/debts') ?>">Utang & Piutang</a>
    </div>
</div>

<div class="grid-2" style="margin-bottom: 20px;">
    <div class="metric-box">
        <div class="metric-label">Sisa Utang Saya (Harus Dibayar)</div>
        <div class="metric-value tabular text-expense"><?= Format::rupiah($totalPayableLeft) ?></div>
    </div>
    <div class="metric-box">
        <div class="metric-label">Sisa Piutang (Akan Diterima)</div>
        <div class="metric-value tabular text-income"><?= Format::rupiah($totalReceivableLeft) ?></div>
    </div>
</div>

<div class="grid-asymmetric">
    <section class="stack-sm">
        <?php if (empty($debts)): ?>
            <div class="empty-state">
                <h3>Belum ada catatan utang atau piutang</h3>
                <p>Tambahkan catatan utang atau piutang di formulir sebelah kanan agar jatuh tempo dan pelunasan selalu terpantau.</p>
            </div>
        <?php else: ?>
            <?php foreach ($debts as $d): ?>
                <?php
                $principal = (int) $d['principal_amount'];
                $paid = (int) $d['paid_amount'];
                $remaining = max(0, $principal - $paid);
                $isPayable = $d['type'] === 'payable';
                $statusLabel = $d['status'] === 'settled' ? 'Lunas' : ($d['status'] === 'partial' ? 'Dicicil' : 'Belum Dibayar');
                $statusBadge = $d['status'] === 'settled' ? 'badge-income' : ($d['status'] === 'partial' ? 'badge-warning' : 'badge-expense');
                ?>
                <article class="card">
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 10px; margin-bottom: 8px;">
                        <div>
                            <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                                <h3 style="margin: 0;"><?= Format::e($d['person_name']) ?></h3>
                                <span class="badge <?= $isPayable ? 'badge-expense' : 'badge-income' ?>">
                                    <?= $isPayable ? 'Utang' : 'Piutang' ?>
                                </span>
                                <span class="badge <?= Format::e($statusBadge) ?>"><?= Format::e($statusLabel) ?></span>
                            </div>
                            <div class="text-muted" style="margin-top: 4px;">
                                Pokok <strong class="tabular"><?= Format::rupiah($principal) ?></strong>
                                &middot; Sisa <strong class="tabular"><?= Format::rupiah($remaining) ?></strong>
                                <?php if (!empty($d['due_date'])): ?>
                                    &middot; Jatuh tempo <?= Format::dateId($d['due_date']) ?>
                                <?php endif; ?>
                            </div>
                            <?php if (!empty($d['note'])): ?>
                                <p class="text-muted" style="margin: 4px 0 0;"><?= Format::e($d['note']) ?></p>
                            <?php endif; ?>
                        </div>

                        <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                            <?php if ($remaining > 0 && !empty($accounts)): ?>
                                <button type="button"
                                        class="btn btn-primary btn-sm"
                                        data-modal-open="modal-debt-pay"
                                        data-modal-action="<?= Response::url('/debts/' . $d['id'] . '/pay') ?>"
                                        data-fill-person="<?= Format::e($d['person_name']) ?>"
                                        data-fill-remaining="<?= Format::rupiah($remaining) ?>">
                                    <?= $isPayable ? 'Bayar' : 'Terima' ?>
                                </button>
                            <?php endif; ?>
                            <?php if ($paid === 0): ?>
                                <form method="post" action="<?= Response::url('/debts/' . $d['id'] . '/delete') ?>" data-confirm="Hapus catatan ini?">
                                    <?= Csrf::field() ?>
                                    <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php if (!empty($d['payments'])): ?>
                        <div style="margin-top: 12px; padding-top: 10px; border-top: 1px solid var(--border);">
                            <div class="text-muted" style="font-weight: 700; margin-bottom: 6px;">Riwayat Pembayaran</div>
                            <div class="stack-sm">
                                <?php foreach ($d['payments'] as $p): ?>
                                    <div style="display: flex; justify-content: space-between; align-items: center; gap: 8px; font-size: 0.85rem;">
                                        <div>
                                            <span class="tabular"><?= Format::dateId($p['transaction_date']) ?></span>
                                            &middot; <?= Format::e($p['account_name']) ?>
                                            &middot; <strong class="tabular"><?= Format::rupiah((int) $p['amount']) ?></strong>
                                        </div>
                                        <form method="post" action="<?= Response::url('/debts/' . $d['id'] . '/payments/' . $p['id'] . '/cancel') ?>" data-confirm="Batalkan pembayaran ini dan kembalikan saldo rekening?">
                                            <?= Csrf::field() ?>
                                            <button type="submit" class="btn btn-ghost btn-sm">Batalkan</button>
                                        </form>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>

    <aside class="card">
        <div class="card-header">
            <h2>Tambah Catatan Baru</h2>
        </div>
        <form method="post" action="<?= Response::url('/debts') ?>" class="stack-md">
            <?= Csrf::field() ?>
            <div class="field">
                <label for="d-type">Jenis</label>
                <select id="d-type" class="select" name="type">
                    <option value="payable">Utang Saya (Saya meminjam)</option>
                    <option value="receivable">Piutang (Orang meminjam ke saya)</option>
                </select>
            </div>
            <div class="field">
                <label for="d-person">Nama Pihak / Lembaga</label>
                <input id="d-person" class="input" type="text" name="person_name" required maxlength="100" placeholder="Contoh: Raka, Koperasi">
            </div>
            <div class="field">
                <label for="d-amount">Nominal Pokok</label>
                <div class="input-prefix-wrap">
                    <span class="input-prefix">Rp</span>
                    <input id="d-amount" class="input tabular" type="text" inputmode="numeric" name="principal_amount" data-currency-input required placeholder="500.000">
                </div>
            </div>
            <div class="field">
                <label for="d-due">Jatuh Tempo (Opsional)</label>
                <input id="d-due" class="input" type="date" name="due_date">
            </div>
            <div class="field">
                <label for="d-note">Catatan (Opsional)</label>
                <input id="d-note" class="input" type="text" name="note" maxlength="255" placeholder="Keterangan singkat">
            </div>
            <button type="submit" class="btn btn-primary btn-block">Simpan Catatan</button>
        </form>
    </aside>
</div>

<!-- Modal Pembayaran Utang/Piutang -->
<div id="modal-debt-pay" class="modal-backdrop" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="modal-dp-title">
    <div class="modal-dialog">
        <div class="modal-header">
            <div>
                <h2 id="modal-dp-title" style="margin: 0;">Catat Pembayaran</h2>
                <p class="text-muted" style="margin: 2px 0 0;">
                    <span data-modal-field="person"></span> (Sisa: <strong class="tabular" data-modal-field="remaining"></strong>)
                </p>
            </div>
            <button type="button" class="btn btn-ghost btn-sm" data-modal-close aria-label="Tutup dialog"><?= icon('close', 18) ?></button>
        </div>
        <form method="post" action="" class="stack-md">
            <?= Csrf::field() ?>
            <div class="field">
                <label for="dp-acc">Rekening Terkait</label>
                <select id="dp-acc" class="select" name="account_id" required>
                    <?php foreach ($accounts as $acc): ?>
                        <option value="<?= (int) $acc['id'] ?>"><?= Format::e($acc['name']) ?> (<?= Format::rupiah((int) $acc['current_balance']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="dp-amount">Nominal Pembayaran</label>
                <div class="input-prefix-wrap">
                    <span class="input-prefix">Rp</span>
                    <input id="dp-amount" class="input tabular" type="text" inputmode="numeric" name="amount" data-currency-input required>
                </div>
            </div>
            <div class="field">
                <label for="dp-date">Tanggal</label>
                <input id="dp-date" class="input" type="date" name="transaction_date" required value="<?= date('Y-m-d') ?>">
            </div>
            <div class="field">
                <label for="dp-note">Catatan (Opsional)</label>
                <input id="dp-note" class="input" type="text" name="note" maxlength="255">
            </div>
            <div style="display: flex; justify-content: flex-end; gap: 10px;">
                <button type="button" class="btn btn-secondary" data-modal-close>Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Pembayaran</button>
            </div>
        </form>
    </div>
</div>
