<?php
/** @var array $items */
/** @var array $filters */
/** @var int $total */
/** @var int $totalBytes */
/** @var int $page */
/** @var int $pages */
/** @var bool $configured */
?>
<div class="page-header">
    <div>
        <h3>Galeri Media</h3>
        <h6>Simpan gambar &amp; video di Cloudinary, lalu tautkan ke event</h6>
    </div>
    <a href="<?= url('/admin/events') ?>" class="btn btn-outline-secondary">&larr; Daftar Event</a>
</div>

<div class="row">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header">Unggah Media</div>
            <div class="card-body">
                <?php if (!$configured): ?>
                    <div class="alert alert-warning small mb-3">
                        Penyimpanan pihak ketiga belum dikonfigurasi. Isi
                        <code>CLOUDINARY_CLOUD_NAME</code>, <code>CLOUDINARY_API_KEY</code>, dan
                        <code>CLOUDINARY_API_SECRET</code> di berkas <code>.env</code>, lalu muat ulang halaman.
                    </div>
                <?php endif; ?>
                <form method="post" action="<?= url('/admin/media') ?>" enctype="multipart/form-data">
                    <?= csrf_field() ?>
                    <div class="form-group">
                        <label class="small font-weight-bold">Pilih berkas</label>
                        <input type="file" name="files[]" class="form-control-file" multiple
                               accept=".jpg,.jpeg,.png,.webp,.gif,.mp4,.webm,.mov" <?= $configured ? '' : 'disabled' ?>>
                    </div>
                    <ul class="small text-muted pl-3 mb-3">
                        <li>Gambar: JPG, PNG, WEBP, GIF — maks 5 MB.</li>
                        <li>Video: MP4, WEBM, MOV — maks 50 MB.</li>
                        <li>Bisa pilih beberapa berkas sekaligus.</li>
                    </ul>
                    <button class="btn btn-primary btn-block" type="submit" <?= $configured ? '' : 'disabled' ?>>
                        Unggah ke Cloudinary
                    </button>
                </form>
                <hr>
                <div class="d-flex justify-content-between small text-muted">
                    <span>Total media</span><strong><?= (int) $total ?> berkas</strong>
                </div>
                <div class="d-flex justify-content-between small text-muted">
                    <span>Ruang terpakai</span><strong><?= e(filesize_label((int) $totalBytes)) ?></strong>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card">
            <div class="card-body">
                <form method="get" action="<?= url('/admin/media') ?>" class="filters mb-3">
                    <div class="form-group">
                        <label class="small">Cari</label>
                        <input type="search" name="q" value="<?= e($filters['q']) ?>" class="form-control" placeholder="Nama berkas">
                    </div>
                    <div class="form-group">
                        <label class="small">Jenis</label>
                        <select name="resource_type" class="form-control">
                            <option value="">Semua</option>
                            <option value="image" <?= $filters['resource_type'] === 'image' ? 'selected' : '' ?>>Gambar</option>
                            <option value="video" <?= $filters['resource_type'] === 'video' ? 'selected' : '' ?>>Video</option>
                        </select>
                    </div>
                    <button class="btn btn-primary" type="submit">Filter</button>
                    <a class="btn btn-outline-secondary" href="<?= url('/admin/media') ?>">Reset</a>
                </form>

                <?php if ($items === []): ?>
                    <div class="text-center text-muted py-5">
                        <p class="mb-1">Belum ada media di galeri.</p>
                        <small>Unggah gambar atau video lewat panel di sebelah kiri.</small>
                    </div>
                <?php else: ?>
                    <div class="etx-media-grid">
                        <?php foreach ($items as $item): ?>
                            <div class="etx-media-card">
                                <div class="etx-media-thumb">
                                    <?php if ($item['resource_type'] === 'video'): ?>
                                        <video src="<?= e($item['url']) ?>" muted preload="metadata" playsinline></video>
                                        <span class="etx-media-type"><i class="fas fa-video"></i> Video</span>
                                    <?php else: ?>
                                        <img src="<?= e(media_thumb((string) $item['url'], 400)) ?>" alt="<?= e((string) $item['original_name']) ?>" loading="lazy">
                                        <span class="etx-media-type"><i class="fas fa-image"></i> Gambar</span>
                                    <?php endif; ?>
                                </div>
                                <div class="etx-media-body">
                                    <div class="etx-media-name" title="<?= e((string) $item['original_name']) ?>">
                                        <?= e((string) ($item['original_name'] ?: $item['public_id'])) ?>
                                    </div>
                                    <div class="small text-muted">
                                        <?= e(filesize_label((int) $item['bytes'])) ?>
                                        <?php if ($item['width'] && $item['height']): ?>
                                            &middot; <?= (int) $item['width'] ?>×<?= (int) $item['height'] ?>
                                        <?php endif; ?>
                                        <?php if ($item['duration']): ?>
                                            &middot; <?= gmdate('i:s', (int) $item['duration']) ?>
                                        <?php endif; ?>
                                    </div>
                                    <div class="etx-media-actions">
                                        <button type="button" class="btn btn-sm btn-outline-secondary etx-copy"
                                                data-url="<?= e($item['url']) ?>" title="Salin URL">
                                            <i class="fas fa-link"></i>
                                        </button>
                                        <a class="btn btn-sm btn-outline-primary" href="<?= e($item['url']) ?>" target="_blank" rel="noopener" title="Buka">
                                            <i class="fas fa-external-link-alt"></i>
                                        </a>
                                        <form method="post" action="<?= url('/admin/media/' . $item['id'] . '/delete') ?>"
                                              onsubmit="return confirm('Hapus media ini dari galeri dan Cloudinary?');">
                                            <?= csrf_field() ?>
                                            <button class="btn btn-sm btn-outline-danger" type="submit" title="Hapus">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <?php if ($pages > 1): ?>
                        <nav class="mt-3">
                            <ul class="pagination pagination-sm mb-0">
                                <?php for ($i = 1; $i <= $pages; $i++): ?>
                                    <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                                        <a class="page-link" href="<?= url('/admin/media?' . http_build_query(array_filter([
                                            'q' => $filters['q'],
                                            'resource_type' => $filters['resource_type'],
                                            'page' => $i,
                                        ]))) ?>"><?= $i ?></a>
                                    </li>
                                <?php endfor; ?>
                            </ul>
                        </nav>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php $pageScripts = <<<'HTML'
<script>
document.querySelectorAll('.etx-copy').forEach(function (btn) {
    btn.addEventListener('click', function () {
        var url = btn.dataset.url || '';
        var done = function () {
            var old = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-check"></i>';
            setTimeout(function () { btn.innerHTML = old; }, 1200);
        };
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(url).then(done, function () { window.prompt('Salin URL media:', url); });
        } else {
            window.prompt('Salin URL media:', url);
        }
    });
});
</script>
HTML;
?>
