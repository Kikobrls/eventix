<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Repositories\OrderRepository;
use App\Repositories\PaymentRepository;
use App\Repositories\SettingRepository;
use App\Services\PaymentService;
use RuntimeException;

class PaymentController extends Controller
{
    public function instructions(array $params): void
    {
        $orders = new OrderRepository();
        $order = $orders->findByCode($params['code']);
        if (!$order) {
            \App\Core\Router::abort(404, 'Pesanan tidak ditemukan.');
        }
        $this->ensureOrderAccess($order->id);

        $paymentService = new PaymentService();
        $payment = null;
        if (in_array($order->status, ['pending', 'awaiting_verification'], true)) {
            try {
                $payment = $paymentService->ensureManualPayment($order);
            } catch (RuntimeException $e) {
                flash('error', $e->getMessage());
            }
        }

        $payments = new PaymentRepository();
        $this->view('public.payment', [
            'title' => 'Pembayaran ' . $order->code,
            'order' => $order,
            'event' => (new \App\Repositories\EventRepository())->find($order->eventId),
            'items' => $orders->items($order->id),
            'payment' => $payment,
            'proofs' => $payment ? $payments->proofs((int) $payment['id']) : [],
            'settings' => new SettingRepository(),
        ]);
    }

    public function uploadProof(array $params): void
    {
        $orders = new OrderRepository();
        $order = $orders->findByCode($params['code']);
        if (!$order) {
            \App\Core\Router::abort(404, 'Pesanan tidak ditemukan.');
        }
        $this->ensureOrderAccess($order->id);

        $file = $_FILES['proof'] ?? null;
        if (!is_array($file)) {
            flash('error', 'Pilih berkas bukti pembayaran.');
            $this->redirect('/payment/' . $order->code);
        }

        try {
            $payments = new PaymentRepository();
            $payment = $payments->latestByOrder($order->id);
            if (!$payment) {
                throw new RuntimeException('Data pembayaran belum tersedia.');
            }
            (new PaymentService())->uploadProof($order, $payment, $file);
            flash('success', 'Bukti pembayaran berhasil diunggah. Menunggu verifikasi admin.');
        } catch (RuntimeException $e) {
            flash('error', $e->getMessage());
        }

        $this->redirect('/payment/' . $order->code);
    }

    public function gateway(array $params): void
    {
        $orders = new OrderRepository();
        $order = $orders->findByCode($params['code']);
        if (!$order) {
            \App\Core\Router::abort(404, 'Pesanan tidak ditemukan.');
        }
        $this->ensureOrderAccess($order->id);
        $payment = (new PaymentRepository())->latestByOrder($order->id);
        if (!$payment || $payment['method'] !== 'gateway') {
            flash('error', 'Pesanan ini tidak menggunakan payment gateway.');
            $this->redirect('/payment/' . $order->code);
        }
        if ($payment['status'] === 'paid') {
            $this->redirect('/order/' . $order->code);
        }

        $this->view('public.gateway', [
            'title' => 'Pembayaran Gateway ' . $order->code,
            'order' => $order,
            'payment' => $payment,
            'settings' => new SettingRepository(),
        ]);
    }

    public function gatewayPay(array $params): void
    {
        $orders = new OrderRepository();
        $order = $orders->findByCode($params['code']);
        if (!$order) {
            \App\Core\Router::abort(404, 'Pesanan tidak ditemukan.');
        }
        $this->ensureOrderAccess($order->id);
        $payment = (new PaymentRepository())->latestByOrder($order->id);
        if (!$payment || $payment['method'] !== 'gateway') {
            flash('error', 'Pesanan ini tidak menggunakan payment gateway.');
            $this->redirect('/payment/' . $order->code);
        }

        $action = (string) input('action', 'pay');
        $status = $action === 'pay' ? 'paid' : 'failed';
        $externalId = 'MP-' . strtoupper(bin2hex(random_bytes(6)));
        $payload = [
            'external_id' => $externalId,
            'reference' => (string) $payment['reference'],
            'status' => $status,
            'amount' => (float) $payment['amount'],
        ];
        $signature = hash_hmac(
            'sha256',
            $externalId . '|' . $payload['reference'] . '|' . $status,
            (string) config('payment.gateway.secret')
        );

        $result = (new PaymentService())->handleWebhook('MockPay', $payload, $signature);
        flash($result['ok'] ? 'success' : 'error', $result['message']);
        $this->redirect($status === 'paid' ? '/order/' . $order->code : '/payment/' . $order->code . '/gateway');
    }

    public function webhook(): void
    {
        header('Content-Type: application/json');
        $raw = file_get_contents('php://input') ?: '';
        $payload = json_decode($raw, true);
        if (!is_array($payload)) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'message' => 'Payload tidak valid.']);
            return;
        }
        $signature = $_SERVER['HTTP_X_MOCKPAY_SIGNATURE'] ?? null;
        $result = (new PaymentService())->handleWebhook('MockPay', $payload, $signature);
        http_response_code($result['ok'] ? 200 : 400);
        echo json_encode($result);
    }
}
