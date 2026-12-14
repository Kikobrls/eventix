<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\View;

/**
 * Renders a 403 page when the signed-in user lacks every allowed role.
 */
final class RoleMiddleware
{
    /**
     * @param string[] $roles
     */
    public function handle(array $roles): bool
    {
        if (!$roles || Auth::hasAnyRole($roles)) {
            return true;
        }
        http_response_code(403);
        View::render('errors.403', ['title' => 'Akses Ditolak'], 'layouts.public');
        return false;
    }
}
