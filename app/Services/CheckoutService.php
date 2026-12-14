<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\Event;
use App\Repositories\EventRepository;
use App\Repositories\OrderRepository;
use App\Repositories\PaymentRepository;
use App\Repositories\SettingRepository;
use App\Repositories\TicketTypeRepository;
use RuntimeException;

class CheckoutService
{
    private OrderRepository $orders;
    private TicketTypeRepository $types;
    private PaymentRepository $payments;
    private SettingRepository $settings;
    private EventRepository $events;

    public function __construct()
    {
        $this->orders = new OrderRepository();
        $this->types = new TicketTypeRepository();
        $this->payments = new PaymentRepository();
        $this->settings = new SettingRepository();
        $this->events = new EventRepository();
    }

    /**
     * Membuat pesanan dengan penguncian baris untuk mencegah overselling.
     *
     * @param array<int,int> $selections ticket_type_id => qty
     */
    public function createOrder(
        Event $event,
        array $selections,
        array $customer,
        string $channel = 'online',
        string $paymentMethod = 'manual',
        ?int $cashierId = null,
        ?string $paymentProvider = null
    ): array {
        if (!$event->isPublished()) {
            throw new RuntimeException('Event belum dipublikasikan.');
        }

        $selections = array_filter($selections, static fn ($qty) => (int) $qty > 0);
        if ($selections === []) {
            throw new RuntimeException('Pilih minimal satu tiket.');
        }

        $now = date('Y-m-d H:i:s');
        Database::begin();
        try {
            $subtotal = 0.0;
            $items = [];
            foreach ($selections as $typeId => $qty) {
                $qty = (int) $qty;
                $row = $this->types->findForUpdate((int) $typeId);
                if (!$row || (int) $row['event_id'] !== $event->id) {
                    throw new RuntimeException('Jenis tiket tidak ditemukan.');
                }
                $type = \App\Models\TicketType::fromRow($row);
                if (!$type->isActive) {
                    throw new RuntimeException('Jenis tiket ' . $type->name . ' tidak aktif.');
                }
                if ($type->salesStart && $now < $type->salesStart) {
                    throw new RuntimeException('Penjualan ' . $type->name . ' belum dibuka.');
                }
                if ($type->salesEnd && $now > $type->salesEnd) {
                    throw new RuntimeException('Penjualan ' . $type->name . ' sudah ditutup.');
                }
                if ($qty < $type->minPerOrder || $qty > $type->maxPerOrder) {
                    throw new RuntimeException('Jumlah ' . $type->name . ' harus antara ' . $type->minPerOrder . ' dan ' . $type->maxPerOrder . '.');
                }
                $reserved = $this->types->reservedQty($type->id);
                $available = $type->quota - $type->sold - $reserved;
                if ($qty > $available) {
                    throw new RuntimeException('Kuota ' . $type->name . ' tidak mencukupi. Tersisa ' . max(0, $available) . ' tiket.');
                }

                $lineTotal = $type->price * $qty;
                $subtotal += $lineTotal;
                $items[] = [
                    'ticket_type_id' => $type->id,
                    'ticket_name' => $type->name,
                    'unit_price' => $type->price,
                    'qty' => $qty,
                    'line_total' => $lineTotal,
                ];
            }

            $serviceFee = (float) ($this->settings->get('service_fee', '0') ?? 0);
            $total = $subtotal + $serviceFee;
            $settleImmediately = $paymentMethod === 'cash';

            $windowMinutes = (int) ($this->settings->get('payment_window_minutes', '120') ?? 120);
            $expiresAt = $settleImmediately ? null : date('Y-m-d H:i:s', time() + $windowMinutes * 60);
            $code = $this->generateOrderCode();

            $orderId = $this->orders->create([
                'code' => $code,
                'event_id' => $event->id,
                'user_id' => $cashierId,
                'customer_name' => $customer['name'],
                'customer_email' => $customer['email'],
                'customer_phone' => $customer['phone'],
                'channel' => $channel,
                'status' => $settleImmediately ? 'paid' : 'pending',
                'subtotal' => $subtotal,
                'service_fee' => $serviceFee,
                'total' => $total,
                'payment_method' => $paymentMethod,
                'expires_at' => $expiresAt,
                'notes' => null,
            ]);

            foreach ($items as $item) {
                $this->orders->addItem($orderId, $item);
            }

            $provider = $paymentMethod === 'gateway' ? ($paymentProvider ?? 'Midtrans') : null;
            $reference = $paymentMethod === 'gateway' ? 'PAY-' . strtoupper(bin2hex(random_bytes(5))) : null;
            $paymentId = $this->payments->create($orderId, [
                'method' => $paymentMethod,
                'provider' => $provider,
                'reference' => $reference,
                'amount' => $total,
                'status' => $settleImmediately ? 'paid' : 'pending',
                'notes' => $settleImmediately ? 'Dibayar tunai di kasir' : null,
            ]);
            if ($settleImmediately) {
                $this->payments->markManuallyPaid($paymentId, (int) $cashierId);
            }

            Database::commit();

            return [
                'order_id' => $orderId,
                'code' => $code,
                'payment_id' => $paymentId,
                'total' => $total,
                'paid' => $settleImmediately,
                'reference' => $reference,
            ];
        } catch (\Throwable $e) {
            Database::rollback();
            throw $e;
        }
    }

    public function generateOrderCode(): string
    {
        $prefix = $this->settings->get('invoice_prefix', 'EVT') ?? 'EVT';
        do {
            $code = $prefix . '-' . date('ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));
            $exists = $this->orders->findByCode($code) !== null;
        } while ($exists);
        return $code;
    }

    public function cancelOrder(int $orderId, string $reason, ?int $userId): void
    {
        $order = $this->orders->find($orderId);
        if (!$order) {
            throw new RuntimeException('Pesanan tidak ditemukan.');
        }
        if ($order->status === 'paid') {
            throw new RuntimeException('Pesanan yang sudah lunas tidak dapat dibatalkan langsung. Gunakan proses refund.');
        }

        Database::begin();
        try {
            $this->orders->updateStatus($orderId, 'cancelled');
            $this->payments->failPendingForOrder($orderId, $reason);
            Database::commit();
        } catch (\Throwable $e) {
            Database::rollback();
            throw $e;
        }

        (new ActivityService())->record($userId, 'order.cancelled', 'Pesanan ' . $order->code . ' dibatalkan: ' . $reason);
    }

    public function expireOverdueOrders(): int
    {
        return $this->orders->expireOverdue();
    }

    public function events(): EventRepository
    {
        return $this->events;
    }
}
