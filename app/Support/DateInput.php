<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Normalisasi input tanggal dari form (termasuk format datetime-local "2026-12-13T10:00")
 * menjadi format DB "Y-m-d H:i:s".
 */
final class DateInput
{
    /**
     * @return string|null Null bila kosong atau tidak bisa di-parse.
     */
    public static function normalize(string $value): ?string
    {
        $ts = strtotime(str_replace('T', ' ', $value));
        return $ts === false ? null : date('Y-m-d H:i:s', $ts);
    }
}
