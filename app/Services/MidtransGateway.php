<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\App;
use App\Models\Order;
use App\Repositories\OrderRepository;
use RuntimeException;

/**
 * Klien Midtrans Snap + Core API.
 *
 * Kredensial dibaca dari config `payment.midtrans` (env MIDTRANS_*).
 * Sandbox dipakai kecuali MIDTRANS_IS_PRODUCTION=true.
 */
class MidtransGateway
{
    private string $serverKey;
    private string $clientKey;
    private bool $production;

    public function __construct()
    {
        $config = (array) App::config('payment.midtrans', []);
        $this->serverKey = (string) ($config['server_key'] ?? '');
        $this->clientKey = (string) ($config['client_key'] ?? '');
        $this->production = (bool) ($config['is_production'] ?? false);
    }

    public function isConfigured(): bool
    {
        return $this->serverKey !== '' && $this->clientKey !== '';
    }

    public function clientKey(): string
    {
        return $this->clientKey;
    }

    public function isProduction(): bool
    {
        return $this->production;
    }

    public function snapBaseUrl(): string
    {
        return $this->production
            ? 'https://app.midtrans.com'
            : 'https://app.sandbox.midtrans.com';
    }

    public function apiBaseUrl(): string
    {
        return $this->production
            ? 'https://api.midtrans.com'
            : 'https://api.sandbox.midtrans.com';
    }

    /**
     * Membuat transaksi Snap. Mengembalikan ['token' => ..., 'redirect_url' => ...].
     *
     * @param array<string, mixed> $payment baris tabel payments
     * @param array<int, array<string, mixed>> $items baris order_items
     * @return array{token: string, redirect_url: string}
     */
    public function createSnapTransaction(Order $order, array $payment, array $items, string $finishUrl, int $windowMinutes): array
    {
        if (!$this->isConfigured()) {
            throw new RuntimeException('Midtrans belum dikonfigurasi. Isi MIDTRANS_SERVER_KEY dan MIDTRANS_CLIENT_KEY.');
        }

        $itemDetails = [];
        foreach ($items as $item) {
            $itemDetails[] = [
                'id' => 'T' . (int) $item['ticket_type_id'],
                'price' => (int) round((float) $item['unit_price']),
                'quantity' => (int) $item['qty'],
                'name' => mb_substr('Tiket ' . (string) $item['ticket_name'], 0, 50),
            ];
        }
        $serviceFee = (float) $order->serviceFee;
        if ($serviceFee > 0) {
            $itemDetails[] = [
                'id' => 'FEE',
                'price' => (int) round($serviceFee),
                'quantity' => 1,
                'name' => 'Biaya layanan',
            ];
        }

        $payload = [
            'transaction_details' => [
                'order_id' => (string) $payment['reference'],
                'gross_amount' => (int) round((float) $payment['amount']),
            ],
            'item_details' => $itemDetails,
            'customer_details' => [
                'first_name' => mb_substr($order->customerName, 0, 50),
                'email' => $order->customerEmail,
                'phone' => $order->customerPhone,
            ],
            'expiry' => [
                'unit' => 'minutes',
                'duration' => max(15, $windowMinutes),
            ],
            'callbacks' => ['finish' => $finishUrl],
            'credit_card' => ['secure' => true],
        ];

        $response = $this->request(
            'POST',
            $this->snapBaseUrl() . '/snap/v1/transactions',
            $payload
        );
        $token = (string) ($response['token'] ?? '');
        $redirect = (string) ($response['redirect_url'] ?? '');
        if ($token === '' || $redirect === '') {
            throw new RuntimeException('Respons Midtrans tidak memuat token pembayaran.');
        }

        return ['token' => $token, 'redirect_url' => $redirect];
    }

    /**
     * @return array<string, mixed>
     */
    public function fetchStatus(string $orderId): array
    {
        if (!$this->isConfigured()) {
            throw new RuntimeException('Midtrans belum dikonfigurasi.');
        }
        return $this->request('GET', $this->apiBaseUrl() . '/v2/' . rawurlencode($orderId) . '/status');
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function verifySignature(array $payload, ?string $signature = null): bool
    {
        $expected = self::computeSignature(
            (string) ($payload['order_id'] ?? ''),
            (string) ($payload['status_code'] ?? ''),
            (string) ($payload['gross_amount'] ?? ''),
            $this->serverKey
        );
        $provided = $signature ?? (string) ($payload['signature_key'] ?? '');
        return $this->serverKey !== '' && $provided !== '' && hash_equals($expected, $provided);
    }

    public static function computeSignature(string $orderId, string $statusCode, string $grossAmount, string $serverKey): string
    {
        return hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);
    }

    /**
     * Petakan status transaksi Midtrans ke status internal pembayaran.
     * Null berarti belum final (mis. pending / challenge), tidak ada perubahan.
     */
    public static function mapTransactionStatus(string $transactionStatus, string $fraudStatus = ''): ?string
    {
        return match ($transactionStatus) {
            'settlement' => 'paid',
            'capture' => $fraudStatus === 'challenge' ? null : ($fraudStatus === 'deny' ? 'failed' : 'paid'),
            'deny' => 'failed',
            'cancel' => 'failed',
            'failure' => 'failed',
            'expire' => 'expired',
            default => null,
        };
    }

    /**
     * @param array<string, mixed>|null $payload
     * @return array<string, mixed>
     */
    private function request(string $method, string $url, ?array $payload = null): array
    {
        if (!function_exists('curl_init')) {
            throw new RuntimeException('Ekstensi cURL tidak tersedia untuk menghubungi Midtrans.');
        }

        $ch = curl_init($url);
        $headers = [
            'Accept: application/json',
            'Content-Type: application/json',
            'Authorization: Basic ' . base64_encode($this->serverKey . ':'),
        ];
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 25,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload ?? [], JSON_UNESCAPED_SLASHES));
        }

        $body = curl_exec($ch);
        $error = curl_error($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);

        if ($body === false) {
            throw new RuntimeException('Gagal menghubungi Midtrans: ' . ($error !== '' ? $error : 'koneksi gagal') . '.');
        }

        $decoded = json_decode((string) $body, true);
        if (!is_array($decoded)) {
            throw new RuntimeException('Respons Midtrans tidak dapat dibaca (HTTP ' . $status . ').');
        }
        if ($status >= 400) {
            $messages = $decoded['error_messages'] ?? null;
            $detail = is_array($messages) ? implode(' ', array_map('strval', $messages)) : (string) ($decoded['status_message'] ?? 'permintaan ditolak');
            throw new RuntimeException('Midtrans menolak permintaan: ' . $detail . '.');
        }

        return $decoded;
    }
}
