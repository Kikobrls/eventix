<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Repositories\EventRepository;
use App\Repositories\OrderRepository;
use App\Repositories\ReportRepository;
use App\Repositories\TicketRepository;
use App\Services\CheckInService;

class DashboardController extends Controller
{
    public function index(): void
    {
        $reports = new ReportRepository();
        $orders = new OrderRepository();
        $events = new EventRepository();
        $tickets = new TicketRepository();

        $this->adminView('admin.dashboard', [
            'title' => 'Dashboard Admin',
            'summary' => $reports->summary(),
            'recentOrders' => $orders->recent(8),
            'upcoming' => array_slice($events->published(), 0, 4),
            'revenueSeries' => $reports->dailyRevenueSeries(7),
            'checkinToday' => (new CheckInService())->countToday(),
            'eventSales' => array_slice($reports->eventSales(date('Y-m-d', strtotime('-30 days')), date('Y-m-d')), 0, 5),
        ]);
    }
}
