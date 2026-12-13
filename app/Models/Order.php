<?php

declare(strict_types=1);

namespace App\Models;

final class Order
{
    public int $id;
    public string $code;
    public int $eventId;
    public ?int $userId;
    public string $customerName;
    public string $customerEmail;
    public string $customerPhone;
    public string $channel;
    public string $status;
    public float $subtotal;
    public float $serviceFee;
    public float $total;
    public string $paymentMethod;
    public ?string $expiresAt;
    public ?string $paidAt;
    public string $createdAt;

    public static function fromRow(array $row): self
    {
        $order = new self();
        $order->id = (int) $row['id'];
        $order->code = (string) $row['code'];
        $order->eventId = (int) $row['event_id'];
        $order->userId = isset($row['user_id']) ? (int) $row['user_id'] : null;
        $order->customerName = (string) $row['customer_name'];
        $order->customerEmail = (string) $row['customer_email'];
        $order->customerPhone = (string) $row['customer_phone'];
        $order->channel = (string) $row['channel'];
        $order->status = (string) $row['status'];
        $order->subtotal = (float) $row['subtotal'];
        $order->serviceFee = (float) $row['service_fee'];
        $order->total = (float) $row['total'];
        $order->paymentMethod = (string) $row['payment_method'];
        $order->expiresAt = $row['expires_at'] ?? null;
        $order->paidAt = $row['paid_at'] ?? null;
        $order->createdAt = (string) $row['created_at'];
        return $order;
    }

    public function isExpired(): bool
    {
        return $this->status === 'pending' && $this->expiresAt !== null && strtotime($this->expiresAt) < time();
    }

    public function isPaid(): bool
    {
        return $this->status === 'paid';
    }

    public function canBePaid(): bool
    {
        return in_array($this->status, ['pending', 'awaiting_verification'], true) && !$this->isExpired();
    }
}
