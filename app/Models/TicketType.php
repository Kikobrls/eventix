<?php

declare(strict_types=1);

namespace App\Models;

final class TicketType
{
    public int $id;
    public int $eventId;
    public string $name;
    public ?string $description;
    public float $price;
    public int $quota;
    public int $sold;
    public int $reserved;
    public int $minPerOrder;
    public int $maxPerOrder;
    public ?string $salesStart;
    public ?string $salesEnd;
    public bool $isActive;

    public static function fromRow(array $row): self
    {
        $type = new self();
        $type->id = (int) $row['id'];
        $type->eventId = (int) $row['event_id'];
        $type->name = (string) $row['name'];
        $type->description = $row['description'] ?? null;
        $type->price = (float) $row['price'];
        $type->quota = (int) $row['quota'];
        $type->sold = (int) $row['sold'];
        $type->reserved = (int) ($row['reserved'] ?? 0);
        $type->minPerOrder = (int) $row['min_per_order'];
        $type->maxPerOrder = (int) $row['max_per_order'];
        $type->salesStart = $row['sales_start'] ?? null;
        $type->salesEnd = $row['sales_end'] ?? null;
        $type->isActive = (bool) $row['is_active'];
        return $type;
    }

    public function available(): int
    {
        return max(0, $this->quota - $this->sold - $this->reserved);
    }

    public function isSellable(?string $now = null): bool
    {
        $now = $now ?? date('Y-m-d H:i:s');
        if (!$this->isActive || $this->available() <= 0) {
            return false;
        }
        if ($this->salesStart && $now < $this->salesStart) {
            return false;
        }
        if ($this->salesEnd && $now > $this->salesEnd) {
            return false;
        }
        return true;
    }

    public function isSoldOut(): bool
    {
        return $this->available() <= 0;
    }
}
