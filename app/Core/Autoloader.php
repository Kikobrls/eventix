<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Minimal PSR-4 autoloader for the App\ namespace:
 * App\Foo\Bar maps to app/Foo/Bar.php relative to BASE_PATH.
 */
final class Autoloader
{
    public static function register(string $basePath): void
    {
        spl_autoload_register(static function (string $class) use ($basePath): void {
            $prefix = 'App\\';
            if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
                return;
            }
            $relative = substr($class, strlen($prefix));
            $file = $basePath . '/app/' . str_replace('\\', '/', $relative) . '.php';
            if (is_file($file)) {
                require $file;
            }
        });
    }
}
