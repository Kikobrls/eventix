<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Pembuat slug URL dari teks bebas (judul event, nama kategori, dst).
 */
final class Slug
{
    /**
     * Huruf kecil, hanya a-z 0-9 dan tanda hubung. Mengembalikan $fallback bila hasilnya kosong.
     */
    public static function make(string $value, string $fallback = ''): string
    {
        $slug = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $value) ?? '', '-'));
        return $slug !== '' ? $slug : $fallback;
    }

    /**
     * Slug yang dijamin belum dipakai: menambah suffix -2, -3, ... sampai $exists mengembalikan false.
     *
     * @param callable(string): bool $exists
     */
    public static function unique(string $value, callable $exists, string $fallback = 'item'): string
    {
        $base = self::make($value, $fallback);
        $slug = $base;
        $suffix = 2;
        while ($exists($slug)) {
            $slug = $base . '-' . $suffix;
            $suffix++;
        }
        return $slug;
    }
}
