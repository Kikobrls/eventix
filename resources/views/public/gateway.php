<?php
/** @var \App\Models\Order $order */
/** @var array $payment */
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
                    <span class="small text-muted">MockPay Gateway</span>
                    <h4 class="font-weight-bold mb-0">Pembayaran</h4>
                </div>
                <?= status_badge($payment['status']) ?>
            </div>

            <div class="etx-payment-bank mb-4">
                <div class="label">Kode Pesanan</div>
                <div class="value mb-2"><?= e($order->code) ?></div>
                <div class="label">Referensi Pembayaran</div>
                <div class="value mb-2"><?= e($payment['reference']) ?></div>
                <div class="label">Nominal</div>
                <div class="value"><?= e(money($payment['amount'])) ?></div>
            </div>

            <p class="small text-muted">Halaman ini mensimulasikan gateway pembayaran. Pilih hasil transaksi untuk mengirim notifikasi ke sistem.</p>

            <form method="post" action="<?= url('/payment/' . $order->code . '/gateway/pay') ?>" class="mb-2">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="pay">
                <button class="btn etx-btn-primary btn-block py-2" type="submit">Bayar Sekarang</button>
            </form>
            <form method="post" action="<?= url('/payment/' . $order->code . '/gateway/pay') ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="fail">
                <button class="btn etx-btn-outline btn-block" type="submit">Simulasikan Gagal</button>
            </form>

            <a class="d-block text-center small mt-3" href="<?= url('/payment/' . $order->code) ?>">&larr; Kembali ke halaman pembayaran</a>
        </div>
    </div>
</div>
