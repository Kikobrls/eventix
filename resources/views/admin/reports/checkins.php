<?php
/** @var string $from */
/** @var string $to */
/** @var array $rows */
/** @var array $events */
?>
<div class="page-header">
    <div>
        <h3>Laporan Check-in</h3>
        <h6>Rekap validasi tiket di pintu masuk per event</h6>
    </div>
    <div class="page-btn">
        <?php $exportType = 'checkins'; include __DIR__ . '/_export.php'; ?>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <?php include __DIR__ . '/_tabs.php'; ?>
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table mb-0">
                <thead><tr><th>Event</th><th>Check-in Valid</th><th>Duplikat</th><th>Tidak Valid</th></tr></thead>
                <tbody>
                    <?php if ($rows === []): ?>
                        <tr><td colspan="4" class="text-center text-muted py-4">Belum ada aktivitas check-in.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <td class="font-weight-bold"><?= e($row['event_title']) ?></td>
                            <td><span class="badges bg-lightgreen"><?= (int) $row['valid_count'] ?></span></td>
                            <td><span class="badges bg-lightyellow"><?= (int) $row['duplicate_count'] ?></span></td>
                            <td><span class="badges bg-lightred"><?= (int) $row['invalid_count'] ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="mt-3">
    <a class="btn btn-outline-secondary" href="<?= url('/checkin/history') ?>">Riwayat Detail Check-in</a>
</div>
