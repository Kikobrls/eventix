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

            $hint = 'Periksa DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME, dan DB_PASSWORD di .env. '
                . 'Pada hosting bersama, database harus dibuat lebih dulu lewat panel hosting.';

            if ((bool) App::config('app.debug', false)) {
                exit(
                    '<!DOCTYPE html><html lang="id"><meta charset="utf-8">'
                    . '<title>Koneksi database gagal</title>'
                    . '<body style="font-family:system-ui,sans-serif;max-width:720px;margin:48px auto;line-height:1.6">'
                    . '<h1 style="font-size:22px">Koneksi database gagal</h1>'
                    . '<p><code>' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</code></p>'
                    . '<table cellpadding="6"><tr><th align="left">DB_HOST</th><td>'
                    . htmlspecialchars((string) $db['host'], ENT_QUOTES, 'UTF-8') . '</td></tr>'
                    . '<tr><th align="left">DB_PORT</th><td>' . (int) $db['port'] . '</td></tr>'
                    . '<tr><th align="left">DB_DATABASE</th><td>'
                    . htmlspecialchars((string) $db['database'], ENT_QUOTES, 'UTF-8') . '</td></tr>'
                    . '<tr><th align="left">DB_USERNAME</th><td>'
                    . htmlspecialchars((string) $db['username'], ENT_QUOTES, 'UTF-8') . '</td></tr>'
                    . '<tr><th align="left">DB_PASSWORD</th><td>'
                    . (($db['password'] ?? '') === '' ? '(kosong)' : '(terisi)') . '</td></tr></table>'
                    . '<p>' . htmlspecialchars($hint, ENT_QUOTES, 'UTF-8') . '</p>'
                    . '<p>Matikan <code>APP_DEBUG</code> setelah masalah selesai.</p>'
                    . '</body></html>'
                );
            }

            exit('Koneksi database gagal. ' . $hint . ' Set APP_DEBUG=true di .env untuk melihat detail kesalahan.');
        }

        return self::$pdo;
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
