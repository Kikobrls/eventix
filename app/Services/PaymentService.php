<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\App;
use App\Core\Database;
use App\Models\Order;
use App\Repositories\OrderRepository;
use App\Repositories\PaymentRepository;
use App\Support\Mailer;
use RuntimeException;

class PaymentService
{
    private PaymentRepository $payments;
    private OrderRepository $orders;
    private TicketService $tickets;
    private ActivityService $activity;
    private OrderAccessService $access;

    public function __construct()
    {
        $this->payments = new PaymentRepository();
        $this->orders = new OrderRepository();
        $this->tickets = new TicketService();
        $this->activity = new ActivityService();
        $this->access = new OrderAccessService();
    }

    public function ensureManualPayment(Order $order): array
    {
        $payment = $this->payments->latestByOrder($order->id);
        if ($payment && $payment['status'] === 'waiting_verification') {
            return $payment;
        }
        if (!$payment || $payment['status'] === 'pending') {
            if ($payment) {
                return $payment;
            }
            $id = $this->payments->create($order->id, [
                'method' => 'manual',
                'amount' => $order->total,
                'status' => 'pending',
            ]);
            return $this->payments->find($id) ?? [];
        }
        throw new RuntimeException('Pembayaran untuk pesanan ini sudah diproses.');
    }

    public function uploadProof(Order $order, array $payment, array $file): void
    {
        if ($order->isExpired()) {
            throw new RuntimeException('Batas waktu pembayaran sudah berakhir.');
        }
        if (!in_array($order->status, ['pending', 'awaiting_verification'], true)) {
            throw new RuntimeException('Pesanan tidak dapat menerima bukti pembayaran.');
        }
        if (!in_array($payment['status'], ['pending', 'rejected', 'waiting_verification'], true)) {
            throw new RuntimeException('Status pembayaran tidak valid untuk unggah bukti.');
        }
        $stored = (new UploadService())->storeImage(
            $file,
            (string) App::config('upload.proofs') . '/' . date('Ym'),
            'storage/proofs/' . date('Ym'),
            (int) App::config('upload.max_size'),
            'bukti pembayaran',
            '',
            (array) App::config('upload.mimes')
        );
        $this->payments->addProof((int) $payment['id'], $stored);

        $this->payments->updateStatus((int) $payment['id'], 'waiting_verification');
        $this->orders->updateStatus($order->id, 'awaiting_verification');
        $this->activity->record(null, 'payment.proof_uploaded', 'Bukti pembayaran diunggah untuk pesanan ' . $order->code);
        $this->sendStatusEmail($order, 'Bukti pembayaran diterima', 'Bukti pembayaran Anda sedang diperiksa oleh admin. Kami akan mengirim email setelah proses verifikasi selesai.');
    }

    public function verify(int $paymentId, string $decision, ?string $notes, int $adminId): array
    {
        $payment = $this->payments->find($paymentId);
        if (!$payment) {
            throw new RuntimeException('Pembayaran tidak ditemukan.');
        }
        $order = $this->orders->find((int) $payment['order_id']);
        if (!$order) {
            throw new RuntimeException('Pesanan tidak ditemukan.');
        }
        if (!in_array($payment['status'], ['waiting_verification', 'pending'], true)) {
            throw new RuntimeException('Pembayaran ini sudah diproses sebelumnya.');
        }

        if ($decision === 'reject') {
            $this->payments->updateStatus($paymentId, 'rejected', $adminId, $notes ?: 'Bukti pembayaran ditolak.');
            $this->orders->updateStatus($order->id, $order->isExpired() ? 'expired' : 'pending');
            $this->activity->record($adminId, 'payment.rejected', 'Pembayaran ' . $order->code . ' ditolak');
            $this->sendStatusEmail($order, 'Bukti pembayaran ditolak', 'Bukti pembayaran Anda ditolak. Silakan unggah ulang bukti transfer yang valid sebelum batas waktu pembayaran.');
            return ['ok' => true, 'message' => 'Pembayaran ditolak. Pelanggan dapat mengunggah ulang bukti.'];
        }

        Database::begin();
        try {
            $this->payments->updateStatus($paymentId, 'paid', $adminId, $notes);
            $this->orders->markPaid($order->id);
            $issued = $this->tickets->issueForOrder($order->id);
            Database::commit();
        } catch (\Throwable $e) {
            Database::rollback();
            throw $e;
        }

        $this->activity->record($adminId, 'payment.verified', 'Pembayaran ' . $order->code . ' diverifikasi. ' . $issued . ' tiket diterbitkan.');
        $this->access->sendTicketsEmail($order->id);

        return ['ok' => true, 'message' => 'Pembayaran diverifikasi. ' . $issued . ' tiket diterbitkan dan dikirim melalui email.'];
    }

    public function handleWebhook(string $provider, array $payload, ?string $signature): array
    {
        $secret = (string) App::config('payment.gateway.secret');
        $externalId = (string) ($payload['external_id'] ?? '');
        $reference = (string) ($payload['reference'] ?? '');
        $status = (string) ($payload['status'] ?? '');

        $expected = hash_hmac('sha256', $externalId . '|' . $reference . '|' . $status, $secret);
        $valid = is_string($signature) && hash_equals($expected, $signature);

        $isNew = $this->payments->recordWebhook(
            $provider,
            $externalId,
            json_encode($payload, JSON_UNESCAPED_SLASHES),
            $signature,
            $valid
        );
        if (!$isNew) {
            return ['ok' => true, 'message' => 'Webhook duplikat diabaikan.'];
        }
        if (!$valid) {
            return ['ok' => false, 'message' => 'Signature webhook tidak valid.'];
        }
        if (!in_array($status, ['paid', 'failed', 'expired'], true)) {
            return ['ok' => false, 'message' => 'Status webhook tidak dikenal.'];
        }

        $payment = $this->payments->findByReference($reference);
        if (!$payment) {
            return ['ok' => false, 'message' => 'Referensi pembayaran tidak ditemukan.'];
        }
        $order = $this->orders->find((int) $payment['order_id']);
        if (!$order) {
            return ['ok' => false, 'message' => 'Pesanan tidak ditemukan.'];
        }
        if ($payment['status'] === 'paid') {
            return ['ok' => true, 'message' => 'Pembayaran sudah diproses sebelumnya.'];
        }

        if ($status === 'paid') {
            Database::begin();
            try {
                $this->payments->updateStatus((int) $payment['id'], 'paid', null, 'Gateway webhook: paid');
                $this->orders->markPaid($order->id);
                $this->tickets->issueForOrder($order->id);
                Database::commit();
            } catch (\Throwable $e) {
                Database::rollback();
                throw $e;
            }
            $this->activity->record(null, 'payment.gateway_paid', 'Gateway menandai pembayaran ' . $order->code . ' lunas');
            $this->access->sendTicketsEmail($order->id);
            return ['ok' => true, 'message' => 'Pembayaran diterima dan tiket diterbitkan.'];
        }

        $this->payments->updateStatus((int) $payment['id'], $status === 'expired' ? 'expired' : 'failed', null, 'Gateway webhook: ' . $status);
        if ($status === 'expired') {
            $this->orders->updateStatus($order->id, 'expired');
        }
        return ['ok' => true, 'message' => 'Status pembayaran diperbarui menjadi ' . $status . '.'];
    }

    public function sendStatusEmail(Order $order, string $subject, string $message): void
    {
        $body = '<p>Halo ' . e($order->customerName) . ',</p>'
            . '<p>' . e($message) . '</p>'
            . '<p>Kode pesanan: <strong>' . e($order->code) . '</strong></p>';
        Mailer::send($order->id, $order->customerEmail, $subject, $body);
    }

    public function payments(): PaymentRepository
    {
        return $this->payments;
    }
}
