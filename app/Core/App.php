<?php

declare(strict_types=1);

namespace App\Core;

final class App
{
    private static array $config = [];
    private static string $baseUrl = '';

    public static function setConfig(array $config): void
    {
        self::$config = $config;
    }

    public static function config(string $key, mixed $default = null): mixed
    {
        $segments = explode('.', $key);
        $value = self::$config;
        foreach ($segments as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return $default;
            }
            $value = $value[$segment];
        }
        return $value;
    }

    public static function boot(): void
    {
        date_default_timezone_set((string) self::config('app.timezone', 'Asia/Jakarta'));
        mb_internal_encoding('UTF-8');

        $base = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
        self::$baseUrl = $base === '/' || $base === '.' ? '' : rtrim($base, '/');

        if (session_status() !== PHP_SESSION_ACTIVE) {
            $secure = (($_SERVER['HTTPS'] ?? '') === 'on')
                || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
            session_set_cookie_params([
                'lifetime' => 0,
                'path' => '/',
                'secure' => $secure,
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
            session_name('eventtix_session');
            session_start();
        }

        Session::ageFlashes();
    }

    public static function baseUrl(): string
    {
        return self::$baseUrl;
    }
}
