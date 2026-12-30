<?php
use App\Core\Csrf;
use App\Core\Format;
use App\Core\Response;

$isEdit = $tx !== null;
$old = $old ?? [];
$val = static function (string $key, string $default = '') use ($tx, $old): string {
    if (array_key_exists($key, $old)) {
        return (string) $old[$key];
    }
    if ($tx !== null && array_key_exists($key, $tx)) {
        return (string) ($tx[$key] ?? '');
    }
    return $default;
};
$selectedType = $val('type', $defaultType ?? 'expense');
?>
<div class="page-header">
    <div>
        <h1><?= $isEdit ? 'Ubah Transaksi' : 'Catat Transaksi Baru' ?></h1>
        <p class="text-secondary" style="margin: 0;">Saldo rekening terkait akan otomatis dihitung ulang.</p>
    </div>
    <a class="btn btn-secondary" href="<?= Response::url('/transactions') ?>">Kembali</a>
</div>

<?php if (empty($accounts)): ?>
    <div class="empty-state">
        <h3>Anda belum memiliki rekening aktif</h3>
        <p>Tambahkan minimal satu rekening bank, e-wallet, atau tunai sebelum mencatat transaksi.</p>
        <a class="btn btn-primary" href="<?= Response::url('/accounts/create') ?>">Tambah Rekening</a>
    </div>
<?php else: ?>
    <section class="card" style="max-width: 640px;">
        <form method="post" action="<?= Response::url($isEdit ? '/transactions/' . $tx['id'] . '/update' : '/transactions') ?>" class="stack-md">
            <?= Csrf::field() ?>

            <div class="form-grid form-grid-2">
                <div class="field">
                    <label for="tx-type">Jenis Transaksi</label>
                    <select id="tx-type" class="select" name="type" data-tx-type-select required>
                        <option value="expense" <?= $selectedType === 'expense' ? 'selected' : '' ?>>Pengeluaran</option>
                        <option value="income" <?= $selectedType === 'income' ? 'selected' : '' ?>>Pemasukan</option>
                        <option value="transfer" <?= $selectedType === 'transfer' ? 'selected' : '' ?>>Transfer Antar Rekening</option>
                    </select>
                </div>

                <div class="field">
                    <label for="tx-date">Tanggal</label>
                    <input id="tx-date" class="input" type="date" name="transaction_date" required value="<?= Format::e($val('transaction_date', date('Y-m-d'))) ?>">
                </div>
            </div>

            <div class="field">
                <label for="tx-amount">Nominal</label>
                <div class="input-prefix-wrap">
                    <span class="input-prefix">Rp</span>
                    <input id="tx-amount" class="input tabular" type="text" inputmode="numeric" name="amount" data-currency-input required
                           placeholder="0" value="<?= Format::e($val('amount')) ?>">
                </div>
            </div>

            <div class="form-grid form-grid-2">
                <div class="field">
                    <label for="tx-account">Rekening Sumber / Utama</label>
                    <select id="tx-account" class="select" name="account_id" required>
                        <?php foreach ($accounts as $acc): ?>
                            <option value="<?= (int) $acc['id'] ?>" <?= (string) $acc['id'] === $val('account_id') ? 'selected' : '' ?>>
                                <?= Format::e($acc['name']) ?> (<?= Format::rupiah((int) $acc['current_balance']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field" data-tx-target-wrap style="<?= $selectedType === 'transfer' ? '' : 'display:none;' ?>">
                    <label for="tx-target">Rekening Tujuan</label>
                    <select id="tx-target" class="select" name="target_account_id">
                        <option value="">Pilih rekening tujuan</option>
                        <?php foreach ($accounts as $acc): ?>
                            <option value="<?= (int) $acc['id'] ?>" <?= (string) $acc['id'] === $val('target_account_id') ? 'selected' : '' ?>>
                                <?= Format::e($acc['name']) ?> (<?= Format::rupiah((int) $acc['current_balance']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field" data-tx-category-wrap style="<?= $selectedType === 'transfer' ? 'display:none;' : '' ?>">
                    <label for="tx-cat">Kategori</label>
                    <select id="tx-cat" class="select" name="category_id" data-tx-category-select>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= (int) $cat['id'] ?>"
                                    data-cat-type="<?= Format::e($cat['type']) ?>"
                                    <?= (string) $cat['id'] === $val('category_id') ? 'selected' : '' ?>>
                                <?= Format::e($cat['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="field">
                <label for="tx-note">Catatan (Opsional)</label>
                <input id="tx-note" class="input" type="text" name="note" maxlength="255"
                       placeholder="Contoh: Makan siang, Belanja bulanan, Gaji bulan ini" value="<?= Format::e($val('note')) ?>">
            </div>

            <div style="display: flex; gap: 10px; justify-content: flex-end;">
                <a class="btn btn-secondary" href="<?= Response::url('/transactions') ?>">Batal</a>
                <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Simpan Perubahan' : 'Simpan Transaksi' ?></button>
            </div>
        </form>
    </section>
<?php endif; ?>
