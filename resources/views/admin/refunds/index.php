<?php
/** @var array $refunds */
/** @var string $status */
$statuses = [
    '' => 'Semua status',
    'requested' => 'Diajukan',
    'approved' => 'Disetujui',
    'rejected' => 'Ditolak',
    'completed' => 'Selesai',
];
?>
<div class="page-header">
    <div>
        <h3>Refund Pesanan</h3>
        <h6>Riwayat pembatalan dan pengembalian dana pesanan lunas</h6>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <form method="get" action="<?= url('/admin/refunds') ?>" class="filters">
            <div class="form-group">
                <label class="small">Status</label>
                <select class="form-control" name="status">
                    <?php foreach ($statuses as $value => $label): ?>
                        <option value="<?= e($value) ?>" <?= $status === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button class="btn btn-primary" type="submit">Tampilkan</button>
            <a class="btn btn-outline-secondary" href="<?= url('/admin/orders') ?>">Daftar Pesanan</a>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header">Daftar Refund</div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table mb-0">
                <thead>
                    <tr>
                        <th>Pesanan</th>
                        <th class="d-none d-lg-table-cell">Pemesan</th>
                        <th>Nominal</th>
                        <th class="d-none d-lg-table-cell">Alasan</th>
                        <th>Status</th>
                        <th class="d-none d-lg-table-cell">Diproses</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($refunds === []): ?>
                        <tr><td colspan="7" class="text-center text-muted py-4">Belum ada data refund.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($refunds as $refund): ?>
                        <tr>
                            <td>
                                <a class="etx-mono" href="<?= url('/admin/orders/' . (int) $refund['order_id']) ?>"><?= e($refund['order_code']) ?></a>
                                <div class="small text-muted"><?= e(datetime_id($refund['created_at'])) ?></div>
                            </td>
                            <td class="d-none d-lg-table-cell"><?= e($refund['customer_name']) ?></td>
                            <td><?= e(money($refund['amount'])) ?></td>
                            <td class="d-none d-lg-table-cell small"><?= e($refund['reason']) ?></td>
                            <td><?= status_badge($refund['status']) ?></td>
                            <td class="d-none d-lg-table-cell small text-muted">
                                <?= e($refund['processed_by_name'] ?: '-') ?>
                                <?php if ($refund['processed_at']): ?>
                                    <div><?= e(datetime_id($refund['processed_at'])) ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="etx-row-actions">
                                    <?php if ($refund['status'] === 'requested'): ?>
                                        <form method="post" action="<?= url('/admin/refunds/' . (int) $refund['id'] . '/approve') ?>">
                                            <?= csrf_field() ?>
                                            <button class="btn btn-sm btn-outline-success" type="submit">Setujui</button>
                                        </form>
                                    <?php endif; ?>
                                    <?php if ($refund['status'] === 'approved'): ?>
                                        <form method="post" action="<?= url('/admin/refunds/' . (int) $refund['id'] . '/complete') ?>" onsubmit="return confirm('Selesaikan refund dan batalkan tiket pesanan ini?');">
                                            <?= csrf_field() ?>
                                            <button class="btn btn-sm btn-primary" type="submit">Selesaikan</button>
                                        </form>
                                    <?php endif; ?>
                                    <?php if (in_array($refund['status'], ['requested', 'approved'], true)): ?>
                                        <form method="post" action="<?= url('/admin/refunds/' . (int) $refund['id'] . '/reject') ?>" onsubmit="return confirm('Tolak pengajuan refund ini?');">
                                            <?= csrf_field() ?>
                                            <button class="btn btn-sm btn-outline-danger" type="submit">Tolak</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
