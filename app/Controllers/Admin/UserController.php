<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Controller;
use App\Repositories\EventRepository;
use App\Repositories\UserRepository;

class UserController extends Controller
{
    public function index(): void
    {
        $this->adminView('admin.users.index', [
            'title' => 'Manajemen Pengguna',
            'users' => (new UserRepository())->all(),
        ]);
    }

    public function create(): void
    {
        $this->adminView('admin.users.form', [
            'title' => 'Tambah Pengguna',
            'user' => null,
            'roles' => (new UserRepository())->roles(),
            'events' => (new EventRepository())->all(),
            'assignedEventIds' => [],
        ]);
    }

    public function store(): void
    {
        $repository = new UserRepository();
        $data = $this->payload();
        $errors = $this->validate($data);
        if ($repository->emailExists($data['email'])) {
            $errors['email'] = 'Email sudah terdaftar.';
        }
        if ($data['password'] === '' || strlen($data['password']) < 8) {
            $errors['password'] = 'Password minimal 8 karakter.';
        }
        if ($errors !== []) {
            flash_errors($errors, $_POST);
            $this->redirect('/admin/users/create');
        }

        $userId = $repository->create($data);
        $this->syncAssignments($repository, $userId, (int) $data['role_id'], $data['event_ids']);
        $this->logActivity('user.created', 'Pengguna "' . $data['name'] . '" dibuat');
        flash('success', 'Pengguna berhasil ditambahkan.');
        $this->redirect('/admin/users');
    }

    public function edit(array $params): void
    {
        $user = (new UserRepository())->find((int) $params['id']);
        if (!$user) {
            $this->redirect('/admin/users');
        }
        $this->adminView('admin.users.form', [
            'title' => 'Ubah Pengguna',
            'user' => $user,
            'roles' => (new UserRepository())->roles(),
            'events' => (new EventRepository())->all(),
            'assignedEventIds' => (new UserRepository())->assignedEventIds((int) $user['id']),
        ]);
    }

    public function update(array $params): void
    {
        $id = (int) $params['id'];
        $repository = new UserRepository();
        $user = $repository->find($id);
        if (!$user) {
            $this->redirect('/admin/users');
        }
        $data = $this->payload();
        $errors = $this->validate($data);
        if ($repository->emailExists($data['email'], $id)) {
            $errors['email'] = 'Email sudah digunakan pengguna lain.';
        }
        if ($data['password'] !== '' && strlen($data['password']) < 8) {
            $errors['password'] = 'Password baru minimal 8 karakter.';
        }
        if ($id === Auth::id() && !$data['is_active']) {
            $errors['is_active'] = 'Anda tidak dapat menonaktifkan akun sendiri.';
        }
        if ($errors !== []) {
            flash_errors($errors, $_POST);
            $this->redirect('/admin/users/' . $id . '/edit');
        }

        $repository->update($id, $data);
        $this->syncAssignments($repository, $id, (int) $data['role_id'], $data['event_ids']);
        $this->logActivity('user.updated', 'Pengguna "' . $data['name'] . '" diperbarui');
        flash('success', 'Data pengguna berhasil diperbarui.');
        $this->redirect('/admin/users');
    }

    public function toggle(array $params): void
    {
        $id = (int) $params['id'];
        if ($id === Auth::id()) {
            flash('error', 'Anda tidak dapat menonaktifkan akun sendiri.');
            $this->redirect('/admin/users');
        }
        $repository = new UserRepository();
        $user = $repository->find($id);
        if (!$user) {
            $this->redirect('/admin/users');
        }
        $active = !(bool) $user['is_active'];
        $repository->setActive($id, $active);
        $this->logActivity('user.toggled', 'Pengguna "' . $user['name'] . '" ' . ($active ? 'diaktifkan' : 'dinonaktifkan'));
        flash('success', 'Status pengguna diperbarui.');
        $this->redirect('/admin/users');
    }

    private function payload(): array
    {
        return [
            'role_id' => (int) input('role_id', 0),
            'name' => (string) input('name', ''),
            'email' => (string) input('email', ''),
            'password' => (string) input('password', ''),
            'phone' => (string) input('phone', ''),
            'avatar' => (string) input('avatar', 'assets/img/profiles/avatar-02.jpg'),
            'is_active' => input('is_active') ? 1 : 0,
            'event_ids' => array_values(array_filter(array_map('intval', (array) input('event_ids', [])))),
        ];
    }

    private function syncAssignments(UserRepository $repository, int $userId, int $roleId, array $eventIds): void
    {
        if ($roleId === $repository->roleId('petugas')) {
            $repository->saveEventAssignments($userId, $eventIds);
            return;
        }
        $repository->saveEventAssignments($userId, []);
    }

    private function validate(array $data): array
    {
        $errors = [];
        if ($data['name'] === '') {
            $errors['name'] = 'Nama wajib diisi.';
        }
        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Email tidak valid.';
        }
        if ($data['role_id'] < 1) {
            $errors['role_id'] = 'Role wajib dipilih.';
        }
        return $errors;
    }
}
