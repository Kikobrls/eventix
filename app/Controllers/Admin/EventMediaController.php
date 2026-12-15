<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Repositories\EventRepository;
use App\Repositories\MediaRepository;
use App\Services\MediaService;

class EventMediaController extends Controller
{
    public function index(array $params): void
    {
        $event = (new EventRepository())->find((int) $params['id']);
        if (!$event) {
            flash('error', 'Event tidak ditemukan.');
            $this->redirect('/admin/events');
        }

        $mediaRepository = new MediaRepository();
        $this->adminView('admin.events.media', [
            'title' => 'Media Event',
            'event' => $event,
            'attached' => $mediaRepository->forEvent($event->id),
            'library' => $mediaRepository->paginate(['q' => ''], 60, 0),
            'configured' => (new MediaService())->isConfigured(),
        ]);
    }

    public function attach(array $params): void
    {
        $this->requirePost();
        $event = (new EventRepository())->find((int) $params['id']);
        if (!$event) {
            flash('error', 'Event tidak ditemukan.');
            $this->redirect('/admin/events');
        }

        $ids = array_map('intval', (array) ($_POST['media_ids'] ?? []));
        $attached = (new MediaService())->attachToEvent($event->id, $ids);

        if ($attached > 0) {
            $this->logActivity('event.media_attached', $attached . ' media ditautkan ke event "' . $event->title . '"');
            flash('success', $attached . ' media ditautkan ke event.');
        } else {
            flash('error', 'Tidak ada media baru yang ditautkan. Mungkin sudah tertaut atau batas 20 media tercapai.');
        }
        $this->redirect('/admin/events/' . $event->id . '/media');
    }

    public function detach(array $params): void
    {
        $this->requirePost();
        $event = (new EventRepository())->find((int) $params['id']);
        if (!$event) {
            flash('error', 'Event tidak ditemukan.');
            $this->redirect('/admin/events');
        }

        (new MediaService())->detachFromEvent($event->id, (int) $params['mediaId']);
        $this->logActivity('event.media_detached', 'Media dilepas dari event "' . $event->title . '"');
        flash('success', 'Media dilepas dari event.');
        $this->redirect('/admin/events/' . $event->id . '/media');
    }
}
