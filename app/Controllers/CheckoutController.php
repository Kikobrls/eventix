<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Validators\Validator;
use App\Repositories\EventRepository;
use App\Repositories\OrderRepository;
use App\Repositories\PaymentRepository;
use App\Repositories\SettingRepository;
use App\Repositories\TicketRepository;
use App\Repositories\TicketTypeRepository;
use App\Services\CheckoutService;
use RuntimeException;

class CheckoutController extends Controller
{
    public function form(array $params): void
    {
        $events = new EventRepository();
        $settings = new SettingRepository();
        $event = $events->findBySlug($params['slug']);
        if (!$event || !$event->isPublished()) {
            \App\Core\Router::abort(404, 'Event tidak ditemukan.');
        }

        $this->view('public.checkout', [
            'title' => 'Checkout - ' . $event->title,
            'event' => $event,
            'ticketTypes' => (new TicketTypeRepository())->byEventWithReserved($event->id, true),
            'settings' => $settings,
        ]);
    }

    public function store(array $params): void
    {
        $events = new EventRepository();
        $event = $events->findBySlug($params['slug']);
        if (!$event || !$event->isPublished()) {
            \App\Core\Router::abort(404, 'Event tidak ditemukan.');
        }

        $data = [
            'name' => (string) input('name', ''),
            'email' => (string) input('email', ''),
            'phone' => (string) input('phone', ''),
            'payment_method' => (string) input('payment_method', 'manual'),
        ];
        $errors = (new Validator($data))->validate([
            'name' => 'required|max:120',
            'email' => 'required|email|max:150',
            'phone' => 'required|phone',
            'payment_method' => 'required|in:manual,gateway',
        ]);

        $selections = [];
        $rawQty = $_POST['qty'] ?? [];
        if (is_array($rawQty)) {
            foreach ($rawQty as $typeId => $qty) {
                $qty = (int) $qty;
                if ($qty > 0) {
                    $selections[(int) $typeId] = $qty;
                }
            }
        }
        if ($selections === []) {
            $errors['qty'] = 'Pilih jumlah tiket yang ingin dibeli.';
        }

        if ($errors !== []) {
            flash_errors($errors, $data + ['qty' => $rawQty]);
            $this->back();
        }

        try {
            $result = (new CheckoutService())->createOrder(
                $event,
                $selections,
                ['name' => $data['name'], 'email' => $data['email'], 'phone' => $data['phone']],
                'online',
                $data['payment_method']
            );
        } catch (RuntimeException $e) {
            flash('error', $e->getMessage());
            flash_errors([], $data);
            $this->back();
        }

        $windowMinutes = max(30, (int) (new SettingRepository())->get('payment_window_minutes', '120'));

        Session::put('_order_access', [
            'order_id' => $result['order_id'],
            'email' => $data['email'],
            'expires_at' => time() + $windowMinutes * 60,
        ]);

        (new \App\Services\ActivityService())->record(
            null,
            'order.created',
            'Pesanan online ' . $result['code'] . ' dibuat untuk ' . $event->title
        );

        flash('success', 'Pesanan berhasil dibuat. Kode pesanan: ' . $result['code']);
        $this->redirect($result['paid'] || $data['payment_method'] === 'manual'
            ? '/payment/' . $result['code']
            : '/payment/' . $result['code'] . '/gateway');
    }

    public function show(array $params): void
    {
        $orders = new OrderRepository();
        $settings = new SettingRepository();
        $order = $orders->findByCode($params['code']);
        if (!$order) {
            \App\Core\Router::abort(404, 'Pesanan tidak ditemukan.');
        }
        $this->ensureOrderAccess($order->id, $order->code);

        $payments = new PaymentRepository();
        $tickets = new TicketRepository();

        $this->view('public.order-status', [
            'title' => 'Pesanan ' . $order->code,
            'order' => $order,
            'items' => $orders->items($order->id),
            'payment' => $payments->latestByOrder($order->id),
            'tickets' => $tickets->byOrder($order->id),
            'event' => (new EventRepository())->find($order->eventId),
            'settings' => $settings,
        ]);
    }
}
