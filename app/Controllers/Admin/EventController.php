<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Validator;
use App\Repositories\CategoryRepository;
use App\Repositories\EventRepository;
use App\Repositories\SettingRepository;

class EventController extends Controller
{
    public function index(): void
    {
        $repository = new EventRepository();
        $filters = [
            'q' => (string) input('q', ''),
            'status' => (string) input('status', ''),
            'category_id' => (string) input('category_id', ''),
        ];
        $this->adminView('admin.events.index', [
            'title' => 'Manajemen Event',
            'events' => $repository->all($filters),
            'categories' => (new CategoryRepository())->all(),
            'filters' => $filters,
        ]);
    }

    public function create(): void
    {
        $this->adminView('admin.events.form', [
            'title' => 'Tambah Event',
            'event' => null,
            'categories' => (new CategoryRepository())->all(),
        ]);
    }

    public function store(): void
    {
        $data = $this->payload();
        $errors = $this->validatePayload($data);
        if ($errors !== []) {
            flash_errors($errors, $_POST);
            $this->redirect('/admin/events/create');
        }

        $repository = new EventRepository();
        $data['slug'] = $this->uniqueSlug($data['title']);
        $data['created_by'] = Auth::id();
        $data['poster'] = $this->handlePoster(null);
        $eventId = $repository->create($data);

        $this->logActivity('event.created', 'Event "' . $data['title'] . '" dibuat');
        flash('success', 'Event berhasil ditambahkan. Tambahkan jenis tiket agar dapat dijual.');
        $this->redirect('/admin/events/' . $eventId . '/tickets');
    }

    public function edit(array $params): void
    {
        $event = (new EventRepository())->find((int) $params['id']);
        if (!$event) {
            $this->redirect('/admin/events');
        }
        $this->adminView('admin.events.form', [
            'title' => 'Ubah Event',
            'event' => $event,
            'categories' => (new CategoryRepository())->all(),
        ]);
    }

    public function update(array $params): void
    {
        $id = (int) $params['id'];
        $repository = new EventRepository();
        $event = $repository->find($id);
        if (!$event) {
            $this->redirect('/admin/events');
        }

        $data = $this->payload();
        $errors = $this->validatePayload($data);
        if ($errors !== []) {
            flash_errors($errors, $_POST);
            $this->redirect('/admin/events/' . $id . '/edit');
        }

        $data['slug'] = $this->uniqueSlug($data['title'], $id);
        $data['poster'] = $this->handlePoster($event->poster);
        $repository->update($id, $data);

        $this->logActivity('event.updated', 'Event "' . $data['title'] . '" diperbarui');
        flash('success', 'Event berhasil diperbarui.');
        $this->redirect('/admin/events');
    }

    public function status(array $params): void
    {
        $id = (int) $params['id'];
        $status = (string) input('status', 'draft');
        if (!in_array($status, ['draft', 'published', 'ongoing', 'completed', 'cancelled'], true)) {
            flash('error', 'Status event tidak valid.');
            $this->redirect('/admin/events');
        }
        $repository = new EventRepository();
        $repository->setStatus($id, $status);
        $this->logActivity('event.status', 'Status event #' . $id . ' diubah menjadi ' . $status);
        flash('success', 'Status event diperbarui menjadi ' . status_label($status) . '.');
        $this->redirect('/admin/events');
    }

    public function destroy(array $params): void
    {
        $id = (int) $params['id'];
        $repository = new EventRepository();
        $event = $repository->find($id);
        if (!$event) {
            $this->redirect('/admin/events');
        }
        if ($repository->hasOrders($id)) {
            flash('error', 'Event sudah memiliki transaksi. Gunakan status Cancelled atau Completed, bukan hapus.');
            $this->redirect('/admin/events');
        }
        $repository->softDelete($id);
        $this->logActivity('event.deleted', 'Event "' . $event->title . '" dihapus');
        flash('success', 'Event berhasil dihapus.');
        $this->redirect('/admin/events');
    }

    private function payload(): array
    {
        return [
            'category_id' => (int) input('category_id', 0),
            'title' => (string) input('title', ''),
            'description' => (string) input('description', ''),
            'venue_name' => (string) input('venue_name', ''),
            'address' => (string) input('address', ''),
            'city' => (string) input('city', ''),
            'organizer' => (string) input('organizer', ''),
            'start_date' => $this->normalizeDate((string) input('start_date', '')),
            'end_date' => $this->normalizeDate((string) input('end_date', '')),
            'sales_start' => $this->normalizeDate((string) input('sales_start', '')),
            'sales_end' => $this->normalizeDate((string) input('sales_end', '')),
            'status' => (string) input('status', 'draft'),
            'is_featured' => input('is_featured') ? 1 : 0,
        ];
    }

    private function validatePayload(array $data): array
    {
        $validator = new Validator($data);
        $errors = $validator->validate([
            'category_id' => 'required|numeric|min:1',
            'title' => 'required|max:180',
            'start_date' => 'required|date',
            'end_date' => 'required|date',
            'sales_start' => 'required|date',
            'sales_end' => 'required|date',
            'status' => 'required|in:draft,published,ongoing,completed,cancelled',
        ]);
        if (!isset($errors['start_date'], $errors['end_date']) && strtotime($data['end_date']) <= strtotime($data['start_date'])) {
            $errors['end_date'] = 'Tanggal selesai harus setelah tanggal mulai.';
        }
        if (!isset($errors['sales_start'], $errors['sales_end']) && strtotime($data['sales_end']) <= strtotime($data['sales_start'])) {
            $errors['sales_end'] = 'Periode penjualan berakhir harus setelah mulai.';
        }
        return $errors;
    }

    private function normalizeDate(string $value): string
    {
        $value = str_replace('T', ' ', $value);
        $ts = strtotime($value);
        return $ts === false ? '' : date('Y-m-d H:i:s', $ts);
    }

    private function uniqueSlug(string $title, ?int $exceptId = null): string
    {
        $repository = new EventRepository();
        $base = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $title) ?? '', '-'));
        if ($base === '') {
            $base = 'event';
        }
        $slug = $base;
        $suffix = 2;
        while ($repository->slugExists($slug, $exceptId)) {
            $slug = $base . '-' . $suffix;
            $suffix++;
        }
        return $slug;
    }

    private function handlePoster(?string $existing): ?string
    {
        $file = $_FILES['poster'] ?? null;
        if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return $existing;
        }
        if ($file['error'] !== UPLOAD_ERR_OK) {
            flash('error', 'Poster gagal diunggah.');
            return $existing;
        }
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file($file['tmp_name']);
        $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        if (!isset($extensions[$mime]) || $file['size'] > 3 * 1024 * 1024) {
            flash('error', 'Poster harus JPG/PNG/WEBP maksimal 3 MB.');
            return $existing;
        }
        $dir = BASE_PATH . '/public/uploads/events';
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            flash('error', 'Folder upload tidak dapat dibuat.');
            return $existing;
        }
        $name = 'event-' . date('YmdHis') . '-' . bin2hex(random_bytes(4)) . '.' . $extensions[$mime];
        if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
            flash('error', 'Poster gagal disimpan.');
            return $existing;
        }
        return 'public/uploads/events/' . $name;
    }
}
