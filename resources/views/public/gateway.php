<?php
/** @var \App\Models\Order $order */
/** @var array|null $payment */
/** @var bool $configured */
/** @var string|null $error */
/** @var string $clientKey */
/** @var bool $isProduction */
$snapUrl = $isProduction ? 'https://app.midtrans.com/snap/snap.js' : 'https://app.sandbox.midtrans.com/snap/snap.js';
?>
<ul class="etx-progress-steps">
    <li class="active">1. Data Pesanan</li>
    <li class="active">2. Pembayaran</li>
    <li>3. E-Ticket</li>
</ul>

<div class="row justify-content-center">
    <div class="col-lg-6">
        <div class="etx-card">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <span class="small text-muted">Midtrans</span>
                    <h4 class="font-weight-bold mb-0">Pembayaran</h4>
                </div>
                <?= status_badge($payment['status'] ?? $order->status) ?>
            </div>

            <div class="etx-payment-bank mb-4">
                <div class="label">Kode Pesanan</div>
                <div class="value mb-2"><?= e($order->code) ?></div>
                <div class="label">Nominal</div>
                <div class="value mb-2"><?= e(money($order->total)) ?></div>
                <div class="label">Batas Waktu</div>
                <div class="value"><?= $order->expiresAt ? e(datetime_id($order->expiresAt)) : '-' ?></div>
            </div>

            <?php if (!$configured): ?>
                <div class="alert alert-warning">
                    Gateway Midtrans belum dikonfigurasi. Admin perlu mengisi <code>MIDTRANS_SERVER_KEY</code> dan
                    <code>MIDTRANS_CLIENT_KEY</code> pada berkas <code>.env</code>, lalu memuat ulang halaman ini.
                </div>
            <?php elseif ($error !== null): ?>
                <div class="alert alert-danger"><?= e($error) ?></div>
            <?php elseif ($payment && !empty($payment['snap_token'])): ?>
                <button class="btn etx-btn-primary btn-block py-2" type="button" id="payButton">Pilih Metode Pembayaran</button>
                <?php if (!empty($payment['redirect_url'])): ?>
                    <a class="btn etx-btn-outline btn-block mt-2" href="<?= e($payment['redirect_url']) ?>">
                        Buka Halaman Midtrans
                    </a>
                <?php endif; ?>
                <p class="small text-muted text-center mt-3 mb-0">
                    Pembayaran diverifikasi otomatis melalui notifikasi Midtrans.
                </p>
            <?php else: ?>
                <p class="small text-muted mb-0">Transaksi pembayaran belum tersedia. Muat ulang halaman atau hubungi admin.</p>
            <?php endif; ?>

            <a class="d-block text-center small mt-3" href="<?= url('/payment/' . $order->code) ?>">&larr; Kembali ke halaman pembayaran</a>
        </div>
    </div>
</div>

<?php if ($configured && $payment && !empty($payment['snap_token'])): ?>
<script src="<?= e($snapUrl) ?>" data-client-key="<?= e($clientKey) ?>"></script>
<script>
(function () {
    var button = document.getElementById('payButton');
    var finishUrl = <?= json_encode(url('/payment/' . $order->code . '/gateway/finish'), JSON_UNESCAPED_SLASHES) ?>;
    if (!button || typeof window.snap === 'undefined') {
        return;
    }
    button.addEventListener('click', function () {
        window.snap.pay(<?= json_encode((string) $payment['snap_token']) ?>, {
            onSuccess: function () { window.location.href = finishUrl; },
            onPending: function () { window.location.href = finishUrl; },
            onError: function () { window.location.href = finishUrl; },
            onClose: function () {
                window.location.href = <?= json_encode(url('/payment/' . $order->code . '/gateway'), JSON_UNESCAPED_SLASHES) ?>;
            }
        });
    });
})();
</script>
<?php endif; ?>
