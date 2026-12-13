<?php
/** @var \App\Models\Event $event */
/** @var array $ticketTypes */
$errors = errors();
$oldQty = old('qty', []);
$serviceFee = (float) ($settings->get('service_fee', '0') ?? 0);
?>
<nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb bg-transparent p-0 small">
        <li class="breadcrumb-item"><a href="<?= url('/') ?>">Beranda</a></li>
        <li class="breadcrumb-item"><a href="<?= url('/events/' . $event->slug) ?>"><?= e($event->title) ?></a></li>
        <li class="breadcrumb-item active">Checkout</li>
    </ol>
</nav>

<?php if ($errors !== []): ?>
    <div class="alert alert-danger">
        <strong>Periksa kembali data Anda:</strong>
        <ul class="mb-0 pl-3">
            <?php foreach ($errors as $message): ?><li><?= e($message) ?></li><?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form method="post" action="<?= url('/checkout/' . $event->slug) ?>" id="checkoutForm">
    <?= csrf_field() ?>
    <div class="row">
        <div class="col-lg-8">
            <div class="etx-card mb-4">
                <h5 class="font-weight-bold mb-3">1. Pilih Jumlah Tiket</h5>
                <?php foreach ($ticketTypes as $type): ?>
                    <?php $sellable = $type->isSellable(); ?>
                    <div class="etx-ticket-type <?= !$sellable ? 'sold-out' : '' ?>">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <h6><?= e($type->name) ?></h6>
                                <p><?= e($type->description ?: '') ?></p>
                                <span class="small text-muted">Sisa <?= $type->available() ?> &middot; maks. <?= $type->maxPerOrder ?> per pesanan</span>
                            </div>
                            <div class="text-right">
                                <div class="etx-price mb-2"><?= e(money($type->price)) ?></div>
                                <?php if ($sellable): ?>
                                    <div class="etx-qty" data-price="<?= (float) $type->price ?>" data-max="<?= min($type->maxPerOrder, $type->available()) ?>" data-min="<?= $type->minPerOrder ?>">
                                        <button type="button" class="qty-minus">&minus;</button>
                                        <input type="number" name="qty[<?= $type->id ?>]" value="<?= (int) ($oldQty[$type->id] ?? 0) ?>" min="0" max="<?= min($type->maxPerOrder, $type->available()) ?>">
                                        <button type="button" class="qty-plus">+</button>
                                    </div>
                                <?php else: ?>
                                    <span class="badges bg-lightred">Habis</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="etx-card mb-4">
                <h5 class="font-weight-bold mb-3">2. Data Pemesan</h5>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="small font-weight-bold">Nama Lengkap</label>
                        <input class="form-control" type="text" name="name" value="<?= e(old('name')) ?>" required maxlength="120">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="small font-weight-bold">Email Aktif</label>
                        <input class="form-control" type="email" name="email" value="<?= e(old('email')) ?>" required maxlength="150">
                        <small class="text-muted">E-ticket dikirim ke email ini.</small>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="small font-weight-bold">Nomor WhatsApp</label>
                        <input class="form-control" type="text" name="phone" value="<?= e(old('phone')) ?>" required maxlength="25" placeholder="08xxxxxxxxxx">
                    </div>
                </div>
            </div>

            <div class="etx-card mb-4">
                <h5 class="font-weight-bold mb-3">3. Metode Pembayaran</h5>
                <div class="custom-control custom-radio mb-2">
                    <input type="radio" id="pmManual" name="payment_method" class="custom-control-input" value="manual" <?= old('payment_method', 'manual') === 'manual' ? 'checked' : '' ?>>
                    <label class="custom-control-label" for="pmManual">
                        <strong>Transfer Manual</strong><br>
                        <span class="small text-muted">Transfer ke rekening penyelenggara, unggah bukti, lalu tunggu verifikasi admin.</span>
                    </label>
                </div>
                <div class="custom-control custom-radio">
                    <input type="radio" id="pmGateway" name="payment_method" class="custom-control-input" value="gateway" <?= old('payment_method') === 'gateway' ? 'checked' : '' ?>>
                    <label class="custom-control-label" for="pmGateway">
                        <strong>Payment Gateway</strong><br>
                        <span class="small text-muted">Pembayaran diverifikasi otomatis melalui notifikasi gateway.</span>
                    </label>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="etx-card etx-sticky-summary">
                <h5 class="font-weight-bold mb-3">Ringkasan Pesanan</h5>
                <p class="font-weight-bold mb-1"><?= e($event->title) ?></p>
                <p class="small text-muted mb-3"><?= e($event->dateRangeLabel()) ?> &middot; <?= e($event->venueName ?: '') ?></p>
                <div id="summaryLines"></div>
                <hr>
                <div class="d-flex justify-content-between mb-2"><span class="text-muted">Subtotal</span><span id="subtotalLabel" class="font-weight-bold">Rp 0</span></div>
                <div class="d-flex justify-content-between mb-2"><span class="text-muted">Biaya layanan</span><span class="font-weight-bold"><?= e(money($serviceFee)) ?></span></div>
                <div class="d-flex justify-content-between align-items-center mt-3">
                    <span class="font-weight-bold">Total</span>
                    <span class="etx-price" id="totalLabel" style="font-size:22px;">Rp <?= number_format($serviceFee, 0, ',', '.') ?></span>
                </div>
                <button class="btn etx-btn-primary btn-block py-2 mt-3" type="submit">Buat Pesanan</button>
                <p class="small text-muted text-center mt-3 mb-0">Dengan melanjutkan, Anda menyetujui ketentuan penyelenggara event.</p>
            </div>
        </div>
    </div>
</form>

<?php $pageScripts = <<<'HTML'
<script>
(function () {
    var serviceFee = SERVICE_FEE;
    function format(value) {
        return 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.round(value));
    }
    function recalc() {
        var subtotal = 0;
        var lines = '';
        document.querySelectorAll('.etx-qty').forEach(function (group) {
            var input = group.querySelector('input');
            var qty = parseInt(input.value, 10) || 0;
            var price = parseFloat(group.dataset.price) || 0;
            if (qty > 0) {
                subtotal += qty * price;
                var name = group.closest('.etx-ticket-type').querySelector('h6').textContent;
                lines += '<div class="d-flex justify-content-between small mb-1"><span class="text-muted">' + name + ' x' + qty + '</span><span>' + format(qty * price) + '</span></div>';
            }
        });
        document.getElementById('summaryLines').innerHTML = lines || '<p class="small text-muted mb-0">Belum ada tiket dipilih.</p>';
        document.getElementById('subtotalLabel').textContent = format(subtotal);
        document.getElementById('totalLabel').textContent = format(subtotal + serviceFee);
    }
    document.querySelectorAll('.etx-qty').forEach(function (group) {
        var input = group.querySelector('input');
        var max = parseInt(group.dataset.max, 10) || 0;
        group.querySelector('.qty-plus').addEventListener('click', function () {
            var value = parseInt(input.value, 10) || 0;
            input.value = Math.min(max, value + 1);
            recalc();
        });
        group.querySelector('.qty-minus').addEventListener('click', function () {
            var value = parseInt(input.value, 10) || 0;
            input.value = Math.max(0, value - 1);
            recalc();
        });
        input.addEventListener('input', function () {
            var value = parseInt(input.value, 10) || 0;
            if (value > max) input.value = max;
            if (value < 0) input.value = 0;
            recalc();
        });
    });
    recalc();
})();
</script>
HTML;
$pageScripts = str_replace('SERVICE_FEE', (string) $serviceFee, $pageScripts);
?>
