<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Csrf;

/**
 * Validates the CSRF token on state-changing requests.
 */
final class CsrfMiddleware
{
    public function handle(): bool
    {
        Csrf::validateRequest();
        return true;
    }
}
