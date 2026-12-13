<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Session;
use App\Repositories\OrderAccessRepository;
use App\Repositories\OrderRepository;
use App\Repositories\TicketRepository;
use App\Support\Mailer;
use RuntimeException;

class OrderAccessService
{
    private OrderAccessRepository $tokens;
    private OrderRepository $orders;
    private TicketRepository $tickets;

    public function __construct()
    {
        $this->tokens = new OrderAccessRepository();
        $this->orders = new OrderRepository();
        $this->tickets = new TicketRepository();
    }

    public function requestAccess(string $code, string $email): array
    {
        $order = $this->orders->findByCodeAndEmail($code, $email);
        if (!$order) {
            throw new RuntimeException('Kode pesanan dan email tidak cocok.');
        }
        $token = $this->tokens->issue($order->id, $order->customerEmail);
        $link = url('/order/access/' . $token);

        $body = '<p>Halo ' . e($order->customerName) . ',</p>'
            . '<p>Gunakan tautan berikut untuk membuka pesanan <strong>' . e($order->code) . '</strong> dan e-ticket Anda. Tautan berlaku 30 menit.</p>'
            . '<p><a href="' . e($link) . '">Buka Pesanan</a></p>'
            . '<p>Jika Anda tidak merasa meminta akses ini, abaikan email ini.</p>';
        Mailer::send($order->id, $order->customerEmail, 'Akses Pesanan ' . $order->code, $body);

        return ['order' => $order, 'token' => $token];
    }

    public function consume(string $token): ?int
    {
        $row = $this->tokens->consume($token);
        if (!$row) {
            return null;
        }
        $this->tokens->markUsed((int) $row['id']);
        Session::put('_order_access', [
            'order_id' => (int) $row['order_id'],
            'email' => $row['email'],
            'expires_at' => time() + 1800,
        ]);
        return (int) $row['order_id'];
    }

    public function currentOrderId(): ?int
    {
        $access = Session::get('_order_access');
        if (!$access || ($access['expires_at'] ?? 0) < time()) {
            return null;
        }
        return (int) $access['order_id'];
    }

    public function forget(): void
    {
        Session::forget('_order_access');
    }

    public function sendTicketsEmail(int $orderId): bool
    {
        $order = $this->orders->find($orderId);
        if (!$order) {
            return false;
        }
        $ticketRows = $this->tickets->byOrder($orderId);
        $token = $this->tokens->issue($orderId, $order->customerEmail);
        $link = url('/order/access/' . $token);

        $rows = '';
        foreach ($ticketRows as $ticket) {
            $rows .= '<tr>'
                . '<td style="padding:6px 10px;border-bottom:1px solid #eee;">' . e($ticket['type_name']) . '</td>'
                . '<td style="padding:6px 10px;border-bottom:1px solid #eee;font-family:monospace;">' . e($ticket['code']) . '</td>'
                . '</tr>';
        }

        $body = '<p>Halo ' . e($order->customerName) . ',</p>'
            . '<p>Pembayaran pesanan <strong>' . e($order->code) . '</strong> telah dikonfirmasi. E-ticket Anda sudah diterbitkan.</p>'
            . '<table style="border-collapse:collapse;margin:12px 0;">' . $rows . '</table>'
            . '<p>Buka e-ticket dan QR Code melalui tautan berikut (berlaku 30 menit, dapat diminta ulang):</p>'
            . '<p><a href="' . e($link) . '">Lihat E-Ticket</a></p>'
            . '<p>Simpan email ini atau cetak tiket sebelum acara.</p>';
        return Mailer::send($orderId, $order->customerEmail, 'E-Ticket Pesanan ' . $order->code, $body);
    }
}
