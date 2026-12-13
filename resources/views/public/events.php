<?php
/** @var array $events */
/** @var array $categories */
/** @var array $filters */
/** @var int $page */
/** @var int $pages */
/** @var int $total */
$categories = array_values(array_filter($categories, static fn ($c) => (int) $c['is_active'] === 1));
?>
<div class="d-flex justify-content-between align-items-end mb-4">
    <div>
        <h2 class="etx-section-title">Semua Event</h2>
        <p class="etx-section-sub mb-0"><?= number_format($total, 0, ',', '.') ?> event ditemukan</p>
    </div>
</div>

<form class="etx-card mb-4" method="get" action="<?= url('/events') ?>">
    <div class="row">
        <div class="col-12 col-md-6 col-lg-4 mb-2">
            <label class="small font-weight-bold">Cari</label>
            <input class="form-control" type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="Nama event, kota, venue">
        </div>
        <div class="col-12 col-md-6 col-lg-3 mb-2">
            <label class="small font-weight-bold">Kategori</label>
            <select class="form-control" name="category">
                <option value="">Semua kategori</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= e($category['slug']) ?>" <?= $filters['category'] === $category['slug'] ? 'selected' : '' ?>><?= e($category['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-6 col-md-4 col-lg-2 mb-2">
            <label class="small font-weight-bold">Tanggal</label>
            <input class="form-control" type="date" name="date" value="<?= e($filters['date']) ?>">
        </div>
        <div class="col-6 col-md-4 col-lg-2 mb-2">
            <label class="small font-weight-bold">Ketersediaan</label>
            <select class="form-control" name="availability">
                <option value="">Semua</option>
                <option value="available" <?= $filters['availability'] === 'available' ? 'selected' : '' ?>>Masih tersedia</option>
            </select>
        </div>
        <div class="col-12 col-md-4 col-lg-1 mb-2 d-flex align-items-end">
            <button class="btn etx-btn-primary btn-block" type="submit">Filter</button>
        </div>
    </div>
</form>

<div class="row">
    <?php if ($events === []): ?>
        <div class="col-12">
            <div class="etx-card text-center py-5">
                <h5 class="mb-2">Tidak ada event yang cocok</h5>
                <p class="text-muted mb-0">Coba ubah kata kunci atau filter pencarian.</p>
            </div>
        </div>
    <?php endif; ?>
    <?php foreach ($events as $event): ?>
        <div class="col-md-6 col-lg-4 mb-4">
            <?php require BASE_PATH . '/resources/views/partials/event-card.php'; ?>
        </div>
    <?php endforeach; ?>
</div>

<?php if ($pages > 1): ?>
<nav class="mt-2">
    <ul class="pagination justify-content-center">
        <?php for ($i = 1; $i <= $pages; $i++): ?>
            <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                <a class="page-link" href="<?= url('/events?' . http_build_query(array_filter($filters) + ['page' => $i])) ?>"><?= $i ?></a>
            </li>
        <?php endfor; ?>
    </ul>
</nav>
<?php endif; ?>
