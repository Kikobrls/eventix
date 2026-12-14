<?php
/** @var array|null $user */
/** @var array $roles */
$errors = errors();
$isEdit = $user !== null;
$field = static function (string $key, string $fallback = '') use ($isEdit, $user) {
    $old = old($key, null);
    if ($old !== null && $old !== '') {
        return $old;
    }
    if ($isEdit) {
        return $user[$key] ?? $fallback;
    }
    return $fallback;
};
?>
<div class="page-header">
    <div>
        <h3><?= $isEdit ? 'Ubah Pengguna' : 'Tambah Pengguna' ?></h3>
        <h6><?= $isEdit ? e($user['name']) : 'Buat akun internal baru' ?></h6>
    </div>
    <a class="btn btn-outline-secondary" href="<?= url('/admin/users') ?>">&larr; Kembali</a>
</div>

<?php if ($errors !== []): ?>
    <div class="alert alert-danger">
        <ul class="mb-0 pl-3"><?php foreach ($errors as $message): ?><li><?= e($message) ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>

<div class="row">
    <div class="col-lg-8">
        <form method="post" action="<?= $isEdit ? url('/admin/users/' . $user['id']) : url('/admin/users') ?>">
            <?= csrf_field() ?>
            <div class="card">
                <div class="card-header">Data Pengguna</div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Nama <span class="text-danger">*</span></label>
                                <input class="form-control" type="text" name="name" value="<?= e($field('name')) ?>" required maxlength="120">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Email <span class="text-danger">*</span></label>
                                <input class="form-control" type="email" name="email" value="<?= e($field('email')) ?>" required maxlength="150">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Telepon</label>
                                <input class="form-control" type="text" name="phone" value="<?= e($field('phone')) ?>" maxlength="25">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Role <span class="text-danger">*</span></label>
                                <select name="role_id" class="form-control" required>
                                    <option value="">Pilih role</option>
                                    <?php foreach ($roles as $role): ?>
                                        <option value="<?= (int) $role['id'] ?>" <?= (string) $field('role_id') === (string) $role['id'] ? 'selected' : '' ?>>
                                            <?= e($role['label']) ?> (<?= e($role['name']) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label><?= $isEdit ? 'Password Baru' : 'Password' ?> <?= $isEdit ? '' : '<span class="text-danger">*</span>' ?></label>
                                <input class="form-control" type="password" name="password" minlength="8" <?= $isEdit ? '' : 'required' ?>
                                       placeholder="<?= $isEdit ? 'Kosongkan jika tidak diubah' : 'Minimal 8 karakter' ?>">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Avatar (path)</label>
                                <input class="form-control" type="text" name="avatar" value="<?= e($field('avatar', 'assets/img/profiles/avatar-02.jpg')) ?>">
                                <small class="text-muted">Contoh: assets/img/profiles/avatar-02.jpg</small>
                            </div>
                        </div>
                    </div>
                    <div class="form-check">
                        <input type="checkbox" class="form-check-input" id="userActive" name="is_active" value="1"
                            <?= $field('is_active', '1') ? 'checked' : '' ?>>
                        <label class="form-check-label" for="userActive">Akun aktif</label>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">Penugasan Event</div>
                <div class="card-body">
                    <p class="small text-muted">Khusus role Petugas Check-in. Petugas hanya dapat memindai tiket untuk event yang dipilih.</p>
                    <?php if ($events === []): ?>
                        <p class="small text-muted mb-0">Belum ada event.</p>
                    <?php else: ?>
                        <div class="row">
                            <?php foreach ($events as $event): ?>
                                <div class="col-md-6">
                                    <div class="form-check mb-2">
                                        <input type="checkbox" class="form-check-input" id="event<?= (int) $event['id'] ?>"
                                               name="event_ids[]" value="<?= (int) $event['id'] ?>"
                                               <?= in_array((int) $event['id'], $assignedEventIds ?? [], true) ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="event<?= (int) $event['id'] ?>">
                                            <?= e($event['title']) ?>
                                            <span class="small text-muted d-block"><?= e(date_id($event['start_date'])) ?> &middot; <?= e(status_label($event['status'])) ?></span>
                                        </label>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            <button class="btn btn-primary" type="submit"><?= $isEdit ? 'Simpan Perubahan' : 'Simpan Pengguna' ?></button>
        </form>
    </div>
</div>
