<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\MediaRepository;
use RuntimeException;

/**
 * Orkestrasi galeri media: validasi ukuran, unggah ke Cloudinary,
 * simpan metadata, dan tautkan ke event.
 */
class MediaService
{
    public const MAX_IMAGE_BYTES = 5 * 1024 * 1024;
    public const MAX_VIDEO_BYTES = 50 * 1024 * 1024;
    public const MAX_PER_EVENT = 20;

    private MediaRepository $media;
    private CloudinaryStorage $cloud;

    public function __construct(?MediaRepository $media = null, ?CloudinaryStorage $cloud = null)
    {
        $this->media = $media ?? new MediaRepository();
        $this->cloud = $cloud ?? new CloudinaryStorage();
    }

    public function isConfigured(): bool
    {
        return $this->cloud->isConfigured();
    }

    /**
     * @param array<string,mixed> $file Elemen $_FILES tunggal
     * @return array<string,mixed> Baris media yang tersimpan
     */
    public function upload(array $file, ?int $userId): array
    {
        if (!$this->cloud->isConfigured()) {
            throw new RuntimeException('Penyimpanan media belum dikonfigurasi. Isi kredensial Cloudinary di .env.');
        }

        $tmp = (string) ($file['tmp_name'] ?? '');
        $mime = (string) (new \finfo(FILEINFO_MIME_TYPE))->file($tmp);
        $type = CloudinaryStorage::resourceTypeForMime($mime);
        if ($type === null) {
            throw new RuntimeException('Format berkas harus JPG, PNG, WEBP, GIF, MP4, WEBM, atau MOV.');
        }

        $size = (int) ($file['size'] ?? 0);
        $max = $type === 'video' ? self::MAX_VIDEO_BYTES : self::MAX_IMAGE_BYTES;
        if ($size > $max) {
            throw new RuntimeException(
                ($type === 'video' ? 'Video' : 'Gambar') . ' maksimal ' . round($max / 1048576) . ' MB.'
            );
        }

        $stored = $this->cloud->upload($file, $type === 'video' ? 'video' : 'gambar');
        $stored['folder'] = $this->cloud->folder();
        $stored['uploaded_by'] = $userId;

        try {
            $id = $this->media->create($stored);
        } catch (\Throwable $e) {
            // Jangan tinggalkan berkas yatim di penyimpanan pihak ketiga.
            $this->cloud->destroy($stored['public_id'], $stored['resource_type']);
            throw $e;
        }

        return $this->media->find($id) ?? [];
    }

    public function delete(int $id): void
    {
        $row = $this->media->find($id);
        if (!$row) {
            throw new RuntimeException('Media tidak ditemukan.');
        }
        $this->cloud->destroy((string) $row['public_id'], (string) $row['resource_type']);
        $this->media->delete($id);
    }

    /**
     * @param int[] $mediaIds
     * @return int Jumlah media yang baru tertaut
     */
    public function attachToEvent(int $eventId, array $mediaIds): int
    {
        $current = $this->media->attachedCount($eventId);
        $attached = 0;
        foreach (array_unique($mediaIds) as $mediaId) {
            if ($current + $attached >= self::MAX_PER_EVENT) {
                break;
            }
            if (!$this->media->find((int) $mediaId)) {
                continue;
            }
            if ($this->media->attach($eventId, (int) $mediaId)) {
                $attached++;
            }
        }
        return $attached;
    }

    public function detachFromEvent(int $eventId, int $mediaId): void
    {
        $this->media->detach($eventId, $mediaId);
    }

    /** @return array<int, array<string,mixed>> */
    public function forEvent(int $eventId): array
    {
        return $this->media->forEvent($eventId);
    }
}
