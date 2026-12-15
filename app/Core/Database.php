<?php

declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;

final class Database
{
    private static ?PDO $pdo = null;

    public static function connection(): PDO
    {
        if (self::$pdo instanceof PDO) {
            return self::$pdo;
        }

        $db = App::config('db');
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $db['host'],
            $db['port'],
            $db['database'],
            $db['charset']
        );

        try {
            self::$pdo = new PDO($dsn, $db['username'], $db['password'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET time_zone = '" . self::utcOffset() . "'",
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            error_log('[EventTix] Koneksi database gagal: ' . $e->getMessage());

            $debug = (bool) App::config('app.debug', false);
            exit(self::failurePage($db, $e, $debug));
        }

        return self::$pdo;
    }

    /**
     * Halaman kegagalan koneksi yang selalu memberi petunjuk aman:
     * tanpa password, tetapi menyebut host, database, dan sebab MySQL.
     *
     * @param array<string,mixed> $db
     */
    private static function failurePage(array $db, PDOException $e, bool $debug): string
    {
        $envPath = BASE_PATH . '/.env';
        $envExists = is_file($envPath);
        $envReadable = $envExists && is_readable($envPath);

        $fileValues = [];
        if ($envReadable) {
            foreach (preg_split('/\r\n|\n/', (string) file_get_contents($envPath)) ?: [] as $line) {
                if (preg_match('/^\s*(DB_[A-Z_]+)\s*=\s*(.*)$/', (string) $line, $m)) {
                    $fileValues[$m[1]] = trim($m[2], " \t\"'");
                }
            }
        }

        $effectiveHost = (string) ($db['host'] ?? '');
        $fileHost = $fileValues['DB_HOST'] ?? null;
        $mismatch = $fileHost !== null && $fileHost !== $effectiveHost;

        $user = (string) ($db['username'] ?? '');
        $maskedUser = $user === '' ? '(kosong)'
            : (strlen($user) <= 4 ? str_repeat('*', strlen($user)) : substr($user, 0, 3) . '***' . substr($user, -2));

        $message = $e->getMessage();
        $code = (int) ($e->errorInfo[1] ?? 0);

        $advice = match (true) {
            !$envExists => 'Berkas .env tidak ditemukan di folder aplikasi. Nilai default (127.0.0.1, root) yang dipakai, bukan kredensial hosting.',
            !$envReadable => 'Berkas .env ada tetapi tidak dapat dibaca. Atur izin berkas menjadi 644.',
            $fileHost === null => 'Berkas .env tidak berisi DB_HOST. Tulis blok DB_* lengkap di .env.',
            $mismatch => 'Nilai yang dipakai berbeda dengan isi .env. Kemungkinan variabel lingkungan server menimpa berkas, atau baris DB_* ganda.',
            in_array($code, [1045, 1044], true) => 'Nama pengguna atau password database ditolak. Salin ulang dari panel hosting.',
            $code === 1049 => 'Nama database tidak dikenal. Buat database di panel hosting dan pakai namanya persis.',
            in_array($code, [2002, 2005, 2006, 1040], true) => 'Host atau port tidak menjangkau MySQL. Hosting bersama memakai host khusus seperti sqlXXX.infinityfree.com, bukan localhost.',
            default => 'Periksa kembali DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME, dan DB_PASSWORD.',
        };

        $rows = [
            'Berkas .env' => !$envExists ? 'tidak ada' : (!$envReadable ? 'tidak dapat dibaca' : 'terbaca (' . count($fileValues) . ' kunci DB)'),
            'DB_HOST dipakai' => $effectiveHost !== '' ? $effectiveHost : '(kosong)',
            'DB_PORT dipakai' => (string) (int) ($db['port'] ?? 0),
            'DB_DATABASE' => (string) ($db['database'] ?? ''),
            'DB_USERNAME' => $maskedUser,
            'DB_PASSWORD' => (($db['password'] ?? '') === '' ? 'kosong' : 'terisi'),
            'Pesan MySQL' => $message,
        ];

        $html = '<!DOCTYPE html><html lang="id"><meta charset="utf-8"><title>Koneksi database gagal</title>'
            . '<body style="font-family:system-ui,sans-serif;max-width:760px;margin:40px auto;line-height:1.6;padding:0 16px">'
            . '<h1 style="font-size:22px">Koneksi database gagal</h1>'
            . '<p style="background:#fff4e5;border-left:4px solid #ff9f43;padding:10px 14px">'
            . htmlspecialchars($advice, ENT_QUOTES, 'UTF-8') . '</p>'
            . '<table cellpadding="6" style="border-collapse:collapse;font-size:14px">';

        foreach ($rows as $label => $value) {
            $html .= '<tr><th align="left" style="border-bottom:1px solid #eee">' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8')
                . '</th><td style="border-bottom:1px solid #eee">' . htmlspecialchars($value, ENT_QUOTES, 'UTF-8') . '</td></tr>';
        }

        $html .= '</table>'
            . '<p><a href="' . htmlspecialchars(base_url('/install.php?repair=1'), ENT_QUOTES, 'UTF-8') . '">'
            . 'Perbaiki kredensial database tanpa mengubah data</a></p>'
            . ($debug ? '' : '<p class="hint" style="color:#637381;font-size:13px">Aktifkan debug di halaman di atas bila perlu detail penuh.</p>')
            . '</body></html>';

        return $html;
    }

    /**
     * Offset UTC zona waktu aplikasi (mis. +07:00) agar sesi MySQL
     * selalu sinkron dengan app.timezone di config.
     */
    private static function utcOffset(): string
    {
        return (new \DateTimeImmutable('now', new \DateTimeZone(date_default_timezone_get())))->format('P');
    }

    public static function begin(): void
    {
        self::connection()->beginTransaction();
    }

    public static function commit(): void
    {
        self::connection()->commit();
    }

    public static function rollback(): void
    {
        if (self::connection()->inTransaction()) {
            self::connection()->rollBack();
        }
    }
}
