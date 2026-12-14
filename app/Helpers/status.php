<?php

declare(strict_types=1);

if (!function_exists('status_meta')) {
    /**
     * Single source of truth for status presentation: [css class, label].
     *
     * Catatan: 'awaiting_verification' adalah status ORDER, sedangkan
     * 'waiting_verification' adalah status PAYMENT (lihat database/schema.sql).
     * Keduanya sengaja dipertahankan karena helper ini dipakai untuk kedua tabel.
     *
     * @return array{0: string, 1: string}
     */
    function status_meta(?string $status): array
    {
        $map = [
            'pending' => ['bg-lightyellow', 'Menunggu Pembayaran'],
            'awaiting_verification' => ['bg-lightpurple', 'Menunggu Verifikasi'],
            'waiting_verification' => ['bg-lightpurple', 'Menunggu Verifikasi'],
            'requested' => ['bg-lightyellow', 'Diajukan'],
            'approved' => ['bg-lightpurple', 'Disetujui'],
            'paid' => ['bg-lightgreen', 'Lunas'],
            'expired' => ['bg-lightgrey', 'Kedaluwarsa'],
            'cancelled' => ['bg-lightred', 'Dibatalkan'],
            'refunded' => ['bg-lightgrey', 'Refund'],
            'rejected' => ['bg-lightred', 'Ditolak'],
            'failed' => ['bg-lightred', 'Gagal'],
            'valid' => ['bg-lightgreen', 'Valid'],
            'used' => ['bg-lightgrey', 'Sudah Dipakai'],
            'draft' => ['bg-lightgrey', 'Draft'],
            'published' => ['bg-lightgreen', 'Published'],
            'ongoing' => ['bg-lightpurple', 'Ongoing'],
            'completed' => ['bg-lightgrey', 'Completed'],
            'sent' => ['bg-lightgreen', 'Terkirim'],
            'queued' => ['bg-lightyellow', 'Antre'],
            'invalid' => ['bg-lightred', 'Tidak Valid'],
            'duplicate' => ['bg-lightyellow', 'Duplikat'],
            'not_found' => ['bg-lightred', 'Tidak Ditemukan'],
        ];
        return $map[$status] ?? ['bg-lightgrey', ucfirst((string) $status)];
    }
}

if (!function_exists('status_badge')) {
    function status_badge(?string $status): string
    {
        [$class, $label] = status_meta($status);
        return '<span class="badges ' . $class . '">' . e($label) . '</span>';
    }
}

if (!function_exists('status_label')) {
    function status_label(?string $status): string
    {
        return status_meta($status)[1];
    }
}
