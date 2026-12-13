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
            exit('Koneksi database gagal. Periksa konfigurasi di config/config.php dan pastikan MySQL berjalan.');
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
