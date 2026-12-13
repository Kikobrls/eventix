<?php
/** @var string $from */
/** @var string $to */
/** @var array $rows */
/** @var array $cashiers */
?>
<div class="page-header">
    <div>
        <h3>Laporan Pembayaran</h3>
        <h6>Rekap transaksi berdasarkan metode dan status, serta penjualan per kasir</h6>
    </div>
    <div class="page-btn">
        <a class="btn btn-outline-secondary" href="<?= url('/admin/reports/export?' . http_build_query(['type' => 'payments', 'from' => $from, 'to' => $to])) ?>">Ekspor CSV</a>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <form method="get" action="<?= url('/admin/reports/payments') ?>" class="filters">
            <div class="form-group">
                <label class="small">Dari</label>
                <input class="form-control" type="date" name="from" value="<?= e($from) ?>">
            </div>
            <div class="form-group">
                <label class="small">Sampai</label>
                <input class="form-control" type="date" name="to" value="<?= e($to) ?>">
            </div>
            <button class="btn btn-primary" type="submit">Tampilkan</button>
            <a class="btn btn-outline-secondary" href="<?= url('/admin/reports/sales') ?>">Laporan Penjualan</a>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header">Rekap Metode & Status</div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table mb-0">
                <thead><tr><th>Metode</th><th>Status</th><th>Jumlah Transaksi</th><th>Nominal</th></tr></thead>
                <tbody>
                    <?php if ($rows === []): ?>
                        <tr><td colspan="4" class="text-center text-muted py-4">Belum ada data pembayaran.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <td><?= $row['method'] === 'gateway' ? 'Gateway' : 'Transfer Manual' ?></td>
                            <td><?= status_badge($row['status']) ?></td>
                            <td><?= (int) $row['payment_count'] ?></td>
                            <td><?= e(money($row['amount'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">Penjualan per Kasir (Kanal Offline)</div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table mb-0">
                <thead><tr><th>Kasir</th><th>Jumlah Transaksi</th><th>Pendapatan</th></tr></thead>
                <tbody>
                    <?php if ($cashiers === []): ?>
                        <tr><td colspan="3" class="text-center text-muted py-4">Belum ada transaksi kasir pada periode ini.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($cashiers as $row): ?>
                        <tr>
                            <td><?= e($row['cashier_name']) ?></td>
                            <td><?= (int) $row['order_count'] ?></td>
                            <td><?= e(money($row['revenue'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
