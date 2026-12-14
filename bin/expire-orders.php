<?php

declare(strict_types=1);

/**
 * Expire unpaid orders past their payment window.
 *
 * Usage: php bin/expire-orders.php
 * Schedule this from cron/Task Scheduler if you prefer explicit runs;
 * the web bootstrap also runs it lazily every five minutes.
 */

if (PHP_SAPI !== 'cli') {
    exit("This script must run from the command line.\n");
}

define('BASE_PATH', dirname(__DIR__));

require BASE_PATH . '/app/bootstrap.php';

$count = (new App\Services\CheckoutService())->expireOverdueOrders();

echo "Expired orders: {$count}" . PHP_EOL;
