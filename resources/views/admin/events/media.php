<?php
/** @var \App\Models\Event $event */
/** @var array $attached */
/** @var array $library */
/** @var bool $configured */
$attachedIds = array_map(static fn (array $row): int => (int) $row['id'], $attached);
?>
<div class="page-header">
    <div>
        <h3>Media Event</h3>
        <h6><?= e($event->title) ?> &middot; maksimal <?= \App\Services\MediaService::MAX_PER_EVENT ?> media</h6>
    </div>
    <div>
        <a href="<?= url('/admin/events/' . $event->id . '/edit') ?>" class="btn btn-outline-secondary">Ubah Event</a>
        <a href="<?= url('/admin/events') ?>" class="btn btn-outline-secondary">&larr; Kembali</a>
    </div>
</div>

<?php if (!$configured): ?>
    <div class="alert alert-warning">
        Penyimpanan Cloudinary belum dikonfigurasi. Unggah media lebih dulu di
        <a href="<?= url('/admin/media') ?>">Galeri Media</a> setelah mengisi kredensial di <code>.env</code>.
    </div>
<?php endif; ?>

<div class="row">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Terpasang di Event</span>
                <span class="badge badge-light"><?= count($attached) ?> media</span>
            </div>
            <div class="card-body">
                <?php if ($attached === []): ?>
                    <div class="text-center text-muted py-4">
                        <p class="mb-1">Belum ada media yang ditautkan.</p>
                        <small>Pilih dari galeri di sebelah kanan, lalu klik "Tautkan ke Event".</small>
                    </div>
                <?php else: ?>
                    <div class="etx-media-grid etx-media-grid-sm">
                        <?php foreach ($attached as $item): ?>
                            <div class="etx-media-card">
                                <div class="etx-media-thumb">
                                    <?php if ($item['resource_type'] === 'video'): ?>
                                        <video src="<?= e($item['url']) ?>" muted preload="metadata" playsinline></video>
                                    <?php else: ?>
                                        <img src="<?= e(media_thumb((string) $item['url'], 360)) ?>" alt="" loading="lazy">
                                    <?php endif; ?>
                                </div>
                                <div class="etx-media-body">
                                    <div class="etx-media-name"><?= e((string) ($item['original_name'] ?: $item['public_id'])) ?></div>
                                    <form method="post"
                                          action="<?= url('/admin/events/' . $event->id . '/media/' . $item['id'] . '/detach') ?>">
                                        <?= csrf_field() ?>
                                        <button class="btn btn-sm btn-outline-danger btn-block mt-1" type="submit">Lepas</button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Pilih dari Galeri</span>
                <a class="small" href="<?= url('/admin/media') ?>">Kelola galeri &rarr;</a>
            </div>
            <div class="card-body">
                <?php if ($library === []): ?>
                    <div class="text-center text-muted py-4">
                        <p class="mb-1">Galeri masih kosong.</p>
                        <a href="<?= url('/admin/media') ?>">Unggah media pertama</a>
                    </div>
                <?php else: ?>
                    <form method="post" action="<?= url('/admin/events/' . $event->id . '/media') ?>">
                        <?= csrf_field() ?>
                        <div class="etx-media-picker">
                            <?php foreach ($library as $item): ?>
                                <?php $already = in_array((int) $item['id'], $attachedIds, true); ?>
                                <label class="etx-media-pick <?= $already ? 'is-disabled' : '' ?>">
                                    <input type="checkbox" name="media_ids[]" value="<?= (int) $item['id'] ?>"
                                        <?= $already ? 'disabled' : '' ?>>
                                    <span class="etx-media-pick-thumb">
                                        <?php if ($item['resource_type'] === 'video'): ?>
                                            <video src="<?= e($item['url']) ?>" muted preload="metadata" playsinline></video>
                                            <em class="etx-media-pick-tag"><i class="fas fa-video"></i></em>
                                        <?php else: ?>
                                            <img src="<?= e(media_thumb((string) $item['url'], 240)) ?>" alt="" loading="lazy">
                                        <?php endif; ?>
                                    </span>
                                    <span class="etx-media-pick-name"><?= e((string) ($item['original_name'] ?: $item['public_id'])) ?></span>
                                    <?php if ($already): ?><span class="etx-media-pick-tag">Terpasang</span><?php endif; ?>
                                </label>
                            <?php endforeach; ?>
                        </div>
                        <button class="btn btn-primary btn-block mt-3" type="submit">Tautkan ke Event</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
