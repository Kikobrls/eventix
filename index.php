<?php

declare(strict_types=1);

define('BASE_PATH', __DIR__);

// Selama pemasangan belum selesai, arahkan semua permintaan ke pemasang browser.
if (!is_file(BASE_PATH . '/storage/installed.lock')) {
    $base = rtrim(str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/index.php'))), '/');
    header('Location: ' . $base . '/install.php', true, 302);
    exit;
}

require BASE_PATH . '/app/bootstrap.php';

$router = new App\Core\Router();
require BASE_PATH . '/routes/web.php';

$router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $_SERVER['REQUEST_URI'] ?? '/');
