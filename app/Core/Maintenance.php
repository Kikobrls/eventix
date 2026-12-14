<?php

declare(strict_types=1);

namespace App\Core;

use App\Services\CheckoutService;

/**
 * Lightweight, throttled housekeeping that runs without a scheduler.
 * Safe to call on every request: all work is guarded by a timestamp file
 * and a non-blocking lock, so concurrent requests never duplicate it.
 */
final class Maintenance
{
    private const INTERVAL_SECONDS = 300;

    public static function runDue(int $interval = self::INTERVAL_SECONDS): void
    {
        $dir = BASE_PATH . '/storage/cache';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $stampFile = $dir . '/maintenance.stamp';
        $lockFile = $dir . '/maintenance.lock';

        $last = is_file($stampFile) ? (int) filemtime($stampFile) : 0;
        if ($last > 0 && time() - $last < $interval) {
            return;
        }

        $lock = @fopen($lockFile, 'c');
        if ($lock === false) {
            return;
        }
        if (!flock($lock, LOCK_EX | LOCK_NB)) {
            fclose($lock);
            return;
        }

        @touch($stampFile);
        try {
            (new CheckoutService())->expireOverdueOrders();
        } catch (\Throwable $e) {
            $logDir = BASE_PATH . '/storage/logs';
            if (!is_dir($logDir)) {
                @mkdir($logDir, 0775, true);
            }
            @file_put_contents(
                $logDir . '/app-' . date('Ymd') . '.log',
                '[' . date('Y-m-d H:i:s') . '] maintenance: ' . $e->getMessage() . PHP_EOL,
                FILE_APPEND
            );
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }
}
