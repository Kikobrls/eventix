<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Controller;
use App\Repositories\RefundRepository;
use App\Services\RefundService;
use RuntimeException;

class RefundController extends Controller
{
    public function index(): void
    {
        $status = (string) input('status', '');
        $refunds = new RefundRepository();

        $this->adminView('admin.refunds.index', [
            'title' => 'Refund Pesanan',
            'refunds' => $refunds->all($status !== '' ? $status : null),
            'status' => $status,
        ]);
    }

    public function store(array $params): void
    {
        $orderId = (int) $params['id'];
        try {
            (new RefundService())->request($orderId, (string) input('reason', ''), Auth::id());
            flash('success', 'Pengajuan refund berhasil dibuat. Setujui lalu selesaikan untuk mengembalikan dana.');
        } catch (RuntimeException $e) {
            flash('error', $e->getMessage());
        }
        $this->redirect('/admin/orders/' . $orderId);
    }

    public function approve(array $params): void
    {
        $this->transition((int) $params['id'], 'approve');
    }

    public function reject(array $params): void
    {
        $this->transition((int) $params['id'], 'reject');
    }

    public function complete(array $params): void
    {
        $this->transition((int) $params['id'], 'complete');
    }

    private function transition(int $refundId, string $action): void
    {
        $service = new RefundService();
        try {
            match ($action) {
                'approve' => $service->approve($refundId, Auth::id()),
                'reject' => $service->reject($refundId, Auth::id()),
                'complete' => $service->complete($refundId, Auth::id()),
            };
            flash('success', match ($action) {
                'approve' => 'Refund disetujui.',
                'reject' => 'Refund ditolak.',
                'complete' => 'Refund diselesaikan. Pesanan, pembayaran, dan tiket telah diperbarui.',
            });
        } catch (RuntimeException $e) {
            flash('error', $e->getMessage());
        }
        $this->redirect('/admin/refunds');
    }
}
