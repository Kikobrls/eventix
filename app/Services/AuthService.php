<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Repositories\UserRepository;
use App\Support\Mailer;

class AuthService
{
    private UserRepository $users;

    public function __construct()
    {
        $this->users = new UserRepository();
    }

    public function login(string $email, string $password): array
    {
        $attempts = (int) ($_SESSION['_login_attempts'] ?? 0);
        $lockedUntil = (int) ($_SESSION['_login_locked_until'] ?? 0);
        if ($lockedUntil > time()) {
            return ['ok' => false, 'message' => 'Terlalu banyak percobaan. Coba lagi dalam beberapa menit.'];
        }
        if ($attempts >= 5) {
            $_SESSION['_login_locked_until'] = time() + 300;
            $_SESSION['_login_attempts'] = 0;
            return ['ok' => false, 'message' => 'Terlalu banyak percobaan. Coba lagi dalam 5 menit.'];
        }

        if (!Auth::attempt($email, $password)) {
            $_SESSION['_login_attempts'] = $attempts + 1;
            return ['ok' => false, 'message' => 'Email atau password salah.'];
        }

        $_SESSION['_login_attempts'] = 0;
        $user = $this->users->findByEmail($email);
        $this->users->touchLastLogin((int) $user['id']);
        (new ActivityService())->record((int) $user['id'], 'auth.login', 'Login berhasil sebagai ' . $user['role_label']);

        return ['ok' => true, 'role' => $user['role']];
    }

    public function logout(): void
    {
        $user = Auth::user();
        if ($user) {
            (new ActivityService())->record($user['id'], 'auth.logout', 'Logout dari sistem');
        }
        Auth::logout();
    }

    public function requestPasswordReset(string $email): bool
    {
        $user = $this->users->findByEmail($email);
        if (!$user) {
            return false;
        }
        $token = bin2hex(random_bytes(32));
        $this->users->setResetToken((int) $user['id'], $token, date('Y-m-d H:i:s', time() + 3600));

        $link = url('/reset-password?token=' . $token);
        $body = '<p>Halo ' . e($user['name']) . ',</p>'
            . '<p>Kami menerima permintaan pemulihan password. Buka tautan berikut dalam 60 menit:</p>'
            . '<p><a href="' . e($link) . '">Atur ulang password</a></p>'
            . '<p>Jika Anda tidak meminta ini, abaikan email ini.</p>';
        Mailer::send(null, $email, 'Pemulihan Password EventTix', $body);
        return true;
    }

    public function resetPassword(string $token, string $password): bool
    {
        $user = $this->users->findByResetToken($token);
        if (!$user) {
            return false;
        }
        $this->users->updatePassword((int) $user['id'], $password);
        (new ActivityService())->record((int) $user['id'], 'auth.reset_password', 'Password direset melalui tautan email');
        return true;
    }
}
