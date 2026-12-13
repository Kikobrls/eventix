<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Repositories\OrderRepository;

class CustomerController extends Controller
{
    public function index(): void
    {
        $search = (string) input('q', '');
        $this->adminView('admin.customers', [
            'title' => 'Data Pelanggan',
            'customers' => (new OrderRepository())->customers($search),
            'search' => $search,
        ]);
    }
}
