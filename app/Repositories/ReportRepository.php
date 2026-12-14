<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

class ReportRepository extends BaseRepository
{

    public function summary(): array
    {
        return [
            'events' => (int) $this->pdo->query('SELECT COUNT(*) FROM events WHERE deleted_at IS NULL')->fetchColumn(),
            'tickets_sold' => (int) $this->pdo->query(
                "SELECT COALESCE(SUM(oi.qty),0) FROM order_items oi JOIN orders o ON o.id = oi.order_id WHERE o.status = 'paid'"
            )->fetchColumn(),
            'revenue' => (float) $this->pdo->query(
                "SELECT COALESCE(SUM(total),0) FROM orders WHERE status = 'paid'"
            )->fetchColumn(),
            'orders' => (int) $this->pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn(),
            'awaiting_verification' => (int) $this->pdo->query(
                "SELECT COUNT(*) FROM orders WHERE status = 'awaiting_verification'"
            )->fetchColumn(),
            'checked_in' => (int) $this->pdo->query(
                "SELECT COUNT(*) FROM tickets WHERE status = 'used'"
            )->fetchColumn(),
            'pending_payments' => (int) $this->pdo->query(
                "SELECT COUNT(*) FROM payments WHERE status = 'waiting_verification'"
            )->fetchColumn(),
        ];
    }

    public function salesByDate(string $from, string $to): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT DATE(o.paid_at) AS day, COUNT(DISTINCT o.id) AS order_count,
                COALESCE(SUM(oi.qty),0) AS ticket_qty, COALESCE(SUM(oi.line_total),0) AS revenue
             FROM orders o JOIN order_items oi ON oi.order_id = o.id
             WHERE o.status = 'paid' AND DATE(o.paid_at) BETWEEN ? AND ?
             GROUP BY DATE(o.paid_at) ORDER BY day ASC"
        );
        $stmt->execute([$from, $to]);
        return $stmt->fetchAll();
    }

    public function eventSales(string $from, string $to): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT e.id, e.title, e.start_date,
                COUNT(DISTINCT o.id) AS order_count,
                COALESCE(SUM(oi.qty),0) AS ticket_qty,
                COALESCE(SUM(oi.line_total),0) AS revenue
             FROM events e
             JOIN orders o ON o.event_id = e.id AND o.status = 'paid'
             JOIN order_items oi ON oi.order_id = o.id
             WHERE DATE(o.paid_at) BETWEEN ? AND ?
             GROUP BY e.id, e.title, e.start_date
             ORDER BY revenue DESC"
        );
        $stmt->execute([$from, $to]);
        return $stmt->fetchAll();
    }

    public function ticketTypeSales(string $from, string $to): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT tt.name, e.title AS event_title, COALESCE(SUM(oi.qty),0) AS qty,
                COALESCE(SUM(oi.line_total),0) AS revenue
             FROM order_items oi
             JOIN orders o ON o.id = oi.order_id AND o.status = 'paid'
             JOIN ticket_types tt ON tt.id = oi.ticket_type_id
             JOIN events e ON e.id = o.event_id
             WHERE DATE(o.paid_at) BETWEEN ? AND ?
             GROUP BY tt.id, tt.name, e.title
             ORDER BY qty DESC"
        );
        $stmt->execute([$from, $to]);
        return $stmt->fetchAll();
    }

    public function paymentBreakdown(string $from, string $to): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT method, status, COUNT(*) AS payment_count, COALESCE(SUM(amount),0) AS amount
             FROM payments
             WHERE DATE(created_at) BETWEEN ? AND ?
             GROUP BY method, status ORDER BY method ASC"
        );
        $stmt->execute([$from, $to]);
        return $stmt->fetchAll();
    }

    public function checkinReport(?int $eventId = null): array
    {
        $sql = "SELECT e.title AS event_title,
                    SUM(c.result = 'valid') AS valid_count,
                    SUM(c.result = 'duplicate') AS duplicate_count,
                    SUM(c.result = 'invalid') AS invalid_count
                FROM check_ins c JOIN events e ON e.id = c.event_id";
        $params = [];
        if ($eventId) {
            $sql .= ' WHERE c.event_id = ?';
            $params[] = $eventId;
        }
        $sql .= ' GROUP BY e.id, e.title ORDER BY valid_count DESC';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function cashierSales(string $from, string $to): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT u.id, u.name AS cashier_name, COUNT(DISTINCT o.id) AS order_count,
                COALESCE(SUM(x.qty),0) AS ticket_qty, COALESCE(SUM(o.total),0) AS revenue
             FROM orders o
             JOIN users u ON u.id = o.user_id
             JOIN (SELECT order_id, SUM(qty) AS qty FROM order_items GROUP BY order_id) x ON x.order_id = o.id
             WHERE o.channel = 'offline' AND o.status = 'paid' AND DATE(o.paid_at) BETWEEN ? AND ?
             GROUP BY u.id, u.name ORDER BY revenue DESC"
        );
        $stmt->execute([$from, $to]);
        return $stmt->fetchAll();
    }

    public function cashierReport(string $from, string $to): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT u.id, u.name, COUNT(DISTINCT o.id) AS order_count,
                COALESCE(SUM(x.qty),0) AS ticket_qty, COALESCE(SUM(o.total),0) AS revenue,
                COALESCE(SUM(o.total) / GREATEST(COUNT(DISTINCT o.id), 1), 0) AS average_order
             FROM orders o
             JOIN users u ON u.id = o.user_id
             JOIN (SELECT order_id, SUM(qty) AS qty FROM order_items GROUP BY order_id) x ON x.order_id = o.id
             WHERE o.channel = 'offline' AND o.status = 'paid' AND DATE(o.paid_at) BETWEEN ? AND ?
             GROUP BY u.id, u.name ORDER BY revenue DESC"
        );
        $stmt->execute([$from, $to]);
        return $stmt->fetchAll();
    }

    public function cashierOrders(string $from, string $to, int $userId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT o.id, o.code, o.customer_name, o.total, o.paid_at, o.created_at,
                (SELECT COALESCE(SUM(oi.qty),0) FROM order_items oi WHERE oi.order_id = o.id) AS ticket_qty
             FROM orders o
             WHERE o.user_id = ? AND o.channel = 'offline' AND o.status = 'paid'
               AND DATE(o.paid_at) BETWEEN ? AND ?
             ORDER BY o.paid_at DESC"
        );
        $stmt->execute([$userId, $from, $to]);
        return $stmt->fetchAll();
    }

    public function dailyRevenueSeries(int $days = 7): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT DATE(paid_at) AS day, COALESCE(SUM(total),0) AS revenue
             FROM orders WHERE status = 'paid' AND paid_at >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
             GROUP BY DATE(paid_at) ORDER BY day ASC"
        );
        $stmt->bindValue(1, $days, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
