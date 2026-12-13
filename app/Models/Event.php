<?php

declare(strict_types=1);

namespace App\Models;

final class Event
{
    public int $id;
    public int $categoryId;
    public string $title;
    public string $slug;
    public ?string $description;
    public ?string $poster;
    public ?string $venueName;
    public ?string $address;
    public ?string $city;
    public ?string $organizer;
    public string $startDate;
    public string $endDate;
    public string $salesStart;
    public string $salesEnd;
    public string $status;
    public bool $isFeatured;
    public ?string $categoryName = null;

    public static function fromRow(array $row): self
    {
        $event = new self();
        $event->id = (int) $row['id'];
        $event->categoryId = (int) $row['category_id'];
        $event->title = (string) $row['title'];
        $event->slug = (string) $row['slug'];
        $event->description = $row['description'] ?? null;
        $event->poster = $row['poster'] ?? null;
        $event->venueName = $row['venue_name'] ?? null;
        $event->address = $row['address'] ?? null;
        $event->city = $row['city'] ?? null;
        $event->organizer = $row['organizer'] ?? null;
        $event->startDate = (string) $row['start_date'];
        $event->endDate = (string) $row['end_date'];
        $event->salesStart = (string) $row['sales_start'];
        $event->salesEnd = (string) $row['sales_end'];
        $event->status = (string) $row['status'];
        $event->isFeatured = (bool) ($row['is_featured'] ?? false);
        $event->categoryName = $row['category_name'] ?? null;
        return $event;
    }

    public function isPublished(): bool
    {
        return in_array($this->status, ['published', 'ongoing'], true);
    }

    public function salesWindowOpen(?string $now = null): bool
    {
        $now = $now ?? date('Y-m-d H:i:s');
        return $now >= $this->salesStart && $now <= $this->salesEnd;
    }

    public function posterUrl(): string
    {
        if (!$this->poster) {
            return asset('img/product/noimage.png');
        }
        if (preg_match('#^https?://#i', $this->poster)) {
            return $this->poster;
        }
        return base_url($this->poster);
    }

    public function dateRangeLabel(): string
    {
        $start = strtotime($this->startDate);
        $end = strtotime($this->endDate);
        if (date('Y-m-d', $start) === date('Y-m-d', $end)) {
            return date_id($this->startDate) . ' - ' . date('H:i', $end);
        }
        return date_id($this->startDate) . ' - ' . date_id($this->endDate);
    }

    public function toArray(): array
    {
        return get_object_vars($this);
    }
}
