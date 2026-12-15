<?php

declare(strict_types=1);

/**
 * Lightweight test runner tanpa dependency eksternal.
 *
 * Jalankan: php tests/run.php
 * Untuk uji integrasi database (penjualan offline + refund):
 *   php bin/verify-flows.php
 */

if (PHP_SAPI !== 'cli') {
    exit("CLI only.\n");
}

define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/app/bootstrap.php';

use App\Support\QrCode;
use App\Validators\Validator;

final class TestRunner
{
    private int $passed = 0;
    private int $failed = 0;
    private string $group = '';

    public function group(string $name): void
    {
        $this->group = $name;
        echo "\n== {$name} ==\n";
    }

    public function check(string $label, bool $condition, string $detail = ''): void
    {
        if ($condition) {
            $this->passed++;
            echo "  PASS  {$label}\n";
            return;
        }
        $this->failed++;
        echo "  FAIL  {$label}" . ($detail !== '' ? " -> {$detail}" : '') . "\n";
    }

    public function same(string $label, mixed $expected, mixed $actual): void
    {
        $this->check(
            $label,
            $expected === $actual,
            'expected ' . var_export($expected, true) . ', got ' . var_export($actual, true)
        );
    }

    public function finish(): never
    {
        $total = $this->passed + $this->failed;
        echo "\n== Hasil ==\n";
        echo "{$this->passed}/{$total} pemeriksaan lulus" . ($this->failed > 0 ? ", {$this->failed} gagal" : '') . "\n";
        exit($this->failed === 0 ? 0 : 1);
    }
}

$t = new TestRunner();

$t->group('Validator: aturan dasar');
$errors = (new Validator(['name' => '', 'email' => 'bukan-email', 'phone' => 'abc']))->validate([
    'name' => 'required|max:5',
    'email' => 'required|email',
    'phone' => 'phone',
]);
$t->check('nama kosong ditolak', isset($errors['name']));
$t->check('email tidak valid ditolak', isset($errors['email']));
$t->check('telepon tidak valid ditolak', isset($errors['phone']));

$valid = (new Validator([
    'name' => 'Budi',
    'email' => 'budi@example.test',
    'phone' => '081234567890',
    'method' => 'manual',
]))->validate([
    'name' => 'required|max:120',
    'email' => 'required|email|max:150',
    'phone' => 'required|phone',
    'method' => 'required|in:manual,gateway',
]);
$t->same('data valid tidak menghasilkan error', [], $valid);

$nullable = (new Validator(['notes' => '']))->validate(['notes' => 'nullable|max:10']);
$t->same('nullable kosong dilewati', [], $nullable);

$t->check('max:5 menolak 6 karakter', isset((new Validator(['name' => 'abcdef']))->validate(['name' => 'max:5'])['name']));
$t->check('in:manual menolak nilai lain', isset((new Validator(['m' => 'cash']))->validate(['m' => 'in:manual,gateway'])['m']));
$t->check('emailIsValid benar', Validator::emailIsValid('a@b.test'));
$t->check('emailIsValid salah', !Validator::emailIsValid('a@'));

$t->group('Helper format');
$t->same('money ribuan', 'Rp 1.250.000', money(1250000));
$t->same('money nol', 'Rp 0', money(null));
$t->same('e() meng-escape tag', '&lt;script&gt;', e('<script>'));
$t->same('initials dua kata', 'BS', initials('Budi Santoso'));
$t->same('datetime_id kosong', '-', datetime_id(null));
$t->same('date_id tanpa jam', '13 Des 2026', date_id('2026-12-13 10:00:00'));

$t->group('Helper status');
$t->same('label paid', 'Lunas', status_label('paid'));
$t->same('label refunded', 'Refund', status_label('refunded'));
$t->same('label requested', 'Diajukan', status_label('requested'));
$t->same('label approved', 'Disetujui', status_label('approved'));
$t->check('status tak dikenal tetap tampil', status_label('mystery') === 'Mystery');
$t->check('badge mengandung label', str_contains(status_badge('paid'), 'Lunas'));

$t->group('QR Code');
$payload = 'EVTIX:' . bin2hex(random_bytes(32));
$png = QrCode::render($payload)->png(4);
$t->same('PNG magic bytes', "\x89PNG", substr($png, 0, 4));
$t->check('PNG punya IHDR', str_contains($png, 'IHDR'));
$svg = QrCode::render($payload)->svg();
$t->check('SVG berisi tag svg', str_contains($svg, '<svg'));

$t->group('Midtrans');
$t->same('settlement lunas', 'paid', \App\Services\MidtransGateway::mapTransactionStatus('settlement'));
$t->same('capture accept lunas', 'paid', \App\Services\MidtransGateway::mapTransactionStatus('capture', 'accept'));
$t->same('capture challenge ditahan', null, \App\Services\MidtransGateway::mapTransactionStatus('capture', 'challenge'));
$t->same('capture deny gagal', 'failed', \App\Services\MidtransGateway::mapTransactionStatus('capture', 'deny'));
$t->same('pending belum final', null, \App\Services\MidtransGateway::mapTransactionStatus('pending'));
$t->same('expire kedaluwarsa', 'expired', \App\Services\MidtransGateway::mapTransactionStatus('expire'));
$t->same('cancel gagal', 'failed', \App\Services\MidtransGateway::mapTransactionStatus('cancel'));
$t->same('deny gagal', 'failed', \App\Services\MidtransGateway::mapTransactionStatus('deny'));
$signature = \App\Services\MidtransGateway::computeSignature('PAY-123', '200', '150000.00', 'server-key');
$t->same('signature SHA512 128 karakter', 128, strlen($signature));
$t->check('signature deterministik', hash_equals($signature, \App\Services\MidtransGateway::computeSignature('PAY-123', '200', '150000.00', 'server-key')));
$t->check('signature berubah dengan kunci lain', !hash_equals($signature, \App\Services\MidtransGateway::computeSignature('PAY-123', '200', '150000.00', 'other-key')));

$t->group('Cloudinary');
$t->same('mime jpeg gambar', 'image', \App\Services\CloudinaryStorage::resourceTypeForMime('image/jpeg'));
$t->same('mime webp gambar', 'image', \App\Services\CloudinaryStorage::resourceTypeForMime('image/webp'));
$t->same('mime mp4 video', 'video', \App\Services\CloudinaryStorage::resourceTypeForMime('video/mp4'));
$t->same('mime mov video', 'video', \App\Services\CloudinaryStorage::resourceTypeForMime('video/quicktime'));
$t->same('mime lain ditolak', null, \App\Services\CloudinaryStorage::resourceTypeForMime('application/pdf'));

$sigA = \App\Services\CloudinaryStorage::signature(['timestamp' => 1700000000, 'folder' => 'eventtix'], 'secret');
$sigB = \App\Services\CloudinaryStorage::signature(['folder' => 'eventtix', 'timestamp' => 1700000000], 'secret');
$t->same('signature cloudinary 40 karakter', 40, strlen($sigA));
$t->check('signature cloudinary urutan parameter sama', hash_equals($sigA, $sigB));
$t->check('signature cloudinary berbeda kunci', !hash_equals($sigA, \App\Services\CloudinaryStorage::signature(['timestamp' => 1700000000, 'folder' => 'eventtix'], 'other')));
$t->check('file/api_key tidak ikut ditandatangani', hash_equals($sigA, \App\Services\CloudinaryStorage::signature(['timestamp' => 1700000000, 'folder' => 'eventtix', 'file' => 'x', 'api_key' => 'k'], 'secret')));

$t->group('Helper media');
$t->same('thumb menyisipkan transformasi', 'https://res.cloudinary.com/demo/image/upload/c_fill,w_400,q_auto,f_auto/sample.jpg', media_thumb('https://res.cloudinary.com/demo/image/upload/sample.jpg', 400));
$t->same('thumb URL lokal utuh', 'public/uploads/a.jpg', media_thumb('public/uploads/a.jpg'));
$t->same('ukuran KB', '2 KB', filesize_label(2048));
$t->same('ukuran MB', '1,5 MB', filesize_label(1572864));

$t->group('EnvWriter');
$envPath = sys_get_temp_dir() . '/etx-envwriter-test.env';
file_put_contents($envPath, "APP_NAME=EventTix\nDB_HOST=127.0.0.1\n# komentar tetap\n");
\App\Services\EnvWriter::write($envPath, ['DB_HOST' => 'sql01.host', 'CLOUDINARY_FOLDER' => 'galeri']);
$written = (string) file_get_contents($envPath);
$t->check('nilai lama diganti', str_contains($written, 'DB_HOST=sql01.host'));
$t->check('kunci baru ditambahkan', str_contains($written, 'CLOUDINARY_FOLDER=galeri'));
$t->check('kunci lain dipertahankan', str_contains($written, 'APP_NAME=EventTix'));
$t->check('komentar dipertahankan', str_contains($written, '# komentar tetap'));
$t->same('nilai berspasi diberi kutip', '"EventTix Uji"', \App\Services\EnvWriter::format('EventTix Uji'));
$t->same('nilai kosong tanpa kutip', '', \App\Services\EnvWriter::format(''));
@unlink($envPath);

$t->finish();
