<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Penulis berkas .env.
 *
 * Hanya mengganti kunci yang diberikan, kunci lain dan komentar tetap utuh.
 * Dipakai oleh pemasang browser dan halaman integrasi di panel admin supaya
 * kredensial tidak perlu diedit manual.
 */
final class EnvWriter
{
    /**
     * @param array<string,string> $values
     */
    public static function write(string $path, array $values): void
    {
        $lines = is_file($path) ? preg_split('/\r\n|\n/', (string) file_get_contents($path)) : [];
        $seen = [];
        foreach ($lines as $index => $line) {
            if (preg_match('/^\s*([A-Z0-9_]+)\s*=/', (string) $line, $match) && array_key_exists($match[1], $values)) {
                $lines[$index] = $match[1] . '=' . self::format($values[$match[1]]);
                $seen[$match[1]] = true;
            }
        }

        $text = trim(implode("\n", $lines));
        foreach ($values as $key => $value) {
            if (!isset($seen[$key])) {
                $text .= ($text === '' ? '' : "\n") . $key . '=' . self::format($value);
            }
        }

        $directory = dirname($path);
        if (!is_dir($directory)) {
            mkdir($directory, 0775, true);
        }
        file_put_contents($path, $text . "\n");
    }

    /**
     * Nilai yang mengandung spasi, tanda kutip, atau pagar diberi tanda kutip.
     */
    public static function format(string $value): string
    {
        if ($value === '') {
            return '';
        }
        if (preg_match('/[\s#"\']/', $value)) {
            return '"' . str_replace('"', '\"', $value) . '"';
        }
        return $value;
    }

    /**
     * Baca nilai aktif dari lingkungan (hasil Env::load).
     */
    public static function current(string $key): string
    {
        $value = getenv($key);
        return $value === false ? '' : (string) $value;
    }
}
