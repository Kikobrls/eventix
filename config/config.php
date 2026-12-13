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
    ],
    'db' => [
        'host' => $env('DB_HOST', '127.0.0.1'),
        'port' => (int) $env('DB_PORT', '3306'),
        'database' => $env('DB_DATABASE', 'event_ticketing'),
        'username' => $env('DB_USERNAME', 'root'),
        'password' => $env('DB_PASSWORD', ''),
        'charset' => 'utf8mb4',
    ],
    'payment' => [
        'window_minutes' => 120,
        'service_fee' => 0,
        'bank' => [
            'name' => 'Bank Mandiri',
            'account_number' => '1370012345678',
            'account_holder' => 'PT EventTix Nusantara',
        ],
        'gateway' => [
            'enabled' => true,
            'provider' => 'MockPay',
            'merchant' => 'EVENTTIX-DEMO',
            'secret' => $env('MOCKPAY_SECRET', 'mockpay-demo-secret'),
        ],
    ],
    'mail' => [
        'from' => 'no-reply@eventtix.local',
        'from_name' => 'EventTix',
        'smtp_host' => '',
        'smtp_port' => 587,
        'smtp_username' => '',
        'smtp_password' => '',
        'encryption' => 'tls',
    ],
    'upload' => [
        'proofs' => BASE_PATH . '/storage/proofs',
        'max_size' => 2 * 1024 * 1024,
        'mimes' => ['image/jpeg', 'image/png', 'image/webp'],
    ],
];
