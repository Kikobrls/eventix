<?php
/** @var \App\Models\Event $event */
/** @var array $ticketTypes */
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
        <h3>Jenis Tiket</h3>
        <h6><?= e($event->title) ?> &middot; <?= e(date_id($event->startDate)) ?></h6>
    </div>
    <div class="page-btn">
        <a class="btn btn-outline-secondary" href="<?= url('/admin/events/' . $event->id . '/edit') ?>">Ubah Event</a>
        <a class="btn btn-outline-secondary" href="<?= url('/admin/events') ?>">Daftar Event</a>
    </div>
</div>

<div class="row">
    <div class="col-lg-5">
        <div class="card">
            <div class="card-header">Tambah Jenis Tiket</div>
            <div class="card-body">
                <form method="post" action="<?= url('/admin/events/' . $event->id . '/tickets') ?>">
                    <?= csrf_field() ?>
                    <div class="form-group">
                        <label>Nama Tiket <span class="text-danger">*</span></label>
                        <input class="form-control" type="text" name="name" required maxlength="100" placeholder="Contoh: Presale 1">
                    </div>
                    <div class="form-group">
                        <label>Keterangan</label>
                        <textarea class="form-control" name="description" rows="2"></textarea>
                    </div>
                    <div class="row">
                        <div class="col-6">
                            <div class="form-group">
                                <label>Harga (Rp) <span class="text-danger">*</span></label>
                                <input class="form-control" type="number" name="price" min="0" step="1000" value="0" required>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="form-group">
                                <label>Kuota <span class="text-danger">*</span></label>
                                <input class="form-control" type="number" name="quota" min="1" value="100" required>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="form-group">
                                <label>Min / Pesanan</label>
                                <input class="form-control" type="number" name="min_per_order" min="1" value="1">
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="form-group">
                                <label>Maks / Pesanan</label>
                                <input class="form-control" type="number" name="max_per_order" min="1" value="5">
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="form-group">
                                <label>Mulai Jual</label>
                                <input class="form-control" type="datetime-local" name="sales_start">
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="form-group">
                                <label>Akhir Jual</label>
                                <input class="form-control" type="datetime-local" name="sales_end">
                            </div>
                        </div>
                    </div>
                    <div class="custom-control custom-checkbox mb-3">
                        <input type="checkbox" class="custom-control-input" id="newTypeActive" name="is_active" value="1" checked>
                        <label class="custom-control-label" for="newTypeActive">Aktif dijual</label>
                    </div>
                    <input type="hidden" name="sort_order" value="<?= count($ticketTypes) ?>">
                    <button class="btn btn-primary btn-block" type="submit">Tambah Tiket</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card">
            <div class="card-header">Daftar Jenis Tiket</div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table mb-0">
                        <thead><tr><th>Tiket</th><th>Harga</th><th>Kuota</th><th>Terjual</th><th>Status</th><th>Aksi</th></tr></thead>
                        <tbody>
                            <?php if ($ticketTypes === []): ?>
                                <tr><td colspan="6" class="text-center text-muted py-4">Belum ada jenis tiket. Event belum dapat dijual.</td></tr>
                            <?php endif; ?>
                            <?php foreach ($ticketTypes as $type): ?>
                                <tr>
                                    <td>
                                        <span class="font-weight-bold"><?= e($type->name) ?></span>
                                        <div class="small text-muted">min <?= $type->minPerOrder ?> / maks <?= $type->maxPerOrder ?> per pesanan</div>
                                    </td>
                                    <td><?= e(money($type->price)) ?></td>
                                    <td><?= $type->quota ?></td>
                                    <td><?= $type->sold ?> <span class="small text-muted">(sisa <?= $type->available() ?>)</span></td>
                                    <td><span class="badges <?= $type->isActive ? 'bg-lightgreen' : 'bg-lightgrey' ?>"><?= $type->isActive ? 'Aktif' : 'Nonaktif' ?></span></td>
                                    <td>
                                        <button class="btn btn-sm btn-outline-primary" type="button" data-toggle="modal" data-target="#typeModal<?= $type->id ?>">Ubah</button>
                                        <form method="post" action="<?= url('/admin/ticket-types/' . $type->id . '/delete') ?>" class="d-inline" onsubmit="return confirm('Hapus jenis tiket ini?');">
                                            <?= csrf_field() ?>
                                            <button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button>
                                        </form>

                                        <div class="modal fade" id="typeModal<?= $type->id ?>" tabindex="-1">
                                            <div class="modal-dialog">
                                                <form class="modal-content" method="post" action="<?= url('/admin/ticket-types/' . $type->id) ?>">
                                                    <?= csrf_field() ?>
                                                    <div class="modal-header">
                                                        <h5 class="modal-title">Ubah <?= e($type->name) ?></h5>
                                                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                                                    </div>
                                                    <div class="modal-body">
                                                        <div class="form-group">
                                                            <label>Nama</label>
                                                            <input class="form-control" type="text" name="name" value="<?= e($type->name) ?>" required>
                                                        </div>
                                                        <div class="form-group">
                                                            <label>Keterangan</label>
                                                            <textarea class="form-control" name="description" rows="2"><?= e($type->description) ?></textarea>
                                                        </div>
                                                        <div class="row">
                                                            <div class="col-6">
                                                                <div class="form-group">
                                                                    <label>Harga</label>
                                                                    <input class="form-control" type="number" name="price" min="0" step="1000" value="<?= (float) $type->price ?>" required>
                                                                </div>
                                                            </div>
                                                            <div class="col-6">
                                                                <div class="form-group">
                                                                    <label>Kuota</label>
                                                                    <input class="form-control" type="number" name="quota" min="<?= max(1, $type->sold) ?>" value="<?= $type->quota ?>" required>
                                                                </div>
                                                            </div>
                                                            <div class="col-6">
                                                                <div class="form-group">
                                                                    <label>Min / Pesanan</label>
                                                                    <input class="form-control" type="number" name="min_per_order" min="1" value="<?= $type->minPerOrder ?>">
                                                                </div>
                                                            </div>
                                                            <div class="col-6">
                                                                <div class="form-group">
                                                                    <label>Maks / Pesanan</label>
                                                                    <input class="form-control" type="number" name="max_per_order" min="1" value="<?= $type->maxPerOrder ?>">
                                                                </div>
                                                            </div>
                                                            <div class="col-6">
                                                                <div class="form-group">
                                                                    <label>Mulai Jual</label>
                                                                    <input class="form-control" type="datetime-local" name="sales_start" value="<?= e($toLocal($type->salesStart)) ?>">
                                                                </div>
                                                            </div>
                                                            <div class="col-6">
                                                                <div class="form-group">
                                                                    <label>Akhir Jual</label>
                                                                    <input class="form-control" type="datetime-local" name="sales_end" value="<?= e($toLocal($type->salesEnd)) ?>">
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <div class="custom-control custom-checkbox">
                                                            <input type="checkbox" class="custom-control-input" id="typeActive<?= $type->id ?>"
                                                                   name="is_active" value="1" <?= $type->isActive ? 'checked' : '' ?>>
                                                            <label class="custom-control-label" for="typeActive<?= $type->id ?>">Aktif dijual</label>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Batal</button>
                                                        <button type="submit" class="btn btn-primary">Simpan</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
