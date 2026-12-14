<?php
/** @var array $profile */
$errors = errors();
$value = static fn (string $key, string $default = ''): string => (string) old($key, $default);
?>
<div class="page-header">
    <div>
        <h3>Profil Saya</h3>
        <h6>Kelola informasi akun dan password</h6>
    </div>
</div>

<?php if ($errors !== []): ?>
    <div class="alert alert-danger">
        <ul class="mb-0 pl-3"><?php foreach ($errors as $message): ?><li><?= e($message) ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>

<div class="row">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header">Informasi Akun</div>
            <div class="card-body">
                <form method="post" action="<?= url('/profile') ?>">
                    <?= csrf_field() ?>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Nama <span class="text-danger">*</span></label>
                                <input class="form-control" type="text" name="name" maxlength="100" required
                                       value="<?= e($value('name', (string) $profile['name'])) ?>">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Email <span class="text-danger">*</span></label>
                                <input class="form-control" type="email" name="email" maxlength="150" required
                                       value="<?= e($value('email', (string) $profile['email'])) ?>">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Telepon</label>
                                <input class="form-control" type="text" name="phone" maxlength="25"
                                       value="<?= e($value('phone', (string) ($profile['phone'] ?? ''))) ?>">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Avatar (path)</label>
                                <input class="form-control" type="text" name="avatar" maxlength="255"
                                       value="<?= e($value('avatar', (string) ($profile['avatar'] ?? ''))) ?>">
                                <small class="text-muted">Contoh: assets/img/profiles/avatar-02.jpg</small>
                            </div>
                        </div>
                    </div>
                    <button class="btn btn-primary" type="submit">Simpan Profil</button>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-header">Ubah Password</div>
            <div class="card-body">
                <form method="post" action="<?= url('/profile/password') ?>">
                    <?= csrf_field() ?>
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Password Saat Ini <span class="text-danger">*</span></label>
                                <input class="form-control" type="password" name="current_password" required autocomplete="current-password">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Password Baru <span class="text-danger">*</span></label>
                                <input class="form-control" type="password" name="password" minlength="8" required autocomplete="new-password">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Konfirmasi Password <span class="text-danger">*</span></label>
                                <input class="form-control" type="password" name="password_confirmation" minlength="8" required autocomplete="new-password">
                            </div>
                        </div>
                    </div>
                    <button class="btn btn-primary" type="submit">Ubah Password</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card">
            <div class="card-header">Ringkasan Akun</div>
            <div class="card-body">
                <div class="d-flex align-items-center mb-3">
                    <img class="rounded-circle mr-3" width="56" height="56" alt=""
                         src="<?= e(base_url((string) ($profile['avatar'] ?: 'assets/img/profiles/avatar-02.jpg'))) ?>">
                    <div>
                        <p class="font-weight-bold mb-0"><?= e($profile['name']) ?></p>
                        <p class="small text-muted mb-0"><?= e($profile['role_label'] ?? $profile['role'] ?? '') ?></p>
                    </div>
                </div>
                <div class="d-flex justify-content-between mb-2"><span class="text-muted">Email</span><span><?= e($profile['email']) ?></span></div>
                <div class="d-flex justify-content-between mb-2"><span class="text-muted">Telepon</span><span><?= e($profile['phone'] ?: '-') ?></span></div>
                <div class="d-flex justify-content-between mb-2"><span class="text-muted">Login terakhir</span><span><?= e($profile['last_login_at'] ? datetime_id($profile['last_login_at']) : '-') ?></span></div>
                <div class="d-flex justify-content-between"><span class="text-muted">Akun dibuat</span><span><?= e(datetime_id($profile['created_at'])) ?></span></div>
            </div>
        </div>
    </div>
</div>
