<?php
use App\Core\Csrf;
use App\Core\Format;
use App\Core\Response;

$isEdit = $account !== null;
$old = $old ?? [];
$val = static function (string $key, string $default = '') use ($account, $old): string {
    if (array_key_exists($key, $old)) {
        return (string) $old[$key];
    }
    if ($account !== null && array_key_exists($key, $account)) {
        return (string) ($account[$key] ?? '');
    }
    return $default;
};
?>
<div class="page-header">
    <div>
        <h1><?= $isEdit ? 'Ubah Rekening' : 'Tambah Rekening Baru' ?></h1>
        <p class="text-secondary" style="margin: 0;">Input data rekening bank, e-wallet, atau tunai secara manual.</p>
    </div>
    <a class="btn btn-secondary" href="<?= Response::url('/accounts') ?>">Kembali</a>
</div>

<section class="card" style="max-width: 640px;">
    <form method="post" action="<?= Response::url($isEdit ? '/accounts/' . $account['id'] . '/update' : '/accounts') ?>" class="stack-md">
        <?= Csrf::field() ?>

        <div class="form-grid form-grid-2">
            <div class="field">
                <label for="acc-name">Nama Rekening</label>
                <input id="acc-name" class="input" type="text" name="name" required maxlength="80"
                       placeholder="Contoh: BRI Utama, GoPay, Dompet" value="<?= Format::e($val('name')) ?>">
            </div>

            <div class="field">
                <label for="acc-type">Jenis Rekening</label>
                <select id="acc-type" class="select" name="type" required>
                    <?php foreach ($types as $k => $label): ?>
                        <option value="<?= Format::e($k) ?>" <?= $val('type', 'bank') === $k ? 'selected' : '' ?>>
                            <?= Format::e($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="form-grid form-grid-2">
            <div class="field">
                <label for="acc-inst">Nama Bank / Penyedia (Opsional)</label>
                <input id="acc-inst" class="input" type="text" name="institution" maxlength="80"
                       placeholder="Contoh: Bank BRI, BCA, DANA" value="<?= Format::e($val('institution')) ?>">
            </div>

            <div class="field">
                <label for="acc-last4">4 Digit Terakhir (Opsional)</label>
                <input id="acc-last4" class="input tabular" type="text" name="account_number_last4" maxlength="4" inputmode="numeric"
                       placeholder="Contoh: 4821" value="<?= Format::e($val('account_number_last4')) ?>">
            </div>
        </div>

        <?php if (!$isEdit): ?>
            <div class="field">
                <label for="acc-balance">Saldo Awal</label>
                <div class="input-prefix-wrap">
                    <span class="input-prefix">Rp</span>
                    <input id="acc-balance" class="input tabular" type="text" inputmode="numeric" name="initial_balance" data-currency-input required
                           placeholder="0" value="<?= Format::e($val('initial_balance', '0')) ?>">
                </div>
                <span class="field-hint">Saldo ini akan diperbarui otomatis setiap ada transaksi di rekening ini.</span>
            </div>
        <?php endif; ?>

        <div class="field">
            <label for="acc-accent">Warna Kartu Rekening</label>
            <select id="acc-accent" class="select" name="accent_color">
                <?php foreach ($accents as $k => $label): ?>
                    <option value="<?= Format::e($k) ?>" <?= $val('accent_color', 'yellow') === $k ? 'selected' : '' ?>>
                        <?= Format::e($label) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div style="display: flex; gap: 10px; justify-content: flex-end;">
            <a class="btn btn-secondary" href="<?= Response::url('/accounts') ?>">Batal</a>
            <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Simpan Perubahan' : 'Simpan Rekening' ?></button>
        </div>
    </form>
</section>
