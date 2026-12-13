<?php
/** @var string $from */
/** @var string $to */
/** @var array $rows */
/** @var array $summary */
?>
<div class="page-header">
    <div>
        <h3>Laporan Penjualan</h3>
        <h6>Rekap pendapatan harian berdasarkan tanggal pembayaran</h6>
    </div>
    <div class="page-btn">
        <a class="btn btn-outline-secondary" href="<?= url('/admin/reports/export?' . http_build_query(['type' => 'sales', 'from' => $from, 'to' => $to])) ?>">Ekspor CSV</a>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <form method="get" action="<?= url('/admin/reports/sales') ?>" class="filters">
            <div class="form-group">
                <label class="small">Dari</label>
                <input class="form-control" type="date" name="from" value="<?= e($from) ?>">
            </div>
            <div class="form-group">
                <label class="small">Sampai</label>
                <input class="form-control" type="date" name="to" value="<?= e($to) ?>">
            </div>
            <button class="btn btn-primary" type="submit">Tampilkan</button>
            <a class="btn btn-outline-secondary" href="<?= url('/admin/reports/events') ?>">Laporan Event</a>
            <a class="btn btn-outline-secondary" href="<?= url('/admin/reports/payments') ?>">Laporan Pembayaran</a>
            <a class="btn btn-outline-secondary" href="<?= url('/admin/reports/checkins') ?>">Laporan Check-in</a>
        </form>
    </div>
</div>

<div class="row">
    <div class="col-md-4">
        <div class="etx-summary-card">
            <div class="label">Total Pendapatan (keseluruhan)</div>
            <div class="value"><?= e(money($summary['revenue'])) ?></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="etx-summary-card">
            <div class="label">Tiket Terjual</div>
            <div class="value"><?= number_format((int) $summary['tickets_sold'], 0, ',', '.') ?></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="etx-summary-card">
            <div class="label">Total Pesanan</div>
            <div class="value"><?= number_format((int) $summary['orders'], 0, ',', '.') ?></div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">Rincian <?= e(date_id($from)) ?> s/d <?= e(date_id($to)) ?></div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table mb-0">
                <thead><tr><th>Tanggal</th><th>Jumlah Pesanan</th><th>Tiket</th><th>Pendapatan</th></tr></thead>
                <tbody>
                    <?php if ($rows === []): ?>
                        <tr><td colspan="4" class="text-center text-muted py-4">Tidak ada penjualan lunas pada periode ini.</td></tr>
                    <?php endif; ?>
                    <?php $total = 0.0; ?>
                    <?php foreach ($rows as $row): ?>
                        <?php $total += (float) $row['revenue']; ?>
                        <tr>
                            <td><?= e(date_id($row['day'])) ?></td>
                            <td><?= (int) $row['order_count'] ?></td>
                            <td><?= (int) $row['ticket_qty'] ?></td>
                            <td><?= e(money($row['revenue'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <?php if ($rows !== []): ?>
                    <tfoot>
                        <tr class="font-weight-bold">
                            <td colspan="3" class="text-right">Total periode</td>
                            <td><?= e(money($total)) ?></td>
                        </tr>
                    </tfoot>
                <?php endif; ?>
            </table>
        </div>
    </div>
</div>
