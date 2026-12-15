<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Repositories\CategoryRepository;
use App\Repositories\EventRepository;
use App\Repositories\SettingRepository;
use App\Repositories\TicketTypeRepository;

class EventController extends Controller
{
    public function index(): void
    {
        $events = new EventRepository();
        $categories = new CategoryRepository();
        $settings = new SettingRepository();

        $filters = [
            'q' => (string) input('q', ''),
            'category' => (string) input('category', ''),
            'date' => (string) input('date', ''),
            'availability' => (string) input('availability', ''),
        ];
        $page = max(1, (int) input('page', 1));
        $perPage = 9;
        $total = $events->countSearch($filters);
        $rows = $events->search($filters, $perPage, ($page - 1) * $perPage);

        $this->view('public.events', [
            'title' => 'Daftar Event - ' . $settings->get('app_name', 'EventTix'),
            'events' => $rows,
            'categories' => $categories->all(),
            'filters' => $filters,
            'page' => $page,
            'pages' => max(1, (int) ceil($total / $perPage)),
            'total' => $total,
            'settings' => $settings,
        ]);
    }

    public function show(array $params): void
    {
        $events = new EventRepository();
        $settings = new SettingRepository();
        $event = $events->findBySlug($params['slug']);
        if (!$event || !$event->isPublished()) {
            \App\Core\Router::abort(404, 'Event tidak ditemukan atau belum dipublikasikan.');
        }

        $types = (new TicketTypeRepository())->byEventWithReserved($event->id, true);
        $upcoming = array_values(array_filter(
            $events->published(),
            static fn ($row) => $row->id !== $event->id
        ));

        $this->view('public.event-detail', [
            'title' => $event->title . ' - ' . $settings->get('app_name', 'EventTix'),
            'event' => $event,
            'ticketTypes' => $types,
            'media' => (new \App\Repositories\MediaRepository())->forEvent($event->id),
            'related' => array_slice($upcoming, 0, 3),
            'settings' => $settings,
        ]);
    }
}
