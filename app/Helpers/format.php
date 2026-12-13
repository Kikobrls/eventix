<?php

declare(strict_types=1);

if (!function_exists('e')) {
    function e(mixed $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('money')) {
    function money(float|int|string|null $amount): string
    {
        return 'Rp ' . number_format((float) ($amount ?? 0), 0, ',', '.');
    }
}

if (!function_exists('datetime_id')) {
    function datetime_id(?string $value, bool $withTime = true): string
    {
        if (!$value) {
            return '-';
        }
        $ts = strtotime($value);
        if ($ts === false) {
            return '-';
        }
        $months = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $text = date('j', $ts) . ' ' . $months[(int) date('n', $ts)] . ' ' . date('Y', $ts);
        return $withTime ? $text . ' ' . date('H:i', $ts) : $text;
    }
}

if (!function_exists('date_id')) {
    function date_id(?string $value): string
    {
        return datetime_id($value, false);
    }
}

if (!function_exists('initials')) {
    function initials(string $name): string
    {
        $parts = preg_split('/\s+/', trim($name)) ?: [];
        $out = '';
        foreach (array_slice($parts, 0, 2) as $part) {
            $out .= mb_strtoupper(mb_substr($part, 0, 1));
        }
        return $out !== '' ? $out : 'U';
    }
}
