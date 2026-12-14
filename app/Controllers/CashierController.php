<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Validators\Validator;
use App\Repositories\EventRepository;
use App\Repositories\OrderRepository;
use App\Repositories\TicketRepository;
use App\Repositories\TicketTypeRepository;
use App\Services\OfflineSaleService;
use RuntimeException;

class CashierController extends Controller
{
    public function index(): void
    {
        $events = new EventRepository();
        $orders = new OrderRepository();

        $eventRows = [];
        foreach ($events->published() as $event) {
            $eventRows[] = [
                'event' => $event,
                'ticketTypes' => (new TicketTypeRepository())->byEventWithReserved($event->id, true),
            ];
        }

        $this->adminView('cashier.index', [
            'title' => 'Kasir - Penjualan Offline',
            'eventRows' => $eventRows,
            'history' => $orders->forCashier((int) Auth::id(), 8),
            'todayRevenue' => $orders->cashierTodayRevenue((int) Auth::id()),
            'todayOrders' => $orders->cashierTodayCount((int) Auth::id()),
        ]);
    }

    public function sale(): void
    {
        $eventId = (int) input('event_id', 0);
        $event = (new EventRepository())->find($eventId);
        if (!$event || !$event->isPublished()) {
            flash('error', 'Pilih event yang tersedia.');
            $this->redirect('/cashier');
        }

        $data = [
            'name' => (string) input('name', ''),
            'email' => (string) input('email', ''),
            'phone' => (string) input('phone', ''),
        ];
        $errors = (new Validator($data))->validate([
            'name' => 'required|max:120',
            'email' => 'required|email|max:150',
            'phone' => 'required|phone',
        ]);
        if ($errors !== []) {
            flash_errors($errors, $_POST + ['event_id' => $eventId]);
            $this->redirect('/cashier');
        }

        $selections = [];
        $rawQty = $_POST['qty'] ?? [];
        if (is_array($rawQty)) {
            foreach ($rawQty as $typeId => $qty) {
                if ((int) $qty > 0) {
                    $selections[(int) $typeId] = (int) $qty;
                }
            }
        }
        if ($selections === []) {
            flash('error', 'Pilih minimal satu tiket.');
            $this->redirect('/cashier');
        }

        try {
            $result = (new OfflineSaleService())->sell($event, $selections, $data, (int) Auth::id());
            flash('success', 'Penjualan berhasil. Kode pesanan ' . $result['code'] . ', ' . $result['tickets'] . ' tiket diterbitkan.');
            $this->redirect('/cashier/orders/' . $result['order_id']);
        } catch (RuntimeException $e) {
            flash('error', $e->getMessage());
            $this->redirect('/cashier');
        }
    }

    public function history(): void
    {
        $orders = new OrderRepository();
        $this->adminView('cashier.history', [
            'title' => 'Riwayat Transaksi Kasir',
            'orders' => $orders->forCashier((int) Auth::id(), 100),
        ]);
    }

    public function order(array $params): void
    {
        $id = (int) $params['id'];
        $orders = new OrderRepository();
        $order = $orders->find($id);
        if (!$order || ($order->userId !== (int) Auth::id() && Auth::role() !== 'admin')) {
            flash('error', 'Transaksi tidak ditemukan.');
            $this->redirect('/cashier/history');
        }

        $this->adminView('cashier.receipt', [
            'title' => 'Bukti Transaksi ' . $order->code,
            'order' => $order,
            'event' => (new EventRepository())->find($order->eventId),
            'items' => $orders->items($order->id),
            'tickets' => (new TicketRepository())->byOrder($order->id),
        ]);
    }
}
