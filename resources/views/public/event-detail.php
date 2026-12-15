<?php
/** @var \App\Models\Event $event */
/** @var array $ticketTypes */
/** @var array $related */
$salesOpen = $event->salesWindowOpen();
?>
<nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb bg-transparent p-0 small">
        <li class="breadcrumb-item"><a href="<?= url('/') ?>">Beranda</a></li>
        <li class="breadcrumb-item"><a href="<?= url('/events') ?>">Event</a></li>
        <li class="breadcrumb-item active"><?= e($event->title) ?></li>
    </ol>
</nav>

<div class="row">
    <div class="col-lg-8">
        <img class="etx-detail-cover mb-4" src="<?= e($event->posterUrl()) ?>" alt="<?= e($event->title) ?>">
        <div class="etx-card">
            <span class="etx-badge mb-2"><?= e($event->categoryName ?? 'Event') ?></span>
            <h1 class="h3 font-weight-bold mt-2"><?= e($event->title) ?></h1>
            <div class="row mt-3">
                <div class="col-sm-6">
                    <div class="etx-meta"><img src="<?= asset('img/icons/datepicker.svg') ?>" alt=""><?= e($event->dateRangeLabel()) ?></div>
                    <div class="etx-meta"><img src="<?= asset('img/icons/places.svg') ?>" alt=""><?= e($event->venueName ?: '-') ?></div>
                </div>
                <div class="col-sm-6">
                    <div class="etx-meta"><img src="<?= asset('img/icons/places.svg') ?>" alt=""><?= e($event->address ?: '-') ?>, <?= e($event->city ?: '-') ?></div>
                    <div class="etx-meta"><img src="<?= asset('img/icons/users1.svg') ?>" alt=""><?= e($event->organizer ?: '-') ?></div>
                </div>
            </div>
            <hr>
            <h5 class="font-weight-bold mb-3">Tentang Event</h5>
            <div class="text-muted" style="white-space:pre-line;line-height:1.8;"><?= e($event->description ?: 'Deskripsi belum tersedia.') ?></div>
            <?php if (!empty($media)): ?>
                <hr>
                <h5 class="font-weight-bold mb-3">Galeri Event</h5>
                <div class="etx-gallery">
                    <?php foreach ($media as $item): ?>
                        <?php if ($item['resource_type'] === 'video'): ?>
                            <div class="etx-gallery-item etx-gallery-video">
                                <video src="<?= e($item['url']) ?>" controls preload="metadata" playsinline></video>
                            </div>
                        <?php else: ?>
                            <a class="etx-gallery-item" href="<?= e($item['url']) ?>" target="_blank" rel="noopener">
                                <img src="<?= e(media_thumb((string) $item['url'], 640)) ?>" alt="<?= e((string) ($item['original_name'] ?? 'Galeri event')) ?>" loading="lazy">
                            </a>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <hr>
            <h5 class="font-weight-bold mb-2">Periode Penjualan</h5>
            <p class="text-muted mb-0"><?= e(datetime_id($event->salesStart)) ?> &mdash; <?= e(datetime_id($event->salesEnd)) ?></p>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="etx-card etx-sticky-summary">
            <h5 class="font-weight-bold mb-3">Pilih Tiket</h5>
            <?php if ($ticketTypes === []): ?>
                <p class="text-muted">Belum ada jenis tiket yang dijual.</p>
            <?php endif; ?>
            <?php foreach ($ticketTypes as $type): ?>
                <?php $sellable = $type->isSellable() && $salesOpen; ?>
                <div class="etx-ticket-type <?= $type->isSoldOut() ? 'sold-out' : '' ?>">
                    <div class="d-flex justify-content-between">
                        <h6><?= e($type->name) ?></h6>
                        <span class="etx-price"><?= e(money($type->price)) ?></span>
                    </div>
                    <p><?= e($type->description ?: '') ?></p>
                    <div class="d-flex justify-content-between align-items-center mt-2">
                        <span class="small text-muted">Sisa <?= $type->available() ?> tiket</span>
                        <?php if ($sellable): ?>
                            <span class="badges bg-lightgreen">Tersedia</span>
                        <?php else: ?>
                            <span class="badges bg-lightred">Tidak tersedia</span>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>

            <?php if (!$salesOpen): ?>
                <div class="alert alert-warning small mb-3">Penjualan tiket belum dibuka atau sudah ditutup.</div>
            <?php endif; ?>

            <?php if ($ticketTypes !== [] && $salesOpen): ?>
                <a href="<?= url('/checkout/' . $event->slug) ?>" class="btn etx-btn-primary btn-block py-2 mt-2">Beli Tiket Sekarang</a>
            <?php else: ?>
                <button class="btn btn-secondary btn-block py-2 mt-2" disabled>Penjualan Ditutup</button>
            <?php endif; ?>
            <p class="small text-muted text-center mt-3 mb-0">Tanpa akun &middot; E-ticket QR &middot; Pembayaran aman</p>
        </div>
    </div>
</div>

<?php if ($related !== []): ?>
<section class="mt-5">
    <h2 class="etx-section-title">Event Lainnya</h2>
    <div class="row">
        <?php foreach ($related as $other): $event = $other; ?>
            <div class="col-6 col-lg-4 mb-4">
                <?php require BASE_PATH . '/resources/views/partials/event-card.php'; ?>
            </div>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>
