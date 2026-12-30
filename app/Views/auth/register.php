<?php
use App\Core\Csrf;
use App\Core\Format;
use App\Core\Response;

$old = $old ?? [];
?>
<div class="stack-md">
    <div>
        <h1 style="margin-bottom: 6px;">Buat Akun Pribadi</h1>
        <p class="text-secondary" style="margin: 0;">Setiap akun memiliki ruang rekening dan catatan yang terpisah.</p>
    </div>

    <form method="post" action="<?= Response::url('/register') ?>" class="stack-md">
        <?= Csrf::field() ?>

        <div class="field">
            <label for="reg-name">Nama Lengkap</label>
            <input id="reg-name" class="input" type="text" name="name" required autocomplete="name"
                   placeholder="Nama lengkap Anda" value="<?= Format::e((string) ($old['name'] ?? '')) ?>">
        </div>

        <div class="field">
            <label for="reg-email">Email</label>
            <input id="reg-email" class="input" type="email" name="email" required autocomplete="email"
                   placeholder="nama@email.com" value="<?= Format::e((string) ($old['email'] ?? '')) ?>">
        </div>

        <div class="field">
            <label for="reg-password">Kata Sandi</label>
            <input id="reg-password" class="input" type="password" name="password" required minlength="8" autocomplete="new-password"
                   placeholder="Minimal 8 karakter">
        </div>

        <div class="field">
            <label for="reg-confirm">Konfirmasi Kata Sandi</label>
            <input id="reg-confirm" class="input" type="password" name="password_confirm" required minlength="8" autocomplete="new-password"
                   placeholder="Ulangi kata sandi">
        </div>

        <button type="submit" class="btn btn-primary btn-block">Buat Akun</button>
    </form>

    <p class="text-muted" style="text-align: center; margin: 0;">
        Sudah punya akun?
        <a href="<?= Response::url('/login') ?>" style="color: var(--ink-primary); font-weight: 700; text-decoration: underline;">Masuk di sini</a>
    </p>
</div>
