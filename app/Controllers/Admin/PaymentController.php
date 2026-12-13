<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Controller;
use App\Repositories\PaymentRepository;
use App\Services\PaymentService;
use RuntimeException;

class PaymentController extends Controller
{
    public function index(): void
    {
        $payments = new PaymentRepository();
        $this->adminView('admin.payments', [
            'title' => 'Verifikasi Pembayaran',
            'pending' => $payments->pending(),
            'history' => $payments->findAllWithOrder(),
        ]);
    }

    public function verify(array $params): void
    {
        $id = (int) $params['id'];
        $decision = (string) input('decision', 'approve');
        $notes = trim((string) input('notes', '')) ?: null;
        try {
            $result = (new PaymentService())->verify($id, $decision === 'reject' ? 'reject' : 'approve', $notes, (int) Auth::id());
            flash('success', $result['message']);
        } catch (RuntimeException $e) {
            flash('error', $e->getMessage());
        }
        $this->redirect('/admin/payments');
    }

    public function proof(array $params): void
    {
        $proof = (new PaymentRepository())->proofById((int) $params['id']);
        if (!$proof) {
            \App\Core\Router::abort(404, 'Bukti pembayaran tidak ditemukan.');
        }
        $path = BASE_PATH . '/' . $proof['file_path'];
        if (!is_file($path)) {
            \App\Core\Router::abort(404, 'Berkas bukti tidak ditemukan di penyimpanan.');
        }
        header('Content-Type: ' . $proof['mime']);
        header('Content-Length: ' . filesize($path));
        header('Content-Disposition: inline; filename="' . basename($proof['file_path']) . '"');
        readfile($path);
    }
}
