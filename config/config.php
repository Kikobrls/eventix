<?php

// Values can be overridden through environment variables (e.g. in Apache
// vhost / .env); the literals below are the local-development defaults.
$env = static function (string $key, string $default = ''): string {
    $value = getenv($key);
    return $value === false ? $default : $value;
};

return [
    'app' => [
        'name' => $env('APP_NAME', 'EventTix'),
        'tagline' => 'Tiket Event Tanpa Ribet',
        'timezone' => $env('APP_TIMEZONE', 'Asia/Jakarta'),
        'currency' => 'IDR',
        'debug' => filter_var($env('APP_DEBUG', 'false'), FILTER_VALIDATE_BOOL),
    ],
    'db' => [
        'host' => $env('DB_HOST', '127.0.0.1'),
        'port' => (int) $env('DB_PORT', '3306'),
        'database' => $env('DB_DATABASE', 'event_ticketing'),
        'username' => $env('DB_USERNAME', 'root'),
        'password' => $env('DB_PASSWORD', ''),
        'charset' => 'utf8mb4',
    ],
    // Pengaturan operasional pembayaran (rekening bank, biaya layanan, batas
    // waktu bayar, gateway aktif/tidak) disimpan di tabel settings dan diubah
    // lewat /admin/settings. Kredensial gateway hanya dibaca dari lingkungan.
    'payment' => [
        'midtrans' => [
            'server_key' => $env('MIDTRANS_SERVER_KEY'),
            'client_key' => $env('MIDTRANS_CLIENT_KEY'),
            'is_production' => filter_var($env('MIDTRANS_IS_PRODUCTION', 'false'), FILTER_VALIDATE_BOOL),
        ],
    ],
    'mail' => [
        'from' => $env('MAIL_FROM', 'no-reply@eventtix.local'),
        'from_name' => $env('MAIL_FROM_NAME', 'EventTix'),
        'smtp_host' => $env('MAIL_HOST', ''),
        'smtp_port' => (int) $env('MAIL_PORT', '587'),
        'smtp_username' => $env('MAIL_USERNAME', ''),
        'smtp_password' => $env('MAIL_PASSWORD', ''),
        'encryption' => 'tls',
    ],
    'upload' => [
        'proofs' => BASE_PATH . '/storage/proofs',
        'max_size' => 2 * 1024 * 1024,
        'mimes' => ['image/jpeg', 'image/png', 'image/webp'],
    ],
    'storage' => [
        // Kredensial Cloudinary hanya dari lingkungan (jangan disimpan di DB).
        'cloudinary' => [
            'cloud_name' => $env('CLOUDINARY_CLOUD_NAME'),
            'api_key' => $env('CLOUDINARY_API_KEY'),
            'api_secret' => $env('CLOUDINARY_API_SECRET'),
            'folder' => $env('CLOUDINARY_FOLDER', 'eventtix'),
        ],
    ],
];
