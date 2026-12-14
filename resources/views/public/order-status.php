<?php
/** @var \App\Models\Order $order */
/** @var array $items */
/** @var array|null $payment */
/** @var array $tickets */
/** @var \App\Models\Event|null $event */
?>
<ul class="etx-progress-steps">
    <li class="active">1. Data Pesanan</li>
    <li class="<?= in_array($order->status, ['awaiting_verification', 'paid'], true) ? 'active' : '' ?>">2. Pembayaran</li>
    <li class="<?= $order->status === 'paid' ? 'active' : '' ?>">3. E-Ticket</li>
</ul>

<div class="etx-card mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center">
        <div>
            <span class="small text-muted">Kode Pesanan</span>
            <h3 class="font-weight-bold mb-0"><?= e($order->code) ?></h3>
        </div>
        <div class="mt-2 mt-sm-0"><?= status_badge($order->status) ?></div>
    </div>
    <hr>
    <div class="row">
        <div class="col-md-6">
            <p class="small text-muted mb-1">Event</p>
            <p class="font-weight-bold mb-1"><?= e($event->title ?? '-') ?></p>
            <p class="small text-muted mb-1"><?= e($event ? $event->dateRangeLabel() : '') ?></p>
            <p class="small text-muted mb-0"><?= e($event->venueName ?? '') ?><?= $event && $event->city ? ', ' . e($event->city) : '' ?></p>
        </div>
        <div class="col-md-6 mt-3 mt-md-0">
            <p class="small text-muted mb-1">Pemesan</p>
            <p class="font-weight-bold mb-1"><?= e($order->customerName) ?></p>
            <p class="small text-muted mb-1"><?= e($order->customerEmail) ?></p>
            <p class="small text-muted mb-0"><?= e($order->customerPhone) ?></p>
        </div>
    </div>
    <hr>
    <?php foreach ($items as $item): ?>
        <div class="d-flex justify-content-between small mb-1">
            <span class="text-muted"><?= e($item['ticket_name']) ?> x<?= (int) $item['qty'] ?></span>
            <span><?= e(money($item['line_total'])) ?></span>
        </div>
    <?php endforeach; ?>
    <div class="d-flex justify-content-between mt-2"><strong>Total</strong><strong class="etx-price"><?= e(money($order->total)) ?></strong></div>
</div>

<?php if ($order->status === 'paid'): ?>
    <div class="etx-card mb-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="font-weight-bold mb-0">E-Ticket Anda</h5>
            <div>
                <a class="btn etx-btn-outline btn-sm" href="<?= url('/ticket/' . $order->code . '/print') ?>" target="_blank">Cetak Semua</a>
                <a class="btn etx-btn-primary btn-sm" href="<?= url('/ticket/' . $order->code . '/pdf') ?>">Unduh PDF</a>
            </div>
        </div>
        <?php foreach ($tickets as $ticket): ?>
            <div class="d-flex justify-content-between align-items-center border-bottom py-3">
                <div>
                    <p class="font-weight-bold mb-1"><?= e($ticket['type_name']) ?></p>
                    <p class="small text-muted mb-0"><?= e($ticket['code']) ?> &middot; <?= e($ticket['attendee_name']) ?></p>
                </div>
                <div class="text-right">
                    <?= status_badge($ticket['status']) ?>
                    <a class="btn etx-btn-primary btn-sm ml-2" href="<?= url('/ticket/' . $order->code . '/' . $ticket['id']) ?>">Buka Tiket</a>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php elseif (in_array($order->status, ['pending', 'awaiting_verification'], true)): ?>
    <div class="alert alert-info">
        Pesanan belum lunas. <a class="font-weight-bold" href="<?= url('/payment/' . $order->code) ?>">Buka halaman pembayaran</a>.
    </div>
<?php else: ?>
    <div class="alert alert-warning">Pesanan berstatus <?= e(status_label($order->status)) ?> sehingga tiket tidak diterbitkan.</div>
<?php endif; ?>

<div class="d-flex flex-wrap" style="gap:10px;">
    <a class="btn etx-btn-outline" href="<?= url('/events') ?>">Jelajahi Event Lain</a>
    <a class="btn etx-btn-outline" href="<?= url('/order-lookup') ?>">Cek Pesanan Lain</a>
</div>
