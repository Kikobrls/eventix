<?php

declare(strict_types=1);

use App\Core\Session;

if (!function_exists('flash_errors')) {
    function flash_errors(array $errors, array $old = []): void
    {
        Session::put('_errors', $errors);
        Session::put('_old', $old);
    }
}

if (!function_exists('errors')) {
    function errors(): array
    {
        $errors = Session::get('_errors', []);
        Session::forget('_errors');
        return $errors;
    }
}

if (!function_exists('old')) {
    function old(string $key, mixed $default = ''): mixed
    {
        $old = Session::get('_old', []);
        return $old[$key] ?? $default;
    }
}

if (!function_exists('keep_old')) {
    function keep_old(array $data): void
    {
        Session::put('_old', $data);
        Session::forget('_errors');
    }
}

if (!function_exists('flash')) {
    function flash(string $type, string $message): void
    {
        Session::flash($type, $message);
    }
}

if (!function_exists('flashes')) {
    function flashes(): array
    {
        return Session::pullFlashes();
    }
}
