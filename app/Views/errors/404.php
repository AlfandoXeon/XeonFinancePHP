<?php
use App\Core\Response;
?>
<div class="empty-state" style="margin-top: 24px;">
    <h1>404: Halaman Tidak Ditemukan</h1>
    <p>Alamat yang Anda buka tidak tersedia di XeonFinancePHP.</p>
    <a class="btn btn-primary" href="<?= Response::url('/') ?>">Kembali ke Ringkasan</a>
</div>
