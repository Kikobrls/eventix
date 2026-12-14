<?php
/** @var string $content */
use App\Core\Auth;
use App\Repositories\SettingRepository;

$settings = ($settings ?? null) instanceof SettingRepository ? $settings : new SettingRepository();
$appName = $settings->get('app_name', 'EventTix');
$tagline = $settings->get('app_tagline', 'Tiket Event Tanpa Ribet');
$logo = $settings->get('logo', 'assets/img/eventtix-logo.svg');
$logoUrl = preg_match('#^https?://#i', (string) $logo) ? $logo : base_url($logo);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title><?= e($title ?? $appName) ?></title>
    <link rel="shortcut icon" href="<?= asset('img/eventtix-favicon.svg') ?>">
    <link rel="stylesheet" href="<?= asset('css/bootstrap.min.css') ?>">
    <?php $cssVersion = @filemtime(BASE_PATH . '/assets/css/eventtix.css') ?: time(); ?>
    <link rel="stylesheet" href="<?= asset('css/eventtix.css') . '?v=' . $cssVersion ?>">
</head>
<body class="etx-public">
<nav class="navbar navbar-expand-lg etx-navbar sticky-top">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center" href="<?= url('/') ?>">
            <img src="<?= e($logoUrl) ?>" alt="<?= e($appName) ?>">
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#etxNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="etxNav">
            <ul class="navbar-nav mr-auto">
                <li class="nav-item"><a class="nav-link" href="<?= url('/') ?>">Beranda</a></li>
                <li class="nav-item"><a class="nav-link" href="<?= url('/events') ?>">Event</a></li>
                <li class="nav-item"><a class="nav-link" href="<?= url('/order-lookup') ?>">Cek Pesanan</a></li>
            </ul>
            <ul class="navbar-nav align-items-lg-center">
                <?php if (Auth::check()): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= Auth::role() === 'admin' ? url('/admin') : (Auth::role() === 'kasir' ? url('/cashier') : url('/checkin')) ?>">
                            Dashboard <?= e(Auth::user()['role_label']) ?>
                        </a>
                    </li>
                <?php else: ?>
                    <li class="nav-item mr-lg-2">
                        <a class="btn etx-btn-outline px-3 py-2" href="<?= url('/login') ?>">Login Petugas</a>
                    </li>
                <?php endif; ?>
                <li class="nav-item">
                    <a class="btn etx-btn-primary px-3 py-2" href="<?= url('/events') ?>">Beli Tiket</a>
                </li>
            </ul>
        </div>
    </div>
</nav>

<main class="container py-4">
    <?php require BASE_PATH . '/resources/views/partials/flash.php'; ?>
    <?= $content ?>
</main>

<footer class="etx-footer">
    <div class="container">
        <div class="row">
            <div class="col-lg-4 mb-4">
                <img src="<?= asset('img/eventtix-logo-white.svg') ?>" alt="<?= e($appName) ?>" style="height:40px;margin-bottom:14px;">
                <p class="mb-1"><?= e($tagline) ?></p>
                <p class="mb-0 small">Platform penjualan tiket event: pemesanan, pembayaran, e-ticket QR, dan check-in dalam satu sistem.</p>
            </div>
            <div class="col-lg-2 col-6 mb-4">
                <h6>Jelajahi</h6>
                <a href="<?= url('/events') ?>">Semua Event</a>
                <a href="<?= url('/order-lookup') ?>">Cek Pesanan</a>
                <a href="<?= url('/login') ?>">Login Internal</a>
            </div>
            <div class="col-lg-3 col-6 mb-4">
                <h6>Kontak</h6>
                <a href="mailto:<?= e($settings->get('contact_email', 'halo@eventtix.test')) ?>"><?= e($settings->get('contact_email', 'halo@eventtix.test')) ?></a>
                <a href="tel:<?= e($settings->get('contact_phone', '')) ?>"><?= e($settings->get('contact_phone', '-')) ?></a>
            </div>
            <div class="col-lg-3 mb-4">
                <h6>Penyelenggara</h6>
                <p class="mb-0 small"><?= e($settings->get('org_name', 'PT EventTix Nusantara')) ?></p>
                <p class="mb-0 small">&copy; <?= date('Y') ?> <?= e($appName) ?>. Hak cipta dilindungi.</p>
            </div>
        </div>
    </div>
</footer>

<script src="<?= asset('js/jquery-3.6.0.min.js') ?>"></script>
<script src="<?= asset('js/bootstrap.bundle.min.js') ?>"></script>
<?= $pageScripts ?? '' ?>
</body>
</html>
