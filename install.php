<?php

declare(strict_types=1);

/**
 * Pemasang berbasis browser untuk hosting.
 *
 * Berkas ini berdiri sendiri: tidak memuat bootstrap, tidak memerlukan database
 * yang sudah ada. Setelah berhasil, berkas kunci storage/installed.lock dibuat
 * dan index.php tidak lagi mengarahkan pengunjung ke sini.
 */

define('BASE_PATH', __DIR__);
define('LOCK_FILE', BASE_PATH . '/storage/installed.lock');

session_start();

$installed = is_file(LOCK_FILE);
$requirements = [
    ['PHP 8.2 atau lebih baru', version_compare(PHP_VERSION, '8.2.0', '>='), PHP_VERSION],
    ['Ekstensi pdo_mysql', extension_loaded('pdo_mysql'), extension_loaded('pdo_mysql') ? 'aktif' : 'tidak aktif'],
    ['Ekstensi mbstring', extension_loaded('mbstring'), extension_loaded('mbstring') ? 'aktif' : 'tidak aktif'],
    ['Ekstensi fileinfo', extension_loaded('fileinfo'), extension_loaded('fileinfo') ? 'aktif' : 'tidak aktif'],
    ['Ekstensi gd', extension_loaded('gd'), extension_loaded('gd') ? 'aktif' : 'tidak aktif'],
    ['Ekstensi curl', extension_loaded('curl'), extension_loaded('curl') ? 'aktif' : 'tidak aktif'],
    ['Folder storage dapat ditulis', is_writable(BASE_PATH . '/storage'), is_writable(BASE_PATH . '/storage') ? 'boleh tulis' : 'tidak boleh tulis'],
    ['Folder database dapat ditulis', is_writable(BASE_PATH . '/database'), is_writable(BASE_PATH . '/database') ? 'boleh tulis' : 'tidak boleh tulis'],
    ['Berkas .env dapat ditulis', is_writable(BASE_PATH) && (!is_file(BASE_PATH . '/.env') || is_writable(BASE_PATH . '/.env')), 'root aplikasi'],
];
$requirementsOk = true;
foreach ($requirements as $item) {
    if (!$item[1]) {
        $requirementsOk = false;
    }
}

$form = [
    'app_name' => 'EventTix',
    'db_host' => '127.0.0.1',
    'db_port' => '3306',
    'db_database' => 'event_ticketing',
    'db_username' => 'root',
    'db_password' => '',
    'admin_name' => 'Administrator',
    'admin_email' => 'admin@eventtix.test',
    'admin_password' => '',
];
$errors = [];
$done = false;

if (!isset($_SESSION['install_token'])) {
    $_SESSION['install_token'] = bin2hex(random_bytes(16));
}

if (!$installed && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    foreach ($form as $key => $default) {
        $form[$key] = trim((string) ($_POST[$key] ?? ''));
    }

    if (!hash_equals($_SESSION['install_token'], (string) ($_POST['_token'] ?? ''))) {
        $errors[] = 'Sesi formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.';
    }
    if (!$requirementsOk) {
        $errors[] = 'Kebutuhan sistem belum terpenuhi.';
    }
    if ($form['app_name'] === '') {
        $errors[] = 'Nama aplikasi wajib diisi.';
    }
    if (!preg_match('/^[A-Za-z0-9_]+$/', $form['db_database'])) {
        $errors[] = 'Nama database hanya boleh huruf, angka, dan garis bawah.';
    }
    if ($form['db_host'] === '' || !ctype_digit($form['db_port'])) {
        $errors[] = 'Host dan port database tidak valid.';
    }
    if ($form['db_username'] === '') {
        $errors[] = 'Username database wajib diisi.';
    }
    if (!filter_var($form['admin_email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Email admin tidak valid.';
    }
    if (strlen($form['admin_password']) < 8) {
        $errors[] = 'Password admin minimal 8 karakter.';
    }

    if ($errors === []) {
        try {
            $server = new PDO(
                sprintf('mysql:host=%s;port=%d;charset=utf8mb4', $form['db_host'], (int) $form['db_port']),
                $form['db_username'],
                $form['db_password'],
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
            );
            $server->exec(
                'CREATE DATABASE IF NOT EXISTS `' . $form['db_database'] . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci'
            );

            $pdo = new PDO(
                sprintf(
                    'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
                    $form['db_host'],
                    (int) $form['db_port'],
                    $form['db_database']
                ),
                $form['db_username'],
                $form['db_password'],
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false]
            );

            $schema = file_get_contents(BASE_PATH . '/database/schema.sql');
            if ($schema === false) {
                throw new RuntimeException('database/schema.sql tidak ditemukan.');
            }
            $pdo->exec($schema);

            require BASE_PATH . '/database/seeders/DatabaseSeeder.php';
            $pdo->beginTransaction();
            try {
                DatabaseSeeder::run($pdo);
                $pdo->commit();
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $e;
            }

            if ($form['admin_email'] !== 'admin@eventtix.test') {
                $pdo->prepare('UPDATE users SET email = ? WHERE email = ?')
                    ->execute([$form['admin_email'], 'admin@eventtix.test']);
            }
            $pdo->prepare('UPDATE users SET name = ?, password_hash = ? WHERE email = ?')
                ->execute([
                    $form['admin_name'] !== '' ? $form['admin_name'] : 'Administrator',
                    password_hash($form['admin_password'], PASSWORD_DEFAULT),
                    $form['admin_email'],
                ]);

            install_write_env([
                'APP_NAME' => $form['app_name'],
                'APP_TIMEZONE' => 'Asia/Jakarta',
                'DB_HOST' => $form['db_host'],
                'DB_PORT' => $form['db_port'],
                'DB_DATABASE' => $form['db_database'],
                'DB_USERNAME' => $form['db_username'],
                'DB_PASSWORD' => $form['db_password'],
            ]);

            if (!is_dir(BASE_PATH . '/storage')) {
                mkdir(BASE_PATH . '/storage', 0775, true);
            }
            file_put_contents(LOCK_FILE, 'Terpasang pada ' . date('Y-m-d H:i:s') . PHP_EOL);

            $done = true;
            $_SESSION['install_token'] = bin2hex(random_bytes(16));
        } catch (Throwable $e) {
            $errors[] = 'Instalasi gagal: ' . $e->getMessage();
        }
    }
}

/**
 * Tulis nilai ke .env tanpa menghapus kunci lain yang sudah ada.
 *
 * @param array<string,string> $values
 */
function install_write_env(array $values): void
{
    $path = BASE_PATH . '/.env';
    $lines = is_file($path) ? preg_split('/\r\n|\n/', (string) file_get_contents($path)) : [];
    $seen = [];
    foreach ($lines as $index => $line) {
        if (preg_match('/^\s*([A-Z0-9_]+)\s*=/', $line, $match) && array_key_exists($match[1], $values)) {
            $lines[$index] = $match[1] . '=' . install_env_value($values[$match[1]]);
            $seen[$match[1]] = true;
        }
    }
    $text = trim(implode("\n", $lines));
    foreach ($values as $key => $value) {
        if (!isset($seen[$key])) {
            $text .= ($text === '' ? '' : "\n") . $key . '=' . install_env_value($value);
        }
    }
    file_put_contents($path, $text . "\n");
}

function install_env_value(string $value): string
{
    if ($value === '') {
        return '';
    }
    if (preg_match('/[\s#"\']/', $value)) {
        return '"' . str_replace('"', '\"', $value) . '"';
    }
    return $value;
}

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

$scriptDir = rtrim(str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/install.php'))), '/');
$appUrl = ($scriptDir === '' ? '' : $scriptDir) . '/';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pemasangan Aplikasi</title>
    <link rel="stylesheet" href="assets/css/bootstrap.min.css">
    <style>
        body { background: #eef2f7; font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; }
        .wrap { max-width: 880px; margin: 40px auto; padding: 0 16px; }
        .card-box { background: #fff; border-radius: 14px; padding: 28px; box-shadow: 0 10px 32px rgba(15, 21, 38, .08); }
        .brand { font-weight: 800; letter-spacing: -.02em; }
        .brand span { color: #ff9f43; }
        h1 { font-size: 24px; font-weight: 700; }
        .req { display: flex; justify-content: space-between; padding: 6px 0; border-bottom: 1px dashed #e6e9ef; font-size: 14px; }
        .req:last-child { border-bottom: 0; }
        .ok { color: #1f9d55; font-weight: 700; }
        .bad { color: #d93025; font-weight: 700; }
        legend { font-size: 13px; text-transform: uppercase; letter-spacing: .08em; color: #637381; border: 0; margin-bottom: 10px; }
        .form-control { border-radius: 8px; }
        .btn-install { background: #ff9f43; border: 0; color: #fff; font-weight: 700; border-radius: 8px; padding: 12px; }
        .btn-install:hover { background: #f08c2b; color: #fff; }
        .hint { font-size: 12px; color: #637381; }
    </style>
</head>
<body>
<div class="wrap">
    <div class="card-box mb-3 d-flex justify-content-between align-items-center">
        <div class="brand">Event<span>Tix</span> Setup</div>
        <div class="hint">PHP <?= h(PHP_VERSION) ?></div>
    </div>

    <?php if ($installed): ?>
        <div class="card-box">
            <h1>Aplikasi sudah terpasang</h1>
            <p class="text-muted mb-3">
                Berkas <code>storage/installed.lock</code> sudah ada. Pemasang ini tidak dijalankan lagi
                untuk menjaga data yang sudah ada.
            </p>
            <p class="mb-0">
                <a class="btn btn-install" href="<?= h($appUrl) ?>">Buka aplikasi</a>
            </p>
            <p class="hint mt-3 mb-0">
                Ingin memasang ulang? Hapus <code>storage/installed.lock</code> lalu muat ulang halaman ini.
                Semua data lama akan diganti.
            </p>
        </div>
    <?php elseif ($done): ?>
        <div class="card-box">
            <h1>Pemasangan selesai</h1>
            <p class="text-muted">Database, akun, dan berkas konfigurasi sudah dibuat.</p>
            <table class="table table-sm">
                <tr><th style="width:180px">Alamat aplikasi</th><td><a href="<?= h($appUrl) ?>"><?= h($appUrl) ?></a></td></tr>
                <tr><th>Email admin</th><td><?= h($form['admin_email']) ?></td></tr>
                <tr><th>Password admin</th><td>sesuai yang Anda isi</td></tr>
                <tr><th>Database</th><td><?= h($form['db_database']) ?></td></tr>
            </table>
            <a class="btn btn-install" href="<?= h($appUrl) ?>">Buka aplikasi</a>
            <p class="hint mt-3 mb-0">
                Untuk keamanan, hapus atau ubah nama <code>install.php</code> setelah ini.
                Midtrans dan Cloudinary diisi belakangan lewat <code>.env</code>.
            </p>
        </div>
    <?php else: ?>
        <div class="card-box mb-3">
            <h1 class="mb-3">Pemeriksaan sistem</h1>
            <?php foreach ($requirements as $req): ?>
                <div class="req">
                    <span><?= h($req[0]) ?></span>
                    <span class="<?= $req[1] ? 'ok' : 'bad' ?>">
                        <?= $req[1] ? 'OK' : 'Gagal' ?> &middot; <?= h((string) $req[2]) ?>
                    </span>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="card-box">
            <h1 class="mb-3">Isi data pemasangan</h1>

            <?php if ($errors !== []): ?>
                <div class="alert alert-danger">
                    <ul class="mb-0 pl-3">
                        <?php foreach ($errors as $error): ?>
                            <li><?= h($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="post" autocomplete="off">
                <input type="hidden" name="_token" value="<?= h($_SESSION['install_token']) ?>">

                <legend>Akun admin</legend>
                <div class="row">
                    <div class="col-md-6 form-group">
                        <label>Nama aplikasi</label>
                        <input type="text" name="app_name" class="form-control" value="<?= h($form['app_name']) ?>" required>
                    </div>
                    <div class="col-md-6 form-group">
                        <label>Nama admin</label>
                        <input type="text" name="admin_name" class="form-control" value="<?= h($form['admin_name']) ?>">
                    </div>
                    <div class="col-md-6 form-group">
                        <label>Email admin</label>
                        <input type="email" name="admin_email" class="form-control" value="<?= h($form['admin_email']) ?>" required>
                    </div>
                    <div class="col-md-6 form-group">
                        <label>Password admin</label>
                        <input type="password" name="admin_password" class="form-control" placeholder="Minimal 8 karakter" required>
                    </div>
                </div>

                <hr>

                <legend>Database MySQL</legend>
                <div class="row">
                    <div class="col-md-8 form-group">
                        <label>Host</label>
                        <input type="text" name="db_host" class="form-control" value="<?= h($form['db_host']) ?>" required>
                    </div>
                    <div class="col-md-4 form-group">
                        <label>Port</label>
                        <input type="text" name="db_port" class="form-control" value="<?= h($form['db_port']) ?>" required>
                    </div>
                    <div class="col-md-6 form-group">
                        <label>Nama database</label>
                        <input type="text" name="db_database" class="form-control" value="<?= h($form['db_database']) ?>" required>
                    </div>
                    <div class="col-md-3 form-group">
                        <label>Username</label>
                        <input type="text" name="db_username" class="form-control" value="<?= h($form['db_username']) ?>" required>
                    </div>
                    <div class="col-md-3 form-group">
                        <label>Password</label>
                        <input type="password" name="db_password" class="form-control" value="<?= h($form['db_password']) ?>">
                    </div>
                </div>

                <p class="hint">
                    Database dibuat otomatis bila belum ada. Isi kredensial dari panel hosting
                    (cPanel/Plesk). Password admin tidak dapat diubah di sini setelah pemasangan.
                </p>

                <button type="submit" class="btn btn-install btn-block" <?= $requirementsOk ? '' : 'disabled' ?>>
                    Pasang sekarang
                </button>
            </form>
        </div>
    <?php endif; ?>
</div>
</body>
</html>
