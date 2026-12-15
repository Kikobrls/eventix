<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Installer hanya dapat dijalankan melalui CLI: php database/install.php');
}

define('BASE_PATH', dirname(__DIR__));

require BASE_PATH . '/app/Core/Autoloader.php';
\App\Core\Autoloader::register(BASE_PATH);
\App\Core\Env::load(BASE_PATH . '/.env');

$config = require BASE_PATH . '/config/config.php';
$db = $config['db'];

try {
    $root = new PDO(
        sprintf('mysql:host=%s;port=%d;charset=%s', $db['host'], $db['port'], $db['charset']),
        $db['username'],
        $db['password'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    $root->exec('CREATE DATABASE IF NOT EXISTS `' . $db['database'] . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    echo "Database `{$db['database']}` siap.\n";

    $pdo = new PDO(
        sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $db['host'], $db['port'], $db['database'], $db['charset']),
        $db['username'],
        $db['password'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false]
    );

    $schema = file_get_contents(BASE_PATH . '/database/schema.sql');
    if ($schema === false) {
        throw new RuntimeException('schema.sql tidak ditemukan.');
    }
    $pdo->exec($schema);
    echo "Skema tabel dibuat.\n";

    require BASE_PATH . '/database/seeders/DatabaseSeeder.php';

    $pdo->beginTransaction();
    DatabaseSeeder::run($pdo);
    $pdo->commit();

    echo "Seeder selesai:\n";

    // Tandai pemasangan selesai agar pemasang browser tidak dijalankan lagi.
    $lock = BASE_PATH . '/storage/installed.lock';
    if (!is_dir(BASE_PATH . '/storage')) {
        mkdir(BASE_PATH . '/storage', 0775, true);
    }
    file_put_contents($lock, 'Terpasang pada ' . date('Y-m-d H:i:s') . PHP_EOL);
    echo " - Admin   : admin@eventtix.test / admin123\n";
    echo " - Kasir   : kasir@eventtix.test / kasir123\n";
    echo " - Petugas : petugas@eventtix.test / petugas123\n";
    echo "Instalasi selesai. Buka " . ($config['app']['name'] ?? 'aplikasi') . " melalui http://localhost/onlineticket/.\n";
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, 'Instalasi gagal: ' . $e->getMessage() . "\n");
    exit(1);
}
