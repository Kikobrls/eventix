<?php /** @var array $categories */ ?>
<div class="page-header">
    <div>
        <h3>Kategori Event</h3>
        <h6>Klasifikasi event pada katalog publik</h6>
    </div>
</div>

<div class="row">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header">Tambah Kategori</div>
            <div class="card-body">
                <form method="post" action="<?= url('/admin/categories') ?>">
                    <?= csrf_field() ?>
                    <div class="form-group">
                        <label>Nama <span class="text-danger">*</span></label>
                        <input class="form-control" type="text" name="name" required maxlength="80">
                    </div>
                    <div class="form-group">
                        <label>Slug</label>
                        <input class="form-control" type="text" name="slug" placeholder="otomatis dari nama" maxlength="90">
                    </div>
                    <div class="form-group">
                        <label>Deskripsi</label>
                        <textarea class="form-control" name="description" rows="3"></textarea>
                    </div>
                    <div class="custom-control custom-checkbox mb-3">
                        <input type="checkbox" class="custom-control-input" id="newActive" name="is_active" value="1" checked>
                        <label class="custom-control-label" for="newActive">Aktif</label>
                    </div>
                    <button class="btn btn-primary btn-block" type="submit">Simpan Kategori</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">Daftar Kategori</div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table mb-0">
                        <thead><tr><th>Nama</th><th>Slug</th><th>Event</th><th>Status</th><th>Aksi</th></tr></thead>
                        <tbody>
                            <?php if ($categories === []): ?>
                                <tr><td colspan="5" class="text-center text-muted py-4">Belum ada kategori.</td></tr>
                            <?php endif; ?>
                            <?php foreach ($categories as $category): ?>
                                <tr>
                                    <td>
                                        <span class="font-weight-bold"><?= e($category['name']) ?></span>
                                        <?php if ($category['description']): ?>
                                            <div class="small text-muted"><?= e($category['description']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="etx-mono small"><?= e($category['slug']) ?></td>
                                    <td><?= (int) $category['event_count'] ?></td>
                                    <td>
                                        <span class="badges <?= $category['is_active'] ? 'bg-lightgreen' : 'bg-lightgrey' ?>">
                                            <?= $category['is_active'] ? 'Aktif' : 'Nonaktif' ?>
                                        </span>
                                    </td>
                                    <td>
                                        <button class="btn btn-sm btn-outline-primary" type="button"
                                                data-toggle="modal" data-target="#catModal<?= (int) $category['id'] ?>">Ubah</button>
                                        <form method="post" action="<?= url('/admin/categories/' . $category['id'] . '/delete') ?>" class="d-inline"
                                              onsubmit="return confirm('Hapus kategori ini?');">
                                            <?= csrf_field() ?>
                                            <button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button>
                                        </form>

                                        <div class="modal fade" id="catModal<?= (int) $category['id'] ?>" tabindex="-1">
                                            <div class="modal-dialog">
                                                <form class="modal-content" method="post" action="<?= url('/admin/categories/' . $category['id']) ?>">
                                                    <?= csrf_field() ?>
                                                    <div class="modal-header">
                                                        <h5 class="modal-title">Ubah Kategori</h5>
                                                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                                                    </div>
                                                    <div class="modal-body">
                                                        <div class="form-group">
                                                            <label>Nama</label>
                                                            <input class="form-control" type="text" name="name" value="<?= e($category['name']) ?>" required>
                                                        </div>
                                                        <div class="form-group">
                                                            <label>Slug</label>
                                                            <input class="form-control" type="text" name="slug" value="<?= e($category['slug']) ?>">
                                                        </div>
                                                        <div class="form-group">
                                                            <label>Deskripsi</label>
                                                            <textarea class="form-control" name="description" rows="3"><?= e($category['description']) ?></textarea>
                                                        </div>
                                                        <div class="custom-control custom-checkbox">
                                                            <input type="checkbox" class="custom-control-input" id="catActive<?= (int) $category['id'] ?>"
                                                                   name="is_active" value="1" <?= $category['is_active'] ? 'checked' : '' ?>>
                                                            <label class="custom-control-label" for="catActive<?= (int) $category['id'] ?>">Aktif</label>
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
