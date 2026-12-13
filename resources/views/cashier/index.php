<?php
/** @var array $eventRows */
/** @var array $history */
/** @var float $todayRevenue */
/** @var int $todayOrders */
$eventPayload = [];
foreach ($eventRows as $row) {
    $types = [];
    foreach ($row['ticketTypes'] as $type) {
        if (!$type->isSellable()) {
            continue;
        }
        $types[] = [
            'id' => $type->id,
            'name' => $type->name,
            'price' => $type->price,
            'price_label' => money($type->price),
            'available' => $type->available(),
            'max' => min($type->maxPerOrder, $type->available()),
            'min' => $type->minPerOrder,
        ];
    }
    $eventPayload[] = ['id' => $row['event']->id, 'title' => $row['event']->title, 'types' => $types];
}
?>
<div class="page-header">
    <div>
        <h3>Kasir - Penjualan Offline</h3>
        <h6>Transaksi tunai di lokasi, tiket langsung diterbitkan</h6>
    </div>
    <div class="page-btn">
        <a class="btn btn-outline-secondary" href="<?= url('/cashier/history') ?>">Riwayat Transaksi</a>
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="etx-summary-card">
            <div class="label">Pendapatan Anda Hari Ini</div>
            <div class="value"><?= e(money($todayRevenue)) ?></div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="etx-summary-card">
            <div class="label">Transaksi Hari Ini</div>
            <div class="value"><?= number_format($todayOrders, 0, ',', '.') ?></div>
        </div>
    </div>
</div>

<form method="post" action="<?= url('/cashier/sale') ?>" id="cashierForm">
    <?= csrf_field() ?>
    <div class="row">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">1. Pilih Event & Tiket</div>
                <div class="card-body">
                    <div class="form-group">
                        <label>Event <span class="text-danger">*</span></label>
                        <select name="event_id" id="eventSelect" class="form-control" required>
                            <option value="">Pilih event</option>
                            <?php foreach ($eventPayload as $event): ?>
                                <option value="<?= (int) $event['id'] ?>" <?= (string) old('event_id') === (string) $event['id'] ? 'selected' : '' ?>>
                                    <?= e($event['title']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div id="ticketList" class="mt-2">
                        <p class="text-muted small mb-0">Pilih event untuk menampilkan jenis tiket.</p>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">2. Data Pembeli</div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Nama <span class="text-danger">*</span></label>
                                <input class="form-control" type="text" name="name" value="<?= e(old('name')) ?>" required maxlength="120">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Email <span class="text-danger">*</span></label>
                                <input class="form-control" type="email" name="email" value="<?= e(old('email')) ?>" required maxlength="150">
                                <small class="text-muted">E-ticket dikirim ke email ini.</small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group mb-0">
                                <label>Telepon <span class="text-danger">*</span></label>
                                <input class="form-control" type="text" name="phone" value="<?= e(old('phone')) ?>" required maxlength="25">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card etx-sticky-summary">
                <div class="card-header">Ringkasan</div>
                <div class="card-body">
                    <div id="summaryLines"><p class="small text-muted mb-0">Belum ada tiket dipilih.</p></div>
                    <hr>
                    <div class="d-flex justify-content-between mb-1"><span class="text-muted">Subtotal</span><span id="subtotalLabel">Rp 0</span></div>
                    <div class="d-flex justify-content-between align-items-center mt-2">
                        <span class="font-weight-bold">Total</span>
                        <span class="etx-price" id="totalLabel" style="font-size:22px;">Rp 0</span>
                    </div>
                    <p class="small text-muted mt-2">Pembayaran tunai diterima di kasir. Pesanan otomatis ditandai lunas.</p>
                    <button class="btn etx-btn-primary btn-block py-2" type="submit" id="submitSale">Proses Penjualan</button>
                </div>
            </div>
        </div>
    </div>
</form>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>Transaksi Terakhir Anda</span>
        <a class="small" href="<?= url('/cashier/history') ?>">Lihat semua</a>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table mb-0">
                <thead><tr><th>Kode</th><th>Pemesan</th><th>Event</th><th>Total</th><th>Status</th><th></th></tr></thead>
                <tbody>
                    <?php if ($history === []): ?>
                        <tr><td colspan="6" class="text-center text-muted py-4">Belum ada transaksi.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($history as $order): ?>
                        <tr>
                            <td class="etx-mono"><?= e($order['code']) ?></td>
                            <td><?= e($order['customer_name']) ?></td>
                            <td><?= e($order['event_title']) ?></td>
                            <td><?= e(money($order['total'])) ?></td>
                            <td><?= status_badge($order['status']) ?></td>
                            <td><a class="btn btn-sm btn-outline-primary" href="<?= url('/cashier/orders/' . $order['id']) ?>">Struk</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php $pageScripts = <<<'HTML'
<script>
(function () {
    var events = EVENTS_JSON;
    var serviceFee = 0;
    var select = document.getElementById('eventSelect');
    var list = document.getElementById('ticketList');
    var summary = document.getElementById('summaryLines');
    var subtotalLabel = document.getElementById('subtotalLabel');
    var totalLabel = document.getElementById('totalLabel');

    function format(value) {
        return 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.round(value));
    }

    function recalc() {
        var subtotal = 0;
        var lines = '';
        document.querySelectorAll('.cashier-qty input').forEach(function (input) {
            var qty = parseInt(input.value, 10) || 0;
            var price = parseFloat(input.dataset.price) || 0;
            var name = input.dataset.name;
            if (qty > 0) {
                subtotal += qty * price;
                lines += '<div class="d-flex justify-content-between small mb-1"><span class="text-muted">' + name + ' x' + qty + '</span><span>' + format(qty * price) + '</span></div>';
            }
        });
        summary.innerHTML = lines || '<p class="small text-muted mb-0">Belum ada tiket dipilih.</p>';
        subtotalLabel.textContent = format(subtotal);
        totalLabel.textContent = format(subtotal + serviceFee);
    }

    function render(id) {
        var event = events.find(function (item) { return String(item.id) === String(id); });
        if (!event || event.types.length === 0) {
            list.innerHTML = '<p class="text-muted small mb-0">Tidak ada jenis tiket yang dapat dijual untuk event ini.</p>';
            recalc();
            return;
        }
        var html = '';
        event.types.forEach(function (type) {
            html += '<div class="etx-ticket-type">'
                + '<div class="d-flex justify-content-between align-items-center flex-wrap">'
                + '<div><h6>' + type.name + '</h6><p class="mb-0 small text-muted">Sisa ' + type.available + ' &middot; maks ' + type.max + '</p></div>'
                + '<div class="text-right"><div class="etx-price mb-2">' + type.price_label + '</div>'
                + '<div class="etx-qty cashier-qty">'
                + '<button type="button" class="qty-minus">&minus;</button>'
                + '<input type="number" name="qty[' + type.id + ']" value="0" min="0" max="' + type.max + '" data-price="' + type.price + '" data-name="' + type.name.replace(/"/g, '&quot;') + '">'
                + '<button type="button" class="qty-plus">+</button>'
                + '</div></div></div></div>';
        });
        list.innerHTML = html;
        list.querySelectorAll('.cashier-qty').forEach(function (group) {
            var input = group.querySelector('input');
            var max = parseInt(input.max, 10) || 0;
            group.querySelector('.qty-plus').addEventListener('click', function () {
                input.value = Math.min(max, (parseInt(input.value, 10) || 0) + 1);
                recalc();
            });
            group.querySelector('.qty-minus').addEventListener('click', function () {
                input.value = Math.max(0, (parseInt(input.value, 10) || 0) - 1);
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
    }

    select.addEventListener('change', function () { render(select.value); });
    if (select.value) render(select.value);
})();
</script>
HTML;
$pageScripts = str_replace('EVENTS_JSON', json_encode($eventPayload, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS), $pageScripts);
?>
