<?php

declare(strict_types=1);

namespace App\Core;

final class Csrf
{
    public static function token(): string
    {
        if (empty($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf'];
    }

    public static function verify(?string $token): bool
    {
        return is_string($token) && !empty($_SESSION['_csrf']) && hash_equals($_SESSION['_csrf'], $token);
    }

    public static function validateRequest(): void
    {
        if (!self::verify($_POST['_token'] ?? null)) {
            http_response_code(419);
            exit('Sesi form kedaluwarsa. Muat ulang halaman lalu coba lagi.');
        }
    }
}
