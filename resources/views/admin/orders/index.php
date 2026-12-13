<?php
/** @var array $orders */
/** @var array $filters */
/** @var int $page */
/** @var int $pages */
/** @var int $total */
/** @var array $events */
$query = static function (int $targetPage) use ($filters): string {
    $params = array_filter([
        'q' => $filters['q'],
        'status' => $filters['status'],
        'event_id' => $filters['event_id'],
        'channel' => $filters['channel'],
        'page' => $targetPage > 1 ? $targetPage : null,
    ], static fn ($value) => $value !== null && $value !== '');
    return url('/admin/orders' . ($params ? '?' . http_build_query($params) : ''));
};
?>
<div class="page-header">
    <div>
        <h3>Manajemen Pesanan</h3>
        <h6><?= number_format($total, 0, ',', '.') ?> pesanan ditemukan</h6>
    </div>
    <a class="btn btn-outline-secondary" href="<?= url('/cashier') ?>">Penjualan Kasir</a>
</div>

<div class="card">
    <div class="card-body">
        <form method="get" action="<?= url('/admin/orders') ?>" class="filters mb-3">
            <div class="form-group">
                <label class="small">Cari</label>
                <input type="search" name="q" value="<?= e($filters['q']) ?>" class="form-control" placeholder="Kode / nama / email">
            </div>
            <div class="form-group">
                <label class="small">Status</label>
                <select name="status" class="form-control">
                    <option value="">Semua</option>
                    <?php foreach (['pending', 'awaiting_verification', 'paid', 'expired', 'cancelled', 'refunded'] as $status): ?>
                        <option value="<?= $status ?>" <?= $filters['status'] === $status ? 'selected' : '' ?>><?= e(status_label($status)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="small">Event</label>
                <select name="event_id" class="form-control">
                    <option value="">Semua</option>
                    <?php foreach ($events as $event): ?>
                        <option value="<?= (int) $event['id'] ?>" <?= (string) $filters['event_id'] === (string) $event['id'] ? 'selected' : '' ?>><?= e($event['title']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="small">Kanal</label>
                <select name="channel" class="form-control">
                    <option value="">Semua</option>
                    <option value="online" <?= $filters['channel'] === 'online' ? 'selected' : '' ?>>Online</option>
                    <option value="offline" <?= $filters['channel'] === 'offline' ? 'selected' : '' ?>>Kasir</option>
                </select>
            </div>
            <button class="btn btn-primary" type="submit">Filter</button>
            <a class="btn btn-outline-secondary" href="<?= url('/admin/orders') ?>">Reset</a>
        </form>

        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr><th>Kode</th><th>Pemesan</th><th>Event</th><th>Qty</th><th>Total</th><th class="d-none d-lg-table-cell">Kanal</th><th>Status</th><th class="d-none d-lg-table-cell">Waktu</th></tr>
                </thead>
                <tbody>
                    <?php if ($orders === []): ?>
                        <tr><td colspan="8" class="text-center text-muted py-4">Tidak ada pesanan.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($orders as $order): ?>
                        <tr>
                            <td><a class="etx-mono" href="<?= url('/admin/orders/' . $order['id']) ?>"><?= e($order['code']) ?></a></td>
                            <td>
                                <span class="font-weight-bold d-block"><?= e($order['customer_name']) ?></span>
                                <span class="small text-muted"><?= e($order['customer_email']) ?></span>
                            </td>
                            <td class="etx-cell-wrap"><?= e($order['event_title']) ?></td>
                            <td><?= (int) $order['total_qty'] ?></td>
                            <td><?= e(money($order['total'])) ?></td>
                            <td class="d-none d-lg-table-cell"><?= $order['channel'] === 'offline' ? 'Kasir' : 'Online' ?></td>
                            <td><?= status_badge($order['status']) ?></td>
                            <td class="d-none d-lg-table-cell small text-muted"><?= e(datetime_id($order['created_at'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ($pages > 1): ?>
            <nav class="mt-3">
                <ul class="pagination pagination-sm mb-0">
                    <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                        <a class="page-link" href="<?= e($query(max(1, $page - 1))) ?>">&laquo;</a>
                    </li>
                    <?php for ($p = max(1, $page - 2); $p <= min($pages, $page + 2); $p++): ?>
                        <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                            <a class="page-link" href="<?= e($query($p)) ?>"><?= $p ?></a>
                        </li>
                    <?php endfor; ?>
                    <li class="page-item <?= $page >= $pages ? 'disabled' : '' ?>">
                        <a class="page-link" href="<?= e($query(min($pages, $page + 1))) ?>">&raquo;</a>
                    </li>
                </ul>
            </nav>
        <?php endif; ?>
    </div>
</div>
