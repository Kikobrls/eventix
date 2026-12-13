<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Ticket;
use App\Repositories\OrderRepository;
use App\Repositories\SettingRepository;
use App\Repositories\TicketRepository;
use App\Support\QrCode;

class TicketController extends Controller
{
    public function show(array $params): void
    {
        [$order, $ticketRow] = $this->resolve($params);
        $tickets = new TicketRepository();

        $this->view('public.ticket', [
            'title' => 'E-Ticket ' . $ticketRow['code'],
            'order' => $order,
            'ticket' => $ticketRow,
            'allTickets' => $tickets->byOrder($order->id),
            'settings' => new SettingRepository(),
        ], null);
    }

    public function qr(array $params): void
    {
        [, $ticketRow] = $this->resolve($params);
        $ticket = Ticket::fromRow($ticketRow);
        $png = QrCode::render($ticket->qrPayload())->png(10);
        header('Content-Type: image/png');
        header('Cache-Control: private, max-age=3600');
        echo $png;
    }

    public function printAll(array $params): void
    {
        $orders = new OrderRepository();
        $order = $orders->findByCode($params['code']);
        if (!$order) {
            \App\Core\Router::abort(404, 'Pesanan tidak ditemukan.');
        }
        $this->ensureOrderAccess($order->id);
        if (!$order->isPaid()) {
            flash('error', 'Tiket hanya tersedia setelah pembayaran lunas.');
            $this->redirect('/order/' . $order->code);
        }

        $tickets = (new TicketRepository())->byOrder($order->id);
        if ($tickets === []) {
            flash('error', 'Tiket belum diterbitkan untuk pesanan ini.');
            $this->redirect('/order/' . $order->code);
        }

        $this->view('public.ticket-print', [
            'title' => 'Cetak Tiket ' . $order->code,
            'order' => $order,
            'tickets' => $tickets,
            'settings' => new SettingRepository(),
        ], null);
    }

    private function resolve(array $params): array
    {
        $orders = new OrderRepository();
        $order = $orders->findByCode($params['code']);
        if (!$order) {
            \App\Core\Router::abort(404, 'Pesanan tidak ditemukan.');
        }
        $this->ensureOrderAccess($order->id);

        $ticketRow = (new TicketRepository())->ticketForUser((int) $params['ticketId'], $order->id);
        if (!$ticketRow) {
            \App\Core\Router::abort(404, 'Tiket tidak ditemukan pada pesanan ini.');
        }
        return [$order, $ticketRow];
    }
}
