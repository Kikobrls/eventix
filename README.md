# EventTix - Sistem Penjualan dan Manajemen Tiket Event

Aplikasi ticketing satu penyelenggara berbasis PHP native (OOP) dan MySQL. Mencakup katalog event, checkout tamu, pembayaran manual dan gateway, e-ticket QR, check-in, penjualan kasir offline, laporan, pengaturan, dan activity log.

## Kebutuhan

- PHP 8.1+ dengan ekstensi `pdo_mysql`, `mbstring`, `gd`, `fileinfo`, `openssl`
- MySQL 5.7+ / MariaDB 10.3+
- Apache dengan `mod_rewrite` (XAMPP sudah memenuhi)
- Aplikasi harus berada di document root agar aset dapat diakses langsung, misalnya `C:\xampp\htdocs\onlineticket`

## Instalasi

1. Salin folder proyek ke `C:\xampp\htdocs\onlineticket`.
2. Sesuaikan kredensial database di `config/config.php` bila perlu (default: host `localhost`, database `event_ticketing`, user `root`, password kosong).
3. Jalankan pemasangan database dan seeder:

   ```bash
   php database/install.php
   ```

   Perintah ini membuat database, seluruh tabel, relasi, indeks, data role, pengguna, kategori, contoh event, jenis tiket, dan pengaturan awal. Menjalankannya ulang akan mengatur ulang data.

4. Buka `http://localhost/onlineticket/`.

## Akun Demo

| Role | Email | Password |
| --- | --- | --- |
| Admin | `admin@eventtix.test` | `admin123` |
| Kasir | `kasir@eventtix.test` | `kasir123` |
| Petugas Check-in | `petugas@eventtix.test` | `petugas123` |

## Alur Publik

1. Pengunjung memilih event di `/events`, lalu membuka detail event.
2. Checkout tamu di `/checkout/{slug}`: pilih jenis tiket, isi nama, email, telepon, dan metode pembayaran.
3. Pembayaran manual: transfer ke rekening penyelenggara, unggah bukti di `/payment/{kode}`, admin memverifikasi di `/admin/payments`.
4. Pembayaran gateway: halaman simulasi MockPay di `/payment/{kode}/gateway`. Notifikasi gateway diproses melalui `POST /webhook/mockpay` dengan signature HMAC-SHA256.
5. Setelah lunas, e-ticket diterbitkan otomatis (idempoten), ditampilkan di `/order/{kode}`, dan dapat dicetak lewat `/ticket/{kode}/print`.
6. Tamu yang kehilangan akses dapat meminta tautan di `/order-lookup`. Tautan berlaku 30 menit dan dikirim melalui email.

## Alur Internal

- Admin: dashboard, event, kategori, jenis tiket, pesanan, verifikasi pembayaran, pelanggan, pengguna, laporan, pengaturan, activity log.
- Kasir: penjualan offline di `/cashier`. Transaksi langsung lunas dan tiket diterbitkan, struk tersedia di `/cashier/orders/{id}`.
- Petugas: scanner QR di `/checkin/scanner` (kamera + input manual), riwayat di `/checkin/history`.
- Admin dapat membuka rekap check-in di `/admin/reports/checkins`.

## Keamanan dan Integritas Data

- PDO prepared statement untuk seluruh query.
- Password disimpan dengan `password_hash` (bcrypt).
- CSRF token pada semua form POST (kecuali endpoint webhook yang memakai signature).
- Escaping output dengan helper `e()`.
- Validasi server-side untuk input checkout, event, tiket, pengguna, dan pengaturan.
- Role guard pada route admin, kasir, dan petugas.
- Folder `app`, `config`, `database`, `resources`, dan `storage` diblokir dari akses langsung melalui `.htaccess`; bukti pembayaran disajikan lewat controller dengan pemeriksaan role.
- Transaksi database dan row locking saat checkout mencegah overselling.
- Penerbitan tiket idempoten dan check-in atomik; tiket hanya dapat dipakai satu kali.
- Webhook gateway dilindungi signature dan tabel `payment_webhooks` unik per `(provider, external_id)` untuk mencegah proses ganda.

## Catatan Operasional

- QR code dibuat oleh encoder bawaan `App\Support\QrCode` tanpa dependensi eksternal dan disajikan sebagai PNG melalui `/ticket/{kode}/{ticketId}/qr.png`.
- E-ticket "PDF" menggunakan halaman siap cetak (`window.print()`), karena DomPDF tidak terpasang.
- Ekspor laporan berupa CSV ber-BOM UTF-8 agar kompatibel dengan Excel.
- Bila SMTP belum diatur, email dicatat ke `storage/logs/mail-*.log` dan tabel `email_logs`, bukan dikirim keluar.
- MockPay adalah simulasi gateway untuk demonstrasi alur pembayaran otomatis.
- Lampiran event disimpan di `public/uploads/events`, bukti pembayaran di `storage/proofs`.

## Struktur Singkat

```
index.php              Front controller
app/Core               App, Router, Controller, View, Database, Auth, Csrf, Session, Validator, Autoloader
app/Controllers        Controller publik dan Admin
app/Models             Event, TicketType, Order, Ticket
app/Repositories       Akses data per domain (BaseRepository + repository per tabel, termasuk EmailLog)
app/Services           Checkout, Payment, Ticket, CheckIn, OfflineSale, OrderAccess, Auth, Activity
app/Support            Mailer, QrCode
config/config.php      Konfigurasi database, pembayaran, email, upload (override via env: DB_*, APP_*, MOCKPAY_SECRET)
database/schema.sql    Skema basis data
database/install.php   Pemasangan dan seeder
resources/views        Layout, partial, halaman publik, admin, kasir, check-in, auth, error
routes/web.php         Definisi route
assets                 Template CSS/JS/gambar yang dipakai UI
storage                Log email dan bukti pembayaran (tidak dapat diakses langsung)
```
