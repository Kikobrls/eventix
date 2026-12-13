<?php
/** @var array $customers */
/** @var string $search */
?>
<div class="page-header">
    <div>
        <h3>Data Pelanggan</h3>
        <h6>Rekap pembeli berdasarkan email yang digunakan saat pemesanan</h6>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <form method="get" action="<?= url('/admin/customers') ?>" class="filters mb-3">
            <div class="form-group">
                <label class="small">Cari pelanggan</label>
                <input type="search" name="q" value="<?= e($search) ?>" class="form-control" placeholder="Nama / email / telepon">
            </div>
            <button class="btn btn-primary" type="submit">Cari</button>
            <a class="btn btn-outline-secondary" href="<?= url('/admin/customers') ?>">Reset</a>
        </form>

        <div class="table-responsive">
            <table class="table">
                <thead><tr><th>Pelanggan</th><th>Kontak</th><th>Pesanan</th><th>Total Belanja</th><th>Pesanan Terakhir</th></tr></thead>
                <tbody>
                    <?php if ($customers === []): ?>
                        <tr><td colspan="5" class="text-center text-muted py-4">Belum ada pelanggan.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($customers as $customer): ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center">
                                    <span class="etx-initial-avatar mr-2"><?= e(initials($customer['customer_name'])) ?></span>
                                    <span class="font-weight-bold"><?= e($customer['customer_name']) ?></span>
                                </div>
                            </td>
                            <td>
                                <span class="d-block small"><?= e($customer['customer_email']) ?></span>
                                <span class="small text-muted"><?= e($customer['customer_phone']) ?></span>
                            </td>
                            <td><?= (int) $customer['order_count'] ?></td>
                            <td><?= e(money($customer['total_spent'])) ?></td>
                            <td class="small text-muted"><?= e(datetime_id($customer['last_order_at'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
