<?php
use App\Core\Format;

if (!empty($flashes)): ?>
<div class="flash-stack" role="status" aria-live="polite">
    <?php foreach ($flashes as $flash): ?>
        <?php
        $type = in_array($flash['type'] ?? '', ['success', 'error', 'info'], true) ? $flash['type'] : 'info';
        ?>
        <div class="alert alert-<?= Format::e($type) ?>">
            <span><?= Format::e((string) ($flash['message'] ?? '')) ?></span>
        </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>
