<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Repositories\CheckInRepository;
use App\Repositories\EventRepository;
use App\Repositories\TicketRepository;

class CheckInService
{
    private TicketRepository $tickets;
    private CheckInRepository $checkIns;
    private EventRepository $events;

    public function __construct()
    {
        $this->tickets = new TicketRepository();
        $this->checkIns = new CheckInRepository();
        $this->events = new EventRepository();
    }

    /**
     * Validasi tiket dalam satu transaksi database (atomic check-in).
     * Hasil: valid | duplicate | invalid | not_found.
     */
    public function scan(string $rawCode, int $officerId, ?int $eventId = null, bool $restrictToAssigned = false): array
    {
        $token = preg_replace('/^EVTIX:/i', '', trim($rawCode));
        $ip = $_SERVER['REMOTE_ADDR'] ?? null;

        Database::begin();
        try {
            $ticket = $this->tickets->findByToken($token);
            if (!$ticket && str_starts_with($rawCode, 'TIX-')) {
                $byCode = $this->tickets->findByCode($rawCode);
                if ($byCode) {
                    $ticket = $this->tickets->findByToken($byCode['qr_token']);
                }
            }

            if (!$ticket) {
                $this->checkIns->record([
                    'ticket_id' => null,
                    'event_id' => $eventId,
                    'officer_id' => $officerId,
                    'result' => 'invalid',
                    'notes' => 'Kode tiket tidak ditemukan',
                    'ip' => $ip,
                ]);
                Database::commit();
                return ['result' => 'not_found', 'message' => 'Kode tiket tidak ditemukan.', 'ticket' => null];
            }

            $ticketEventId = (int) $ticket['event_id'];
            if ($restrictToAssigned && !$this->events->isAssignedTo($ticketEventId, $officerId)) {
                $this->checkIns->record([
                    'ticket_id' => (int) $ticket['id'],
                    'event_id' => $ticketEventId,
                    'officer_id' => $officerId,
                    'result' => 'invalid',
                    'notes' => 'Petugas tidak ditugaskan pada event ini',
                    'ip' => $ip,
                ]);
                Database::commit();
                return ['result' => 'invalid', 'message' => 'Anda tidak ditugaskan pada event tiket ini.', 'ticket' => $ticket];
            }
            if ($eventId !== null && $ticketEventId !== $eventId) {
                $this->checkIns->record([
                    'ticket_id' => (int) $ticket['id'],
                    'event_id' => $eventId,
                    'officer_id' => $officerId,
                    'result' => 'invalid',
                    'notes' => 'Tiket milik event lain',
                    'ip' => $ip,
                ]);
                Database::commit();
                return ['result' => 'invalid', 'message' => 'Tiket ini bukan untuk event yang dipilih.', 'ticket' => $ticket];
            }

            if ($ticket['order_status'] !== 'paid') {
                $this->checkIns->record([
                    'ticket_id' => (int) $ticket['id'],
                    'event_id' => $ticketEventId,
                    'officer_id' => $officerId,
                    'result' => 'invalid',
                    'notes' => 'Pembayaran belum lunas',
                    'ip' => $ip,
                ]);
                Database::commit();
                return ['result' => 'invalid', 'message' => 'Pembayaran tiket belum lunas.', 'ticket' => $ticket];
            }

            if ($ticket['status'] === 'used') {
                $this->checkIns->record([
                    'ticket_id' => (int) $ticket['id'],
                    'event_id' => $ticketEventId,
                    'officer_id' => $officerId,
                    'result' => 'duplicate',
                    'notes' => 'Tiket sudah dipakai sebelumnya',
                    'ip' => $ip,
                ]);
                Database::commit();
                return [
                    'result' => 'duplicate',
                    'message' => 'Tiket sudah digunakan pada ' . datetime_id($ticket['used_at']) . '.',
                    'ticket' => $ticket,
                ];
            }

            if ($ticket['status'] !== 'valid') {
                $this->checkIns->record([
                    'ticket_id' => (int) $ticket['id'],
                    'event_id' => $ticketEventId,
                    'officer_id' => $officerId,
                    'result' => 'invalid',
                    'notes' => 'Status tiket ' . $ticket['status'],
                    'ip' => $ip,
                ]);
                Database::commit();
                return ['result' => 'invalid', 'message' => 'Status tiket tidak valid: ' . $ticket['status'] . '.', 'ticket' => $ticket];
            }

            if (!$this->tickets->markUsed((int) $ticket['id'])) {
                $this->checkIns->record([
                    'ticket_id' => (int) $ticket['id'],
                    'event_id' => $ticketEventId,
                    'officer_id' => $officerId,
                    'result' => 'duplicate',
                    'notes' => 'Gagal menandai tiket karena sudah diproses',
                    'ip' => $ip,
                ]);
                Database::commit();
                return ['result' => 'duplicate', 'message' => 'Tiket sudah diproses oleh petugas lain.', 'ticket' => $ticket];
            }

            $this->checkIns->record([
                'ticket_id' => (int) $ticket['id'],
                'event_id' => $ticketEventId,
                'officer_id' => $officerId,
                'result' => 'valid',
                'notes' => 'Check-in berhasil',
                'ip' => $ip,
            ]);
            Database::commit();

            return ['result' => 'valid', 'message' => 'Check-in berhasil. Selamat menikmati acara.', 'ticket' => $ticket];
        } catch (\Throwable $e) {
            Database::rollback();
            throw $e;
        }
    }

    public function recent(int $limit = 20, ?int $eventId = null): array
    {
        return $this->checkIns->recent($limit, $eventId);
    }

    public function recentForOfficer(int $officerId, int $limit = 20, ?int $eventId = null): array
    {
        return $this->checkIns->recentForOfficer($officerId, $limit, $eventId);
    }

    public function countToday(?int $eventId = null): int
    {
        return $this->checkIns->countToday($eventId);
    }

    public function countTodayForOfficer(int $officerId, ?int $eventId = null): int
    {
        return $this->checkIns->countTodayForOfficer($officerId, $eventId);
    }
}
