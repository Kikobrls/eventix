<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Repositories\OrderRepository;
use App\Services\OrderAccessService;

class OrderAccessController extends Controller
{
    public function consume(array $params): void
    {
        $service = new OrderAccessService();
        $orderId = $service->consume($params['token']);
        if ($orderId === null) {
            flash('error', 'Tautan akses tidak valid atau sudah kedaluwarsa.');
            $this->redirect('/order-lookup');
        }

        $order = (new OrderRepository())->find($orderId);
        if (!$order) {
            flash('error', 'Pesanan tidak ditemukan.');
            $this->redirect('/order-lookup');
        }

        flash('success', 'Akses pesanan ' . $order->code . ' berhasil dibuka.');
        $this->redirect('/order/' . $order->code);
    }
}
