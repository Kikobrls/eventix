<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\App;
use RuntimeException;

/**
 * Klien upload/hapus Cloudinary tanpa SDK (cURL + signature SHA1).
 * Mendukung gambar (jpg/png/webp/gif) dan video (mp4/webm/mov).
 */
class CloudinaryStorage
{
    public const IMAGE_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
    ];

    public const VIDEO_MIMES = [
        'video/mp4' => 'mp4',
        'video/webm' => 'webm',
        'video/quicktime' => 'mov',
    ];

    private string $cloudName;
    private string $apiKey;
    private string $apiSecret;
    private string $folder;

    public function __construct()
    {
        $config = (array) App::config('storage.cloudinary', []);
        $this->cloudName = (string) ($config['cloud_name'] ?? '');
        $this->apiKey = (string) ($config['api_key'] ?? '');
        $this->apiSecret = (string) ($config['api_secret'] ?? '');
        $this->folder = trim((string) ($config['folder'] ?? 'eventtix'), '/');
    }

    public function isConfigured(): bool
    {
        return $this->cloudName !== '' && $this->apiKey !== '' && $this->apiSecret !== '';
    }

    public function folder(): string
    {
        return $this->folder;
    }

    /** 'image' | 'video' | null */
    public static function resourceTypeForMime(string $mime): ?string
    {
        if (isset(self::IMAGE_MIMES[$mime])) {
            return 'image';
        }
        if (isset(self::VIDEO_MIMES[$mime])) {
            return 'video';
        }
        return null;
    }

    /**
     * @param array<string,mixed> $file Elemen $_FILES tunggal
     * @return array{public_id:string,url:string,resource_type:string,format:?string,bytes:int,width:?int,height:?int,duration:?float,original_name:string}
     */
    public function upload(array $file, string $label = 'media'): array
    {
        if (!$this->isConfigured()) {
            throw new RuntimeException('Cloudinary belum dikonfigurasi. Isi CLOUDINARY_CLOUD_NAME, CLOUDINARY_API_KEY, dan CLOUDINARY_API_SECRET.');
        }
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new RuntimeException(ucfirst($label) . ' gagal diunggah.');
        }

        $tmp = (string) ($file['tmp_name'] ?? '');
        $mime = (string) (new \finfo(FILEINFO_MIME_TYPE))->file($tmp);
        $resourceType = self::resourceTypeForMime($mime);
        if ($resourceType === null) {
            throw new RuntimeException('Format ' . $label . ' harus JPG, PNG, WEBP, GIF, MP4, WEBM, atau MOV.');
        }

        $timestamp = time();
        $params = ['folder' => $this->folder, 'timestamp' => $timestamp];
        $fields = [
            'file' => new \CURLFile($tmp, $mime, (string) ($file['name'] ?? 'upload')),
            'api_key' => $this->apiKey,
            'timestamp' => $timestamp,
            'folder' => $this->folder,
            'signature' => self::signature($params, $this->apiSecret),
        ];

        $response = $this->request(
            'https://api.cloudinary.com/v1_1/' . rawurlencode($this->cloudName) . '/' . $resourceType . '/upload',
            $fields
        );

        $publicId = (string) ($response['public_id'] ?? '');
        $url = (string) ($response['secure_url'] ?? '');
        if ($publicId === '' || $url === '') {
            throw new RuntimeException('Cloudinary tidak mengembalikan URL media.');
        }

        return [
            'public_id' => $publicId,
            'url' => $url,
            'resource_type' => $resourceType,
            'format' => isset($response['format']) ? (string) $response['format'] : null,
            'bytes' => (int) ($response['bytes'] ?? 0),
            'width' => isset($response['width']) ? (int) $response['width'] : null,
            'height' => isset($response['height']) ? (int) $response['height'] : null,
            'duration' => isset($response['duration']) ? (float) $response['duration'] : null,
            'original_name' => mb_substr((string) ($file['name'] ?? 'upload'), 0, 255),
        ];
    }

    public function destroy(string $publicId, string $resourceType): bool
    {
        if (!$this->isConfigured() || $publicId === '') {
            return false;
        }
        $type = $resourceType === 'video' ? 'video' : 'image';
        $timestamp = time();
        $params = ['public_id' => $publicId, 'timestamp' => $timestamp];

        $response = $this->request(
            'https://api.cloudinary.com/v1_1/' . rawurlencode($this->cloudName) . '/' . $type . '/destroy',
            [
                'api_key' => $this->apiKey,
                'timestamp' => $timestamp,
                'public_id' => $publicId,
                'signature' => self::signature($params, $this->apiSecret),
            ]
        );

        return ($response['result'] ?? '') === 'ok';
    }

    public static function signature(array $params, string $secret): string
    {
        unset($params['file'], $params['api_key'], $params['signature'], $params['resource_type']);
        ksort($params);
        $pairs = [];
        foreach ($params as $key => $value) {
            $pairs[] = $key . '=' . $value;
        }
        return sha1(implode('&', $pairs) . $secret);
    }

    /**
     * @param array<string,mixed> $fields
     * @return array<string,mixed>
     */
    private function request(string $url, array $fields): array
    {
        if (!function_exists('curl_init')) {
            throw new RuntimeException('Ekstensi cURL tidak tersedia untuk menghubungi Cloudinary.');
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $fields,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 120,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        $body = curl_exec($ch);
        $error = curl_error($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);

        if ($body === false) {
            throw new RuntimeException('Gagal menghubungi Cloudinary: ' . ($error !== '' ? $error : 'koneksi gagal') . '.');
        }

        $decoded = json_decode((string) $body, true);
        if (!is_array($decoded)) {
            throw new RuntimeException('Respons Cloudinary tidak dapat dibaca (HTTP ' . $status . ').');
        }
        if ($status >= 400) {
            $message = (string) ($decoded['error']['message'] ?? 'permintaan ditolak');
            throw new RuntimeException('Cloudinary menolak permintaan: ' . $message . '.');
        }

        return $decoded;
    }
}
