<?php
use App\Core\Csrf;
use App\Core\Format;
use App\Core\Response;
?>
<div class="page-header">
    <div>
        <h1>Profil & Kategori</h1>
        <p class="text-secondary" style="margin: 0;">Kelola data akun pribadi, kata sandi, dan daftar kategori transaksi Anda.</p>
    </div>
</div>

<div class="grid-2" style="margin-bottom: 24px;">
    <section class="card">
        <div class="card-header">
            <h2>Informasi Profil</h2>
        </div>
        <form method="post" action="<?= Response::url('/profile/update') ?>" class="stack-md">
            <?= Csrf::field() ?>
            <div class="field">
                <label for="prof-name">Nama Lengkap</label>
                <input id="prof-name" class="input" type="text" name="name" required value="<?= Format::e((string) ($currentUser['name'] ?? '')) ?>">
            </div>
            <div class="field">
                <label for="prof-email">Email</label>
                <input id="prof-email" class="input" type="email" name="email" required value="<?= Format::e((string) ($currentUser['email'] ?? '')) ?>">
            </div>
            <div>
                <button type="submit" class="btn btn-primary">Simpan Profil</button>
            </div>
        </form>
    </section>

    <section class="card">
        <div class="card-header">
            <h2>Ubah Kata Sandi</h2>
        </div>
        <form method="post" action="<?= Response::url('/profile/password') ?>" class="stack-md">
            <?= Csrf::field() ?>
            <div class="field">
                <label for="pw-cur">Kata Sandi Saat Ini</label>
                <input id="pw-cur" class="input" type="password" name="current_password" required>
            </div>
            <div class="field">
                <label for="pw-new">Kata Sandi Baru</label>
                <input id="pw-new" class="input" type="password" name="new_password" required minlength="8">
            </div>
            <div class="field">
                <label for="pw-conf">Konfirmasi Kata Sandi Baru</label>
                <input id="pw-conf" class="input" type="password" name="new_password_confirm" required minlength="8">
            </div>
            <div>
                <button type="submit" class="btn btn-dark">Perbarui Kata Sandi</button>
            </div>
        </form>
    </section>
</div>

<section class="card">
    <div class="card-header">
        <div>
            <h2>Kategori Transaksi</h2>
            <p class="text-muted" style="margin: 2px 0 0;">Kategori bawaan tetap dipertahankan agar laporan dan modul target/utang tetap konsisten.</p>
        </div>
    </div>

    <form method="post" action="<?= Response::url('/categories') ?>" class="form-grid form-grid-2" style="margin-bottom: 20px; align-items: end;">
        <?= Csrf::field() ?>
        <div class="field">
            <label for="cat-name">Tambah Kategori Kustom</label>
            <input id="cat-name" class="input" type="text" name="name" required maxlength="60" placeholder="Contoh: Kopi, Skincare, Proyek Sampingan">
        </div>
        <div style="display: flex; gap: 10px; align-items: end;">
            <div class="field" style="flex: 1;">
                <label for="cat-type">Jenis</label>
                <select id="cat-type" class="select" name="type">
                    <option value="expense">Pengeluaran</option>
                    <option value="income">Pemasukan</option>
                </select>
            </div>
            <button type="submit" class="btn btn-primary">Tambah</button>
        </div>
    </form>

    <div class="grid-2">
        <div>
            <h3 style="margin-bottom: 10px;">Kategori Pengeluaran</h3>
            <div class="stack-sm">
                <?php foreach ($expenseCategories as $cat): ?>
                    <div style="display: flex; align-items: center; justify-content: space-between; padding: 10px 12px; border: 1px solid var(--border); border-radius: var(--radius-sm);">
                        <span><?= Format::e($cat['name']) ?></span>
                        <?php if ((int) $cat['is_default'] === 1): ?>
                            <span class="badge badge-neutral">Bawaan</span>
                        <?php else: ?>
                            <form method="post" action="<?= Response::url('/categories/' . $cat['id'] . '/delete') ?>" data-confirm="Hapus kategori ini?">
                                <?= Csrf::field() ?>
                                <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div>
            <h3 style="margin-bottom: 10px;">Kategori Pemasukan</h3>
            <div class="stack-sm">
                <?php foreach ($incomeCategories as $cat): ?>
                    <div style="display: flex; align-items: center; justify-content: space-between; padding: 10px 12px; border: 1px solid var(--border); border-radius: var(--radius-sm);">
                        <span><?= Format::e($cat['name']) ?></span>
                        <?php if ((int) $cat['is_default'] === 1): ?>
                            <span class="badge badge-neutral">Bawaan</span>
                        <?php else: ?>
                            <form method="post" action="<?= Response::url('/categories/' . $cat['id'] . '/delete') ?>" data-confirm="Hapus kategori ini?">
                                <?= Csrf::field() ?>
                                <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>
