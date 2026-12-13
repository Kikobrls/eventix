<?php /** @var array $orders */ ?>
<div class="page-header">
    <div>
        <h3>Riwayat Transaksi Kasir</h3>
        <h6>Seluruh transaksi offline yang Anda proses</h6>
    </div>
    <div class="page-btn">
        <a class="btn btn-outline-secondary" href="<?= url('/cashier') ?>">Kembali ke Kasir</a>
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table mb-0">
                <thead><tr><th>Kode</th><th>Waktu</th><th>Pemesan</th><th>Event</th><th>Qty</th><th>Total</th><th>Status</th><th></th></tr></thead>
                <tbody>
                    <?php if ($orders === []): ?>
                        <tr><td colspan="8" class="text-center text-muted py-4">Belum ada transaksi.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($orders as $order): ?>
                        <tr>
                            <td class="etx-mono"><?= e($order['code']) ?></td>
                            <td class="small text-muted"><?= e(datetime_id($order['created_at'])) ?></td>
                            <td>
                                <span class="d-block"><?= e($order['customer_name']) ?></span>
                                <span class="small text-muted"><?= e($order['customer_email']) ?></span>
                            </td>
                            <td><?= e($order['event_title']) ?></td>
                            <td><?= (int) $order['total_qty'] ?></td>
                            <td><?= e(money($order['total'])) ?></td>
                            <td><?= status_badge($order['status']) ?></td>
                            <td><a class="btn btn-sm btn-outline-primary" href="<?= url('/cashier/orders/' . $order['id']) ?>">Struk</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
