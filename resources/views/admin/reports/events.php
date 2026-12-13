<?php
/** @var string $from */
/** @var string $to */
/** @var array $rows */
/** @var array $ticketTypes */
?>
<div class="page-header">
    <div>
        <h3>Laporan Event</h3>
        <h6>Performa penjualan per event dan per jenis tiket</h6>
    </div>
    <div class="page-btn">
        <a class="btn btn-outline-secondary" href="<?= url('/admin/reports/export?' . http_build_query(['type' => 'events', 'from' => $from, 'to' => $to])) ?>">Ekspor Event</a>
        <a class="btn btn-outline-secondary" href="<?= url('/admin/reports/export?' . http_build_query(['type' => 'ticket-types', 'from' => $from, 'to' => $to])) ?>">Ekspor Jenis Tiket</a>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <form method="get" action="<?= url('/admin/reports/events') ?>" class="filters">
            <div class="form-group">
                <label class="small">Dari</label>
                <input class="form-control" type="date" name="from" value="<?= e($from) ?>">
            </div>
            <div class="form-group">
                <label class="small">Sampai</label>
                <input class="form-control" type="date" name="to" value="<?= e($to) ?>">
            </div>
            <button class="btn btn-primary" type="submit">Tampilkan</button>
            <a class="btn btn-outline-secondary" href="<?= url('/admin/reports/sales') ?>">Laporan Penjualan</a>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header">Penjualan per Event</div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table mb-0">
                <thead><tr><th>Event</th><th>Tanggal Mulai</th><th>Pesanan</th><th>Tiket</th><th>Pendapatan</th></tr></thead>
                <tbody>
                    <?php if ($rows === []): ?>
                        <tr><td colspan="5" class="text-center text-muted py-4">Belum ada penjualan pada periode ini.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <td class="font-weight-bold"><?= e($row['title']) ?></td>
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

<div class="card">
    <div class="card-header">Penjualan per Jenis Tiket</div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table mb-0">
                <thead><tr><th>Jenis Tiket</th><th>Event</th><th>Terjual</th><th>Pendapatan</th></tr></thead>
                <tbody>
                    <?php if ($ticketTypes === []): ?>
                        <tr><td colspan="4" class="text-center text-muted py-4">Belum ada data jenis tiket.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($ticketTypes as $row): ?>
                        <tr>
                            <td><?= e($row['name']) ?></td>
                            <td><?= e($row['event_title']) ?></td>
                            <td><?= (int) $row['qty'] ?></td>
                            <td><?= e(money($row['revenue'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
