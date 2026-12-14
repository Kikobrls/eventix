<?php

declare(strict_types=1);

use App\Core\App;

if (!function_exists('config')) {
    function config(string $key, mixed $default = null): mixed
    {
        return App::config($key, $default);
    }
}

if (!function_exists('base_url')) {
    function base_url(string $path = ''): string
    {
        $base = rtrim(App::baseUrl(), '/');
        if ($path === '') {
            return $base === '' ? '/' : $base;
        }
        return $base . '/' . ltrim($path, '/');
    }
}

if (!function_exists('asset')) {
    function asset(string $path): string
    {
        $path = ltrim($path, '/');
        $url = base_url('assets/' . $path);
        // Cache busting: versi mengikuti waktu ubah file agar CSS/JS baru
        // langsung terpakai tanpa perlu hard refresh di sisi pengguna.
        $file = BASE_PATH . '/assets/' . $path;
        if (is_file($file)) {
            $url .= '?v=' . filemtime($file);
        }
        return $url;
    }
}

if (!function_exists('url')) {
    function url(string $path = ''): string
    {
        return base_url($path);
    }
}

if (!function_exists('input')) {
    function input(string $key, mixed $default = null): mixed
    {
        $value = $_POST[$key] ?? $_GET[$key] ?? $default;
        return is_string($value) ? trim($value) : $value;
    }
}

if (!function_exists('redirect')) {
    function redirect(string $path): never
    {
        $target = preg_match('#^https?://#i', $path) ? $path : url($path);
        header('Location: ' . $target);
        exit;
    }
}

if (!function_exists('active_menu')) {
    function active_menu(string $prefix, bool $exact = false): string
    {
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/';
        $base = rtrim(App::baseUrl(), '/');
        if ($base && str_starts_with($path, $base)) {
            $path = substr($path, strlen($base));
        }
        if ($exact) {
            $path = rtrim($path, '/') ?: '/';
            return $path === rtrim($prefix, '/') ? 'active' : '';
        }
        return str_starts_with($path, $prefix) ? 'active' : '';
    }
}
