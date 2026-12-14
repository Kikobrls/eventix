<?php

declare(strict_types=1);

if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__));
}

require BASE_PATH . '/app/Core/Autoloader.php';
\App\Core\Autoloader::register(BASE_PATH);

$composer = BASE_PATH . '/vendor/autoload.php';
if (is_file($composer)) {
    require $composer;
}

\App\Core\Env::load(BASE_PATH . '/.env');

require BASE_PATH . '/app/Helpers/functions.php';

$config = require BASE_PATH . '/config/config.php';
\App\Core\App::setConfig($config);
\App\Core\App::boot();

if (PHP_SAPI !== 'cli') {
    \App\Core\Maintenance::runDue();
}
