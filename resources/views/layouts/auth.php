<?php
/** @var string $content */
use App\Repositories\SettingRepository;

$settings = ($settings ?? null) instanceof SettingRepository ? $settings : new SettingRepository();
$appName = $settings->get('app_name', 'EventTix');
$logoUrl = base_url($settings->get('logo', 'assets/img/eventtix-logo.svg'));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title><?= e($title ?? 'Login') ?> - <?= e($appName) ?></title>
    <link rel="shortcut icon" href="<?= asset('img/eventtix-favicon.svg') ?>">
    <link rel="stylesheet" href="<?= asset('css/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= asset('plugins/fontawesome/css/all.min.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/style.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/eventtix.css') ?>">
</head>
<body class="etx-auth-body">
<div class="main-wrapper login-body">
    <div class="login-wrapper">
        <div class="login-content">
            <div class="login-userset">
                <div class="login-logo">
                    <a href="<?= url('/') ?>"><img src="<?= e($logoUrl) ?>" alt="<?= e($appName) ?>"></a>
                </div>
                <?php require BASE_PATH . '/resources/views/partials/flash.php'; ?>
                <?= $content ?>
                <div class="mt-4 text-center small text-muted">
                    <a href="<?= url('/') ?>">&larr; Kembali ke situs publik</a>
                </div>
            </div>
        </div>
        <div class="login-img">
            <img src="<?= asset('img/login.jpg') ?>" alt="Login EventTix">
        </div>
    </div>
</div>
<script src="<?= asset('js/jquery-3.6.0.min.js') ?>"></script>
<script src="<?= asset('js/bootstrap.bundle.min.js') ?>"></script>
<?= $pageScripts ?? '' ?>
</body>
</html>
