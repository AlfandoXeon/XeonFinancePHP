<?php
use App\Core\Csrf;
use App\Core\Format;
use App\Core\Response;

$old = $old ?? [];
?>
<div class="stack-md">
    <div>
        <h1 style="margin-bottom: 6px;">Masuk ke Akun Anda</h1>
        <p class="text-secondary" style="margin: 0;">Lanjutkan pencatatan keuangan harian Anda.</p>
    </div>

    <form method="post" action="<?= Response::url('/login') ?>" class="stack-md">
        <?= Csrf::field() ?>

        <div class="field">
            <label for="login-email">Email</label>
            <input id="login-email" class="input" type="email" name="email" required autocomplete="email"
                   placeholder="nama@email.com" value="<?= Format::e((string) ($old['email'] ?? '')) ?>">
        </div>

        <div class="field">
            <label for="login-password">Kata Sandi</label>
            <input id="login-password" class="input" type="password" name="password" required autocomplete="current-password"
                   placeholder="Masukkan kata sandi">
        </div>

        <button type="submit" class="btn btn-primary btn-block">Masuk</button>
    </form>

    <p class="text-muted" style="text-align: center; margin: 0;">
        Belum punya akun?
        <a href="<?= Response::url('/register') ?>" style="color: var(--ink-primary); font-weight: 700; text-decoration: underline;">Buat akun baru</a>
    </p>
</div>
