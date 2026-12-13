<?php /** @var array $users */ ?>
<div class="page-header">
    <div>
        <h3>Manajemen Pengguna</h3>
        <h6>Akun admin, kasir, dan petugas check-in</h6>
    </div>
    <a class="btn btn-added" href="<?= url('/admin/users/create') ?>">+ Tambah Pengguna</a>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table mb-0">
                <thead><tr><th>Pengguna</th><th>Email</th><th class="d-none d-lg-table-cell">Telepon</th><th>Role</th><th>Status</th><th>Aksi</th></tr></thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                        <tr>
                            <td class="etx-user-cell">
                                <div class="d-flex align-items-center">
                                    <img class="etx-avatar-sm mr-2" src="<?= e(base_url($user['avatar'] ?: 'assets/img/profiles/avatar-02.jpg')) ?>" alt="">
                                    <span class="font-weight-bold text-nowrap"><?= e($user['name']) ?></span>
                                </div>
                            </td>
                            <td><?= e($user['email']) ?></td>
                            <td class="d-none d-lg-table-cell"><?= e($user['phone'] ?: '-') ?></td>
                            <td><span class="badges bg-lightpurple"><?= e($user['role_label']) ?></span></td>
                            <td>
                                <span class="badges <?= $user['is_active'] ? 'bg-lightgreen' : 'bg-lightgrey' ?>">
                                    <?= $user['is_active'] ? 'Aktif' : 'Nonaktif' ?>
                                </span>
                            </td>
                            <td>
                                <a class="btn btn-sm btn-outline-primary" href="<?= url('/admin/users/' . $user['id'] . '/edit') ?>">Ubah</a>
                                <form method="post" action="<?= url('/admin/users/' . $user['id'] . '/toggle') ?>" class="d-inline"
                                      onsubmit="return confirm('Ubah status pengguna ini?');">
                                    <?= csrf_field() ?>
                                    <button class="btn btn-sm btn-outline-<?= $user['is_active'] ? 'danger' : 'success' ?>" type="submit">
                                        <?= $user['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
