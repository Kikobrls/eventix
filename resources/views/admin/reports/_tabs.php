<?php
/** @var string $from */
/** @var string $to */
$links = [
    'Penjualan' => '/admin/reports/sales',
    'Event' => '/admin/reports/events',
    'Pembayaran' => '/admin/reports/payments',
    'Kasir' => '/admin/reports/cashiers',
    'Jenis Tiket' => '/admin/reports/ticket-types',
    'Check-in' => '/admin/reports/checkins',
];
$current = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?? '';
?>
<div class="etx-report-tabs">
    <?php foreach ($links as $label => $path): ?>
        <?php $target = url($path); ?>
        <a class="btn btn-sm <?= str_contains($current, $path) ? 'btn-primary' : 'btn-outline-secondary' ?>"
           href="<?= e($target . (str_contains($path, 'checkins') ? '' : '?' . http_build_query(['from' => $from, 'to' => $to]))) ?>">
            <?= e($label) ?>
        </a>
    <?php endforeach; ?>
</div>
