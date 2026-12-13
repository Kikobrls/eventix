<?php

declare(strict_types=1);

use App\Core\App;
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Session;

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
        return base_url('assets/' . ltrim($path, '/'));
    }
}

if (!function_exists('url')) {
    function url(string $path = ''): string
    {
        return base_url($path);
    }
}

if (!function_exists('e')) {
    function e(mixed $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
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

if (!function_exists('flash_errors')) {
    function flash_errors(array $errors, array $old = []): void
    {
        \App\Core\Session::put('_errors', $errors);
        \App\Core\Session::put('_old', $old);
    }
}

if (!function_exists('errors')) {
    function errors(): array
    {
        $errors = \App\Core\Session::get('_errors', []);
        \App\Core\Session::forget('_errors');
        return $errors;
    }
}

if (!function_exists('old')) {
    function old(string $key, mixed $default = ''): mixed
    {
        $old = \App\Core\Session::get('_old', []);
        return $old[$key] ?? $default;
    }
}

if (!function_exists('keep_old')) {
    function keep_old(array $data): void
    {
        \App\Core\Session::put('_old', $data);
        \App\Core\Session::forget('_errors');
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

if (!function_exists('auth_user')) {
    function auth_user(): ?array
    {
        return Auth::user();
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

if (!function_exists('money')) {
    function money(float|int|string|null $amount): string
    {
        return 'Rp ' . number_format((float) ($amount ?? 0), 0, ',', '.');
    }
}

if (!function_exists('datetime_id')) {
    function datetime_id(?string $value, bool $withTime = true): string
    {
        if (!$value) {
            return '-';
        }
        $ts = strtotime($value);
        if ($ts === false) {
            return '-';
        }
        $months = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $text = date('j', $ts) . ' ' . $months[(int) date('n', $ts)] . ' ' . date('Y', $ts);
        return $withTime ? $text . ' ' . date('H:i', $ts) : $text;
    }
}

if (!function_exists('date_id')) {
    function date_id(?string $value): string
    {
        return datetime_id($value, false);
    }
}

if (!function_exists('status_meta')) {
    /**
     * Single source of truth for status presentation: [css class, label].
     *
     * @return array{0: string, 1: string}
     */
    function status_meta(?string $status): array
    {
        $map = [
            'pending' => ['bg-lightyellow', 'Menunggu Pembayaran'],
            'awaiting_verification' => ['bg-lightpurple', 'Menunggu Verifikasi'],
            'waiting_verification' => ['bg-lightpurple', 'Menunggu Verifikasi'],
            'paid' => ['bg-lightgreen', 'Lunas'],
            'expired' => ['bg-lightgrey', 'Kedaluwarsa'],
            'cancelled' => ['bg-lightred', 'Dibatalkan'],
            'refunded' => ['bg-lightgrey', 'Refund'],
            'rejected' => ['bg-lightred', 'Ditolak'],
            'failed' => ['bg-lightred', 'Gagal'],
            'valid' => ['bg-lightgreen', 'Valid'],
            'used' => ['bg-lightgrey', 'Sudah Dipakai'],
            'draft' => ['bg-lightgrey', 'Draft'],
            'published' => ['bg-lightgreen', 'Published'],
            'ongoing' => ['bg-lightpurple', 'Ongoing'],
            'completed' => ['bg-lightgrey', 'Completed'],
            'sent' => ['bg-lightgreen', 'Terkirim'],
            'queued' => ['bg-lightyellow', 'Antre'],
            'invalid' => ['bg-lightred', 'Tidak Valid'],
            'duplicate' => ['bg-lightyellow', 'Duplikat'],
            'not_found' => ['bg-lightred', 'Tidak Ditemukan'],
        ];
        return $map[$status] ?? ['bg-lightgrey', ucfirst((string) $status)];
    }
}

if (!function_exists('status_badge')) {
    function status_badge(?string $status): string
    {
        [$class, $label] = status_meta($status);
        return '<span class="badges ' . $class . '">' . e($label) . '</span>';
    }
}

if (!function_exists('status_label')) {
    function status_label(?string $status): string
    {
        return status_meta($status)[1];
    }
}

if (!function_exists('initials')) {
    function initials(string $name): string
    {
        $parts = preg_split('/\s+/', trim($name)) ?: [];
        $out = '';
        foreach (array_slice($parts, 0, 2) as $part) {
            $out .= mb_strtoupper(mb_substr($part, 0, 1));
        }
        return $out !== '' ? $out : 'U';
    }
}

if (!function_exists('can')) {
    function can(string ...$roles): bool
    {
        $user = Auth::user();
        return $user !== null && in_array($user['role'], $roles, true);
    }
}

if (!function_exists('active_menu')) {
    function active_menu(string $prefix): string
    {
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/';
        $base = rtrim(App::baseUrl(), '/');
        if ($base && str_starts_with($path, $base)) {
            $path = substr($path, strlen($base));
        }
        return str_starts_with($path, $prefix) ? 'active' : '';
    }
}
