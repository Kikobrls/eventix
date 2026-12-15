<?php
/** @var array $events */
/** @var array $categories */
/** @var array $filters */
?>
<div class="page-header">
    <div>
        <h3>Manajemen Event</h3>
        <h6>Kelola data event, jadwal, poster, dan status publikasi</h6>
    </div>
    <a href="<?= url('/admin/events/create') ?>" class="btn btn-added">+ Tambah Event</a>
</div>

<div class="card">
    <div class="card-body">
        <form method="get" action="<?= url('/admin/events') ?>" class="filters mb-3">
            <div class="form-group">
                <label class="small">Cari</label>
                <input type="search" name="q" value="<?= e($filters['q']) ?>" class="form-control" placeholder="Judul event">
            </div>
            <div class="form-group">
                <label class="small">Status</label>
                <select name="status" class="form-control">
                    <option value="">Semua</option>
                    <?php foreach (['draft', 'published', 'ongoing', 'completed', 'cancelled'] as $status): ?>
                        <option value="<?= $status ?>" <?= $filters['status'] === $status ? 'selected' : '' ?>><?= e(status_label($status)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="small">Kategori</label>
                <select name="category_id" class="form-control">
                    <option value="">Semua</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= (int) $category['id'] ?>" <?= (string) $filters['category_id'] === (string) $category['id'] ? 'selected' : '' ?>><?= e($category['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button class="btn btn-primary" type="submit">Filter</button>
            <a class="btn btn-outline-secondary" href="<?= url('/admin/events') ?>">Reset</a>
        </form>

        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr><th>Event</th><th class="d-none d-lg-table-cell">Kategori</th><th>Jadwal</th><th>Tiket</th><th class="d-none d-lg-table-cell">Pendapatan</th><th>Status</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                    <?php if ($events === []): ?>
                        <tr><td colspan="7" class="text-center text-muted py-4">Tidak ada event yang cocok.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($events as $event): ?>
                        <tr>
                            <td class="etx-cell-wrap">
                                <div class="d-flex align-items-center">
                                    <img src="<?= e(preg_match('#^https?://#i', (string) $event['poster']) ? $event['poster'] : base_url($event['poster'] ?: 'assets/img/product/noimage.png')) ?>"
                                         alt="" style="width:46px;height:46px;object-fit:cover;border-radius:6px;margin-right:10px;">
                                    <div>
                                        <a class="font-weight-bold" href="<?= url('/admin/events/' . $event['id'] . '/tickets') ?>"><?= e($event['title']) ?></a>
                                        <div class="small text-muted"><?= e($event['venue_name'] ?: '-') ?>, <?= e($event['city'] ?: '-') ?></div>
                                    </div>
                                </div>
                            </td>
                            <td class="d-none d-lg-table-cell text-nowrap"><?= e($event['category_name']) ?></td>
                            <td>
                                <div class="small text-nowrap"><?= e(date_id($event['start_date'])) ?></div>
                                <div class="small text-muted text-nowrap">s/d <?= e(date_id($event['end_date'])) ?></div>
                            </td>
                            <td class="text-nowrap"><?= (int) $event['ticket_type_count'] ?> jenis</td>
                            <td class="d-none d-lg-table-cell"><?= e(money($event['revenue'])) ?></td>
                            <td><?= status_badge($event['status']) ?></td>
                            <td>
                                <div class="etx-row-actions">
                                    <a class="btn btn-sm btn-outline-primary" href="<?= url('/admin/events/' . $event['id'] . '/edit') ?>">Ubah</a>
                                    <a class="btn btn-sm btn-outline-secondary" href="<?= url('/admin/events/' . $event['id'] . '/tickets') ?>">Tiket</a>
                                    <a class="btn btn-sm btn-outline-secondary" href="<?= url('/admin/events/' . $event['id'] . '/media') ?>">Media</a>
                                    <div class="dropdown">
                                        <button class="btn btn-sm btn-outline-dark dropdown-toggle" type="button" data-bs-toggle="dropdown">Status</button>
                                        <div class="dropdown-menu">
                                            <?php foreach (['draft', 'published', 'ongoing', 'completed', 'cancelled'] as $status): ?>
                                                <form method="post" action="<?= url('/admin/events/' . $event['id'] . '/status') ?>">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="status" value="<?= $status ?>">
                                                    <button type="submit" class="dropdown-item <?= $event['status'] === $status ? 'active' : '' ?>"><?= e(status_label($status)) ?></button>
                                                </form>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                    <form method="post" action="<?= url('/admin/events/' . $event['id'] . '/delete') ?>" onsubmit="return confirm('Hapus event ini?');">
                                        <?= csrf_field() ?>
                                        <button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
