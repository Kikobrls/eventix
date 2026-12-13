# PRODUCT REQUIREMENTS DOCUMENT (PRD)
# SISTEM INFORMASI PENJUALAN DAN MANAJEMEN TIKET EVENT

| Informasi | Keterangan |
|---|---|
| Nama Proyek | Event Ticketing System |
| Jenis Aplikasi | Sistem Informasi Penjualan Tiket Event |
| Versi Dokumen | 1.0 |
| Status | Approved Draft |
| Model Bisnis | Single Organizer |
| Platform | Website Responsif |
| Backend | PHP Native OOP |
| Database | MySQL |
| Frontend | HTML, CSS, JavaScript, Bootstrap |
| Arsitektur | MVC + Service + Repository |
| Metode Pembayaran | Manual Transfer dan Payment Gateway |
| Sistem Tiket | E-Ticket dengan QR Code |

---

# 1. PENDAHULUAN

## 1.1 Latar Belakang

Penjualan tiket event merupakan salah satu kegiatan yang membutuhkan pengelolaan informasi acara, ketersediaan tiket, pemesanan, pembayaran, serta pemeriksaan tiket secara terorganisasi.

Proses penjualan yang dilakukan secara manual dapat menimbulkan berbagai kendala, seperti kesulitan memantau jumlah tiket terjual, kesalahan pencatatan transaksi, keterlambatan verifikasi pembayaran, dan kesulitan melakukan pemeriksaan tiket ketika acara berlangsung.

Oleh karena itu, diperlukan sebuah sistem informasi penjualan tiket berbasis web yang mampu mengintegrasikan seluruh proses penjualan dan pengelolaan event dalam satu platform.

Sistem ini dirancang untuk membantu penyelenggara mengelola event, menyediakan informasi tiket kepada pelanggan, memproses pemesanan dan pembayaran, menerbitkan tiket digital, serta melakukan validasi tiket menggunakan QR Code.

## 1.2 Tujuan Pengembangan

1. Membangun sistem penjualan tiket event berbasis web.
2. Mempermudah pengelolaan event dan kategori tiket.
3. Mempermudah pelanggan melakukan pemesanan tiket tanpa harus membuat akun.
4. Mengintegrasikan pembayaran manual dan pembayaran otomatis.
5. Menghasilkan e-ticket dengan QR Code secara otomatis.
6. Mempermudah proses pemeriksaan tiket saat acara berlangsung.
7. Menyediakan laporan penjualan dan pendapatan secara terstruktur.
8. Meningkatkan efisiensi pengelolaan transaksi dan operasional event.

## 1.3 Ruang Lingkup

Sistem mencakup:

- Pengelolaan pengguna dan hak akses.
- Pengelolaan event.
- Pengelolaan kategori event.
- Pengelolaan jenis dan kuota tiket.
- Katalog event untuk pelanggan.
- Pemesanan tiket tanpa akun.
- Pembayaran manual.
- Pembayaran melalui payment gateway.
- Verifikasi pembayaran.
- Penerbitan e-ticket.
- Pengiriman tiket melalui email.
- Validasi QR Code.
- Penjualan tiket offline.
- Pengelolaan pelanggan dan pemesan.
- Laporan penjualan dan pendapatan.
- Pengaturan sistem.

## 1.4 Batasan Sistem

Sistem menggunakan model bisnis Single Organizer.

Artinya, aplikasi hanya digunakan oleh satu organisasi atau penyelenggara utama. Pembuatan dan pengelolaan event berada di bawah kendali admin.

Batasan pengembangan:

1. Tidak menyediakan marketplace untuk banyak penyelenggara.
2. Tidak menyediakan aplikasi Android atau iOS native.
3. Tidak menyediakan reservasi hotel dan transportasi.
4. Belum menyediakan pemilihan kursi menggunakan denah interaktif.
5. Pembelian tiket dapat dilakukan tanpa registrasi akun.
6. Sistem difokuskan pada penjualan tiket event.
7. Pengelolaan event hanya dapat dilakukan oleh admin yang berwenang.

---

# 2. DESKRIPSI PRODUK

## 2.1 Gambaran Umum

Event Ticketing System merupakan aplikasi berbasis web yang digunakan untuk mengelola kegiatan penjualan tiket event secara online maupun offline.

Pelanggan dapat melihat daftar event, memilih jenis tiket, menentukan jumlah pembelian, mengisi identitas, melakukan pembayaran, dan menerima tiket digital melalui email.

Admin memiliki akses untuk mengelola seluruh informasi event dan aktivitas transaksi.

Kasir dapat melakukan pencatatan penjualan tiket secara langsung, sedangkan petugas check-in bertugas melakukan pemeriksaan tiket menggunakan QR Code.

## 2.2 Model Bisnis

Model bisnis menggunakan Single Organizer.

Karakteristik:

- Satu organisasi sebagai pemilik platform.
- Admin memiliki kendali penuh terhadap event.
- Banyak event dapat dibuat dalam satu aplikasi.
- Setiap event memiliki satu atau beberapa jenis tiket.
- Pelanggan dapat membeli tiket tanpa akun.
- Seluruh transaksi disimpan dalam satu database.
- Pendapatan dan laporan dikelola oleh organisasi pemilik aplikasi.

## 2.3 Target Pengguna

Target pengguna sistem:

1. Pengunjung yang mencari informasi event.
2. Pelanggan yang membeli tiket.
3. Admin yang mengelola aplikasi.
4. Kasir yang melayani penjualan langsung.
5. Petugas yang memvalidasi tiket.

---

# 3. AKTOR DAN HAK AKSES

## 3.1 Pengunjung

Pengunjung merupakan pengguna yang belum melakukan transaksi.

Hak akses:

- Melihat halaman beranda.
- Melihat daftar event.
- Melihat detail event.
- Mencari dan memfilter event.
- Melihat informasi harga tiket.
- Melakukan pemesanan tiket.
- Melakukan checkout tanpa akun.

## 3.2 Pelanggan

Pelanggan merupakan pihak yang melakukan pemesanan tiket.

Hak akses:

- Memilih event.
- Memilih kategori tiket.
- Menentukan jumlah tiket.
- Mengisi identitas pemesan.
- Melakukan pembayaran.
- Mengunggah bukti transfer.
- Melihat status pesanan.
- Mengakses e-ticket.
- Mengunduh atau mencetak tiket.
- Memeriksa pesanan menggunakan kode pesanan dan verifikasi email.

Registrasi akun tidak diwajibkan.

## 3.3 Admin

Admin bertanggung jawab mengelola keseluruhan sistem.

Hak akses:

- Mengelola dashboard.
- Mengelola event.
- Mengelola kategori event.
- Mengelola jenis tiket.
- Mengelola harga dan kuota.
- Mengelola pesanan.
- Memverifikasi pembayaran manual.
- Memantau pembayaran gateway.
- Mengelola pelanggan.
- Mengelola pengguna.
- Mengakses laporan.
- Mengelola pengaturan sistem.
- Melihat riwayat aktivitas.

## 3.4 Kasir

Hak akses:

- Login ke sistem.
- Melihat event yang tersedia.
- Melakukan penjualan tiket offline.
- Memasukkan identitas pembeli.
- Memilih jenis dan jumlah tiket.
- Mencatat metode pembayaran.
- Menerbitkan tiket setelah transaksi dinyatakan berhasil.
- Melihat riwayat transaksi sendiri.

## 3.5 Petugas Check-in

Hak akses:

- Login ke sistem.
- Memilih event yang ditugaskan.
- Membuka halaman scanner.
- Memindai QR Code.
- Memeriksa status tiket.
- Melakukan validasi tiket.
- Melihat riwayat check-in event yang ditugaskan.

---

# 4. KEBUTUHAN FUNGSIONAL

## 4.1 Modul Autentikasi dan Manajemen Pengguna

### FR-001 Registrasi Akun Pelanggan

Sistem tidak mewajibkan registrasi untuk melakukan pembelian tiket.

### FR-002 Login

Admin, kasir, dan petugas harus melakukan autentikasi sebelum mengakses dashboard sesuai hak akses.

### FR-003 Logout

Pengguna dapat mengakhiri sesi aplikasi.

### FR-004 Manajemen Pengguna

Admin dapat menambah, mengubah, menonaktifkan, dan melihat akun pengguna internal.

### FR-005 Role-Based Access Control

Sistem membatasi akses berdasarkan peran pengguna.

### FR-006 Manajemen Profil

Pengguna internal dapat melihat dan mengubah informasi profil sesuai kewenangannya.

### FR-007 Pemulihan Password

Sistem menyediakan mekanisme pemulihan password untuk akun internal.

## 4.2 Modul Manajemen Event

### FR-008 Tambah Event

Admin dapat menambahkan event dengan informasi:

- Nama event.
- Deskripsi.
- Poster.
- Kategori.
- Lokasi.
- Alamat.
- Tanggal mulai.
- Tanggal selesai.
- Waktu pelaksanaan.
- Informasi penyelenggara.
- Periode penjualan tiket.

### FR-009 Ubah Event

Admin dapat mengubah informasi event.

### FR-010 Hapus Event

Admin dapat menghapus event yang belum memiliki transaksi terkait. Event yang sudah memiliki transaksi harus menggunakan mekanisme arsip atau pembatalan.

### FR-011 Publikasi Event

Admin dapat mengatur status publikasi event.

### FR-012 Kategori Event

Admin dapat membuat dan mengelola kategori event.

### FR-013 Status Event

Sistem menyediakan status:

- Draft.
- Published.
- Ongoing.
- Completed.
- Cancelled.

## 4.3 Modul Manajemen Tiket

### FR-014 Tambah Jenis Tiket

Admin dapat menambahkan jenis tiket untuk setiap event.

### FR-015 Pengaturan Harga

Admin dapat menentukan harga masing-masing jenis tiket.

### FR-016 Pengaturan Kuota

Admin dapat menentukan jumlah tiket yang tersedia.

### FR-017 Periode Penjualan

Admin dapat mengatur tanggal mulai dan berakhirnya penjualan.

### FR-018 Batas Pembelian

Admin dapat menentukan batas minimum dan maksimum pembelian tiket.

### FR-019 Monitoring Kuota

Sistem menampilkan:

- Total kuota.
- Tiket terjual.
- Tiket tersedia.
- Tiket yang sedang direservasi.

### FR-020 Penghentian Penjualan

Sistem menghentikan penjualan ketika kuota habis atau periode penjualan berakhir.

## 4.4 Modul Katalog Event

### FR-021 Daftar Event

Sistem menampilkan event yang sudah dipublikasikan.

### FR-022 Detail Event

Sistem menampilkan informasi lengkap event.

### FR-023 Pencarian Event

Pengunjung dapat mencari event berdasarkan nama.

### FR-024 Filter Event

Pengunjung dapat memfilter berdasarkan kategori, tanggal, dan status ketersediaan tiket.

### FR-025 Informasi Tiket

Sistem menampilkan harga, kategori, dan ketersediaan tiket.

## 4.5 Modul Pemesanan dan Checkout

### FR-026 Guest Checkout

Pelanggan dapat membeli tiket tanpa membuat akun.

### FR-027 Data Pemesan

Pelanggan wajib memasukkan:

- Nama lengkap.
- Alamat email.
- Nomor WhatsApp.

### FR-028 Pemilihan Tiket

Pelanggan dapat memilih jenis dan jumlah tiket.

### FR-029 Ringkasan Pesanan

Sistem menampilkan:

- Nama event.
- Jenis tiket.
- Harga satuan.
- Jumlah pembelian.
- Biaya tambahan jika ada.
- Total pembayaran.

### FR-030 Pembuatan Pesanan

Sistem menghasilkan kode pesanan unik.

### FR-031 Batas Waktu Pembayaran

Pesanan memiliki batas waktu pembayaran yang dapat dikonfigurasi.

### FR-032 Riwayat Pesanan

Pelanggan dapat memeriksa status pesanan menggunakan kode pesanan dan verifikasi email.

### FR-033 Pembatalan dan Kedaluwarsa

Sistem mengelola pesanan yang dibatalkan atau melewati batas pembayaran.

## 4.6 Modul Pembayaran Manual

### FR-034 Informasi Rekening

Sistem menampilkan informasi rekening pembayaran.

### FR-035 Upload Bukti Pembayaran

Pelanggan dapat mengunggah bukti transfer.

### FR-036 Verifikasi Pembayaran

Admin dapat menerima atau menolak bukti pembayaran.

### FR-037 Status Pembayaran

Sistem memperbarui status pembayaran sesuai hasil verifikasi.

### FR-038 Riwayat Pembayaran

Sistem menyimpan riwayat pembayaran dan keputusan verifikasi.

## 4.7 Modul Payment Gateway

### FR-039 Integrasi Payment Gateway

Sistem dapat terhubung dengan penyedia payment gateway.

### FR-040 Pembuatan Transaksi

Sistem membuat transaksi pembayaran melalui API gateway.

### FR-041 Penerimaan Webhook

Sistem menerima notifikasi perubahan status pembayaran.

### FR-042 Verifikasi Webhook

Sistem memverifikasi keaslian notifikasi.

### FR-043 Pembaruan Status Otomatis

Sistem memperbarui status pembayaran berdasarkan notifikasi gateway yang valid.

### FR-044 Pencegahan Transaksi Ganda

Sistem mencegah pemrosesan pembayaran berulang akibat webhook duplikat.

## 4.8 Modul E-Ticket

### FR-045 Generate Tiket

Sistem menghasilkan tiket digital setelah pembayaran berhasil.

### FR-046 Kode Tiket

Setiap tiket memiliki kode identitas unik.

### FR-047 QR Code

Setiap tiket memiliki QR Code yang berbeda.

### FR-048 Pengiriman Email

Sistem mengirimkan e-ticket ke alamat email pelanggan.

### FR-049 Unduh Tiket

Pelanggan dapat mengunduh tiket dalam format PDF.

### FR-050 Cetak Tiket

Pelanggan dapat mencetak tiket.

### FR-051 Akses Tiket

Pelanggan dapat membuka kembali tiket menggunakan mekanisme verifikasi pesanan.

## 4.9 Modul Check-in

### FR-052 Scanner QR Code

Petugas dapat memindai QR Code menggunakan kamera perangkat.

### FR-053 Validasi Tiket

Sistem memeriksa keaslian dan status tiket.

### FR-054 Pemeriksaan Pembayaran

Tiket hanya dapat digunakan jika pembayaran sudah berhasil.

### FR-055 Pencegahan Penggunaan Ganda

Tiket yang sudah digunakan tidak dapat digunakan kembali.

### FR-056 Pencatatan Check-in

Sistem menyimpan:

- Identitas tiket.
- Event.
- Petugas.
- Waktu check-in.
- Status pemeriksaan.

### FR-057 Riwayat Check-in

Admin dapat melihat seluruh riwayat pemeriksaan tiket.

## 4.10 Modul Penjualan Offline

### FR-058 Penjualan Langsung

Kasir dapat melakukan transaksi penjualan tiket secara langsung.

### FR-059 Identitas Pembeli

Kasir memasukkan data pembeli.

### FR-060 Pencatatan Pembayaran

Kasir dapat memilih metode pembayaran yang tersedia untuk transaksi offline.

### FR-061 Penerbitan Tiket

Sistem menerbitkan tiket setelah pembayaran dinyatakan berhasil.

### FR-062 Riwayat Kasir

Sistem menyimpan identitas kasir yang melakukan transaksi.

## 4.11 Modul Laporan

### FR-063 Dashboard Statistik

Sistem menampilkan:

- Total event.
- Total tiket terjual.
- Total pendapatan.
- Total pesanan.
- Pembayaran menunggu verifikasi.
- Tiket yang sudah digunakan.

### FR-064 Laporan Penjualan

Admin dapat melihat laporan penjualan berdasarkan periode.

### FR-065 Laporan Event

Admin dapat melihat penjualan setiap event.

### FR-066 Laporan Kategori Tiket

Admin dapat melihat penjualan berdasarkan jenis tiket.

### FR-067 Laporan Pembayaran

Admin dapat melihat pembayaran berdasarkan metode dan status.

### FR-068 Laporan Check-in

Admin dapat melihat jumlah tiket yang telah digunakan dan belum digunakan.

### FR-069 Laporan Penjualan Offline

Admin dapat melihat transaksi berdasarkan kasir.

### FR-070 Ekspor Laporan

Sistem menyediakan ekspor laporan ke PDF dan Excel.

## 4.12 Modul Pengaturan Sistem

### FR-071 Identitas Aplikasi

Admin dapat mengatur nama aplikasi, logo, dan informasi organisasi.

### FR-072 Pengaturan Email

Admin dapat mengatur konfigurasi SMTP.

### FR-073 Pengaturan Pembayaran

Admin dapat mengatur rekening manual dan konfigurasi gateway.

### FR-074 Biaya Layanan

Admin dapat mengatur biaya layanan jika digunakan.

### FR-075 Activity Log

Sistem mencatat aktivitas penting pengguna internal.

---

# 5. KEBUTUHAN NONFUNGSIONAL

## 5.1 Keamanan

- Password menggunakan password_hash().
- Autentikasi menggunakan session yang aman.
- Menggunakan PDO prepared statements.
- Melindungi aplikasi dari SQL Injection.
- Melindungi form menggunakan CSRF token.
- Melakukan output escaping untuk mencegah XSS.
- Menerapkan validasi server-side.
- Menerapkan pembatasan akses berdasarkan role.
- Menggunakan HTTPS pada lingkungan produksi.
- Melindungi file bukti pembayaran dari akses publik langsung.

## 5.2 Performa

- Halaman harus dapat diakses secara responsif.
- Query database harus dioptimalkan.
- Menggunakan pagination untuk data berjumlah besar.
- Menggunakan indeks pada kolom pencarian dan relasi.
- Proses email dan pembuatan dokumen dapat dijalankan melalui antrean jika diperlukan.

## 5.3 Integritas Data

- Menggunakan MySQL InnoDB.
- Menggunakan foreign key.
- Menggunakan database transaction.
- Mencegah penjualan melebihi kuota.
- Mencegah pembayaran diproses berulang.
- Mencegah tiket digunakan lebih dari satu kali.
- Menyimpan snapshot harga saat transaksi.

## 5.4 Kompatibilitas

Aplikasi dapat digunakan melalui browser modern pada:

- Desktop.
- Laptop.
- Tablet.
- Smartphone.

## 5.5 Backup dan Pemulihan

Sistem harus mendukung backup database secara berkala dan pemulihan data apabila terjadi kegagalan.

---

# 6. BUSINESS RULES

| Kode | Aturan |
|---|---|
| BR-001 | Hanya admin berwenang membuat dan mengelola event. |
| BR-002 | Event harus berstatus Published agar dapat dibeli. |
| BR-003 | Tiket hanya dapat dibeli selama periode penjualan. |
| BR-004 | Jumlah pembelian tidak boleh melebihi kuota. |
| BR-005 | Harga tiket disimpan sebagai snapshot transaksi. |
| BR-006 | Setiap pesanan memiliki kode unik. |
| BR-007 | Setiap tiket memiliki kode unik. |
| BR-008 | Setiap tiket mempunyai QR Code berbeda. |
| BR-009 | Tiket hanya diterbitkan setelah pembayaran berhasil. |
| BR-010 | Pembayaran manual memerlukan verifikasi admin. |
| BR-011 | Pembayaran gateway diverifikasi melalui webhook. |
| BR-012 | Tiket hanya dapat digunakan satu kali. |
| BR-013 | Transaksi yang sudah berhasil tidak boleh dihapus sembarangan. |
| BR-014 | Penjualan offline harus tercatat dalam database. |
| BR-015 | Pesanan yang melewati batas pembayaran dapat kedaluwarsa. |
| BR-016 | Perubahan harga tidak mengubah transaksi sebelumnya. |
| BR-017 | Pembatalan dan refund harus memiliki riwayat. |
| BR-018 | Setiap tindakan check-in harus mencatat petugas. |
| BR-019 | Pembeli tanpa akun harus memiliki email yang valid. |
| BR-020 | Kode QR tidak boleh berisi informasi pribadi secara langsung. |

---

# 7. STATUS DAN SIKLUS TRANSAKSI

## 7.1 Status Pesanan

| Status | Keterangan |
|---|---|
| Pending | Menunggu pembayaran |
| Awaiting Verification | Menunggu verifikasi admin |
| Paid | Pembayaran berhasil |
| Expired | Batas pembayaran berakhir |
| Cancelled | Pesanan dibatalkan |
| Refunded | Dana dikembalikan |

## 7.2 Status Pembayaran

| Status | Keterangan |
|---|---|
| Pending | Belum dibayar |
| Waiting Verification | Menunggu pemeriksaan |
| Paid | Pembayaran berhasil |
| Rejected | Bukti pembayaran ditolak |
| Failed | Pembayaran gagal |
| Expired | Pembayaran kedaluwarsa |
| Refunded | Pembayaran dikembalikan |

## 7.3 Status Tiket

| Status | Keterangan |
|---|---|
| Valid | Tiket dapat digunakan |
| Used | Tiket sudah digunakan |
| Cancelled | Tiket dibatalkan |
| Refunded | Tiket telah dikembalikan |

## 7.4 Siklus Pemesanan

1. Pelanggan memilih event.
2. Pelanggan memilih jenis tiket.
3. Pelanggan memasukkan jumlah pembelian.
4. Sistem memeriksa ketersediaan tiket.
5. Sistem membuat pesanan.
6. Sistem menyediakan batas waktu pembayaran.
7. Pelanggan melakukan pembayaran.
8. Admin atau payment gateway mengonfirmasi pembayaran.
9. Sistem mengubah status pesanan menjadi Paid.
10. Sistem menerbitkan tiket.
11. Sistem menghasilkan QR Code.
12. Sistem mengirim e-ticket melalui email.

---

# 8. KEBUTUHAN DATABASE

## 8.1 Daftar Tabel

| No. | Nama Tabel | Fungsi |
|---|---|---|
| 1 | roles | Menyimpan jenis peran pengguna |
| 2 | users | Menyimpan akun internal |
| 3 | event_categories | Menyimpan kategori event |
| 4 | events | Menyimpan informasi event |
| 5 | ticket_types | Menyimpan jenis tiket |
| 6 | orders | Menyimpan transaksi pemesanan |
| 7 | order_items | Menyimpan detail pesanan |
| 8 | payments | Menyimpan transaksi pembayaran |
| 9 | payment_proofs | Menyimpan bukti transfer |
| 10 | tickets | Menyimpan tiket digital |
| 11 | check_ins | Menyimpan riwayat check-in |
| 12 | payment_webhooks | Menyimpan log notifikasi gateway |
| 13 | email_logs | Menyimpan riwayat pengiriman email |
| 14 | refunds | Menyimpan pengembalian dana |
| 15 | activity_logs | Menyimpan aktivitas pengguna |
| 16 | settings | Menyimpan konfigurasi aplikasi |
| 17 | order_access_tokens | Menyimpan token akses pesanan |

## 8.2 Relasi Database

- Roles memiliki banyak Users.
- Users dapat membuat banyak Events.
- Event Categories memiliki banyak Events.
- Events memiliki banyak Ticket Types.
- Users dapat memproses banyak Orders sebagai kasir.
- Orders memiliki banyak Order Items.
- Ticket Types dapat muncul pada banyak Order Items.
- Order Items dapat menghasilkan banyak Tickets.
- Orders memiliki riwayat Payments.
- Payments memiliki Payment Proofs.
- Tickets memiliki riwayat Check-ins.
- Users dapat melakukan banyak Check-ins.
- Orders memiliki akses melalui Order Access Tokens.

## 8.3 Ketentuan Database

- Primary key menggunakan ID.
- Foreign key digunakan untuk relasi.
- Nominal uang menggunakan DECIMAL.
- Tanggal menggunakan DATETIME.
- Data transaksi menggunakan soft delete atau mekanisme arsip jika diperlukan.
- Kode pesanan dan kode tiket harus unik.
- Token QR harus menggunakan nilai acak kriptografis.
- Email dan nomor telepon disimpan sesuai kebutuhan transaksi.

---

# 9. ARSITEKTUR TEKNIS

## 9.1 Teknologi

| Komponen | Teknologi |
|---|---|
| Backend | PHP Native OOP |
| Frontend | HTML5 |
| Styling | CSS3 dan Bootstrap |
| Interaksi | JavaScript |
| Database | MySQL |
| Database Access | PDO |
| Dependency Management | Composer |
| QR Code | Library PHP |
| Scanner | JavaScript QR Scanner |
| Grafik | Chart.js |
| PDF | DomPDF atau library sejenis |
| Excel | PhpSpreadsheet |
| Email | SMTP |
| Payment | Payment Gateway API |

## 9.2 Pola Arsitektur

Menggunakan MVC dengan Service dan Repository Pattern.

### Model

Bertanggung jawab merepresentasikan data dan entitas aplikasi.

### View

Bertanggung jawab menampilkan antarmuka aplikasi.

### Controller

Mengatur request dan response.

### Service

Menangani proses bisnis seperti checkout, pembayaran, penerbitan tiket, dan check-in.

### Repository

Menangani akses database.

### Middleware

Mengatur autentikasi dan otorisasi.

## 9.3 Struktur Folder

```text
ticketing-system/
│
├── app/
│   ├── Controllers/
│   ├── Models/
│   ├── Services/
│   ├── Repositories/
│   ├── Middleware/
│   ├── Validators/
│   └── Helpers/
│
├── config/
│
├── database/
│   ├── migrations/
│   └── seeders/
│
├── public/
│   ├── assets/
│   │   ├── css/
│   │   ├── js/
│   │   ├── images/
│   │   └── fonts/
│   ├── uploads/
│   └── index.php
│
├── resources/
│   └── views/
│       ├── layouts/
│       ├── public/
│       ├── customer/
│       ├── admin/
│       ├── cashier/
│       └── checkin/
│
├── routes/
│
├── storage/
│   ├── logs/
│   ├── tickets/
│   ├── proofs/
│   └── cache/
│
├── vendor/
├── .env
├── .env.example
├── composer.json
└── README.md
```

Direktori penyimpanan sensitif tidak boleh dapat diakses langsung dari publik.

---

# 10. INTEGRASI EKSTERNAL

## 10.1 Payment Gateway

Sistem harus mendukung:

- Pembuatan transaksi.
- Pembuatan referensi pembayaran.
- Penerimaan notifikasi.
- Verifikasi signature.
- Pemeriksaan status pembayaran.
- Pencegahan transaksi ganda.

Penyedia payment gateway belum ditentukan.

## 10.2 Email SMTP

Email digunakan untuk:

- Pengiriman konfirmasi pesanan.
- Pengiriman instruksi pembayaran.
- Pemberitahuan pembayaran berhasil.
- Pengiriman e-ticket.
- Pengiriman OTP atau tautan verifikasi akses pesanan.

## 10.3 QR Code

QR Code berisi token unik yang digunakan untuk mengidentifikasi tiket.

QR Code tidak boleh memuat password, informasi pembayaran, atau data pribadi pelanggan.

---

# 11. KEAMANAN TRANSAKSI

## 11.1 Pengendalian Kuota

Sistem menggunakan database transaction dan row locking untuk menghindari penjualan melebihi kuota.

## 11.2 Idempotency Pembayaran

Webhook yang dikirim berulang tidak boleh menghasilkan penerbitan tiket ganda.

## 11.3 Validasi Check-in

Pemeriksaan dan perubahan status tiket dilakukan dalam satu transaksi database.

## 11.4 Akses Pesanan Tanpa Akun

Pelanggan menggunakan kode pesanan dan email untuk meminta akses.

Sistem mengirim OTP atau tautan akses terbatas ke email terdaftar.

## 11.5 Pengamanan File

Bukti transfer dan dokumen internal disimpan di lokasi yang tidak dapat diakses langsung oleh pengunjung.

## 11.6 Audit

Aktivitas penting seperti verifikasi pembayaran, pembatalan, refund, dan check-in harus dicatat.

---

# 12. RANCANGAN HALAMAN APLIKASI

## 12.1 Website Publik

1. Beranda.
2. Daftar event.
3. Detail event.
4. Login admin atau petugas.
5. Checkout.
6. Instruksi pembayaran.
7. Konfirmasi pesanan.
8. Pengecekan pesanan.
9. E-ticket.

## 12.2 Dashboard Admin

1. Dashboard statistik.
2. Manajemen event.
3. Manajemen kategori event.
4. Manajemen jenis tiket.
5. Manajemen pesanan.
6. Manajemen pembayaran.
7. Data pelanggan.
8. Penjualan offline.
9. Check-in.
10. Laporan penjualan.
11. Laporan pembayaran.
12. Laporan event.
13. Manajemen pengguna.
14. Pengaturan sistem.

## 12.3 Dashboard Kasir

1. Dashboard kasir.
2. Daftar event.
3. Penjualan tiket.
4. Riwayat transaksi.

## 12.4 Dashboard Petugas

1. Dashboard check-in.
2. Pemilihan event.
3. Scanner QR Code.
4. Hasil validasi.
5. Riwayat check-in.

---

# 13. PRIORITAS PENGEMBANGAN

## 13.1 MVP

Fitur wajib pada versi pertama:

- Autentikasi internal.
- Role dan permission.
- Manajemen event.
- Kategori event.
- Manajemen tiket.
- Pengaturan harga dan kuota.
- Katalog event.
- Guest checkout.
- Pemesanan tiket.
- Pembayaran manual.
- Verifikasi pembayaran.
- E-ticket.
- QR Code.
- Pengiriman email.
- Check-in.
- Dashboard dasar.
- Laporan dasar.

## 13.2 Versi Kedua

- Payment Gateway.
- Penjualan offline.
- Ekspor PDF.
- Ekspor Excel.
- Notifikasi email lanjutan.
- Laporan lebih lengkap.

## 13.3 Versi Ketiga

- Kode voucher.
- Promo tiket.
- Refund otomatis jika didukung gateway.
- Multi-lokasi check-in.
- Analisis penjualan.
- Statistik pelanggan.

---

# 14. ACCEPTANCE CRITERIA

Aplikasi dinyatakan memenuhi kebutuhan MVP apabila:

| Kode | Kriteria |
|---|---|
| AC-001 | Admin dapat login dengan benar. |
| AC-002 | Admin dapat membuat event. |
| AC-003 | Admin dapat membuat beberapa kategori tiket. |
| AC-004 | Admin dapat mengatur harga dan kuota. |
| AC-005 | Pengunjung dapat melihat event yang dipublikasikan. |
| AC-006 | Pelanggan dapat membeli tiket tanpa akun. |
| AC-007 | Sistem menghasilkan kode pesanan unik. |
| AC-008 | Sistem mencegah pemesanan melebihi kuota. |
| AC-009 | Pelanggan dapat mengunggah bukti pembayaran. |
| AC-010 | Admin dapat memverifikasi pembayaran. |
| AC-011 | Sistem dapat menerbitkan QR Code unik. |
| AC-012 | E-ticket dikirim ke email pelanggan. |
| AC-013 | Petugas dapat melakukan scan QR Code. |
| AC-014 | Tiket yang sudah digunakan ditolak ketika dipindai ulang. |
| AC-015 | Admin dapat melihat laporan penjualan. |
| AC-016 | Hak akses setiap pengguna berjalan sesuai perannya. |

---

# 15. RISIKO DAN MITIGASI

| Risiko | Mitigasi |
|---|---|
| Overselling | Transaction dan row locking |
| QR Code disalin | Token acak dan validasi database |
| Pembayaran palsu | Verifikasi admin dan gateway |
| Webhook palsu | Signature verification |
| Webhook berulang | Idempotency |
| Email gagal terkirim | Email log dan mekanisme retry |
| Kehilangan data | Backup berkala |
| Akses ilegal | Authentication dan authorization |
| Kesalahan laporan | Perhitungan dari transaksi terverifikasi |
| Penggunaan tiket ganda | Atomic check-in |

---

# 16. TAHAPAN IMPLEMENTASI

Pengembangan dilakukan secara bertahap dan setiap tahap harus diperiksa sebelum dilanjutkan.

| Tahap | Pekerjaan |
|---|---|
| 1 | Project Discovery |
| 2 | PRD |
| 3 | System Architecture |
| 4 | UI/UX Design |
| 5 | Database Design |
| 6 | Core System |
| 7 | Authentication |
| 8 | Event Management |
| 9 | Ticket Management |
| 10 | Order & Checkout |
| 11 | Payment System |
| 12 | E-Ticket & Email |
| 13 | Check-in System |
| 14 | Cashier System |
| 15 | Reporting |
| 16 | Testing |
| 17 | Security Review |
| 18 | Deployment |
| 19 | Documentation |

## 16.1 Ketentuan Pengerjaan

- Tidak membuat kode sebelum rancangan tahap terkait disetujui.
- Setiap modul dikerjakan satu per satu.
- Memeriksa kode sebelum melanjutkan.
- Tidak menghapus file atau kode tanpa alasan dan persetujuan.
- Tidak mengubah struktur database tanpa memperhatikan relasi yang sudah ada.
- Menggunakan OOP dan pemisahan tanggung jawab.
- Menghindari duplikasi kode.
- Menggunakan penamaan class, method, dan variabel yang konsisten.
- Mengutamakan keamanan transaksi dan integritas database.
- Melakukan pengujian setelah setiap modul selesai.

---

# 17. DEFINISI SELESAI (DEFINITION OF DONE)

Sebuah fitur dianggap selesai apabila:

1. Kebutuhan fitur telah dipenuhi.
2. Kode mengikuti struktur arsitektur aplikasi.
3. Validasi input sudah diterapkan.
4. Hak akses sudah diperiksa.
5. Tidak ditemukan error kritis.
6. Pengujian fitur berhasil.
7. Integrasi database berjalan dengan benar.
8. Dokumentasi fitur tersedia.
9. Perubahan tidak merusak modul lain.

---

# 18. ASUMSI DAN KEPUTUSAN YANG BELUM FINAL

Hal-hal berikut masih perlu dikonfirmasi sebelum implementasi terkait:

| No. | Hal | Status |
|---|---|---|
| 1 | Nama aplikasi | Belum ditentukan |
| 2 | Logo dan identitas visual | Belum ditentukan |
| 3 | Payment Gateway | Belum ditentukan |
| 4 | SMTP provider | Belum ditentukan |
| 5 | Besaran biaya layanan | Belum ditentukan |
| 6 | Durasi pembayaran | Perlu ditentukan |
| 7 | Kebijakan refund | Perlu ditentukan |
| 8 | Batas pembelian tiket | Dapat dikonfigurasi |
| 9 | Desain UI/UX | Tahap berikutnya |
| 10 | Struktur database final | Tahap berikutnya |
| 11 | Hosting dan domain | Belum ditentukan |

Keputusan yang belum final tidak boleh diasumsikan sebagai ketentuan permanen ketika implementasi dilakukan.

---

# 19. PENUTUP

PRD ini menjadi dokumen acuan pengembangan Sistem Informasi Penjualan dan Manajemen Tiket Event.

Seluruh pengembangan harus mengikuti kebutuhan fungsional, kebutuhan nonfungsional, aturan bisnis, arsitektur teknis, dan kriteria penerimaan yang telah ditentukan.

Setiap perubahan kebutuhan harus didokumentasikan agar tidak terjadi ketidaksesuaian antara rancangan, database, dan implementasi.

**Dokumen: PRD Event Ticketing System**  
**Versi: 1.0**  
**Format: Markdown (.md)**  
**Status: Acuan pengembangan proyek**
