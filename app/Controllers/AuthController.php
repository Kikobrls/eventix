<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Session;
use App\Validators\Validator;
use App\Repositories\SettingRepository;
use App\Services\AuthService;
use App\Services\OrderAccessService;

class AuthController extends Controller
{
    public function loginForm(): void
    {
        if (Auth::check()) {
            $this->redirect($this->homeFor(Auth::role()));
        }
        $this->view('auth.login', [
            'title' => 'Login Internal',
            'settings' => new SettingRepository(),
        ], 'layouts.auth');
    }

    public function login(): void
    {
        $email = (string) input('email', '');
        $password = (string) input('password', '');
        $errors = (new Validator(['email' => $email, 'password' => $password]))->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);
        if ($errors !== []) {
            flash_errors($errors, ['email' => $email]);
            $this->redirect('/login');
        }

        $result = (new AuthService())->login($email, $password);
        if (!$result['ok']) {
            flash('error', $result['message']);
            $this->redirect('/login');
        }

        $intended = Session::get('_intended');
        Session::forget('_intended');
        if ($intended && str_starts_with((string) $intended, '/')) {
            $this->redirect($intended);
        }
        $this->redirect($this->homeFor($result['role']));
    }

    public function logout(): void
    {
        (new AuthService())->logout();
        (new OrderAccessService())->forget();
        flash('success', 'Anda telah keluar dari sistem.');
        $this->redirect('/login');
    }

    public function forgotForm(): void
    {
        $this->view('auth.forgot', [
            'title' => 'Pemulihan Password',
            'settings' => new SettingRepository(),
        ], 'layouts.auth');
    }

    public function forgot(): void
    {
        $email = (string) input('email', '');
        (new AuthService())->requestPasswordReset($email);
        flash('success', 'Jika email terdaftar, tautan pemulihan telah dikirim.');
        $this->redirect('/forgot-password');
    }

    public function resetForm(): void
    {
        $token = (string) input('token', '');
        $this->view('auth.reset', [
            'title' => 'Atur Ulang Password',
            'token' => $token,
            'settings' => new SettingRepository(),
        ], 'layouts.auth');
    }

    public function reset(): void
    {
        $token = (string) input('token', '');
        $password = (string) input('password', '');
        $confirm = (string) input('password_confirmation', '');
        if (strlen($password) < 8) {
            flash('error', 'Password minimal 8 karakter.');
            $this->redirect('/reset-password?token=' . urlencode($token));
        }
        if ($password !== $confirm) {
            flash('error', 'Konfirmasi password tidak sama.');
            $this->redirect('/reset-password?token=' . urlencode($token));
        }
        if (!(new AuthService())->resetPassword($token, $password)) {
            flash('error', 'Tautan pemulihan tidak valid atau sudah kedaluwarsa.');
            $this->redirect('/forgot-password');
        }
        flash('success', 'Password berhasil diubah. Silakan login.');
        $this->redirect('/login');
    }

    private function homeFor(?string $role): string
    {
        return match ($role) {
            'kasir' => '/cashier',
            'petugas' => '/checkin',
            default => '/admin',
        };
    }
}
