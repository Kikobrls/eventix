<?php
/** @var \App\Models\Order $order */
?>
<div class="row justify-content-center">
    <div class="col-lg-6">
        <div class="etx-card text-center">
            <img src="<?= asset('img/icons/mail.svg') ?>" alt="" style="width:48px;margin-bottom:16px;">
            <h3 class="font-weight-bold">Tautan Akses Dikirim</h3>
            <p class="text-muted">Kami mengirim tautan untuk membuka pesanan <strong><?= e($order->code) ?></strong> ke email <strong><?= e($order->customerEmail) ?></strong>.</p>
            <p class="small text-muted mb-0">Periksa kotak masuk atau folder spam. Tautan berlaku 30 menit.</p>
        </div>
    </div>
</div>
