<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\Session;

/**
 * Redirects guests to the login page and remembers the intended path.
 */
final class AuthMiddleware
{
    public function handle(string $path): bool
    {
        if (Auth::check()) {
            return true;
        }
        Session::put('_intended', $path);
        flash('error', 'Silakan login terlebih dahulu.');
        redirect('/login');
        return false;
    }
}
