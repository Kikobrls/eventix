<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Repositories\EventRepository;
use App\Repositories\TicketRepository;
use App\Services\CheckInService;

class CheckinController extends Controller
{
    public function index(): void
    {
        $events = new EventRepository();
        $service = new CheckInService();

        $this->adminView('checkin.index', [
            'title' => 'Dashboard Check-in',
            'events' => $events->published(),
            'todayCount' => $service->countToday(),
            'recent' => $service->recent(10),
        ]);
    }

    public function scanner(): void
    {
        $eventId = (int) input('event_id', 0);
        $events = new EventRepository();
        $event = $eventId ? $events->find($eventId) : null;
        $stats = $event ? (new TicketRepository())->statsByEvent($event->id) : null;

        $this->adminView('checkin.scanner', [
            'title' => 'Scanner QR Code',
            'events' => $events->published(),
            'selectedEvent' => $event,
            'stats' => $stats,
            'recent' => (new CheckInService())->recent(8, $event?->id),
        ]);
    }

    public function scan(): void
    {
        $code = (string) input('code', '');
        $eventId = (int) input('event_id', 0) ?: null;
        $wantsJson = strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest';

        if ($code === '') {
            $result = ['result' => 'not_found', 'message' => 'Kode tiket kosong.', 'ticket' => null];
        } else {
            $result = (new CheckInService())->scan($code, (int) Auth::id(), $eventId);
        }

        if ($wantsJson) {
            header('Content-Type: application/json');
            echo json_encode($result);
            return;
        }

        $type = match ($result['result']) {
            'valid' => 'success',
            'duplicate' => 'error',
            default => 'error',
        };
        flash($type, $result['message']);
        $this->redirect('/checkin/scanner' . ($eventId ? '?event_id=' . $eventId : ''));
    }

    public function history(): void
    {
        $eventId = (int) input('event_id', 0) ?: null;
        $this->adminView('checkin.history', [
            'title' => 'Riwayat Check-in',
            'logs' => (new CheckInService())->recent(200, $eventId),
            'events' => (new EventRepository())->all(),
            'selectedEventId' => $eventId,
        ]);
    }
}
