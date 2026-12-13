<?php
/** @var array $pending */
/** @var array $history */
use App\Repositories\PaymentRepository;

$proofRepository = new PaymentRepository();
?>
<div class="page-header">
    <div>
        <h3>Verifikasi Pembayaran</h3>
        <h6>Periksa bukti transfer manual sebelum menerbitkan e-ticket</h6>
    </div>
</div>

<div class="card">
    <div class="card-header">Menunggu Verifikasi (<?= count($pending) ?>)</div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table mb-0">
                <thead><tr><th>Pesanan</th><th>Pemesan</th><th>Nominal</th><th>Bukti</th><th>Waktu</th><th>Keputusan</th></tr></thead>
                <tbody>
                    <?php if ($pending === []): ?>
                        <tr><td colspan="6" class="text-center text-muted py-4">Tidak ada pembayaran menunggu verifikasi.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($pending as $payment): ?>
                        <?php $proofs = $proofRepository->proofs((int) $payment['id']); ?>
                        <tr>
                            <td>
                                <a class="etx-mono font-weight-bold" href="<?= url('/admin/orders/' . $payment['order_id']) ?>"><?= e($payment['order_code']) ?></a>
                                <div class="small text-muted"><?= e($payment['reference'] ?: '-') ?></div>
                            </td>
                            <td>
                                <span class="d-block"><?= e($payment['customer_name']) ?></span>
                                <span class="small text-muted"><?= e($payment['customer_email']) ?></span>
                            </td>
                            <td><?= e(money($payment['amount'])) ?></td>
                            <td>
                                <?php if ($proofs === []): ?>
                                    <span class="badges bg-lightgrey">Belum ada</span>
                                <?php else: ?>
                                    <?php foreach ($proofs as $proof): ?>
                                        <a class="btn btn-sm btn-outline-secondary mb-1" target="_blank" href="<?= url('/admin/proofs/' . $proof['id']) ?>">Lihat bukti</a>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </td>
                            <td class="small text-muted"><?= e(datetime_id($payment['updated_at'] ?? $payment['created_at'])) ?></td>
                            <td style="min-width:260px;">
                                <form method="post" action="<?= url('/admin/payments/' . $payment['id'] . '/verify') ?>">
                                    <?= csrf_field() ?>
                                    <textarea class="form-control form-control-sm mb-2" name="notes" rows="2" placeholder="Catatan (opsional)"></textarea>
                                    <div class="d-flex" style="gap:6px;">
                                        <button class="btn btn-sm btn-success" type="submit" name="decision" value="approve">Setujui</button>
                                        <button class="btn btn-sm btn-outline-danger" type="submit" name="decision" value="reject">Tolak</button>
                                    </div>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">Riwayat Pembayaran</div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table mb-0">
                <thead><tr><th>Pesanan</th><th>Pemesan</th><th>Metode</th><th>Nominal</th><th>Status</th><th>Waktu</th><th>Catatan</th></tr></thead>
                <tbody>
                    <?php if ($history === []): ?>
                        <tr><td colspan="7" class="text-center text-muted py-4">Belum ada riwayat pembayaran.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($history as $payment): ?>
                        <tr>
                            <td><a class="etx-mono" href="<?= url('/admin/orders/' . $payment['order_id']) ?>"><?= e($payment['order_code']) ?></a></td>
                            <td><?= e($payment['customer_name']) ?></td>
                            <td><?= $payment['method'] === 'gateway' ? 'Gateway' : 'Manual' ?></td>
                            <td><?= e(money($payment['amount'])) ?></td>
                            <td><?= status_badge($payment['status']) ?></td>
                            <td class="small text-muted"><?= e(datetime_id($payment['created_at'])) ?></td>
                            <td class="small text-muted"><?= e($payment['notes'] ?: '-') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
