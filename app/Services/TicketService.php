<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Repositories\EventRepository;
use App\Repositories\OrderRepository;
use App\Repositories\TicketRepository;
use App\Repositories\TicketTypeRepository;
use RuntimeException;

class TicketService
{
    private TicketRepository $tickets;
    private OrderRepository $orders;
    private EventRepository $events;
    private TicketTypeRepository $ticketTypes;

    public function __construct()
    {
        $this->tickets = new TicketRepository();
        $this->orders = new OrderRepository();
        $this->events = new EventRepository();
        $this->ticketTypes = new TicketTypeRepository();
    }

    /**
     * Menerbitkan tiket untuk pesanan yang sudah lunas. Idempotent:
     * pemanggilan ulang tidak menghasilkan tiket ganda.
     */
    public function issueForOrder(int $orderId): int
    {
        $order = $this->orders->find($orderId);
        if (!$order) {
            throw new RuntimeException('Pesanan tidak ditemukan.');
        }
        if (!$order->isPaid()) {
            throw new RuntimeException('Tiket hanya diterbitkan setelah pembayaran berhasil.');
        }
        if ($this->tickets->countForOrder($orderId) > 0) {
            return 0;
        }

        $event = $this->events->find($order->eventId);
        if (!$event) {
            throw new RuntimeException('Event tidak ditemukan.');
        }
        $items = $this->orders->items($orderId);

        $ownTransaction = !Database::connection()->inTransaction();
        if ($ownTransaction) {
            Database::begin();
        }

        try {
            $issued = 0;
            $soldByType = [];
            foreach ($items as $item) {
                for ($i = 0; $i < (int) $item['qty']; $i++) {
                    $ticketId = $this->tickets->create([
                        'order_id' => $orderId,
                        'order_item_id' => (int) $item['id'],
                        'ticket_type_id' => (int) $item['ticket_type_id'],
                        'event_id' => $order->eventId,
                        'code' => $this->generateTicketCode(),
                        'qr_token' => bin2hex(random_bytes(32)),
                        'attendee_name' => $order->customerName,
                        'status' => 'valid',
                    ]);
                    $issued++;
                    $soldByType[(int) $item['ticket_type_id']] = ($soldByType[(int) $item['ticket_type_id']] ?? 0) + 1;
                }
            }

            foreach ($soldByType as $typeId => $qty) {
                $this->ticketTypes->incrementSold($typeId, $qty);
            }

            if ($ownTransaction) {
                Database::commit();
            }
            return $issued;
        } catch (\Throwable $e) {
            if ($ownTransaction) {
                Database::rollback();
            }
            throw $e;
        }
    }

    public function generateTicketCode(): string
    {
        do {
            $code = 'TIX-' . strtoupper(bin2hex(random_bytes(5)));
            $exists = $this->tickets->findByCode($code) !== null;
        } while ($exists);
        return $code;
    }

    public function byOrder(int $orderId): array
    {
        return $this->tickets->byOrder($orderId);
    }

    public function repository(): TicketRepository
    {
        return $this->tickets;
    }
}
