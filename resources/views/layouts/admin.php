<?php
/** @var string $content */
use App\Core\Auth;
use App\Repositories\SettingRepository;

$settings = ($settings ?? null) instanceof SettingRepository ? $settings : new SettingRepository();
$appName = $settings->get('app_name', 'EventTix');
$user = Auth::user();
$role = $user['role'] ?? 'admin';
$logoUrl = base_url($settings->get('logo', 'assets/img/eventtix-logo.svg'));
$menu = [
    ['label' => 'Dashboard', 'icon' => 'img/icons/dashboard.svg', 'url' => '/admin', 'match' => '/admin', 'exact' => true, 'roles' => ['admin']],
    ['label' => 'Event', 'icon' => 'img/icons/product.svg', 'url' => '/admin/events', 'match' => '/admin/events', 'roles' => ['admin']],
    ['label' => 'Kategori', 'icon' => 'img/icons/dash1.svg', 'url' => '/admin/categories', 'match' => '/admin/categories', 'roles' => ['admin']],
    ['label' => 'Media', 'icon' => 'img/icons/product.svg', 'url' => '/admin/media', 'match' => '/admin/media', 'roles' => ['admin']],
    ['label' => 'Pesanan', 'icon' => 'img/icons/purchase1.svg', 'url' => '/admin/orders', 'match' => '/admin/orders', 'roles' => ['admin']],
    ['label' => 'Refund', 'icon' => 'img/icons/wallet1.svg', 'url' => '/admin/refunds', 'match' => '/admin/refunds', 'roles' => ['admin']],
    ['label' => 'Pembayaran', 'icon' => 'img/icons/wallet1.svg', 'url' => '/admin/payments', 'match' => '/admin/payments', 'roles' => ['admin']],
    ['label' => 'Pelanggan', 'icon' => 'img/icons/users1.svg', 'url' => '/admin/customers', 'match' => '/admin/customers', 'roles' => ['admin']],
    ['label' => 'Penjualan Kasir', 'icon' => 'img/icons/sales1.svg', 'url' => '/cashier', 'match' => '/cashier', 'roles' => ['admin', 'kasir']],
    ['label' => 'Check-in', 'icon' => 'img/icons/scanner1.svg', 'url' => '/checkin', 'match' => '/checkin', 'roles' => ['admin', 'petugas']],
    ['label' => 'Laporan', 'icon' => 'img/icons/dash3.svg', 'url' => '/admin/reports/sales', 'match' => '/admin/reports', 'roles' => ['admin']],
    ['label' => 'Pengguna', 'icon' => 'img/icons/users1.svg', 'url' => '/admin/users', 'match' => '/admin/users', 'roles' => ['admin']],
    ['label' => 'Pengaturan', 'icon' => 'img/icons/settings.svg', 'url' => '/admin/settings', 'match' => '/admin/settings', 'roles' => ['admin']],
    ['label' => 'Integrasi', 'icon' => 'img/icons/settings.svg', 'url' => '/admin/integrations', 'match' => '/admin/integrations', 'roles' => ['admin']],
    ['label' => 'Aktivitas', 'icon' => 'img/icons/time.svg', 'url' => '/admin/activity', 'match' => '/admin/activity', 'roles' => ['admin']],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title><?= e($title ?? 'Dashboard') ?> - <?= e($appName) ?></title>
    <link rel="shortcut icon" href="<?= asset('img/eventtix-favicon.svg') ?>">
    <link rel="stylesheet" href="<?= asset('css/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= asset('plugins/fontawesome/css/all.min.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/style.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/eventtix.css') ?>">
</head>
<body class="etx-admin">
<div class="main-wrapper">
    <div class="header">
        <div class="header-left active">
            <a href="<?= url('/') ?>" class="logo">
                <img src="<?= e($logoUrl) ?>" alt="<?= e($appName) ?>" style="max-height:40px;">
            </a>
            <a href="<?= url('/') ?>" class="logo-small">
                <img src="<?= asset('img/eventtix-favicon.svg') ?>" alt="<?= e($appName) ?>">
            </a>
            <a id="toggle_btn" href="javascript:void(0);"></a>
        </div>
        <a id="mobile_btn" class="mobile_btn" href="#sidebar"><i class="fa fa-bars"></i></a>
        <ul class="nav user-menu">
            <li class="nav-item dropdown has-arrow main-drop ml-auto">
                <a href="#" class="dropdown-toggle nav-link" data-bs-toggle="dropdown">
                    <span class="user-img">
                        <img src="<?= e($user && $user['avatar'] ? base_url($user['avatar']) : asset('img/profiles/avatar-02.jpg')) ?>" alt="">
                        <span class="status online"></span>
                    </span>
                    <span class="ml-2"><?= e($user['name'] ?? 'Pengguna') ?></span>
                </a>
                <div class="dropdown-menu dropdown-menu-right">
                    <span class="dropdown-item-text small text-muted"><?= e($user['role_label'] ?? '') ?></span>
                    <a class="dropdown-item" href="<?= url('/profile') ?>">Profil Saya</a>
                    <a class="dropdown-item" href="<?= url('/') ?>">Lihat Situs</a>
                    <form method="post" action="<?= url('/logout') ?>" class="px-3 py-1">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-sm btn-outline-danger btn-block">Logout</button>
                    </form>
                </div>
            </li>
        </ul>
    </div>

    <div class="sidebar" id="sidebar">
        <div class="sidebar-inner slimscroll">
            <div id="sidebar-menu" class="sidebar-menu">
                <ul>
                    <li class="menu-title"><span>Menu Utama</span></li>
                    <?php foreach ($menu as $item): ?>
                        <?php if (in_array($role, $item['roles'], true)): ?>
                            <li class="<?= active_menu($item['match'], !empty($item['exact'])) ?>">
                                <a href="<?= url($item['url']) ?>">
                                    <img src="<?= asset($item['icon']) ?>" alt="">
                                    <span><?= e($item['label']) ?></span>
                                </a>
                            </li>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </div>
    <div class="sidebar-overlay"></div>

    <div class="page-wrapper">
        <div class="content">
            <?php require BASE_PATH . '/resources/views/partials/flash.php'; ?>
            <?= $content ?>
        </div>
        <div class="footer text-center py-3 small text-muted">
            &copy; <?= date('Y') ?> <?= e($appName) ?> &middot; Sistem Penjualan dan Manajemen Tiket Event
        </div>
    </div>
</div>

<script src="<?= asset('js/jquery-3.6.0.min.js') ?>"></script>
<script src="<?= asset('js/jquery.slimscroll.min.js') ?>"></script>
<script src="<?= asset('js/bootstrap.bundle.min.js') ?>"></script>
<script>
    $(function () {
        var $scroll = $('.slimscroll');
        function fitSidebar() {
            var h = $(window).height() - 60;
            $scroll.height(h);
            $('.sidebar .slimScrollDiv').height(h);
        }
        if ($scroll.length && $.fn.slimScroll) {
            $scroll.slimScroll({height: 'auto', width: '100%', position: 'right', size: '7px', color: '#ccc', wheelStep: 10, touchScrollStep: 100});
            fitSidebar();
            $(window).on('resize', fitSidebar);
        }
    });
    $(document).on('mouseover', function (e) {
        if ($('body').hasClass('mini-sidebar') && $('#toggle_btn').is(':visible')) {
            $('body').toggleClass('expand-menu', $(e.target).closest('.sidebar, .header-left').length > 0);
        }
    });
    $(document).on('click', '#toggle_btn', function (e) {
        e.preventDefault();
        $('body').toggleClass('mini-sidebar');
    });
    $(document).on('click', '.mobile_btn', function (e) {
        e.preventDefault();
        $('body').toggleClass('slide-nav');
        $('.sidebar-overlay').toggleClass('opened');
    });
    $(document).on('click', '.sidebar-overlay', function () {
        $('body').removeClass('slide-nav');
        $(this).removeClass('opened');
    });
    $(document).on('click', '.sidebar-menu a', function () {
        $('body').removeClass('slide-nav');
        $('.sidebar-overlay').removeClass('opened');
    });
</script>
<?= $pageScripts ?? '' ?>
</body>
</html>
