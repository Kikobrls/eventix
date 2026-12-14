<?php
/** @var \App\Models\Event|null $event */
/** @var array $categories */
$errors = errors();
$isEdit = $event !== null;
$value = static function (string $key, ?string $fallback = null) use ($isEdit, $event) {
    $old = old($key, null);
    if ($old !== null && $old !== '') {
        return $old;
    }
    if ($isEdit && $event !== null) {
        // Model Event memakai properti camelCase (startDate), sedangkan form
        // memakai nama kolom snake_case (start_date).
        $property = lcfirst(str_replace('_', '', ucwords($key, '_')));
        $current = $event->{$property} ?? null;
        if ($current !== null && $current !== '') {
            return $current;
        }
    }
    return $fallback;
};
$toLocal = static function (?string $datetime): string {
    if (!$datetime) {
        return '';
    }
    $ts = strtotime($datetime);
    return $ts ? date('Y-m-d\TH:i', $ts) : '';
};
?>
<div class="page-header">
    <div>
        <h3><?= $isEdit ? 'Ubah Event' : 'Tambah Event' ?></h3>
        <h6><?= $isEdit ? e($event->title) : 'Lengkapi informasi event yang akan dijual' ?></h6>
    </div>
    <a href="<?= url('/admin/events') ?>" class="btn btn-outline-secondary">&larr; Kembali</a>
</div>

<?php if ($errors !== []): ?>
    <div class="alert alert-danger">
        <strong>Periksa data berikut:</strong>
        <ul class="mb-0 pl-3"><?php foreach ($errors as $message): ?><li><?= e($message) ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>

<form method="post" enctype="multipart/form-data"
      action="<?= $isEdit ? url('/admin/events/' . $event->id) : url('/admin/events') ?>">
    <?= csrf_field() ?>
    <div class="row">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">Informasi Event</div>
                <div class="card-body">
                    <div class="form-group">
                        <label>Judul Event <span class="text-danger">*</span></label>
                        <input class="form-control" type="text" name="title" value="<?= e($value('title')) ?>" required maxlength="180">
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Kategori <span class="text-danger">*</span></label>
                                <select name="category_id" class="form-control" required>
                                    <option value="">Pilih kategori</option>
                                    <?php foreach ($categories as $category): ?>
                                        <option value="<?= (int) $category['id'] ?>"
                                            <?= (string) $value('category_id') === (string) $category['id'] ? 'selected' : '' ?>>
                                            <?= e($category['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Penyelenggara</label>
                                <input class="form-control" type="text" name="organizer" value="<?= e($value('organizer')) ?>" maxlength="150">
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Deskripsi</label>
                        <textarea class="form-control" name="description" rows="6"><?= e($value('description')) ?></textarea>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Nama Venue</label>
                                <input class="form-control" type="text" name="venue_name" value="<?= e($value('venue_name')) ?>" maxlength="150">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Kota</label>
                                <input class="form-control" type="text" name="city" value="<?= e($value('city')) ?>" maxlength="80">
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Alamat Lengkap</label>
                        <textarea class="form-control" name="address" rows="2"><?= e($value('address')) ?></textarea>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">Jadwal</div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Mulai Event <span class="text-danger">*</span></label>
                                <input class="form-control" type="datetime-local" name="start_date" value="<?= e($toLocal($value('start_date'))) ?>" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Selesai Event <span class="text-danger">*</span></label>
                                <input class="form-control" type="datetime-local" name="end_date" value="<?= e($toLocal($value('end_date'))) ?>" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Mulai Penjualan <span class="text-danger">*</span></label>
                                <input class="form-control" type="datetime-local" name="sales_start" value="<?= e($toLocal($value('sales_start'))) ?>" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Akhir Penjualan <span class="text-danger">*</span></label>
                                <input class="form-control" type="datetime-local" name="sales_end" value="<?= e($toLocal($value('sales_end'))) ?>" required>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card">
                <div class="card-header">Publikasi</div>
                <div class="card-body">
                    <div class="form-group">
                        <label>Status</label>
                        <select name="status" class="form-control">
                            <?php foreach (['draft', 'published', 'ongoing', 'completed', 'cancelled'] as $status): ?>
                                <option value="<?= $status ?>" <?= $value('status', 'draft') === $status ? 'selected' : '' ?>><?= e(status_label($status)) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-check mb-3">
                        <input type="checkbox" class="form-check-input" id="isFeatured" name="is_featured" value="1"
                            <?= $value('is_featured', '0') ? 'checked' : '' ?>>
                        <label class="form-check-label" for="isFeatured">Tampilkan sebagai event unggulan</label>
                    </div>
                    <div class="form-group">
                        <label>Poster</label>
                        <?php if ($isEdit && $event->poster): ?>
                            <div class="mb-2">
                                <img src="<?= e($event->posterUrl()) ?>" alt="" style="width:100%;border-radius:8px;">
                            </div>
                        <?php endif; ?>
                        <input type="file" name="poster" class="form-control-file" accept=".jpg,.jpeg,.png,.webp">
                        <small class="text-muted">JPG/PNG/WEBP maksimal 3 MB.</small>
                    </div>
                    <button class="btn btn-primary btn-block" type="submit"><?= $isEdit ? 'Simpan Perubahan' : 'Simpan Event' ?></button>
                    <?php if ($isEdit): ?>
                        <a class="btn btn-outline-secondary btn-block" href="<?= url('/admin/events/' . $event->id . '/tickets') ?>">Kelola Jenis Tiket</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</form>
