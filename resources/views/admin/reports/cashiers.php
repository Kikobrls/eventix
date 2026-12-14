<?php
/** @var string $from */
/** @var string $to */
/** @var array $cashiers */
/** @var array|null $selected */
/** @var array $orders */
$totalRevenue = array_sum(array_map(static fn ($row) => (float) $row['revenue'], $cashiers));
$totalOrders = array_sum(array_map(static fn ($row) => (int) $row['order_count'], $cashiers));
?>
<div class="page-header">
    <div>
        <h3>Laporan per Kasir</h3>
        <h6>Transaksi penjualan offline berdasarkan kasir</h6>
    </div>
    <?php $exportType = 'cashiers'; include __DIR__ . '/_export.php'; ?>
</div>

<div class="card">
    <div class="card-body">
        <form method="get" action="<?= url('/admin/reports/cashiers') ?>" class="filters">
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
            <div class="label">Total Pendapatan Kasir</div>
            <div class="value"><?= e(money($totalRevenue)) ?></div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="etx-summary-card">
            <div class="label">Total Transaksi</div>
            <div class="value"><?= number_format($totalOrders, 0, ',', '.') ?></div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">Rekap <?= e(date_id($from)) ?> s/d <?= e(date_id($to)) ?></div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table mb-0">
                <thead><tr><th>Kasir</th><th>Pesanan</th><th>Tiket</th><th>Rata-rata</th><th>Pendapatan</th><th>Aksi</th></tr></thead>
                <tbody>
                    <?php if ($cashiers === []): ?>
                        <tr><td colspan="6" class="text-center text-muted py-4">Belum ada transaksi kasir pada periode ini.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($cashiers as $row): ?>
                        <tr>
                            <td class="font-weight-bold"><?= e($row['name']) ?></td>
                            <td><?= (int) $row['order_count'] ?></td>
                            <td><?= (int) $row['ticket_qty'] ?></td>
                            <td><?= e(money($row['average_order'])) ?></td>
                            <td><?= e(money($row['revenue'])) ?></td>
                            <td>
                                <a class="btn btn-sm btn-outline-secondary" href="<?= url('/admin/reports/cashiers?' . http_build_query(['from' => $from, 'to' => $to, 'user_id' => (int) $row['id']])) ?>">Lihat Transaksi</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php if ($selected): ?>
    <div class="card">
        <div class="card-header">Transaksi <?= e($selected['name']) ?></div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table mb-0">
                    <thead><tr><th>Kode</th><th>Pelanggan</th><th>Tiket</th><th>Total</th><th>Dibayar</th></tr></thead>
                    <tbody>
                        <?php if ($orders === []): ?>
                            <tr><td colspan="5" class="text-center text-muted py-4">Tidak ada transaksi.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($orders as $order): ?>
                            <tr>
                                <td><a class="etx-mono" href="<?= url('/admin/orders/' . (int) $order['id']) ?>"><?= e($order['code']) ?></a></td>
                                <td><?= e($order['customer_name']) ?></td>
                                <td><?= (int) $order['ticket_qty'] ?></td>
                                <td><?= e(money($order['total'])) ?></td>
                                <td class="small text-muted"><?= e(datetime_id($order['paid_at'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php endif; ?>
