<?php

declare(strict_types=1);

namespace App\Core;

abstract class Controller
{
    protected function view(string $view, array $data = [], ?string $layout = 'layouts.public'): void
    {
        View::render($view, $data, $layout);
    }

    protected function adminView(string $view, array $data = []): void
    {
        View::render($view, $data, 'layouts.admin');
    }

    protected function redirect(string $path): never
    {
        redirect($path);
    }

    protected function back(): never
    {
        $referer = $_SERVER['HTTP_REFERER'] ?? base_url('/');
        header('Location: ' . $referer);
        exit;
    }

    protected function requirePost(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            Router::abort(405, 'Metode tidak diizinkan.');
        }
    }

    protected function guard(array $roles): void
    {
        if (!Auth::hasAnyRole($roles)) {
            Router::abort(403, 'Anda tidak memiliki akses ke halaman ini.');
        }
    }

    protected function logActivity(string $action, string $description): void
    {
        (new \App\Services\ActivityService())->record(Auth::id(), $action, $description);
    }

    protected function ensureOrderAccess(int $orderId, ?string $code = null): void
    {
        $access = new \App\Services\OrderAccessService();
        if ($access->currentOrderId() !== $orderId) {
            flash('error', 'Verifikasi kode pesanan dan email terlebih dahulu untuk membuka halaman ini.');
            $this->redirect('/order-lookup' . ($code !== null && $code !== '' ? '?code=' . urlencode($code) : ''));
        }
    }
}
