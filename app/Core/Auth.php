<?php

declare(strict_types=1);

namespace App\Core;

final class Auth
{
    public static function attempt(string $email, string $password): bool
    {
        $user = (new \App\Repositories\UserRepository())->findByEmail($email);

        if (!$user || (int) $user['is_active'] !== 1) {
            return false;
        }
        if (!password_verify($password, $user['password_hash'])) {
            return false;
        }

        self::login($user);
        return true;
    }

    public static function login(array $user): void
    {
        Session::regenerate();
        $_SESSION['user'] = [
            'id' => (int) $user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'role' => $user['role'],
            'role_label' => $user['role_label'],
            'avatar' => $user['avatar'] ?? null,
        ];
        unset($_SESSION['_csrf']);
    }

    public static function logout(): void
    {
        unset($_SESSION['user']);
        Session::regenerate();
    }

    public static function user(): ?array
    {
        return $_SESSION['user'] ?? null;
    }

    public static function id(): ?int
    {
        return isset($_SESSION['user']['id']) ? (int) $_SESSION['user']['id'] : null;
    }

    public static function check(): bool
    {
        return isset($_SESSION['user']);
    }

    public static function role(): ?string
    {
        return $_SESSION['user']['role'] ?? null;
    }

    public static function hasAnyRole(array $roles): bool
    {
        return self::check() && in_array(self::role(), $roles, true);
    }
}
