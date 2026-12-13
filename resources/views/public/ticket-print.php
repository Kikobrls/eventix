<?php
/** @var \App\Models\Order $order */
/** @var array $tickets */
use App\Repositories\SettingRepository;

$settings = $settings ?? new SettingRepository();
$appName = $settings->get('app_name', 'EventTix');
$logo = $settings->get('logo', 'assets/img/eventtix-logo.svg');
$logoUrl = preg_match('#^https?://#i', (string) $logo) ? $logo : base_url($logo);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Cetak Tiket <?= e($order->code) ?></title>
    <link rel="stylesheet" href="<?= asset('css/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/eventtix.css') ?>">
    <style>
        @media print {
            .d-print-none { display: none !important; }
            .etx-eticket { page-break-after: always; break-after: page; }
            body { background: #fff !important; }
        }
    </style>
</head>
<body class="etx-public etx-ticket-page">
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3 d-print-none">
        <div>
            <span class="small text-muted">Kode Pesanan</span>
            <strong><?= e($order->code) ?></strong>
        </div>
        <button class="btn etx-btn-primary" type="button" onclick="window.print()">Cetak / Simpan PDF</button>
    </div>

    <?php foreach ($tickets as $ticket): ?>
        <div class="etx-eticket">
            <div class="etx-eticket-main">
                <div class="etx-eticket-head">
                    <img src="<?= e($logoUrl) ?>" alt="<?= e($appName) ?>">
                    <span class="etx-eticket-tag">E-TICKET</span>
                </div>
                <h2><?= e($ticket['event_title']) ?></h2>
                <p class="etx-eticket-sub">
                    <?= e(datetime_id($ticket['start_date'])) ?>
                    &middot; <?= e($ticket['venue_name'] ?: '-') ?>
                    <?= $ticket['city'] ? ', ' . e($ticket['city']) : '' ?>
                </p>
                <div class="etx-eticket-grid">
                    <div><span class="label">Nama</span><span class="value"><?= e($ticket['attendee_name']) ?></span></div>
                    <div><span class="label">Jenis Tiket</span><span class="value"><?= e($ticket['type_name']) ?></span></div>
                    <div><span class="label">Kode Tiket</span><span class="value"><?= e($ticket['code']) ?></span></div>
                    <div><span class="label">Kode Pesanan</span><span class="value"><?= e($order->code) ?></span></div>
                    <div><span class="label">Status</span><span class="value"><?= e(status_label($ticket['status'])) ?></span></div>
                    <div><span class="label">Diterbitkan</span><span class="value"><?= e(datetime_id($ticket['issued_at'])) ?></span></div>
                </div>
                <p class="etx-eticket-note">Tunjukkan QR code ini kepada petugas di pintu masuk. Satu tiket hanya berlaku untuk satu kali check-in.</p>
            </div>
            <div class="etx-eticket-stub">
                <img src="<?= url('/ticket/' . $order->code . '/' . $ticket['id'] . '/qr.png') ?>" alt="QR <?= e($ticket['code']) ?>" width="190" height="190">
                <span class="etx-eticket-code"><?= e($ticket['code']) ?></span>
                <span class="small text-muted"><?= e($ticket['type_name']) ?></span>
            </div>
        </div>
    <?php endforeach; ?>
</div>
</body>
</html>
