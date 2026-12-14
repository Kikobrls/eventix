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

    public function ensureGatewayPayment(Order $order): array
    {
        $payment = $this->payments->latestByOrder($order->id);
        if ($payment && $payment['method'] === 'gateway' && $payment['status'] === 'pending') {
            return $payment;
        }
        if ($payment && $payment['method'] === 'gateway' && $payment['status'] === 'paid') {
            throw new RuntimeException('Pembayaran gateway sudah lunas.');
        }

        $id = $this->payments->create($order->id, [
            'method' => 'gateway',
            'provider' => 'Midtrans',
            'reference' => 'PAY-' . strtoupper(bin2hex(random_bytes(6))),
            'amount' => $order->total,
            'status' => 'pending',
        ]);
        return $this->payments->find($id) ?? [];
    }

    /**
     * Pastikan pembayaran gateway punya transaksi Snap, lalu kembalikan barisnya.
     */
    public function startGateway(Order $order, string $finishUrl, array $items, int $windowMinutes): array
    {
        $gateway = new MidtransGateway();
        if (!$gateway->isConfigured()) {
            throw new RuntimeException('Midtrans belum dikonfigurasi. Hubungi admin untuk mengisi kredensial gateway.');
        }

        $payment = $this->ensureGatewayPayment($order);
        if ((string) ($payment['snap_token'] ?? '') !== '') {
            return $payment;
        }

        $snap = $gateway->createSnapTransaction($order, $payment, $items, $finishUrl, $windowMinutes);
        $this->payments->updateGatewayMeta((int) $payment['id'], $snap['token'], $snap['redirect_url']);

        return $this->payments->find((int) $payment['id']) ?? [];
    }

    /**
     * Sinkronkan status dari Core API Midtrans (dipakai halaman finish).
     */
    public function refreshGatewayStatus(Order $order): array
    {
        $payment = $this->payments->latestByOrder($order->id);
        if (!$payment || $payment['method'] !== 'gateway') {
            throw new RuntimeException('Pesanan ini tidak menggunakan payment gateway.');
        }

        $status = (new MidtransGateway())->fetchStatus((string) $payment['reference']);
        return $this->applyMidtransStatus($order, $payment, $status);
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

    /**
     * Notifikasi HTTP dari Midtrans. Signature diverifikasi sebelum diproses;
     * setiap notifikasi dicatat di payment_webhooks untuk mencegah proses ganda.
     */
    public function handleMidtransNotification(array $payload): array
    {
        $gateway = new MidtransGateway();
        if (!$gateway->isConfigured()) {
            return ['ok' => false, 'message' => 'Gateway belum dikonfigurasi.'];
        }

        $signature = (string) ($payload['signature_key'] ?? '');
        $valid = $gateway->verifySignature($payload, $signature);
        $externalId = (string) ($payload['order_id'] ?? '') . '|'
            . (string) ($payload['transaction_status'] ?? '') . '|'
            . (string) ($payload['status_code'] ?? '');

        $isNew = $this->payments->recordWebhook(
            'midtrans',
            $externalId,
            json_encode($payload, JSON_UNESCAPED_SLASHES) ?: '{}',
            $signature,
            $valid
        );
        if (!$isNew) {
            return ['ok' => true, 'message' => 'Notifikasi duplikat diabaikan.'];
        }
        if (!$valid) {
            return ['ok' => false, 'message' => 'Signature notifikasi tidak valid.'];
        }

        $payment = $this->payments->findByReference((string) ($payload['order_id'] ?? ''));
        if (!$payment) {
            return ['ok' => false, 'message' => 'Referensi pembayaran tidak ditemukan.'];
        }
        $order = $this->orders->find((int) $payment['order_id']);
        if (!$order) {
            return ['ok' => false, 'message' => 'Pesanan tidak ditemukan.'];
        }

        return $this->applyMidtransStatus($order, $payment, $payload);
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function applyMidtransStatus(Order $order, array $payment, array $payload): array
    {
        $transactionStatus = (string) ($payload['transaction_status'] ?? '');
        $fraudStatus = (string) ($payload['fraud_status'] ?? '');
        $grossAmount = (string) ($payload['gross_amount'] ?? '');

        if ($grossAmount !== '' && abs((float) $grossAmount - (float) $payment['amount']) > 0.01) {
            return ['ok' => false, 'message' => 'Nominal notifikasi tidak cocok dengan tagihan.'];
        }

        $mapped = MidtransGateway::mapTransactionStatus($transactionStatus, $fraudStatus);
        if ($mapped === null) {
            return ['ok' => true, 'message' => 'Status ' . ($transactionStatus !== '' ? $transactionStatus : 'tidak dikenal') . ' belum final, tidak ada perubahan.'];
        }

        if ($mapped === 'paid') {
            if ($payment['status'] === 'paid') {
                return ['ok' => true, 'message' => 'Pembayaran sudah lunas sebelumnya.'];
            }
            if ($order->status === 'refunded') {
                return ['ok' => false, 'message' => 'Pesanan sudah direfund, pembayaran tidak dapat diproses.'];
            }

            Database::begin();
            try {
                $this->payments->updateStatus((int) $payment['id'], 'paid', null, 'Midtrans: ' . $transactionStatus);
                $this->orders->markPaid($order->id);
                $issued = $this->tickets->issueForOrder($order->id);
                Database::commit();
            } catch (\Throwable $e) {
                Database::rollback();
                throw $e;
            }

            $this->activity->record(null, 'payment.gateway_paid', 'Midtrans menandai pembayaran ' . $order->code . ' lunas (' . $transactionStatus . ')');
            $this->access->sendTicketsEmail($order->id);

            return ['ok' => true, 'message' => 'Pembayaran diterima. ' . ($issued > 0 ? $issued . ' tiket diterbitkan.' : 'Tiket sudah tersedia.')];
        }

        if ($mapped === 'expired') {
            $this->payments->updateStatus((int) $payment['id'], 'expired', null, 'Midtrans: expire');
            if ($order->status === 'pending') {
                $this->orders->updateStatus($order->id, 'expired');
            }
            $this->activity->record(null, 'payment.gateway_expired', 'Midtrans menandai pembayaran ' . $order->code . ' kedaluwarsa');
            return ['ok' => true, 'message' => 'Pembayaran kedaluwarsa.'];
        }

        // failed / denied / cancelled
        $this->payments->updateStatus((int) $payment['id'], 'failed', null, 'Midtrans: ' . $transactionStatus);
        $this->activity->record(null, 'payment.gateway_failed', 'Midtrans menandai pembayaran ' . $order->code . ' gagal (' . $transactionStatus . ')');
        return ['ok' => true, 'message' => 'Pembayaran gagal. Pelanggan dapat mencoba metode lain.'];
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
