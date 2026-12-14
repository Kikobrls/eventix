<?php
/** @var \App\Models\Order $order */
/** @var \App\Models\Event|null $event */
/** @var array $items */
/** @var array $payments */
/** @var array $tickets */
/** @var array $refunds */
/** @var bool $canRefund */
?>
<div class="page-header">
    <div>
        <h3>Detail Pesanan</h3>
        <h6 class="etx-mono"><?= e($order->code) ?></h6>
    </div>
    <div class="page-btn">
        <a class="btn btn-outline-secondary" href="<?= url('/admin/orders') ?>">&larr; Kembali</a>
        <?php if (in_array($order->status, ['pending', 'awaiting_verification'], true)): ?>
            <form method="post" action="<?= url('/admin/orders/' . $order->id . '/cancel') ?>" class="d-inline" onsubmit="return confirm('Batalkan pesanan ini? Kuota akan dilepas.');">
                <?= csrf_field() ?>
                <input type="hidden" name="reason" value="Dibatalkan oleh admin">
                <button class="btn btn-outline-danger" type="submit">Batalkan Pesanan</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<div class="row">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Informasi Pesanan</span>
                <?= status_badge($order->status) ?>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <p class="small text-muted mb-1">Event</p>
                        <p class="font-weight-bold mb-1"><?= e($event->title ?? '-') ?></p>
                        <p class="small text-muted mb-1"><?= e($event ? $event->dateRangeLabel() : '') ?></p>
                        <p class="small text-muted mb-0"><?= e($event->venueName ?? '') ?><?= $event && $event->city ? ', ' . e($event->city) : '' ?></p>
                    </div>
                    <div class="col-md-6">
                        <p class="small text-muted mb-1">Pemesan</p>
                        <p class="font-weight-bold mb-1"><?= e($order->customerName) ?></p>
                        <p class="small text-muted mb-1"><?= e($order->customerEmail) ?> &middot; <?= e($order->customerPhone) ?></p>
                        <p class="small text-muted mb-0">Dibuat <?= e(datetime_id($order->createdAt)) ?> &middot; <?= $order->channel === 'offline' ? 'Kasir' : 'Online' ?></p>
                    </div>
                </div>
                <hr>
                <div class="table-responsive">
                    <table class="table mb-0">
                        <thead><tr><th>Tiket</th><th>Harga</th><th>Qty</th><th>Subtotal</th></tr></thead>
                        <tbody>
                            <?php foreach ($items as $item): ?>
                                <tr>
                                    <td><?= e($item['ticket_name']) ?></td>
                                    <td><?= e(money($item['unit_price'])) ?></td>
                                    <td><?= (int) $item['qty'] ?></td>
                                    <td><?= e(money($item['line_total'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <hr>
                <div class="d-flex justify-content-end">
                    <div style="min-width:260px;">
                        <div class="d-flex justify-content-between"><span class="text-muted">Subtotal</span><span><?= e(money($order->subtotal)) ?></span></div>
                        <div class="d-flex justify-content-between"><span class="text-muted">Biaya layanan</span><span><?= e(money($order->serviceFee)) ?></span></div>
                        <div class="d-flex justify-content-between font-weight-bold mt-1"><span>Total</span><span><?= e(money($order->total)) ?></span></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">Pembayaran</div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table mb-0">
                        <thead><tr><th>Metode</th><th>Referensi</th><th>Nominal</th><th>Status</th><th>Waktu</th><th>Bukti</th></tr></thead>
                        <tbody>
                            <?php if ($payments === []): ?>
                                <tr><td colspan="6" class="text-center text-muted py-4">Belum ada data pembayaran.</td></tr>
                            <?php endif; ?>
                            <?php foreach ($payments as $payment): ?>
                                <tr>
                                    <td><?= $payment['method'] === 'gateway' ? 'Gateway' : 'Transfer Manual' ?></td>
                                    <td class="etx-mono small"><?= e($payment['reference'] ?: '-') ?></td>
                                    <td><?= e(money($payment['amount'])) ?></td>
                                    <td><?= status_badge($payment['status']) ?></td>
                                    <td class="small text-muted"><?= e(datetime_id($payment['created_at'])) ?></td>
                                    <td><a class="btn btn-sm btn-outline-secondary" href="<?= url('/admin/payments') ?>">Verifikasi</a></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">E-Ticket Terbit</div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table mb-0">
                        <thead><tr><th>Kode</th><th>Jenis</th><th>Pemegang</th><th>Status</th><th>Check-in</th></tr></thead>
                        <tbody>
                            <?php if ($tickets === []): ?>
                                <tr><td colspan="5" class="text-center text-muted py-4">Tiket belum diterbitkan.</td></tr>
                            <?php endif; ?>
                            <?php foreach ($tickets as $ticket): ?>
                                <tr>
                                    <td class="etx-mono"><?= e($ticket['code']) ?></td>
                                    <td><?= e($ticket['type_name']) ?></td>
                                    <td><?= e($ticket['attendee_name']) ?></td>
                                    <td><?= status_badge($ticket['status']) ?></td>
                                    <td class="small text-muted"><?= e($ticket['used_at'] ? datetime_id($ticket['used_at']) : '-') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">Refund</div>
            <div class="card-body">
                <?php if ($refunds === []): ?>
                    <p class="text-muted small">Belum ada pengajuan refund untuk pesanan ini.</p>
                <?php else: ?>
                    <div class="table-responsive mb-3">
                        <table class="table mb-0">
                            <thead><tr><th>Nominal</th><th>Alasan</th><th>Status</th><th>Waktu</th></tr></thead>
                            <tbody>
                                <?php foreach ($refunds as $refund): ?>
                                    <tr>
                                        <td><?= e(money($refund['amount'])) ?></td>
                                        <td class="small"><?= e($refund['reason']) ?></td>
                                        <td><?= status_badge($refund['status']) ?></td>
                                        <td class="small text-muted"><?= e(datetime_id($refund['created_at'])) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>

                <?php if ($canRefund): ?>
                    <form method="post" action="<?= url('/admin/orders/' . $order->id . '/refunds') ?>" onsubmit="return confirm('Ajukan refund penuh untuk pesanan ini?');">
                        <?= csrf_field() ?>
                        <div class="form-group">
                            <label class="small">Alasan refund <span class="text-danger">*</span></label>
                            <textarea class="form-control" name="reason" rows="2" maxlength="255" required placeholder="Contoh: event dibatalkan oleh penyelenggara"></textarea>
                            <small class="text-muted">Refund bersifat penuh sebesar <?= e(money($order->total)) ?> dan menunggu persetujuan sebelum dana dikembalikan.</small>
                        </div>
                        <button class="btn btn-outline-danger" type="submit">Ajukan Refund</button>
                    </form>
                <?php elseif ($order->status === 'refunded'): ?>
                    <p class="small text-muted mb-0">Pesanan ini sudah direfund. Tiket dan pembayaran terkait telah dibatalkan.</p>
                <?php elseif ($order->status === 'paid'): ?>
                    <p class="small text-muted mb-0">Refund tidak tersedia karena sudah ada tiket yang digunakan.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card">
            <div class="card-header">Ringkasan</div>
            <div class="card-body">
                <div class="d-flex justify-content-between mb-2"><span class="text-muted">Status pesanan</span><?= status_badge($order->status) ?></div>
                <div class="d-flex justify-content-between mb-2"><span class="text-muted">Metode bayar</span><span><?= $order->paymentMethod === 'gateway' ? 'Gateway' : 'Manual' ?></span></div>
                <div class="d-flex justify-content-between mb-2"><span class="text-muted">Batas bayar</span><span><?= e($order->expiresAt ? datetime_id($order->expiresAt) : '-') ?></span></div>
                <div class="d-flex justify-content-between mb-2"><span class="text-muted">Dibayar</span><span><?= e($order->paidAt ? datetime_id($order->paidAt) : '-') ?></span></div>
                <div class="d-flex justify-content-between"><span class="text-muted">Jumlah tiket</span><span><?= count($tickets) ?></span></div>
                <?php if ($event): ?>
                    <a class="btn btn-outline-secondary btn-block mt-3" href="<?= url('/admin/events/' . $event->id . '/tickets') ?>">Kelola Tiket Event</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
