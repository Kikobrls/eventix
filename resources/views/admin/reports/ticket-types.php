<?php
/** @var string $from */
/** @var string $to */
/** @var array $rows */
$totalQty = array_sum(array_map(static fn ($row) => (int) $row['qty'], $rows));
$totalRevenue = array_sum(array_map(static fn ($row) => (float) $row['revenue'], $rows));
?>
<div class="page-header">
    <div>
        <h3>Laporan Jenis Tiket</h3>
        <h6>Penjualan per jenis tiket pada seluruh event</h6>
    </div>
    <?php $exportType = 'ticket-types'; include __DIR__ . '/_export.php'; ?>
</div>

<div class="card">
    <div class="card-body">
        <form method="get" action="<?= url('/admin/reports/ticket-types') ?>" class="filters">
            <div class="form-group">
                <label class="small">Dari</label>
                <input class="form-control" type="date" name="from" value="<?= e($from) ?>">
            </div>
            <div class="form-group">
                <label class="small">Sampai</label>
                <input class="form-control" type="date" name="to" value="<?= e($to) ?>">
            </div>
            <button class="btn btn-primary" type="submit">Tampilkan</button>
        </form>
        <?php include __DIR__ . '/_tabs.php'; ?>
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="etx-summary-card">
            <div class="label">Tiket Terjual</div>
            <div class="value"><?= number_format($totalQty, 0, ',', '.') ?></div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="etx-summary-card">
            <div class="label">Pendapatan</div>
            <div class="value"><?= e(money($totalRevenue)) ?></div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">Rincian <?= e(date_id($from)) ?> s/d <?= e(date_id($to)) ?></div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table mb-0">
                <thead><tr><th>Jenis Tiket</th><th>Event</th><th>Terjual</th><th>Pendapatan</th></tr></thead>
                <tbody>
                    <?php if ($rows === []): ?>
                        <tr><td colspan="4" class="text-center text-muted py-4">Belum ada penjualan pada periode ini.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <td class="font-weight-bold"><?= e($row['name']) ?></td>
                            <td><?= e($row['event_title']) ?></td>
                            <td><?= (int) $row['qty'] ?></td>
                            <td><?= e(money($row['revenue'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
