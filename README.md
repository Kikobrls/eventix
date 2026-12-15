# EventTix - Sistem Penjualan dan Manajemen Tiket Event

Aplikasi ticketing satu penyelenggara berbasis PHP native (OOP) dan MySQL. Mencakup katalog event, checkout tamu, pembayaran manual dan gateway, e-ticket QR, check-in, penjualan kasir offline, refund, laporan (CSV/PDF/Excel), pengaturan, profil pengguna, dan activity log.

## Kebutuhan

- PHP 8.2+ dengan ekstensi `pdo_mysql`, `mbstring`, `gd`, `fileinfo`, `openssl`, `zip`, `dom`, `curl`
- MySQL 5.7+ / MariaDB 10.3+
- Apache dengan `mod_rewrite` (XAMPP sudah memenuhi)
- Composer 2 untuk dependensi PDF dan Excel
- Aplikasi harus berada di document root agar aset dapat diakses langsung, misalnya `C:\xampp\htdocs\onlineticket`

## Instalasi

1. Salin folder proyek ke `C:\xampp\htdocs\onlineticket`.
2. Salin `.env.example` menjadi `.env`, lalu sesuaikan nilainya:

   ```bash
   copy .env.example .env
   ```

   Nilai di `.env` menimpa default di `config/config.php`. Variabel yang tersedia: `APP_NAME`, `APP_TIMEZONE`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `MIDTRANS_SERVER_KEY`, `MIDTRANS_CLIENT_KEY`, `MIDTRANS_IS_PRODUCTION`, `CLOUDINARY_CLOUD_NAME`, `CLOUDINARY_API_KEY`, `CLOUDINARY_API_SECRET`, `CLOUDINARY_FOLDER`, `MAIL_*`.

3. Pasang dependensi:

   ```bash
   composer install --no-dev
   ```

   Dependensi utama: `dompdf/dompdf` (PDF) dan `phpoffice/phpspreadsheet` (Excel). `vendor/autoload.php` dimuat otomatis oleh bootstrap; aplikasi tetap berjalan tanpa Composer, tetapi ekspor PDF/Excel dan unduhan tiket PDF akan gagal.

4. Pasang database. Ada dua cara:

   **a. Pemasang browser (disarankan untuk hosting).** Arahkan domain atau subdomain ke folder aplikasi, lalu buka `http://domain-anda/`. Selama `storage/installed.lock` belum ada, seluruh permintaan dialihkan ke `install.php`. Pemasang memeriksa kebutuhan sistem (PHP 8.2, ekstensi, izin tulis), lalu meminta data database, akun admin, dan kredensial opsional Midtrans serta Cloudinary. Setelah dikirim, pemasang membuat database bila belum ada, menjalankan `database/schema.sql`, menjalankan seeder, menulis `.env`, dan membuat `storage/installed.lock`. Tidak perlu mengedit `.env` manual. Hapus atau ganti nama `install.php` setelah selesai.

   **b. CLI.** Salin `.env` lebih dulu, lalu jalankan:

   ```bash
   php database/install.php
   ```

   Perintah ini membuat database, seluruh tabel, relasi, indeks, data role, pengguna, kategori, contoh event, jenis tiket, penugasan petugas, dan pengaturan awal, lalu membuat `storage/installed.lock`. Menjalankannya ulang akan mengatur ulang data. Untuk memasang ulang lewat browser, hapus `storage/installed.lock` lebih dulu.

5. Buka `http://localhost/onlineticket/`.

## Pemasangan di Hosting Bersama

Hosting seperti InfinityFree tidak memberi izin `CREATE DATABASE`, memakai host MySQL khusus, dan menambahkan awalan pada nama database serta pengguna. Urutannya:

1. Buat database lewat vPanel hosting (menu **MySQL Databases**). Catat host, nama database, username, dan password.
2. Unggah seluruh berkas ke folder publik (`htdocs`). Jangan mengunggah `.env` dari komputer lokal — biarkan pemasang yang membuatnya.
3. Di `.env`, host berbentuk `sqlXXX.infinityfree.com`, bukan `localhost`. Nama database dan username berawalan `if0_`. Berkas `.env` dibuat oleh pemasang; tidak perlu menyiapkannya manual.
4. Buka domain. Pemasang berjalan otomatis; isi data persis seperti di vPanel. Pemasang melewati `CREATE DATABASE` bila ditolak, lalu membuat tabel di database yang sudah ada. Kredensial Midtrans dan Cloudinary boleh diisi di sini atau belakangan lewat `/admin/integrations`.
5. Setelah selesai, hapus atau ganti nama `install.php`.

Bila halaman menampilkan `Koneksi database gagal`:

1. Halaman itu sudah memuat diagnosa otomatis: status berkas `.env`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` (disamarkan), status password, dan pesan MySQL asli. Dari situ biasanya langsung terlihat penyebabnya.
2. Penyebab yang paling sering: `.env` tidak ikut terunggah, host masih `localhost`, nama database atau username tidak memakai awalan `if0_`, atau database belum dibuat di vPanel.
3. Klik **Perbaiki kredensial database tanpa mengubah data** pada halaman tersebut (atau buka `install.php?repair=1`). Form itu hanya memperbarui `DB_*` di `.env`, menguji koneksi, dan memastikan tabel aplikasi masih ada. Data tidak dihapus.
4. Setelah berhasil, hapus atau ganti nama `install.php`.

Berkas `.env` ditolak Apache lewat aturan `<FilesMatch>` di `.htaccess`.

## Migrasi
Database yang sudah berjalan dapat menerima perubahan skema tanpa di-reset:

```bash
php database/migrate.php
```

Runner membaca `database/migrations/*.sql` secara berurutan, mencatat berkas yang sudah dijalankan di tabel `schema_migrations`, dan aman dijalankan berulang. Migrasi saat ini menambahkan tabel `event_officers` (penugasan petugas ke event), kolom Midtrans pada `payments`, serta tabel `media` dan `event_media`.

## Akun Demo

| Role | Email | Password |
| --- | --- | --- |
| Admin | `admin@eventtix.test` | `admin123` |
| Kasir | `kasir@eventtix.test` | `kasir123` |
| Petugas Check-in | `petugas@eventtix.test` | `petugas123` |

## Alur Publik

1. Pengunjung memilih event di `/events`, lalu membuka detail event.
2. Checkout tamu di `/checkout/{slug}`: pilih jenis tiket, isi nama, email, telepon, dan metode pembayaran. Batas waktu pembayaran mengikuti pengaturan `payment_window_minutes` (default 120 menit).
3. Pembayaran manual: transfer ke rekening penyelenggara, unggah bukti di `/payment/{kode}`, admin memverifikasi di `/admin/payments`.
4. Pembayaran gateway: halaman Midtrans Snap di `/payment/{kode}/gateway`. Pelanggan memilih metode (kartu, VA, e-wallet, QRIS) di popup Snap. Setelah selesai, sistem menyinkronkan status lewat Core API dan notifikasi `POST /webhook/midtrans` dengan signature SHA512.
5. Setelah lunas, e-ticket diterbitkan otomatis (idempoten), ditampilkan di `/order/{kode}`, dapat dicetak lewat `/ticket/{kode}/print`, dan diunduh sebagai PDF lewat `/ticket/{kode}/pdf` (semua tiket) atau `/ticket/{kode}/{ticketId}/pdf` (satu tiket). QR code tetap tersedia sebagai PNG.
6. Tamu yang kehilangan akses dapat meminta tautan di `/order-lookup`. Tautan berlaku 30 menit dan dikirim melalui email.

## Alur Internal

- Admin: dashboard, event, kategori, jenis tiket, pesanan, refund, verifikasi pembayaran, pelanggan, pengguna, laporan, pengaturan, integrasi, activity log.
- Kasir: penjualan offline di `/cashier`. Transaksi langsung lunas dan tiket diterbitkan, struk tersedia di `/cashier/orders/{id}`.
- Petugas: scanner QR di `/checkin/scanner` (kamera + input manual), riwayat di `/checkin/history`. Petugas hanya dapat memindai tiket untuk event yang ditugaskan kepadanya; admin tidak dibatasi.
- Semua pengguna internal dapat membuka `/profile` untuk mengubah nama, email, telepon, avatar, dan password.

## Refund

Refund bersifat penuh per pesanan dan hanya untuk pesanan lunas yang tiketnya belum pernah dipakai:

1. Admin membuka detail pesanan dan mengisi alasan refund, lalu menekan **Ajukan Refund**. Status: `requested`.
2. Admin menyetujui (`approved`) atau menolak (`rejected`).
3. Refund yang disetujui diselesaikan lewat **Selesaikan**. Dalam satu transaksi database, pesanan menjadi `refunded`, pembayaran menjadi `refunded`, seluruh tiket menjadi `refunded`, dan `ticket_types.sold` dikurangi sesuai jumlah tiket.

Riwayat refund tersedia di `/admin/refunds` dan pada kartu Refund di detail pesanan. Setiap transisi dicatat di activity log.

## Laporan dan Ekspor

Halaman laporan admin:

- `/admin/reports/sales` - pendapatan harian
- `/admin/reports/events` - penjualan per event
- `/admin/reports/payments` - rekap metode/status pembayaran
- `/admin/reports/cashiers` - penjualan per kasir, dengan rincian transaksi per kasir
- `/admin/reports/ticket-types` - penjualan per jenis tiket
- `/admin/reports/checkins` - rekap check-in per event

Setiap laporan dapat diekspor melalui `/admin/reports/export` dengan `format=csv|pdf|xlsx` dan filter `from`/`to`. CSV memakai BOM UTF-8 agar kompatibel dengan Excel; PDF dirender dengan DomPDF; Excel memakai PhpSpreadsheet. Setiap ekspor dicatat di activity log.

## Kedaluwarsa Pesanan

Pesanan yang belum dibayar melewati `expires_at` otomatis dikedaluwarsakan:

- Setiap request web menjalankan housekeeping ringan maksimal sekali per 5 menit (`App\Core\Maintenance`, berbasis stamp file dan non-blocking lock), sehingga tidak memerlukan scheduler.
- Untuk penjadwalan eksplisit, gunakan CLI atau Task Scheduler/cron:

  ```bash
  php bin/expire-orders.php
  ```

## Pengujian

```bash
php tests/run.php        # uji unit tanpa database (validator, helper, QR)
php bin/verify-flows.php # uji integrasi: penjualan kasir, refund penuh, guard
```

`bin/verify-flows.php` membuat satu pesanan uji pada database aktif, menjalankan seluruh alur refund, memeriksa konsistensi pesanan/pembayaran/tiket/kuota, lalu menghapus data uji dan mengembalikan `ticket_types.sold` seperti semula. Jalankan hanya pada database pengembangan.

PHPUnit terdaftar di `require-dev`, tetapi runner bawaan di atas tidak membutuhkannya.

## Keamanan dan Integritas Data

- PDO prepared statement untuk seluruh query.
- Password disimpan dengan `password_hash` (bcrypt).
- CSRF token pada semua form POST (kecuali endpoint webhook yang memakai signature), divalidasi oleh `App\Middleware\CsrfMiddleware`.
- Pemeriksaan autentikasi dan role dipusatkan di `App\Middleware\AuthMiddleware` dan `App\Middleware\RoleMiddleware`.
- Escaping output dengan helper `e()`.
- Validasi server-side untuk input checkout, event, tiket, pengguna, dan pengaturan (`App\Validators\Validator`).
- Role guard pada route admin, kasir, dan petugas.
- Folder `app`, `config`, `database`, `resources`, dan `storage` diblokir dari akses langsung melalui `.htaccess`; bukti pembayaran disajikan lewat controller dengan pemeriksaan role.
- Transaksi database dan row locking saat checkout mencegah overselling.
- Penerbitan tiket idempoten dan check-in atomik; tiket hanya dapat dipakai satu kali.
- Webhook gateway dilindungi signature SHA512 Midtrans dan tabel `payment_webhooks` unik per `(provider, external_id)` untuk mencegah proses ganda.
- Petugas check-in dibatasi lewat tabel `event_officers`, baik di daftar event, form scanner, maupun validasi scan.

## Catatan Operasional

- QR code dibuat oleh encoder bawaan `App\Support\QrCode` tanpa dependensi eksternal dan disajikan sebagai PNG melalui `/ticket/{kode}/{ticketId}/qr.png`. PDF tiket menyematkan QR yang sama dalam bentuk data URI.
- Bila SMTP belum diatur, email dicatat ke `storage/logs/mail-*.log` dan tabel `email_logs`, bukan dikirim keluar.
- Midtrans dipakai sebagai penyedia gateway. Isi kredensial lewat `/admin/integrations` (ditulis ke `.env`) atau saat pemasangan; tanpa kredensial, halaman gateway menampilkan instruksi konfigurasi.
- Daftarkan URL notifikasi `https://domain-anda/webhook/midtrans` pada Dashboard Midtrans (Settings > Payment Notification URL). Untuk pengembangan lokal, status tetap tersinkron lewat halaman finish karena Midtrans tidak dapat menjangkau `localhost`.
- Snap memakai mode sandbox kecuali `MIDTRANS_IS_PRODUCTION=true`. Nominal dikirim dalam IDR dan batas waktu transaksi mengikuti `payment_window_minutes`.
- Refund yang diinisiasi dari dashboard Midtrans tidak mengubah status internal otomatis; gunakan alur Refund di `/admin/refunds` agar tiket dan kuota ikut disesuaikan.
- Lampiran event disimpan di `public/uploads/events`, bukti pembayaran di `storage/proofs`.
- Galeri media (gambar dan video) disimpan di Cloudinary, bukan di disk server.
- `storage/installed.lock` menandai pemasangan selesai. Tanpa berkas itu, `index.php` mengalihkan ke `install.php`. Berkas ini diabaikan Git agar setiap deployment baru melewati pemasang.
- `.env`, `vendor/`, log, bukti pembayaran, dan cache diabaikan oleh Git melalui `.gitignore`.

## Galeri Media (Cloudinary)

Poster event dan galeri media memakai Cloudinary sebagai penyimpanan pihak ketiga. Unggahan dilakukan dari server dengan signature SHA1 (tanpa SDK, hanya cURL), sehingga `api_secret` tidak pernah dikirim ke browser.

1. Buat akun Cloudinary, buka **Dashboard > Product Environment > API Keys**.
2. Buka `/admin/integrations` di panel admin, isi **Cloud Name**, **API Key**, **API Secret**, dan **Folder**, lalu simpan. Nilai ditulis ke `.env`; halaman ini juga bisa dipakai untuk mengganti atau menghapus kredensial kapan saja tanpa mengedit berkas.
3. Bisa juga diisi saat pemasangan lewat `install.php` (bagian Cloudinary opsional).

   Padanan kunci di `.env`:

   ```env
   CLOUDINARY_CLOUD_NAME=nama-cloud
   CLOUDINARY_API_KEY=123456789012345
   CLOUDINARY_API_SECRET=rahasia
   CLOUDINARY_FOLDER=eventtix
   ```

4. Tanpa kredensial, halaman `/admin/media` menampilkan peringatan dan tombol unggah dinonaktifkan; poster event otomatis kembali ke penyimpanan lokal `public/uploads/events`.

Batas berkas divalidasi di server sebelum dikirim ke Cloudinary:

| Jenis | Format | Maksimum |
| --- | --- | --- |
| Gambar | JPG, PNG, WEBP, GIF | 5 MB |
| Video | MP4, WEBM, MOV | 50 MB |

Maksimal 20 media dapat ditautkan ke satu event.

Alur pengelolaan:

1. Admin membuka **Media** di sidebar (`/admin/media`), memilih satu atau beberapa berkas, lalu mengunggah. Metadata (public id, URL, tipe, ukuran, dimensi, durasi) disimpan di tabel `media`.
2. Admin membuka **Event > Media** (`/admin/events/{id}/media`) dan mencentang media dari galeri untuk ditautkan. Relasi disimpan di `event_media` beserta `sort_order`.
3. Media yang tertaut tampil di halaman publik detail event pada bagian **Galeri Event**: gambar dengan transformasi `c_fill,w_640,q_auto,f_auto`, video dengan kontrol pemutar.
4. Menghapus media dari galeri juga menghapus aset di Cloudinary. Melepas dari event hanya menghapus relasi di `event_media`.

Setiap unggah, hapus, tautkan, dan lepas dicatat di activity log (`media.*`, `event.media_*`).

## Struktur Singkat

```
index.php               Front controller
app/Core                App, Router, Controller, View, Database, Auth, Csrf, Session, Maintenance, Env, Autoloader
app/Controllers         Controller publik dan Admin (termasuk MediaController dan EventMediaController)
app/Helpers             Helper global: format, http, session, auth, status, media
app/Middleware          Auth, Role, Csrf
app/Models              Event, TicketType, Order, Ticket
app/Repositories        Akses data per domain (BaseRepository + repository per tabel, termasuk MediaRepository)
app/Services            Checkout, Payment, Ticket, CheckIn, OfflineSale, OrderAccess, Refund, MidtransGateway, CloudinaryStorage, MediaService, Auth, Activity
app/Support             Mailer, QrCode, ReportExporter, TicketPdf, Status, Slug, DateInput
app/Validators          Validator berbasis aturan string
bin                     expire-orders.php, verify-flows.php
config/config.php       Konfigurasi database, pembayaran, email, upload (override via .env)
database/schema.sql     Skema basis data
database/migrations     Migrasi SQL inkremental
database/migrate.php    Runner migrasi
database/install.php    Pemasangan dan seeder
database/seeders        Data demo
resources/views         Layout, partial, halaman publik, admin, kasir, check-in, auth, error
routes/web.php          Definisi route
tests/run.php           Runner uji unit ringan
assets                  Template CSS/JS/gambar yang dipakai UI
storage                 Log email dan bukti pembayaran (tidak dapat diakses langsung)
```
