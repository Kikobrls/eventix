<?php
/** @var array $summary */
/** @var array $recentOrders */
/** @var array $upcoming */
/** @var array $revenueSeries */
/** @var int $checkinToday */
/** @var array $eventSales */
$maxRevenue = 0.0;
foreach ($revenueSeries as $point) {
    $maxRevenue = max($maxRevenue, (float) $point['revenue']);
}
$seriesMap = [];
foreach ($revenueSeries as $point) {
    $seriesMap[(string) $point['day']] = (float) $point['revenue'];
}
$days = [];
for ($i = 6; $i >= 0; $i--) {
    $day = date('Y-m-d', strtotime('-' . $i . ' days'));
    $days[$day] = $seriesMap[$day] ?? 0.0;
}
?>
<div class="page-header">
    <div>
        <h3>Dashboard</h3>
        <h6>Ringkasan penjualan tiket, pembayaran, dan kehadiran</h6>
    </div>
    <div class="page-btn">
        <a href="<?= url('/admin/events/create') ?>" class="btn btn-added">+ Tambah Event</a>
    </div>
</div>

<div class="row">
    <?php
    $cards = [
        ['label' => 'Total Pendapatan', 'value' => money($summary['revenue']), 'class' => 'dash1'],
        ['label' => 'Tiket Terjual', 'value' => number_format((int) $summary['tickets_sold'], 0, ',', '.'), 'class' => 'dash2'],
        ['label' => 'Total Pesanan', 'value' => number_format((int) $summary['orders'], 0, ',', '.'), 'class' => 'dash3'],
        ['label' => 'Check-in Hari Ini', 'value' => number_format($checkinToday, 0, ',', '.'), 'class' => 'dash4'],
    ];
    foreach ($cards as $card): ?>
        <div class="col-xl-3 col-sm-6">
            <div class="dash-widget <?= e($card['class']) ?>">
                <div class="dash-widgetcontent">
                    <h5><?= e($card['value']) ?></h5>
                    <h6><?= e($card['label']) ?></h6>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="row">
    <div class="col-xl-8">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Pendapatan 7 Hari Terakhir</span>
                <span class="small text-muted">Total <?= e(money(array_sum($days))) ?></span>
            </div>
            <div class="card-body">
                <div class="d-flex align-items-end justify-content-between" style="height:220px;gap:10px;">
                    <?php foreach ($days as $day => $value): ?>
                        <?php $height = $maxRevenue > 0 ? max(4, (int) round(($value / $maxRevenue) * 190)) : 4; ?>
                        <div class="text-center flex-fill">
                            <div class="small text-muted mb-1" style="font-size:10px;"><?= e(money($value)) ?></div>
                            <div style="height:<?= $height ?>px;background:linear-gradient(180deg,#ff9f43,#ffc078);border-radius:6px 6px 0 0;"
                                 title="<?= e($day) ?>"></div>
                            <div class="small text-muted mt-1"><?= e(date('d/m', strtotime($day))) ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-4">
        <div class="card">
            <div class="card-header">Perlu Tindakan</div>
            <div class="card-body p-0">
                <ul class="list-unstyled mb-0">
                    <li class="d-flex justify-content-between border-bottom px-3 py-3">
                        <span>Pembayaran menunggu verifikasi</span>
                        <a class="font-weight-bold" href="<?= url('/admin/payments') ?>"><?= (int) $summary['pending_payments'] ?></a>
                    </li>
                    <li class="d-flex justify-content-between border-bottom px-3 py-3">
                        <span>Pesanan menunggu verifikasi</span>
                        <a class="font-weight-bold" href="<?= url('/admin/orders?status=awaiting_verification') ?>"><?= (int) $summary['awaiting_verification'] ?></a>
                    </li>
                    <li class="d-flex justify-content-between border-bottom px-3 py-3">
                        <span>Tiket sudah check-in</span>
                        <span class="font-weight-bold"><?= (int) $summary['checked_in'] ?></span>
                    </li>
                    <li class="d-flex justify-content-between px-3 py-3">
                        <span>Jumlah event</span>
                        <span class="font-weight-bold"><?= (int) $summary['events'] ?></span>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-xl-7">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Pesanan Terbaru</span>
                <a class="small" href="<?= url('/admin/orders') ?>">Lihat semua</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table mb-0">
                        <thead>
                            <tr><th>Kode</th><th>Pemesan</th><th>Event</th><th>Total</th><th>Status</th></tr>
                        </thead>
                        <tbody>
                            <?php if ($recentOrders === []): ?>
                                <tr><td colspan="5" class="text-center text-muted py-4">Belum ada pesanan.</td></tr>
                            <?php endif; ?>
                            <?php foreach ($recentOrders as $order): ?>
                                <tr>
                                    <td><a class="etx-mono" href="<?= url('/admin/orders/' . $order['id']) ?>"><?= e($order['code']) ?></a></td>
                                    <td><?= e($order['customer_name']) ?></td>
                                    <td><?= e($order['event_title']) ?></td>
                                    <td><?= e(money($order['total'])) ?></td>
                                    <td><?= status_badge($order['status']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-5">
        <div class="card">
            <div class="card-header">Event Terdekat</div>
            <div class="card-body p-0">
                <ul class="list-unstyled mb-0">
                    <?php if ($upcoming === []): ?>
                        <li class="px-3 py-4 text-center text-muted">Belum ada event aktif.</li>
                    <?php endif; ?>
                    <?php foreach ($upcoming as $event): ?>
                        <li class="d-flex border-bottom px-3 py-3">
                            <img src="<?= e($event->posterUrl()) ?>" alt="" style="width:54px;height:54px;object-fit:cover;border-radius:6px;margin-right:12px;">
                            <div class="flex-fill">
                                <a class="font-weight-bold d-block" href="<?= url('/admin/events/' . $event->id . '/tickets') ?>"><?= e($event->title) ?></a>
                                <span class="small text-muted"><?= e(date_id($event->startDate)) ?> &middot; <?= e($event->city ?: '-') ?></span>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>Penjualan per Event (30 Hari)</span>
        <a class="small" href="<?= url('/admin/reports/events') ?>">Buka laporan</a>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table mb-0">
                <thead>
                    <tr><th>Event</th><th>Tanggal</th><th>Pesanan</th><th>Tiket</th><th>Pendapatan</th></tr>
                </thead>
                <tbody>
                    <?php if ($eventSales === []): ?>
                        <tr><td colspan="5" class="text-center text-muted py-4">Belum ada penjualan lunas.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($eventSales as $row): ?>
                        <tr>
                            <td><?= e($row['title']) ?></td>
                            <td><?= e(date_id($row['start_date'])) ?></td>
                            <td><?= (int) $row['order_count'] ?></td>
                            <td><?= (int) $row['ticket_qty'] ?></td>
                            <td><?= e(money($row['revenue'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
