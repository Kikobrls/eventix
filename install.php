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

require BASE_PATH . '/app/Core/Autoloader.php';
\App\Core\Autoloader::register(BASE_PATH);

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
    'midtrans_server_key' => '',
    'midtrans_client_key' => '',
    'midtrans_production' => '0',
    'cloudinary_cloud_name' => '',
    'cloudinary_api_key' => '',
    'cloudinary_api_secret' => '',
    'cloudinary_folder' => 'eventtix',
    'debug' => '0',
];
$errors = [];
$done = false;
$repair = $installed && isset($_GET['repair']);
$repairDone = false;

if (!isset($_SESSION['install_token'])) {
    $_SESSION['install_token'] = bin2hex(random_bytes(16));
}

if ($repair) {
    foreach (['db_host', 'db_port', 'db_database', 'db_username'] as $key) {
        $current = \App\Services\EnvWriter::current(strtoupper($key));
        if ($current !== '') {
            $form[$key] = $current;
        }
    }
}

if ($repair && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    foreach ($form as $key => $default) {
        if (in_array($key, ['db_host', 'db_port', 'db_database', 'db_username', 'db_password', 'debug'], true)) {
            $form[$key] = trim((string) ($_POST[$key] ?? ''));
        }
    }
    if (empty($_POST['keep_password'])) {
        $form['db_password'] = trim((string) ($_POST['db_password'] ?? ''));
    } else {
        $form['db_password'] = \App\Services\EnvWriter::current('DB_PASSWORD');
    }

    if (!hash_equals($_SESSION['install_token'], (string) ($_POST['_token'] ?? ''))) {
        $errors[] = 'Sesi formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.';
    }
    if ($form['db_host'] === '' || !ctype_digit($form['db_port']) || $form['db_database'] === '' || $form['db_username'] === '') {
        $errors[] = 'Host, port, nama database, dan username wajib diisi dengan benar.';
    }

    if ($errors === []) {
        try {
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

            if ($pdo->query("SHOW TABLES LIKE 'users'")->fetchColumn() === false) {
                throw new RuntimeException('Koneksi berhasil, tetapi database ini belum berisi tabel aplikasi. Jalankan pemasangan penuh.');
            }

            \App\Services\EnvWriter::write(BASE_PATH . '/.env', [
                'DB_HOST' => $form['db_host'],
                'DB_PORT' => $form['db_port'],
                'DB_DATABASE' => $form['db_database'],
                'DB_USERNAME' => $form['db_username'],
                'DB_PASSWORD' => $form['db_password'],
            ]);
            $repairDone = true;
        } catch (Throwable $e) {
            $errors[] = 'Koneksi gagal: ' . $e->getMessage();
        }
    }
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
            try {
                $server->exec(
                    'CREATE DATABASE IF NOT EXISTS `' . $form['db_database'] . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci'
                );
            } catch (Throwable $createError) {
                // Hosting bersama (InfinityFree dan sejenisnya) tidak memberi izin
                // CREATE DATABASE; database dibuat lewat panel hosting. Lanjutkan
                // dan biarkan koneksi di bawah yang menentukan hasilnya.
                error_log('[Installer] CREATE DATABASE dilewati: ' . $createError->getMessage());
            }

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

            $fresh = (($_POST['fresh'] ?? '') !== '');
            $hasTables = $pdo->query("SHOW TABLES LIKE 'users'")->fetchColumn() !== false;
            if ($hasTables && !$fresh) {
                throw new RuntimeException(
                    'Database sudah berisi tabel. Centang "Kosongkan tabel" untuk memasang ulang, atau pakai database lain.'
                );
            }
            if ($hasTables && $fresh) {
                $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
                foreach ($pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $table) {
                    $pdo->exec('DROP TABLE IF EXISTS `' . str_replace('`', '', (string) $table) . '`');
                }
                $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
            }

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

            $env = [
                'APP_NAME' => $form['app_name'],
                'APP_TIMEZONE' => 'Asia/Jakarta',
                'APP_DEBUG' => $form['debug'] === '1' ? 'true' : 'false',
                'DB_HOST' => $form['db_host'],
                'DB_PORT' => $form['db_port'],
                'DB_DATABASE' => $form['db_database'],
                'DB_USERNAME' => $form['db_username'],
                'DB_PASSWORD' => $form['db_password'],
                'MIDTRANS_IS_PRODUCTION' => $form['midtrans_production'] === '1' ? 'true' : 'false',
                'CLOUDINARY_FOLDER' => $form['cloudinary_folder'] !== '' ? $form['cloudinary_folder'] : 'eventtix',
            ];
            // Kredensial hanya ditulis bila diisi, supaya nilai lama di .env tidak terhapus.
            foreach ([
                'MIDTRANS_SERVER_KEY' => 'midtrans_server_key',
                'MIDTRANS_CLIENT_KEY' => 'midtrans_client_key',
                'CLOUDINARY_CLOUD_NAME' => 'cloudinary_cloud_name',
                'CLOUDINARY_API_KEY' => 'cloudinary_api_key',
                'CLOUDINARY_API_SECRET' => 'cloudinary_api_secret',
            ] as $envKey => $field) {
                if ($form[$field] !== '') {
                    $env[$envKey] = $form[$field];
                }
            }

            \App\Services\EnvWriter::write(BASE_PATH . '/.env', $env);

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

    <?php if ($repair): ?>
        <div class="card-box">
            <h1>Perbaiki koneksi database</h1>
            <?php if ($repairDone): ?>
                <div class="alert alert-success">
                    Kredensial database tersimpan dan koneksi berhasil. Data yang sudah ada tidak diubah.
                </div>
                <a class="btn btn-install" href="<?= h($appUrl) ?>">Buka aplikasi</a>
            <?php else: ?>
                <p class="text-muted">
                    Hanya memperbarui <code>DB_HOST</code>, <code>DB_PORT</code>, <code>DB_DATABASE</code>,
                    <code>DB_USERNAME</code>, dan <code>DB_PASSWORD</code> di <code>.env</code>. Tabel dan data tetap.
                </p>
                <?php if ($errors !== []): ?>
                    <div class="alert alert-danger">
                        <ul class="mb-0 pl-3">
                            <?php foreach ($errors as $error): ?>
                                <li><?= h($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
                <form method="post" action="<?= h($appUrl) ?>install.php?repair=1" autocomplete="off">
                    <input type="hidden" name="_token" value="<?= h($_SESSION['install_token']) ?>">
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
                        <div class="col-md-6 form-group">
                            <label>Username</label>
                            <input type="text" name="db_username" class="form-control" value="<?= h($form['db_username']) ?>" required>
                        </div>
                        <div class="col-md-6 form-group">
                            <label>Password</label>
                            <input type="password" name="db_password" class="form-control" placeholder="Kosongkan bila tidak diubah">
                        </div>
                    </div>
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="keep_password" id="keepPassword" value="1" checked>
                        <label class="form-check-label hint" for="keepPassword">Pertahankan password tersimpan</label>
                    </div>
                    <button type="submit" class="btn btn-install btn-block">Uji &amp; Simpan</button>
                    <p class="hint mt-3 mb-0">
                        Hapus atau ganti nama <code>install.php</code> setelah aplikasi berjalan.
                    </p>
                </form>
            <?php endif; ?>
        </div>
    <?php elseif ($installed): ?>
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
                Midtrans dan Cloudinary diubah kapan saja lewat menu <strong>Integrasi</strong> di panel admin.
                Bila halaman berikutnya menampilkan pesan koneksi database, aktifkan
                <strong>Tampilkan detail kesalahan database</strong> di menu tersebut.
                Bila database belum bisa terhubung sama sekali, perbaiki <code>DB_*</code> di <code>.env</code>.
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
                <p class="hint">
                    <strong>Hosting bersama (InfinityFree dan sejenisnya):</strong> buat database lebih dulu di
                    vPanel, lalu isi host berbentuk <code>sqlXXX.infinityfree.com</code> (bukan <code>localhost</code>),
                    nama database dan username berawalan <code>if0_</code> persis seperti di panel, port <code>3306</code>.
                    Pemasang tidak dapat membuat database di sana karena izin <code>CREATE DATABASE</code> ditutup.
                </p>

                <hr>

                <legend>Midtrans (opsional)</legend>
                <div class="row">
                    <div class="col-md-6 form-group">
                        <label>Server Key</label>
                        <input type="text" name="midtrans_server_key" class="form-control" value="<?= h($form['midtrans_server_key']) ?>" placeholder="SB-Mid-server-...">
                    </div>
                    <div class="col-md-6 form-group">
                        <label>Client Key</label>
                        <input type="text" name="midtrans_client_key" class="form-control" value="<?= h($form['midtrans_client_key']) ?>" placeholder="SB-Mid-client-...">
                    </div>
                </div>
                <div class="form-check mb-2">
                    <input class="form-check-input" type="checkbox" name="midtrans_production" id="midtransProduction" value="1"
                        <?= $form['midtrans_production'] === '1' ? 'checked' : '' ?>>
                    <label class="form-check-label hint" for="midtransProduction">Mode produksi (kosongkan untuk sandbox)</label>
                </div>

                <hr>

                <legend>Cloudinary (opsional)</legend>
                <div class="row">
                    <div class="col-md-6 form-group">
                        <label>Cloud Name</label>
                        <input type="text" name="cloudinary_cloud_name" class="form-control" value="<?= h($form['cloudinary_cloud_name']) ?>">
                    </div>
                    <div class="col-md-6 form-group">
                        <label>Folder</label>
                        <input type="text" name="cloudinary_folder" class="form-control" value="<?= h($form['cloudinary_folder']) ?>">
                    </div>
                    <div class="col-md-6 form-group">
                        <label>API Key</label>
                        <input type="text" name="cloudinary_api_key" class="form-control" value="<?= h($form['cloudinary_api_key']) ?>">
                    </div>
                    <div class="col-md-6 form-group">
                        <label>API Secret</label>
                        <input type="password" name="cloudinary_api_secret" class="form-control" value="<?= h($form['cloudinary_api_secret']) ?>">
                    </div>
                </div>
                <p class="hint">
                    Boleh dikosongkan sekarang. Semua nilai ini bisa diisi atau diubah kapan saja dari
                    menu <strong>Integrasi</strong> di panel admin, tanpa menyentuh berkas <code>.env</code>.
                </p>

                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" name="debug" id="debug" value="1"
                        <?= $form['debug'] === '1' ? 'checked' : '' ?>>
                    <label class="form-check-label hint" for="debug">
                        Tampilkan detail kesalahan database (debug). Matikan setelah aplikasi berjalan normal.
                    </label>
                </div>

                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" name="fresh" id="fresh" value="1">
                    <label class="form-check-label hint" for="fresh">
                        Kosongkan tabel yang sudah ada (pasang ulang). Semua data lama di database ini akan dihapus.
                    </label>
                </div>

                <button type="submit" class="btn btn-install btn-block" <?= $requirementsOk ? '' : 'disabled' ?>>
                    Pasang sekarang
                </button>
            </form>
        </div>
    <?php endif; ?>
</div>
</body>
</html>
