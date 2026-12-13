<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Daftar status yang valid. Nilainya harus sama dengan ENUM di database/schema.sql.
 */
final class Status
{
    /** events.status */
    public const EVENT = ['draft', 'published', 'ongoing', 'completed', 'cancelled'];

    /** orders.status */
    public const ORDER = ['pending', 'awaiting_verification', 'paid', 'expired', 'cancelled', 'refunded'];

    /** payments.status */
    public const PAYMENT = ['pending', 'waiting_verification', 'paid', 'rejected', 'failed', 'expired', 'refunded'];

    public static function isEvent(string $status): bool
    {
        return in_array($status, self::EVENT, true);
    }

    /** Untuk aturan Validator, mis. 'required|in:' . Status::eventRule() */
    public static function eventRule(): string
    {
        return implode(',', self::EVENT);
    }
}
