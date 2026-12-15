<?php

declare(strict_types=1);

/**
 * Helper tampilan untuk media Cloudinary.
 */

if (!function_exists('media_thumb')) {
    /**
     * Sisipkan transformasi Cloudinary (resize + format otomatis) pada URL.
     * URL non-Cloudinary dikembalikan apa adanya.
     */
    function media_thumb(string $url, int $width = 480): string
    {
        if (!str_contains($url, '/upload/')) {
            return $url;
        }
        return str_replace(
            '/upload/',
            '/upload/c_fill,w_' . max(80, $width) . ',q_auto,f_auto/',
            $url
        );
    }
}

if (!function_exists('filesize_label')) {
    function filesize_label(int $bytes): string
    {
        if ($bytes >= 1073741824) {
            return number_format($bytes / 1073741824, 2, ',', '.') . ' GB';
        }
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 1, ',', '.') . ' MB';
        }
        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 0, ',', '.') . ' KB';
        }
        return $bytes . ' B';
    }
}
