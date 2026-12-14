<?php

declare(strict_types=1);

/**
 * End-to-end verification untuk alur penjualan offline + refund.
 *
 * Jalankan: php bin/verify-flows.php
 * Script membuat satu pesanan uji, menjalankan refund penuh, memeriksa
 * konsistensi data, lalu menghapus seluruh jejak uji dan mengembalikan
 * counter `ticket_types.sold` seperti semula.
 */

if (PHP_SAPI !== 'cli') {
    exit("CLI only.\n");
}

define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/app/bootstrap.php';

use App\Core\Database;
use App\Repositories\EventRepository;
use App\Repositories\OrderRepository;
use App\Repositories\RefundRepository;
use App\Repositories\TicketRepository;
use App\Repositories\TicketTypeRepository;
use App\Services\OfflineSaleService;
use App\Services\RefundService;

$pdo = Database::connection();
$failures = 0;

function check(string $label, bool $condition, string $detail = ''): void
{
    global $failures;
    if ($condition) {
        echo "  PASS  {$label}\n";
        return;
    }
    $failures++;
    echo "  FAIL  {$label}" . ($detail !== '' ? " -> {$detail}" : '') . "\n";
}

function soldFor(int $typeId): int
{
    return (int) Database::connection()
        ->query('SELECT sold FROM ticket_types WHERE id = ' . $typeId)
        ->fetchColumn();
}

echo "== Persiapan ==\n";
$events = new EventRepository();
$event = $events->findBySlug('kelas-fotografi-jurnalistik');
if (!$event) {
    fwrite(STDERR, "Event uji tidak ditemukan. Jalankan php database/install.php dulu.\n");
    exit(1);
}
$type = $pdo->query(
    'SELECT * FROM ticket_types WHERE event_id = ' . $event->id . ' ORDER BY id ASC LIMIT 1'
)->fetch(PDO::FETCH_ASSOC);
if (!$type) {
    fwrite(STDERR, "Jenis tiket uji tidak ditemukan.\n");
    exit(1);
}

$typeId = (int) $type['id'];
$soldBefore = soldFor($typeId);
$cashierId = (int) $pdo->query("SELECT id FROM users WHERE email = 'kasir@eventtix.test'")->fetchColumn();

echo "  Event  : {$event->title}\n";
echo "  Tiket  : {$type['name']} (id {$typeId}, sold awal {$soldBefore})\n";
echo "  Kasir  : id {$cashierId}\n";

if ($cashierId === 0) {
    fwrite(STDERR, "Akun kasir tidak ditemukan.\n");
    exit(1);
}

$orderRepository = new OrderRepository();
$ticketRepository = new TicketRepository();
$typeRepository = new TicketTypeRepository();
$refundRepository = new RefundRepository();

$orderId = 0;
$cleanupNeeded = false;

try {
    echo "\n== 1. Penjualan offline (kasir) ==\n";
    $sale = (new OfflineSaleService())->sell(
        $event,
        [$typeId => 2],
        ['name' => 'Uji Refund', 'email' => 'uji-refund@eventtix.test', 'phone' => '081200009999'],
        $cashierId
    );
    $orderId = (int) $sale['order_id'];
    $cleanupNeeded = true;

    $order = $orderRepository->find($orderId);
    check('pesanan lunas', $order !== null && $order->status === 'paid', $order?->status ?? 'null');
    check('2 tiket diterbitkan', (int) $sale['tickets'] === 2, (string) $sale['tickets']);
    check('sold naik 2', soldFor($typeId) === $soldBefore + 2, (string) soldFor($typeId));
    check('3 tiket valid', $ticketRepository->countForOrder($orderId) === 2, (string) $ticketRepository->countForOrder($orderId));

    $refundService = new RefundService();
    check('refund dapat diajukan', $refundService->canRequest($orderId) === true);

    echo "\n== 2. Refund: requested -> approved -> completed ==\n";
    $refundId = $refundService->request($orderId, 'Uji otomatis alur refund', $cashierId);
    $refund = $refundRepository->find($refundId);
    check('status requested', ($refund['status'] ?? '') === 'requested', $refund['status'] ?? 'null');
    check('nominal = total pesanan', abs((float) $refund['amount'] - $order->total) < 0.01);
    check('refund ganda ditolak', (static function () use ($refundService, $orderId): bool {
        try {
            $refundService->request($orderId, 'duplikat', null);
            return false;
        } catch (RuntimeException) {
            return true;
        }
    })());

    $refundService->approve($refundId, $cashierId);
    check('status approved', ($refundRepository->find($refundId)['status'] ?? '') === 'approved');

    $refundService->complete($refundId, $cashierId);
    $refund = $refundRepository->find($refundId);
    check('status completed', ($refund['status'] ?? '') === 'completed', $refund['status'] ?? 'null');
    check('pesanan refunded', $orderRepository->find($orderId)->status === 'refunded');

    $paymentStatus = (string) $pdo->query(
        'SELECT status FROM payments WHERE order_id = ' . $orderId . ' ORDER BY id DESC LIMIT 1'
    )->fetchColumn();
    check('pembayaran refunded', $paymentStatus === 'refunded', $paymentStatus);

    $ticketStatuses = $pdo->query(
        'SELECT DISTINCT status FROM tickets WHERE order_id = ' . $orderId
    )->fetchAll(PDO::FETCH_COLUMN);
    check('semua tiket refunded', $ticketStatuses === ['refunded'], implode(',', $ticketStatuses));

    check('sold kembali ke awal', soldFor($typeId) === $soldBefore, (string) soldFor($typeId));
    check('refund tidak dapat diajukan lagi', $refundService->canRequest($orderId) === false);

    echo "\n== 3. Guard refund ==\n";
    check('approve ganda ditolak', (static function () use ($refundService, $refundId): bool {
        try {
            $refundService->approve($refundId, null);
            return false;
        } catch (RuntimeException) {
            return true;
        }
    })());
} catch (Throwable $e) {
    $failures++;
    echo "  FAIL  exception: " . $e->getMessage() . "\n";
} finally {
    if ($cleanupNeeded && $orderId > 0) {
        echo "\n== Pembersihan data uji ==\n";
        $pdo->beginTransaction();
        try {
            $pdo->exec('DELETE FROM check_ins WHERE ticket_id IN (SELECT id FROM tickets WHERE order_id = ' . $orderId . ')');
            $pdo->exec('DELETE FROM refunds WHERE order_id = ' . $orderId);
            $pdo->exec('DELETE FROM payment_proofs WHERE payment_id IN (SELECT id FROM payments WHERE order_id = ' . $orderId . ')');
            $pdo->exec('DELETE FROM tickets WHERE order_id = ' . $orderId);
            $pdo->exec('DELETE FROM payments WHERE order_id = ' . $orderId);
            $pdo->exec('DELETE FROM order_items WHERE order_id = ' . $orderId);
            $pdo->exec('DELETE FROM order_access_tokens WHERE order_id = ' . $orderId);
            $pdo->exec('DELETE FROM email_logs WHERE order_id = ' . $orderId);
            $pdo->exec('DELETE FROM activity_logs WHERE description LIKE ' . $pdo->quote('%' . $sale['code'] . '%'));
            $pdo->exec('DELETE FROM orders WHERE id = ' . $orderId);
            $pdo->exec('UPDATE ticket_types SET sold = ' . $soldBefore . ' WHERE id = ' . $typeId);
            $pdo->commit();
            echo "  Data uji dihapus, sold dikembalikan ke {$soldBefore}.\n";
        } catch (Throwable $e) {
            $pdo->rollBack();
            echo '  Gagal membersihkan: ' . $e->getMessage() . "\n";
            $failures++;
        }
    }
}

echo "\n== Hasil ==\n";
echo $failures === 0 ? "SEMUA PEMERIKSAAN LULUS\n" : "{$failures} PEMERIKSAAN GAGAL\n";
exit($failures === 0 ? 0 : 1);
