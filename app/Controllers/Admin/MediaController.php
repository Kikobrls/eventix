<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Controller;
use App\Repositories\MediaRepository;
use App\Services\MediaService;
use RuntimeException;

class MediaController extends Controller
{
    public function index(): void
    {
        $repository = new MediaRepository();
        $filters = [
            'q' => (string) input('q', ''),
            'resource_type' => (string) input('resource_type', ''),
        ];

        $limit = 24;
        $page = max(1, (int) input('page', 1));
        $total = $repository->count($filters);
        $pages = max(1, (int) ceil($total / $limit));
        $page = min($page, $pages);

        $this->adminView('admin.media.index', [
            'title' => 'Galeri Media',
            'items' => $repository->paginate($filters, $limit, ($page - 1) * $limit),
            'filters' => $filters,
            'total' => $total,
            'totalBytes' => $repository->totalBytes(),
            'page' => $page,
            'pages' => $pages,
            'configured' => (new MediaService())->isConfigured(),
        ]);
    }

    public function store(): void
    {
        $this->requirePost();
        $service = new MediaService();
        if (!$service->isConfigured()) {
            flash('error', 'Penyimpanan media belum dikonfigurasi. Isi CLOUDINARY_CLOUD_NAME, CLOUDINARY_API_KEY, dan CLOUDINARY_API_SECRET di .env.');
            $this->redirect('/admin/media');
        }

        $files = $this->uploads($_FILES['files'] ?? null);
        if ($files === []) {
            flash('error', 'Pilih minimal satu gambar atau video untuk diunggah.');
            $this->redirect('/admin/media');
        }

        $userId = Auth::id();
        $uploaded = 0;
        $errors = [];
        foreach ($files as $file) {
            try {
                $service->upload($file, $userId);
                $uploaded++;
            } catch (RuntimeException $e) {
                $errors[] = $e->getMessage();
            }
        }

        if ($uploaded > 0) {
            $this->logActivity('media.uploaded', $uploaded . ' media diunggah ke galeri');
            flash('success', $uploaded . ' media berhasil diunggah.');
        }
        if ($errors !== []) {
            flash('error', implode(' ', array_slice(array_unique($errors), 0, 3)));
        }
        $this->redirect('/admin/media');
    }

    public function destroy(array $params): void
    {
        $this->requirePost();
        $id = (int) $params['id'];
        try {
            (new MediaService())->delete($id);
            $this->logActivity('media.deleted', 'Media #' . $id . ' dihapus dari galeri');
            flash('success', 'Media berhasil dihapus.');
        } catch (RuntimeException $e) {
            flash('error', $e->getMessage());
        }
        $this->redirect('/admin/media');
    }

    /**
     * Normalkan $_FILES['files'] (single maupun multiple) menjadi daftar file.
     *
     * @param array<string,mixed>|null $files
     * @return array<int, array<string,mixed>>
     */
    private function uploads(?array $files): array
    {
        if (!is_array($files) || !isset($files['name'])) {
            return [];
        }
        if (!is_array($files['name'])) {
            return ($files['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE ? [] : [$files];
        }

        $list = [];
        foreach (array_keys($files['name']) as $index) {
            if ((int) ($files['error'][$index] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $list[] = [
                'name' => $files['name'][$index],
                'type' => $files['type'][$index] ?? '',
                'tmp_name' => $files['tmp_name'][$index] ?? '',
                'error' => $files['error'][$index] ?? UPLOAD_ERR_NO_FILE,
                'size' => $files['size'][$index] ?? 0,
            ];
        }
        return $list;
    }
}
