<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Installer hanya dapat dijalankan melalui CLI: php database/install.php');
}

define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/app/Helpers/functions.php';

$config = require BASE_PATH . '/config/config.php';
$db = $config['db'];

try {
    $root = new PDO(
        sprintf('mysql:host=%s;port=%d;charset=%s', $db['host'], $db['port'], $db['charset']),
        $db['username'],
        $db['password'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    $root->exec('CREATE DATABASE IF NOT EXISTS `' . $db['database'] . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    echo "Database `{$db['database']}` siap.\n";

    $pdo = new PDO(
        sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $db['host'], $db['port'], $db['database'], $db['charset']),
        $db['username'],
        $db['password'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false]
    );

    $schema = file_get_contents(BASE_PATH . '/database/schema.sql');
    if ($schema === false) {
        throw new RuntimeException('schema.sql tidak ditemukan.');
    }
    $pdo->exec($schema);
    echo "Skema tabel dibuat.\n";

    $pdo->beginTransaction();

    $roles = [
        ['admin', 'Administrator'],
        ['kasir', 'Kasir'],
        ['petugas', 'Petugas Check-in'],
    ];
    $roleStmt = $pdo->prepare('INSERT INTO roles (name, label) VALUES (?, ?)');
    $roleIds = [];
    foreach ($roles as $role) {
        $roleStmt->execute($role);
        $roleIds[$role[0]] = (int) $pdo->lastInsertId();
    }

    $users = [
        ['Administrator', 'admin@eventtix.test', 'admin123', 'admin', '081200000001', 'assets/img/profiles/avatar-02.jpg'],
        ['Kasir Utama', 'kasir@eventtix.test', 'kasir123', 'kasir', '081200000002', 'assets/img/profiles/avatar-03.jpg'],
        ['Petugas Gate', 'petugas@eventtix.test', 'petugas123', 'petugas', '081200000003', 'assets/img/profiles/avatar-04.jpg'],
    ];
    $userStmt = $pdo->prepare('INSERT INTO users (role_id, name, email, password_hash, phone, avatar) VALUES (?, ?, ?, ?, ?, ?)');
    $userIds = [];
    foreach ($users as $user) {
        $userStmt->execute([
            $roleIds[$user[3]],
            $user[0],
            $user[1],
            password_hash($user[2], PASSWORD_DEFAULT),
            $user[4],
            $user[5],
        ]);
        $userIds[$user[3]] = (int) $pdo->lastInsertId();
    }

    $categories = [
        ['Musik', 'musik', 'Konser dan pertunjukan musik'],
        ['Seminar', 'seminar', 'Seminar, talkshow, dan konferensi'],
        ['Workshop', 'workshop', 'Pelatihan dan kelas praktik'],
        ['Festival', 'festival', 'Festival budaya dan komunitas'],
    ];
    $catStmt = $pdo->prepare('INSERT INTO event_categories (name, slug, description) VALUES (?, ?, ?)');
    $categoryIds = [];
    foreach ($categories as $category) {
        $catStmt->execute($category);
        $categoryIds[$category[1]] = (int) $pdo->lastInsertId();
    }

    $events = [
        [
            'category_id' => $categoryIds['musik'],
            'title' => 'Nusantara Sound Festival 2027',
            'slug' => 'nusantara-sound-festival-2027',
            'description' => "Festival musik dua hari yang menghadirkan musisi lokal dan nasional. Nikmati panggung utama, area kuliner, dan pasar kreatif dalam satu lokasi.\n\nLineup lengkap diumumkan bertahap melalui media sosial resmi EventTix.",
            'poster' => 'assets/img/product/product29.jpg',
            'venue' => 'Gelora Bung Karno - Stadion Utama',
            'address' => 'Jl. Pintu Satu Senayan, Gelora',
            'city' => 'Jakarta Pusat',
            'organizer' => 'EventTix Live',
            'start' => '+30 days 16:00',
            'end' => '+31 days 23:00',
            'sales_start' => '-10 days',
            'sales_end' => '+28 days 23:59',
            'status' => 'published',
            'featured' => 1,
        ],
        [
            'category_id' => $categoryIds['seminar'],
            'title' => 'Digital Product Conference 2027',
            'slug' => 'digital-product-conference-2027',
            'description' => "Konferensi satu hari untuk product manager, desainer, dan engineer. Tiga track paralel membahas riset pengguna, strategi produk, dan arsitektur sistem.",
            'poster' => 'assets/img/product/product30.jpg',
            'venue' => 'Grand Ballroom Hotel Mulia',
            'address' => 'Jl. Asia Afrika No. 8',
            'city' => 'Jakarta Pusat',
            'organizer' => 'Produk Nusantara Community',
            'start' => '+14 days 08:30',
            'end' => '+14 days 17:30',
            'sales_start' => '-20 days',
            'sales_end' => '+13 days 20:00',
            'status' => 'published',
            'featured' => 1,
        ],
        [
            'category_id' => $categoryIds['workshop'],
            'title' => 'Kelas Fotografi Jurnalistik',
            'slug' => 'kelas-fotografi-jurnalistik',
            'description' => "Workshop intensif dua hari tentang fotografi jurnalistik: teknik hunting, etika liputan, penyuntingan foto, dan sesi portofolio review bersama fotografer senior.",
            'poster' => 'assets/img/product/product31.jpg',
            'venue' => 'Ruang Kreatif Kemang',
            'address' => 'Jl. Kemang Raya No. 21',
            'city' => 'Jakarta Selatan',
            'organizer' => 'Ruang Kreatif',
            'start' => '+45 days 09:00',
            'end' => '+46 days 16:00',
            'sales_start' => '-5 days',
            'sales_end' => '+43 days 23:59',
            'status' => 'published',
            'featured' => 0,
        ],
    ];

    $eventStmt = $pdo->prepare(
        'INSERT INTO events (category_id, created_by, title, slug, description, poster, venue_name, address, city, organizer, start_date, end_date, sales_start, sales_end, status, is_featured)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $eventIds = [];
    foreach ($events as $event) {
        $eventStmt->execute([
            $event['category_id'],
            $userIds['admin'],
            $event['title'],
            $event['slug'],
            $event['description'],
            $event['poster'],
            $event['venue'],
            $event['address'],
            $event['city'],
            $event['organizer'],
            date('Y-m-d H:i:s', strtotime($event['start'])),
            date('Y-m-d H:i:s', strtotime($event['end'])),
            date('Y-m-d H:i:s', strtotime($event['sales_start'])),
            date('Y-m-d H:i:s', strtotime($event['sales_end'])),
            $event['status'],
            $event['featured'],
        ]);
        $eventIds[$event['slug']] = (int) $pdo->lastInsertId();
    }

    $ticketTypes = [
        ['nusantara-sound-festival-2027', 'Festival Pass - Day 1', 'Akses satu hari pertama.', 350000, 500, 0],
        ['nusantara-sound-festival-2027', 'Festival Pass - 2 Days', 'Akses dua hari penuh.', 600000, 300, 1],
        ['nusantara-sound-festival-2027', 'VIP Front Row', 'Area VIP di depan panggung, termasuk merchandise kit.', 1250000, 80, 2],
        ['digital-product-conference-2027', 'Regular', 'Akses seluruh sesi dan materi presentasi.', 275000, 250, 0],
        ['digital-product-conference-2027', 'Business', 'Akses sesi, makan siang, dan networking lounge.', 550000, 100, 1],
        ['kelas-fotografi-jurnalistik', 'Peserta Reguler', 'Workshop dua hari dengan sertifikat.', 450000, 40, 0],
        ['kelas-fotografi-jurnalistik', 'Peserta + Portfolio Review', 'Termasuk sesi review portofolio 30 menit.', 750000, 15, 1],
    ];
    $typeStmt = $pdo->prepare(
        'INSERT INTO ticket_types (event_id, name, description, price, quota, sold, min_per_order, max_per_order, sort_order)
         VALUES (?, ?, ?, ?, ?, 0, 1, 5, ?)'
    );
    $typeIds = [];
    foreach ($ticketTypes as $index => $type) {
        $typeStmt->execute([
            $eventIds[$type[0]],
            $type[1],
            $type[2],
            $type[3],
            $type[4],
            $type[5],
        ]);
        $typeIds[$type[0] . '|' . $index] = (int) $pdo->lastInsertId();
    }

    $settings = [
        ['app_name', 'EventTix', 'identity'],
        ['app_tagline', 'Tiket Event Tanpa Ribet', 'identity'],
        ['org_name', 'PT EventTix Nusantara', 'identity'],
        ['contact_email', 'halo@eventtix.test', 'identity'],
        ['contact_phone', '0812-0000-0001', 'identity'],
        ['logo', 'assets/img/eventtix-logo.svg', 'identity'],
        ['bank_name', 'Bank Mandiri', 'payment'],
        ['bank_account', '1370012345678', 'payment'],
        ['bank_holder', 'PT EventTix Nusantara', 'payment'],
        ['service_fee', '0', 'payment'],
        ['payment_window_minutes', '120', 'payment'],
        ['gateway_enabled', '1', 'payment'],
        ['smtp_host', '', 'mail'],
        ['smtp_port', '587', 'mail'],
        ['smtp_username', '', 'mail'],
        ['smtp_password', '', 'mail'],
        ['mail_from', 'no-reply@eventtix.local', 'mail'],
        ['invoice_prefix', 'EVT', 'general'],
    ];
    $settingStmt = $pdo->prepare('INSERT INTO settings (setting_key, setting_value, group_name) VALUES (?, ?, ?)');
    foreach ($settings as $setting) {
        $settingStmt->execute($setting);
    }

    $pdo->commit();

    echo "Seeder selesai:\n";
    echo " - Admin   : admin@eventtix.test / admin123\n";
    echo " - Kasir   : kasir@eventtix.test / kasir123\n";
    echo " - Petugas : petugas@eventtix.test / petugas123\n";
    echo "Instalasi selesai. Buka " . ($config['app']['name'] ?? 'aplikasi') . " melalui http://localhost/onlineticket/.\n";
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, 'Instalasi gagal: ' . $e->getMessage() . "\n");
    exit(1);
}
