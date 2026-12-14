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
        $service = new CheckInService();
        $officerId = (int) Auth::id();
        $isOfficer = $this->isOfficer();

        $this->adminView('checkin.index', [
            'title' => 'Dashboard Check-in',
            'events' => $this->availableEvents(true),
            'todayCount' => $isOfficer ? $service->countTodayForOfficer($officerId) : $service->countToday(),
            'recent' => $isOfficer ? $service->recentForOfficer($officerId, 10) : $service->recent(10),
        ]);
    }

    public function scanner(): void
    {
        $eventId = (int) input('event_id', 0);
        $events = $this->availableEvents(true);
        $event = null;
        if ($eventId) {
            $event = (new EventRepository())->find($eventId);
            if ($event && !$this->canAccessEvent($eventId)) {
                flash('error', 'Anda tidak ditugaskan pada event tersebut.');
                $this->redirect('/checkin/scanner');
            }
        }
        $stats = $event ? (new TicketRepository())->statsByEvent($event->id) : null;
        $service = new CheckInService();

        $this->adminView('checkin.scanner', [
            'title' => 'Scanner QR Code',
            'events' => $events,
            'selectedEvent' => $event,
            'stats' => $stats,
            'recent' => $this->isOfficer()
                ? $service->recentForOfficer((int) Auth::id(), 8, $event?->id)
                : $service->recent(8, $event?->id),
        ]);
    }

    public function scan(): void
    {
        $code = (string) input('code', '');
        $eventId = (int) input('event_id', 0) ?: null;
        $wantsJson = strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest';

        if ($eventId !== null && !$this->canAccessEvent($eventId)) {
            $result = ['result' => 'invalid', 'message' => 'Anda tidak ditugaskan pada event tersebut.', 'ticket' => null];
        } elseif ($code === '') {
            $result = ['result' => 'not_found', 'message' => 'Kode tiket kosong.', 'ticket' => null];
        } else {
            $result = (new CheckInService())->scan($code, (int) Auth::id(), $eventId, $this->isOfficer());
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
        if ($eventId !== null && !$this->canAccessEvent($eventId)) {
            flash('error', 'Anda tidak ditugaskan pada event tersebut.');
            $this->redirect('/checkin/history');
        }

        $service = new CheckInService();
        $logs = $this->isOfficer()
            ? $service->recentForOfficer((int) Auth::id(), 200, $eventId)
            : $service->recent(200, $eventId);

        $this->adminView('checkin.history', [
            'title' => 'Riwayat Check-in',
            'logs' => $logs,
            'events' => $this->availableEvents(false),
            'selectedEventId' => $eventId,
        ]);
    }

    private function isOfficer(): bool
    {
        return Auth::role() === 'petugas';
    }

    private function canAccessEvent(int $eventId): bool
    {
        if (!$this->isOfficer()) {
            return true;
        }
        return (new EventRepository())->isAssignedTo($eventId, (int) Auth::id());
    }

    /**
     * Officers see only assigned events; admins see everything.
     *
     * @return \App\Models\Event[]
     */
    private function availableEvents(bool $publishedOnly): array
    {
        $repository = new EventRepository();
        if ($this->isOfficer()) {
            return $publishedOnly
                ? $repository->forOfficer((int) Auth::id(), true)
                : $repository->forOfficerRows((int) Auth::id());
        }
        return $publishedOnly ? $repository->published() : $repository->all();
    }
}
