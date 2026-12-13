<?php
/** @var array $logs */
/** @var array $events */
/** @var int|null $selectedEventId */
?>
<div class="page-header">
    <div>
        <h3>Riwayat Check-in</h3>
        <h6>Seluruh hasil pemindaian tiket, termasuk duplikat dan tidak valid</h6>
    </div>
    <div class="page-btn">
        <a class="btn btn-outline-secondary" href="<?= url('/checkin') ?>">Dashboard</a>
        <a class="btn btn-added" href="<?= url('/checkin/scanner') ?>">Scanner</a>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <form method="get" action="<?= url('/checkin/history') ?>" class="filters">
            <div class="form-group">
                <label class="small">Event</label>
                <select name="event_id" class="form-control">
                    <option value="">Semua event</option>
                    <?php foreach ($events as $event): ?>
                        <option value="<?= (int) $event['id'] ?>" <?= (string) $selectedEventId === (string) $event['id'] ? 'selected' : '' ?>><?= e($event['title']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button class="btn btn-primary" type="submit">Filter</button>
            <a class="btn btn-outline-secondary" href="<?= url('/checkin/history') ?>">Reset</a>
            <a class="btn btn-outline-secondary" href="<?= url('/admin/reports/checkins') ?>">Laporan Rekap</a>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table mb-0">
                <thead><tr><th>Waktu</th><th>Tiket</th><th>Pemegang</th><th>Event</th><th>Petugas</th><th>Hasil</th><th>Catatan</th></tr></thead>
                <tbody>
                    <?php if ($logs === []): ?>
                        <tr><td colspan="7" class="text-center text-muted py-4">Belum ada riwayat check-in.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($logs as $log): ?>
                        <tr>
                            <td class="small text-muted"><?= e(datetime_id($log['checked_at'])) ?></td>
                            <td class="etx-mono"><?= e($log['ticket_code'] ?: '-') ?></td>
                            <td><?= e($log['attendee_name'] ?: '-') ?></td>
                            <td><?= e($log['event_title'] ?: '-') ?></td>
                            <td><?= e($log['officer_name']) ?></td>
                            <td><?= status_badge($log['result']) ?></td>
                            <td class="small text-muted"><?= e($log['notes'] ?: '-') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
