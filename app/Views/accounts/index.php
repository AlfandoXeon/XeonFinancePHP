<?php
use App\Core\Csrf;
use App\Core\Format;
use App\Core\Response;
?>
<div class="page-header">
    <div>
        <h1>Rekening & Dompet</h1>
        <p class="text-secondary" style="margin: 0;">Satukan seluruh rekening bank, e-wallet, dan uang tunai Anda di sini.</p>
    </div>
    <div class="page-header-actions">
        <a class="btn btn-secondary" href="<?= Response::url('/transactions/create?type=transfer') ?>">
            <?= icon('arrows', 18) ?>
            <span>Transfer</span>
        </a>
        <a class="btn btn-primary" href="<?= Response::url('/accounts/create') ?>">
            <?= icon('plus', 18) ?>
            <span>Tambah Rekening</span>
        </a>
    </div>
</div>

<section class="hero-balance" style="margin-bottom: 22px;">
    <div>
        <div class="hero-balance-label">Total Saldo Rekening Aktif (<?= count($activeAccounts) ?> rekening)</div>
        <div class="hero-balance-amount tabular"><?= Format::rupiah($totalActive) ?></div>
    </div>
</section>

<?php if (empty($activeAccounts)): ?>
    <div class="empty-state" data-animate="card">
        <img class="empty-visual" src="<?= Response::asset('images/wallet-empty.png') ?>" alt="Ilustrasi dompet kartu XeonFinance" width="112" height="112">
        <h3>Belum ada rekening aktif</h3>
        <p>Tambahkan rekening bank, e-wallet, atau dompet tunai pertama Anda beserta saldo awalnya agar bisa mulai mencatat transaksi.</p>
        <a class="btn btn-primary" href="<?= Response::url('/accounts/create') ?>">Tambah Rekening Pertama</a>
    </div>
<?php else: ?>
    <div class="account-strip" style="margin-bottom: 28px;">
        <?php foreach ($activeAccounts as $acc): ?>
            <?php
            $accent = in_array($acc['accent_color'], ['yellow', 'charcoal', 'emerald', 'cobalt', 'terracotta'], true)
                ? $acc['accent_color']
                : 'yellow';
            $typeLabel = $types[$acc['type']] ?? $acc['type'];
            $isDark = $accent === 'charcoal';
            ?>
            <article class="account-card account-card--<?= Format::e($accent) ?>" data-animate="card">
                <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 8px;">
                    <div>
                        <div style="font-weight: 800; font-size: 1rem;"><?= Format::e($acc['name']) ?></div>
                        <div class="account-meta">
                            <?= Format::e($typeLabel) ?>
                            <?php if (!empty($acc['institution'])): ?>
                                &middot; <?= Format::e($acc['institution']) ?>
                            <?php endif; ?>
                            <?php if (!empty($acc['account_number_last4'])): ?>
                                &middot; ****<?= Format::e($acc['account_number_last4']) ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div>
                    <div class="account-balance tabular"><?= Format::rupiah((int) $acc['current_balance']) ?></div>
                </div>

                <div style="display: flex; flex-wrap: wrap; gap: 6px;">
                    <button type="button"
                            class="btn btn-sm <?= $isDark ? 'btn-primary' : 'btn-secondary' ?>"
                            data-modal-open="modal-adjust"
                            data-modal-action="<?= Response::url('/accounts/' . $acc['id'] . '/adjust') ?>"
                            data-fill-name="<?= Format::e($acc['name']) ?>"
                            data-fill-current="<?= Format::rupiah((int) $acc['current_balance']) ?>"
                            data-fill-target="<?= number_format((int) $acc['current_balance'], 0, ',', '.') ?>">
                        Sesuaikan Saldo
                    </button>
                    <a class="btn btn-sm <?= $isDark ? 'btn-secondary' : 'btn-ghost' ?>"
                       href="<?= Response::url('/accounts/' . $acc['id'] . '/edit') ?>">Ubah</a>
                    <?php if ((int) $acc['current_balance'] === 0): ?>
                        <form method="post" action="<?= Response::url('/accounts/' . $acc['id'] . '/archive') ?>" data-confirm="Arsipkan rekening ini?">
                            <?= Csrf::field() ?>
                            <button type="submit" class="btn btn-sm btn-danger">Arsipkan</button>
                        </form>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php if (!empty($archivedAccounts)): ?>
    <section class="card">
        <div class="card-header">
            <h2>Rekening Diarsipkan</h2>
        </div>
        <div class="stack-sm">
            <?php foreach ($archivedAccounts as $acc): ?>
                <div style="display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 10px 12px; border: 1px solid var(--border); border-radius: var(--radius-sm);">
                    <div>
                        <div style="font-weight: 700;"><?= Format::e($acc['name']) ?></div>
                        <div class="text-muted"><?= Format::e($types[$acc['type']] ?? $acc['type']) ?> &middot; Saldo Rp0</div>
                    </div>
                    <form method="post" action="<?= Response::url('/accounts/' . $acc['id'] . '/restore') ?>">
                        <?= Csrf::field() ?>
                        <button type="submit" class="btn btn-secondary btn-sm">Aktifkan Kembali</button>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>

<div id="modal-adjust" class="modal-backdrop" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="modal-adjust-title">
    <div class="modal-dialog">
        <div class="modal-header">
            <div>
                <h2 id="modal-adjust-title" style="margin: 0;">Sesuaikan Saldo</h2>
                <p class="text-muted" style="margin: 2px 0 0;">
                    <span data-modal-field="name"></span> (Saat ini: <strong class="tabular" data-modal-field="current"></strong>)
                </p>
            </div>
            <button type="button" class="btn btn-ghost btn-sm" data-modal-close aria-label="Tutup dialog">
                <?= icon('close', 18) ?>
            </button>
        </div>

        <form method="post" action="" class="stack-md">
            <?= Csrf::field() ?>
            <div class="field">
                <label for="adj-target">Saldo Aktual Saat Ini</label>
                <div class="input-prefix-wrap">
                    <span class="input-prefix">Rp</span>
                    <input id="adj-target" class="input tabular" type="text" inputmode="numeric" name="target_balance" data-currency-input data-modal-field="target" required>
                </div>
                <span class="field-hint">Selisih akan otomatis dicatat sebagai transaksi penyesuaian.</span>
            </div>
            <div class="field">
                <label for="adj-note">Catatan Penyesuaian</label>
                <input id="adj-note" class="input" type="text" name="note" maxlength="255" placeholder="Contoh: Koreksi biaya admin bank">
            </div>
            <div style="display: flex; justify-content: flex-end; gap: 10px;">
                <button type="button" class="btn btn-secondary" data-modal-close>Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Penyesuaian</button>
            </div>
        </form>
    </div>
</div>
