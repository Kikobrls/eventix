<?php
/** @var \App\Models\Order $order */
/** @var \App\Models\Event|null $event */
/** @var array $items */
/** @var array $tickets */
use App\Repositories\SettingRepository;

$settings = $settings ?? new SettingRepository();
$appName = $settings->get('app_name', 'EventTix');
?>
<div class="page-header etx-print-hide">
    <div>
        <h3>Bukti Transaksi</h3>
        <h6 class="etx-mono"><?= e($order->code) ?></h6>
    </div>
    <div class="page-btn">
        <a class="btn btn-outline-secondary" href="<?= url('/cashier/history') ?>">&larr; Riwayat</a>
        <button class="btn btn-primary" type="button" onclick="window.print()">Cetak Struk</button>
        <a class="btn btn-outline-secondary" href="<?= url('/ticket/' . $order->code . '/print') ?>" target="_blank">Cetak Tiket</a>
    </div>
</div>

<div class="etx-receipt">
    <div class="etx-receipt-head">
        <h5 class="font-weight-bold mb-1"><?= e($appName) ?></h5>
        <p class="small text-muted mb-1"><?= e($settings->get('org_name', '')) ?></p>
        <p class="small text-muted mb-0"><?= e($settings->get('contact_phone', '')) ?></p>
    </div>
    <div class="etx-receipt-row"><span>Kode</span><span class="etx-mono"><?= e($order->code) ?></span></div>
    <div class="etx-receipt-row"><span>Waktu</span><span><?= e(datetime_id($order->createdAt)) ?></span></div>
    <div class="etx-receipt-row"><span>Kasir</span><span><?= e(auth_user()['name'] ?? '-') ?></span></div>
    <div class="etx-receipt-row"><span>Pembeli</span><span><?= e($order->customerName) ?></span></div>
    <hr>
    <p class="font-weight-bold small mb-1"><?= e($event->title ?? '-') ?></p>
    <p class="small text-muted mb-2"><?= e($event ? $event->dateRangeLabel() : '') ?></p>
    <?php foreach ($items as $item): ?>
        <div class="etx-receipt-row">
            <span><?= e($item['ticket_name']) ?> x<?= (int) $item['qty'] ?></span>
            <span><?= e(money($item['line_total'])) ?></span>
        </div>
    <?php endforeach; ?>
    <hr>
    <div class="etx-receipt-row"><span>Subtotal</span><span><?= e(money($order->subtotal)) ?></span></div>
    <div class="etx-receipt-row"><span>Biaya layanan</span><span><?= e(money($order->serviceFee)) ?></span></div>
    <div class="etx-receipt-row font-weight-bold"><span>Total</span><span><?= e(money($order->total)) ?></span></div>
    <div class="etx-receipt-row mt-2"><span>Status</span><span><?= e(status_label($order->status)) ?></span></div>
    <hr>
    <p class="small font-weight-bold mb-1">E-Ticket</p>
    <ul class="list-unstyled small mb-2">
        <?php foreach ($tickets as $ticket): ?>
            <li class="etx-receipt-row">
                <span class="etx-mono"><?= e($ticket['code']) ?></span>
                <span><?= e($ticket['type_name']) ?></span>
            </li>
        <?php endforeach; ?>
    </ul>
    <p class="text-center small text-muted mb-0">Terima kasih telah membeli tiket.</p>
</div>
