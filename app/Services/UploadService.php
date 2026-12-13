<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;

/**
 * Validasi dan penyimpanan gambar hasil upload (poster event, bukti pembayaran).
 * Semua kegagalan dilempar sebagai RuntimeException dengan pesan siap tampil.
 */
class UploadService
{
    /** MIME yang didukung beserta ekstensi file yang disimpan. */
    public const EXTENSIONS = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    /**
     * @param array<string,mixed> $file         Elemen dari $_FILES
     * @param string              $absoluteDir  Folder tujuan di disk (dibuat bila belum ada)
     * @param string              $relativeDir  Folder yang sama relatif terhadap BASE_PATH, untuk disimpan di DB
     * @param int                 $maxSize      Ukuran maksimal dalam byte
     * @param string              $label        Nama berkas untuk pesan error, mis. 'poster'
     * @param string              $namePrefix   Awalan nama file, mis. 'event-'
     * @param string[]|null       $allowedMimes Null berarti semua MIME di EXTENSIONS
     *
     * @return array{path: string, name: string, mime: string, size: int}
     *
     * @throws RuntimeException
     */
    public function storeImage(
        array $file,
        string $absoluteDir,
        string $relativeDir,
        int $maxSize,
        string $label,
        string $namePrefix = '',
        ?array $allowedMimes = null
    ): array {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new RuntimeException(ucfirst($label) . ' gagal diunggah.');
        }

        $size = (int) ($file['size'] ?? 0);
        if ($size > $maxSize) {
            throw new RuntimeException('Ukuran ' . $label . ' maksimal ' . round($maxSize / 1048576, 1) . ' MB.');
        }

        $mime = (string) (new \finfo(FILEINFO_MIME_TYPE))->file((string) ($file['tmp_name'] ?? ''));
        $allowed = $allowedMimes ?? array_keys(self::EXTENSIONS);
        if (!isset(self::EXTENSIONS[$mime]) || !in_array($mime, $allowed, true)) {
            throw new RuntimeException('Format ' . $label . ' harus JPG, PNG, atau WEBP.');
        }

        $dir = rtrim($absoluteDir, '/\\');
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new RuntimeException('Folder penyimpanan ' . $label . ' tidak dapat dibuat.');
        }

        $name = $namePrefix . date('YmdHis') . '-' . bin2hex(random_bytes(6)) . '.' . self::EXTENSIONS[$mime];
        if (!move_uploaded_file((string) $file['tmp_name'], $dir . '/' . $name)) {
            throw new RuntimeException(ucfirst($label) . ' gagal disimpan.');
        }

        return [
            'path' => trim($relativeDir, '/\\') . '/' . $name,
            'name' => mb_substr((string) ($file['name'] ?? ''), 0, 200),
            'mime' => $mime,
            'size' => $size,
        ];
    }
}
