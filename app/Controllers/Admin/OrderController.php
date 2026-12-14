<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Repositories\EventRepository;
use App\Repositories\OrderRepository;
use App\Repositories\PaymentRepository;
use App\Repositories\TicketRepository;
use App\Services\CheckoutService;
use App\Services\RefundService;
use RuntimeException;

class OrderController extends Controller
{
    public function index(): void
    {
        $orders = new OrderRepository();
        $filters = [
            'q' => (string) input('q', ''),
            'status' => (string) input('status', ''),
            'event_id' => (string) input('event_id', ''),
            'channel' => (string) input('channel', ''),
        ];
        $page = max(1, (int) input('page', 1));
        $perPage = 20;
        $total = $orders->count($filters);

        $this->adminView('admin.orders.index', [
            'title' => 'Manajemen Pesanan',
            'orders' => $orders->list($filters, $perPage, ($page - 1) * $perPage),
            'filters' => $filters,
            'page' => $page,
            'pages' => max(1, (int) ceil($total / $perPage)),
            'total' => $total,
            'events' => (new EventRepository())->all(),
        ]);
    }

    public function show(array $params): void
    {
        $orders = new OrderRepository();
        $order = $orders->find((int) $params['id']);
        if (!$order) {
            $this->redirect('/admin/orders');
        }
        $payments = new PaymentRepository();
        $refundService = new RefundService();

        $this->adminView('admin.orders.show', [
            'title' => 'Detail Pesanan ' . $order->code,
            'order' => $order,
            'event' => (new EventRepository())->find($order->eventId),
            'items' => $orders->items($order->id),
            'payments' => $payments->findByOrder($order->id),
            'tickets' => (new TicketRepository())->byOrder($order->id),
            'refunds' => $refundService->orderRefunds($order->id),
            'canRefund' => $refundService->canRequest($order->id),
        ]);
    }

    public function cancel(array $params): void
    {
        $id = (int) $params['id'];
        $reason = (string) input('reason', 'Dibatalkan oleh admin');
        try {
            (new CheckoutService())->cancelOrder($id, $reason, \App\Core\Auth::id());
            flash('success', 'Pesanan berhasil dibatalkan.');
        } catch (RuntimeException $e) {
            flash('error', $e->getMessage());
        }
        $this->redirect('/admin/orders/' . $id);
    }
}
