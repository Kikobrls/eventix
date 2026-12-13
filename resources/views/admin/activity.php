<?php /** @var array $logs */ ?>
<div class="page-header">
    <div>
        <h3>Riwayat Aktivitas</h3>
        <h6>Jejak audit tindakan administratif dan operasional</h6>
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table mb-0">
                <thead><tr><th>Waktu</th><th>Pengguna</th><th>Aksi</th><th>Deskripsi</th><th>IP</th></tr></thead>
                <tbody>
                    <?php if ($logs === []): ?>
                        <tr><td colspan="5" class="text-center text-muted py-4">Belum ada aktivitas tercatat.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($logs as $log): ?>
                        <tr>
                            <td class="small text-muted"><?= e(datetime_id($log['created_at'])) ?></td>
                            <td><?= e($log['user_name'] ?: 'Sistem/Publik') ?></td>
                            <td><span class="badges bg-lightpurple"><?= e($log['action']) ?></span></td>
                            <td><?= e($log['description']) ?></td>
                            <td class="small text-muted"><?= e($log['ip'] ?: '-') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
