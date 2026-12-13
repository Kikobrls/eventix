<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Event;
use RuntimeException;

class OfflineSaleService
{
    private CheckoutService $checkout;
    private TicketService $tickets;
    private OrderAccessService $access;

    public function __construct()
    {
        $this->checkout = new CheckoutService();
        $this->tickets = new TicketService();
        $this->access = new OrderAccessService();
    }

    /**
     * @param array<int,int> $selections
     */
    public function sell(Event $event, array $selections, array $customer, int $cashierId): array
    {
        $result = $this->checkout->createOrder($event, $selections, $customer, 'offline', 'cash', $cashierId);
        if (!$result['paid']) {
            throw new RuntimeException('Penjualan offline harus langsung lunas.');
        }
        $issued = $this->tickets->issueForOrder((int) $result['order_id']);
        $this->access->sendTicketsEmail((int) $result['order_id']);
        (new ActivityService())->record(
            $cashierId,
            'sale.offline',
            'Penjualan offline ' . $result['code'] . ' sebesar ' . money($result['total']) . ' (' . $issued . ' tiket)'
        );

        return ['order_id' => $result['order_id'], 'code' => $result['code'], 'tickets' => $issued, 'total' => $result['total']];
    }
}
