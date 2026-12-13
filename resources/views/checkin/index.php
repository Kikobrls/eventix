<?php
/** @var array $events */
/** @var int $todayCount */
/** @var array $recent */
?>
<div class="page-header">
    <div>
        <h3>Dashboard Check-in</h3>
        <h6>Validasi tiket QR di pintu masuk event</h6>
    </div>
    <div class="page-btn">
        <a class="btn btn-added" href="<?= url('/checkin/scanner') ?>">Buka Scanner</a>
    </div>
</div>

<div class="row">
    <div class="col-md-4">
        <div class="etx-summary-card">
            <div class="label">Check-in Valid Hari Ini</div>
            <div class="value"><?= number_format($todayCount, 0, ',', '.') ?></div>
        </div>
    </div>
    <div class="col-md-8">
        <div class="etx-summary-card">
            <div class="label">Event Aktif</div>
            <div class="value"><?= count($events) ?></div>
            <div class="small text-muted">Pilih event pada halaman scanner agar tiket event lain tertolak.</div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>Aktivitas Check-in Terakhir</span>
        <a class="small" href="<?= url('/checkin/history') ?>">Riwayat lengkap</a>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table mb-0">
                <thead><tr><th>Waktu</th><th>Tiket</th><th>Pemegang</th><th>Event</th><th>Petugas</th><th>Hasil</th></tr></thead>
                <tbody>
                    <?php if ($recent === []): ?>
                        <tr><td colspan="6" class="text-center text-muted py-4">Belum ada aktivitas check-in.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($recent as $log): ?>
                        <tr>
                            <td class="small text-muted"><?= e(datetime_id($log['checked_at'])) ?></td>
                            <td class="etx-mono"><?= e($log['ticket_code'] ?: '-') ?></td>
                            <td><?= e($log['attendee_name'] ?: '-') ?></td>
                            <td><?= e($log['event_title'] ?: '-') ?></td>
                            <td><?= e($log['officer_name']) ?></td>
                            <td><?= status_badge($log['result']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
