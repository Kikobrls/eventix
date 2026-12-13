<?php

declare(strict_types=1);

use App\Core\Auth;
use App\Core\Csrf;

if (!function_exists('auth_user')) {
    function auth_user(): ?array
    {
        return Auth::user();
    }
}

if (!function_exists('can')) {
    function can(string ...$roles): bool
    {
        $user = Auth::user();
        return $user !== null && in_array($user['role'], $roles, true);
    }
}

if (!function_exists('csrf_token')) {
    function csrf_token(): string
    {
        return Csrf::token();
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field(): string
    {
        return '<input type="hidden" name="_token" value="' . e(Csrf::token()) . '">';
    }
}
