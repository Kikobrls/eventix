<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Repositories\EventRepository;
use App\Repositories\TicketTypeRepository;

class TicketTypeController extends Controller
{
    public function index(array $params): void
    {
        $id = (int) $params['id'];
        $events = new EventRepository();
        $event = $events->find($id);
        if (!$event) {
            $this->redirect('/admin/events');
        }

        $this->adminView('admin.ticket-types', [
            'title' => 'Jenis Tiket - ' . $event->title,
            'event' => $event,
            'ticketTypes' => (new TicketTypeRepository())->byEventWithReserved($id),
        ]);
    }

    public function store(array $params): void
    {
        $eventId = (int) $params['id'];
        $data = $this->payload($eventId);
        if ($data['name'] === '' || $data['quota'] < 1 || $data['price'] < 0) {
            flash('error', 'Nama, kuota minimal 1, dan harga wajib valid.');
            $this->redirect('/admin/events/' . $eventId . '/tickets');
        }
        (new TicketTypeRepository())->create($data);
        $this->logActivity('ticket_type.created', 'Jenis tiket "' . $data['name'] . '" dibuat');
        flash('success', 'Jenis tiket berhasil ditambahkan.');
        $this->redirect('/admin/events/' . $eventId . '/tickets');
    }

    public function update(array $params): void
    {
        $id = (int) $params['id'];
        $types = new TicketTypeRepository();
        $type = $types->find($id);
        if (!$type) {
            $this->redirect('/admin/events');
        }
        $data = $this->payload($type->eventId);
        if ($data['quota'] < $type->sold) {
            flash('error', 'Kuota tidak boleh lebih kecil dari tiket yang sudah terjual (' . $type->sold . ').');
            $this->redirect('/admin/events/' . $type->eventId . '/tickets');
        }
        $types->update($id, $data);
        $this->logActivity('ticket_type.updated', 'Jenis tiket #' . $id . ' diperbarui');
        flash('success', 'Jenis tiket berhasil diperbarui.');
        $this->redirect('/admin/events/' . $type->eventId . '/tickets');
    }

    public function destroy(array $params): void
    {
        $id = (int) $params['id'];
        $types = new TicketTypeRepository();
        $type = $types->find($id);
        if (!$type) {
            $this->redirect('/admin/events');
        }
        if (!$types->delete($id)) {
            flash('error', 'Jenis tiket sudah dipakai transaksi sehingga tidak dapat dihapus. Nonaktifkan saja.');
            $this->redirect('/admin/events/' . $type->eventId . '/tickets');
        }
        $this->logActivity('ticket_type.deleted', 'Jenis tiket #' . $id . ' dihapus');
        flash('success', 'Jenis tiket berhasil dihapus.');
        $this->redirect('/admin/events/' . $type->eventId . '/tickets');
    }

    private function payload(int $eventId): array
    {
        $min = max(1, (int) input('min_per_order', 1));
        $max = max($min, (int) input('max_per_order', 5));
        return [
            'event_id' => $eventId,
            'name' => (string) input('name', ''),
            'description' => (string) input('description', ''),
            'price' => (float) input('price', 0),
            'quota' => (int) input('quota', 0),
            'min_per_order' => $min,
            'max_per_order' => $max,
            'sales_start' => $this->normalizeDate((string) input('sales_start', '')),
            'sales_end' => $this->normalizeDate((string) input('sales_end', '')),
            'is_active' => input('is_active') ? 1 : 0,
            'sort_order' => (int) input('sort_order', 0),
        ];
    }

    private function normalizeDate(string $value): ?string
    {
        $value = str_replace('T', ' ', $value);
        $ts = strtotime($value);
        return $ts === false ? null : date('Y-m-d H:i:s', $ts);
    }
}
