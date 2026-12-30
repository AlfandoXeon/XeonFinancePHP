<?php
use App\Core\Csrf;
use App\Core\Format;
use App\Core\Response;

$items = $result['items'];
$queryBase = array_filter($filters, static fn (string $v): bool => $v !== '');
$typeLabels = [
    'income' => ['label' => 'Pemasukan', 'badge' => 'badge-income'],
    'expense' => ['label' => 'Pengeluaran', 'badge' => 'badge-expense'],
    'transfer' => ['label' => 'Transfer', 'badge' => 'badge-transfer'],
    'adjustment' => ['label' => 'Penyesuaian', 'badge' => 'badge-neutral'],
];
?>
<div class="page-header">
    <div>
        <h1>Riwayat Transaksi</h1>
        <p class="text-secondary" style="margin: 0;">Total <?= (int) $result['total'] ?> catatan ditemukan.</p>
    </div>
    <div class="page-header-actions">
        <a class="btn btn-secondary" href="<?= Response::url('/reports/export-csv?' . http_build_query($queryBase)) ?>">
            <?= icon('download', 18) ?>
            <span>Unduh CSV</span>
        </a>
        <a class="btn btn-primary" href="<?= Response::url('/transactions/create') ?>">
            <?= icon('plus', 18) ?>
            <span>Catat Transaksi</span>
        </a>
    </div>
</div>

<form method="get" action="<?= Response::url('/transactions') ?>" class="filter-bar">
    <div class="field">
        <label for="f-q">Cari Catatan</label>
        <input id="f-q" class="input" type="search" name="q" placeholder="Contoh: Kopi, Gaji, Listrik" value="<?= Format::e($filters['q']) ?>">
    </div>
    <div class="field">
        <label for="f-type">Jenis</label>
        <select id="f-type" class="select" name="type">
            <option value="">Semua Jenis</option>
            <option value="expense" <?= $filters['type'] === 'expense' ? 'selected' : '' ?>>Pengeluaran</option>
            <option value="income" <?= $filters['type'] === 'income' ? 'selected' : '' ?>>Pemasukan</option>
            <option value="transfer" <?= $filters['type'] === 'transfer' ? 'selected' : '' ?>>Transfer</option>
            <option value="adjustment" <?= $filters['type'] === 'adjustment' ? 'selected' : '' ?>>Penyesuaian</option>
        </select>
    </div>
    <div class="field">
        <label for="f-acc">Rekening</label>
        <select id="f-acc" class="select" name="account_id">
            <option value="">Semua Rekening</option>
            <?php foreach ($accounts as $acc): ?>
                <option value="<?= (int) $acc['id'] ?>" <?= (string) $acc['id'] === $filters['account_id'] ? 'selected' : '' ?>>
                    <?= Format::e($acc['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="field">
        <label for="f-from">Dari Tanggal</label>
        <input id="f-from" class="input" type="date" name="date_from" value="<?= Format::e($filters['date_from']) ?>">
    </div>
    <div class="field">
        <label for="f-to">Sampai Tanggal</label>
        <input id="f-to" class="input" type="date" name="date_to" value="<?= Format::e($filters['date_to']) ?>">
    </div>
    <div style="display: flex; gap: 6px;">
        <button type="submit" class="btn btn-dark">Filter</button>
        <?php if ($hasActiveFilter): ?>
            <a class="btn btn-secondary" href="<?= Response::url('/transactions') ?>">Reset</a>
        <?php endif; ?>
    </div>
</form>

<?php if (empty($items)): ?>
    <div class="empty-state">
        <?php if ($hasActiveFilter): ?>
            <h3>Tidak ada transaksi yang cocok dengan filter</h3>
            <p>Ubah rentang tanggal, rekening, atau kata kunci pencarian Anda untuk melihat catatan lainnya.</p>
            <a class="btn btn-secondary" href="<?= Response::url('/transactions') ?>">Hapus Semua Filter</a>
        <?php else: ?>
            <img class="empty-visual" src="<?= Response::asset('images/wallet-empty.png') ?>" alt="Ilustrasi dompet kartu XeonFinance" width="104" height="104" style="width:104px;height:104px;">
            <h3>Belum ada catatan transaksi</h3>
            <p>Mulai catat pemasukan, belanja harian, atau transfer antar rekening agar arus kas Anda tercatat rapi.</p>
            <a class="btn btn-primary" href="<?= Response::url('/transactions/create') ?>">Catat Transaksi Pertama</a>
        <?php endif; ?>
    </div>
<?php else: ?>
    <section class="card" style="padding: 0; overflow: hidden;">
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Keterangan & Kategori</th>
                        <th>Rekening</th>
                        <th>Jenis</th>
                        <th class="col-right">Nominal</th>
                        <th class="col-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $tx): ?>
                        <?php
                        $meta = $typeLabels[$tx['type']] ?? ['label' => $tx['type'], 'badge' => 'badge-neutral'];
                        $amount = (int) $tx['amount'];
                        $amountClass = 'tabular';
                        $displayAmount = Format::rupiah($amount);
                        if ($tx['type'] === 'income') {
                            $amountClass .= ' text-income';
                            $displayAmount = '+' . Format::rupiah($amount);
                        } elseif ($tx['type'] === 'expense') {
                            $amountClass .= ' text-expense';
                            $displayAmount = '-' . Format::rupiah($amount);
                        } elseif ($tx['type'] === 'transfer') {
                            $amountClass .= ' text-transfer';
                        } elseif ($tx['type'] === 'adjustment') {
                            $displayAmount = Format::rupiah($amount, true);
                        }
                        $canEdit = $tx['reference_type'] === 'manual' && $tx['type'] !== 'adjustment';
                        ?>
                        <tr>
                            <td class="tabular" style="white-space: nowrap;"><?= Format::dateId($tx['transaction_date']) ?></td>
                            <td>
                                <div style="font-weight: 700;">
                                    <?= Format::e($tx['note'] ?: ($tx['category_name'] ?: $meta['label'])) ?>
                                </div>
                                <div class="text-muted">
                                    <?php if (!empty($tx['category_name'])): ?>
                                        <?= Format::e($tx['category_name']) ?>
                                    <?php elseif ($tx['type'] === 'transfer'): ?>
                                        Transfer antar rekening
                                    <?php else: ?>
                                        Penyesuaian saldo
                                    <?php endif; ?>
                                    <?php if ($tx['reference_type'] === 'goal'): ?>
                                        &middot; Target Tabungan
                                    <?php elseif ($tx['reference_type'] === 'debt'): ?>
                                        &middot; Utang/Piutang
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <?= Format::e($tx['account_name']) ?>
                                <?php if (!empty($tx['target_account_name'])): ?>
                                    <span class="text-muted">ke</span> <?= Format::e($tx['target_account_name']) ?>
                                <?php endif; ?>
                            </td>
                            <td><span class="badge <?= Format::e($meta['badge']) ?>"><?= Format::e($meta['label']) ?></span></td>
                            <td class="col-right <?= Format::e($amountClass) ?>" style="font-weight: 800; white-space: nowrap;"><?= Format::e($displayAmount) ?></td>
                            <td class="col-right" style="white-space: nowrap;">
                                <?php if ($canEdit): ?>
                                    <a class="btn btn-ghost btn-sm" href="<?= Response::url('/transactions/' . $tx['id'] . '/edit') ?>">Ubah</a>
                                    <form method="post" action="<?= Response::url('/transactions/' . $tx['id'] . '/delete') ?>" style="display: inline;" data-confirm="Hapus transaksi ini dan kembalikan saldo rekening?">
                                        <?= Csrf::field() ?>
                                        <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                                    </form>
                                <?php else: ?>
                                    <span class="text-muted">Otomatis</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <?php if ($result['pages'] > 1): ?>
        <div class="pagination">
            <span class="text-muted">Halaman <?= (int) $result['page'] ?> dari <?= (int) $result['pages'] ?></span>
            <div style="display: flex; gap: 8px;">
                <?php if ($result['page'] > 1): ?>
                    <a class="btn btn-secondary btn-sm" href="<?= Response::url('/transactions?' . http_build_query(array_merge($queryBase, ['page' => $result['page'] - 1]))) ?>">Sebelumnya</a>
                <?php endif; ?>
                <?php if ($result['page'] < $result['pages']): ?>
                    <a class="btn btn-secondary btn-sm" href="<?= Response::url('/transactions?' . http_build_query(array_merge($queryBase, ['page' => $result['page'] + 1]))) ?>">Berikutnya</a>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
<?php endif; ?>
