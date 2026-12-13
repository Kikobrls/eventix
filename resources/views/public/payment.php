<?php
/** @var \App\Models\Order $order */
/** @var \App\Models\Event $event */
/** @var array $items */
/** @var array|null $payment */
/** @var array $proofs */
use App\Repositories\SettingRepository;

$settings = $settings ?? new SettingRepository();
$bank = [
    'name' => $settings->get('bank_name', 'Bank Mandiri'),
    'number' => $settings->get('bank_account', '1370012345678'),
    'holder' => $settings->get('bank_holder', 'PT EventTix Nusantara'),
];
$isExpired = $order->isExpired();
?>
<ul class="etx-progress-steps">
    <li class="active">1. Data Pesanan</li>
    <li class="<?= in_array($order->status, ['pending', 'awaiting_verification'], true) ? 'active' : '' ?>">2. Pembayaran</li>
    <li class="<?= $order->status === 'paid' ? 'active' : '' ?>">3. E-Ticket</li>
</ul>

<div class="row">
    <div class="col-lg-7">
        <div class="etx-card mb-4">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <span class="small text-muted">Kode Pesanan</span>
                    <h3 class="font-weight-bold mb-1"><?= e($order->code) ?></h3>
                    <p class="text-muted mb-0"><?= e($order->customerName) ?> &middot; <?= e($order->customerEmail) ?></p>
                </div>
                <?= status_badge($order->status) ?>
            </div>
            <hr>
            <p class="font-weight-bold mb-1"><?= e($event->title ?? '-') ?></p>
            <p class="small text-muted mb-3"><?= e($event ? $event->dateRangeLabel() : '-') ?> &middot; <?= e($event->venueName ?? '') ?></p>

            <?php foreach ($items as $item): ?>
                <div class="d-flex justify-content-between small mb-1">
                    <span class="text-muted"><?= e($item['ticket_name']) ?> x<?= (int) $item['qty'] ?></span>
                    <span><?= e(money($item['line_total'])) ?></span>
                </div>
            <?php endforeach; ?>
            <hr>
            <div class="d-flex justify-content-between"><span class="text-muted">Subtotal</span><span><?= e(money($order->subtotal)) ?></span></div>
            <div class="d-flex justify-content-between"><span class="text-muted">Biaya layanan</span><span><?= e(money($order->serviceFee)) ?></span></div>
            <div class="d-flex justify-content-between mt-2"><strong>Total</strong><strong class="etx-price"><?= e(money($order->total)) ?></strong></div>

            <?php if ($order->status === 'pending' && $order->expiresAt): ?>
                <div class="alert alert-warning mt-3 mb-0 small">
                    Selesaikan pembayaran sebelum <strong><?= e(datetime_id($order->expiresAt)) ?></strong>
                    (<span id="countdown" data-deadline="<?= e(date('c', strtotime($order->expiresAt))) ?>"></span>).
                </div>
            <?php endif; ?>
        </div>

        <?php if ($order->status === 'paid'): ?>
            <div class="etx-card mb-4">
                <h5 class="font-weight-bold mb-2">Pembayaran Lunas</h5>
                <p class="text-muted">Tiket Anda sudah diterbitkan dan dikirim ke email <?= e($order->customerEmail) ?>.</p>
                <a href="<?= url('/order/' . $order->code) ?>" class="btn etx-btn-primary">Lihat E-Ticket</a>
            </div>
        <?php elseif ($order->status === 'awaiting_verification'): ?>
            <div class="etx-card mb-4">
                <h5 class="font-weight-bold mb-2">Menunggu Verifikasi</h5>
                <p class="text-muted mb-0">Bukti pembayaran sudah diterima. Admin akan memverifikasi dalam waktu singkat. Anda akan menerima email setelah pembayaran dikonfirmasi.</p>
            </div>
        <?php elseif ($isExpired || in_array($order->status, ['expired', 'cancelled'], true)): ?>
            <div class="etx-card mb-4">
                <h5 class="font-weight-bold mb-2">Pesanan <?= status_label($order->status) ?></h5>
                <p class="text-muted mb-0">Pesanan ini tidak dapat dibayar lagi. Silakan buat pesanan baru melalui halaman event.</p>
                <a class="btn etx-btn-outline mt-3" href="<?= $event ? url('/events/' . $event->slug) : url('/events') ?>">Kembali ke Event</a>
            </div>
        <?php else: ?>
            <div class="etx-card">
                <h5 class="font-weight-bold mb-3">Unggah Bukti Pembayaran</h5>
                <?php if ($payment && $payment['status'] === 'rejected'): ?>
                    <div class="alert alert-danger small">Bukti sebelumnya ditolak. <?= e($payment['notes'] ?: '') ?> Silakan unggah ulang.</div>
                <?php endif; ?>
                <form method="post" action="<?= url('/payment/' . $order->code . '/proof') ?>" enctype="multipart/form-data">
                    <?= csrf_field() ?>
                    <div class="form-group">
                        <label class="small font-weight-bold">Berkas bukti transfer (JPG/PNG/WEBP, maks 2 MB)</label>
                        <input type="file" class="form-control-file" name="proof" accept=".jpg,.jpeg,.png,.webp" required>
                    </div>
                    <button class="btn etx-btn-primary" type="submit">Kirim Bukti</button>
                </form>
            </div>
        <?php endif; ?>
    </div>

    <div class="col-lg-5">
        <div class="etx-card mb-4">
            <h5 class="font-weight-bold mb-3">Instruksi Transfer</h5>
            <?php if ($payment && $payment['method'] === 'gateway'): ?>
                <p class="text-muted small">Pesanan ini menggunakan payment gateway. Selesaikan pembayaran melalui halaman gateway.</p>
                <a class="btn etx-btn-primary btn-block" href="<?= url('/payment/' . $order->code . '/gateway') ?>">Buka Halaman Pembayaran</a>
            <?php else: ?>
                <div class="etx-payment-bank mb-3">
                    <div class="label">Bank</div>
                    <div class="value mb-2"><?= e($bank['name']) ?></div>
                    <div class="label">Nomor Rekening</div>
                    <div class="value mb-2" style="letter-spacing:.08em;"><?= e($bank['number']) ?></div>
                    <div class="label">Atas Nama</div>
                    <div class="value"><?= e($bank['holder']) ?></div>
                </div>
                <p class="small text-muted mb-1">Nominal transfer</p>
                <h4 class="font-weight-bold"><?= e(money($order->total)) ?></h4>
                <p class="small text-muted mb-0">Cantumkan kode <strong><?= e($order->code) ?></strong> pada berita transfer agar mudah diverifikasi.</p>
            <?php endif; ?>
        </div>

        <?php if ($proofs !== []): ?>
            <div class="etx-card">
                <h5 class="font-weight-bold mb-3">Bukti Terkirim</h5>
                <ul class="list-unstyled small mb-0">
                    <?php foreach ($proofs as $proof): ?>
                        <li class="d-flex justify-content-between border-bottom py-2">
                            <span class="text-truncate mr-2"><?= e($proof['original_name']) ?></span>
                            <span class="text-muted"><?= e(datetime_id($proof['uploaded_at'])) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php $pageScripts = <<<'HTML'
<script>
(function () {
    var el = document.getElementById('countdown');
    if (!el) return;
    var deadline = new Date(el.dataset.deadline).getTime();
    function tick() {
        var diff = deadline - Date.now();
        if (diff <= 0) { el.textContent = 'waktu habis'; return; }
        var h = Math.floor(diff / 3600000);
        var m = Math.floor((diff % 3600000) / 60000);
        var s = Math.floor((diff % 60000) / 1000);
        el.textContent = h + ' jam ' + m + ' menit ' + s + ' detik';
        setTimeout(tick, 1000);
    }
    tick();
})();
</script>
HTML;
?>
