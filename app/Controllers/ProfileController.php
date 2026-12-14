<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Repositories\UserRepository;
use App\Services\ActivityService;
use RuntimeException;

class ProfileController extends Controller
{
    public function index(): void
    {
        $user = (new UserRepository())->find((int) Auth::id());
        if (!$user) {
            $this->redirect('/logout');
        }

        $this->adminView('profile.index', [
            'title' => 'Profil Saya',
            'profile' => $user,
        ]);
    }

    public function update(): void
    {
        $this->requirePost();
        $id = (int) Auth::id();
        $repository = new UserRepository();
        $current = $repository->find($id);
        if (!$current) {
            $this->redirect('/logout');
        }

        $name = trim((string) input('name', ''));
        $email = trim((string) input('email', ''));
        $phone = trim((string) input('phone', ''));
        $avatar = trim((string) input('avatar', (string) ($current['avatar'] ?? '')));

        $errors = [];
        if ($name === '') {
            $errors['name'] = 'Nama wajib diisi.';
        } elseif (mb_strlen($name) > 100) {
            $errors['name'] = 'Nama maksimal 100 karakter.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Email tidak valid.';
        } elseif ($repository->emailExists($email, $id)) {
            $errors['email'] = 'Email sudah digunakan pengguna lain.';
        }
        if ($phone !== '' && mb_strlen($phone) > 25) {
            $errors['phone'] = 'Telepon maksimal 25 karakter.';
        }

        if ($errors !== []) {
            flash_errors($errors, $_POST);
            $this->redirect('/profile');
        }

        $repository->updateProfile($id, $name, $email, $phone !== '' ? $phone : null, $avatar !== '' ? $avatar : null);
        $_SESSION['user']['name'] = $name;
        $_SESSION['user']['email'] = $email;
        $_SESSION['user']['avatar'] = $avatar !== '' ? $avatar : null;

        (new ActivityService())->record($id, 'profile.updated', 'Profil pengguna diperbarui');
        flash('success', 'Profil berhasil diperbarui.');
        $this->redirect('/profile');
    }

    public function password(): void
    {
        $this->requirePost();
        $id = (int) Auth::id();
        $repository = new UserRepository();
        $current = $repository->find($id);
        if (!$current) {
            $this->redirect('/logout');
        }

        $currentPassword = (string) input('current_password', '');
        $password = (string) input('password', '');
        $confirmation = (string) input('password_confirmation', '');

        $errors = [];
        if (!password_verify($currentPassword, (string) $current['password_hash'])) {
            $errors['current_password'] = 'Password saat ini tidak sesuai.';
        }
        if (strlen($password) < 8) {
            $errors['password'] = 'Password baru minimal 8 karakter.';
        }
        if ($password !== $confirmation) {
            $errors['password_confirmation'] = 'Konfirmasi password tidak sama.';
        }

        if ($errors !== []) {
            flash_errors($errors);
            $this->redirect('/profile');
        }

        $repository->updatePassword($id, $password);
        (new ActivityService())->record($id, 'profile.password', 'Password pengguna diubah');
        flash('success', 'Password berhasil diubah.');
        $this->redirect('/profile');
    }
}
