<?php

declare(strict_types=1);

namespace App\Models;

final class Ticket
{
    public int $id;
    public int $orderId;
    public int $orderItemId;
    public int $ticketTypeId;
    public int $eventId;
    public string $code;
    public string $qrToken;
    public string $attendeeName;
    public string $status;
    public string $issuedAt;
    public ?string $usedAt;

    public static function fromRow(array $row): self
    {
        $ticket = new self();
        $ticket->id = (int) $row['id'];
        $ticket->orderId = (int) $row['order_id'];
        $ticket->orderItemId = (int) $row['order_item_id'];
        $ticket->ticketTypeId = (int) $row['ticket_type_id'];
        $ticket->eventId = (int) $row['event_id'];
        $ticket->code = (string) $row['code'];
        $ticket->qrToken = (string) $row['qr_token'];
        $ticket->attendeeName = (string) $row['attendee_name'];
        $ticket->status = (string) $row['status'];
        $ticket->issuedAt = (string) $row['issued_at'];
        $ticket->usedAt = $row['used_at'] ?? null;
        return $ticket;
    }

    /**
     * Nilai QR hanya berisi token acak (tanpa data pribadi), sesuai BR-020.
     */
    public function qrPayload(): string
    {
        return 'EVTIX:' . $this->qrToken;
    }

    public function isUsable(): bool
    {
        return $this->status === 'valid';
    }
}
