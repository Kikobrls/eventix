<?php
/** @var \App\Models\Order $order */
/** @var array $ticket */
/** @var array $allTickets */
use App\Repositories\SettingRepository;

$settings = $settings ?? new SettingRepository();
$appName = $settings->get('app_name', 'EventTix');
$logo = $settings->get('logo', 'assets/img/eventtix-logo.svg');
$logoUrl = preg_match('#^https?://#i', (string) $logo) ? $logo : base_url($logo);
$eventDate = $ticket['start_date'] ?? null;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title><?= e($ticket['code']) ?> - E-Ticket</title>
    <link rel="shortcut icon" href="<?= asset('img/eventtix-favicon.svg') ?>">
    <link rel="stylesheet" href="<?= asset('css/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/eventtix.css') ?>">
</head>
<body class="etx-public etx-ticket-page">
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3 d-print-none">
        <a href="<?= url('/order/' . $order->code) ?>" class="small">&larr; Kembali ke pesanan</a>
        <div>
            <button class="btn etx-btn-outline btn-sm" type="button" onclick="window.print()">Cetak Tiket</button>
            <a class="btn etx-btn-outline btn-sm" href="<?= url('/ticket/' . $order->code . '/' . $ticket['id'] . '/pdf') ?>">Unduh PDF</a>
            <a class="btn etx-btn-primary btn-sm" href="<?= url('/ticket/' . $order->code . '/pdf') ?>">Unduh Semua PDF</a>
        </div>
    </div>

    <div class="etx-eticket">
        <div class="etx-eticket-main">
            <div class="etx-eticket-head">
                <img src="<?= e($logoUrl) ?>" alt="<?= e($appName) ?>">
                <span class="etx-eticket-tag">E-TICKET</span>
            </div>
            <h2><?= e($ticket['event_title']) ?></h2>
            <p class="etx-eticket-sub">
                <?= e($eventDate ? datetime_id($eventDate) : '-') ?>
                &middot; <?= e($ticket['venue_name'] ?: '-') ?>
                <?= $ticket['city'] ? ', ' . e($ticket['city']) : '' ?>
            </p>

            <div class="etx-eticket-grid">
                <div>
                    <span class="label">Nama Pemegang Tiket</span>
                    <span class="value"><?= e($ticket['attendee_name']) ?></span>
                </div>
                <div>
                    <span class="label">Jenis Tiket</span>
                    <span class="value"><?= e($ticket['type_name']) ?></span>
                </div>
                <div>
                    <span class="label">Kode Tiket</span>
                    <span class="value" style="letter-spacing:.06em;"><?= e($ticket['code']) ?></span>
                </div>
                <div>
                    <span class="label">Kode Pesanan</span>
                    <span class="value"><?= e($order->code) ?></span>
                </div>
                <div>
                    <span class="label">Status</span>
                    <span class="value"><?= e(status_label($ticket['status'])) ?></span>
                </div>
                <div>
                    <span class="label">Diterbitkan</span>
                    <span class="value"><?= e(datetime_id($ticket['issued_at'])) ?></span>
                </div>
            </div>

            <p class="etx-eticket-note">Tunjukkan QR code ini kepada petugas di pintu masuk. Satu tiket hanya berlaku untuk satu kali check-in.</p>
        </div>

        <div class="etx-eticket-stub">
            <img src="<?= url('/ticket/' . $order->code . '/' . $ticket['id'] . '/qr.png') ?>" alt="QR <?= e($ticket['code']) ?>" width="200" height="200">
            <span class="etx-eticket-code"><?= e($ticket['code']) ?></span>
            <span class="small text-muted"><?= e($ticket['type_name']) ?></span>
        </div>
    </div>

    <?php if (count($allTickets) > 1): ?>
        <div class="etx-card mt-4 d-print-none">
            <h6 class="font-weight-bold mb-2">Tiket Lain pada Pesanan Ini</h6>
            <ul class="list-unstyled mb-0 small">
                <?php foreach ($allTickets as $other): ?>
                    <li class="d-flex justify-content-between border-bottom py-2">
                        <span><?= e($other['type_name']) ?> &middot; <?= e($other['code']) ?> &middot; <?= e($other['attendee_name']) ?></span>
                        <a href="<?= url('/ticket/' . $order->code . '/' . $other['id']) ?>">Buka</a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>
</div>
</body>
</html>
