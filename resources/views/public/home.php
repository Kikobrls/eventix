<?php
/** @var array $featured */
/** @var array $upcoming */
/** @var array $categories */
/** @var array $stats */
$categories = array_values(array_filter($categories, static fn ($c) => (int) $c['is_active'] === 1));
?>
<section class="etx-hero mb-5">
    <div class="row align-items-center position-relative">
        <div class="col-lg-7">
            <span class="etx-badge mb-3" style="background:rgba(255,255,255,.16);color:#fff;">Satu platform, semua kebutuhan tiket</span>
            <h1>Temukan event favoritmu,<br>pesan tiket dalam hitungan menit.</h1>
            <p class="mt-3 mb-4">Pesan tanpa membuat akun, bayar via transfer atau gateway, lalu masuk cukup dengan QR Code. E-ticket langsung dikirim ke email.</p>
            <form class="d-flex" method="get" action="<?= url('/events') ?>">
                <input class="form-control" type="search" name="q" placeholder="Cari konser, seminar, workshop..." aria-label="Cari event">
                <button class="btn etx-btn-primary" type="submit">Cari Event</button>
            </form>
            <div class="d-flex flex-wrap mt-4" style="gap:20px;">
                <div><strong class="d-block" style="font-size:22px;"><?= number_format($stats['events'], 0, ',', '.') ?></strong><span class="small" style="opacity:.75;">Event terdaftar</span></div>
                <div><strong class="d-block" style="font-size:22px;"><?= number_format($stats['tickets_sold'], 0, ',', '.') ?></strong><span class="small" style="opacity:.75;">Tiket terjual</span></div>
                <div><strong class="d-block" style="font-size:22px;"><?= number_format($stats['checked_in'], 0, ',', '.') ?></strong><span class="small" style="opacity:.75;">Tiket check-in</span></div>
            </div>
        </div>
        <div class="col-lg-5 d-none d-lg-block text-right position-relative">
            <img src="<?= asset('img/product/product29.jpg') ?>" alt="Event unggulan" style="width:82%;border-radius:18px;transform:rotate(3deg);box-shadow:0 24px 50px rgba(0,0,0,.35);">
        </div>
    </div>
</section>

<section class="mb-5">
    <div class="d-flex justify-content-between align-items-end mb-3">
        <div>
            <h2 class="etx-section-title">Event Unggulan</h2>
            <p class="etx-section-sub mb-0">Pilihan acara paling ditunggu dari penyelenggara.</p>
        </div>
        <a href="<?= url('/events') ?>" class="btn etx-btn-outline btn-sm">Semua Event</a>
    </div>
    <div class="row">
        <?php if ($featured === []): ?>
            <div class="col-12"><div class="alert alert-info mb-0">Belum ada event unggulan saat ini.</div></div>
        <?php endif; ?>
        <?php foreach ($featured as $event): ?>
            <div class="col-md-6 col-lg-4 mb-4">
                <?php require BASE_PATH . '/resources/views/partials/event-card.php'; ?>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<?php if ($categories !== []): ?>
<section class="mb-5">
    <h2 class="etx-section-title">Kategori</h2>
    <p class="etx-section-sub">Temukan event sesuai minatmu.</p>
    <div class="row">
        <?php foreach ($categories as $category): ?>
            <div class="col-6 col-md-3 mb-3">
                <a class="etx-category" href="<?= url('/events?category=' . urlencode($category['slug'])) ?>">
                    <?= e($category['name']) ?>
                    <span class="d-block small text-muted mt-1"><?= (int) $category['event_count'] ?> event</span>
                </a>
            </div>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<section class="mb-5">
    <div class="d-flex justify-content-between align-items-end mb-3">
        <div>
            <h2 class="etx-section-title">Event Mendatang</h2>
            <p class="etx-section-sub mb-0">Jadwal terdekat yang masih membuka penjualan tiket.</p>
        </div>
    </div>
    <div class="row">
        <?php if ($upcoming === []): ?>
            <div class="col-12"><div class="alert alert-info mb-0">Belum ada event yang dipublikasikan.</div></div>
        <?php endif; ?>
        <?php foreach ($upcoming as $event): ?>
            <div class="col-md-6 col-lg-4 mb-4">
                <?php require BASE_PATH . '/resources/views/partials/event-card.php'; ?>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<section class="etx-card mb-4">
    <div class="row align-items-center">
        <div class="col-lg-4 mb-3 mb-lg-0">
            <h2 class="etx-section-title mb-2">Cara Pesan Tiket</h2>
            <p class="etx-section-sub mb-0">Empat langkah, tanpa akun, tanpa antre.</p>
        </div>
        <div class="col-lg-8">
            <div class="row">
                <?php
                $steps = [
                    ['01', 'Pilih event', 'Buka detail event dan tentukan jenis tiket.'],
                    ['02', 'Isi data', 'Nama, email, dan nomor WhatsApp aktif.'],
                    ['03', 'Bayar', 'Transfer manual atau payment gateway.'],
                    ['04', 'Terima tiket', 'QR Code dikirim ke email dan bisa dicetak.'],
                ];
                foreach ($steps as $step): ?>
                    <div class="col-sm-6 mb-3">
                        <div class="etx-timeline-step mb-0">
                            <div class="num"><?= $step[0] ?></div>
                            <div>
                                <strong class="d-block"><?= $step[1] ?></strong>
                                <span class="small text-muted"><?= $step[2] ?></span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>
